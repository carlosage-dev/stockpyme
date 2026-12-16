<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "validacionCliente.php";

$ac = AccesoDatos::initModelo();

// Valores del formulario (vacíos la primera vez que se abre)
$nombre = "";
$tipo = "empresa";
$nif = "";
$email = "";
$telefono = "";
$direccion = "";
$errores = [];
$modoEdicion = false;

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS
    $nombre = trim($_POST['nombre'] ?? "");
    $tipo = $_POST['tipo'] ?? "";
    $nif = limpiarNif(trim($_POST['nif'] ?? ""));
    $email = trim($_POST['email'] ?? "");
    $telefono = trim($_POST['telefono'] ?? "");
    $direccion = trim($_POST['direccion'] ?? "");

    // 2. VALIDAR
    $errores = validarCliente($ac, $nombre, $tipo, $nif, $email, $telefono, $direccion);

    // 3. SI NO HAY ERRORES, GUARDAR
    if (count($errores) == 0){
        $cli = new Cliente();
        $cli->nombre = $nombre;
        $cli->tipo = $tipo;
        // Los campos opcionales vacíos se guardan como NULL (el NIF tiene que ser NULL por el UNIQUE)
        $cli->nif = ($nif == "") ? null : $nif;
        $cli->email = ($email == "") ? null : $email;
        $cli->telefono = ($telefono == "") ? null : $telefono;
        $cli->direccion = ($direccion == "") ? null : $direccion;

        if ($ac->insertarCliente($cli)){
            header("Location: clientes.php?alta=ok");
            exit();
        }
        $errores[] = "No se ha podido guardar el cliente";
    }
}

$titulo = "Nuevo cliente";
include "vistas/formCliente.php";
