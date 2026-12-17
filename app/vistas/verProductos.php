<?php include __DIR__ . "/cabecera.php"; ?>

<?php
// Códigos de los productos de la lista que están por debajo de su mínimo (para el aviso de arriba)
$codigosBajoMinimo = [];
foreach ($tproductos as $pro) {
    if ($pro->bajoMinimo()) {
        $codigosBajoMinimo[] = $pro->codigo;
    }
}
?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Inventario &nbsp;/&nbsp; Productos</p>
        <h1>Inventario de productos</h1>
        <p class="subtitulo">Busca, filtra por categoría y vigila los productos que bajan del stock mínimo.</p>
    </div>
    <div class="botones-titulo">
        <a href="exportarInventario.php" class="boton boton-claro"><?= icono("excel") ?> Exportar a Excel</a>
        <!-- Crear, cambiar o importar productos: solo administradores -->
        <?php if (esAdmin()): ?>
            <a href="importar.php" class="boton boton-claro"><?= icono("subir") ?> Importar Excel</a>
            <a href="nuevoProducto.php" class="boton"><?= icono("mas") ?> Nuevo producto</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<!-- AVISO: productos por debajo del mínimo -->
<?php if (count($codigosBajoMinimo) > 0): ?>
    <div class="banner-aviso" role="status">
        <span class="banner-icono"><?= icono("alerta") ?></span>
        <div>
            <div class="banner-titulo">
                <?= count($codigosBajoMinimo) == 1 ? "1 producto está" : count($codigosBajoMinimo) . " productos están" ?> por debajo del stock mínimo
            </div>
            <div class="banner-texto">
                <?= htmlspecialchars(implode(", ", $codigosBajoMinimo)) ?>.
                <?php if (!esAdmin()): ?>
                    Avisa al encargado de compras.
                <?php elseif ($bajoMinimoSinProveedor > 0): ?>
                    <?= $bajoMinimoSinProveedor ?> sin proveedor habitual: asígnaselo al editar el producto.
                <?php endif; ?>
            </div>
        </div>
        <!-- Un botón por proveedor: prepara el pedido con sus productos bajo mínimo (Compras: solo administradores) -->
        <?php if (esAdmin() && count($proveedoresBajoMinimo) > 0): ?>
            <div class="banner-acciones">
                <?php foreach ($proveedoresBajoMinimo as $fila): ?>
                    <a href="nuevoPedidoProveedor.php?bajo_minimo=<?= $fila['id_proveedor'] ?>" class="boton boton-claro boton-pequeno">
                        <?= icono("carrito", 15) ?> Pedir a <?= htmlspecialchars($fila['nombre']) ?> (<?= $fila['productos'] ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("paquete", 19) ?> Catálogo de productos</h2>
        <span class="contador-panel"><?= count($tproductos) ?></span>

        <!-- BUSCADOR (GET: solo consulta, no cambia nada). Se busca al pulsar Enter -->
        <div class="panel-cabecera-extra">
            <form method="get" class="buscador">
                <?php if ($categoria != ""): ?>
                    <input type="hidden" name="categoria" value="<?= htmlspecialchars($categoria) ?>">
                <?php endif; ?>
                <div class="campo-busqueda">
                    <?= icono("buscar") ?>
                    <input type="search" name="buscar" placeholder="Buscar por código o nombre…"
                           value="<?= htmlspecialchars($buscar) ?>" aria-label="Buscar productos">
                </div>
            </form>
        </div>
    </div>

    <!-- SECCIONES POR CATEGORÍA -->
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por categoría">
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
        <?php if ($buscar != ""): ?>
            <a href="<?= htmlspecialchars(urlConFiltros("productos.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">Quitar búsqueda</a>
        <?php endif; ?>
    </div>

    <?php if (count($tproductos) == 0): ?>
        <div class="vacio">
            <p>No hay productos que coincidan.</p>
            <a href="productos.php">Ver todos los productos</a>
        </div>
    <?php else: ?>
        <!-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) -->
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-productos">
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th class="numero">PVP</th>
                    <th>Stock</th>
                    <th class="numero">Mínimo</th>
                    <th>Estado</th>
                    <th class="numero">Acciones</th>
                </tr>
                <?php foreach ($tproductos as $pro): ?>
                    <?php
                        // Barra de stock: llena cuando hay el doble del mínimo o más
                        $porcentaje = $pro->stock_minimo > 0 ? min(100, round($pro->stock * 100 / ($pro->stock_minimo * 2))) : 100;
                    ?>
                    <tr class="<?= $pro->bajoMinimo() ? 'bajo-minimo' : '' ?>">
                        <td><span class="codigo"><?= resaltar($pro->codigo, $buscar) ?></span></td>
                        <td class="texto-fuerte"><?= resaltar($pro->nombre, $buscar) ?></td>
                        <td>
                            <?php if ($pro->categoria != null): ?>
                                <span class="etiqueta-categoria"><?= htmlspecialchars($pro->categoria) ?></span>
                            <?php else: ?>
                                <small>Sin categoría</small>
                            <?php endif; ?>
                        </td>
                        <td class="numero texto-fuerte"><?= number_format($pro->precio_venta, 2, ',', '.') ?> €</td>
                        <td>
                            <div class="stock">
                                <b><?= $pro->stock ?></b>
                                <span class="barra-stock"><span style="width: <?= max(0, $porcentaje) ?>%"></span></span>
                            </div>
                        </td>
                        <td class="numero texto-gris"><?= $pro->stock_minimo ?></td>
                        <td>
                            <?php if ($pro->bajoMinimo()): ?>
                                <span class="aviso">Bajo mínimo</span>
                            <?php else: ?>
                                <span class="estado estado-correcto">Correcto</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="acciones">
                                <!-- FOTO: el botón guarda en data-* la dirección de la foto y el título;
                                     js/fotos.js la abre encima de la página al pulsarlo -->
                                <?php if ($pro->tieneFoto()): ?>
                                    <button type="button" class="boton-icono boton-foto"
                                            data-foto="fotoProducto.php?id=<?= $pro->id_producto ?>&amp;v=<?= htmlspecialchars($pro->foto) ?>"
                                            data-titulo="<?= htmlspecialchars($pro->codigo . " · " . $pro->nombre) ?>"
                                            title="Ver foto" aria-label="Ver la foto de <?= htmlspecialchars($pro->codigo) ?>"><?= icono("camara", 16) ?></button>
                                <?php else: ?>
                                    <span class="boton-icono sin-foto" title="Sin foto" aria-label="<?= htmlspecialchars($pro->codigo) ?> no tiene foto"><?= icono("camara", 16) ?></span>
                                <?php endif; ?>
                                <?php if (esAdmin()): ?>
                                    <a href="editarProducto.php?id=<?= $pro->id_producto ?>" class="boton boton-claro boton-pequeno"><?= icono("editar", 15) ?> Editar</a>
                                <?php endif; ?>
                                <a href="movimientos.php?buscar=<?= urlencode($pro->codigo) ?>" class="boton-icono"
                                   title="Ver movimientos" aria-label="Ver movimientos de <?= htmlspecialchars($pro->codigo) ?>"><?= icono("movimientos", 16) ?></a>
                                <?php if (esAdmin()): ?>
                                    <a href="borrarProducto.php?id=<?= $pro->id_producto ?>" class="boton-icono peligro"
                                       title="Borrar" aria-label="Borrar <?= htmlspecialchars($pro->codigo) ?>"><?= icono("borrar", 16) ?></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>

    <div class="panel-pie">
        <span>
            Mostrando <b><?= count($tproductos) ?></b> productos
            <?php if ($buscar != ""): ?>
                que contienen "<b><?= htmlspecialchars($buscar) ?></b>"
            <?php endif; ?>
            <?php if (count($codigosBajoMinimo) > 0): ?>
                · <b class="texto-rojo"><?= count($codigosBajoMinimo) ?> bajo mínimo</b>
            <?php endif; ?>
        </span>
    </div>
</section>

<!-- VISOR DE FOTOS: un <dialog> que js/fotos.js abre con showModal().
     Con showModal() el navegador lo pone ENCIMA de todo y oscurece el fondo (::backdrop, en estilos.css);
     se cierra con la X, con la tecla Esc o pulsando fuera de la foto -->
<dialog id="visor-foto" class="visor-foto" aria-labelledby="visor-titulo">
    <button type="button" class="visor-cerrar" title="Cerrar (Esc)" aria-label="Cerrar la foto"><?= icono("cerrar", 20) ?></button>
    <figure>
        <img id="visor-imagen" src="" alt="">
        <figcaption id="visor-titulo"></figcaption>
    </figure>
</dialog>
<script src="../js/fotos.js"></script>

<?php include __DIR__ . "/pie.php"; ?>
