<?php
$tituloLista = 'Taxonomías';
$iconoLista = 'bi-diagram-3';
$rutaLista = 'taxonomia';
$textoNuevo = 'Nueva taxonomía';
require __DIR__ . '/../partials/encabezado_lista.php';
?>

<p class="text-muted mb-4">Selecciona una taxonomía para administrar su estructura y relaciones.</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:70px">ID</th>
                    <th>Taxonomía</th>
                    <th class="text-center">Facetas</th>
                    <th class="text-center">Términos</th>
                    <th class="text-center">Objetos</th>
                    <th class="text-center">Relaciones</th>
                    <?php if ($esAdmin): ?><th class="text-end">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!$registros): ?>
                    <tr>
                        <td colspan="<?= $esAdmin ? 7 : 6 ?>" class="text-center text-muted py-4">
                            No hay taxonomías registradas.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($registros as $r):
                    $id = (int)$r['idtaxonomia'];
                    $principal = !empty($r['esPrincipal']);
                    $urlEditar = url('taxonomia', 'editar', ['idtaxonomia' => $id]);
                    $motivo = Taxonomia::motivoNoEliminable($r);
                ?>
                    <tr>
                        <td class="text-muted"><?= $id ?></td>
                        <td>
                            <?php if ($esAdmin): ?>
                                <a class="fw-semibold text-decoration-none" href="<?= e($urlEditar) ?>">
                                    <?= e($r['NOMBRE_TAXONOMIA']) ?>
                                </a>
                            <?php else: ?>
                                <span class="fw-semibold"><?= e($r['NOMBRE_TAXONOMIA']) ?></span>
                            <?php endif; ?>

                            <?php if ($principal): ?>
                                <span class="badge text-bg-primary ms-1">
                                    <i class="bi bi-shield-lock"></i> Principal
                                </span>
                            <?php endif; ?>
                        </td>

                        <td class="text-center"><?= (int)($r['totalFacetas'] ?? $r['total_facetas'] ?? 0) ?></td>
                        <td class="text-center"><?= (int)($r['totalTerminos'] ?? $r['total_terminos'] ?? 0) ?></td>
                        <td class="text-center"><?= (int)($r['totalObjetos'] ?? $r['total_objetos'] ?? 0) ?></td>
                        <td class="text-center"><?= (int)($r['totalRelaciones'] ?? $r['total_relaciones'] ?? 0) ?></td>

                        <?php if ($esAdmin): ?>
                            <td class="text-end acciones text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e($urlEditar) ?>">
                                    <i class="bi bi-pencil-square"></i> Editar
                                </a>

                                <?php if ($motivo): ?>
                                    <span class="d-inline-block" tabindex="0" title="<?= e($motivo) ?>">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled>
                                            <i class="bi bi-lock"></i> Eliminar
                                        </button>
                                    </span>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal" data-bs-target="#modalEliminar"
                                            data-id="<?= $id ?>" data-nombre="<?= e($r['NOMBRE_TAXONOMIA']) ?>">
                                        <i class="bi bi-trash"></i> Eliminar
                                    </button>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($esAdmin): ?>
    <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="post" action="<?= e(url('taxonomia', 'eliminar')) ?>" class="modal-content" autocomplete="off">
                <?= csrf_field() ?>
                <input type="hidden" name="idtaxonomia" value="">

                <div class="modal-header">
                    <h2 class="modal-title h5" id="modalEliminarTitulo">
                        <i class="bi bi-trash text-danger"></i> Eliminar taxonomía
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i>
                        Se eliminará <strong class="text-break" data-nombre-taxonomia></strong>.
                        Esta acción no se puede deshacer.
                    </div>

                    <label for="confirmacion" class="form-label">
                        Para continuar, escribe <strong><?= e(Taxonomia::PALABRA_CONFIRMACION) ?></strong>:
                    </label>

                    <input type="text" class="form-control" id="confirmacion" name="confirmacion"
                           required autocapitalize="off" spellcheck="false"
                           data-palabra="<?= e(Taxonomia::PALABRA_CONFIRMACION) ?>">
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger" disabled>
                        <i class="bi bi-trash"></i> Eliminar taxonomía
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (() => {
            'use strict';

            const modal = document.getElementById('modalEliminar');
            const formulario = modal.querySelector('form');
            const campo = modal.querySelector('#confirmacion');
            const boton = formulario.querySelector('[type="submit"]');
            const revisar = () => boton.disabled = campo.value !== campo.dataset.palabra;

            modal.addEventListener('show.bs.modal', ({ relatedTarget }) => {
                formulario.reset();
                formulario.elements.idtaxonomia.value = relatedTarget?.dataset.id ?? '';
                modal.querySelector('[data-nombre-taxonomia]').textContent = relatedTarget?.dataset.nombre ?? '';
                revisar();
            });

            modal.addEventListener('shown.bs.modal', () => campo.focus());
            campo.addEventListener('input', revisar);

            formulario.addEventListener('submit', evento => {
                if (!formulario.elements.idtaxonomia.value || campo.value !== campo.dataset.palabra) {
                    evento.preventDefault();
                    return;
                }

                boton.disabled = true;
                boton.textContent = 'Eliminando...';
            });
        })();
    </script>
<?php endif; ?>