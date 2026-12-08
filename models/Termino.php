<?php
class Termino extends Model
{
    protected string $tabla = 'termino';
    protected array $pk = ['idtermino'];
    protected array $campos = ['idtermino', 'NOMBRE', 'DESCRIPCION', 'faceta_idfaceta', 'termino_idtermino'];
    protected bool $autoIncremento = true;

    /** Incluye la faceta, la taxonomía y el término padre de cada término. */
    public function all(): array
    {
        $sql = 'SELECT te.*, p.NOMBRE AS NOMBRE_PADRE, f.NOMBRE_FACETA, t.NOMBRE_TAXONOMIA
                FROM `termino` te
                LEFT JOIN `termino` p ON p.idtermino = te.termino_idtermino
                INNER JOIN `faceta` f ON f.idfaceta = te.faceta_idfaceta
                INNER JOIN `taxonomia` t ON t.idtaxonomia = f.taxonomia_idtaxonomia
                ORDER BY te.idtermino';
        return $this->db->query($sql)->fetchAll();
    }

    /** Mapa idtermino => idpadre (null si es término principal de su faceta). */
    public function padres(): array
    {
        $mapa = [];
        foreach ($this->db->query('SELECT idtermino, termino_idtermino FROM `termino`')->fetchAll() as $r) {
            $mapa[(int)$r['idtermino']] = $r['termino_idtermino'] === null ? null : (int)$r['termino_idtermino'];
        }
        return $mapa;
    }

    /** IDs del término y de todos sus descendientes (hijos, nietos, …). */
    public static function subarbol(int $id, array $padres): array
    {
        $hijos = [];
        foreach ($padres as $hijo => $padre) {
            if ($padre !== null) {
                $hijos[$padre][] = $hijo;
            }
        }
        $resultado = [];
        $pendientes = [$id];
        while ($pendientes) {
            $actual = array_pop($pendientes);
            if (isset($resultado[$actual])) {
                continue; // protección ante ciclos
            }
            $resultado[$actual] = $actual;
            foreach ($hijos[$actual] ?? [] as $h) {
                $pendientes[] = $h;
            }
        }
        return array_values($resultado);
    }

    /** IDs de los ancestros del término (padre, abuelo, …). */
    public static function ancestros(int $id, array $padres): array
    {
        $resultado = [];
        $actual = $padres[$id] ?? null;
        while ($actual !== null && $actual !== $id && !isset($resultado[$actual])) {
            $resultado[$actual] = $actual;
            $actual = $padres[$actual] ?? null;
        }
        return array_values($resultado);
    }

    public function tieneHijos(int $id): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM `termino` WHERE termino_idtermino = ? LIMIT 1');
        $st->execute([$id]);
        return (bool)$st->fetchColumn();
    }
}
