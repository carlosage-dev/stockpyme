<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "validacionProducto.php";
require_once "funciones.php";
soloAdmin();    // los empleados no pueden crear, cambiar ni borrar productos

$ac = AccesoDatos::initModelo();
$tcategorias = $ac->getCategorias();
$tproveedores = $ac->buscarProveedores("");
$errores = [];
$modoEdicion = true;

// El id del producto viene en la URL: editarProducto.php?id=3
$id_producto = $_GET['id'] ?? "";

if (!ctype_digit($id_producto)){
    $mensajeError = "PRODUCTO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$pro = $ac->getProducto($id_producto);

if (!$pro){
    $mensajeError = "NO EXISTE NINGÚN PRODUCTO CON ESE ID";
    include "vistas/verError.php";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER Y LIMPIAR LOS DATOS
    $codigo = strtoupper(trim($_POST['codigo'] ?? ""));
    $nombre = trim($_POST['nombre'] ?? "");
    $id_categoria = $_POST['id_categoria'] ?? "";
    $id_proveedor = $_POST['id_proveedor'] ?? "";
    $precio_compra = str_replace(",", ".", trim($_POST['precio_compra'] ?? ""));
    $precio_venta = str_replace(",", ".", trim($_POST['precio_venta'] ?? ""));
    $stock = (string) $pro->stock;   // el stock NO se edita aquí: se mantiene el actual
    $stock_minimo = trim($_POST['stock_minimo'] ?? "");

    // 2. VALIDAR (le paso el id para que no se compare el código consigo mismo) y la foto nueva, si hay
    $errores = validarProducto($ac, $codigo, $nombre, $precio_compra, $precio_venta, $stock, $stock_minimo, $id_proveedor, $id_producto);
    $extensionFoto = comprobarFotoSubida("foto", $errores);

    // FOTO: si suben una nueva, sustituye a la anterior; si marcan "Quitar la foto", se queda sin foto
    $fotoAnterior = $pro->foto;
    $fotoNueva = $fotoAnterior;
    $hayFotoSubida = false;
    if (count($errores) == 0){
        if ($extensionFoto != ""){
            $fotoNueva = guardarFotoSubida("foto", $extensionFoto);
            $hayFotoSubida = ($fotoNueva !== false);
            if (!$hayFotoSubida){
                $fotoNueva = $fotoAnterior;
                $errores[] = "No se ha podido guardar la foto";
            }
        } elseif (isset($_POST['quitar_foto'])){
            $fotoNueva = null;
        }
    }

    // 3. SI NO HAY ERRORES, GUARDAR LOS CAMBIOS
    if (count($errores) == 0){
        $pro->codigo = $codigo;
        $pro->nombre = $nombre;
        $pro->id_categoria = ($id_categoria == "") ? null : $id_categoria;
        $pro->id_proveedor = ($id_proveedor == "") ? null : $id_proveedor;
        $pro->precio_compra = $precio_compra;
        $pro->precio_venta = $precio_venta;
        $pro->stock = $stock;
        $pro->stock_minimo = $stock_minimo;
        $pro->foto = $fotoNueva;

        if ($ac->modificarProducto($pro)){
            // Si la foto ha cambiado (o se ha quitado), la anterior ya no sirve: se borra del disco
            if ($fotoNueva != $fotoAnterior){
                borrarFotoProducto($fotoAnterior);
            }
            header("Location: productos.php?editado=ok");
            exit();
        }
        // No se ha guardado: se deja todo como estaba y se borra la foto recién subida
        $pro->foto = $fotoAnterior;
        if ($hayFotoSubida){
            borrarFotoProducto($fotoNueva);
        }
        $errores[] = "No se han podido guardar los cambios";
    }

    // Por seguridad, el navegador no vuelve a rellenar un campo de archivo: hay que elegirla otra vez
    if (count($errores) > 0 && $extensionFoto != ""){
        $errores[] = "Vuelve a elegir la foto: cuando hay errores hay que seleccionarla otra vez";
    }

} else {
    $fotoAnterior = $pro->foto;      // para enseñar la foto actual en el formulario

    // GET: relleno el formulario con los datos actuales del producto
    $codigo = $pro->codigo;
    $nombre = $pro->nombre;
    $id_categoria = ($pro->id_categoria == null) ? "" : $pro->id_categoria;
    $id_proveedor = ($pro->id_proveedor == null) ? "" : $pro->id_proveedor;
    $precio_compra = $pro->precio_compra;
    $precio_venta = $pro->precio_venta;
    $stock = (string) $pro->stock;
    $stock_minimo = (string) $pro->stock_minimo;
}

$titulo = "Editar producto " . $pro->codigo;
include "vistas/formProducto.php";
