<?php
// EXPORTAR MOVIMIENTOS A EXCEL entre dos fechas (y con los mismos filtros que la pantalla Movimientos).
//   exportarMovimientos.php?desde=2026-01-01&hasta=2026-12-31[&buscar=...&categoria=...]
// GET: solo descarga un archivo, no cambia nada en la BD
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "funciones.php";
require_once "excel.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;

$ac = AccesoDatos::initModelo();
$urlVolver = "informes.php";

// 1. LEER Y VALIDAR LOS FILTROS (igual que en movimientos.php)
$buscar = codigoDeSugerencia($_GET['buscar'] ?? "");
$categoria = leerFiltroCategoria();
$desde = $_GET['desde'] ?? "";
$hasta = $_GET['hasta'] ?? "";

if (($desde != "" && !fechaValida($desde)) || ($hasta != "" && !fechaValida($hasta))){
    $mensajeError = "LAS FECHAS NO SON VÁLIDAS";
    include "vistas/verError.php";
    exit();
}

// Con el formato AAAA-MM-DD, comparar los textos es comparar las fechas
if ($desde != "" && $hasta != "" && $desde > $hasta){
    $mensajeError = "LA FECHA \"DESDE\" NO PUEDE SER POSTERIOR A \"HASTA\"";
    include "vistas/verError.php";
    exit();
}

// true = todos (sin el límite de la pantalla) y del más antiguo al más nuevo
$movimientos = $ac->buscarMovimientos($buscar, $categoria, $desde, $hasta, true);

if (count($movimientos) == 0){
    $mensajeError = "NO HAY MOVIMIENTOS CON ESOS FILTROS: NO HAY NADA QUE EXPORTAR";
    include "vistas/verError.php";
    exit();
}

// 2. CREAR EL LIBRO DE EXCEL
$libro = new Spreadsheet();
$libro->getProperties()->setCreator("StockPyme")->setTitle("Movimientos");
$hoja = $libro->getActiveSheet();
$hoja->setTitle("Movimientos");

$fila = 2;
foreach ($movimientos as $mov){
    // La fecha se guarda como fecha de Excel (un número) para poder ordenar y filtrar por ella
    $hoja->setCellValue("A" . $fila, Date::PHPToExcel(new DateTime($mov->fecha)));
    $hoja->setCellValue("B" . $fila, $mov->tipo == "entrada" ? "Entrada" : "Salida");
    $hoja->setCellValueExplicit("C" . $fila, $mov->codigo, DataType::TYPE_STRING);
    $hoja->setCellValue("D" . $fila, $mov->nombre);
    // Las salidas en negativo: así la suma de la columna es lo que ha cambiado el stock
    $hoja->setCellValue("E" . $fila, $mov->tipo == "entrada" ? (int) $mov->cantidad : -(int) $mov->cantidad);
    $hoja->setCellValue("F" . $fila, $mov->usuario == null ? "" : $mov->usuario);
    $hoja->setCellValue("G" . $fila, $mov->observaciones == null ? "" : $mov->observaciones);
    $fila++;
}
$ultimaFila = $fila - 1;

$hoja->getStyle("A2:A" . $ultimaFila)->getNumberFormat()->setFormatCode("dd/mm/yyyy hh:mm");
// +10 en las entradas y -3 en las salidas
$hoja->getStyle("E2:E" . $ultimaFila)->getNumberFormat()->setFormatCode("+0;-0;0");

// Resumen debajo, con fórmulas: SUMAR.SI suma solo las celdas que cumplen la condición
$fila++;
$hoja->setCellValue("D" . $fila, "Total entradas");
$hoja->setCellValue("E" . $fila, '=SUMIF(E2:E' . $ultimaFila . ',">0")');
$fila++;
$hoja->setCellValue("D" . $fila, "Total salidas");
$hoja->setCellValue("E" . $fila, '=-SUMIF(E2:E' . $ultimaFila . ',"<0")');
$hoja->getStyle("D" . ($fila - 1) . ":E" . $fila)->getFont()->setBold(true);

prepararCabecera($hoja, ["Fecha", "Tipo", "Código", "Producto", "Unidades", "Usuario", "Observaciones"], $ultimaFila);

// Nombre del archivo con el periodo: movimientos_2026-01-01_a_2026-12-17.xlsx
$periodo = ($desde != "" ? $desde : "inicio") . "_a_" . ($hasta != "" ? $hasta : date("Y-m-d"));
descargarExcel($libro, "movimientos_" . $periodo . ".xlsx");
