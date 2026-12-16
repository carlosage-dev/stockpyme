<?php include __DIR__ . "/cabecera.php"; ?>

<div class="error">
    <h2>Ha ocurrido un error</h2>
    <p><?= htmlspecialchars($mensajeError) ?></p>
    <a href="<?= $urlVolver ?? "productos.php" ?>">Volver al listado</a>
</div>

<?php include __DIR__ . "/pie.php"; ?>