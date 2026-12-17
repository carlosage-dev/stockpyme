<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; Clientes</p>
        <h1>Clientes</h1>
        <p class="subtitulo">Empresas y particulares a los que haces presupuestos y pedidos.</p>
    </div>
    <div class="botones-titulo">
        <a href="nuevoCliente.php" class="boton"><?= icono("mas") ?> Nuevo cliente</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("clientes", 19) ?> Listado de clientes</h2>
        <span class="contador-panel"><?= count($tclientes) ?></span>

        <!-- BUSCADOR (GET: solo consulta, no cambia nada). Se busca al pulsar Enter -->
        <div class="panel-cabecera-extra">
            <form method="get" class="buscador">
                <?php if ($tipo != ""): ?>
                    <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">
                <?php endif; ?>
                <div class="campo-busqueda">
                    <?= icono("buscar") ?>
                    <input type="search" name="buscar" placeholder="Nombre, NIF, email o teléfono"
                           value="<?= htmlspecialchars($buscar) ?>" aria-label="Buscar clientes">
                </div>
            </form>
        </div>
    </div>

    <!-- SECCIONES POR TIPO DE CLIENTE -->
    <div class="panel-barra">
        <nav class="pestanas" aria-label="Filtrar por tipo">
            <a href="<?= htmlspecialchars(urlConFiltros("clientes.php", $filtros, ["tipo" => ""])) ?>"
               class="<?= $tipo == "" ? 'activa' : '' ?>">
                Todos <span class="contador"><?= $totalClientes ?></span>
            </a>
            <a href="<?= htmlspecialchars(urlConFiltros("clientes.php", $filtros, ["tipo" => "empresa"])) ?>"
               class="<?= $tipo == "empresa" ? 'activa' : '' ?>">
                <?= icono("empresa", 16) ?> Empresas <span class="contador"><?= $totalesTipo['empresa'] ?></span>
            </a>
            <a href="<?= htmlspecialchars(urlConFiltros("clientes.php", $filtros, ["tipo" => "particular"])) ?>"
               class="<?= $tipo == "particular" ? 'activa' : '' ?>">
                <?= icono("persona", 16) ?> Particulares <span class="contador"><?= $totalesTipo['particular'] ?></span>
            </a>
        </nav>
        <?php if ($buscar != ""): ?>
            <a href="<?= htmlspecialchars(urlConFiltros("clientes.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">Quitar búsqueda</a>
        <?php endif; ?>
    </div>

    <?php if (count($tclientes) == 0): ?>
        <div class="vacio">
            <p>No hay clientes que coincidan.</p>
            <a href="clientes.php">Ver todos los clientes</a>
        </div>
    <?php else: ?>
        <!-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) -->
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-clientes">
                <tr>
                    <th>Nombre</th>
                    <th>NIF/CIF</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th class="numero">Presupuestos</th>
                    <th class="numero">Acciones</th>
                </tr>
                <?php foreach ($tclientes as $cli): ?>
                    <tr>
                        <td>
                            <span class="dos-lineas">
                                <a href="fichaCliente.php?id=<?= $cli->id_cliente ?>" class="enlace-fuerte enlace-texto"><?= resaltar($cli->nombre, $buscar) ?></a>
                                <?php if ($cli->esParticular()): ?>
                                    <span class="etiqueta-particular">Particular</span>
                                <?php else: ?>
                                    <span class="etiqueta-empresa">Empresa</span>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td><?= $cli->nif != null ? '<span class="codigo">' . resaltar($cli->nif, $buscar) . '</span>' : '<small>-</small>' ?></td>
                        <td><?= $cli->email != null ? resaltar($cli->email, $buscar) : '<small>-</small>' ?></td>
                        <td><?= $cli->telefono != null ? resaltar($cli->telefono, $buscar) : '<small>-</small>' ?></td>
                        <td class="numero texto-fuerte"><?= $cli->num_presupuestos ?></td>
                        <td>
                            <div class="acciones">
                                <a href="fichaCliente.php?id=<?= $cli->id_cliente ?>" class="boton boton-claro boton-pequeno"><?= icono("ver", 15) ?> Ficha</a>
                                <a href="editarCliente.php?id=<?= $cli->id_cliente ?>" class="boton-icono"
                                   title="Editar" aria-label="Editar <?= htmlspecialchars($cli->nombre) ?>"><?= icono("editar", 16) ?></a>
                                <a href="borrarCliente.php?id=<?= $cli->id_cliente ?>" class="boton-icono peligro"
                                   title="Borrar" aria-label="Borrar <?= htmlspecialchars($cli->nombre) ?>"><?= icono("borrar", 16) ?></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>

    <div class="panel-pie">
        <span>
            Mostrando <b><?= count($tclientes) ?></b> clientes
            <?php if ($buscar != ""): ?>
                que contienen "<b><?= htmlspecialchars($buscar) ?></b>"
            <?php endif; ?>
        </span>
    </div>
</section>

<?php include __DIR__ . "/pie.php"; ?>
