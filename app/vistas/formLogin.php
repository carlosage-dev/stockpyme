<?php include __DIR__ . "/cabecera.php"; ?>

<div class="login">

    <h2>Iniciar sesión</h2>

    <?php if ($mensajeError != ""): ?>
        <div class="error"><?= htmlspecialchars($mensajeError) ?></div>
    <?php endif; ?>

    <form method="post" class="formulario">

        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="<?= htmlspecialchars($email) ?>" autofocus>

        <label for="password">Contraseña</label>
        <input type="password" name="password" id="password">

        <div class="botones">
            <input type="submit" value="Entrar" class="boton">
        </div>

    </form>

</div>

<?php include __DIR__ . "/pie.php"; ?>
