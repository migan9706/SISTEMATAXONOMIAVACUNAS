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

    public function editar(): void
    {
        $claves = $this->clavesDesde($_GET);
        $taxonomia = $claves ? $this->modelo->find($claves) : null;

        if (!$taxonomia) {
            $this->flash('danger', 'La taxonomía solicitada no existe.');
            $this->redirect('taxonomia');
            return;
        }

        $id = (int)$taxonomia['idtaxonomia'];
        $facetas = $this->modelo->obtenerFacetas($id);
        $terminos = $this->modelo->obtenerTerminos($id);
        $relaciones = $this->modelo->obtenerRelaciones($id);

        $this->render('taxonomias/editor', [
            'titulo' => $taxonomia['NOMBRE_TAXONOMIA'],
            'taxonomia' => $taxonomia,
            'facetas' => $facetas,
            'terminos' => $terminos,
            'relaciones' => $relaciones,
            'objetos' => (new Objeto())->catalogoAdministrativo(),
            'totales' => [
                'facetas' => count($facetas),
                'terminos' => count($terminos),
                'objetos' => count(array_unique(array_column($relaciones, 'objeto_idobjeto'))),
                'relaciones' => count($relaciones)
            ]
        ]);
    }

    public function actualizar(): void
    {
        $this->soloPost();

        $claves = $this->clavesDesde($_POST['orig'] ?? $_POST);
        $registro = $claves ? $this->modelo->find($claves) : null;

        if (!$registro) {
            $this->flash('danger', 'La taxonomía no existe.');
            $this->redirect('taxonomia');
            return;
        }

        $datos = $this->leerFormulario();
        $datos['idtaxonomia'] = $claves['idtaxonomia'];
        $errores = $this->validar($datos, false);

        if (!$errores && ($error = $this->nombreDuplicado($datos, $claves))) {
            $errores[] = $error;
        }

        if (!$errores) {
            try {
                $this->modelo->update($claves, [
                    'NOMBRE_TAXONOMIA' => $datos['NOMBRE_TAXONOMIA']
                ]);

                $this->flash('success', 'Taxonomía actualizada correctamente.');
            } catch (PDOException $e) {
                $errores[] = $this->mensajeBD($e);
            }
        }

        if ($errores) {
            $this->flash('danger', implode(' ', $errores));
        }

        $this->redirect('taxonomia', 'editar', $claves);
    }

    public function gestionarFaceta(): void
    {
        $this->iniciarSolicitudJson();

        try {
            $operacion = $this->obtenerOperacion(['crear', 'editar', 'eliminar']);
            $idTaxonomia = $this->obtenerId('idtaxonomia');
            $idFaceta = $this->obtenerId('idfaceta', $operacion !== 'crear');

            $this->validarTaxonomia($idTaxonomia);

            if ($operacion === 'crear' && $idFaceta !== 0) {
                throw new DomainException('El identificador se asigna automáticamente.');
            }

            $modelo = new Faceta();
            $claves = ['idfaceta' => $idFaceta];

            if ($operacion !== 'crear') {
                $this->validarFacetaContexto($idTaxonomia, $idFaceta);
            }

            $facetas = $this->modelo->obtenerFacetas($idTaxonomia);

            if ($operacion === 'eliminar') {
                foreach ($facetas as $faceta) {
                    if ((int)$faceta['idfaceta'] === $idFaceta &&
                        (int)$faceta['total_terminos'] > 0) {
                        throw new DomainException(
                            'No puedes eliminar una faceta que contiene términos.'
                        );
                    }
                }

                $modelo->delete($claves);
                $this->responderJson(true, 'Faceta eliminada correctamente.');
            }

            $nombre = $this->obtenerTexto('nombre');
            $this->validarNombre($nombre);

            foreach ($facetas as $faceta) {
                if ((int)$faceta['idfaceta'] !== $idFaceta &&
                    $this->normalizarNombre($faceta['NOMBRE_FACETA']) ===
                    $this->normalizarNombre($nombre)) {
                    throw new DomainException(
                        'Ya existe una faceta con ese nombre en esta taxonomía.'
                    );
                }
            }

            $datos = ['NOMBRE_FACETA' => $nombre];
            if (array_key_exists('descripcion', $_POST)) {
                $descripcion = $this->obtenerTexto('descripcion');
                $this->validarDescripcion($descripcion, Faceta::MAX_DESCRIPCION);
                $datos['DESCRIPCION'] = $descripcion !== '' ? $descripcion : null;
            }

            if ($operacion === 'crear') {
                $datos['taxonomia_idtaxonomia'] = $idTaxonomia;
                $idFaceta = (int)$modelo->create($datos);
            } else {
                $modelo->update($claves, $datos);
            }

            $this->responderJson(true, 'Faceta guardada correctamente.', [
                'idfaceta' => $idFaceta
            ]);

        } catch (Throwable $e) {
            $this->procesarError($e);
        }
    }

    public function gestionarTermino(): void
    {
        $this->iniciarSolicitudJson();

        try {
            $operacion = $this->obtenerOperacion(['crear', 'editar', 'eliminar']);
            $idTaxonomia = $this->obtenerId('idtaxonomia');
            $idFaceta = $this->obtenerId('idfaceta');
            $idTermino = $this->obtenerId('idtermino', $operacion !== 'crear');

            $this->validarTaxonomia($idTaxonomia);
            $this->validarFacetaContexto($idTaxonomia, $idFaceta);

            if ($operacion === 'crear' && $idTermino !== 0) {
                throw new DomainException('El identificador se asigna automáticamente.');
            }

            $modelo = new Termino();
            $claves = ['idtermino' => $idTermino];

            if ($operacion !== 'crear') {
                $this->validarTerminoContexto($idFaceta, $idTermino);
            }

            if ($operacion === 'eliminar') {
                if ($modelo->tieneHijos($idTermino)) {
                    throw new DomainException(
                        'No puedes eliminar un término que contiene subtérminos.'
                    );
                }

                foreach ($this->modelo->obtenerRelaciones($idTaxonomia) as $relacion) {
                    if ((int)$relacion['termino_idtermino'] === $idTermino) {
                        throw new DomainException(
                            'El término tiene objetos asociados. Desvincúlalos primero.'
                        );
                    }
                }

                $modelo->delete($claves);
                $this->responderJson(true, 'Término eliminado correctamente.');
            }

            $idPadre = $this->obtenerId('idpadre', false);
            $nombre = $this->obtenerTexto('nombre');
            $descripcion = $this->obtenerTexto('descripcion');

            $this->validarNombre($nombre);
            $this->validarDescripcion($descripcion);

            foreach ($this->modelo->obtenerTerminos($idTaxonomia) as $termino) {
                if ((int)$termino['faceta_idfaceta'] === $idFaceta &&
                    (int)$termino['idtermino'] !== $idTermino &&
                    $this->normalizarNombre($termino['NOMBRE']) ===
                    $this->normalizarNombre($nombre)) {
                    throw new DomainException(
                        'Ya existe un término con ese nombre en esta faceta.'
                    );
                }
            }

            $this->validarJerarquia($modelo, $idFaceta, $idTermino, $idPadre);

            $datos = [
                'NOMBRE' => $nombre,
                'DESCRIPCION' => $descripcion !== '' ? $descripcion : null,
                'termino_idtermino' => $idPadre ?: null
            ];

            if ($operacion === 'crear') {
                $datos['faceta_idfaceta'] = $idFaceta;
                $idTermino = (int)$modelo->create($datos);
            } else {
                $modelo->update($claves, $datos);
            }

            $this->responderJson(true, 'Término guardado correctamente.', [
                'idtermino' => $idTermino,
                'idfaceta' => $idFaceta
            ]);

        } catch (Throwable $e) {
            $this->procesarError($e);
        }
    }

    public function gestionarObjeto(): void
    {
        $this->iniciarSolicitudJson();

        $db = null;

        try {
            $operacion = $this->obtenerOperacion([
                'crear', 'editar', 'asociar', 'desvincular', 'eliminar'
            ]);

            $idTaxonomia = $this->obtenerId('idtaxonomia');
            $idFaceta = $this->obtenerId('idfaceta');
            $idTermino = $this->obtenerId('idtermino');
            $idObjeto = $this->obtenerId('idobjeto', $operacion !== 'crear');

            $this->validarTaxonomia($idTaxonomia);
            $this->validarFacetaContexto($idTaxonomia, $idFaceta);
            $this->validarTerminoContexto($idFaceta, $idTermino);

            if ($operacion === 'crear' && $idObjeto !== 0) {
                throw new DomainException('El identificador se asigna automáticamente.');
            }

            $modeloObjeto = new Objeto();
            $modeloRelacion = new TerminoObjeto();
            $db = Database::get();

            $clavesObjeto = ['idobjeto' => $idObjeto];

            $clavesRelacion = [
                'termino_idtermino' => $idTermino,
                'objeto_idobjeto' => $idObjeto
            ];

            $db->beginTransaction();

            if ($operacion !== 'crear') {
                $st = $db->prepare('SELECT idobjeto FROM objeto WHERE idobjeto = ? FOR UPDATE');
                $st->execute([$idObjeto]);

                if (!$st->fetchColumn()) {
                    throw new DomainException('El objeto seleccionado no existe.');
                }
            }

            $relacion = $operacion !== 'crear'
                ? $modeloRelacion->find($clavesRelacion)
                : null;

            switch ($operacion) {
                case 'crear':
                case 'editar':

                    if ($operacion === 'editar' && !$relacion) {
                        throw new DomainException(
                            'El objeto no está asociado al término seleccionado.'
                        );
                    }

                    $nombre = $this->obtenerTexto('nombre');
                    $descripcion = $this->obtenerTexto('descripcion');

                    $this->validarNombre($nombre);
                    $this->validarDescripcion($descripcion, Objeto::MAX_DESCRIPCION);

                    if ($modeloObjeto->existeValor(
                        'NOMBRE_OBJETO',
                        $nombre,
                        $operacion === 'editar' ? $clavesObjeto : []
                    )) {
                        throw new DomainException(
                            'Ya existe un objeto con ese nombre. Utiliza el catálogo existente.'
                        );
                    }

                    $datos = [
                        'NOMBRE_OBJETO' => $nombre,
                        'descripcion' => $descripcion !== '' ? $descripcion : null
                    ];

                    if ($operacion === 'crear') {
                        $idObjeto = (int)$modeloObjeto->create($datos);

                        if ($idObjeto <= 0) {
                            throw new RuntimeException(
                                'No fue posible obtener el identificador del objeto.'
                            );
                        }

                        $modeloRelacion->create([
                            'termino_idtermino' => $idTermino,
                            'objeto_idobjeto' => $idObjeto
                        ]);

                        $mensaje = 'Objeto registrado y asociado correctamente.';
                    } else {
                        $modeloObjeto->update($clavesObjeto, $datos);
                        $mensaje = 'Objeto actualizado correctamente.';
                    }

                    break;

                case 'asociar':

                    if ($relacion) {
                        throw new DomainException(
                            'El objeto ya está asociado al término seleccionado.'
                        );
                    }

                    $modeloRelacion->create($clavesRelacion);
                    $mensaje = 'Objeto asociado correctamente.';

                    break;

                case 'desvincular':

                    if (!$relacion) {
                        throw new DomainException('La relación seleccionada no existe.');
                    }

                    $modeloRelacion->delete($clavesRelacion);
                    $mensaje = 'Relación eliminada. El objeto permanece en el catálogo.';

                    break;

                case 'eliminar':

                    $st = $db->prepare(
                        'SELECT COUNT(*) FROM termino_has_objeto WHERE objeto_idobjeto = ?'
                    );

                    $st->execute([$idObjeto]);

                    if ((int)$st->fetchColumn() > 0) {
                        throw new DomainException(
                            'El objeto tiene relaciones existentes y no puede eliminarse.'
                        );
                    }

                    $modeloObjeto->delete($clavesObjeto);
                    $mensaje = 'Objeto eliminado definitivamente.';

                    break;
            }

            $db->commit();

            $this->responderJson(true, $mensaje, [
                'idobjeto' => $idObjeto,
                'idfaceta' => $idFaceta,
                'idtermino' => $idTermino
            ]);

        } catch (Throwable $e) {
            if ($db instanceof PDO && $db->inTransaction()) {
                $db->rollBack();
            }

            $this->procesarError($e);
        }
    }

    private function iniciarSolicitudJson(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->responderJson(false, 'Método de solicitud no permitido.', [], 405);
        }

        if (empty($this->usuarioActual['esAdministrador'])) {
            $this->responderJson(false, 'No tienes permisos para realizar esta operación.', [], 403);
        }

        $token = $_POST['csrf'] ?? '';

        if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
            $this->responderJson(
                false,
                'La sesión o el token de seguridad no son válidos. Actualiza la página.',
                [],
                403
            );
        }
    }

    private function responderJson(
        bool $ok,
        string $mensaje,
        array $datos = [],
        int $codigo = 200
    ): void {
        http_response_code(!$ok && $codigo === 200 ? 422 : $codigo);

        echo json_encode(
            array_merge(['ok' => $ok, 'mensaje' => $mensaje], $datos),
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        exit;
    }

    private function procesarError(Throwable $e): void
    {
        if ($e instanceof DomainException) {
            $this->responderJson(false, $e->getMessage());
        }

        if ($e instanceof PDOException) {
            $codigo = (int)($e->errorInfo[1] ?? 0);

            $mensaje = match ($codigo) {
                1062 => 'Ya existe un registro con los mismos datos.',
                1451 => 'No se puede eliminar el registro porque tiene dependencias.',
                1452 => 'El registro relacionado ya no existe.',
                1406 => 'Uno de los campos supera la longitud permitida.',
                default => 'No fue posible completar la operación en la base de datos.'
            };

            error_log($e->getMessage());
            $this->responderJson(false, $mensaje);
        }

        error_log($e->getMessage());

        $this->responderJson(
            false,
            'Ocurrió un error interno al procesar la solicitud.',
            [],
            500
        );
    }

    private function obtenerOperacion(array $permitidas): string
    {
        $operacion = $_POST['operacion'] ?? '';

        if (!is_string($operacion) || !in_array($operacion, $permitidas, true)) {
            throw new DomainException('Operación inválida.');
        }

        return $operacion;
    }

    private function obtenerId(string $campo, bool $obligatorio = true): int
    {
        $valor = $_POST[$campo] ?? '';

        if (!$obligatorio && ($valor === '' || $valor === '0' || $valor === 0)) {
            return 0;
        }

        if (!is_string($valor) && !is_int($valor)) {
            throw new DomainException('Se recibió un identificador inválido.');
        }

        $id = filter_var($valor, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
                'max_range' => 2147483647
            ]
        ]);

        if ($id === false) {
            throw new DomainException("El identificador {$campo} no es válido.");
        }

        return $id;
    }

    private function obtenerTexto(string $campo): string
    {
        $valor = $_POST[$campo] ?? '';

        if (!is_string($valor)) {
            throw new DomainException("El campo {$campo} contiene un valor inválido.");
        }

        if (!mb_check_encoding($valor, 'UTF-8')) {
            throw new DomainException('El texto contiene caracteres inválidos.');
        }

        return trim($valor);
    }

    private function normalizarNombre(string $nombre): string
    {
        $nombre = mb_strtolower(trim($nombre), 'UTF-8');

        return strtr($nombre, [
            'á' => 'a', 'é' => 'e', 'í' => 'i',
            'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
            'ñ' => 'n'
        ]);
    }

    private function validarNombre(string $nombre): void
    {
        if ($nombre === '') {
            throw new DomainException('El nombre es obligatorio.');
        }

        if (mb_strlen($nombre, 'UTF-8') > 255) {
            throw new DomainException('El nombre no puede superar los 255 caracteres.');
        }

        if (preg_match('/[\x00-\x1F\x7F]/u', $nombre)) {
            throw new DomainException('El nombre contiene caracteres de control inválidos.');
        }
    }

    private function validarDescripcion(string $descripcion, int $maximo = 65535): void
    {
        if (strlen($descripcion) > $maximo) {
            throw new DomainException(
                "La descripción no puede superar los {$maximo} bytes."
            );
        }
    }

    private function validarTaxonomia(int $idTaxonomia): array
    {
        $taxonomia = $this->modelo->find([
            'idtaxonomia' => $idTaxonomia
        ]);

        if (!$taxonomia) {
            throw new DomainException('La taxonomía seleccionada no existe.');
        }

        return $taxonomia;
    }

    private function validarFacetaContexto(int $idTaxonomia, int $idFaceta): array
    {
        $faceta = (new Faceta())->find([
            'idfaceta' => $idFaceta
        ]);

        if (!$faceta || (int)$faceta['taxonomia_idtaxonomia'] !== $idTaxonomia) {
            throw new DomainException(
                'La faceta no pertenece a la taxonomía seleccionada.'
            );
        }

        return $faceta;
    }

    private function validarTerminoContexto(int $idFaceta, int $idTermino): array
    {
        $termino = (new Termino())->find([
            'idtermino' => $idTermino
        ]);

        if (!$termino || (int)$termino['faceta_idfaceta'] !== $idFaceta) {
            throw new DomainException(
                'El término no pertenece a la faceta seleccionada.'
            );
        }

        return $termino;
    }

    private function validarJerarquia(
        Termino $modelo,
        int $idFaceta,
        int $idTermino,
        int $idPadre
    ): void {
        if ($idPadre === 0) return;

        $visitados = $idTermino > 0 ? [$idTermino => true] : [];
        $actual = $idPadre;

        while ($actual > 0) {
            if (isset($visitados[$actual])) {
                throw new DomainException(
                    'El término padre seleccionado generaría una referencia circular.'
                );
            }

            $visitados[$actual] = true;

            $padre = $modelo->find([
                'idtermino' => $actual
            ]);

            if (!$padre || (int)$padre['faceta_idfaceta'] !== $idFaceta) {
                throw new DomainException(
                    'Todos los términos de la jerarquía deben pertenecer a la misma faceta.'
                );
            }

            $actual = (int)($padre['termino_idtermino'] ?? 0);
        }
    }

    protected function leerFormulario(): array
    {
        return [
            'idtaxonomia' => trim((string)($_POST['idtaxonomia'] ?? '')),
            'NOMBRE_TAXONOMIA' => trim((string)($_POST['NOMBRE_TAXONOMIA'] ?? ''))
        ];
    }

    protected function validar(array $datos, bool $esNuevo): array
    {
        $errores = [];

        $this->validarTexto(
            $datos['NOMBRE_TAXONOMIA'],
            'El nombre',
            255,
            $errores
        );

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
