<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
soloAdmin();    // los empleados no pueden crear, cambiar ni borrar productos

$ac = AccesoDatos::initModelo();

// El id del producto viene en la URL: borrarProducto.php?id=3
$id_producto = $_GET['id'] ?? "";

if (!ctype_digit($id_producto)){
    $mensajeError = "PRODUCTO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$pro = $ac->getProducto($id_producto);

if (!$pro){
    $mensajeError = "NO EXISTE NINGÚN PRODUCTO CON ESE ID";
    include "vistas/verError.php";
    exit();
}

// Si tiene movimientos, presupuestos o pedidos no se borra, para no perder el historial
if ($ac->tieneHistorial($id_producto)){
    $mensajeError = "NO SE PUEDE BORRAR " . $pro->codigo . " PORQUE TIENE MOVIMIENTOS, PRESUPUESTOS O PEDIDOS ASOCIADOS";
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // POST: el usuario ha confirmado, borramos
    if ($ac->borrarProducto($id_producto)){
        borrarFotoProducto($pro->foto);     // y su foto del disco, si tenía
        header("Location: productos.php?borrado=ok");
        exit();
    }
    $mensajeError = "NO SE HA PODIDO BORRAR EL PRODUCTO";
    include "vistas/verError.php";
    exit();
}

// GET: pedimos confirmación antes de borrar
$titulo = "Borrar producto " . $pro->codigo;
include "vistas/confirmarBorrado.php";
