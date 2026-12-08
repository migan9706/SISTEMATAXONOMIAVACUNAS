<?php
/**
 * Modelo base con operaciones CRUD genéricas.
 * Cada modelo hijo define su tabla, su llave primaria (puede ser compuesta) y sus campos.
 */
abstract class Model
{
    /** Nombre de la tabla en la base de datos */
    protected string $tabla;

    /** Columnas de la llave primaria (una o varias) */
    protected array $pk = [];

    /** Todas las columnas que se insertan/actualizan (incluye la llave primaria) */
    protected array $campos = [];

    /** true si la llave primaria (simple) es AUTO_INCREMENT: la asigna MySQL y nunca se modifica */
    protected bool $autoIncremento = false;

    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::get();
    }

    public function getPk(): array
    {
        return $this->pk;
    }

    public function esAutoIncremento(): bool
    {
        return $this->autoIncremento;
    }

    /** Lista todos los registros. Los modelos hijos pueden sobrescribirlo para hacer JOINs. */
    public function all(): array
    {
        return $this->db->query("SELECT * FROM `{$this->tabla}` ORDER BY " . $this->ordenPk())->fetchAll();
    }

    public function count(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM `{$this->tabla}`")->fetchColumn();
    }

    /** Busca un registro por su llave: find(['idfaceta' => 3]) */
    public function find(array $claves): ?array
    {
        $st = $this->db->prepare("SELECT * FROM `{$this->tabla}` WHERE " . $this->wherePk() . ' LIMIT 1');
        $st->execute($this->valoresPk($claves));
        $fila = $st->fetch();
        return $fila ?: null;
    }

    /**
     * Indica si ya existe otro registro con el mismo valor en $columna
     * (sin distinguir mayúsculas/minúsculas ni espacios al inicio/fin).
     * $excluir = llave del registro que se está editando, para no compararlo consigo mismo.
     */
    public function existeValor(string $columna, string $valor, array $excluir = []): bool
    {
        $sql = "SELECT 1 FROM `{$this->tabla}` WHERE LOWER(TRIM(`$columna`)) = LOWER(TRIM(?))";
        $params = [$valor];
        if ($excluir) {
            $sql .= ' AND NOT (' . $this->wherePk() . ')';
            $params = array_merge($params, $this->valoresPk($excluir));
        }
        $st = $this->db->prepare($sql . ' LIMIT 1');
        $st->execute($params);
        return (bool)$st->fetchColumn();
    }

    /** Inserta el registro y devuelve su ID (el generado por AUTO_INCREMENT, si aplica). */
    public function create(array $datos): string
    {
        $columnas = $this->autoIncremento
            ? array_values(array_diff($this->campos, $this->pk)) // MySQL asigna el ID
            : $this->campos;
        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $this->tabla,
            implode(', ', array_map(fn($c) => "`$c`", $columnas)),
            implode(', ', array_fill(0, count($columnas), '?'))
        );
        $this->db->prepare($sql)->execute(array_map(fn($c) => $datos[$c] ?? null, $columnas));
        return $this->autoIncremento ? (string)$this->db->lastInsertId() : (string)($datos[$this->pk[0]] ?? '');
    }

    /**
     * Actualiza el registro identificado por $claves (valores originales de la llave)
     * con los campos presentes en $datos.
     */
    public function update(array $claves, array $datos): void
    {
        $columnas = array_values(array_intersect($this->campos, array_keys($datos)));
        if ($this->autoIncremento) {
            $columnas = array_values(array_diff($columnas, $this->pk)); // el ID autoincremental no se cambia
        }
        if (!$columnas) {
            return;
        }
        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE %s',
            $this->tabla,
            implode(', ', array_map(fn($c) => "`$c` = ?", $columnas)),
            $this->wherePk()
        );
        $valores = array_map(fn($c) => $datos[$c], $columnas);
        $this->db->prepare($sql)->execute(array_merge($valores, $this->valoresPk($claves)));
    }

    public function delete(array $claves): void
    {
        $st = $this->db->prepare("DELETE FROM `{$this->tabla}` WHERE " . $this->wherePk());
        $st->execute($this->valoresPk($claves));
    }

    /**
     * Siguiente ID sugerido (MAX + 1). Solo aplica a llaves simples numéricas,
     * ya que en el modelo los IDs no son AUTO_INCREMENT.
     */
    public function siguienteId(): int
    {
        $pk = $this->pk[0];
        return (int)$this->db->query("SELECT COALESCE(MAX(`$pk`), 0) + 1 FROM `{$this->tabla}`")->fetchColumn();
    }

    /** Extrae los valores de la llave primaria de un arreglo de datos. */
    public function claves(array $datos): array
    {
        $claves = [];
        foreach ($this->pk as $col) {
            $claves[$col] = $datos[$col] ?? null;
        }
        return $claves;
    }

    protected function wherePk(): string
    {
        return implode(' AND ', array_map(fn($c) => "`$c` = ?", $this->pk));
    }

    protected function valoresPk(array $claves): array
    {
        return array_map(fn($c) => $claves[$c] ?? null, $this->pk);
    }

    protected function ordenPk(): string
    {
        return implode(', ', array_map(fn($c) => "`$c`", $this->pk));
    }
}
