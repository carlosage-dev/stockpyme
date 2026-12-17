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
                <td><span class="etiqueta-observacion">Nota</span></td>
                <td colspan="5"><?= htmlspecialchars($linea['descripcion']) ?></td>
            </tr>
        <?php else: ?>
            <tr>
                <td>
                    <?php if ($linea['codigo'] != null): ?>
                        <span class="codigo"><?= htmlspecialchars($linea['codigo']) ?></span>
                    <?php else: ?>
                        <span class="etiqueta-libre">Libre</span>
                    <?php endif; ?>
                </td>
                <td class="texto-fuerte"><?= htmlspecialchars($linea['descripcion']) ?></td>
                <!-- (float) quita los ceros que sobran: "2.00" -> 2, "2.50" -> 2.5 -->
                <td class="numero"><?= str_replace(".", ",", (string) (float) $linea['cantidad']) ?></td>
                <td class="numero"><?= euros($linea['precio_unitario']) ?></td>
                <td class="numero texto-gris"><?= $linea['descuento'] > 0 ? str_replace(".", ",", (string) (float) $linea['descuento']) . " %" : '' ?></td>
                <td class="numero"><b><?= euros(importeLinea($linea)) ?></b></td>
            </tr>
        <?php endif; ?>
    <?php endforeach; ?>
</table>
