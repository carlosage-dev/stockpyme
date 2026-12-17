<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="pedidosProveedor.php">Pedidos a proveedor</a> &nbsp;/&nbsp;
           <a href="verPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>"><?= htmlspecialchars($ped->numero) ?></a> &nbsp;/&nbsp; Recepción</p>
        <h1>Registrar recepción <span class="codigo"><?= htmlspecialchars($ped->numero) ?></span></h1>
        <p class="subtitulo"><?= htmlspecialchars($ped->proveedor_nombre) ?> · Escribe en "Llega ahora" lo que ha llegado de verdad. Por defecto está puesto todo lo que falta.</p>
    </div>
    <div class="botones-titulo">
        <a href="verPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="boton boton-claro"><?= icono("volver", 16) ?> Volver al pedido</a>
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

<!-- Cambia datos (stock y movimientos): POST con el token CSRF -->
<form method="post" class="panel ancho-editor">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <div class="panel-cabecera">
        <h2><?= icono("recibir", 19) ?> ¿Qué ha llegado?</h2>
        <span class="contador-panel"><?= count($pendientes) ?></span>
        <div class="panel-cabecera-extra">
            <!-- Si solo ha llegado una parte pequeña, es más cómodo empezar con todo a 0 -->
            <a href="recibirPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>&vacio=1" class="boton boton-claro boton-pequeno">Empezar con todo a 0</a>
        </div>
    </div>

    <div class="tabla-scroll">
        <table class="tabla-fija tabla-lineas tabla-recepcion">
            <tr>
                <th>Código</th>
                <th>Descripción</th>
                <th class="numero">Pedido</th>
                <th class="numero">Ya recibido</th>
                <th class="numero">Falta</th>
                <th class="numero">Llega ahora</th>
            </tr>
            <?php foreach ($pendientes as $linea): ?>
                <tr>
                    <td><span class="codigo"><?= htmlspecialchars($linea['codigo']) ?></span></td>
                    <td class="texto-fuerte"><?= htmlspecialchars($linea['descripcion']) ?></td>
                    <td class="numero"><?= $linea['cantidad'] ?></td>
                    <td class="numero <?= $linea['cantidad_recibida'] == 0 ? 'texto-gris' : '' ?>"><?= $linea['cantidad_recibida'] ?></td>
                    <td class="numero"><b><?= $linea['falta'] ?></b></td>
                    <!-- llega[id_linea]: en PHP llega como un array $_POST['llega'] con el id de cada línea como clave -->
                    <td class="numero">
                        <input type="text" inputmode="numeric" name="llega[<?= $linea['id_linea'] ?>]" class="campo-numero"
                               value="<?= htmlspecialchars($llegan[$linea['id_linea']]) ?>"
                               aria-label="Unidades de <?= htmlspecialchars($linea['codigo']) ?> que llegan ahora">
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="panel-cuerpo">
        <div class="campo campo-albaran">
            <label for="albaran">Nº de albarán del proveedor <span class="texto-gris">(opcional)</span></label>
            <input type="text" name="albaran" id="albaran" maxlength="100" placeholder="Ej: ALB-2026-0457" value="<?= htmlspecialchars($albaran) ?>">
            <small class="texto-gris">Se guarda en las observaciones de cada entrada, para saber con qué papel llegó la mercancía.</small>
        </div>
    </div>

    <div class="panel-pie">
        <span><?= icono("info", 16) ?> Cada línea con más de 0 crea una entrada en Movimientos y sube el stock. Si llega menos de lo que falta, el pedido queda "Recibido en parte".</span>
        <div class="botones">
            <a href="verPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton boton-exito"><?= icono("recibir", 17) ?> Registrar entrada en el stock</button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
