<?php
$tituloLista = 'Taxonomías'; $iconoLista = 'bi-diagram-3'; $rutaLista = 'taxonomia'; $textoNuevo = 'Nueva taxonomía';
require __DIR__ . '/../partials/encabezado_lista.php';
?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th style="width:90px">ID</th><th>Nombre</th><?php if ($esAdmin): ?><th class="text-end">Acciones</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php if (!$registros): ?>
                <tr><td colspan="<?= $esAdmin ? 3 : 2 ?>" class="text-center text-muted py-4">No hay taxonomías registradas.</td></tr>
            <?php endif; ?>
            <?php foreach ($registros as $r): ?>
                <tr>
                    <td><?= e($r['idtaxonomia']) ?></td>
                    <td><?= e($r['NOMBRE_TAXONOMIA']) ?></td>
                    <?php if ($esAdmin): ?>
                    <td class="text-end acciones">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= url('taxonomia', 'editar', ['idtaxonomia' => $r['idtaxonomia']]) ?>">
                            <i class="bi bi-pencil"></i> Editar
                        </a>
                        <?php $rutaEliminar = 'taxonomia'; $claves = ['idtaxonomia' => $r['idtaxonomia']];
                        require __DIR__ . '/../partials/eliminar.php'; ?>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
