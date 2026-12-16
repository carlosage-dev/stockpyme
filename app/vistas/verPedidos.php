<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <h2>Pedidos de clientes</h2>
    <a href="nuevoPedido.php" class="boton">+ Nuevo pedido</a>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= $mensaje ?></div>
<?php endif; ?>

<?php if ($hayBorrador): ?>
    <div class="aviso-borrador">
        📝 Tienes un pedido nuevo a medias sin guardar.
        <a href="nuevoPedido.php" class="boton">Continuar con él</a>
    </div>
<?php endif; ?>

<!-- BUSCADOR (GET: solo consulta) -->
<form method="get" class="buscador">
    <?php if ($estado != ""): ?>
        <input type="hidden" name="estado" value="<?= htmlspecialchars($estado) ?>">
    <?php endif; ?>
    <input type="search" name="buscar" placeholder="🔍 Buscar por número de pedido o presupuesto, cliente o NIF (ej: PED-0001, Gómez...)"
           value="<?= htmlspecialchars($buscar) ?>">
    <input type="submit" value="Buscar" class="boton">
    <?php if ($buscar != ""): ?>
        <a href="<?= htmlspecialchars(urlConFiltros("pedidos.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">✕ Quitar búsqueda</a>
    <?php endif; ?>
</form>

<!-- SECCIONES POR ESTADO -->
<nav class="pestanas">
    <a href="<?= htmlspecialchars(urlConFiltros("pedidos.php", $filtros, ["estado" => ""])) ?>"
       class="<?= $estado == "" ? 'activa' : '' ?>">
        Todos <span class="contador"><?= $totalPedidos ?></span>
    </a>
    <?php foreach (["pendiente" => "⏳ Pendientes", "parcial" => "🚚 Servidos en parte", "servido" => "✅ Servidos", "cancelado" => "❌ Cancelados"] as $valor => $texto): ?>
        <a href="<?= htmlspecialchars(urlConFiltros("pedidos.php", $filtros, ["estado" => $valor])) ?>"
           class="<?= $estado == $valor ? 'activa' : '' ?>">
            <?= $texto ?> <span class="contador"><?= $totalesEstado[$valor] ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (count($tpedidos) == 0): ?>
    <div class="vacio">
        <p>😕 No hay pedidos que coincidan.</p>
        <a href="pedidos.php">Ver todos</a>
    </div>
<?php else: ?>
    <table>
        <tr>
            <th>Número</th>
            <th>Fecha</th>
            <th>Cliente</th>
            <th>Origen</th>
            <th>Estado</th>
            <th class="numero">Total</th>
            <th></th>
        </tr>
        <?php foreach ($tpedidos as $ped): ?>
            <tr>
                <td><a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="codigo enlace-fuerte"><?= resaltar($ped->numero, $buscar) ?></a></td>
                <td><?= date("d/m/Y", strtotime($ped->fecha)) ?></td>
                <td>
                    <?php if ($ped->id_cliente != null): ?>
                        <a href="fichaCliente.php?id=<?= $ped->id_cliente ?>"><?= resaltar($ped->cliente_nombre, $buscar) ?></a>
                    <?php else: ?>
                        <?= resaltar($ped->cliente_nombre, $buscar) ?> <span class="etiqueta-libre">No registrado</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($ped->vieneDePresupuesto()): ?>
                        <a href="verPresupuesto.php?id=<?= $ped->id_presupuesto ?>" class="codigo"><?= resaltar($ped->numero_presupuesto, $buscar) ?></a>
                    <?php else: ?>
                        <span class="etiqueta-libre">Directo</span>
                    <?php endif; ?>
                </td>
                <td><span class="estado estado-<?= $ped->estado ?>"><?= ucfirst($ped->estado) ?></span></td>
                <td class="numero"><strong><?= euros($ped->total) ?></strong></td>
                <td class="acciones">
                    <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>">Ver</a>
                    <a href="pdfDocumento.php?tipo=pedido&id=<?= $ped->id_pedido_cliente ?>" target="_blank">PDF</a>
                    <?php if ($ped->estaPendiente()): ?>
                        <a href="editarPedido.php?id=<?= $ped->id_pedido_cliente ?>&cargar=1">Editar</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
