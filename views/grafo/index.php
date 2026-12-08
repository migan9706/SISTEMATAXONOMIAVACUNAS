<?php
/**
 * Grafo de la taxonomía al estilo OntoGraf (Protégé):
 *   Taxonomía → Faceta → Término principal → Subtérminos …  (el grafo llega hasta los términos)
 * Los datos se piden en JSON a grafo/datos y se vuelven a consultar periódicamente,
 * de modo que el grafo refleja las modificaciones hechas en la base de datos.
 */
?>
<style>
    .grafo-lienzo-marco { position: relative; background: #fff; border-radius: var(--salud-radio); }
    #grafo { width: 100%; height: 72vh; min-height: 480px; }
    .grafo-lienzo-marco:fullscreen { border-radius: 0; }
    .grafo-lienzo-marco:fullscreen #grafo { height: 100vh; }
    .grafo-estado { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; pointer-events: none; }
    .grafo-zoom { position: absolute; right: .75rem; bottom: .75rem; display: flex; flex-direction: column; gap: .25rem; }
    .grafo-zoom .btn { width: 2.1rem; padding: .2rem 0; background: #fff; }
    .grafo-ayuda { position: absolute; left: .75rem; bottom: .6rem; font-size: .75rem; color: var(--bs-secondary-color); background: rgba(255, 255, 255, .85); padding: .15rem .45rem; border-radius: .4rem; }
    .panel-grafo { max-height: calc(72vh + 2.6rem); min-height: 480px; display: flex; flex-direction: column; }
    .panel-grafo .nav-link { padding: .4rem .65rem; font-size: .875rem; }
    .panel-grafo .tab-content { flex: 1 1 auto; overflow-y: auto; min-height: 0; }
    .muestra { display: inline-block; width: 1.4rem; height: .9rem; border-radius: .25rem; border: 1.5px solid; vertical-align: middle; margin-right: .4rem; }
    .muestra-linea { display: inline-block; width: 1.6rem; border-top: 2px solid; vertical-align: middle; margin-right: .4rem; }
    .lista-problemas .list-group-item { cursor: pointer; font-size: .85rem; }
    .lista-problemas .list-group-item:hover { background: var(--salud-primario-claro); }
    .detalle-lista { max-height: 12rem; overflow-y: auto; }
    .detalle-lista a { cursor: pointer; }
    .punto-vivo { display: inline-block; width: .55rem; height: .55rem; border-radius: 50%; background: var(--salud-exito); margin-right: .25rem; }
    .punto-vivo.pausado { background: var(--bs-secondary-color); }
</style>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0 me-auto"><i class="bi bi-share text-primary"></i> Grafo de la taxonomía</h1>
    <span class="small text-muted" id="grafoHora" title="Hora de la última consulta a la base de datos"></span>
    <div id="grafoResumen" class="d-flex flex-wrap gap-1"></div>
</div>

<!-- Barra de herramientas -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
        <select class="form-select form-select-sm w-auto" id="grafoTaxonomia" aria-label="Taxonomía a mostrar">
            <option value="">Todas las taxonomías</option>
        </select>

        <div class="input-group input-group-sm" style="max-width: 18rem;">
            <span class="input-group-text bg-body"><i class="bi bi-search"></i></span>
            <input type="search" class="form-control" id="grafoBuscar" list="grafoNombres"
                   placeholder="Buscar nodo…" aria-label="Buscar nodo en el grafo" autocomplete="off">
            <datalist id="grafoNombres"></datalist>
        </div>

        <div class="btn-group btn-group-sm" role="group" aria-label="Orientación">
            <input type="radio" class="btn-check" name="grafoDir" id="dirTB" value="TB" autocomplete="off">
            <label class="btn btn-outline-primary" for="dirTB" title="Jerarquía de arriba hacia abajo"><i class="bi bi-arrow-down"></i> Vertical</label>
            <input type="radio" class="btn-check" name="grafoDir" id="dirLR" value="LR" autocomplete="off">
            <label class="btn btn-outline-primary" for="dirLR" title="Jerarquía de izquierda a derecha"><i class="bi bi-arrow-right"></i> Horizontal</label>
        </div>

        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="grafoRotulos">
            <label class="form-check-label small" for="grafoRotulos">Nombres de relaciones</label>
        </div>

        <div class="btn-group btn-group-sm ms-auto" role="group" aria-label="Acciones">
            <button type="button" class="btn btn-outline-secondary" id="btnExpandir" title="Expandir todos los términos"><i class="bi bi-arrows-angle-expand"></i></button>
            <button type="button" class="btn btn-outline-secondary" id="btnContraer" title="Contraer hasta los términos principales"><i class="bi bi-arrows-angle-contract"></i></button>
            <button type="button" class="btn btn-outline-secondary" id="btnReordenar" title="Volver a ordenar el grafo"><i class="bi bi-diagram-3"></i></button>
            <button type="button" class="btn btn-outline-secondary" id="btnPng" title="Descargar imagen PNG"><i class="bi bi-image"></i></button>
            <button type="button" class="btn btn-outline-secondary" id="btnPantalla" title="Pantalla completa"><i class="bi bi-fullscreen"></i></button>
        </div>
        <div class="btn-group btn-group-sm" role="group" aria-label="Actualización">
            <button type="button" class="btn btn-outline-primary" id="btnActualizar" title="Consultar la base de datos ahora">
                <i class="bi bi-arrow-clockwise"></i> Actualizar
            </button>
            <input type="checkbox" class="btn-check" id="grafoAuto" autocomplete="off">
            <label class="btn btn-outline-primary" for="grafoAuto" title="Consultar automáticamente la base de datos cada 15 segundos">
                <span class="punto-vivo" id="puntoVivo"></span>Auto
            </label>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Lienzo -->
    <div class="col-lg-8 col-xl-9">
        <div class="card shadow-sm grafo-lienzo-marco" id="grafoMarco">
            <div id="grafo" role="img" aria-label="Grafo de taxonomías, facetas y términos"></div>
            <div class="grafo-estado" id="grafoEstado">
                <div class="text-center text-muted"><div class="spinner-border text-primary mb-2"></div><div>Cargando grafo…</div></div>
            </div>
            <div class="grafo-ayuda">Clic: detalle · Doble clic: contraer/expandir · Rueda: zoom · Arrastrar: mover</div>
            <div class="grafo-zoom">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnZoomMas" title="Acercar"><i class="bi bi-plus-lg"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnZoomMenos" title="Alejar"><i class="bi bi-dash-lg"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnAjustar" title="Ajustar a la vista"><i class="bi bi-aspect-ratio"></i></button>
            </div>
        </div>
    </div>

    <!-- Panel lateral -->
    <div class="col-lg-4 col-xl-3">
        <div class="card shadow-sm panel-grafo">
            <div class="card-header pb-0">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabDetalle" type="button" role="tab" id="tabBtnDetalle">Detalle</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabVerificacion" type="button" role="tab">
                            Verificación <span id="badgeProblemas"></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLeyenda" type="button" role="tab">Leyenda</button>
                    </li>
                </ul>
            </div>
            <div class="tab-content">
                <div class="tab-pane fade show active p-3" id="tabDetalle" role="tabpanel">
                    <p class="text-muted small mb-0" id="detalleVacio">
                        <i class="bi bi-hand-index"></i> Haz clic en un nodo para ver su información, su ruta en la jerarquía y sus relaciones.
                    </p>
                    <div id="detalle"></div>
                </div>

                <div class="tab-pane fade p-0" id="tabVerificacion" role="tabpanel">
                    <div class="p-3 pb-2 small text-muted">
                        Se revisan los flujos de la jerarquía (padres inexistentes, padres de otra faceta, ciclos)
                        y los nodos sin conexiones. Las conexiones inválidas se
                        <strong>corrigen en el grafo</strong> (el término se cuelga de su faceta) y se marcan en rojo;
                        haz clic en un aviso para ubicar el nodo.
                    </div>
                    <div id="verificacion"></div>
                </div>

                <div class="tab-pane fade p-3 small" id="tabLeyenda" role="tabpanel">
                    <div class="fw-semibold mb-1">Nodos</div>
                    <div class="mb-1"><span class="muestra" style="background:#076b66;border-color:#044e4a"></span>Taxonomía (clase raíz)</div>
                    <div class="mb-1"><span class="muestra" style="background:#1f6fb2;border-color:#164f80"></span>Faceta</div>
                    <div class="mb-1"><span class="muestra" style="background:#ffe7a3;border-color:#c99400"></span>Término principal</div>
                    <div class="mb-1"><span class="muestra" style="background:#fff6dc;border-color:#d9b44a"></span>Subtérmino</div>
                    <div class="mb-1"><span class="muestra" style="background:#fff6dc;border-color:#d9b44a;border-style:double;border-width:4px"></span>Término contraído (+N ocultos)</div>
                    <div class="mb-3"><span class="muestra" style="background:#fff;border-color:#d64550;border-width:3px"></span>Nodo con error de jerarquía</div>

                    <div class="fw-semibold mb-1">Relaciones</div>
                    <div class="mb-1"><span class="muestra-linea" style="border-color:#076b66"></span>tiene faceta</div>
                    <div class="mb-3"><span class="muestra-linea" style="border-color:#1f6fb2"></span>tiene subclase (término / subtérmino)</div>

                    <p class="text-muted mb-0">
                        La disposición sigue la de OntoGraf en Protégé: cada nivel de la jerarquía ocupa una fila
                        (o columna, en horizontal), hasta el término más específico.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="grafoAvisos"></div>

<script src="https://cdn.jsdelivr.net/npm/cytoscape@3.30.2/dist/cytoscape.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dagre@0.8.5/dist/dagre.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/cytoscape-dagre@2.5.0/cytoscape-dagre.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const URL_DATOS = <?= json_encode(url('grafo', 'datos')) ?>;
    const ES_ADMIN = <?= $esAdmin ? 'true' : 'false' ?>;
    const INTERVALO = 15000;               // consulta automática a la base de datos (ms)
    const MAX_NODOS_INICIAL = 60;          // con más nodos, el grafo empieza contraído hasta las facetas
    const CLAVE = 'grafo-estado';
    const FUENTE = '"Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif';

    const TIPOS = { taxonomia: 'Taxonomía', faceta: 'Faceta', termino: 'Término' };
    const COLORES = { taxonomia: '#076b66', faceta: '#1f6fb2', termino: '#c99400' };
    const ROTULOS = { faceta: 'tiene faceta', subclase: 'tiene subclase' };
    const EDITAR = { taxonomia: ['taxonomia', 'idtaxonomia'], faceta: ['faceta', 'idfaceta'], termino: ['termino', 'idtermino'] };

    const $ = (id) => document.getElementById(id);
    const estadoEl = $('grafoEstado');

    if (typeof cytoscape === 'undefined' || typeof dagre === 'undefined') {
        estadoEl.innerHTML = '<div class="alert alert-danger m-3">No se pudieron cargar las librerías del grafo. Revisa la conexión a Internet.</div>';
        return;
    }

    // ---------- Estado (se conserva al recargar la página) ----------
    const estado = { tax: '', dir: 'LR', rotulos: false, auto: true, contraidos: null };
    try { Object.assign(estado, JSON.parse(sessionStorage.getItem(CLAVE) || '{}')); } catch (e) { /* sin almacenamiento */ }
    if (estado.dir !== 'TB' && estado.dir !== 'LR') { estado.dir = 'LR'; }
    let contraidos = new Set(estado.contraidos || []);
    function guardar() {
        estado.contraidos = Array.from(contraidos);
        try { sessionStorage.setItem(CLAVE, JSON.stringify(estado)); } catch (e) { /* sin almacenamiento */ }
    }

    let datos = null, cy = null, seleccionado = null;
    let porId = {}, hijos = {}, problemasDe = {};

    // ---------- Utilidades ----------
    function esc(t) {
        return String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    function normalizar(t) {
        return String(t).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    }
    const lienzoTexto = document.createElement('canvas').getContext('2d');
    function anchoTexto(texto, fuente) {
        lienzoTexto.font = fuente;
        return lienzoTexto.measureText(texto).width;
    }
    function aviso(mensaje, tipo) {
        const el = document.createElement('div');
        el.className = 'toast align-items-center border-0 text-bg-' + (tipo || 'primary');
        el.setAttribute('role', 'status');
        el.innerHTML = '<div class="d-flex"><div class="toast-body">' + esc(mensaje) + '</div>'
            + '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button></div>';
        $('grafoAvisos').appendChild(el);
        el.addEventListener('hidden.bs.toast', () => el.remove());
        new bootstrap.Toast(el, { delay: 4000 }).show();
    }
    function urlEditar(n) {
        const [ruta, pk] = EDITAR[n.tipo];
        return 'index.php?c=' + ruta + '&a=editar&' + pk + '=' + encodeURIComponent(n.idreal);
    }
    function urlBusqueda(n) {
        return 'index.php?c=explorar&t%5B%5D=' + encodeURIComponent(n.idreal);
    }
    function ancestros(id) {
        const lista = [];
        for (let p = porId[id] && porId[id].padre; p && porId[p] && lista.indexOf(p) === -1; p = porId[p].padre) {
            lista.push(p);
        }
        return lista;
    }
    function contarDescendientes(id) {
        let total = 0;
        (hijos[id] || []).forEach((h) => { total += 1 + contarDescendientes(h); });
        return total;
    }

    // ---------- Índices a partir del JSON ----------
    function indexar(d) {
        porId = {}; hijos = {}; problemasDe = {};
        d.nodos.forEach((n) => { porId[n.id] = n; });
        d.nodos.forEach((n) => {
            if (n.padre && porId[n.padre]) { (hijos[n.padre] = hijos[n.padre] || []).push(n.id); }
        });
        d.problemas.forEach((p) => {
            if (p.nodo) { (problemasDe[p.nodo] = problemasDe[p.nodo] || []).push(p); }
        });
        // Se olvidan los nodos contraídos que ya no existen
        contraidos = new Set(Array.from(contraidos).filter((id) => hijos[id]));
    }

    function elementos(d) {
        const els = [];
        d.nodos.forEach((n) => {
            const clases = [n.tipo];
            if (n.tipo === 'termino') { clases.push(n.nivel === 2 ? 'principal' : 'subtermino'); }
            if ((problemasDe[n.id] || []).some((p) => p.nivel === 'error')) { clases.push('con-error'); }
            els.push({ group: 'nodes', data: { id: n.id, tipo: n.tipo, etiqueta: n.nombre }, classes: clases.join(' ') });
        });
        d.aristas.forEach((a) => {
            els.push({
                group: 'edges',
                data: { id: a.id, source: a.source, target: a.target, tipo: a.tipo, rotulo: ROTULOS[a.tipo] },
                classes: a.tipo + ' jerarquia',
            });
        });
        return els;
    }

    // ---------- Estilo (inspirado en OntoGraf de Protégé) ----------
    const estilo = [
        { selector: 'node', style: {
            'label': 'data(etiqueta)', 'font-family': FUENTE, 'font-size': 12, 'color': '#1d3b3a',
            'text-valign': 'center', 'text-halign': 'center', 'shape': 'round-rectangle',
            'height': 28, 'width': (n) => anchoTexto(n.data('etiqueta'), '12px ' + FUENTE) + 22,
            'border-width': 1.5, 'background-color': '#fff', 'border-color': '#999',
        } },
        { selector: 'node.taxonomia', style: {
            'background-color': '#076b66', 'border-color': '#044e4a', 'color': '#fff', 'font-weight': 'bold', 'font-size': 14,
            'height': 38, 'width': (n) => anchoTexto(n.data('etiqueta'), 'bold 14px ' + FUENTE) + 34,
        } },
        { selector: 'node.faceta', style: {
            'background-color': '#1f6fb2', 'border-color': '#164f80', 'color': '#fff', 'font-weight': 600, 'font-size': 13,
            'height': 32, 'shape': 'cut-rectangle', 'width': (n) => anchoTexto(n.data('etiqueta'), '600 13px ' + FUENTE) + 30,
        } },
        { selector: 'node.principal', style: { 'background-color': '#ffe7a3', 'border-color': '#c99400', 'font-weight': 600,
            'width': (n) => anchoTexto(n.data('etiqueta'), '600 12px ' + FUENTE) + 24 } },
        { selector: 'node.subtermino', style: { 'background-color': '#fff6dc', 'border-color': '#d9b44a' } },
        { selector: 'node.contraido', style: { 'border-style': 'double', 'border-width': 5 } },
        { selector: 'node.con-error', style: { 'border-color': '#d64550', 'border-width': 3 } },
        { selector: 'node:selected', style: { 'overlay-color': '#0b8a83', 'overlay-opacity': 0.22, 'overlay-padding': 7 } },

        { selector: 'edge', style: {
            'width': 1.6, 'curve-style': 'bezier', 'target-arrow-shape': 'triangle', 'arrow-scale': 0.9,
            'line-color': '#999', 'target-arrow-color': '#999',
        } },
        { selector: 'edge.jerarquia', style: {
            'curve-style': 'taxi', 'taxi-direction': () => (estado.dir === 'TB' ? 'downward' : 'rightward'), 'taxi-turn': 22,
        } },
        { selector: 'edge.faceta', style: { 'line-color': '#076b66', 'target-arrow-color': '#076b66', 'width': 2.2 } },
        { selector: 'edge.subclase', style: { 'line-color': '#1f6fb2', 'target-arrow-color': '#1f6fb2' } },
        { selector: 'edge.con-rotulo', style: {
            'label': 'data(rotulo)', 'font-size': 9, 'color': '#5d7a78', 'text-rotation': 'autorotate',
            'text-background-color': '#fff', 'text-background-opacity': 0.85, 'text-background-padding': 1,
        } },

        // Nodos fuera de la selección: en gris, pero con el texto legible (no se baja la opacidad del texto)
        { selector: 'node.atenuado', style: {
            'background-color': '#eef2f2', 'border-color': '#c3cfce', 'color': '#5d6b6a',
        } },
        { selector: 'edge.atenuado', style: { 'opacity': 0.25 } },
        { selector: 'edge.resaltado', style: { 'width': 3, 'z-index': 10 } },
        { selector: '.oculto', style: { 'display': 'none' } },
    ];

    // ---------- Visibilidad: filtro de taxonomía y nodos contraídos ----------
    function aplicarVisibilidad() {
        const visibles = new Set();
        const pila = datos.nodos
            .filter((n) => !n.padre || !porId[n.padre])
            .filter((n) => !estado.tax || n.taxonomia === estado.tax)
            .map((n) => n.id);
        while (pila.length) {
            const id = pila.pop();
            if (visibles.has(id)) { continue; }
            visibles.add(id);
            if (!contraidos.has(id)) { (hijos[id] || []).forEach((h) => pila.push(h)); }
        }
        cy.batch(() => {
            cy.nodes().forEach((nodo) => {
                const id = nodo.id();
                const n = porId[id];
                const contraido = contraidos.has(id);
                nodo.toggleClass('oculto', !visibles.has(id));
                nodo.toggleClass('contraido', contraido);
                nodo.data('etiqueta', contraido ? n.nombre + '  (+' + contarDescendientes(id) + ')' : n.nombre);
            });
            cy.edges().toggleClass('con-rotulo', estado.rotulos);
        });
    }

    function distribuir(animar) {
        const nodos = cy.nodes().not('.oculto');
        if (!nodos.length) { return; }
        // Cada nivel jerárquico ocupa su propia fila/columna: toda arista de jerarquía mide exactamente un nivel
        const disposicion = nodos.union(nodos.edgesWith(nodos)).layout({
            name: 'dagre',
            rankDir: estado.dir,
            nodeSep: estado.dir === 'TB' ? 16 : 10,
            rankSep: estado.dir === 'TB' ? 70 : 120,
            edgeSep: 6,
            ranker: 'network-simplex',
            minLen: () => 1,
            fit: true,
            padding: 30,
            animate: !!animar,
            animationDuration: 350,
        });
        // Con pocos nodos el ajuste a la vista los agranda demasiado
        disposicion.one('layoutstop', () => {
            if (cy.zoom() > 1.15) { cy.zoom(1.15); cy.center(nodos); }
        });
        disposicion.run();
    }

    // ---------- Resaltado y detalle ----------
    function resaltar(nodo) {
        cy.batch(() => {
            cy.elements().removeClass('atenuado resaltado');
            if (!nodo) { return; }
            const vecindario = nodo.closedNeighborhood();
            // También la ruta completa hasta la raíz
            const ruta = cy.collection();
            ancestros(nodo.id()).concat(nodo.id()).forEach((id) => { ruta.merge(cy.getElementById(id)); });
            const todo = vecindario.union(ruta).union(ruta.edgesWith(ruta));
            cy.elements().not(todo).addClass('atenuado');
            todo.edges().addClass('resaltado');
        });
    }

    function enlaceNodo(id) {
        const n = porId[id];
        return '<a class="text-decoration-none" data-ir="' + esc(id) + '">' + esc(n.nombre) + '</a>';
    }

    function mostrarDetalle(id) {
        seleccionado = id;
        const cont = $('detalle');
        $('detalleVacio').classList.toggle('d-none', !!id);
        if (!id || !porId[id]) { cont.innerHTML = ''; return; }
        const n = porId[id];
        const ruta = ancestros(id).reverse();
        let html = '<span class="badge mb-2" style="background:' + COLORES[n.tipo] + '">' + TIPOS[n.tipo]
            + (n.tipo === 'termino' ? (n.nivel === 2 ? ' principal' : ' · nivel ' + (n.nivel - 1)) : '') + '</span>'
            + '<h2 class="h5 mb-1">' + esc(n.nombre) + '</h2>';
        if (ruta.length) {
            html += '<div class="small text-muted mb-2"><i class="bi bi-signpost-split"></i> '
                + ruta.map(enlaceNodo).join(' <i class="bi bi-chevron-right small"></i> ') + '</div>';
        }
        if (n.descripcion) { html += '<p class="small mb-2">' + esc(n.descripcion) + '</p>'; }

        (problemasDe[id] || []).forEach((p) => {
            html += '<div class="alert alert-' + (p.nivel === 'error' ? 'danger' : (p.nivel === 'aviso' ? 'warning' : 'info'))
                + ' small py-1 px-2 mb-2">' + esc(p.mensaje) + '</div>';
        });

        const lista = (titulo, ids) => ids.length
            ? '<div class="fw-semibold small mt-2">' + titulo + ' <span class="badge text-bg-light border">' + ids.length + '</span></div>'
              + '<ul class="small detalle-lista ps-3 mb-1">' + ids.map((h) => '<li>' + enlaceNodo(h) + '</li>').join('') + '</ul>'
            : '';
        const deTipo = (t) => (hijos[id] || []).filter((h) => porId[h].tipo === t);

        html += '<div class="small text-muted">ID: ' + esc(n.idreal) + '</div>';
        if (n.tipo === 'taxonomia') {
            html += lista('Facetas', deTipo('faceta'));
        } else if (n.tipo === 'faceta') {
            html += lista('Términos principales', deTipo('termino'));
        } else if (n.tipo === 'termino') {
            html += lista('Subtérminos', deTipo('termino'));
            html += '<div class="small text-muted mt-2">Objetos clasificados directamente: ' + (n.objetosDirectos || 0) + '</div>';
        }

        html += '<div class="d-flex flex-wrap gap-1 mt-3">';
        if (hijos[id]) {
            html += '<button type="button" class="btn btn-sm btn-outline-secondary" data-alternar="' + esc(id) + '">'
                + (contraidos.has(id) ? '<i class="bi bi-plus-square"></i> Expandir' : '<i class="bi bi-dash-square"></i> Contraer') + '</button>';
        }
        if (n.tipo === 'termino') {
            html += '<a class="btn btn-sm btn-outline-primary" href="' + esc(urlBusqueda(n)) + '"><i class="bi bi-search"></i> Buscar objetos</a>';
        }
        if (ES_ADMIN) {
            html += '<a class="btn btn-sm btn-outline-secondary" href="' + esc(urlEditar(n)) + '"><i class="bi bi-pencil"></i> Editar</a>';
        }
        html += '</div>';
        cont.innerHTML = html;
    }

    // ---------- Verificación ----------
    function mostrarVerificacion() {
        const ps = datos.problemas;
        const cuenta = { error: 0, aviso: 0, info: 0 };
        ps.forEach((p) => { cuenta[p.nivel]++; });
        $('badgeProblemas').innerHTML = cuenta.error
            ? '<span class="badge text-bg-danger">' + cuenta.error + '</span>'
            : (cuenta.aviso ? '<span class="badge text-bg-warning">' + cuenta.aviso + '</span>' : '<i class="bi bi-check-circle-fill text-success"></i>');

        let html = '<div class="px-3 pb-2 d-flex flex-wrap gap-1">'
            + '<span class="badge text-bg-danger">' + cuenta.error + ' error(es)</span>'
            + '<span class="badge text-bg-warning">' + cuenta.aviso + ' aviso(s)</span>'
            + '<span class="badge text-bg-light border">' + cuenta.info + ' observación(es)</span></div>';
        if (!cuenta.error) {
            html += '<div class="alert alert-success small mx-3 py-2"><i class="bi bi-check-circle"></i> '
                + 'Todas las conexiones de la jerarquía son válidas: cada término cuelga de su faceta o de un término de la misma faceta, sin ciclos.</div>';
        }
        const iconos = { error: 'bi-x-octagon-fill text-danger', aviso: 'bi-exclamation-triangle-fill text-warning', info: 'bi-info-circle text-secondary' };
        const orden = { error: 0, aviso: 1, info: 2 };
        html += '<div class="list-group list-group-flush lista-problemas">';
        ps.slice().sort((a, b) => orden[a.nivel] - orden[b.nivel]).forEach((p) => {
            html += '<div class="list-group-item"' + (p.nodo && porId[p.nodo] ? ' data-ir="' + esc(p.nodo) + '"' : '') + '>'
                + '<i class="bi ' + iconos[p.nivel] + '"></i> <strong>' + esc(p.nombre) + '</strong>'
                + ' <span class="text-muted">(' + esc(TIPOS[p.tipo]) + ')</span><br>' + esc(p.mensaje)
                + '</div>';
        });
        html += '</div>';
        $('verificacion').innerHTML = html;
    }

    function mostrarResumen() {
        const r = datos.resumen;
        const chip = (icono, n, t) => '<span class="badge rounded-pill text-bg-light border fw-normal"><i class="bi ' + icono + '"></i> ' + n + ' ' + t + '</span>';
        $('grafoResumen').innerHTML = chip('bi-diagram-3', r.taxonomias, 'taxonomías') + chip('bi-layers', r.facetas, 'facetas')
            + chip('bi-tags', r.terminos, 'términos');

        // Selector de taxonomías y lista del buscador (se rehacen por si cambiaron)
        const sel = $('grafoTaxonomia');
        const taxs = datos.nodos.filter((n) => n.tipo === 'taxonomia');
        if (estado.tax && !porId[estado.tax]) { estado.tax = ''; }
        sel.innerHTML = '<option value="">Todas las taxonomías</option>'
            + taxs.map((t) => '<option value="' + esc(t.id) + '">' + esc(t.nombre) + '</option>').join('');
        sel.value = estado.tax;
        $('grafoNombres').innerHTML = datos.nodos.map((n) => '<option value="' + esc(n.nombre + ' · ' + TIPOS[n.tipo]) + '">').join('');
    }

    function marcarHora(texto) {
        $('grafoHora').innerHTML = '<i class="bi bi-database-check"></i> Datos de ' + esc(texto.split(' ')[1] || texto);
    }

    // ---------- Ubicar un nodo (expande lo necesario para que se vea) ----------
    function irA(id) {
        const n = porId[id];
        if (!n) { return; }
        let cambio = false;
        if (estado.tax && n.taxonomia !== estado.tax) { estado.tax = ''; $('grafoTaxonomia').value = ''; cambio = true; }
        ancestros(id).forEach((a) => { if (contraidos.delete(a)) { cambio = true; } });
        if (cambio) { aplicarVisibilidad(); distribuir(false); guardar(); }

        const nodo = cy.getElementById(id);
        cy.elements().unselect();
        nodo.select();
        resaltar(nodo);
        mostrarDetalle(id);
        bootstrap.Tab.getOrCreateInstance($('tabBtnDetalle')).show();
        cy.animate({ center: { eles: nodo }, zoom: Math.max(cy.zoom(), 1.1) }, { duration: 400 });
    }

    function alternar(id) {
        if (!hijos[id]) { return; }
        contraidos.has(id) ? contraidos.delete(id) : contraidos.add(id);
        aplicarVisibilidad();
        distribuir(true);
        guardar();
        if (seleccionado === id) { mostrarDetalle(id); }
    }

    // ---------- Carga de datos (y detección de cambios en la base) ----------
    function construir(primera) {
        if (!cy) {
            cy = cytoscape({
                container: $('grafo'),
                elements: elementos(datos),
                style: estilo,
                wheelSensitivity: 0.25,
                minZoom: 0.05,
                maxZoom: 3,
                boxSelectionEnabled: false,
            });
            cy.on('tap', 'node', (ev) => { resaltar(ev.target); mostrarDetalle(ev.target.id()); bootstrap.Tab.getOrCreateInstance($('tabBtnDetalle')).show(); });
            cy.on('tap', (ev) => { if (ev.target === cy) { resaltar(null); mostrarDetalle(null); } });
            cy.on('dbltap', 'node', (ev) => alternar(ev.target.id()));
        } else {
            cy.elements().remove();
            cy.add(elementos(datos));
        }
        // Primera visita con un grafo muy grande (como OntoGraf): solo taxonomías y facetas;
        // cada nodo se despliega con doble clic o con «Expandir todo»
        if (primera && estado.contraidos === null && datos.nodos.length > MAX_NODOS_INICIAL) {
            datos.nodos.forEach((n) => { if ((n.tipo === 'faceta' || n.tipo === 'termino') && hijos[n.id]) { contraidos.add(n.id); } });
        }
        aplicarVisibilidad();
        distribuir(false);
        guardar();
        if (seleccionado && porId[seleccionado]) {
            const nodo = cy.getElementById(seleccionado);
            nodo.select();
            resaltar(nodo);
            mostrarDetalle(seleccionado);
        } else {
            mostrarDetalle(null);
        }
    }

    let cargando = false;
    async function cargar(manual) {
        if (cargando) { return; }
        cargando = true;
        $('btnActualizar').disabled = true;
        try {
            const resp = await fetch(URL_DATOS, { cache: 'no-store', headers: { 'Accept': 'application/json' } });
            if (!resp.ok) { throw new Error('HTTP ' + resp.status); }
            const d = await resp.json();
            marcarHora(d.generado);
            if (datos && d.version === datos.version) {
                if (manual) { aviso('Sin cambios: el grafo ya refleja la base de datos.', 'secondary'); }
                return;
            }
            const habia = !!datos;
            datos = d;
            indexar(d);
            mostrarResumen();
            mostrarVerificacion();
            construir(!habia);
            estadoEl.classList.add('d-none');
            if (!d.nodos.length) {
                estadoEl.classList.remove('d-none');
                estadoEl.innerHTML = '<div class="text-muted text-center"><i class="bi bi-inbox fs-1 d-block"></i>La base de datos aún no tiene taxonomías.</div>';
            }
            if (habia) { aviso('Se detectaron cambios en la base de datos: el grafo se actualizó.', 'primary'); }
        } catch (e) {
            if (!datos) {
                estadoEl.innerHTML = '<div class="alert alert-danger m-3">No se pudo obtener el grafo de la base de datos (' + esc(e.message) + ').</div>';
            } else if (manual) {
                aviso('No se pudo consultar la base de datos.', 'danger');
            }
        } finally {
            cargando = false;
            $('btnActualizar').disabled = false;
        }
    }

    // ---------- Controles ----------
    $('dir' + estado.dir).checked = true;
    $('grafoRotulos').checked = estado.rotulos;
    $('grafoAuto').checked = estado.auto;
    $('puntoVivo').classList.toggle('pausado', !estado.auto);

    document.querySelectorAll('input[name="grafoDir"]').forEach((r) => r.addEventListener('change', () => {
        estado.dir = r.value; guardar();
        cy.style().update();
        distribuir(true);
    }));
    $('grafoTaxonomia').addEventListener('change', (ev) => { estado.tax = ev.target.value; guardar(); aplicarVisibilidad(); distribuir(true); });
    $('grafoRotulos').addEventListener('change', (ev) => { estado.rotulos = ev.target.checked; guardar(); aplicarVisibilidad(); });
    $('grafoAuto').addEventListener('change', (ev) => {
        estado.auto = ev.target.checked; guardar();
        $('puntoVivo').classList.toggle('pausado', !estado.auto);
        if (estado.auto) { cargar(false); }
    });

    $('btnExpandir').addEventListener('click', () => { contraidos.clear(); aplicarVisibilidad(); distribuir(true); guardar(); });
    $('btnContraer').addEventListener('click', () => {
        datos.nodos.forEach((n) => { if (n.tipo === 'termino' && n.nivel === 2 && hijos[n.id]) { contraidos.add(n.id); } });
        aplicarVisibilidad(); distribuir(true); guardar();
    });
    $('btnReordenar').addEventListener('click', () => distribuir(true));
    $('btnAjustar').addEventListener('click', () => cy.animate({ fit: { eles: cy.elements().not('.oculto'), padding: 30 } }, { duration: 300 }));
    $('btnZoomMas').addEventListener('click', () => cy.zoom({ level: cy.zoom() * 1.25, renderedPosition: { x: cy.width() / 2, y: cy.height() / 2 } }));
    $('btnZoomMenos').addEventListener('click', () => cy.zoom({ level: cy.zoom() / 1.25, renderedPosition: { x: cy.width() / 2, y: cy.height() / 2 } }));
    $('btnActualizar').addEventListener('click', () => cargar(true));
    $('btnPng').addEventListener('click', () => {
        const a = document.createElement('a');
        a.href = cy.png({ full: true, scale: 2, bg: '#ffffff' });
        a.download = 'grafo-taxonomia.png';
        a.click();
    });
    $('btnPantalla').addEventListener('click', () => {
        const marco = $('grafoMarco');
        document.fullscreenElement ? document.exitFullscreen() : marco.requestFullscreen && marco.requestFullscreen();
    });
    document.addEventListener('fullscreenchange', () => { cy.resize(); cy.fit(cy.elements().not('.oculto'), 30); });

    // Buscador de nodos: acepta la opción de la lista o cualquier texto contenido en un nombre
    function buscar() {
        const q = $('grafoBuscar').value;
        if (!q.trim() || !datos) { return; }
        let n = datos.nodos.find((x) => x.nombre + ' · ' + TIPOS[x.tipo] === q);
        if (!n) {
            const nq = normalizar(q);
            n = datos.nodos.find((x) => normalizar(x.nombre) === nq) || datos.nodos.find((x) => normalizar(x.nombre).indexOf(nq) !== -1);
        }
        n ? irA(n.id) : aviso('Ningún nodo coincide con «' + q + '».', 'secondary');
    }
    $('grafoBuscar').addEventListener('change', buscar);
    $('grafoBuscar').addEventListener('keydown', (ev) => { if (ev.key === 'Enter') { ev.preventDefault(); buscar(); } });

    // Enlaces del panel lateral (ruta, listas, verificación) y botón contraer/expandir
    document.querySelector('.panel-grafo').addEventListener('click', (ev) => {
        const ir = ev.target.closest('[data-ir]');
        if (ir && !ev.target.closest('a[href]')) { irA(ir.dataset.ir); return; }
        const alt = ev.target.closest('[data-alternar]');
        if (alt) { alternar(alt.dataset.alternar); }
    });

    // El grafo se vuelve a consultar periódicamente y al regresar a la pestaña,
    // para reflejar los cambios hechos en la base de datos (p. ej. desde otra pestaña).
    setInterval(() => { if (estado.auto && !document.hidden) { cargar(false); } }, INTERVALO);
    document.addEventListener('visibilitychange', () => { if (!document.hidden && estado.auto && datos) { cargar(false); } });

    cargar(false);
});
</script>
