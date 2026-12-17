<?php include __DIR__ . "/cabecera.php"; ?>

<?php
// Cuántos movimientos de cada tipo hay en la lista (para las tarjetas de resumen)
$numEntradas = 0;
$numSalidas = 0;
foreach ($tmovimientos as $mov) {
    if ($mov->tipo == "entrada") {
        $numEntradas++;
    } else {
        $numSalidas++;
    }
}
?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Inventario &nbsp;/&nbsp; Movimientos</p>
        <h1>Entradas y salidas de stock</h1>
        <p class="subtitulo">Cada movimiento actualiza el stock del producto al momento.</p>
    </div>
    <div class="botones-titulo">
        <?php if (count($tmovimientos) > 0): ?>
            <!-- Descarga en Excel TODOS los movimientos que cumplen los filtros puestos (la tabla solo enseña los últimos) -->
            <a href="<?= htmlspecialchars(urlConFiltros("exportarMovimientos.php", $filtros, [])) ?>" class="boton boton-claro"
               title="Descarga todos los movimientos que cumplen los filtros puestos"><?= icono("excel") ?> Exportar a Excel</a>
        <?php endif; ?>
        <a href="productos.php" class="boton boton-claro"><?= icono("paquete") ?> Ver productos</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <?= icono("alerta") ?>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- SUGERENCIAS DE PRODUCTOS: las usan los dos buscadores de esta página (atributo list="lista-productos") -->
<datalist id="lista-productos">
    <?php foreach ($tproductos as $pro): ?>
        <option value="<?= htmlspecialchars($pro->codigo . " | " . $pro->nombre . " (stock: " . $pro->stock . ")") ?>"></option>
    <?php endforeach; ?>
</datalist>

<!-- ===================== RESUMEN DE LO QUE SE ESTÁ VIENDO ===================== -->
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("movimientos", 17) ?></span> Movimientos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= count($tmovimientos) ?></span>
            <span class="tarjeta-texto"><?= $hayFiltros ? "Encontrados con los filtros" : "Últimos movimientos" ?></span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("flecha-arriba", 17) ?></span> Unidades que entran</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">+<?= $totalEntradas ?></span>
            <span class="tarjeta-texto"><?= $numEntradas ?> <?= $numEntradas == 1 ? "entrada" : "entradas" ?></span>
        </div>
    </div>
    <div class="tarjeta tarjeta-salida">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("flecha-abajo", 17) ?></span> Unidades que salen</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero">−<?= $totalSalidas ?></span>
            <span class="tarjeta-texto"><?= $numSalidas ?> <?= $numSalidas == 1 ? "salida" : "salidas" ?></span>
        </div>
    </div>
</div>

<!-- ===================== REGISTRAR MOVIMIENTO ===================== -->
<form method="post" class="panel">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <div class="panel-cabecera">
        <h2><?= icono("mas", 19) ?> Registrar movimiento</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Los campos con <b class="obligatorio">*</b> son obligatorios</span>
        </div>
    </div>

    <div class="panel-cuerpo rejilla-movimiento">
        <div class="campo">
            <label for="producto">Producto <span class="obligatorio">*</span></label>
            <input type="text" name="producto" id="producto" list="lista-productos" autocomplete="off"
                   placeholder="Escribe código o descripción y elige de la lista" value="<?= htmlspecialchars($producto) ?>">
        </div>

        <!-- Tipo: dos opciones radio con aspecto de botones unidos (la elegida se colorea) -->
        <div class="campo">
            <span class="etiqueta-campo">Tipo <span class="obligatorio">*</span></span>
            <div class="segmentado" role="radiogroup" aria-label="Tipo de movimiento">
                <label class="opcion-entrada">
                    <input type="radio" name="tipo" value="entrada" <?= $tipo == "entrada" ? 'checked' : '' ?>>
                    <?= icono("flecha-arriba", 16) ?> Entrada
                </label>
                <label class="opcion-salida">
                    <input type="radio" name="tipo" value="salida" <?= $tipo == "salida" ? 'checked' : '' ?>>
                    <?= icono("flecha-abajo", 16) ?> Salida
                </label>
            </div>
        </div>

        <div class="campo">
            <label for="cantidad">Cantidad <span class="obligatorio">*</span></label>
            <input type="text" name="cantidad" id="cantidad" value="<?= htmlspecialchars($cantidad) ?>">
        </div>

        <div class="campo">
            <label for="observaciones">Observaciones</label>
            <input type="text" name="observaciones" id="observaciones" maxlength="255" placeholder="Ej: Pedido proveedor, venta, recuento..." value="<?= htmlspecialchars($observaciones) ?>">
        </div>
    </div>

    <div class="panel-pie">
        <span class="chip-info"><?= icono("info", 16) ?> Ej: escribe "proyector" y te saldrán todos los proyectores con su stock</span>
        <div class="botones">
            <a href="movimientos.php" class="boton boton-claro">Limpiar</a>
            <button type="submit" class="boton"><?= icono("guardar", 17) ?> Guardar movimiento</button>
        </div>
    </div>
</form>

<!-- ===================== CONSULTAR MOVIMIENTOS ===================== -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("movimientos", 19) ?> Historial de movimientos</h2>
        <span class="contador-panel"><?= count($tmovimientos) ?></span>
    </div>

    <?php if (count($erroresFiltro) > 0): ?>
        <div class="panel-barra">
            <div class="error">
                <?= icono("alerta") ?>
                <ul>
                    <?php foreach ($erroresFiltro as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- FILTROS CON RANGO DE FECHAS (GET: solo consulta) -->
    <div class="panel-barra">
        <form method="get" class="filtros">
            <?php if ($categoria != ""): ?>
                <input type="hidden" name="categoria" value="<?= htmlspecialchars($categoria) ?>">
            <?php endif; ?>

            <div class="campo campo-ancho">
                <label for="buscar">Producto</label>
                <div class="campo-busqueda">
                    <?= icono("buscar") ?>
                    <input type="search" name="buscar" id="buscar" list="lista-productos"
                           placeholder="Código o descripción" value="<?= htmlspecialchars($buscar) ?>">
                </div>
            </div>

            <div class="campo">
                <label for="desde">Desde</label>
                <input type="date" name="desde" id="desde" value="<?= htmlspecialchars($desde) ?>">
            </div>

            <div class="campo">
                <label for="hasta">Hasta</label>
                <input type="date" name="hasta" id="hasta" value="<?= htmlspecialchars($hasta) ?>">
            </div>

            <button type="submit" class="boton boton-suave boton-filtro"><?= icono("filtro", 16) ?> Filtrar</button>

            <?php if ($hayFiltros): ?>
                <a href="movimientos.php" class="enlace-limpiar">Quitar filtros</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- SECCIONES POR CATEGORÍA -->
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por categoría">
            <a href="<?= htmlspecialchars(urlConFiltros("movimientos.php", $filtros, ["categoria" => ""])) ?>"
               class="<?= $categoria == "" ? 'activa' : '' ?>">Todas</a>
            <?php foreach ($tcategorias as $cat): ?>
                <a href="<?= htmlspecialchars(urlConFiltros("movimientos.php", $filtros, ["categoria" => $cat->id_categoria])) ?>"
                   class="<?= $categoria == $cat->id_categoria ? 'activa' : '' ?>"><?= htmlspecialchars($cat->nombre) ?></a>
            <?php endforeach; ?>
            <a href="<?= htmlspecialchars(urlConFiltros("movimientos.php", $filtros, ["categoria" => "sin"])) ?>"
               class="<?= $categoria == "sin" ? 'activa' : '' ?>">Sin categoría</a>
        </nav>
    </div>

    <?php if (count($tmovimientos) == 0): ?>
        <div class="vacio">
            <p>No hay movimientos con esos filtros.</p>
            <a href="movimientos.php">Ver los últimos movimientos</a>
        </div>
    <?php else: ?>
        <!-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) -->
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-movimientos">
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th class="numero">Cantidad</th>
                    <th>Observaciones</th>
                    <th>Usuario</th>
                </tr>
                <?php foreach ($tmovimientos as $mov): ?>
                    <tr>
                        <td>
                            <span class="dos-lineas">
                                <span class="texto-fuerte"><?= date("d/m/Y", strtotime($mov->fecha)) ?></span>
                                <small><?= date("H:i", strtotime($mov->fecha)) ?></small>
                            </span>
                        </td>
                        <td>
                            <span class="dos-lineas">
                                <span class="texto-fuerte"><?= resaltar($mov->nombre, $buscar) ?></span>
                                <span class="codigo"><?= resaltar($mov->codigo, $buscar) ?></span>
                            </span>
                        </td>
                        <td>
                            <?php if ($mov->tipo == "entrada"): ?>
                                <span class="tipo-entrada">Entrada</span>
                            <?php else: ?>
                                <span class="tipo-salida">Salida</span>
                            <?php endif; ?>
                        </td>
                        <td class="numero">
                            <?php if ($mov->tipo == "entrada"): ?>
                                <b class="texto-verde">+<?= $mov->cantidad ?></b>
                            <?php else: ?>
                                <b class="texto-rojo">−<?= $mov->cantidad ?></b>
                            <?php endif; ?>
                        </td>
                        <td class="texto-gris"><?= $mov->observaciones != null ? htmlspecialchars($mov->observaciones) : '' ?></td>
                        <td>
                            <?php if ($mov->usuario != null): ?>
                                <span class="usuario-fila">
                                    <span class="avatar-mini"><?= htmlspecialchars(iniciales($mov->usuario)) ?></span>
                                    <?= htmlspecialchars($mov->usuario) ?>
                                </span>
                            <?php else: ?>
                                <small>-</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . "/pie.php"; ?>
