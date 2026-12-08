<h1 class="h3 mb-3"><?= $esNuevo ? 'Nuevo objeto' : 'Editar objeto' ?></h1>
<?php require __DIR__ . '/../partials/errores.php'; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" action="<?= url('objeto', $esNuevo ? 'guardar' : 'actualizar') ?>">
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../partials/originales.php'; ?>

            <div class="mb-3" style="max-width:200px">
                <label for="idobjeto" class="form-label">ID</label>
                <?php if ($esNuevo): ?>
                    <input type="text" class="form-control" id="idobjeto" value="Automático" disabled>
                <?php else: ?>
                    <input type="number" class="form-control" id="idobjeto" value="<?= old($registro, 'idobjeto') ?>" readonly>
                <?php endif; ?>
            </div>
            <div class="mb-4">
                <label for="NOMBRE_OBJETO" class="form-label">Nombre</label>
                <input type="text" class="form-control" id="NOMBRE_OBJETO" name="NOMBRE_OBJETO"
                       value="<?= old($registro, 'NOMBRE_OBJETO') ?>" maxlength="255" required autofocus>
            </div>
            <div class="mb-4">
                <label for="descripcion" class="form-label">Descripción <span class="text-muted small">(opcional)</span></label>
                <textarea class="form-control" id="descripcion" name="descripcion" rows="3"
                          maxlength="<?= Objeto::MAX_DESCRIPCION ?>"><?= old($registro, 'descripcion') ?></textarea>
                <div class="form-text">Máximo <?= Objeto::MAX_DESCRIPCION ?> caracteres.</div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= url('objeto') ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
