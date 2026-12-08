<h1 class="h3 mb-3"><?= $esNuevo ? 'Nueva taxonomía' : 'Editar taxonomía' ?></h1>
<?php require __DIR__ . '/../partials/errores.php'; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" action="<?= url('taxonomia', $esNuevo ? 'guardar' : 'actualizar') ?>">
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../partials/originales.php'; ?>

            <div class="mb-3" style="max-width:200px">
                <label for="idtaxonomia" class="form-label">ID</label>
                <?php if ($esNuevo): ?>
                    <input type="text" class="form-control" id="idtaxonomia" value="Automático" disabled>
                <?php else: ?>
                    <input type="number" class="form-control" id="idtaxonomia" value="<?= old($registro, 'idtaxonomia') ?>" readonly>
                <?php endif; ?>
            </div>
            <div class="mb-4">
                <label for="NOMBRE_TAXONOMIA" class="form-label">Nombre</label>
                <input type="text" class="form-control" id="NOMBRE_TAXONOMIA" name="NOMBRE_TAXONOMIA"
                       value="<?= old($registro, 'NOMBRE_TAXONOMIA') ?>" maxlength="255" required autofocus>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= url('taxonomia') ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
