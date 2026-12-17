<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Importar Excel &nbsp;/&nbsp; Paso 2 de 4</p>
        <h1>Asignar columnas</h1>
        <p class="subtitulo">
            <b><?= htmlspecialchars($_SESSION['importacion']['nombre_original']) ?></b> ·
            cabecera detectada en la fila <?= $filaCabecera + 1 ?> · <?= $totalFilasDatos ?> filas de datos
        </p>
    </div>
</div>

<?php $pasoActual = 2; include __DIR__ . "/pasosImportar.php"; ?>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <?= icono("alerta") ?>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="panel">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <input type="hidden" name="accion" value="importar">
    <input type="hidden" name="hoja" value="<?= $indiceHoja ?>">

    <div class="panel-cabecera">
        <h2><?= icono("excel", 19) ?> Vista previa</h2>
        <span class="contador-panel">10 primeras filas</span>
    </div>

    <!-- Elegir la hoja (solo si el Excel tiene más de una) -->
    <?php if (count($hojas) > 1): ?>
        <div class="panel-barra hojas">
            <span class="etiqueta-campo">Hoja:</span>
            <?php foreach ($hojas as $i => $nombreHoja): ?>
                <?php if ($i == $indiceHoja): ?>
                    <span class="hoja-activa"><?= htmlspecialchars($nombreHoja) ?></span>
                <?php else: ?>
                    <a href="importar.php?hoja=<?= $i ?>"><?= htmlspecialchars($nombreHoja) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="panel-barra">
        <small><?= icono("info", 16) ?> Revisa los desplegables: dicen qué dato hay en cada columna. Elige "No importar" en las que no sirvan.</small>
    </div>

    <div class="tabla-previa">
        <table>
            <!-- Fila 1: un desplegable por columna -->
            <tr>
                <?php foreach ($cabecera as $indice => $titulo_columna): ?>
                    <th>
                        <select name="columnas[<?= $indice ?>]">
                            <option value="">-- No importar --</option>
                            <?php foreach (Importador::CAMPOS as $campo => $texto): ?>
                                <option value="<?= $campo ?>" <?= ($campoDeColumna[$indice] ?? "") == $campo ? 'selected' : '' ?>>
                                    <?= $texto ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </th>
                <?php endforeach; ?>
            </tr>
            <!-- Fila 2: los títulos originales del Excel -->
            <tr class="titulos-excel">
                <?php foreach ($cabecera as $titulo_columna): ?>
                    <td><?= htmlspecialchars($titulo_columna ?? "") ?></td>
                <?php endforeach; ?>
            </tr>
            <!-- Las filas de datos, tal cual vienen -->
            <?php foreach ($filasPrevia as $fila): ?>
                <tr>
                    <?php foreach ($cabecera as $indice => $titulo_columna): ?>
                        <td><?= htmlspecialchars((string) ($fila[$indice] ?? "")) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="panel-pie">
        <!-- "Cancelar" va en otro formulario (no se pueden meter formularios dentro de otro):
             el atributo form="form-cancelar" hace que este botón envíe ese formulario de abajo -->
        <button type="submit" form="form-cancelar" class="boton boton-claro">Cancelar y subir otro archivo</button>
        <div class="botones">
            <button type="submit" class="boton">Revisar datos <?= icono("siguiente", 16) ?></button>
        </div>
    </div>
</form>

<form method="post" id="form-cancelar" hidden>
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <input type="hidden" name="accion" value="cancelar">
</form>

<?php include __DIR__ . "/pie.php"; ?>
