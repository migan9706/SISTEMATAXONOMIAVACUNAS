<?php
/**
 * Página de inicio con el resumen de cada catálogo.
 */
class HomeController extends Controller
{
    public function __construct()
    {
        // Visitantes sin sesión van directamente a la búsqueda pública
        $this->cargarUsuarioOpcional();
    }

    public function index(): void
    {
        // Visitantes y usuarios no administradores solo tienen acceso a la búsqueda
        if (!$this->usuarioActual || !$this->usuarioActual['esAdministrador']) {
            $this->redirect('explorar');
        }

        $modulos = [
            ['ruta' => 'taxonomia',      'nombre' => 'Taxonomías',         'icono' => 'bi-diagram-3',  'total' => (new Taxonomia())->count()],
            ['ruta' => 'faceta',         'nombre' => 'Facetas',            'icono' => 'bi-layers',     'total' => (new Faceta())->count()],
            ['ruta' => 'termino',        'nombre' => 'Términos',           'icono' => 'bi-tags',       'total' => (new Termino())->count()],
            ['ruta' => 'objeto',         'nombre' => 'Objetos',            'icono' => 'bi-syringe',        'total' => (new Objeto())->count()],
            ['ruta' => 'termino_objeto', 'nombre' => 'Términos ↔ Objetos', 'icono' => 'bi-link-45deg', 'total' => (new TerminoObjeto())->count()],
            ['ruta' => 'usuario',        'nombre' => 'Usuarios',           'icono' => 'bi-people',     'total' => (new Usuario())->count()],
        ];

        $this->render('inicio/index', ['titulo' => 'Inicio', 'modulos' => $modulos]);
    }
}
