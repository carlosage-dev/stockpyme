<?php include __DIR__ . "/cabecera.php"; ?>

<div class="login">

    <!-- IZQUIERDA: presentación de la aplicación -->
    <section class="login-presentacion">
        <div class="login-marca">
            <span class="marca-logo marca-logo-grande"><?= icono("paquete", 24) ?></span>
            <span>StockPyme</span>
        </div>

        <div class="login-textos">
            <h1>Controla tu almacén sin pelearte con el Excel</h1>
            <p>Inventario, movimientos de stock, presupuestos y pedidos en un solo sitio, pensado para pequeñas empresas.</p>
            <ul class="login-ventajas">
                <li><span class="check-redondo"><?= icono("check", 16) ?></span> Importa Excels desordenados y revísalos antes de guardar</li>
                <li><span class="check-redondo"><?= icono("check", 16) ?></span> Avisos cuando un producto baja del stock mínimo</li>
                <li><span class="check-redondo"><?= icono("check", 16) ?></span> Presupuestos y pedidos en PDF con tu logo</li>
            </ul>
        </div>

        <p class="login-pie">© <?= date("Y") ?> StockPyme · Carlos Alberto García Espinoza</p>
    </section>

    <!-- DERECHA: el formulario -->
    <section class="login-zona">
        <form method="post" class="panel login-tarjeta">
            <div class="panel-cabecera login-cabecera">
                <h2>Inicia sesión</h2>
                <p>Accede con tu cuenta de StockPyme</p>
            </div>

            <div class="panel-cuerpo login-campos">
                <?php if ($mensajeError != ""): ?>
                    <div class="error"><?= icono("alerta") ?> <?= htmlspecialchars($mensajeError) ?></div>
                <?php endif; ?>

                <div class="campo">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($email) ?>" autofocus>
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" name="password" id="password">
                </div>
            </div>

            <div class="panel-pie login-botones">
                <button type="submit" class="boton boton-grande">Entrar</button>
                <p>¿No puedes entrar? Pide al administrador que restablezca tu contraseña.</p>
            </div>
        </form>
    </section>

</div>

<?php include __DIR__ . "/pie.php"; ?>
