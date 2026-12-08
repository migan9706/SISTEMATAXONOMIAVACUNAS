<h1 class="h3 mb-3"><?= $esNuevo ? 'Nueva relación término ↔ objeto' : 'Editar relación término ↔ objeto' ?></h1>
<?php require __DIR__ . '/../partials/errores.php'; ?>

<?php if (!$terminos || !$objetos): ?>
    <div class="alert alert-warning">
        Necesitas al menos un término y un objeto registrados.
        <?php if (!$terminos): ?><a href="<?= url('termino', 'crear') ?>" class="alert-link">Crear término</a><?php endif; ?>
        <?php if (!$objetos): ?><a href="<?= url('objeto', 'crear') ?>" class="alert-link ms-2">Crear objeto</a><?php endif; ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" action="<?= url('termino_objeto', $esNuevo ? 'guardar' : 'actualizar') ?>">
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../partials/originales.php'; ?>

            <div class="mb-3">
                <label for="termino_idtermino" class="form-label">Término</label>
                <select class="form-select" id="termino_idtermino" name="termino_idtermino" required>
                    <option value="">— Selecciona —</option>
                    <?php foreach ($terminos as $t): ?>
                        <option value="<?= e($t['idtermino']) ?>" <?= selected($t['idtermino'], $registro['termino_idtermino'] ?? '') ?>>
                            <?= e($t['NOMBRE']) ?> (<?= e($t['NOMBRE_FACETA']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label for="objeto_idobjeto" class="form-label">Objeto</label>
                <select class="form-select" id="objeto_idobjeto" name="objeto_idobjeto" required>
                    <option value="">— Selecciona —</option>
                    <?php foreach ($objetos as $o): ?>
                        <option value="<?= e($o['idobjeto']) ?>" <?= selected($o['idobjeto'], $registro['objeto_idobjeto'] ?? '') ?>>
                            <?= e($o['NOMBRE_OBJETO']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= url('termino_objeto') ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
