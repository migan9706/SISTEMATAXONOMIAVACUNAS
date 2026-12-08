<?php
class Usuario extends Model
{
    protected string $tabla = 'usuario';
    protected array $pk = ['idusuario'];
    protected array $campos = ['idusuario', 'contraseña', 'esAdministrador'];

    /** Cifra la contraseña con MD5 (según el requerimiento del sistema). */
    public static function cifrar(string $contrasena): string
    {
        return md5($contrasena);
    }

    /** Devuelve el usuario si las credenciales son correctas, o null. */
    public function verificar(string $idusuario, string $contrasena): ?array
    {
        $usuario = $this->find(['idusuario' => $idusuario]);
        if ($usuario && hash_equals((string)$usuario['contraseña'], self::cifrar($contrasena))) {
            return $usuario;
        }
        return null;
    }

    public function contarAdministradores(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM `usuario` WHERE `esAdministrador` = 1')->fetchColumn();
    }

    /** Lista usuarios sin exponer la contraseña cifrada. */
    public function all(): array
    {
        return $this->db->query('SELECT `idusuario`, `esAdministrador` FROM `usuario` ORDER BY `idusuario`')->fetchAll();
    }
}
