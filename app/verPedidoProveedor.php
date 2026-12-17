<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidosProveedor.php";

// El id viene en la URL: verPedidoProveedor.php?id=3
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

$lineas = $ac->getLineasPedidoProveedor($id_pedido);
$totales = calcularTotales($lineas);

$mensaje = "";
if (isset($_GET['nuevo'])){
    $mensaje = "Pedido " . $ped->numero . " guardado como borrador. Cuando se lo mandes al proveedor, márcalo como enviado";
}
if (isset($_GET['editado'])){
    $mensaje = "Cambios guardados correctamente";
}
if (isset($_GET['enviado'])){
    $mensaje = "Pedido " . $ped->numero . " marcado como enviado al proveedor";
}

// ¿Hay cambios a medias sin guardar de este pedido?
$hayCambiosSinGuardar = isset($_SESSION["borrador_compra_" . $id_pedido]) && $ped->esBorrador();

$titulo = "Pedido " . $ped->numero;
include "vistas/verPedidoProveedor.php";
