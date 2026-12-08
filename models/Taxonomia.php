<?php
class Taxonomia extends Model
{
    protected string $tabla = 'taxonomia';
    protected array $pk = ['idtaxonomia'];
    protected array $campos = ['idtaxonomia', 'NOMBRE_TAXONOMIA'];
    protected bool $autoIncremento = true;

    public const PALABRA_CONFIRMACION = 'confirmar';

    public function all(): array
    {
        return $this->db->query('SELECT * FROM `taxonomia` ORDER BY `idtaxonomia`')->fetchAll();
    }

    public function conDependencias(?int $id = null): array
    {
        $sql = 'SELECT t.idtaxonomia, t.NOMBRE_TAXONOMIA, t.esPrincipal,
                       COUNT(DISTINCT f.idfaceta) AS totalFacetas,
                       COUNT(DISTINCT te.idtermino) AS totalTerminos,
                       COUNT(DISTINCT r.objeto_idobjeto) AS totalObjetos,
                       COUNT(r.objeto_idobjeto) AS totalRelaciones
                FROM taxonomia t
                LEFT JOIN faceta f ON f.taxonomia_idtaxonomia = t.idtaxonomia
                LEFT JOIN termino te ON te.faceta_idfaceta = f.idfaceta
                LEFT JOIN termino_has_objeto r ON r.termino_idtermino = te.idtermino'
            . ($id !== null ? ' WHERE t.idtaxonomia = ?' : '')
            . ' GROUP BY t.idtaxonomia, t.NOMBRE_TAXONOMIA, t.esPrincipal
                ORDER BY t.idtaxonomia';

        $st = $this->db->prepare($sql);
        $st->execute($id !== null ? [$id] : []);
        return $st->fetchAll();
    }

    public function resumen(): array
    {
        return array_map(fn($t) => $t + [
            'total_facetas' => $t['totalFacetas'],
            'total_terminos' => $t['totalTerminos'],
            'total_objetos' => $t['totalObjetos'],
            'total_relaciones' => $t['totalRelaciones']
        ], $this->conDependencias());
    }

    public static function motivoNoEliminable(array $taxonomia): ?string
    {
        if (!empty($taxonomia['esPrincipal'])) {
            return 'La taxonomía principal no se puede eliminar.';
        }

        if ($taxonomia['totalFacetas'] || $taxonomia['totalTerminos'] || $taxonomia['totalRelaciones']) {
            return sprintf(
                'No se puede eliminar «%s» porque tiene elementos dependientes (facetas: %d, términos: %d, relaciones con objetos: %d). Elimínalos primero.',
                $taxonomia['NOMBRE_TAXONOMIA'], $taxonomia['totalFacetas'],
                $taxonomia['totalTerminos'], $taxonomia['totalRelaciones']
            );
        }

        return null;
    }

    public function obtenerFacetas(int $id): array
    {
        $sql = 'SELECT f.*, (
                    SELECT COUNT(*) FROM termino te WHERE te.faceta_idfaceta = f.idfaceta
                ) AS total_terminos
                FROM faceta f
                WHERE f.taxonomia_idtaxonomia = ?
                ORDER BY f.idfaceta';

        $st = $this->db->prepare($sql);
        $st->execute([$id]);
        return $st->fetchAll();
    }

    public function obtenerTerminos(int $id): array
    {
        $sql = 'SELECT te.*, f.NOMBRE_FACETA
                FROM termino te
                INNER JOIN faceta f ON f.idfaceta = te.faceta_idfaceta
                WHERE f.taxonomia_idtaxonomia = ?
                ORDER BY te.idtermino';

        $st = $this->db->prepare($sql);
        $st->execute([$id]);
        return $st->fetchAll();
    }

    public function obtenerRelaciones(int $id): array
    {
        $sql = 'SELECT r.*, o.NOMBRE_OBJETO, te.NOMBRE AS NOMBRE_TERMINO,
                       f.NOMBRE_FACETA, f.idfaceta
                FROM termino_has_objeto r
                INNER JOIN objeto o ON o.idobjeto = r.objeto_idobjeto
                INNER JOIN termino te ON te.idtermino = r.termino_idtermino
                INNER JOIN faceta f ON f.idfaceta = te.faceta_idfaceta
                WHERE f.taxonomia_idtaxonomia = ?
                ORDER BY o.idobjeto, te.idtermino';

        $st = $this->db->prepare($sql);
        $st->execute([$id]);
        return $st->fetchAll();
    }

    /** Árbol completo de taxonomías, facetas, términos y objetos. */
    public function arbol(): array
    {
        $taxonomias = $facetas = $terminos = $porObjeto = $hijosDe = [];

        foreach ($this->all() as $t) {
            $taxonomias[$t['idtaxonomia']] = $t + ['facetas' => [], 'objetos' => []];
        }

        foreach ($this->db->query('SELECT * FROM faceta ORDER BY idfaceta')->fetchAll() as $f) {
            if (!isset($taxonomias[$f['taxonomia_idtaxonomia']])) continue;
            $facetas[$f['idfaceta']] = $f + ['terminos' => []];
        }

        foreach ($this->db->query('SELECT * FROM termino ORDER BY idtermino')->fetchAll() as $te) {
            if (!isset($facetas[$te['faceta_idfaceta']])) continue;
            $terminos[$te['idtermino']] = $te + ['objetos' => []];
        }

        $sql = 'SELECT r.termino_idtermino, o.idobjeto, o.NOMBRE_OBJETO
                FROM termino_has_objeto r
                INNER JOIN objeto o ON o.idobjeto = r.objeto_idobjeto
                ORDER BY o.idobjeto, r.termino_idtermino';

        foreach ($this->db->query($sql)->fetchAll() as $r) {
            $idTermino = $r['termino_idtermino'];
            if (!isset($terminos[$idTermino])) continue;

            $te = &$terminos[$idTermino];
            $te['objetos'][] = ['idobjeto' => $r['idobjeto'], 'NOMBRE_OBJETO' => $r['NOMBRE_OBJETO']];

            $idFaceta = $te['faceta_idfaceta'];
            $idTaxonomia = $facetas[$idFaceta]['taxonomia_idtaxonomia'];
            $idObjeto = $r['idobjeto'];

            $porObjeto[$idTaxonomia][$idObjeto]['NOMBRE_OBJETO'] = $r['NOMBRE_OBJETO'];
            $porObjeto[$idTaxonomia][$idObjeto]['facetas'][$idFaceta][] = $te['NOMBRE'];
            unset($te);
        }

        foreach ($terminos as $id => $te) {
            $padre = $te['termino_idtermino'];
            $idFaceta = $te['faceta_idfaceta'];

            $padreValido = $padre !== null && isset($terminos[$padre])
                && (int)$padre !== (int)$id
                && (int)$terminos[$padre]['faceta_idfaceta'] === (int)$idFaceta;

            $hijosDe[$padreValido ? $padre : 'raiz:' . $idFaceta][] = $id;
        }

        foreach ($facetas as $idFaceta => $f) {
            $f['terminos'] = $this->armarTerminos($hijosDe['raiz:' . $idFaceta] ?? [], $terminos, $hijosDe);
            $taxonomias[$f['taxonomia_idtaxonomia']]['facetas'][] = $f;
        }

        foreach ($porObjeto as $idTaxonomia => $objetos) {
            ksort($objetos, SORT_NUMERIC);
            $taxonomias[$idTaxonomia]['objetos'] = $objetos;
        }

        return array_values($taxonomias);
    }

    /** Construye la jerarquía y contabiliza objetos distintos por subárbol. */
    private function armarTerminos(array $ids, array $terminos, array $hijosDe, array $visitados = []): array
    {
        $nodos = [];

        foreach ($ids as $id) {
            if (isset($visitados[$id]) || !isset($terminos[$id])) continue;

            $nodo = $terminos[$id];
            $nodo['hijos'] = $this->armarTerminos(
                $hijosDe[$id] ?? [], $terminos, $hijosDe, $visitados + [$id => true]
            );

            $objetos = array_fill_keys(array_column($nodo['objetos'], 'idobjeto'), true);

            foreach ($nodo['hijos'] as $hijo) {
                $objetos += $hijo['idsObjetos'];
            }

            $nodo['idsObjetos'] = $objetos;
            $nodo['totalObjetos'] = count($objetos);
            $nodos[] = $nodo;
        }

        return $nodos;
    }
}