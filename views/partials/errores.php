<?php if (!empty($errores)): ?>
    <div class="alert alert-danger">
        <strong><i class="bi bi-exclamation-triangle"></i> Revisa lo siguiente:</strong>
        <ul class="mb-0 mt-1">
            <?php foreach ($errores as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
