<?php
class Objeto extends Model
{
    protected string $tabla = 'objeto';
    protected array $pk = ['idobjeto'];
    protected array $campos = ['idobjeto', 'NOMBRE_OBJETO', 'descripcion'];
    protected bool $autoIncremento = true;

    /** Tamaño máximo de la descripción en bytes (columna TINYTEXT) */
    public const MAX_DESCRIPCION = 255;

    public function all(): array
    {
        return $this->db->query('SELECT * FROM `objeto` ORDER BY `NOMBRE_OBJETO`')->fetchAll();
    }

    /** Un objeto con su descripción y todos sus términos (ver agregarTerminos), o null si no existe. */
    public function detalle(int $id): ?array
    {
        $objeto = $this->find(['idobjeto' => $id]);
        return $objeto ? $this->agregarTerminos([$objeto])[0] : null;
    }

    /**
     * Búsqueda booleana por términos de la taxonomía.
     *
     * $grupos: un arreglo por cada término seleccionado, con su ID y los de todos sus subtérminos,
     * p. ej. [[28, 29, 30, 31, 32, 33, 34, 35, 36], [37, 38]]  (NoVivas, Vivas).
     * Un objeto "tiene" un término si está clasificado en él o en cualquiera de sus subtérminos.
     *
     *  OR  → objetos que tienen AL MENOS UNO de los términos seleccionados
     *  AND → objetos que tienen TODOS los términos seleccionados
     *
     * $excluir: grupos con el mismo formato; se descartan los objetos que tengan ALGUNO
     * de ellos (NOT). Se combina con lo anterior:  (incluidos) AND NOT (excluidos).
     *
     * $texto (opcional) filtra además por nombre del objeto o nombre de sus términos.
     * Sin términos ni texto devuelve todos los objetos.
     * Cada resultado incluye 'terminos': [nombre de faceta => [ ['idtermino', 'NOMBRE'], ... ]].
     */
    public function buscar(array $grupos, string $operador, string $texto = '', array $excluir = []): array
    {
        $where = [];
        $params = [];

        // Subconsulta: objetos clasificados en alguno de los IDs dados
        $sub = function (array $ids) use (&$params): string {
            $params = array_merge($params, array_map('intval', $ids));
            $in = implode(', ', array_fill(0, count($ids), '?'));
            return "SELECT r.objeto_idobjeto FROM `termino_has_objeto` r WHERE r.termino_idtermino IN ($in)";
        };

        $grupos = array_values(array_filter($grupos));
        if ($grupos) {
            switch ($operador) {
                case 'AND':
                    // Debe cumplir cada término (o alguno de sus subtérminos)
                    foreach ($grupos as $ids) {
                        $where[] = 'o.idobjeto IN (' . $sub($ids) . ')';
                    }
                    break;
                default: // OR
                    $where[] = 'o.idobjeto IN (' . $sub(array_merge(...$grupos)) . ')';
            }
        }

        $excluir = array_values(array_filter($excluir));
        if ($excluir) {
            $where[] = 'o.idobjeto NOT IN (' . $sub(array_merge(...$excluir)) . ')';
        }

        if ($texto !== '') {
            $like = '%' . strtr($texto, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where[] = "(o.NOMBRE_OBJETO LIKE ? ESCAPE '!' OR EXISTS (
                            SELECT 1 FROM `termino_has_objeto` r2
                            INNER JOIN `termino` t2 ON t2.idtermino = r2.termino_idtermino
                            WHERE r2.objeto_idobjeto = o.idobjeto AND t2.NOMBRE LIKE ? ESCAPE '!'))";
            $params[] = $like;
            $params[] = $like;
        }

        $sql = 'SELECT o.* FROM `objeto` o'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY o.NOMBRE_OBJETO';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        $objetos = $st->fetchAll();

        return $this->agregarTerminos($objetos);
    }

    /**
     * Agrega a cada objeto todos los términos que le corresponden, agrupados por faceta:
     * los asignados directamente y sus términos superiores (padre, abuelo, …), porque
     * un objeto clasificado en «TuberculosisMeningea» también pertenece a «Tuberculosis».
     * Cada término: ['idtermino', 'NOMBRE', 'DESCRIPCION', 'taxonomia', 'nivel' (0 = término principal),
     *                 'heredado' => true si no está asignado directamente,
     *                 'especifico' => true si es el término más anidado de su rama para el objeto,
     *                 'camino' => nombres de sus ancestros, de la raíz al padre].
     * Dentro de cada faceta se ordenan por jerarquía (el padre antes que sus subtérminos).
     */
    private function agregarTerminos(array $objetos): array
    {
        if (!$objetos) {
            return [];
        }
        $porId = [];
        foreach ($objetos as $o) {
            $porId[$o['idobjeto']] = $o + ['terminos' => []];
        }

        // Todos los términos con su padre y faceta
        $catalogo = [];
        $padres = [];
        $sql = 'SELECT te.idtermino, te.NOMBRE, te.DESCRIPCION, te.termino_idtermino, f.NOMBRE_FACETA, t.NOMBRE_TAXONOMIA
                FROM `termino` te
                INNER JOIN `faceta` f ON f.idfaceta = te.faceta_idfaceta
                INNER JOIN `taxonomia` t ON t.idtaxonomia = f.taxonomia_idtaxonomia';
        foreach ($this->db->query($sql)->fetchAll() as $te) {
            $id = (int)$te['idtermino'];
            $catalogo[$id] = $te;
            $padres[$id] = $te['termino_idtermino'] === null ? null : (int)$te['termino_idtermino'];
        }

        // Ruta jerárquica de cada término (para ordenar: «Tuberculosis/TuberculosisMeningea»)
        $ruta = function (int $id) use ($catalogo, $padres): string {
            $nombres = [$catalogo[$id]['NOMBRE']];
            foreach (Termino::ancestros($id, $padres) as $a) {
                if (isset($catalogo[$a])) {
                    array_unshift($nombres, $catalogo[$a]['NOMBRE']);
                }
            }
            return mb_strtolower(implode('/', $nombres));
        };

        // Términos asignados directamente a cada objeto
        $directos = [];
        $in = implode(', ', array_fill(0, count($porId), '?'));
        $st = $this->db->prepare("SELECT objeto_idobjeto, termino_idtermino FROM `termino_has_objeto` WHERE objeto_idobjeto IN ($in)");
        $st->execute(array_keys($porId));
        foreach ($st->fetchAll() as $r) {
            $directos[$r['objeto_idobjeto']][(int)$r['termino_idtermino']] = true;
        }

        foreach ($directos as $idObjeto => $ids) {
            // Asignados + todos sus ancestros (sin repetir).
            // Un término que es ancestro de otro término del objeto no es el más específico de su rama.
            $todos = $ids;
            $conDescendiente = [];
            foreach (array_keys($ids) as $id) {
                foreach (Termino::ancestros($id, $padres) as $a) {
                    $todos += [$a => false];
                    $conDescendiente[$a] = true;
                }
            }
            $lista = [];
            foreach ($todos as $id => $directo) {
                if (!isset($catalogo[$id])) {
                    continue;
                }
                $ancestros = array_reverse(Termino::ancestros($id, $padres)); // de la raíz al padre
                $lista[] = [
                    'idtermino'   => $id,
                    'NOMBRE'      => $catalogo[$id]['NOMBRE'],
                    'DESCRIPCION' => $catalogo[$id]['DESCRIPCION'],
                    'taxonomia'   => $catalogo[$id]['NOMBRE_TAXONOMIA'],
                    'nivel'       => count($ancestros),
                    'heredado'    => !$directo,
                    // Término más específico (más anidado) de su rama entre los del objeto
                    'especifico'  => !isset($conDescendiente[$id]),
                    // Nombres de sus ancestros, de la raíz al padre (la rama completa)
                    'camino'      => array_values(array_map(fn($a) => $catalogo[$a]['NOMBRE'],
                                         array_filter($ancestros, fn($a) => isset($catalogo[$a])))),
                    'faceta'      => $catalogo[$id]['NOMBRE_FACETA'],
                    'ruta'        => $ruta($id),
                ];
            }
            usort($lista, fn($a, $b) => [mb_strtolower($a['faceta']), $a['ruta']] <=> [mb_strtolower($b['faceta']), $b['ruta']]);
            foreach ($lista as $te) {
                $faceta = $te['faceta'];
                unset($te['faceta'], $te['ruta']);
                $porId[$idObjeto]['terminos'][$faceta][] = $te;
            }
        }
        return array_values($porId);
    }
}
