<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Importar Excel &nbsp;/&nbsp; Paso 3 de 4</p>
        <h1>Revisar importación</h1>
        <p class="subtitulo"><b><?= htmlspecialchars($_SESSION['importacion']['nombre_original']) ?></b> · así quedarán los datos después de limpiarlos</p>
    </div>
</div>

<?php $pasoActual = 3; include __DIR__ . "/pasosImportar.php"; ?>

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

<!-- RESUMEN -->
<div class="resumen">
    <div class="tarjeta tarjeta-ok">
        <div class="tarjeta-cabecera"><?= icono("check", 17) ?> Listas para guardar</div>
        <div class="tarjeta-cuerpo resumen-cuerpo">
            <strong><?= count($correctos) ?></strong> filas
            <span class="resumen-etiquetas">
                <span class="etiqueta-nuevo"><?= $numNuevos ?> nuevas</span>
                <span class="etiqueta-actualizar"><?= count($correctos) - $numNuevos - $numSinCambios ?> a actualizar</span>
                <span class="etiqueta-igual"><?= $numSinCambios ?> sin cambios</span>
            </span>
        </div>
    </div>
    <div class="tarjeta tarjeta-mal">
        <div class="tarjeta-cabecera"><?= icono("alerta", 17) ?> Con errores o en edición</div>
        <div class="tarjeta-cuerpo resumen-cuerpo">
            <strong><?= count($conErrores) ?></strong> filas · corrígelas en la tabla de abajo o se quedarán fuera
        </div>
    </div>
</div>

<!-- FILAS CON ERRORES: se pueden corregir aquí mismo -->
<?php if (count($conErrores) > 0): ?>
    <form method="post" class="panel">
        <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
        <input type="hidden" name="accion" value="revalidar">

        <div class="panel-cabecera">
            <h2><span class="texto-rojo"><?= icono("alerta", 19) ?></span> Filas con errores o en edición</h2>
            <span class="contador-panel"><?= count($conErrores) ?></span>
            <div class="panel-cabecera-extra">
                <small>Corrige los valores y pulsa "Revalidar". Las que sigan con errores no se importarán.</small>
            </div>
        </div>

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
                        <td class="texto-fuerte"><?= $reg["fila"] ?></td>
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

        <div class="panel-pie">
            <div class="botones">
                <button type="submit" class="boton boton-suave"><?= icono("recalcular", 16) ?> Revalidar</button>
            </div>
        </div>
    </form>
<?php endif; ?>

<!-- FILAS CORRECTAS: así quedarán los datos después de limpiarlos -->
<?php if (count($correctos) > 0): ?>
    <section class="panel">
        <div class="panel-cabecera">
            <h2><span class="texto-verde"><?= icono("check", 19) ?></span> Filas correctas (ya limpias)</h2>
            <span class="contador-panel"><?= count($correctos) ?></span>
            <div class="panel-cabecera-extra">
                <small>En "Actualizar" se marca lo que cambia: <span class="valor-antes">antes</span> → <strong class="valor-despues">después</strong>. Lo gris no cambia.</small>
            </div>
        </div>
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
                        <td class="texto-fuerte"><?= $reg["fila"] ?></td>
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
                            <td class="<?= $campo == "codigo" ? 'codigo' : '' ?>">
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
                                <span class="texto-aviso"><?= icono("alerta", 14) ?> <?= htmlspecialchars($aviso) ?></span>
                            <?php endforeach; ?>
                        </td>
                        <td>
                            <!-- Devuelve esta fila a la tabla de edición -->
                            <form method="post" class="form-en-linea">
                                <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
                                <input type="hidden" name="accion" value="editar">
                                <input type="hidden" name="n" value="<?= $n ?>">
                                <button type="submit" class="boton-icono" title="Volver a editar esta fila" aria-label="Volver a editar la fila <?= $reg["fila"] ?>"><?= icono("editar", 16) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </section>
<?php endif; ?>

<!-- BARRA FINAL: tres formularios distintos (cancelar, volver y confirmar), cada uno con su "accion" -->
<div class="barra-guardar">
    <form method="post" class="form-en-linea">
        <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
        <input type="hidden" name="accion" value="cancelar">
        <button type="submit" class="boton boton-claro">Cancelar</button>
    </form>

    <span class="barra-texto">
        <?php if (count($conErrores) > 0): ?>
            Las <b class="texto-rojo"><?= count($conErrores) ?> filas con errores o en edición</b> no se importarán si no las corriges.
        <?php endif; ?>
    </span>

    <form method="post" class="form-en-linea">
        <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
        <input type="hidden" name="accion" value="volver">
        <button type="submit" class="boton boton-claro"><?= icono("anterior", 16) ?> Volver a columnas</button>
    </form>

    <form method="post" class="form-en-linea">
        <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
        <input type="hidden" name="accion" value="confirmar">
        <button type="submit" class="boton" <?= count($correctos) == 0 ? 'disabled' : '' ?>><?= icono("guardar", 16) ?> Importar <?= count($correctos) ?> filas</button>
    </form>
</div>

<?php include __DIR__ . "/pie.php"; ?>
