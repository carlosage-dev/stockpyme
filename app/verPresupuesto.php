<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "presupuestos.php";

// El id viene en la URL: verPresupuesto.php?id=3
$id_presupuesto = $_GET['id'] ?? "";

if (!ctype_digit($id_presupuesto)){
    $mensajeError = "PRESUPUESTO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$pre = $ac->getPresupuesto($id_presupuesto);

if (!$pre){
    $mensajeError = "NO EXISTE NINGÚN PRESUPUESTO CON ESE ID";
    include "vistas/verError.php";
    exit();
}

$lineas = $ac->getLineasPresupuesto($id_presupuesto);
$totales = calcularTotales($lineas);

$mensaje = "";
if (isset($_GET['nuevo'])){
    $mensaje = "Presupuesto " . $pre->numero . " guardado correctamente";
}
if (isset($_GET['editado'])){
    $mensaje = "Cambios guardados correctamente";
}
if (isset($_GET['estado'])){
    $mensaje = "Estado cambiado a \"" . $pre->estado . "\"";
}
if (isset($_GET['pedidoBorrado'])){
    $mensaje = "Pedido borrado. Este presupuesto vuelve a tener activa la opción \"Enviar a pedido\"";
}

// ¿Hay cambios a medias sin guardar de este presupuesto?
$hayCambiosSinGuardar = isset($_SESSION["borrador_presupuesto_" . $id_presupuesto]) && !$pre->estaCerrado();

$titulo = "Presupuesto " . $pre->numero;
include "vistas/verPresupuesto.php";
