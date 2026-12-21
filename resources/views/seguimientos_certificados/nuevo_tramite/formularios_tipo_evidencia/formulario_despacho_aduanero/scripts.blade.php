<script>
    // Mantiene los productos del requisito en la vista y usa un modal compartido para capturarlos.
    window.FormularioDespachoAduanero = (() => {
        const productosPorBeneficiario = @json($productosPorBeneficiario ?? []);
        const unidadesImportacion = @json($unidadesImportacion ?? []);
        const requisitosAnteriores = @json(old('requisitos_certificados', []));
        const modal = document.querySelector('[data-despacho-modal]');
        const modalUnidad = modal?.querySelector('[data-despacho-modal-unidad]');
        const filasPorAsignacion = new Map();
        const camposFila = [
            'id_producto', 'id_presentacion', 'id_registro', 'numero_factura', 'fecha_factura',
            'numero_lote', 'cantidad_total', 'id_unidad_importacion', 'partida_arancelaria',
        ];
        const camposImportacionObligatorios = [
            'numero_factura', 'fecha_factura', 'numero_lote', 'cantidad_total',
            'id_unidad_importacion', 'partida_arancelaria',
        ];
        let raizActual = null;
        let filaEnEdicion = null;

        const escapar = (valor) => String(valor ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        function fechaParaMostrar(valor) {
            const coincidencia = String(valor ?? '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return coincidencia ? `${coincidencia[3]}/${coincidencia[2]}/${coincidencia[1]}` : String(valor ?? '');
        }

        function valorVisible(valor) {
            const texto = String(valor ?? '').trim();
            return /^(?:—|-|no registrado|sin especificar|sin unidad|sin descripción|sin código|sin ingredientes registrados|producto registrado|presentación registrada)$/i.test(texto)
                ? ''
                : texto;
        }

        function formatearUnidad(nombre, abreviatura = '') {
            const unidad = valorVisible(nombre);
            const abreviaturaVisible = valorVisible(abreviatura);
            if (!unidad) return '';
            return abreviaturaVisible ? `${unidad} (${abreviaturaVisible})` : unidad;
        }

        function formatearUnidadPresentacion(valor) {
            const texto = valorVisible(valor);
            if (!texto) return '';

            const unidadCatalogo = unidadesImportacion.find((unidad) => {
                const nombre = valorVisible(unidad.nombre);
                const abreviatura = valorVisible(unidad.abreviatura);
                return texto === nombre ||
                    (abreviatura && (texto === `${nombre} ${abreviatura}` || texto === `${nombre} (${abreviatura})`));
            });

            if (unidadCatalogo) return formatearUnidad(unidadCatalogo.nombre, unidadCatalogo.abreviatura);

            // Las presentaciones llegan como "nombre abreviatura" desde el catálogo.
            const unidadConAbreviatura = unidadesImportacion.find((unidad) => {
                const abreviatura = valorVisible(unidad.abreviatura);
                return abreviatura && texto.endsWith(` ${abreviatura}`);
            });
            if (unidadConAbreviatura) {
                const abreviatura = valorVisible(unidadConAbreviatura.abreviatura);
                const nombre = texto.slice(0, -(abreviatura.length + 1)).trim();
                return formatearUnidad(nombre, abreviatura);
            }

            return texto;
        }

        function formatearPorcentajeIngrediente(valor) {
            const numero = Number(String(valor ?? '').trim().replace(',', '.'));
            return Number.isFinite(numero) ? numero.toFixed(2) : '';
        }

        function campo(nombre) {
            return modal?.querySelector(`[data-despacho-campo="${nombre}"]`) || null;
        }

        function asignarDato(nombre, valor = '') {
            const control = modal?.querySelector(`[data-despacho-dato="${nombre}"]`);
            if (control) control.value = valorVisible(valor);
        }

        function dibujarIngredientes(producto) {
            const cuerpo = modal?.querySelector('[data-despacho-ingredientes]');
            if (!cuerpo) return;
            cuerpo.replaceChildren();

            (producto?.ingredientes || []).forEach((ingrediente) => {
                const fila = document.createElement('tr');
                const celdaNombre = document.createElement('td');
                const celdaPorcentaje = document.createElement('td');
                const nombre = valorVisible(ingrediente.nombre);
                const porcentaje = valorVisible(ingrediente.porcentaje);
                celdaNombre.textContent = nombre;
                celdaPorcentaje.textContent = porcentaje ? `${formatearPorcentajeIngrediente(porcentaje)}%` : '';
                fila.append(celdaNombre, celdaPorcentaje);
                cuerpo.appendChild(fila);
            });
        }

        function lineaSecundaria(etiqueta, valor) {
            const visible = valorVisible(valor);
            return visible
                ? `<span class="despacho-celda-secundaria">${escapar(etiqueta)}: ${escapar(visible)}</span>`
                : '';
        }

        function productosPara(beneficiarioId) {
            const productos = productosPorBeneficiario[String(beneficiarioId)] || [];
            return Array.isArray(productos) ? productos : Object.values(productos);
        }

        function asegurarUnidadTemporal(fila) {
            const id = String(fila?.id_unidad_importacion ?? '');
            const nombre = String(fila?.unidad_importacion_temporal_nombre ?? '').trim();
            if (!id.startsWith('TEMP-') || !nombre) return;

            const existente = unidadesImportacion.find((unidad) => String(unidad.id) === id);
            if (existente) return;

            unidadesImportacion.push({
                id,
                nombre,
                abreviatura: String(fila?.unidad_importacion_temporal_abreviatura ?? '').trim(),
                temporal: true,
            });
        }

        function filasIniciales(idAsignacion) {
            const clave = String(idAsignacion);
            if (filasPorAsignacion.has(clave)) return filasPorAsignacion.get(clave);

            const anterior = Object.values(requisitosAnteriores || {}).find((item) =>
                String(item?.id_requisito_tipo_certificado || '') === clave
            );
            const filas = Array.isArray(anterior?.formulario_despacho?.lineas)
                ? anterior.formulario_despacho.lineas.map((fila) => ({ ...fila }))
                : [];
            filas.forEach(asegurarUnidadTemporal);
            filasPorAsignacion.set(clave, filas);
            return filas;
        }

        function render(indiceRequisito, idAsignacion, idBeneficiario) {
            return `
                <section class="despacho-requisito" data-despacho-formulario
                    data-indice-requisito="${escapar(indiceRequisito)}"
                    data-asignacion-id="${escapar(idAsignacion)}"
                    data-beneficiario-id="${escapar(idBeneficiario)}">
                    <div class="despacho-requisito-acciones">
                        <button type="button" class="despacho-abrir-modal" data-despacho-abrir>
                            Agregar producto
                        </button>
                    </div>
                    <p class="despacho-error" data-despacho-error-requisito role="alert" hidden></p>
                    <section class="despacho-lista">
                        <div class="despacho-tabla-contenedor">
                            <table class="despacho-tabla">
                                <thead><tr>
                                    <th>#</th><th>Producto</th><th>Presentación</th><th>Registro</th>
                                    <th>Factura comercial</th><th>Lote</th><th>Importación</th><th>Acciones</th>
                                </tr></thead>
                                <tbody data-despacho-filas></tbody>
                            </table>
                        </div>
                    </section>
                    <div class="despacho-hidden-inputs" data-despacho-ocultos></div>
                </section>
            `;
        }

        function option(value, label, selected = false, detalles = []) {
            const detallesJson = escapar(JSON.stringify(detalles.filter(Boolean)));
            return `<option value="${escapar(value)}" data-detalles="${detallesJson}" ${selected ? 'selected' : ''}>${escapar(label)}</option>`;
        }

        function normalizarBusqueda(valor) {
            return String(valor ?? '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLocaleLowerCase()
                .trim();
        }

        function detallesDeOpcion(opcion) {
            try {
                const detalles = JSON.parse(opcion?.dataset.detalles || '[]');
                return Array.isArray(detalles) ? detalles.filter(Boolean) : [];
            } catch {
                return [];
            }
        }

        function filtrarSelectorVisual(selector) {
            const buscador = selector?.querySelector('[data-despacho-search]');
            const vacio = selector?.querySelector('[data-despacho-vacio]');
            const termino = normalizarBusqueda(buscador?.value);
            let visibles = 0;

            selector?.querySelectorAll('[data-despacho-opcion]').forEach((boton) => {
                const coincide = !termino || normalizarBusqueda(boton.dataset.search).includes(termino);
                boton.hidden = !coincide;
                if (coincide) visibles++;
            });

            if (vacio) {
                vacio.hidden = visibles > 0;
                if (termino) vacio.textContent = 'No se encontraron opciones que coincidan con la búsqueda.';
                else if (selector?.dataset.despachoSelector === 'id_producto') vacio.textContent = 'No hay productos disponibles.';
                else if (selector?.dataset.despachoSelector === 'id_unidad_importacion') vacio.textContent = 'No hay unidades disponibles.';
                else vacio.textContent = 'El producto no tiene presentaciones registradas.';
            }
        }

        function refrescarSelectorVisual(nombre) {
            const selector = modal?.querySelector(`[data-despacho-selector="${nombre}"]`);
            const select = campo(nombre);
            const boton = selector?.querySelector('[data-despacho-toggle]');
            const etiqueta = selector?.querySelector('[data-despacho-label]');
            const detalleSeleccionado = selector?.querySelector('[data-despacho-detalle-seleccion]');
            const lista = selector?.querySelector('[data-despacho-opciones]');
            const vacio = selector?.querySelector('[data-despacho-vacio]');
            const menu = selector?.querySelector('[data-despacho-menu]');
            if (!selector || !select || !boton || !etiqueta || !lista) return;

            const opciones = [...select.options].filter((opcion) => opcion.value !== '');
            lista.replaceChildren();
            opciones.forEach((opcion) => {
                const detalles = detallesDeOpcion(opcion);
                const textoPrincipal = opcion.textContent.trim();
                const botonOpcion = document.createElement('button');
                botonOpcion.type = 'button';
                botonOpcion.className = 'despacho-select-opcion';
                botonOpcion.dataset.despachoOpcion = '';
                botonOpcion.dataset.value = opcion.value;
                botonOpcion.dataset.search = [textoPrincipal, ...detalles].join(' ');
                botonOpcion.setAttribute('role', 'option');
                botonOpcion.setAttribute('aria-selected', String(opcion.selected));

                const contenido = document.createElement('span');
                contenido.className = 'despacho-select-opcion-main';
                const titulo = document.createElement('strong');
                titulo.textContent = textoPrincipal;
                contenido.appendChild(titulo);
                if (detalles.length) {
                    detalles.forEach((textoDetalle) => {
                        const detalle = document.createElement('small');
                        detalle.textContent = textoDetalle;
                        contenido.appendChild(detalle);
                    });
                }
                botonOpcion.appendChild(contenido);
                if (opcion.selected) {
                    botonOpcion.classList.add('is-selected');
                    const marcaSeleccionada = document.createElement('i');
                    marcaSeleccionada.className = 'fa-solid fa-check despacho-select-marca';
                    marcaSeleccionada.setAttribute('aria-hidden', 'true');
                    botonOpcion.appendChild(marcaSeleccionada);
                }
                lista.appendChild(botonOpcion);
            });
            if (vacio) lista.appendChild(vacio);

            const seleccion = select.selectedOptions[0];
            const placeholder = boton.dataset.placeholder || 'Seleccione una opción';
            etiqueta.textContent = seleccion?.value ? seleccion.textContent.trim() : placeholder;
            const detalles = seleccion?.value ? detallesDeOpcion(seleccion) : [];
            if (detalleSeleccionado) {
                detalleSeleccionado.textContent = detalles.join('\n');
                detalleSeleccionado.hidden = detalles.length === 0;
            }

            boton.disabled = select.disabled || opciones.length === 0;
            if (menu) menu.hidden = true;
            selector.classList.remove('is-open');
            boton.setAttribute('aria-expanded', 'false');
            if (vacio) vacio.hidden = opciones.length > 0;
        }

        function inicializarSelectorVisual(nombre) {
            const selector = modal?.querySelector(`[data-despacho-selector="${nombre}"]`);
            const select = campo(nombre);
            const boton = selector?.querySelector('[data-despacho-toggle]');
            const menu = selector?.querySelector('[data-despacho-menu]');
            const buscador = selector?.querySelector('[data-despacho-search]');
            const botonCerrar = selector?.querySelector('[data-despacho-cerrar-menu]');
            const lista = selector?.querySelector('[data-despacho-opciones]');
            if (!selector || !select || !boton || !menu || !buscador || !botonCerrar || !lista) return;
            lista.setAttribute('role', 'listbox');
            boton.setAttribute('aria-haspopup', 'listbox');

            const cerrar = () => {
                menu.hidden = true;
                selector.classList.remove('is-open');
                boton.setAttribute('aria-expanded', 'false');
            };

            boton.addEventListener('click', () => {
                if (boton.disabled) return;
                const abrir = menu.hidden;
                menu.hidden = !abrir;
                selector.classList.toggle('is-open', abrir);
                boton.setAttribute('aria-expanded', String(abrir));
                if (abrir) {
                    buscador.value = '';
                    filtrarSelectorVisual(selector);
                    requestAnimationFrame(() => buscador.focus());
                }
            });

            botonCerrar.addEventListener('click', (evento) => {
                evento.stopPropagation();
                cerrar();
                boton.focus();
            });
            buscador.addEventListener('input', () => filtrarSelectorVisual(selector));
            buscador.addEventListener('keydown', (evento) => {
                if (evento.key === 'Escape') {
                    evento.stopPropagation();
                    cerrar();
                    boton.focus();
                }
            });
            lista.addEventListener('click', (evento) => {
                const opcion = evento.target instanceof Element
                    ? evento.target.closest('[data-despacho-opcion]')
                    : null;
                if (!opcion) return;
                select.value = opcion.dataset.value || '';
                select.dispatchEvent(new Event('change', { bubbles: true }));
                cerrar();
                refrescarSelectorVisual(nombre);
            });
            select.addEventListener('change', () => refrescarSelectorVisual(nombre));
            refrescarSelectorVisual(nombre);
        }

        function productoSeleccionado(idProducto = campo('id_producto')?.value) {
            return productosPara(raizActual?.dataset.beneficiarioId)
                .find((producto) => String(producto.id) === String(idProducto));
        }

        function buscarProducto(raiz, idProducto) {
            return productosPara(raiz?.dataset.beneficiarioId)
                .find((producto) => String(producto.id) === String(idProducto));
        }

        function buscarPresentacion(producto, idPresentacion) {
            return producto?.presentaciones?.find((presentacion) => String(presentacion.id) === String(idPresentacion));
        }

        function buscarRegistro(producto, idRegistro) {
            return producto?.registros?.find((registro) => String(registro.id) === String(idRegistro));
        }

        function llenarProductos(valor = '') {
            const select = campo('id_producto');
            const productos = productosPara(raizActual?.dataset.beneficiarioId);
            if (!select) return;

            select.innerHTML = '<option value="">Seleccione producto</option>' + productos
                .map((producto) => option(
                    producto.id,
                    producto.nombre,
                    String(valor) === String(producto.id),
                    valorVisible(producto.codigo) ? [`Código: ${producto.codigo}`] : []
                ))
                .join('');
            select.disabled = productos.length === 0;
            refrescarSelectorVisual('id_producto');
            const aviso = modal?.querySelector('[data-despacho-sin-productos]');
            if (aviso) aviso.hidden = productos.length > 0;
        }

        function llenarUnidades(valor = '') {
            const select = campo('id_unidad_importacion');
            if (!select) return;
            select.innerHTML = '<option value="">Seleccione unidad</option>' + unidadesImportacion
                .map((unidad) => option(
                    unidad.id,
                    formatearUnidad(unidad.nombre, unidad.abreviatura),
                    String(valor) === String(unidad.id),
                    []
                ))
                .join('');
            refrescarSelectorVisual('id_unidad_importacion');
        }

        function llenarPresentaciones(producto, valor = '') {
            const select = campo('id_presentacion');
            const presentaciones = producto?.presentaciones || [];
            if (!select) return;
            select.innerHTML = '<option value="">Seleccione presentación</option>' + presentaciones
                .map((presentacion) => {
                    const tipo = valorVisible(presentacion.tipo);
                    const unidadPresentacion = formatearUnidadPresentacion(presentacion.unidad);
                    const detalles = [
                        valorVisible(presentacion.cantidad) ? `Cantidad: ${presentacion.cantidad}` : '',
                        unidadPresentacion ? `Unidad: ${unidadPresentacion}` : '',
                        valorVisible(presentacion.descripcion) ? `Descripción: ${presentacion.descripcion}` : '',
                    ];
                    return option(
                        presentacion.id,
                        `Tipo de presentación: ${tipo || 'Sin tipo de presentación'}`,
                        String(valor) === String(presentacion.id),
                        detalles
                    );
                }).join('');
            select.disabled = presentaciones.length === 0;
            refrescarSelectorVisual('id_presentacion');
        }

        function llenarRegistros(producto, idPresentacion = '', valor = '') {
            const control = campo('id_registro');
            const registros = (producto?.registros || []).filter((registro) =>
                !registro.id_presentacion || !idPresentacion || String(registro.id_presentacion) === String(idPresentacion)
            );
            if (!control) return;

            const elegido = registros.find((registro) => String(registro.id) === String(valor))
                || [...registros].sort((a, b) => String(b.fecha_vigencia || '').localeCompare(String(a.fecha_vigencia || '')))[0];
            control.value = elegido?.id || '';
        }

        function actualizarDatosProducto() {
            const detalle = modal?.querySelector('[data-despacho-detalle-producto]');
            const producto = productoSeleccionado();
            if (!detalle) return;
            if (!producto) {
                detalle.hidden = true;
                ['pais', 'fabricante', 'tipo', 'vigencia', 'codigo_registro']
                    .forEach((nombre) => asignarDato(nombre));
                dibujarIngredientes();
                actualizarDatosPresentacion();
                return;
            }

            const registro = buscarRegistro(producto, campo('id_registro')?.value);
            asignarDato('pais', producto.pais);
            asignarDato('fabricante', producto.fabricante);
            asignarDato('tipo', producto.tipo);
            asignarDato('vigencia', fechaParaMostrar(registro?.fecha_vigencia));
            asignarDato('codigo_registro', registro?.codigo);
            dibujarIngredientes(producto);
            detalle.hidden = false;
            actualizarDatosPresentacion();
        }

        function actualizarDatosPresentacion() {
            const detalle = modal?.querySelector('[data-despacho-detalle-presentacion]');
            if (!detalle) return;
            const producto = productoSeleccionado();
            const presentacion = buscarPresentacion(producto, campo('id_presentacion')?.value);
            if (!presentacion) {
                detalle.hidden = true;
                ['tipo_presentacion', 'cantidad_presentacion', 'unidad_presentacion', 'descripcion_presentacion']
                    .forEach((nombre) => asignarDato(nombre));
                return;
            }

            asignarDato('tipo_presentacion', presentacion.tipo || 'Sin especificar');
            asignarDato('cantidad_presentacion', presentacion.cantidad ?? '');
            asignarDato('unidad_presentacion', formatearUnidadPresentacion(presentacion.unidad));
            asignarDato('descripcion_presentacion', presentacion.descripcion || '');
            detalle.hidden = false;
        }

        function limpiarError(raiz) {
            const error = raiz?.querySelector('[data-despacho-error-requisito]');
            if (!error) return;
            error.textContent = '';
            error.hidden = true;
        }

        function mostrarError(raiz, mensaje) {
            const error = raiz?.querySelector('[data-despacho-error-requisito]');
            if (!error) return;
            error.textContent = mensaje;
            error.hidden = false;
        }

        function mostrarErrorCaptura(mensaje) {
            const error = modal?.querySelector('[data-despacho-error-captura]');
            if (!error) return;
            error.textContent = mensaje;
            error.hidden = false;
        }

        function limpiarCaptura() {
            camposFila.forEach((nombre) => {
                const input = campo(nombre);
                if (input) input.value = '';
            });
            if (campo('id_presentacion')) campo('id_presentacion').disabled = true;
            llenarProductos();
            llenarPresentaciones(null);
            llenarUnidades();
            actualizarDatosProducto();
            const error = modal?.querySelector('[data-despacho-error-captura]');
            if (error) {
                error.textContent = '';
                error.hidden = true;
            }
            filaEnEdicion = null;
            const cancelar = modal?.querySelector('[data-despacho-cancelar-edicion]');
            const agregar = modal?.querySelector('[data-despacho-agregar]');
            if (cancelar) cancelar.hidden = true;
            if (agregar) agregar.textContent = 'Agregar producto a la tabla';
        }

        function prepararEdicion(indice) {
            const fila = raizActual?.__filasDespacho?.[indice];
            if (!fila || !raizActual) return;

            llenarProductos(fila.id_producto);
            const producto = buscarProducto(raizActual, fila.id_producto);
            llenarPresentaciones(producto, fila.id_presentacion);
            llenarRegistros(producto, fila.id_presentacion, fila.id_registro);
            llenarUnidades(fila.id_unidad_importacion);
            camposFila.forEach((nombre) => {
                const input = campo(nombre);
                if (input) input.value = fila[nombre] ?? '';
            });
            actualizarDatosProducto();
            limpiarErrorCaptura();
            filaEnEdicion = indice;
            modal?.querySelector('[data-despacho-cancelar-edicion]')?.removeAttribute('hidden');
            const agregar = modal?.querySelector('[data-despacho-agregar]');
            if (agregar) agregar.textContent = 'Guardar cambios';
            modal?.querySelector('[data-despacho-selector="id_producto"] [data-despacho-toggle]')?.focus();
        }

        function limpiarErrorCaptura() {
            const error = modal?.querySelector('[data-despacho-error-captura]');
            if (error) {
                error.textContent = '';
                error.hidden = true;
            }
        }

        function limpiarErrorUnidad() {
            const error = modalUnidad?.querySelector('[data-despacho-unidad-error]');
            if (!error) return;
            error.textContent = '';
            error.hidden = true;
        }

        function mostrarErrorUnidad(mensaje) {
            const error = modalUnidad?.querySelector('[data-despacho-unidad-error]');
            if (!error) return;
            error.textContent = mensaje;
            error.hidden = false;
        }

        function abrirModalUnidad() {
            if (!modalUnidad) return;
            const selector = modal?.querySelector('[data-despacho-selector="id_unidad_importacion"]');
            const menu = selector?.querySelector('[data-despacho-menu]');
            const toggle = selector?.querySelector('[data-despacho-toggle]');
            if (menu) menu.hidden = true;
            selector?.classList.remove('is-open');
            toggle?.setAttribute('aria-expanded', 'false');

            const nombre = modalUnidad.querySelector('[data-despacho-unidad-nombre]');
            const abreviatura = modalUnidad.querySelector('[data-despacho-unidad-abreviatura]');
            if (nombre) nombre.value = '';
            if (abreviatura) abreviatura.value = '';
            limpiarErrorUnidad();
            modalUnidad.hidden = false;
            modalUnidad.querySelector('[role="dialog"]')?.focus();
            requestAnimationFrame(() => nombre?.focus());
        }

        function cerrarModalUnidad() {
            if (!modalUnidad || modalUnidad.hidden) return;
            modalUnidad.hidden = true;
            limpiarErrorUnidad();
            modal?.querySelector('[data-despacho-abrir-unidad]')?.focus();
        }

        function guardarUnidadTemporal() {
            const nombreInput = modalUnidad?.querySelector('[data-despacho-unidad-nombre]');
            const abreviaturaInput = modalUnidad?.querySelector('[data-despacho-unidad-abreviatura]');
            const nombre = String(nombreInput?.value ?? '').trim();
            const abreviatura = String(abreviaturaInput?.value ?? '').trim();
            limpiarErrorUnidad();

            if (!nombre) {
                mostrarErrorUnidad('Ingrese el nombre de la unidad.');
                nombreInput?.focus();
                return;
            }

            const nombreNormalizado = normalizarBusqueda(nombre);
            if (unidadesImportacion.some((unidad) => normalizarBusqueda(unidad.nombre) === nombreNormalizado)) {
                mostrarErrorUnidad('Ya existe una unidad con ese nombre. Selecciónela de la lista.');
                nombreInput?.focus();
                return;
            }

            if (abreviatura && unidadesImportacion.some((unidad) =>
                normalizarBusqueda(unidad.abreviatura) === normalizarBusqueda(abreviatura)
            )) {
                mostrarErrorUnidad('La abreviatura ya está registrada para otra unidad.');
                abreviaturaInput?.focus();
                return;
            }

            const id = `TEMP-${Date.now()}-${Math.floor(Math.random() * 100000)}`;
            unidadesImportacion.push({ id, nombre, abreviatura, temporal: true });
            llenarUnidades(id);
            cerrarModalUnidad();
        }

        function leerCaptura() {
            const fila = {};
            for (const nombre of camposFila) {
                const input = campo(nombre);
                // El registro se completa desde los datos del producto y puede no existir.
                if (nombre === 'id_registro') {
                    fila[nombre] = input?.value.trim() || '';
                    continue;
                }

                if (!input || input.disabled) {
                    mostrarErrorCaptura(
                        'Seleccione un producto y una presentación para cargar sus datos.'
                    );
                    const selector = input?.closest('[data-despacho-selector]');
                    selector?.querySelector('[data-despacho-toggle]')?.focus();
                    return null;
                }

                if (!input.value.trim() || !input.checkValidity()) {
                    mostrarErrorCaptura(
                        camposImportacionObligatorios.includes(nombre)
                            ? 'Complete todos los campos de Datos de importación.'
                            : 'Seleccione un producto y una presentación para cargar sus datos.'
                    );
                    const selector = input.closest('[data-despacho-selector]');
                    if (selector) selector.querySelector('[data-despacho-toggle]')?.focus();
                    else input.reportValidity();
                    return null;
                }
                fila[nombre] = input.value.trim();
            }

            const unidadTemporal = unidadesImportacion.find((unidad) =>
                String(unidad.id) === String(fila.id_unidad_importacion) && unidad.temporal
            );
            if (unidadTemporal) {
                fila.unidad_importacion_temporal_nombre = unidadTemporal.nombre;
                fila.unidad_importacion_temporal_abreviatura = unidadTemporal.abreviatura || '';
            }

            limpiarErrorCaptura();
            return fila;
        }

        function textoFila(raiz, fila) {
            const producto = buscarProducto(raiz, fila.id_producto);
            const presentacion = buscarPresentacion(producto, fila.id_presentacion);
            const registro = buscarRegistro(producto, fila.id_registro);
            const unidad = unidadesImportacion.find((item) => String(item.id) === String(fila.id_unidad_importacion));
            return { producto, presentacion, registro, unidad };
        }

        function agregarInputOculto(contenedor, nombre, valor) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = nombre;
            input.value = String(valor ?? '');
            contenedor.appendChild(input);
        }

        function actualizarBotonAgregar(raiz, filas) {
            const cantidad = filas.length;
            const boton = raiz.querySelector('[data-despacho-abrir]');
            if (boton) boton.textContent = cantidad ? 'Agregar otro producto' : 'Agregar producto';
        }

        function dibujarTabla(raiz) {
            if (!raiz) return;
            const cuerpo = raiz.querySelector('[data-despacho-filas]');
            if (!cuerpo) return;
            const filas = raiz.__filasDespacho || [];
            cuerpo.replaceChildren();

            if (filas.length === 0) {
                const filaVacia = document.createElement('tr');
                filaVacia.innerHTML = '<td class="despacho-tabla-vacia" colspan="8">Todavía no agregó productos al despacho.</td>';
                cuerpo.appendChild(filaVacia);
                return;
            }

            filas.forEach((fila, indice) => {
                const { producto, presentacion, registro, unidad } = textoFila(raiz, fila);
                const tr = document.createElement('tr');
                const ingredientesTexto = (producto?.ingredientes || [])
                    .map((ingrediente) => {
                        const nombre = valorVisible(ingrediente.nombre);
                        const porcentaje = valorVisible(ingrediente.porcentaje);
                        const porcentajeVisible = porcentaje ? formatearPorcentajeIngrediente(porcentaje) : '';
                        if (nombre && porcentajeVisible) return `${nombre} (${porcentajeVisible}%)`;
                        return nombre || (porcentajeVisible ? `${porcentajeVisible}%` : '');
                    })
                    .filter(Boolean)
                    .join(', ');
                const unidadTexto = formatearUnidad(unidad?.nombre, unidad?.abreviatura);
                tr.innerHTML = `
                    <td>${indice + 1}</td>
                    <td><strong>${escapar(valorVisible(producto?.nombre))}</strong>${lineaSecundaria('País', producto?.pais)}${lineaSecundaria('Fabricante', producto?.fabricante)}${lineaSecundaria('Tipo', producto?.tipo)}${lineaSecundaria('Ingredientes', ingredientesTexto)}</td>
                    <td><strong>${escapar(valorVisible(presentacion?.tipo))}</strong>${lineaSecundaria('Cantidad', presentacion?.cantidad)}${lineaSecundaria('Unidad', formatearUnidadPresentacion(presentacion?.unidad))}${lineaSecundaria('Descripción', presentacion?.descripcion)}</td>
                    <td>${escapar(valorVisible(registro?.codigo))}${lineaSecundaria('Vigencia', fechaParaMostrar(registro?.fecha_vigencia))}</td>
                    <td>${escapar(fila.numero_factura)}<span class="despacho-celda-secundaria">${escapar(fechaParaMostrar(fila.fecha_factura))}</span></td>
                    <td>${escapar(fila.numero_lote)}</td>
                    <td>${escapar(fila.cantidad_total)} ${escapar(unidadTexto)}<span class="despacho-celda-secundaria">Partida arancelaria: ${escapar(fila.partida_arancelaria)}</span></td>
                    <td><div class="despacho-celda-acciones"><button type="button" data-despacho-editar="${indice}">Editar</button><button type="button" data-despacho-quitar="${indice}">Quitar</button></div></td>
                `;
                cuerpo.appendChild(tr);
            });
        }

        function dibujarFilas(raiz) {
            if (!raiz) return;
            const ocultos = raiz.querySelector('[data-despacho-ocultos]');
            if (!ocultos) return;

            const filas = filasPorAsignacion.get(String(raiz.dataset.asignacionId)) || [];
            raiz.__filasDespacho = filas;
            ocultos.replaceChildren();
            actualizarBotonAgregar(raiz, filas);

            filas.forEach((fila, indice) => {
                Object.entries(fila).forEach(([nombre, valor]) => {
                    agregarInputOculto(
                        ocultos,
                        `requisitos_certificados[${raiz.dataset.indiceRequisito}][formulario_despacho][lineas][${indice}][${nombre}]`,
                        valor
                    );
                });
            });

            limpiarError(raiz);
            dibujarTabla(raiz);
            document.dispatchEvent(new CustomEvent('despacho:actualizado'));
        }

        function abrirModal(raiz) {
            if (!modal || !raiz) return;
            raizActual = raiz;
            filaEnEdicion = null;
            limpiarCaptura();
            modal.hidden = false;
            document.body.classList.add('overflow-hidden');
            modal.querySelector('[data-despacho-panel]')?.focus();
        }

        function cerrarModal() {
            if (!modal) return;
            cerrarModalUnidad();
            const botonAbrir = raizActual?.querySelector('[data-despacho-abrir]');
            modal.hidden = true;
            document.body.classList.remove('overflow-hidden');
            raizActual = null;
            filaEnEdicion = null;
            botonAbrir?.focus();
        }

        function guardarFila() {
            if (!raizActual) return;
            const fila = leerCaptura();
            if (!fila) return;

            const filas = raizActual.__filasDespacho || [];
            if (filaEnEdicion === null) {
                filas.push(fila);
            } else {
                filas[filaEnEdicion] = fila;
            }
            filasPorAsignacion.set(String(raizActual.dataset.asignacionId), filas);
            dibujarFilas(raizActual);
            cerrarModal();
        }

        function preparar(raiz) {
            if (!raiz) return;
            const filas = filasIniciales(raiz.dataset.asignacionId);
            raiz.__filasDespacho = filas;
            filasPorAsignacion.set(String(raiz.dataset.asignacionId), filas);
            actualizarBotonAgregar(raiz, filas);
            raiz.querySelector('[data-despacho-abrir]')?.addEventListener('click', () => abrirModal(raiz));
            raiz.addEventListener('click', (evento) => {
                const objetivo = evento.target instanceof Element ? evento.target : evento.target?.parentElement;
                const editar = objetivo?.closest('[data-despacho-editar]');
                if (editar) {
                    abrirModal(raiz);
                    prepararEdicion(Number(editar.dataset.despachoEditar));
                    return;
                }

                const quitar = objetivo?.closest('[data-despacho-quitar]');
                if (quitar) {
                    const filasActuales = raiz.__filasDespacho || [];
                    filasActuales.splice(Number(quitar.dataset.despachoQuitar), 1);
                    filasPorAsignacion.set(String(raiz.dataset.asignacionId), filasActuales);
                    dibujarFilas(raiz);
                }
            });
            dibujarFilas(raiz);
        }

        function inicializar() {
            ['id_producto', 'id_presentacion', 'id_unidad_importacion'].forEach(inicializarSelectorVisual);
            modal?.querySelectorAll('[data-despacho-cerrar]').forEach((boton) => boton.addEventListener('click', cerrarModal));
            modal?.querySelector('[data-despacho-abrir-unidad]')?.addEventListener('click', abrirModalUnidad);
            modal?.querySelectorAll('[data-despacho-cerrar-unidad]').forEach((boton) => boton.addEventListener('click', cerrarModalUnidad));
            modal?.querySelector('[data-despacho-guardar-unidad]')?.addEventListener('click', guardarUnidadTemporal);
            modalUnidad?.addEventListener('click', (evento) => {
                if (evento.target === modalUnidad) cerrarModalUnidad();
            });
            modal?.querySelector('[data-despacho-agregar]')?.addEventListener('click', guardarFila);
            modal?.querySelector('[data-despacho-cancelar-edicion]')?.addEventListener('click', limpiarCaptura);

            modal?.querySelector('[data-despacho-campo="id_producto"]')?.addEventListener('change', () => {
                const producto = productoSeleccionado();
                llenarPresentaciones(producto);
                llenarRegistros(producto);
                actualizarDatosProducto();
            });
            modal?.querySelector('[data-despacho-campo="id_presentacion"]')?.addEventListener('change', () => {
                const producto = productoSeleccionado();
                llenarRegistros(producto, campo('id_presentacion')?.value, campo('id_registro')?.value);
                actualizarDatosProducto();
            });
            modal?.addEventListener('click', (evento) => {
                if (evento.target === modal) cerrarModal();
            });
            document.addEventListener('click', (evento) => {
                modal?.querySelectorAll('[data-despacho-selector]').forEach((selector) => {
                    if (!selector.contains(evento.target)) {
                        const menu = selector.querySelector('[data-despacho-menu]');
                        const boton = selector.querySelector('[data-despacho-toggle]');
                        if (menu) menu.hidden = true;
                        selector.classList.remove('is-open');
                        boton?.setAttribute('aria-expanded', 'false');
                    }
                });
            });

            document.addEventListener('keydown', (evento) => {
                if (evento.key !== 'Escape') return;
                if (modalUnidad && !modalUnidad.hidden) {
                    cerrarModalUnidad();
                    evento.stopPropagation();
                    return;
                }
                if (modal && !modal.hidden) cerrarModal();
            });
            document.getElementById('form_id_persona_beneficiario')?.addEventListener('change', () => filasPorAsignacion.clear());
        }

        inicializar();
        return { render, preparar, abrir: abrirModal, dibujarFilas, mostrarError, limpiarError };
    })();
</script>
