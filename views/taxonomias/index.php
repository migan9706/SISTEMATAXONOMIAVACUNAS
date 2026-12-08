<?php
$tituloLista = 'Taxonomías'; $iconoLista = 'bi-diagram-3'; $rutaLista = 'taxonomia'; $textoNuevo = 'Nueva taxonomía';
require __DIR__ . '/../partials/encabezado_lista.php';
?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th style="width:90px">ID</th><th>Nombre</th><th>Contenido</th><?php if ($esAdmin): ?><th class="text-end">Acciones</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php if (!$registros): ?>
                <tr><td colspan="<?= $esAdmin ? 4 : 3 ?>" class="text-center text-muted py-4">No hay taxonomías registradas.</td></tr>
            <?php endif; ?>
            <?php foreach ($registros as $r): ?>
                <tr>
                    <td><?= e($r['idtaxonomia']) ?></td>
                    <td>
                        <?= e($r['NOMBRE_TAXONOMIA']) ?>
                        <?php if ($r['esPrincipal']): ?>
                            <span class="badge text-bg-primary ms-1"><i class="bi bi-shield-lock"></i> Principal</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted small">
                        Facetas: <?= (int)$r['totalFacetas'] ?> · Términos: <?= (int)$r['totalTerminos'] ?> · Relaciones: <?= (int)$r['totalRelaciones'] ?>
                    </td>
                    <?php if ($esAdmin): ?>
                    <td class="text-end acciones">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= url('taxonomia', 'editar', ['idtaxonomia' => $r['idtaxonomia']]) ?>">
                            <i class="bi bi-pencil"></i> Editar
                        </a>
                        <?php if ($motivo = Taxonomia::motivoNoEliminable($r)): ?>
                            <span class="d-inline-block" tabindex="0" title="<?= e($motivo) ?>">
                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled><i class="bi bi-lock"></i> Eliminar</button>
                            </span>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-bs-toggle="modal" data-bs-target="#modalEliminar"
                                    data-id="<?= e($r['idtaxonomia']) ?>" data-nombre="<?= e($r['NOMBRE_TAXONOMIA']) ?>">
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
<!-- Confirmación por escrito. Es solo una ayuda: TaxonomiaController::puedeEliminar() repite todas las validaciones. -->
<div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="<?= url('taxonomia', 'eliminar') ?>" class="modal-content" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="idtaxonomia" value="">
            <div class="modal-header">
                <h2 class="modal-title h5" id="modalEliminarTitulo">Eliminar taxonomía</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i>
                    Se eliminará <strong class="text-break" data-nombre-taxonomia></strong>. Esta acción no se puede deshacer.
                </div>
                <label for="confirmacion" class="form-label">
                    Para continuar, escribe <strong><?= e(Taxonomia::PALABRA_CONFIRMACION) ?></strong>:
                </label>
                <input type="text" class="form-control" id="confirmacion" name="confirmacion" required
                       autocapitalize="off" spellcheck="false" data-palabra="<?= e(Taxonomia::PALABRA_CONFIRMACION) ?>">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger" disabled><i class="bi bi-trash"></i> Eliminar esta taxonomía</button>
            </div>
        </form>
    </div>
</div>
<script>
    (function () {
        const modal = document.getElementById('modalEliminar');
        const campo = modal.querySelector('#confirmacion');
        const boton = modal.querySelector('button[type="submit"]');
        const revisar = function () { boton.disabled = campo.value !== campo.dataset.palabra; };

        // Cada vez que se abre: datos de la taxonomía elegida y campo vacío
        modal.addEventListener('show.bs.modal', function (ev) {
            modal.querySelector('[name="idtaxonomia"]').value = ev.relatedTarget.dataset.id;
            modal.querySelector('[data-nombre-taxonomia]').textContent = ev.relatedTarget.dataset.nombre;
            campo.value = '';
            revisar();
        });
        modal.addEventListener('shown.bs.modal', function () { campo.focus(); });
        campo.addEventListener('input', revisar);
    })();
</script>
<?php endif; ?>
