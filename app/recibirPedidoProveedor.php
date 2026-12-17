<?php
// REGISTRAR RECEPCIÓN de un pedido a proveedor: lo que ha llegado entra en el stock.
// GET: muestra las líneas a las que les falta algo, con "Llega ahora" relleno con todo lo que falta.
// POST: valida las cantidades y lo guarda todo en una transacción (AccesoDatos::registrarRecepcion)
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidosProveedor.php";

// El id viene en la URL: recibirPedidoProveedor.php?id=3
$id_pedido = $_GET['id'] ?? "";

if (!ctype_digit($id_pedido)){
    $mensajeError = "PEDIDO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$ped = $ac->getPedidoProveedor($id_pedido);

if (!$ped){
    $mensajeError = "NO EXISTE NINGÚN PEDIDO A PROVEEDOR CON ESE ID";
    include "vistas/verError.php";
    exit();
}

// Solo se recibe mercancía de un pedido enviado o recibido en parte
if (!$ped->esperandoMercancia()){
    $urlVolver = "verPedidoProveedor.php?id=" . $id_pedido;
    $mensajeError = $ped->esBorrador()
        ? "EL PEDIDO " . $ped->numero . " ES UN BORRADOR: PRIMERO MÁNDASELO AL PROVEEDOR Y MÁRCALO COMO ENVIADO"
        : "EL PEDIDO " . $ped->numero . " ESTÁ " . mb_strtoupper($ped->textoEstado()) . ": YA NO SE ESPERA MERCANCÍA";
    include "vistas/verError.php";
    exit();
}

// Líneas de producto a las que todavía les falta algo (las observaciones y lo ya recibido no salen)
$pendientes = [];
foreach ($ac->getLineasPedidoProveedor($id_pedido) as $linea){
    if ($linea['tipo'] == "producto" && $linea['cantidad_recibida'] < $linea['cantidad']){
        $linea['falta'] = $linea['cantidad'] - $linea['cantidad_recibida'];
        $pendientes[] = $linea;
    }
}

// Lo que hay escrito en "Llega ahora": la primera vez, todo lo que falta
// (o todo a 0 si se ha pulsado "Empezar con todo a 0": recibirPedidoProveedor.php?id=3&vacio=1)
$llegan = [];
foreach ($pendientes as $linea){
    $llegan[$linea['id_linea']] = isset($_GET['vacio']) ? "0" : (string) $linea['falta'];
}
$albaran = "";
$errores = [];

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER: los campos se llaman llega[id_linea] y llegan como un array
    $llegaPost = (isset($_POST['llega']) && is_array($_POST['llega'])) ? $_POST['llega'] : [];
    $albaran = trim($_POST['albaran'] ?? "");

    // 2. VALIDAR cada línea y quedarme con las que traen algo
    $cantidades = [];      // [id_linea => unidades] que se van a registrar
    foreach ($pendientes as $linea){
        $id_linea = $linea['id_linea'];
        $valor = trim($llegaPost[$id_linea] ?? "0");
        if ($valor == ""){
            $valor = "0";      // vacío = no ha llegado nada de esa línea
        }
        $llegan[$id_linea] = $valor;

        if (!ctype_digit($valor)){
            $errores[] = $linea['codigo'] . ": lo que llega tiene que ser un número entero (0 si no ha llegado nada)";
        } else if ($valor > $linea['falta']){
            $errores[] = $linea['codigo'] . ": solo faltan " . $linea['falta'] . " unidades y has puesto " . $valor;
        } else if ($valor > 0){
            $cantidades[$id_linea] = (int) $valor;
        }
    }

    if (mb_strlen($albaran) > 100){
        $errores[] = "El número de albarán no puede tener más de 100 caracteres";
    }

    if (count($errores) == 0 && count($cantidades) == 0){
        $errores[] = "No has puesto nada en \"Llega ahora\": escribe al menos una cantidad mayor que 0";
    }

    // 3. GUARDAR: las entradas llevan el número del pedido (y el del albarán, si lo hay) en las observaciones
    if (count($errores) == 0){
        $observaciones = "Recepción " . $ped->numero . ($albaran != "" ? " · Albarán " . $albaran : "");
        $estado = $ac->registrarRecepcion($id_pedido, $cantidades, $_SESSION['id_usuario'], $observaciones);

        if ($estado){
            header("Location: verPedidoProveedor.php?id=" . $id_pedido . "&recibido=" . $estado);
            exit();
        }
        $errores[] = "No se ha podido registrar la recepción. Puede que otra persona la haya registrado a la vez: vuelve al pedido y revísalo";
    }
}

$titulo = "Recepción del pedido " . $ped->numero;
include "vistas/formRecepcion.php";
