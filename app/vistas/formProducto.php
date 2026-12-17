<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Inventario &nbsp;/&nbsp; <a href="productos.php">Productos</a> &nbsp;/&nbsp; <?= $modoEdicion ? "Editar" : "Nuevo" ?></p>
        <h1><?= htmlspecialchars($titulo) ?></h1>
        <p class="subtitulo">
            <?= $modoEdicion ? "Cambia los datos del producto. El stock se cambia desde Movimientos." : "Da de alta un producto nuevo en el catálogo." ?>
        </p>
    </div>
    <div class="botones-titulo">
        <a href="productos.php" class="boton boton-claro"><?= icono("volver", 16) ?> Volver a productos</a>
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

<!-- enctype="multipart/form-data": hace falta para poder enviar un archivo (la foto) en el formulario -->
<form method="post" class="panel panel-estrecho" enctype="multipart/form-data">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <div class="panel-cabecera">
        <h2><?= icono("paquete", 19) ?> Datos del producto</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Los campos con <b class="obligatorio">*</b> son obligatorios</span>
        </div>
    </div>

    <div class="panel-cuerpo rejilla-campos">
        <div class="campo">
            <label for="codigo">Código <span class="obligatorio">*</span></label>
            <input type="text" name="codigo" id="codigo" maxlength="30" value="<?= htmlspecialchars($codigo) ?>">
        </div>

        <div class="campo">
            <label for="id_categoria">Categoría</label>
            <select name="id_categoria" id="id_categoria">
                <option value="">-- Sin categoría --</option>
                <?php foreach ($tcategorias as $cat): ?>
                    <option value="<?= $cat->id_categoria ?>" <?= $cat->id_categoria == $id_categoria ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat->nombre) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo campo-completo">
            <label for="nombre">Nombre <span class="obligatorio">*</span></label>
            <input type="text" name="nombre" id="nombre" maxlength="150" value="<?= htmlspecialchars($nombre) ?>">
        </div>

        <div class="campo campo-completo">
            <label for="id_proveedor">Proveedor habitual</label>
            <select name="id_proveedor" id="id_proveedor">
                <option value="">-- Sin proveedor --</option>
                <?php foreach ($tproveedores as $prov): ?>
                    <option value="<?= $prov->id_proveedor ?>" <?= $prov->id_proveedor == $id_proveedor ? 'selected' : '' ?>>
                        <?= htmlspecialchars($prov->nombre) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small>A quién se lo compras normalmente. Se usa para preparar el pedido cuando baja del mínimo.</small>
        </div>

        <div class="campo">
            <label for="precio_compra">Precio de compra (€) <span class="obligatorio">*</span></label>
            <input type="text" name="precio_compra" id="precio_compra" value="<?= htmlspecialchars($precio_compra) ?>">
        </div>

        <div class="campo">
            <label for="precio_venta">Precio de venta (€) <span class="obligatorio">*</span></label>
            <input type="text" name="precio_venta" id="precio_venta" value="<?= htmlspecialchars($precio_venta) ?>">
        </div>

        <div class="campo">
            <label for="stock">Stock actual <span class="obligatorio">*</span></label>
            <?php if ($modoEdicion): ?>
                <input type="text" id="stock" value="<?= htmlspecialchars($stock) ?>" disabled>
                <small>El stock solo se cambia desde <a href="movimientos.php">Movimientos</a>, para que quede registrado.</small>
            <?php else: ?>
                <input type="text" name="stock" id="stock" value="<?= htmlspecialchars($stock) ?>">
            <?php endif; ?>
        </div>

        <div class="campo">
            <label for="stock_minimo">Stock mínimo <span class="obligatorio">*</span></label>
            <input type="text" name="stock_minimo" id="stock_minimo" value="<?= htmlspecialchars($stock_minimo) ?>">
            <small>Si el stock baja de aquí, el producto sale marcado como "Bajo mínimo".</small>
        </div>

        <!-- FOTO (opcional): se ve en el listado con el botón de la cámara -->
        <div class="campo campo-completo">
            <label for="foto">Foto del producto</label>
            <div class="campo-foto">
                <?php if ($modoEdicion && $fotoAnterior != null): ?>
                    <img src="fotoProducto.php?id=<?= $pro->id_producto ?>&amp;v=<?= htmlspecialchars($fotoAnterior) ?>" alt="Foto actual de <?= htmlspecialchars($codigo) ?>" class="miniatura-foto">
                <?php else: ?>
                    <span class="miniatura-foto miniatura-vacia"><?= icono("imagen", 26) ?></span>
                <?php endif; ?>
                <div class="campo-foto-datos">
                    <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp">
                    <small>JPG, PNG o WEBP de hasta 5 MB.<?= $modoEdicion && $fotoAnterior != null ? " Si eliges otra, sustituye a la actual." : "" ?></small>
                    <?php if ($modoEdicion && $fotoAnterior != null): ?>
                        <label class="casilla"><input type="checkbox" name="quitar_foto" value="1" <?= isset($_POST['quitar_foto']) ? 'checked' : '' ?>> Quitar la foto</label>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="panel-pie">
        <div class="botones">
            <a href="productos.php" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton"><?= icono("guardar", 17) ?> Guardar</button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
