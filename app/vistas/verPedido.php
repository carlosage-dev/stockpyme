<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="pedidos.php">Pedidos</a> &nbsp;/&nbsp; <?= htmlspecialchars($ped->numero) ?></p>
        <h1>
            Pedido <span class="codigo"><?= htmlspecialchars($ped->numero) ?></span>
            <span class="estado estado-<?= $ped->estado ?>"><?= $ped->textoEstado() ?></span>
        </h1>
        <p class="subtitulo"><?= htmlspecialchars($ped->cliente_nombre) ?> · <?= date("d/m/Y", strtotime($ped->fecha)) ?> · <?= euros($ped->total) ?></p>
    </div>
    <div class="botones-titulo">
        <!-- PDF: target="_blank" lo abre en una pestaña nueva -->
        <a href="pdfDocumento.php?tipo=pedido&id=<?= $ped->id_pedido_cliente ?>" target="_blank" class="boton boton-claro"><?= icono("documento", 16) ?> Ver PDF</a>
        <a href="pdfDocumento.php?tipo=pedido&id=<?= $ped->id_pedido_cliente ?>&descargar=1" class="boton boton-claro"><?= icono("descargar", 16) ?> Descargar</a>
        <?php if ($ped->estaPendiente()): ?>
            <a href="borrarPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-borrar"><?= icono("borrar", 16) ?> Borrar</a>
            <a href="cancelarPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-borrar"><?= icono("prohibido", 16) ?> Cancelar</a>
            <a href="editarPedido.php?id=<?= $ped->id_pedido_cliente ?>&cargar=1" class="boton boton-claro"><?= icono("editar", 16) ?> Editar</a>
        <?php endif; ?>
        <?php if ($ped->puedeServirse()): ?>
            <a href="servirPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-exito"><?= icono("enviar", 16) ?> Servir</a>
        <?php endif; ?>
        <?php if ($ped->puedeFacturarse()): ?>
            <a href="crearFactura.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-exito"><?= icono("factura", 16) ?> Crear factura</a>
        <?php elseif ($ped->id_factura != null): ?>
            <a href="verFactura.php?id=<?= $ped->id_factura ?>" class="boton"><?= icono("factura", 16) ?> Ver factura</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<?php if ($hayCambiosSinGuardar): ?>
    <div class="aviso-borrador">
        <?= icono("editar") ?> Tienes cambios sin guardar en este pedido.
        <a href="editarPedido.php?id=<?= $ped->id_pedido_cliente ?>" class="boton boton-claro">Seguir editando</a>
    </div>
<?php endif; ?>

<!-- EN QUÉ PUNTO ESTÁ EL PEDIDO -->
<div class="barra-estado">
    <?php if ($ped->estado == "pendiente"): ?>
        <?= icono("carrito", 17) ?> Pendiente: todavía no ha salido nada del almacén.
        <small>Cuando prepares la mercancía, pulsa "Servir" y saldrá del stock. Si el cliente ya no lo quiere, cancélalo.</small>
    <?php elseif ($ped->estado == "parcial"): ?>
        <?= icono("carrito", 17) ?> Servido en parte: faltan <?= $unidadesPendientes ?> unidades por entregar.
        <small>Pulsa "Servir" cuando tengas el resto en el almacén.</small>
    <?php elseif ($ped->estado == "servido"): ?>
        <?= icono("check", 17) ?> Servido: todo lo pedido está entregado.
        <?php if ($ped->id_factura != null): ?>
            Facturado en la factura <a href="verFactura.php?id=<?= $ped->id_factura ?>" class="codigo"><?= htmlspecialchars($ped->numero_factura) ?></a>
        <?php else: ?>
            <small>Ya puedes hacer la factura con "Crear factura".</small>
        <?php endif; ?>
    <?php else: ?>
        <?= icono("prohibido", 17) ?> Cancelado: no salió nada del almacén y el stock no cambió.
    <?php endif; ?>
</div>

<!-- ORIGEN: de qué presupuesto viene, o si es un pedido directo -->
<div class="barra-estado">
    <?php if ($ped->vieneDePresupuesto()): ?>
        <?= icono("documento", 17) ?> Viene del presupuesto
        <a href="verPresupuesto.php?id=<?= $ped->id_presupuesto ?>" class="codigo"><?= htmlspecialchars($ped->numero_presupuesto) ?></a>
        <?php if ($ped->estaPendiente()): ?>
            <small>(si borras este pedido, el presupuesto vuelve a poder enviarse a pedido)</small>
        <?php endif; ?>
    <?php else: ?>
        <?= icono("carrito", 17) ?> Pedido directo <small>(hecho sin presupuesto previo)</small>
    <?php endif; ?>
</div>

<!-- CABECERA: cliente y datos del documento -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("carrito", 19) ?> Datos del pedido</h2>
    </div>
    <div class="panel-cuerpo cabecera-documento">
        <?php $doc = $ped; include __DIR__ . "/clienteDocumento.php"; ?>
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

<!-- LÍNEAS (solo lectura) Y TOTALES -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("paquete", 19) ?> Líneas</h2>
        <span class="contador-panel"><?= count($lineas) ?></span>
    </div>
    <?php $conServido = true; include __DIR__ . "/lineasDocumento.php"; ?>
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

<!-- SALIDAS: cada salida de stock hecha con este pedido (tabla movimientos, id_pedido_cliente) -->
<?php if (count($salidas) > 0): ?>
    <section class="panel">
        <div class="panel-cabecera">
            <h2><?= icono("enviar", 19) ?> Entregas</h2>
            <span class="contador-panel"><?= count($salidas) ?></span>
        </div>
        <div class="tabla-scroll">
            <table class="tabla-fija tabla-salidas">
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th class="numero">Unidades</th>
                    <th>Usuario</th>
                    <th>Observaciones</th>
                </tr>
                <?php foreach ($salidas as $mov): ?>
                    <tr>
                        <td class="texto-gris"><?= date("d/m/Y H:i", strtotime($mov->fecha)) ?></td>
                        <td>
                            <span class="codigo"><?= htmlspecialchars($mov->codigo) ?></span>
                            <span class="texto-fuerte"><?= htmlspecialchars($mov->nombre) ?></span>
                        </td>
                        <td class="numero texto-rojo"><b>−<?= $mov->cantidad ?></b></td>
                        <td><?= htmlspecialchars($mov->usuario == null ? "" : $mov->usuario) ?></td>
                        <td class="texto-gris"><?= htmlspecialchars($mov->observaciones == null ? "" : $mov->observaciones) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php include __DIR__ . "/pie.php"; ?>
