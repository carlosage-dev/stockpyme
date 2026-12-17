<?php include __DIR__ . "/cabecera.php"; ?>

<?php
// Suma de los presupuestos que se están viendo (para la tarjeta de resumen)
$importeLista = 0;
foreach ($tpresupuestos as $pre) {
    $importeLista += $pre->total;
}
?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; Presupuestos</p>
        <h1>Presupuestos</h1>
        <p class="subtitulo">Crea, envía y convierte presupuestos en pedidos.</p>
    </div>
    <div class="botones-titulo">
        <a href="nuevoPresupuesto.php" class="boton"><?= icono("mas") ?> Nuevo presupuesto</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<?php if ($hayBorrador): ?>
    <div class="aviso-borrador">
        <?= icono("editar") ?> Tienes un presupuesto nuevo a medias sin guardar.
        <a href="nuevoPresupuesto.php" class="boton boton-claro">Continuar con él</a>
    </div>
<?php endif; ?>

<!-- RESUMEN -->
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><?= icono("enviar", 17) ?></span> Pendientes de respuesta</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $totalesEstado['enviado'] ?></span>
            <span class="tarjeta-texto">enviados al cliente</span>
        </div>
    </div>
    <div class="tarjeta tarjeta-entrada">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("check", 17) ?></span> Aceptados</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $totalesEstado['aceptado'] ?></span>
            <span class="tarjeta-texto">se pueden pasar a pedido</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("euro", 17) ?></span> Importe presupuestado</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= euros($importeLista) ?></span>
            <span class="tarjeta-texto">suma de los <?= count($tpresupuestos) ?> presupuestos de la lista</span>
        </div>
    </div>
</div>

<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("documento", 19) ?> Listado de presupuestos</h2>
        <span class="contador-panel"><?= count($tpresupuestos) ?></span>

        <!-- BUSCADOR (GET: solo consulta). Se busca al pulsar Enter -->
        <div class="panel-cabecera-extra">
            <form method="get" class="buscador">
                <?php if ($estado != ""): ?>
                    <input type="hidden" name="estado" value="<?= htmlspecialchars($estado) ?>">
                <?php endif; ?>
                <div class="campo-busqueda">
                    <?= icono("buscar") ?>
                    <input type="search" name="buscar" placeholder="Buscar por número, cliente o NIF"
                           value="<?= htmlspecialchars($buscar) ?>" aria-label="Buscar presupuestos">
                </div>
            </form>
        </div>
    </div>

    <!-- SECCIONES POR ESTADO -->
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por estado">
            <a href="<?= htmlspecialchars(urlConFiltros("presupuestos.php", $filtros, ["estado" => ""])) ?>"
               class="<?= $estado == "" ? 'activa' : '' ?>">
                Todos <span class="contador"><?= $totalPresupuestos ?></span>
            </a>
            <?php foreach (["borrador" => "Borrador", "enviado" => "Enviados", "aceptado" => "Aceptados", "rechazado" => "Rechazados"] as $valor => $texto): ?>
                <a href="<?= htmlspecialchars(urlConFiltros("presupuestos.php", $filtros, ["estado" => $valor])) ?>"
                   class="<?= $estado == $valor ? 'activa' : '' ?>">
                    <?= $texto ?> <span class="contador"><?= $totalesEstado[$valor] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if ($buscar != ""): ?>
            <a href="<?= htmlspecialchars(urlConFiltros("presupuestos.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">Quitar búsqueda</a>
        <?php endif; ?>
    </div>

    <?php if (count($tpresupuestos) == 0): ?>
        <div class="vacio">
            <p>No hay presupuestos que coincidan.</p>
            <a href="presupuestos.php">Ver todos</a>
        </div>
    <?php else: ?>
        <!-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) -->
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-presupuestos">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Válido hasta</th>
                    <th>Cliente</th>
                    <th>Estado</th>
                    <th>Pedido</th>
                    <th class="numero">Total</th>
                    <th class="numero">Acciones</th>
                </tr>
                <?php foreach ($tpresupuestos as $pre): ?>
                    <tr>
                        <td><a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="codigo"><?= resaltar($pre->numero, $buscar) ?></a></td>
                        <td class="texto-gris"><?= date("d/m/Y", strtotime($pre->fecha)) ?></td>
                        <td class="texto-gris">
                            <span class="dos-lineas">
                                <?= date("d/m/Y", strtotime($pre->fechaValidez())) ?>
                                <?php if ($pre->haCaducado()): ?>
                                    <span class="aviso">Caducado</span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td>
                            <span class="dos-lineas">
                                <?php if ($pre->id_cliente != null): ?>
                                    <a href="fichaCliente.php?id=<?= $pre->id_cliente ?>" class="enlace-fuerte enlace-texto"><?= resaltar($pre->cliente_nombre, $buscar) ?></a>
                                <?php else: ?>
                                    <span class="texto-fuerte"><?= resaltar($pre->cliente_nombre, $buscar) ?></span>
                                    <span class="etiqueta-libre">No registrado</span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td><span class="estado estado-<?= $pre->estado ?>"><?= ucfirst($pre->estado) ?></span></td>
                        <td>
                            <?php if ($pre->tienePedido()): ?>
                                <a href="verPedido.php?id=<?= $pre->id_pedido_cliente ?>" class="codigo"><?= htmlspecialchars($pre->numero_pedido) ?></a>
                            <?php else: ?>
                                <span class="sin-dato">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="numero"><b><?= euros($pre->total) ?></b></td>
                        <td>
                            <div class="acciones">
                                <a href="pdfDocumento.php?tipo=presupuesto&id=<?= $pre->id_presupuesto ?>" target="_blank"
                                   class="boton boton-claro boton-pequeno"><?= icono("descargar", 15) ?> PDF</a>
                                <a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="boton-icono"
                                   title="Ver" aria-label="Ver <?= htmlspecialchars($pre->numero) ?>"><?= icono("ver", 16) ?></a>
                                <?php if (!$pre->estaCerrado()): ?>
                                    <a href="editarPresupuesto.php?id=<?= $pre->id_presupuesto ?>&cargar=1" class="boton-icono"
                                       title="Editar" aria-label="Editar <?= htmlspecialchars($pre->numero) ?>"><?= icono("editar", 16) ?></a>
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
            Mostrando <b><?= count($tpresupuestos) ?></b> presupuestos
            <?php if ($buscar != ""): ?>
                que contienen "<b><?= htmlspecialchars($buscar) ?></b>"
            <?php endif; ?>
        </span>
    </div>
</section>

<?php include __DIR__ . "/pie.php"; ?>
