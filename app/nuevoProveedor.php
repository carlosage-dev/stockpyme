<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "validacionProveedor.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();

// Valores del formulario (vacíos la primera vez que se abre)
$nombre = "";
$cif = "";
$contacto = "";
$email = "";
$telefono = "";
$direccion = "";
$errores = [];
$modoEdicion = false;

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS (limpiarNif quita espacios, guiones y puntos del CIF)
    $nombre = trim($_POST['nombre'] ?? "");
    $cif = limpiarNif(trim($_POST['cif'] ?? ""));
    $contacto = trim($_POST['contacto'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $telefono = trim($_POST['telefono'] ?? "");
    $direccion = trim($_POST['direccion'] ?? "");

    // 2. VALIDAR
    $errores = validarProveedor($ac, $nombre, $cif, $contacto, $email, $telefono, $direccion);

    // 3. SI NO HAY ERRORES, GUARDAR (los campos opcionales vacíos van como NULL)
    if (count($errores) == 0){
        $prov = new Proveedor();
        $prov->nombre = $nombre;
        $prov->cif = $cif;
        $prov->contacto = ($contacto == "") ? null : $contacto;
        $prov->email = ($email == "") ? null : $email;
        $prov->telefono = ($telefono == "") ? null : $telefono;
        $prov->direccion = ($direccion == "") ? null : $direccion;

        if ($ac->insertarProveedor($prov)){
            header("Location: proveedores.php?alta=ok");
            exit();
        }
        $errores[] = "No se ha podido guardar el proveedor";
    }
}

$titulo = "Nuevo proveedor";
include "vistas/formProveedor.php";
