<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidos.php";

// El id viene en la URL: verPedido.php?id=3
$id_pedido = $_GET['id'] ?? "";

if (!ctype_digit($id_pedido)){
    $mensajeError = "PEDIDO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$ped = $ac->getPedidoCliente($id_pedido);

if (!$ped){
    $mensajeError = "NO EXISTE NINGÚN PEDIDO CON ESE ID";
    include "vistas/verError.php";
    exit();
}

$lineas = $ac->getLineasPedidoCliente($id_pedido);
$totales = calcularTotales($lineas);

$mensaje = "";
if (isset($_GET['nuevo'])){
    $mensaje = "Pedido " . $ped->numero . " guardado correctamente";
}
if (isset($_GET['enviado'])){
    $mensaje = "Presupuesto " . $ped->numero_presupuesto . " enviado a pedido: se ha creado el pedido " . $ped->numero;
}
if (isset($_GET['editado'])){
    $mensaje = "Cambios guardados correctamente";
}
// Vuelta de "Servir pedido": servido=servido (ha salido todo) o servido=parcial (falta algo)
if (isset($_GET['servido'])){
    $mensaje = "Entrega registrada: la mercancía ha salido del stock. "
             . ($_GET['servido'] == "servido" ? "El pedido ya está servido completo" : "Todavía falta parte del pedido");
}
if (isset($_GET['cancelado'])){
    $mensaje = "Pedido " . $ped->numero . " cancelado";
}

// Unidades de producto que faltan por servir (para la barra de estado)
$unidadesPendientes = 0;
foreach ($lineas as $linea){
    if ($linea['tipo'] == "producto"){
        $unidadesPendientes += (int) $linea['cantidad'] - (int) $linea['cantidad_servida'];
    }
}

// Historial: las salidas de stock que se han hecho con este pedido
$salidas = $ac->getSalidasPedidoCliente($id_pedido);

// ¿Hay cambios a medias sin guardar de este pedido?
$hayCambiosSinGuardar = isset($_SESSION["borrador_pedido_" . $id_pedido]) && $ped->estaPendiente();

$titulo = "Pedido " . $ped->numero;
include "vistas/verPedido.php";
