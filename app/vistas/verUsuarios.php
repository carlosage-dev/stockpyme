<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Usuarios</p>
        <h1>Usuarios</h1>
        <p class="subtitulo">Quién puede entrar en StockPyme. Los empleados no ven precios de compra, no cambian productos y no entran en Compras.</p>
    </div>
    <div class="botones-titulo">
        <a href="nuevoUsuario.php" class="boton"><?= icono("mas") ?> Nuevo usuario</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("escudo", 19) ?> Usuarios con acceso</h2>
        <span class="contador-panel"><?= count($tusuarios) ?></span>
    </div>

    <div class="tabla-scroll">
        <table class="tabla-fija tabla-usuarios">
            <tr>
                <th>Nombre</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Alta</th>
                <th class="numero">Acciones</th>
            </tr>
            <?php foreach ($tusuarios as $usu): ?>
                <tr>
                    <td>
                        <span class="usuario-fila">
                            <span class="avatar-mini"><?= htmlspecialchars(iniciales($usu->nombre)) ?></span>
                            <span class="texto-fuerte"><?= htmlspecialchars($usu->nombre) ?></span>
                            <?php if ($usu->id_usuario == $_SESSION['id_usuario']): ?>
                                <small class="texto-gris">(tú)</small>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($usu->email) ?></td>
                    <td>
                        <?php if ($usu->rol == "admin"): ?>
                            <span class="estado estado-parcial">Administrador</span>
                        <?php else: ?>
                            <span class="estado estado-borrador">Empleado</span>
                        <?php endif; ?>
                    </td>
                    <td class="texto-gris"><?= date("d/m/Y", strtotime($usu->fecha_alta)) ?></td>
                    <td>
                        <div class="acciones">
                            <a href="editarUsuario.php?id=<?= $usu->id_usuario ?>" class="boton boton-claro boton-pequeno"><?= icono("editar", 15) ?> Editar</a>
                            <?php if ($usu->id_usuario != $_SESSION['id_usuario']): ?>
                                <a href="borrarUsuario.php?id=<?= $usu->id_usuario ?>" class="boton-icono peligro"
                                   title="Borrar" aria-label="Borrar a <?= htmlspecialchars($usu->nombre) ?>"><?= icono("borrar", 16) ?></a>
                            <?php else: ?>
                                <!-- Hueco del mismo tamaño para que los botones de todas las filas queden alineados -->
                                <span class="boton-icono hueco" aria-hidden="true"></span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="panel-pie">
        <span><?= icono("info", 16) ?> Para cambiar la contraseña de alguien, edítalo y escribe una nueva.</span>
    </div>
</section>

<?php include __DIR__ . "/pie.php"; ?>
