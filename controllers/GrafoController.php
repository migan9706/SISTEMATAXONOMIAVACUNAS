<?php
/**
 * Visualización del grafo de la taxonomía (solo lectura, pública como la búsqueda).
 *
 *   index → página con el grafo interactivo
 *   datos → JSON con nodos, aristas y verificación, leído de la base en cada petición
 *           (la página lo vuelve a pedir periódicamente para reflejar los cambios)
 */
class GrafoController extends Controller
{
    public function __construct()
    {
        $this->cargarUsuarioOpcional();
    }

    public function index(): void
    {
        // Los nodos se cargan por JavaScript desde datos(), así siempre están al día
        $this->render('grafo/index', ['titulo' => 'Grafo de la taxonomía']);
    }

    public function datos(): void
    {
        $this->json((new Grafo())->construir());
    }
}
