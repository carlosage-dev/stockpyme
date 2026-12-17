<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="pedidosProveedor.php">Pedidos a proveedor</a> &nbsp;/&nbsp; <?= htmlspecialchars($ped->numero) ?></p>
        <h1>
            Pedido <span class="codigo"><?= htmlspecialchars($ped->numero) ?></span>
            <span class="estado estado-<?= $ped->estado ?>"><?= $ped->textoEstado() ?></span>
        </h1>
        <p class="subtitulo"><?= htmlspecialchars($ped->proveedor_nombre) ?> · <?= date("d/m/Y", strtotime($ped->fecha)) ?> · <?= euros($ped->total) ?></p>
    </div>
    <div class="botones-titulo">
        <!-- PDF: target="_blank" lo abre en una pestaña nueva -->
        <a href="pdfDocumento.php?tipo=compra&id=<?= $ped->id_pedido_proveedor ?>" target="_blank" class="boton boton-claro"><?= icono("documento", 16) ?> Ver PDF</a>
        <a href="pdfDocumento.php?tipo=compra&id=<?= $ped->id_pedido_proveedor ?>&descargar=1" class="boton boton-claro"><?= icono("descargar", 16) ?> Descargar</a>
        <?php if ($ped->esBorrador()): ?>
            <a href="borrarPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="boton boton-borrar"><?= icono("borrar", 16) ?> Borrar</a>
            <a href="editarPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>&cargar=1" class="boton boton-claro"><?= icono("editar", 16) ?> Editar</a>
            <!-- Cambia datos: POST con el token CSRF -->
            <form method="post" action="enviarPedidoProveedor.php" class="form-en-linea">
                <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">
                <input type="hidden" name="id_pedido_proveedor" value="<?= $ped->id_pedido_proveedor ?>">
                <button type="submit" class="boton boton-exito"><?= icono("enviar", 16) ?> Marcar como enviado</button>
            </form>
        <?php endif; ?>
        <?php if ($ped->puedeCancelarse()): ?>
            <a href="cerrarPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>&accion=cancelar" class="boton boton-borrar"><?= icono("prohibido", 16) ?> Cancelar pedido</a>
        <?php endif; ?>
        <?php if ($ped->puedeCerrarse()): ?>
            <a href="cerrarPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>&accion=cerrar" class="boton boton-claro"><?= icono("archivar", 16) ?> Cerrar con faltas</a>
        <?php endif; ?>
        <?php if ($ped->esperandoMercancia()): ?>
            <a href="recibirPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="boton boton-exito"><?= icono("recibir", 16) ?> Registrar recepción</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<?php if ($hayCambiosSinGuardar): ?>
    <div class="aviso-borrador">
        <?= icono("editar") ?> Tienes cambios sin guardar en este pedido.
        <a href="editarPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="boton boton-claro">Seguir editando</a>
    </div>
<?php endif; ?>

<!-- EN QUÉ PUNTO ESTÁ EL PEDIDO -->
<div class="barra-estado">
    <?php if ($ped->esBorrador()): ?>
        <?= icono("editar", 17) ?> Borrador: todavía no se lo has mandado al proveedor.
        <small>Descarga el PDF, mándaselo (por correo, por ejemplo) y pulsa "Marcar como enviado". Después ya no se podrá editar.</small>
    <?php elseif ($ped->estado == "enviado"): ?>
        <?= icono("camion", 17) ?> Enviado al proveedor: esperando la mercancía.
        <small>Cuando llegue, pulsa "Registrar recepción" y entrará en el stock. Si el proveedor no lo va a servir, cancélalo.</small>
    <?php elseif ($ped->estado == "parcial"): ?>
        <?= icono("camion", 17) ?> Recibido en parte: faltan <?= $unidadesPendientes ?> unidades por llegar.
        <small>Registra la recepción cuando llegue el resto. Si ya no va a llegar, ciérralo con faltas.</small>
    <?php elseif ($ped->estado == "recibido"): ?>
        <?= icono("check", 17) ?> Recibido: todo lo pedido ha entrado en el stock.
    <?php elseif ($ped->estado == "cerrado"): ?>
        <?= icono("archivar", 17) ?> Cerrado con faltas: lo recibido entró en el stock y lo que faltaba ya no se espera.
    <?php else: ?>
        <?= icono("prohibido", 17) ?> Cancelado: no llegó nada y el stock no cambió.
    <?php endif; ?>
</div>

<!-- CABECERA: proveedor y datos del documento -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("lista", 19) ?> Datos del pedido</h2>
    </div>
    <div class="panel-cuerpo cabecera-documento">
        <div class="datos-cliente">
            <h4 class="titulo-bloque">Proveedor</h4>
            <strong><a href="fichaProveedor.php?id=<?= $ped->id_proveedor ?>"><?= htmlspecialchars($ped->proveedor_nombre) ?></a></strong><br>
            <span class="codigo"><?= htmlspecialchars($ped->proveedor_cif) ?></span><br>
            <?= $ped->proveedor_contacto != null ? "Contacto: " . htmlspecialchars($ped->proveedor_contacto) . "<br>" : "" ?>
            <?= $ped->proveedor_direccion != null ? htmlspecialchars($ped->proveedor_direccion) . "<br>" : "" ?>
            <?= $ped->proveedor_email != null ? htmlspecialchars($ped->proveedor_email) . "<br>" : "" ?>
            <?= $ped->proveedor_telefono != null ? htmlspecialchars($ped->proveedor_telefono) : "" ?>
        </div>
        <div>
            <h4 class="titulo-bloque">Documento</h4>
            <dl class="datos-ficha">
                <dt>Fecha</dt>
                <dd><?= date("d/m/Y", strtotime($ped->fecha)) ?></dd>
                <dt>Creado</dt>
                <dd><?= date("d/m/Y H:i", strtotime($ped->fecha_creacion)) ?></dd>
            </dl>
        </div>
    </div>
</section>

<!-- LÍNEAS (solo lectura): además de lo pedido, cuánto ha llegado ya -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("paquete", 19) ?> Líneas</h2>
        <span class="contador-panel"><?= count($lineas) ?></span>
    </div>
    <table class="tabla-lineas">
        <tr>
            <th>Código</th>
            <th>Descripción</th>
            <th class="numero">Pedido</th>
            <th class="numero">Recibido</th>
            <th class="numero">Precio</th>
            <th class="numero">Dto</th>
            <th class="numero">Importe</th>
        </tr>
        <?php foreach ($lineas as $linea): ?>
            <?php if ($linea['tipo'] == "observacion"): ?>
                <tr class="fila-observacion">
                    <td><span class="etiqueta-observacion">Nota</span></td>
                    <td colspan="6"><?= htmlspecialchars($linea['descripcion']) ?></td>
                </tr>
            <?php else: ?>
                <tr>
                    <td><span class="codigo"><?= htmlspecialchars($linea['codigo']) ?></span></td>
                    <td class="texto-fuerte"><?= htmlspecialchars($linea['descripcion']) ?></td>
                    <td class="numero"><?= $linea['cantidad'] ?></td>
                    <!-- Verde si ha llegado todo, gris si todavía no ha llegado nada -->
                    <td class="numero <?= $linea['cantidad_recibida'] == $linea['cantidad'] ? 'texto-verde' : ($linea['cantidad_recibida'] == 0 ? 'texto-gris' : '') ?>">
                        <b><?= $linea['cantidad_recibida'] ?></b>
                    </td>
                    <td class="numero"><?= euros($linea['precio_unitario']) ?></td>
                    <td class="numero texto-gris"><?= $linea['descuento'] > 0 ? str_replace(".", ",", (string) (float) $linea['descuento']) . " %" : '' ?></td>
                    <td class="numero"><b><?= euros(importeLinea($linea)) ?></b></td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    </table>
    <div class="panel-cuerpo zona-totales">
        <?php include __DIR__ . "/totalesDocumento.php"; ?>
    </div>
    <?php if ($ped->condiciones != null): ?>
        <div class="condiciones">
            <h4 class="titulo-bloque">Condiciones</h4>
            <p><?= nl2br(htmlspecialchars($ped->condiciones)) ?></p>
        </div>
    <?php endif; ?>
</section>

<!-- RECEPCIONES: cada entrada de stock hecha con este pedido (tabla movimientos, id_pedido_proveedor) -->
<?php if (count($recepciones) > 0): ?>
    <section class="panel">
        <div class="panel-cabecera">
            <h2><?= icono("recibir", 19) ?> Recepciones</h2>
            <span class="contador-panel"><?= count($recepciones) ?></span>
        </div>
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-recepciones">
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th class="numero">Unidades</th>
                    <th>Usuario</th>
                    <th>Observaciones</th>
                </tr>
                <?php foreach ($recepciones as $mov): ?>
                    <tr>
                        <td class="texto-gris"><?= date("d/m/Y H:i", strtotime($mov->fecha)) ?></td>
                        <td>
                            <span class="codigo"><?= htmlspecialchars($mov->codigo) ?></span>
                            <span class="texto-fuerte"><?= htmlspecialchars($mov->nombre) ?></span>
                        </td>
                        <td class="numero texto-verde"><b>+<?= $mov->cantidad ?></b></td>
                        <td><?= htmlspecialchars($mov->usuario == null ? "" : $mov->usuario) ?></td>
                        <td class="texto-gris"><?= htmlspecialchars($mov->observaciones == null ? "" : $mov->observaciones) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
