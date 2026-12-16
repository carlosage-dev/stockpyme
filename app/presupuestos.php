<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();

$tpresupuestos = $ac->getPresupuestos();

// ¿Hay un presupuesto a medias en la sesión?
$hayBorrador = false;
if (isset($_SESSION['borrador_presupuesto'])){
    $b = $_SESSION['borrador_presupuesto'];
    $hayBorrador = (count($b['lineas']) > 0 || $b['cliente_nombre'] != "");
}

$mensaje = "";
if (isset($_GET['descartado'])){
    $mensaje = "Se ha descartado el presupuesto que estabas haciendo";
}

$titulo = "Presupuestos";
include "vistas/verPresupuestos.php";
