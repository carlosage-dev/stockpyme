<?php include __DIR__ . "/cabecera.php"; ?>

<?php
// Suma de los pedidos que se están viendo (para la tarjeta de resumen)
$importeLista = 0;
foreach ($tpedidos as $ped) {
    $importeLista += $ped->total;
}
?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; Pedidos</p>
        <h1>Pedidos de clientes</h1>
        <p class="subtitulo">Pedidos que vienen de un presupuesto aceptado o que se hacen directamente.</p>
    </div>
    <div class="botones-titulo">
        <a href="nuevoPedido.php" class="boton"><?= icono("mas") ?> Nuevo pedido</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<?php if ($hayBorrador): ?>
    <div class="aviso-borrador">
        <?= icono("editar") ?> Tienes un pedido nuevo a medias sin guardar.
        <a href="nuevoPedido.php" class="boton boton-claro">Continuar con él</a>
    </div>
<?php endif; ?>

<!-- RESUMEN -->
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><?= icono("carrito", 17) ?></span> Pendientes de servir</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $totalesEstado['pendiente'] + $totalesEstado['parcial'] ?></span>
            <span class="tarjeta-texto"><?= $totalesEstado['parcial'] ?> <?= $totalesEstado['parcial'] == 1 ? "servido" : "servidos" ?> solo en parte</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("check", 17) ?></span> Servidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $totalesEstado['servido'] ?></span>
            <span class="tarjeta-texto">entregados completos</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("euro", 17) ?></span> Importe en pedidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= euros($importeLista) ?></span>
            <span class="tarjeta-texto">suma de los <?= count($tpedidos) ?> pedidos de la lista</span>
        </div>
    </div>
</div>

<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("carrito", 19) ?> Listado de pedidos</h2>
        <span class="contador-panel"><?= count($tpedidos) ?></span>

        <!-- BUSCADOR (GET: solo consulta). Se busca al pulsar Enter -->
        <div class="panel-cabecera-extra">
            <form method="get" class="buscador">
                <?php if ($estado != ""): ?>
                    <input type="hidden" name="estado" value="<?= htmlspecialchars($estado) ?>">
                <?php endif; ?>
                <div class="campo-busqueda">
                    <?= icono("buscar") ?>
                    <input type="search" name="buscar" placeholder="Buscar por número, cliente o NIF"
                           value="<?= htmlspecialchars($buscar) ?>" aria-label="Buscar pedidos">
                </div>
            </form>
        </div>
    </div>

    <!-- SECCIONES POR ESTADO -->
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por estado">
            <a href="<?= htmlspecialchars(urlConFiltros("pedidos.php", $filtros, ["estado" => ""])) ?>"
               class="<?= $estado == "" ? 'activa' : '' ?>">
                Todos <span class="contador"><?= $totalPedidos ?></span>
            </a>
            <?php foreach (["pendiente" => "Pendientes", "parcial" => "Servidos en parte", "servido" => "Servidos", "cancelado" => "Cancelados"] as $valor => $texto): ?>
                <a href="<?= htmlspecialchars(urlConFiltros("pedidos.php", $filtros, ["estado" => $valor])) ?>"
                   class="<?= $estado == $valor ? 'activa' : '' ?>">
                    <?= $texto ?> <span class="contador"><?= $totalesEstado[$valor] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if ($buscar != ""): ?>
            <a href="<?= htmlspecialchars(urlConFiltros("pedidos.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">Quitar búsqueda</a>
        <?php endif; ?>
    </div>

    <?php if (count($tpedidos) == 0): ?>
        <div class="vacio">
            <p>No hay pedidos que coincidan.</p>
            <a href="pedidos.php">Ver todos</a>
        </div>
    <?php else: ?>
        <!-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) -->
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-pedidos">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Origen</th>
                    <th>Estado</th>
                    <th class="numero">Total</th>
                    <th class="numero">Acciones</th>
                </tr>
                <?php foreach ($tpedidos as $ped): ?>
                    <tr>
                        <td><a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="codigo"><?= resaltar($ped->numero, $buscar) ?></a></td>
                        <td class="texto-gris"><?= date("d/m/Y", strtotime($ped->fecha)) ?></td>
                        <td>
                            <span class="dos-lineas">
                                <?php if ($ped->id_cliente != null): ?>
                                    <a href="fichaCliente.php?id=<?= $ped->id_cliente ?>" class="enlace-fuerte enlace-texto"><?= resaltar($ped->cliente_nombre, $buscar) ?></a>
                                <?php else: ?>
                                    <span class="texto-fuerte"><?= resaltar($ped->cliente_nombre, $buscar) ?></span>
                                    <span class="etiqueta-libre">No registrado</span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($ped->vieneDePresupuesto()): ?>
                                <a href="verPresupuesto.php?id=<?= $ped->id_presupuesto ?>" class="codigo"><?= resaltar($ped->numero_presupuesto, $buscar) ?></a>
                            <?php else: ?>
                                <span class="etiqueta-libre">Directo</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="estado estado-<?= $ped->estado ?>"><?= $ped->textoEstado() ?></span></td>
                        <td class="numero"><b><?= euros($ped->total) ?></b></td>
                        <td>
                            <div class="acciones">
                                <a href="pdfDocumento.php?tipo=pedido&id=<?= $ped->id_pedido_cliente ?>" target="_blank"
                                   class="boton boton-claro boton-pequeno"><?= icono("descargar", 15) ?> PDF</a>
                                <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton-icono"
                                   title="Ver" aria-label="Ver <?= htmlspecialchars($ped->numero) ?>"><?= icono("ver", 16) ?></a>
                                <?php if ($ped->estaPendiente()): ?>
                                    <a href="editarPedido.php?id=<?= $ped->id_pedido_cliente ?>&cargar=1" class="boton-icono"
                                       title="Editar" aria-label="Editar <?= htmlspecialchars($ped->numero) ?>"><?= icono("editar", 16) ?></a>
                                <?php endif; ?>
                                <?php if ($ped->puedeServirse()): ?>
                                    <a href="servirPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton-icono"
                                       title="Servir" aria-label="Servir <?= htmlspecialchars($ped->numero) ?>"><?= icono("enviar", 16) ?></a>
                                <?php endif; ?>
                                <?php if ($ped->puedeFacturarse()): ?>
                                    <a href="crearFactura.php?id=<?= $ped->id_pedido_cliente ?>" class="boton-icono"
                                       title="Crear factura" aria-label="Crear la factura de <?= htmlspecialchars($ped->numero) ?>"><?= icono("factura", 16) ?></a>
                                <?php elseif ($ped->id_factura != null): ?>
                                    <a href="verFactura.php?id=<?= $ped->id_factura ?>" class="boton-icono boton-icono-hecho"
                                       title="Ver factura <?= htmlspecialchars($ped->numero_factura) ?>" aria-label="Ver la factura <?= htmlspecialchars($ped->numero_factura) ?>"><?= icono("factura", 16) ?></a>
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
            Mostrando <b><?= count($tpedidos) ?></b> pedidos
            <?php if ($buscar != ""): ?>
                que contienen "<b><?= htmlspecialchars($buscar) ?></b>"
            <?php endif; ?>
        </span>
    </div>
</section>

<?php include __DIR__ . "/pie.php"; ?>
