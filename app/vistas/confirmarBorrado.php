<?php include __DIR__ . "/cabecera.php"; ?>

<h2><?= htmlspecialchars($titulo) ?></h2>

<div class="error">
    <p>¿Seguro que quieres borrar <strong><?= htmlspecialchars($pro->codigo) ?> - <?= htmlspecialchars($pro->nombre) ?></strong>?</p>
    <p>Esta acción no se puede deshacer.</p>
</div>

<form method="post">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <div class="botones">
        <input type="submit" value="Sí, borrar" class="boton boton-peligro">
        <a href="productos.php">Cancelar</a>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
