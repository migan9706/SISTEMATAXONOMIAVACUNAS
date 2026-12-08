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
        $descripcion = trim(str_replace("\r\n", "\n", (string)($_POST['DESCRIPCION'] ?? '')));
        return [
            'idfaceta'              => trim((string)($_POST['idfaceta'] ?? '')),
            'NOMBRE_FACETA'         => trim((string)($_POST['NOMBRE_FACETA'] ?? '')),
            'DESCRIPCION'           => $descripcion === '' ? null : $descripcion, // columna opcional (NULL)
            'taxonomia_idtaxonomia' => trim((string)($_POST['taxonomia_idtaxonomia'] ?? '')),
        ];
    }

    protected function validar(array $datos, bool $esNuevo): array
    {
        $errores = [];
        $this->validarTexto($datos['NOMBRE_FACETA'], 'El nombre', 255, $errores);
        $this->validarTexto($datos['DESCRIPCION'], 'La descripción', Faceta::MAX_DESCRIPCION, $errores, false);
        if ($datos['taxonomia_idtaxonomia'] === '') {
            $errores[] = 'Selecciona una taxonomía.';
        } elseif (!ctype_digit($datos['taxonomia_idtaxonomia'])
            || !(new Taxonomia())->find(['idtaxonomia' => $datos['taxonomia_idtaxonomia']])) {
            $errores[] = 'La taxonomía seleccionada no existe.';
        }
        return $errores;
    }
}
