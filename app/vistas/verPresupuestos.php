<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <h2>Presupuestos</h2>
    <a href="nuevoPresupuesto.php" class="boton">+ Nuevo presupuesto</a>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= $mensaje ?></div>
<?php endif; ?>

<?php if ($hayBorrador): ?>
    <div class="aviso-borrador">
        📝 Tienes un presupuesto nuevo a medias sin guardar.
        <a href="nuevoPresupuesto.php" class="boton">Continuar con él</a>
    </div>
<?php endif; ?>

<!-- BUSCADOR (GET: solo consulta) -->
<form method="get" class="buscador">
    <?php if ($estado != ""): ?>
        <input type="hidden" name="estado" value="<?= htmlspecialchars($estado) ?>">
    <?php endif; ?>
    <input type="search" name="buscar" placeholder="🔍 Buscar por número, cliente o NIF (ej: PTTO-0002, Pérez...)"
           value="<?= htmlspecialchars($buscar) ?>">
    <input type="submit" value="Buscar" class="boton">
    <?php if ($buscar != ""): ?>
        <a href="<?= htmlspecialchars(urlConFiltros("presupuestos.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">✕ Quitar búsqueda</a>
    <?php endif; ?>
</form>

<!-- SECCIONES POR ESTADO -->
<nav class="pestanas">
    <a href="<?= htmlspecialchars(urlConFiltros("presupuestos.php", $filtros, ["estado" => ""])) ?>"
       class="<?= $estado == "" ? 'activa' : '' ?>">
        Todos <span class="contador"><?= $totalPresupuestos ?></span>
    </a>
    <?php foreach (["borrador" => "📝 Borrador", "enviado" => "📨 Enviados", "aceptado" => "✅ Aceptados", "rechazado" => "❌ Rechazados"] as $valor => $texto): ?>
        <a href="<?= htmlspecialchars(urlConFiltros("presupuestos.php", $filtros, ["estado" => $valor])) ?>"
           class="<?= $estado == $valor ? 'activa' : '' ?>">
            <?= $texto ?> <span class="contador"><?= $totalesEstado[$valor] ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (count($tpresupuestos) == 0): ?>
    <div class="vacio">
        <p>😕 No hay presupuestos que coincidan.</p>
        <a href="presupuestos.php">Ver todos</a>
    </div>
<?php else: ?>
    <table>
        <tr>
            <th>Número</th>
            <th>Fecha</th>
            <th>Válido hasta</th>
            <th>Cliente</th>
            <th>Estado</th>
            <th>Pedido</th>
            <th class="numero">Total</th>
            <th></th>
        </tr>
        <?php foreach ($tpresupuestos as $pre): ?>
            <tr>
                <td><a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="codigo enlace-fuerte"><?= resaltar($pre->numero, $buscar) ?></a></td>
                <td><?= date("d/m/Y", strtotime($pre->fecha)) ?></td>
                <td>
                    <?= date("d/m/Y", strtotime($pre->fechaValidez())) ?>
                    <?php if ($pre->haCaducado()): ?>
                        <span class="aviso">Caducado</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($pre->id_cliente != null): ?>
                        <a href="fichaCliente.php?id=<?= $pre->id_cliente ?>"><?= resaltar($pre->cliente_nombre, $buscar) ?></a>
                    <?php else: ?>
                        <?= resaltar($pre->cliente_nombre, $buscar) ?> <span class="etiqueta-libre">No registrado</span>
                    <?php endif; ?>
                </td>
                <td><span class="estado estado-<?= $pre->estado ?>"><?= ucfirst($pre->estado) ?></span></td>
                <td>
                    <?php if ($pre->tienePedido()): ?>
                        <a href="verPedido.php?id=<?= $pre->id_pedido_cliente ?>" class="codigo"><?= htmlspecialchars($pre->numero_pedido) ?></a>
                    <?php endif; ?>
                </td>
                <td class="numero"><strong><?= euros($pre->total) ?></strong></td>
                <td class="acciones">
                    <a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>">Ver</a>
                    <a href="pdfDocumento.php?tipo=presupuesto&id=<?= $pre->id_presupuesto ?>" target="_blank">PDF</a>
                    <?php if (!$pre->estaCerrado()): ?>
                        <a href="editarPresupuesto.php?id=<?= $pre->id_presupuesto ?>&cargar=1">Editar</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
