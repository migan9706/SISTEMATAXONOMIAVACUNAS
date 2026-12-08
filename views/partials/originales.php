<?php
/* Llaves originales del registro que se está editando (se envían como orig[columna]). */
foreach ($original ?? [] as $columna => $valor): ?>
    <input type="hidden" name="orig[<?= e($columna) ?>]" value="<?= e($valor) ?>">
<?php endforeach; ?>
