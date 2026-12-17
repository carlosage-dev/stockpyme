<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <h1>Ha ocurrido un error</h1>
        <p class="subtitulo">No se ha podido hacer lo que pedías.</p>
    </div>
</div>

<section class="panel panel-estrecho panel-peligro">
    <div class="panel-cabecera">
        <h2><?= icono("alerta", 19) ?> Error</h2>
    </div>
    <div class="panel-cuerpo texto-confirmar">
        <p><?= htmlspecialchars($mensajeError) ?></p>
    </div>
    <div class="panel-pie">
        <div class="botones">
            <a href="<?= $urlVolver ?? "productos.php" ?>" class="boton boton-claro"><?= icono("volver", 16) ?> Volver al listado</a>
        </div>
    </div>
</section>

<?php include __DIR__ . "/pie.php"; ?>
