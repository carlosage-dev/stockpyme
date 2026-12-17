<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="pedidos.php">Pedidos</a> &nbsp;/&nbsp; <?= htmlspecialchars($ped->numero) ?></p>
        <h1>
            Pedido <span class="codigo"><?= htmlspecialchars($ped->numero) ?></span>
            <span class="estado estado-<?= $ped->estado ?>"><?= ucfirst($ped->estado) ?></span>
        </h1>
        <p class="subtitulo"><?= htmlspecialchars($ped->cliente_nombre) ?> · <?= date("d/m/Y", strtotime($ped->fecha)) ?> · <?= euros($ped->total) ?></p>
    </div>
    <div class="botones-titulo">
        <!-- PDF: target="_blank" lo abre en una pestaña nueva -->
        <a href="pdfDocumento.php?tipo=pedido&id=<?= $ped->id_pedido_cliente ?>" target="_blank" class="boton boton-claro"><?= icono("documento", 16) ?> Ver PDF</a>
        <a href="pdfDocumento.php?tipo=pedido&id=<?= $ped->id_pedido_cliente ?>&descargar=1" class="boton boton-claro"><?= icono("descargar", 16) ?> Descargar</a>
        <?php if ($ped->estaPendiente()): ?>
            <a href="borrarPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-borrar"><?= icono("borrar", 16) ?> Borrar</a>
            <a href="editarPedido.php?id=<?= $ped->id_pedido_cliente ?>&cargar=1" class="boton"><?= icono("editar", 16) ?> Editar</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<?php if ($hayCambiosSinGuardar): ?>
    <div class="aviso-borrador">
        <?= icono("editar") ?> Tienes cambios sin guardar en este pedido.
        <a href="editarPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-claro">Seguir editando</a>
    </div>
<?php endif; ?>

<!-- ORIGEN: de qué presupuesto viene, o si es un pedido directo -->
<div class="barra-estado">
    <?php if ($ped->vieneDePresupuesto()): ?>
        <?= icono("documento", 17) ?> Viene del presupuesto
        <a href="verPresupuesto.php?id=<?= $ped->id_presupuesto ?>" class="codigo"><?= htmlspecialchars($ped->numero_presupuesto) ?></a>
        <small>(si borras este pedido, el presupuesto vuelve a poder enviarse a pedido)</small>
    <?php else: ?>
        <?= icono("carrito", 17) ?> Pedido directo <small>(hecho sin presupuesto previo)</small>
    <?php endif; ?>
</div>

<!-- CABECERA: cliente y datos del documento -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("carrito", 19) ?> Datos del pedido</h2>
    </div>
    <div class="panel-cuerpo cabecera-documento">
        <?php $doc = $ped; include __DIR__ . "/clienteDocumento.php"; ?>
        <div>
            <h4 class="titulo-bloque">Documento</h4>
            <dl class="datos-ficha">
                <dt>Fecha</dt>
                <dd><?= date("d/m/Y", strtotime($ped->fecha)) ?></dd>
                <dt>Creado</dt>
                <dd><?= date("d/m/Y H:i", strtotime($ped->fecha_creacion)) ?></dd>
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
    <?php if ($ped->condiciones != null): ?>
        <div class="condiciones">
            <h4 class="titulo-bloque">Condiciones</h4>
            <p><?= nl2br(htmlspecialchars($ped->condiciones)) ?></p>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . "/pie.php"; ?>
