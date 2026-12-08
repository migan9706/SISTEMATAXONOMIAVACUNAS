<?php
class Taxonomia extends Model
{
    protected string $tabla = 'taxonomia';
    protected array $pk = ['idtaxonomia'];
    protected array $campos = ['idtaxonomia', 'NOMBRE_TAXONOMIA'];
    protected bool $autoIncremento = true;

    public function all(): array
    {
        return $this->db->query('SELECT * FROM `taxonomia` ORDER BY `NOMBRE_TAXONOMIA`')->fetchAll();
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
