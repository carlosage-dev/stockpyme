<?php include __DIR__ . "/cabecera.php"; ?>

<?php
// A dónde lleva "Cancelar": a la ficha si estamos editando, al listado si es nuevo
$urlCancelar = $modoEdicion ? "fichaCliente.php?id=" . $cli->id_cliente : "clientes.php";
?>

<div class="titulo-pagina">
    <div>
        <p class="miga">Ventas &nbsp;/&nbsp; <a href="clientes.php">Clientes</a> &nbsp;/&nbsp; <?= $modoEdicion ? "Editar" : "Nuevo" ?></p>
        <h1><?= htmlspecialchars($titulo) ?></h1>
        <p class="subtitulo">
            <?= $modoEdicion ? "Cambia los datos del cliente." : "Da de alta un cliente para usarlo en presupuestos y pedidos." ?>
        </p>
    </div>
    <div class="botones-titulo">
        <a href="<?= $urlCancelar ?>" class="boton boton-claro"><?= icono("volver", 16) ?> Volver</a>
    </div>
</div>

<?php if (count($errores) > 0): ?>
    <div class="error panel-estrecho">
        <?= icono("alerta") ?>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="panel panel-estrecho">
    <input type="hidden" name="token_csrf" value="<?= $_SESSION['token_csrf'] ?>">

    <div class="panel-cabecera">
        <h2><?= icono("persona", 19) ?> Datos del cliente</h2>
        <div class="panel-cabecera-extra">
            <span class="nota-obligatorios">Los campos con <b class="obligatorio">*</b> son obligatorios</span>
        </div>
    </div>

    <div class="panel-cuerpo rejilla-campos">
        <div class="campo campo-completo">
            <span class="etiqueta-campo">Tipo de cliente <span class="obligatorio">*</span></span>
            <div class="opciones-radio">
                <label><input type="radio" name="tipo" value="empresa" <?= $tipo == "empresa" ? 'checked' : '' ?>> <?= icono("empresa", 16) ?> Empresa</label>
                <label><input type="radio" name="tipo" value="particular" <?= $tipo == "particular" ? 'checked' : '' ?>> <?= icono("persona", 16) ?> Particular</label>
            </div>
        </div>

        <div class="campo campo-completo">
            <label for="nombre">Nombre o razón social <span class="obligatorio">*</span></label>
            <input type="text" name="nombre" id="nombre" maxlength="150" value="<?= htmlspecialchars($nombre) ?>">
        </div>

        <div class="campo">
            <label for="nif">NIF / CIF</label>
            <input type="text" name="nif" id="nif" maxlength="15" placeholder="Ej: B12345678 o 12345678Z" value="<?= htmlspecialchars($nif) ?>">
            <small>Obligatorio para empresas. Para particulares es opcional.</small>
        </div>

        <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="text" name="telefono" id="telefono" maxlength="20" value="<?= htmlspecialchars($telefono) ?>">
        </div>

        <div class="campo">
            <label for="email">Email</label>
            <input type="text" name="email" id="email" maxlength="150" value="<?= htmlspecialchars($email) ?>">
        </div>

        <div class="campo">
            <label for="direccion">Dirección</label>
            <input type="text" name="direccion" id="direccion" maxlength="255" placeholder="Calle, número, código postal y población" value="<?= htmlspecialchars($direccion) ?>">
        </div>
    </div>

    <div class="panel-pie">
        <div class="botones">
            <a href="<?= $urlCancelar ?>" class="boton boton-claro">Cancelar</a>
            <button type="submit" class="boton"><?= icono("guardar", 17) ?> Guardar</button>
        </div>
    </div>
</form>

<?php include __DIR__ . "/pie.php"; ?>
