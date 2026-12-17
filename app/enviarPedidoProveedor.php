<?php
// MARCAR COMO ENVIADO: el pedido deja de ser un borrador (ya no se edita ni se borra)
// y queda esperando la mercancía. El envío de verdad lo hace el usuario (por ejemplo,
// mandando el PDF por correo); aquí solo se apunta que ya se ha hecho.
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidosProveedor.php";

// Solo por POST: cambia datos (y sesion.php ya ha comprobado el token CSRF)
if ($_SERVER['REQUEST_METHOD'] != "POST"){
    header("Location: pedidosProveedor.php");
    exit();
}

$id_pedido = $_POST['id_pedido_proveedor'] ?? "";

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

$urlVolver = "verPedidoProveedor.php?id=" . $id_pedido;

if (!$ped->esBorrador()){
    $mensajeError = "EL PEDIDO " . $ped->numero . " YA ESTABA " . strtoupper($ped->textoEstado());
    include "vistas/verError.php";
    exit();
}

if ($ac->marcarPedidoProveedorEnviado($id_pedido)){
    // Si había cambios sin guardar en el editor, se descartan (ya no se podrá editar)
    unset($_SESSION["borrador_compra_" . $id_pedido]);
    header("Location: verPedidoProveedor.php?id=" . $id_pedido . "&enviado=ok");
    exit();
}

$mensajeError = "NO SE HA PODIDO MARCAR EL PEDIDO COMO ENVIADO";
include "vistas/verError.php";
