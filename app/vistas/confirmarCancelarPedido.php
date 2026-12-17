<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="pedidos.php">Pedidos</a> &nbsp;/&nbsp;
           <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>"><?= htmlspecialchars($ped->numero) ?></a> &nbsp;/&nbsp; Cancelar</p>
        <h1><?= htmlspecialchars($titulo) ?></h1>
    </div>
</div>

<!-- CONFIRMAR: el GET solo muestra esta pregunta; se cancela al enviar el formulario (POST) -->
<form method="post" class="panel panel-estrecho panel-peligro">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <div class="panel-cabecera">
        <h2><?= icono("prohibido", 19) ?> ¿Cancelar el pedido?</h2>
    </div>

    <div class="panel-cuerpo texto-confirmar">
        <p>Vas a cancelar el pedido <strong class="codigo"><?= htmlspecialchars($ped->numero) ?></strong>
           de <strong><?= htmlspecialchars($ped->cliente_nombre) ?></strong> (<?= euros($ped->total) ?>).</p>
        <p>Todavía no ha salido nada del almacén, así que el stock no cambia. El pedido no se borra: se queda en la lista como "Cancelado" y ya no se podrá editar ni servir.</p>
        <?php if ($ped->vieneDePresupuesto()): ?>
            <p>Viene del presupuesto <span class="codigo"><?= htmlspecialchars($ped->numero_presupuesto) ?></span>, que seguirá enlazado a este pedido.
               Si prefieres que el presupuesto pueda volver a pasarse a pedido, <a href="borrarPedido.php?id=<?= $ped->id_pedido_cliente ?>">bórralo</a> en vez de cancelarlo.</p>
        <?php endif; ?>
    </div>

    <div class="panel-pie">
        <span><?= icono("alerta", 16) ?> Esta acción no se puede deshacer.</span>
        <div class="botones">
            <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-claro">No, volver</a>
            <button type="submit" class="boton boton-peligro"><?= icono("prohibido", 16) ?> Sí, cancelar</button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
