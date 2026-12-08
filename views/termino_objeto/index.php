<?php
$tituloLista = 'Términos ↔ Objetos'; $iconoLista = 'bi-link-45deg'; $rutaLista = 'termino_objeto'; $textoNuevo = 'Nueva relación';
require __DIR__ . '/../partials/encabezado_lista.php';
?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Término</th><th>Objeto</th><?php if ($esAdmin): ?><th class="text-end">Acciones</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php if (!$registros): ?>
                <tr><td colspan="<?= $esAdmin ? 3 : 2 ?>" class="text-center text-muted py-4">No hay relaciones registradas.</td></tr>
            <?php endif; ?>
            <?php foreach ($registros as $r):
                $claves = ['termino_idtermino' => $r['termino_idtermino'], 'objeto_idobjeto' => $r['objeto_idobjeto']]; ?>
                <tr>
                    <td><span class="text-muted small">#<?= e($r['termino_idtermino']) ?></span> <?= e($r['NOMBRE_TERMINO']) ?></td>
                    <td><span class="text-muted small">#<?= e($r['objeto_idobjeto']) ?></span> <?= e($r['NOMBRE_OBJETO']) ?></td>
                    <?php if ($esAdmin): ?>
                    <td class="text-end acciones">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= url('termino_objeto', 'editar', $claves) ?>">
                            <i class="bi bi-pencil"></i> Editar
                        </a>
                        <?php $rutaEliminar = 'termino_objeto'; require __DIR__ . '/../partials/eliminar.php'; ?>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
