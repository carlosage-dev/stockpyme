<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="presupuestos.php">Presupuestos</a> &nbsp;/&nbsp; Borrar</p>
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
        <p>Vas a borrar el presupuesto <strong class="codigo"><?= htmlspecialchars($pre->numero) ?></strong>
           de <strong><?= htmlspecialchars($pre->cliente_nombre) ?></strong> (<?= euros($pre->total) ?>).</p>
        <p>Se borrarán también todas sus líneas.</p>
    </div>

    <div class="panel-pie">
        <span><?= icono("alerta", 16) ?> Esta acción no se puede deshacer.</span>
        <div class="botones">
            <a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-peligro"><?= icono("borrar", 16) ?> Sí, borrar</button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
