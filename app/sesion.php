<?php
// SE INCLUYE AL PRINCIPIO DE TODAS LAS PÁGINAS PRIVADAS
// Si no hay ningún usuario en la sesión, lo mandamos al login
require_once __DIR__ . "/modelo/AccesoDatos.php";
session_start();

if (!isset($_SESSION['id_usuario'])){
    header("Location: login.php");
    exit();
}

// En cada página vuelvo a leer el usuario de la BD. Así, si el administrador le cambia
// el rol o lo borra, el cambio vale desde el siguiente clic (sin esperar a que cierre sesión)
$usuarioActual = AccesoDatos::initModelo()->getUsuario($_SESSION['id_usuario']);

if (!$usuarioActual){
    // El usuario ya no existe: cerramos su sesión
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit();
}
$_SESSION['nombre'] = $usuarioActual->nombre;
$_SESSION['rol'] = $usuarioActual->rol;

// TOKEN CSRF: un código secreto y aleatorio por sesión
// Todos los formularios lo envían oculto y aquí comprobamos que coincide
if (!isset($_SESSION['token_csrf'])){
    $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    // Si lo enviado pesa más que post_max_size (php.ini), PHP lo tira entero y $_POST llega vacío
    // (sin token). Pasa al subir una foto enorme: mejor explicarlo que decir "petición no válida"
    if (count($_POST) == 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0){
        $mensajeError = "LO QUE HAS ENVIADO PESA DEMASIADO (más de " . ini_get("post_max_size") . "). Si era una foto, elige una más pequeña";
        include __DIR__ . "/vistas/verError.php";
        exit();
    }

    $token = $_POST['token_csrf'] ?? "";

    if (!hash_equals($_SESSION['token_csrf'], $token)){
        $mensajeError = "PETICIÓN NO VÁLIDA. Vuelve a la página e inténtalo de nuevo";
        include __DIR__ . "/vistas/verError.php";
        exit();
    }
}

// ROLES
//   admin    -> puede hacerlo todo
//   empleado -> no ve el precio de compra, no crea/edita/borra productos (ni importa Excel)
//               y no entra en Compras (proveedores y pedidos a proveedor) ni en Usuarios
function esAdmin(): bool {
    return $_SESSION['rol'] == "admin";
}

// Se llama al principio de las páginas solo para administradores.
// Si entra un empleado (por ejemplo, escribiendo la URL a mano) le sale un error 403 y no sigue
function soloAdmin(): void {
    if (!esAdmin()){
        http_response_code(403);
        $mensajeError = "NO TIENES PERMISO PARA ENTRAR AQUÍ. Esta parte solo la puede usar un administrador";
        include __DIR__ . "/vistas/verError.php";
        exit();
    }
}
