<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="pedidosProveedor.php">Pedidos a proveedor</a> &nbsp;/&nbsp;
           <a href="verPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>"><?= htmlspecialchars($ped->numero) ?></a> &nbsp;/&nbsp; <?= $esCierre ? "Cerrar con faltas" : "Cancelar" ?></p>
        <h1><?= htmlspecialchars($titulo) ?></h1>
    </div>
</div>

<!-- CONFIRMAR: el GET solo muestra esta pregunta; el estado cambia al enviar el formulario (POST) -->
<!-- Cancelar va en rojo (panel-peligro); cerrar con faltas es algo normal y va en el panel de siempre -->
<form method="post" class="panel panel-estrecho <?= $esCierre ? '' : 'panel-peligro' ?>">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <?php if ($esCierre): ?>
        <div class="panel-cabecera">
            <h2><?= icono("archivar", 19) ?> ¿Cerrar el pedido con faltas?</h2>
        </div>

        <div class="panel-cuerpo texto-confirmar">
            <p>El pedido <strong class="codigo"><?= htmlspecialchars($ped->numero) ?></strong>
               a <strong><?= htmlspecialchars($ped->proveedor_nombre) ?></strong> ha llegado solo en parte.
               Si lo cierras, <b>lo que falta ya no se espera</b>:</p>
            <ul class="lista-faltas">
                <?php foreach ($faltas as $linea): ?>
                    <li>
                        <span class="codigo"><?= htmlspecialchars($linea['codigo']) ?></span>
                        <?= htmlspecialchars($linea['descripcion']) ?>:
                        <b><?= $linea['falta'] ?> uds.</b> <span class="texto-gris">(llegaron <?= $linea['cantidad_recibida'] ?> de <?= $linea['cantidad'] ?>)</span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p>Lo que ya ha llegado se queda en el stock. Si sigues necesitando esas unidades, hazle otro pedido.</p>
        </div>

        <div class="panel-pie">
            <span><?= icono("alerta", 16) ?> Después no se podrán registrar más recepciones de este pedido.</span>
            <div class="botones">
                <a href="verPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="boton boton-claro">No, volver</a>
                <button type="submit" class="boton"><?= icono("archivar", 16) ?> Sí, cerrar con faltas</button>
            </div>
        </div>
    <?php else: ?>
        <div class="panel-cabecera">
            <h2><?= icono("prohibido", 19) ?> ¿Cancelar el pedido?</h2>
        </div>

        <div class="panel-cuerpo texto-confirmar">
            <p>Vas a cancelar el pedido <strong class="codigo"><?= htmlspecialchars($ped->numero) ?></strong>
               a <strong><?= htmlspecialchars($ped->proveedor_nombre) ?></strong> (<?= euros($ped->total) ?>).</p>
            <p>Todavía no ha llegado nada, así que el stock no cambia. El pedido no se borra: se queda en la lista como "Cancelado".</p>
            <p>Acuérdate de avisar al proveedor de que ya no lo quieres.</p>
        </div>

        <div class="panel-pie">
            <span><?= icono("alerta", 16) ?> Esta acción no se puede deshacer.</span>
            <div class="botones">
                <a href="verPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="boton boton-claro">No, volver</a>
                <button type="submit" class="boton boton-peligro"><?= icono("prohibido", 16) ?> Sí, cancelar</button>
            </div>
        </div>
    <?php endif; ?>
</form>

<?php include __DIR__ . "/pie.php"; ?>
