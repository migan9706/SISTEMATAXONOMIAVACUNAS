<?php
$ayudaOperador = [
    'OR'  => 'Objetos que tienen <strong>al menos uno</strong> de los términos marcados.',
    'AND' => 'Objetos que tienen <strong>todos</strong> los términos marcados.',
];
$marcadoIncluir = array_flip($seleccion);
// Parámetros de la búsqueda actual, para que la ficha de un objeto pueda volver a ella
$consultaActual = http_build_query(array_filter([
    'op' => $operador,
    'q'  => $texto,
    't'  => $seleccion,
    'x'  => $exclusion,
]));
$marcadoExcluir = array_flip($exclusion);

// Opciones de visualización de los términos en los recuadros de objetos.
// Cada término de un objeto pertenece a una o varias categorías:
//   asignado → asignado al objeto y es el más específico (más anidado) de su rama
//   general  → término superior de la rama (le corresponde por sus subtérminos, o hay uno más específico)
//   marcado  → lo cubre el filtro «Incluir»: está marcado o es subtérmino de un término marcado
// Un término se muestra si alguna de sus categorías está activa.
$opcionesVista = [
    'asignado' => ['Asignado', 'badge rounded-pill text-bg-light border fw-semibold',
                   'Término más específico de cada rama asignado al objeto.'],
    'general'  => ['General', 'badge rounded-pill text-bg-light border fw-normal fst-italic opacity-75',
                   'Términos superiores de la rama: le corresponden por sus subtérminos.'],
    'marcado'  => ['Marcado', 'badge rounded-pill text-bg-primary',
                   'Términos que coinciden con el filtro «Incluir» (marcados o subtérminos de un marcado).'],
];

// Expresión legible de la búsqueda, p. ej.  (Vivo atenuado AND Oral) AND NOT (Virus OR Bacteria)
$parteIncluir = '';
if ($nombresTerminos) {
    $parteIncluir = $todasMarcadas ? 'Todas las etiquetas' : implode(" $operador ", $nombresTerminos);
    if (!$todasMarcadas && count($nombresTerminos) > 1 && $nombresExcluidos) {
        $parteIncluir = "($parteIncluir)";
    }
}
$parteExcluir = '';
if ($nombresExcluidos) {
    $parteExcluir = 'NOT (' . ($todasExcluidas ? 'Todas las etiquetas' : implode(' OR ', $nombresExcluidos)) . ')';
}
$expresion = implode(' AND ', array_filter([$parteIncluir, $parteExcluir]));

// Pinta los términos de forma recursiva: los que tienen subtérminos se pueden expandir/contraer.
// $campo: nombre del parámetro (t = incluir, x = excluir); $pref: prefijo para IDs únicos en la página.
$pintarTerminos = function (array $terminos, string $campo, string $pref, array $marcado) use (&$pintarTerminos): void {
    foreach ($terminos as $te):
        $idTe = (int)$te['idtermino'];
        $tieneHijos = !empty($te['hijos']);
        $titulo = $tieneHijos ? 'Objetos con este término o sus subtérminos' : 'Objetos con este término';
        ?>
        <div class="<?= $tieneHijos ? 'nodo' : '' ?>" <?= $tieneHijos ? 'data-nodo="termino"' : '' ?>>
            <div class="cabecera-nodo d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <?php if ($tieneHijos): ?>
                        <button class="btn-toggle-arbol" type="button" data-bs-toggle="collapse"
                                data-bs-target="#<?= $pref ?>ter<?= $idTe ?>" aria-expanded="false" aria-label="Expandir/contraer">
                            <i class="bi bi-chevron-down"></i>
                        </button>
                    <?php else: ?>
                        <span class="espacio-toggle"></span>
                    <?php endif; ?>
                    <div class="form-check mb-0">
                        <input class="form-check-input check-termino" type="checkbox" name="<?= $campo ?>[]"
                               value="<?= $idTe ?>" id="<?= $pref ?>te<?= $idTe ?>" <?= isset($marcado[$idTe]) ? 'checked' : '' ?>>
                        <label class="form-check-label small <?= $tieneHijos ? 'fw-semibold' : '' ?>" for="<?= $pref ?>te<?= $idTe ?>"><?= e($te['NOMBRE']) ?></label>
                    </div>
                </div>
                <span class="badge rounded-pill text-bg-light border" title="<?= $titulo ?>"><?= (int)$te['totalObjetos'] ?></span>
            </div>
            <?php if ($tieneHijos): ?>
                <div class="collapse nivel-subtermino hijos-nodo" id="<?= $pref ?>ter<?= $idTe ?>">
                    <?php $pintarTerminos($te['hijos'], $campo, $pref, $marcado); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    endforeach;
};

// Pinta un árbol completo (taxonomías → facetas → términos)
$pintarArbol = function (string $campo, string $pref, array $marcado) use ($arbol, $pintarTerminos): void {
    if (!$arbol): ?>
        <p class="small text-muted">No hay términos con objetos clasificados.</p>
    <?php endif;
    foreach ($arbol as $tax): $idTax = $pref . 'tax' . (int)$tax['idtaxonomia']; ?>
        <div class="mb-2 nodo" data-nodo="taxonomia">
            <div class="cabecera-nodo d-flex align-items-center">
                <button class="btn-toggle-arbol" type="button" data-bs-toggle="collapse"
                        data-bs-target="#<?= $idTax ?>" aria-expanded="false" aria-label="Expandir/contraer">
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="form-check mb-0">
                    <input class="form-check-input check-grupo" type="checkbox" id="c<?= $idTax ?>">
                    <label class="form-check-label fw-semibold" for="c<?= $idTax ?>">
                        <i class="bi bi-diagram-3"></i> <?= e($tax['NOMBRE_TAXONOMIA']) ?>
                    </label>
                </div>
            </div>

            <div class="collapse nivel-faceta hijos-nodo mt-1" id="<?= $idTax ?>">
                <?php if (!$tax['facetas']): ?>
                    <p class="small text-muted mb-1">Sin facetas.</p>
                <?php endif; ?>
                <?php foreach ($tax['facetas'] as $f): $idFac = $pref . 'fac' . (int)$f['idfaceta']; ?>
                    <div class="mb-2 nodo" data-nodo="faceta">
                        <div class="cabecera-nodo d-flex align-items-center">
                            <button class="btn-toggle-arbol" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#<?= $idFac ?>" aria-expanded="false" aria-label="Expandir/contraer">
                                <i class="bi bi-chevron-down"></i>
                            </button>
                            <div class="form-check mb-0">
                                <input class="form-check-input check-grupo" type="checkbox" id="c<?= $idFac ?>">
                                <label class="form-check-label" for="c<?= $idFac ?>">
                                    <i class="bi bi-layers"></i> <?= e($f['NOMBRE_FACETA']) ?>
                                </label>
                            </div>
                        </div>

                        <div class="collapse nivel-termino hijos-nodo" id="<?= $idFac ?>">
                            <?php if (!$f['terminos']): ?>
                                <p class="small text-muted mb-0">Sin términos.</p>
                            <?php endif; ?>
                            <?php $pintarTerminos($f['terminos'], $campo, $pref, $marcado); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach;
};
?>
<style>
    /* El panel cabe en la ventana; los dos árboles comparten un scroll propio (el pie con «Aplicar» queda fijo) */
    .panel-filtros { display: flex; flex-direction: column; max-height: calc(100vh - 2rem); }
    .panel-filtros .zona-arboles { flex: 1 1 auto; min-height: 0; overflow-y: auto; overscroll-behavior: contain; }
    .panel-filtros .card-header, .panel-filtros .card-footer { flex-shrink: 0; }
    .panel-filtros .nivel-faceta { border-left: 2px solid var(--bs-border-color); margin-left: .45rem; padding-left: .75rem; }
    .panel-filtros .nivel-termino { margin-left: .45rem; }
    .panel-filtros .nivel-subtermino { border-left: 1px dashed var(--bs-border-color); margin-left: .6rem; padding-left: .5rem; }
    .panel-filtros .espacio-toggle { display: inline-block; width: 1.4rem; }
    .panel-filtros .form-check-label { cursor: pointer; }
    .panel-filtros .seccion-excluir { background: rgba(var(--bs-danger-rgb), .04); border-top: 2px solid rgba(var(--bs-danger-rgb), .35); }
    .panel-filtros .seccion-excluir .check-termino:checked,
    .panel-filtros .seccion-excluir .check-grupo:checked,
    .panel-filtros .seccion-excluir .check-grupo:indeterminate { background-color: var(--bs-danger); border-color: var(--bs-danger); }
    .link-ver-objeto:hover { text-decoration: underline !important; }
    .panel-filtros .coincide { background: var(--bs-warning-bg-subtle); border-radius: .2rem; font-weight: 600; }
    .btn-toggle-arbol { border: 0; background: none; padding: 0 .25rem; color: var(--bs-secondary-color); }
    .btn-toggle-arbol[aria-expanded="false"] .bi { transform: rotate(-90deg); }
    .btn-toggle-arbol .bi { display: inline-block; transition: transform .15s; }
    /* Visualización: un término se ve si alguna de sus categorías está activa */
    .vista-terminos .te { display: none; }
    .vista-terminos.ver-asignado .te.cat-asignado,
    .vista-terminos.ver-general .te.cat-general,
    .vista-terminos.ver-marcado .te.cat-marcado { display: inline-block; }
    .barra-vista .btn-check:disabled + .btn { opacity: .45; }
    .barra-vista .btn-check:checked + .btn { background: var(--salud-primario-claro); color: var(--salud-primario-osc); border-color: var(--salud-primario); }
</style>

<!-- autocomplete="off": evita que el navegador (p. ej. Firefox) restaure casillas antiguas al recargar -->
<form method="get" action="index.php" id="formBusqueda" autocomplete="off">
    <input type="hidden" name="c" value="explorar">

    <div class="row g-4">
        <!-- ================= Contenido principal: buscador y resultados ================= -->
        <div class="col-7 col-xl-8 order-2">
            <h1 class="h3 mb-3"><i class="bi bi-search text-primary"></i> Búsqueda en la taxonomía</h1>

            <?php if (!$usuarioActual): ?>
                <div class="aviso-visitante">
                    <i class="bi bi-info-circle"></i>
                    <span>Estás consultando como visitante. Para administrar el catálogo,
                        <a href="<?= url('auth', 'login') ?>">inicia sesión</a>.</span>
                </div>
            <?php endif; ?>

            <div class="input-group input-group-lg mb-3 shadow-sm">
                <span class="input-group-text bg-body"><i class="bi bi-search"></i></span>
                <input type="search" class="form-control" name="q" value="<?= e($texto) ?>"
                       placeholder="Buscar por nombre de objeto o término…" aria-label="Buscar">
                <button class="btn btn-primary" type="submit">Buscar</button>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="fs-6">
                    <strong><?= count($resultados) ?></strong> de <?= (int)$totalObjetos ?> objeto(s)
                </span>
                <?php if ($expresion !== ''): ?>
                    <span class="badge text-bg-dark font-monospace fw-normal text-wrap text-start"><?= e($expresion) ?></span>
                <?php endif; ?>
                <?php if ($texto !== ''): ?>
                    <?php if ($expresion !== ''): ?><span class="text-muted small">y</span><?php endif; ?>
                    <span class="badge text-bg-warning fw-normal">texto: «<?= e($texto) ?>»</span>
                <?php endif; ?>
                <a href="<?= e('index.php?c=informacion' . ($consultaActual !== '' ? '&' . $consultaActual : '')) ?>"
                   class="btn btn-sm btn-link ms-auto" title="Descripciones y estructura según estos filtros">
                    <i class="bi bi-info-circle"></i> Información y estructura
                </a>
                <?php if ($seleccion || $exclusion || $texto !== ''): ?>
                    <a href="<?= url('explorar') ?>" class="btn btn-sm btn-link"><i class="bi bi-x-circle"></i> Limpiar búsqueda</a>
                <?php endif; ?>
            </div>

            <?php if (!$resultados): ?>
                <div class="card shadow-sm">
                    <div class="card-body text-center text-muted py-5">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                        No se encontraron objetos con esos criterios.
                    </div>
                </div>
            <?php else: ?>
                <!-- Visualización: qué términos se muestran en los recuadros de objetos -->
                <div class="card shadow-sm mb-3 barra-vista">
                    <div class="card-body py-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="small fw-semibold text-muted me-1"><i class="bi bi-eye"></i> Visualización:</span>
                            <?php foreach ($opcionesVista as $clave => [$nombre, $claseMuestra, $ayuda]):
                                $sinMarcados = $clave === 'marcado' && !$marcados; ?>
                                <input type="checkbox" class="btn-check opcion-vista" id="vista-<?= $clave ?>" value="<?= $clave ?>"
                                       autocomplete="off" <?= $sinMarcados ? 'disabled' : '' ?>>
                                <label class="btn btn-sm btn-outline-secondary" for="vista-<?= $clave ?>"
                                       title="<?= e($sinMarcados ? 'Marca términos en «Incluir» para usar esta opción.' : $ayuda) ?>">
                                    <span class="<?= $claseMuestra ?>"><?= $nombre ?></span>
                                    <span class="small ms-1 cuenta-vista" data-cuenta="<?= $clave ?>"></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="form-text mt-1 mb-0" id="ayudaVista"></div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-3 vista-terminos" id="resultados">
                <?php foreach ($resultados as $o): ?>
                    <div class="col-lg-6">
                        <div class="card shadow-sm h-100 recuadro-objeto">
                            <div class="card-body">
                                <h2 class="h6 card-title mb-3">
                                    <a href="<?= e(url('informacion', 'ver', ['id' => $o['idobjeto'], 'volver' => $consultaActual])) ?>"
                                       class="text-decoration-none link-ver-objeto" title="Ver su información y estructura">
                                        <i class="bi bi-syringe text-primary"></i> <?= e($o['NOMBRE_OBJETO']) ?>
                                        <i class="bi bi-chevron-right small text-muted"></i>
                                    </a>
                                </h2>
                                <?php if (!$o['terminos']): ?>
                                    <p class="small text-muted fst-italic mb-0">Sin clasificar.</p>
                                <?php else: ?>
                                    <p class="small text-muted fst-italic mb-0 d-none sin-terminos-vista">Ningún término con la visualización elegida.</p>
                                <?php endif; ?>
                                <?php foreach ($o['terminos'] as $faceta => $terminos): ?>
                                    <div class="small mb-1 fila-faceta">
                                        <span class="text-muted"><?= e($faceta) ?>:</span>
                                        <?php foreach ($terminos as $te):
                                            $esMarcado = isset($marcados[(int)$te['idtermino']]);
                                            $categorias = [$te['especifico'] ? 'cat-asignado' : 'cat-general'];
                                            if ($esMarcado) {
                                                $categorias[] = 'cat-marcado';
                                            }
                                            $clase = $esMarcado ? 'text-bg-primary' : 'text-bg-light border';
                                            $clase .= $te['especifico'] ? ' fw-semibold' : ' fw-normal fst-italic opacity-75';
                                            // Rama completa del término, de la raíz al propio término
                                            $rama = implode(' › ', array_merge($te['camino'], [$te['NOMBRE']]));
                                            if ($te['especifico']) {
                                                $descripcion = 'Asignado · término más específico de su rama';
                                            } elseif ($te['heredado']) {
                                                $descripcion = 'General · le corresponde por sus subtérminos';
                                            } else {
                                                $descripcion = 'General · asignado, pero su rama tiene un término más específico';
                                            }
                                            if ($esMarcado) {
                                                $descripcion .= ' · coincide con el filtro';
                                            } ?>
                                            <span class="badge rounded-pill te <?= implode(' ', $categorias) ?> <?= $clase ?>"
                                                  title="<?= e("$rama\n$descripcion") ?>">
                                                <?php if ($te['especifico'] && $te['camino']): ?>
                                                    <span class="opacity-50 fw-normal" aria-hidden="true">…›</span>
                                                <?php endif; ?>
                                                <?= e($te['NOMBRE']) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ================= Menú lateral izquierdo: árbol de inclusión + árbol NOT ================= -->
        <aside class="col-5 col-xl-4 order-1">
            <div class="card shadow-sm panel-filtros sticky-top" style="top: 1rem; z-index: 1;">
                <div class="card-header fw-semibold"><i class="bi bi-funnel"></i> Filtros</div>

                <div class="zona-arboles" id="zonaArboles">
                <!-- 1) Incluir: OR / AND -->
                <div class="card-body pb-2">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-uppercase text-muted fw-semibold"><i class="bi bi-plus-circle text-primary"></i> 1. Incluir términos</span>
                        <span class="badge text-bg-primary"><?= count($seleccion) ?> marcado(s)</span>
                    </div>
                    <div class="btn-group w-100 mb-1" role="group" aria-label="Combinar términos incluidos">
                        <?php foreach (['OR', 'AND'] as $op): ?>
                            <input type="radio" class="btn-check" name="op" id="op<?= $op ?>" value="<?= $op ?>"
                                   autocomplete="off" <?= $operador === $op ? 'checked' : '' ?>>
                            <label class="btn btn-sm btn-outline-primary fw-semibold" for="op<?= $op ?>"><?= $op ?></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-text mt-1 mb-2"><?= $ayudaOperador[$operador] ?></div>

                    <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text bg-body"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control buscador-arbol" data-arbol="arbolIncluir"
                               placeholder="Buscar término en el árbol…" aria-label="Buscar término en el árbol">
                    </div>
                    <p class="small text-muted fst-italic mb-1 d-none sin-coincidencias" data-arbol="arbolIncluir">Ningún término coincide.</p>
                    <div class="arbol" id="arbolIncluir">
                        <?php $pintarArbol('t', 'i', $marcadoIncluir); ?>
                    </div>
                </div>

                <!-- 2) Excluir: NOT (independiente del anterior) -->
                <div class="card-body pb-2 seccion-excluir">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small text-uppercase text-danger fw-semibold"><i class="bi bi-dash-circle"></i> 2. Excluir (NOT)</span>
                        <span class="badge text-bg-danger"><?= count($exclusion) ?> marcado(s)</span>
                    </div>
                    <div class="form-text mt-0 mb-2">Se descartan los objetos que tengan <strong>alguno</strong> de estos términos.</div>

                    <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text bg-body"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control buscador-arbol" data-arbol="arbolExcluir"
                               placeholder="Buscar término en el árbol…" aria-label="Buscar término en el árbol">
                    </div>
                    <p class="small text-muted fst-italic mb-1 d-none sin-coincidencias" data-arbol="arbolExcluir">Ningún término coincide.</p>
                    <div class="arbol" id="arbolExcluir">
                        <?php $pintarArbol('x', 'x', $marcadoExcluir); ?>
                    </div>
                </div>
                </div><!-- /zona-arboles -->

                <div class="card-footer d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search"></i> Aplicar</button>
                    <a href="<?= url('explorar') ?>" class="btn btn-outline-secondary">Limpiar</a>
                </div>
            </div>
        </aside>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('formBusqueda');
    const arboles = Array.from(document.querySelectorAll('.panel-filtros .arbol'));
    const zonaArboles = document.getElementById('zonaArboles'); // scroll compartido de los dos árboles
    const CLAVE_SCROLL = 'busqueda-scroll';
    const CLAVE_ABIERTOS = 'busqueda-abiertos';

    // Al acceder al sistema (primera visita de la sesión) los árboles jerárquicos de las facetas se
    // muestran desplegados: el de «Incluir» completo y el de «Excluir» hasta los términos principales.
    // Después se recuerdan las ramas que el usuario abre o cierra, para que no cambien al recargar
    // la página tras marcar un término. Solo se abren/cierran ramas: la jerarquía no se altera.
    let abiertos = null;
    try { abiertos = JSON.parse(sessionStorage.getItem(CLAVE_ABIERTOS) || 'null'); } catch (e) { /* sin almacenamiento */ }
    if (!Array.isArray(abiertos)) {
        abiertos = Array.from(document.querySelectorAll(
            '#arbolIncluir .collapse, #arbolExcluir .nivel-faceta.collapse, #arbolExcluir .nivel-termino.collapse'
        )).map(function (r) { return r.id; });
        try { sessionStorage.setItem(CLAVE_ABIERTOS, JSON.stringify(abiertos)); } catch (e) { /* sin almacenamiento */ }
    }
    abiertos.forEach(function (id) {
        const rama = document.getElementById(id);
        if (!rama || !rama.classList.contains('collapse')) { return; }
        rama.classList.add('show');
        document.querySelectorAll('[data-bs-target="#' + id + '"]').forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
    });
    function leerAbiertos() {
        try { return JSON.parse(sessionStorage.getItem(CLAVE_ABIERTOS) || '[]'); } catch (e) { return []; }
    }
    function guardarAbiertos(extra) {
        // Mientras se filtra, las ramas abiertas las decide el buscador: no se guardan
        const ids = filtrando()
            ? leerAbiertos()
            : Array.from(document.querySelectorAll('.panel-filtros .collapse.show')).map(function (r) { return r.id; });
        if (typeof extra === 'string' && ids.indexOf(extra) === -1) { ids.push(extra); }
        try { sessionStorage.setItem(CLAVE_ABIERTOS, JSON.stringify(ids)); } catch (e) { /* sin almacenamiento */ }
    }
    arboles.forEach(function (a) {
        a.addEventListener('shown.bs.collapse', guardarAbiertos);
        a.addEventListener('hidden.bs.collapse', guardarAbiertos);
    });

    // Casilla propia de un nodo (taxonomía, faceta o término con subtérminos)
    function casillaDe(nodo) {
        return nodo.querySelector(':scope > .cabecera-nodo input[type="checkbox"]');
    }
    // Términos que cuelgan del nodo (a cualquier profundidad)
    function terminosDe(nodo) {
        return nodo.querySelectorAll(':scope > .hijos-nodo .check-termino');
    }

    // Marcar/desmarcar un nodo aplica lo mismo a todo lo que cuelga de él
    function propagar(nodo, valor) {
        terminosDe(nodo).forEach(function (c) { c.checked = valor; });
    }

    // Estado de cada nodo según sus descendientes: marcado, sin marcar o indeterminado.
    // Se recorre de abajo hacia arriba para que los padres vean el estado ya calculado de sus hijos.
    function actualizarGrupos() {
        Array.from(document.querySelectorAll('.nodo')).reverse().forEach(function (nodo) {
            const casilla = casillaDe(nodo);
            const hijos = terminosDe(nodo);
            const marcados = Array.from(hijos).filter(function (c) { return c.checked; }).length;
            if (casilla.classList.contains('check-grupo')) {
                casilla.disabled = hijos.length === 0;
            }
            casilla.checked = hijos.length > 0 && marcados === hijos.length;
            casilla.indeterminate = marcados > 0 && marcados < hijos.length;
        });
    }

    function enviar() {
        // Recordar la posición del scroll para que no "salte" al recargar
        try {
            const estado = { ventana: window.scrollY, zona: zonaArboles.scrollTop, arboles: {} };
            arboles.forEach(function (a) { estado.arboles[a.id] = a.scrollTop; });
            sessionStorage.setItem(CLAVE_SCROLL, JSON.stringify(estado));
        } catch (e) { /* almacenamiento no disponible */ }
        form.submit();
    }

    // Marcar una taxonomía, faceta o término padre marca/desmarca todo lo que cuelga de él
    document.querySelectorAll('.nodo').forEach(function (nodo) {
        const casilla = casillaDe(nodo);
        casilla.addEventListener('change', function () {
            propagar(nodo, casilla.checked);
            actualizarGrupos();
            // Al marcar un padre se despliega su rama, para que se vean sus hijos marcados
            if (casilla.checked) {
                const rama = nodo.querySelector(':scope > .hijos-nodo');
                if (rama) { guardarAbiertos(rama.id); }
            }
            enviar();
        });
    });

    // Al marcar un término sin subtérminos o cambiar el operador se ejecuta la búsqueda
    document.querySelectorAll('.check-termino, input[name="op"]').forEach(function (el) {
        if (el.closest('.cabecera-nodo') && el.closest('.nodo') && casillaDe(el.closest('.nodo')) === el) {
            return; // casilla de un término padre: ya la atiende el manejador de nodos
        }
        el.addEventListener('change', function () { actualizarGrupos(); enviar(); });
    });

    // Al cargar: un término padre marcado implica sus subtérminos
    document.querySelectorAll('.nodo[data-nodo="termino"]').forEach(function (nodo) {
        if (casillaDe(nodo).checked) { propagar(nodo, true); }
    });
    actualizarGrupos();

    // ---------- Buscador de cada árbol ----------
    const CLAVE_FILTRO = 'busqueda-filtro';
    const buscadores = Array.from(document.querySelectorAll('.buscador-arbol'));

    function filtrando() {
        return Array.from(document.querySelectorAll('.buscador-arbol')).some(function (b) { return b.value.trim() !== ''; });
    }
    // Sin mayúsculas ni tildes: «vacuna» encuentra «Vacúna»
    function normalizar(txt) {
        return txt.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    }
    // Elementos del árbol (taxonomía, faceta o término) que cuelgan directamente de un contenedor
    function elementosDe(contenedor) {
        return Array.from(contenedor.children).filter(function (el) { return el.querySelector(':scope > .cabecera-nodo'); });
    }
    function abrirRama(rama, abrir) {
        rama.classList.toggle('show', abrir);
        document.querySelectorAll('[data-bs-target="#' + rama.id + '"]').forEach(function (b) { b.setAttribute('aria-expanded', abrir ? 'true' : 'false'); });
    }
    // Un elemento se muestra si coincide él, algún ancestro (se ve todo lo que cuelga de una
    // coincidencia) o algún descendiente. Las ramas se abren solo si dentro hay una coincidencia.
    // Devuelve si el elemento o algo dentro de él coincide.
    function filtrarElemento(el, q, ancestroCoincide) {
        const etiqueta = el.querySelector(':scope > .cabecera-nodo label');
        const propio = normalizar(etiqueta.textContent).indexOf(q) !== -1;
        const rama = el.querySelector(':scope > .hijos-nodo');
        let dentro = false;
        if (rama) {
            elementosDe(rama).forEach(function (h) {
                if (filtrarElemento(h, q, ancestroCoincide || propio)) { dentro = true; }
            });
            abrirRama(rama, dentro);
        }
        el.classList.toggle('d-none', !(ancestroCoincide || propio || dentro));
        etiqueta.classList.toggle('coincide', propio);
        return propio || dentro;
    }
    function filtrarArbol(buscador) {
        const arbol = document.getElementById(buscador.dataset.arbol);
        const aviso = document.querySelector('.sin-coincidencias[data-arbol="' + arbol.id + '"]');
        const q = normalizar(buscador.value);
        if (q === '') {
            // Sin filtro: todo visible y las ramas como las dejó el usuario
            arbol.querySelectorAll('.d-none').forEach(function (el) { el.classList.remove('d-none'); });
            arbol.querySelectorAll('.coincide').forEach(function (el) { el.classList.remove('coincide'); });
            const abiertosUsuario = leerAbiertos();
            arbol.querySelectorAll('.collapse').forEach(function (r) { abrirRama(r, abiertosUsuario.indexOf(r.id) !== -1); });
            aviso.classList.add('d-none');
            return;
        }
        let alguno = false;
        elementosDe(arbol).forEach(function (el) { if (filtrarElemento(el, q, false)) { alguno = true; } });
        aviso.classList.toggle('d-none', alguno);
        arbol.scrollTop = 0;
    }
    function guardarFiltros() {
        const filtros = {};
        buscadores.forEach(function (b) { filtros[b.dataset.arbol] = b.value; });
        try { sessionStorage.setItem(CLAVE_FILTRO, JSON.stringify(filtros)); } catch (e) { /* sin almacenamiento */ }
    }
    buscadores.forEach(function (b) {
        b.addEventListener('input', function () { filtrarArbol(b); guardarFiltros(); });
        // Enter no debe enviar el formulario de búsqueda
        b.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); } });
    });
    // El texto del buscador se conserva al recargar la página (p. ej. tras marcar un término)
    try {
        const filtros = JSON.parse(sessionStorage.getItem(CLAVE_FILTRO) || '{}');
        buscadores.forEach(function (b) {
            if (filtros[b.dataset.arbol]) { b.value = filtros[b.dataset.arbol]; filtrarArbol(b); }
        });
    } catch (e) { /* sin almacenamiento */ }

    // ---------- Visualización de los recuadros: Asignado / General / Marcado ----------
    const contVista = document.getElementById('resultados');
    const opcionesVista = Array.from(document.querySelectorAll('.opcion-vista'));
    const AYUDA_VISTA = <?= json_encode(array_map(fn($o) => $o[2], $opcionesVista), JSON_UNESCAPED_UNICODE) ?>;
    const CLAVE_VISTA = 'busqueda-vista';
    if (opcionesVista.length) {
        let activas = ['asignado', 'marcado'];
        try {
            const g = JSON.parse(localStorage.getItem(CLAVE_VISTA) || 'null');
            if (Array.isArray(g) && g.length) { activas = g; }
        } catch (e) { /* sin almacenamiento */ }

        // Opciones activas que tienen efecto (Marcado se desactiva si no hay términos marcados)
        const efectivas = function () {
            return opcionesVista.filter(function (c) { return c.checked && !c.disabled; }).map(function (c) { return c.value; });
        };
        const aplicarVista = function () {
            const act = efectivas();
            Object.keys(AYUDA_VISTA).forEach(function (v) { contVista.classList.toggle('ver-' + v, act.indexOf(v) !== -1); });
            const visible = function (te) { return act.some(function (v) { return te.classList.contains('cat-' + v); }); };
            // Se ocultan las facetas sin términos visibles; si el recuadro queda vacío se avisa
            contVista.querySelectorAll('.recuadro-objeto').forEach(function (rec) {
                let alguna = false;
                rec.querySelectorAll('.fila-faceta').forEach(function (fila) {
                    const ver = Array.from(fila.querySelectorAll('.te')).some(visible);
                    fila.classList.toggle('d-none', !ver);
                    if (ver) { alguna = true; }
                });
                const aviso = rec.querySelector('.sin-terminos-vista');
                if (aviso) { aviso.classList.toggle('d-none', alguna); }
            });
            document.getElementById('ayudaVista').textContent = act.map(function (v) { return AYUDA_VISTA[v]; }).join(' ');
        };

        opcionesVista.forEach(function (c) {
            c.checked = activas.indexOf(c.value) !== -1;
            const n = contVista.querySelectorAll('.te.cat-' + c.value).length;
            c.parentNode.querySelector('[data-cuenta="' + c.value + '"]').textContent = c.disabled ? '' : '(' + n + ')';
            c.addEventListener('change', function () {
                if (!efectivas().length) { c.checked = true; return; } // al menos una opción visible
                const marcadas = opcionesVista.filter(function (o) { return o.checked; }).map(function (o) { return o.value; });
                try { localStorage.setItem(CLAVE_VISTA, JSON.stringify(marcadas)); } catch (e) { /* sin almacenamiento */ }
                aplicarVista();
            });
        });
        // Si solo estaba activa una opción sin efecto (p. ej. Marcado sin filtro), se muestra Asignado
        if (!efectivas().length) { document.getElementById('vista-asignado').checked = true; }
        aplicarVista();
    }

    try {
        const guardado = JSON.parse(sessionStorage.getItem(CLAVE_SCROLL) || 'null');
        if (guardado) {
            window.scrollTo(0, guardado.ventana || 0);
            arboles.forEach(function (a) { a.scrollTop = (guardado.arboles || {})[a.id] || 0; });
            zonaArboles.scrollTop = guardado.zona || 0;
            sessionStorage.removeItem(CLAVE_SCROLL);
        }
    } catch (e) { /* almacenamiento no disponible */ }
})();
</script>
