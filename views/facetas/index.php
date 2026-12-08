<?php
$tituloLista = 'Facetas'; $iconoLista = 'bi-layers'; $rutaLista = 'faceta'; $textoNuevo = 'Nueva faceta';
require __DIR__ . '/../partials/encabezado_lista.php';
?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th style="width:90px">ID</th><th>Nombre</th><th>Descripción</th><th>Taxonomía</th><?php if ($esAdmin): ?><th class="text-end">Acciones</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php if (!$registros): ?>
                <tr><td colspan="<?= $esAdmin ? 5 : 4 ?>" class="text-center text-muted py-4">No hay facetas registradas.</td></tr>
            <?php endif; ?>
            <?php foreach ($registros as $r): ?>
                <tr>
                    <td><?= e($r['idfaceta']) ?></td>
                    <td><?= e($r['NOMBRE_FACETA']) ?></td>
                    <td class="text-muted small"><?= nl2br(e(mb_strimwidth((string)$r['DESCRIPCION'], 0, 140, '…'))) ?></td>
                    <td><span class="badge text-bg-secondary"><?= e($r['NOMBRE_TAXONOMIA']) ?></span></td>
                    <?php if ($esAdmin): ?>
                    <td class="text-end acciones">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= url('faceta', 'editar', ['idfaceta' => $r['idfaceta']]) ?>">
                            <i class="bi bi-pencil"></i> Editar
                        </a>
                        <?php $rutaEliminar = 'faceta'; $claves = ['idfaceta' => $r['idfaceta']];
                        require __DIR__ . '/../partials/eliminar.php'; ?>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
