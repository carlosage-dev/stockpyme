<?php
require_once "modelo/AccesoDatos.php";

$ac = AccesoDatos::initModelo();
$tcategorias = $ac->getCategorias();

// Valores del formulario (vacíos la primera vez que se abre)
$codigo = "";
$nombre = "";
$id_categoria = "";
$precio_compra = "";
$precio_venta = "";
$stock = "0";
$stock_minimo = "0";
$errores = [];

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS
    $codigo = strtoupper(trim($_POST['codigo'] ?? ""));
    $nombre = trim($_POST['nombre'] ?? "");
    $id_categoria = $_POST['id_categoria'] ?? "";
    $precio_compra = str_replace(",", ".", trim($_POST['precio_compra'] ?? ""));
    $precio_venta = str_replace(",", ".", trim($_POST['precio_venta'] ?? ""));
    $stock = trim($_POST['stock'] ?? "");
    $stock_minimo = trim($_POST['stock_minimo'] ?? "");

    // 2. VALIDAR
    if ($codigo == ""){
        $errores[] = "El código es obligatorio";
    } else if ($ac->existeCodigo($codigo)){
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

    // 3. SI NO HAY ERRORES, GUARDAR
    if (count($errores) == 0){
        $pro = new Producto();
        $pro->codigo = $codigo;
        $pro->nombre = $nombre;
        $pro->id_categoria = ($id_categoria == "") ? null : $id_categoria;
        $pro->precio_compra = $precio_compra;
        $pro->precio_venta = $precio_venta;
        $pro->stock = $stock;
        $pro->stock_minimo = $stock_minimo;

        if ($ac->insertarProducto($pro)){
            header("Location: productos.php?alta=ok");
            exit();
        }
        $errores[] = "No se ha podido guardar el producto";
    }
}

$titulo = "Nuevo producto";
include "vistas/formProducto.php";