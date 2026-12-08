<?php
/**
 * Tabla de relación N:M entre término y objeto (llave primaria compuesta).
 */
class TerminoObjeto extends Model
{
    protected string $tabla = 'termino_has_objeto';
    protected array $pk = ['termino_idtermino', 'objeto_idobjeto'];
    protected array $campos = ['termino_idtermino', 'objeto_idobjeto'];

    public function all(): array
    {
        $sql = 'SELECT r.*, te.NOMBRE AS NOMBRE_TERMINO, o.NOMBRE_OBJETO
                FROM `termino_has_objeto` r
                INNER JOIN `termino` te ON te.idtermino = r.termino_idtermino
                INNER JOIN `objeto` o ON o.idobjeto = r.objeto_idobjeto
                ORDER BY r.termino_idtermino, r.objeto_idobjeto';
        return $this->db->query($sql)->fetchAll();
    }
}
