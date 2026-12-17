<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; <a href="usuarios.php">Usuarios</a> &nbsp;/&nbsp; <?= $modoEdicion ? "Editar" : "Nuevo" ?></p>
        <h1><?= $modoEdicion ? "Editar a " . htmlspecialchars($usu->nombre) : "Nuevo usuario" ?></h1>
        <p class="subtitulo">
            <?= $modoEdicion ? "Cambia sus datos, su rol o su contraseña." : "Crea el acceso de un empleado o de otro administrador." ?>
        </p>
    </div>
    <div class="botones-titulo">
        <a href="usuarios.php" class="boton boton-claro"><?= icono("volver", 16) ?> Volver a usuarios</a>
    </div>
</div>

<?php if (count($errores) > 0): ?>
    <div class="error panel-estrecho">
        <?= icono("alerta") ?>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="panel panel-estrecho" autocomplete="off">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <div class="panel-cabecera">
        <h2><?= icono("persona", 19) ?> Datos del usuario</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Los campos con <b class="obligatorio">*</b> son obligatorios</span>
        </div>
    </div>

    <div class="panel-cuerpo rejilla-campos">
        <div class="campo">
            <label for="nombre">Nombre <span class="obligatorio">*</span></label>
            <input type="text" name="nombre" id="nombre" maxlength="100" value="<?= htmlspecialchars($nombre) ?>">
        </div>

        <div class="campo">
            <label for="email">Email <span class="obligatorio">*</span></label>
            <input type="email" name="email" id="email" maxlength="150" value="<?= htmlspecialchars($email) ?>">
            <small>Es con lo que inicia sesión.</small>
        </div>

        <div class="campo campo-completo">
            <span class="etiqueta-campo">Rol <span class="obligatorio">*</span></span>
            <?php if ($esUnoMismo): ?>
                <p class="texto-gris"><?= icono("candado", 15) ?> Eres tú: no puedes cambiarte el rol a ti mismo.</p>
            <?php else: ?>
                <div class="opciones-radio">
                    <label><input type="radio" name="rol" value="empleado" <?= $rol == "empleado" ? 'checked' : '' ?>> <?= icono("persona", 16) ?> Empleado</label>
                    <label><input type="radio" name="rol" value="admin" <?= $rol == "admin" ? 'checked' : '' ?>> <?= icono("escudo", 16) ?> Administrador</label>
                </div>
                <small>El empleado no ve el precio de compra, no crea ni cambia productos, no importa Excel y no entra en Compras ni en Usuarios.</small>
            <?php endif; ?>
        </div>

        <div class="campo">
            <label for="password"><?= $modoEdicion ? "Nueva contraseña" : "Contraseña" ?> <?php if (!$modoEdicion): ?><span class="obligatorio">*</span><?php endif; ?></label>
            <input type="password" name="password" id="password" autocomplete="new-password">
            <small><?= $modoEdicion ? "Déjala en blanco para no cambiarla." : "Mínimo 8 caracteres." ?></small>
        </div>

        <div class="campo">
            <label for="password2">Repite la contraseña <?php if (!$modoEdicion): ?><span class="obligatorio">*</span><?php endif; ?></label>
            <input type="password" name="password2" id="password2" autocomplete="new-password">
        </div>
    </div>

    <div class="panel-pie">
        <div class="botones">
            <a href="usuarios.php" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton"><?= icono("guardar", 17) ?> Guardar</button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
