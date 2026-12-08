<?php
/**
 * Grafo de la taxonomía (al estilo de OntoGraf en Protégé).
 *
 * Nodos:
 *   taxonomía (tax<ID>)  → equivale a la clase raíz de la ontología
 *   faceta    (fac<ID>)  → subclase de su taxonomía
 *   término   (ter<ID>)  → subclase de su faceta (término principal) o de su término padre (subtérmino)
 *
 * El grafo llega hasta los términos: los objetos no se dibujan.
 *
 * Aristas:
 *   faceta       taxonomía → faceta
 *   subclase     faceta → término principal  |  término padre → subtérmino
 *
 * Además verifica la consistencia de la jerarquía y corrige las conexiones que no
 * pueden dibujarse tal como están en la base de datos.
 * Los datos se leen de la base en cada llamada: el grafo siempre refleja el estado actual.
 */
class Grafo
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::get();
    }

    /**
     * Devuelve ['nodos' => [...], 'aristas' => [...], 'problemas' => [...], 'resumen' => [...], 'version' => hash].
     * Cada nodo: id, tipo, nombre, idreal, nivel (profundidad jerárquica), padre (id de nodo), y datos propios.
     */
    public function construir(): array
    {
        $taxonomias = $this->db->query('SELECT idtaxonomia, NOMBRE_TAXONOMIA FROM `taxonomia` ORDER BY NOMBRE_TAXONOMIA')->fetchAll();
        $facetas    = $this->db->query('SELECT idfaceta, NOMBRE_FACETA, taxonomia_idtaxonomia FROM `faceta` ORDER BY NOMBRE_FACETA')->fetchAll();
        $terminos   = $this->db->query('SELECT idtermino, NOMBRE, DESCRIPCION, faceta_idfaceta, termino_idtermino FROM `termino` ORDER BY NOMBRE')->fetchAll();
        $conteoObjetos = $this->db->query('SELECT termino_idtermino, COUNT(*) AS total FROM `termino_has_objeto` GROUP BY termino_idtermino')->fetchAll();

        $nodos = [];
        $aristas = [];
        $problemas = [];

        // ---------- Taxonomías ----------
        $taxPorId = [];
        foreach ($taxonomias as $t) {
            $id = (int)$t['idtaxonomia'];
            $taxPorId[$id] = $t;
            $nodos["tax$id"] = [
                'id' => "tax$id", 'tipo' => 'taxonomia', 'idreal' => $id,
                'nombre' => $t['NOMBRE_TAXONOMIA'], 'nivel' => 0, 'padre' => null, 'taxonomia' => "tax$id",
            ];
        }

        // ---------- Facetas ----------
        $facPorId = [];
        foreach ($facetas as $f) {
            $id = (int)$f['idfaceta'];
            $idTax = (int)$f['taxonomia_idtaxonomia'];
            $facPorId[$id] = $f;
            $nodos["fac$id"] = [
                'id' => "fac$id", 'tipo' => 'faceta', 'idreal' => $id,
                'nombre' => $f['NOMBRE_FACETA'], 'nivel' => 1, 'padre' => "tax$idTax", 'taxonomia' => "tax$idTax",
            ];
            if (isset($taxPorId[$idTax])) {
                $aristas[] = $this->arista("tax$idTax", "fac$id", 'faceta');
            } else {
                $nodos["fac$id"]['padre'] = null;
                $nodos["fac$id"]['taxonomia'] = null;
                $problemas[] = $this->problema('error', 'faceta', $id, $f['NOMBRE_FACETA'],
                    'La faceta apunta a una taxonomía que no existe; se muestra sin conectar.');
            }
        }

        // ---------- Términos: jerarquía validada ----------
        $terPorId = [];
        $padres = [];
        foreach ($terminos as $te) {
            $id = (int)$te['idtermino'];
            $terPorId[$id] = $te;
            $padres[$id] = $te['termino_idtermino'] === null ? null : (int)$te['termino_idtermino'];
        }

        // Padre efectivo de cada término (null = cuelga directamente de su faceta)
        $padreEfectivo = [];
        foreach ($terPorId as $id => $te) {
            $idPadre = $padres[$id];
            $padreEfectivo[$id] = $idPadre;
            if ($idPadre === null) {
                continue;
            }
            if ($idPadre === $id) {
                $padreEfectivo[$id] = null;
                $problemas[] = $this->problema('error', 'termino', $id, $te['NOMBRE'],
                    'El término es padre de sí mismo; se conectó directamente a su faceta.');
            } elseif (!isset($terPorId[$idPadre])) {
                $padreEfectivo[$id] = null;
                $problemas[] = $this->problema('error', 'termino', $id, $te['NOMBRE'],
                    "El término padre (ID $idPadre) no existe; se conectó directamente a su faceta.");
            } elseif ((int)$terPorId[$idPadre]['faceta_idfaceta'] !== (int)$te['faceta_idfaceta']) {
                $padreEfectivo[$id] = null;
                $problemas[] = $this->problema('error', 'termino', $id, $te['NOMBRE'],
                    "Su término padre «{$terPorId[$idPadre]['NOMBRE']}» pertenece a otra faceta; se conectó directamente a su faceta.");
            }
        }

        // Ciclos (A → B → … → A): se rompen colgando de la faceta el término donde se detecta
        foreach (array_keys($terPorId) as $id) {
            $vistos = [$id => true];
            $actual = $padreEfectivo[$id];
            while ($actual !== null) {
                if (isset($vistos[$actual])) {
                    $padreEfectivo[$actual] = null;
                    $problemas[] = $this->problema('error', 'termino', $actual, $terPorId[$actual]['NOMBRE'],
                        'La jerarquía forma un ciclo; se cortó el ciclo conectando este término a su faceta.');
                    break;
                }
                $vistos[$actual] = true;
                $actual = $padreEfectivo[$actual];
            }
        }

        // Profundidad de cada término (0 = principal) para respetar los niveles jerárquicos
        $profundidad = function (int $id) use ($padreEfectivo): int {
            $n = 0;
            for ($p = $padreEfectivo[$id]; $p !== null; $p = $padreEfectivo[$p]) {
                $n++;
            }
            return $n;
        };

        $hijosDe = [];
        foreach ($terPorId as $id => $te) {
            $idFac = (int)$te['faceta_idfaceta'];
            $existeFaceta = isset($facPorId[$idFac]);
            $idPadre = $padreEfectivo[$id];
            $nodos["ter$id"] = [
                'id' => "ter$id", 'tipo' => 'termino', 'idreal' => $id,
                'nombre' => $te['NOMBRE'], 'descripcion' => (string)($te['DESCRIPCION'] ?? ''),
                'nivel' => 2 + $profundidad($id),
                'padre' => $idPadre !== null ? "ter$idPadre" : ($existeFaceta ? "fac$idFac" : null),
                'faceta' => $existeFaceta ? "fac$idFac" : null,
                'taxonomia' => $existeFaceta ? $nodos["fac$idFac"]['taxonomia'] : null,
                'subterminos' => 0, 'objetosDirectos' => 0,
            ];
            if ($idPadre !== null) {
                $aristas[] = $this->arista("ter$idPadre", "ter$id", 'subclase');
                $hijosDe[$idPadre][] = $id;
            } elseif ($existeFaceta) {
                $aristas[] = $this->arista("fac$idFac", "ter$id", 'subclase');
            } else {
                $problemas[] = $this->problema('error', 'termino', $id, $te['NOMBRE'],
                    'El término apunta a una faceta que no existe; se muestra sin conectar.');
            }
        }
        foreach ($hijosDe as $idPadre => $hijos) {
            $nodos["ter$idPadre"]['subterminos'] = count($hijos);
        }

        // Número de objetos clasificados en cada término (solo como dato informativo: el grafo llega hasta los términos)
        foreach ($conteoObjetos as $r) {
            if (isset($nodos["ter{$r['termino_idtermino']}"])) {
                $nodos["ter{$r['termino_idtermino']}"]['objetosDirectos'] = (int)$r['total'];
            }
        }

        // ---------- Avisos de nodos sin conexiones ----------
        $facetasConTerminos = [];
        foreach ($terPorId as $te) {
            $facetasConTerminos[(int)$te['faceta_idfaceta']] = true;
        }
        $taxConFacetas = [];
        foreach ($facPorId as $f) {
            $taxConFacetas[(int)$f['taxonomia_idtaxonomia']] = true;
        }
        foreach ($taxPorId as $id => $t) {
            if (!isset($taxConFacetas[$id])) {
                $problemas[] = $this->problema('info', 'taxonomia', $id, $t['NOMBRE_TAXONOMIA'], 'La taxonomía no tiene facetas.');
            }
        }
        foreach ($facPorId as $id => $f) {
            if (!isset($facetasConTerminos[$id])) {
                $problemas[] = $this->problema('info', 'faceta', $id, $f['NOMBRE_FACETA'], 'La faceta no tiene términos.');
            }
        }

        $nodos = array_values($nodos);
        $resumen = [
            'taxonomias' => count($taxonomias),
            'facetas'    => count($facetas),
            'terminos'   => count($terminos),
        ];

        return [
            // Huella del contenido: si cambia, el navegador sabe que la base de datos fue modificada
            'version'   => md5(json_encode([$nodos, $aristas])),
            'generado'  => date('Y-m-d H:i:s'),
            'resumen'   => $resumen,
            'nodos'     => $nodos,
            'aristas'   => $aristas,
            'problemas' => $problemas,
        ];
    }

    private function arista(string $origen, string $destino, string $tipo): array
    {
        return ['id' => "$origen-$destino", 'source' => $origen, 'target' => $destino, 'tipo' => $tipo];
    }

    /**
     * nivel: error | aviso | info.  tipo: taxonomia | faceta | termino.
     * nodo: ID del nodo en el grafo al que se refiere (para enfocarlo), o null.
     */
    private function problema(string $nivel, string $tipo, int $id, string $nombre, string $mensaje, ?string $nodo = null): array
    {
        $prefijos = ['taxonomia' => 'tax', 'faceta' => 'fac', 'termino' => 'ter'];
        $nodo ??= isset($prefijos[$tipo]) ? $prefijos[$tipo] . $id : null;
        return ['nivel' => $nivel, 'tipo' => $tipo, 'id' => $id, 'nombre' => $nombre, 'mensaje' => $mensaje, 'nodo' => $nodo];
    }
}
