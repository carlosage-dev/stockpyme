<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "documentos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$errores = [];
$urlVolver = "pedidosProveedor.php";

// El id viene en la URL: editarPedidoProveedor.php?id=3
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

// Solo se edita mientras es un borrador: una vez enviado, el proveedor ya lo tiene
if (!$ped->esBorrador()){
    unset($_SESSION["borrador_compra_" . $id_pedido]);
    $urlVolver = "verPedidoProveedor.php?id=" . $id_pedido;
    $mensajeError = "EL PEDIDO " . $ped->numero . " YA ESTÁ " . strtoupper($ped->textoEstado()) . " Y NO SE PUEDE EDITAR";
    include "vistas/verError.php";
    exit();
}

// Cada pedido que se edita tiene su propio borrador en la sesión: "borrador_compra_3"
$clave = "borrador_compra_" . $id_pedido;
if (isset($_GET['cargar']) || !isset($_SESSION[$clave])){
    $_SESSION[$clave] = cargarBorradorCompra($ped, $ac->getLineasPedidoProveedor($id_pedido));
    if (isset($_GET['cargar'])){
        header("Location: editarPedidoProveedor.php?id=" . $id_pedido);   // quito ?cargar de la URL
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
        header("Location: verPedidoProveedor.php?id=" . $id_pedido);
        exit();
    }

    // 1. GUARDAR EN EL BORRADOR TODO LO ESCRITO
    recogerFormulario($borrador, $_POST);

    if ($accion == "guardar"){
        // 2a. GUARDAR LOS CAMBIOS EN LA BD
        $errores = validarBorradorCompra($borrador);

        if (count($errores) == 0){
            $totales = calcularTotales($borrador['lineas']);

            if ($ac->actualizarPedidoProveedor($id_pedido, $borrador, $totales['total'])){
                unset($_SESSION[$clave]);
                header("Location: verPedidoProveedor.php?id=" . $id_pedido . "&editado=ok");
                exit();
            }
            $errores[] = "No se han podido guardar los cambios. Puede que el pedido ya se haya enviado";
        }

    } else {
        // 2b. EJECUTAR EL BOTÓN PULSADO
        $errores = procesarAccion($accion, $borrador, $ac, $_POST, "precio_compra");
    }

    $_SESSION[$clave] = $borrador;

    if (count($errores) == 0){
        $ancla = in_array($accion, ["elegir_proveedor", "cambiar_proveedor"]) ? "#proveedor" : "#lineas";
        header("Location: editarPedidoProveedor.php?id=" . $id_pedido . $ancla);
        exit();
    }

    $nuevo = camposNuevos($_POST);
}

// Datos para la vista
$tproveedores = $ac->buscarProveedores("");
$tproductos = $ac->getProductos();
$totales = calcularTotales($borrador['lineas']);

// Textos del editor común (vistas/editorDocumento.php)
$editor = ["documento" => "pedido a proveedor", "numero" => $ped->numero,
           "urlVolver" => "verPedidoProveedor.php?id=" . $id_pedido, "textoVolver" => "Volver al pedido", "conValidez" => false];
$titulo = "Editar pedido " . $ped->numero;
include "vistas/editorDocumento.php";
