<?php
$tituloLista = 'Usuarios'; $iconoLista = 'bi-people'; $rutaLista = 'usuario'; $textoNuevo = 'Nuevo usuario';
require __DIR__ . '/../partials/encabezado_lista.php';
?>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Usuario</th><th>Rol</th><th class="text-end">Acciones</th></tr>
            </thead>
            <tbody>
            <?php foreach ($registros as $r): ?>
                <tr>
                    <td>
                        <i class="bi bi-person"></i> <?= e($r['idusuario']) ?>
                        <?php if ($r['idusuario'] === $usuarioActual['idusuario']): ?>
                            <span class="badge text-bg-info ms-1">Tú</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$r['esAdministrador'] === 1): ?>
                            <span class="badge text-bg-primary">Administrador</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Usuario</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end acciones">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= url('usuario', 'editar', ['idusuario' => $r['idusuario']]) ?>">
                            <i class="bi bi-pencil"></i> Editar
                        </a>
                        <?php if ($r['idusuario'] !== $usuarioActual['idusuario']):
                            $rutaEliminar = 'usuario'; $claves = ['idusuario' => $r['idusuario']];
                            require __DIR__ . '/../partials/eliminar.php';
                        endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
