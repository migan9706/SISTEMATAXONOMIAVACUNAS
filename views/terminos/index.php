<?php
$tituloLista = 'Términos'; $iconoLista = 'bi-tags'; $rutaLista = 'termino'; $textoNuevo = 'Nuevo término';
require __DIR__ . '/../partials/encabezado_lista.php';
?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th style="width:90px">ID</th><th>Nombre</th><th>Término padre</th><th>Descripción</th><th>Faceta</th><?php if ($esAdmin): ?><th class="text-end">Acciones</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php if (!$registros): ?>
                <tr><td colspan="<?= $esAdmin ? 6 : 5 ?>" class="text-center text-muted py-4">No hay términos registrados.</td></tr>
            <?php endif; ?>
            <?php foreach ($registros as $r): ?>
                <tr>
                    <td><?= e($r['idtermino']) ?></td>
                    <td class="fw-semibold"><?= e($r['NOMBRE']) ?></td>
                    <td><?= $r['NOMBRE_PADRE'] !== null ? e($r['NOMBRE_PADRE']) : '<span class="text-muted small">— Principal —</span>' ?></td>
                    <td class="text-muted small"><?= nl2br(e(mb_strimwidth((string)$r['DESCRIPCION'], 0, 140, '…'))) ?></td>
                    <td>
                        <?= e($r['NOMBRE_FACETA']) ?>
                        <div class="small text-muted"><?= e($r['NOMBRE_TAXONOMIA']) ?></div>
                    </td>
                    <?php if ($esAdmin): ?>
                    <td class="text-end acciones">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= url('termino', 'editar', ['idtermino' => $r['idtermino']]) ?>">
                            <i class="bi bi-pencil"></i> Editar
                        </a>
                        <?php $rutaEliminar = 'termino'; $claves = ['idtermino' => $r['idtermino']];
                        require __DIR__ . '/../partials/eliminar.php'; ?>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
