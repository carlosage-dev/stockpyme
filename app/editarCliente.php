<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "validacionCliente.php";

$ac = AccesoDatos::initModelo();
$errores = [];
$modoEdicion = true;
$urlVolver = "clientes.php";

// El id del cliente viene en la URL: editarCliente.php?id=3
$id_cliente = $_GET['id'] ?? "";

if (!ctype_digit($id_cliente)){
    $mensajeError = "CLIENTE NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$cli = $ac->getCliente($id_cliente);

if (!$cli){
    $mensajeError = "NO EXISTE NINGÚN CLIENTE CON ESE ID";
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS
    $nombre = trim($_POST['nombre'] ?? "");
    $tipo = $_POST['tipo'] ?? "";
    $nif = limpiarNif(trim($_POST['nif'] ?? ""));
    $email = trim($_POST['email'] ?? "");
    $telefono = trim($_POST['telefono'] ?? "");
    $direccion = trim($_POST['direccion'] ?? "");

    // 2. VALIDAR (le paso el id para que no se compare el NIF consigo mismo)
    $errores = validarCliente($ac, $nombre, $tipo, $nif, $email, $telefono, $direccion, $id_cliente);

    // 3. SI NO HAY ERRORES, GUARDAR LOS CAMBIOS
    if (count($errores) == 0){
        $cli->nombre = $nombre;
        $cli->tipo = $tipo;
        $cli->nif = ($nif == "") ? null : $nif;
        $cli->email = ($email == "") ? null : $email;
        $cli->telefono = ($telefono == "") ? null : $telefono;
        $cli->direccion = ($direccion == "") ? null : $direccion;

        if ($ac->modificarCliente($cli)){
            header("Location: fichaCliente.php?id=" . $cli->id_cliente . "&editado=ok");
            exit();
        }
        $errores[] = "No se han podido guardar los cambios";
    }

} else {
    // GET: relleno el formulario con los datos actuales (los NULL pasan a "")
    $nombre = $cli->nombre;
    $tipo = $cli->tipo;
    $nif = ($cli->nif == null) ? "" : $cli->nif;
    $email = ($cli->email == null) ? "" : $cli->email;
    $telefono = ($cli->telefono == null) ? "" : $cli->telefono;
    $direccion = ($cli->direccion == null) ? "" : $cli->direccion;
}

$titulo = "Editar cliente";
include "vistas/formCliente.php";
