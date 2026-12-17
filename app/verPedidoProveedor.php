<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidosProveedor.php";

// El id viene en la URL: verPedidoProveedor.php?id=3
$id_pedido = $_GET['id'] ?? "";

if (!ctype_digit($id_pedido)){
    $mensajeError = "PEDIDO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$ped = $ac->getPedidoProveedor($id_pedido);

if (!$ped){
    $mensajeError = "NO EXISTE NINGÚN PEDIDO A PROVEEDOR CON ESE ID";
    include "vistas/verError.php";
    exit();
}

$lineas = $ac->getLineasPedidoProveedor($id_pedido);
$totales = calcularTotales($lineas);

$mensaje = "";
if (isset($_GET['nuevo'])){
    $mensaje = "Pedido " . $ped->numero . " guardado como borrador. Cuando se lo mandes al proveedor, márcalo como enviado";
}
if (isset($_GET['editado'])){
    $mensaje = "Cambios guardados correctamente";
}
if (isset($_GET['enviado'])){
    $mensaje = "Pedido " . $ped->numero . " marcado como enviado al proveedor";
}
// Vuelta de "Registrar recepción": recibido=recibido (ha llegado todo) o recibido=parcial (falta algo)
if (isset($_GET['recibido'])){
    $mensaje = "Recepción registrada: la mercancía ha entrado en el stock. "
             . ($_GET['recibido'] == "recibido" ? "El pedido ya está recibido completo" : "Todavía falta parte del pedido");
}
if (isset($_GET['cerrado'])){
    $mensaje = "Pedido " . $ped->numero . " cerrado con faltas: lo que faltaba ya no se espera";
}
if (isset($_GET['cancelado'])){
    $mensaje = "Pedido " . $ped->numero . " cancelado";
}

// Unidades que faltan por llegar (para la barra de estado)
$unidadesPendientes = 0;
foreach ($lineas as $linea){
    if ($linea['tipo'] == "producto"){
        $unidadesPendientes += $linea['cantidad'] - $linea['cantidad_recibida'];
    }
}

// Historial: las entradas de stock que se han hecho con este pedido
$recepciones = $ac->getRecepcionesPedidoProveedor($id_pedido);

// ¿Hay cambios a medias sin guardar de este pedido?
$hayCambiosSinGuardar = isset($_SESSION["borrador_compra_" . $id_pedido]) && $ped->esBorrador();

$titulo = "Pedido " . $ped->numero;
include "vistas/verPedidoProveedor.php";
