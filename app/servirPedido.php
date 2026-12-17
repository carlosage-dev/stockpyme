<?php
// SERVIR un pedido de cliente: lo que se entrega sale del stock.
// GET: muestra los productos a los que les falta algo, con "Sale ahora" relleno con lo que se puede servir
// POST: valida las cantidades (sin pasar del stock) y lo guarda todo en una transacción (AccesoDatos::registrarServicio)
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";

$ac = AccesoDatos::initModelo();
$urlVolver = "pedidos.php";

// El id viene en la URL: servirPedido.php?id=3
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

// Solo se sirve un pedido pendiente o servido en parte
if (!$ped->puedeServirse()){
    $urlVolver = "verPedido.php?id=" . $id_pedido;
    $mensajeError = "EL PEDIDO " . $ped->numero . " ESTÁ " . mb_strtoupper($ped->textoEstado()) . ": YA NO QUEDA NADA POR SERVIR";
    include "vistas/verError.php";
    exit();
}

// Productos a los que todavía les falta algo, con el stock que hay ahora.
// Las líneas libres (mano de obra, portes...) no salen del almacén: solo las cuento para avisar
$pendientes = [];
$lineasLibres = 0;
foreach ($ac->getLineasParaServir($id_pedido) as $linea){
    if ($linea['tipo'] == "libre"){
        $lineasLibres++;
    } else if ($linea['tipo'] == "producto" && $linea['cantidad_servida'] < $linea['cantidad']){
        // Las cantidades de producto son enteras, pero la columna es decimal ("10.00"): (int) las deja en 10
        $linea['falta'] = (int) $linea['cantidad'] - (int) $linea['cantidad_servida'];
        $linea['stock'] = (int) $linea['stock'];
        $pendientes[] = $linea;
    }
}

// Lo que hay escrito en "Sale ahora": la primera vez, lo que falta o el stock que haya si es menos
// (o todo a 0 si se ha pulsado "Empezar con todo a 0": servirPedido.php?id=3&vacio=1)
$salen = [];
$hayFaltaDeStock = false;
foreach ($pendientes as $linea){
    $puedeSalir = max(0, min($linea['falta'], $linea['stock']));
    $salen[$linea['id_linea']] = isset($_GET['vacio']) ? "0" : (string) $puedeSalir;
    if ($linea['stock'] < $linea['falta']){
        $hayFaltaDeStock = true;
    }
}
$albaran = "";
$errores = [];

if ($_SERVER['REQUEST_METHOD'] == "POST"){

    // 1. RECOGER: los campos se llaman sale[id_linea] y llegan como un array
    $salePost = (isset($_POST['sale']) && is_array($_POST['sale'])) ? $_POST['sale'] : [];
    $albaran = trim($_POST['albaran'] ?? "");

    // 2. VALIDAR cada línea y quedarme con las que sacan algo
    $cantidades = [];       // [id_linea => unidades] que se van a servir
    $porProducto = [];      // [id_producto => unidades] por si el mismo producto está en dos líneas
    foreach ($pendientes as $linea){
        $id_linea = $linea['id_linea'];
        $valor = trim($salePost[$id_linea] ?? "0");
        if ($valor == ""){
            $valor = "0";      // vacío = no sale nada de esa línea
        }
        $salen[$id_linea] = $valor;

        if (!ctype_digit($valor)){
            $errores[] = $linea['codigo'] . ": lo que sale tiene que ser un número entero (0 si no sale nada)";
        } else if ($valor > $linea['falta']){
            $errores[] = $linea['codigo'] . ": solo faltan " . $linea['falta'] . " unidades y has puesto " . $valor;
        } else if ($valor > 0){
            $cantidades[$id_linea] = (int) $valor;
            $porProducto[$linea['id_producto']] = ($porProducto[$linea['id_producto']] ?? 0) + (int) $valor;
            // No puede salir más de lo que hay en el almacén (sumando todas las líneas de ese producto)
            if ($porProducto[$linea['id_producto']] > $linea['stock']){
                $errores[] = $linea['codigo'] . ": solo hay " . $linea['stock'] . " en stock y quieres sacar " . $porProducto[$linea['id_producto']];
            }
        }
    }

    if (mb_strlen($albaran) > 100){
        $errores[] = "El número de albarán no puede tener más de 100 caracteres";
    }

    // Si quedan productos por servir, hay que sacar al menos uno.
    // (Si el pedido solo tiene líneas libres, el botón sirve para marcarlo como servido)
    if (count($errores) == 0 && count($cantidades) == 0 && count($pendientes) > 0){
        $errores[] = "No has puesto nada en \"Sale ahora\": escribe al menos una cantidad mayor que 0";
    }

    // 3. GUARDAR: las salidas llevan el número del pedido (y el del albarán, si lo hay) en las observaciones
    if (count($errores) == 0){
        $observaciones = "Entrega " . $ped->numero . ($albaran != "" ? " · Albarán " . $albaran : "");
        $estado = $ac->registrarServicio($id_pedido, $cantidades, $_SESSION['id_usuario'], $observaciones);

        if ($estado){
            header("Location: verPedido.php?id=" . $id_pedido . "&servido=" . $estado);
            exit();
        }
        $errores[] = "No se ha podido servir el pedido. Puede que el stock o el pedido hayan cambiado mientras tanto: vuelve a cargar la página y revísalo";
    }
}

$titulo = "Servir el pedido " . $ped->numero;
include "vistas/formServir.php";
