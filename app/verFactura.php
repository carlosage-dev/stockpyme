<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "facturas.php";

// El id viene en la URL: verFactura.php?id=3
$id_factura = $_GET['id'] ?? "";

if (!ctype_digit($id_factura)){
    $mensajeError = "FACTURA NO VÁLIDA";
    include "vistas/verError.php";
    exit();
}

$fac = $ac->getFactura($id_factura);

if (!$fac){
    $mensajeError = "NO EXISTE NINGUNA FACTURA CON ESE ID";
    include "vistas/verError.php";
    exit();
}

$lineas = $ac->getLineasFactura($id_factura);
$totales = calcularTotales($lineas);

$mensaje = "";
if (isset($_GET['nueva'])){
    $mensaje = "Factura " . $fac->numero . " creada. Ya no se puede cambiar ni borrar";
}
if (isset($_GET['cobrada'])){
    $mensaje = "Factura marcada como cobrada";
}
if (isset($_GET['pendiente'])){
    $mensaje = "Cobro deshecho: la factura vuelve a estar pendiente";
}

$titulo = "Factura " . $fac->numero;
include "vistas/verFactura.php";
