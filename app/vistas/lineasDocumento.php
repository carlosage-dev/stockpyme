<?php
// TABLA DE LÍNEAS (solo lectura), común a presupuestos y pedidos.
// Necesita $lineas: las líneas del documento (arrays de la BD, en su orden)
?>
<table class="tabla-lineas">
    <tr>
        <th>Código</th>
        <th>Descripción</th>
        <th class="numero">Cantidad</th>
        <th class="numero">Precio</th>
        <th class="numero">Dto</th>
        <th class="numero">Importe</th>
    </tr>
    <?php foreach ($lineas as $linea): ?>
        <?php if ($linea['tipo'] == "observacion"): ?>
            <tr class="fila-observacion">
                <td></td>
                <td colspan="5"><em><?= htmlspecialchars($linea['descripcion']) ?></em></td>
            </tr>
        <?php else: ?>
            <tr>
                <td class="codigo"><?= $linea['codigo'] != null ? htmlspecialchars($linea['codigo']) : '' ?></td>
                <td><?= htmlspecialchars($linea['descripcion']) ?></td>
                <!-- (float) quita los ceros que sobran: "2.00" -> 2, "2.50" -> 2.5 -->
                <td class="numero"><?= str_replace(".", ",", (string) (float) $linea['cantidad']) ?></td>
                <td class="numero"><?= euros($linea['precio_unitario']) ?></td>
                <td class="numero"><?= $linea['descuento'] > 0 ? str_replace(".", ",", (string) (float) $linea['descuento']) . " %" : '' ?></td>
                <td class="numero"><strong><?= euros(importeLinea($linea)) ?></strong></td>
            </tr>
        <?php endif; ?>
    <?php endforeach; ?>
</table>
