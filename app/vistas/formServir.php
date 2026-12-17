<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="pedidos.php">Pedidos</a> &nbsp;/&nbsp;
           <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>"><?= htmlspecialchars($ped->numero) ?></a> &nbsp;/&nbsp; Servir</p>
        <h1>Servir pedido <span class="codigo"><?= htmlspecialchars($ped->numero) ?></span></h1>
        <p class="subtitulo"><?= htmlspecialchars($ped->cliente_nombre) ?> · Escribe en "Sale ahora" lo que entregas. Por defecto está puesto lo que falta (o el stock que hay, si es menos).</p>
    </div>
    <div class="botones-titulo">
        <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-claro"><?= icono("volver", 16) ?> Volver al pedido</a>
    </div>
</div>

<?php if (count($errores) > 0): ?>
    <div class="error ancho-editor">
        <?= icono("alerta") ?>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($hayFaltaDeStock): ?>
    <div class="banner-aviso ancho-editor" role="status">
        <span class="banner-icono"><?= icono("alerta") ?></span>
        <div>
            <div class="banner-titulo">No hay stock para servirlo todo</div>
            <div class="banner-texto">Sirve ahora lo que hay: el pedido quedará "Servido en parte" y podrás servir el resto cuando llegue la mercancía.</div>
        </div>
    </div>
<?php endif; ?>

<!-- Cambia datos (stock y movimientos): POST con el token CSRF -->
<form method="post" class="panel ancho-editor">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <div class="panel-cabecera">
        <h2><?= icono("enviar", 19) ?> ¿Qué sale ahora?</h2>
        <span class="contador-panel"><?= count($pendientes) ?></span>
        <?php if (count($pendientes) > 0): ?>
            <div class="panel-cabecera-extra">
                <!-- Si solo se entrega una parte pequeña, es más cómodo empezar con todo a 0 -->
                <a href="servirPedido.php?id=<?= $ped->id_pedido_cliente ?>&vacio=1" class="boton boton-claro boton-pequeno">Empezar con todo a 0</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (count($pendientes) > 0): ?>
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-lineas tabla-servir">
                <tr>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th class="numero">Pedido</th>
                    <th class="numero">Ya servido</th>
                    <th class="numero">Falta</th>
                    <th class="numero">En stock</th>
                    <th class="numero">Sale ahora</th>
                </tr>
                <?php foreach ($pendientes as $linea): ?>
                    <tr>
                        <td><span class="codigo"><?= htmlspecialchars($linea['codigo']) ?></span></td>
                        <td class="texto-fuerte"><?= htmlspecialchars($linea['descripcion']) ?></td>
                        <td class="numero"><?= (int) $linea['cantidad'] ?></td>
                        <td class="numero <?= $linea['cantidad_servida'] == 0 ? 'texto-gris' : '' ?>"><?= (int) $linea['cantidad_servida'] ?></td>
                        <td class="numero"><b><?= $linea['falta'] ?></b></td>
                        <!-- En rojo si no llega para todo lo que falta -->
                        <td class="numero <?= $linea['stock'] < $linea['falta'] ? 'texto-rojo' : 'texto-verde' ?>"><b><?= $linea['stock'] ?></b></td>
                        <!-- sale[id_linea]: en PHP llega como un array $_POST['sale'] con el id de cada línea como clave -->
                        <td class="numero">
                            <input type="text" inputmode="numeric" name="sale[<?= $linea['id_linea'] ?>]" class="campo-numero"
                                   value="<?= htmlspecialchars($salen[$linea['id_linea']]) ?>"
                                   aria-label="Unidades de <?= htmlspecialchars($linea['codigo']) ?> que salen ahora">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php else: ?>
        <!-- Pedido sin productos del almacén (solo líneas libres): no hay nada que sacar del stock -->
        <div class="panel-cuerpo texto-confirmar">
            <p>Este pedido no lleva productos del almacén, solo líneas libres (servicios, mano de obra, portes...).</p>
            <p>Cuando lo hayas entregado, pulsa "Marcar como servido". El stock no cambia.</p>
        </div>
    <?php endif; ?>

    <div class="panel-cuerpo">
        <?php if (count($pendientes) > 0 && $lineasLibres > 0): ?>
            <p class="nota-libres">
                <?= icono("info", 16) ?>
                <?= $lineasLibres == 1 ? "La línea libre del pedido no sale del almacén, por eso no aparece aquí."
                                       : "Las " . $lineasLibres . " líneas libres del pedido no salen del almacén, por eso no aparecen aquí." ?>
            </p>
        <?php endif; ?>
        <div class="campo campo-albaran">
            <label for="albaran">Nº de albarán de entrega <span class="texto-gris">(opcional)</span></label>
            <input type="text" name="albaran" id="albaran" maxlength="100" placeholder="Ej: ALB-2026-0031" value="<?= htmlspecialchars($albaran) ?>">
            <small class="texto-gris">Se guarda en las observaciones de cada salida, para saber con qué papel se entregó.</small>
        </div>
    </div>

    <div class="panel-pie">
        <span><?= icono("info", 16) ?> Cada línea con más de 0 crea una salida en Movimientos y baja el stock. Nunca sale más de lo que hay.</span>
        <div class="botones">
            <a href="verPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-exito">
                <?= icono("enviar", 17) ?> <?= count($pendientes) > 0 ? "Registrar salida del stock" : "Marcar como servido" ?>
            </button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
