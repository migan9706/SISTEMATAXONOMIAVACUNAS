<?php
class Faceta extends Model
{
    protected string $tabla = 'faceta';
    protected array $pk = ['idfaceta'];
    protected array $campos = ['idfaceta', 'NOMBRE_FACETA', 'taxonomia_idtaxonomia'];
    protected bool $autoIncremento = true;

    /** Incluye el nombre de la taxonomía a la que pertenece cada faceta. */
    public function all(): array
    {
        $sql = 'SELECT f.*, t.NOMBRE_TAXONOMIA
                FROM `faceta` f
                INNER JOIN `taxonomia` t ON t.idtaxonomia = f.taxonomia_idtaxonomia
                ORDER BY t.NOMBRE_TAXONOMIA, f.NOMBRE_FACETA';
        return $this->db->query($sql)->fetchAll();
    }
}
