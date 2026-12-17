<?php
// TABLA DE LÍNEAS (solo lectura), común a presupuestos y pedidos.
// Necesita $lineas: las líneas del documento (arrays de la BD, en su orden)
// Opcional $conServido = true: añade la columna "Servido" (en el detalle de un pedido de cliente)
$conServido = $conServido ?? false;
?>
<table class="tabla-lineas">
    <tr>
        <th>Código</th>
        <th>Descripción</th>
        <th class="numero">Cantidad</th>
        <?php if ($conServido): ?>
            <th class="numero">Servido</th>
        <?php endif; ?>
        <th class="numero">Precio</th>
        <th class="numero">Dto</th>
        <th class="numero">Importe</th>
    </tr>
    <?php foreach ($lineas as $linea): ?>
        <?php if ($linea['tipo'] == "observacion"): ?>
            <tr class="fila-observacion">
                <td><span class="etiqueta-observacion">Nota</span></td>
                <td colspan="<?= $conServido ? 6 : 5 ?>"><?= htmlspecialchars($linea['descripcion']) ?></td>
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
                <?php if ($conServido): ?>
                    <?php if ($linea['tipo'] == "producto"): ?>
                        <!-- Verde si ha salido todo, gris si todavía no ha salido nada -->
                        <td class="numero <?= $linea['cantidad_servida'] == $linea['cantidad'] ? 'texto-verde' : ($linea['cantidad_servida'] == 0 ? 'texto-gris' : '') ?>">
                            <b><?= (int) $linea['cantidad_servida'] ?></b>
                        </td>
                    <?php else: ?>
                        <!-- Las líneas libres no salen del almacén -->
                        <td class="numero texto-gris" title="Las líneas libres no salen del almacén">—</td>
                    <?php endif; ?>
                <?php endif; ?>
                <td class="numero"><?= euros($linea['precio_unitario']) ?></td>
                <td class="numero texto-gris"><?= $linea['descuento'] > 0 ? str_replace(".", ",", (string) (float) $linea['descuento']) . " %" : '' ?></td>
                <td class="numero"><b><?= euros(importeLinea($linea)) ?></b></td>
            </tr>
        <?php endif; ?>
    <?php endforeach; ?>
</table>
