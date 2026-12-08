<?php
class ExplorarController extends Controller
{
    private const OPERADORES = ['OR', 'AND'];
    private const VISTAS = ['todos', 'asignados', 'generales', 'marcados', 'especificos'];

    public function __construct()
    {
        $this->cargarUsuarioOpcional();
    }

    public function index(): void
    {
        $filtros = $this->leerFiltros($_GET);
        $arbolCompleto = (new Taxonomia())->arbol();
        $arbol = $this->podarSinResultados($arbolCompleto);
        $modelo = new Objeto();

        $resInc = $this->resumen($arbolCompleto, array_keys($filtros['grupos']));
        $resExc = $this->resumen($arbolCompleto, array_keys($filtros['excluir']));

        $this->render('explorar/index', $filtros + [
            'titulo'           => 'Búsqueda',
            'arbol'            => $arbol,
            'nombresTerminos'  => $resInc['nombres'],
            'todasMarcadas'    => $resInc['todas'],
            'nombresExcluidos' => $resExc['nombres'],
            'todasExcluidas'   => $resExc['todas'],
            'resultados'       => $this->buscar($filtros),
            'totalObjetos'     => $modelo->count()
        ]);
    }

    public function ver(): void
    {
        $this->redirect('informacion', 'ver', array_intersect_key($_GET, array_flip(['id', 'volver'])));
    }

    public function informacion(): void
    {
        $this->redirect('informacion');
    }

    protected function leerFiltros(array $p): array
    {
        $operador = strtoupper($this->leerTexto($p, 'op', 'OR'));
        $seleccion = $this->leerIds($p, 't');
        $exclusion = $this->leerIds($p, 'x');
        $texto = mb_substr(trim($this->leerTexto($p, 'q')), 0, 100);
        $vista = $this->leerTexto($p, 'vista', 'todos');

        // Compatibilidad con búsquedas antiguas mediante NOT.
        if ($operador === 'NOT') {
            $exclusion = array_values(array_unique(array_merge($exclusion, $seleccion)));
            $seleccion = [];
        }

        if (!in_array($operador, self::OPERADORES, true)) $operador = 'OR';
        if (!in_array($vista, self::VISTAS, true)) $vista = 'todos';

        $padres = (new Termino())->padres();
        $seleccion = array_values(array_filter($seleccion, fn($id) => array_key_exists($id, $padres)));
        $exclusion = array_values(array_filter($exclusion, fn($id) => array_key_exists($id, $padres)));

        $grupos = $this->agrupar($seleccion, $padres, $operador);
        $excluir = $this->agrupar($exclusion, $padres);
        $cubiertos = fn(array $g): array => $g ? array_fill_keys(array_merge(...array_values($g)), true) : [];

        return [
            'operador'      => $operador,
            'seleccion'     => $seleccion,
            'exclusion'     => $exclusion,
            'texto'         => $texto,
            'vistaTerminos' => $vista,
            'grupos'        => $grupos,
            'excluir'       => $excluir,
            'marcados'      => $cubiertos($grupos),
            'excluidos'     => $cubiertos($excluir)
        ];
    }

    protected function buscar(array $filtros): array
    {
        return (new Objeto())->buscar(
            array_values($filtros['grupos']),
            $filtros['operador'],
            $filtros['texto'],
            array_values($filtros['excluir'])
        );
    }

    protected static function consulta(array $filtros): string
    {
        return http_build_query(array_filter([
            'op'    => $filtros['operador'],
            'q'     => $filtros['texto'],
            't'     => $filtros['seleccion'],
            'x'     => $filtros['exclusion'],
            'vista' => $filtros['vistaTerminos'] ?? 'todos'
        ], fn($valor) => $valor !== '' && $valor !== [] && $valor !== null));
    }

    private function leerTexto(array $p, string $param, string $default = ''): string
    {
        $valor = $p[$param] ?? $default;
        return is_scalar($valor) ? (string)$valor : $default;
    }

    private function leerIds(array $p, string $param): array
    {
        $ids = [];

        foreach ((array)($p[$param] ?? []) as $id) {
            if ((is_string($id) || is_int($id)) && ctype_digit((string)$id) && (int)$id > 0) {
                $ids[(int)$id] = (int)$id;
            }
        }

        return array_values($ids);
    }

    // OR conserva el ancestro; AND conserva el descendiente más específico.
    private function agrupar(array $seleccion, array $padres, string $operador = 'OR'): array
    {
        $redundantes = [];
        $grupos = [];

        foreach ($seleccion as $id) {
            $ancestros = array_intersect(Termino::ancestros($id, $padres), $seleccion);

            if ($operador === 'AND') {
                foreach ($ancestros as $ancestro) {
                    if ($ancestro !== $id) $redundantes[$ancestro] = true;
                }
            } elseif ($ancestros) {
                $redundantes[$id] = true;
            }
        }

        foreach ($seleccion as $id) {
            if (!isset($redundantes[$id])) $grupos[$id] = Termino::subarbol($id, $padres);
        }

        return $grupos;
    }

    /**
     * Resume los criterios efectivos sin confundir términos hermanos con su padre.
     */
    private function resumen(array $arbol, array $seleccion): array
    {
        $marcados = array_fill_keys($seleccion, true);
        $nombres = [];
        $totalRaices = 0;
        $raicesMarcadas = 0;

        $recorrer = function (array $terminos) use (&$recorrer, &$nombres, $marcados): void {
            foreach ($terminos as $te) {
                if (isset($marcados[(int)$te['idtermino']])) $nombres[] = $te['NOMBRE'];
                $recorrer($te['hijos'] ?? []);
            }
        };

        foreach ($arbol as $taxonomia) {
            foreach ($taxonomia['facetas'] as $faceta) {
                foreach ($faceta['terminos'] as $termino) {
                    $totalRaices++;
                    if (isset($marcados[(int)$termino['idtermino']])) $raicesMarcadas++;
                }

                $recorrer($faceta['terminos']);
            }
        }

        return [
            'nombres' => $nombres,
            'todas'   => $totalRaices > 0 && $totalRaices === $raicesMarcadas
        ];
    }

    private function podarSinResultados(array $arbol): array
    {
        $podarTerminos = function (array $terminos) use (&$podarTerminos): array {
            $visibles = [];

            foreach ($terminos as $te) {
                if ((int)($te['totalObjetos'] ?? 0) <= 0) continue;

                $te['hijos'] = $podarTerminos($te['hijos'] ?? []);
                $visibles[] = $te;
            }

            return $visibles;
        };

        $resultado = [];

        foreach ($arbol as $taxonomia) {
            $facetas = [];

            foreach ($taxonomia['facetas'] as $faceta) {
                $faceta['terminos'] = $podarTerminos($faceta['terminos']);
                if ($faceta['terminos']) $facetas[] = $faceta;
            }

            if ($facetas) {
                $taxonomia['facetas'] = $facetas;
                $resultado[] = $taxonomia;
            }
        }

        return $resultado;
    }
}