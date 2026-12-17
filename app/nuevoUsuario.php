<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "validacionUsuario.php";
soloAdmin();

$ac = AccesoDatos::initModelo();

// Valores del formulario (vacíos la primera vez). Lo normal es dar de alta empleados
$nombre = "";
$email = "";
$rol = "empleado";
$errores = [];
$modoEdicion = false;
$esUnoMismo = false;

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS (las contraseñas no se recortan: un espacio también cuenta)
    $nombre = trim($_POST['nombre'] ?? "");
    $email = strtolower(trim($_POST['email'] ?? ""));
    $rol = $_POST['rol'] ?? "";
    $password = $_POST['password'] ?? "";
    $password2 = $_POST['password2'] ?? "";

    // 2. VALIDAR
    $errores = validarUsuario($ac, $nombre, $email, $rol, $password, $password2, true);

    // 3. SI NO HAY ERRORES, GUARDAR (nunca la contraseña tal cual: solo su hash)
    if (count($errores) == 0){
        $usu = new Usuario();
        $usu->nombre = $nombre;
        $usu->email = $email;
        $usu->rol = $rol;
        $usu->password_hash = password_hash($password, PASSWORD_DEFAULT);

        if ($ac->insertarUsuario($usu)){
            header("Location: usuarios.php?alta=ok");
            exit();
        }
        $errores[] = "No se ha podido crear el usuario";
    }
}

$titulo = "Nuevo usuario";
include "vistas/formUsuario.php";
