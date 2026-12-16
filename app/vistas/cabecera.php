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
        <nav>
            <a href="productos.php">Productos</a>
            <a href="movimientos.php">Movimientos</a>
            <a href="importar.php">Importar Excel</a>
            <span class="usuario">👤 <?= htmlspecialchars($_SESSION['nombre']) ?></span>
            <a href="logout.php">Salir</a>
        </nav>
    <?php endif; ?>
</header>
<main>
