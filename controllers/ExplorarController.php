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
        $operador = strtoupper((string)($_GET['op'] ?? 'OR'));
        $seleccion = $this->leerIds('t');
        $exclusion = $this->leerIds('x');

        // Compatibilidad con enlaces antiguos: op=NOT con t[] significaba excluir esos términos
        if ($operador === 'NOT') {
            $exclusion = array_values(array_unique(array_merge($exclusion, $seleccion)));
            $seleccion = [];
        }
        if (!in_array($operador, self::OPERADORES, true)) {
            $operador = 'OR';
        }

        $texto = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);

        $arbolCompleto = (new Taxonomia())->arbol();
        $arbol = $this->podarSinResultados($arbolCompleto);

        // Solo términos existentes
        $padres = (new Termino())->padres();
        $seleccion = array_values(array_filter($seleccion, fn($id) => array_key_exists($id, $padres)));
        $exclusion = array_values(array_filter($exclusion, fn($id) => array_key_exists($id, $padres)));

        $grupos   = $this->agrupar($seleccion, $padres, $operador);
        $excluir  = $this->agrupar($exclusion, $padres);
        $resInc   = $this->resumen($arbolCompleto, array_keys($grupos));
        $resExc   = $this->resumen($arbolCompleto, array_keys($excluir));
        $vista = (string)($_GET['vista'] ?? 'todos');
        if (!in_array($vista, ['todos', 'asignados', 'generales', 'marcados', 'especificos'], true)) {
            $vista = 'todos';
        }

        $this->render('explorar/index', [
            'titulo'            => 'Búsqueda',
            'arbol'             => $arbol,
            'operador'          => $operador,
            'seleccion'         => $seleccion,
            'exclusion'         => $exclusion,
            'nombresTerminos'   => $resInc,
            'nombresExcluidos'  => $resExc,
            'texto'             => $texto,
            'vistaTerminos'     => $vista,
            'resultados'        => (new Objeto())->buscar(array_values($grupos), $operador, $texto, array_values($excluir)),
            'totalObjetos'      => (new Objeto())->count(),
        ]);
    }

    /**
     * Ficha de un objeto: su descripción y todos sus términos.
     * GET: id = idobjeto; volver = parámetros de la búsqueda de la que se viene (para regresar a ella).
     */
    public function ver(): void
    {
        $id = (string)($_GET['id'] ?? '');
        $objeto = ctype_digit($id) ? (new Objeto())->detalle((int)$id) : null;
        if (!$objeto) {
            $this->flash('warning', 'El objeto solicitado no existe.');
            $this->redirect('explorar');
        }

        parse_str((string)($_GET['volver'] ?? ''), $busqueda);
        $marcados = strtoupper((string)($busqueda['op'] ?? 'OR')) === 'NOT' ? []
            : array_map('strval', array_filter((array)($busqueda['t'] ?? []), 'is_scalar'));
        $this->render('explorar/ver', [
            'titulo'   => $objeto['NOMBRE_OBJETO'],
            'objeto'   => $objeto,
            'marcados' => $marcados,
            'urlVolver' => $this->urlBusqueda((string)($_GET['volver'] ?? '')),
        ]);
    }

    /** URL de la búsqueda a partir de su query string, conservando solo los parámetros de búsqueda. */
    private function urlBusqueda(string $query): string
    {
        parse_str($query, $p);
        $permitidos = array_intersect_key($p, array_flip(['op', 'q', 't', 'x', 'vista']));
        return 'index.php?' . http_build_query(['c' => 'explorar'] + $permitidos);
    }

    /** IDs enteros positivos (sin repetir) recibidos en $_GET[$param][]. */
    private function leerIds(string $param): array
    {
        $ids = [];
        foreach ((array)($_GET[$param] ?? []) as $id) {
            if (is_string($id) && ctype_digit($id) && (int)$id > 0) {
                $ids[(int)$id] = (int)$id;
            }
        }
        return array_values($ids);
    }

    // OR conserva el ancestro; AND conserva el descendiente más específico.
    private function agrupar(array $seleccion, array $padres, string $operador = 'OR'): array
    {
        $redundantes = [];
        foreach ($seleccion as $id) {
            $ancestros = array_intersect(Termino::ancestros($id, $padres), $seleccion);
            if ($operador === 'AND') {
                foreach ($ancestros as $ancestro) {
                    if ($ancestro !== $id) {
                        $redundantes[$ancestro] = true;
                    }
                }
            } elseif ($ancestros) {
                $redundantes[$id] = true;
            }
        }
        $grupos = [];
        foreach ($seleccion as $id) {
            if (!isset($redundantes[$id])) {
                $grupos[$id] = Termino::subarbol($id, $padres);
            }
        }
        return $grupos;
    }

    // Mostrar los criterios efectivos sin confundir hermanos con su padre.
    private function resumen(array $arbol, array $seleccion): array
    {
        $marcados = array_fill_keys($seleccion, true);
        $nombres = [];
        $recorrer = function (array $terminos) use (&$recorrer, &$nombres, $marcados): void {
            foreach ($terminos as $te) {
                if (isset($marcados[(int)$te['idtermino']])) {
                    $nombres[] = $te['NOMBRE'];
                }
                $recorrer($te['hijos']);
            }
        };
        foreach ($arbol as $taxonomia) {
            foreach ($taxonomia['facetas'] as $faceta) {
                $recorrer($faceta['terminos']);
            }
        }
        return $nombres;
    }

    public function informacion(): void
    {
        $this->render('explorar/informacion', [
            'titulo' => 'Información y estructura',
            'arbol' => (new Taxonomia())->arbol(),
            'totalObjetos' => (new Objeto())->count(),
        ]);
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
