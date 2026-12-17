<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidos.php";

// El id viene en la URL: borrarPedido.php?id=3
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

// Si ya se ha empezado a servir (Fase 7), ha movido stock: no se borra
if (!$ped->estaPendiente()){
    $mensajeError = "NO SE PUEDE BORRAR EL PEDIDO " . $ped->numero . " PORQUE ESTÁ " . mb_strtoupper($ped->textoEstado());
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // POST: el usuario ha confirmado, borramos (las líneas se borran solas: ON DELETE CASCADE)
    if ($ac->borrarPedidoCliente($id_pedido)){
        unset($_SESSION["borrador_pedido_" . $id_pedido]);   // por si se estaba editando

        // Si venía de un presupuesto, vuelvo a él: ahora tiene otra vez activo "Enviar a pedido"
        if ($ped->vieneDePresupuesto()){
            header("Location: verPresupuesto.php?id=" . $ped->id_presupuesto . "&pedidoBorrado=ok");
        } else {
            header("Location: pedidos.php?borrado=ok");
        }
        exit();
    }
    $mensajeError = "NO SE HA PODIDO BORRAR EL PEDIDO";
    include "vistas/verError.php";
    exit();
}

// GET: pedimos confirmación antes de borrar
$titulo = "Borrar pedido " . $ped->numero;
include "vistas/confirmarBorradoPedido.php";
