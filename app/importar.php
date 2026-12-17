<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "modelo/Importador.php";
soloAdmin();    // importar crea y cambia productos: solo administradores

$ac = AccesoDatos::initModelo();
$errores = [];
$mensaje = "";
$carpetaSubidas = __DIR__ . "/../subidas/";

// Mensaje final después de importar (viene en la URL)
if (isset($_GET['nuevos'])){
    $mensaje = "Importación completada: " . (int) $_GET['nuevos'] . " productos nuevos, "
             . (int) $_GET['actualizados'] . " actualizados y "
             . (int) $_GET['descartadas'] . " filas con errores descartadas.";
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    $accion = $_POST['accion'] ?? "";

    // A) SUBIR UN ARCHIVO
    if ($accion == "subir"){
        $errores = Importador::validarSubida($_FILES['archivo'] ?? null);

        if (count($errores) == 0){
            // Lo guardamos con un nombre aleatorio, nunca con el nombre original
            $extension = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
            $nombreGuardado = bin2hex(random_bytes(8)) . "." . $extension;

            if (move_uploaded_file($_FILES['archivo']['tmp_name'], $carpetaSubidas . $nombreGuardado)){
                $_SESSION['importacion'] = [
                    "archivo" => $nombreGuardado,
                    "nombre_original" => $_FILES['archivo']['name']
                ];
                header("Location: importar.php");
                exit();
            }
            $errores[] = "No se ha podido guardar el archivo en el servidor";
        }
    }

    // B) CANCELAR: borramos el archivo subido y volvemos a empezar
    if ($accion == "cancelar"){
        borrarImportacion($carpetaSubidas);
        header("Location: importar.php");
        exit();
    }

    // C) COLUMNAS ELEGIDAS: limpiamos y validamos todas las filas
    if ($accion == "importar" && isset($_SESSION['importacion'])){
        list($mapa, $errores) = Importador::columnasAMapa($_POST['columnas'] ?? []);

        if (count($errores) == 0){
            $ruta = $carpetaSubidas . $_SESSION['importacion']['archivo'];
            $indiceHoja = (int) ($_POST['hoja'] ?? 0);

            $filas = Importador::leerFilas($ruta, $indiceHoja);
            $filaCabecera = Importador::detectarCabecera($filas);

            $registros = Importador::crearRegistros($filas, $filaCabecera, $mapa);
            $registros = Importador::validarRegistros($registros, $ac);

            $_SESSION['importacion']['mapa'] = $mapa;
            $_SESSION['importacion']['registros'] = $registros;
            header("Location: importar.php");
            exit();
        }
    }

    // D) REVALIDAR: el usuario ha corregido filas con errores
    if ($accion == "revalidar" && isset($_SESSION['importacion']['registros'])){
        $registros = $_SESSION['importacion']['registros'];
        $editadas = $_POST['filas'] ?? [];

        // Cambiamos los valores originales por los que ha escrito el usuario
        foreach ($editadas as $n => $valores){
            if (!isset($registros[$n]) || !is_array($valores)){
                continue;
            }
            // Si estaba "en edición", sale de ella: si ya no tiene errores volverá a correctas
            unset($registros[$n]["en_edicion"]);
            foreach ($registros[$n]["raw"] as $campo => $valorAnterior){
                if (isset($valores[$campo])){
                    $registros[$n]["raw"][$campo] = trim((string) $valores[$campo]);
                }
            }
        }

        $_SESSION['importacion']['registros'] = Importador::validarRegistros($registros, $ac);
        header("Location: importar.php");
        exit();
    }

    // E) EDITAR: devolver una fila correcta a la tabla de edición
    if ($accion == "editar" && isset($_SESSION['importacion']['registros'])){
        $n = $_POST['n'] ?? "";
        if (ctype_digit((string) $n) && isset($_SESSION['importacion']['registros'][$n])){
            $_SESSION['importacion']['registros'][$n]["en_edicion"] = true;
        }
        header("Location: importar.php");
        exit();
    }

    // F) CONFIRMAR: importamos las filas correctas
    if ($accion == "confirmar" && isset($_SESSION['importacion']['registros'])){
        $registros = $_SESSION['importacion']['registros'];

        // Separamos las filas correctas de las que tienen errores
        $correctos = [];
        foreach ($registros as $reg){
            if (count($reg["errores"]) == 0 && !isset($reg["en_edicion"])){
                $correctos[] = $reg;
            }
        }
        $numErrores = count($registros) - count($correctos);

        if (count($correctos) == 0){
            $errores[] = "No hay ninguna fila correcta para importar";
        } else {
            $resultado = $ac->importarProductos($correctos, $_SESSION['id_usuario'],
                                                $_SESSION['importacion']['nombre_original'], $numErrores);
            if ($resultado === false){
                $mensajeError = "NO SE HA PODIDO IMPORTAR. No se ha guardado ningún cambio";
                include "vistas/verError.php";
                exit();
            }

            borrarImportacion($carpetaSubidas);
            header("Location: importar.php?nuevos=" . $resultado["nuevos"]
                   . "&actualizados=" . $resultado["actualizados"]
                   . "&descartadas=" . $numErrores);
            exit();
        }
    }

    // G) VOLVER A ELEGIR COLUMNAS
    if ($accion == "volver" && isset($_SESSION['importacion'])){
        unset($_SESSION['importacion']['registros'], $_SESSION['importacion']['mapa']);
        header("Location: importar.php");
        exit();
    }
}

// ===================== QUÉ PANTALLA ENSEÑAMOS =====================

// 1. Sin archivo subido: formulario para subirlo
if (!isset($_SESSION['importacion'])){
    $titulo = "Importar Excel";
    include "vistas/formSubida.php";
    exit();
}

// 2. Filas ya validadas: pantalla de revisión
if (isset($_SESSION['importacion']['registros'])){
    $mapa = $_SESSION['importacion']['mapa'];
    $registros = $_SESSION['importacion']['registros'];

    // Separamos correctas y con errores (guardando su posición $n para poder editarlas)
    $correctos = [];
    $conErrores = [];   // las que tienen errores y las que el usuario ha mandado a editar
    $numNuevos = 0;
    $numSinCambios = 0;
    foreach ($registros as $n => $reg){
        if (count($reg["errores"]) == 0 && !isset($reg["en_edicion"])){
            $correctos[$n] = $reg;
            if (!$reg["existe"]){
                $numNuevos++;
            } else if (count($reg["cambios"]) == 0){
                $numSinCambios++;
            }
        } else {
            $conErrores[$n] = $reg;
        }
    }

    $titulo = "Revisar importación";
    include "vistas/verRevision.php";
    exit();
}

// 3. Archivo subido pero sin columnas elegidas: vista previa
$ruta = $carpetaSubidas . $_SESSION['importacion']['archivo'];

try {
    $hojas = Importador::leerHojas($ruta);

    // Hoja elegida: por la URL (?hoja=1), por el formulario, o la que tenga más datos
    $indiceHoja = $_GET['hoja'] ?? ($_POST['hoja'] ?? Importador::hojaConMasDatos($ruta));
    if (!ctype_digit((string) $indiceHoja) || $indiceHoja >= count($hojas)){
        $indiceHoja = 0;
    }

    $filas = Importador::leerFilas($ruta, $indiceHoja);

} catch (Exception $e){
    // El archivo está dañado o no es un Excel de verdad
    unset($_SESSION['importacion']);
    $mensajeError = "NO SE HA PODIDO LEER EL ARCHIVO. Comprueba que es un Excel o CSV válido";
    include "vistas/verError.php";
    exit();
}

$filaCabecera = Importador::detectarCabecera($filas);
$cabecera = $filas[$filaCabecera] ?? [];

// Si el usuario no ha elegido todavía, adivinamos las columnas
if (!isset($mapa)){
    $mapa = Importador::adivinarMapa($cabecera);
}

// Para los desplegables: qué campo hay en cada columna (lo contrario del mapa)
$campoDeColumna = array_flip($mapa);

// Las 10 primeras filas de datos (las que van después de la cabecera)
$filasPrevia = array_slice($filas, $filaCabecera + 1, 10);
$totalFilasDatos = count($filas) - $filaCabecera - 1;

$titulo = "Importar Excel";
include "vistas/verPrevia.php";


// Borra el archivo subido y los datos de la importación de la sesión
function borrarImportacion($carpetaSubidas){
    if (isset($_SESSION['importacion'])){
        $ruta = $carpetaSubidas . $_SESSION['importacion']['archivo'];
        if (file_exists($ruta)){
            unlink($ruta);
        }
        unset($_SESSION['importacion']);
    }
}
