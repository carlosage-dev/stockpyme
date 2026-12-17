<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "documentos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();

// FILTROS: vienen por GET en la URL (pedidosProveedor.php?buscar=centro&estado=enviado)
$buscar = trim($_GET['buscar'] ?? "");
$estado = $_GET['estado'] ?? "";
if (!in_array($estado, ["borrador", "enviado", "parcial", "recibido", "cerrado", "cancelado"])){
    $estado = "";     // cualquier otro valor = todos
}
$filtros = ["buscar" => $buscar, "estado" => $estado];

$tpedidos = $ac->buscarPedidosProveedor($buscar, $estado);

// Para las pestañas: cuántos hay de cada estado (con la búsqueda aplicada)
$totalesEstado = $ac->contarPedidosProveedorPorEstado($buscar);
$totalPedidos = array_sum($totalesEstado);

// ¿Hay un pedido nuevo a medias en la sesión?
$hayBorrador = false;
if (isset($_SESSION['borrador_compra'])){
    $b = $_SESSION['borrador_compra'];
    $hayBorrador = (count($b['lineas']) > 0 || $b['id_proveedor'] != null);
}

$mensaje = "";
if (isset($_GET['descartado'])){
    $mensaje = "Se ha descartado el pedido que estabas haciendo";
}
if (isset($_GET['borrado'])){
    $mensaje = "Pedido borrado correctamente";
}

$titulo = "Pedidos a proveedor";
include "vistas/verPedidosProveedor.php";
