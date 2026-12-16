<?php
// ENVIAR A PEDIDO: crea un pedido nuevo (PED-xxxx) copiando un presupuesto ACEPTADO.
// El presupuesto NO se borra: queda enlazado con su pedido (pedidos_cliente.id_presupuesto)
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "presupuestos.php";

// Solo por POST: crea datos (y sesion.php ya ha comprobado el token CSRF)
if ($_SERVER['REQUEST_METHOD'] != "POST"){
    header("Location: presupuestos.php");
    exit();
}

$id_presupuesto = $_POST['id_presupuesto'] ?? "";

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

$urlVolver = "verPresupuesto.php?id=" . $id_presupuesto;

if ($pre->tienePedido()){
    $mensajeError = "EL PRESUPUESTO " . $pre->numero . " YA SE ENVIÓ A PEDIDO: " . $pre->numero_pedido;
    include "vistas/verError.php";
    exit();
}

if ($pre->estado != "aceptado"){
    $mensajeError = "SOLO SE PUEDEN ENVIAR A PEDIDO LOS PRESUPUESTOS ACEPTADOS";
    include "vistas/verError.php";
    exit();
}

// La comprobación de verdad se repite DENTRO de la transacción (con FOR UPDATE),
// por si alguien ha cambiado algo entre que se cargó la página y se pulsó el botón
$id_pedido = $ac->enviarPresupuestoAPedido($id_presupuesto, $_SESSION['id_usuario']);

if ($id_pedido){
    header("Location: verPedido.php?id=" . $id_pedido . "&enviado=ok");
    exit();
}

$mensajeError = "NO SE HA PODIDO CREAR EL PEDIDO. PUEDE QUE EL PRESUPUESTO YA TENGA UNO O HAYA CAMBIADO DE ESTADO";
include "vistas/verError.php";
