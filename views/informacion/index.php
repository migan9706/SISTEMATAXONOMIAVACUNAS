<?php
$urlBusqueda = 'index.php?c=explorar' . ($consulta !== '' ? '&' . $consulta : '');
$indicadores = [
    ['Taxonomías', $totalTaxonomias, 'bi-diagram-3'],
    ['Facetas', $totalFacetas, 'bi-layers'],
    ['Términos', $totalTerminos, 'bi-tags'],
    ['Objetos', $totalObjetos, 'bi-syringe']
];

$contarTerminos = function (array $terminos) use (&$contarTerminos): int {
    $total = count($terminos);
    foreach ($terminos as $te) $total += $contarTerminos($te['hijos'] ?? []);
    return $total;
};

$pintarTerminos = function (array $terminos) use (&$pintarTerminos, $marcados, $excluidos): void {
    if (!$terminos) return;
    ?>
    <ul class="arbol-info">
        <?php foreach ($terminos as $te):
            $id = (int)$te['idtermino'];
            $hijos = $te['hijos'] ?? [];
            $total = (int)($te['totalObjetos'] ?? 0);
            $clase = isset($excluidos[$id]) ? 'excluido' : (isset($marcados[$id]) ? 'marcado' : '');
        ?>
            <li>
                <?php if ($hijos): ?><details open><summary><?php endif; ?>

                <span class="nombre-termino <?= $hijos ? 'fw-semibold' : '' ?> <?= $clase ?>">
                    <?php if ($total > 0): ?>
                        <a href="<?= e(url('explorar', 'index', ['t' => [$id]])) ?>" class="text-decoration-none">
                            <?= e($te['NOMBRE']) ?>
                        </a>
                    <?php else: ?>
                        <?= e($te['NOMBRE']) ?>
                    <?php endif; ?>
                </span>

                <span class="badge rounded-pill text-bg-light border fw-normal" title="Objetos del término y sus descendientes">
                    <?= $total ?> obj.
                </span>

                <?php if ($clase === 'marcado'): ?>
                    <span class="badge text-bg-primary fw-normal">Incluido</span>
                <?php elseif ($clase === 'excluido'): ?>
                    <span class="badge text-bg-danger fw-normal">Excluido</span>
                <?php endif; ?>

                <?php if ($hijos): ?></summary><?php endif; ?>

                <?php if (trim((string)($te['DESCRIPCION'] ?? '')) !== ''): ?>
                    <div class="small text-muted descripcion-info"><?= e($te['DESCRIPCION']) ?></div>
                <?php endif; ?>

                <?php if ($hijos): ?>
                    <?php $pintarTerminos($hijos); ?>
                    </details>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php };
?>

<style>
    .indicador-info { display: flex; align-items: center; gap: .85rem; padding: 1rem; }
    .indicador-info > i { display: grid; place-items: center; width: 44px; height: 44px; flex-shrink: 0; border-radius: 10px; background: var(--salud-primario-claro); color: var(--salud-primario); font-size: 1.3rem; }
    .indicador-info strong { display: block; font-size: 1.45rem; line-height: 1.2; }
    .arbol-info { list-style: none; padding-left: 1rem; margin: .3rem 0 0; border-left: 1px dashed var(--bs-border-color); }
    .arbol-info > li { padding: .25rem 0; overflow-wrap: anywhere; }
    .faceta-info > .arbol-info { padding-left: .75rem; border-left: 2px solid var(--bs-border-color); }
    .faceta-info summary, .arbol-info summary { cursor: pointer; }
    .nombre-termino.marcado { background: var(--bs-primary-bg-subtle); border-radius: .3rem; padding: 0 .25rem; }
    .nombre-termino.excluido { background: var(--bs-danger-bg-subtle); color: var(--bs-danger); text-decoration: line-through; border-radius: .3rem; padding: 0 .25rem; }
    .nombre-termino.excluido a { color: inherit; }
    .descripcion-info { padding: .2rem 0 .2rem .25rem; line-height: 1.5; }
    .lista-objetos-info { max-height: calc(100vh - 12rem); overflow-y: auto; }
    .recuperacion-info summary { cursor: pointer; }
    .recuperacion-info dt { font-size: .85rem; }
    .recuperacion-info dd { font-size: .85rem; color: var(--bs-secondary-color); margin-bottom: .75rem; }
    @media (max-width: 991.98px) {
        .lista-objetos-info { max-height: 500px; }
    }
</style>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0 me-auto"><i class="bi bi-info-circle text-primary"></i> Información y estructura</h1>
    <a href="<?= e($urlBusqueda) ?>" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-search"></i> Ir a la búsqueda
    </a>
    <a href="<?= e(url('grafo')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-share"></i> Ver grafo
    </a>
</div>

<p class="text-muted mb-3">
    El sistema organiza los objetos mediante taxonomías facetadas, compuestas por facetas, términos y subtérminos.
    Cada objeto puede clasificarse simultáneamente en diferentes términos.
</p>

<div class="row g-3 mb-4">
    <?php foreach ($indicadores as [$nombre, $total, $icono]): ?>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100 indicador-info">
                <i class="bi <?= e($icono) ?>"></i>
                <div>
                    <strong><?= (int)$total ?></strong>
                    <span class="small text-muted"><?= e($nombre) ?></span>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<details class="card shadow-sm mb-4 recuperacion-info">
    <summary class="card-header fw-semibold">
        <i class="bi bi-book text-primary"></i> Criterios de clasificación y recuperación
    </summary>

    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <dl class="mb-0">
                    <dt>Asignado</dt>
                    <dd>Término asociado directamente con un objeto.</dd>
                    <dt>General o heredado</dt>
                    <dd>Antecesor de un término asignado al objeto.</dd>
                    <dt>Más específico</dt>
                    <dd>Término asignado que no tiene otro término asignado descendiente en el mismo objeto.</dd>
                    <dt>Marcado</dt>
                    <dd>Término que coincide con un criterio de inclusión o pertenece a su subárbol.</dd>
                </dl>
            </div>

            <div class="col-md-6">
                <dl class="mb-0">
                    <dt>OR · Unión</dt>
                    <dd>Recupera objetos que cumplen al menos uno de los criterios incluidos.</dd>
                    <dt>AND · Intersección</dt>
                    <dd>Recupera objetos que cumplen todos los criterios. Si se selecciona un padre y su hijo, prevalece la condición más específica.</dd>
                    <dt>NOT · Exclusión</dt>
                    <dd>Descarta los objetos que cumplen alguno de los criterios excluidos.</dd>
                </dl>
            </div>
        </div>
    </div>
</details>

<?php if ($hayFiltro): ?>
    <div class="alert alert-info small d-flex flex-wrap align-items-center gap-2 py-2">
        <i class="bi bi-funnel"></i>
        <span>Filtros de la búsqueda actual:</span>

        <?php if ($seleccion): ?>
            <span class="badge text-bg-primary"><?= count($seleccion) ?> incluido(s) · <?= e($operador) ?></span>
        <?php endif; ?>

        <?php if ($exclusion): ?>
            <span class="badge text-bg-danger"><?= count($exclusion) ?> excluido(s)</span>
        <?php endif; ?>

        <?php if ($texto !== ''): ?>
            <span class="badge text-bg-warning fw-normal">Texto: <?= e($texto) ?></span>
        <?php endif; ?>

        <a href="<?= e(url('informacion')) ?>" class="ms-auto">Ver sin filtros</a>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7 col-xl-8">
        <?php if (!$arbol): ?>
            <div class="card shadow-sm">
                <div class="card-body text-muted">Aún no hay taxonomías registradas.</div>
            </div>
        <?php endif; ?>

        <?php foreach ($arbol as $tax): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-semibold me-auto">
                        <i class="bi bi-diagram-3 text-primary"></i> <?= e($tax['NOMBRE_TAXONOMIA']) ?>
                    </span>

                    <?php if (!empty($tax['esPrincipal'])): ?>
                        <span class="badge text-bg-primary">Principal</span>
                    <?php endif; ?>

                    <span class="badge text-bg-light border fw-normal"><?= count($tax['facetas']) ?> faceta(s)</span>
                    <span class="badge text-bg-light border fw-normal"><?= count($tax['objetos'] ?? []) ?> objeto(s)</span>
                </div>

                <div class="card-body">
                    <?php if (!$tax['facetas']): ?>
                        <p class="small text-muted mb-0">Sin facetas.</p>
                    <?php endif; ?>

                    <?php foreach ($tax['facetas'] as $f): ?>
                        <details class="faceta-info border-bottom pb-3 mb-3" open>
                            <summary class="fw-semibold">
                                <i class="bi bi-layers text-primary"></i> <?= e($f['NOMBRE_FACETA']) ?>
                                <span class="small text-muted fw-normal ms-2"><?= $contarTerminos($f['terminos']) ?> término(s)</span>
                            </summary>

                            <?php if (trim((string)($f['DESCRIPCION'] ?? '')) !== ''): ?>
                                <p class="small text-muted mt-2 mb-1 ms-3"><?= e($f['DESCRIPCION']) ?></p>
                            <?php endif; ?>

                            <?php if ($f['terminos']): ?>
                                <?php $pintarTerminos($f['terminos']); ?>
                            <?php else: ?>
                                <p class="small text-muted fst-italic ms-3 mb-0">Sin términos.</p>
                            <?php endif; ?>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="col-lg-5 col-xl-4">
        <div class="card shadow-sm sticky-lg-top" style="top: 1rem; z-index: 1;">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fw-semibold me-auto"><i class="bi bi-syringe text-primary"></i> Objetos</span>
                <span class="badge text-bg-light border"><?= count($resultados) ?> de <?= (int)$totalObjetos ?></span>
            </div>

            <div class="list-group list-group-flush lista-objetos-info">
                <?php if (!$resultados): ?>
                    <div class="list-group-item text-muted small">Ningún objeto corresponde a los filtros.</div>
                <?php endif; ?>

                <?php foreach ($resultados as $o):
                    $coinciden = [];

                    foreach ($o['terminos'] as $terminos) {
                        foreach ($terminos as $te) {
                            if (isset($marcados[(int)$te['idtermino']]) && $te['especifico']) {
                                $coinciden[$te['idtermino']] = $te['NOMBRE'];
                            }
                        }
                    }
                ?>
                    <a class="list-group-item list-group-item-action"
                       href="<?= e(url('informacion', 'ver', ['id' => $o['idobjeto'], 'volver' => $consulta])) ?>">

                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-semibold flex-grow-1"><?= e($o['NOMBRE_OBJETO']) ?></span>
                            <i class="bi bi-chevron-right small text-muted"></i>
                        </div>

                        <?php if (trim((string)$o['descripcion']) !== ''): ?>
                            <div class="small text-muted text-truncate" title="<?= e($o['descripcion']) ?>">
                                <?= e($o['descripcion']) ?>
                            </div>
                        <?php else: ?>
                            <div class="small text-muted fst-italic">Sin descripción.</div>
                        <?php endif; ?>

                        <?php if ($coinciden): ?>
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                <?php foreach ($coinciden as $nombre): ?>
                                    <span class="badge rounded-pill text-bg-primary fw-normal"><?= e($nombre) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>