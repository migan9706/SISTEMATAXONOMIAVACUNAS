<?php
class TaxonomiaController extends CrudController
{
    protected function configurar(): void
    {
        $this->modelo = new Taxonomia();
        $this->ruta = 'taxonomia';
        $this->vistas = 'taxonomias';
        $this->titulo = 'Taxonomías';
        $this->campoNombre = 'NOMBRE_TAXONOMIA';
    }

    /** El listado muestra también qué depende de cada taxonomía. */
    public function index(): void
    {
        $this->render('taxonomias/index', [
            'titulo'    => $this->titulo,
            'registros' => $this->modelo->conDependencias(),
        ]);
    }

    protected function leerFormulario(): array
    {
        return [
            'idtaxonomia'      => trim((string)($_POST['idtaxonomia'] ?? '')),
            'NOMBRE_TAXONOMIA' => trim((string)($_POST['NOMBRE_TAXONOMIA'] ?? '')),
        ];
    }

    protected function validar(array $datos, bool $esNuevo): array
    {
        $errores = [];
        $this->validarTexto($datos['NOMBRE_TAXONOMIA'], 'El nombre', 255, $errores);
        return $errores;
    }

    /**
     * Restricciones de eliminación, comprobadas siempre en el servidor:
     * debe existir, no ser la principal, no tener dependencias y venir confirmada por escrito.
     */
    protected function puedeEliminar(array $claves): ?string
    {
        $errores = [];
        $this->validarId($claves['idtaxonomia'], 'El ID de la taxonomía', $errores);
        if ($errores) {
            return $errores[0];
        }

        $taxonomia = $this->modelo->conDependencias((int)$claves['idtaxonomia'])[0] ?? null;
        if (!$taxonomia) {
            return 'La taxonomía que intentas eliminar ya no existe.';
        }
        if ($motivo = Taxonomia::motivoNoEliminable($taxonomia)) {
            return $motivo;
        }
        if (($_POST['confirmacion'] ?? null) !== Taxonomia::PALABRA_CONFIRMACION) {
            return 'No se eliminó la taxonomía: debes escribir «' . Taxonomia::PALABRA_CONFIRMACION . '» para confirmar.';
        }
        return null;
    }
}
