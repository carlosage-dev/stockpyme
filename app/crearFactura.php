<?php
// =====================================================================
// CREAR LA FACTURA DE UN PEDIDO SERVIDO
//   GET  crearFactura.php?id=5  -> formulario (vencimiento, forma de pago y,
//                                  si faltan, NIF y dirección del cliente)
//   POST crearFactura.php?id=5  -> se crea la factura FAC-0001/2026 y se va a verla
// =====================================================================
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidos.php";

$id_pedido = $_GET['id'] ?? "";

if (!ctype_digit($id_pedido)){
    $mensajeError = "PEDIDO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

$ped = $ac->getPedidoCliente($id_pedido);

if (!$ped){
    $mensajeError = "NO EXISTE NINGÚN PEDIDO CON ESE ID";
    include "vistas/verError.php";
    exit();
}

$urlVolver = "verPedido.php?id=" . $id_pedido;

// Si ya tiene factura, se enseña esa (un pedido = una factura)
if ($ped->id_factura != null){
    header("Location: verFactura.php?id=" . $ped->id_factura);
    exit();
}

// Solo se factura lo que ya se ha entregado entero
if ($ped->estado != "servido"){
    $mensajeError = "EL PEDIDO " . $ped->numero . " ESTÁ " . mb_strtoupper($ped->textoEstado())
                  . ": SOLO SE PUEDE FACTURAR CUANDO ESTÁ SERVIDO ENTERO";
    include "vistas/verError.php";
    exit();
}

$lineas = $ac->getLineasPedidoCliente($id_pedido);
$totales = calcularTotales($lineas);

// En una factura el NIF y la dirección del cliente son obligatorios.
// Si el pedido no los tiene (cliente genérico), se piden aquí
$faltaNif = ($ped->cliente_nif == null);
$faltaDireccion = ($ped->cliente_direccion == null);

// Valores del formulario: los del pedido y, por defecto, a pagar en 30 días por transferencia
$cliente_nif = $faltaNif ? "" : $ped->cliente_nif;
$cliente_direccion = $faltaDireccion ? "" : $ped->cliente_direccion;
$vencimiento = date("Y-m-d", strtotime("+30 days"));
$forma_pago = "transferencia";
$errores = [];

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER (el NIF y la dirección solo se leen si faltaban en el pedido)
    if ($faltaNif){
        $cliente_nif = limpiarNif(trim($_POST['cliente_nif'] ?? ""));
    }
    if ($faltaDireccion){
        $cliente_direccion = trim($_POST['cliente_direccion'] ?? "");
    }
    $vencimiento = $_POST['vencimiento'] ?? "";
    $forma_pago = $_POST['forma_pago'] ?? "";

    // 2. VALIDAR
    if ($faltaNif && !nifValido($cliente_nif)){
        $errores[] = "Escribe un NIF, NIE o CIF válido del cliente (por ejemplo 12345678Z o B12345678)";
    }
    if ($faltaDireccion && ($cliente_direccion == "" || mb_strlen($cliente_direccion) > 255)){
        $errores[] = "Escribe la dirección del cliente (máximo 255 caracteres)";
    }
    if (!fechaValida($vencimiento)){
        $errores[] = "La fecha de vencimiento no es válida";
    } elseif ($vencimiento < date("Y-m-d")){
        $errores[] = "El vencimiento no puede ser anterior a hoy, que es la fecha de la factura";
    } elseif ($vencimiento > date("Y-m-d", strtotime("+1 year"))){
        $errores[] = "El vencimiento no puede ser dentro de más de un año";
    }
    if (!array_key_exists($forma_pago, FORMAS_PAGO)){
        $errores[] = "Elige una forma de pago";
    }

    // 3. CREAR LA FACTURA
    if (count($errores) == 0){
        $datos = [
            "cliente_nif"       => $cliente_nif,
            "cliente_direccion" => $cliente_direccion,
            "vencimiento"       => $vencimiento,
            "forma_pago"        => $forma_pago,
        ];
        $id_factura = $ac->crearFacturaDesdePedido($id_pedido, $datos, $totales, $_SESSION['id_usuario']);

        if ($id_factura){
            header("Location: verFactura.php?id=" . $id_factura . "&nueva=1");
            exit();
        }
        $errores[] = "No se ha podido crear la factura. Puede que otra persona la acabe de crear: vuelve al pedido y míralo";
    }
}

$titulo = "Facturar pedido " . $ped->numero;
include "vistas/formFactura.php";
