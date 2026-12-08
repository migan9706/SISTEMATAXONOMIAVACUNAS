<?php
/**
 * Asignación de objetos a términos (tabla termino_has_objeto).
 */
class TerminoObjetoController extends CrudController
{
    protected function configurar(): void
    {
        $this->modelo = new TerminoObjeto();
        $this->ruta = 'termino_objeto';
        $this->vistas = 'termino_objeto';
        $this->titulo = 'Términos ↔ Objetos';
    }

    protected function datosExtra(): array
    {
        return [
            'terminos' => (new Termino())->all(),
            'objetos'  => (new Objeto())->all(),
        ];
    }

    protected function leerFormulario(): array
    {
        return [
            'termino_idtermino' => trim((string)($_POST['termino_idtermino'] ?? '')),
            'objeto_idobjeto'   => trim((string)($_POST['objeto_idobjeto'] ?? '')),
        ];
    }

    protected function validar(array $datos, bool $esNuevo): array
    {
        $errores = [];
        if ($datos['termino_idtermino'] === '') {
            $errores[] = 'Selecciona un término.';
        }
        if ($datos['objeto_idobjeto'] === '') {
            $errores[] = 'Selecciona un objeto.';
        }
        return $errores;
    }
}
