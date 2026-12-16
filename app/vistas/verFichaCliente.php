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
        <a href="nuevoPedido.php?cliente=<?= $cli->id_cliente ?>" class="boton">+ Nuevo pedido</a>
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
        <span class="tarjeta-texto">presupuestos (<?= $presupuestosAbiertos ?> esperando respuesta)</span>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <span class="tarjeta-numero"><?= count($tpedidos) ?></span>
        <span class="tarjeta-texto">pedidos</span>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <span class="tarjeta-numero"><?= euros($totalPedidos) ?></span>
        <span class="tarjeta-texto">importe total en pedidos</span>
    </div>
</div>

<!-- PEDIDOS -->
<h3>📦 Pedidos</h3>
<?php if (count($tpedidos) == 0): ?>
    <div class="vacio"><p>Este cliente todavía no tiene pedidos.</p></div>
<?php else: ?>
    <table>
        <tr>
            <th>Número</th>
            <th>Fecha</th>
            <th>Origen</th>
            <th>Estado</th>
            <th class="numero">Total</th>
        </tr>
        <?php foreach ($tpedidos as $ped): ?>
            <tr>
                <td><a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="codigo enlace-fuerte"><?= htmlspecialchars($ped->numero) ?></a></td>
                <td><?= date("d/m/Y", strtotime($ped->fecha)) ?></td>
                <td>
                    <?php if ($ped->vieneDePresupuesto()): ?>
                        <a href="verPresupuesto.php?id=<?= $ped->id_presupuesto ?>" class="codigo"><?= htmlspecialchars($ped->numero_presupuesto) ?></a>
                    <?php else: ?>
                        <span class="etiqueta-libre">Directo</span>
                    <?php endif; ?>
                </td>
                <td><span class="estado estado-<?= $ped->estado ?>"><?= ucfirst($ped->estado) ?></span></td>
                <td class="numero"><strong><?= euros($ped->total) ?></strong></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<!-- PRESUPUESTOS -->
<h3>📄 Presupuestos</h3>
<?php if (count($tpresupuestos) == 0): ?>
    <div class="vacio"><p>Este cliente todavía no tiene presupuestos.</p></div>
<?php else: ?>
    <table>
        <tr>
            <th>Número</th>
            <th>Fecha</th>
            <th>Válido hasta</th>
            <th>Estado</th>
            <th>Pedido</th>
            <th class="numero">Total</th>
        </tr>
        <?php foreach ($tpresupuestos as $pre): ?>
            <tr>
                <td><a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="codigo enlace-fuerte"><?= htmlspecialchars($pre->numero) ?></a></td>
                <td><?= date("d/m/Y", strtotime($pre->fecha)) ?></td>
                <td>
                    <?= date("d/m/Y", strtotime($pre->fechaValidez())) ?>
                    <?php if ($pre->haCaducado()): ?>
                        <span class="aviso">Caducado</span>
                    <?php endif; ?>
                </td>
                <td><span class="estado estado-<?= $pre->estado ?>"><?= ucfirst($pre->estado) ?></span></td>
                <td>
                    <?php if ($pre->tienePedido()): ?>
                        <a href="verPedido.php?id=<?= $pre->id_pedido_cliente ?>" class="codigo"><?= htmlspecialchars($pre->numero_pedido) ?></a>
                    <?php elseif ($pre->estado == "aceptado"): ?>
                        <small>Sin enviar</small>
                    <?php endif; ?>
                </td>
                <td class="numero"><strong><?= euros($pre->total) ?></strong></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
