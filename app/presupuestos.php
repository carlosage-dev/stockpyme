<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();

// FILTROS: vienen por GET en la URL (presupuestos.php?buscar=perez&estado=enviado)
$buscar = trim($_GET['buscar'] ?? "");
$estado = $_GET['estado'] ?? "";
if (!in_array($estado, ["borrador", "enviado", "aceptado", "rechazado"])){
    $estado = "";     // cualquier otro valor = todos
}
$filtros = ["buscar" => $buscar, "estado" => $estado];

$tpresupuestos = $ac->buscarPresupuestos($buscar, $estado);

// Para las pestañas: cuántos hay de cada estado (con la búsqueda aplicada)
$totalesEstado = $ac->contarPresupuestosPorEstado($buscar);
$totalPresupuestos = array_sum($totalesEstado);

// ¿Hay un presupuesto nuevo a medias en la sesión?
$hayBorrador = false;
if (isset($_SESSION['borrador_presupuesto'])){
    $b = $_SESSION['borrador_presupuesto'];
    $hayBorrador = (count($b['lineas']) > 0 || $b['cliente_nombre'] != "");
}

$mensaje = "";
if (isset($_GET['descartado'])){
    $mensaje = "Se ha descartado el presupuesto que estabas haciendo";
}
if (isset($_GET['borrado'])){
    $mensaje = "Presupuesto borrado correctamente";
}

$titulo = "Presupuestos";
include "vistas/verPresupuestos.php";
