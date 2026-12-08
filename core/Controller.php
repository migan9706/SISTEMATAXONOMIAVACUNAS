<?php
/**
 * Controlador base: renderizado de vistas, redirecciones, mensajes flash,
 * control de sesión y utilidades de validación.
 */
abstract class Controller
{
    /** Usuario autenticado: ['idusuario' => ..., 'esAdministrador' => 0|1] */
    protected ?array $usuarioActual = null;

    protected function render(string $vista, array $datos = []): void
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $usuarioActual = $this->usuarioActual;
        $esAdmin = !empty($usuarioActual['esAdministrador']); // las vistas ocultan botones de edición si es false
        $rutaActual = $_GET['c'] ?? 'inicio';

        extract($datos);
        require __DIR__ . '/../views/layout/header.php';
        require __DIR__ . "/../views/$vista.php";
        require __DIR__ . '/../views/layout/footer.php';
    }

    /** Responde con JSON sin caché (los datos deben reflejar siempre el estado actual de la base). */
    protected function json(array $datos): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    protected function redirect(string $controlador, string $accion = 'index', array $parametros = []): void
    {
        header('Location: ' . url($controlador, $accion, $parametros));
        exit;
    }

    /** Mensaje que se muestra una sola vez en la siguiente página. tipo: success|danger|warning|info */
    protected function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    protected function esPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function verificarCsrf(): void
    {
        if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
            http_response_code(400);
            exit('Solicitud inválida. Recarga la página e inténtalo de nuevo.');
        }
    }

    /**
     * Exige sesión iniciada. Si todavía no existe ningún usuario,
     * manda a la pantalla de registro del primer usuario.
     */
    protected function requireLogin(): void
    {
        $usuarios = new Usuario();
        if ($usuarios->count() === 0) {
            $this->redirect('auth', 'registro');
        }

        $id = $_SESSION['usuario_id'] ?? null;
        $fila = $id !== null ? $usuarios->find(['idusuario' => $id]) : null;
        if (!$fila) {
            unset($_SESSION['usuario_id']);
            $this->redirect('auth', 'login');
        }

        $this->usuarioActual = [
            'idusuario'       => $fila['idusuario'],
            'esAdministrador' => (int)$fila['esAdministrador'],
        ];
    }

    /**
     * Sesión opcional: si hay un usuario con sesión iniciada lo carga en $usuarioActual,
     * pero no redirige a nadie (para páginas públicas como la búsqueda).
     */
    protected function cargarUsuarioOpcional(): void
    {
        $id = $_SESSION['usuario_id'] ?? null;
        if ($id === null) {
            return;
        }
        $fila = (new Usuario())->find(['idusuario' => $id]);
        if (!$fila) {
            unset($_SESSION['usuario_id']);
            return;
        }
        $this->usuarioActual = [
            'idusuario'       => $fila['idusuario'],
            'esAdministrador' => (int)$fila['esAdministrador'],
        ];
    }

    protected function requireAdmin(): void
    {
        $this->requireLogin();
        if (!$this->usuarioActual['esAdministrador']) {
            $this->flash('warning', 'Solo los administradores pueden acceder a esa sección.');
            $this->redirect('explorar');
        }
    }

    /** Traduce errores comunes de MySQL a mensajes entendibles. */
    protected function mensajeBD(PDOException $e): string
    {
        switch ($e->errorInfo[1] ?? null) {
            case 1451:
                return 'No se puede eliminar o modificar este registro porque otros registros dependen de él.';
            case 1452:
                return 'El registro relacionado que seleccionaste no existe.';
            case 1062:
                return 'Ya existe un registro con esa clave.';
            case 1644: // SIGNAL de un trigger: el mensaje ya está escrito para el usuario
                return (string)$e->errorInfo[2];
            default:
                return 'Error de base de datos: ' . $e->getMessage();
        }
    }

    // ---------- Validaciones ----------

    protected function validarId($valor, string $etiqueta, array &$errores): void
    {
        if (!preg_match('/^[1-9][0-9]{0,9}$/', (string)$valor) || (int)$valor > 2147483647) {
            $errores[] = "$etiqueta debe ser un número entero positivo.";
        }
    }

    protected function validarTexto($valor, string $etiqueta, int $max, array &$errores, bool $obligatorio = true): void
    {
        $valor = (string)($valor ?? '');
        if ($valor === '') {
            if ($obligatorio) {
                $errores[] = "$etiqueta es obligatorio.";
            }
            return;
        }
        if (mb_strlen($valor) > $max) {
            $errores[] = "$etiqueta no puede tener más de $max caracteres.";
        }
    }
}
