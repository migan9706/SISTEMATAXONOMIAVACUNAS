<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= url('inicio') ?>">Inicio</a></li>
        <li class="breadcrumb-item"><a href="<?= url('taxonomia') ?>">Taxonomía</a></li>
        <li class="breadcrumb-item active"><?= e($taxonomia['NOMBRE_TAXONOMIA']) ?></li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
            <h2 class="mb-0"><?= e($taxonomia['NOMBRE_TAXONOMIA']) ?></h2>
            <?php if (!empty($taxonomia['esPrincipal'])): ?>
                <span class="badge text-bg-primary">
                    <i class="bi bi-shield-lock"></i> Principal
                </span>
            <?php endif; ?>
        </div>
        <p class="text-muted mb-0">Administración de estructura y relaciones</p>
    </div>
    <a href="<?= url('taxonomia') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
</div>

<div class="row g-3 mb-4">
    <?php
    $indicadores = [
        ['Facetas', 'bi-layers', $totales['facetas']],
        ['Términos', 'bi-tags', $totales['terminos']],
        ['Objetos', 'bi-syringe', $totales['objetos']],
        ['Relaciones', 'bi-link-45deg', $totales['relaciones']]
    ];
    foreach ($indicadores as [$nombre, $icono, $total]):
    ?>
        <div class="col-6 col-lg-3">
            <div class="tx-indicador">
                <i class="bi <?= e($icono) ?>"></i>
                <div>
                    <strong><?= (int)$total ?></strong>
                    <span><?= e($nombre) ?></span>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<section class="tx-card mb-4">
    <form method="post" action="<?= url('taxonomia', 'actualizar') ?>" class="row g-3 align-items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="orig[idtaxonomia]" value="<?= e($taxonomia['idtaxonomia']) ?>">
        <input type="hidden" name="idtaxonomia" value="<?= e($taxonomia['idtaxonomia']) ?>">

        <div class="col-md">
            <label class="form-label">Nombre de la taxonomía</label>
            <input type="text" name="NOMBRE_TAXONOMIA" class="form-control"
                   maxlength="255" required value="<?= e($taxonomia['NOMBRE_TAXONOMIA']) ?>">
        </div>

        <div class="col-md-auto">
            <button class="btn btn-primary">
                <i class="bi bi-check-lg"></i> Guardar cambios
            </button>
        </div>
    </form>
</section>

<div class="tx-editor" id="editorTaxonomia">
    <aside class="tx-card">
        <div class="tx-encabezado">
            <h5><i class="bi bi-layers"></i> Facetas</h5>
                <button type="button" class="btn btn-sm btn-outline-primary" id="nuevaFaceta" title="Nueva faceta">
                    <i class="bi bi-plus-lg"></i>
                </button>
        </div>

    <div id="listaFacetas" class="tx-lista">
        <?php foreach ($facetas as $f): ?>
            <div class="tx-fila">
                <button type="button" class="tx-opcion" data-faceta="<?= e($f['idfaceta']) ?>">
                    <i class="bi bi-folder2"></i>
                    <span><?= e($f['NOMBRE_FACETA']) ?></span>
                    <small><?= (int)$f['total_terminos'] ?></small>
                </button>

                <div class="tx-acciones">
                    <button type="button" class="tx-btn" data-editar-faceta="<?= e($f['idfaceta']) ?>" title="Editar faceta">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="tx-btn tx-btn-danger" data-eliminar-faceta="<?= e($f['idfaceta']) ?>" title="Eliminar faceta">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (!$facetas): ?>
            <p class="text-muted small">No hay facetas registradas.</p>
        <?php endif; ?>
        </div>
    </aside>

    <section class="tx-card">
        <div class="tx-encabezado">
            <h5><i class="bi bi-diagram-3"></i> Términos</h5>
                <div class="tx-acciones">
                    <button type="button" class="btn btn-sm btn-outline-secondary"
                            id="expandirTerminos" title="Expandir todos" disabled>
                        <i class="bi bi-arrows-expand"></i>
                    </button>

                    <button type="button" class="btn btn-sm btn-outline-secondary"
                            id="contraerTerminos" title="Contraer todos" disabled>
                        <i class="bi bi-arrows-collapse"></i>
                    </button>

                    <button type="button" class="btn btn-sm btn-outline-primary"
                            id="nuevoTermino" title="Nuevo término" disabled>
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
        </div>

        <p class="text-muted small" id="nombreFaceta">Selecciona una faceta.</p>
        <p class="text-muted small mb-3 d-none tx-descripcion" id="descripcionFaceta"></p>
        <input type="search" class="form-control form-control-sm mb-3"
               id="buscarTermino" placeholder="Buscar término..." disabled>
        <div id="arbolTerminos" class="tx-arbol"></div>
    </section>

<section class="tx-card">
    <div class="tx-encabezado">
        <h5><i class="bi bi-link-45deg"></i> Objetos asociados</h5>

        <div class="tx-acciones">
            <button type="button" class="btn btn-sm btn-outline-primary"
                    id="catalogoObjetos" title="Catálogo de objetos" disabled>
                <i class="bi bi-collection"></i>
            </button>

            <button type="button" class="btn btn-sm btn-outline-primary"
                    id="asociarObjeto" title="Asociar objeto existente" disabled>
                <i class="bi bi-link-45deg"></i>
            </button>

            <button type="button" class="btn btn-sm btn-outline-primary"
                    id="nuevoObjeto" title="Crear objeto" disabled>
                <i class="bi bi-plus-lg"></i>
            </button>
        </div>
    </div>

    <p class="text-muted small" id="nombreTermino">Selecciona un término.</p>

    <input type="search" class="form-control form-control-sm mb-3"
           id="buscarObjeto" placeholder="Buscar objeto..." disabled>

    <div id="listaObjetos" class="tx-lista"></div>
</section>
</div>

<div class="modal fade" id="modalFaceta" tabindex="-1" aria-labelledby="tituloModalFaceta" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="formFaceta" action="<?= url('taxonomia', 'gestionarFaceta') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="idtaxonomia" value="<?= e($taxonomia['idtaxonomia']) ?>">
                <input type="hidden" name="idfaceta" id="facetaId">
                <input type="hidden" name="operacion" id="facetaOperacion">

                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalFaceta">Faceta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="errorFaceta" role="alert"></div>

                    <div class="tx-contexto mb-3">
                        <div class="tx-contexto-item">
                            <i class="bi bi-diagram-3"></i>
                            <div>
                                <small>Taxonomía</small>
                                <strong><?= e($taxonomia['NOMBRE_TAXONOMIA']) ?></strong>
                            </div>
                        </div>
                    </div>

                    <div id="camposFaceta">
                        <div class="mb-3">
                            <label class="form-label" for="facetaNombre">
                                Nombre de la faceta <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" name="nombre" id="facetaNombre"
                                maxlength="255" autocomplete="off" required>
                        </div>

                        <div>
                            <label class="form-label" for="facetaDescripcion">Descripción</label>
                            <textarea class="form-control" name="descripcion" id="facetaDescripcion"
                                    rows="4" maxlength="65535" placeholder="Descripción de la faceta (opcional)"></textarea>
                        </div>
                    </div>

                    <div class="d-none" id="confirmarEliminarFaceta">
                        <p class="mb-1">¿Deseas eliminar esta faceta?</p>
                        <strong id="nombreFacetaEliminar"></strong>
                        <p class="text-muted small mt-2 mb-0">
                            Solo se pueden eliminar facetas sin términos asociados.
                        </p>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="guardarFaceta">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTermino" tabindex="-1" aria-labelledby="tituloModalTermino" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="formTermino" action="<?= url('taxonomia', 'gestionarTermino') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="idtaxonomia" value="<?= e($taxonomia['idtaxonomia']) ?>">
                <input type="hidden" name="idfaceta" id="terminoFacetaId">
                <input type="hidden" name="idtermino" id="terminoId">
                <input type="hidden" name="operacion" id="terminoOperacion">

                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalTermino">Término</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="errorTermino" role="alert"></div>

                    <div class="tx-contexto mb-3">
                        <div class="tx-contexto-item">
                            <i class="bi bi-diagram-3"></i>
                            <div>
                                <small>Taxonomía</small>
                                <strong><?= e($taxonomia['NOMBRE_TAXONOMIA']) ?></strong>
                            </div>
                        </div>

                        <div class="tx-contexto-item">
                            <i class="bi bi-layers"></i>
                            <div>
                                <small>Faceta</small>
                                <strong id="terminoFacetaNombre"></strong>
                            </div>
                        </div>
                    </div>

                    <div id="camposTermino">
                        <div class="mb-3">
                            <label class="form-label" for="terminoNombre">Nombre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nombre"
                                   id="terminoNombre" maxlength="255" autocomplete="off" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="terminoPadre">Término padre</label>
                            <select class="form-select" name="idpadre" id="terminoPadre">
                                <option value="">Sin padre (término raíz)</option>
                            </select>
                            <div class="form-text">Solo se muestran términos válidos de la faceta actual.</div>
                        </div>

                        <div>
                            <label class="form-label" for="terminoDescripcion">Descripción</label>
                            <textarea class="form-control" name="descripcion"
                                      id="terminoDescripcion" rows="4" maxlength="65535"
                                      placeholder="Descripción del término (opcional)"></textarea>
                        </div>
                    </div>

                    <div class="d-none" id="confirmarEliminarTermino">
                        <p class="mb-1">¿Deseas eliminar este término?</p>
                        <strong id="nombreTerminoEliminar"></strong>
                        <p class="text-muted small mt-2 mb-0">
                            El término no debe contener subtérminos ni objetos asociados.
                        </p>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="guardarTermino">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalObjeto" tabindex="-1"
     aria-labelledby="tituloModalObjeto" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <form id="formObjeto" action="<?= url('taxonomia', 'gestionarObjeto') ?>" method="post">
                <?= csrf_field() ?>

                <input type="hidden" name="idtaxonomia" value="<?= e($taxonomia['idtaxonomia']) ?>">
                <input type="hidden" name="idfaceta" id="objetoFacetaId">
                <input type="hidden" name="idtermino" id="objetoTerminoId">
                <input type="hidden" name="idobjeto" id="objetoId">
                <input type="hidden" name="operacion" id="objetoOperacion">

                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalObjeto">Objeto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                            aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-danger d-none" id="errorObjeto" role="alert"></div>

                    <div class="tx-contexto mb-3">
                        <div class="tx-contexto-item">
                            <i class="bi bi-diagram-3"></i>
                            <div>
                                <small>Taxonomía</small>
                                <strong><?= e($taxonomia['NOMBRE_TAXONOMIA']) ?></strong>
                            </div>
                        </div>

                        <div class="tx-contexto-item">
                            <i class="bi bi-layers"></i>
                            <div>
                                <small>Faceta</small>
                                <strong id="objetoFacetaNombre"></strong>
                            </div>
                        </div>

                        <div class="tx-contexto-item">
                            <i class="bi bi-tag"></i>
                            <div>
                                <small>Término</small>
                                <strong id="objetoTerminoNombre"></strong>
                            </div>
                        </div>
                    </div>

                    <div id="camposObjeto" class="d-none">
                        <div class="mb-3">
                            <label class="form-label" for="objetoNombre">
                                Nombre <span class="text-danger">*</span>
                            </label>
                            <input class="form-control" name="nombre" id="objetoNombre"
                                   maxlength="255" autocomplete="off">
                        </div>

                        <div>
                            <label class="form-label" for="objetoDescripcion">Descripción</label>
                            <textarea class="form-control" name="descripcion"
                                      id="objetoDescripcion" rows="5"
                                      maxlength="65535"></textarea>
                        </div>

                        <div id="avisoEditarObjeto" class="alert alert-warning mt-3 mb-0 d-none">
                            <i class="bi bi-info-circle"></i>
                            Los cambios se aplicarán a todas las taxonomías y términos
                            en los que esté asociado este objeto.
                        </div>
                    </div>

                    <div id="selectorObjeto" class="d-none">
                        <label class="form-label" for="buscarCatalogoObjeto">Buscar en el catálogo</label>

                        <input type="search" id="buscarCatalogoObjeto"
                               class="form-control mb-3" placeholder="Nombre del objeto...">

                        <div id="listaCatalogoObjeto" class="tx-catalogo"></div>
                    </div>

                    <div id="confirmarObjeto" class="d-none">
                        <p id="mensajeConfirmarObjeto" class="mb-2"></p>
                        <strong id="nombreConfirmarObjeto"></strong>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">Cancelar</button>

                    <button type="submit" class="btn btn-primary"
                            id="guardarObjeto">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="application/json" id="datosTaxonomia">
<?= json_encode([
    'taxonomia' => $taxonomia,
    'facetas' => $facetas,
    'terminos' => $terminos,
    'relaciones' => $relaciones,
    'objetos' => $objetos
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>
</script>

<script src="assets/js/taxonomia.js?v=12" defer></script>