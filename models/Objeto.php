<?php
class Objeto extends Model
{
    protected string $tabla = 'objeto';
    protected array $pk = ['idobjeto'];
    protected array $campos = ['idobjeto', 'NOMBRE_OBJETO', 'descripcion'];
    protected bool $autoIncremento = true;

    public const MAX_DESCRIPCION = 255;

    public function all(): array
    {
        return $this->db->query('SELECT * FROM `objeto` ORDER BY `idobjeto`')->fetchAll();
    }

    public function detalle(int $id): ?array
    {
        $objeto = $this->find(['idobjeto' => $id]);
        return $objeto ? $this->agregarTerminos([$objeto])[0] : null;
    }

    /**
     * Búsqueda booleana por términos y sus descendientes mediante AND, OR y NOT.
     * Permite filtrar adicionalmente por nombre del objeto o de sus términos.
     */
    public function buscar(array $grupos, string $operador, string $texto = '', array $excluir = []): array
    {
        $where = [];
        $params = [];

        $sub = function (array $ids) use (&$params): string {
            $params = array_merge($params, array_map('intval', $ids));
            $in = implode(', ', array_fill(0, count($ids), '?'));
            return "SELECT r.objeto_idobjeto FROM `termino_has_objeto` r WHERE r.termino_idtermino IN ($in)";
        };

        $grupos = array_values(array_filter($grupos));

        if ($grupos) {
            switch ($operador) {
                case 'AND':
                    foreach ($grupos as $ids) {
                        $where[] = 'o.idobjeto IN (' . $sub($ids) . ')';
                    }
                    break;
                default:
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
                WHERE r2.objeto_idobjeto = o.idobjeto AND t2.NOMBRE LIKE ? ESCAPE '!'
            ))";

            $params[] = $like;
            $params[] = $like;
        }

        $sql = 'SELECT o.* FROM `objeto` o'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY o.idobjeto';

        $st = $this->db->prepare($sql);
        $st->execute($params);

        return $this->agregarTerminos($st->fetchAll());
    }

    /**
     * Agrega los términos directos y heredados de cada objeto, agrupados por faceta.
     * Incluye nivel jerárquico, especificidad y camino de ancestros.
     * Ordena por ID de taxonomía, faceta y jerarquía de términos.
     */
    private function agregarTerminos(array $objetos): array
    {
        if (!$objetos) return [];

        $porId = [];
        foreach ($objetos as $o) {
            $porId[$o['idobjeto']] = $o + ['terminos' => []];
        }

        $catalogo = [];
        $padres = [];

        $sql = 'SELECT te.idtermino, te.NOMBRE, te.DESCRIPCION, te.termino_idtermino,
                       f.idfaceta, f.NOMBRE_FACETA, t.idtaxonomia, t.NOMBRE_TAXONOMIA
                FROM `termino` te
                INNER JOIN `faceta` f ON f.idfaceta = te.faceta_idfaceta
                INNER JOIN `taxonomia` t ON t.idtaxonomia = f.taxonomia_idtaxonomia';

        foreach ($this->db->query($sql)->fetchAll() as $te) {
            $id = (int)$te['idtermino'];
            $catalogo[$id] = $te;
            $padres[$id] = $te['termino_idtermino'] === null ? null : (int)$te['termino_idtermino'];
        }

        // Los identificadores con ceros a la izquierda conservan el orden jerárquico numérico.
        $ruta = function (int $id) use ($padres): string {
            $ids = array_reverse(array_merge([$id], Termino::ancestros($id, $padres)));
            return implode('/', array_map(fn($i) => sprintf('%010d', $i), $ids));
        };

        $directos = [];
        $in = implode(', ', array_fill(0, count($porId), '?'));

        $st = $this->db->prepare("SELECT objeto_idobjeto, termino_idtermino
            FROM `termino_has_objeto` WHERE objeto_idobjeto IN ($in)");

        $st->execute(array_keys($porId));

        foreach ($st->fetchAll() as $r) {
            $directos[$r['objeto_idobjeto']][(int)$r['termino_idtermino']] = true;
        }

        foreach ($directos as $idObjeto => $ids) {
            $todos = $ids;
            $conDescendiente = [];
            $lista = [];

            foreach (array_keys($ids) as $id) {
                foreach (Termino::ancestros($id, $padres) as $a) {
                    $todos += [$a => false];
                    $conDescendiente[$a] = true;
                }
            }

            foreach ($todos as $id => $directo) {
                if (!isset($catalogo[$id])) continue;

                $ancestros = array_reverse(Termino::ancestros($id, $padres));
                $termino = $catalogo[$id];

                $lista[] = [
                    'idtermino'   => $id,
                    'NOMBRE'      => $termino['NOMBRE'],
                    'DESCRIPCION' => $termino['DESCRIPCION'],
                    'taxonomia'   => $termino['NOMBRE_TAXONOMIA'],
                    'nivel'       => count($ancestros),
                    'heredado'    => !$directo,
                    'especifico'  => !isset($conDescendiente[$id]),
                    'camino'      => array_values(array_map(
                        fn($a) => $catalogo[$a]['NOMBRE'],
                        array_filter($ancestros, fn($a) => isset($catalogo[$a]))
                    )),
                    'faceta'      => $termino['NOMBRE_FACETA'],
                    'orden'       => [(int)$termino['idtaxonomia'], (int)$termino['idfaceta'], $ruta($id)]
                ];
            }

            usort($lista, fn($a, $b) => $a['orden'] <=> $b['orden']);

            foreach ($lista as $te) {
                $faceta = $te['faceta'];
                unset($te['faceta'], $te['orden']);
                $porId[$idObjeto]['terminos'][$faceta][] = $te;
            }
        }

        return array_values($porId);
    }
}