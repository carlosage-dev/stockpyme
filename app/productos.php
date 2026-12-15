<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";

$ac = AccesoDatos::initModelo();
$tproductos = $ac->getProductos();
$mensaje = "";
if (isset($_GET['alta'])){
    $mensaje = "Producto dado de alta correctamente";
}
if (isset($_GET['editado'])){
    $mensaje = "Producto modificado correctamente";
}
if (isset($_GET['borrado'])){
    $mensaje = "Producto borrado correctamente";
}
$titulo = "Productos";
include "vistas/verProductos.php";