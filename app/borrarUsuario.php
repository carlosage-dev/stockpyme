<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
soloAdmin();

$ac = AccesoDatos::initModelo();
$urlVolver = "usuarios.php";

// El id viene en la URL: borrarUsuario.php?id=3
$id_usuario = $_GET['id'] ?? "";

if (!ctype_digit($id_usuario)){
    $mensajeError = "USUARIO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$usu = $ac->getUsuario($id_usuario);

if (!$usu){
    $mensajeError = "NO EXISTE NINGÚN USUARIO CON ESE ID";
    include "vistas/verError.php";
    exit();
}

// Uno no se puede borrar a sí mismo (se quedaría fuera en mitad de la sesión)
if ($usu->id_usuario == $_SESSION['id_usuario']){
    $mensajeError = "NO TE PUEDES BORRAR A TI MISMO. Pídeselo a otro administrador";
    include "vistas/verError.php";
    exit();
}

// Siempre tiene que quedar al menos un administrador
if ($usu->rol == "admin" && $ac->contarAdmins() <= 1){
    $mensajeError = "NO SE PUEDE BORRAR AL ÚNICO ADMINISTRADOR";
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // POST: confirmado. Lo que hizo (movimientos, documentos...) se queda, sin usuario
    if ($ac->borrarUsuario($id_usuario)){
        header("Location: usuarios.php?borrado=ok");
        exit();
    }
    $mensajeError = "NO SE HA PODIDO BORRAR EL USUARIO";
    include "vistas/verError.php";
    exit();
}

// GET: pedimos confirmación antes de borrar
$titulo = "Borrar usuario";
include "vistas/confirmarBorradoUsuario.php";
