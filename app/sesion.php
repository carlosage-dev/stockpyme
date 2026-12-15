<?php
// SE INCLUYE AL PRINCIPIO DE TODAS LAS PÁGINAS PRIVADAS
// Si no hay ningún usuario en la sesión, lo mandamos al login
session_start();

if (!isset($_SESSION['id_usuario'])){
    header("Location: login.php");
    exit();
}

// TOKEN CSRF: un código secreto y aleatorio por sesión
// Todos los formularios lo envían oculto y aquí comprobamos que coincide
if (!isset($_SESSION['token_csrf'])){
    $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    $token = $_POST['token_csrf'] ?? "";

    if (!hash_equals($_SESSION['token_csrf'], $token)){
        $mensajeError = "PETICIÓN NO VÁLIDA. Vuelve a la página e inténtalo de nuevo";
        include __DIR__ . "/vistas/verError.php";
        exit();
    }
}
