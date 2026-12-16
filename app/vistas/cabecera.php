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
        <?php $paginaActual = basename($_SERVER['PHP_SELF']); ?>
        <nav>
            <a href="productos.php" class="<?= $paginaActual == "productos.php" ? 'activo' : '' ?>">Productos</a>
            <a href="movimientos.php" class="<?= $paginaActual == "movimientos.php" ? 'activo' : '' ?>">Movimientos</a>
            <a href="importar.php" class="<?= $paginaActual == "importar.php" ? 'activo' : '' ?>">Importar Excel</a>
            <span class="usuario">👤 <?= htmlspecialchars($_SESSION['nombre']) ?></span>
            <a href="logout.php">Salir</a>
        </nav>
    <?php endif; ?>
</header>
<main>
