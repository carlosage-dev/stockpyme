<?php include __DIR__ . "/cabecera.php"; ?>

<?php
// Para las tarjetas de resumen: importe de los pedidos que se están viendo
// y de los que siguen esperando mercancía (enviados o recibidos en parte)
$importeLista = 0;
$importeEsperando = 0;
foreach ($tpedidos as $ped) {
    $importeLista += $ped->total;
    if ($ped->esperandoMercancia()) {
        $importeEsperando += $ped->total;
    }
}
?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; Pedidos a proveedor</p>
        <h1>Pedidos a proveedor</h1>
        <p class="subtitulo">Lo que pides a tus proveedores para reponer el almacén. Se numeran PC-0001/año (pedido de compra).</p>
    </div>
    <div class="botones-titulo">
        <a href="nuevoPedidoProveedor.php" class="boton"><?= icono("mas") ?> Nuevo pedido</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<?php if ($hayBorrador): ?>
    <div class="aviso-borrador">
        <?= icono("editar") ?> Tienes un pedido a proveedor nuevo a medias sin guardar.
        <a href="nuevoPedidoProveedor.php" class="boton boton-claro">Continuar con él</a>
    </div>
<?php endif; ?>

<!-- RESUMEN -->
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("editar", 17) ?></span> Sin enviar</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $totalesEstado['borrador'] ?></span>
            <span class="tarjeta-texto">borradores guardados</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><?= icono("camion", 17) ?></span> Esperando mercancía</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $totalesEstado['enviado'] + $totalesEstado['parcial'] ?></span>
            <span class="tarjeta-texto"><?= euros($importeEsperando) ?> pendientes de llegar</span>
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
        <h2><?= icono("lista", 19) ?> Listado de pedidos</h2>
        <span class="contador-panel"><?= count($tpedidos) ?></span>

        <!-- BUSCADOR (GET: solo consulta). Se busca al pulsar Enter -->
        <div class="panel-cabecera-extra">
            <form method="get" class="buscador">
                <?php if ($estado != ""): ?>
                    <input type="hidden" name="estado" value="<?= htmlspecialchars($estado) ?>">
                <?php endif; ?>
                <div class="campo-busqueda">
                    <?= icono("buscar") ?>
                    <input type="search" name="buscar" placeholder="Buscar por número, proveedor o CIF"
                           value="<?= htmlspecialchars($buscar) ?>" aria-label="Buscar pedidos a proveedor">
                </div>
            </form>
        </div>
    </div>

    <!-- SECCIONES POR ESTADO -->
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por estado">
            <a href="<?= htmlspecialchars(urlConFiltros("pedidosProveedor.php", $filtros, ["estado" => ""])) ?>"
               class="<?= $estado == "" ? 'activa' : '' ?>">
                Todos <span class="contador"><?= $totalPedidos ?></span>
            </a>
            <?php foreach (["borrador" => "Borradores", "enviado" => "Enviados", "parcial" => "Recibidos en parte",
                            "recibido" => "Recibidos", "cerrado" => "Cerrados", "cancelado" => "Cancelados"] as $valor => $texto): ?>
                <a href="<?= htmlspecialchars(urlConFiltros("pedidosProveedor.php", $filtros, ["estado" => $valor])) ?>"
                   class="<?= $estado == $valor ? 'activa' : '' ?>">
                    <?= $texto ?> <span class="contador"><?= $totalesEstado[$valor] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if ($buscar != ""): ?>
            <a href="<?= htmlspecialchars(urlConFiltros("pedidosProveedor.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">Quitar búsqueda</a>
        <?php endif; ?>
    </div>

    <?php if (count($tpedidos) == 0): ?>
        <div class="vacio">
            <p>No hay pedidos a proveedor que coincidan.</p>
            <a href="pedidosProveedor.php">Ver todos</a>
        </div>
    <?php else: ?>
        <!-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) -->
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-pedidos-proveedor">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Proveedor</th>
                    <th>Estado</th>
                    <th class="numero">Total</th>
                    <th class="numero">Acciones</th>
                </tr>
                <?php foreach ($tpedidos as $ped): ?>
                    <tr>
                        <td><a href="verPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="codigo"><?= resaltar($ped->numero, $buscar) ?></a></td>
                        <td class="texto-gris"><?= date("d/m/Y", strtotime($ped->fecha)) ?></td>
                        <td>
                            <span class="dos-lineas">
                                <a href="fichaProveedor.php?id=<?= $ped->id_proveedor ?>" class="enlace-fuerte enlace-texto"><?= resaltar($ped->proveedor_nombre, $buscar) ?></a>
                                <small class="texto-gris"><?= resaltar($ped->proveedor_cif, $buscar) ?></small>
                            </span>
                        </td>
                        <td><span class="estado estado-<?= $ped->estado ?>"><?= $ped->textoEstado() ?></span></td>
                        <td class="numero"><b><?= euros($ped->total) ?></b></td>
                        <td>
                            <div class="acciones">
                                <a href="pdfDocumento.php?tipo=compra&id=<?= $ped->id_pedido_proveedor ?>" target="_blank"
                                   class="boton boton-claro boton-pequeno"><?= icono("descargar", 15) ?> PDF</a>
                                <a href="verPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="boton-icono"
                                   title="Ver" aria-label="Ver <?= htmlspecialchars($ped->numero) ?>"><?= icono("ver", 16) ?></a>
                                <?php if ($ped->esBorrador()): ?>
                                    <a href="editarPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>&cargar=1" class="boton-icono"
                                       title="Editar" aria-label="Editar <?= htmlspecialchars($ped->numero) ?>"><?= icono("editar", 16) ?></a>
                                <?php endif; ?>
                                <?php if ($ped->esperandoMercancia()): ?>
                                    <a href="recibirPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="boton-icono"
                                       title="Registrar recepción" aria-label="Registrar recepción de <?= htmlspecialchars($ped->numero) ?>"><?= icono("recibir", 16) ?></a>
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
