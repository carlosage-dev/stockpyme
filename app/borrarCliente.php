<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "clientes.php";

// El id del cliente viene en la URL: borrarCliente.php?id=3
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

// Si tiene presupuestos no se borra: su ficha es donde se consultan
$numPresupuestos = count($ac->getPresupuestosCliente($id_cliente));
if ($numPresupuestos > 0){
    $mensajeError = "NO SE PUEDE BORRAR A " . $cli->nombre . " PORQUE TIENE " . $numPresupuestos . " PRESUPUESTO(S)";
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // POST: el usuario ha confirmado, borramos
    if ($ac->borrarCliente($id_cliente)){
        header("Location: clientes.php?borrado=ok");
        exit();
    }
    $mensajeError = "NO SE HA PODIDO BORRAR EL CLIENTE";
    include "vistas/verError.php";
    exit();
}

// GET: pedimos confirmación antes de borrar
$titulo = "Borrar cliente";
include "vistas/confirmarBorradoCliente.php";
