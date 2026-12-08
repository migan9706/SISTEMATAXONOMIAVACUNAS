<?php
class Taxonomia extends Model
{
    protected string $tabla = 'taxonomia';
    protected array $pk = ['idtaxonomia'];
    // esPrincipal no se incluye a propósito: no se puede cambiar desde los formularios
    protected array $campos = ['idtaxonomia', 'NOMBRE_TAXONOMIA'];
    protected bool $autoIncremento = true;

    /** Palabra que se debe escribir para confirmar la eliminación */
    public const PALABRA_CONFIRMACION = 'confirmar';

    public function all(): array
    {
        return $this->db->query('SELECT * FROM `taxonomia` ORDER BY `NOMBRE_TAXONOMIA`')->fetchAll();
    }

    /**
     * Taxonomías con el número de elementos que dependen de cada una:
     * 'totalFacetas', 'totalTerminos' y 'totalRelaciones' (término ↔ objeto).
     * La principal aparece primero. Con $id devuelve solo esa taxonomía.
     */
    public function conDependencias(?int $id = null): array
    {
        $sql = 'SELECT t.idtaxonomia, t.NOMBRE_TAXONOMIA, t.esPrincipal,
                       COUNT(DISTINCT f.idfaceta)   AS totalFacetas,
                       COUNT(DISTINCT te.idtermino) AS totalTerminos,
                       COUNT(r.objeto_idobjeto)     AS totalRelaciones
                FROM `taxonomia` t
                LEFT JOIN `faceta` f ON f.taxonomia_idtaxonomia = t.idtaxonomia
                LEFT JOIN `termino` te ON te.faceta_idfaceta = f.idfaceta
                LEFT JOIN `termino_has_objeto` r ON r.termino_idtermino = te.idtermino'
             . ($id !== null ? ' WHERE t.idtaxonomia = ?' : '')
             . ' GROUP BY t.idtaxonomia, t.NOMBRE_TAXONOMIA, t.esPrincipal
                ORDER BY t.esPrincipal DESC, t.NOMBRE_TAXONOMIA';
        $st = $this->db->prepare($sql);
        $st->execute($id !== null ? [$id] : []);
        return $st->fetchAll();
    }

    /**
     * Motivo por el que la taxonomía no se puede eliminar, o null si cumple las restricciones.
     * $taxonomia: una fila de conDependencias(). La usan el servidor (al eliminar) y la vista.
     */
    public static function motivoNoEliminable(array $taxonomia): ?string
    {
        if (!empty($taxonomia['esPrincipal'])) {
            return 'La taxonomía principal no se puede eliminar.';
        }
        if ($taxonomia['totalFacetas'] || $taxonomia['totalTerminos'] || $taxonomia['totalRelaciones']) {
            return sprintf(
                'No se puede eliminar «%s» porque tiene elementos dependientes (facetas: %d, términos: %d, '
                . 'relaciones con objetos: %d). Elimínalos o muévelos primero.',
                $taxonomia['NOMBRE_TAXONOMIA'],
                $taxonomia['totalFacetas'],
                $taxonomia['totalTerminos'],
                $taxonomia['totalRelaciones']
            );
        }
        return null;
    }

    /**
     * Árbol completo: taxonomía → facetas → términos → objetos clasificados.
     * Cada taxonomía incluye también 'objetos': por cada objeto, sus términos agrupados por faceta.
     */
    public function arbol(): array
    {
        $taxonomias = [];
        foreach ($this->all() as $t) {
            $taxonomias[$t['idtaxonomia']] = $t + ['facetas' => [], 'objetos' => []];
        }

        $facetas = [];
        $sql = 'SELECT * FROM `faceta` ORDER BY `NOMBRE_FACETA`';
        foreach ($this->db->query($sql)->fetchAll() as $f) {
            $facetas[$f['idfaceta']] = $f + ['terminos' => []];
        }

        $terminos = [];
        $sql = 'SELECT * FROM `termino` ORDER BY `NOMBRE`';
        foreach ($this->db->query($sql)->fetchAll() as $te) {
            $terminos[$te['idtermino']] = $te + ['objetos' => []];
        }

        // Relaciones término ↔ objeto
        $sql = 'SELECT r.termino_idtermino, o.idobjeto, o.NOMBRE_OBJETO
                FROM `termino_has_objeto` r
                INNER JOIN `objeto` o ON o.idobjeto = r.objeto_idobjeto
                ORDER BY o.NOMBRE_OBJETO';
        $porObjeto = []; // [idtaxonomia][idobjeto] => ['NOMBRE_OBJETO', 'facetas' => [idfaceta => [nombres]]]
        foreach ($this->db->query($sql)->fetchAll() as $r) {
            $te = &$terminos[$r['termino_idtermino']];
            $te['objetos'][] = ['idobjeto' => $r['idobjeto'], 'NOMBRE_OBJETO' => $r['NOMBRE_OBJETO']];

            $idFaceta = $te['faceta_idfaceta'];
            $idTax = $facetas[$idFaceta]['taxonomia_idtaxonomia'];
            $porObjeto[$idTax][$r['idobjeto']]['NOMBRE_OBJETO'] = $r['NOMBRE_OBJETO'];
            $porObjeto[$idTax][$r['idobjeto']]['facetas'][$idFaceta][] = $te['NOMBRE'];
            unset($te);
        }

        // Armar de abajo hacia arriba.
        // Términos sin padre = principales de la faceta; los demás se anidan bajo su padre ('hijos').
        $hijosDe = [];
        foreach ($terminos as $id => $te) {
            $padre = $te['termino_idtermino'];
            if ($padre !== null && isset($terminos[$padre]) && $padre != $id) {
                $hijosDe[$padre][] = $id;
            } else {
                $hijosDe['raiz:' . $te['faceta_idfaceta']][] = $id;
            }
        }
        foreach ($facetas as $idFaceta => &$f) {
            $f['terminos'] = $this->armarTerminos($hijosDe['raiz:' . $idFaceta] ?? [], $terminos, $hijosDe);
        }
        unset($f);
        foreach ($facetas as $f) {
            $taxonomias[$f['taxonomia_idtaxonomia']]['facetas'][] = $f;
        }
        foreach ($porObjeto as $idTax => $objetos) {
            uasort($objetos, fn($a, $b) => strcasecmp($a['NOMBRE_OBJETO'], $b['NOMBRE_OBJETO']));
            $taxonomias[$idTax]['objetos'] = $objetos;
        }

        return array_values($taxonomias);
    }

    public function resumen(): array
{
    $sql = "SELECT t.*,
                COUNT(DISTINCT f.idfaceta) AS total_facetas,
                COUNT(DISTINCT te.idtermino) AS total_terminos,
                COUNT(DISTINCT r.objeto_idobjeto) AS total_objetos,
                COUNT(r.objeto_idobjeto) AS total_relaciones
            FROM taxonomia t
            LEFT JOIN faceta f ON f.taxonomia_idtaxonomia = t.idtaxonomia
            LEFT JOIN termino te ON te.faceta_idfaceta = f.idfaceta
            LEFT JOIN termino_has_objeto r ON r.termino_idtermino = te.idtermino
            GROUP BY t.idtaxonomia, t.NOMBRE_TAXONOMIA
            ORDER BY t.NOMBRE_TAXONOMIA";

    return $this->db->query($sql)->fetchAll();
}

public function obtenerFacetas(int $id): array
{
    $sql = "SELECT f.*, COUNT(te.idtermino) AS total_terminos
            FROM faceta f
            LEFT JOIN termino te ON te.faceta_idfaceta = f.idfaceta
            WHERE f.taxonomia_idtaxonomia = ?
            GROUP BY f.idfaceta, f.NOMBRE_FACETA, f.taxonomia_idtaxonomia
            ORDER BY f.NOMBRE_FACETA";

    $st = $this->db->prepare($sql);
    $st->execute([$id]);
    return $st->fetchAll();
}

public function obtenerTerminos(int $id): array
{
    $sql = "SELECT te.*, f.NOMBRE_FACETA
            FROM termino te
            INNER JOIN faceta f ON f.idfaceta = te.faceta_idfaceta
            WHERE f.taxonomia_idtaxonomia = ?
            ORDER BY te.NOMBRE";

    $st = $this->db->prepare($sql);
    $st->execute([$id]);
    return $st->fetchAll();
}

public function obtenerRelaciones(int $id): array
{
    $sql = "SELECT r.*, o.NOMBRE_OBJETO, te.NOMBRE AS NOMBRE_TERMINO,
                   f.NOMBRE_FACETA, f.idfaceta
            FROM termino_has_objeto r
            INNER JOIN objeto o ON o.idobjeto = r.objeto_idobjeto
            INNER JOIN termino te ON te.idtermino = r.termino_idtermino
            INNER JOIN faceta f ON f.idfaceta = te.faceta_idfaceta
            WHERE f.taxonomia_idtaxonomia = ?
            ORDER BY o.NOMBRE_OBJETO";

    $st = $this->db->prepare($sql);
    $st->execute([$id]);
    return $st->fetchAll();
}

    /**
     * Construye recursivamente los nodos de término. Cada nodo incluye:
     *   'hijos'        → subtérminos anidados
     *   'totalObjetos' → objetos distintos clasificados en el término o en cualquiera de sus subtérminos
     */
    private function armarTerminos(array $ids, array $terminos, array $hijosDe, array $visitados = []): array
    {
        $nodos = [];
        foreach ($ids as $id) {
            if (isset($visitados[$id])) {
                continue; // protección ante ciclos en los datos
            }
            $nodo = $terminos[$id];
            $nodo['hijos'] = $this->armarTerminos($hijosDe[$id] ?? [], $terminos, $hijosDe, $visitados + [$id => true]);

            $objetos = [];
            foreach ($nodo['objetos'] as $o) {
                $objetos[$o['idobjeto']] = true;
            }
            foreach ($nodo['hijos'] as $h) {
                $objetos += $h['idsObjetos'];
            }
            $nodo['idsObjetos'] = $objetos;
            $nodo['totalObjetos'] = count($objetos);
            $nodos[] = $nodo;
        }
        return $nodos;
    }
}

