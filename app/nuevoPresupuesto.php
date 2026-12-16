<?php
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "validacionCliente.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$errores = [];

// El borrador vive en la SESIÓN: si ya había uno a medias, se sigue con él
if (!isset($_SESSION['borrador_presupuesto'])){
    $_SESSION['borrador_presupuesto'] = nuevoBorrador();
}
$borrador = $_SESSION['borrador_presupuesto'];

// Desde la ficha de un cliente: nuevoPresupuesto.php?cliente=3
if (isset($_GET['cliente']) && ctype_digit($_GET['cliente'])){
    $cli = $ac->getCliente($_GET['cliente']);
    if ($cli){
        copiarClienteAlBorrador($borrador, $cli);
        $_SESSION['borrador_presupuesto'] = $borrador;
    }
    header("Location: nuevoPresupuesto.php");     // quito ?cliente=3 de la URL
    exit();
}

// Lo que se escribió en los campos de "añadir" (solo se rellena si hubo un error, para no perderlo)
$nuevo = ["buscar_cliente" => "", "producto" => "", "cantidad_producto" => "1",
          "libre_descripcion" => "", "libre_cantidad" => "", "libre_precio" => "", "observacion" => ""];

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // ¿Qué botón se ha pulsado? Todos los botones del formulario se llaman "accion"
    $accion = $_POST['accion'] ?? "intro";

    if ($accion == "descartar"){
        unset($_SESSION['borrador_presupuesto']);
        header("Location: presupuestos.php?descartado=ok");
        exit();
    }

    // 1. GUARDAR EN EL BORRADOR TODO LO ESCRITO (cabecera y líneas), pulse el botón que pulse
    recogerFormulario($borrador, $_POST);

    if ($accion == "guardar"){
        // 2a. GUARDAR EN LA BD
        $errores = validarBorrador($borrador, $ac);

        if (count($errores) == 0){
            // ¿Hay que dar de alta al cliente?
            $clienteNuevo = null;
            if ($borrador['id_cliente'] == null && $borrador['registrar_cliente']){
                $clienteNuevo = new Cliente();
                $clienteNuevo->nombre = $borrador['cliente_nombre'];
                $clienteNuevo->tipo = $borrador['cliente_tipo'];
                $clienteNuevo->nif = ($borrador['cliente_nif'] == "") ? null : $borrador['cliente_nif'];
                $clienteNuevo->email = ($borrador['cliente_email'] == "") ? null : $borrador['cliente_email'];
                $clienteNuevo->telefono = ($borrador['cliente_telefono'] == "") ? null : $borrador['cliente_telefono'];
                $clienteNuevo->direccion = ($borrador['cliente_direccion'] == "") ? null : $borrador['cliente_direccion'];
            }

            $totales = calcularTotales($borrador['lineas']);
            $id_presupuesto = $ac->insertarPresupuesto($borrador, $totales['total'], $_SESSION['id_usuario'], $clienteNuevo);

            if ($id_presupuesto){
                unset($_SESSION['borrador_presupuesto']);    // el borrador ya no hace falta
                header("Location: verPresupuesto.php?id=" . $id_presupuesto . "&nuevo=ok");
                exit();
            }
            $errores[] = "No se ha podido guardar el presupuesto. Inténtalo de nuevo";
        }

    } else {
        // 2b. EJECUTAR EL BOTÓN PULSADO (añadir línea, subir, bajar, quitar, elegir cliente...)
        $errores = procesarAccion($accion, $borrador, $ac, $_POST, "precio_venta");
    }

    $_SESSION['borrador_presupuesto'] = $borrador;

    if (count($errores) == 0){
        // PRG: redirijo con GET para que F5 no repita la acción (no añada otra vez la misma línea)
        // El #ancla hace que el navegador baje directamente a la sección en la que estabas
        $ancla = in_array($accion, ["elegir_cliente", "cambiar_cliente"]) ? "#cliente" : "#lineas";
        header("Location: nuevoPresupuesto.php" . $ancla);
        exit();
    }

    // Hubo errores: conservo lo que se había escrito en los campos de "añadir"
    foreach ($nuevo as $campo => $valor){
        $nuevo[$campo] = trim($_POST[$campo] ?? $valor);
    }
}

// Datos para la vista
$tclientes = $ac->buscarClientes("", "");
$tproductos = $ac->getProductos();
$totales = calcularTotales($borrador['lineas']);

$titulo = "Nuevo presupuesto";
include "vistas/editorPresupuesto.php";
