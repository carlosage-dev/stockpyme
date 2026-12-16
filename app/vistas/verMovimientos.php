<?php include __DIR__ . "/cabecera.php"; ?>

<h2>Entradas y salidas de stock</h2>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= $mensaje ?></div>
<?php endif; ?>

<?php if (count($errores) > 0): ?>
    <div class="error">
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

<!-- ===================== REGISTRAR MOVIMIENTO ===================== -->
<details class="tarjeta-plegable" <?= count($errores) > 0 ? 'open' : '' ?>>
    <summary>➕ Registrar una entrada o salida</summary>

    <form method="post" class="formulario">
        <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

        <label for="producto">Producto *</label>
        <input type="text" name="producto" id="producto" list="lista-productos" autocomplete="off"
               placeholder="🔍 Escribe código o descripción y elige de la lista" value="<?= htmlspecialchars($producto) ?>">
        <small>Ej: escribe "proyector" y te saldrán todos los proyectores con su stock</small>

        <label for="tipo">Tipo *</label>
        <select name="tipo" id="tipo">
            <option value="entrada" <?= $tipo == "entrada" ? 'selected' : '' ?>>Entrada (suma stock)</option>
            <option value="salida" <?= $tipo == "salida" ? 'selected' : '' ?>>Salida (resta stock)</option>
        </select>

        <label for="cantidad">Cantidad *</label>
        <input type="text" name="cantidad" id="cantidad" value="<?= htmlspecialchars($cantidad) ?>">

        <label for="observaciones">Observaciones</label>
        <input type="text" name="observaciones" id="observaciones" maxlength="255" placeholder="Ej: Pedido proveedor, venta, recuento..." value="<?= htmlspecialchars($observaciones) ?>">

        <div class="botones">
            <input type="submit" value="Registrar movimiento" class="boton">
        </div>
    </form>
</details>

<!-- ===================== CONSULTAR MOVIMIENTOS ===================== -->
<h3>Historial de movimientos</h3>

<?php if (count($erroresFiltro) > 0): ?>
    <div class="error">
        <ul>
            <?php foreach ($erroresFiltro as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- BUSCADOR CON RANGO DE FECHAS (GET: solo consulta) -->
<form method="get" class="buscador buscador-fechas">
    <?php if ($categoria != ""): ?>
        <input type="hidden" name="categoria" value="<?= htmlspecialchars($categoria) ?>">
    <?php endif; ?>

    <div class="campo-buscador campo-ancho">
        <label for="buscar">Producto</label>
        <input type="search" name="buscar" id="buscar" list="lista-productos"
               placeholder="🔍 Código o descripción" value="<?= htmlspecialchars($buscar) ?>">
    </div>

    <div class="campo-buscador">
        <label for="desde">Desde</label>
        <input type="date" name="desde" id="desde" value="<?= htmlspecialchars($desde) ?>">
    </div>

    <div class="campo-buscador">
        <label for="hasta">Hasta</label>
        <input type="date" name="hasta" id="hasta" value="<?= htmlspecialchars($hasta) ?>">
    </div>

    <div class="campo-buscador">
        <input type="submit" value="Buscar" class="boton">
    </div>

    <?php if ($hayFiltros): ?>
        <a href="movimientos.php" class="enlace-limpiar">✕ Quitar filtros</a>
    <?php endif; ?>
</form>

<!-- SECCIONES POR CATEGORÍA -->
<nav class="pestanas">
    <a href="<?= htmlspecialchars(urlConFiltros("movimientos.php", $filtros, ["categoria" => ""])) ?>"
       class="<?= $categoria == "" ? 'activa' : '' ?>">Todas</a>
    <?php foreach ($tcategorias as $cat): ?>
        <a href="<?= htmlspecialchars(urlConFiltros("movimientos.php", $filtros, ["categoria" => $cat->id_categoria])) ?>"
           class="<?= $categoria == $cat->id_categoria ? 'activa' : '' ?>"><?= htmlspecialchars($cat->nombre) ?></a>
    <?php endforeach; ?>
    <a href="<?= htmlspecialchars(urlConFiltros("movimientos.php", $filtros, ["categoria" => "sin"])) ?>"
       class="<?= $categoria == "sin" ? 'activa' : '' ?>">Sin categoría</a>
</nav>

<!-- RESUMEN DE LO QUE SE ESTÁ VIENDO -->
<div class="tarjetas">
    <div class="tarjeta">
        <span class="tarjeta-numero"><?= count($tmovimientos) ?></span>
        <span class="tarjeta-texto"><?= $hayFiltros ? "movimientos encontrados" : "últimos movimientos" ?></span>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <span class="tarjeta-numero">▲ <?= $totalEntradas ?></span>
        <span class="tarjeta-texto">unidades que entran</span>
    </div>
    <div class="tarjeta tarjeta-salida">
        <span class="tarjeta-numero">▼ <?= $totalSalidas ?></span>
        <span class="tarjeta-texto">unidades que salen</span>
    </div>
</div>

<?php if (count($tmovimientos) == 0): ?>
    <div class="vacio">
        <p>😕 No hay movimientos con esos filtros.</p>
        <a href="movimientos.php">Ver los últimos movimientos</a>
    </div>
<?php else: ?>
    <table>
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
                <td><?= date("d/m/Y H:i", strtotime($mov->fecha)) ?></td>
                <td><span class="codigo"><?= resaltar($mov->codigo, $buscar) ?></span> - <?= resaltar($mov->nombre, $buscar) ?></td>
                <td>
                    <?php if ($mov->tipo == "entrada"): ?>
                        <span class="tipo-entrada">▲ Entrada</span>
                    <?php else: ?>
                        <span class="tipo-salida">▼ Salida</span>
                    <?php endif; ?>
                </td>
                <td class="numero"><strong><?= $mov->cantidad ?></strong></td>
                <td><?= $mov->observaciones != null ? htmlspecialchars($mov->observaciones) : '' ?></td>
                <td><?= $mov->usuario != null ? htmlspecialchars($mov->usuario) : '-' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
