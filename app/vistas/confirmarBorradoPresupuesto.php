<?php include __DIR__ . "/cabecera.php"; ?>

<h2><?= htmlspecialchars($titulo) ?></h2>

<div class="error">
    <p>¿Seguro que quieres borrar el presupuesto <strong><?= htmlspecialchars($pre->numero) ?></strong>
       de <strong><?= htmlspecialchars($pre->cliente_nombre) ?></strong> (<?= euros($pre->total) ?>)?</p>
    <p>Se borrarán también todas sus líneas. Esta acción no se puede deshacer.</p>
</div>

<form method="post">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <div class="botones">
        <input type="submit" value="Sí, borrar" class="boton boton-peligro">
        <a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>">Cancelar</a>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
