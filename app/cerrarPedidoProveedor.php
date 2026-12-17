<?php
// CERRAR CON FALTAS o CANCELAR un pedido a proveedor (pide confirmación antes)
//   cerrarPedidoProveedor.php?id=3&accion=cerrar    -> "parcial" pasa a "cerrado": lo que falta ya no se espera
//   cerrarPedidoProveedor.php?id=3&accion=cancelar  -> "enviado" pasa a "cancelado": no ha llegado nada
// Ninguno de los dos toca el stock: lo recibido se queda, y lo que no ha llegado nunca entró
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidosProveedor.php";

$id_pedido = $_GET['id'] ?? "";
$accion = $_GET['accion'] ?? "";

if (!ctype_digit($id_pedido) || !in_array($accion, ["cerrar", "cancelar"])){
    $mensajeError = "PETICIÓN NO VÁLIDA";
    include "vistas/verError.php";
    exit();
}

$ped = $ac->getPedidoProveedor($id_pedido);

if (!$ped){
    $mensajeError = "NO EXISTE NINGÚN PEDIDO A PROVEEDOR CON ESE ID";
    include "vistas/verError.php";
    exit();
}

$urlVolver = "verPedidoProveedor.php?id=" . $id_pedido;
$esCierre = ($accion == "cerrar");

// ¿Se puede hacer en el estado en que está?
if (($esCierre && !$ped->puedeCerrarse()) || (!$esCierre && !$ped->puedeCancelarse())){
    $mensajeError = $esCierre
        ? "SOLO SE PUEDEN CERRAR CON FALTAS LOS PEDIDOS RECIBIDOS EN PARTE"
        : "SOLO SE PUEDEN CANCELAR LOS PEDIDOS ENVIADOS DE LOS QUE NO HA LLEGADO NADA";
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // El estado esperado va en el UPDATE: si alguien lo ha cambiado mientras, no se toca
    $hecho = $esCierre
        ? $ac->cambiarEstadoPedidoProveedor($id_pedido, "parcial", "cerrado")
        : $ac->cambiarEstadoPedidoProveedor($id_pedido, "enviado", "cancelado");

    if ($hecho){
        header("Location: verPedidoProveedor.php?id=" . $id_pedido . ($esCierre ? "&cerrado=ok" : "&cancelado=ok"));
        exit();
    }
    $mensajeError = "NO SE HA PODIDO CAMBIAR EL ESTADO DEL PEDIDO. PUEDE QUE HAYA CAMBIADO MIENTRAS TANTO";
    include "vistas/verError.php";
    exit();
}

// GET: lo que no va a llegar (para enseñarlo en la confirmación de "Cerrar con faltas")
$faltas = [];
foreach ($ac->getLineasPedidoProveedor($id_pedido) as $linea){
    if ($linea['tipo'] == "producto" && $linea['cantidad_recibida'] < $linea['cantidad']){
        $linea['falta'] = $linea['cantidad'] - $linea['cantidad_recibida'];
        $faltas[] = $linea;
    }
}

$titulo = ($esCierre ? "Cerrar con faltas " : "Cancelar ") . $ped->numero;
include "vistas/confirmarCierrePedidoProveedor.php";
