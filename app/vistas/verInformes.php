<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Datos &nbsp;/&nbsp; Informes</p>
        <h1>Informes</h1>
        <p class="subtitulo">Cómo va el almacén: lo que entra y sale cada mes, lo que más se mueve y cuánto vale el stock.</p>
    </div>
    <div class="botones-titulo">
        <a href="exportarInventario.php" class="boton boton-claro"><?= icono("excel", 17) ?> Exportar inventario</a>
    </div>
</div>

<!-- RESUMEN -->
<div class="tarjetas tarjetas-4">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("euro", 17) ?></span> Valor del stock</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= euros($valorTotal) ?></span>
            <span class="tarjeta-texto">a <?= $textoPrecio ?> · <?= $unidadesTotal ?> unidades</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><?= icono("alerta", 17) ?></span> Bajo mínimo</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $bajoMinimo ?></span>
            <span class="tarjeta-texto"><?= $bajoMinimo == 1 ? "producto por debajo de su mínimo" : "productos por debajo de su mínimo" ?></span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("movimientos", 17) ?></span> Últimos 30 días</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $salidas30 ?></span>
            <span class="tarjeta-texto">unidades salidas · <?= $entradas30 ?> entradas</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("documento", 17) ?></span> Presupuestos aceptados</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $tasaAceptacion === null ? "—" : $tasaAceptacion . " %" ?></span>
            <span class="tarjeta-texto">
                <?= $decididos > 0 ? $presupuestos['aceptado']['num'] . " de " . $decididos . " contestados" : "ningún cliente ha contestado todavía" ?>
            </span>
        </div>
    </div>
</div>

<!-- GRÁFICOS: cada <canvas> es el lienzo donde Chart.js dibuja. Debajo, los mismos datos en tabla -->
<div class="rejilla-graficos">

    <!-- 1. Entradas y salidas por mes -->
    <section class="panel">
        <div class="panel-cabecera">
            <h2><?= icono("movimientos", 19) ?> Entradas y salidas por mes</h2>
            <span class="panel-nota">Unidades · últimos 12 meses</span>
        </div>
        <div class="panel-cuerpo">
            <?php if ($hayMovimientos): ?>
                <div class="grafico-caja">
                    <canvas id="graficoMeses" role="img" aria-label="Gráfico de columnas con las unidades que entran y salen cada mes"></canvas>
                </div>
                <details class="datos-grafico">
                    <summary>Ver los datos en tabla</summary>
                    <table>
                        <tr><th>Mes</th><th class="numero">Entradas</th><th class="numero">Salidas</th></tr>
                        <?php foreach ($porMes as $fila): ?>
                            <tr><td><?= $fila['etiqueta'] ?></td><td class="numero"><?= $fila['entradas'] ?></td><td class="numero"><?= $fila['salidas'] ?></td></tr>
                        <?php endforeach; ?>
                    </table>
                </details>
            <?php else: ?>
                <div class="vacio"><p>Todavía no hay movimientos</p>Cuando registres entradas y salidas, aparecerán aquí.</div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 2. Los 10 productos que más salen -->
    <section class="panel">
        <div class="panel-cabecera">
            <h2><?= icono("paquete", 19) ?> Los productos que más salen</h2>
            <span class="panel-nota">Unidades · últimos 12 meses</span>
        </div>
        <div class="panel-cuerpo">
            <?php if (count($masSalidas) > 0): ?>
                <div class="grafico-caja">
                    <canvas id="graficoMasSalidas" role="img" aria-label="Gráfico de barras con los productos que más unidades han sacado del almacén"></canvas>
                </div>
                <details class="datos-grafico">
                    <summary>Ver los datos en tabla</summary>
                    <table>
                        <tr><th>Producto</th><th class="numero">Unidades</th></tr>
                        <?php foreach ($masSalidas as $fila): ?>
                            <tr>
                                <td><span class="codigo"><?= htmlspecialchars($fila['codigo']) ?></span> <?= htmlspecialchars($fila['nombre']) ?></td>
                                <td class="numero"><?= $fila['unidades'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </details>
            <?php else: ?>
                <div class="vacio"><p>Todavía no ha salido nada</p>Cuando registres salidas o sirvas pedidos, aparecerán aquí.</div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 3. Valor del stock por categoría -->
    <section class="panel">
        <div class="panel-cabecera">
            <h2><?= icono("euro", 19) ?> Valor del stock por categoría</h2>
            <span class="panel-nota">Stock × <?= $textoPrecio ?> · hoy</span>
        </div>
        <div class="panel-cuerpo">
            <?php if ($valorTotal > 0): ?>
                <div class="grafico-caja">
                    <canvas id="graficoCategorias" role="img" aria-label="Gráfico de barras con lo que vale el stock de cada categoría"></canvas>
                </div>
                <details class="datos-grafico">
                    <summary>Ver los datos en tabla</summary>
                    <table>
                        <tr><th>Categoría</th><th class="numero">Unidades</th><th class="numero">Valor</th></tr>
                        <?php foreach ($valorCategorias as $fila): ?>
                            <tr>
                                <td><?= htmlspecialchars($fila['categoria']) ?></td>
                                <td class="numero"><?= $fila['unidades'] ?></td>
                                <td class="numero"><?= euros($fila['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="fila-total"><td>Total</td><td class="numero"><?= $unidadesTotal ?></td><td class="numero"><?= euros($valorTotal) ?></td></tr>
                    </table>
                </details>
            <?php else: ?>
                <div class="vacio"><p>No hay stock</p>Cuando des de alta productos con stock, aparecerán aquí.</div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 4. Presupuestos por estado -->
    <section class="panel">
        <div class="panel-cabecera">
            <h2><?= icono("documento", 19) ?> Presupuestos por estado</h2>
            <span class="panel-nota">Número de presupuestos · todos</span>
        </div>
        <div class="panel-cuerpo">
            <?php if ($hayPresupuestos): ?>
                <div class="grafico-caja">
                    <canvas id="graficoPresupuestos" role="img" aria-label="Gráfico de barras con cuántos presupuestos hay en cada estado"></canvas>
                </div>
                <details class="datos-grafico">
                    <summary>Ver los datos en tabla</summary>
                    <table>
                        <tr><th>Estado</th><th class="numero">Presupuestos</th><th class="numero">Importe</th></tr>
                        <?php foreach ($presupuestos as $estado => $datos): ?>
                            <tr>
                                <td><?= $textosEstado[$estado] ?></td>
                                <td class="numero"><?= $datos['num'] ?></td>
                                <td class="numero"><?= euros($datos['importe']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </details>
            <?php else: ?>
                <div class="vacio"><p>Todavía no hay presupuestos</p><a href="nuevoPresupuesto.php">Hacer el primero</a></div>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- EXPORTAR A EXCEL (GET: solo descargan, no cambian nada) -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("excel", 19) ?> Exportar a Excel</h2>
    </div>
    <div class="panel-cuerpo rejilla-exportar">
        <div class="bloque-exportar">
            <h3>Inventario</h3>
            <p><?= esAdmin() ? "Todos los productos con su categoría, proveedor, stock, mínimo, precios y lo que vale su stock." : "Todos los productos con su categoría, stock, mínimo, precio de venta y lo que vale su stock." ?></p>
            <a href="exportarInventario.php" class="boton boton-claro"><?= icono("descargar", 17) ?> Descargar inventario</a>
        </div>
        <form method="get" action="exportarMovimientos.php" class="bloque-exportar">
            <h3>Movimientos entre dos fechas</h3>
            <p>Todas las entradas y salidas del periodo, con quién las hizo y sus observaciones.</p>
            <div class="fila-fechas">
                <div class="campo">
                    <label for="desde">Desde</label>
                    <input type="date" name="desde" id="desde" value="<?= $exportarDesde ?>">
                </div>
                <div class="campo">
                    <label for="hasta">Hasta</label>
                    <input type="date" name="hasta" id="hasta" value="<?= $exportarHasta ?>">
                </div>
                <button type="submit" class="boton boton-claro"><?= icono("descargar", 17) ?> Descargar movimientos</button>
            </div>
        </form>
    </div>
</section>

<!-- CHART.JS (librería guardada en js/, así funciona sin internet) y los datos que ha preparado informes.php -->
<script src="../js/chart.umd.min.js"></script>
<script>
    // JSON_HEX_TAG cambia < y > por códigos: así un nombre de producto nunca puede cerrar esta etiqueta
    const DATOS_INFORMES = <?= json_encode($datosGraficos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="../js/informes.js"></script>

<?php include __DIR__ . "/pie.php"; ?>
