<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "validacionCliente.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$errores = [];
$urlVolver = "presupuestos.php";

// El id viene en la URL: editarPresupuesto.php?id=3
$id_presupuesto = $_GET['id'] ?? "";

if (!ctype_digit($id_presupuesto)){
    $mensajeError = "PRESUPUESTO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$pre = $ac->getPresupuesto($id_presupuesto);

if (!$pre){
    $mensajeError = "NO EXISTE NINGÚN PRESUPUESTO CON ESE ID";
    include "vistas/verError.php";
    exit();
}

if ($pre->estaCerrado()){
    unset($_SESSION["borrador_presupuesto_" . $id_presupuesto]);   // si había cambios a medias, ya no sirven
    $mensajeError = "EL PRESUPUESTO " . $pre->numero . " ESTÁ " . strtoupper($pre->estado) . " Y YA NO SE PUEDE EDITAR";
    include "vistas/verError.php";
    exit();
}

// Cada presupuesto que se edita tiene su propio borrador en la sesión: "borrador_presupuesto_3"
// Se carga desde la BD al pulsar "Editar" (?cargar=1) o si todavía no existe
$clave = "borrador_presupuesto_" . $id_presupuesto;
if (isset($_GET['cargar']) || !isset($_SESSION[$clave])){
    $_SESSION[$clave] = cargarBorrador($pre, $ac->getLineasPresupuesto($id_presupuesto));
    if (isset($_GET['cargar'])){
        header("Location: editarPresupuesto.php?id=" . $id_presupuesto);   // quito ?cargar de la URL
        exit();
    }
}
$borrador = $_SESSION[$clave];

$nuevo = camposNuevos();

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    $accion = $_POST['accion'] ?? "intro";

    // Cancelar: se tira el borrador y el presupuesto se queda como estaba
    if ($accion == "descartar"){
        unset($_SESSION[$clave]);
        header("Location: verPresupuesto.php?id=" . $id_presupuesto);
        exit();
    }

    // 1. GUARDAR EN EL BORRADOR TODO LO ESCRITO
    recogerFormulario($borrador, $_POST);

    if ($accion == "guardar"){
        // 2a. GUARDAR LOS CAMBIOS EN LA BD
        $errores = validarBorrador($borrador, $ac);

        if (count($errores) == 0){
            $clienteNuevo = clienteNuevoDesdeBorrador($borrador);
            $totales = calcularTotales($borrador['lineas']);

            if ($ac->actualizarPresupuesto($id_presupuesto, $borrador, $totales['total'], $clienteNuevo)){
                unset($_SESSION[$clave]);
                header("Location: verPresupuesto.php?id=" . $id_presupuesto . "&editado=ok");
                exit();
            }
            $errores[] = "No se han podido guardar los cambios. Inténtalo de nuevo";
        }

    } else {
        // 2b. EJECUTAR EL BOTÓN PULSADO
        $errores = procesarAccion($accion, $borrador, $ac, $_POST, "precio_venta");
    }

    $_SESSION[$clave] = $borrador;

    if (count($errores) == 0){
        $ancla = in_array($accion, ["elegir_cliente", "cambiar_cliente"]) ? "#cliente" : "#lineas";
        header("Location: editarPresupuesto.php?id=" . $id_presupuesto . $ancla);
        exit();
    }

    $nuevo = camposNuevos($_POST);
}

// Datos para la vista
$tclientes = $ac->buscarClientes("", "");
$tproductos = $ac->getProductos();
$totales = calcularTotales($borrador['lineas']);

// Textos del editor común (vistas/editorDocumento.php)
$editor = ["documento" => "presupuesto", "numero" => $pre->numero,
           "urlVolver" => "verPresupuesto.php?id=" . $id_presupuesto, "textoVolver" => "Volver al presupuesto", "conValidez" => true];
$titulo = "Editar presupuesto " . $pre->numero;
include "vistas/editorDocumento.php";
