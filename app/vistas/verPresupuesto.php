<?php include __DIR__ . "/cabecera.php"; ?>

<p class="miga"><a href="presupuestos.php">← Volver a presupuestos</a></p>

<div class="titulo-pagina">
    <h2>
        Presupuesto <span class="codigo"><?= htmlspecialchars($pre->numero) ?></span>
        <span class="estado estado-<?= $pre->estado ?>"><?= ucfirst($pre->estado) ?></span>
        <?php if ($pre->haCaducado()): ?>
            <span class="aviso">Caducado</span>
        <?php endif; ?>
    </h2>
    <div class="botones-titulo">
        <?php if (!$pre->estaCerrado()): ?>
            <a href="editarPresupuesto.php?id=<?= $pre->id_presupuesto ?>&cargar=1" class="boton">✏️ Editar</a>
        <?php endif; ?>
        <?php if (!$pre->tienePedido()): ?>
            <a href="borrarPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="boton boton-peligro">Borrar</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<?php if ($hayCambiosSinGuardar): ?>
    <div class="aviso-borrador">
        📝 Tienes cambios sin guardar en este presupuesto.
        <a href="editarPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="boton">Seguir editando</a>
    </div>
<?php endif; ?>

<!-- ESTADO: un formulario con un botón por cada estado al que se puede pasar -->
<div class="barra-estado">
    <?php if ($pre->tienePedido()): ?>
        ✅ Aceptado y enviado a pedido: <strong class="codigo"><?= htmlspecialchars($pre->numero_pedido) ?></strong>
    <?php else: ?>
        <form method="post" action="cambiarEstadoPresupuesto.php">
            <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
            <input type="hidden" name="id_presupuesto" value="<?= $pre->id_presupuesto ?>">
            <span>Cambiar estado a:</span>
            <?php foreach (["borrador" => "📝 Borrador", "enviado" => "📨 Enviado", "aceptado" => "✅ Aceptado", "rechazado" => "❌ Rechazado"] as $valor => $texto): ?>
                <?php if ($valor != $pre->estado): ?>
                    <button type="submit" name="estado" value="<?= $valor ?>" class="boton-estado estado-<?= $valor ?>"><?= $texto ?></button>
                <?php endif; ?>
            <?php endforeach; ?>
        </form>
    <?php endif; ?>
</div>

<!-- CABECERA: cliente y datos del documento -->
<div class="cabecera-documento">
    <div class="datos-cliente">
        <h4>Cliente</h4>
        <strong>
            <?php if ($pre->id_cliente != null): ?>
                <a href="fichaCliente.php?id=<?= $pre->id_cliente ?>"><?= htmlspecialchars($pre->cliente_nombre) ?></a>
            <?php else: ?>
                <?= htmlspecialchars($pre->cliente_nombre) ?> <span class="etiqueta-libre">No registrado</span>
            <?php endif; ?>
        </strong><br>
        <?= $pre->cliente_nif != null ? htmlspecialchars($pre->cliente_nif) . "<br>" : "" ?>
        <?= $pre->cliente_direccion != null ? htmlspecialchars($pre->cliente_direccion) . "<br>" : "" ?>
        <?= $pre->cliente_email != null ? htmlspecialchars($pre->cliente_email) . "<br>" : "" ?>
        <?= $pre->cliente_telefono != null ? htmlspecialchars($pre->cliente_telefono) : "" ?>
    </div>
    <dl class="datos-ficha datos-documento">
        <dt>Fecha</dt>
        <dd><?= date("d/m/Y", strtotime($pre->fecha)) ?></dd>
        <dt>Válido hasta</dt>
        <dd><?= date("d/m/Y", strtotime($pre->fechaValidez())) ?> (<?= $pre->validez_dias ?> días)</dd>
        <dt>Creado</dt>
        <dd><?= date("d/m/Y H:i", strtotime($pre->fecha_creacion)) ?></dd>
    </dl>
</div>

<!-- LÍNEAS (solo lectura) -->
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

<?php include __DIR__ . "/totalesDocumento.php"; ?>

<?php if ($pre->condiciones != null): ?>
    <div class="condiciones">
        <h4>Condiciones</h4>
        <p><?= nl2br(htmlspecialchars($pre->condiciones)) ?></p>
    </div>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
