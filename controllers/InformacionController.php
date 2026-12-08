<?php
class InformacionController extends ExplorarController
{
    public function index(): void
    {
        $filtros = $this->leerFiltros($_GET);
        $arbol = (new Taxonomia())->arbol();
        $modelo = new Objeto();
        $totalFacetas = $totalTerminos = 0;

        $contar = function (array $terminos) use (&$contar): int {
            $total = count($terminos);
            foreach ($terminos as $te) $total += $contar($te['hijos'] ?? []);
            return $total;
        };

        foreach ($arbol as $taxonomia) {
            $totalFacetas += count($taxonomia['facetas']);
            foreach ($taxonomia['facetas'] as $faceta) {
                $totalTerminos += $contar($faceta['terminos']);
            }
        }

        $this->render('informacion/index', $filtros + [
            'titulo' => 'Información y estructura',
            'arbol' => $arbol,
            'hayFiltro' => !empty($filtros['seleccion']) || !empty($filtros['exclusion']) || $filtros['texto'] !== '',
            'resultados' => $this->buscar($filtros),
            'totalObjetos' => $modelo->count(),
            'totalTaxonomias' => count($arbol),
            'totalFacetas' => $totalFacetas,
            'totalTerminos' => $totalTerminos,
            'consulta' => self::consulta($filtros)
        ]);
    }

    public function ver(): void
    {
        $id = $_GET['id'] ?? '';
        $objeto = is_scalar($id) && ctype_digit((string)$id) && (int)$id > 0
            ? (new Objeto())->detalle((int)$id) : null;

        if (!$objeto) {
            $this->flash('warning', 'El objeto solicitado no existe.');
            $this->redirect('informacion');
            return;
        }

        $volver = $_GET['volver'] ?? '';
        parse_str(is_string($volver) ? $volver : '', $parametros);

        $filtros = $this->leerFiltros($parametros);
        $consulta = self::consulta($filtros);
        $sufijo = $consulta !== '' ? '&' . $consulta : '';

        $this->render('informacion/ver', $filtros + [
            'titulo' => $objeto['NOMBRE_OBJETO'],
            'objeto' => $objeto,
            'consulta' => $consulta,
            'urlVolver' => 'index.php?c=explorar' . $sufijo,
            'urlEstructura' => 'index.php?c=informacion' . $sufijo
        ]);
    }
}