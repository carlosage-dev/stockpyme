<?php
// DATOS DEL CLIENTE de un documento (la copia que se guardó en él), común a presupuestos y pedidos.
// Necesita $doc: el Presupuesto o el PedidoCliente
?>
<div class="datos-cliente">
    <h4 class="titulo-bloque">Cliente</h4>
    <strong>
        <?php if ($doc->id_cliente != null): ?>
            <a href="fichaCliente.php?id=<?= $doc->id_cliente ?>"><?= htmlspecialchars($doc->cliente_nombre) ?></a>
        <?php else: ?>
            <?= htmlspecialchars($doc->cliente_nombre) ?> <span class="etiqueta-libre">No registrado</span>
        <?php endif; ?>
    </strong><br>
    <?= $doc->cliente_nif != null ? '<span class="codigo">' . htmlspecialchars($doc->cliente_nif) . "</span><br>" : "" ?>
    <?= $doc->cliente_direccion != null ? htmlspecialchars($doc->cliente_direccion) . "<br>" : "" ?>
    <?= $doc->cliente_email != null ? htmlspecialchars($doc->cliente_email) . "<br>" : "" ?>
    <?= $doc->cliente_telefono != null ? htmlspecialchars($doc->cliente_telefono) : "" ?>
</div>
