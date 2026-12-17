<?php
// CANCELAR un pedido de cliente (pide confirmación antes).
// Solo si está pendiente: si ya ha salido algo del almacén, no se puede cancelar.
// No toca el stock (no salió nada) y el pedido no se borra: se queda como "Cancelado"
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidos.php";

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

$urlVolver = "verPedido.php?id=" . $id_pedido;

if (!$ped->estaPendiente()){
    $mensajeError = "SOLO SE PUEDEN CANCELAR LOS PEDIDOS PENDIENTES (DE LOS QUE NO HA SALIDO NADA DEL ALMACÉN)";
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // El UPDATE lleva "estado = 'pendiente'": si alguien lo ha servido mientras, no se cancela
    if ($ac->cancelarPedidoCliente($id_pedido)){
        // Si tenía cambios a medias en el editor, ya no sirven
        unset($_SESSION["borrador_pedido_" . $id_pedido]);
        header("Location: verPedido.php?id=" . $id_pedido . "&cancelado=ok");
        exit();
    }
    $mensajeError = "NO SE HA PODIDO CANCELAR EL PEDIDO. PUEDE QUE HAYA CAMBIADO MIENTRAS TANTO";
    include "vistas/verError.php";
    exit();
}

$titulo = "Cancelar " . $ped->numero;
include "vistas/confirmarCancelarPedido.php";
