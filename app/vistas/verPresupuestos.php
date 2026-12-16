<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <h2>Presupuestos</h2>
    <a href="nuevoPresupuesto.php" class="boton">+ Nuevo presupuesto</a>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= $mensaje ?></div>
<?php endif; ?>

<?php if ($hayBorrador): ?>
    <div class="aviso-borrador">
        📝 Tienes un presupuesto a medias sin guardar.
        <a href="nuevoPresupuesto.php" class="boton">Continuar con él</a>
    </div>
<?php endif; ?>

<?php if (count($tpresupuestos) == 0): ?>
    <div class="vacio">
        <p>Todavía no hay presupuestos.</p>
        <a href="nuevoPresupuesto.php">Crear el primero</a>
    </div>
<?php else: ?>
    <table>
        <tr>
            <th>Número</th>
            <th>Fecha</th>
            <th>Cliente</th>
            <th>Estado</th>
            <th class="numero">Total</th>
        </tr>
        <?php foreach ($tpresupuestos as $pre): ?>
            <tr>
                <td><a href="verPresupuesto.php?id=<?= $pre->id_presupuesto ?>" class="codigo enlace-fuerte"><?= htmlspecialchars($pre->numero) ?></a></td>
                <td><?= date("d/m/Y", strtotime($pre->fecha)) ?></td>
                <td>
                    <?= htmlspecialchars($pre->cliente_nombre) ?>
                    <?php if ($pre->id_cliente == null): ?>
                        <span class="etiqueta-libre">No registrado</span>
                    <?php endif; ?>
                </td>
                <td><span class="estado estado-<?= $pre->estado ?>"><?= ucfirst($pre->estado) ?></span></td>
                <td class="numero"><strong><?= euros($pre->total) ?></strong></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
