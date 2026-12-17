<?php
// EXPORTAR EL INVENTARIO A EXCEL: todos los productos con su stock y lo que vale.
// GET: solo descarga un archivo, no cambia nada en la BD
// El administrador lo recibe con proveedor y precio de compra. Un empleado no puede ver
// esos datos: su Excel no tiene esas columnas y el valor del stock va a precio de venta.
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "excel.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

$ac = AccesoDatos::initModelo();
$productos = $ac->getInventario();
$conCoste = esAdmin();

// COLUMNAS: letra de cada una según quién descarga el Excel
if ($conCoste){
    $titulos = ["Código", "Producto", "Categoría", "Proveedor", "Stock", "Stock mínimo",
                "Precio compra", "Precio venta", "Valor del stock", "Aviso"];
    // A Código, B Producto, C Categoría, D Proveedor, E Stock, F Mínimo, G Compra, H Venta, I Valor, J Aviso
    [$cStock, $cMinimo, $cPrecioValor, $cPrimerPrecio, $cValor, $cAviso] = ["E", "F", "G", "G", "I", "J"];
} else {
    $titulos = ["Código", "Producto", "Categoría", "Stock", "Stock mínimo",
                "Precio venta", "Valor del stock (PVP)", "Aviso"];
    // A Código, B Producto, C Categoría, D Stock, E Mínimo, F Venta, G Valor, H Aviso
    [$cStock, $cMinimo, $cPrecioValor, $cPrimerPrecio, $cValor, $cAviso] = ["D", "E", "F", "F", "G", "H"];
}

$libro = new Spreadsheet();
$libro->getProperties()->setCreator("StockPyme")->setTitle("Inventario");
$hoja = $libro->getActiveSheet();
$hoja->setTitle("Inventario");

// Una fila por producto, empezando en la 2 (la 1 es la de los títulos)
$fila = 2;
foreach ($productos as $pro){
    // El código va como TEXTO: si no, un código como "0012" se convertiría en el número 12
    $hoja->setCellValueExplicit("A" . $fila, $pro['codigo'], DataType::TYPE_STRING);
    $hoja->setCellValue("B" . $fila, $pro['nombre']);
    $hoja->setCellValue("C" . $fila, $pro['categoria'] ?? "");
    if ($conCoste){
        $hoja->setCellValue("D" . $fila, $pro['proveedor'] ?? "");
        $hoja->setCellValue("G" . $fila, (float) $pro['precio_compra']);
        $hoja->setCellValue("H" . $fila, (float) $pro['precio_venta']);
    } else {
        $hoja->setCellValue("F" . $fila, (float) $pro['precio_venta']);
    }
    $hoja->setCellValue($cStock . $fila, (int) $pro['stock']);
    $hoja->setCellValue($cMinimo . $fila, (int) $pro['stock_minimo']);
    // Valor del stock como FÓRMULA de Excel: si cambias el stock o el precio en el Excel, se recalcula
    $hoja->setCellValue($cValor . $fila, "=" . $cStock . $fila . "*" . $cPrecioValor . $fila);

    // Aviso en rojo para los que no tienen stock o están por debajo del mínimo
    if ($pro['stock'] <= 0){
        $aviso = "Sin stock";
    } else if ($pro['stock'] < $pro['stock_minimo']){
        $aviso = "Bajo mínimo";
    } else {
        $aviso = "";
    }
    $hoja->setCellValue($cAviso . $fila, $aviso);
    if ($aviso != ""){
        $hoja->getStyle($cAviso . $fila)->getFont()->setBold(true)->getColor()->setRGB("B91C1C");
    }
    $fila++;
}
$ultimaFila = $fila - 1;

// Fila de TOTAL con fórmulas SUMA (en el archivo se ve como =SUMA si Excel está en español)
if ($ultimaFila >= 2){
    $hoja->setCellValue("A" . $fila, "TOTAL");
    $hoja->setCellValue($cStock . $fila, "=SUM(" . $cStock . "2:" . $cStock . $ultimaFila . ")");
    $hoja->setCellValue($cValor . $fila, "=SUM(" . $cValor . "2:" . $cValor . $ultimaFila . ")");
    $hoja->getStyle("A" . $fila . ":" . $cAviso . $fila)->getFont()->setBold(true);
    $hoja->getStyle("A" . $fila . ":" . $cAviso . $fila)->getBorders()->getTop()->setBorderStyle("thin");
}

// Formato de euros en precios y valor (hasta la fila del total incluida)
$hoja->getStyle($cPrimerPrecio . "2:" . $cValor . $fila)->getNumberFormat()->setFormatCode(FORMATO_EUROS);

prepararCabecera($hoja, $titulos, $ultimaFila);

descargarExcel($libro, "inventario_" . date("Y-m-d") . ".xlsx");
