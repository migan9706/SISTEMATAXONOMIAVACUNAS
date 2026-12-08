<h1 class="h3 mb-3"><?= $esNuevo ? 'Nuevo término' : 'Editar término' ?></h1>
<?php require __DIR__ . '/../partials/errores.php'; ?>

<?php if (!$facetas): ?>
    <div class="alert alert-warning">
        Primero necesitas registrar al menos una faceta.
        <a href="<?= url('faceta', 'crear') ?>" class="alert-link">Crear faceta</a>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" action="<?= url('termino', $esNuevo ? 'guardar' : 'actualizar') ?>">
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../partials/originales.php'; ?>

            <div class="mb-3" style="max-width:200px">
                <label for="idtermino" class="form-label">ID</label>
                <?php if ($esNuevo): ?>
                    <input type="text" class="form-control" id="idtermino" value="Automático" disabled>
                <?php else: ?>
                    <input type="number" class="form-control" id="idtermino" value="<?= old($registro, 'idtermino') ?>" readonly>
                <?php endif; ?>
            </div>
            <div class="mb-3">
                <label for="NOMBRE" class="form-label">Nombre</label>
                <input type="text" class="form-control" id="NOMBRE" name="NOMBRE"
                       value="<?= old($registro, 'NOMBRE') ?>" maxlength="255" required autofocus>
            </div>
            <div class="mb-3">
                <label for="DESCRIPCION" class="form-label">Descripción <span class="text-muted">(opcional)</span></label>
                <textarea class="form-control" id="DESCRIPCION" name="DESCRIPCION" rows="4"><?= old($registro, 'DESCRIPCION') ?></textarea>
            </div>
            <div class="mb-4">
                <label for="faceta_idfaceta" class="form-label">Faceta</label>
                <select class="form-select" id="faceta_idfaceta" name="faceta_idfaceta" required>
                    <option value="">— Selecciona —</option>
                    <?php foreach ($facetas as $f): ?>
                        <option value="<?= e($f['idfaceta']) ?>" <?= selected($f['idfaceta'], $registro['faceta_idfaceta'] ?? '') ?>>
                            <?= e($f['NOMBRE_FACETA']) ?> (<?= e($f['NOMBRE_TAXONOMIA']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label for="termino_idtermino" class="form-label">Término padre <span class="text-muted">(opcional)</span></label>
                <select class="form-select" id="termino_idtermino" name="termino_idtermino">
                    <option value="">— Ninguno (término principal de la faceta) —</option>
                    <?php foreach ($terminos as $t): ?>
                        <?php if (!$esNuevo && (string)$t['idtermino'] === (string)($registro['idtermino'] ?? '')) continue; ?>
                        <option value="<?= e($t['idtermino']) ?>" data-faceta="<?= e($t['faceta_idfaceta']) ?>"
                                <?= selected($t['idtermino'], $registro['termino_idtermino'] ?? '') ?>>
                            <?= e($t['NOMBRE']) ?><?= $t['NOMBRE_PADRE'] !== null ? ' (en ' . e($t['NOMBRE_PADRE']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Solo se muestran los términos de la faceta seleccionada.</div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= url('termino') ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<script>
// El término padre debe ser de la misma faceta: filtrar la lista según la faceta elegida
(function () {
    const faceta = document.getElementById('faceta_idfaceta');
    const padre = document.getElementById('termino_idtermino');
    function filtrar() {
        padre.querySelectorAll('option[data-faceta]').forEach(function (op) {
            const visible = op.dataset.faceta === faceta.value;
            op.hidden = !visible;
            op.disabled = !visible;
            if (!visible && op.selected) { padre.value = ''; }
        });
    }
    faceta.addEventListener('change', filtrar);
    filtrar();
})();
</script>
