<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; <a href="usuarios.php">Usuarios</a> &nbsp;/&nbsp; Borrar</p>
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
        <p>Vas a borrar a <strong><?= htmlspecialchars($usu->nombre) ?></strong> (<?= htmlspecialchars($usu->email) ?>). Ya no podrá iniciar sesión.</p>
        <p>Lo que haya hecho (movimientos, presupuestos, pedidos, facturas) no se borra: se queda sin usuario.</p>
    </div>

    <div class="panel-pie">
        <span><?= icono("alerta", 16) ?> Esta acción no se puede deshacer.</span>
        <div class="botones">
            <a href="usuarios.php" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-peligro"><?= icono("borrar", 16) ?> Sí, borrar</button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
