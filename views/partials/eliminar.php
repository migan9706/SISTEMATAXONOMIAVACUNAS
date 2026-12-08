<?php
/* Botón eliminar. Requiere: $rutaEliminar (string) y $claves (columna => valor). */
?>
<form method="post" action="<?= url($rutaEliminar, 'eliminar') ?>" class="d-inline"
      data-confirm="¿Seguro que deseas eliminar este registro? Esta acción no se puede deshacer.">
    <?= csrf_field() ?>
    <?php foreach ($claves as $columna => $valor): ?>
        <input type="hidden" name="<?= e($columna) ?>" value="<?= e($valor) ?>">
    <?php endforeach; ?>
    <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i> Eliminar</button>
</form>
