<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="pedidos.php">Pedidos</a> &nbsp;/&nbsp;
            <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>"><?= htmlspecialchars($ped->numero) ?></a> &nbsp;/&nbsp; Facturar</p>
        <h1>Facturar el pedido <span class="codigo"><?= htmlspecialchars($ped->numero) ?></span></h1>
        <p class="subtitulo">La factura copia el cliente, las líneas y los totales del pedido. Solo falta decir cuándo y cómo te van a pagar.</p>
    </div>
    <div class="botones-titulo">
        <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-claro"><?= icono("volver", 16) ?> Volver al pedido</a>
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

<form method="post" class="panel panel-estrecho">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <div class="panel-cabecera">
        <h2><?= icono("factura", 19) ?> Nueva factura</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Fecha de la factura: <b>hoy, <?= date("d/m/Y") ?></b></span>
        </div>
    </div>

    <!-- RESUMEN de lo que se va a facturar -->
    <div class="panel-cuerpo resumen-factura">
        <div>
            <span class="etiqueta-campo">Cliente</span>
            <strong><?= htmlspecialchars($ped->cliente_nombre) ?></strong>
        </div>
        <div>
            <span class="etiqueta-campo">Líneas</span>
            <strong><?= count($lineas) ?></strong>
        </div>
        <div>
            <span class="etiqueta-campo">Base imponible</span>
            <strong><?= euros($totales['base']) ?></strong>
        </div>
        <div>
            <span class="etiqueta-campo">Total con IVA</span>
            <strong class="importe-grande"><?= euros($totales['total']) ?></strong>
        </div>
    </div>

    <div class="panel-cuerpo rejilla-campos">
        <!-- NIF y dirección: si el pedido ya los tiene se enseñan; si no, hay que escribirlos -->
        <div class="campo">
            <?php if ($faltaNif): ?>
                <label for="cliente_nif">NIF / CIF del cliente <span class="obligatorio">*</span></label>
                <input type="text" name="cliente_nif" id="cliente_nif" maxlength="15" value="<?= htmlspecialchars($cliente_nif) ?>">
                <small>El pedido no lo tiene y en una factura es obligatorio. Se guarda solo en la factura.</small>
            <?php else: ?>
                <span class="etiqueta-campo">NIF / CIF del cliente</span>
                <p class="dato-fijo"><span class="codigo"><?= htmlspecialchars($cliente_nif) ?></span></p>
            <?php endif; ?>
        </div>

        <div class="campo">
            <?php if ($faltaDireccion): ?>
                <label for="cliente_direccion">Dirección del cliente <span class="obligatorio">*</span></label>
                <input type="text" name="cliente_direccion" id="cliente_direccion" maxlength="255" value="<?= htmlspecialchars($cliente_direccion) ?>">
                <small>También es obligatoria en una factura. Se guarda solo en la factura.</small>
            <?php else: ?>
                <span class="etiqueta-campo">Dirección del cliente</span>
                <p class="dato-fijo"><?= htmlspecialchars($cliente_direccion) ?></p>
            <?php endif; ?>
        </div>

        <div class="campo">
            <label for="vencimiento">Vencimiento <span class="obligatorio">*</span></label>
            <input type="date" name="vencimiento" id="vencimiento" min="<?= date("Y-m-d") ?>" value="<?= htmlspecialchars($vencimiento) ?>">
            <small>Hasta cuándo tiene el cliente para pagar. Por defecto, 30 días.</small>
        </div>

        <div class="campo">
            <label for="forma_pago">Forma de pago <span class="obligatorio">*</span></label>
            <select name="forma_pago" id="forma_pago">
                <?php foreach (FORMAS_PAGO as $valor => $texto): ?>
                    <option value="<?= $valor ?>" <?= $valor == $forma_pago ? 'selected' : '' ?>><?= $texto ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="panel-pie">
        <span><?= icono("alerta", 16) ?> Una factura creada ya no se puede cambiar ni borrar.</span>
        <div class="botones">
            <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-exito"><?= icono("factura", 17) ?> Crear factura</button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
