<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$urlVolver = "proveedores.php";

// El id del proveedor viene en la URL: borrarProveedor.php?id=3
$id_proveedor = $_GET['id'] ?? "";

if (!ctype_digit($id_proveedor)){
    $mensajeError = "PROVEEDOR NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$prov = $ac->getProveedor($id_proveedor);

if (!$prov){
    $mensajeError = "NO EXISTE NINGÚN PROVEEDOR CON ESE ID";
    include "vistas/verError.php";
    exit();
}

// Si tiene pedidos no se borra (la BD tampoco lo dejaría: ON DELETE RESTRICT)
if ($prov->num_pedidos > 0){
    $urlVolver = "fichaProveedor.php?id=" . $id_proveedor;
    $mensajeError = "NO SE PUEDE BORRAR A " . $prov->nombre . " PORQUE TIENE " . $prov->num_pedidos . " PEDIDO(S)";
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // POST: el usuario ha confirmado. Sus productos se quedan sin proveedor habitual (ON DELETE SET NULL)
    if ($ac->borrarProveedor($id_proveedor)){
        header("Location: proveedores.php?borrado=ok");
        exit();
    }
    $mensajeError = "NO SE HA PODIDO BORRAR EL PROVEEDOR";
    include "vistas/verError.php";
    exit();
}

// GET: pedimos confirmación antes de borrar
$titulo = "Borrar proveedor";
include "vistas/confirmarBorradoProveedor.php";
