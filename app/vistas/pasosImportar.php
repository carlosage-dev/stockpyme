<?php
// PASOS DEL IMPORTADOR (1 Subir archivo, 2 Asignar columnas, 3 Revisar datos, 4 Guardar).
// Necesita $pasoActual: el número del paso en el que estamos
$pasos = [1 => "Subir archivo", 2 => "Asignar columnas", 3 => "Revisar datos", 4 => "Guardar"];
?>
<nav class="pasos" aria-label="Pasos de la importación">
    <?php foreach ($pasos as $numero => $texto): ?>
        <?php if ($numero > 1): ?>
            <!-- Raya entre pasos: azul si ya hemos llegado a este paso -->
            <span class="pasos-raya <?= $numero <= $pasoActual ? 'hecha' : '' ?>"></span>
        <?php endif; ?>
        <?php if ($numero < $pasoActual): ?>
            <span class="pasos-item hecho"><span class="pasos-circulo"><?= icono("check", 16) ?></span> <?= $texto ?></span>
        <?php elseif ($numero == $pasoActual): ?>
            <span class="pasos-item actual" aria-current="step"><span class="pasos-circulo"><?= $numero ?></span> <?= $texto ?></span>
        <?php else: ?>
            <span class="pasos-item"><span class="pasos-circulo"><?= $numero ?></span> <?= $texto ?></span>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
