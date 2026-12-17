<?php include __DIR__ . "/cabecera.php"; ?>

<?php
// Nombre del mes actual para la tarjeta "Facturado en diciembre"
$meses = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"];
$mesActual = $meses[(int) date("n") - 1];
?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; Facturas</p>
        <h1>Facturas</h1>
        <p class="subtitulo">Se crean desde un pedido servido. Aquí ves lo que te deben, lo que ya ha vencido y lo cobrado.</p>
    </div>
    <div class="botones-titulo">
        <a href="pedidos.php?estado=servido" class="boton boton-claro"><?= icono("carrito") ?> Pedidos servidos</a>
    </div>
</div>

<!-- RESUMEN (de todas las facturas, sin filtros) -->
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><?= icono("calendario", 17) ?></span> Pendiente de cobro</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= euros($resumen['pendiente']) ?></span>
            <span class="tarjeta-texto">facturas sin cobrar (con las vencidas)</span>
        </div>
    </div>
    <div class="tarjeta <?= $resumen['num_vencidas'] > 0 ? 'tarjeta-salida' : '' ?>">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("alerta", 17) ?></span> Vencido</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= euros($resumen['vencido']) ?></span>
            <span class="tarjeta-texto"><?= $resumen['num_vencidas'] == 1 ? "1 factura ha pasado" : $resumen['num_vencidas'] . " facturas han pasado" ?> su fecha</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("euro", 17) ?></span> Facturado en <?= $mesActual ?></div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= euros($resumen['mes']) ?></span>
            <span class="tarjeta-texto"><?= $resumen['num_mes'] == 1 ? "1 factura" : $resumen['num_mes'] . " facturas" ?> este mes</span>
        </div>
    </div>
</div>

<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("factura", 19) ?> Listado de facturas</h2>
        <span class="contador-panel"><?= count($tfacturas) ?></span>

        <!-- BUSCADOR (GET: solo consulta). Se busca al pulsar Enter -->
        <div class="panel-cabecera-extra">
            <form method="get" class="buscador">
                <?php if ($estado != ""): ?>
                    <input type="hidden" name="estado" value="<?= htmlspecialchars($estado) ?>">
                <?php endif; ?>
                <div class="campo-busqueda">
                    <?= icono("buscar") ?>
                    <input type="search" name="buscar" placeholder="Número, cliente, NIF o pedido"
                           value="<?= htmlspecialchars($buscar) ?>" aria-label="Buscar facturas">
                </div>
            </form>
        </div>
    </div>

    <!-- SECCIONES POR ESTADO -->
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por estado">
            <a href="<?= htmlspecialchars(urlConFiltros("facturas.php", $filtros, ["estado" => ""])) ?>"
               class="<?= $estado == "" ? 'activa' : '' ?>">
                Todas <span class="contador"><?= $totalFacturas ?></span>
            </a>
            <?php foreach (["pendiente" => "Pendientes", "vencida" => "Vencidas", "cobrada" => "Cobradas"] as $valor => $texto): ?>
                <a href="<?= htmlspecialchars(urlConFiltros("facturas.php", $filtros, ["estado" => $valor])) ?>"
                   class="<?= $estado == $valor ? 'activa' : '' ?>">
                    <?= $texto ?> <span class="contador"><?= $totalesEstado[$valor] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if ($buscar != ""): ?>
            <a href="<?= htmlspecialchars(urlConFiltros("facturas.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">Quitar búsqueda</a>
        <?php endif; ?>
    </div>

    <?php if (count($tfacturas) == 0): ?>
        <div class="vacio">
            <?php if ($totalFacturas == 0 && $buscar == ""): ?>
                <p>Todavía no hay facturas.</p>
                Abre un pedido servido y pulsa "Crear factura".
            <?php else: ?>
                <p>No hay facturas que coincidan.</p>
                <a href="facturas.php">Ver todas</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) -->
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-facturas">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Vencimiento</th>
                    <th>Estado</th>
                    <th class="numero">Total</th>
                    <th class="numero">Acciones</th>
                </tr>
                <?php foreach ($tfacturas as $fac): ?>
                    <tr>
                        <!-- Número de la factura y, debajo, el pedido del que sale -->
                        <td>
                            <span class="dos-lineas">
                                <a href="verFactura.php?id=<?= $fac->id_factura ?>" class="codigo"><?= resaltar($fac->numero, $buscar) ?></a>
                                <a href="verPedido.php?id=<?= $fac->id_pedido_cliente ?>" class="pedido-de-factura" title="Pedido del que sale"><?= resaltar($fac->numero_pedido, $buscar) ?></a>
                            </span>
                        </td>
                        <td class="texto-gris"><?= date("d/m/Y", strtotime($fac->fecha)) ?></td>
                        <td>
                            <span class="dos-lineas">
                                <?php if ($fac->id_cliente != null): ?>
                                    <a href="fichaCliente.php?id=<?= $fac->id_cliente ?>" class="enlace-fuerte enlace-texto"><?= resaltar($fac->cliente_nombre, $buscar) ?></a>
                                <?php else: ?>
                                    <span class="texto-fuerte"><?= resaltar($fac->cliente_nombre, $buscar) ?></span>
                                <?php endif; ?>
                                <small class="texto-gris"><?= resaltar($fac->cliente_nif, $buscar) ?></small>
                            </span>
                        </td>
                        <td>
                            <span class="dos-lineas">
                                <span><?= date("d/m/Y", strtotime($fac->vencimiento)) ?></span>
                                <?php if ($fac->estaVencida()): ?>
                                    <small class="texto-rojo">hace <?= $fac->diasVencida() == 1 ? "1 día" : $fac->diasVencida() . " días" ?></small>
                                <?php elseif ($fac->estaCobrada()): ?>
                                    <small class="texto-gris">cobrada el <?= date("d/m/Y", strtotime($fac->fecha_cobro)) ?></small>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td><span class="estado estado-<?= $fac->estadoVisible() ?>"><?= $fac->textoEstado() ?></span></td>
                        <td class="numero"><b><?= euros($fac->total) ?></b></td>
                        <td>
                            <div class="acciones">
                                <a href="pdfDocumento.php?tipo=factura&id=<?= $fac->id_factura ?>" target="_blank"
                                   class="boton boton-claro boton-pequeno"><?= icono("descargar", 15) ?> PDF</a>
                                <a href="verFactura.php?id=<?= $fac->id_factura ?>" class="boton-icono"
                                   title="Ver" aria-label="Ver <?= htmlspecialchars($fac->numero) ?>"><?= icono("ver", 16) ?></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>

    <div class="panel-pie">
        <span>
            Mostrando <b><?= count($tfacturas) ?></b> facturas
            <?php if ($buscar != ""): ?>
                que contienen "<b><?= htmlspecialchars($buscar) ?></b>"
            <?php endif; ?>
        </span>
    </div>
</section>

<?php include __DIR__ . "/pie.php"; ?>
