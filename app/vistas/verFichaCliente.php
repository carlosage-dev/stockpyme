<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga"><a href="clientes.php">Clientes</a> &nbsp;/&nbsp; Ficha</p>
        <h1>
            <?= htmlspecialchars($cli->nombre) ?>
            <?php if ($cli->esParticular()): ?>
                <span class="etiqueta-particular"><?= icono("persona", 14) ?> Particular</span>
            <?php else: ?>
                <span class="etiqueta-empresa"><?= icono("empresa", 14) ?> Empresa</span>
            <?php endif; ?>
        </h1>
        <p class="subtitulo">Cliente desde el <?= date("d/m/Y", strtotime($cli->fecha_alta)) ?></p>
    </div>
    <div class="botones-titulo">
        <a href="editarCliente.php?id=<?= $cli->id_cliente ?>" class="boton boton-claro"><?= icono("editar", 16) ?> Editar</a>
        <a href="borrarCliente.php?id=<?= $cli->id_cliente ?>" class="boton boton-borrar"><?= icono("borrar", 16) ?> Borrar</a>
        <a href="nuevoPedido.php?cliente=<?= $cli->id_cliente ?>" class="boton boton-claro"><?= icono("carrito", 16) ?> Nuevo pedido</a>
        <a href="nuevoPresupuesto.php?cliente=<?= $cli->id_cliente ?>" class="boton"><?= icono("mas") ?> Nuevo presupuesto</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<!-- RESUMEN -->
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("documento", 17) ?></span> Presupuestos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= count($tpresupuestos) ?></span>
            <span class="tarjeta-texto"><?= $presupuestosAbiertos ?> esperando respuesta</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("carrito", 17) ?></span> Pedidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= count($tpedidos) ?></span>
            <span class="tarjeta-texto">pedidos de este cliente</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("euro", 17) ?></span> Importe en pedidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= euros($totalPedidos) ?></span>
            <span class="tarjeta-texto">suma de todos sus pedidos</span>
        </div>
    </div>
</div>

<!-- DATOS DEL CLIENTE -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("persona", 19) ?> Datos del cliente</h2>
    </div>
    <div class="panel-cuerpo">
        <dl class="datos-ficha">
            <dt>NIF / CIF</dt>
            <dd><?= $cli->nif != null ? '<span class="codigo">' . htmlspecialchars($cli->nif) . '</span>' : '<small>Sin NIF</small>' ?></dd>
            <dt>Email</dt>
            <dd><?= $cli->email != null ? htmlspecialchars($cli->email) : '<small>-</small>' ?></dd>
            <dt>Teléfono</dt>
            <dd><?= $cli->telefono != null ? htmlspecialchars($cli->telefono) : '<small>-</small>' ?></dd>
            <dt>Dirección</dt>
            <dd><?= $cli->direccion != null ? htmlspecialchars($cli->direccion) : '<small>-</small>' ?></dd>
            <dt>Cliente desde</dt>
            <dd><?= date("d/m/Y", strtotime($cli->fecha_alta)) ?></dd>
        </dl>
    </div>
</section>

<!-- PEDIDOS -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("carrito", 19) ?> Pedidos</h2>
        <span class="contador-panel"><?= count($tpedidos) ?></span>
    </div>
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
                    <td><a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="codigo"><?= htmlspecialchars($ped->numero) ?></a></td>
                    <td class="texto-gris"><?= date("d/m/Y", strtotime($ped->fecha)) ?></td>
                    <td>
                        <?php if ($ped->vieneDePresupuesto()): ?>
                            <a href="verPresupuesto.php?id=<?= $ped->id_presupuesto ?>" class="codigo"><?= htmlspecialchars($ped->numero_presupuesto) ?></a>
                        <?php else: ?>
                            <span class="etiqueta-libre">Directo</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="estado estado-<?= $ped->estado ?>"><?= $ped->textoEstado() ?></span></td>
                    <td class="numero"><b><?= euros($ped->total) ?></b></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>

<!-- FACTURAS -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("factura", 19) ?> Facturas</h2>
        <span class="contador-panel"><?= count($tfacturas) ?></span>
        <?php if ($pendienteCobro > 0): ?>
            <div class="panel-cabecera-extra">
                <span class="texto-fuerte">Pendiente de cobro: <?= euros($pendienteCobro) ?></span>
            </div>
        <?php endif; ?>
    </div>
    <?php if (count($tfacturas) == 0): ?>
        <div class="vacio"><p>Este cliente todavía no tiene facturas.</p></div>
    <?php else: ?>
        <table>
            <tr>
                <th>Número</th>
                <th>Fecha</th>
                <th>Pedido</th>
                <th>Vencimiento</th>
                <th>Estado</th>
                <th class="numero">Total</th>
            </tr>
            <?php foreach ($tfacturas as $fac): ?>
                <tr>
                    <td><a href="verFactura.php?id=<?= $fac->id_factura ?>" class="codigo"><?= htmlspecialchars($fac->numero) ?></a></td>
                    <td class="texto-gris"><?= date("d/m/Y", strtotime($fac->fecha)) ?></td>
                    <td><a href="verPedido.php?id=<?= $fac->id_pedido_cliente ?>" class="codigo"><?= htmlspecialchars($fac->numero_pedido) ?></a></td>
                    <td class="texto-gris"><?= date("d/m/Y", strtotime($fac->vencimiento)) ?></td>
                    <td><span class="estado estado-<?= $fac->estadoVisible() ?>"><?= $fac->textoEstado() ?></span></td>
                    <td class="numero"><b><?= euros($fac->total) ?></b></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>

<!-- PRESUPUESTOS -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("documento", 19) ?> Presupuestos</h2>
        <span class="contador-panel"><?= count($tpresupuestos) ?></span>
    </div>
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
                    <td><a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="codigo"><?= htmlspecialchars($pre->numero) ?></a></td>
                    <td class="texto-gris"><?= date("d/m/Y", strtotime($pre->fecha)) ?></td>
                    <td class="texto-gris">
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
                        <?php else: ?>
                            <span class="sin-dato">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="numero"><b><?= euros($pre->total) ?></b></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>

<?php include __DIR__ . "/pie.php"; ?>
