<?php
// Ficha de un objeto: descripción y todos sus términos, agrupados por taxonomía y faceta,
// en su jerarquía original. Se resaltan los términos que cubre el filtro de la búsqueda de origen.
$porTaxonomia = [];   // [taxonomía => [faceta => [términos]]]
$totalAsignados = 0;
$totalGenerales = 0;
$totalMarcados = 0;
foreach ($objeto['terminos'] as $faceta => $terminos) {
    $porTaxonomia[$terminos[0]['taxonomia']][$faceta] = $terminos;
    foreach ($terminos as $te) {
        $te['especifico'] ? $totalAsignados++ : $totalGenerales++;
        if (isset($marcados[(int)$te['idtermino']])) {
            $totalMarcados++;
        }
    }
}
ksort($porTaxonomia, SORT_NATURAL | SORT_FLAG_CASE);
?>
<style>
    .lista-terminos { list-style: none; padding-left: 0; margin-bottom: 0; }
    .lista-terminos li { padding: .3rem 0; border-bottom: 1px dashed var(--bs-border-color-translucent); }
    .lista-terminos li:last-child { border-bottom: 0; }
    .lista-terminos .general { font-style: italic; color: var(--bs-secondary-color); }
    .lista-terminos .marcado { background: var(--bs-primary-bg-subtle); border-radius: .3rem; padding: 0 .25rem; }
</style>

<div class="d-flex flex-wrap gap-2 mb-2">
    <a href="<?= e($urlVolver) ?>" class="btn btn-sm btn-link px-0"><i class="bi bi-arrow-left"></i> Volver a la búsqueda</a>
    <a href="<?= e($urlEstructura) ?>" class="btn btn-sm btn-link"><i class="bi bi-info-circle"></i> Información y estructura</a>
</div>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0 me-auto"><i class="bi bi-syringe text-primary"></i> <?= e($objeto['NOMBRE_OBJETO']) ?></h1>
    <?php if ($esAdmin): ?>
        <a href="<?= url('objeto', 'editar', ['idobjeto' => $objeto['idobjeto']]) ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-pencil"></i> Editar objeto
        </a>
    <?php endif; ?>
</div>

<!-- Descripción -->
<div class="card shadow-sm mb-4">
    <div class="card-header fw-semibold"><i class="bi bi-card-text"></i> Descripción</div>
    <div class="card-body">
        <?php if (trim((string)$objeto['descripcion']) !== ''): ?>
            <p class="mb-0" style="text-align: justify;"><?= nl2br(e($objeto['descripcion'])) ?></p>
        <?php else: ?>
            <p class="text-muted fst-italic mb-0">Sin descripción registrada.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Términos -->
<div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span class="fw-semibold me-auto"><i class="bi bi-tags"></i> Términos y estructura</span>
        <span class="badge text-bg-light border fw-semibold"><?= $totalAsignados ?> asignado(s)</span>
        <?php if ($totalGenerales): ?>
            <span class="badge text-bg-light border fst-italic fw-normal"><?= $totalGenerales ?> general(es)</span>
        <?php endif; ?>
        <?php if ($marcados): ?>
            <span class="badge text-bg-primary" title="Términos del objeto que cubre el filtro «Incluir» de la búsqueda"><?= $totalMarcados ?> marcado(s)</span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (!$porTaxonomia): ?>
            <p class="text-muted fst-italic mb-0">Este objeto aún no está clasificado en ningún término.</p>
        <?php else: ?>
            <p class="small text-muted">
                En <strong>negrita</strong>, el término más específico de cada rama asignado al objeto; en
                <span class="general fst-italic">cursiva</span>, los términos generales de la rama, que le corresponden
                por sus subtérminos<?php if ($marcados): ?>; <span class="marcado bg-primary-subtle rounded px-1">resaltados</span>,
                los que coinciden con el filtro de la búsqueda<?php endif; ?>.
                Haz clic en un término para buscar otros objetos que lo tengan.
            </p>
        <?php endif; ?>

        <?php foreach ($porTaxonomia as $taxonomia => $facetas): ?>
            <h2 class="h6 text-uppercase text-muted mt-3 mb-2"><i class="bi bi-diagram-3"></i> <?= e($taxonomia) ?></h2>
            <div class="row g-3">
                <?php foreach ($facetas as $faceta => $terminos): ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="border rounded p-3 h-100 bg-body">
                            <div class="fw-semibold mb-2"><i class="bi bi-layers text-primary"></i> <?= e($faceta) ?></div>
                            <ul class="lista-terminos">
                                <?php foreach ($terminos as $te):
                                    $esMarcado = isset($marcados[(int)$te['idtermino']]); ?>
                                    <li style="padding-left: <?= 1.1 * (int)$te['nivel'] ?>rem">
                                        <?php if ($te['nivel'] > 0): ?><i class="bi bi-arrow-return-right text-muted small"></i><?php endif; ?>
                                        <a href="<?= e(url('explorar', 'index', ['t' => [$te['idtermino']]])) ?>"
                                           class="text-decoration-none <?= $te['especifico'] ? 'fw-semibold' : 'general' ?> <?= $esMarcado ? 'marcado' : '' ?>"
                                           title="Buscar objetos con este término">
                                            <?= e($te['NOMBRE']) ?>
                                        </a>
                                        <?php if (!$te['especifico']): ?>
                                            <span class="badge text-bg-light border fw-normal fst-italic"
                                                  title="<?= $te['heredado'] ? 'Le corresponde por sus subtérminos' : 'Asignado, pero su rama tiene un término más específico' ?>">general</span>
                                        <?php endif; ?>
                                        <?php if ($esMarcado): ?>
                                            <span class="badge text-bg-primary fw-normal">marcado</span>
                                        <?php endif; ?>
                                        <?php if (trim((string)$te['DESCRIPCION']) !== ''): ?>
                                            <div class="small text-muted"><?= e($te['DESCRIPCION']) ?></div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
