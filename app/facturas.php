<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();

// FILTROS: vienen por GET en la URL (facturas.php?buscar=gomez&estado=vencida)
$buscar = trim($_GET['buscar'] ?? "");
$estado = $_GET['estado'] ?? "";
if (!in_array($estado, ["pendiente", "vencida", "cobrada"])){
    $estado = "";     // cualquier otro valor = todas
}
$filtros = ["buscar" => $buscar, "estado" => $estado];

$tfacturas = $ac->buscarFacturas($buscar, $estado);

// Pestañas: cuántas hay de cada estado (con la búsqueda aplicada)
$totalesEstado = $ac->contarFacturasPorEstado($buscar);
$totalFacturas = array_sum($totalesEstado);

// Tarjetas de arriba (sin filtros): pendiente de cobro, vencido y facturado este mes
$resumen = $ac->resumenFacturas();

$titulo = "Facturas";
include "vistas/verFacturas.php";
