<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "validacionProducto.php";

$ac = AccesoDatos::initModelo();
$tcategorias = $ac->getCategorias();
$tproveedores = $ac->buscarProveedores("");

// Valores del formulario (vacíos la primera vez que se abre)
$codigo = "";
$nombre = "";
$id_categoria = "";
$id_proveedor = "";
$precio_compra = "";
$precio_venta = "";
$stock = "0";
$stock_minimo = "0";
$errores = [];
$modoEdicion = false;

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS
    $codigo = strtoupper(trim($_POST['codigo'] ?? ""));
    $nombre = trim($_POST['nombre'] ?? "");
    $id_categoria = $_POST['id_categoria'] ?? "";
    $id_proveedor = $_POST['id_proveedor'] ?? "";
    $precio_compra = str_replace(",", ".", trim($_POST['precio_compra'] ?? ""));
    $precio_venta = str_replace(",", ".", trim($_POST['precio_venta'] ?? ""));
    $stock = trim($_POST['stock'] ?? "");
    $stock_minimo = trim($_POST['stock_minimo'] ?? "");

    // 2. VALIDAR
    $errores = validarProducto($ac, $codigo, $nombre, $precio_compra, $precio_venta, $stock, $stock_minimo, $id_proveedor);

    // 3. SI NO HAY ERRORES, GUARDAR
    if (count($errores) == 0){
        $pro = new Producto();
        $pro->codigo = $codigo;
        $pro->nombre = $nombre;
        $pro->id_categoria = ($id_categoria == "") ? null : $id_categoria;
        $pro->id_proveedor = ($id_proveedor == "") ? null : $id_proveedor;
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
