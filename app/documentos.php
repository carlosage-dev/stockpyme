<?php
// =====================================================================
// EDITOR DE DOCUMENTOS (presupuestos, pedidos de cliente y pedidos a proveedor)
//
// Mientras se edita, el documento es un BORRADOR que vive en la sesión:
//   $_SESSION['borrador_presupuesto'] = [ "cliente_nombre" => ..., "lineas" => [ [...], [...] ] ]
//   $_SESSION['borrador_pedido']      = (igual, pero sin usar la validez)
//   $_SESSION['borrador_compra']      = (igual, pero con "id_proveedor" en vez de cliente)
// No se toca la BD hasta pulsar "Guardar".
//
// Cada línea es un array:
//   [ "tipo" => "producto" | "libre" | "observacion",
//     "id_producto" => 3 | null, "codigo" => "CAB-001" | null, "descripcion" => "...",
//     "cantidad" => "2", "precio_unitario" => "55.00", "descuento" => "0", "iva" => "21" ]
// =====================================================================

const IVA_GENERAL = 21;

// Crea un borrador vacío
function nuevoBorrador(): array {
    return [
        "id_cliente" => null,            // null = cliente no registrado (se escriben sus datos)
        "cliente_tipo" => "particular",  // solo se usa si al guardar se registra el cliente
        "cliente_nombre" => "",
        "cliente_nif" => "",
        "cliente_direccion" => "",
        "cliente_email" => "",
        "cliente_telefono" => "",
        "registrar_cliente" => false,
        "fecha" => date("Y-m-d"),
        "validez_dias" => "30",
        "condiciones" => "",
        "lineas" => []
    ];
}

// Borrador vacío de un PEDIDO A PROVEEDOR: el mismo de siempre + los datos del proveedor.
// Los campos del cliente se quedan sin usar. Que exista la clave "id_proveedor" es lo que
// indica que el borrador es de un pedido a proveedor (ver esCompra)
function nuevoBorradorCompra(): array {
    $borrador = nuevoBorrador();
    $borrador['id_proveedor'] = null;
    $borrador['proveedor_nombre'] = "";
    $borrador['proveedor_cif'] = "";
    $borrador['proveedor_contacto'] = "";
    $borrador['proveedor_email'] = "";
    return $borrador;
}

// true si el borrador es de un pedido a proveedor
// (array_key_exists mira si existe la clave aunque valga null; isset daría false con null)
function esCompra(array $borrador): bool {
    return array_key_exists("id_proveedor", $borrador);
}

// Copia en el borrador los datos del proveedor elegido (solo para enseñarlos en el editor)
function copiarProveedorAlBorrador(array &$borrador, Proveedor $prov){
    $borrador['id_proveedor'] = $prov->id_proveedor;
    $borrador['proveedor_nombre'] = $prov->nombre;
    $borrador['proveedor_cif'] = $prov->cif;
    $borrador['proveedor_contacto'] = ($prov->contacto == null) ? "" : $prov->contacto;
    $borrador['proveedor_email'] = ($prov->email == null) ? "" : $prov->email;
}

// Copia los datos de un cliente registrado en el borrador (la "foto" del documento)
function copiarClienteAlBorrador(array &$borrador, Cliente $cli){
    $borrador['id_cliente'] = $cli->id_cliente;
    $borrador['cliente_tipo'] = $cli->tipo;
    $borrador['cliente_nombre'] = $cli->nombre;
    $borrador['cliente_nif'] = ($cli->nif == null) ? "" : $cli->nif;
    $borrador['cliente_direccion'] = ($cli->direccion == null) ? "" : $cli->direccion;
    $borrador['cliente_email'] = ($cli->email == null) ? "" : $cli->email;
    $borrador['cliente_telefono'] = ($cli->telefono == null) ? "" : $cli->telefono;
    $borrador['registrar_cliente'] = false;
}

// Carga en un borrador un documento ya guardado (para editarlo)
//   $doc: el Presupuesto o el PedidoCliente (cabecera)   $lineas: sus líneas (arrays de la BD)
function cargarBorrador($doc, array $lineas): array {
    $borrador = nuevoBorrador();
    $borrador['id_cliente'] = $doc->id_cliente;
    $borrador['cliente_nombre'] = $doc->cliente_nombre;
    $borrador['cliente_nif'] = ($doc->cliente_nif == null) ? "" : $doc->cliente_nif;
    $borrador['cliente_direccion'] = ($doc->cliente_direccion == null) ? "" : $doc->cliente_direccion;
    $borrador['cliente_email'] = ($doc->cliente_email == null) ? "" : $doc->cliente_email;
    $borrador['cliente_telefono'] = ($doc->cliente_telefono == null) ? "" : $doc->cliente_telefono;
    $borrador['fecha'] = $doc->fecha;
    // Solo los presupuestos tienen validez (instanceof comprueba de qué clase es el objeto)
    if ($doc instanceof Presupuesto){
        $borrador['validez_dias'] = (string) $doc->validez_dias;
    }
    $borrador['condiciones'] = ($doc->condiciones == null) ? "" : $doc->condiciones;
    $borrador['lineas'] = lineasDeLaBD($lineas);
    return $borrador;
}

// Carga en un borrador un PEDIDO A PROVEEDOR ya guardado (para editarlo)
function cargarBorradorCompra(PedidoProveedor $ped, array $lineas): array {
    $borrador = nuevoBorradorCompra();
    $borrador['id_proveedor'] = $ped->id_proveedor;
    $borrador['proveedor_nombre'] = $ped->proveedor_nombre;
    $borrador['proveedor_cif'] = $ped->proveedor_cif;
    $borrador['proveedor_contacto'] = ($ped->proveedor_contacto == null) ? "" : $ped->proveedor_contacto;
    $borrador['proveedor_email'] = ($ped->proveedor_email == null) ? "" : $ped->proveedor_email;
    $borrador['fecha'] = $ped->fecha;
    $borrador['condiciones'] = ($ped->condiciones == null) ? "" : $ped->condiciones;
    $borrador['lineas'] = lineasDeLaBD($lineas);
    return $borrador;
}

// Convierte las líneas que vienen de la BD en líneas del borrador
function lineasDeLaBD(array $lineas): array {
    $resultado = [];
    foreach ($lineas as $linea){
        $esObservacion = ($linea['tipo'] == "observacion");
        // La BD devuelve los DECIMAL como "2.00": (float) quita los ceros que sobran -> "2"
        $resultado[] = [
            "tipo" => $linea['tipo'],
            "id_producto" => $linea['id_producto'],
            "codigo" => $linea['codigo'],
            "descripcion" => $linea['descripcion'],
            "cantidad" => $esObservacion ? null : (string) (float) $linea['cantidad'],
            "precio_unitario" => $esObservacion ? null : $linea['precio_unitario'],
            "descuento" => (string) (float) $linea['descuento'],
            "iva" => $linea['iva']
        ];
    }
    return $resultado;
}

// Si el cliente no está registrado y se marcó la casilla, prepara el Cliente para darlo de alta
// Si no, devuelve null
function clienteNuevoDesdeBorrador(array $borrador){
    if ($borrador['id_cliente'] != null || !$borrador['registrar_cliente']){
        return null;
    }
    $cli = new Cliente();
    $cli->nombre = $borrador['cliente_nombre'];
    $cli->tipo = $borrador['cliente_tipo'];
    $cli->nif = ($borrador['cliente_nif'] == "") ? null : $borrador['cliente_nif'];
    $cli->email = ($borrador['cliente_email'] == "") ? null : $borrador['cliente_email'];
    $cli->telefono = ($borrador['cliente_telefono'] == "") ? null : $borrador['cliente_telefono'];
    $cli->direccion = ($borrador['cliente_direccion'] == "") ? null : $borrador['cliente_direccion'];
    return $cli;
}

// Campos de "añadir" del editor (cliente, producto, línea libre, observación)
// Vacíos normalmente; si hubo un error, con lo que se había escrito para no perderlo
function camposNuevos(array $post = []): array {
    $campos = ["buscar_cliente" => "", "buscar_proveedor" => "", "producto" => "", "cantidad_producto" => "1",
               "libre_descripcion" => "", "libre_cantidad" => "", "libre_precio" => "", "observacion" => ""];
    foreach ($campos as $campo => $valor){
        $campos[$campo] = trim($post[$campo] ?? $valor);
    }
    return $campos;
}

// "12,5" -> "12.5" (aceptamos coma o punto decimal)
function normalizarNumero(string $texto): string {
    return str_replace(",", ".", trim($texto));
}

// Lee un campo de una línea del formulario: name="cantidad[2]" llega como $post['cantidad'][2]
function campoLinea(array $post, string $campo, int $i, string $porDefecto): string {
    if (isset($post[$campo]) && is_array($post[$campo]) && isset($post[$campo][$i])){
        return trim($post[$campo][$i]);
    }
    return $porDefecto;
}

// Copia en el borrador TODO lo que hay escrito en el formulario (cabecera y líneas).
// Se hace en cada POST, pulse el botón que pulse, para no perder nada de lo escrito.
function recogerFormulario(array &$borrador, array $post){
    // Los datos del cliente solo se escriben a mano si NO es un cliente registrado
    // (en los pedidos a proveedor no hay cliente: el proveedor se elige de la lista)
    if (!esCompra($borrador) && $borrador['id_cliente'] == null){
        $tipo = $post['cliente_tipo'] ?? "";
        $borrador['cliente_tipo'] = in_array($tipo, ["empresa", "particular"]) ? $tipo : "particular";
        $borrador['cliente_nombre'] = trim($post['cliente_nombre'] ?? "");
        $borrador['cliente_nif'] = limpiarNif(trim($post['cliente_nif'] ?? ""));
        $borrador['cliente_direccion'] = trim($post['cliente_direccion'] ?? "");
        $borrador['cliente_email'] = trim($post['cliente_email'] ?? "");
        $borrador['cliente_telefono'] = trim($post['cliente_telefono'] ?? "");
        $borrador['registrar_cliente'] = isset($post['registrar_cliente']);
    }

    $borrador['fecha'] = trim($post['fecha'] ?? $borrador['fecha']);
    $borrador['validez_dias'] = trim($post['validez_dias'] ?? $borrador['validez_dias']);
    $borrador['condiciones'] = trim($post['condiciones'] ?? $borrador['condiciones']);

    foreach ($borrador['lineas'] as $i => $linea){
        $borrador['lineas'][$i]['descripcion'] = campoLinea($post, "descripcion", $i, $linea['descripcion']);
        if ($linea['tipo'] != "observacion"){
            $borrador['lineas'][$i]['cantidad'] = normalizarNumero(campoLinea($post, "cantidad", $i, $linea['cantidad']));
            $borrador['lineas'][$i]['precio_unitario'] = normalizarNumero(campoLinea($post, "precio", $i, $linea['precio_unitario']));
            $borrador['lineas'][$i]['descuento'] = normalizarNumero(campoLinea($post, "descuento", $i, $linea['descuento']));
        }
    }
}

// Intercambia dos líneas de sitio (para subir y bajar)
function intercambiarLineas(array &$lineas, int $a, int $b){
    if (isset($lineas[$a]) && isset($lineas[$b])){
        $aux = $lineas[$a];
        $lineas[$a] = $lineas[$b];
        $lineas[$b] = $aux;
    }
}

// Ejecuta el botón pulsado. Devuelve los errores (vacío si ha ido bien).
//   $precioSugerido: "precio_venta" en presupuestos y pedidos de cliente,
//                    "precio_compra" en pedidos a proveedor (lo que nos cuesta a nosotros)
function procesarAccion(string $accion, array &$borrador, $ac, array $post, string $precioSugerido): array {
    $errores = [];

    // INTRO: si se pulsa Enter en un campo, decidimos qué quería hacer
    if ($accion == "intro"){
        if (trim($post['producto'] ?? "") != ""){
            $accion = "anadir_producto";
        } else if (trim($post['observacion'] ?? "") != ""){
            $accion = "anadir_observacion";
        } else if (trim($post['buscar_cliente'] ?? "") != ""){
            $accion = "elegir_cliente";
        } else if (trim($post['buscar_proveedor'] ?? "") != ""){
            $accion = "elegir_proveedor";
        }
    }

    // Botones de cada línea: "subir-2", "bajar-2", "quitar-2"
    $partes = explode("-", $accion);
    $posicion = (count($partes) == 2 && ctype_digit($partes[1])) ? (int) $partes[1] : -1;

    if ($accion == "elegir_cliente"){
        // La sugerencia es "#3 | Nombre (NIF)": nos quedamos con el id que va detrás de #
        $id = ltrim(codigoDeSugerencia($post['buscar_cliente'] ?? ""), "#");
        $cli = ctype_digit($id) ? $ac->getCliente($id) : false;
        if ($cli){
            copiarClienteAlBorrador($borrador, $cli);
        } else {
            $errores[] = "Elige un cliente de la lista de sugerencias (escribe parte de su nombre o NIF)";
        }

    } else if ($accion == "cambiar_cliente"){
        // Vuelve a "cliente no registrado" con los campos vacíos
        $borrador['id_cliente'] = null;
        $borrador['cliente_nombre'] = "";
        $borrador['cliente_nif'] = "";
        $borrador['cliente_direccion'] = "";
        $borrador['cliente_email'] = "";
        $borrador['cliente_telefono'] = "";

    } else if ($accion == "elegir_proveedor"){
        // Igual que con los clientes: la sugerencia es "#2 | Nombre (CIF)"
        $id = ltrim(codigoDeSugerencia($post['buscar_proveedor'] ?? ""), "#");
        $prov = ctype_digit($id) ? $ac->getProveedor($id) : false;
        if ($prov){
            copiarProveedorAlBorrador($borrador, $prov);
        } else {
            $errores[] = "Elige un proveedor de la lista de sugerencias (escribe parte de su nombre o CIF)";
        }

    } else if ($accion == "cambiar_proveedor"){
        $borrador['id_proveedor'] = null;
        $borrador['proveedor_nombre'] = "";
        $borrador['proveedor_cif'] = "";
        $borrador['proveedor_contacto'] = "";
        $borrador['proveedor_email'] = "";

    } else if ($accion == "anadir_producto"){
        $codigo = codigoDeSugerencia($post['producto'] ?? "");
        $cantidad = trim($post['cantidad_producto'] ?? "1");
        $pro = ($codigo == "") ? false : $ac->getProductoPorCodigo($codigo);
        if (!$pro){
            $errores[] = "No encuentro el producto \"" . $codigo . "\". Escribe parte del código o del nombre y elígelo de la lista";
        } else if (!ctype_digit($cantidad) || $cantidad == 0){
            $errores[] = "La cantidad del producto debe ser un número entero mayor que 0";
        } else {
            $borrador['lineas'][] = [
                "tipo" => "producto",
                "id_producto" => $pro->id_producto,
                "codigo" => $pro->codigo,
                "descripcion" => $pro->nombre,
                "cantidad" => $cantidad,
                "precio_unitario" => $pro->$precioSugerido,
                "descuento" => "0",
                "iva" => IVA_GENERAL
            ];
        }

    } else if ($accion == "anadir_libre"){
        $descripcion = trim($post['libre_descripcion'] ?? "");
        if (esCompra($borrador)){
            // Lo que se pide al proveedor entra luego en el stock: tiene que ser un producto
            $errores[] = "En un pedido a proveedor solo se pueden añadir productos y observaciones";
        } else if ($descripcion == ""){
            $errores[] = "Escribe el concepto de la línea libre (ej: Mano de obra)";
        } else {
            $cantidad = normalizarNumero($post['libre_cantidad'] ?? "");
            $precio = normalizarNumero($post['libre_precio'] ?? "");
            $borrador['lineas'][] = [
                "tipo" => "libre",
                "id_producto" => null,
                "codigo" => null,
                "descripcion" => $descripcion,
                "cantidad" => ($cantidad == "") ? "1" : $cantidad,
                "precio_unitario" => ($precio == "") ? "0" : $precio,
                "descuento" => "0",
                "iva" => IVA_GENERAL
            ];
        }

    } else if ($accion == "anadir_observacion"){
        $texto = trim($post['observacion'] ?? "");
        if ($texto == ""){
            $errores[] = "Escribe el texto de la observación";
        } else {
            $borrador['lineas'][] = [
                "tipo" => "observacion",
                "id_producto" => null,
                "codigo" => null,
                "descripcion" => $texto,
                "cantidad" => null,
                "precio_unitario" => null,
                "descuento" => "0",
                "iva" => IVA_GENERAL
            ];
        }

    } else if ($partes[0] == "subir" && $posicion > 0){
        intercambiarLineas($borrador['lineas'], $posicion, $posicion - 1);

    } else if ($partes[0] == "bajar" && $posicion >= 0){
        intercambiarLineas($borrador['lineas'], $posicion, $posicion + 1);

    } else if ($partes[0] == "quitar" && isset($borrador['lineas'][$posicion])){
        unset($borrador['lineas'][$posicion]);
        // array_values renumera las posiciones (0, 1, 2...) para que no queden huecos
        $borrador['lineas'] = array_values($borrador['lineas']);
    }

    return $errores;
}

// Importe de una línea: cantidad x precio, menos el descuento, redondeado a 2 decimales
function importeLinea(array $linea): float {
    if ($linea['tipo'] == "observacion" || !is_numeric($linea['cantidad']) || !is_numeric($linea['precio_unitario'])){
        return 0;
    }
    $descuento = is_numeric($linea['descuento']) ? $linea['descuento'] : 0;
    return round($linea['cantidad'] * $linea['precio_unitario'] * (1 - $descuento / 100), 2);
}

// Totales del documento: base imponible, IVA (agrupado por tipo de IVA) y total
//   ["base" => 257.84, "ivas" => ["21" => 54.15], "total" => 311.99]
function calcularTotales(array $lineas): array {
    $bases = [];
    foreach ($lineas as $linea){
        if ($linea['tipo'] != "observacion"){
            $tipoIva = (string) (float) $linea['iva'];      // "21.00" y 21 -> "21"
            $bases[$tipoIva] = ($bases[$tipoIva] ?? 0) + importeLinea($linea);
        }
    }

    $base = 0;
    $ivas = [];
    foreach ($bases as $tipoIva => $baseTipo){
        $ivas[$tipoIva] = round($baseTipo * $tipoIva / 100, 2);
        $base += $baseTipo;
    }

    return ["base" => round($base, 2), "ivas" => $ivas, "total" => round($base + array_sum($ivas), 2)];
}

// Formato español para importes: 1234.5 -> "1.234,50 €"
function euros($importe): string {
    return number_format((float) $importe, 2, ',', '.') . " €";
}

// Comprueba el borrador antes de guardarlo. Devuelve la lista de errores.
//   $conValidez: true en presupuestos, false en pedidos (no tienen validez)
function validarBorrador(array $borrador, $ac, bool $conValidez = true): array {
    $errores = [];

    // CLIENTE
    if ($borrador['cliente_nombre'] == ""){
        $errores[] = "Elige un cliente registrado o escribe al menos el nombre del cliente";
    } else if ($borrador['id_cliente'] == null){
        if ($borrador['registrar_cliente']){
            // Se va a dar de alta: mismas reglas que en el apartado Clientes
            $erroresCliente = validarCliente($ac, $borrador['cliente_nombre'], $borrador['cliente_tipo'], $borrador['cliente_nif'],
                                             $borrador['cliente_email'], $borrador['cliente_telefono'], $borrador['cliente_direccion']);
            foreach ($erroresCliente as $error){
                $errores[] = "Cliente: " . $error;
            }
        } else {
            if ($borrador['cliente_nif'] != "" && !nifValido($borrador['cliente_nif'])){
                $errores[] = "El NIF/CIF del cliente no es válido";
            }
            if ($borrador['cliente_email'] != "" && !filter_var($borrador['cliente_email'], FILTER_VALIDATE_EMAIL)){
                $errores[] = "El email del cliente no tiene un formato válido";
            }
        }
    }

    // DATOS DEL DOCUMENTO
    if (!fechaValida($borrador['fecha'])){
        $errores[] = "La fecha no es válida";
    }
    if ($conValidez && (!ctype_digit($borrador['validez_dias']) || $borrador['validez_dias'] < 1 || $borrador['validez_dias'] > 365)){
        $errores[] = "La validez debe ser un número de días entre 1 y 365";
    }

    // LÍNEAS (array_merge junta los errores de las líneas con los de arriba)
    return array_merge($errores, validarLineas($borrador['lineas']));
}

// Comprueba un borrador de PEDIDO A PROVEEDOR antes de guardarlo. Devuelve la lista de errores.
function validarBorradorCompra(array $borrador): array {
    $errores = [];

    if ($borrador['id_proveedor'] == null){
        $errores[] = "Elige el proveedor al que le haces el pedido";
    }
    if (!fechaValida($borrador['fecha'])){
        $errores[] = "La fecha no es válida";
    }
    foreach ($borrador['lineas'] as $i => $linea){
        if ($linea['tipo'] == "libre"){
            $errores[] = "Línea " . ($i + 1) . ": en un pedido a proveedor no puede haber líneas libres";
        }
    }

    return array_merge($errores, validarLineas($borrador['lineas'], "un producto"));
}

// Comprueba las líneas de cualquier documento (la usan validarBorrador y validarBorradorCompra)
//   $queAnadir: lo que se pide si no hay ninguna línea con importe
function validarLineas(array $lineas, string $queAnadir = "un producto o una línea libre"): array {
    $errores = [];
    $lineasConImporte = 0;
    foreach ($lineas as $i => $linea){
        $num = "Línea " . ($i + 1) . ": ";

        if ($linea['descripcion'] == ""){
            $errores[] = $num . "la descripción no puede estar vacía";
        } else if (mb_strlen($linea['descripcion']) > 255){
            $errores[] = $num . "la descripción no puede tener más de 255 caracteres";
        }

        if ($linea['tipo'] == "observacion"){
            continue;   // las observaciones solo llevan texto
        }
        $lineasConImporte++;

        // Los productos van en unidades enteras (luego salen del stock); las líneas libres admiten decimales (2,5 h)
        if ($linea['tipo'] == "producto" && (!ctype_digit($linea['cantidad']) || $linea['cantidad'] == 0)){
            $errores[] = $num . "la cantidad de un producto debe ser un número entero mayor que 0";
        } else if (!is_numeric($linea['cantidad']) || $linea['cantidad'] <= 0){
            $errores[] = $num . "la cantidad debe ser un número mayor que 0";
        }

        if (!is_numeric($linea['precio_unitario']) || $linea['precio_unitario'] < 0){
            $errores[] = $num . "el precio debe ser un número mayor o igual que 0";
        }

        if (!is_numeric($linea['descuento']) || $linea['descuento'] < 0 || $linea['descuento'] > 100){
            $errores[] = $num . "el descuento debe ser un número entre 0 y 100";
        }
    }

    if ($lineasConImporte == 0){
        $errores[] = "Añade al menos " . $queAnadir;
    }

    return $errores;
}
