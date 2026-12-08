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
}
