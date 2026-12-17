<?php
// INFORMES: tarjetas de resumen y 4 gráficos (Chart.js), más los botones para exportar a Excel.
// Aquí solo se preparan los datos; los gráficos los dibuja js/informes.js en el navegador.
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";      // euros()

$ac = AccesoDatos::initModelo();

// Los gráficos de movimientos miran los últimos 12 meses (el actual y los 11 anteriores), desde el día 1
$inicio = new DateTime("first day of this month");
$inicio->modify("-11 months");
$desde = $inicio->format("Y-m-d");

// ===================== 1. ENTRADAS Y SALIDAS POR MES =====================
// La consulta solo trae los meses con movimientos: preparo los 12 meses a 0 y relleno los que hay
$nombresMes = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"];
$porMes = [];
$mes = clone $inicio;
for ($i = 0; $i < 12; $i++){
    $clave = $mes->format("Y-m");                                    // "2026-03"
    $nombre = $nombresMes[$mes->format("n") - 1];
    $porMes[$clave] = [
        "etiqueta" => $nombre . " " . $mes->format("Y"),             // "marzo 2026" (tabla y tooltip)
        "corta"    => mb_substr($nombre, 0, 3),                       // "mar" (debajo de las columnas)
        "anio"     => $mes->format("Y"),
        "entradas" => 0,
        "salidas"  => 0
    ];
    $mes->modify("+1 month");
}
foreach ($ac->getMovimientosPorMes($desde) as $fila){
    if (isset($porMes[$fila['mes']])){
        $porMes[$fila['mes']]['entradas'] = (int) $fila['entradas'];
        $porMes[$fila['mes']]['salidas'] = (int) $fila['salidas'];
    }
}

// Debajo de las columnas solo cabe el mes corto ("mar"). El año se pone en una segunda línea
// en el primer mes y en enero: en Chart.js una etiqueta que es un array se escribe en varias líneas
$etiquetasMeses = [];
foreach (array_values($porMes) as $i => $fila){
    $etiquetasMeses[] = ($i == 0 || $fila['corta'] == "ene") ? [$fila['corta'], $fila['anio']] : $fila['corta'];
}

// ===================== 2. LOS 10 PRODUCTOS QUE MÁS SALEN =====================
$masSalidas = $ac->getProductosMasSalidas($desde, 10);

// ===================== 3. VALOR DEL STOCK POR CATEGORÍA =====================
// El administrador lo ve a precio de compra; un empleado no puede ver el coste, así que a precio de venta
$precioValor = esAdmin() ? "precio_compra" : "precio_venta";
$textoPrecio = esAdmin() ? "precio de compra" : "precio de venta";
$valorCategorias = $ac->getValorStockPorCategoria($precioValor);
$valorTotal = 0;
$unidadesTotal = 0;
foreach ($valorCategorias as $fila){
    $valorTotal += $fila['valor'];
    $unidadesTotal += $fila['unidades'];
}

// ===================== 4. PRESUPUESTOS POR ESTADO =====================
$presupuestos = $ac->getPresupuestosPorEstado();
$textosEstado = ["borrador" => "Borrador", "enviado" => "Enviado", "aceptado" => "Aceptado", "rechazado" => "Rechazado"];
// Tasa de aceptación: de los que el cliente ya ha contestado (aceptados + rechazados), cuántos se aceptaron
$decididos = $presupuestos['aceptado']['num'] + $presupuestos['rechazado']['num'];
$tasaAceptacion = $decididos > 0 ? round($presupuestos['aceptado']['num'] * 100 / $decididos) : null;

// ===================== TARJETAS =====================
$bajoMinimo = $ac->contarProductosBajoMinimo();
$hace30dias = date("Y-m-d", strtotime("-30 days"));
$salidas30 = $ac->sumarMovimientosDesde("salida", $hace30dias);
$entradas30 = $ac->sumarMovimientosDesde("entrada", $hace30dias);

// ===================== DATOS PARA LOS GRÁFICOS =====================
// Se pasan a JavaScript como JSON (json_encode convierte el array de PHP en un objeto de JavaScript)
$datosGraficos = [
    "meses" => [
        "titulos"   => array_column($porMes, "etiqueta"),     // "marzo 2026": título del tooltip
        "etiquetas" => $etiquetasMeses,                        // "mar": debajo de cada mes
        "entradas"  => array_column($porMes, "entradas"),
        "salidas"   => array_column($porMes, "salidas"),
    ],
    "masSalidas" => [
        "etiquetas" => array_map(fn($f) => $f['codigo'] . " · " . $f['nombre'], $masSalidas),
        "valores"   => array_map(fn($f) => (int) $f['unidades'], $masSalidas),
    ],
    "categorias" => [
        "etiquetas" => array_column($valorCategorias, "categoria"),
        "valores"   => array_map(fn($f) => round((float) $f['valor'], 2), $valorCategorias),
    ],
    "presupuestos" => [
        "etiquetas" => array_values($textosEstado),
        "valores"   => array_values(array_map(fn($p) => $p['num'], $presupuestos)),
        "importes"  => array_values(array_map(fn($p) => round($p['importe'], 2), $presupuestos)),
    ],
];

// Para no dibujar un gráfico vacío: ¿hay algo que enseñar en cada uno?
$hayMovimientos = array_sum($datosGraficos['meses']['entradas']) + array_sum($datosGraficos['meses']['salidas']) > 0;
$hayPresupuestos = array_sum($datosGraficos['presupuestos']['valores']) > 0;

// Fechas por defecto del formulario "Exportar movimientos": desde el 1 de enero hasta hoy
$exportarDesde = date("Y-01-01");
$exportarHasta = date("Y-m-d");

$titulo = "Informes";
include "vistas/verInformes.php";
