<?php
// SE INCLUYE AL PRINCIPIO DE TODAS LAS PÁGINAS PRIVADAS
// Si no hay ningún usuario en la sesión, lo mandamos al login
session_start();

if (!isset($_SESSION['id_usuario'])){
    header("Location: login.php");
    exit();
}
