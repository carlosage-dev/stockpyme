<?php
require_once "modelo/AccesoDatos.php";

$ac = AccesoDatos::initModelo();
$tproductos = $ac->getProductos();

$titulo = "Productos";
include "vistas/verProductos.php";