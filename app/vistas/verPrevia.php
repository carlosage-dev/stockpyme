<?php include __DIR__ . "/cabecera.php"; ?>

<h2>Vista previa: <?= htmlspecialchars($_SESSION['importacion']['nombre_original']) ?></h2>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Elegir la hoja (solo si el Excel tiene más de una) -->
<?php if (count($hojas) > 1): ?>
    <p>
        <strong>Hoja:</strong>
        <?php foreach ($hojas as $i => $nombreHoja): ?>
            <?php if ($i == $indiceHoja): ?>
                <span class="hoja-activa"><?= htmlspecialchars($nombreHoja) ?></span>
            <?php else: ?>
                <a href="importar.php?hoja=<?= $i ?>"><?= htmlspecialchars($nombreHoja) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </p>
<?php endif; ?>

<p>
    Cabecera detectada en la <strong>fila <?= $filaCabecera + 1 ?></strong> ·
    <?= $totalFilasDatos ?> filas de datos (se muestran las 10 primeras).<br>
    <small>Revisa los desplegables: dicen qué dato hay en cada columna. Elige "No importar" en las que no sirvan.</small>
</p>

<form method="post">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <input type="hidden" name="accion" value="importar">
    <input type="hidden" name="hoja" value="<?= $indiceHoja ?>">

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

    <div class="botones">
        <input type="submit" value="Importar" class="boton">
    </div>
</form>

<form method="post">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <input type="hidden" name="accion" value="cancelar">
    <input type="submit" value="Cancelar y subir otro archivo" class="boton-secundario">
</form>

<?php include __DIR__ . "/pie.php"; ?>
