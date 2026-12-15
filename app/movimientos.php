<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";

$ac = AccesoDatos::initModelo();
$tproductos = $ac->getProductos();

// Valores del formulario
$id_producto = "";
$tipo = "entrada";
$cantidad = "";
$observaciones = "";
$errores = [];
$mensaje = "";

if (isset($_GET['ok'])){
    $mensaje = "Movimiento registrado correctamente";
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS
    $id_producto = $_POST['id_producto'] ?? "";
    $tipo = $_POST['tipo'] ?? "";
    $cantidad = trim($_POST['cantidad'] ?? "");
    $observaciones = trim($_POST['observaciones'] ?? "");

    // 2. VALIDAR
    if (!ctype_digit($id_producto)){
        $errores[] = "Selecciona un producto";
    }

    if (!in_array($tipo, ["entrada", "salida"])){
        $errores[] = "El tipo de movimiento no es válido";
    }

    if (!ctype_digit($cantidad) || $cantidad == 0){
        $errores[] = "La cantidad debe ser un número entero mayor que 0";
    }

    // 3. SI NO HAY ERRORES, REGISTRAR
    if (count($errores) == 0){
            if ($ac->registrarMovimiento($id_producto, $tipo, $cantidad, $observaciones, $_SESSION['id_usuario'])){
            header("Location: movimientos.php?ok=1");
            exit();
        }
        $errores[] = "No se ha podido registrar: no hay stock suficiente para esa salida";
    }
}

$tmovimientos = $ac->getMovimientos();

$titulo = "Movimientos de stock";
include "vistas/verMovimientos.php";