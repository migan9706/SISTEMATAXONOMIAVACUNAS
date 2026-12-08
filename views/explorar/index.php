
<?php
$ayudaOperador = [
    'OR'  => 'Objetos que tienen <strong>al menos uno</strong> de los términos marcados.',
    'AND' => 'Objetos que tienen <strong>todos</strong> los términos marcados.',
];

$marcadoIncluir = array_flip($seleccion);
$marcadoExcluir = array_flip($exclusion);

$consultaActual = http_build_query(array_filter([
    'op' => $operador,
    'q'  => $texto,
    't'  => $seleccion,
    'x'  => $exclusion,
]));

$parteIncluir = '';

if ($nombresTerminos) {
    $parteIncluir = $todasMarcadas
        ? 'Todas las etiquetas'
        : implode(" $operador ", $nombresTerminos);

    if (!$todasMarcadas && count($nombresTerminos) > 1 && $nombresExcluidos) {
        $parteIncluir = "($parteIncluir)";
    }
}

$parteExcluir = '';

if ($nombresExcluidos) {
    $parteExcluir = 'NOT (' .
        ($todasExcluidas
            ? 'Todas las etiquetas'
            : implode(' OR ', $nombresExcluidos)
        ) . ')';
}

$expresion = implode(' AND ', array_filter([
    $parteIncluir,
    $parteExcluir
]));

$pintarTerminos = function (
    array $terminos,
    string $campo,
    string $pref,
    array $marcado
) use (&$pintarTerminos): void {

    foreach ($terminos as $te):
        $idTe = (int)$te['idtermino'];
        $tieneHijos = !empty($te['hijos']);

        $titulo = $tieneHijos
            ? 'Objetos con este término o sus subtérminos'
            : 'Objetos con este término';
        ?>

        <div class="<?= $tieneHijos ? 'nodo' : '' ?>"
             <?= $tieneHijos ? 'data-nodo="termino"' : '' ?>>

            <div class="cabecera-nodo d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">

                    <?php if ($tieneHijos): ?>
                        <button
                            class="btn-toggle-arbol"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#<?= $pref ?>ter<?= $idTe ?>"
                            aria-expanded="false"
                            aria-label="Expandir o contraer término">
                            <i class="bi bi-chevron-down"></i>
                        </button>
                    <?php else: ?>
                        <span class="espacio-toggle"></span>
                    <?php endif; ?>

                    <div class="form-check mb-0">
                        <input
                            class="form-check-input check-termino"
                            type="checkbox"
                            name="<?= $campo ?>[]"
                            value="<?= $idTe ?>"
                            id="<?= $pref ?>te<?= $idTe ?>"
                            <?= isset($marcado[$idTe]) ? 'checked' : '' ?>>

                        <label
                            class="form-check-label small <?= $tieneHijos ? 'fw-semibold' : '' ?>"
                            for="<?= $pref ?>te<?= $idTe ?>">
                            <?= e($te['NOMBRE']) ?>
                        </label>
                    </div>
                </div>

                <span
                    class="badge rounded-pill text-bg-light border"
                    title="<?= $titulo ?>">
                    <?= (int)$te['totalObjetos'] ?>
                </span>
            </div>

            <?php if ($tieneHijos): ?>
                <div
                    class="collapse nivel-subtermino hijos-nodo"
                    id="<?= $pref ?>ter<?= $idTe ?>">

                    <?php
                    $pintarTerminos(
                        $te['hijos'],
                        $campo,
                        $pref,
                        $marcado
                    );
                    ?>
                </div>
            <?php endif; ?>
        </div>

    <?php endforeach;
};

$pintarArbol = function (
    string $campo,
    string $pref,
    array $marcado
) use ($arbol, $pintarTerminos): void {

    if (!$arbol): ?>
        <p class="small text-muted">
            No hay términos con objetos clasificados.
        </p>
    <?php endif;

    foreach ($arbol as $tax):
        $idTax = $pref . 'tax' . (int)$tax['idtaxonomia'];
        $abrirRaiz = $campo === 't';
        ?>

        <div class="mb-2 nodo" data-nodo="taxonomia">
            <div class="cabecera-nodo d-flex align-items-center">

                <button
                    class="btn-toggle-arbol"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#<?= $idTax ?>"
                    aria-expanded="<?= $abrirRaiz ? 'true' : 'false' ?>"
                    aria-label="Expandir o contraer taxonomía">
                    <i class="bi bi-chevron-down"></i>
                </button>

                <div class="form-check mb-0">
                    <input
                        class="form-check-input check-grupo"
                        type="checkbox"
                        id="c<?= $idTax ?>">

                    <label
                        class="form-check-label fw-semibold"
                        for="c<?= $idTax ?>">
                        <i class="bi bi-diagram-3"></i>
                        <?= e($tax['NOMBRE_TAXONOMIA']) ?>
                    </label>
                </div>
            </div>

            <div
                class="collapse nivel-faceta hijos-nodo mt-1<?= $abrirRaiz ? ' show' : '' ?>"
                id="<?= $idTax ?>">

                <?php if (!$tax['facetas']): ?>
                    <p class="small text-muted mb-1">
                        Sin facetas.
                    </p>
                <?php endif; ?>

                <?php foreach ($tax['facetas'] as $f):
                    $idFac = $pref . 'fac' . (int)$f['idfaceta'];

                    $idsFaceta = [];

                    foreach ($f['terminos'] as $termino) {
                        $idsFaceta += $termino['idsObjetos'] ?? [];
                    }

                    $totalFaceta = count($idsFaceta);
                    ?>

                    <div class="mb-2 nodo" data-nodo="faceta">
                        <div class="cabecera-nodo d-flex justify-content-between align-items-center">

                            <div class="d-flex align-items-center">

                                <button
                                    class="btn-toggle-arbol"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#<?= $idFac ?>"
                                    aria-expanded="false"
                                    aria-label="Expandir o contraer faceta">
                                    <i class="bi bi-chevron-down"></i>
                                </button>

                                <div class="form-check mb-0">
                                    <input
                                        class="form-check-input check-grupo"
                                        type="checkbox"
                                        id="c<?= $idFac ?>">

                                    <label
                                        class="form-check-label"
                                        for="c<?= $idFac ?>">
                                        <i class="bi bi-layers"></i>
                                        <?= e($f['NOMBRE_FACETA']) ?>
                                    </label>
                                </div>
                            </div>

                            <span
                                class="badge rounded-pill text-bg-light border"
                                title="Vacunas distintas clasificadas en esta faceta">
                                <?= $totalFaceta ?>
                            </span>
                        </div>

                        <div
                            class="collapse nivel-termino hijos-nodo"
                            id="<?= $idFac ?>">

                            <?php if (!$f['terminos']): ?>
                                <p class="small text-muted mb-0">
                                    Sin términos.
                                </p>
                            <?php endif; ?>

                            <?php
                            $pintarTerminos(
                                $f['terminos'],
                                $campo,
                                $pref,
                                $marcado
                            );
                            ?>
                        </div>
                    </div>

                <?php endforeach; ?>
            </div>
        </div>

    <?php endforeach;
};
?>

<style>
    .panel-filtros {
        display: flex;
        flex-direction: column;
        max-height: calc(100vh - 7.5rem);
        max-height: calc(100dvh - 7.5rem);
        overflow: hidden;
    }

    .panel-filtros .zona-arboles {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        scrollbar-gutter: stable;
    }

    .panel-filtros .card-header {
        flex-shrink: 0;
    }

    @media (max-width: 991.98px) {
        .panel-filtros {
            position: static !important;
            max-height: 68dvh;
        }
    }

    .panel-filtros .nivel-faceta {
        border-left: 2px solid var(--bs-border-color);
        margin-left: .45rem;
        padding-left: .75rem;
    }

    .panel-filtros .nivel-termino {
        margin-left: .45rem;
        padding-top: .25rem;
    }

    .panel-filtros .nivel-subtermino {
        border-left: 1px dashed var(--bs-border-color);
        margin-left: .6rem;
        padding-left: .5rem;
        padding-top: .2rem;
    }

    .panel-filtros .nodo[data-nodo="faceta"] > .hijos-nodo,
    .panel-filtros .nodo[data-nodo="termino"] > .hijos-nodo {
        margin-top: .25rem;
    }

    .panel-filtros .nivel-termino > .nodo + .nodo,
    .panel-filtros .nivel-subtermino > .nodo + .nodo {
        margin-top: .18rem;
    }

    .panel-filtros .espacio-toggle {
        display: inline-block;
        width: 1.4rem;
    }

    .panel-filtros .form-check-label {
        cursor: pointer;
    }

    .panel-filtros .seccion-excluir {
        background: rgba(var(--bs-danger-rgb), .04);
        border-top: 2px solid rgba(var(--bs-danger-rgb), .35);
    }

    .panel-filtros .seccion-excluir .check-termino:checked,
    .panel-filtros .seccion-excluir .check-grupo:checked,
    .panel-filtros .seccion-excluir .check-grupo:indeterminate {
        background-color: var(--bs-danger);
        border-color: var(--bs-danger);
    }

    .link-ver-objeto:hover {
        text-decoration: underline !important;
    }

    .panel-filtros .coincide {
        background: var(--bs-warning-bg-subtle);
        border-radius: .2rem;
        font-weight: 600;
    }

    .btn-toggle-arbol {
        border: 0;
        background: none;
        padding: 0 .25rem;
        color: var(--bs-secondary-color);
    }

    .btn-toggle-arbol[aria-expanded="false"] .bi {
        transform: rotate(-90deg);
    }

    .btn-toggle-arbol .bi {
        display: inline-block;
        transition: transform .15s;
    }

    #listaResultados {
        scroll-margin-top: 6rem;
    }

    #paginacionResultados .pagination {
        --bs-pagination-color: var(--salud-primario);
        --bs-pagination-bg: var(--salud-superficie);
        --bs-pagination-border-color: var(--salud-borde);

        --bs-pagination-hover-color: var(--salud-primario-osc);
        --bs-pagination-hover-bg: var(--salud-primario-claro);
        --bs-pagination-hover-border-color: var(--salud-borde);

        --bs-pagination-focus-color: var(--salud-primario-osc);
        --bs-pagination-focus-bg: var(--salud-primario-claro);
        --bs-pagination-focus-box-shadow: 0 0 0 .2rem rgba(var(--salud-primario-rgb), .2);

        --bs-pagination-active-color: #fff;
        --bs-pagination-active-bg: var(--salud-primario);
        --bs-pagination-active-border-color: var(--salud-primario);

        --bs-pagination-disabled-color: var(--salud-texto-suave);
        --bs-pagination-disabled-bg: var(--salud-fondo);
        --bs-pagination-disabled-border-color: var(--salud-borde);
    }
</style>

<form method="get"
      action="index.php"
      id="formBusqueda"
      autocomplete="off">

    <input type="hidden" name="c" value="explorar">
    <input type="hidden" name="vista" id="vistaTerminos" value="<?= e($vistaTerminos) ?>">

    <div class="row g-4">

        <div class="col-12 col-lg-7 col-xl-8 order-2">

            <h1 class="h3 mb-3">
                <i class="bi bi-search text-primary"></i>
                Búsqueda en la taxonomía
            </h1>

            <?php if (!$usuarioActual): ?>
                <div class="aviso-visitante">
                    <i class="bi bi-info-circle"></i>
                    <span>
                        Estás consultando como visitante.
                        Para administrar el catálogo,
                        <a href="<?= url('auth', 'login') ?>">
                            inicia sesión
                        </a>.
                    </span>
                </div>
            <?php endif; ?>

            <div class="input-group input-group-lg mb-3 shadow-sm">

                <span class="input-group-text bg-body">
                    <i class="bi bi-search"></i>
                </span>

                <input
                    type="search"
                    class="form-control"
                    name="q"
                    value="<?= e($texto) ?>"
                    placeholder="Buscar por nombre de objeto o término…"
                    aria-label="Buscar">

                <button class="btn btn-primary" type="submit">
                    Buscar
                </button>
            </div>

            <div id="resultadosBusqueda" aria-busy="false">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">

                    <span class="fs-6" id="resumenPaginacion">
                        <?= count($resultados) ?> resultados
                    </span>

                    <div class="d-flex align-items-center flex-wrap gap-2">

                        <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary"
                            data-bs-toggle="modal"
                            data-bs-target="#modalAyudaEtiquetas"
                            aria-label="Consultar el significado de las etiquetas">

                            <i class="bi bi-info-circle"></i>
                            Etiquetas
                        </button>

                        <?php if ($seleccion || $exclusion): ?>
                            <a
                                href="<?= e(url('explorar', 'index', $texto !== '' ? ['q' => $texto] : [])) ?>"
                                class="btn btn-sm btn-link js-limpiar-filtros">

                                <i class="bi bi-x-circle"></i>
                                Limpiar filtros
                            </a>
                        <?php endif; ?>

                    </div>
                </div>

                <?php if ($expresion !== '' || $texto !== ''): ?>

                    <div class="d-flex align-items-center flex-wrap gap-2 mb-3">

                        <?php if ($expresion !== ''): ?>
                            <span class="small text-muted fw-semibold">
                                Filtros activos:
                            </span>

                            <span class="badge text-bg-dark font-monospace fw-normal text-wrap text-start">
                                <?= e($expresion) ?>
                            </span>
                        <?php endif; ?>

                        <?php if ($texto !== ''): ?>
                            <span class="badge text-bg-warning fw-normal">
                                texto: «<?= e($texto) ?>»
                            </span>
                        <?php endif; ?>

                    </div>

                <?php else: ?>
                    <div class="mb-3"></div>
                <?php endif; ?>

                <?php if (!$resultados): ?>
                    <div class="card shadow-sm">
                        <div class="card-body text-center text-muted py-5">
                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                            No se encontraron objetos con esos criterios.
                        </div>
                    </div>
                <?php endif; ?>

                <div class="row g-3" id="listaResultados">

                    <?php foreach ($resultados as $o): ?>

                        <div class="col-lg-6 js-resultado">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">

                                    <h2 class="h6 card-title mb-3">
                                        <a
                                            href="<?= e(url('explorar', 'ver', [
                                                'id' => $o['idobjeto'],
                                                'volver' => $consultaActual
                                            ])) ?>"
                                            class="text-decoration-none link-ver-objeto"
                                            title="Ver descripción y todos sus términos">

                                            <i class="bi bi-syringe text-primary"></i>
                                            <?= e($o['NOMBRE_OBJETO']) ?>
                                            <i class="bi bi-chevron-right small text-muted"></i>
                                        </a>
                                    </h2>

                                    <?php if (!$o['terminos']): ?>
                                        <p class="small text-muted fst-italic mb-0">
                                            Sin clasificar.
                                        </p>
                                    <?php endif; ?>

                                    <?php foreach ($o['terminos'] as $faceta => $terminos): ?>

                                        <div class="small mb-1">

                                            <span class="text-muted">
                                                <?= e($faceta) ?>:
                                            </span>

                                            <?php foreach ($terminos as $te):

                                                $clase = isset(
                                                    $marcadoIncluir[$te['idtermino']]
                                                )
                                                    ? 'text-bg-primary'
                                                    : 'text-bg-light border';

                                                if ($te['heredado']) {
                                                    $clase .= ' fw-normal fst-italic opacity-75';
                                                }
                                                ?>

                                                <span
                                                    class="badge rounded-pill <?= $clase ?>"
                                                    title="<?= $te['heredado']
                                                        ? 'Término general: le corresponde por sus subtérminos'
                                                        : 'Término asignado' ?>">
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

                <nav
                    id="paginacionResultados"
                    class="mt-4"
                    aria-label="Páginas de resultados"
                    hidden>

                    <ul class="pagination pagination-sm justify-content-center flex-wrap gap-1 mb-0"></ul>
                </nav>

            </div>

            <span
                id="estadoResultados"
                class="visually-hidden"
                role="status"
                aria-live="polite">
            </span>

        </div>

        <aside class="col-12 col-lg-5 col-xl-4 order-1">

            <div
                class="card shadow-sm panel-filtros sticky-top"
                style="top: 1rem; z-index: 1;">

                <div class="card-header fw-semibold">
                    <i class="bi bi-funnel"></i>
                    Filtros
                </div>

                <div class="zona-arboles" id="zonaArboles">

                    <div class="card-body pb-2">

                        <div class="d-flex justify-content-between align-items-center mb-2">

                            <span class="small text-uppercase text-muted fw-semibold">
                                <i class="bi bi-plus-circle text-primary"></i>
                                1. Incluir términos
                            </span>

                            <span
                                class="badge text-bg-primary"
                                id="contadorIncluir">
                                <?= count($seleccion) ?> marcado(s)
                            </span>
                        </div>

                        <div
                            class="btn-group w-100 mb-1"
                            role="group"
                            aria-label="Combinar términos incluidos">

                            <?php foreach (['OR', 'AND'] as $op): ?>

                                <input
                                    type="radio"
                                    class="btn-check"
                                    name="op"
                                    id="op<?= $op ?>"
                                    value="<?= $op ?>"
                                    autocomplete="off"
                                    <?= $operador === $op ? 'checked' : '' ?>>

                                <label
                                    class="btn btn-sm btn-outline-primary fw-semibold"
                                    for="op<?= $op ?>">
                                    <?= $op ?>
                                </label>

                            <?php endforeach; ?>

                        </div>

                        <div class="form-text mt-1 mb-2" id="ayudaOperador">
                            <?= $ayudaOperador[$operador] ?>
                        </div>

                        <div class="input-group input-group-sm mb-2">

                            <span class="input-group-text bg-body">
                                <i class="bi bi-search"></i>
                            </span>

                            <input
                                type="search"
                                class="form-control buscador-arbol"
                                data-arbol="arbolIncluir"
                                placeholder="Buscar término en el árbol…"
                                aria-label="Buscar término en el árbol">
                        </div>

                        <p
                            class="small text-muted fst-italic mb-1 d-none sin-coincidencias"
                            data-arbol="arbolIncluir">
                            Ningún término coincide.
                        </p>

                        <div class="arbol" id="arbolIncluir">
                            <?php
                            $pintarArbol(
                                't',
                                'i',
                                $marcadoIncluir
                            );
                            ?>
                        </div>

                    </div>

                    <div class="card-body pb-2 seccion-excluir">

                        <div class="d-flex justify-content-between align-items-center mb-1">

                            <span class="small text-uppercase text-danger fw-semibold">
                                <i class="bi bi-dash-circle"></i>
                                2. Excluir (NOT)
                            </span>

                            <span
                                class="badge text-bg-danger"
                                id="contadorExcluir">
                                <?= count($exclusion) ?> marcado(s)
                            </span>
                        </div>

                        <div class="form-text mt-0 mb-2">
                            Se descartan los objetos que tengan
                            <strong>alguno</strong> de estos términos.
                        </div>

                        <div class="input-group input-group-sm mb-2">

                            <span class="input-group-text bg-body">
                                <i class="bi bi-search"></i>
                            </span>

                            <input
                                type="search"
                                class="form-control buscador-arbol"
                                data-arbol="arbolExcluir"
                                placeholder="Buscar término en el árbol…"
                                aria-label="Buscar término en el árbol">
                        </div>

                        <p
                            class="small text-muted fst-italic mb-1 d-none sin-coincidencias"
                            data-arbol="arbolExcluir">
                            Ningún término coincide.
                        </p>

                        <div class="arbol" id="arbolExcluir">
                            <?php
                            $pintarArbol(
                                'x',
                                'x',
                                $marcadoExcluir
                            );
                            ?>
                        </div>

                    </div>

                </div>

            </div>
        </aside>

    </div>
</form>

<div
    class="modal fade"
    id="modalAyudaEtiquetas"
    tabindex="-1"
    aria-labelledby="tituloAyudaEtiquetas"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">

                <h2
                    class="modal-title fs-5"
                    id="tituloAyudaEtiquetas">
                    <i class="bi bi-info-circle text-primary"></i>
                    ¿Qué significan las etiquetas?
                </h2>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Cerrar">
                </button>
            </div>

            <div class="modal-body">

                <p>
                    Las etiquetas indican cómo se relacionan las vacunas
                    con los términos de la taxonomía y cuáles has
                    seleccionado en los filtros.
                </p>

                <div class="mb-3">

                    <span class="badge rounded-pill text-bg-light border">
                        Asignado
                    </span>

                    <strong class="ms-1">Relación directa</strong>

                    <p class="small text-muted mt-2 mb-0">
                        El término está asociado directamente a la vacuna.
                        Por ejemplo, Hepatitis B para una vacuna contra
                        esa enfermedad.
                    </p>
                </div>

                <div class="mb-3">

                    <span class="badge rounded-pill text-bg-light border fw-normal fst-italic opacity-75">
                        General
                    </span>

                    <strong class="ms-1">Relación por jerarquía</strong>

                    <p class="small text-muted mt-2 mb-0">
                        Es un término superior que corresponde por medio
                        de sus subtérminos. Por ejemplo, Virales a partir
                        de Hepatitis B.
                    </p>
                </div>

                <div>

                    <span class="badge rounded-pill text-bg-primary">
                        Marcado
                    </span>

                    <strong class="ms-1">Filtro seleccionado</strong>

                    <p class="small text-muted mt-2 mb-0">
                        Indica que seleccionaste ese término en el árbol
                        de inclusión. Puede ser un término asignado
                        o general.
                    </p>
                </div>

            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn btn-primary"
                    data-bs-dismiss="modal">
                    Entendido
                </button>
            </div>

        </div>
    </div>
</div>

<script>
(function () {
    const form = document.getElementById('formBusqueda');

    const arboles = Array.from(
        document.querySelectorAll('.panel-filtros .arbol')
    );

    const CLAVE_ABIERTOS = 'busqueda-abiertos-v2';

    function leerAbiertos() {
        try {
            const valor = JSON.parse(
                sessionStorage.getItem(CLAVE_ABIERTOS)
            );

            return Array.isArray(valor) ? valor : null;
        } catch (e) {
            return null;
        }
    }

    const iniciales = Array.from(
        document.querySelectorAll(
            '#arbolIncluir > .nodo > .hijos-nodo'
        )
    ).map(function (rama) {
        return rama.id;
    });

    const abiertos = leerAbiertos() ?? iniciales;

    document.querySelectorAll(
        '.panel-filtros .collapse'
    ).forEach(function (rama) {
        abrirRama(
            rama,
            abiertos.includes(rama.id)
        );
    });

    function guardarAbiertos() {
        if (filtrando()) {
            return;
        }

        const ids = Array.from(
            document.querySelectorAll(
                '.panel-filtros .collapse.show'
            )
        ).map(function (rama) {
            return rama.id;
        });

        try {
            sessionStorage.setItem(
                CLAVE_ABIERTOS,
                JSON.stringify(ids)
            );
        } catch (e) {}
    }

    arboles.forEach(function (arbol) {
        arbol.addEventListener(
            'shown.bs.collapse',
            guardarAbiertos
        );

        arbol.addEventListener(
            'hidden.bs.collapse',
            guardarAbiertos
        );
    });

    function casillaDe(nodo) {
        return nodo.querySelector(
            ':scope > .cabecera-nodo input[type="checkbox"]'
        );
    }

    function terminosDe(nodo) {
        return nodo.querySelectorAll(
            ':scope > .hijos-nodo .check-termino'
        );
    }

    function propagar(nodo, valor) {
        terminosDe(nodo).forEach(function (casilla) {
            casilla.checked = valor;
        });
    }

    function actualizarGrupos() {
        Array.from(
            document.querySelectorAll('.nodo')
        ).reverse().forEach(function (nodo) {

            const casilla = casillaDe(nodo);
            const hijos = terminosDe(nodo);

            const marcados = Array.from(hijos).filter(
                function (hijo) {
                    return hijo.checked;
                }
            ).length;

            if (casilla.classList.contains('check-grupo')) {
                casilla.disabled = hijos.length === 0;
            }

            casilla.checked =
                hijos.length > 0 &&
                marcados === hijos.length;

            casilla.indeterminate =
                marcados > 0 &&
                marcados < hijos.length;
        });
    }

    const resultados = document.getElementById(
        'resultadosBusqueda'
    );

    const estadoResultados = document.getElementById(
        'estadoResultados'
    );

    let peticionActual = null;
    let numeroPeticion = 0;

    const TAMANO_PAGINA = 10;
    let paginaActual = 1;

    function mostrarPagina(pagina = 1, desplazar = false) {
        const tarjetas = Array.from(
            resultados.querySelectorAll('.js-resultado')
        );

        const total = tarjetas.length;

        const paginas = Math.max(
            1,
            Math.ceil(total / TAMANO_PAGINA)
        );

        paginaActual = Math.min(
            paginas,
            Math.max(1, pagina)
        );

        const inicio = (paginaActual - 1) * TAMANO_PAGINA;
        const fin = Math.min(inicio + TAMANO_PAGINA, total);

        tarjetas.forEach(function (tarjeta, indice) {
            tarjeta.classList.toggle(
                'd-none',
                indice < inicio || indice >= fin
            );
        });

        const resumen = resultados.querySelector(
            '#resumenPaginacion'
        );

        if (resumen) {
            resumen.textContent = total === 0
                ? '0 resultados encontrados'
                : 'Mostrando ' +
                    (inicio + 1) +
                    '–' +
                    fin +
                    ' de ' +
                    total +
                    ' resultados';
        }

        const navegacion = resultados.querySelector(
            '#paginacionResultados'
        );

        if (navegacion) {
            navegacion.hidden = paginas <= 1;

            const lista = navegacion.querySelector('ul');

            lista.replaceChildren();

            if (paginas > 1) {

                function boton(
                    texto,
                    destino,
                    activo = false,
                    deshabilitado = false,
                    etiqueta = ''
                ) {
                    const elemento = document.createElement('li');

                    elemento.className =
                        'page-item' +
                        (activo ? ' active' : '') +
                        (deshabilitado ? ' disabled' : '');

                    const control = document.createElement('button');

                    control.type = 'button';
                    control.className = 'page-link';
                    control.textContent = texto;
                    control.dataset.pagina = String(destino);
                    control.disabled = deshabilitado;

                    if (etiqueta) {
                        control.setAttribute(
                            'aria-label',
                            etiqueta
                        );
                    }

                    if (activo) {
                        control.setAttribute(
                            'aria-current',
                            'page'
                        );
                    }

                    elemento.appendChild(control);
                    lista.appendChild(elemento);
                }

                function puntos() {
                    const elemento = document.createElement('li');

                    elemento.className = 'page-item disabled';

                    const texto = document.createElement('span');

                    texto.className = 'page-link';
                    texto.textContent = '…';

                    elemento.appendChild(texto);
                    lista.appendChild(elemento);
                }

                boton(
                    '‹',
                    paginaActual - 1,
                    false,
                    paginaActual === 1,
                    'Página anterior'
                );

                let anterior = 0;

                for (let i = 1; i <= paginas; i++) {

                    if (
                        paginas > 7 &&
                        i !== 1 &&
                        i !== paginas &&
                        Math.abs(i - paginaActual) > 1
                    ) {
                        continue;
                    }

                    if (i - anterior > 1) {
                        puntos();
                    }

                    boton(
                        String(i),
                        i,
                        i === paginaActual,
                        false,
                        'Página ' + i
                    );

                    anterior = i;
                }

                boton(
                    '›',
                    paginaActual + 1,
                    false,
                    paginaActual === paginas,
                    'Página siguiente'
                );
            }
        }

        if (desplazar) {
            const lista = resultados.querySelector(
                '#listaResultados'
            );

            if (lista) {
                lista.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }
    }

    resultados.addEventListener(
        'click',
        function (evento) {

            const control = evento.target.closest(
                'button[data-pagina]'
            );

            if (!control) {
                return;
            }

            mostrarPagina(
                Number(control.dataset.pagina),
                true
            );
        }
    );

    function actualizarIndicadores() {
        document.getElementById(
            'contadorIncluir'
        ).textContent =
            form.querySelectorAll(
                'input[name="t[]"]:checked'
            ).length + ' marcado(s)';

        document.getElementById(
            'contadorExcluir'
        ).textContent =
            form.querySelectorAll(
                'input[name="x[]"]:checked'
            ).length + ' marcado(s)';

        document.getElementById(
            'ayudaOperador'
        ).innerHTML =
            form.querySelector(
                'input[name="op"]:checked'
            ).value === 'AND'
                ? 'Objetos que tienen <strong>todos</strong> los términos marcados.'
                : 'Objetos que tienen <strong>al menos uno</strong> de los términos marcados.';
    }

    function direccionActual() {
        const url = new URL(
            form.action,
            location.href
        );

        url.search = new URLSearchParams(
            new FormData(form)
        ).toString();

        return url;
    }

    async function actualizarResultados(
        url,
        agregarHistorial = true
    ) {
        const numero = ++numeroPeticion;

        if (peticionActual) {
            peticionActual.abort();
        }

        peticionActual = new AbortController();

        resultados.setAttribute(
            'aria-busy',
            'true'
        );

        estadoResultados.textContent =
            'Actualizando resultados';

        try {
            const respuesta = await fetch(url.href, {
                signal: peticionActual.signal,
                credentials: 'same-origin'
            });

            if (!respuesta.ok) {
                throw new Error(
                    'HTTP ' + respuesta.status
                );
            }

            const documento = new DOMParser()
                .parseFromString(
                    await respuesta.text(),
                    'text/html'
                );

            const contenido = documento.getElementById(
                'resultadosBusqueda'
            );

            if (!contenido) {
                throw new Error(
                    'Respuesta incompleta'
                );
            }

            if (numero !== numeroPeticion) {
                return;
            }

            resultados.innerHTML = contenido.innerHTML;

            mostrarPagina(1);

            if (
                agregarHistorial &&
                url.href !== location.href
            ) {
                history.pushState(
                    null,
                    '',
                    url.href
                );
            }

            estadoResultados.textContent =
                'Resultados actualizados';

        } catch (error) {

            if (
                error.name === 'AbortError' ||
                numero !== numeroPeticion
            ) {
                return;
            }

            location.assign(url.href);

        } finally {

            if (numero === numeroPeticion) {
                peticionActual = null;

                resultados.setAttribute(
                    'aria-busy',
                    'false'
                );
            }
        }
    }

    function enviar() {
        actualizarIndicadores();
        actualizarResultados(direccionActual());
    }

    document.querySelectorAll('.nodo').forEach(
        function (nodo) {

            const casilla = casillaDe(nodo);

            casilla.addEventListener(
                'change',
                function () {

                    propagar(
                        nodo,
                        casilla.checked
                    );

                    actualizarGrupos();
                    enviar();
                }
            );
        }
    );

    document.querySelectorAll(
        '.check-termino, input[name="op"]'
    ).forEach(function (elemento) {

        const nodo = elemento.closest('.nodo');

        if (
            elemento.closest('.cabecera-nodo') &&
            nodo &&
            casillaDe(nodo) === elemento
        ) {
            return;
        }

        elemento.addEventListener(
            'change',
            function () {
                actualizarGrupos();
                enviar();
            }
        );
    });

    document.querySelectorAll(
        '.nodo[data-nodo="termino"]'
    ).forEach(function (nodo) {

        if (casillaDe(nodo).checked) {
            propagar(nodo, true);
        }
    });

    actualizarGrupos();
    document.querySelectorAll('.check-termino:checked').forEach(function (c) {
        for (let rama = c.closest('.collapse'); rama; rama = rama.parentElement.closest('.collapse')) {
            abrirRama(rama, true);
        }
    });

    const CLAVE_FILTRO = 'busqueda-filtro';

    const buscadores = Array.from(
        document.querySelectorAll(
            '.buscador-arbol'
        )
    );

    function filtrando() {
        return buscadores.some(function (buscador) {
            return buscador.value.trim() !== '';
        });
    }

    function normalizar(texto) {
        return texto
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function elementosDe(contenedor) {
        return Array.from(
            contenedor.children
        ).filter(function (elemento) {
            return elemento.querySelector(
                ':scope > .cabecera-nodo'
            );
        });
    }

    function abrirRama(rama, abrir) {
        rama.classList.toggle(
            'show',
            abrir
        );

        document.querySelectorAll(
            '[data-bs-target="#' + rama.id + '"]'
        ).forEach(function (boton) {

            boton.setAttribute(
                'aria-expanded',
                abrir ? 'true' : 'false'
            );
        });
    }

    function filtrarElemento(
        elemento,
        q,
        ancestroCoincide
    ) {
        const etiqueta = elemento.querySelector(
            ':scope > .cabecera-nodo label'
        );

        const propio = normalizar(
            etiqueta.textContent
        ).includes(q);

        const rama = elemento.querySelector(
            ':scope > .hijos-nodo'
        );

        let dentro = false;

        if (rama) {

            elementosDe(rama).forEach(
                function (hijo) {

                    if (
                        filtrarElemento(
                            hijo,
                            q,
                            ancestroCoincide || propio
                        )
                    ) {
                        dentro = true;
                    }
                }
            );

            abrirRama(rama, dentro);
        }

        elemento.classList.toggle(
            'd-none',
            !(
                ancestroCoincide ||
                propio ||
                dentro
            )
        );

        etiqueta.classList.toggle(
            'coincide',
            propio
        );

        return propio || dentro;
    }

    function filtrarArbol(buscador) {
        const arbol = document.getElementById(
            buscador.dataset.arbol
        );

        const aviso = document.querySelector(
            '.sin-coincidencias[data-arbol="' +
            arbol.id +
            '"]'
        );

        const q = normalizar(
            buscador.value
        );

        if (q === '') {

            arbol.querySelectorAll(
                '.d-none'
            ).forEach(function (elemento) {
                elemento.classList.remove(
                    'd-none'
                );
            });

            arbol.querySelectorAll(
                '.coincide'
            ).forEach(function (elemento) {
                elemento.classList.remove(
                    'coincide'
                );
            });

            const abiertosUsuario =
                leerAbiertos() ?? iniciales;

            arbol.querySelectorAll(
                '.collapse'
            ).forEach(function (rama) {
                abrirRama(
                    rama,
                    abiertosUsuario.includes(rama.id)
                );
            });

            aviso.classList.add('d-none');
            return;
        }

        let alguno = false;

        elementosDe(arbol).forEach(
            function (elemento) {
                if (
                    filtrarElemento(
                        elemento,
                        q,
                        false
                    )
                ) {
                    alguno = true;
                }
            }
        );

        aviso.classList.toggle(
            'd-none',
            alguno
        );

        arbol.scrollTop = 0;
    }

    function guardarFiltros() {
        const filtros = {};

        buscadores.forEach(
            function (buscador) {
                filtros[buscador.dataset.arbol] =
                    buscador.value;
            }
        );

        try {
            sessionStorage.setItem(
                CLAVE_FILTRO,
                JSON.stringify(filtros)
            );
        } catch (e) {}
    }

    buscadores.forEach(
        function (buscador) {

            buscador.addEventListener(
                'input',
                function () {
                    filtrarArbol(buscador);
                    guardarFiltros();
                }
            );

            buscador.addEventListener(
                'keydown',
                function (evento) {
                    if (evento.key === 'Enter') {
                        evento.preventDefault();
                    }
                }
            );
        }
    );

    // ---------- Visualización de los recuadros: Asignado / General / Marcado ----------
    const contVista = document.getElementById('resultados');
    const opcionesVista = Array.from(document.querySelectorAll('.opcion-vista'));
    const AYUDA_VISTA = <?= json_encode(array_map(fn($o) => $o[2], $opcionesVista ?? []), JSON_UNESCAPED_UNICODE) ?>;
    const CLAVE_VISTA = 'busqueda-vista';
    if (opcionesVista.length) {
        const campoVista = document.getElementById('vistaTerminos');
        const modos = { asignados: 'asignado', generales: 'general', marcados: 'marcado', especificos: 'especifico' };
        let activas = Object.keys(AYUDA_VISTA);
        try {
            const g = JSON.parse(localStorage.getItem(CLAVE_VISTA) || 'null');
            if (Array.isArray(g) && g.length) { activas = g; }
        } catch (e) { /* sin almacenamiento */ }
        const modoURL = new URLSearchParams(window.location.search).get('vista');
        if (modoURL === 'todos') activas = Object.keys(AYUDA_VISTA);
        else if (Object.hasOwn(modos, modoURL)) activas = [modos[modoURL]];

        // Opciones activas que tienen efecto (Marcado se desactiva si no hay términos marcados)
        const efectivas = function () {
            return opcionesVista.filter(function (c) { return c.checked && !c.disabled; }).map(function (c) { return c.value; });
        };
        const aplicarVista = function () {
            const act = efectivas();
            try { localStorage.setItem(CLAVE_VISTA, JSON.stringify(opcionesVista.filter(c => c.checked).map(c => c.value))); } catch (e) {}
            const modo = Object.keys(modos).find(k => act.length === 1 && modos[k] === act[0]);
            const todas = opcionesVista.filter(c => !c.disabled).every(c => c.checked);
            campoVista.value = modo || (todas ? 'todos' : '');
            campoVista.disabled = !campoVista.value;
            const destino = new URL(window.location.href);
            if (campoVista.value) destino.searchParams.set('vista', campoVista.value);
            else destino.searchParams.delete('vista');
            history.replaceState(null, '', destino.href);
            document.querySelectorAll('a.link-ver-objeto, a[data-link-informacion]').forEach(a => {
                const u = new URL(a.href);
                const volver = u.searchParams.get('volver');
                const params = volver !== null ? new URLSearchParams(volver) : u.searchParams;
                if (campoVista.value) params.set('vista', campoVista.value);
                else params.delete('vista');
                if (volver !== null) u.searchParams.set('volver', params.toString());
                a.href = u.href;
            });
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
        const filtros = JSON.parse(
            sessionStorage.getItem(
                CLAVE_FILTRO
            ) || '{}'
        );

        buscadores.forEach(
            function (buscador) {
                if (
                    filtros[buscador.dataset.arbol]
                ) {
                    buscador.value =
                        filtros[buscador.dataset.arbol];

                    filtrarArbol(buscador);
                }
            }
        );
    } catch (e) {}

    form.addEventListener(
        'submit',
        function (evento) {
            evento.preventDefault();
            enviar();
        }
    );

    form.addEventListener(
        'click',
        function (evento) {

            const enlace = evento.target.closest(
                '.js-limpiar-filtros'
            );

            if (!enlace) {
                return;
            }

            evento.preventDefault();

            form.querySelectorAll(
                '.check-termino'
            ).forEach(function (casilla) {
                casilla.checked = false;
            });

            form.querySelector(
                '#opOR'
            ).checked = true;

            actualizarGrupos();
            enviar();
        }
    );

    window.addEventListener(
        'popstate',
        function () {

            const parametros = new URL(
                location.href
            ).searchParams;

            const incluidos = new Set(
                parametros.getAll('t[]')
            );

            const excluidos = new Set(
                parametros.getAll('x[]')
            );

            form.querySelectorAll(
                '.check-termino'
            ).forEach(function (casilla) {

                const conjunto =
                    casilla.name === 't[]'
                        ? incluidos
                        : excluidos;

                casilla.checked = conjunto.has(
                    casilla.value
                );
            });

            document.querySelectorAll(
                '.nodo[data-nodo="termino"]'
            ).forEach(function (nodo) {

                if (casillaDe(nodo).checked) {
                    propagar(
                        nodo,
                        true
                    );
                }
            });

            const operador =
                parametros.get('op') === 'AND'
                    ? 'AND'
                    : 'OR';

            form.querySelector(
                '#op' + operador
            ).checked = true;

            form.querySelector(
                'input[name="q"]'
            ).value = parametros.get('q') || '';

            actualizarGrupos();
            actualizarIndicadores();

            actualizarResultados(
                new URL(location.href),
                false
            );
        }
    );

    mostrarPagina(1);
})();
</script>
