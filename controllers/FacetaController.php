<?php
class FacetaController extends CrudController
{
    protected function configurar(): void
    {
        $this->modelo = new Faceta();
        $this->ruta = 'faceta';
        $this->vistas = 'facetas';
        $this->titulo = 'Facetas';
        $this->campoNombre = 'NOMBRE_FACETA';
    }

    protected function datosExtra(): array
    {
        return ['taxonomias' => (new Taxonomia())->all()];
    }

    protected function leerFormulario(): array
    {
        return [
            'idfaceta'              => trim((string)($_POST['idfaceta'] ?? '')),
            'NOMBRE_FACETA'         => trim((string)($_POST['NOMBRE_FACETA'] ?? '')),
            'taxonomia_idtaxonomia' => trim((string)($_POST['taxonomia_idtaxonomia'] ?? '')),
        ];
    }

    protected function validar(array $datos, bool $esNuevo): array
    {
        $errores = [];
        $this->validarTexto($datos['NOMBRE_FACETA'], 'El nombre', 255, $errores);
        if ($datos['taxonomia_idtaxonomia'] === '') {
            $errores[] = 'Selecciona una taxonomía.';
        }
        return $errores;
    }
}
