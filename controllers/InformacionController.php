<?php
/**
 * «Información y estructura» (solo lectura, pública como la búsqueda).
 *
 * Reúne en un apartado propio la información que antes se mezclaba con la búsqueda:
 *   index → estructura completa de la taxonomía (taxonomías → facetas → términos → subtérminos)
 *           con sus descripciones y datos adicionales, y los objetos de la búsqueda actual
 *           con su descripción.
 *   ver   → ficha de un objeto: descripción y todos sus términos en su jerarquía.
 *
 * Recibe los mismos filtros que la búsqueda (op, q, t[], x[]); en ver() llegan en «volver».
 * Así lo que se muestra corresponde siempre a los filtros y relaciones seleccionados:
 * se resaltan los términos que cubre el filtro (los marcados y sus subtérminos).
 */
class InformacionController extends ExplorarController
{
    public function index(): void
    {
        $filtros = $this->leerFiltros($_GET);
        $hayFiltro = $filtros['seleccion'] || $filtros['exclusion'] || $filtros['texto'] !== '';

        $this->render('informacion/index', $filtros + [
            'titulo'      => 'Información y estructura',
            // Árbol sin podar: conserva la estructura y jerarquía originales (también términos sin objetos)
            'arbol'       => (new Taxonomia())->arbol(),
            'hayFiltro'   => $hayFiltro,
            'resultados'  => $this->buscar($filtros),
            'totalObjetos' => (new Objeto())->count(),
            'consulta'    => self::consulta($filtros),
        ]);
    }

    /**
     * Ficha de un objeto.
     * GET: id = idobjeto; volver = parámetros de la búsqueda de la que se viene.
     */
    public function ver(): void
    {
        $id = (string)($_GET['id'] ?? '');
        $objeto = ctype_digit($id) ? (new Objeto())->detalle((int)$id) : null;
        if (!$objeto) {
            $this->flash('warning', 'El objeto solicitado no existe.');
            $this->redirect('informacion');
        }

        parse_str((string)($_GET['volver'] ?? ''), $p);
        $filtros = $this->leerFiltros(is_array($p) ? $p : []);
        $consulta = self::consulta($filtros);

        $this->render('informacion/ver', $filtros + [
            'titulo'        => $objeto['NOMBRE_OBJETO'],
            'objeto'        => $objeto,
            'consulta'      => $consulta,
            'urlVolver'     => 'index.php?' . http_build_query(['c' => 'explorar']) . ($consulta !== '' ? '&' . $consulta : ''),
            'urlEstructura' => 'index.php?' . http_build_query(['c' => 'informacion']) . ($consulta !== '' ? '&' . $consulta : ''),
        ]);
    }
}
