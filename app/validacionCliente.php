<?php
// Valida los datos de un cliente. La usan nuevoCliente.php y editarCliente.php
// Devuelve un array con los errores (vacío si todo está bien)
function validarCliente($ac, $nombre, $tipo, $nif, $email, $telefono, $direccion, $id_cliente = 0): array {
    $errores = [];

    if ($nombre == ""){
        $errores[] = "El nombre es obligatorio";
    } else if (mb_strlen($nombre) > 150){
        $errores[] = "El nombre no puede tener más de 150 caracteres";
    }

    if (!in_array($tipo, ["empresa", "particular"])){
        $errores[] = "Elige si el cliente es una empresa o un particular";
    }

    // A una empresa siempre le pedimos el NIF/CIF; a un particular, no
    if ($nif == ""){
        if ($tipo == "empresa"){
            $errores[] = "El NIF/CIF es obligatorio para las empresas";
        }
    } else if (!nifValido($nif)){
        $errores[] = "El NIF/CIF " . $nif . " no es válido (revisa los números y la letra)";
    } else if ($ac->existeNif($nif, $id_cliente)){
        $errores[] = "Ya existe un cliente con el NIF/CIF " . $nif;
    }

    if ($email != "" && !filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errores[] = "El email no tiene un formato válido";
    }

    // Teléfono: números, espacios y el + del prefijo (ej: +34 600 000 000)
    if ($telefono != "" && !preg_match('/^\+?[0-9 ]{9,19}$/', $telefono)){
        $errores[] = "El teléfono solo puede tener números, espacios y un + al principio";
    }

    if (mb_strlen($direccion) > 255){
        $errores[] = "La dirección no puede tener más de 255 caracteres";
    }

    return $errores;
}
