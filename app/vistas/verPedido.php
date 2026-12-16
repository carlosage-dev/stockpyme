<?php include __DIR__ . "/cabecera.php"; ?>

<p class="miga"><a href="pedidos.php">← Volver a pedidos</a></p>

<div class="titulo-pagina">
    <h2>
        Pedido <span class="codigo"><?= htmlspecialchars($ped->numero) ?></span>
        <span class="estado estado-<?= $ped->estado ?>"><?= ucfirst($ped->estado) ?></span>
    </h2>
    <div class="botones-titulo">
        <!-- PDF: target="_blank" lo abre en una pestaña nueva -->
        <a href="pdfDocumento.php?tipo=pedido&id=<?= $ped->id_pedido_cliente ?>" target="_blank" class="boton boton-claro">📄 Ver PDF</a>
        <a href="pdfDocumento.php?tipo=pedido&id=<?= $ped->id_pedido_cliente ?>&descargar=1" class="boton boton-claro">⬇ Descargar</a>
        <?php if ($ped->estaPendiente()): ?>
            <a href="editarPedido.php?id=<?= $ped->id_pedido_cliente ?>&cargar=1" class="boton">✏️ Editar</a>
            <a href="borrarPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-peligro">Borrar</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<?php if ($hayCambiosSinGuardar): ?>
    <div class="aviso-borrador">
        📝 Tienes cambios sin guardar en este pedido.
        <a href="editarPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton">Seguir editando</a>
    </div>
<?php endif; ?>

<!-- ORIGEN: de qué presupuesto viene, o si es un pedido directo -->
<div class="barra-estado">
    <?php if ($ped->vieneDePresupuesto()): ?>
        📄 Viene del presupuesto
        <a href="verPresupuesto.php?id=<?= $ped->id_presupuesto ?>" class="codigo enlace-fuerte"><?= htmlspecialchars($ped->numero_presupuesto) ?></a>
        <small>(si borras este pedido, el presupuesto vuelve a poder enviarse a pedido)</small>
    <?php else: ?>
        🛒 Pedido directo <small>(hecho sin presupuesto previo)</small>
    <?php endif; ?>
</div>

<!-- CABECERA: cliente y datos del documento -->
<div class="cabecera-documento">
    <?php $doc = $ped; include __DIR__ . "/clienteDocumento.php"; ?>
    <dl class="datos-ficha datos-documento">
        <dt>Fecha</dt>
        <dd><?= date("d/m/Y", strtotime($ped->fecha)) ?></dd>
        <dt>Creado</dt>
        <dd><?= date("d/m/Y H:i", strtotime($ped->fecha_creacion)) ?></dd>
    </dl>
</div>

<!-- LÍNEAS (solo lectura) -->
<?php include __DIR__ . "/lineasDocumento.php"; ?>

<?php include __DIR__ . "/totalesDocumento.php"; ?>

<?php if ($ped->condiciones != null): ?>
    <div class="condiciones">
        <h4>Condiciones</h4>
        <p><?= nl2br(htmlspecialchars($ped->condiciones)) ?></p>
    </div>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
