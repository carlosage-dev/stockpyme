<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="facturas.php">Facturas</a> &nbsp;/&nbsp; <?= htmlspecialchars($fac->numero) ?></p>
        <h1>
            Factura <span class="codigo"><?= htmlspecialchars($fac->numero) ?></span>
            <span class="estado estado-<?= $fac->estadoVisible() ?>"><?= $fac->textoEstado() ?></span>
        </h1>
        <p class="subtitulo"><?= htmlspecialchars($fac->cliente_nombre) ?> · <?= date("d/m/Y", strtotime($fac->fecha)) ?> · <?= euros($fac->total) ?></p>
    </div>
    <div class="botones-titulo">
        <!-- PDF: target="_blank" lo abre en una pestaña nueva -->
        <a href="pdfDocumento.php?tipo=factura&id=<?= $fac->id_factura ?>" target="_blank" class="boton boton-claro"><?= icono("documento", 16) ?> Ver PDF</a>
        <a href="pdfDocumento.php?tipo=factura&id=<?= $fac->id_factura ?>&descargar=1" class="boton"><?= icono("descargar", 16) ?> Descargar</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<!-- COBRO: en qué punto está y botón para marcarla como cobrada (o deshacerlo) -->
<div class="barra-estado <?= $fac->estaVencida() ? 'barra-estado-peligro' : '' ?>">
    <?php if ($fac->estaCobrada()): ?>
        <?= icono("check", 17) ?> Cobrada el <?= date("d/m/Y", strtotime($fac->fecha_cobro)) ?>.
        <form method="post" action="cobrarFactura.php?id=<?= $fac->id_factura ?>" class="a-la-derecha">
            <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
            <input type="hidden" name="accion" value="pendiente">
            <button type="submit" class="boton boton-claro boton-pequeno"><?= icono("recalcular", 15) ?> Deshacer cobro</button>
        </form>
    <?php else: ?>
        <?php if ($fac->estaVencida()): ?>
            <?= icono("alerta", 17) ?> Vencida: tenía que estar pagada el <?= date("d/m/Y", strtotime($fac->vencimiento)) ?>
            (hace <?= $fac->diasVencida() == 1 ? "1 día" : $fac->diasVencida() . " días" ?>).
        <?php else: ?>
            <?= icono("calendario", 17) ?> Pendiente de cobro: vence el <?= date("d/m/Y", strtotime($fac->vencimiento)) ?>.
        <?php endif; ?>
        <!-- Marcar como cobrada: por defecto con fecha de hoy (se puede poner el día en que llegó el pago) -->
        <form method="post" action="cobrarFactura.php?id=<?= $fac->id_factura ?>" class="a-la-derecha">
            <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
            <input type="hidden" name="accion" value="cobrar">
            <label for="fecha_cobro">Cobrada el</label>
            <input type="date" name="fecha_cobro" id="fecha_cobro" class="campo-fecha-cobro"
                   min="<?= $fac->fecha ?>" max="<?= date("Y-m-d") ?>" value="<?= date("Y-m-d") ?>">
            <button type="submit" class="boton boton-exito boton-pequeno"><?= icono("cobrar", 15) ?> Marcar como cobrada</button>
        </form>
    <?php endif; ?>
</div>

<!-- ORIGEN: de qué pedido sale -->
<div class="barra-estado">
    <?= icono("carrito", 17) ?> Sale del pedido
    <a href="verPedido.php?id=<?= $fac->id_pedido_cliente ?>" class="codigo"><?= htmlspecialchars($fac->numero_pedido) ?></a>
    <small>(una factura emitida no se cambia ni se borra: si hay un error, se corrige con una factura rectificativa)</small>
</div>

<!-- CABECERA: cliente y datos de la factura -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("factura", 19) ?> Datos de la factura</h2>
    </div>
    <div class="panel-cuerpo cabecera-documento">
        <?php $doc = $fac; include __DIR__ . "/clienteDocumento.php"; ?>
        <div>
            <h4 class="titulo-bloque">Documento</h4>
            <dl class="datos-ficha">
                <dt>Fecha</dt>
                <dd><?= date("d/m/Y", strtotime($fac->fecha)) ?></dd>
                <dt>Vencimiento</dt>
                <dd><?= date("d/m/Y", strtotime($fac->vencimiento)) ?></dd>
                <dt>Forma de pago</dt>
                <dd><?= $fac->textoFormaPago() ?></dd>
                <dt>Creada</dt>
                <dd><?= date("d/m/Y H:i", strtotime($fac->fecha_creacion)) ?></dd>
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
    <?php if ($fac->condiciones != null): ?>
        <div class="condiciones">
            <h4 class="titulo-bloque">Condiciones</h4>
            <p><?= nl2br(htmlspecialchars($fac->condiciones)) ?></p>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . "/pie.php"; ?>
