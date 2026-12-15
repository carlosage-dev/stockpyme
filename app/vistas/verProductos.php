<?php include __DIR__ . "/cabecera.php"; ?>

<h2>Inventario de productos</h2>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= $mensaje ?></div>
<?php endif; ?>

<a href="nuevoProducto.php" class="boton">+ Nuevo producto</a>

<p>Total: <?= count($tproductos) ?> productos</p>

<table>
    <tr>
        <th>Código</th>
        <th>Nombre</th>
        <th>Categoría</th>
        <th class="numero">PVP</th>
        <th class="numero">Stock</th>
        <th class="numero">Mínimo</th>
        <th></th>
        <th></th>
    </tr>
    <?php foreach ($tproductos as $pro): ?>
        <tr class="<?= $pro->bajoMinimo() ? 'bajo-minimo' : '' ?>">
            <td><?= htmlspecialchars($pro->codigo) ?></td>
            <td><?= htmlspecialchars($pro->nombre) ?></td>
            <td><?= $pro->categoria != null ? htmlspecialchars($pro->categoria) : 'Sin categoría' ?></td>
            <td class="numero"><?= number_format($pro->precio_venta, 2, ',', '.') ?> €</td>
            <td class="numero"><?= $pro->stock ?></td>
            <td class="numero"><?= $pro->stock_minimo ?></td>
            <td>
                <?php if ($pro->bajoMinimo()): ?>
                    <span class="aviso">Bajo mínimo</span>
                <?php endif; ?>
            </td>

            <td>
                <a href="editarProducto.php?id=<?= $pro->id_producto ?>">Editar</a> ·
                <a href="borrarProducto.php?id=<?= $pro->id_producto ?>">Borrar</a>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php include __DIR__ . "/pie.php"; ?>