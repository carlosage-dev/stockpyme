<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidosProveedor.php";

// El id viene en la URL: borrarPedidoProveedor.php?id=3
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

// Solo se borran los borradores: un pedido enviado ya lo tiene el proveedor (se cancelará)
if (!$ped->esBorrador()){
    $urlVolver = "verPedidoProveedor.php?id=" . $id_pedido;
    $mensajeError = "NO SE PUEDE BORRAR EL PEDIDO " . $ped->numero . " PORQUE YA ESTÁ " . strtoupper($ped->textoEstado());
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // POST: el usuario ha confirmado, borramos (las líneas se borran solas: ON DELETE CASCADE)
    if ($ac->borrarPedidoProveedor($id_pedido)){
        unset($_SESSION["borrador_compra_" . $id_pedido]);   // por si se estaba editando
        header("Location: pedidosProveedor.php?borrado=ok");
        exit();
    }
    $mensajeError = "NO SE HA PODIDO BORRAR EL PEDIDO";
    include "vistas/verError.php";
    exit();
}

// GET: pedimos confirmación antes de borrar
$titulo = "Borrar pedido " . $ped->numero;
include "vistas/confirmarBorradoPedidoProveedor.php";
