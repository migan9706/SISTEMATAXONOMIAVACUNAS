<div class="row justify-content-center mt-5">
    <div class="col-sm-9 col-md-6 col-lg-4">
        <div class="text-center mb-4">
            <i class="bi bi-shield-plus display-4 text-primary"></i>
            <h1 class="h4 mt-2"><?= e(APP_NAME) ?></h1>
            <p class="text-muted mb-0">Inicia sesión para continuar</p>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="post" action="<?= url('auth', 'login') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="idusuario" class="form-label">Usuario</label>
                        <input type="text" class="form-control" id="idusuario" name="idusuario"
                               value="<?= e($idusuario) ?>" maxlength="55" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="contrasena" class="form-label">Contraseña</label>
                        <input type="password" class="form-control" id="contrasena" name="contrasena" required>
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> Entrar</button>
                </form>
                <hr class="my-4">
                <a href="<?= url('explorar') ?>" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Consultar sin iniciar sesión
                </a>
            </div>
        </div>
    </div>
</div>
