<?php
/**
 * Administración de usuarios (solo administradores).
 * La contraseña se guarda cifrada con MD5.
 */
class UsuarioController extends CrudController
{
    protected function configurar(): void
    {
        $this->modelo = new Usuario();
        $this->ruta = 'usuario';
        $this->vistas = 'usuarios';
        $this->titulo = 'Usuarios';
    }

    protected function registroNuevo(): array
    {
        return ['idusuario' => '', 'esAdministrador' => 0];
    }

    public function editar(): void
    {
        $claves = $this->clavesDesde($_GET);
        $registro = $claves ? $this->modelo->find($claves) : null;
        if (!$registro) {
            $this->flash('danger', 'El usuario no existe.');
            $this->redirect($this->ruta);
        }
        unset($registro['contraseña']); // nunca se envía el hash a la vista
        $this->mostrarFormulario($registro, false, [], $claves);
    }

    protected function leerFormulario(): array
    {
        return [
            'idusuario'       => trim((string)($_POST['idusuario'] ?? '')),
            'contraseña'      => (string)($_POST['contrasena'] ?? ''),
            'confirmar'       => (string)($_POST['confirmar'] ?? ''),
            'esAdministrador' => isset($_POST['esAdministrador']) ? 1 : 0,
        ];
    }

    protected function validar(array $datos, bool $esNuevo): array
    {
        $errores = [];
        $this->validarTexto($datos['idusuario'], 'El usuario', 55, $errores);

        $contrasena = $datos['contraseña'];
        if ($esNuevo || $contrasena !== '') {
            if (mb_strlen($contrasena) < MIN_PASSWORD) {
                $errores[] = 'La contraseña debe tener al menos ' . MIN_PASSWORD . ' caracteres.';
            } elseif ($contrasena !== $datos['confirmar']) {
                $errores[] = 'Las contraseñas no coinciden.';
            }
        }

        // No permitir quitar el rol al último administrador
        if (!$esNuevo && !$datos['esAdministrador']) {
            $actual = $this->modelo->find(['idusuario' => $datos['idusuario']]);
            if ($actual && (int)$actual['esAdministrador'] === 1 && $this->modelo->contarAdministradores() <= 1) {
                $errores[] = 'Debe existir al menos un administrador.';
            }
        }
        return $errores;
    }

    protected function prepararParaGuardar(array $datos, bool $esNuevo): array
    {
        unset($datos['confirmar']);
        if ($datos['contraseña'] === '') {
            unset($datos['contraseña']); // al editar, vacío = conservar la contraseña actual
        } else {
            $datos['contraseña'] = Usuario::cifrar($datos['contraseña']);
        }
        return $datos;
    }

    protected function puedeEliminar(array $claves): ?string
    {
        if ($claves['idusuario'] === $this->usuarioActual['idusuario']) {
            return 'No puedes eliminar tu propio usuario.';
        }
        $usuario = $this->modelo->find($claves);
        if ($usuario && (int)$usuario['esAdministrador'] === 1 && $this->modelo->contarAdministradores() <= 1) {
            return 'No puedes eliminar al último administrador.';
        }
        return null;
    }

    protected function despuesDeActualizar(array $claves, array $datos): void
    {
        // Si el administrador se quitó su propio rol, ya no puede ver esta sección
        if ($claves['idusuario'] === $this->usuarioActual['idusuario'] && !$datos['esAdministrador']) {
            $this->flash('success', 'Usuario actualizado. Ya no tienes permisos de administrador.');
            $this->redirect('inicio');
        }
    }
}
