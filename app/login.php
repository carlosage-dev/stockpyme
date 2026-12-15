<?php
require_once "modelo/AccesoDatos.php";
session_start();

// Si ya ha iniciado sesión, no tiene sentido volver a ver el login
if (isset($_SESSION['id_usuario'])){
    header("Location: productos.php");
    exit();
}

$email = "";
$mensajeError = "";

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    $email = strtolower(trim($_POST['email'] ?? ""));
    $password = $_POST['password'] ?? "";

    $ac = AccesoDatos::initModelo();
    $usu = $ac->getUsuarioPorEmail($email);

    if ($usu && password_verify($password, $usu->password_hash)){
        // LOGIN CORRECTO: nuevo id de sesión y guardamos los datos del usuario
        session_regenerate_id(true);
        $_SESSION['id_usuario'] = $usu->id_usuario;
        $_SESSION['nombre'] = $usu->nombre;
        $_SESSION['rol'] = $usu->rol;
        header("Location: productos.php");
        exit();
    }

    // El mismo mensaje tanto si falla el email como la contraseña
    $mensajeError = "Email o contraseña incorrectos";
}

$titulo = "Iniciar sesión";
include "vistas/formLogin.php";
