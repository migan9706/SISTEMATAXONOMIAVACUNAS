<?php
/**
 * Búsqueda en la taxonomía (solo lectura, pública: no requiere iniciar sesión).
 *
 * Parámetros GET:
 *   op  = OR | AND   operador para combinar los términos incluidos
 *   t[] = IDs de términos a incluir (árbol de inclusión)
 *   x[] = IDs de términos a excluir (árbol NOT, independiente del anterior)
 *   q   = texto libre (nombre del objeto o de sus términos)
 *
 * Resultado:  (t1 op t2 op …) AND NOT (x1 OR x2 OR …)
 */
class ExplorarController extends Controller
{
    private const OPERADORES = ['OR', 'AND'];

    public function __construct()
    {
        // La búsqueda es pública: no requiere iniciar sesión
        $this->cargarUsuarioOpcional();
    }

    public function index(): void
    {
        $filtros = $this->leerFiltros($_GET);
        $arbol = $this->podarSinResultados((new Taxonomia())->arbol());

        // Con OR (y en la exclusión, que siempre es OR) los hermanos marcados se resumen en su padre
        $resInc = $this->resumen($arbol, $filtros['seleccion'], $filtros['operador'] === 'OR');
        $resExc = $this->resumen($arbol, $filtros['exclusion'], true);

        $this->render('explorar/index', $filtros + [
            'titulo'            => 'Búsqueda',
            'arbol'             => $arbol,
            'nombresTerminos'   => $resInc['nombres'],
            'todasMarcadas'     => $resInc['todas'],
            'nombresExcluidos'  => $resExc['nombres'],
            'todasExcluidas'    => $resExc['todas'],
            'resultados'        => $this->buscar($filtros),
            'totalObjetos'      => (new Objeto())->count(),
        ]);
    }

    /** Enlaces antiguos a la ficha de un objeto: ahora está en «Información y estructura». */
    public function ver(): void
    {
        $this->redirect('informacion', 'ver', array_intersect_key($_GET, array_flip(['id', 'volver'])));
    }

    /**
     * Lee y valida los filtros de búsqueda de $p (normalmente $_GET):
     *   operador, seleccion, exclusion, texto  → lo que eligió el usuario (solo términos existentes)
     *   grupos, excluir                        → [idtermino => ids de su subárbol] para la consulta
     *   marcados, excluidos                    → [idtermino => true] de todos los términos que cubre el
     *                                            filtro: los marcados y todos sus subtérminos (jerarquía)
     */
    protected function leerFiltros(array $p): array
    {
        $operador = strtoupper((string)($p['op'] ?? 'OR'));
        $seleccion = $this->leerIds($p, 't');
        $exclusion = $this->leerIds($p, 'x');

        // Compatibilidad con enlaces antiguos: op=NOT con t[] significaba excluir esos términos
        if ($operador === 'NOT') {
            $exclusion = array_values(array_unique(array_merge($exclusion, $seleccion)));
            $seleccion = [];
        }
        if (!in_array($operador, self::OPERADORES, true)) {
            $operador = 'OR';
        }

        $texto = mb_substr(trim((string)($p['q'] ?? '')), 0, 100);

        // Solo términos existentes
        $padres = (new Termino())->padres();
        $seleccion = array_values(array_filter($seleccion, fn($id) => array_key_exists($id, $padres)));
        $exclusion = array_values(array_filter($exclusion, fn($id) => array_key_exists($id, $padres)));

        $grupos  = $this->agrupar($seleccion, $padres);
        $excluir = $this->agrupar($exclusion, $padres);

        $cubiertos = fn(array $g): array => $g ? array_fill_keys(array_merge(...array_values($g)), true) : [];

        return [
            'operador'  => $operador,
            'seleccion' => $seleccion,
            'exclusion' => $exclusion,
            'texto'     => $texto,
            'grupos'    => $grupos,
            'excluir'   => $excluir,
            'marcados'  => $cubiertos($grupos),
            'excluidos' => $cubiertos($excluir),
        ];
    }

    /** Objetos que cumplen los filtros de leerFiltros(). */
    protected function buscar(array $filtros): array
    {
        return (new Objeto())->buscar(
            array_values($filtros['grupos']),
            $filtros['operador'],
            $filtros['texto'],
            array_values($filtros['excluir'])
        );
    }

    /** Query string con solo los parámetros de búsqueda (op, q, t, x) de los filtros dados. */
    protected static function consulta(array $filtros): string
    {
        return http_build_query(array_filter([
            'op' => $filtros['operador'],
            'q'  => $filtros['texto'],
            't'  => $filtros['seleccion'],
            'x'  => $filtros['exclusion'],
        ]));
    }

    /** IDs enteros positivos (sin repetir) recibidos en $p[$param][]. */
    private function leerIds(array $p, string $param): array
    {
        $ids = [];
        foreach ((array)($p[$param] ?? []) as $id) {
            if (is_string($id) && ctype_digit($id) && (int)$id > 0) {
                $ids[(int)$id] = (int)$id;
            }
        }
        return array_values($ids);
    }

    /**
     * Jerarquía: un término marcado representa a él y a todos sus subtérminos.
     * Se descartan los marcados cuyo ancestro también está marcado (ya quedan incluidos).
     * Devuelve [idtermino principal => [ids del subárbol]].
     */
    private function agrupar(array $seleccion, array $padres): array
    {
        $grupos = [];
        foreach ($seleccion as $id) {
            if (!array_intersect(Termino::ancestros($id, $padres), $seleccion)) {
                $grupos[$id] = Termino::subarbol($id, $padres);
            }
        }
        return $grupos;
    }

    /**
     * Nombres para mostrar la expresión de búsqueda y si están marcados todos los términos visibles.
     *
     * Un término marcado se muestra solo (sus subtérminos ya quedan incluidos).
     * Si $agrupar es true y están marcados todos los nodos hijos visibles de un término,
     * faceta o taxonomía, se muestra únicamente el nombre de ese nodo padre (de forma
     * recursiva hacia arriba). Ej.: Angola OR Ghana OR … OR Uganda  →  África.
     */
    private function resumen(array $arbol, array $seleccion, bool $agrupar): array
    {
        $marcados = array_flip($seleccion);
        $totalTerminos = 0;
        $visiblesMarcados = 0;

        // Devuelve [completo (todo el nodo está cubierto), nombres a mostrar]
        $combinar = function (array $resultados, string $nombrePadre) use ($agrupar): array {
            if (!$resultados) {
                return [false, []];
            }
            $completo = !in_array(false, array_column($resultados, 0), true);
            if ($completo && $agrupar) {
                return [true, [$nombrePadre]];
            }
            return [$completo, array_merge(...array_column($resultados, 1))];
        };

        $termino = function (array $te) use (&$termino, &$totalTerminos, &$visiblesMarcados, $marcados, $combinar): array {
            $totalTerminos++;
            $marcado = isset($marcados[(int)$te['idtermino']]);
            if ($marcado) {
                $visiblesMarcados++;
            }
            $hijos = array_map($termino, $te['hijos']); // se recorre todo para el conteo
            if ($marcado) {
                return [true, [$te['NOMBRE']]];
            }
            return $combinar($hijos, $te['NOMBRE']);
        };

        $taxonomias = [];
        foreach ($arbol as $tax) {
            $facetas = [];
            foreach ($tax['facetas'] as $f) {
                $facetas[] = $combinar(array_map($termino, $f['terminos']), $f['NOMBRE_FACETA']);
            }
            $taxonomias[] = $combinar($facetas, $tax['NOMBRE_TAXONOMIA']);
        }
        $nombres = $taxonomias ? array_merge(...array_column($taxonomias, 1)) : [];

        return [
            'nombres' => array_values(array_unique($nombres)),
            'todas'   => $totalTerminos > 0 && $visiblesMarcados === $totalTerminos,
        ];
    }

    /**
     * Quita del árbol las ramas sin objetos: términos sin objetos (ni en sus subtérminos),
     * facetas sin términos visibles y taxonomías sin facetas visibles.
     */
    private function podarSinResultados(array $arbol): array
    {
        $podarTerminos = function (array $terminos) use (&$podarTerminos): array {
            $visibles = [];
            foreach ($terminos as $te) {
                if ($te['totalObjetos'] > 0) {
                    $te['hijos'] = $podarTerminos($te['hijos']);
                    $visibles[] = $te;
                }
            }
            return $visibles;
        };

        $resultado = [];
        foreach ($arbol as $tax) {
            $facetas = [];
            foreach ($tax['facetas'] as $f) {
                $f['terminos'] = $podarTerminos($f['terminos']);
                if ($f['terminos']) {
                    $facetas[] = $f;
                }
            }
            if ($facetas) {
                $tax['facetas'] = $facetas;
                $resultado[] = $tax;
            }
        }
        return $resultado;
    }
}
