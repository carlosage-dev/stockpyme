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


    <label for="codigo">Código *</label>
    <input type="text" name="codigo" id="codigo" maxlength="30" value="<?= htmlspecialchars($codigo) ?>">

    <label for="nombre">Nombre *</label>
    <input type="text" name="nombre" id="nombre" maxlength="150" value="<?= htmlspecialchars($nombre) ?>">

    <label for="id_categoria">Categoría</label>
    <select name="id_categoria" id="id_categoria">
        <option value="">-- Sin categoría --</option>
        <?php foreach ($tcategorias as $cat): ?>
            <option value="<?= $cat->id_categoria ?>" <?= $cat->id_categoria == $id_categoria ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat->nombre) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="precio_compra">Precio de compra (€) *</label>
    <input type="text" name="precio_compra" id="precio_compra" value="<?= htmlspecialchars($precio_compra) ?>">

    <label for="precio_venta">Precio de venta (€) *</label>
    <input type="text" name="precio_venta" id="precio_venta" value="<?= htmlspecialchars($precio_venta) ?>">

    <label for="stock">Stock actual *</label>
    <?php if ($modoEdicion): ?>
        <input type="text" id="stock" value="<?= htmlspecialchars($stock) ?>" disabled>
        <small>El stock solo se cambia desde <a href="movimientos.php">Movimientos</a>, para que quede registrado.</small>
    <?php else: ?>
        <input type="text" name="stock" id="stock" value="<?= htmlspecialchars($stock) ?>">
    <?php endif; ?>

    <label for="stock_minimo">Stock mínimo *</label>
    <input type="text" name="stock_minimo" id="stock_minimo" value="<?= htmlspecialchars($stock_minimo) ?>">

    <div class="botones">
        <input type="submit" value="Guardar" class="boton">
        <a href="productos.php">Cancelar</a>
    </div>

</form>

<?php include __DIR__ . "/pie.php"; ?>
