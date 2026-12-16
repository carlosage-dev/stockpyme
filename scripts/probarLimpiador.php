<?php
// PRUEBAS DE LimpiadorDatos
// Uso (desde la carpeta stockpyme):  php scripts/probarLimpiador.php
require_once __DIR__ . "/../app/modelo/LimpiadorDatos.php";

$aciertos = 0;
$fallos = 0;

// Compara lo que devuelve una función con lo que esperamos
function comprobar($descripcion, $obtenido, $esperado){
    global $aciertos, $fallos;
    if ($obtenido === $esperado){
        echo "  OK     " . $descripcion . "\n";
        $aciertos++;
    } else {
        echo "  FALLO  " . $descripcion . " -> se esperaba " . var_export($esperado, true)
             . " y se obtuvo " . var_export($obtenido, true) . "\n";
        $fallos++;
    }
}

echo "TEXTOS\n";
comprobar('"  Cable   unipolar "', LimpiadorDatos::limpiarTexto("  Cable   unipolar "), "Cable unipolar");
comprobar('null', LimpiadorDatos::limpiarTexto(null), "");

echo "CÓDIGOS\n";
comprobar('" cab-003 "', LimpiadorDatos::limpiarCodigo(" cab-003 "), "CAB-003");

echo "CATEGORÍAS\n";
comprobar('"ILUMINACIÓN"', LimpiadorDatos::limpiarCategoria("ILUMINACIÓN"), "Iluminación");
comprobar('"cableado"', LimpiadorDatos::limpiarCategoria("cableado"), "Cableado");

echo "PRECIOS\n";
comprobar('"38,50 €"', LimpiadorDatos::limpiarPrecio("38,50 €"), 38.5);
comprobar('"55 €"', LimpiadorDatos::limpiarPrecio("55 €"), 55.0);
comprobar('"89,90€"', LimpiadorDatos::limpiarPrecio("89,90€"), 89.9);
comprobar('"9.80"', LimpiadorDatos::limpiarPrecio("9.80"), 9.8);
comprobar('"1.234,50"', LimpiadorDatos::limpiarPrecio("1.234,50"), 1234.5);
comprobar('12.5 (número)', LimpiadorDatos::limpiarPrecio(12.5), 12.5);
comprobar('"" (vacío)', LimpiadorDatos::limpiarPrecio(""), null);
comprobar('"abc"', LimpiadorDatos::limpiarPrecio("abc"), null);
comprobar('"-5"', LimpiadorDatos::limpiarPrecio("-5"), null);

echo "ENTEROS\n";
comprobar('"12"', LimpiadorDatos::limpiarEntero("12"), 12);
comprobar('"7 uds"', LimpiadorDatos::limpiarEntero("7 uds"), 7);
comprobar('25 (número)', LimpiadorDatos::limpiarEntero(25), 25);
comprobar('7.0 (número)', LimpiadorDatos::limpiarEntero(7.0), 7);
comprobar('"-4"', LimpiadorDatos::limpiarEntero("-4"), null);
comprobar('"cuarenta"', LimpiadorDatos::limpiarEntero("cuarenta"), null);
comprobar('"2.5"', LimpiadorDatos::limpiarEntero("2.5"), null);

echo "FILAS VACÍAS\n";
comprobar('[null, "", "  "]', LimpiadorDatos::esFilaVacia([null, "", "  "]), true);
comprobar('["CAB-001", ""]', LimpiadorDatos::esFilaVacia(["CAB-001", ""]), false);

echo "\nRESULTADO: " . $aciertos . " OK, " . $fallos . " fallos\n";
