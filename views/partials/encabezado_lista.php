<?php
/* Encabezado de un listado. Requiere: $tituloLista, $iconoLista, $rutaLista, $textoNuevo. */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="bi <?= e($iconoLista) ?> text-primary"></i> <?= e($tituloLista) ?></h1>
    <?php if ($esAdmin): ?>
        <a href="<?= url($rutaLista, 'crear') ?>" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> <?= e($textoNuevo) ?>
        </a>
    <?php else: ?>
        <span class="badge text-bg-light border"><i class="bi bi-eye"></i> Solo consulta</span>
    <?php endif; ?>
</div>
