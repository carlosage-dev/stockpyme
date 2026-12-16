<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "presupuestos.php";

// El id viene en la URL: borrarPresupuesto.php?id=3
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

// Si se ha enviado a pedido no se borra (la BD tampoco lo dejaría: ON DELETE RESTRICT)
if ($pre->tienePedido()){
    $mensajeError = "NO SE PUEDE BORRAR " . $pre->numero . " PORQUE YA TIENE EL PEDIDO " . $pre->numero_pedido;
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // POST: el usuario ha confirmado, borramos (las líneas se borran solas: ON DELETE CASCADE)
    if ($ac->borrarPresupuesto($id_presupuesto)){
        unset($_SESSION["borrador_presupuesto_" . $id_presupuesto]);   // por si se estaba editando
        header("Location: presupuestos.php?borrado=ok");
        exit();
    }
    $mensajeError = "NO SE HA PODIDO BORRAR EL PRESUPUESTO";
    include "vistas/verError.php";
    exit();
}

// GET: pedimos confirmación antes de borrar
$titulo = "Borrar presupuesto " . $pre->numero;
include "vistas/confirmarBorradoPresupuesto.php";
