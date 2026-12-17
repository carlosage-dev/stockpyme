<?php include __DIR__ . "/cabecera.php"; ?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Compras &nbsp;/&nbsp; <a href="proveedores.php">Proveedores</a> &nbsp;/&nbsp; Ficha</p>
        <h1><?= htmlspecialchars($prov->nombre) ?></h1>
        <p class="subtitulo">Proveedor desde el <?= date("d/m/Y", strtotime($prov->fecha_alta)) ?></p>
    </div>
    <div class="botones-titulo">
        <a href="editarProveedor.php?id=<?= $prov->id_proveedor ?>" class="boton boton-claro"><?= icono("editar", 16) ?> Editar</a>
        <a href="borrarProveedor.php?id=<?= $prov->id_proveedor ?>" class="boton boton-borrar"><?= icono("borrar", 16) ?> Borrar</a>
        <a href="nuevoPedidoProveedor.php?proveedor=<?= $prov->id_proveedor ?>" class="boton"><?= icono("mas") ?> Nuevo pedido</a>
    </div>
</div>

<?php if ($mensaje != ""): ?>
    <div class="ok"><?= icono("check") ?> <?= $mensaje ?></div>
<?php endif; ?>

<!-- AVISO: productos suyos por debajo del mínimo, con botón para preparar el pedido -->
<?php if ($bajoMinimo > 0): ?>
    <div class="banner-aviso" role="status">
        <span class="banner-icono"><?= icono("alerta") ?></span>
        <div>
            <div class="banner-titulo"><?= $bajoMinimo == 1 ? "1 producto suyo está" : $bajoMinimo . " productos suyos están" ?> por debajo del stock mínimo</div>
            <div class="banner-texto">Prepara un pedido con ellos: la cantidad se calcula sola y la puedes cambiar antes de guardar.</div>
        </div>
        <a href="nuevoPedidoProveedor.php?bajo_minimo=<?= $prov->id_proveedor ?>" class="boton boton-claro a-la-derecha"><?= icono("carrito", 16) ?> Pedir lo que falta</a>
    </div>
<?php endif; ?>

<!-- RESUMEN -->
<div class="tarjetas">
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("lista", 17) ?></span> Pedidos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= count($tpedidos) ?></span>
            <span class="tarjeta-texto">pedidos hechos a este proveedor</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono tarjeta-icono-ambar"><?= icono("camion", 17) ?></span> Esperando mercancía</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= $esperandoMercancia ?></span>
            <span class="tarjeta-texto">pedidos enviados sin recibir del todo</span>
        </div>
    </div>
    <div class="tarjeta">
        <div class="tarjeta-cabecera"><span class="tarjeta-icono"><?= icono("paquete", 17) ?></span> Productos</div>
        <div class="tarjeta-cuerpo">
            <span class="tarjeta-numero"><?= count($tproductos) ?></span>
            <span class="tarjeta-texto">lo tienen como proveedor habitual</span>
        </div>
    </div>
</div>

<!-- DATOS DEL PROVEEDOR -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("camion", 19) ?> Datos del proveedor</h2>
    </div>
    <div class="panel-cuerpo">
        <dl class="datos-ficha">
            <dt>CIF / NIF</dt>
            <dd><span class="codigo"><?= htmlspecialchars($prov->cif) ?></span></dd>
            <dt>Contacto</dt>
            <dd><?= $prov->contacto != null ? htmlspecialchars($prov->contacto) : '<small>-</small>' ?></dd>
            <dt>Email</dt>
            <dd><?= $prov->email != null ? htmlspecialchars($prov->email) : '<small>-</small>' ?></dd>
            <dt>Teléfono</dt>
            <dd><?= $prov->telefono != null ? htmlspecialchars($prov->telefono) : '<small>-</small>' ?></dd>
            <dt>Dirección</dt>
            <dd><?= $prov->direccion != null ? htmlspecialchars($prov->direccion) : '<small>-</small>' ?></dd>
        </dl>
    </div>
</section>

<!-- PEDIDOS -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("lista", 19) ?> Pedidos</h2>
        <span class="contador-panel"><?= count($tpedidos) ?></span>
    </div>
    <?php if (count($tpedidos) == 0): ?>
        <div class="vacio"><p>Todavía no le has hecho ningún pedido.</p></div>
    <?php else: ?>
        <table>
            <tr>
                <th>Número</th>
                <th>Fecha</th>
                <th>Estado</th>
                <th class="numero">Total</th>
            </tr>
            <?php foreach ($tpedidos as $ped): ?>
                <tr>
                    <td><a href="verPedidoProveedor.php?id=<?= $ped->id_pedido_proveedor ?>" class="codigo"><?= htmlspecialchars($ped->numero) ?></a></td>
                    <td class="texto-gris"><?= date("d/m/Y", strtotime($ped->fecha)) ?></td>
                    <td><span class="estado estado-<?= $ped->estado ?>"><?= $ped->textoEstado() ?></span></td>
                    <td class="numero"><b><?= euros($ped->total) ?></b></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>

<!-- PRODUCTOS QUE NOS SUMINISTRA -->
<section class="panel">
    <div class="panel-cabecera">
        <h2><?= icono("paquete", 19) ?> Productos que le compras</h2>
        <span class="contador-panel"><?= count($tproductos) ?></span>
    </div>
    <?php if (count($tproductos) == 0): ?>
        <div class="vacio"><p>Ningún producto lo tiene como proveedor habitual.</p>Se elige al crear o editar un producto.</div>
    <?php else: ?>
        <table>
            <tr>
                <th>Código</th>
                <th>Nombre</th>
                <th class="numero">Precio compra</th>
                <th class="numero">Stock</th>
                <th class="numero">Mínimo</th>
                <th>Estado</th>
            </tr>
            <?php foreach ($tproductos as $pro): ?>
                <tr class="<?= $pro->bajoMinimo() ? 'bajo-minimo' : '' ?>">
                    <td><span class="codigo"><?= htmlspecialchars($pro->codigo) ?></span></td>
                    <td class="texto-fuerte"><?= htmlspecialchars($pro->nombre) ?></td>
                    <td class="numero"><?= euros($pro->precio_compra) ?></td>
                    <td class="numero"><b class="<?= $pro->bajoMinimo() ? 'texto-rojo' : '' ?>"><?= $pro->stock ?></b></td>
                    <td class="numero texto-gris"><?= $pro->stock_minimo ?></td>
                    <td>
                        <?php if ($pro->bajoMinimo()): ?>
                            <span class="aviso">Bajo mínimo</span>
                        <?php else: ?>
                            <span class="estado estado-correcto">Correcto</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>

<?php include __DIR__ . "/pie.php"; ?>
