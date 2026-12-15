<?php
// CREA UN USUARIO ADMINISTRADOR DESDE LA TERMINAL
// Uso (desde la carpeta stockpyme):  php scripts/crearAdmin.php

// Este script NO se puede abrir desde el navegador
if (php_sapi_name() != "cli"){
    exit("Este script solo se puede ejecutar desde la terminal");
}

require_once __DIR__ . "/../app/modelo/AccesoDatos.php";

echo "=== CREAR ADMINISTRADOR DE STOCKPYME ===\n";

echo "Nombre: ";
$nombre = trim(fgets(STDIN));

echo "Email: ";
$email = strtolower(trim(fgets(STDIN)));

echo "Contraseña (mínimo 8 caracteres): ";
$password = trim(fgets(STDIN));

// VALIDAR
if ($nombre == ""){
    exit("ERROR: el nombre es obligatorio\n");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)){
    exit("ERROR: el email no es válido\n");
}

if (strlen($password) < 8){
    exit("ERROR: la contraseña debe tener al menos 8 caracteres\n");
}

$ac = AccesoDatos::initModelo();

if ($ac->getUsuarioPorEmail($email)){
    exit("ERROR: ya existe un usuario con ese email\n");
}

// GUARDAR (nunca la contraseña tal cual: solo su hash)
$usu = new Usuario();
$usu->nombre = $nombre;
$usu->email = $email;
$usu->password_hash = password_hash($password, PASSWORD_DEFAULT);
$usu->rol = "admin";

if ($ac->insertarUsuario($usu)){
    echo "Administrador creado correctamente\n";
} else {
    echo "ERROR: no se ha podido crear el usuario\n";
}