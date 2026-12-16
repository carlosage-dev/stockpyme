<?php include __DIR__ . "/cabecera.php"; ?>

<h2>Importar productos desde Excel</h2>

<p>Sube un archivo <strong>.xlsx, .xls o .csv</strong> (máximo 2 MB). En el siguiente paso podrás ver una vista previa y elegir qué columna es cada dato.</p>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="formulario">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <input type="hidden" name="accion" value="subir">

    <label for="archivo">Archivo</label>
    <input type="file" name="archivo" id="archivo" accept=".xlsx,.xls,.csv">

    <div class="botones">
        <input type="submit" value="Subir y ver vista previa" class="boton">
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
