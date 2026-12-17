<?php
// Valida los datos de un producto. La usan nuevoProducto.php y editarProducto.php
// Devuelve un array con los errores (vacío si todo está bien)
function validarProducto($ac, $codigo, $nombre, $precio_compra, $precio_venta, $stock, $stock_minimo, $id_proveedor, $id_producto = 0): array {
    $errores = [];

    if ($codigo == ""){
        $errores[] = "El código es obligatorio";
    } else if ($ac->existeCodigo($codigo, $id_producto)){
        $errores[] = "Ya existe un producto con el código " . $codigo;
    }

    if ($nombre == ""){
        $errores[] = "El nombre es obligatorio";
    }

    if (!is_numeric($precio_compra) || $precio_compra < 0){
        $errores[] = "El precio de compra debe ser un número mayor o igual que 0";
    }

    if (!is_numeric($precio_venta) || $precio_venta < 0){
        $errores[] = "El precio de venta debe ser un número mayor o igual que 0";
    }

    if (!ctype_digit($stock)){
        $errores[] = "El stock debe ser un número entero, sin decimales ni signo";
    }

    if (!ctype_digit($stock_minimo)){
        $errores[] = "El stock mínimo debe ser un número entero, sin decimales ni signo";
    }

    // Proveedor habitual: opcional ("" = sin proveedor), pero si viene tiene que existir
    if ($id_proveedor != "" && (!ctype_digit($id_proveedor) || !$ac->getProveedor($id_proveedor))){
        $errores[] = "El proveedor elegido no existe";
    }

    return $errores;
}