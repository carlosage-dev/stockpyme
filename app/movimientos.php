<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";

$ac = AccesoDatos::initModelo();
$tproductos = $ac->getProductos();
$tcategorias = $ac->getCategorias();

// ===================== REGISTRAR UN MOVIMIENTO (POST) =====================

// Valores del formulario
$producto = "";      // lo que hay escrito en el buscador de producto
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
    $producto = trim($_POST['producto'] ?? "");
    $tipo = $_POST['tipo'] ?? "";
    $cantidad = trim($_POST['cantidad'] ?? "");
    $observaciones = trim($_POST['observaciones'] ?? "");

    // 2. VALIDAR
    // El buscador envía "CÓDIGO | Nombre (stock: N)": nos quedamos con el código
    // y comprobamos en la BD que ese producto existe
    $pro = false;
    $codigo = codigoDeSugerencia($producto);
    if ($codigo == ""){
        $errores[] = "Elige un producto: escribe parte del código o del nombre y selecciónalo de la lista";
    } else {
        $pro = $ac->getProductoPorCodigo($codigo);
        if ($pro == false){
            $errores[] = "No hay ningún producto con el código \"$codigo\". Escribe parte del nombre y elígelo de la lista de sugerencias";
        }
    }

    if (!in_array($tipo, ["entrada", "salida"])){
        $errores[] = "El tipo de movimiento no es válido";
    }

    if (!ctype_digit($cantidad) || $cantidad == 0){
        $errores[] = "La cantidad debe ser un número entero mayor que 0";
    }

    // 3. SI NO HAY ERRORES, REGISTRAR
    if (count($errores) == 0){
        if ($ac->registrarMovimiento($pro->id_producto, $tipo, $cantidad, $observaciones, $_SESSION['id_usuario'])){
            header("Location: movimientos.php?ok=1");
            exit();
        }
        $errores[] = "No se ha podido registrar: no hay stock suficiente para esa salida";
    }
}

// ===================== CONSULTAR MOVIMIENTOS (filtros por GET) =====================

// Si se eligió una sugerencia ("CÓDIGO | Nombre..."), se busca solo por el código
$buscar = codigoDeSugerencia($_GET['buscar'] ?? "");
$categoria = leerFiltroCategoria();
$desde = $_GET['desde'] ?? "";
$hasta = $_GET['hasta'] ?? "";
$erroresFiltro = [];

if ($desde != "" && !fechaValida($desde)){
    $erroresFiltro[] = "La fecha \"desde\" no es válida";
    $desde = "";
}

if ($hasta != "" && !fechaValida($hasta)){
    $erroresFiltro[] = "La fecha \"hasta\" no es válida";
    $hasta = "";
}

// Con el formato AAAA-MM-DD, comparar los textos es comparar las fechas
if ($desde != "" && $hasta != "" && $desde > $hasta){
    $erroresFiltro[] = "La fecha \"desde\" no puede ser posterior a \"hasta\"";
    $desde = "";
    $hasta = "";
}

$filtros = ["buscar" => $buscar, "categoria" => $categoria, "desde" => $desde, "hasta" => $hasta];
$hayFiltros = ($buscar != "" || $categoria != "" || $desde != "" || $hasta != "");

$tmovimientos = $ac->buscarMovimientos($buscar, $categoria, $desde, $hasta);

// Totales de lo que se está viendo
$totalEntradas = 0;
$totalSalidas = 0;
foreach ($tmovimientos as $mov){
    if ($mov->tipo == "entrada"){
        $totalEntradas += $mov->cantidad;
    } else {
        $totalSalidas += $mov->cantidad;
    }
}

$titulo = "Movimientos de stock";
include "vistas/verMovimientos.php";
