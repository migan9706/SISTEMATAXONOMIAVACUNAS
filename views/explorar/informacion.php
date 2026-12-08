<?php
// Árbol completo generado a partir de la base de datos.
$totalFacetas = 0;
$totalTerminos = 0;
$contar = function (array $terminos) use (&$contar, &$totalTerminos): void {
    foreach ($terminos as $te) {
        $totalTerminos++;
        $contar($te['hijos']);
    }
};
foreach ($arbol as $taxonomia) {
    $totalFacetas += count($taxonomia['facetas']);
    foreach ($taxonomia['facetas'] as $faceta) {
        $contar($faceta['terminos']);
    }
}

$pintar = function (array $terminos) use (&$pintar): void {
    if (!$terminos) return;
    ?>
    <ul class="list-unstyled ms-3 ps-2 border-start">
        <?php foreach ($terminos as $te): ?>
            <li class="py-1">
                <?php if ($te['hijos']): ?>
                    <details open>
                        <summary>
                            <?php if ($te['totalObjetos'] > 0): ?>
                                <a href="<?= e(url('explorar', 'index', ['t' => [$te['idtermino']]])) ?>"><?= e($te['NOMBRE']) ?></a>
                            <?php else: ?>
                                <?= e($te['NOMBRE']) ?>
                            <?php endif; ?>
                            <span class="badge text-bg-light border"><?= (int)$te['totalObjetos'] ?> objetos</span>
                        </summary>
                <?php else: ?>
                    <?php if ($te['totalObjetos'] > 0): ?>
                        <a href="<?= e(url('explorar', 'index', ['t' => [$te['idtermino']]])) ?>"><?= e($te['NOMBRE']) ?></a>
                    <?php else: ?>
                        <?= e($te['NOMBRE']) ?>
                    <?php endif; ?>
                    <span class="badge text-bg-light border"><?= (int)$te['totalObjetos'] ?> objetos</span>
                <?php endif; ?>
                <?php if (trim((string)$te['DESCRIPCION']) !== ''): ?>
                    <div class="small text-muted"><?= e($te['DESCRIPCION']) ?></div>
                <?php endif; ?>
                <?php if ($te['hijos']): ?>
                    <?php $pintar($te['hijos']); ?>
                    </details>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
};
?>
<h1 class="h3 mb-3"><i class="bi bi-info-circle text-primary"></i> Información y estructura</h1>
<p>El sistema organiza los objetos mediante taxonomías facetadas. Cada taxonomía contiene facetas; cada faceta agrupa términos, que pueden contener subtérminos. Un objeto puede clasificarse en varios términos.</p>
<div class="row g-2 mb-4">
    <?php foreach (['Taxonomías' => count($arbol), 'Facetas' => $totalFacetas, 'Términos en el árbol' => $totalTerminos, 'Objetos' => $totalObjetos] as $nombre => $total): ?>
        <div class="col-6 col-md-3">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <div class="h4 mb-1"><?= (int)$total ?></div>
                    <div class="small text-muted"><?= e($nombre) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<div class="card shadow-sm mb-4">
    <div class="card-header fw-semibold">Recuperación de objetos</div>
    <div class="card-body">
        <ul class="mb-0">
            <li><strong>Asignado:</strong> término asociado directamente a un objeto.</li>
            <li><strong>General:</strong> ancestro heredado de un término asignado.</li>
            <li><strong>Marcado:</strong> criterio elegido en el filtro de inclusión; puede ser asignado o general.</li>
            <li><strong>Más específico:</strong> término asignado que no tiene otro término asignado descendiente en el mismo objeto.</li>
            <li><strong>OR:</strong> recupera objetos que cumplen al menos un criterio.</li>
            <li><strong>AND:</strong> recupera objetos que cumplen todos los criterios. Si se elige un padre y su hijo, el hijo restringe la búsqueda.</li>
            <li><strong>NOT:</strong> descarta objetos que cumplen alguno de los criterios de exclusión.</li>
        </ul>
    </div>
</div>
<div class="card shadow-sm">
    <div class="card-header fw-semibold"><i class="bi bi-diagram-3"></i> Árbol de la taxonomía</div>
    <div class="card-body">
        <p class="small text-muted">Generado automáticamente a partir de la base de datos, con las relaciones padre-hijo. Se incluyen las ramas sin objetos. Los conteos incluyen los objetos de los subtérminos sin duplicarlos.</p>
        <?php if (!$arbol): ?><p>No hay taxonomías registradas.</p><?php endif; ?>
        <?php foreach ($arbol as $taxonomia): ?>
            <details class="mb-3 border rounded p-3" open>
                <summary class="fw-semibold"><?= e($taxonomia['NOMBRE_TAXONOMIA']) ?></summary>
                <?php if (!$taxonomia['facetas']): ?><p class="small text-muted ms-3">Sin facetas.</p><?php endif; ?>
                <?php foreach ($taxonomia['facetas'] as $faceta): ?>
                    <details class="ms-3 mt-2" open>
                        <summary class="fw-semibold text-primary"><?= e($faceta['NOMBRE_FACETA']) ?></summary>
                        <?php if (!$faceta['terminos']): ?><p class="small text-muted ms-3">Sin términos.</p><?php endif; ?>
                        <?php $pintar($faceta['terminos']); ?>
                    </details>
                <?php endforeach; ?>
            </details>
        <?php endforeach; ?>
        <a href="<?= e(url('grafo')) ?>" class="btn btn-outline-primary">Ver grafo interactivo</a>
    </div>
</div>
