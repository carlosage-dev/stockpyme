<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "clientes.php";

// El id del cliente viene en la URL: fichaCliente.php?id=3
$id_cliente = $_GET['id'] ?? "";

if (!ctype_digit($id_cliente)){
    $mensajeError = "CLIENTE NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$cli = $ac->getCliente($id_cliente);

if (!$cli){
    $mensajeError = "NO EXISTE NINGÚN CLIENTE CON ESE ID";
    include "vistas/verError.php";
    exit();
}

// Separo sus presupuestos en dos listas:
//   pedidos     -> los que el cliente ha ACEPTADO
//   presupuestos -> el resto (borrador, enviado o rechazado)
$tpedidos = [];
$tpresupuestos = [];
$totalAceptado = 0;

foreach ($ac->getPresupuestosCliente($id_cliente) as $pre){
    if ($pre->estado == "aceptado"){
        $tpedidos[] = $pre;
        $totalAceptado += $pre->total;
    } else {
        $tpresupuestos[] = $pre;
    }
}

$mensaje = "";
if (isset($_GET['editado'])){
    $mensaje = "Cliente modificado correctamente";
}

$titulo = $cli->nombre;
include "vistas/verFichaCliente.php";
