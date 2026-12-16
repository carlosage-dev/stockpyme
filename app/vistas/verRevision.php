<?php include __DIR__ . "/cabecera.php"; ?>

<h2>Revisar importación: <?= htmlspecialchars($_SESSION['importacion']['nombre_original']) ?></h2>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- RESUMEN -->
<div class="resumen">
    <div class="resumen-ok">
        <strong><?= count($correctos) ?></strong> filas correctas
        <small>(<?= $numNuevos ?> nuevas, <?= count($correctos) - $numNuevos - $numSinCambios ?> a actualizar, <?= $numSinCambios ?> sin cambios)</small>
    </div>
    <div class="resumen-error">
        <strong><?= count($conErrores) ?></strong> filas con errores o en edición
    </div>
</div>

<!-- FILAS CON ERRORES: se pueden corregir aquí mismo -->
<?php if (count($conErrores) > 0): ?>
    <h3>Filas con errores o en edición</h3>
    <p><small>Corrige los valores y pulsa "Revalidar". Las filas que sigan con errores no se importarán.</small></p>

    <form method="post">
        <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
        <input type="hidden" name="accion" value="revalidar">

        <div class="tabla-previa">
            <table>
                <tr>
                    <th>Fila</th>
                    <?php foreach ($mapa as $campo => $indice): ?>
                        <th><?= Importador::CAMPOS[$campo] ?></th>
                    <?php endforeach; ?>
                    <th>Errores</th>
                </tr>
                <?php foreach ($conErrores as $n => $reg): ?>
                    <tr class="<?= count($reg["errores"]) > 0 ? 'bajo-minimo' : 'fila-aviso' ?>">
                        <td><?= $reg["fila"] ?></td>
                        <?php foreach ($mapa as $campo => $indice): ?>
                            <td>
                                <input type="text" class="celda-editable"
                                       name="filas[<?= $n ?>][<?= $campo ?>]"
                                       value="<?= htmlspecialchars($reg["raw"][$campo]) ?>">
                            </td>
                        <?php endforeach; ?>
                        <td>
                            <?php if (count($reg["errores"]) == 0): ?>
                                <small>Sin errores. Cambia lo que quieras y pulsa "Revalidar".</small>
                            <?php endif; ?>
                            <ul class="lista-errores">
                                <?php foreach ($reg["errores"] as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="botones">
            <input type="submit" value="Revalidar" class="boton">
        </div>
    </form>
<?php endif; ?>

<!-- FILAS CORRECTAS: así quedarán los datos después de limpiarlos -->
<?php if (count($correctos) > 0): ?>
    <h3>Filas correctas (ya limpias)</h3>
    <p><small>En las filas "Actualizar" se marca lo que cambia: <span class="valor-antes">antes</span> → <strong class="valor-despues">después</strong>. Lo gris no cambia.</small></p>
    <div class="tabla-previa">
        <table>
            <tr>
                <th>Fila</th>
                <th>Acción</th>
                <?php foreach ($mapa as $campo => $indice): ?>
                    <th><?= Importador::CAMPOS[$campo] ?></th>
                <?php endforeach; ?>
                <th>Avisos</th>
                <th></th>
            </tr>
            <?php foreach ($correctos as $n => $reg): ?>
                <tr class="<?= count($reg["avisos"]) > 0 ? 'fila-aviso' : '' ?>">
                    <td><?= $reg["fila"] ?></td>
                    <td>
                        <?php if (!$reg["existe"]): ?>
                            <span class="etiqueta-nuevo">Nuevo</span>
                        <?php elseif (count($reg["cambios"]) > 0): ?>
                            <span class="etiqueta-actualizar">Actualizar</span>
                        <?php else: ?>
                            <span class="etiqueta-igual">Sin cambios</span>
                        <?php endif; ?>
                    </td>
                    <?php foreach ($mapa as $campo => $indice): ?>
                        <td>
                            <?php if (isset($reg["cambios"][$campo])): ?>
                                <!-- Este dato cambia: antes → después -->
                                <span class="valor-antes"><?= htmlspecialchars(Importador::formatearValor($campo, $reg["cambios"][$campo][0])) ?></span>
                                → <strong class="valor-despues"><?= htmlspecialchars(Importador::formatearValor($campo, $reg["cambios"][$campo][1])) ?></strong>
                            <?php elseif (!isset($reg["limpio"][$campo])): ?>
                                <small>(no viene)</small>
                            <?php elseif ($reg["existe"] && $campo != "codigo"): ?>
                                <span class="valor-igual"><?= htmlspecialchars(Importador::formatearValor($campo, $reg["limpio"][$campo])) ?></span>
                            <?php else: ?>
                                <?= htmlspecialchars(Importador::formatearValor($campo, $reg["limpio"][$campo])) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td>
                        <?php foreach ($reg["avisos"] as $aviso): ?>
                            <span class="texto-aviso">⚠️ <?= htmlspecialchars($aviso) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <!-- Devuelve esta fila a la tabla de edición -->
                        <form method="post">
                            <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
                            <input type="hidden" name="accion" value="editar">
                            <input type="hidden" name="n" value="<?= $n ?>">
                            <input type="submit" value="↩ Editar" class="boton-secundario" title="Volver a editar esta fila">
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php endif; ?>

<!-- CONFIRMAR -->
<form method="post">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <input type="hidden" name="accion" value="confirmar">
    <div class="botones">
        <input type="submit" class="boton" value="Importar <?= count($correctos) ?> filas correctas"
               <?= count($correctos) == 0 ? 'disabled' : '' ?>>
        <?php if (count($conErrores) > 0): ?>
            <small>Las <?= count($conErrores) ?> filas con errores o en edición no se importarán.</small>
        <?php endif; ?>
    </div>
</form>

<form method="post">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <input type="hidden" name="accion" value="volver">
    <input type="submit" value="Volver a elegir columnas" class="boton-secundario">
</form>

<form method="post">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
    <input type="hidden" name="accion" value="cancelar">
    <input type="submit" value="Cancelar y subir otro archivo" class="boton-secundario">
</form>

<?php include __DIR__ . "/pie.php"; ?>
