<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?? "Inicio" ?> - StockPyme</title>
    <link href="../css/estilos.css" rel="stylesheet" type="text/css" />
</head>
<body>
<header>
    <h1>📦 StockPyme</h1>
    <?php if (isset($_SESSION['id_usuario'])): ?>
        <?php
            // Sección activa del menú: miro si el nombre del archivo contiene la palabra
            // (así "editarCliente.php" o "fichaCliente.php" también marcan Clientes)
            $paginaActual = strtolower(basename($_SERVER['PHP_SELF']));
        ?>
        <nav>
            <a href="productos.php" class="<?= str_contains($paginaActual, "producto") ? 'activo' : '' ?>">Productos</a>
            <a href="movimientos.php" class="<?= str_contains($paginaActual, "movimiento") ? 'activo' : '' ?>">Movimientos</a>
            <a href="clientes.php" class="<?= str_contains($paginaActual, "cliente") ? 'activo' : '' ?>">Clientes</a>
            <a href="presupuestos.php" class="<?= str_contains($paginaActual, "presupuesto") ? 'activo' : '' ?>">Presupuestos</a>
            <a href="pedidos.php" class="<?= str_contains($paginaActual, "pedido") ? 'activo' : '' ?>">Pedidos</a>
            <a href="importar.php" class="<?= str_contains($paginaActual, "importar") ? 'activo' : '' ?>">Importar Excel</a>
            <span class="usuario">👤 <?= htmlspecialchars($_SESSION['nombre']) ?></span>
            <a href="logout.php">Salir</a>
        </nav>
    <?php endif; ?>
</header>
<main>
