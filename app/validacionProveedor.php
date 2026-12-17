<?php
// Valida los datos de un proveedor. La usan nuevoProveedor.php y editarProveedor.php
// Devuelve un array con los errores (vacío si todo está bien)
function validarProveedor($ac, $nombre, $cif, $contacto, $email, $telefono, $direccion, $id_proveedor = 0): array {
    $errores = [];

    if ($nombre == ""){
        $errores[] = "El nombre es obligatorio";
    } else if (mb_strlen($nombre) > 150){
        $errores[] = "El nombre no puede tener más de 150 caracteres";
    }

    // Un proveedor siempre es una empresa (o un autónomo): el CIF/NIF es obligatorio y único
    if ($cif == ""){
        $errores[] = "El CIF/NIF es obligatorio";
    } else if (!nifValido($cif)){
        $errores[] = "El CIF/NIF " . $cif . " no es válido (revisa los números y la letra)";
    } else if ($ac->existeCif($cif, $id_proveedor)){
        $errores[] = "Ya existe un proveedor con el CIF/NIF " . $cif;
    }

    if (mb_strlen($contacto) > 100){
        $errores[] = "La persona de contacto no puede tener más de 100 caracteres";
    }

    if ($email != "" && !filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errores[] = "El email no tiene un formato válido";
    }

    // Teléfono: números, espacios y el + del prefijo (igual que en clientes)
    if ($telefono != "" && !preg_match('/^\+?[0-9 ]{9,19}$/', $telefono)){
        $errores[] = "El teléfono solo puede tener números, espacios y un + al principio";
    }

    if (mb_strlen($direccion) > 255){
        $errores[] = "La dirección no puede tener más de 255 caracteres";
    }

    return $errores;
}
