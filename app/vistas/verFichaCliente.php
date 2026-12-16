<?php include __DIR__ . "/cabecera.php"; ?>

<p class="miga"><a href="clientes.php">← Volver a clientes</a></p>

<div class="titulo-pagina">
    <h2>
        <?= htmlspecialchars($cli->nombre) ?>
        <?php if ($cli->esParticular()): ?>
            <span class="etiqueta-particular">👤 Particular</span>
        <?php else: ?>
            <span class="etiqueta-empresa">🏢 Empresa</span>
        <?php endif; ?>
    </h2>
    <div class="botones-titulo">
        <a href="nuevoPresupuesto.php?cliente=<?= $cli->id_cliente ?>" class="boton">+ Nuevo presupuesto</a>
        <a href="editarCliente.php?id=<?= $cli->id_cliente ?>" class="boton">Editar</a>
        <a href="borrarCliente.php?id=<?= $cli->id_cliente ?>" class="boton boton-peligro">Borrar</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= $mensaje ?></div>
<?php endif; ?>

<!-- DATOS DEL CLIENTE -->
<dl class="datos-ficha">
    <dt>NIF / CIF</dt>
    <dd class="codigo"><?= $cli->nif != null ? htmlspecialchars($cli->nif) : '<small>Sin NIF</small>' ?></dd>
    <dt>Email</dt>
    <dd><?= $cli->email != null ? htmlspecialchars($cli->email) : '<small>-</small>' ?></dd>
    <dt>Teléfono</dt>
    <dd><?= $cli->telefono != null ? htmlspecialchars($cli->telefono) : '<small>-</small>' ?></dd>
    <dt>Dirección</dt>
    <dd><?= $cli->direccion != null ? htmlspecialchars($cli->direccion) : '<small>-</small>' ?></dd>
    <dt>Cliente desde</dt>
    <dd><?= date("d/m/Y", strtotime($cli->fecha_alta)) ?></dd>
</dl>

<!-- RESUMEN -->
<div class="tarjetas">
    <div class="tarjeta">
        <span class="tarjeta-numero"><?= count($tpresupuestos) ?></span>
        <span class="tarjeta-texto">presupuestos pendientes o rechazados</span>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <span class="tarjeta-numero"><?= count($tpedidos) ?></span>
        <span class="tarjeta-texto">pedidos (presupuestos aceptados)</span>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <span class="tarjeta-numero"><?= number_format($totalAceptado, 2, ',', '.') ?> €</span>
        <span class="tarjeta-texto">importe total aceptado</span>
    </div>
</div>

<!-- PEDIDOS: presupuestos aceptados -->
<h3>✅ Pedidos (presupuestos aceptados)</h3>
<?php if (count($tpedidos) == 0): ?>
    <div class="vacio"><p>Este cliente todavía no ha aceptado ningún presupuesto.</p></div>
<?php else: ?>
    <table>
        <tr>
            <th>Número</th>
            <th>Fecha</th>
            <th>Estado</th>
            <th class="numero">Total</th>
        </tr>
        <?php foreach ($tpedidos as $pre): ?>
            <tr>
                <td><a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="codigo enlace-fuerte"><?= htmlspecialchars($pre->numero) ?></a></td>
                <td><?= date("d/m/Y", strtotime($pre->fecha)) ?></td>
                <td><span class="estado estado-<?= $pre->estado ?>"><?= ucfirst($pre->estado) ?></span></td>
                <td class="numero"><strong><?= number_format($pre->total, 2, ',', '.') ?> €</strong></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<!-- PRESUPUESTOS: el resto -->
<h3>📄 Presupuestos</h3>
<?php if (count($tpresupuestos) == 0): ?>
    <div class="vacio"><p>No hay presupuestos pendientes para este cliente.</p></div>
<?php else: ?>
    <table>
        <tr>
            <th>Número</th>
            <th>Fecha</th>
            <th>Válido hasta</th>
            <th>Estado</th>
            <th class="numero">Total</th>
        </tr>
        <?php foreach ($tpresupuestos as $pre): ?>
            <tr>
                <td><a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="codigo enlace-fuerte"><?= htmlspecialchars($pre->numero) ?></a></td>
                <td><?= date("d/m/Y", strtotime($pre->fecha)) ?></td>
                <td><?= date("d/m/Y", strtotime($pre->fecha . " +" . $pre->validez_dias . " days")) ?></td>
                <td><span class="estado estado-<?= $pre->estado ?>"><?= ucfirst($pre->estado) ?></span></td>
                <td class="numero"><strong><?= number_format($pre->total, 2, ',', '.') ?> €</strong></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
