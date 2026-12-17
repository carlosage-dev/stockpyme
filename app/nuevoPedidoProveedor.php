<?php
// PEDIDO A PROVEEDOR NUEVO. Usa el mismo editor que los presupuestos y los pedidos de cliente
// (vistas/editorDocumento.php y las funciones de documentos.php). Lo que cambia:
//   - en vez de cliente se elige un PROVEEDOR registrado
//   - solo hay líneas de producto (van al stock) y observaciones; el precio es el de COMPRA
//   - se guarda como "borrador" hasta que se marca como enviado
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "documentos.php";
soloAdmin();    // Compras: solo administradores

$ac = AccesoDatos::initModelo();
$errores = [];
$urlVolver = "pedidosProveedor.php";

// El borrador vive en la SESIÓN: si ya había uno a medias, se sigue con él
if (!isset($_SESSION['borrador_compra'])){
    $_SESSION['borrador_compra'] = nuevoBorradorCompra();
}
$borrador = $_SESSION['borrador_compra'];

// Desde la ficha de un proveedor: nuevoPedidoProveedor.php?proveedor=2
if (isset($_GET['proveedor']) && ctype_digit($_GET['proveedor'])){
    $prov = $ac->getProveedor($_GET['proveedor']);
    if ($prov){
        copiarProveedorAlBorrador($borrador, $prov);
        $_SESSION['borrador_compra'] = $borrador;
    }
    header("Location: nuevoPedidoProveedor.php");     // quito ?proveedor=2 de la URL
    exit();
}

// PEDIDO DESDE BAJO MÍNIMO: nuevoPedidoProveedor.php?bajo_minimo=2
// Prepara el pedido con los productos de ese proveedor que están por debajo del mínimo
if (isset($_GET['bajo_minimo']) && ctype_digit($_GET['bajo_minimo'])){
    $urlVolver = "productos.php";
    $prov = $ac->getProveedor($_GET['bajo_minimo']);
    if (!$prov){
        $mensajeError = "NO EXISTE NINGÚN PROVEEDOR CON ESE ID";
        include "vistas/verError.php";
        exit();
    }

    // Si ya hay un pedido nuevo a medias no lo piso: que lo guarde o lo descarte antes
    if (count($borrador['lineas']) > 0 || $borrador['id_proveedor'] != null){
        $urlVolver = "nuevoPedidoProveedor.php";
        $mensajeError = "YA TIENES UN PEDIDO A PROVEEDOR A MEDIAS. GUÁRDALO O DESCÁRTALO ANTES DE PREPARAR OTRO";
        include "vistas/verError.php";
        exit();
    }

    $borrador = nuevoBorradorCompra();
    copiarProveedorAlBorrador($borrador, $prov);

    foreach ($ac->getBajoMinimoDeProveedor($prov->id_proveedor) as $fila){
        // Se repone hasta el DOBLE del mínimo (como la barra de stock), restando lo que
        // ya está pedido y todavía no ha llegado, para no pedir dos veces lo mismo
        $cantidad = $fila['stock_minimo'] * 2 - $fila['stock'] - $fila['pendiente'];
        if ($cantidad > 0){
            $borrador['lineas'][] = [
                "tipo" => "producto",
                "id_producto" => $fila['id_producto'],
                "codigo" => $fila['codigo'],
                "descripcion" => $fila['nombre'],
                "cantidad" => (string) $cantidad,
                "precio_unitario" => $fila['precio_compra'],
                "descuento" => "0",
                "iva" => IVA_GENERAL
            ];
        }
    }

    if (count($borrador['lineas']) == 0){
        $urlVolver = "pedidosProveedor.php";
        $mensajeError = "LOS PRODUCTOS BAJO MÍNIMO DE " . $prov->nombre . " YA ESTÁN PEDIDOS: FALTA QUE LLEGUEN";
        include "vistas/verError.php";
        exit();
    }

    $_SESSION['borrador_compra'] = $borrador;
    header("Location: nuevoPedidoProveedor.php?desde_minimo=" . count($borrador['lineas']));
    exit();
}

$nuevo = camposNuevos();

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    $accion = $_POST['accion'] ?? "intro";

    if ($accion == "descartar"){
        unset($_SESSION['borrador_compra']);
        header("Location: pedidosProveedor.php?descartado=ok");
        exit();
    }

    // 1. GUARDAR EN EL BORRADOR TODO LO ESCRITO
    recogerFormulario($borrador, $_POST);

    if ($accion == "guardar"){
        // 2a. GUARDAR EN LA BD (como borrador: todavía no se ha mandado al proveedor)
        $errores = validarBorradorCompra($borrador);

        if (count($errores) == 0){
            $totales = calcularTotales($borrador['lineas']);
            $id_pedido = $ac->insertarPedidoProveedor($borrador, $totales['total'], $_SESSION['id_usuario']);

            if ($id_pedido){
                unset($_SESSION['borrador_compra']);
                header("Location: verPedidoProveedor.php?id=" . $id_pedido . "&nuevo=ok");
                exit();
            }
            $errores[] = "No se ha podido guardar el pedido. Inténtalo de nuevo";
        }

    } else {
        // 2b. EJECUTAR EL BOTÓN PULSADO (al proveedor le compramos: precio de compra)
        $errores = procesarAccion($accion, $borrador, $ac, $_POST, "precio_compra");
    }

    $_SESSION['borrador_compra'] = $borrador;

    if (count($errores) == 0){
        $ancla = in_array($accion, ["elegir_proveedor", "cambiar_proveedor"]) ? "#proveedor" : "#lineas";
        header("Location: nuevoPedidoProveedor.php" . $ancla);
        exit();
    }

    $nuevo = camposNuevos($_POST);
}

// Aviso al llegar desde "Pedir lo que falta"
$aviso = "";
if (isset($_GET['desde_minimo']) && ctype_digit($_GET['desde_minimo'])){
    $aviso = "He añadido " . $_GET['desde_minimo'] . " producto(s) bajo mínimo. La cantidad repone hasta el doble del mínimo "
           . "y descuenta lo que ya está pedido. Cámbiala si quieres y guarda.";
}

// Datos para la vista
$tproveedores = $ac->buscarProveedores("");
$tproductos = $ac->getProductos();
$totales = calcularTotales($borrador['lineas']);

// Textos del editor común (vistas/editorDocumento.php)
$editor = ["documento" => "pedido a proveedor", "numero" => null, "aviso" => $aviso,
           "urlVolver" => "pedidosProveedor.php", "textoVolver" => "Volver a pedidos", "conValidez" => false];
$titulo = "Nuevo pedido a proveedor";
include "vistas/editorDocumento.php";
