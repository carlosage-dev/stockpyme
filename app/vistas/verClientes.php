<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <h2>Clientes</h2>
    <a href="nuevoCliente.php" class="boton">+ Nuevo cliente</a>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= $mensaje ?></div>
<?php endif; ?>

<!-- BUSCADOR (GET: solo consulta, no cambia nada) -->
<form method="get" class="buscador">
    <?php if ($tipo != ""): ?>
        <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipo) ?>">
    <?php endif; ?>
    <input type="search" name="buscar" placeholder="🔍 Buscar por nombre, NIF, email o teléfono"
           value="<?= htmlspecialchars($buscar) ?>">
    <input type="submit" value="Buscar" class="boton">
    <?php if ($buscar != ""): ?>
        <a href="<?= htmlspecialchars(urlConFiltros("clientes.php", $filtros, ["buscar" => ""])) ?>" class="enlace-limpiar">✕ Quitar búsqueda</a>
    <?php endif; ?>
</form>

<!-- SECCIONES POR TIPO DE CLIENTE -->
<nav class="pestanas">
    <a href="<?= htmlspecialchars(urlConFiltros("clientes.php", $filtros, ["tipo" => ""])) ?>"
       class="<?= $tipo == "" ? 'activa' : '' ?>">
        Todos <span class="contador"><?= $totalClientes ?></span>
    </a>
    <a href="<?= htmlspecialchars(urlConFiltros("clientes.php", $filtros, ["tipo" => "empresa"])) ?>"
       class="<?= $tipo == "empresa" ? 'activa' : '' ?>">
        🏢 Empresas <span class="contador"><?= $totalesTipo['empresa'] ?></span>
    </a>
    <a href="<?= htmlspecialchars(urlConFiltros("clientes.php", $filtros, ["tipo" => "particular"])) ?>"
       class="<?= $tipo == "particular" ? 'activa' : '' ?>">
        👤 Particulares <span class="contador"><?= $totalesTipo['particular'] ?></span>
    </a>
</nav>

<p class="info-resultados">
    <?= count($tclientes) ?> clientes
    <?php if ($buscar != ""): ?>
        que contienen "<strong><?= htmlspecialchars($buscar) ?></strong>"
    <?php endif; ?>
</p>

<?php if (count($tclientes) == 0): ?>
    <div class="vacio">
        <p>😕 No hay clientes que coincidan.</p>
        <a href="clientes.php">Ver todos los clientes</a>
    </div>
<?php else: ?>
    <table>
        <tr>
            <th>Nombre</th>
            <th>Tipo</th>
            <th>NIF/CIF</th>
            <th>Email</th>
            <th>Teléfono</th>
            <th class="numero">Presupuestos</th>
            <th></th>
        </tr>
        <?php foreach ($tclientes as $cli): ?>
            <tr>
                <td><a href="fichaCliente.php?id=<?= $cli->id_cliente ?>" class="enlace-fuerte"><?= resaltar($cli->nombre, $buscar) ?></a></td>
                <td>
                    <?php if ($cli->esParticular()): ?>
                        <span class="etiqueta-particular">👤 Particular</span>
                    <?php else: ?>
                        <span class="etiqueta-empresa">🏢 Empresa</span>
                    <?php endif; ?>
                </td>
                <td class="codigo"><?= $cli->nif != null ? resaltar($cli->nif, $buscar) : '<small>-</small>' ?></td>
                <td><?= $cli->email != null ? resaltar($cli->email, $buscar) : '<small>-</small>' ?></td>
                <td><?= $cli->telefono != null ? resaltar($cli->telefono, $buscar) : '<small>-</small>' ?></td>
                <td class="numero"><?= $cli->num_presupuestos ?></td>
                <td class="acciones">
                    <a href="fichaCliente.php?id=<?= $cli->id_cliente ?>">Ver ficha</a>
                    <a href="editarCliente.php?id=<?= $cli->id_cliente ?>">Editar</a>
                    <a href="borrarCliente.php?id=<?= $cli->id_cliente ?>" class="enlace-peligro">Borrar</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
