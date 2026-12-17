<?php
// PLANTILLA DEL PDF (presupuestos, pedidos de cliente, pedidos a proveedor y facturas). La convierte en PDF pdfDocumento.php
// Necesita: $tipo ("presupuesto", "pedido", "compra" o "factura"), $doc (Presupuesto, PedidoCliente, PedidoProveedor o Factura),
//           $lineas, $totales y $logo
//
// OJO: Dompdf entiende CSS sencillo (como el de hace unos años): nada de flex ni grid.
// Por eso todo se coloca con TABLAS, y los estilos van aquí dentro (no lee estilos.css).
$esPresupuesto = ($tipo == "presupuesto");
$esCompra = ($tipo == "compra");      // pedido a proveedor: en la caja va el proveedor en vez del cliente
$esFactura = ($tipo == "factura");
$tituloDocumento = ["presupuesto" => "PRESUPUESTO", "pedido" => "PEDIDO", "compra" => "PEDIDO DE COMPRA", "factura" => "FACTURA"][$tipo];

// En la factura, el IVA se desglosa por tipo: base, % y cuota de cada uno (lo pide la ley)
$basesPorTipo = [];
if ($esFactura){
    foreach ($lineas as $linea){
        if ($linea['tipo'] != "observacion"){
            $tipoIva = (string) (float) $linea['iva'];
            $basesPorTipo[$tipoIva] = ($basesPorTipo[$tipoIva] ?? 0) + importeLinea($linea);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($doc->numero) ?></title>
<style>
    /* Márgenes del papel: arriba, derecha, abajo, izquierda */
    @page { margin: 15mm 15mm 22mm 15mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #222; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .numero { text-align: right; white-space: nowrap; }

    /* Cabecera: logo + empresa a la izquierda, tipo y número a la derecha */
    .cabecera td { padding: 0; }
    .logo { width: 62px; }
    .logo img { width: 52px; height: 52px; }
    .empresa-nombre { font-size: 12.5pt; font-weight: bold; color: #1f3a5f; }
    .empresa-datos { font-size: 8pt; color: #555; line-height: 1.45; }
    .tipo-documento { text-align: right; }
    .tipo-documento .titulo { font-size: 18pt; font-weight: bold; color: #1f3a5f; letter-spacing: 1px; }
    .tipo-documento .num { font-size: 11pt; font-weight: bold; }
    .linea-azul { border-bottom: 2pt solid #1f3a5f; margin: 10px 0 14px; }

    /* Cajas de cliente y de datos del documento */
    .cajas td.caja { width: 50%; border: 0.75pt solid #d5dde6; background: #f6f8fa; padding: 8px 10px; }
    .cajas td.hueco { width: 12px; }
    .caja h4 { margin: 0 0 4px; font-size: 7.5pt; color: #666; text-transform: uppercase; letter-spacing: 0.5px; }
    .caja .nombre { font-size: 10pt; font-weight: bold; }
    .datos td { padding: 1.5px 0; }
    .datos td.etiqueta { color: #666; width: 45%; }

    /* Líneas del documento */
    .lineas { margin-top: 16px; }
    .lineas th { background: #1f3a5f; color: white; font-weight: bold; font-size: 8pt; padding: 6px 5px; text-align: left; }
    .lineas th.numero { text-align: right; }
    .lineas td { padding: 5px; border-bottom: 0.5pt solid #e2e8f0; }
    .lineas tr { page-break-inside: avoid; }      /* que una fila no se parta entre dos páginas */
    .lineas .codigo { font-family: "DejaVu Sans Mono", monospace; font-size: 8pt; white-space: nowrap; }
    .lineas tr.observacion td { background: #fff8e1; font-style: italic; color: #6b5800; }

    /* Totales a la derecha */
    .totales { width: 42%; margin: 12px 0 0 58%; }
    .totales td { padding: 4px 6px; }
    .totales tr.total td { font-size: 12pt; font-weight: bold; color: #1f3a5f; border-top: 1.5pt solid #1f3a5f; }

    /* Condiciones y firma */
    .condiciones { margin-top: 18px; padding: 8px 10px; background: #f6f8fa; border-left: 3pt solid #1f3a5f; }
    .condiciones h4 { margin: 0 0 4px; font-size: 7.5pt; color: #666; text-transform: uppercase; }
    .firma { margin-top: 30px; page-break-inside: avoid; }
    .firma td { width: 50%; padding-right: 20px; font-size: 8pt; color: #555; }
    .firma .raya { border-bottom: 0.75pt solid #999; height: 45px; }

    /* Factura: desglose del IVA (a la izquierda de los totales) y forma de pago */
    .bloque-final { margin-top: 12px; }
    .bloque-final td.izquierda { width: 55%; padding-right: 16px; }
    .desglose th { background: #eef2f6; color: #444; font-size: 7.5pt; padding: 4px 5px; text-align: left; }
    .desglose th.numero { text-align: right; }
    .desglose td { padding: 4px 5px; border-bottom: 0.5pt solid #e2e8f0; }
    .bloque-final .totales { width: 100%; margin: 0; }
    .pago { margin-top: 10px; padding: 8px 10px; border: 0.75pt solid #d5dde6; }
    .pago h4 { margin: 0 0 4px; font-size: 7.5pt; color: #666; text-transform: uppercase; }

    /* Pie fijo: se repite en todas las páginas (bottom negativo = dentro del margen de abajo) */
    #pie { position: fixed; bottom: -14mm; left: 0; right: 0; height: 8mm; font-size: 7.5pt; color: #777;
           border-top: 0.5pt solid #ccc; padding-top: 2mm; }
</style>
</head>
<body>

<!-- PIE (va primero para que Dompdf lo ponga en todas las páginas) -->
<div id="pie">
    <?= htmlspecialchars(EMPRESA_NOMBRE) ?> · CIF <?= htmlspecialchars(EMPRESA_NIF) ?> · <?= htmlspecialchars($doc->numero) ?>
</div>

<!-- CABECERA -->
<table class="cabecera">
    <tr>
        <?php if ($logo != ""): ?>
            <td class="logo"><img src="<?= $logo ?>" alt="Logo"></td>
        <?php endif; ?>
        <td>
            <div class="empresa-nombre"><?= htmlspecialchars(EMPRESA_NOMBRE) ?></div>
            <div class="empresa-datos">
                CIF <?= htmlspecialchars(EMPRESA_NIF) ?> · <?= htmlspecialchars(EMPRESA_DIRECCION) ?><br>
                Tel. <?= htmlspecialchars(EMPRESA_TELEFONO) ?> · <?= htmlspecialchars(EMPRESA_EMAIL) ?>
            </div>
        </td>
        <td class="tipo-documento">
            <div class="titulo"><?= $tituloDocumento ?></div>
            <div class="num"><?= htmlspecialchars($doc->numero) ?></div>
        </td>
    </tr>
</table>
<div class="linea-azul"></div>

<!-- CLIENTE (O PROVEEDOR) Y DATOS DEL DOCUMENTO -->
<table class="cajas">
    <tr>
        <td class="caja">
            <?php if ($esCompra): ?>
                <h4>Proveedor</h4>
                <div class="nombre"><?= htmlspecialchars($doc->proveedor_nombre) ?></div>
                CIF: <?= htmlspecialchars($doc->proveedor_cif) ?><br>
                <?= $doc->proveedor_contacto != null ? "A la atención de: " . htmlspecialchars($doc->proveedor_contacto) . "<br>" : "" ?>
                <?= $doc->proveedor_direccion != null ? htmlspecialchars($doc->proveedor_direccion) . "<br>" : "" ?>
                <?= $doc->proveedor_telefono != null ? "Tel. " . htmlspecialchars($doc->proveedor_telefono) . "<br>" : "" ?>
                <?= $doc->proveedor_email != null ? htmlspecialchars($doc->proveedor_email) : "" ?>
            <?php else: ?>
                <h4>Cliente</h4>
                <div class="nombre"><?= htmlspecialchars($doc->cliente_nombre) ?></div>
                <?= $doc->cliente_nif != null ? "NIF/CIF: " . htmlspecialchars($doc->cliente_nif) . "<br>" : "" ?>
                <?= $doc->cliente_direccion != null ? htmlspecialchars($doc->cliente_direccion) . "<br>" : "" ?>
                <?= $doc->cliente_telefono != null ? "Tel. " . htmlspecialchars($doc->cliente_telefono) . "<br>" : "" ?>
                <?= $doc->cliente_email != null ? htmlspecialchars($doc->cliente_email) : "" ?>
            <?php endif; ?>
        </td>
        <td class="hueco"></td>
        <td class="caja">
            <h4>Datos <?= $esFactura ? "de la factura" : ($esPresupuesto ? "del presupuesto" : "del pedido") ?></h4>
            <table class="datos">
                <tr>
                    <td class="etiqueta">Número</td>
                    <td><strong><?= htmlspecialchars($doc->numero) ?></strong></td>
                </tr>
                <tr>
                    <td class="etiqueta">Fecha</td>
                    <td><?= date("d/m/Y", strtotime($doc->fecha)) ?></td>
                </tr>
                <?php if ($esPresupuesto): ?>
                    <tr>
                        <td class="etiqueta">Válido hasta</td>
                        <td><?= date("d/m/Y", strtotime($doc->fechaValidez())) ?> (<?= $doc->validez_dias ?> días)</td>
                    </tr>
                <?php elseif ($esFactura): ?>
                    <tr>
                        <td class="etiqueta">Vencimiento</td>
                        <td><?= date("d/m/Y", strtotime($doc->vencimiento)) ?></td>
                    </tr>
                    <tr>
                        <td class="etiqueta">Su pedido</td>
                        <td><?= htmlspecialchars($doc->numero_pedido) ?></td>
                    </tr>
                <?php elseif (!$esCompra && $doc->vieneDePresupuesto()): ?>
                    <tr>
                        <td class="etiqueta">Su presupuesto</td>
                        <td><?= htmlspecialchars($doc->numero_presupuesto) ?></td>
                    </tr>
                <?php endif; ?>
            </table>
        </td>
    </tr>
</table>

<!-- LÍNEAS: el thead se repite arriba en cada página si el documento ocupa varias -->
<table class="lineas">
    <thead>
        <tr>
            <th style="width: 15%">Código</th>
            <th>Descripción</th>
            <th class="numero" style="width: 9%">Cant.</th>
            <th class="numero" style="width: 13%">Precio</th>
            <th class="numero" style="width: 8%">Dto.</th>
            <th class="numero" style="width: 14%">Importe</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($lineas as $linea): ?>
            <?php if ($linea['tipo'] == "observacion"): ?>
                <tr class="observacion">
                    <td></td>
                    <td colspan="5"><?= htmlspecialchars($linea['descripcion']) ?></td>
                </tr>
            <?php else: ?>
                <tr>
                    <td class="codigo"><?= $linea['codigo'] != null ? htmlspecialchars($linea['codigo']) : '' ?></td>
                    <td><?= htmlspecialchars($linea['descripcion']) ?></td>
                    <td class="numero"><?= str_replace(".", ",", (string) (float) $linea['cantidad']) ?></td>
                    <td class="numero"><?= euros($linea['precio_unitario']) ?></td>
                    <td class="numero"><?= $linea['descuento'] > 0 ? str_replace(".", ",", (string) (float) $linea['descuento']) . " %" : '' ?></td>
                    <td class="numero"><?= euros(importeLinea($linea)) ?></td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if ($esFactura): ?>
<!-- FACTURA: desglose del IVA a la izquierda y totales a la derecha -->
<table class="bloque-final">
    <tr>
        <td class="izquierda">
            <table class="desglose">
                <tr>
                    <th>Tipo de IVA</th>
                    <th class="numero">Base imponible</th>
                    <th class="numero">Cuota</th>
                </tr>
                <?php foreach ($totales['ivas'] as $tipoIva => $importeIva): ?>
                    <tr>
                        <td><?= $tipoIva ?> %</td>
                        <td class="numero"><?= euros($basesPorTipo[$tipoIva]) ?></td>
                        <td class="numero"><?= euros($importeIva) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <div class="pago">
                <h4>Forma de pago</h4>
                <?= htmlspecialchars($doc->textoFormaPago()) ?>, con vencimiento el <?= date("d/m/Y", strtotime($doc->vencimiento)) ?>.
                <?php if ($doc->forma_pago == "transferencia"): ?>
                    <br>IBAN: <?= htmlspecialchars(EMPRESA_IBAN) ?>
                    <br>Concepto: <?= htmlspecialchars($doc->numero) ?>
                <?php endif; ?>
            </div>
        </td>
        <td>
<?php endif; ?>

<!-- TOTALES -->
<table class="totales">
    <tr>
        <td>Base imponible</td>
        <td class="numero"><?= euros($totales['base']) ?></td>
    </tr>
    <?php foreach ($totales['ivas'] as $tipoIva => $importeIva): ?>
        <tr>
            <td>IVA <?= $tipoIva ?> %</td>
            <td class="numero"><?= euros($importeIva) ?></td>
        </tr>
    <?php endforeach; ?>
    <tr class="total">
        <td>TOTAL</td>
        <td class="numero"><?= euros($totales['total']) ?></td>
    </tr>
</table>

<?php if ($esFactura): ?>
        </td>
    </tr>
</table>
<?php endif; ?>

<?php if ($doc->condiciones != null): ?>
    <div class="condiciones">
        <h4>Condiciones</h4>
        <?= nl2br(htmlspecialchars($doc->condiciones)) ?>
    </div>
<?php endif; ?>

<!-- FIRMA: en el presupuesto, para que el cliente lo devuelva aceptado -->
<?php if ($esPresupuesto): ?>
    <table class="firma">
        <tr>
            <td>
                Conforme el cliente (firma y sello):
                <div class="raya"></div>
            </td>
            <td>
                Fecha de aceptación:
                <div class="raya"></div>
            </td>
        </tr>
    </table>
<?php endif; ?>

</body>
</html>
