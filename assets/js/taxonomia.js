document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const $ = id => document.getElementById(id), $$ = selector => document.querySelectorAll(selector);
    if (!$('datosTaxonomia')) return;

    const { taxonomia, facetas = [], terminos = [], relaciones = [], objetos = [] } = JSON.parse($('datosTaxonomia').textContent);
    const operaciones = ['crear', 'editar', 'eliminar'];
    const operacionesObjeto = [...operaciones, 'asociar', 'desvincular', 'catalogo'];
    const ramasExpandidas = new Set(), codificador = new TextEncoder();
    const botonesObjeto = ['asociarObjeto', 'nuevoObjeto', 'catalogoObjetos', 'buscarObjeto'];
    const modales = Object.fromEntries(['Faceta', 'Termino', 'Objeto'].map(tipo => [tipo, new bootstrap.Modal($(`modal${tipo}`))]));

    let facetaActiva = null, terminoActivo = null, objetoSeleccionado = null;

    const normalizar = valor => String(valor ?? '').trim().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const mismoId = (a, b) => String(a ?? '') === String(b ?? '');
    const obtenerFaceta = id => facetas.find(f => mismoId(f.idfaceta, id));
    const obtenerTermino = id => terminos.find(t => mismoId(t.idtermino, id));
    const obtenerObjeto = id => objetos.find(o => mismoId(o.idobjeto, id));
    const facetaValida = f => f && mismoId(f.taxonomia_idtaxonomia, taxonomia.idtaxonomia);
    const terminoValido = t => t && mismoId(t.faceta_idfaceta, facetaActiva);
    const terminosFaceta = () => terminos.filter(terminoValido);
    const tieneHijos = id => terminos.some(t => mismoId(t.termino_idtermino, id));
    const tieneObjetos = id => relaciones.some(r => mismoId(r.termino_idtermino, id));
    const estaAsociado = id => relaciones.some(r => mismoId(r.termino_idtermino, terminoActivo) && mismoId(r.objeto_idobjeto, id));

    const deshabilitar = (ids, estado = true) => ids.forEach(id => {
        if ($(id)) $(id).disabled = estado;
    });

    const visible = (id, estado) => $(id)?.classList.toggle('d-none', !estado);

    const valores = datos => Object.entries(datos).forEach(([id, valor]) => {
        if ($(id)) $(id).value = valor ?? '';
    });

    const textos = datos => Object.entries(datos).forEach(([id, texto]) => {
        if ($(id)) $(id).textContent = texto ?? '';
    });

    const escuchar = (id, evento, callback) => $(id)?.addEventListener(evento, callback);
    const crear = (tag, clase = '', texto = '') => Object.assign(document.createElement(tag), { className: clase, textContent: texto });
    const icono = clase => crear('i', `bi ${clase}`);
    const mensaje = (id, texto) => $(id)?.replaceChildren(crear('p', 'text-muted small py-3', texto));

    function mostrarError(tipo, texto = '') {
        textos({ [`error${tipo}`]: texto });
        visible(`error${tipo}`, Boolean(texto));
    }

    function botonAccion(clase, titulo, callback, peligro = false) {
        const boton = Object.assign(crear('button', `tx-btn${peligro ? ' tx-btn-danger' : ''}`), {
            type: 'button', title: titulo
        });

        boton.setAttribute('aria-label', titulo);
        boton.append(icono(clase));
        boton.addEventListener('click', callback);
        return boton;
    }

    function accionesCRUD(tipo, id, callback, eliminar = 'eliminar') {
        const acciones = crear('div', 'tx-acciones');

        acciones.append(
            botonAccion('bi-pencil', `Editar ${tipo}`, () => callback('editar', id)),
            botonAccion(
                eliminar === 'desvincular' ? 'bi-link-45deg' : 'bi-trash',
                `${eliminar === 'desvincular' ? 'Desvincular' : 'Eliminar'} ${tipo}`,
                () => callback(eliminar, id), true
            )
        );

        return acciones;
    }

    function marcarSeleccion(selector, atributo, id) {
        $$(selector).forEach(boton => {
            const activo = mismoId(boton.dataset[atributo], id);
            boton.classList.toggle('active', activo);
            boton.setAttribute('aria-pressed', String(activo));
        });
    }

    function actualizarURL(faceta = facetaActiva, termino = terminoActivo, recargar = false) {
        const url = new URL(window.location.href);

        Object.entries({ faceta, termino }).forEach(([clave, valor]) =>
            valor ? url.searchParams.set(clave, valor) : url.searchParams.delete(clave)
        );

        if (recargar) window.location.replace(url.href);
        else window.history.replaceState(null, '', url.href);
    }

    function configurarBoton(tipo, texto, peligro = false, bloqueado = false) {
        const boton = $(`guardar${tipo}`);

        Object.assign(boton, {
            className: peligro ? 'btn btn-danger' : 'btn btn-primary',
            textContent: texto,
            disabled: bloqueado
        });

        return boton;
    }

    function prepararModal(tipo, titulo) {
        $(`form${tipo}`).reset();
        mostrarError(tipo);
        $(`tituloModal${tipo}`).textContent = titulo;
    }

    function validarNombre(nombre, registros, id, campoId, campoNombre, entidad) {
        if (!nombre) return `El nombre de ${entidad} es obligatorio.`;
        if ([...nombre].length > 255) return 'El nombre no puede superar los 255 caracteres.';
        if (/[\x00-\x1F\x7F]/.test(nombre)) return 'El nombre contiene caracteres inválidos.';

        if (registros.some(r => !mismoId(r[campoId], id) && normalizar(r[campoNombre]) === normalizar(nombre))) {
            return `Ya existe un registro de ${entidad} con ese nombre.`;
        }

        return '';
    }

    const validarDescripcion = texto =>
        codificador.encode(texto).length > 65535
            ? 'La descripción excede la capacidad de almacenamiento.'
            : '';

    async function enviarFormulario(formulario) {
        const respuesta = await fetch(formulario.action, {
            method: 'POST',
            body: new FormData(formulario),
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        let resultado;

        try {
            resultado = await respuesta.json();
        } catch {
            if (respuesta.status === 403) throw new Error('No tienes permisos o la sesión ha expirado.');
            if (respuesta.status === 404) throw new Error('La operación solicitada no está disponible.');
            throw new Error('El servidor devolvió una respuesta no válida.');
        }

        if (!respuesta.ok || resultado?.ok !== true) {
            throw new Error(resultado?.mensaje || 'No fue posible completar la operación.');
        }

        return resultado;
    }

    function registrarFormulario(tipo, validar, finalizar) {
        const formulario = $(`form${tipo}`);
        let procesando = false;

        formulario.addEventListener('submit', async evento => {
            evento.preventDefault();

            const boton = $(`guardar${tipo}`);
            if (procesando || boton.disabled) return;

            mostrarError(tipo);

            const error = validar();
            if (error) return mostrarError(tipo, error);

            const prefijo = tipo.toLowerCase(), texto = boton.textContent;
            const operacion = $(`${prefijo}Operacion`).value, id = $(`${prefijo}Id`).value;

            procesando = true;
            boton.disabled = true;
            boton.textContent = 'Procesando...';

            try {
                finalizar(await enviarFormulario(formulario), operacion, id);
            } catch (error) {
                mostrarError(tipo, error.message);
                boton.disabled = false;
                boton.textContent = texto;
                procesando = false;
            }
        });

        $(`modal${tipo}`).addEventListener('hide.bs.modal', evento => {
            if (procesando) evento.preventDefault();
        });
    }

    // Navegación contextual

    function seleccionarFaceta(id, actualizar = true) {
        const faceta = obtenerFaceta(id);
        if (!facetaValida(faceta)) return;

        facetaActiva = String(faceta.idfaceta);
        terminoActivo = null;

        marcarSeleccion('[data-faceta]', 'faceta', facetaActiva);

        const descripcion = String(faceta.DESCRIPCION ?? '').trim();

        textos({
            nombreFaceta: faceta.NOMBRE_FACETA,
            descripcionFaceta: descripcion,
            nombreTermino: 'Selecciona un término.'
        });

        visible('descripcionFaceta', Boolean(descripcion));
        valores({ buscarTermino: '', buscarObjeto: '' });

        deshabilitar(['buscarTermino', 'nuevoTermino'], false);
        deshabilitar(
            ['expandirTerminos', 'contraerTerminos'],
            !terminosFaceta().some(t => t.termino_idtermino != null)
        );

        deshabilitar(botonesObjeto);
        mostrarTerminos();

        $('arbolTerminos').scrollTop = $('listaObjetos').scrollTop = 0;
        mensaje('listaObjetos', 'Selecciona un término para consultar sus relaciones.');

        if (actualizar) actualizarURL();
    }

    function seleccionarTermino(id, actualizar = true) {
        const termino = obtenerTermino(id);
        if (!terminoValido(termino)) return;

        terminoActivo = String(termino.idtermino);

        expandirAntecesores(terminoActivo);
        mostrarTerminos();

        textos({ nombreTermino: termino.NOMBRE });
        valores({ buscarObjeto: '' });

        deshabilitar(botonesObjeto, false);
        mostrarObjetos();

        $('listaObjetos').scrollTop = 0;

        if (actualizar) actualizarURL();
    }

    // Jerarquía de términos

    function obtenerDescendientes(id) {
        const visitados = new Set(), pendientes = [String(id)];

        while (pendientes.length) {
            const actual = pendientes.pop();
            if (visitados.has(actual)) continue;

            visitados.add(actual);

            terminos.filter(t => mismoId(t.termino_idtermino, actual))
                .forEach(t => pendientes.push(String(t.idtermino)));
        }

        return visitados;
    }

    function expandirAntecesores(id) {
        const visitados = new Set([String(id)]);
        let termino = obtenerTermino(id);

        while (termino?.termino_idtermino != null) {
            const padre = String(termino.termino_idtermino), registro = obtenerTermino(padre);

            if (visitados.has(padre) || !terminoValido(registro)) break;

            visitados.add(padre);
            ramasExpandidas.add(padre);
            termino = registro;
        }
    }

    function cambiarExpansion(expandir) {
        terminosFaceta().forEach(t => {
            const id = String(t.idtermino);

            if (expandir && tieneHijos(id)) ramasExpandidas.add(id);
            else ramasExpandidas.delete(id);
        });

        $('buscarTermino').value = '';
        mostrarTerminos();
    }

    function mostrarTerminos() {
        const consulta = normalizar($('buscarTermino').value), registros = terminosFaceta();
        const ids = new Set(registros.map(t => String(t.idtermino))), grupos = new Map();
        const contenedor = $('arbolTerminos'), scroll = contenedor.scrollTop;

        if (!registros.length) {
            return mensaje('arbolTerminos', 'Esta faceta todavía no tiene términos.');
        }

        registros.forEach(t => {
            const padre = String(t.termino_idtermino ?? ''), clave = ids.has(padre) ? padre : '';

            if (!grupos.has(clave)) grupos.set(clave, []);
            grupos.get(clave).push(t);
        });

        function construir(padre = '', visitados = new Set()) {
            const rama = crear('div', padre ? 'tx-rama' : '');

            (grupos.get(padre) ?? []).forEach(t => {
                const id = String(t.idtermino);
                if (visitados.has(id)) return;

                const hijos = construir(id, new Set([...visitados, id]));
                const cantidad = grupos.get(id)?.length ?? 0;
                const expandido = cantidad > 0 && (ramasExpandidas.has(id) || Boolean(consulta));

                if (consulta && !normalizar(t.NOMBRE).includes(consulta) && !hijos.childElementCount) return;

                const nodo = crear('div', 'tx-nodo'), fila = crear('div', 'tx-fila');

                const boton = Object.assign(crear('button', 'tx-opcion'), {
                    type: 'button',
                    title: t.DESCRIPCION || t.NOMBRE
                });

                if (cantidad) {
                    const control = Object.assign(crear('button', 'tx-expandir'), {
                        type: 'button',
                        disabled: Boolean(consulta),
                        title: expandido ? 'Contraer subtérminos' : 'Expandir subtérminos'
                    });

                    control.setAttribute('aria-expanded', String(expandido));
                    control.setAttribute('aria-label', control.title);
                    control.append(icono(expandido ? 'bi-chevron-down' : 'bi-chevron-right'));

                    control.addEventListener('click', () => {
                        ramasExpandidas.has(id) ? ramasExpandidas.delete(id) : ramasExpandidas.add(id);
                        mostrarTerminos();
                    });

                    fila.append(control);
                } else {
                    fila.append(crear('span', 'tx-expandir-espacio'));
                }

                boton.dataset.termino = id;
                boton.classList.toggle('active', mismoId(terminoActivo, id));
                boton.setAttribute('aria-pressed', String(mismoId(terminoActivo, id)));

                boton.append(
                    icono(cantidad ? (expandido ? 'bi-folder2-open' : 'bi-folder2') : 'bi-tag'),
                    crear('span', '', t.NOMBRE)
                );

                if (cantidad) boton.append(crear('small', '', String(cantidad)));

                boton.addEventListener('click', () => seleccionarTermino(id));

                fila.append(boton, accionesCRUD('término', id, abrirModalTermino));
                nodo.append(fila);

                if (hijos.childElementCount) {
                    hijos.classList.toggle('d-none', !expandido);
                    nodo.append(hijos);
                }

                rama.append(nodo);
            });

            return rama;
        }

        const arbol = construir();
        contenedor.replaceChildren(arbol);

        if (!arbol.childElementCount) mensaje('arbolTerminos', 'No se encontraron términos.');

        contenedor.scrollTop = scroll;
    }

    function mostrarObjetos() {
        const consulta = normalizar($('buscarObjeto').value);

        const registros = relaciones.filter(r =>
            mismoId(r.termino_idtermino, terminoActivo) &&
            mismoId(r.idfaceta, facetaActiva) &&
            normalizar(r.NOMBRE_OBJETO).includes(consulta)
        );

        if (!registros.length) {
            return mensaje('listaObjetos', 'No se encontraron objetos asociados.');
        }

        $('listaObjetos').replaceChildren(...registros.map(r => {
            const fila = crear('div', 'tx-objeto');

            fila.append(
                icono('bi-syringe'),
                crear('span', '', r.NOMBRE_OBJETO),
                accionesCRUD('objeto', r.objeto_idobjeto, abrirModalObjeto, 'desvincular')
            );

            return fila;
        }));
    }

    // Administración de facetas

    function abrirModalFaceta(operacion, id = null) {
        const faceta = obtenerFaceta(id), eliminar = operacion === 'eliminar';

        if (!operaciones.includes(operacion) || (operacion !== 'crear' && !facetaValida(faceta))) return;

        prepararModal('Faceta', {
            crear: 'Nueva faceta',
            editar: 'Editar faceta',
            eliminar: 'Eliminar faceta'
        }[operacion]);

        valores({
            facetaId: id,
            facetaOperacion: operacion,
            facetaNombre: faceta?.NOMBRE_FACETA,
            facetaDescripcion: faceta?.DESCRIPCION
        });

        textos({ nombreFacetaEliminar: faceta?.NOMBRE_FACETA });

        $('facetaNombre').required = !eliminar;

        deshabilitar(['facetaNombre', 'facetaDescripcion'], eliminar);
        visible('camposFaceta', !eliminar);
        visible('confirmarEliminarFaceta', eliminar);

        const error = eliminar && Number(faceta.total_terminos) > 0
            ? 'No puedes eliminar una faceta que contiene términos.'
            : '';

        mostrarError('Faceta', error);
        configurarBoton('Faceta', eliminar ? 'Eliminar faceta' : 'Guardar faceta', eliminar, Boolean(error));

        modales.Faceta.show();
    }

    function validarFaceta() {
        const operacion = $('facetaOperacion').value, id = $('facetaId').value;
        const faceta = obtenerFaceta(id), nombre = $('facetaNombre').value.trim();
        const descripcion = $('facetaDescripcion')?.value.trim() ?? '';

        if (!operaciones.includes(operacion)) return 'Operación inválida.';
        if (operacion === 'crear' && id) return 'El identificador se asigna automáticamente.';
        if (operacion !== 'crear' && !facetaValida(faceta)) return 'La faceta no pertenece a esta taxonomía.';

        if (operacion === 'eliminar') {
            return Number(faceta.total_terminos) > 0 ? 'La faceta contiene términos asociados.' : '';
        }

        valores({
            facetaNombre: nombre,
            facetaDescripcion: descripcion
        });

        return validarNombre(nombre, facetas.filter(facetaValida), id, 'idfaceta', 'NOMBRE_FACETA', 'la faceta')
            || validarDescripcion(descripcion);
    }

    registrarFormulario('Faceta', validarFaceta, (resultado, operacion, id) => {
        if (operacion === 'eliminar') {
            const eliminarActiva = mismoId(id, facetaActiva);

            return actualizarURL(
                eliminarActiva ? null : facetaActiva,
                eliminarActiva ? null : terminoActivo, true
            );
        }

        const guardado = Number(resultado.idfaceta) > 0
            ? resultado.idfaceta
            : (operacion === 'editar' ? id : null);

        actualizarURL(guardado, mismoId(guardado, facetaActiva) ? terminoActivo : null, true);
    });

    // Administración de términos

    function abrirModalTermino(operacion, id = null) {
        const faceta = obtenerFaceta(facetaActiva), termino = obtenerTermino(id);
        const eliminar = operacion === 'eliminar';

        if (!operaciones.includes(operacion) || !facetaValida(faceta) ||
            (operacion !== 'crear' && !terminoValido(termino))) return;

        prepararModal('Termino', {
            crear: 'Nuevo término',
            editar: 'Editar término',
            eliminar: 'Eliminar término'
        }[operacion]);

        valores({
            terminoId: id,
            terminoOperacion: operacion,
            terminoFacetaId: facetaActiva,
            terminoNombre: termino?.NOMBRE,
            terminoDescripcion: termino?.DESCRIPCION
        });

        textos({
            terminoFacetaNombre: faceta.NOMBRE_FACETA,
            nombreTerminoEliminar: termino?.NOMBRE
        });

        $('terminoNombre').required = !eliminar;

        deshabilitar(['terminoNombre', 'terminoDescripcion', 'terminoPadre'], eliminar);
        visible('camposTermino', !eliminar);
        visible('confirmarEliminarTermino', eliminar);

        const excluidos = id ? obtenerDescendientes(id) : new Set();
        const select = $('terminoPadre');

        select.replaceChildren(
            new Option('Sin padre (término raíz)', ''),
            ...terminosFaceta()
                .filter(t => !excluidos.has(String(t.idtermino)))
                .map(t => new Option(t.NOMBRE, t.idtermino))
        );

        const padre = operacion === 'crear' ? terminoActivo : termino?.termino_idtermino;

        select.value = [...select.options].some(o => mismoId(o.value, padre))
            ? String(padre ?? '')
            : '';

        const error = eliminar ? validarEliminacionTermino(id) : '';

        mostrarError('Termino', error);
        configurarBoton('Termino', eliminar ? 'Eliminar término' : 'Guardar término', eliminar, Boolean(error));

        modales.Termino.show();
    }

    function validarEliminacionTermino(id) {
        if (tieneHijos(id)) return 'No puedes eliminar un término que contiene subtérminos.';
        if (tieneObjetos(id)) return 'El término tiene objetos asociados. Desvincúlalos primero.';
        return '';
    }

    function validarJerarquia(id, padre) {
        const visitados = new Set(id ? [String(id)] : []);

        while (padre) {
            if (visitados.has(padre)) return 'El término padre generaría una referencia circular.';

            visitados.add(padre);

            const registro = obtenerTermino(padre);

            if (!terminoValido(registro)) return 'El término padre debe pertenecer a la misma faceta.';

            padre = String(registro.termino_idtermino ?? '');
        }

        return '';
    }

    function validarTermino() {
        const operacion = $('terminoOperacion').value, id = $('terminoId').value;
        const nombre = $('terminoNombre').value.trim(), descripcion = $('terminoDescripcion').value.trim();
        const faceta = obtenerFaceta(facetaActiva);

        if (!operaciones.includes(operacion)) return 'Operación inválida.';

        if (!facetaValida(faceta) || !mismoId($('terminoFacetaId').value, facetaActiva)) {
            return 'El contexto de la faceta no es válido.';
        }

        if (operacion === 'crear' && id) return 'El identificador se asigna automáticamente.';

        if (operacion !== 'crear' && !terminoValido(obtenerTermino(id))) {
            return 'El término no pertenece a esta faceta.';
        }

        if (operacion === 'eliminar') return validarEliminacionTermino(id);

        valores({
            terminoNombre: nombre,
            terminoDescripcion: descripcion
        });

        return validarNombre(nombre, terminosFaceta(), id, 'idtermino', 'NOMBRE', 'el término')
            || validarDescripcion(descripcion)
            || validarJerarquia(id, $('terminoPadre').value);
    }

    registrarFormulario('Termino', validarTermino, (resultado, operacion, id) => {
        const guardado = operacion === 'eliminar'
            ? (mismoId(id, terminoActivo) ? null : terminoActivo)
            : (Number(resultado.idtermino) > 0 ? resultado.idtermino : (operacion === 'editar' ? id : null));

        actualizarURL(facetaActiva, guardado, true);
    });

    // Administración de objetos y asociaciones

    function abrirModalObjeto(operacion, id = null) {
        const faceta = obtenerFaceta(facetaActiva);
        const termino = obtenerTermino(terminoActivo), objeto = obtenerObjeto(id);

        if (!operacionesObjeto.includes(operacion) || !facetaValida(faceta) || !terminoValido(termino)) return;
        if (['editar', 'desvincular', 'eliminar'].includes(operacion) && !objeto) return;

        const editar = ['crear', 'editar'].includes(operacion);
        const catalogo = ['asociar', 'catalogo'].includes(operacion);
        const confirmar = ['eliminar', 'desvincular'].includes(operacion);

        prepararModal('Objeto', {
            crear: 'Nuevo objeto',
            editar: 'Editar objeto',
            asociar: 'Asociar objeto existente',
            desvincular: 'Desvincular objeto',
            eliminar: 'Eliminar objeto',
            catalogo: 'Catálogo de objetos'
        }[operacion]);

        objetoSeleccionado = id;

        valores({
            objetoId: id,
            objetoOperacion: operacion,
            objetoFacetaId: facetaActiva,
            objetoTerminoId: terminoActivo,
            objetoNombre: objeto?.NOMBRE_OBJETO,
            objetoDescripcion: objeto?.descripcion,
            buscarCatalogoObjeto: ''
        });

        textos({
            objetoFacetaNombre: faceta.NOMBRE_FACETA,
            objetoTerminoNombre: termino.NOMBRE,
            nombreConfirmarObjeto: objeto?.NOMBRE_OBJETO,
            mensajeConfirmarObjeto: operacion === 'eliminar'
                ? '¿Deseas eliminar definitivamente este objeto?'
                : '¿Deseas eliminar esta relación? El objeto permanecerá en el catálogo.'
        });

        $('objetoNombre').required = editar;

        deshabilitar(['objetoNombre', 'objetoDescripcion'], !editar);

        visible('camposObjeto', editar);
        visible('selectorObjeto', catalogo);
        visible('confirmarObjeto', confirmar);
        visible('avisoEditarObjeto', operacion === 'editar');

        const error = operacion === 'eliminar' && Number(objeto.total_relaciones) > 0
            ? 'El objeto tiene relaciones y no puede eliminarse.'
            : '';

        configurarBoton('Objeto', {
            crear: 'Crear y asociar',
            editar: 'Guardar cambios',
            asociar: 'Asociar objeto',
            desvincular: 'Desvincular',
            eliminar: 'Eliminar definitivamente',
            catalogo: 'Guardar'
        }[operacion], confirmar, catalogo || Boolean(error));

        visible('guardarObjeto', operacion !== 'catalogo');
        mostrarError('Objeto', error);

        if (catalogo) mostrarCatalogoObjetos();

        modales.Objeto.show();
    }

    function mostrarCatalogoObjetos() {
        const consulta = normalizar($('buscarCatalogoObjeto').value);
        const asociar = $('objetoOperacion').value === 'asociar';

        const registros = objetos.filter(o =>
            normalizar(o.NOMBRE_OBJETO).includes(consulta) &&
            (!asociar || !estaAsociado(o.idobjeto))
        );

        if (asociar && !registros.some(o => mismoId(o.idobjeto, objetoSeleccionado))) {
            objetoSeleccionado = null;
            $('objetoId').value = '';
            $('guardarObjeto').disabled = true;
        }

        if (!registros.length) {
            return mensaje('listaCatalogoObjeto', 'No hay objetos disponibles para esta consulta.');
        }

        $('listaCatalogoObjeto').replaceChildren(...registros.map(objeto => {
            const id = String(objeto.idobjeto), fila = crear('div', 'tx-fila');

            const boton = Object.assign(crear('button', 'tx-opcion'), {
                type: 'button',
                disabled: !asociar
            });

            const informacion = crear('span');

            informacion.append(
                crear('strong', 'd-block fw-medium', objeto.NOMBRE_OBJETO),
                crear('small', 'd-block mt-1', `${Number(objeto.total_relaciones)} relaciones`)
            );

            boton.append(icono('bi-syringe'), informacion);
            fila.append(boton);

            if (asociar) {
                boton.dataset.catalogoObjeto = id;
                boton.classList.toggle('active', mismoId(objetoSeleccionado, id));
                boton.setAttribute('aria-pressed', String(mismoId(objetoSeleccionado, id)));

                boton.addEventListener('click', () => {
                    objetoSeleccionado = $('objetoId').value = id;
                    $('guardarObjeto').disabled = false;

                    marcarSeleccion('[data-catalogo-objeto]', 'catalogoObjeto', id);
                    mostrarError('Objeto');
                });
            } else {
                const acciones = crear('div', 'tx-acciones');

                const eliminar = botonAccion('bi-trash', 'Eliminar objeto del catálogo', () => {
                    $('modalObjeto').addEventListener('hidden.bs.modal', () => {
                        abrirModalObjeto('eliminar', id);
                    }, { once: true });

                    modales.Objeto.hide();
                }, true);

                eliminar.disabled = Number(objeto.total_relaciones) > 0;

                acciones.append(eliminar);
                fila.append(acciones);
            }

            return fila;
        }));
    }

    function validarObjeto() {
        const operacion = $('objetoOperacion').value, id = $('objetoId').value;
        const objeto = obtenerObjeto(id), nombre = $('objetoNombre').value.trim();
        const descripcion = $('objetoDescripcion').value.trim();

        if (!operacionesObjeto.includes(operacion) || operacion === 'catalogo') {
            return 'Operación inválida.';
        }

        if (!facetaValida(obtenerFaceta(facetaActiva)) ||
            !terminoValido(obtenerTermino(terminoActivo)) ||
            !mismoId($('objetoFacetaId').value, facetaActiva) ||
            !mismoId($('objetoTerminoId').value, terminoActivo)) {
            return 'El contexto seleccionado no es válido.';
        }

        if (operacion === 'crear' && id) return 'El identificador se asigna automáticamente.';
        if (operacion !== 'crear' && !objeto) return 'Selecciona un objeto válido.';

        if (operacion === 'asociar' && estaAsociado(id)) {
            return 'El objeto ya está asociado al término seleccionado.';
        }

        if (['editar', 'desvincular'].includes(operacion) && !estaAsociado(id)) {
            return 'El objeto no pertenece al término seleccionado.';
        }

        if (operacion === 'eliminar' && Number(objeto.total_relaciones) > 0) {
            return 'El objeto tiene relaciones y no puede eliminarse.';
        }

        if (['crear', 'editar'].includes(operacion)) {
            valores({
                objetoNombre: nombre,
                objetoDescripcion: descripcion
            });

            return validarNombre(nombre, objetos, id, 'idobjeto', 'NOMBRE_OBJETO', 'el objeto')
                || validarDescripcion(descripcion);
        }

        return '';
    }

    registrarFormulario('Objeto', validarObjeto, () => actualizarURL(facetaActiva, terminoActivo, true));

    // Eventos e inicialización

    [
        ['faceta', id => seleccionarFaceta(id)],
        ['editar-faceta', id => abrirModalFaceta('editar', id)],
        ['eliminar-faceta', id => abrirModalFaceta('eliminar', id)]
    ].forEach(([atributo, callback]) => {
        $$(`[data-${atributo}]`).forEach(boton => {
            boton.addEventListener('click', () => callback(boton.getAttribute(`data-${atributo}`)));
        });
    });

    Object.entries({
        nuevaFaceta: () => abrirModalFaceta('crear'),
        nuevoTermino: () => abrirModalTermino('crear'),
        nuevoObjeto: () => abrirModalObjeto('crear'),
        asociarObjeto: () => abrirModalObjeto('asociar'),
        catalogoObjetos: () => abrirModalObjeto('catalogo'),
        expandirTerminos: () => cambiarExpansion(true),
        contraerTerminos: () => cambiarExpansion(false)
    }).forEach(([id, callback]) => escuchar(id, 'click', callback));

    Object.entries({
        buscarTermino: mostrarTerminos,
        buscarObjeto: mostrarObjetos,
        buscarCatalogoObjeto: mostrarCatalogoObjetos
    }).forEach(([id, callback]) => escuchar(id, 'input', callback));

    ['Faceta', 'Termino', 'Objeto'].forEach(tipo => {
        escuchar(`modal${tipo}`, 'shown.bs.modal', () => {
            const prefijo = tipo.toLowerCase(), operacion = $(`${prefijo}Operacion`).value;

            if (['crear', 'editar'].includes(operacion)) {
                $(`${prefijo}Nombre`).focus();
            } else if (['asociar', 'catalogo'].includes(operacion)) {
                $('buscarCatalogoObjeto').focus();
            }
        });
    });

    const parametros = new URLSearchParams(window.location.search);
    const facetaInicial = obtenerFaceta(parametros.get('faceta')) ?? facetas.find(facetaValida);

    deshabilitar([
        'nuevoTermino',
        'buscarTermino',
        'expandirTerminos',
        'contraerTerminos',
        ...botonesObjeto
    ]);

    if (facetaValida(facetaInicial)) {
        seleccionarFaceta(facetaInicial.idfaceta, false);

        const terminoInicial = obtenerTermino(parametros.get('termino'));

        if (terminoValido(terminoInicial)) {
            seleccionarTermino(terminoInicial.idtermino, false);
        }

        actualizarURL();
    } else {
        mensaje('arbolTerminos', 'Esta taxonomía todavía no tiene facetas.');
        mensaje('listaObjetos', 'No hay términos seleccionados.');
    }
});