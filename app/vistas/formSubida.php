<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Importar Excel &nbsp;/&nbsp; Paso 1 de 4</p>
        <h1>Importar productos desde Excel</h1>
        <p class="subtitulo">Sube un archivo y en los siguientes pasos verás una vista previa y elegirás qué columna es cada dato.</p>
    </div>
</div>

<?php
// Si acabamos de importar, los 4 pasos salen como hechos
$pasoActual = ($mensaje != "") ? 5 : 1;
include __DIR__ . "/pasosImportar.php";
?>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= htmlspecialchars($mensaje) ?> <a href="productos.php" class="boton boton-claro boton-pequeno a-la-derecha">Ver productos</a></div>
<?php endif; ?>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <?= icono("alerta") ?>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="panel panel-estrecho">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <input type="hidden" name="accion" value="subir">

    <div class="panel-cabecera">
        <h2><?= icono("excel", 19) ?> Subir archivo</h2>
    </div>

    <div class="panel-cuerpo">
        <div class="zona-archivo">
            <span class="icono-grande"><?= icono("subir", 24) ?></span>
            <label for="archivo" class="etiqueta-campo">Elige el archivo con tus productos</label>
            <input type="file" name="archivo" id="archivo" accept=".xlsx,.xls,.csv">
            <p><small>Formatos <b>.xlsx, .xls o .csv</b> · máximo 2 MB</small></p>
        </div>
    </div>

    <div class="panel-pie">
        <span>No se guarda nada hasta el último paso.</span>
        <div class="botones">
            <button type="submit" class="boton">Subir y ver vista previa <?= icono("siguiente", 16) ?></button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
