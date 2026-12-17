<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "validacionProveedor.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$errores = [];
$modoEdicion = true;
$urlVolver = "proveedores.php";

// El id del proveedor viene en la URL: editarProveedor.php?id=3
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

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS
    $nombre = trim($_POST['nombre'] ?? "");
    $cif = limpiarNif(trim($_POST['cif'] ?? ""));
    $contacto = trim($_POST['contacto'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $telefono = trim($_POST['telefono'] ?? "");
    $direccion = trim($_POST['direccion'] ?? "");

    // 2. VALIDAR (le paso el id para que no se compare el CIF consigo mismo)
    $errores = validarProveedor($ac, $nombre, $cif, $contacto, $email, $telefono, $direccion, $id_proveedor);

    // 3. SI NO HAY ERRORES, GUARDAR LOS CAMBIOS
    if (count($errores) == 0){
        $prov->nombre = $nombre;
        $prov->cif = $cif;
        $prov->contacto = ($contacto == "") ? null : $contacto;
        $prov->email = ($email == "") ? null : $email;
        $prov->telefono = ($telefono == "") ? null : $telefono;
        $prov->direccion = ($direccion == "") ? null : $direccion;

        if ($ac->modificarProveedor($prov)){
            header("Location: fichaProveedor.php?id=" . $prov->id_proveedor . "&editado=ok");
            exit();
        }
        $errores[] = "No se han podido guardar los cambios";
    }

} else {
    // GET: relleno el formulario con los datos actuales (los NULL pasan a "")
    $nombre = $prov->nombre;
    $cif = $prov->cif;
    $contacto = ($prov->contacto == null) ? "" : $prov->contacto;
    $email = ($prov->email == null) ? "" : $prov->email;
    $telefono = ($prov->telefono == null) ? "" : $prov->telefono;
    $direccion = ($prov->direccion == null) ? "" : $prov->direccion;
}

$titulo = "Editar proveedor";
include "vistas/formProveedor.php";
