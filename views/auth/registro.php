<div class="row justify-content-center mt-5">
    <div class="col-sm-9 col-md-6 col-lg-5">
        <div class="text-center mb-4">
            <i class="bi bi-person-plus display-4 text-primary"></i>
            <h1 class="h4 mt-2">Registrar primer usuario</h1>
            <p class="text-muted mb-0">
                Todavía no hay usuarios en el sistema. La cuenta que crees aquí será <strong>administrador</strong>.
            </p>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <?php require __DIR__ . '/../partials/errores.php'; ?>
                <form method="post" action="<?= url('auth', 'registro') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="idusuario" class="form-label">Usuario</label>
                        <input type="text" class="form-control" id="idusuario" name="idusuario"
                               value="<?= e($idusuario) ?>" maxlength="55" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="contrasena" class="form-label">Contraseña</label>
                        <input type="password" class="form-control" id="contrasena" name="contrasena"
                               minlength="<?= MIN_PASSWORD ?>" required>
                        <div class="form-text">Mínimo <?= MIN_PASSWORD ?> caracteres.</div>
                    </div>
                    <div class="mb-4">
                        <label for="confirmar" class="form-label">Confirmar contraseña</label>
                        <input type="password" class="form-control" id="confirmar" name="confirmar"
                               minlength="<?= MIN_PASSWORD ?>" required>
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-check-lg"></i> Crear usuario y entrar</button>
                </form>
            </div>
        </div>
    </div>
</div>
