<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();

// FILTROS: vienen por GET en la URL (pedidos.php?buscar=gomez&estado=pendiente)
$buscar = trim($_GET['buscar'] ?? "");
$estado = $_GET['estado'] ?? "";
if (!in_array($estado, ["pendiente", "parcial", "servido", "cancelado"])){
    $estado = "";     // cualquier otro valor = todos
}
$filtros = ["buscar" => $buscar, "estado" => $estado];

$tpedidos = $ac->buscarPedidosCliente($buscar, $estado);

// Para las pestañas: cuántos hay de cada estado (con la búsqueda aplicada)
$totalesEstado = $ac->contarPedidosClientePorEstado($buscar);
$totalPedidos = array_sum($totalesEstado);

// ¿Hay un pedido nuevo a medias en la sesión?
$hayBorrador = false;
if (isset($_SESSION['borrador_pedido'])){
    $b = $_SESSION['borrador_pedido'];
    $hayBorrador = (count($b['lineas']) > 0 || $b['cliente_nombre'] != "");
}

$mensaje = "";
if (isset($_GET['descartado'])){
    $mensaje = "Se ha descartado el pedido que estabas haciendo";
}
if (isset($_GET['borrado'])){
    $mensaje = "Pedido borrado correctamente";
}

$titulo = "Pedidos de clientes";
include "vistas/verPedidos.php";
