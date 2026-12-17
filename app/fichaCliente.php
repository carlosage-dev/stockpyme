<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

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

// Sus presupuestos (todos) y sus pedidos (de verdad, de la tabla pedidos_cliente)
$tpresupuestos = $ac->getPresupuestosCliente($id_cliente);
$tpedidos = $ac->getPedidosDeCliente($id_cliente);
$tfacturas = $ac->getFacturasDeCliente($id_cliente);

// Para las tarjetas del resumen
$presupuestosAbiertos = 0;    // borrador o enviado: esperando respuesta del cliente
foreach ($tpresupuestos as $pre){
    if (!$pre->estaCerrado()){
        $presupuestosAbiertos++;
    }
}
$totalPedidos = 0;            // importe de sus pedidos (sin contar los cancelados)
foreach ($tpedidos as $ped){
    if ($ped->estado != "cancelado"){
        $totalPedidos += $ped->total;
    }
}

$pendienteCobro = 0;          // lo que todavía nos debe (facturas sin cobrar)
foreach ($tfacturas as $fac){
    if (!$fac->estaCobrada()){
        $pendienteCobro += $fac->total;
    }
}

$mensaje = "";
if (isset($_GET['editado'])){
    $mensaje = "Cliente modificado correctamente";
}

$titulo = $cli->nombre;
include "vistas/verFichaCliente.php";
