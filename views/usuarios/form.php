<h1 class="h3 mb-3"><?= $esNuevo ? 'Nuevo usuario' : 'Editar usuario' ?></h1>
<?php require __DIR__ . '/../partials/errores.php'; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" action="<?= url('usuario', $esNuevo ? 'guardar' : 'actualizar') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <?php require __DIR__ . '/../partials/originales.php'; ?>

            <div class="mb-3" style="max-width:400px">
                <label for="idusuario" class="form-label">Usuario</label>
                <input type="text" class="form-control" id="idusuario" name="idusuario"
                       value="<?= old($registro, 'idusuario') ?>" maxlength="55" required
                       <?= $esNuevo ? 'autofocus' : 'readonly' ?>>
            </div>

            <div class="row g-3 mb-3" style="max-width:820px">
                <div class="col-md-6">
                    <label for="contrasena" class="form-label">Contraseña</label>
                    <input type="password" class="form-control" id="contrasena" name="contrasena"
                           minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" <?= $esNuevo ? 'required' : '' ?>>
                    <div class="form-text">
                        <?= $esNuevo
                            ? 'Mínimo ' . MIN_PASSWORD . ' caracteres. Se guarda cifrada (MD5).'
                            : 'Déjala vacía para conservar la contraseña actual.' ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="confirmar" class="form-label">Confirmar contraseña</label>
                    <input type="password" class="form-control" id="confirmar" name="confirmar"
                           minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" <?= $esNuevo ? 'required' : '' ?>>
                </div>
            </div>

            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" role="switch" id="esAdministrador" name="esAdministrador" value="1"
                       <?= !empty($registro['esAdministrador']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="esAdministrador">Es administrador (puede gestionar usuarios)</label>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= url('usuario') ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
