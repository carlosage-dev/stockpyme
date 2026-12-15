<?php
require_once "modelo/AccesoDatos.php";

$ac = AccesoDatos::initModelo();
$tproductos = $ac->getProductos();
$mensaje = "";
if (isset($_GET['alta'])){
    $mensaje = "Producto dado de alta correctamente";
}
$titulo = "Productos";
include "vistas/verProductos.php";