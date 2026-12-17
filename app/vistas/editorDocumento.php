<?php
// EDITOR COMÚN para presupuestos, pedidos de cliente y pedidos a proveedor.
// El controlador prepara $editor con lo que cambia de uno a otro:
//   "documento"   => "presupuesto", "pedido" o "pedido a proveedor" (se usa en los textos)
//   "numero"      => null al crear uno nuevo; "PTTO-0001/2026" al editar
//   "urlVolver"   => a dónde lleva el enlace "← Volver"
//   "textoVolver" => texto de ese enlace
//   "conValidez"  => true si se pide la validez en días (solo presupuestos)
//   "aviso"       => (opcional) mensaje informativo arriba del editor
$editando = ($editor['numero'] != null);
$documento = $editor['documento'];
$esCompra = esCompra($borrador);    // pedido a proveedor: proveedor en vez de cliente y sin líneas libres
$aviso = $editor['aviso'] ?? "";
include __DIR__ . "/cabecera.php";
?>

<div class="titulo-pagina">
    <div>
        <p class="miga">
            <?php if ($esCompra): ?>
                Compras &nbsp;/&nbsp; <a href="pedidosProveedor.php">Pedidos a proveedor</a>
            <?php else: ?>
                Ventas &nbsp;/&nbsp; <?= $documento == "presupuesto" ? '<a href="presupuestos.php">Presupuestos</a>' : '<a href="pedidos.php">Pedidos</a>' ?>
            <?php endif; ?>
            &nbsp;/&nbsp; <?= $editando ? "Editar" : "Nuevo" ?>
        </p>
        <?php if ($editando): ?>
            <h1>Editar <?= $documento ?> <span class="codigo"><?= htmlspecialchars($editor['numero']) ?></span> <span class="estado estado-borrador">Cambios sin guardar</span></h1>
        <?php else: ?>
            <h1>Nuevo <?= $documento ?> <span class="estado estado-borrador">Sin guardar</span></h1>
        <?php endif; ?>
        <p class="subtitulo">Elige el <?= $esCompra ? "proveedor" : "cliente" ?>, rellena los datos y añade las líneas. No se guarda nada hasta que pulses "Guardar".</p>
    </div>
    <div class="botones-titulo">
        <a href="<?= $editor['urlVolver'] ?>" class="boton boton-claro"><?= icono("volver", 16) ?> <?= $editor['textoVolver'] ?></a>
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

<?php if ($aviso != ""): ?>
    <div class="ok ancho-editor"><?= icono("info") ?> <?= htmlspecialchars($aviso) ?></div>
<?php endif; ?>

<!-- UN SOLO FORMULARIO para todo el documento. Cada botón envía su "accion" (name="accion" value="...")
     y el controlador guarda primero todo lo escrito y después hace lo que pide el botón -->
<form method="post" class="editor-documento ancho-editor">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <!-- Botón invisible y PRIMERO del formulario: es el que "pulsa" el navegador al dar a Enter
         en un campo de texto. Sin él, Enter pulsaría el primer botón que encuentre (¡quizá un "Quitar"!) -->
    <button type="submit" name="accion" value="intro" class="boton-intro" tabindex="-1">Intro</button>

    <?php if ($esCompra): ?>
    <!-- ===================== 1. PROVEEDOR (pedidos a proveedor) ===================== -->
    <section class="panel" id="proveedor">
        <div class="panel-cabecera">
            <h2><span class="paso">1</span> Proveedor</h2>
        </div>

        <div class="panel-cuerpo">
            <?php if ($borrador['id_proveedor'] != null): ?>
                <div class="cliente-elegido">
                    <div>
                        <strong><?= htmlspecialchars($borrador['proveedor_nombre']) ?></strong>
                        <span class="etiqueta-empresa"><?= icono("camion", 14) ?> Proveedor</span><br>
                        <small>
                            <?= htmlspecialchars($borrador['proveedor_cif']) ?>
                            <?= $borrador['proveedor_contacto'] != "" ? " · " . htmlspecialchars($borrador['proveedor_contacto']) : "" ?>
                            <?= $borrador['proveedor_email'] != "" ? " · " . htmlspecialchars($borrador['proveedor_email']) : "" ?>
                        </small>
                    </div>
                    <button type="submit" name="accion" value="cambiar_proveedor" class="boton boton-claro boton-pequeno"><?= icono("recalcular", 15) ?> Cambiar proveedor</button>
                </div>
            <?php else: ?>
                <!-- A un proveedor solo se le pide si está registrado (el pedido se enlaza con él) -->
                <div class="fila-anadir">
                    <div class="campo-busqueda campo-flexible">
                        <?= icono("buscar") ?>
                        <input type="text" name="buscar_proveedor" list="lista-proveedores" autocomplete="off"
                               placeholder="Busca el proveedor por nombre o CIF" value="<?= htmlspecialchars($nuevo['buscar_proveedor']) ?>">
                    </div>
                    <button type="submit" name="accion" value="elegir_proveedor" class="boton boton-suave boton-alto">Usar este proveedor</button>
                </div>
                <p class="separador-o">¿No está en la lista? Dalo de alta en <a href="nuevoProveedor.php">Proveedores</a> (este pedido no se pierde)</p>
            <?php endif; ?>
        </div>
    </section>
    <?php else: ?>
    <!-- ===================== 1. CLIENTE ===================== -->
    <section class="panel" id="cliente">
        <div class="panel-cabecera">
            <h2><span class="paso">1</span> Cliente</h2>
        </div>

        <div class="panel-cuerpo">
            <?php if ($borrador['id_cliente'] != null): ?>
                <!-- Cliente registrado: sus datos se copian y no se editan aquí -->
                <div class="cliente-elegido">
                    <div>
                        <strong><?= htmlspecialchars($borrador['cliente_nombre']) ?></strong>
                        <span class="etiqueta-empresa"><?= icono("check", 14) ?> Cliente registrado</span><br>
                        <small>
                            <?= $borrador['cliente_nif'] != "" ? htmlspecialchars($borrador['cliente_nif']) . " · " : "" ?>
                            <?= htmlspecialchars($borrador['cliente_direccion']) ?>
                            <?= $borrador['cliente_email'] != "" ? " · " . htmlspecialchars($borrador['cliente_email']) : "" ?>
                        </small>
                    </div>
                    <button type="submit" name="accion" value="cambiar_cliente" class="boton boton-claro boton-pequeno"><?= icono("recalcular", 15) ?> Cambiar cliente</button>
                </div>
            <?php else: ?>
                <div class="fila-anadir">
                    <div class="campo-busqueda campo-flexible">
                        <?= icono("buscar") ?>
                        <input type="text" name="buscar_cliente" list="lista-clientes" autocomplete="off"
                               placeholder="Busca un cliente registrado por nombre o NIF" value="<?= htmlspecialchars($nuevo['buscar_cliente']) ?>">
                    </div>
                    <button type="submit" name="accion" value="elegir_cliente" class="boton boton-suave boton-alto">Usar este cliente</button>
                </div>

                <p class="separador-o">o escribe los datos de un cliente que no está registrado</p>

                <div class="rejilla-campos">
                    <div class="campo">
                        <span class="etiqueta-campo">Tipo</span>
                        <div class="opciones-radio">
                            <label><input type="radio" name="cliente_tipo" value="particular" <?= $borrador['cliente_tipo'] == "particular" ? 'checked' : '' ?>> <?= icono("persona", 16) ?> Particular</label>
                            <label><input type="radio" name="cliente_tipo" value="empresa" <?= $borrador['cliente_tipo'] == "empresa" ? 'checked' : '' ?>> <?= icono("empresa", 16) ?> Empresa</label>
                        </div>
                    </div>
                    <div class="campo">
                        <label for="cliente_nombre">Nombre <span class="obligatorio">*</span></label>
                        <input type="text" name="cliente_nombre" id="cliente_nombre" maxlength="150" placeholder="Ej: Cliente de mostrador"
                               value="<?= htmlspecialchars($borrador['cliente_nombre']) ?>">
                    </div>
                    <div class="campo">
                        <label for="cliente_nif">NIF / CIF</label>
                        <input type="text" name="cliente_nif" id="cliente_nif" maxlength="15" value="<?= htmlspecialchars($borrador['cliente_nif']) ?>">
                    </div>
                    <div class="campo">
                        <label for="cliente_telefono">Teléfono</label>
                        <input type="text" name="cliente_telefono" id="cliente_telefono" maxlength="20" value="<?= htmlspecialchars($borrador['cliente_telefono']) ?>">
                    </div>
                    <div class="campo">
                        <label for="cliente_email">Email</label>
                        <input type="text" name="cliente_email" id="cliente_email" maxlength="150" value="<?= htmlspecialchars($borrador['cliente_email']) ?>">
                    </div>
                    <div class="campo">
                        <label for="cliente_direccion">Dirección</label>
                        <input type="text" name="cliente_direccion" id="cliente_direccion" maxlength="255" value="<?= htmlspecialchars($borrador['cliente_direccion']) ?>">
                    </div>
                </div>

                <!-- El aviso para registrar al cliente -->
                <label class="aviso-registrar">
                    <input type="checkbox" name="registrar_cliente" <?= $borrador['registrar_cliente'] ? 'checked' : '' ?>>
                    <?= icono("alerta", 17) ?>
                    <span>Este cliente no está en la base de datos. <strong>Guardarlo también en Clientes</strong> al guardar el <?= $documento ?></span>
                </label>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ===================== 2. DATOS DEL DOCUMENTO ===================== -->
    <section class="panel">
        <div class="panel-cabecera">
            <h2><span class="paso">2</span> Datos del <?= $documento ?></h2>
        </div>
        <div class="panel-cuerpo rejilla-campos">
            <div class="campo">
                <label for="fecha">Fecha <span class="obligatorio">*</span></label>
                <input type="date" name="fecha" id="fecha" value="<?= htmlspecialchars($borrador['fecha']) ?>">
            </div>
            <?php if ($editor['conValidez']): ?>
                <div class="campo">
                    <label for="validez_dias">Válido durante (días) <span class="obligatorio">*</span></label>
                    <input type="text" name="validez_dias" id="validez_dias" value="<?= htmlspecialchars($borrador['validez_dias']) ?>">
                </div>
            <?php endif; ?>
            <div class="campo campo-completo">
                <label for="condiciones">Condiciones (forma de pago, plazo de entrega...)</label>
                <textarea name="condiciones" id="condiciones" rows="2"><?= htmlspecialchars($borrador['condiciones']) ?></textarea>
            </div>
        </div>
    </section>

    <!-- ===================== 3. LÍNEAS ===================== -->
    <section class="panel" id="lineas">
        <div class="panel-cabecera">
            <h2><span class="paso">3</span> Líneas</h2>
            <span class="contador-panel"><?= count($borrador['lineas']) ?></span>
        </div>

        <?php if (count($borrador['lineas']) == 0): ?>
            <div class="vacio"><p>Todavía no hay líneas.</p>Añade <?= $esCompra ? "productos" : "productos, líneas libres" ?> u observaciones aquí abajo.</div>
        <?php else: ?>
            <table class="tabla-lineas">
                <tr>
                    <th>#</th>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th class="numero">Cantidad</th>
                    <th class="numero">Precio €</th>
                    <th class="numero">Dto %</th>
                    <th class="numero">Importe</th>
                    <th></th>
                </tr>
                <?php foreach ($borrador['lineas'] as $i => $linea): ?>
                    <tr class="<?= $linea['tipo'] == "observacion" ? 'fila-observacion' : '' ?>">
                        <td class="texto-gris"><?= $i + 1 ?></td>
                        <?php if ($linea['tipo'] == "observacion"): ?>
                            <td><span class="etiqueta-observacion">Nota</span></td>
                            <td colspan="5" class="celda-ancha">
                                <input type="text" name="descripcion[<?= $i ?>]" maxlength="255" class="campo-descripcion"
                                       value="<?= htmlspecialchars($linea['descripcion']) ?>">
                            </td>
                        <?php else: ?>
                            <td>
                                <?php if ($linea['tipo'] == "producto"): ?>
                                    <span class="codigo"><?= htmlspecialchars($linea['codigo']) ?></span>
                                <?php else: ?>
                                    <span class="etiqueta-libre">Libre</span>
                                <?php endif; ?>
                            </td>
                            <td class="celda-ancha"><input type="text" name="descripcion[<?= $i ?>]" maxlength="255" class="campo-descripcion"
                                       value="<?= htmlspecialchars($linea['descripcion']) ?>"></td>
                            <td class="numero"><input type="text" name="cantidad[<?= $i ?>]" class="campo-numero"
                                       value="<?= htmlspecialchars($linea['cantidad']) ?>"></td>
                            <td class="numero"><input type="text" name="precio[<?= $i ?>]" class="campo-numero"
                                       value="<?= htmlspecialchars($linea['precio_unitario']) ?>"></td>
                            <td class="numero"><input type="text" name="descuento[<?= $i ?>]" class="campo-numero campo-corto"
                                       value="<?= htmlspecialchars($linea['descuento']) ?>"></td>
                            <td class="numero"><b><?= euros(importeLinea($linea)) ?></b></td>
                        <?php endif; ?>
                        <!-- Botones de la línea: su "accion" lleva la posición (subir-0, quitar-2...) -->
                        <td class="botones-linea">
                            <button type="submit" name="accion" value="subir-<?= $i ?>" title="Subir" aria-label="Subir línea <?= $i + 1 ?>" <?= $i == 0 ? 'disabled' : '' ?>><?= icono("arriba", 16) ?></button>
                            <button type="submit" name="accion" value="bajar-<?= $i ?>" title="Bajar" aria-label="Bajar línea <?= $i + 1 ?>" <?= $i == count($borrador['lineas']) - 1 ? 'disabled' : '' ?>><?= icono("abajo", 16) ?></button>
                            <button type="submit" name="accion" value="quitar-<?= $i ?>" title="Quitar" aria-label="Quitar línea <?= $i + 1 ?>" class="quitar"><?= icono("cerrar", 16) ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>

        <div class="panel-cuerpo">
            <?php if (count($borrador['lineas']) > 0): ?>
                <div class="zona-totales">
                    <?php include __DIR__ . "/totalesDocumento.php"; ?>
                </div>
                <p class="nota-recalcular">
                    Si cambias cantidades, precios o descuentos, pulsa
                    <button type="submit" name="accion" value="actualizar" class="boton-secundario"><?= icono("recalcular", 15) ?> Recalcular</button>
                    para ver los importes nuevos (también se recalculan al guardar).
                </p>
            <?php endif; ?>

            <!-- AÑADIR LÍNEAS -->
            <div class="anadir-lineas">
                <div class="fila-anadir">
                    <span class="etiqueta-fila"><?= icono("paquete", 17) ?> Producto</span>
                    <div class="campo-busqueda campo-flexible">
                        <?= icono("buscar") ?>
                        <input type="text" name="producto" list="lista-productos" autocomplete="off"
                               placeholder="Escribe código o descripción y elige de la lista" value="<?= htmlspecialchars($nuevo['producto']) ?>">
                    </div>
                    <input type="text" name="cantidad_producto" class="campo-numero campo-corto" title="Cantidad" aria-label="Cantidad"
                           value="<?= htmlspecialchars($nuevo['cantidad_producto']) ?>">
                    <button type="submit" name="accion" value="anadir_producto" class="boton boton-claro boton-alto"><?= icono("mas", 16) ?> Añadir producto</button>
                </div>
                <?php if (!$esCompra): ?>
                <div class="fila-anadir">
                    <span class="etiqueta-fila"><?= icono("herramienta", 17) ?> Línea libre</span>
                    <input type="text" name="libre_descripcion" maxlength="255" class="campo-flexible"
                           placeholder="Concepto: mano de obra, desplazamiento..." value="<?= htmlspecialchars($nuevo['libre_descripcion']) ?>">
                    <input type="text" name="libre_cantidad" class="campo-numero campo-corto" placeholder="Cant." aria-label="Cantidad"
                           value="<?= htmlspecialchars($nuevo['libre_cantidad']) ?>">
                    <input type="text" name="libre_precio" class="campo-numero campo-corto" placeholder="Precio" aria-label="Precio"
                           value="<?= htmlspecialchars($nuevo['libre_precio']) ?>">
                    <button type="submit" name="accion" value="anadir_libre" class="boton boton-claro boton-alto"><?= icono("mas", 16) ?> Añadir línea libre</button>
                </div>
                <?php endif; ?>
                <div class="fila-anadir">
                    <span class="etiqueta-fila"><?= icono("nota", 17) ?> Observación</span>
                    <input type="text" name="observacion" maxlength="255" class="campo-flexible"
                           placeholder="Ej: Cuadro eléctrico de la planta baja:" value="<?= htmlspecialchars($nuevo['observacion']) ?>">
                    <button type="submit" name="accion" value="anadir_observacion" class="boton boton-claro boton-alto"><?= icono("mas", 16) ?> Añadir observación</button>
                </div>
                <small>Las líneas nuevas se añaden al final; con las flechas de cada línea las colocas donde quieras.</small>
            </div>
        </div>
    </section>

    <!-- GUARDAR: barra que se queda pegada abajo mientras bajas por el editor -->
    <div class="barra-guardar">
        <?php if ($editando): ?>
            <button type="submit" name="accion" value="descartar" class="boton-secundario enlace-peligro">Cancelar cambios</button>
            <button type="submit" name="accion" value="guardar" class="boton boton-grande"><?= icono("guardar", 18) ?> Guardar cambios</button>
        <?php else: ?>
            <button type="submit" name="accion" value="descartar" class="boton-secundario enlace-peligro">Descartar este <?= $documento ?></button>
            <button type="submit" name="accion" value="guardar" class="boton boton-grande"><?= icono("guardar", 18) ?> Guardar <?= $documento ?></button>
        <?php endif; ?>
    </div>
</form>

<!-- SUGERENCIAS PARA LOS BUSCADORES -->
<?php if ($esCompra): ?>
    <datalist id="lista-proveedores">
        <?php foreach ($tproveedores as $prov): ?>
            <option value="<?= htmlspecialchars("#" . $prov->id_proveedor . " | " . $prov->nombre . " (" . $prov->cif . ")") ?>"></option>
        <?php endforeach; ?>
    </datalist>
<?php else: ?>
    <datalist id="lista-clientes">
        <?php foreach ($tclientes as $cli): ?>
            <option value="<?= htmlspecialchars("#" . $cli->id_cliente . " | " . $cli->nombre . ($cli->nif != null ? " (" . $cli->nif . ")" : "")) ?>"></option>
        <?php endforeach; ?>
    </datalist>
<?php endif; ?>
<datalist id="lista-productos">
    <?php foreach ($tproductos as $pro): ?>
        <!-- En los pedidos a proveedor se enseña el precio de compra y el mínimo (para saber cuánto pedir) -->
        <?php if ($esCompra): ?>
            <option value="<?= htmlspecialchars($pro->codigo . " | " . $pro->nombre . " (compra " . euros($pro->precio_compra) . ", stock: " . $pro->stock . ", mínimo: " . $pro->stock_minimo . ")") ?>"></option>
        <?php else: ?>
            <option value="<?= htmlspecialchars($pro->codigo . " | " . $pro->nombre . " (" . euros($pro->precio_venta) . ", stock: " . $pro->stock . ")") ?>"></option>
        <?php endif; ?>
    <?php endforeach; ?>
</datalist>

<?php include __DIR__ . "/pie.php"; ?>
