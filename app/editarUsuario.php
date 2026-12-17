<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "validacionUsuario.php";
soloAdmin();

$ac = AccesoDatos::initModelo();
$urlVolver = "usuarios.php";
$errores = [];
$modoEdicion = true;

// El id viene en la URL: editarUsuario.php?id=3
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

// ¿Se está editando a sí mismo? Entonces no puede cambiarse el rol
// (si se quitara el de administrador, se quedaría fuera de esta pantalla)
$esUnoMismo = ($usu->id_usuario == $_SESSION['id_usuario']);

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS
    $nombre = trim($_POST['nombre'] ?? "");
    $email = strtolower(trim($_POST['email'] ?? ""));
    $rol = $esUnoMismo ? $usu->rol : ($_POST['rol'] ?? "");
    $password = $_POST['password'] ?? "";
    $password2 = $_POST['password2'] ?? "";

    // 2. VALIDAR (le paso el id para que no compare el email consigo mismo)
    $errores = validarUsuario($ac, $nombre, $email, $rol, $password, $password2, false, $id_usuario);

    // Siempre tiene que quedar al menos un administrador
    if ($usu->rol == "admin" && $rol == "empleado" && $ac->contarAdmins() <= 1){
        $errores[] = "Es el único administrador: no puede pasar a empleado";
    }

    // 3. SI NO HAY ERRORES, GUARDAR LOS CAMBIOS
    if (count($errores) == 0){
        $usu->nombre = $nombre;
        $usu->email = $email;
        $usu->rol = $rol;
        // Contraseña en blanco = se queda la que tenía
        $usu->password_hash = ($password == "") ? "" : password_hash($password, PASSWORD_DEFAULT);

        if ($ac->modificarUsuario($usu)){
            header("Location: usuarios.php?editado=ok");
            exit();
        }
        $errores[] = "No se han podido guardar los cambios";
    }

} else {
    // GET: relleno el formulario con los datos actuales (la contraseña nunca se enseña)
    $nombre = $usu->nombre;
    $email = $usu->email;
    $rol = $usu->rol;
}

$titulo = "Editar usuario";
include "vistas/formUsuario.php";
