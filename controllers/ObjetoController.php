<?php
class ObjetoController extends CrudController
{
    protected function configurar(): void
    {
        $this->modelo = new Objeto();
        $this->ruta = 'objeto';
        $this->vistas = 'objetos';
        $this->titulo = 'Objetos';
        $this->campoNombre = 'NOMBRE_OBJETO';
    }

    protected function leerFormulario(): array
    {
        return [
            'idobjeto'      => trim((string)($_POST['idobjeto'] ?? '')),
            'NOMBRE_OBJETO' => trim((string)($_POST['NOMBRE_OBJETO'] ?? '')),
            'descripcion'   => trim(str_replace("\r\n", "\n", (string)($_POST['descripcion'] ?? ''))),
        ];
    }

    protected function validar(array $datos, bool $esNuevo): array
    {
        $errores = [];
        $this->validarTexto($datos['NOMBRE_OBJETO'], 'El nombre', 255, $errores);
        // La columna es TINYTEXT: el límite es en bytes (las letras con tilde ocupan 2)
        if (strlen($datos['descripcion']) > Objeto::MAX_DESCRIPCION) {
            $errores[] = 'La descripción es demasiado larga (máximo ' . Objeto::MAX_DESCRIPCION
                       . ' caracteres; las letras con tilde cuentan doble).';
        }
        return $errores;
    }

    protected function prepararParaGuardar(array $datos, bool $esNuevo): array
    {
        $datos['descripcion'] = $datos['descripcion'] === '' ? null : $datos['descripcion'];
        return $datos;
    }
}
