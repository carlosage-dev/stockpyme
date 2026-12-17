<?php
// AYUDAS PARA EXPORTAR A EXCEL con PhpSpreadsheet (la misma librería que usa el importador).
// Las usan exportarInventario.php y exportarMovimientos.php
require_once __DIR__ . "/../vendor/autoload.php";   // Composer: carga PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Formato de los importes: 1.234,50 € (Excel pone el punto y la coma según el idioma del ordenador)
const FORMATO_EUROS = '#,##0.00 "€"';

// Escribe la fila de títulos en la fila 1 (negrita y fondo gris), la deja fija al bajar
// y pone el filtro de Excel (las flechitas de cada columna) sobre toda la tabla.
// $ultimaFila: la última fila con datos (para saber hasta dónde llega el filtro)
function prepararCabecera(Worksheet $hoja, array $titulos, int $ultimaFila): void {
    $hoja->fromArray($titulos, null, "A1");

    // Letra de la última columna: la 1 es A, la 2 es B... (chr(65) es "A")
    $ultimaColumna = chr(64 + count($titulos));
    $cabecera = $hoja->getStyle("A1:" . $ultimaColumna . "1");
    $cabecera->getFont()->setBold(true);
    $cabecera->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB("E3E7ED");

    $hoja->freezePane("A2");                                           // la fila 1 no se mueve al bajar
    $hoja->setAutoFilter("A1:" . $ultimaColumna . max(1, $ultimaFila)); // filtros en los títulos

    // Cada columna, del ancho de lo que tiene dentro
    for ($i = 1; $i <= count($titulos); $i++){
        $hoja->getColumnDimension(chr(64 + $i))->setAutoSize(true);
    }
}

// Manda el libro al navegador como un archivo .xlsx para descargar y termina
function descargarExcel(Spreadsheet $libro, string $nombreArchivo): void {
    // Estas cabeceras le dicen al navegador que es un Excel y que lo guarde con ese nombre (no lo abra como página)
    header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header("Cache-Control: max-age=0");

    $escritor = new Xlsx($libro);
    $escritor->save("php://output");   // php://output = escribir directamente en la respuesta
    exit();
}
