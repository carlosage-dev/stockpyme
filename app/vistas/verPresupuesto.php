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
        <!-- ENVIAR A PEDIDO: activo solo si está aceptado y todavía no tiene pedido.
             Es un formulario POST porque crea datos (un pedido nuevo) -->
        <?php if ($pre->sePuedeEnviarAPedido()): ?>
            <form method="post" action="enviarAPedido.php" class="form-en-linea">
                <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
                <input type="hidden" name="id_presupuesto" value="<?= $pre->id_presupuesto ?>">
                <button type="submit" class="boton boton-exito">📦 Enviar a pedido</button>
            </form>
        <?php else: ?>
            <button type="button" class="boton" disabled
                    title="<?= $pre->tienePedido() ? 'Ya se ha enviado a pedido' : 'Solo se pueden enviar a pedido los presupuestos aceptados' ?>">📦 Enviar a pedido</button>
        <?php endif; ?>
        <!-- PDF: target="_blank" lo abre en una pestaña nueva -->
        <a href="pdfDocumento.php?tipo=presupuesto&id=<?= $pre->id_presupuesto ?>" target="_blank" class="boton boton-claro">📄 Ver PDF</a>
        <a href="pdfDocumento.php?tipo=presupuesto&id=<?= $pre->id_presupuesto ?>&descargar=1" class="boton boton-claro">⬇ Descargar</a>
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
        ✅ Aceptado y enviado a pedido:
        <a href="verPedido.php?id=<?= $pre->id_pedido_cliente ?>" class="codigo enlace-fuerte"><?= htmlspecialchars($pre->numero_pedido) ?></a>
        <small>(para cambiar su estado o volver a enviarlo, primero hay que borrar ese pedido)</small>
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
        <?php if ($pre->estado != "aceptado"): ?>
            <small>Para poder enviarlo a pedido, márcalo antes como ✅ Aceptado.</small>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- CABECERA: cliente y datos del documento -->
<div class="cabecera-documento">
    <?php $doc = $pre; include __DIR__ . "/clienteDocumento.php"; ?>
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
<?php include __DIR__ . "/lineasDocumento.php"; ?>

<?php include __DIR__ . "/totalesDocumento.php"; ?>

<?php if ($pre->condiciones != null): ?>
    <div class="condiciones">
        <h4>Condiciones</h4>
        <p><?= nl2br(htmlspecialchars($pre->condiciones)) ?></p>
    </div>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
