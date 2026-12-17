<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
soloAdmin();

$ac = AccesoDatos::initModelo();
$tusuarios = $ac->getUsuarios();

// Mensajes después de alta, edición o borrado
$mensaje = "";
if (isset($_GET['alta'])){
    $mensaje = "Usuario creado correctamente. Ya puede iniciar sesión con su email y su contraseña";
}
if (isset($_GET['editado'])){
    $mensaje = "Usuario modificado correctamente";
}
if (isset($_GET['borrado'])){
    $mensaje = "Usuario borrado correctamente";
}

$titulo = "Usuarios";
include "vistas/verUsuarios.php";
