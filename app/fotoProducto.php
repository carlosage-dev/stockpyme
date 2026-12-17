<?php
// =====================================================================
// ENSEÑA LA FOTO DE UN PRODUCTO:  fotoProducto.php?id=3
// La carpeta fotos/ está cerrada al navegador (.htaccess), así que las fotos
// salen por aquí: solo las ve quien ha iniciado sesión.
// =====================================================================
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";

// Ya no necesito escribir en la sesión: la libero para que el navegador
// pueda pedir otras páginas mientras se descarga la foto
session_write_close();

$id_producto = $_GET['id'] ?? "";
$pro = ctype_digit($id_producto) ? AccesoDatos::initModelo()->getProducto($id_producto) : false;

// Sin producto, sin foto o sin archivo: error 404 (no encontrado)
if (!$pro || !$pro->tieneFoto() || !is_file(CARPETA_FOTOS . basename($pro->foto))){
    http_response_code(404);
    exit();
}

$ruta = CARPETA_FOTOS . basename($pro->foto);

header("Content-Type: " . getimagesize($ruta)['mime']);     // image/jpeg, image/png o image/webp
header("Content-Length: " . filesize($ruta));
header("X-Content-Type-Options: nosniff");                    // que el navegador no intente "adivinar" otro tipo
// session_start() manda cabeceras para que NO se guarde nada en caché: aquí las quito,
// porque la foto sí se puede guardar (su dirección lleva el nombre del archivo: si cambia la foto, cambia la dirección)
header_remove("Pragma");
header_remove("Expires");
header("Cache-Control: private, max-age=86400");               // el navegador la guarda un día
readfile($ruta);
