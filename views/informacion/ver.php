<?php
$porTaxonomia = [];
$totalAsignados = $totalGenerales = $totalMarcados = $totalEspecificos = 0;
$marcados = $marcados ?? [];

foreach ($objeto['terminos'] as $faceta => $terminos) {
    foreach ($terminos as $te) {
        $porTaxonomia[$te['taxonomia']][$faceta][] = $te;
        $te['heredado'] ? $totalGenerales++ : $totalAsignados++;

        if ($te['especifico']) $totalEspecificos++;
        if (isset($marcados[(int)$te['idtermino']])) $totalMarcados++;
    }
}
?>

<style>
    .lista-terminos { list-style: none; padding-left: 0; margin-bottom: 0; }
    .lista-terminos li { padding: .5rem 0; border-bottom: 1px dashed var(--bs-border-color-translucent); }
    .lista-terminos li:last-child { border-bottom: 0; }
    .lista-terminos .general { font-style: italic; color: var(--bs-secondary-color); }
    .lista-terminos .marcado { background: var(--bs-primary-bg-subtle); border-radius: .3rem; padding: 0 .25rem; }
    .lista-terminos .descripcion-termino { line-height: 1.5; margin-top: .25rem; overflow-wrap: anywhere; }
    .lista-terminos a:hover { text-decoration: underline !important; }
    .lista-terminos .badge { font-size: .65rem; vertical-align: middle; }
</style>

<div class="d-flex flex-wrap gap-2 mb-2">
    <a href="<?= e($urlVolver) ?>" class="btn btn-sm btn-link px-0">
        <i class="bi bi-arrow-left"></i> Volver a la búsqueda
    </a>
    <a href="<?= e($urlEstructura ?? url('informacion')) ?>" class="btn btn-sm btn-link">
        <i class="bi bi-info-circle"></i> Información y estructura
    </a>
</div>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0 me-auto">
        <i class="bi bi-syringe text-primary"></i> <?= e($objeto['NOMBRE_OBJETO']) ?>
    </h1>
    <?php if (!empty($esAdmin)): ?>
        <a href="<?= url('objeto', 'editar', ['idobjeto' => $objeto['idobjeto']]) ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-pencil"></i> Editar objeto
        </a>
    <?php endif; ?>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header fw-semibold">
        <i class="bi bi-card-text"></i> Descripción
    </div>
    <div class="card-body">
        <?php if (trim((string)$objeto['descripcion']) !== ''): ?>
            <p class="mb-0" style="text-align: justify; overflow-wrap: anywhere;"><?= nl2br(e($objeto['descripcion'])) ?></p>
        <?php else: ?>
            <p class="text-muted fst-italic mb-0">Sin descripción registrada.</p>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <span class="fw-semibold me-auto">
            <i class="bi bi-tags"></i> Términos y estructura
        </span>

        <span class="badge text-bg-light border"><?= $totalAsignados ?> asignado(s)</span>

        <?php if ($totalGenerales): ?>
            <span class="badge text-bg-light border fst-italic fw-normal"><?= $totalGenerales ?> heredado(s)</span>
        <?php endif; ?>

        <?php if ($totalEspecificos): ?>
            <span class="badge text-bg-success"><?= $totalEspecificos ?> específico(s)</span>
        <?php endif; ?>

        <?php if ($marcados): ?>
            <span class="badge text-bg-primary" title="Términos que coinciden con el filtro de inclusión">
                <?= $totalMarcados ?> marcado(s)
            </span>
        <?php endif; ?>
    </div>

    <div class="card-body">
        <?php if (!$porTaxonomia): ?>
            <p class="text-muted fst-italic mb-0">Este objeto aún no está clasificado en ningún término.</p>
        <?php else: ?>
            <p class="small text-muted mb-3">
                Los términos <strong>asignados</strong> tienen una relación directa con el objeto;
                los <em>heredados</em> corresponden a sus antecesores y los
                <strong class="text-success">específicos</strong> representan la clasificación más precisa de cada rama.
                <?php if ($marcados): ?>
                    Los términos <span class="bg-primary-subtle rounded px-1">resaltados</span> coinciden con el filtro de búsqueda.
                <?php endif; ?>
                Selecciona un término para consultar otros objetos relacionados.
            </p>
        <?php endif; ?>

        <?php foreach ($porTaxonomia as $taxonomia => $facetas): ?>
            <h2 class="h6 text-uppercase text-muted mt-3 mb-2">
                <i class="bi bi-diagram-3"></i> <?= e($taxonomia) ?>
            </h2>

            <div class="row g-3">
                <?php foreach ($facetas as $faceta => $terminos): ?>
                    <div class="col-12 col-md-6 col-xl-4">
                        <div class="border rounded p-3 h-100 bg-body">
                            <div class="fw-semibold mb-2">
                                <i class="bi bi-layers text-primary"></i> <?= e($faceta) ?>
                            </div>

                            <ul class="lista-terminos">
                                <?php foreach ($terminos as $te):
                                    $esMarcado = isset($marcados[(int)$te['idtermino']]);
                                    $esHeredado = !empty($te['heredado']);
                                    $esEspecifico = !empty($te['especifico']);
                                    $nivel = max(0, (int)$te['nivel']);
                                    $camino = implode(' › ', array_merge($te['camino'] ?? [], [$te['NOMBRE']]));
                                    $clase = $esEspecifico ? 'fw-semibold' : ($esHeredado ? 'general' : '');
                                ?>
                                    <li style="padding-left: <?= min($nivel, 6) * .85 ?>rem">
                                        <?php if ($nivel > 0): ?>
                                            <i class="bi bi-arrow-return-right text-muted small"></i>
                                        <?php endif; ?>

                                        <a href="<?= e(url('explorar', 'index', ['t' => [$te['idtermino']]])) ?>"
                                           class="text-decoration-none <?= $clase ?> <?= $esMarcado ? 'marcado' : '' ?>"
                                           title="<?= e($camino) ?>">
                                            <?= e($te['NOMBRE']) ?>
                                        </a>

                                        <span class="badge text-bg-light border <?= $esHeredado ? 'fst-italic fw-normal' : '' ?>"
                                              title="<?= $esHeredado ? 'Heredado de un subtérmino' : 'Relación directa con el objeto' ?>">
                                            <?= $esHeredado ? 'Heredado' : 'Asignado' ?>
                                        </span>

                                        <?php if ($esEspecifico): ?>
                                            <span class="badge text-bg-success" title="Término más específico de su rama">
                                                Específico
                                            </span>
                                        <?php endif; ?>

                                        <?php if (!$esEspecifico && !$esHeredado): ?>
                                            <span class="badge text-bg-light border fw-normal fst-italic" title="Existe un término más específico en esta rama">
                                                General
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($esMarcado): ?>
                                            <span class="badge text-bg-primary fw-normal">Marcado</span>
                                        <?php endif; ?>

                                        <?php if (trim((string)$te['DESCRIPCION']) !== ''): ?>
                                            <div class="small text-muted descripcion-termino">
                                                <?= nl2br(e($te['DESCRIPCION'])) ?>
                                            </div>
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