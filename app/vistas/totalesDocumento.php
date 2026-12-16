<!-- TOTALES DEL DOCUMENTO (lo usan el editor y el detalle). Necesita $totales = calcularTotales(...) -->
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
    <tr class="total-final">
        <td>TOTAL</td>
        <td class="numero"><?= euros($totales['total']) ?></td>
    </tr>
</table>
