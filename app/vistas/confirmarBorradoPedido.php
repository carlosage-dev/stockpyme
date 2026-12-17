<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="pedidos.php">Pedidos</a> &nbsp;/&nbsp; Borrar</p>
        <h1><?= htmlspecialchars($titulo) ?></h1>
    </div>
</div>

<!-- CONFIRMAR BORRADO: el GET solo muestra esta pregunta; se borra al enviar el formulario (POST) -->
<form method="post" class="panel panel-estrecho panel-peligro">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <div class="panel-cabecera">
        <h2><?= icono("borrar", 19) ?> ¿Seguro que quieres borrarlo?</h2>
    </div>

    <div class="panel-cuerpo texto-confirmar">
        <p>Vas a borrar el pedido <strong class="codigo"><?= htmlspecialchars($ped->numero) ?></strong>
           de <strong><?= htmlspecialchars($ped->cliente_nombre) ?></strong> (<?= euros($ped->total) ?>).</p>
        <p>Se borrarán también todas sus líneas.</p>
        <?php if ($ped->vieneDePresupuesto()): ?>
            <p>El presupuesto <strong class="codigo"><?= htmlspecialchars($ped->numero_presupuesto) ?></strong> NO se borra:
               se queda aceptado y vuelve a tener activa la opción "Enviar a pedido".</p>
        <?php endif; ?>
    </div>

    <div class="panel-pie">
        <span><?= icono("alerta", 16) ?> Esta acción no se puede deshacer.</span>
        <div class="botones">
            <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-peligro"><?= icono("borrar", 16) ?> Sí, borrar</button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
