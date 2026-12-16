<?php
// PEDIDO DIRECTO: un pedido de cliente que se hace sin presupuesto previo.
// Funciona igual que nuevoPresupuesto.php (mismo editor, mismas funciones de documentos.php);
// solo cambian la clave del borrador en la sesión, los textos y el método que guarda.
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "validacionCliente.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$errores = [];

// El borrador vive en la SESIÓN: si ya había uno a medias, se sigue con él
if (!isset($_SESSION['borrador_pedido'])){
    $_SESSION['borrador_pedido'] = nuevoBorrador();
}
$borrador = $_SESSION['borrador_pedido'];

// Desde la ficha de un cliente: nuevoPedido.php?cliente=3
if (isset($_GET['cliente']) && ctype_digit($_GET['cliente'])){
    $cli = $ac->getCliente($_GET['cliente']);
    if ($cli){
        copiarClienteAlBorrador($borrador, $cli);
        $_SESSION['borrador_pedido'] = $borrador;
    }
    header("Location: nuevoPedido.php");     // quito ?cliente=3 de la URL
    exit();
}

$nuevo = camposNuevos();

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    $accion = $_POST['accion'] ?? "intro";

    if ($accion == "descartar"){
        unset($_SESSION['borrador_pedido']);
        header("Location: pedidos.php?descartado=ok");
        exit();
    }

    // 1. GUARDAR EN EL BORRADOR TODO LO ESCRITO
    recogerFormulario($borrador, $_POST);

    if ($accion == "guardar"){
        // 2a. GUARDAR EN LA BD (false = los pedidos no tienen validez)
        $errores = validarBorrador($borrador, $ac, false);

        if (count($errores) == 0){
            $clienteNuevo = clienteNuevoDesdeBorrador($borrador);
            $totales = calcularTotales($borrador['lineas']);
            $id_pedido = $ac->insertarPedidoCliente($borrador, $totales['total'], $_SESSION['id_usuario'], $clienteNuevo);

            if ($id_pedido){
                unset($_SESSION['borrador_pedido']);
                header("Location: verPedido.php?id=" . $id_pedido . "&nuevo=ok");
                exit();
            }
            $errores[] = "No se ha podido guardar el pedido. Inténtalo de nuevo";
        }

    } else {
        // 2b. EJECUTAR EL BOTÓN PULSADO (al cliente se le vende: precio de venta)
        $errores = procesarAccion($accion, $borrador, $ac, $_POST, "precio_venta");
    }

    $_SESSION['borrador_pedido'] = $borrador;

    if (count($errores) == 0){
        $ancla = in_array($accion, ["elegir_cliente", "cambiar_cliente"]) ? "#cliente" : "#lineas";
        header("Location: nuevoPedido.php" . $ancla);
        exit();
    }

    $nuevo = camposNuevos($_POST);
}

// Datos para la vista
$tclientes = $ac->buscarClientes("", "");
$tproductos = $ac->getProductos();
$totales = calcularTotales($borrador['lineas']);

// Textos del editor común (vistas/editorDocumento.php)
$editor = ["documento" => "pedido", "numero" => null,
           "urlVolver" => "pedidos.php", "textoVolver" => "Volver a pedidos", "conValidez" => false];
$titulo = "Nuevo pedido";
include "vistas/editorDocumento.php";
