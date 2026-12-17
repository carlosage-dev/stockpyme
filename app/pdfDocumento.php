<?php
// =====================================================================
// PDF de un presupuesto, de un pedido de cliente o de un pedido a proveedor, con la librería Dompdf
//   pdfDocumento.php?tipo=presupuesto&id=3               -> se abre en el navegador
//   pdfDocumento.php?tipo=pedido&id=5&descargar=1        -> se descarga como archivo
//   pdfDocumento.php?tipo=compra&id=2                    -> pedido a proveedor (PC-0002/2026)
// Es GET porque solo CONSULTA datos (no modifica nada)
// =====================================================================
require_once "sesion.php";
require_once __DIR__ . "/../vendor/autoload.php";   // Composer: carga Dompdf
require_once "modelo/AccesoDatos.php";
require_once "documentos.php";
require_once "empresa.php";

// "use" = atajo para no escribir el nombre completo de la clase (Dompdf\Dompdf) cada vez
use Dompdf\Dompdf;
use Dompdf\Options;

$ac = AccesoDatos::initModelo();
$urlVolver = "presupuestos.php";

$tipo = $_GET['tipo'] ?? "";
$id = $_GET['id'] ?? "";

if (!in_array($tipo, ["presupuesto", "pedido", "compra"]) || !ctype_digit($id)){
    $mensajeError = "DOCUMENTO NO VÁLIDO";
    include "vistas/verError.php";
    exit();
}

// El mismo PDF sirve para los tres tipos: solo cambia de dónde salen los datos
if ($tipo == "presupuesto"){
    $doc = $ac->getPresupuesto($id);
    $lineas = $doc ? $ac->getLineasPresupuesto($id) : [];
} else if ($tipo == "pedido"){
    $urlVolver = "pedidos.php";
    $doc = $ac->getPedidoCliente($id);
    $lineas = $doc ? $ac->getLineasPedidoCliente($id) : [];
} else {
    $urlVolver = "pedidosProveedor.php";
    $doc = $ac->getPedidoProveedor($id);
    $lineas = $doc ? $ac->getLineasPedidoProveedor($id) : [];
}

if (!$doc){
    $mensajeError = "NO EXISTE ESE DOCUMENTO";
    include "vistas/verError.php";
    exit();
}

$totales = calcularTotales($lineas);

// El logo va DENTRO del HTML en base64 ("data:image/png;base64,iVBOR...").
// Así Dompdf no tiene que abrir ningún archivo del disco (por seguridad, solo
// deja leer archivos de su propia carpeta y habría que configurarlo).
$logo = "";
if (is_file(EMPRESA_LOGO)){
    $tipoImagen = getimagesize(EMPRESA_LOGO)['mime'];   // "image/png" o "image/jpeg"
    $logo = "data:" . $tipoImagen . ";base64," . base64_encode(file_get_contents(EMPRESA_LOGO));
}

// 1. GENERO EL HTML de la plantilla, pero en vez de mandarlo al navegador lo guardo en $html.
//    ob_start() empieza a "capturar" todo lo que se imprime; ob_get_clean() lo devuelve y para.
ob_start();
include "vistas/pdfDocumento.php";
$html = ob_get_clean();

// 2. DOMPDF CONVIERTE ESE HTML EN UN PDF
$opciones = new Options();
$opciones->set("defaultFont", "DejaVu Sans");   // viene con Dompdf y tiene tildes, ñ y €
$dompdf = new Dompdf($opciones);
$dompdf->loadHtml($html);
$dompdf->setPaper("A4", "portrait");
$dompdf->render();

// 3. NÚMERO DE PÁGINA en el pie de todas las páginas (se escribe después de render(),
//    cuando ya se sabe cuántas páginas hay). Medidas en puntos: un A4 mide 595 x 842
$fuente = $dompdf->getFontMetrics()->getFont("DejaVu Sans");
$dompdf->getCanvas()->page_text(500, 797, "Página {PAGE_NUM} de {PAGE_COUNT}", $fuente, 7.5, [0.45, 0.45, 0.45]);

// 4. ENVÍO EL PDF AL NAVEGADOR
//    "Attachment" true = se descarga; false = se abre en una pestaña
$nombreArchivo = str_replace("/", "-", $doc->numero) . ".pdf";    // PTTO-0001/2026 -> PTTO-0001-2026.pdf
$dompdf->stream($nombreArchivo, ["Attachment" => isset($_GET['descargar'])]);
