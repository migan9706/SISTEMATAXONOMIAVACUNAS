<?php
/**
 * Controlador base para catálogos: listar, crear, editar y eliminar.
 * Los controladores hijos solo definen cómo leer y validar su formulario.
 *
 * Acciones: index, crear, guardar (POST), editar, actualizar (POST), eliminar (POST)
 */
abstract class CrudController extends Controller
{
    protected Model $modelo;

    /** Valor de "c" en la URL, p. ej. 'faceta' */
    protected string $ruta;

    /** Carpeta de vistas, p. ej. 'facetas' */
    protected string $vistas;

    /** Título para la pestaña del navegador */
    protected string $titulo;

    /** Columna del nombre que no debe repetirse en el catálogo (null = sin validación) */
    protected ?string $campoNombre = null;

    /** Los catálogos son solo para administradores; los demás usuarios solo usan la búsqueda. */
    public function __construct()
    {
        $this->configurar();
        $this->requireAdmin();
    }

    /** Asigna $modelo, $ruta, $vistas y $titulo. */
    abstract protected function configurar(): void;

    /** Lee los datos del formulario desde $_POST. */
    abstract protected function leerFormulario(): array;

    /** Devuelve una lista de errores (vacía si todo está bien). */
    abstract protected function validar(array $datos, bool $esNuevo): array;

    /** Datos adicionales para el formulario (listas para <select>, etc.). */
    protected function datosExtra(): array
    {
        return [];
    }

    /** Valores iniciales de un registro nuevo. */
    protected function registroNuevo(): array
    {
        $pk = $this->modelo->getPk();
        if ($this->modelo->esAutoIncremento()) {
            return []; // el ID lo asigna MySQL al guardar
        }
        return count($pk) === 1 ? [$pk[0] => $this->modelo->siguienteId()] : [];
    }

    /** Transforma los datos justo antes de guardarlos (p. ej. cifrar contraseña). */
    protected function prepararParaGuardar(array $datos, bool $esNuevo): array
    {
        return $datos;
    }

    /** Devuelve un mensaje de error si el registro no debe eliminarse. */
    protected function puedeEliminar(array $claves): ?string
    {
        return null;
    }

    /** Se ejecuta después de actualizar correctamente. */
    protected function despuesDeActualizar(array $claves, array $datos): void
    {
    }

    // ---------------- Acciones públicas ----------------

    public function index(): void
    {
        $this->render("{$this->vistas}/index", [
            'titulo'    => $this->titulo,
            'registros' => $this->modelo->all(),
        ]);
    }

    public function crear(): void
    {
        $this->mostrarFormulario($this->registroNuevo(), true);
    }

    public function guardar(): void
    {
        $this->soloPost();

        $datos = $this->leerFormulario();
        if ($this->modelo->esAutoIncremento()) {
            $datos[$this->modelo->getPk()[0]] = null; // se ignora cualquier ID enviado
        }
        $errores = $this->validar($datos, true);

        if (!$errores && !$this->modelo->esAutoIncremento() && $this->modelo->find($this->modelo->claves($datos))) {
            $errores[] = 'Ya existe un registro con esa clave.';
        }
        if (!$errores && ($error = $this->nombreDuplicado($datos))) {
            $errores[] = $error;
        }

        if (!$errores) {
            try {
                $id = $this->modelo->create($this->prepararParaGuardar($datos, true));
                $this->flash('success', $this->modelo->esAutoIncremento()
                    ? "Registro creado correctamente (ID {$id})."
                    : 'Registro creado correctamente.');
                $this->redirect($this->ruta);
            } catch (PDOException $e) {
                $errores[] = $this->mensajeBD($e);
            }
        }

        $this->mostrarFormulario($datos, true, $errores);
    }

    public function editar(): void
    {
        $claves = $this->clavesDesde($_GET);
        $registro = $claves ? $this->modelo->find($claves) : null;

        if (!$registro) {
            $this->flash('danger', 'El registro solicitado no existe.');
            $this->redirect($this->ruta);
        }

        $this->mostrarFormulario($registro, false, [], $claves);
    }

    public function actualizar(): void
    {
        $this->soloPost();

        $original = $this->clavesDesde($_POST['orig'] ?? []);
        if (!$original || !$this->modelo->find($original)) {
            $this->flash('danger', 'El registro que intentas editar ya no existe.');
            $this->redirect($this->ruta);
        }

        $datos = $this->leerFormulario();
        if ($this->modelo->esAutoIncremento()) {
            $pk = $this->modelo->getPk()[0];
            $datos[$pk] = $original[$pk]; // el ID autoincremental no se puede cambiar
        }
        $errores = $this->validar($datos, false);

        // Si cambió la llave (p. ej. en la tabla de relación), validar que no se duplique
        $nuevas = $this->modelo->claves($datos);
        if (!$errores && $nuevas != $original && $this->modelo->find($nuevas)) {
            $errores[] = 'Ya existe un registro con esa clave.';
        }
        if (!$errores && ($error = $this->nombreDuplicado($datos, $original))) {
            $errores[] = $error;
        }

        if (!$errores) {
            try {
                $this->modelo->update($original, $this->prepararParaGuardar($datos, false));
                $this->despuesDeActualizar($original, $datos);
                $this->flash('success', 'Registro actualizado correctamente.');
                $this->redirect($this->ruta);
            } catch (PDOException $e) {
                $errores[] = $this->mensajeBD($e);
            }
        }

        $this->mostrarFormulario($datos, false, $errores, $original);
    }

    public function eliminar(): void
    {
        $this->soloPost();

        $claves = $this->clavesDesde($_POST);
        if (!$claves) {
            $this->redirect($this->ruta);
        }

        $error = $this->puedeEliminar($claves);
        if ($error) {
            $this->flash('danger', $error);
            $this->redirect($this->ruta);
        }

        try {
            $this->modelo->delete($claves);
            $this->flash('success', 'Registro eliminado correctamente.');
        } catch (PDOException $e) {
            $this->flash('danger', $this->mensajeBD($e));
        }
        $this->redirect($this->ruta);
    }

    // ---------------- Utilidades internas ----------------

    protected function mostrarFormulario(array $registro, bool $esNuevo, array $errores = [], array $original = []): void
    {
        $this->render("{$this->vistas}/form", array_merge($this->datosExtra(), [
            'titulo'   => $this->titulo,
            'registro' => $registro,
            'esNuevo'  => $esNuevo,
            'errores'  => $errores,
            'original' => $original,
        ]));
    }

    /** Devuelve un mensaje si el nombre ya está registrado en otro registro del catálogo. */
    protected function nombreDuplicado(array $datos, array $excluir = []): ?string
    {
        $nombre = (string)($datos[$this->campoNombre] ?? '');
        if ($this->campoNombre === null || $nombre === '') {
            return null;
        }
        return $this->modelo->existeValor($this->campoNombre, $nombre, $excluir)
            ? "Ya existe un registro con el nombre «{$nombre}»."
            : null;
    }

    protected function soloPost(): void
    {
        if (!$this->esPost()) {
            $this->redirect($this->ruta);
        }
        $this->verificarCsrf();
    }

    /** Obtiene las columnas de la llave primaria desde un arreglo (GET/POST). */
    protected function clavesDesde(array $origen): ?array
    {
        $claves = [];
        foreach ($this->modelo->getPk() as $col) {
            if (!isset($origen[$col]) || !is_string($origen[$col]) || $origen[$col] === '') {
                return null;
            }
            $claves[$col] = $origen[$col];
        }
        return $claves;
    }
}
