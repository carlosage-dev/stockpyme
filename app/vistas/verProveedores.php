<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; Proveedores</p>
        <h1>Proveedores</h1>
        <p class="subtitulo">Las empresas a las que compras la mercancía. Cada producto puede tener su proveedor habitual.</p>
    </div>
    <div class="botones-titulo">
        <a href="nuevoProveedor.php" class="boton"><?= icono("mas") ?> Nuevo proveedor</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("camion", 19) ?> Listado de proveedores</h2>
        <span class="contador-panel"><?= count($tproveedores) ?></span>

        <!-- BUSCADOR (GET: solo consulta, no cambia nada). Se busca al pulsar Enter -->
        <div class="panel-cabecera-extra">
            <form method="get" class="buscador">
                <div class="campo-busqueda">
                    <?= icono("buscar") ?>
                    <input type="search" name="buscar" placeholder="Nombre, CIF, contacto o teléfono"
                           value="<?= htmlspecialchars($buscar) ?>" aria-label="Buscar proveedores">
                </div>
            </form>
        </div>
    </div>

    <?php if ($buscar != ""): ?>
        <div class="panel-barra">
            <span>Proveedores que contienen "<b><?= htmlspecialchars($buscar) ?></b>"</span>
            <a href="proveedores.php" class="enlace-limpiar">Quitar búsqueda</a>
        </div>
    <?php endif; ?>

    <?php if (count($tproveedores) == 0): ?>
        <div class="vacio">
            <p>No hay proveedores que coincidan.</p>
            <a href="proveedores.php">Ver todos los proveedores</a>
        </div>
    <?php else: ?>
        <!-- En pantallas estrechas la tabla se desliza de lado (en vez de aplastar las columnas) -->
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-proveedores">
                <tr>
                    <th>Nombre</th>
                    <th>CIF/NIF</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th class="numero">Productos</th>
                    <th class="numero">Pedidos</th>
                    <th class="numero">Acciones</th>
                </tr>
                <?php foreach ($tproveedores as $prov): ?>
                    <tr>
                        <td>
                            <span class="dos-lineas">
                                <a href="fichaProveedor.php?id=<?= $prov->id_proveedor ?>" class="enlace-fuerte enlace-texto"><?= resaltar($prov->nombre, $buscar) ?></a>
                                <?php if ($prov->contacto != null): ?>
                                    <small class="texto-gris"><?= icono("persona", 13) ?> <?= resaltar($prov->contacto, $buscar) ?></small>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td><span class="codigo"><?= resaltar($prov->cif, $buscar) ?></span></td>
                        <td><?= $prov->email != null ? resaltar($prov->email, $buscar) : '<small>-</small>' ?></td>
                        <td><?= $prov->telefono != null ? resaltar($prov->telefono, $buscar) : '<small>-</small>' ?></td>
                        <td class="numero texto-fuerte"><?= $prov->num_productos ?></td>
                        <td class="numero texto-fuerte"><?= $prov->num_pedidos ?></td>
                        <td>
                            <div class="acciones">
                                <a href="fichaProveedor.php?id=<?= $prov->id_proveedor ?>" class="boton boton-claro boton-pequeno"><?= icono("ver", 15) ?> Ficha</a>
                                <a href="editarProveedor.php?id=<?= $prov->id_proveedor ?>" class="boton-icono"
                                   title="Editar" aria-label="Editar <?= htmlspecialchars($prov->nombre) ?>"><?= icono("editar", 16) ?></a>
                                <a href="borrarProveedor.php?id=<?= $prov->id_proveedor ?>" class="boton-icono peligro"
                                   title="Borrar" aria-label="Borrar <?= htmlspecialchars($prov->nombre) ?>"><?= icono("borrar", 16) ?></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>

    <div class="panel-pie">
        <span>Mostrando <b><?= count($tproveedores) ?></b> proveedores</span>
    </div>
</section>

<?php include __DIR__ . "/pie.php"; ?>
