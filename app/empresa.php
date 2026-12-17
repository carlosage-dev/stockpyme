<?php
// =====================================================================
// DATOS DE LA EMPRESA que usa StockPyme (salen en la cabecera de los PDF)
//
// Es una empresa FICTICIA de ejemplo: cambia estos datos por los tuyos.
// No van en config.php porque config.php no se sube a GitHub (tiene la
// contraseña de la BD) y estos datos no son secretos: así, quien clone
// el proyecto puede generar los PDF sin tocar nada.
// =====================================================================

define("EMPRESA_NOMBRE", "Suministros Eléctricos Demo S.L.");
define("EMPRESA_NIF", "B00000000");
define("EMPRESA_DIRECCION", "C/ Ejemplo 12, 28001 Madrid");
define("EMPRESA_TELEFONO", "910 000 000");
define("EMPRESA_EMAIL", "ventas@example.com");
define("EMPRESA_IBAN", "ES00 0000 0000 0000 0000 0000");   // cuenta donde te pagan las facturas por transferencia

// Logo (PNG o JPG). __DIR__ es la carpeta de este archivo (app), así que el logo está en stockpyme/img/
define("EMPRESA_LOGO", __DIR__ . "/../img/logo.png");
