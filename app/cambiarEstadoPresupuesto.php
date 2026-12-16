<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "presupuestos.php";

// Solo por POST: cambiar el estado modifica datos (y sesion.php ya ha comprobado el token CSRF)
if ($_SERVER['REQUEST_METHOD'] != "POST"){
    header("Location: presupuestos.php");
    exit();
}

$id_presupuesto = $_POST['id_presupuesto'] ?? "";
$estado = $_POST['estado'] ?? "";

if (!ctype_digit($id_presupuesto) || !in_array($estado, ["borrador", "enviado", "aceptado", "rechazado"])){
    $mensajeError = "DATOS NO VÁLIDOS";
    include "vistas/verError.php";
    exit();
}

$pre = $ac->getPresupuesto($id_presupuesto);

if (!$pre){
    $mensajeError = "NO EXISTE NINGÚN PRESUPUESTO CON ESE ID";
    include "vistas/verError.php";
    exit();
}

// Si ya tiene pedido, se queda "aceptado": primero habría que borrar el pedido
if ($pre->tienePedido()){
    $mensajeError = "EL PRESUPUESTO " . $pre->numero . " YA TIENE EL PEDIDO " . $pre->numero_pedido . ". PARA CAMBIAR SU ESTADO, BORRA ANTES EL PEDIDO";
    include "vistas/verError.php";
    exit();
}

if ($ac->cambiarEstadoPresupuesto($id_presupuesto, $estado)){
    header("Location: verPresupuesto.php?id=" . $id_presupuesto . "&estado=ok");
    exit();
}

$mensajeError = "NO SE HA PODIDO CAMBIAR EL ESTADO";
include "vistas/verError.php";
