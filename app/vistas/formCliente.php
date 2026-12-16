<?php include __DIR__ . "/cabecera.php"; ?>

<h2><?= htmlspecialchars($titulo) ?></h2>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="formulario">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <label>Tipo de cliente *</label>
    <div class="opciones-radio">
        <label><input type="radio" name="tipo" value="empresa" <?= $tipo == "empresa" ? 'checked' : '' ?>> 🏢 Empresa</label>
        <label><input type="radio" name="tipo" value="particular" <?= $tipo == "particular" ? 'checked' : '' ?>> 👤 Particular</label>
    </div>

    <label for="nombre">Nombre o razón social *</label>
    <input type="text" name="nombre" id="nombre" maxlength="150" value="<?= htmlspecialchars($nombre) ?>">

    <label for="nif">NIF / CIF</label>
    <input type="text" name="nif" id="nif" maxlength="15" placeholder="Ej: B12345678 o 12345678Z" value="<?= htmlspecialchars($nif) ?>">
    <small>Obligatorio para empresas. Para particulares es opcional.</small>

    <label for="email">Email</label>
    <input type="text" name="email" id="email" maxlength="150" value="<?= htmlspecialchars($email) ?>">

    <label for="telefono">Teléfono</label>
    <input type="text" name="telefono" id="telefono" maxlength="20" value="<?= htmlspecialchars($telefono) ?>">

    <label for="direccion">Dirección</label>
    <input type="text" name="direccion" id="direccion" maxlength="255" placeholder="Calle, número, código postal y población" value="<?= htmlspecialchars($direccion) ?>">

    <div class="botones">
        <input type="submit" value="Guardar" class="boton">
        <?php if ($modoEdicion): ?>
            <a href="fichaCliente.php?id=<?= $cli->id_cliente ?>">Cancelar</a>
        <?php else: ?>
            <a href="clientes.php">Cancelar</a>
        <?php endif; ?>
    </div>

</form>

<?php include __DIR__ . "/pie.php"; ?>
