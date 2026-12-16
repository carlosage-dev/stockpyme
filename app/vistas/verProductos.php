<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <h2>Inventario de productos</h2>
    <a href="nuevoProducto.php" class="boton">+ Nuevo producto</a>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= $mensaje ?></div>
<?php endif; ?>

<!-- BUSCADOR (GET: solo consulta, no cambia nada) -->
<form method="get" class="buscador">
    <?php if ($categoria != ""): ?>
        <input type="hidden" name="categoria" value="<?= htmlspecialchars($categoria) ?>">
    <?php endif; ?>
    <input type="search" name="buscar" placeholder="🔍 Buscar por código o descripción (ej: LED, CAB-001...)"
           value="<?= htmlspecialchars($buscar) ?>">
    <input type="submit" value="Buscar" class="boton">
    <?php if ($buscar != ""): ?>
        <a href="<?= htmlspecialchars(urlConFiltros("productos.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">✕ Quitar búsqueda</a>
    <?php endif; ?>
</form>

<!-- SECCIONES POR CATEGORÍA -->
<nav class="pestanas">
    <a href="<?= htmlspecialchars(urlConFiltros("productos.php", $filtros, ["categoria" => ""])) ?>"
       class="<?= $categoria == "" ? 'activa' : '' ?>">
        Todas <span class="contador"><?= $totalProductos ?></span>
    </a>
    <?php foreach ($tcategorias as $cat): ?>
        <a href="<?= htmlspecialchars(urlConFiltros("productos.php", $filtros, ["categoria" => $cat->id_categoria])) ?>"
           class="<?= $categoria == $cat->id_categoria ? 'activa' : '' ?>">
            <?= htmlspecialchars($cat->nombre) ?> <span class="contador"><?= $cat->total ?></span>
        </a>
    <?php endforeach; ?>
    <a href="<?= htmlspecialchars(urlConFiltros("productos.php", $filtros, ["categoria" => "sin"])) ?>"
       class="<?= $categoria == "sin" ? 'activa' : '' ?>">
        Sin categoría <span class="contador"><?= $totalSinCategoria ?></span>
    </a>
</nav>

<p class="info-resultados">
    <?= count($tproductos) ?> productos
    <?php if ($buscar != ""): ?>
        que contienen "<strong><?= htmlspecialchars($buscar) ?></strong>"
    <?php endif; ?>
</p>

<?php if (count($tproductos) == 0): ?>
    <div class="vacio">
        <p>😕 No hay productos que coincidan.</p>
        <a href="productos.php">Ver todos los productos</a>
    </div>
<?php else: ?>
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
                <td class="codigo"><?= resaltar($pro->codigo, $buscar) ?></td>
                <td><?= resaltar($pro->nombre, $buscar) ?></td>
                <td>
                    <?php if ($pro->categoria != null): ?>
                        <span class="etiqueta-categoria"><?= htmlspecialchars($pro->categoria) ?></span>
                    <?php else: ?>
                        <small>Sin categoría</small>
                    <?php endif; ?>
                </td>
                <td class="numero"><?= number_format($pro->precio_venta, 2, ',', '.') ?> €</td>
                <td class="numero"><strong><?= $pro->stock ?></strong></td>
                <td class="numero"><?= $pro->stock_minimo ?></td>
                <td>
                    <?php if ($pro->bajoMinimo()): ?>
                        <span class="aviso">Bajo mínimo</span>
                    <?php endif; ?>
                </td>
                <td class="acciones">
                    <a href="editarProducto.php?id=<?= $pro->id_producto ?>">Editar</a>
                    <a href="movimientos.php?buscar=<?= urlencode($pro->codigo) ?>">Movimientos</a>
                    <a href="borrarProducto.php?id=<?= $pro->id_producto ?>" class="enlace-peligro">Borrar</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
