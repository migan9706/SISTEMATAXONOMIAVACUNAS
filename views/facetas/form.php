<h1 class="h3 mb-3"><?= $esNuevo ? 'Nueva faceta' : 'Editar faceta' ?></h1>
<?php require __DIR__ . '/../partials/errores.php'; ?>

<?php if (!$taxonomias): ?>
    <div class="alert alert-warning">
        Primero necesitas registrar al menos una taxonomía.
        <a href="<?= url('taxonomia', 'crear') ?>" class="alert-link">Crear taxonomía</a>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" action="<?= url('faceta', $esNuevo ? 'guardar' : 'actualizar') ?>">
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../partials/originales.php'; ?>

            <div class="mb-3" style="max-width:200px">
                <label for="idfaceta" class="form-label">ID</label>
                <?php if ($esNuevo): ?>
                    <input type="text" class="form-control" id="idfaceta" value="Automático" disabled>
                <?php else: ?>
                    <input type="number" class="form-control" id="idfaceta" value="<?= old($registro, 'idfaceta') ?>" readonly>
                <?php endif; ?>
            </div>
            <div class="mb-3">
                <label for="NOMBRE_FACETA" class="form-label">Nombre</label>
                <input type="text" class="form-control" id="NOMBRE_FACETA" name="NOMBRE_FACETA"
                       value="<?= old($registro, 'NOMBRE_FACETA') ?>" maxlength="255" required autofocus>
            </div>
            <div class="mb-3">
                <label for="DESCRIPCION" class="form-label">Descripción <span class="text-muted">(opcional)</span></label>
                <textarea class="form-control" id="DESCRIPCION" name="DESCRIPCION" rows="4"
                          maxlength="<?= Faceta::MAX_DESCRIPCION ?>"><?= old($registro, 'DESCRIPCION') ?></textarea>
                <div class="form-text">Máximo <?= Faceta::MAX_DESCRIPCION ?> caracteres.</div>
            </div>
            <div class="mb-4">
                <label for="taxonomia_idtaxonomia" class="form-label">Taxonomía</label>
                <select class="form-select" id="taxonomia_idtaxonomia" name="taxonomia_idtaxonomia" required>
                    <option value="">— Selecciona —</option>
                    <?php foreach ($taxonomias as $t): ?>
                        <option value="<?= e($t['idtaxonomia']) ?>" <?= selected($t['idtaxonomia'], $registro['taxonomia_idtaxonomia'] ?? '') ?>>
                            <?= e($t['NOMBRE_TAXONOMIA']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= url('faceta') ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
