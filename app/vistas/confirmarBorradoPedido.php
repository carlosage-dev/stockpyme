<?php include __DIR__ . "/cabecera.php"; ?>

<h2><?= htmlspecialchars($titulo) ?></h2>

<div class="error">
    <p>¿Seguro que quieres borrar el pedido <strong><?= htmlspecialchars($ped->numero) ?></strong>
       de <strong><?= htmlspecialchars($ped->cliente_nombre) ?></strong> (<?= euros($ped->total) ?>)?</p>
    <p>Se borrarán también todas sus líneas. Esta acción no se puede deshacer.</p>
    <?php if ($ped->vieneDePresupuesto()): ?>
        <p>El presupuesto <strong><?= htmlspecialchars($ped->numero_presupuesto) ?></strong> NO se borra:
           se queda aceptado y vuelve a tener activa la opción "Enviar a pedido".</p>
    <?php endif; ?>
</div>

<form method="post">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <div class="botones">
        <input type="submit" value="Sí, borrar" class="boton boton-peligro">
        <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>">Cancelar</a>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
