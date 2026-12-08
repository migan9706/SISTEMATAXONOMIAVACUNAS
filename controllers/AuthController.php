<?php
/**
 * Inicio de sesión, registro del primer usuario y cierre de sesión.
 */
class AuthController extends Controller
{
    private Usuario $usuarios;

    public function __construct()
    {
        $this->usuarios = new Usuario();
    }

    public function index(): void
    {
        $this->redirect('auth', 'login');
    }

    public function login(): void
    {
        // Si no hay usuarios, la primera pantalla es el registro
        if ($this->usuarios->count() === 0) {
            $this->redirect('auth', 'registro');
        }
        if (!empty($_SESSION['usuario_id'])) {
            $this->redirect('inicio');
        }

        $error = null;
        $idusuario = '';

        if ($this->esPost()) {
            $this->verificarCsrf();
            $idusuario = trim((string)($_POST['idusuario'] ?? ''));
            $contrasena = (string)($_POST['contrasena'] ?? '');

            $usuario = $this->usuarios->verificar($idusuario, $contrasena);
            if ($usuario) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $usuario['idusuario'];
                $this->flash('success', 'Bienvenido, ' . $usuario['idusuario'] . '.');
                $this->redirect('inicio');
            }
            $error = 'Usuario o contraseña incorrectos.';
        }

        $this->render('auth/login', [
            'titulo'    => 'Iniciar sesión',
            'error'     => $error,
            'idusuario' => $idusuario,
        ]);
    }

    /** Solo disponible mientras no exista ningún usuario. El primero es administrador. */
    public function registro(): void
    {
        if ($this->usuarios->count() > 0) {
            $this->redirect('auth', 'login');
        }

        $errores = [];
        $idusuario = '';

        if ($this->esPost()) {
            $this->verificarCsrf();
            $idusuario = trim((string)($_POST['idusuario'] ?? ''));
            $contrasena = (string)($_POST['contrasena'] ?? '');
            $confirmar = (string)($_POST['confirmar'] ?? '');

            $this->validarTexto($idusuario, 'El usuario', 55, $errores);
            if (mb_strlen($contrasena) < MIN_PASSWORD) {
                $errores[] = 'La contraseña debe tener al menos ' . MIN_PASSWORD . ' caracteres.';
            } elseif ($contrasena !== $confirmar) {
                $errores[] = 'Las contraseñas no coinciden.';
            }

            if (!$errores) {
                try {
                    $this->usuarios->create([
                        'idusuario'       => $idusuario,
                        'contraseña'      => Usuario::cifrar($contrasena),
                        'esAdministrador' => 1,
                    ]);
                    session_regenerate_id(true);
                    $_SESSION['usuario_id'] = $idusuario;
                    $this->flash('success', 'Usuario administrador creado. ¡Bienvenido!');
                    $this->redirect('inicio');
                } catch (PDOException $e) {
                    $errores[] = $this->mensajeBD($e);
                }
            }
        }

        $this->render('auth/registro', [
            'titulo'    => 'Registrar primer usuario',
            'errores'   => $errores,
            'idusuario' => $idusuario,
        ]);
    }

    public function salir(): void
    {
        if ($this->esPost()) {
            $this->verificarCsrf();
            $_SESSION = [];
            session_destroy();
        }
        // Tras cerrar sesión se vuelve a la búsqueda pública
        $this->redirect('explorar');
    }
}
