<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "validacionCliente.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$errores = [];
$urlVolver = "pedidos.php";

// El id viene en la URL: editarPedido.php?id=3
$id_pedido = $_GET['id'] ?? "";

if (!ctype_digit($id_pedido)){
    $mensajeError = "PEDIDO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$ped = $ac->getPedidoCliente($id_pedido);

if (!$ped){
    $mensajeError = "NO EXISTE NINGÚN PEDIDO CON ESE ID";
    include "vistas/verError.php";
    exit();
}

// Solo se edita mientras está pendiente (cuando se empiece a servir, en la Fase 7, ya no)
if (!$ped->estaPendiente()){
    unset($_SESSION["borrador_pedido_" . $id_pedido]);
    $mensajeError = "EL PEDIDO " . $ped->numero . " ESTÁ " . mb_strtoupper($ped->textoEstado()) . " Y YA NO SE PUEDE EDITAR";
    include "vistas/verError.php";
    exit();
}

// Cada pedido que se edita tiene su propio borrador en la sesión: "borrador_pedido_3"
$clave = "borrador_pedido_" . $id_pedido;
if (isset($_GET['cargar']) || !isset($_SESSION[$clave])){
    $_SESSION[$clave] = cargarBorrador($ped, $ac->getLineasPedidoCliente($id_pedido));
    if (isset($_GET['cargar'])){
        header("Location: editarPedido.php?id=" . $id_pedido);   // quito ?cargar de la URL
        exit();
    }
}
$borrador = $_SESSION[$clave];

$nuevo = camposNuevos();

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    $accion = $_POST['accion'] ?? "intro";

    // Cancelar: se tira el borrador y el pedido se queda como estaba
    if ($accion == "descartar"){
        unset($_SESSION[$clave]);
        header("Location: verPedido.php?id=" . $id_pedido);
        exit();
    }

    // 1. GUARDAR EN EL BORRADOR TODO LO ESCRITO
    recogerFormulario($borrador, $_POST);

    if ($accion == "guardar"){
        // 2a. GUARDAR LOS CAMBIOS EN LA BD
        $errores = validarBorrador($borrador, $ac, false);

        if (count($errores) == 0){
            $clienteNuevo = clienteNuevoDesdeBorrador($borrador);
            $totales = calcularTotales($borrador['lineas']);

            if ($ac->actualizarPedidoCliente($id_pedido, $borrador, $totales['total'], $clienteNuevo)){
                unset($_SESSION[$clave]);
                header("Location: verPedido.php?id=" . $id_pedido . "&editado=ok");
                exit();
            }
            $errores[] = "No se han podido guardar los cambios. Puede que el pedido ya no esté pendiente";
        }

    } else {
        // 2b. EJECUTAR EL BOTÓN PULSADO
        $errores = procesarAccion($accion, $borrador, $ac, $_POST, "precio_venta");
    }

    $_SESSION[$clave] = $borrador;

    if (count($errores) == 0){
        $ancla = in_array($accion, ["elegir_cliente", "cambiar_cliente"]) ? "#cliente" : "#lineas";
        header("Location: editarPedido.php?id=" . $id_pedido . $ancla);
        exit();
    }

    $nuevo = camposNuevos($_POST);
}

// Datos para la vista
$tclientes = $ac->buscarClientes("", "");
$tproductos = $ac->getProductos();
$totales = calcularTotales($borrador['lineas']);

// Textos del editor común (vistas/editorDocumento.php)
$editor = ["documento" => "pedido", "numero" => $ped->numero,
           "urlVolver" => "verPedido.php?id=" . $id_pedido, "textoVolver" => "Volver al pedido", "conValidez" => false];
$titulo = "Editar pedido " . $ped->numero;
include "vistas/editorDocumento.php";
