<?php
// «Información y estructura»: estructura completa de la taxonomía con descripciones y datos
// adicionales, y los objetos que corresponden a los filtros de la búsqueda actual.
$urlBusqueda = 'index.php?c=explorar' . ($consulta !== '' ? '&' . $consulta : '');

// Pinta los términos con su jerarquía original (subtérminos anidados bajo su padre)
$pintarTerminos = function (array $terminos) use (&$pintarTerminos, $marcados, $excluidos): void { ?>
    <ul class="arbol-info">
        <?php foreach ($terminos as $te):
            $id = (int)$te['idtermino'];
            $clase = isset($excluidos[$id]) ? 'excluido' : (isset($marcados[$id]) ? 'marcado' : ''); ?>
            <li>
                <div class="d-flex flex-wrap align-items-baseline gap-1">
                    <a href="<?= e(url('explorar', 'index', ['t' => [$id]])) ?>"
                       class="text-decoration-none nombre-termino <?= $te['hijos'] ? 'fw-semibold' : '' ?> <?= $clase ?>"
                       title="Buscar objetos con este término"><?= e($te['NOMBRE']) ?></a>
                    <span class="badge rounded-pill text-bg-light border fw-normal"
                          title="Objetos clasificados en el término o en sus subtérminos"><?= (int)$te['totalObjetos'] ?> obj.</span>
                    <?php if ($te['hijos']): ?>
                        <span class="small text-muted"><?= count($te['hijos']) ?> subtérmino(s)</span>
                    <?php endif; ?>
                    <?php if ($clase === 'marcado'): ?>
                        <span class="badge text-bg-primary fw-normal">incluido</span>
                    <?php elseif ($clase === 'excluido'): ?>
                        <span class="badge text-bg-danger fw-normal">excluido</span>
                    <?php endif; ?>
                </div>
                <?php if (trim((string)$te['DESCRIPCION']) !== ''): ?>
                    <div class="small text-muted"><?= e($te['DESCRIPCION']) ?></div>
                <?php endif; ?>
                <?php if ($te['hijos']) { $pintarTerminos($te['hijos']); } ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php };
?>
<style>
    .arbol-info { list-style: none; padding-left: 1rem; margin: .25rem 0 0; border-left: 1px dashed var(--bs-border-color); }
    .arbol-info > li { padding: .15rem 0; }
    .faceta-info > .arbol-info { padding-left: .75rem; border-left: 2px solid var(--bs-border-color); }
    .nombre-termino.marcado { background: var(--bs-primary-bg-subtle); border-radius: .3rem; padding: 0 .25rem; }
    .nombre-termino.excluido { background: rgba(var(--bs-danger-rgb), .1); color: var(--bs-danger); text-decoration: line-through !important; border-radius: .3rem; padding: 0 .25rem; }
    .faceta-info summary { cursor: pointer; list-style: none; }
    .faceta-info summary::-webkit-details-marker { display: none; }
    .faceta-info summary .bi-chevron-down { display: inline-block; transition: transform .15s; }
    .faceta-info:not([open]) summary .bi-chevron-down { transform: rotate(-90deg); }
    .lista-objetos-info { max-height: calc(100vh - 12rem); overflow-y: auto; }
</style>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0 me-auto"><i class="bi bi-info-circle text-primary"></i> Información y estructura</h1>
    <a href="<?= e($urlBusqueda) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i> Ir a la búsqueda</a>
</div>

<?php if ($hayFiltro): ?>
    <div class="alert alert-info small d-flex flex-wrap align-items-center gap-2 py-2">
        <i class="bi bi-funnel"></i>
        <span>Se muestra la información según los filtros de la búsqueda:</span>
        <?php if ($seleccion): ?><span class="badge text-bg-primary"><?= count($seleccion) ?> término(s) incluido(s) · <?= e($operador) ?></span><?php endif; ?>
        <?php if ($exclusion): ?><span class="badge text-bg-danger"><?= count($exclusion) ?> término(s) excluido(s)</span><?php endif; ?>
        <?php if ($texto !== ''): ?><span class="badge text-bg-warning fw-normal">texto: «<?= e($texto) ?>»</span><?php endif; ?>
        <a href="<?= url('informacion') ?>" class="ms-auto">Ver sin filtros</a>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Estructura completa de la taxonomía -->
    <div class="col-lg-7 col-xl-8">
        <?php if (!$arbol): ?>
            <div class="card shadow-sm"><div class="card-body text-muted">Aún no hay taxonomías registradas.</div></div>
        <?php endif; ?>
        <?php foreach ($arbol as $tax): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-semibold me-auto"><i class="bi bi-diagram-3 text-primary"></i> <?= e($tax['NOMBRE_TAXONOMIA']) ?></span>
                    <?php if (!empty($tax['esPrincipal'])): ?><span class="badge text-bg-primary">Principal</span><?php endif; ?>
                    <span class="badge text-bg-light border fw-normal"><?= count($tax['facetas']) ?> faceta(s)</span>
                    <span class="badge text-bg-light border fw-normal"><?= count($tax['objetos']) ?> objeto(s) clasificados</span>
                </div>
                <div class="card-body">
                    <?php if (!$tax['facetas']): ?>
                        <p class="small text-muted mb-0">Sin facetas.</p>
                    <?php endif; ?>
                    <?php foreach ($tax['facetas'] as $f):
                        $totalTerminos = 0;
                        $contar = function (array $ts) use (&$contar, &$totalTerminos): void {
                            foreach ($ts as $t) { $totalTerminos++; $contar($t['hijos']); }
                        };
                        $contar($f['terminos']); ?>
                        <details class="faceta-info mb-3" open>
                            <summary class="d-flex flex-wrap align-items-center gap-2">
                                <i class="bi bi-chevron-down text-muted small"></i>
                                <span class="fw-semibold"><i class="bi bi-layers text-primary"></i> <?= e($f['NOMBRE_FACETA']) ?></span>
                                <span class="small text-muted"><?= $totalTerminos ?> término(s)</span>
                            </summary>
                            <?php if (trim((string)($f['DESCRIPCION'] ?? '')) !== ''): ?>
                                <p class="small text-muted mb-1 ms-3"><?= e($f['DESCRIPCION']) ?></p>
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

    <!-- Objetos que corresponden a los filtros -->
    <div class="col-lg-5 col-xl-4">
        <div class="card shadow-sm sticky-top" style="top: 1rem; z-index: 1;">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fw-semibold me-auto"><i class="bi bi-syringe"></i> Objetos</span>
                <span class="badge text-bg-light border"><?= count($resultados) ?> de <?= (int)$totalObjetos ?></span>
            </div>
            <div class="list-group list-group-flush lista-objetos-info">
                <?php if (!$resultados): ?>
                    <div class="list-group-item text-muted small">Ningún objeto corresponde a los filtros.</div>
                <?php endif; ?>
                <?php foreach ($resultados as $o):
                    // Términos del objeto que coinciden con el filtro «Incluir»
                    $coinciden = [];
                    foreach ($o['terminos'] as $terminos) {
                        foreach ($terminos as $te) {
                            if (isset($marcados[(int)$te['idtermino']]) && $te['especifico']) {
                                $coinciden[] = $te['NOMBRE'];
                            }
                        }
                    } ?>
                    <a class="list-group-item list-group-item-action"
                       href="<?= e(url('informacion', 'ver', ['id' => $o['idobjeto'], 'volver' => $consulta])) ?>">
                        <div class="fw-semibold"><?= e($o['NOMBRE_OBJETO']) ?></div>
                        <?php if (trim((string)$o['descripcion']) !== ''): ?>
                            <div class="small text-muted text-truncate" title="<?= e($o['descripcion']) ?>"><?= e($o['descripcion']) ?></div>
                        <?php else: ?>
                            <div class="small text-muted fst-italic">Sin descripción.</div>
                        <?php endif; ?>
                        <?php if ($coinciden): ?>
                            <div class="mt-1">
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
