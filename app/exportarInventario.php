<?php
// EXPORTAR EL INVENTARIO A EXCEL: todos los productos con su stock y lo que vale.
// GET: solo descarga un archivo, no cambia nada en la BD
require_once "sesion.php";
require_once "modelo/AccesoDatos.php";
require_once "excel.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

$ac = AccesoDatos::initModelo();
$productos = $ac->getInventario();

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
    $hoja->setCellValue("D" . $fila, $pro['proveedor'] ?? "");
    $hoja->setCellValue("E" . $fila, (int) $pro['stock']);
    $hoja->setCellValue("F" . $fila, (int) $pro['stock_minimo']);
    $hoja->setCellValue("G" . $fila, (float) $pro['precio_compra']);
    $hoja->setCellValue("H" . $fila, (float) $pro['precio_venta']);
    // Valor del stock como FÓRMULA de Excel: si cambias el stock o el precio en el Excel, se recalcula
    $hoja->setCellValue("I" . $fila, "=E" . $fila . "*G" . $fila);

    // Aviso en rojo para los que no tienen stock o están por debajo del mínimo
    if ($pro['stock'] <= 0){
        $aviso = "Sin stock";
    } else if ($pro['stock'] < $pro['stock_minimo']){
        $aviso = "Bajo mínimo";
    } else {
        $aviso = "";
    }
    $hoja->setCellValue("J" . $fila, $aviso);
    if ($aviso != ""){
        $hoja->getStyle("J" . $fila)->getFont()->setBold(true)->getColor()->setRGB("B91C1C");
    }
    $fila++;
}
$ultimaFila = $fila - 1;

// Fila de TOTAL con fórmulas SUMA (en el archivo se ve como =SUMA si Excel está en español)
if ($ultimaFila >= 2){
    $hoja->setCellValue("A" . $fila, "TOTAL");
    $hoja->setCellValue("E" . $fila, "=SUM(E2:E" . $ultimaFila . ")");
    $hoja->setCellValue("I" . $fila, "=SUM(I2:I" . $ultimaFila . ")");
    $hoja->getStyle("A" . $fila . ":J" . $fila)->getFont()->setBold(true);
    $hoja->getStyle("A" . $fila . ":J" . $fila)->getBorders()->getTop()->setBorderStyle("thin");
}

// Formato de euros en precios y valor (hasta la fila del total incluida)
$hoja->getStyle("G2:I" . $fila)->getNumberFormat()->setFormatCode(FORMATO_EUROS);

prepararCabecera($hoja, ["Código", "Producto", "Categoría", "Proveedor", "Stock", "Stock mínimo",
                         "Precio compra", "Precio venta", "Valor del stock", "Aviso"], $ultimaFila);

descargarExcel($libro, "inventario_" . date("Y-m-d") . ".xlsx");
