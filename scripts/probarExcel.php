<?php
// PRUEBA: leer un Excel con PhpSpreadsheet y mostrar sus filas
// Uso (desde la carpeta stockpyme):  php scripts/probarExcel.php
require_once __DIR__ . "/../vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\IOFactory;

$archivo = __DIR__ . "/../ejemplos/inventario_tienda.xlsx";

// 1. Abrir el archivo (detecta solo si es .xlsx, .xls, .csv...)
$libro = IOFactory::load($archivo);

// 2. Coger la hoja activa (la que estaba abierta al guardar el Excel)
$hoja = $libro->getActiveSheet();
echo "Hoja: " . $hoja->getTitle() . "\n";

// 3. Pasar la hoja a un array de PHP: una fila = un array de celdas
$filas = $hoja->toArray(null, true, false, false);

echo "Número de filas: " . count($filas) . "\n\n";

// 4. Mostrar cada fila con su número (como en Excel, empezando en 1)
foreach ($filas as $i => $fila){
    echo "Fila " . ($i + 1) . ": ";
    echo implode(" | ", $fila);
    echo "\n";
}