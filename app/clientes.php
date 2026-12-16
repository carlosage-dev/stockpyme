<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";

$ac = AccesoDatos::initModelo();

// FILTROS: vienen por GET en la URL (clientes.php?buscar=perez&tipo=empresa)
$buscar = trim($_GET['buscar'] ?? "");
$tipo = $_GET['tipo'] ?? "";
if (!in_array($tipo, ["empresa", "particular"])){
    $tipo = "";     // cualquier otro valor = todos
}
$filtros = ["buscar" => $buscar, "tipo" => $tipo];

$tclientes = $ac->buscarClientes($buscar, $tipo);

// Para las pestañas: cuántos clientes de cada tipo coinciden con la búsqueda
$totalesTipo = $ac->contarClientesPorTipo($buscar);
$totalClientes = $totalesTipo['empresa'] + $totalesTipo['particular'];

// Mensajes después de alta, edición o borrado
$mensaje = "";
if (isset($_GET['alta'])){
    $mensaje = "Cliente dado de alta correctamente";
}
if (isset($_GET['editado'])){
    $mensaje = "Cliente modificado correctamente";
}
if (isset($_GET['borrado'])){
    $mensaje = "Cliente borrado correctamente";
}

$titulo = "Clientes";
include "vistas/verClientes.php";
