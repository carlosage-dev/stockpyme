<?php
require_once __DIR__ . "/ayudas.php";

// ¿Hay alguien con la sesión iniciada? Con sesión se pinta la barra lateral;
// sin ella (pantalla de login) solo la página. pie.php mira esta misma variable para cerrar bien las etiquetas
$conMenu = isset($_SESSION['id_usuario']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo ?? "Inicio") ?> - StockPyme</title>
    <!-- Fuentes de Google: Plus Jakarta Sans para los textos y JetBrains Mono para los códigos -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link href="../css/estilos.css" rel="stylesheet" type="text/css" />
</head>
<body>
<?php if ($conMenu): ?>
    <?php
        // Sección activa del menú: miro si el nombre del archivo contiene la palabra
        // (así "editarCliente.php" o "fichaCliente.php" también marcan Clientes)
        $paginaActual = strtolower(basename($_SERVER['PHP_SELF']));
        // "pedido" y "proveedor" salen en varios nombres (pedidos.php, pedidosProveedor.php, proveedores.php...):
        // los pedidos a proveedor son los que tienen las dos palabras
        $enPedidosProveedor = str_contains($paginaActual, "pedido") && str_contains($paginaActual, "proveedor");

        // Los empleados no ven Compras, Importar Excel ni Usuarios (y si escriben la URL, soloAdmin() los para)
        $menuAdmin = ($_SESSION['rol'] == "admin");

    ?>
    <div class="app">

        <!-- ===================== BARRA LATERAL ===================== -->
        <aside class="lateral">
            <a href="productos.php" class="marca">
                <span class="marca-logo"><?= icono("paquete", 22) ?></span>
                <span>
                    <span class="marca-nombre">StockPyme</span>
                    <span class="marca-lema">Gestión de stock</span>
                </span>
            </a>

            <nav class="menu" aria-label="Menú principal">
                <span class="menu-seccion">Inventario</span>
                <a href="productos.php" class="<?= str_contains($paginaActual, "producto") ? 'activo' : '' ?>"><?= icono("paquete", 20) ?> Productos</a>
                <a href="movimientos.php" class="<?= str_contains($paginaActual, "movimiento") ? 'activo' : '' ?>"><?= icono("movimientos", 20) ?> Movimientos</a>

                <span class="menu-seccion">Ventas</span>
                <a href="clientes.php" class="<?= str_contains($paginaActual, "cliente") ? 'activo' : '' ?>"><?= icono("clientes", 20) ?> Clientes</a>
                <a href="presupuestos.php" class="<?= str_contains($paginaActual, "presupuesto") ? 'activo' : '' ?>"><?= icono("documento", 20) ?> Presupuestos</a>
                <a href="pedidos.php" class="<?= str_contains($paginaActual, "pedido") && !$enPedidosProveedor ? 'activo' : '' ?>"><?= icono("carrito", 20) ?> Pedidos</a>
                <a href="facturas.php" class="<?= str_contains($paginaActual, "factura") ? 'activo' : '' ?>"><?= icono("factura", 20) ?> Facturas</a>

                <?php if ($menuAdmin): ?>
                    <span class="menu-seccion">Compras</span>
                    <a href="proveedores.php" class="<?= str_contains($paginaActual, "proveedor") && !$enPedidosProveedor ? 'activo' : '' ?>"><?= icono("camion", 20) ?> Proveedores</a>
                    <a href="pedidosProveedor.php" class="<?= $enPedidosProveedor ? 'activo' : '' ?>"><?= icono("lista", 20) ?> Pedidos a proveedor</a>
                <?php endif; ?>

                <span class="menu-seccion">Datos</span>
                <a href="informes.php" class="<?= str_contains($paginaActual, "informes") ? 'activo' : '' ?>"><?= icono("grafico", 20) ?> Informes</a>
                <?php if ($menuAdmin): ?>
                    <a href="importar.php" class="<?= str_contains($paginaActual, "importar") ? 'activo' : '' ?>"><?= icono("subir", 20) ?> Importar Excel</a>
                    <a href="usuarios.php" class="<?= str_contains($paginaActual, "usuario") ? 'activo' : '' ?>"><?= icono("escudo", 20) ?> Usuarios</a>
                <?php endif; ?>
            </nav>

            <!-- Usuario conectado y botón para salir -->
            <div class="usuario-caja">
                <span class="avatar"><?= htmlspecialchars(iniciales($_SESSION['nombre'])) ?></span>
                <span class="usuario-datos">
                    <span class="usuario-nombre"><?= htmlspecialchars($_SESSION['nombre']) ?></span>
                    <span class="usuario-rol"><?= $menuAdmin ? "Administrador" : "Empleado" ?></span>
                </span>
                <a href="logout.php" class="boton-salir" title="Cerrar sesión" aria-label="Cerrar sesión"><?= icono("salir") ?></a>
            </div>
        </aside>

        <!-- ===================== CONTENIDO DE LA PÁGINA ===================== -->
        <main class="principal">
<?php else: ?>
    <main class="sin-menu">
<?php endif; ?>
