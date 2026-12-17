<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();

// BUSCADOR: viene por GET en la URL (proveedores.php?buscar=iluminacion)
$buscar = trim($_GET['buscar'] ?? "");

$tproveedores = $ac->buscarProveedores($buscar);

// Mensajes después de alta o borrado
$mensaje = "";
if (isset($_GET['alta'])){
    $mensaje = "Proveedor dado de alta correctamente";
}
if (isset($_GET['borrado'])){
    $mensaje = "Proveedor borrado correctamente";
}

$titulo = "Proveedores";
include "vistas/verProveedores.php";
