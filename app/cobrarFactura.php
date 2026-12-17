<?php
// =====================================================================
// COBRO DE UNA FACTURA (solo POST: cambia datos)
//   accion=cobrar     + fecha_cobro -> pendiente a cobrada
//   accion=pendiente                -> deshace el cobro (por si se marcó por error)
// =====================================================================
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "facturas.php";

$id_factura = $_GET['id'] ?? "";

if ($_SERVER['REQUEST_METHOD'] != "POST" || !ctype_digit($id_factura)){
    $mensajeError = "PETICIÓN NO VÁLIDA";
    include "vistas/verError.php";
    exit();
}

$fac = $ac->getFactura($id_factura);

if (!$fac){
    $mensajeError = "NO EXISTE NINGUNA FACTURA CON ESE ID";
    include "vistas/verError.php";
    exit();
}

$urlVolver = "verFactura.php?id=" . $id_factura;
$accion = $_POST['accion'] ?? "";

if ($accion == "cobrar"){
    $fecha_cobro = $_POST['fecha_cobro'] ?? "";

    // El cobro no puede ser antes de la factura ni en el futuro
    if (!fechaValida($fecha_cobro) || $fecha_cobro < $fac->fecha || $fecha_cobro > date("Y-m-d")){
        $mensajeError = "LA FECHA DE COBRO NO ES VÁLIDA: tiene que estar entre el "
                      . date("d/m/Y", strtotime($fac->fecha)) . " (fecha de la factura) y hoy";
        include "vistas/verError.php";
        exit();
    }

    if ($ac->cobrarFactura($id_factura, $fecha_cobro)){
        header("Location: verFactura.php?id=" . $id_factura . "&cobrada=1");
        exit();
    }
    $mensajeError = "LA FACTURA " . $fac->numero . " YA ESTABA COBRADA";

} elseif ($accion == "pendiente"){
    if ($ac->anularCobroFactura($id_factura)){
        header("Location: verFactura.php?id=" . $id_factura . "&pendiente=1");
        exit();
    }
    $mensajeError = "LA FACTURA " . $fac->numero . " NO ESTABA COBRADA";

} else {
    $mensajeError = "ACCIÓN NO VÁLIDA";
}

include "vistas/verError.php";
