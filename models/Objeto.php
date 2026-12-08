<?php
class Objeto extends Model
{
    protected string $tabla = 'objeto';
    protected array $pk = ['idobjeto'];
    protected array $campos = ['idobjeto', 'NOMBRE_OBJETO', 'descripcion'];
    protected bool $autoIncremento = true;

    public const MAX_DESCRIPCION = 65535;

    public function all(): array
    {
        return $this->db->query('SELECT * FROM `objeto` ORDER BY `idobjeto`')->fetchAll();
    }

    public function catalogoAdministrativo(): array
    {
        $sql = "SELECT o.*, COUNT(r.termino_idtermino) AS total_relaciones
                FROM objeto o
                LEFT JOIN termino_has_objeto r ON r.objeto_idobjeto = o.idobjeto
                GROUP BY o.idobjeto, o.NOMBRE_OBJETO, o.descripcion
                ORDER BY o.NOMBRE_OBJETO, o.idobjeto";

        return $this->db->query($sql)->fetchAll();
    }

    public function detalle(int $id): ?array
    {
        $objeto = $this->find(['idobjeto' => $id]);
        return $objeto ? $this->agregarTerminos([$objeto])[0] : null;
    }

    /** Búsqueda booleana por términos, descendientes y texto libre. */
    public function buscar(array $grupos, string $operador, string $texto = '', array $excluir = []): array
    {
        $where = $params = [];

        $sub = function (array $ids) use (&$params): string {
            $ids = array_values(array_unique(array_map('intval', $ids)));
            $params = array_merge($params, $ids);
            $in = implode(', ', array_fill(0, count($ids), '?'));
            return "SELECT r.objeto_idobjeto FROM `termino_has_objeto` r WHERE r.termino_idtermino IN ($in)";
        };

        $grupos = array_values(array_filter($grupos));
        $excluir = array_values(array_filter($excluir));

        if ($grupos) {
            if ($operador === 'AND') {
                foreach ($grupos as $ids) $where[] = 'o.idobjeto IN (' . $sub($ids) . ')';
            } else {
                $where[] = 'o.idobjeto IN (' . $sub(array_merge(...$grupos)) . ')';
            }
        }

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

            array_push($params, $like, $like);
        }

        $sql = 'SELECT o.* FROM `objeto` o'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY o.idobjeto';

        $st = $this->db->prepare($sql);
        $st->execute($params);

        return $this->agregarTerminos($st->fetchAll());
    }

    /** Recuperación de términos directos, heredados y específicos por jerarquía. */
    private function agregarTerminos(array $objetos): array
    {
        if (!$objetos) return [];

        $porId = $catalogo = $padres = $directos = [];

        foreach ($objetos as $o) {
            $porId[$o['idobjeto']] = $o + ['terminos' => []];
        }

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

        $in = implode(', ', array_fill(0, count($porId), '?'));
        $st = $this->db->prepare("SELECT objeto_idobjeto, termino_idtermino
            FROM `termino_has_objeto` WHERE objeto_idobjeto IN ($in)");

        $st->execute(array_keys($porId));

        foreach ($st->fetchAll() as $r) {
            $directos[$r['objeto_idobjeto']][(int)$r['termino_idtermino']] = true;
        }

        $cacheAncestros = [];
        $obtenerAncestros = function (int $id) use ($padres, &$cacheAncestros): array {
            return $cacheAncestros[$id] ??= array_reverse(Termino::ancestros($id, $padres));
        };

        foreach ($directos as $idObjeto => $ids) {
            $todos = $ids;
            $generales = $lista = [];

            foreach (array_keys($ids) as $id) {
                foreach ($obtenerAncestros($id) as $ancestro) {
                    $todos += [$ancestro => false];
                    $generales[$ancestro] = true;
                }
            }

            foreach ($todos as $id => $directo) {
                if (!isset($catalogo[$id])) continue;

                $termino = $catalogo[$id];
                $ancestros = $obtenerAncestros($id);
                $ruta = implode('/', array_map(fn($i) => sprintf('%010d', $i), [...$ancestros, $id]));

                $lista[] = [
                    'idtermino'   => $id,
                    'NOMBRE'      => $termino['NOMBRE'],
                    'DESCRIPCION' => $termino['DESCRIPCION'],
                    'taxonomia'   => $termino['NOMBRE_TAXONOMIA'],
                    'nivel'       => count($ancestros),
                    'heredado'    => !$directo,
                    'especifico'  => $directo && !isset($generales[$id]),
                    'camino'      => array_values(array_map(fn($a) => $catalogo[$a]['NOMBRE'],
                                     array_filter($ancestros, fn($a) => isset($catalogo[$a])))),
                    'faceta'      => $termino['NOMBRE_FACETA'],
                    'orden'       => [(int)$termino['idtaxonomia'], (int)$termino['idfaceta'], $ruta]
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