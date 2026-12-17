<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";

$ac = AccesoDatos::initModelo();

// FILTROS: vienen por GET en la URL (productos.php?buscar=led&categoria=2)
$buscar = trim($_GET['buscar'] ?? "");
$categoria = leerFiltroCategoria();
$filtros = ["buscar" => $buscar, "categoria" => $categoria];

$tproductos = $ac->buscarProductos($buscar, $categoria);

// Para las secciones: cuántos productos (de la búsqueda) hay en cada categoría
$tcategorias = $ac->getCategoriasConTotal($buscar);
$totalProductos = $ac->contarProductos($buscar);
$totalSinCategoria = $ac->contarSinCategoria($buscar);

// Para el aviso de bajo mínimo: a qué proveedores hay que hacerles pedido (botones "Pedir a...")
// y cuántos productos bajo mínimo no tienen proveedor habitual (esos no se pueden pedir solos)
$proveedoresBajoMinimo = $ac->getProveedoresBajoMinimo();
$bajoMinimoSinProveedor = $ac->contarBajoMinimoSinProveedor();

// Mensajes después de alta, edición o borrado
$mensaje = "";
if (isset($_GET['alta'])){
    $mensaje = "Producto dado de alta correctamente";
}
if (isset($_GET['editado'])){
    $mensaje = "Producto modificado correctamente";
}
if (isset($_GET['borrado'])){
    $mensaje = "Producto borrado correctamente";
}

$titulo = "Productos";
include "vistas/verProductos.php";
