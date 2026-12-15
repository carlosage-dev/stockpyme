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
 
<form method="post" class="formulario">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
 
 
    <label for="id_producto">Producto *</label>
    <select name="id_producto" id="id_producto">
        <option value="">-- Elige un producto --</option>
        <?php foreach ($tproductos as $pro): ?>
            <option value="<?= $pro->id_producto ?>" <?= $pro->id_producto == $id_producto ? 'selected' : '' ?>>
                <?= htmlspecialchars($pro->codigo) ?> - <?= htmlspecialchars($pro->nombre) ?> (stock: <?= $pro->stock ?>)
            </option>
        <?php endforeach; ?>
    </select>
 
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
 
<h3>Últimos movimientos</h3>
 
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
            <td><?= htmlspecialchars($mov->codigo) ?> - <?= htmlspecialchars($mov->nombre) ?></td>
            <td>
                <?php if ($mov->tipo == "entrada"): ?>
                    <span class="tipo-entrada">▲ Entrada</span>
                <?php else: ?>
                    <span class="tipo-salida">▼ Salida</span>
                <?php endif; ?>
            </td>
            <td class="numero"><?= $mov->cantidad ?></td>
            <td><?= $mov->observaciones != null ? htmlspecialchars($mov->observaciones) : '' ?></td>
            <td><?= $mov->usuario != null ? htmlspecialchars($mov->usuario) : '-' ?></td>
        </tr>
    <?php endforeach; ?>
</table>
 
<?php include __DIR__ . "/pie.php"; ?>
 