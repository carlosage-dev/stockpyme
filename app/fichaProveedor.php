<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$urlVolver = "proveedores.php";

// El id del proveedor viene en la URL: fichaProveedor.php?id=3
$id_proveedor = $_GET['id'] ?? "";

if (!ctype_digit($id_proveedor)){
    $mensajeError = "PROVEEDOR NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$prov = $ac->getProveedor($id_proveedor);

if (!$prov){
    $mensajeError = "NO EXISTE NINGÚN PROVEEDOR CON ESE ID";
    include "vistas/verError.php";
    exit();
}

// Sus pedidos y los productos que nos suministra
$tpedidos = $ac->getPedidosDeProveedor($id_proveedor);
$tproductos = $ac->getProductosDeProveedor($id_proveedor);

// Para las tarjetas del resumen
$esperandoMercancia = 0;      // pedidos enviados o recibidos en parte
foreach ($tpedidos as $ped){
    if ($ped->esperandoMercancia()){
        $esperandoMercancia++;
    }
}
$bajoMinimo = 0;              // productos suyos por debajo del mínimo
foreach ($tproductos as $pro){
    if ($pro->bajoMinimo()){
        $bajoMinimo++;
    }
}

$mensaje = "";
if (isset($_GET['editado'])){
    $mensaje = "Proveedor modificado correctamente";
}

$titulo = $prov->nombre;
include "vistas/verFichaProveedor.php";
