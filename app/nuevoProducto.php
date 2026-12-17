<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "validacionProducto.php";
require_once "funciones.php";
soloAdmin();    // los empleados no pueden crear, cambiar ni borrar productos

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

    // 2. VALIDAR (también la foto, si han elegido una)
    $errores = validarProducto($ac, $codigo, $nombre, $precio_compra, $precio_venta, $stock, $stock_minimo, $id_proveedor);
    $extensionFoto = comprobarFotoSubida("foto", $errores);

    // 3. SI NO HAY ERRORES, GUARDAR (primero la foto en fotos/ y luego el producto en la BD)
    $foto = null;
    if (count($errores) == 0 && $extensionFoto != ""){
        $foto = guardarFotoSubida("foto", $extensionFoto);
        if ($foto === false){
            $foto = null;
            $errores[] = "No se ha podido guardar la foto";
        }
    }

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
        $pro->foto = $foto;

        if ($ac->insertarProducto($pro)){
            header("Location: productos.php?alta=ok");
            exit();
        }
        borrarFotoProducto($foto);     // el producto no se ha guardado: su foto sobra
        $errores[] = "No se ha podido guardar el producto";
    }

    // Por seguridad, el navegador no vuelve a rellenar un campo de archivo: hay que elegirla otra vez
    if (count($errores) > 0 && $extensionFoto != ""){
        $errores[] = "Vuelve a elegir la foto: cuando hay errores hay que seleccionarla otra vez";
    }
}

$titulo = "Nuevo producto";
include "vistas/formProducto.php";
