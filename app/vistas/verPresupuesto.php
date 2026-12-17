<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="presupuestos.php">Presupuestos</a> &nbsp;/&nbsp; <?= htmlspecialchars($pre->numero) ?></p>
        <h1>
            Presupuesto <span class="codigo"><?= htmlspecialchars($pre->numero) ?></span>
            <span class="estado estado-<?= $pre->estado ?>"><?= ucfirst($pre->estado) ?></span>
            <?php if ($pre->haCaducado()): ?>
                <span class="aviso">Caducado</span>
            <?php endif; ?>
        </h1>
        <p class="subtitulo"><?= htmlspecialchars($pre->cliente_nombre) ?> · <?= date("d/m/Y", strtotime($pre->fecha)) ?> · <?= euros($pre->total) ?></p>
    </div>
    <div class="botones-titulo">
        <!-- PDF: target="_blank" lo abre en una pestaña nueva -->
        <a href="pdfDocumento.php?tipo=presupuesto&id=<?= $pre->id_presupuesto ?>" target="_blank" class="boton boton-claro"><?= icono("documento", 16) ?> Ver PDF</a>
        <a href="pdfDocumento.php?tipo=presupuesto&id=<?= $pre->id_presupuesto ?>&descargar=1" class="boton boton-claro"><?= icono("descargar", 16) ?> Descargar</a>
        <?php if (!$pre->estaCerrado()): ?>
            <a href="editarPresupuesto.php?id=<?= $pre->id_presupuesto ?>&cargar=1" class="boton boton-claro"><?= icono("editar", 16) ?> Editar</a>
        <?php endif; ?>
        <?php if (!$pre->tienePedido()): ?>
            <a href="borrarPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="boton boton-borrar"><?= icono("borrar", 16) ?> Borrar</a>
        <?php endif; ?>
        <!-- ENVIAR A PEDIDO: activo solo si está aceptado y todavía no tiene pedido.
             Es un formulario POST porque crea datos (un pedido nuevo) -->
        <?php if ($pre->sePuedeEnviarAPedido()): ?>
            <form method="post" action="enviarAPedido.php" class="form-en-linea">
                <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
                <input type="hidden" name="id_presupuesto" value="<?= $pre->id_presupuesto ?>">
                <button type="submit" class="boton boton-exito"><?= icono("carrito", 16) ?> Enviar a pedido</button>
            </form>
        <?php else: ?>
            <button type="button" class="boton" disabled
                    title="<?= $pre->tienePedido() ? 'Ya se ha enviado a pedido' : 'Solo se pueden enviar a pedido los presupuestos aceptados' ?>"><?= icono("carrito", 16) ?> Enviar a pedido</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<?php if ($hayCambiosSinGuardar): ?>
    <div class="aviso-borrador">
        <?= icono("editar") ?> Tienes cambios sin guardar en este presupuesto.
        <a href="editarPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="boton boton-claro">Seguir editando</a>
    </div>
<?php endif; ?>

<!-- ESTADO: un formulario con un botón por cada estado al que se puede pasar -->
<div class="barra-estado">
    <?php if ($pre->tienePedido()): ?>
        <span class="estado estado-aceptado">Aceptado</span> Enviado a pedido:
        <a href="verPedido.php?id=<?= $pre->id_pedido_cliente ?>" class="codigo"><?= htmlspecialchars($pre->numero_pedido) ?></a>
        <small>(para cambiar su estado o volver a enviarlo, primero hay que borrar ese pedido)</small>
    <?php else: ?>
        <form method="post" action="cambiarEstadoPresupuesto.php">
            <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
            <input type="hidden" name="id_presupuesto" value="<?= $pre->id_presupuesto ?>">
            <span class="etiqueta-campo">Cambiar estado a:</span>
            <?php foreach (["borrador" => "Borrador", "enviado" => "Enviado", "aceptado" => "Aceptado", "rechazado" => "Rechazado"] as $valor => $texto): ?>
                <?php if ($valor != $pre->estado): ?>
                    <button type="submit" name="estado" value="<?= $valor ?>" class="boton-estado estado-<?= $valor ?>"><?= $texto ?></button>
                <?php endif; ?>
            <?php endforeach; ?>
        </form>
        <?php if ($pre->estado != "aceptado"): ?>
            <small>Para poder enviarlo a pedido, márcalo antes como Aceptado.</small>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- CABECERA: cliente y datos del documento -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("documento", 19) ?> Datos del presupuesto</h2>
    </div>
    <div class="panel-cuerpo cabecera-documento">
        <?php $doc = $pre; include __DIR__ . "/clienteDocumento.php"; ?>
        <div>
            <h4 class="titulo-bloque">Documento</h4>
            <dl class="datos-ficha">
                <dt>Fecha</dt>
                <dd><?= date("d/m/Y", strtotime($pre->fecha)) ?></dd>
                <dt>Válido hasta</dt>
                <dd><?= date("d/m/Y", strtotime($pre->fechaValidez())) ?> <small>(<?= $pre->validez_dias ?> días)</small></dd>
                <dt>Creado</dt>
                <dd><?= date("d/m/Y H:i", strtotime($pre->fecha_creacion)) ?></dd>
            </dl>
        </div>
    </div>
</section>

<!-- LÍNEAS (solo lectura) Y TOTALES -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("paquete", 19) ?> Líneas</h2>
        <span class="contador-panel"><?= count($lineas) ?></span>
    </div>
    <?php include __DIR__ . "/lineasDocumento.php"; ?>
    <div class="panel-cuerpo zona-totales">
        <?php include __DIR__ . "/totalesDocumento.php"; ?>
    </div>
    <?php if ($pre->condiciones != null): ?>
        <div class="condiciones">
            <h4 class="titulo-bloque">Condiciones</h4>
            <p><?= nl2br(htmlspecialchars($pre->condiciones)) ?></p>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . "/pie.php"; ?>
