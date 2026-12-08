<?php
class TerminoController extends CrudController
{
    protected function configurar(): void
    {
        $this->modelo = new Termino();
        $this->ruta = 'termino';
        $this->vistas = 'terminos';
        $this->titulo = 'Términos';
        $this->campoNombre = 'NOMBRE';
    }

    protected function datosExtra(): array
    {
        return [
            'facetas'  => (new Faceta())->all(),
            'terminos' => $this->modelo->all(), // posibles términos padre
        ];
    }

    protected function leerFormulario(): array
    {
        $descripcion = trim((string)($_POST['DESCRIPCION'] ?? ''));
        $padre = trim((string)($_POST['termino_idtermino'] ?? ''));
        return [
            'idtermino'         => trim((string)($_POST['idtermino'] ?? '')),
            'NOMBRE'            => trim((string)($_POST['NOMBRE'] ?? '')),
            'DESCRIPCION'       => $descripcion === '' ? null : $descripcion, // columna opcional (NULL)
            'faceta_idfaceta'   => trim((string)($_POST['faceta_idfaceta'] ?? '')),
            'termino_idtermino' => $padre === '' ? null : $padre,              // sin padre = término principal
        ];
    }

    protected function validar(array $datos, bool $esNuevo): array
    {
        $errores = [];
        $this->validarTexto($datos['NOMBRE'], 'El nombre', 255, $errores);
        $this->validarTexto($datos['DESCRIPCION'], 'La descripción', 65535, $errores, false);
        if ($datos['faceta_idfaceta'] === '') {
            $errores[] = 'Selecciona una faceta.';
        }
        if ($errores) {
            return $errores;
        }

        $id = (int)$datos['idtermino'];

        // El término padre debe existir, ser de la misma faceta y no generar ciclos
        if ($datos['termino_idtermino'] !== null) {
            $idPadre = (int)$datos['termino_idtermino'];
            $padre = $this->modelo->find(['idtermino' => $idPadre]);
            if (!$padre) {
                $errores[] = 'El término padre seleccionado no existe.';
            } elseif ((string)$padre['faceta_idfaceta'] !== $datos['faceta_idfaceta']) {
                $errores[] = 'El término padre debe pertenecer a la misma faceta.';
            } elseif (!$esNuevo && in_array($idPadre, Termino::subarbol($id, $this->modelo->padres()), true)) {
                $errores[] = 'Un término no puede tener como padre a sí mismo ni a uno de sus subtérminos.';
            }
        }

        // Si cambia de faceta, sus subtérminos quedarían en otra faceta
        if (!$esNuevo) {
            $actual = $this->modelo->find(['idtermino' => $id]);
            if ($actual && (string)$actual['faceta_idfaceta'] !== $datos['faceta_idfaceta'] && $this->modelo->tieneHijos($id)) {
                $errores[] = 'No puedes cambiar la faceta de un término que tiene subtérminos; muévelos o elimínalos primero.';
            }
        }
        return $errores;
    }

    protected function puedeEliminar(array $claves): ?string
    {
        return $this->modelo->tieneHijos((int)$claves['idtermino'])
            ? 'No puedes eliminar un término que tiene subtérminos; elimínalos o cámbialos de padre primero.'
            : null;
    }
}
