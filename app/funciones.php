<?php
// FUNCIONES DE AYUDA PARA LAS VISTAS Y LOS FILTROS

// Escapa un texto para el HTML y marca con <mark> lo que coincide con la búsqueda
// resaltar("Panel LED 60x60", "led")  ->  "Panel <mark>LED</mark> 60x60"
function resaltar($texto, string $busqueda): string {
    $texto = htmlspecialchars((string) $texto);
    if ($busqueda == ""){
        return $texto;
    }
    $patron = "/" . preg_quote(htmlspecialchars($busqueda), "/") . "/iu";
    return preg_replace($patron, "<mark>$0</mark>", $texto);
}

// Monta la URL de una página con los filtros actuales, cambiando algunos
// urlConFiltros("productos.php", ["buscar" => "led", "categoria" => ""], ["categoria" => 2])
//   -> "productos.php?buscar=led&categoria=2"
function urlConFiltros(string $pagina, array $filtros, array $cambios): string {
    $parametros = [];
    foreach (array_merge($filtros, $cambios) as $clave => $valor){
        if ($valor !== "" && $valor !== null){
            $parametros[$clave] = $valor;   // los filtros vacíos no se ponen en la URL
        }
    }
    if (count($parametros) == 0){
        return $pagina;
    }
    return $pagina . "?" . http_build_query($parametros);
}

// Devuelve true si el texto es una fecha real con formato AAAA-MM-DD
function fechaValida(string $fecha): bool {
    $d = DateTime::createFromFormat("Y-m-d", $fecha);
    return $d !== false && $d->format("Y-m-d") == $fecha;
}

// Las sugerencias de producto (datalist) tienen la forma "CÓDIGO | Nombre (stock: N)"
// Devuelve solo el código, que es lo que va antes de la barra.
// Si no hay barra (la persona escribió a mano), devuelve el texto tal cual
// codigoDeSugerencia("CAB-001 | Cable flexible (stock: 12)")  ->  "CAB-001"
// codigoDeSugerencia("proyector")                             ->  "proyector"
function codigoDeSugerencia(string $texto): string {
    $partes = explode("|", $texto);
    return trim($partes[0]);
}

// Lee el filtro de categoría de la URL: un id, "sin" o "" (todas)
function leerFiltroCategoria(): string {
    $categoria = $_GET['categoria'] ?? "";
    if ($categoria != "sin" && !ctype_digit($categoria)){
        $categoria = "";
    }
    return $categoria;
}

// Deja el NIF/CIF en mayúsculas y sin espacios, guiones ni puntos
// limpiarNif(" 12.345.678-z ")  ->  "12345678Z"
function limpiarNif(string $nif): string {
    return strtoupper(str_replace([" ", "-", "."], "", $nif));
}

// Comprueba si un NIF (DNI o NIE) o un CIF tiene un formato válido
//   DNI: 8 números + letra de control           12345678Z
//   NIE: X, Y o Z + 7 números + letra de control X1234567L
//   CIF: letra de empresa + 7 números + control  B12345678
function nifValido(string $nif): bool {
    $letras = "TRWAGMYFPDXBNJZSQVHLCKE";

    // DNI o NIE: la letra final se calcula con el número módulo 23
    if (preg_match('/^[XYZ]?[0-9]{7,8}[A-Z]$/', $nif)){
        // En el NIE, la X vale 0, la Y vale 1 y la Z vale 2
        $numero = str_replace(["X", "Y", "Z"], ["0", "1", "2"], substr($nif, 0, -1));
        if (strlen($numero) != 8){
            return false;
        }
        return substr($nif, -1) == $letras[$numero % 23];
    }

    // CIF: de momento solo comprobamos el formato
    return preg_match('/^[ABCDEFGHJNPQRSUVW][0-9]{7}[0-9A-J]$/', $nif) == 1;
}

// ===================== FOTOS DE PRODUCTO =====================
// Las fotos se guardan en la carpeta fotos/ (fuera de app/) con un nombre aleatorio,
// y en la BD solo el nombre del archivo. La carpeta está cerrada con .htaccess
// ("Require all denied"): las fotos solo se ven a través de fotoProducto.php, que pide sesión.
const CARPETA_FOTOS = __DIR__ . "/../fotos/";
const TAMANO_MAXIMO_FOTO = 5 * 1024 * 1024;     // 5 MB

// Mira si en el formulario se ha subido una foto ($_FILES[$campo]) y si es válida.
// Devuelve la extensión con la que se guardará ("jpg", "png" o "webp"),
// o "" si no se ha subido ninguna o si no vale (en ese caso añade el motivo a $errores)
function comprobarFotoSubida(string $campo, array &$errores): string {
    $archivo = $_FILES[$campo] ?? null;

    if ($archivo == null || $archivo['error'] == UPLOAD_ERR_NO_FILE){
        return "";      // no han elegido ninguna foto: no pasa nada
    }
    // Más grande de lo que deja subir PHP (upload_max_filesize en php.ini; en XAMPP viene a 40M)
    if ($archivo['error'] == UPLOAD_ERR_INI_SIZE || $archivo['error'] == UPLOAD_ERR_FORM_SIZE){
        $errores[] = "La foto pesa más de lo que deja subir PHP (" . ini_get("upload_max_filesize") . "). Elige una más pequeña";
        return "";
    }
    if ($archivo['size'] > TAMANO_MAXIMO_FOTO){
        $errores[] = "La foto pesa demasiado: como mucho 5 MB";
        return "";
    }
    if ($archivo['error'] != UPLOAD_ERR_OK){
        $errores[] = "No se ha podido subir la foto. Inténtalo otra vez";
        return "";
    }

    // No me fío del nombre ni del tipo que manda el navegador: miro el CONTENIDO del archivo.
    // getimagesize() devuelve false si no es una imagen de verdad
    $info = @getimagesize($archivo['tmp_name']);
    $extensiones = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_WEBP => "webp"];
    if ($info === false || !isset($extensiones[$info[2]])){
        $errores[] = "La foto tiene que ser una imagen JPG, PNG o WEBP";
        return "";
    }
    return $extensiones[$info[2]];
}

// Mueve la foto subida a fotos/ con un nombre aleatorio (a3f09c1b2d4e5f60.jpg).
// Devuelve ese nombre, o false si no se ha podido guardar
function guardarFotoSubida(string $campo, string $extension): string|false {
    $nombre = bin2hex(random_bytes(8)) . "." . $extension;
    if (move_uploaded_file($_FILES[$campo]['tmp_name'], CARPETA_FOTOS . $nombre)){
        return $nombre;
    }
    return false;
}

// Borra del disco la foto de un producto (si tiene). basename() quita cualquier "../" por seguridad
function borrarFotoProducto($nombre): void {
    if ($nombre != null && is_file(CARPETA_FOTOS . basename($nombre))){
        unlink(CARPETA_FOTOS . basename($nombre));
    }
}
