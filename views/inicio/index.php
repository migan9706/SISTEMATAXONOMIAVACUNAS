<h1 class="h3 mb-1">Hola, <?= e($usuarioActual['idusuario']) ?></h1>
<p class="text-muted mb-4">
    Construye la taxonomía en este orden: taxonomía → facetas → términos → objetos → relaciones.
</p>

<a href="<?= url('explorar') ?>" class="text-decoration-none">
    <div class="card tarjeta-modulo shadow-sm mb-4 border-primary">
        <div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-3 bg-primary text-white p-3"><i class="bi bi-search fs-3"></i></div>
            <div>
                <div class="text-body fw-semibold fs-5">Búsqueda en la taxonomía</div>
                <div class="text-muted small">Marca términos del árbol y combínalos con OR, AND o NOT.</div>
            </div>
        </div>
    </div>
</a>

<a href="<?= url('grafo') ?>" class="text-decoration-none">
    <div class="card tarjeta-modulo shadow-sm mb-4">
        <div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-3 bg-primary-subtle text-primary p-3"><i class="bi bi-share fs-3"></i></div>
            <div>
                <div class="text-body fw-semibold fs-5">Grafo de la taxonomía</div>
                <div class="text-muted small">Taxonomías, facetas, términos y objetos con sus relaciones, y verificación de la jerarquía.</div>
            </div>
        </div>
    </div>
</a>

<div class="row g-3">
    <?php foreach ($modulos as $m): ?>
        <div class="col-sm-6 col-lg-4">
            <a href="<?= url($m['ruta']) ?>" class="text-decoration-none">
                <div class="card tarjeta-modulo shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary-subtle text-primary p-3">
                            <i class="bi <?= e($m['icono']) ?> fs-3"></i>
                        </div>
                        <div>
                            <div class="text-body fw-semibold"><?= e($m['nombre']) ?></div>
                            <div class="text-muted small"><?= (int)$m['total'] ?> registro(s)</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
