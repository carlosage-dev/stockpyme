<?php
// EDITOR COMÚN para presupuestos y pedidos de cliente.
// El controlador prepara $editor con lo que cambia de uno a otro:
//   "documento"   => "presupuesto" o "pedido" (se usa en los textos)
//   "numero"      => null al crear uno nuevo; "PTTO-0001/2026" al editar
//   "urlVolver"   => a dónde lleva el enlace "← Volver"
//   "textoVolver" => texto de ese enlace
//   "conValidez"  => true si se pide la validez en días (solo presupuestos)
$editando = ($editor['numero'] != null);
$documento = $editor['documento'];
include __DIR__ . "/cabecera.php";
?>

<div class="titulo-pagina">
    <?php if ($editando): ?>
        <h2>Editar <?= $documento ?> <span class="codigo"><?= htmlspecialchars($editor['numero']) ?></span> <span class="estado estado-borrador">Cambios sin guardar</span></h2>
    <?php else: ?>
        <h2>Nuevo <?= $documento ?> <span class="estado estado-borrador">Sin guardar</span></h2>
    <?php endif; ?>
    <a href="<?= $editor['urlVolver'] ?>">← <?= $editor['textoVolver'] ?></a>
</div>

<?php if (count($errores) > 0): ?>
    <div class="error">
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- UN SOLO FORMULARIO para todo el documento. Cada botón envía su "accion" (name="accion" value="...")
     y el controlador guarda primero todo lo escrito y después hace lo que pide el botón -->
<form method="post" class="editor-documento">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <!-- Botón invisible y PRIMERO del formulario: es el que "pulsa" el navegador al dar a Enter
         en un campo de texto. Sin él, Enter pulsaría el primer botón que encuentre (¡quizá un "Quitar"!) -->
    <button type="submit" name="accion" value="intro" class="boton-intro" tabindex="-1">Intro</button>

    <!-- ===================== 1. CLIENTE ===================== -->
    <section class="bloque" id="cliente">
        <h3><span class="paso">1</span> Cliente</h3>

        <?php if ($borrador['id_cliente'] != null): ?>
            <!-- Cliente registrado: sus datos se copian y no se editan aquí -->
            <div class="cliente-elegido">
                <div>
                    <strong><?= htmlspecialchars($borrador['cliente_nombre']) ?></strong>
                    <span class="etiqueta-empresa">✔ Cliente registrado</span><br>
                    <small>
                        <?= $borrador['cliente_nif'] != "" ? htmlspecialchars($borrador['cliente_nif']) . " · " : "" ?>
                        <?= htmlspecialchars($borrador['cliente_direccion']) ?>
                        <?= $borrador['cliente_email'] != "" ? " · " . htmlspecialchars($borrador['cliente_email']) : "" ?>
                    </small>
                </div>
                <button type="submit" name="accion" value="cambiar_cliente" class="boton-secundario">Cambiar cliente</button>
            </div>
        <?php else: ?>
            <div class="fila-anadir">
                <input type="text" name="buscar_cliente" list="lista-clientes" autocomplete="off" class="campo-flexible"
                       placeholder="🔍 Busca un cliente registrado por nombre o NIF" value="<?= htmlspecialchars($nuevo['buscar_cliente']) ?>">
                <button type="submit" name="accion" value="elegir_cliente" class="boton">Usar este cliente</button>
            </div>

            <p class="separador-o">o escribe los datos de un cliente que no está registrado</p>

            <div class="rejilla-campos">
                <div class="campo">
                    <label>Tipo</label>
                    <div class="opciones-radio">
                        <label><input type="radio" name="cliente_tipo" value="particular" <?= $borrador['cliente_tipo'] == "particular" ? 'checked' : '' ?>> 👤 Particular</label>
                        <label><input type="radio" name="cliente_tipo" value="empresa" <?= $borrador['cliente_tipo'] == "empresa" ? 'checked' : '' ?>> 🏢 Empresa</label>
                    </div>
                </div>
                <div class="campo">
                    <label for="cliente_nombre">Nombre *</label>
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
                ⚠ Este cliente no está en la base de datos. <strong>Guardarlo también en Clientes</strong> al guardar el <?= $documento ?>
            </label>
        <?php endif; ?>
    </section>

    <!-- ===================== 2. DATOS DEL DOCUMENTO ===================== -->
    <section class="bloque">
        <h3><span class="paso">2</span> Datos del <?= $documento ?></h3>
        <div class="rejilla-campos">
            <div class="campo">
                <label for="fecha">Fecha *</label>
                <input type="date" name="fecha" id="fecha" value="<?= htmlspecialchars($borrador['fecha']) ?>">
            </div>
            <?php if ($editor['conValidez']): ?>
                <div class="campo">
                    <label for="validez_dias">Válido durante (días) *</label>
                    <input type="text" name="validez_dias" id="validez_dias" value="<?= htmlspecialchars($borrador['validez_dias']) ?>">
                </div>
            <?php endif; ?>
        </div>
        <div class="campo">
            <label for="condiciones">Condiciones (forma de pago, plazo de entrega...)</label>
            <textarea name="condiciones" id="condiciones" rows="2"><?= htmlspecialchars($borrador['condiciones']) ?></textarea>
        </div>
    </section>

    <!-- ===================== 3. LÍNEAS ===================== -->
    <section class="bloque" id="lineas">
        <h3><span class="paso">3</span> Líneas</h3>

        <?php if (count($borrador['lineas']) == 0): ?>
            <div class="vacio"><p>Todavía no hay líneas. Añade productos, líneas libres u observaciones aquí abajo.</p></div>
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
                        <td><?= $i + 1 ?></td>
                        <?php if ($linea['tipo'] == "observacion"): ?>
                            <td><span class="etiqueta-observacion">Observación</span></td>
                            <td colspan="5">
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
                            <td><input type="text" name="descripcion[<?= $i ?>]" maxlength="255" class="campo-descripcion"
                                       value="<?= htmlspecialchars($linea['descripcion']) ?>"></td>
                            <td class="numero"><input type="text" name="cantidad[<?= $i ?>]" class="campo-numero"
                                       value="<?= htmlspecialchars($linea['cantidad']) ?>"></td>
                            <td class="numero"><input type="text" name="precio[<?= $i ?>]" class="campo-numero"
                                       value="<?= htmlspecialchars($linea['precio_unitario']) ?>"></td>
                            <td class="numero"><input type="text" name="descuento[<?= $i ?>]" class="campo-numero campo-corto"
                                       value="<?= htmlspecialchars($linea['descuento']) ?>"></td>
                            <td class="numero"><strong><?= euros(importeLinea($linea)) ?></strong></td>
                        <?php endif; ?>
                        <!-- Botones de la línea: su "accion" lleva la posición (subir-0, quitar-2...) -->
                        <td class="botones-linea">
                            <button type="submit" name="accion" value="subir-<?= $i ?>" title="Subir" <?= $i == 0 ? 'disabled' : '' ?>>▲</button>
                            <button type="submit" name="accion" value="bajar-<?= $i ?>" title="Bajar" <?= $i == count($borrador['lineas']) - 1 ? 'disabled' : '' ?>>▼</button>
                            <button type="submit" name="accion" value="quitar-<?= $i ?>" title="Quitar" class="quitar">✕</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <?php include __DIR__ . "/totalesDocumento.php"; ?>
            <p class="nota-recalcular">
                Si cambias cantidades, precios o descuentos, pulsa
                <button type="submit" name="accion" value="actualizar" class="boton-secundario">↻ Recalcular</button>
                para ver los importes nuevos (también se recalculan al guardar).
            </p>
        <?php endif; ?>

        <!-- AÑADIR LÍNEAS -->
        <div class="anadir-lineas">
            <div class="fila-anadir">
                <span class="etiqueta-fila">📦 Producto</span>
                <input type="text" name="producto" list="lista-productos" autocomplete="off" class="campo-flexible"
                       placeholder="🔍 Escribe código o descripción y elige de la lista" value="<?= htmlspecialchars($nuevo['producto']) ?>">
                <input type="text" name="cantidad_producto" class="campo-numero campo-corto" title="Cantidad"
                       value="<?= htmlspecialchars($nuevo['cantidad_producto']) ?>">
                <button type="submit" name="accion" value="anadir_producto" class="boton">+ Añadir producto</button>
            </div>
            <div class="fila-anadir">
                <span class="etiqueta-fila">🔧 Línea libre</span>
                <input type="text" name="libre_descripcion" maxlength="255" class="campo-flexible"
                       placeholder="Concepto: mano de obra, desplazamiento..." value="<?= htmlspecialchars($nuevo['libre_descripcion']) ?>">
                <input type="text" name="libre_cantidad" class="campo-numero campo-corto" placeholder="Cant."
                       value="<?= htmlspecialchars($nuevo['libre_cantidad']) ?>">
                <input type="text" name="libre_precio" class="campo-numero campo-corto" placeholder="Precio"
                       value="<?= htmlspecialchars($nuevo['libre_precio']) ?>">
                <button type="submit" name="accion" value="anadir_libre" class="boton">+ Añadir línea libre</button>
            </div>
            <div class="fila-anadir">
                <span class="etiqueta-fila">📝 Observación</span>
                <input type="text" name="observacion" maxlength="255" class="campo-flexible"
                       placeholder="Ej: Cuadro eléctrico de la planta baja:" value="<?= htmlspecialchars($nuevo['observacion']) ?>">
                <button type="submit" name="accion" value="anadir_observacion" class="boton">+ Añadir observación</button>
            </div>
            <small>Las líneas nuevas se añaden al final; con ▲ ▼ las colocas donde quieras.</small>
        </div>
    </section>

    <div class="botones barra-guardar">
        <?php if ($editando): ?>
            <button type="submit" name="accion" value="guardar" class="boton boton-grande">💾 Guardar cambios</button>
            <button type="submit" name="accion" value="descartar" class="boton-secundario enlace-peligro">Cancelar cambios</button>
        <?php else: ?>
            <button type="submit" name="accion" value="guardar" class="boton boton-grande">💾 Guardar <?= $documento ?></button>
            <button type="submit" name="accion" value="descartar" class="boton-secundario enlace-peligro">Descartar este <?= $documento ?></button>
        <?php endif; ?>
    </div>
</form>

<!-- SUGERENCIAS PARA LOS BUSCADORES -->
<datalist id="lista-clientes">
    <?php foreach ($tclientes as $cli): ?>
        <option value="<?= htmlspecialchars("#" . $cli->id_cliente . " | " . $cli->nombre . ($cli->nif != null ? " (" . $cli->nif . ")" : "")) ?>"></option>
    <?php endforeach; ?>
</datalist>
<datalist id="lista-productos">
    <?php foreach ($tproductos as $pro): ?>
        <option value="<?= htmlspecialchars($pro->codigo . " | " . $pro->nombre . " (" . euros($pro->precio_venta) . ", stock: " . $pro->stock . ")") ?>"></option>
    <?php endforeach; ?>
</datalist>

<?php include __DIR__ . "/pie.php"; ?>
