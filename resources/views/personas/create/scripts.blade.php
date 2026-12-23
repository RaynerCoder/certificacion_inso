 {{-- TOM SELECT - BUSCADOR DENTRO DEL MODAL --}}
 <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
 <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

 {{-- ESTILOS PARA TOM SELECT - BUSCADOR DENTRO DEL MODAL --}}
 <style>
     .ts-wrapper.single .ts-control {
         min-height: 42px !important;
         height: 42px !important;

         display: flex !important;
         align-items: center !important;

         border-radius: 0.5rem !important;
         border: 1px solid #d1d5db !important;

         background: #fff !important;

         padding: 0 0.75rem !important;

         box-shadow: none !important;
     }

     .ts-wrapper.single .ts-control input {
         margin: 0 !important;
         padding: 0 !important;

         height: auto !important;
         line-height: 1.25rem !important;

         font-size: 0.875rem !important;
         color: #374151 !important;
     }

     .ts-wrapper.single .ts-control .item {
         margin: 0 !important;
         padding: 0 !important;

         line-height: 1.25rem !important;

         font-size: 0.875rem !important;
         color: #374151 !important;

         display: flex !important;
         align-items: center !important;
     }

     .ts-wrapper.focus .ts-control {
         border-color: #9ca3af !important;
         box-shadow: 0 0 0 3px rgba(156, 163, 175, 0.15) !important;
     }

     .ts-dropdown {
         border-radius: 0.65rem !important;
         border: 1px solid #e5e7eb !important;

         overflow: hidden !important;

         box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08) !important;
     }

     .ts-dropdown .option {
         padding: 0.7rem 0.85rem !important;
         font-size: 0.875rem !important;
     }

     .ts-dropdown .active {
         background: #f3f4f6 !important;
         color: #111827 !important;
     }

     [data-territorio-responsable-niveles] .ts-wrapper {
         width: 100%;
     }
 </style>



 <!-- SCRIPT PARA TELEFONO -->
 <script>
     let indiceTelefono = 0;

     function normalizarEstadoTelefono(estado) {
         return ['ACTIVO', 'INACTIVO'].includes(estado) ? estado : 'ACTIVO';
     }

     function buscarCampoPersonaWizard(idCampo) {
         return document.getElementById(idCampo) || document.querySelector(`[name="${idCampo}"]`);
     }

     // Quita el mensaje bajo el campo, igual que al limpiar un error de validacion Laravel.
     function limpiarErrorCampoResponsable(idCampo) {
         const campo = buscarCampoPersonaWizard(idCampo);
         const error = document.querySelector(`[data-error-responsable="${idCampo}"]`);

         error?.remove();
         campo?.removeAttribute('aria-invalid');
     }

     // Busca la celda completa del campo para que el error no ocupe otra columna.
     function ubicarReferenciaErrorCampoResponsable(idCampo, campo) {
         const wrapperManual = document.querySelector(`[data-error-wrapper="${idCampo}"]`);

         if (wrapperManual) {
             return wrapperManual;
         }

         const wrapperWireUi = Array.from(document.querySelectorAll('[form-wrapper]'))
             .find(wrapper => wrapper.getAttribute('form-wrapper') === idCampo);

         if (wrapperWireUi) {
             return wrapperWireUi;
         }

         if (campo.tomselect?.wrapper) {
             return campo.tomselect.wrapper;
         }

         return campo.parentElement || campo;
     }

     // Muestra el error debajo del input/select usando el mismo criterio visual de Laravel.
     function mostrarErrorCampoResponsable(idCampo, mensaje) {
         const campo = buscarCampoPersonaWizard(idCampo);

         if (!campo) return null;

         limpiarErrorCampoResponsable(idCampo);

         const referencia = ubicarReferenciaErrorCampoResponsable(idCampo, campo);
         const error = document.createElement('p');

         campo.setAttribute('aria-invalid', 'true');
         error.dataset.errorResponsable = idCampo;
         error.className = 'mt-2 text-sm text-red-600';
         error.textContent = mensaje;

         referencia.appendChild(error);

         return campo;
     }

     // Valida un campo requerido del modal y devuelve el primer campo con error.
     function validarCampoResponsable(idCampo, valor, mensaje, primerCampoError = null) {
         limpiarErrorCampoResponsable(idCampo);

         if (String(valor || '').trim() !== '') {
             return primerCampoError;
         }

         const campoConError = mostrarErrorCampoResponsable(idCampo, mensaje);

         return primerCampoError || campoConError;
     }

     // Lleva al usuario al control visible, incluso cuando el valor real vive en un select oculto.
     function enfocarPrimerErrorResponsable(campo) {
         if (!campo) return;

         let controlVisible = campo;

         if (campo.id === 'nuevo_id_territorio') {
             const niveles = Array.from(document.querySelectorAll(
                 '[data-territorio-responsable-niveles] .territorio-responsable-select'
             ));
             const ultimoNivel = niveles.length ? niveles[niveles.length - 1] : null;

             controlVisible = ultimoNivel?.tomselect?.control_input
                 || ultimoNivel
                 || document.getElementById('buscadorPaisResponsable');
         } else if (campo.tomselect?.control_input) {
             controlVisible = campo.tomselect.control_input;
         }

         const referencia = ubicarReferenciaErrorCampoResponsable(campo.id, campo);
         referencia?.scrollIntoView?.({ behavior: 'smooth', block: 'center' });

         setTimeout(() => controlVisible?.focus?.(), 250);
     }

     // Limpia todos los errores inline del modal de responsable.
     function limpiarErroresResponsableModal() {
         document.querySelectorAll('[data-error-responsable]').forEach(error => {
             limpiarErrorCampoResponsable(error.dataset.errorResponsable);
         });
     }

     // Reutiliza el mismo estilo de error bajo el campo para listas dinamicas del formulario.
     function mostrarErrorCampoPersonaWizard(idCampo, mensaje) {
         return mostrarErrorCampoResponsable(idCampo, mensaje);
     }

     function limpiarErrorCampoPersonaWizard(idCampo) {
         limpiarErrorCampoResponsable(idCampo);
     }

     // El tipo de registro se elige con tarjetas visibles; el select real esta oculto.
     // Por eso el mensaje se coloca debajo de las tarjetas, alineado al mismo ancho visual.
     function mostrarErrorTipoRegistroPersonaWizard(mensaje) {
         limpiarErrorCampoPersonaWizard('tipo_registro');

         const contenedorTipos = document.querySelector('.persona-type-tabs');
         const error = document.createElement('p');

         document.getElementById('tipo_registro')?.setAttribute('aria-invalid', 'true');

         error.dataset.errorResponsable = 'tipo_registro';
         error.className = 'persona-type-error';
         error.textContent = mensaje;

         contenedorTipos?.insertAdjacentElement('afterend', error);

         return document.getElementById('tipo_registro');
     }

     function agregarTelefonoPersona(idTelefono = '') {
         const numeroInput = document.getElementById('numeroTelefono');
         const estadoInput = document.getElementById('estadoTelefono');
         const lista = document.getElementById('listaTelefonosPersona');

         const numero = numeroInput.value.trim();
         const estado = normalizarEstadoTelefono(estadoInput.value);

         if (numero === '') {
             mostrarErrorCampoPersonaWizard('numeroTelefono', 'Ingrese el número de teléfono.');
             return;
         }

         limpiarErrorCampoPersonaWizard('numeroTelefono');

         document.getElementById('mensajeSinTelefonos')?.remove();

         const item = document.createElement('div');

         item.className =
             'telefono-agregado inline-flex items-center gap-2 px-3 py-2 rounded-full bg-white border border-gray-200 shadow-sm text-sm';

         item.innerHTML = `
            <span class="font-medium text-gray-700">
                ${numero}
            </span>

            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                ${estado}
            </span>

            <button type="button"
                onclick="quitarTelefonoPersona(this)"
                class="text-red-500 hover:text-red-700 text-base font-bold leading-none">
                ×
            </button>

            <input type="hidden"
                name="telefonos[${indiceTelefono}][numero]"
                value="${numero}">

            <input type="hidden"
                name="telefonos[${indiceTelefono}][estado]"
                value="${estado}">

            ${idTelefono ? `
                <input type="hidden"
                    name="telefonos[${indiceTelefono}][id]"
                    value="${idTelefono}">
            ` : ''}
        `;

         lista.appendChild(item);

         numeroInput.value = '';
         estadoInput.value = 'ACTIVO';

         indiceTelefono++;
         refrescarResumenSiEstaEnRevisionPersonaWizard();
     }

     function quitarTelefonoPersona(boton) {
         boton.closest('.telefono-agregado').remove();

         const lista = document.getElementById('listaTelefonosPersona');

         if (lista.children.length === 0) {
             lista.innerHTML = `
                <span id="mensajeSinTelefonos" class="text-sm text-gray-500">
                    Todavía no se agregaron teléfonos.
                </span>
            `;
         }

         refrescarResumenSiEstaEnRevisionPersonaWizard();
     }
 </script>
 <!-- SCRIPT MAPA -->
 <script>
     let mapa = L.map('map').setView([-16.5000, -68.1500], 13);

     L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
         attribution: 'OpenStreetMap'
     }).addTo(mapa);

     let marcador = L.marker([-16.5000, -68.1500], {
         draggable: true
     }).addTo(mapa);

     marcador.on('dragend', function(event) {

         const posicion = event.target.getLatLng();

         document.getElementById('form_latitud').value = posicion.lat.toFixed(6);

         document.getElementById('form_longitud').value = posicion.lng.toFixed(6);
     });
 </script>

 <!-- SCRIPT TIPO REGISTRO -->
 <script>
     const tipoRegistro = document.getElementById('tipo_registro');
     const seccionNatural = document.getElementById('seccion_natural');
     const seccionEmpresa = document.getElementById('seccion_empresa');
     const seccionRubros = document.getElementById('seccion_rubros');
     const seccionResponsables = document.getElementById('seccion_responsables');
     const accionResponsablesWizard = document.getElementById('accion_responsables_wizard');
     const bloqueRubrosWizard = document.getElementById('bloque_rubros_wizard');
     const bloqueResponsablesWizard = document.getElementById('bloque_responsables_wizard');
     let tipoRegistroAnterior = tipoRegistro?.value || '';

     // Limpia el mensaje visual de error cuando el usuario corrige un campo.
     function limpiarErrorVisualCampo(campo) {
         if (!campo) return;

         campo.removeAttribute('aria-invalid');
         campo.classList.remove('border-red-500', 'border-red-600', 'ring-red-500');

         const contenedor = campo.closest('label, div') || campo.parentElement;
         const posiblesErrores = [
             campo.nextElementSibling,
             contenedor?.querySelector('[role="alert"]'),
             contenedor?.querySelector('.text-red-500'),
             contenedor?.querySelector('.text-red-600'),
             contenedor?.querySelector('.text-negative-500'),
             contenedor?.querySelector('.text-negative-600'),
         ].filter(Boolean);

         posiblesErrores.forEach(error => {
             const texto = error.textContent?.trim() || '';

             if (texto !== '') {
                 error.remove();
             }
         });
     }

     // Limpia un campo y dispara eventos para que WireUI/JS actualicen su estado.
     function limpiarCampoPersonaWizard(name) {
         const campo = document.querySelector(`[name="${name}"]`);

         if (!campo) return;

         campo.value = '';
         campo.setAttribute('value', '');
         campo.dispatchEvent(new Event('input', { bubbles: true }));
         campo.dispatchEvent(new Event('change', { bubbles: true }));
         limpiarErrorVisualCampo(campo);
     }

     // Restaura una lista dinamica a su mensaje inicial y elimina inputs hidden viejos.
     function limpiarListaDinamicaPersonaWizard(selectorLista, selectorItems, mensajeId, mensajeTexto) {
         document.querySelectorAll(selectorItems).forEach(item => item.remove());

         const lista = document.querySelector(selectorLista);

         if (lista) {
             lista.innerHTML = `
                <span id="${mensajeId}" class="text-sm text-gray-500">
                    ${mensajeTexto}
                </span>
            `;
         }
     }

     // Limpia los datos generales porque al cambiar el tipo se inicia un registro distinto.
     function limpiarDatosGeneralesPersonaWizard() {
         [
             'form_domicilio',
             'form_nit',
             'form_correo',
             'form_id_territorio',
             'form_usuario_name',
             'form_usuario_email',
             'form_usuario_password'
         ].forEach(name => limpiarCampoPersonaWizard(name));

         // Al iniciar otro registro, los datos de cuenta vuelven a poder autocompletarse.
         ['form_usuario_name', 'form_usuario_email'].forEach(nombreCampo => {
             const campoCuenta = document.querySelector(`[name="${nombreCampo}"]`);
             if (campoCuenta) {
                 campoCuenta.dataset.manual = '0';
             }
         });

         sincronizarCuentaUsuarioPersona(false);

         const estadoPersona = document.querySelector('[name="form_estado"]');
         if (estadoPersona) {
             estadoPersona.value = 'ACTIVO';
             estadoPersona.dispatchEvent(new Event('change', { bubbles: true }));
             limpiarErrorVisualCampo(estadoPersona);
         }
     }

     // Limpia telefonos porque son contactos del registro anterior.
     function limpiarTelefonosPersonaWizard() {
         limpiarCampoPersonaWizard('numeroTelefono');

         const estadoTelefono = document.getElementById('estadoTelefono');
         if (estadoTelefono) {
             estadoTelefono.value = 'ACTIVO';
         }

         limpiarListaDinamicaPersonaWizard(
             '#listaTelefonosPersona',
             '.telefono-agregado',
             'mensajeSinTelefonos',
             'Todavía no se agregaron teléfonos.'
         );

         if (typeof indiceTelefono !== 'undefined') {
             indiceTelefono = 0;
         }
     }

     // Limpia todo lo que pertenece al tipo anterior, dejando solamente el nuevo tipo seleccionado.
     function limpiarDatosPorCambioTipoPersonaWizard() {
         limpiarDatosGeneralesPersonaWizard();
         limpiarTelefonosPersonaWizard();
         limpiarSeccionNatural();
         limpiarSeccionEmpresa();
     }

     // Quita el error de un campo solo cuando ya tiene un valor corregido.
     function limpiarErrorSiCampoCorregido(campo) {
         if (!campo || !campo.name || campo.name === '_token') return;
         if (campo.type === 'file') return;

         const tieneValor = campo.type === 'checkbox' || campo.type === 'radio'
             ? campo.checked
             : String(campo.value || '').trim() !== '';

         if (tieneValor) {
             limpiarErrorVisualCampo(campo);
             limpiarErrorCampoPersonaWizard(campo.id || campo.name);
         }
     }

     function limpiarSeccionNatural() {

         const campos = [
             'form_nombres',
             'form_apellido_paterno',
             'form_apellido_materno',
             'form_apellido_casado',
             'form_ci',
             'form_complemento',
             'form_expedido',
             'form_fecha_nacimiento',
             'form_genero',
             'form_id_ocupacion'
         ];

         campos.forEach(name => {
             limpiarCampoPersonaWizard(name);
         });

         limpiarRubrosPersonaWizard();
     }

     function limpiarSeccionEmpresa() {

         const campos = [
             'form_id_tipo_empresa',
             'form_razon_social',
             'form_matricula',
             'form_latitud',
             'form_longitud',
             'form_estado_empresa'
         ];

         campos.forEach(name => {
             limpiarCampoPersonaWizard(name);
         });

         // Deja el estado inicial de empresa con el valor usado por la base de datos.
         const estadoEmpresa = document.querySelector('[name="form_estado_empresa"]');
         if (estadoEmpresa) {
             estadoEmpresa.value = 'ACTIVO';
         }

         mapa.setView([-16.5000, -68.1500], 13);

         marcador.setLatLng([-16.5000, -68.1500]);

         limpiarListaDinamicaPersonaWizard(
             '#listaResponsablesEmpresa',
             '.responsable-agregado',
             'mensajeSinResponsables',
             'Todavía no se registró un responsable.'
         );

         if (typeof indiceResponsable !== 'undefined') {
             indiceResponsable = 0;
         }
     }

     function deshabilitarCampos(selector) {
         document.querySelectorAll(`${selector} input, ${selector} select, ${selector} textarea`)
             .forEach(campo => {
                 campo.disabled = true;
             });
     }

     function habilitarCampos(selector) {
         document.querySelectorAll(`${selector} input, ${selector} select, ${selector} textarea`)
             .forEach(campo => {
                 campo.disabled = false;
             });
     }


     function cambiarTipoRegistro(limpiarDatosIncompatibles = false) {
         seccionNatural.classList.add('hidden');
         seccionEmpresa.classList.add('hidden');
         seccionRubros.classList.add('hidden');
         seccionResponsables.classList.add('hidden');
         accionResponsablesWizard?.classList.add('hidden');
         accionResponsablesWizard?.classList.remove('is-visible');
         bloqueRubrosWizard?.classList.add('hidden');
         bloqueResponsablesWizard?.classList.add('hidden');

         deshabilitarCampos('#seccion_natural');
         deshabilitarCampos('#seccion_empresa');
         deshabilitarCampos('#seccion_rubros');
         deshabilitarCampos('#seccion_responsables');

         if (tipoRegistro.value === 'NATURAL') {
             if (limpiarDatosIncompatibles) {
                 limpiarDatosPorCambioTipoPersonaWizard();
             }

             seccionNatural.classList.remove('hidden');
             seccionRubros.classList.remove('hidden');
             bloqueRubrosWizard?.classList.remove('hidden');

             habilitarCampos('#seccion_natural');
             habilitarCampos('#seccion_rubros');
         }

         if (tipoRegistro.value === 'EMPRESA') {
             if (limpiarDatosIncompatibles) {
                 limpiarDatosPorCambioTipoPersonaWizard();
             }

            seccionEmpresa.classList.remove('hidden');
            seccionRubros.classList.remove('hidden');
            seccionResponsables.classList.remove('hidden');
            bloqueRubrosWizard?.classList.remove('hidden');
            bloqueResponsablesWizard?.classList.remove('hidden');
            accionResponsablesWizard?.classList.remove('hidden');
            accionResponsablesWizard?.classList.add('is-visible');

            habilitarCampos('#seccion_empresa');
            habilitarCampos('#seccion_rubros');
            habilitarCampos('#seccion_responsables');

             setTimeout(() => {
                 mapa.invalidateSize();
             }, 200);
         }
     }

     tipoRegistro.addEventListener('change', () => {
         const tipoNuevo = tipoRegistro.value || '';
         const cambioReal = Boolean(tipoRegistroAnterior && tipoRegistroAnterior !== tipoNuevo);

         cambiarTipoRegistro(cambioReal);
         tipoRegistroAnterior = tipoNuevo;
     });

     cambiarTipoRegistro();
 </script>


 <!-- SCRIPT FORMULARIO POR PASOS
      Controla las burbujas, el avance/retroceso y el borrador local.
     No cambia rutas; el guardado real en base de datos ocurre solo al presionar "Guardar registro" al final. -->
 <script>
     // Indice del paso visible actualmente.
     let pasoPersonaActual = 0;
     let pasoPersonaRestaurado = 0;

     // Elementos principales del wizard.
     const pasosPersona = Array.from(document.querySelectorAll('.wizard-persona-step'));
     const burbujasPersona = Array.from(document.querySelectorAll('.paso-burbuja'));
     const btnPasoAnterior = document.getElementById('btnPasoAnterior');
     const btnPasoSiguiente = document.getElementById('btnPasoSiguiente');
     const btnGuardarBorrador = document.getElementById('btnGuardarBorrador');
     const btnGuardarRegistro = document.getElementById('btnGuardarRegistro');
     const ayudaPersonaWizard = document.getElementById('ayudaPersonaWizard');
     const estadoBorrador = document.getElementById('estadoBorrador');
     const resumenPersonaWizard = document.getElementById('resumenPersonaWizard');
     const formPersonaWizard = document.getElementById('formPersonaWizard');
     const botonesTipoRapido = Array.from(document.querySelectorAll('.tipo-rapido'));
     const tituloPasoWizard = document.getElementById('tituloPasoWizard');
     const subtituloPasoWizard = document.getElementById('subtituloPasoWizard');
     const etiquetaTipoWizard = document.getElementById('etiquetaTipoWizard');
     const estadoEnvioPersona = document.getElementById('estadoEnvioPersona');
     const erroresPersonaWizard = @json($errors->getBag('default')->keys());
     const telefonosOldPersonaWizard = @json(old('telefonos', []));
     const responsablesOldPersonaWizard = @json(old('responsables', []));
     let avisoTipoRegistroPersonaMostrado = false;

     // Modo del formulario: create guarda borrador local, edit trabaja con datos ya registrados.
     const esModoEdicionPersona = formPersonaWizard?.dataset.modoFormulario === 'edit';
     const tieneErroresServidorPersona = formPersonaWizard?.dataset.tieneErrores === '1';
     const claveBorradorPersona = esModoEdicionPersona
         ? `certificador.personas.edit.${formPersonaWizard?.dataset.personaId || 'registro'}`
         : 'certificador.personas.create.borrador';

     // Items del panel lateral de progreso.
     const progresoPersonaWizard = {
         tipo: document.getElementById('progresoTipo'),
         generales: document.getElementById('progresoGenerales'),
         especificos: document.getElementById('progresoEspecificos'),
         telefonos: document.getElementById('progresoTelefonos'),
         complementos: document.getElementById('progresoComplementos'),
         cuenta: document.getElementById('progresoCuentaUsuario'),
     };

     // Mensajes de ayuda que aparecen debajo del formulario.
     const ayudasPorPasoPersona = [
         'Seleccione si registrara una persona natural o una empresa.',
         'Complete los datos generales comunes de la persona.',
         'Complete los datos específicos según el tipo registro seleccionado.',
         '',
         //'Agregue teléfonos y complementos: rubros para natural o responsables para empresa.',
        'Revise el usuario, correo y rol. La contrasena puede escribirse o generarse al guardar.',
         'Revise los datos principales antes de guardar el registro.'
     ];

     // Titulos del panel principal: cambian con cada burbuja del wizard.
     const titulosPorPasoPersona = [
         {
             titulo: 'Tipo de registro',
             subtitulo: 'Elija si registrara una persona natural o una empresa.'
         },
         {
             titulo: 'Datos generales',
             subtitulo: 'Datos comunes para identificar a la persona.'
         },
         {
             titulo: 'Datos específicos',
             subtitulo: 'Formulario según el tipo seleccionado.'
         },
         {
             titulo: 'Complementos',
             subtitulo: 'Telefonos, rubros o responsables relacionados.'
         },
         {
             titulo: 'Cuenta de usuario',
             subtitulo: 'Credenciales de acceso para iniciar sesion y crear tramites.'
         },
         {
             titulo: 'Revisión del registro',
             subtitulo: 'Confirme la información antes de guardar.'
         }
     ];

     // Obtiene el valor de un campo por selector CSS.
     function valorPersonaWizard(selector) {
         const campo = document.querySelector(selector);
         return campo ? String(campo.value || '').trim() : '';
     }

     // Obtiene el texto visible de un select.
     function textoSelectPersonaWizard(selector) {
         const campo = document.querySelector(selector);
         if (!campo || campo.selectedIndex < 0) return '';

         return campo.options[campo.selectedIndex]?.text?.trim() || '';
     }

     function textoOcupacionPersonaWizard() {
         const campo = document.querySelector('[name="form_id_ocupacion"]');
         const seleccionada = opcionesOcupacionPersonaWizard
             .find(opcion => String(opcion.id) === String(campo?.value || ''));

         return seleccionada?.nombre || '';
     }

     function cargarOcupacionesPersonaWizard() {
         const catalogo = document.getElementById('catalogoOcupacionesPersona');

         if (!catalogo) return [];

         try {
             return JSON.parse(catalogo.textContent || '[]');
         } catch (error) {
             console.error('No se pudo cargar el catálogo de ocupaciones.', error);
             return [];
         }
     }

     function normalizarBusquedaOcupacionPersonaWizard(valor) {
         return String(valor ?? '')
             .normalize('NFD')
             .replace(/[\u0300-\u036f]/g, '')
             .toLowerCase()
             .trim();
     }

     const opcionesOcupacionPersonaWizard = cargarOcupacionesPersonaWizard();

     function renderizarOpcionesOcupacionPersonaWizard(filtro = '') {
         const lista = document.querySelector('[data-ocupacion-persona-resultados]');
         const idSeleccionado = document.getElementById('form_id_ocupacion')?.value || '';
         const textoFiltro = normalizarBusquedaOcupacionPersonaWizard(filtro);

         if (!lista) return;

         const resultados = opcionesOcupacionPersonaWizard
             .filter(opcion => {
                 const codigo = normalizarBusquedaOcupacionPersonaWizard(opcion.codigo);
                 const descripcion = normalizarBusquedaOcupacionPersonaWizard(opcion.descripcion);

                 return codigo.includes(textoFiltro) || descripcion.includes(textoFiltro);
             })
             .slice(0, 50);

         if (resultados.length === 0) {
             lista.innerHTML = '<div class="ocupacion-persona-vacio">No se encontraron ocupaciones.</div>';
             return;
         }

         lista.innerHTML = resultados.map(opcion => `
             <button type="button"
                 class="ocupacion-persona-opcion ${String(opcion.id) === String(idSeleccionado) ? 'is-selected' : ''}"
                 data-ocupacion-persona-id="${escaparHtmlPersonaWizard(opcion.id)}">
                 <span class="ocupacion-persona-codigo">${escaparHtmlPersonaWizard(opcion.codigo || '')}</span>
                 <span class="ocupacion-persona-descripcion">${escaparHtmlPersonaWizard(opcion.descripcion || '')}</span>
                 <span class="ocupacion-persona-check">
                     ${String(opcion.id) === String(idSeleccionado) ? '<i class="fa-solid fa-check"></i>' : ''}
                 </span>
             </button>
         `).join('');
     }

     function actualizarOcupacionPersonaWizard() {
         const campo = document.getElementById('form_id_ocupacion');
         const buscador = document.querySelector('[data-ocupacion-persona-buscar]');
         const botonLimpiar = document.querySelector('[data-ocupacion-persona-limpiar]');
         const seleccionada = opcionesOcupacionPersonaWizard
             .find(opcion => String(opcion.id) === String(campo?.value || ''));

         if (buscador) {
             buscador.value = seleccionada?.nombre || '';
         }

         botonLimpiar?.classList.toggle('is-visible', Boolean(seleccionada));
     }

     function seleccionarOcupacionPersonaWizard(idOcupacion) {
         const campo = document.getElementById('form_id_ocupacion');
         const contenedor = document.querySelector('[data-ocupacion-persona]');

         if (!campo) return;

         campo.value = idOcupacion;
         campo.dispatchEvent(new Event('change', { bubbles: true }));
         contenedor?.classList.remove('is-open');
         actualizarOcupacionPersonaWizard();
     }

     function cargarRolesCuentaPersonaWizard() {
         const selector = document.getElementById('form_id_role');

         if (!selector) return [];

         return Array.from(selector.options)
             .filter(opcion => opcion.value)
             .map(opcion => ({
                 id: opcion.value,
                 nombre: opcion.textContent.trim(),
             }));
     }

     const rolesCuentaPersonaWizard = cargarRolesCuentaPersonaWizard();

     function renderizarRolesCuentaPersonaWizard(filtro = '') {
         const lista = document.querySelector('[data-rol-cuenta-resultados]');
         const idSeleccionado = document.getElementById('form_id_role')?.value || '';
         const textoFiltro = normalizarBusquedaOcupacionPersonaWizard(filtro);

         if (!lista) return;

         const resultados = rolesCuentaPersonaWizard.filter(rol =>
             normalizarBusquedaOcupacionPersonaWizard(rol.nombre).includes(textoFiltro)
         );

         if (resultados.length === 0) {
             lista.innerHTML = '<div class="ocupacion-persona-vacio">No se encontraron roles.</div>';
             return;
         }

         lista.innerHTML = resultados.map(rol => `
             <button type="button"
                 class="ocupacion-persona-opcion rol-cuenta-opcion ${String(rol.id) === String(idSeleccionado) ? 'is-selected' : ''}"
                 data-rol-cuenta-id="${escaparHtmlPersonaWizard(rol.id)}">
                 <span class="ocupacion-persona-descripcion">${escaparHtmlPersonaWizard(rol.nombre)}</span>
                 <span class="ocupacion-persona-check">
                     ${String(rol.id) === String(idSeleccionado) ? '<i class="fa-solid fa-check"></i>' : ''}
                 </span>
             </button>
         `).join('');
     }

     function actualizarRolCuentaPersonaWizard() {
         const selector = document.getElementById('form_id_role');
         const buscador = document.querySelector('[data-rol-cuenta-buscar]');
         const botonLimpiar = document.querySelector('[data-rol-cuenta-limpiar]');
         const rolSeleccionado = rolesCuentaPersonaWizard
             .find(rol => String(rol.id) === String(selector?.value || ''));

         if (buscador) {
             buscador.value = rolSeleccionado?.nombre || '';
         }

         botonLimpiar?.classList.toggle('is-visible', Boolean(rolSeleccionado));
     }

     function seleccionarRolCuentaPersonaWizard(idRol) {
         const selector = document.getElementById('form_id_role');
         const contenedor = document.querySelector('[data-rol-cuenta]');

         if (!selector) return;

         selector.value = idRol;
         selector.dispatchEvent(new Event('change', { bubbles: true }));
         contenedor?.classList.remove('is-open');
         actualizarRolCuentaPersonaWizard();
     }

     // Escapa valores antes de ponerlos dentro del resumen HTML.
     function escaparHtmlPersonaWizard(valor) {
         return String(valor ?? '')
             .replaceAll('&', '&amp;')
             .replaceAll('<', '&lt;')
             .replaceAll('>', '&gt;')
             .replaceAll('"', '&quot;')
             .replaceAll("'", '&#039;');
     }

     // Crea una tarjeta pequeña para el resumen final.
     function itemResumenPersonaWizard(titulo, valor, anchoCompleto = false) {
         const texto = valor && String(valor).trim() !== '' ? valor : '-';
         const textoSeguro = escaparHtmlPersonaWizard(texto).replaceAll('\n', '<br>');

         return `
            <div class="persona-review-row ${anchoCompleto ? 'is-wide' : ''}">
                <dt>
                    ${escaparHtmlPersonaWizard(titulo)}
                </dt>
                <dd>
                    ${textoSeguro}
                </dd>
            </div>
         `;
     }

     // Agrupa varias filas en una seccion de revision para que el usuario lea por tema.
     function grupoResumenPersonaWizard(titulo, descripcion, items) {
         return `
            <section class="persona-review-section">
                <div class="persona-review-section-head">
                    <span class="persona-review-section-dot"></span>
                    <div>
                        <h4>${escaparHtmlPersonaWizard(titulo)}</h4>
                        <p>${escaparHtmlPersonaWizard(descripcion)}</p>
                    </div>
                </div>
                <div class="persona-review-list">
                    ${items.join('')}
                </div>
            </section>
         `;
     }

     // Construye una tabla para listas que pueden tener varios registros.
     function tablaResumenPersonaWizard(titulo, columnas, filas, mensajeVacio) {
         const encabezados = columnas
             .map(columna => `<th>${escaparHtmlPersonaWizard(columna)}</th>`)
             .join('');

         const filasHtml = filas.length
             ? filas.map(fila => `
                <tr>
                    ${fila.map(valor => `<td>${escaparHtmlPersonaWizard(valor || '-').replaceAll('\n', '<br>')}</td>`).join('')}
                </tr>
             `).join('')
             : `
                <tr>
                    <td colspan="${columnas.length}">${escaparHtmlPersonaWizard(mensajeVacio)}</td>
                </tr>
             `;

         return `
            <div class="persona-review-table-block">
                <h5>${escaparHtmlPersonaWizard(titulo)}</h5>
                <div class="persona-review-table-wrap">
                    <table class="persona-review-table">
                        <thead>
                            <tr>${encabezados}</tr>
                        </thead>
                        <tbody>${filasHtml}</tbody>
                    </table>
                </div>
            </div>
         `;
     }

     // Lee un input oculto dentro de una lista dinamica, por ejemplo telefonos[0][numero].
     function valorOcultoResumenPersonaWizard(contenedor, campo) {
         if (!contenedor) return '';

         const input = Array.from(contenedor.querySelectorAll('input[name]'))
             .find(elemento => elemento.name.endsWith(`[${campo}]`));

         return String(input?.value || '').trim();
     }

     // Devuelve el texto visible de una opcion cuando solo tenemos guardado su id.
     function textoSelectPorValorPersonaWizard(selector, valor) {
         const campo = document.querySelector(selector);
         if (!campo || !valor) return valor || '';

         const opcion = Array.from(campo.options || [])
             .find(item => String(item.value) === String(valor));

         return opcion?.text?.trim() || valor;
     }

     function rubrosSeleccionadosPersonaWizard() {
         return Array.from(document.getElementById('rubrosPersona')?.selectedOptions || []);
     }

     function renderRubrosPersonaWizard() {
         const lista = document.getElementById('rubrosPersonaLista');
         const seleccionados = rubrosSeleccionadosPersonaWizard();
         const resumen = document.getElementById('rubrosPersonaResumen');

         if (!lista) return;

         lista.innerHTML = '';

         if (resumen) {
             resumen.textContent = `Rubros seleccionados (${seleccionados.length})`;
         }

         if (seleccionados.length === 0) {
             lista.innerHTML = '<span id="rubrosPersonaVacio" class="text-sm text-slate-500">Todavía no se agregaron rubros.</span>';
             return;
         }

         seleccionados.forEach(option => {
             const item = document.createElement('span');
             item.className = 'persona-rubro-chip';
             item.innerHTML = `
                <span>${escaparHtmlPersonaWizard(option.textContent.trim())}</span>
                <button type="button" class="persona-rubro-chip-remove" data-quitar-rubro="${escaparHtmlPersonaWizard(option.value)}">x</button>
            `;
             lista.appendChild(item);
         });
     }

     function cerrarSelectorRubroPersonaWizard() {
         const contenedor = document.querySelector('[data-rubro-combobox]');

         contenedor?.classList.remove('is-open');
     }

     function renderOpcionesRubroPersonaWizard(filtro = '') {
         const select = document.getElementById('rubroPersonaSelector');
         const lista = document.querySelector('[data-rubro-options-list]');
         const seleccionados = rubrosSeleccionadosPersonaWizard().map(option => String(option.value));
         const textoFiltro = normalizarBusquedaOcupacionPersonaWizard(filtro);

         if (!select || !lista) return;

         const opciones = Array.from(select.options)
             .filter(option => option.value)
             .filter(option => !seleccionados.includes(String(option.value)))
             .filter(option => {
                 const etiqueta = option.dataset.etiqueta || option.text.trim();
                 return normalizarBusquedaOcupacionPersonaWizard(etiqueta).includes(textoFiltro);
             });

         if (opciones.length === 0) {
             lista.innerHTML = '<div class="persona-rubro-empty">No se encontraron rubros disponibles.</div>';
             return;
         }

         lista.innerHTML = opciones.map(option => {
             const etiqueta = option.dataset.etiqueta || option.text.trim();

             return `
                 <button type="button"
                    class="ocupacion-persona-opcion rubro-principal-opcion"
                    data-rubro-option="${escaparHtmlPersonaWizard(option.value)}">
                    <span class="ocupacion-persona-descripcion">${escaparHtmlPersonaWizard(etiqueta)}</span>
                 </button>
             `;
         }).join('');
     }

     function actualizarSelectorRubroPersonaWizard() {
         const busqueda = document.querySelector('[data-rubro-search]');

         renderOpcionesRubroPersonaWizard(busqueda?.value || '');
     }

     function agregarRubroPersonaWizard(idRubro) {
         const selectOculto = document.getElementById('rubrosPersona');
         const option = selectOculto?.querySelector(`option[value="${idRubro}"]`);

         if (!option) return;

         option.selected = true;
         selectOculto.dispatchEvent(new Event('change', { bubbles: true }));
         renderRubrosPersonaWizard();
         actualizarSelectorRubroPersonaWizard();
         refrescarResumenSiEstaEnRevisionPersonaWizard();
         actualizarProgresoPersonaWizard();
     }

     function quitarRubroPersonaWizard(idRubro) {
         const selectOculto = document.getElementById('rubrosPersona');
         const option = selectOculto?.querySelector(`option[value="${idRubro}"]`);

         if (!option) return;

         option.selected = false;
         selectOculto.dispatchEvent(new Event('change', { bubbles: true }));
         renderRubrosPersonaWizard();
         actualizarSelectorRubroPersonaWizard();
         refrescarResumenSiEstaEnRevisionPersonaWizard();
         actualizarProgresoPersonaWizard();
     }

     function limpiarRubrosPersonaWizard() {
         const selectOculto = document.getElementById('rubrosPersona');

         Array.from(selectOculto?.options || []).forEach(option => {
             option.selected = false;
         });

         selectOculto?.dispatchEvent(new Event('change', { bubbles: true }));
         renderRubrosPersonaWizard();
         actualizarSelectorRubroPersonaWizard();
     }

     // Muestra los telefonos relacionados con la persona o empresa.
     function resumenTelefonosPersonaWizard() {
         const filas = Array.from(document.querySelectorAll('.telefono-agregado'))
             .map((item, indice) => {
                 const numero = valorOcultoResumenPersonaWizard(item, 'numero');
                 const estado = valorOcultoResumenPersonaWizard(item, 'estado');

                 return [indice + 1, numero || '-', estado || '-'];
             });

         return tablaResumenPersonaWizard(
             tipoPersonaWizard() === 'EMPRESA' ? 'Teléfono de la empresa' : 'Teléfono de la persona',
             ['#', 'Número', 'Estado'],
             filas,
             'No se agregaron telefonos.'
         );
     }

     // Lista los rubros seleccionados desde el catalogo principal.
     function resumenRubrosPersonaWizard() {
         const filas = rubrosSeleccionadosPersonaWizard()
             .map((option, indice) => [indice + 1, option.textContent.trim() || '-']);

         return tablaResumenPersonaWizard(
             'Rubros',
             ['#', 'Rubro'],
             filas,
             'No se seleccionaron rubros.'
         );
     }

     // Lee telefonos o rubros internos de un responsable agregado desde el modal.
     function resumenSublistaResponsablePersonaWizard(item, tipoLista) {
         const patron = tipoLista === 'telefonos' ? /\[telefonos\]\[(\d+)\]\[(numero|estado)\]$/ : /\[rubros\]\[(\d+)\]\[(nombre|estado)\]$/;
         const agrupados = {};

         item.querySelectorAll('input[name]').forEach(input => {
             const coincidencia = input.name.match(patron);
             if (!coincidencia) return;

             const indice = coincidencia[1];
             const campo = coincidencia[2];

             agrupados[indice] = agrupados[indice] || {};
             agrupados[indice][campo] = input.value;
         });

         const lineas = Object.values(agrupados).map((dato, indice) => {
             if (tipoLista === 'telefonos') {
                 return `${indice + 1}) ${dato.numero || '-'} - ${dato.estado || '-'}`;
             }

             return `${indice + 1}) ${dato.nombre || '-'} - ${dato.estado || '-'}`;
         });

         return lineas.length ? lineas.join('; ') : 'Sin registros';
     }

     // Muestra fechas limpias en revision, sin hora cuando viene desde base de datos.
     function fechaCortaPersonaWizard(valor) {
         const texto = String(valor || '').trim();
         return texto ? texto.split('T')[0].split(' ')[0] : '-';
     }

     // Traduce el valor guardado en genero para que el usuario no vea 1 o 0.
     function generoTextoPersonaWizard(valor) {
         if (String(valor) === '1') return 'Masculino';
         if (String(valor) === '0') return 'Femenino';
         return '-';
     }

     // Muestra el PDF usando una URL protegida; la ruta física privada nunca se expone al navegador.
     function respaldoResponsableRevisionPersonaWizard(urlGuardada, archivoNuevo = null, urlVisualizacion = '') {
         const archivoSeleccionado = archivoNuevo && typeof archivoNuevo === 'object' && archivoNuevo.name
             ? archivoNuevo
             : null;

         if (archivoSeleccionado) {
             const urlTemporal = URL.createObjectURL(archivoSeleccionado);
             const nombreArchivo = escaparHtmlPersonaWizard(archivoSeleccionado.name);

             return `
                <div class="persona-review-responsable-data">
                    <span>Respaldo PDF</span>
                    <strong>
                        <a href="${escaparHtmlPersonaWizard(urlTemporal)}" target="_blank" rel="noopener noreferrer" class="persona-review-pdf-link">
                            <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                            ${nombreArchivo}
                        </a>
                    </strong>
                </div>
            `;
         }

         const url = String(urlVisualizacion || '').trim();

         if (url) {
             const nombreArchivo = escaparHtmlPersonaWizard(nombreArchivoResponsableDesdeUrl(urlGuardada));
             return `
                <div class="persona-review-responsable-data">
                    <span>Respaldo PDF</span>
                    <strong>
                        <a href="${escaparHtmlPersonaWizard(url)}" target="_blank" rel="noopener noreferrer" class="persona-review-pdf-link">
                            <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                            ${nombreArchivo}
                        </a>
                    </strong>
                </div>
            `;
         }

         return datoResponsableRevisionPersonaWizard(
             'Respaldo PDF',
             '-'
         );
     }

     // Construye una linea campo/valor para el resumen de responsables.
     function datoResponsableRevisionPersonaWizard(etiqueta, valor) {
         return `
            <div class="persona-review-responsable-data">
                <span>${escaparHtmlPersonaWizard(etiqueta)}</span>
                <strong>${escaparHtmlPersonaWizard(valor || '-')}</strong>
            </div>
        `;
     }

     // Convierte telefonos o rubros ocultos del responsable en una lista visual compacta.
     function listaResponsableRevisionPersonaWizard(item, tipoLista) {
         const patron = tipoLista === 'telefonos' ?
             /\[telefonos\]\[(\d+)\]\[(numero|estado)\]$/ :
             /\[rubros\]\[(\d+)\]\[(nombre|estado)\]$/;
         const agrupados = {};

         item.querySelectorAll('input[name]').forEach(input => {
             const coincidencia = input.name.match(patron);
             if (!coincidencia) return;

             agrupados[coincidencia[1]] = agrupados[coincidencia[1]] || {};
             agrupados[coincidencia[1]][coincidencia[2]] = input.value;
         });

         const registros = Object.values(agrupados);

         if (!registros.length) {
             return '<span class="persona-review-responsable-empty">Sin registros</span>';
         }

         return registros.map((dato, index) => {
             const principal = tipoLista === 'telefonos' ? dato.numero : dato.nombre;
             const secundario = dato.estado;

             return `
                <span class="persona-review-responsable-chip">
                    ${index + 1}. ${escaparHtmlPersonaWizard(principal || '-')}
                    <small>${escaparHtmlPersonaWizard(secundario || '-')}</small>
                </span>
            `;
         }).join('');
     }

     // Lista todos los responsables de empresa con una vista legible, ideal cuando hay varios registros.
     function resumenResponsablesPersonaWizard() {
         const responsables = Array.from(document.querySelectorAll('.responsable-agregado'));

         if (!responsables.length) {
             return `
                <div class="persona-review-table-block persona-review-responsables-block">
                    <h5>Responsable que se guardará</h5>
                    <div class="persona-review-responsable-empty-state">
                        No se registró un responsable.
                    </div>
                </div>
            `;
         }

         const filas = responsables.map((item, indice) => {
             const tipo = valorOcultoResumenPersonaWizard(item, 'tipo') || '-';
             const idPersona = valorOcultoResumenPersonaWizard(item, 'id_persona');
             const nombres = valorOcultoResumenPersonaWizard(item, 'nombres');
             const paterno = valorOcultoResumenPersonaWizard(item, 'apellido_paterno');
             const materno = valorOcultoResumenPersonaWizard(item, 'apellido_materno');
             const casado = valorOcultoResumenPersonaWizard(item, 'apellido_casado');
             const nombre = [nombres, paterno, materno, casado].filter(Boolean).join(' ') || 'Responsable existente';
             const territorioId = valorOcultoResumenPersonaWizard(item, 'id_territorio');
             const territorioNombre = valorOcultoResumenPersonaWizard(item, 'territorio_nombre');
             const archivoRespaldo = item.querySelector('input[type="file"]');
             const respaldoGuardado = valorOcultoResumenPersonaWizard(item, 'url_respaldo');
             const respaldoVerGuardado = valorOcultoResumenPersonaWizard(item, 'url_respaldo_ver');
             const tieneRespaldo = archivoRespaldo?.files?.length || respaldoGuardado;
             const estado = valorOcultoResumenPersonaWizard(item, 'estado') || '-';

             return `
                <article class="persona-review-responsable-item">
                    <div class="persona-review-responsable-title">
                        <span class="persona-review-responsable-number">${indice + 1}</span>
                        <div>
                            <h6>${escaparHtmlPersonaWizard(nombre)}</h6>
                            <p>${escaparHtmlPersonaWizard(tipo)}${idPersona ? ' | ID persona: ' + escaparHtmlPersonaWizard(idPersona) : ' | Persona nueva'}</p>
                        </div>
                        <span class="persona-review-responsable-status">${escaparHtmlPersonaWizard(estado)}</span>
                    </div>

                    <div class="persona-review-responsable-grid">
                        <section>
                            <h6>Identificacion del responsable</h6>
                            ${datoResponsableRevisionPersonaWizard('CI', valorOcultoResumenPersonaWizard(item, 'ci') || '-')}
                            ${datoResponsableRevisionPersonaWizard('NIT', valorOcultoResumenPersonaWizard(item, 'nit') || '-')}
                            ${datoResponsableRevisionPersonaWizard('Complemento', valorOcultoResumenPersonaWizard(item, 'complemento') || '-')}
                            ${datoResponsableRevisionPersonaWizard('Expedido', valorOcultoResumenPersonaWizard(item, 'expedido') || '-')}
                        </section>

                        <section>
                            <h6>Contacto del responsable</h6>
                            ${datoResponsableRevisionPersonaWizard('Correo', valorOcultoResumenPersonaWizard(item, 'correo') || '-')}
                            ${datoResponsableRevisionPersonaWizard('Domicilio del responsable', valorOcultoResumenPersonaWizard(item, 'domicilio') || '-')}
                            ${datoResponsableRevisionPersonaWizard('Territorio del responsable', territorioNombre || textoSelectPorValorPersonaWizard('#nuevo_id_territorio', territorioId) || '-')}
                        </section>

                        <section>
                            <h6>Datos personales del responsable</h6>
                            ${datoResponsableRevisionPersonaWizard('Nacimiento', fechaCortaPersonaWizard(valorOcultoResumenPersonaWizard(item, 'fecha_nacimiento')))}
                            ${datoResponsableRevisionPersonaWizard('Genero', generoTextoPersonaWizard(valorOcultoResumenPersonaWizard(item, 'genero')))}
                            ${datoResponsableRevisionPersonaWizard('Ocupación', textoSelectPorValorPersonaWizard('#nuevo_id_ocupacion', valorOcultoResumenPersonaWizard(item, 'id_ocupacion')) || '-')}
                        </section>

                        <section>
                            <h6>Rol del responsable</h6>
                            ${datoResponsableRevisionPersonaWizard('Rol', textoSelectPorValorPersonaWizard('#nuevo_id_rol', valorOcultoResumenPersonaWizard(item, 'id_rol')) || '-')}
                            ${respaldoResponsableRevisionPersonaWizard(respaldoGuardado, archivoRespaldo?.files?.[0] || null, respaldoVerGuardado)}
                        </section>

                        <section class="is-list">
                            <h6>Telefonos del responsable</h6>
                            <div>${listaResponsableRevisionPersonaWizard(item, 'telefonos')}</div>
                        </section>

                        <section class="is-list">
                            <h6>Rubros del responsable</h6>
                            <div>${listaResponsableRevisionPersonaWizard(item, 'rubros')}</div>
                        </section>
                    </div>
                </article>
            `;
         }).join('');

         return `
            <div class="persona-review-table-block persona-review-responsables-block">
                <h5>Responsable que se guardará</h5>
                <div class="persona-review-responsables-list">
                    ${filas}
                </div>
            </div>
        `;
     }

     // Devuelve el tipo actual: NATURAL, EMPRESA o vacio.
     function tipoPersonaWizard() {
         return document.getElementById('tipo_registro')?.value || '';
     }

     // Construye el nombre completo para mostrarlo en revision.
     function nombreNaturalPersonaWizard() {
         return [
             valorPersonaWizard('[name="form_nombres"]'),
             valorPersonaWizard('[name="form_apellido_paterno"]'),
             valorPersonaWizard('[name="form_apellido_materno"]')
         ].filter(Boolean).join(' ');
     }

     // Normaliza los nombres para generar la cuenta de la persona.
     function textoUsuarioSeguroPersonaWizard(valor) {
         return String(valor || '')
             .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
             .toLowerCase()
             .replace(/[^a-z]/g, '');
     }

     // La cuenta pertenece a la persona natural o al representante de la empresa.
     function sugerirNombreUsuarioPersonaWizard() {
         const tipo = tipoPersonaWizard();
         const responsable = document.querySelector('.responsable-agregado');
         const nombres = tipo === 'EMPRESA'
             ? valorOcultoResumenPersonaWizard(responsable, 'nombres')
             : valorPersonaWizard('[name="form_nombres"]');
         const apellido = tipo === 'EMPRESA'
             ? valorOcultoResumenPersonaWizard(responsable, 'apellido_paterno')
             : valorPersonaWizard('[name="form_apellido_paterno"]');
         if (!nombres.trim() || !apellido.trim()) return '';
         return textoUsuarioSeguroPersonaWizard(nombres.trim().split(/\s+/)[0])
             + '_' + textoUsuarioSeguroPersonaWizard(apellido);
     }

     // Genera una contrasena temporal legible y con longitud suficiente.
     function generarPasswordCuentaPersona(forzar = false) {
         const campo = document.getElementById('form_usuario_password');
         if (!campo || (campo.value && !forzar)) return;
         if (formPersonaWizard?.dataset.modoFormulario === 'edit' && !forzar) return;

         const caracteres = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
         let password = '';

        for (let i = 0; i < 10; i++) {
            password += caracteres[Math.floor(Math.random() * caracteres.length)];
        }

        campo.value = password;
        guardarBorradorPersonaWizard(false);
        actualizarProgresoPersonaWizard();
    }

     // Sincroniza los campos de cuenta con los datos principales ya escritos.
     function sincronizarCuentaUsuarioPersona(forzar = false) {
         const panel = document.getElementById('persona_cuenta_usuario_panel');
         const usuario = document.getElementById('form_usuario_name');
         const correo = document.getElementById('form_usuario_email');

         if (!panel || !usuario || !correo) return;

         panel.classList.remove('hidden');
         panel.querySelectorAll('input').forEach(campo => campo.disabled = false);

         const esEmpresa = tipoPersonaWizard() === 'EMPRESA';
         const usuarioSugerido = sugerirNombreUsuarioPersonaWizard();
         const responsable = document.querySelector('.responsable-agregado');
         const correoPrincipal = esEmpresa
             ? valorOcultoResumenPersonaWizard(responsable, 'correo')
             : valorPersonaWizard('[name="form_correo"]');

         // Una empresa no toma credenciales de sus propios datos generales.
         if (esEmpresa && !responsable) {
             const esperaResponsableRecuperado = tieneErroresServidorPersona
                 && responsablesOldPersonaWizard.length > 0;

             if (!esperaResponsableRecuperado) {
                 usuario.value = '';
                 correo.value = '';
                 delete usuario.dataset.autocompletado;
                 delete correo.dataset.autocompletado;
                 delete usuario.dataset.manual;
                 delete correo.dataset.manual;
             }

             actualizarProgresoPersonaWizard();
             return;
         }

         usuario.readOnly = true;
         correo.readOnly = false;
         usuario.classList.remove('bg-slate-100', 'cursor-not-allowed');
         correo.classList.remove('bg-slate-100', 'cursor-not-allowed');

         // Un valor recibido del servidor o recuperado del borrador se considera una eleccion manual.
         if (usuario.value.trim() && usuario.dataset.autocompletado !== '1') {
             usuario.dataset.manual = '1';
         }
         if (correo.value.trim() && correo.dataset.autocompletado !== '1') {
             correo.dataset.manual = '1';
         }

         if (usuarioSugerido) {
             usuario.value = usuarioSugerido;
             usuario.dataset.autocompletado = '1';
         }

         if (correoPrincipal && (forzar || correo.dataset.manual !== '1')) {
             correo.value = correoPrincipal;
             correo.dataset.autocompletado = '1';
         }

        actualizarProgresoPersonaWizard();
     }

     // Pinta los botones grandes Persona Natural / Empresa segun el select real.
     function actualizarTipoRapidoPersonaWizard() {
         const tipo = tipoPersonaWizard();

         botonesTipoRapido.forEach(boton => {
             const activo = boton.dataset.tipoRapido === tipo;

             boton.classList.toggle('is-active', activo);
             boton.classList.toggle('border-teal-500', activo);
             boton.classList.toggle('bg-white', activo);
             boton.classList.toggle('text-teal-700', activo);
             boton.classList.toggle('shadow-sm', activo);
             boton.classList.toggle('border-transparent', !activo);
             boton.classList.toggle('bg-transparent', !activo);
             boton.classList.toggle('text-slate-600', !activo);
         });

         if (etiquetaTipoWizard) {
             etiquetaTipoWizard.textContent =
                 tipo === 'EMPRESA' ? 'Empresa' : tipo === 'NATURAL' ? 'Persona Natural' : 'Sin tipo seleccionado';
             etiquetaTipoWizard.className = tipo ?
                 'persona-type-pill bg-teal-50 text-teal-700' :
                 'persona-type-pill';
         }
     }

     function textoCamposPendientesPersonaWizard(pendientes) {
         if (!pendientes.length) {
             return '';
         }

         return `Falta: ${pendientes.join(', ')}.`;
     }

     function camposVaciosPersonaWizard(campos) {
         return campos
             .filter(([nombreCampo]) => {
                 const campo = buscarCampoPersonaWizard(nombreCampo);
                 return !campo || campo.disabled || String(campo.value || '').trim() === '';
             })
             .map(([, etiqueta]) => etiqueta);
     }

     // Cambia una fila del panel de progreso entre pendiente y listo.
     function marcarProgresoPersonaWizard(elemento, listo, pendientes = []) {
         if (!elemento) return;

         const estado = elemento.querySelector('.progreso-estado');
         const punto = elemento.querySelector('.progreso-punto');
         const panel = elemento.querySelector('.progreso-item-box');
         let detalle = elemento.querySelector('.progreso-detalle');

         elemento.classList.toggle('is-complete', listo);

         if (punto) {
             punto.dataset.numero = punto.dataset.numero || punto.textContent;
             punto.textContent = listo ? '\u2713' : punto.dataset.numero;
         }

         if (panel) {
             panel.classList.toggle('border-emerald-200', listo);
             panel.classList.toggle('bg-emerald-50', listo);
             panel.classList.toggle('border-slate-200', !listo);
             panel.classList.toggle('bg-white', !listo);
         }

         if (!estado) return;

         estado.textContent = listo ? 'Completo' : 'Pendiente';
         estado.className = 'progreso-estado';

         if (!detalle && panel) {
             detalle = document.createElement('p');
             detalle.className = 'progreso-detalle';
             panel.appendChild(detalle);
         }

         if (detalle) {
             const mostrarPendientes = tieneErroresServidorPersona && !listo && pendientes.length > 0;

             detalle.textContent = mostrarPendientes ? textoCamposPendientesPersonaWizard(pendientes) : '';
             detalle.classList.toggle('hidden', !mostrarPendientes);
         }
     }

     // Actualiza el panel lateral de progreso segun los datos actuales.
     function actualizarProgresoPersonaWizard() {
         const tipo = tipoPersonaWizard();
         const pendientesTipo = tipo ? [] : ['tipo de registro'];
         const pendientesGenerales = camposVaciosPersonaWizard([
             ['form_correo', 'correo'],
             ['form_id_pais', 'pais'],
             ['form_id_territorio', 'departamento o territorio'],
         ]);

         const pendientesNatural = tipo === 'NATURAL'
             ? camposVaciosPersonaWizard([
                 ['form_ci', 'CI'],
                 ['form_nombres', 'nombres'],
                 ['form_apellido_paterno', 'apellido paterno'],
                 ['form_genero', 'genero'],
             ])
             : [];

         const pendientesEmpresa = tipo === 'EMPRESA'
             ? camposVaciosPersonaWizard([
                 ['form_nit', 'NIT'],
                 ['form_id_tipo_empresa', 'tipo de empresa'],
                 ['form_razon_social', 'nombre legal o razón social'],
                 ['form_matricula', 'matricula'],
             ])
             : [];

         const cantidadTelefonos = document.querySelectorAll('.telefono-agregado').length;
         const cantidadRubros = document.getElementById('rubrosPersona')?.selectedOptions.length || 0;
         const cantidadResponsables = document.querySelectorAll('.responsable-agregado').length;

         marcarProgresoPersonaWizard(progresoPersonaWizard.tipo, Boolean(tipo), pendientesTipo);
         marcarProgresoPersonaWizard(progresoPersonaWizard.generales, pendientesGenerales.length === 0, pendientesGenerales);
         marcarProgresoPersonaWizard(
             progresoPersonaWizard.especificos,
             tipo === 'EMPRESA' ? pendientesEmpresa.length === 0 : tipo === 'NATURAL' ? pendientesNatural.length === 0 : false,
             tipo === 'EMPRESA' ? pendientesEmpresa : tipo === 'NATURAL' ? pendientesNatural : ['datos especificos']
         );
         marcarProgresoPersonaWizard(
             progresoPersonaWizard.telefonos,
             cantidadTelefonos > 0,
             cantidadTelefonos > 0 ? [] : ['al menos un telefono']
         );
         marcarProgresoPersonaWizard(
             progresoPersonaWizard.complementos,
             tipo === 'EMPRESA' ? cantidadRubros > 0 : tipo === 'NATURAL' ? cantidadRubros > 0 : false,
             tipo === 'EMPRESA'
                 ? (cantidadRubros > 0 ? [] : ['rubro'])
                 : tipo === 'NATURAL'
                     ? (cantidadRubros > 0 ? [] : ['rubro'])
                     : ['complementos']
         );

         // La cuenta depende de los datos base: correo y CI/NIT segun el tipo de registro.
         const datosBaseCuentaCompletos = Boolean(
             tipo &&
             valorPersonaWizard('[name="form_correo"]') &&
             (
                 tipo === 'NATURAL'
                     ? valorPersonaWizard('[name="form_ci"]')
                     : valorPersonaWizard('[name="form_nit"]')
             )
         );

         const cuentaCompleta = Boolean(
             datosBaseCuentaCompletos &&
             (tipo !== 'EMPRESA' || cantidadResponsables === 1) &&
             valorPersonaWizard('[name="form_usuario_name"]') &&
             valorPersonaWizard('[name="form_usuario_email"]') &&
             valorPersonaWizard('[name="form_id_role"]')
         );

         const pendientesCuenta = [];

         if (!datosBaseCuentaCompletos) {
             pendientesCuenta.push(tipo === 'NATURAL' ? 'correo y CI' : tipo === 'EMPRESA' ? 'correo y NIT' : 'tipo de registro');
         }

         if (tipo === 'EMPRESA' && cantidadResponsables !== 1) {
             pendientesCuenta.push('un responsable o representante legal');
         }

         pendientesCuenta.push(...camposVaciosPersonaWizard([
             ['form_usuario_name', 'nombre de usuario'],
             ['form_usuario_email', 'correo de acceso'],
             ['form_id_role', 'rol de acceso'],
         ]));

         marcarProgresoPersonaWizard(progresoPersonaWizard.cuenta, cuentaCompleta, [...new Set(pendientesCuenta)]);
     }

     // Actualiza el resumen del paso de revision usando secciones compactas.
     function actualizarResumenPersonaWizard() {
         if (!resumenPersonaWizard) return;

         const tipo = tipoPersonaWizard();
         const cantidadRubros = document.getElementById('rubrosPersona')?.selectedOptions.length || 0;

         const paso1Tipo = [
             itemResumenPersonaWizard('Tipo de registro', tipo === 'EMPRESA' ? 'Empresa' : 'Persona natural'),
         ];

         const paso2DatosGenerales = [
             itemResumenPersonaWizard('Domicilio', valorPersonaWizard('[name="form_domicilio"]')),
             itemResumenPersonaWizard('NIT', valorPersonaWizard('[name="form_nit"]')),
             itemResumenPersonaWizard('Correo', valorPersonaWizard('[name="form_correo"]')),
             itemResumenPersonaWizard('Pais', textoSelectPersonaWizard('[name="form_id_pais"]')),
             itemResumenPersonaWizard('Ubicacion', textoSelectPersonaWizard('[name="form_id_territorio"]')),
             itemResumenPersonaWizard('Estado', textoSelectPersonaWizard('[name="form_estado"]'))
         ];

         let paso3DatosEspecificos = [];
         const paso4Complementos = [
             resumenTelefonosPersonaWizard()
         ];

         if (tipo === 'NATURAL') {
             paso3DatosEspecificos = [
                 itemResumenPersonaWizard('Nombre completo', nombreNaturalPersonaWizard()),
                 itemResumenPersonaWizard('Nombres', valorPersonaWizard('[name="form_nombres"]')),
                 itemResumenPersonaWizard('Apellido paterno', valorPersonaWizard('[name="form_apellido_paterno"]')),
                 itemResumenPersonaWizard('Apellido materno', valorPersonaWizard('[name="form_apellido_materno"]')),
                 itemResumenPersonaWizard('Apellido casado', valorPersonaWizard('[name="form_apellido_casado"]')),
                 itemResumenPersonaWizard('CI', valorPersonaWizard('[name="form_ci"]')),
                 itemResumenPersonaWizard('Complemento', valorPersonaWizard('[name="form_complemento"]')),
                 itemResumenPersonaWizard('Expedido', textoSelectPersonaWizard('[name="form_expedido"]')),
                 itemResumenPersonaWizard('Fecha de nacimiento', valorPersonaWizard('[name="form_fecha_nacimiento"]')),
                 itemResumenPersonaWizard('Genero', textoSelectPersonaWizard('[name="form_genero"]')),
                 itemResumenPersonaWizard('Ocupacion', textoOcupacionPersonaWizard())
             ];

             paso4Complementos.push(itemResumenPersonaWizard('Rubros agregados', cantidadRubros));
             paso4Complementos.push(resumenRubrosPersonaWizard());
         }

         if (tipo === 'EMPRESA') {
             paso3DatosEspecificos = [
                 itemResumenPersonaWizard('Tipo de empresa', textoSelectPersonaWizard('[name="form_id_tipo_empresa"]')),
                 itemResumenPersonaWizard('Nombre legal o razón social', valorPersonaWizard('[name="form_razon_social"]')),
                 itemResumenPersonaWizard('Matrícula de comercio', valorPersonaWizard('[name="form_matricula"]')),
                 itemResumenPersonaWizard('Latitud', valorPersonaWizard('[name="form_latitud"]')),
                 itemResumenPersonaWizard('Longitud', valorPersonaWizard('[name="form_longitud"]')),
                 itemResumenPersonaWizard('Estado empresa', valorPersonaWizard('[name="form_estado_empresa"]'))
             ];

         }

         const paso5CuentaAcceso = [
             itemResumenPersonaWizard('Usuario de acceso', valorPersonaWizard('[name="form_usuario_name"]')),
             itemResumenPersonaWizard('Correo de acceso', valorPersonaWizard('[name="form_usuario_email"]')),
             itemResumenPersonaWizard('Rol de acceso', textoSelectPersonaWizard('[name="form_id_role"]')),
             itemResumenPersonaWizard(
                 formPersonaWizard?.dataset.modoFormulario === 'edit' ? 'Cambio de contrasena' : 'Contrasena',
                 valorPersonaWizard('[name="form_usuario_password"]') || (
                     formPersonaWizard?.dataset.modoFormulario === 'edit' && formPersonaWizard?.dataset.cuentaExistente === '1'
                         ? 'Se mantiene la actual'
                         : 'Se generara al guardar'
                 )
             )
         ];

         if (tipo === 'EMPRESA') {
             paso5CuentaAcceso.unshift(resumenResponsablesPersonaWizard());
         }

         resumenPersonaWizard.innerHTML = [
             grupoResumenPersonaWizard('Paso 1 - Tipo de registro', 'Define si se guardara como persona natural o empresa.', paso1Tipo),
             grupoResumenPersonaWizard('Paso 2 - Datos generales', 'Datos que alimentan la tabla personas y su territorio.', paso2DatosGenerales),
             grupoResumenPersonaWizard('Paso 3 - Datos especificos', tipo === 'EMPRESA' ? 'Datos que alimentan la tabla empresas.' : 'Datos que alimentan la tabla naturals.', paso3DatosEspecificos),
             grupoResumenPersonaWizard('Paso 4 - Complementos', 'Telefonos y rubros relacionados con el registro.', paso4Complementos),
             grupoResumenPersonaWizard(tipo === 'EMPRESA' ? 'Paso 5 - Responsable y acceso' : 'Paso 5 - Cuenta de acceso', 'Responsable y credenciales que se utilizaran para iniciar sesion.', paso5CuentaAcceso),
         ].join('');
     }

     // Mantiene el paso de revision sincronizado cuando se cambia un dato sin salir de ese paso.
     function refrescarResumenSiEstaEnRevisionPersonaWizard() {
         if (typeof pasoPersonaActual === 'undefined' || typeof pasosPersona === 'undefined') return;

         if (pasoPersonaActual === pasosPersona.length - 1) {
             actualizarResumenPersonaWizard();
         }
     }

     // Indica en que paso debe abrir el wizard segun el primer campo con error.
     function pasoDesdeErrorPersonaWizard(nombreCampo) {
         if (!nombreCampo || nombreCampo === 'form_tipo_registro') return 0;

         const camposGenerales = [
             'form_domicilio',
             'form_nit',
             'form_correo',
             'form_id_territorio',
             'form_estado'
         ];

         const camposEspecificos = [
             'form_ci',
             'form_complemento',
             'form_expedido',
             'form_nombres',
             'form_apellido_paterno',
             'form_apellido_materno',
             'form_apellido_casado',
             'form_fecha_nacimiento',
             'form_genero',
             'form_id_ocupacion',
             'form_id_tipo_empresa',
             'form_razon_social',
             'form_matricula',
             'form_latitud',
             'form_longitud',
             'form_estado_empresa'
         ];

         if (camposGenerales.includes(nombreCampo)) return 1;
         if (camposEspecificos.includes(nombreCampo)) return 2;
         if (nombreCampo.startsWith('telefonos') || nombreCampo.startsWith('rubros')) return 3;
         if (nombreCampo.startsWith('responsables')) return 4;
         if (nombreCampo.startsWith('form_usuario_') || nombreCampo === 'form_id_role') return 4;

         return 0;
     }

     // Marca visualmente el paso donde Laravel detecto el primer error.
     function pasoInicialPorErroresPersonaWizard() {
         if (!tieneErroresServidorPersona || erroresPersonaWizard.length === 0) {
             return tipoPersonaWizard() ? pasoPersonaRestaurado : 0;
         }

         return pasoDesdeErrorPersonaWizard(erroresPersonaWizard[0]);
     }

     // Reconstruye telefonos y rubros que volvieron con old() despues de una validacion fallida.
     function rehidratarListasOldPersonaWizard() {
         if (!tieneErroresServidorPersona) return;

         telefonosOldPersonaWizard.forEach(telefono => {
             const numeroInput = document.getElementById('numeroTelefono');
             const estadoInput = document.getElementById('estadoTelefono');

             if (!numeroInput || !estadoInput || !telefono?.numero) return;

             numeroInput.value = telefono.numero;
             estadoInput.value = normalizarEstadoTelefono(telefono.estado);
             agregarTelefonoPersona(telefono.id || '');
         });     }

     // Guarda los campos normales del formulario en localStorage.
     function guardarBorradorPersonaWizard(mostrarMensaje = true) {
         if (esModoEdicionPersona) return;
         if (!formPersonaWizard) return;

         const datos = {
             paso: pasoPersonaActual,
             campos: {}
         };

         formPersonaWizard.querySelectorAll('input[name], select[name], textarea[name]').forEach(campo => {
             if (campo.type === 'file' || campo.name === '_token') return;

             if (campo.type === 'checkbox' || campo.type === 'radio') {
                 datos.campos[campo.name] = campo.checked;
                 return;
             }

             datos.campos[campo.name] = campo.value;
         });

         localStorage.setItem(claveBorradorPersona, JSON.stringify(datos));

         if (estadoBorrador) {
             const hora = new Date().toLocaleTimeString([], {
                 hour: '2-digit',
                 minute: '2-digit'
             });

             estadoBorrador.textContent = `Avance temporal ${hora}`;
             estadoBorrador.className =
                 'persona-save-pill bg-emerald-50 text-emerald-700';
         }

         if (mostrarMensaje) {
             console.info('Borrador de persona guardado en este navegador.');
         }
     }

     // Limpia el registro nuevo cuando se entra desde el boton Registrar, no desde una validacion fallida.
     function limpiarRegistroNuevoPersonaWizard() {
         if (esModoEdicionPersona || tieneErroresServidorPersona) return;

         localStorage.removeItem(claveBorradorPersona);

         if (tipoRegistro) {
             tipoRegistro.value = '';
             tipoRegistro.dispatchEvent(new Event('change', { bubbles: true }));
         }

         limpiarDatosGeneralesPersonaWizard();
         limpiarTelefonosPersonaWizard();
         limpiarSeccionNatural();
         limpiarSeccionEmpresa();
         actualizarTipoRapidoPersonaWizard();
     }

     // Restaura el borrador local solo cuando Laravel vuelve con errores de validacion.
     function restaurarBorradorPersonaWizard() {
         if (esModoEdicionPersona) return;
         if (!tieneErroresServidorPersona) {
             localStorage.removeItem(claveBorradorPersona);
             return;
         }

         const borrador = localStorage.getItem(claveBorradorPersona);
         if (!borrador || !formPersonaWizard) return;

         try {
             const datos = JSON.parse(borrador);

             pasoPersonaRestaurado = Number(datos.paso || 0);

             Object.entries(datos.campos || {}).forEach(([name, value]) => {
                 const campo = formPersonaWizard.elements[name];
                 if (!campo || campo.type === 'file') return;

                 if (campo.type === 'checkbox' || campo.type === 'radio') {
                     campo.checked = Boolean(value);
                     return;
                 }

             campo.value = value ?? '';
             });

             if (estadoBorrador) {
                 estadoBorrador.textContent = 'Datos recuperados';
                 estadoBorrador.className =
                     'persona-save-pill bg-blue-50 text-blue-700';
             }

             if (typeof cambiarTipoRegistro === 'function') {
                 cambiarTipoRegistro();
             }
         } catch (error) {
             console.warn('No se pudo restaurar el borrador de persona.', error);
         }
     }

     // Pinta burbujas activas, completadas y pendientes.
     function actualizarBurbujasPersonaWizard() {
         burbujasPersona.forEach((burbuja, indice) => {
             const circulo = burbuja.querySelector('.paso-circulo');
             const activo = indice === pasoPersonaActual;
             const completado = indice < pasoPersonaActual;

             burbuja.classList.toggle('is-active', activo);
             burbuja.classList.toggle('is-completed', completado);
             burbuja.classList.toggle('text-teal-700', activo);
             burbuja.classList.toggle('text-emerald-700', completado);
             burbuja.classList.toggle('text-gray-500', !activo && !completado);

             if (!circulo) return;

             circulo.textContent = completado ? '✓' : String(indice + 1);
             circulo.classList.toggle('border-teal-600', activo);
             circulo.classList.toggle('bg-teal-600', activo);
             circulo.classList.toggle('border-emerald-600', completado);
             circulo.classList.toggle('bg-emerald-600', completado);
             circulo.classList.toggle('border-slate-200', !activo && !completado);
             circulo.classList.toggle('bg-gray-100', !activo && !completado);
             circulo.classList.toggle('text-white', activo || completado);
             circulo.classList.toggle('text-gray-500', !activo && !completado);
         });
     }

     // Valida lo minimo antes de permitir avanzar al siguiente paso.
     function puedeAvanzarPersonaWizard() {
         if (pasoPersonaActual === 0 && tipoPersonaWizard() === '') {
             mostrarErrorTipoRegistroPersonaWizard('Seleccione el tipo de registro para continuar.');
             return false;
         }

         limpiarErrorCampoPersonaWizard('tipo_registro');
         return true;
     }

     function reglasObligatoriasPersonaWizard() {
         const tipo = tipoPersonaWizard();
         const reglas = [
             ['form_tipo_registro', 'Seleccione el tipo de registro.'],
             ['form_correo', 'Ingrese el correo electrónico.'],
             ['form_id_pais', 'Seleccione el país.'],
             ['form_id_territorio', 'Seleccione el departamento o territorio.'],
             ['form_usuario_name', 'Ingrese el nombre de usuario.'],
             ['form_usuario_email', 'Ingrese el correo de acceso.'],
             ['form_id_role', 'Seleccione el rol de acceso.'],
         ];

         if (tipo === 'NATURAL') {
             reglas.push(
                 ['form_ci', 'Ingrese el CI de la persona natural.'],
                 ['form_nombres', 'Ingrese los nombres.'],
                 ['form_apellido_paterno', 'Ingrese el apellido paterno.'],
                 ['form_genero', 'Seleccione el género.'],
             );
         }

         if (tipo === 'EMPRESA') {
             reglas.push(
                 ['form_nit', 'Ingrese el NIT de la empresa.'],
                 ['form_id_tipo_empresa', 'Seleccione el tipo de empresa.'],
                 ['form_razon_social', 'Ingrese el nombre legal o razón social de la empresa.'],
                 ['form_matricula', 'Ingrese la matrícula de comercio.'],
             );
         }

         return reglas;
     }

     function configurarColoresValidacionNativaPersonaWizard(activos) {
         if (!formPersonaWizard) return;

         if (activos) {
             formPersonaWizard.querySelectorAll('[data-validacion-colores-persona="1"]').forEach(contenedor => {
                 contenedor.setAttribute('with-validation-colors', '');
                 contenedor.removeAttribute('data-validacion-colores-persona');
             });
             return;
         }

         formPersonaWizard.querySelectorAll('[with-validation-colors]').forEach(contenedor => {
             contenedor.dataset.validacionColoresPersona = '1';
             contenedor.removeAttribute('with-validation-colors');
         });
     }

     function limpiarRequiredFrontendPersonaWizard() {
         if (!formPersonaWizard) return;

         formPersonaWizard.querySelectorAll('[data-required-persona-wizard="1"]').forEach(campo => {
             campo.removeAttribute('required');
             campo.removeAttribute('aria-required');
             campo.removeAttribute('data-required-persona-wizard');
         });

         configurarColoresValidacionNativaPersonaWizard(false);
     }

     // Los campos se marcan como obligatorios solo cuando se intenta enviar el formulario.
     function aplicarRequiredFrontendPersonaWizard() {
         if (!formPersonaWizard) return;

         limpiarRequiredFrontendPersonaWizard();

         reglasObligatoriasPersonaWizard().forEach(([nombreCampo]) => {
             const campo = buscarCampoPersonaWizard(nombreCampo);
             if (!campo || campo.disabled) return;

             campo.setAttribute('required', 'required');
             campo.setAttribute('aria-required', 'true');
             campo.dataset.requiredPersonaWizard = '1';
         });

         configurarColoresValidacionNativaPersonaWizard(true);
     }

     function validarEmailPersonaWizard(nombreCampo, mensaje) {
         const campo = buscarCampoPersonaWizard(nombreCampo);
         if (!campo || campo.disabled || String(campo.value || '').trim() === '') {
             return null;
         }

         return campo.checkValidity() ? null : mostrarErrorCampoPersonaWizard(nombreCampo, mensaje);
     }

     function validarPasswordPersonaWizard() {
         const campo = buscarCampoPersonaWizard('form_usuario_password');
         const valor = String(campo?.value || '').trim();

         if (!campo || campo.disabled || valor === '' || valor.length >= 8) {
             limpiarErrorCampoPersonaWizard('form_usuario_password');
             return null;
         }

         return mostrarErrorCampoPersonaWizard('form_usuario_password', 'La contraseña debe tener al menos 8 caracteres.');
     }

     function validarFormularioPersonaWizard() {
         aplicarRequiredFrontendPersonaWizard();
         limpiarErrorCampoPersonaWizard('tipo_registro');

         if (tipoPersonaWizard() === 'EMPRESA' && document.querySelectorAll('.responsable-agregado').length !== 1) {
             mostrarPasoPersonaWizard(4);

             if (typeof Swal !== 'undefined') {
                 Swal.fire({
                     icon: 'warning',
                     title: 'Responsable requerido',
                     text: 'Registre un solo responsable o representante legal para la empresa.',
                     confirmButtonText: 'Entendido',
                 });
             }

             document.getElementById('btnGestionarResponsableEmpresa')?.focus();
             return false;
         }

         let primerCampoError = null;

         reglasObligatoriasPersonaWizard().forEach(([nombreCampo, mensaje]) => {
             const campo = buscarCampoPersonaWizard(nombreCampo);
             limpiarErrorCampoPersonaWizard(nombreCampo);

             if (!campo || campo.disabled) return;

             if (String(campo.value || '').trim() === '') {
                 const campoConError = nombreCampo === 'form_tipo_registro'
                     ? mostrarErrorTipoRegistroPersonaWizard(mensaje)
                     : mostrarErrorCampoPersonaWizard(nombreCampo, mensaje);

                 primerCampoError = primerCampoError || campoConError;
             }
         });

         primerCampoError = primerCampoError || validarEmailPersonaWizard('form_correo', 'Ingrese un correo electrónico válido.');
         primerCampoError = primerCampoError || validarEmailPersonaWizard('form_usuario_email', 'Ingrese un correo de acceso válido.');
         primerCampoError = primerCampoError || validarPasswordPersonaWizard();

         if (!primerCampoError) {
             return true;
         }

         const nombreCampo = primerCampoError.getAttribute('name') || primerCampoError.id;
         mostrarPasoPersonaWizard(pasoDesdeErrorPersonaWizard(nombreCampo));

         setTimeout(() => {
             primerCampoError.focus?.();
             primerCampoError.scrollIntoView?.({ behavior: 'smooth', block: 'center' });
         }, 80);

         return false;
     }

     // Muestra SweetAlert cuando intentan saltar directo a cualquier burbuja sin elegir el tipo de registro.
     function mostrarAvisoTipoRegistroPersonaWizard(forzar = false) {
         if (tipoPersonaWizard() !== '') return;
         if (!forzar && avisoTipoRegistroPersonaMostrado) return;

         avisoTipoRegistroPersonaMostrado = true;

         if (typeof Swal === 'undefined') return;

         Swal.fire({
             icon: 'info',
             title: 'Seleccione el tipo de registro',
             text: 'Primero debe elegir si registrara una persona natural o una empresa.',
             confirmButtonText: 'Entendido',
             confirmButtonColor: '#0f766e'
         });
     }

     // Cambia el encabezado del panel para que el usuario sepa exactamente donde esta.
     function actualizarEncabezadoPasoPersonaWizard() {
         const tipo = tipoPersonaWizard();
         const base = titulosPorPasoPersona[pasoPersonaActual] || titulosPorPasoPersona[0];

         let titulo = base.titulo;
         let subtitulo = base.subtitulo;

         if (pasoPersonaActual === 2) {
             titulo = tipo === 'EMPRESA' ? 'Datos especificos - Empresa' : 'Datos especificos - Persona Natural';
             subtitulo = tipo === 'EMPRESA' ?
                 'Complete tipo de empresa, nombre legal o razón social, matrícula de comercio y ubicación.' :
                 'Complete CI, nombres, apellidos, nacimiento, genero y ocupacion.';
         }

         if (pasoPersonaActual === 3) {
             titulo = 'Telefonos y rubros';
             subtitulo = 'Agregue los datos complementarios relacionados con el registro.';
         }

         if (pasoPersonaActual === 4 && tipo === 'EMPRESA') {
             titulo = 'Responsable o representante legal y acceso';
             subtitulo = 'Registre a la persona responsable y revise las credenciales que utilizara.';
         }

         const etiquetaPasoAcceso = document.getElementById('etiquetaPasoAccesoPersona');
         const tituloCuenta = document.getElementById('tituloCuentaAccesoPersona');
         const descripcionCuenta = document.getElementById('descripcionCuentaAccesoPersona');

         if (etiquetaPasoAcceso) etiquetaPasoAcceso.textContent = tipo === 'EMPRESA' ? 'Responsable y acceso' : 'Cuenta';
         if (tituloCuenta) tituloCuenta.textContent = tipo === 'EMPRESA' ? 'Cuenta para el responsable o representante legal' : 'Cuenta de acceso al sistema';
         if (descripcionCuenta) descripcionCuenta.textContent = tipo === 'EMPRESA'
             ? 'Estas credenciales seran utilizadas por el responsable o representante legal activo.'
             : 'Credenciales que utilizara la persona para iniciar sesion.';

         if (tituloPasoWizard) tituloPasoWizard.textContent = titulo;
         if (subtituloPasoWizard) subtituloPasoWizard.textContent = subtitulo;
     }

     // Muestra un paso y oculta los demas.
     function mostrarPasoPersonaWizard(indice) {
         if (indice < 0 || indice >= pasosPersona.length) return;

         pasoPersonaActual = indice;

         pasosPersona.forEach((paso, posicion) => {
             paso.classList.toggle('hidden', posicion !== pasoPersonaActual);
         });

         if (ayudaPersonaWizard) {
             ayudaPersonaWizard.textContent = ayudasPorPasoPersona[pasoPersonaActual] || '';
         }

         btnPasoAnterior?.classList.toggle('hidden', pasoPersonaActual === 0);
         btnPasoSiguiente?.classList.toggle('hidden', pasoPersonaActual === pasosPersona.length - 1);
         btnGuardarRegistro?.classList.toggle('hidden', pasoPersonaActual !== pasosPersona.length - 1);

         actualizarBurbujasPersonaWizard();
         actualizarTipoRapidoPersonaWizard();
         actualizarEncabezadoPasoPersonaWizard();
         actualizarProgresoPersonaWizard();

         if (pasoPersonaActual === pasosPersona.length - 1) {
             actualizarResumenPersonaWizard();
         }

         if (tipoPersonaWizard() === 'EMPRESA' && pasoPersonaActual === 2 && typeof mapa !== 'undefined') {
             setTimeout(() => {
                 mapa.invalidateSize();
             }, 200);
         }

         guardarBorradorPersonaWizard(false);
     }

     // Boton para volver al paso anterior sin borrar lo escrito.
     btnPasoAnterior?.addEventListener('click', () => {
         mostrarPasoPersonaWizard(pasoPersonaActual - 1);
     });

     // Boton para avanzar al siguiente paso y guardar borrador local.
     btnPasoSiguiente?.addEventListener('click', () => {
         if (!puedeAvanzarPersonaWizard()) return;

         guardarBorradorPersonaWizard(false);
         mostrarPasoPersonaWizard(pasoPersonaActual + 1);
     });

     // Guarda el avance local antes de enviar; el guardado real lo hace el submit del formulario.
     btnGuardarBorrador?.addEventListener('click', () => {
         guardarBorradorPersonaWizard(true);
         actualizarProgresoPersonaWizard();
     });

     // Botones tipo tarjeta: actualizan el select real que ya usa el controlador.
     botonesTipoRapido.forEach(boton => {
         boton.addEventListener('click', () => {
             const tipo = boton.dataset.tipoRapido || '';

             if (!tipoRegistro) return;

             tipoRegistro.value = tipo;
             tipoRegistro.dispatchEvent(new Event('change', {
                 bubbles: true
             }));
             limpiarErrorCampoPersonaWizard('tipo_registro');
         });
     });

     // Permite ir a una burbuja anterior o futura si ya se eligio tipo.
     burbujasPersona.forEach(burbuja => {
         burbuja.addEventListener('click', () => {
             const destino = Number(burbuja.dataset.wizardIr);

             if (destino > 0 && tipoPersonaWizard() === '') {
                 limpiarErrorCampoPersonaWizard('tipo_registro');
                 mostrarAvisoTipoRegistroPersonaWizard(true);
                 return;
             }

             mostrarPasoPersonaWizard(destino);
         });
     });

     // Si cambia el tipo, se reutiliza tu logica actual y se vuelve al primer paso.
     tipoRegistro?.addEventListener('change', () => {
         limpiarErrorCampoPersonaWizard('tipo_registro');

         if (typeof cambiarTipoRegistro === 'function') {
             cambiarTipoRegistro();
         }

         limpiarRequiredFrontendPersonaWizard();
         actualizarTipoRapidoPersonaWizard();
         actualizarProgresoPersonaWizard();
         mostrarPasoPersonaWizard(0);
     });

     // La cuenta toma datos base: correo principal y CI/NIT segun el tipo de registro.
     ['form_correo', 'form_ci', 'form_nit', 'form_matricula'].forEach(nombreCampo => {
         document.querySelector(`[name="${nombreCampo}"]`)?.addEventListener('input', () => {
             sincronizarCuentaUsuarioPersona(false);
             actualizarProgresoPersonaWizard();
         });
     });

     // Si el funcionario edita las credenciales, se respeta su valor y no se vuelve a pisar.
     ['form_usuario_name', 'form_usuario_email'].forEach(nombreCampo => {
         document.querySelector(`[name="${nombreCampo}"]`)?.addEventListener('input', (evento) => {
             evento.target.dataset.manual = '1';
             actualizarProgresoPersonaWizard();
         });
     });

     // Guarda automaticamente los campos simples mientras se escribe.
     formPersonaWizard?.addEventListener('input', (evento) => {
         limpiarErrorSiCampoCorregido(evento.target);
         guardarBorradorPersonaWizard(false);
         actualizarProgresoPersonaWizard();
         refrescarResumenSiEstaEnRevisionPersonaWizard();
     });
     formPersonaWizard?.addEventListener('change', (evento) => {
         limpiarErrorSiCampoCorregido(evento.target);
         guardarBorradorPersonaWizard(false);
         actualizarTipoRapidoPersonaWizard();
         actualizarProgresoPersonaWizard();
         refrescarResumenSiEstaEnRevisionPersonaWizard();
     });

      function sincronizarCamposAntesDeEnviarPersonaWizard() {
          if (!formPersonaWizard) return;

          formPersonaWizard.querySelectorAll('input[name], select[name], textarea[name]').forEach(campo => {
              if (campo.type === 'file') return;
              if (campo.name === 'form_tipo_registro') return;

              campo.dispatchEvent(new Event('change', { bubbles: true }));
              campo.dispatchEvent(new Event('blur', { bubbles: true }));
          });
      }

      // Antes del submit final se valida, se guarda el borrador y se bloquea doble envio.
      formPersonaWizard?.addEventListener('submit', (evento) => {
          if (typeof cambiarTipoRegistro === 'function') {
              cambiarTipoRegistro(false);
          }

          sincronizarCuentaUsuarioPersona(false);
          sincronizarCamposAntesDeEnviarPersonaWizard();
          guardarBorradorPersonaWizard(false);

          if (!validarFormularioPersonaWizard()) {
              evento.preventDefault();
              return;
          }

          if (typeof Swal !== 'undefined') {
              Swal.fire({
                  title: esModoEdicionPersona ? 'Actualizando registro' : 'Registrando datos',
                  text: 'Espere un momento, estamos guardando la información.',
                  allowOutsideClick: false,
                  allowEscapeKey: false,
                  didOpen: () => Swal.showLoading(),
              });
          }

          btnGuardarRegistro?.setAttribute('disabled', 'disabled');
         btnGuardarRegistro?.classList.add('opacity-70', 'cursor-not-allowed');
         btnPasoAnterior?.setAttribute('disabled', 'disabled');
         btnPasoSiguiente?.setAttribute('disabled', 'disabled');
         btnGuardarBorrador?.setAttribute('disabled', 'disabled');

         if (btnGuardarRegistro) {
             btnGuardarRegistro.textContent = esModoEdicionPersona ? 'Actualizando...' : 'Registrando...';
         }
     });

     // Refresca el progreso despues de botones que agregan o quitan listas dinamicas.
     document.addEventListener('click', (evento) => {
         const accionDinamica = evento.target.closest(
             '[onclick*="agregarTelefonoPersona"], [onclick*="quitarTelefonoPersona"], [onclick*="agregarNuevoResponsableTemporal"], [onclick*="quitarResponsableEmpresa"]'
         );

         if (!accionDinamica) return;

         setTimeout(() => {
             actualizarProgresoPersonaWizard();
             guardarBorradorPersonaWizard(false);
         }, 0);
     });

     // Inicializa el wizard: limpio al entrar a registrar, conserva datos solo si hay errores.
     limpiarRegistroNuevoPersonaWizard();
      restaurarBorradorPersonaWizard();
      rehidratarListasOldPersonaWizard();
      sincronizarCuentaUsuarioPersona(false);
      limpiarRequiredFrontendPersonaWizard();
      tipoRegistroAnterior = tipoPersonaWizard();
      mostrarPasoPersonaWizard(pasoInicialPorErroresPersonaWizard());

     // Si el navegador restaura la pagina desde cache, se vuelve a limpiar en modo registrar.
     window.addEventListener('pageshow', () => {
         if (tieneErroresServidorPersona) return;

         limpiarRegistroNuevoPersonaWizard();
         limpiarRequiredFrontendPersonaWizard();
         tipoRegistroAnterior = tipoPersonaWizard();
         mostrarPasoPersonaWizard(0);
     });
 </script>

 <!-- SCRIPT RESPONSABLES -->
 <script>
     let indiceResponsable = 0;
     let telefonosResponsableTemporal = [];
     let rubrosResponsableTemporal = [];
     let responsableEditandoElemento = null;
     let responsableEditandoIndice = null;
     let responsableEnReemplazo = false;
     let pdfTemporalResponsableModal = null;
     let versionCargaTerritorioResponsable = 0;

     // Aplica el selector buscable a los niveles territoriales que se cargan dinámicamente.
     function inicializarSelectorTerritorioResponsable(select, etiqueta) {
         if (!select || typeof TomSelect === 'undefined' || select.tomselect) {
             return;
         }

         new TomSelect(select, {
             create: false,
             allowEmptyOption: true,
             maxOptions: 500,
             searchField: ['text'],
             placeholder: `Buscar ${String(etiqueta || 'territorio').toLowerCase()}`,
         });
     }

     function limpiarNivelesTerritorioResponsable() {
         const niveles = document.querySelector('[data-territorio-responsable-niveles]');

         niveles?.querySelectorAll('.territorio-responsable-select').forEach(select => {
             select.tomselect?.destroy();
         });

         if (niveles) {
             niveles.innerHTML = '';
         }
     }

     function seleccionarPaisResponsableModal(valor) {
         const select = document.getElementById('nuevo_id_pais_responsable');
         const contenedor = document.querySelector('[data-pais-responsable]');

         if (!select) return;

         select.value = valor || '';
         select.dispatchEvent(new Event('change', { bubbles: true }));
         contenedor?.classList.remove('is-open');
         actualizarPaisResponsableModal();
     }

     function actualizarPaisResponsableModal() {
         const select = document.getElementById('nuevo_id_pais_responsable');
         const buscador = document.querySelector('[data-pais-responsable-buscar]');
         const botonLimpiar = document.querySelector('[data-pais-responsable-limpiar]');
         const opcion = select?.options?.[select.selectedIndex];
         const seleccionValida = Boolean(opcion?.value);

         if (buscador) {
             buscador.value = seleccionValida
                 ? (opcion.dataset.nombre || opcion.textContent.trim())
                 : '';
         }

         botonLimpiar?.classList.toggle('is-visible', seleccionValida);
     }

     function renderizarPaisesResponsableModal(filtro = '') {
         const select = document.getElementById('nuevo_id_pais_responsable');
         const lista = document.querySelector('[data-pais-responsable-resultados]');
         const textoFiltro = normalizarBusquedaOcupacionPersonaWizard(filtro);

         if (!select || !lista) return;

         const opciones = Array.from(select.options)
             .filter(opcion => opcion.value)
             .filter(opcion => {
                 const codigo = normalizarBusquedaOcupacionPersonaWizard(opcion.dataset.codigo);
                 const nombre = normalizarBusquedaOcupacionPersonaWizard(opcion.dataset.nombre);

                 return codigo.includes(textoFiltro) || nombre.includes(textoFiltro);
             })
             .slice(0, 50);

         if (opciones.length === 0) {
             lista.innerHTML = '<div class="ocupacion-persona-vacio">No se encontraron países.</div>';
             return;
         }

         lista.innerHTML = opciones.map(opcion => `
             <button type="button"
                 class="ocupacion-persona-opcion ${String(opcion.value) === String(select.value) ? 'is-selected' : ''}"
                 data-pais-responsable-id="${escaparHtmlPersonaWizard(opcion.value)}">
                 <span class="ocupacion-persona-codigo">${escaparHtmlPersonaWizard(opcion.dataset.codigo || '')}</span>
                 <span class="ocupacion-persona-descripcion">${escaparHtmlPersonaWizard(opcion.dataset.nombre || '')}</span>
                 <span class="ocupacion-persona-check">
                     ${String(opcion.value) === String(select.value) ? '<i class="fa-solid fa-check"></i>' : ''}
                 </span>
             </button>
         `).join('');
     }

     function urlTerritorioResponsable(tipo, idTerritorio) {
         const contenedor = document.querySelector('[data-territorio-responsable]');
         const plantilla = contenedor?.dataset[tipo === 'ruta' ? 'urlRuta' : 'urlHijos'] || '';

         return plantilla.replace('__ID__', encodeURIComponent(idTerritorio));
     }

     function guardarTerritorioFinalResponsable(idTerritorio, nombre = '') {
         const campo = document.getElementById('nuevo_id_territorio');

         if (!campo) return;

         campo.innerHTML = '<option value="">Seleccione territorio</option>';

         if (idTerritorio) {
             const opcion = document.createElement('option');
             opcion.value = idTerritorio;
             opcion.textContent = nombre || 'Territorio seleccionado';
             opcion.selected = true;
             campo.appendChild(opcion);
         }

         campo.value = idTerritorio || '';
         limpiarErrorCampoResponsable('nuevo_id_territorio');
     }

     async function consultarTerritorioResponsable(tipo, idTerritorio) {
         if (!idTerritorio) return [];

         const respuesta = await fetch(urlTerritorioResponsable(tipo, idTerritorio), {
             headers: {
                 Accept: 'application/json',
             },
         });

         if (!respuesta.ok) {
             throw new Error('No se pudo cargar la información territorial.');
         }

         return respuesta.json();
     }

     async function agregarNivelTerritorioResponsable(idPadre, idSeleccionado = '', version = versionCargaTerritorioResponsable) {
         const niveles = document.querySelector('[data-territorio-responsable-niveles]');
         const hijos = await consultarTerritorioResponsable('hijos', idPadre);

         if (!niveles || version !== versionCargaTerritorioResponsable || hijos.length === 0) {
             return false;
         }

         const indiceNivel = niveles.children.length;
         const bloque = document.createElement('div');
         const etiqueta = hijos[0]?.nivel || 'Territorio';
         const select = document.createElement('select');
         const territorioActual = document.getElementById('nuevo_id_territorio');
         const nombrePadre = territorioActual?.options[territorioActual.selectedIndex]?.textContent?.trim() || '';

         bloque.dataset.territorioResponsableNivel = String(indiceNivel);
         bloque.innerHTML = `
             <label class="mb-1 block text-sm font-medium text-slate-700">
                 ${escaparHtmlPersonaWizard(etiqueta)}
             </label>
         `;

         select.className = 'territorio-responsable-select';
         select.innerHTML = `
             <option value="">Seleccione ${escaparHtmlPersonaWizard(etiqueta.toLowerCase())}</option>
             ${hijos.map(hijo => `
                 <option value="${escaparHtmlPersonaWizard(hijo.id)}">
                     ${escaparHtmlPersonaWizard(hijo.nombre)}
                 </option>
             `).join('')}
         `;
         select.value = String(idSeleccionado || '');
         select.disabled = document.querySelector('[data-territorio-responsable]')?.dataset.bloqueado === '1';
         select.dataset.idPadre = String(idPadre || '');
         select.dataset.nombrePadre = nombrePadre;

         select.addEventListener('change', function() {
             const opcion = this.options[this.selectedIndex];

             if (!this.value) {
                 guardarTerritorioFinalResponsable(this.dataset.idPadre, this.dataset.nombrePadre);
                 return;
             }

             guardarTerritorioFinalResponsable(this.value, opcion?.textContent.trim());
         });

         bloque.appendChild(select);
         niveles.appendChild(bloque);
         inicializarSelectorTerritorioResponsable(select, etiqueta);

         return true;
     }

     async function seleccionarPaisTerritorioResponsable() {
         const pais = document.getElementById('nuevo_id_pais_responsable');
         const opcion = pais?.options[pais.selectedIndex];

         versionCargaTerritorioResponsable++;
         const versionActual = versionCargaTerritorioResponsable;

         limpiarNivelesTerritorioResponsable();

         if (!pais?.value) {
             guardarTerritorioFinalResponsable('', '');
             return;
         }

         guardarTerritorioFinalResponsable(pais.value, opcion?.textContent.trim());

         try {
             await agregarNivelTerritorioResponsable(pais.value, '', versionActual);
         } catch (error) {
             console.warn('No se pudieron cargar territorios dependientes.', error);
         }
     }

     async function cargarRutaTerritorioResponsable(idTerritorio) {
         const pais = document.getElementById('nuevo_id_pais_responsable');

         versionCargaTerritorioResponsable++;
         const versionActual = versionCargaTerritorioResponsable;

         limpiarNivelesTerritorioResponsable();

         if (!idTerritorio || !pais) {
             if (pais) pais.value = '';
             guardarTerritorioFinalResponsable('', '');
             return;
         }

         try {
             const ruta = await consultarTerritorioResponsable('ruta', idTerritorio);

             if (versionActual !== versionCargaTerritorioResponsable || ruta.length === 0) return;

             const paisRuta = ruta[0];

             if (!Array.from(pais.options).some(opcion => String(opcion.value) === String(paisRuta.id))) {
                 pais.add(new Option(paisRuta.nombre, paisRuta.id));
             }

             pais.value = String(paisRuta.id);
             actualizarPaisResponsableModal();
             guardarTerritorioFinalResponsable(paisRuta.id, paisRuta.nombre);

             if (ruta.length > 1) {
                 const territorioSegundoNivel = ruta[1];
                 const agregado = await agregarNivelTerritorioResponsable(
                     paisRuta.id,
                     territorioSegundoNivel.id,
                     versionActual
                 );

                 if (!agregado || versionActual !== versionCargaTerritorioResponsable) return;

                 guardarTerritorioFinalResponsable(
                     territorioSegundoNivel.id,
                     territorioSegundoNivel.nombre
                 );
             }
         } catch (error) {
             guardarTerritorioFinalResponsable('', '');
         }
     }

     function reiniciarTerritorioResponsable() {
         const pais = document.getElementById('nuevo_id_pais_responsable');

         versionCargaTerritorioResponsable++;
         if (pais) {
             pais.value = '';
         }
         actualizarPaisResponsableModal();
         limpiarNivelesTerritorioResponsable();
         guardarTerritorioFinalResponsable('', '');
     }

     function bloquearTerritorioResponsable(bloqueado) {
         const contenedor = document.querySelector('[data-territorio-responsable]');

         if (!contenedor) return;

         contenedor.dataset.bloqueado = bloqueado ? '1' : '0';
         const pais = document.getElementById('nuevo_id_pais_responsable');
         const buscadorPais = document.querySelector('[data-pais-responsable-buscar]');

         if (pais) pais.disabled = bloqueado;
         if (buscadorPais) buscadorPais.disabled = bloqueado;

         document.querySelectorAll('.territorio-responsable-select')
             .forEach(select => {
                 select.disabled = bloqueado;

                 if (select.tomselect) {
                     bloqueado ? select.tomselect.disable() : select.tomselect.enable();
                 }
             });
     }

     function abrirModalResponsable() {
         const responsableActual = document.querySelector('#listaResponsablesEmpresa .responsable-agregado');

         responsableEditandoElemento = responsableActual;
         responsableEditandoIndice = responsableActual
             ? indiceFormularioResponsableDesdeItem(responsableActual)
             : null;
         responsableEnReemplazo = Boolean(responsableActual);
         limpiarModalResponsable();
         configurarEncabezadoModalResponsable(false, responsableEnReemplazo);
         document.getElementById('modalNuevoResponsable').classList.remove('hidden');
         prepararModoPersonaNueva();
     }

     function cerrarModalResponsable() {
         document.getElementById('modalNuevoResponsable').classList.add('hidden');
         responsableEditandoElemento = null;
         responsableEditandoIndice = null;
         responsableEnReemplazo = false;
         configurarEncabezadoModalResponsable(false);
     }

     function configurarEncabezadoModalResponsable(esEdicion, esReemplazo = false) {
         const titulo = document.getElementById('tituloModalResponsable');
         const boton = document.getElementById('btnGuardarResponsableModal');

         if (titulo) {
             titulo.textContent = esEdicion ? 'Editar responsable' : esReemplazo ? 'Cambiar responsable' : 'Registrar responsable';
         }

         if (boton) {
             boton.textContent = esEdicion ? 'Guardar cambios' : esReemplazo ? 'Confirmar cambio' : 'Agregar responsable';
         }
     }

     function prepararModoPersonaNueva() {
         desbloquearDatosPersonaResponsable();
         bloquearSelectorPersonaResponsable(false);

         document.getElementById('nuevo_id_persona_existente').value = '';

         document.getElementById('formTelefonosResponsable').classList.remove('hidden');
         document.getElementById('formRubrosResponsable').classList.remove('hidden');

         document.getElementById('textoModoTelefonosResponsable').innerText =
             'Persona nueva: puede agregar uno o varios teléfonos.';

         document.getElementById('textoModoRubrosResponsable').innerText =
             'Persona nueva: puede agregar uno o varios rubros.';
     }

     // Editar actualiza los datos del responsable vinculado. Cambiar permite
     // buscar otra persona o registrar una nueva para reemplazarlo.
     function estaEditandoDatosResponsable() {
         return Boolean(responsableEditandoElemento && !responsableEnReemplazo);
     }

     function prepararModoPersonaExistente() {
         if (estaEditandoDatosResponsable()) {
             prepararModoEdicionResponsable();
             return;
         }

         bloquearDatosPersonaResponsable();

         document.getElementById('formTelefonosResponsable').classList.remove('hidden');
         document.getElementById('formRubrosResponsable').classList.remove('hidden');

         document.getElementById('textoModoTelefonosResponsable').innerText =
             'Persona existente: los teléfonos solo se muestran como información.';

         document.getElementById('textoModoRubrosResponsable').innerText =
             'Persona existente: los rubros solo se muestran como información.';
         document.getElementById('textoModoTelefonosResponsable').innerText =
             'Persona existente: puede actualizar los telefonos de su registro propio.';

         document.getElementById('textoModoRubrosResponsable').innerText =
             'Persona existente: puede actualizar los rubros de su registro propio.';
     }

     function prepararModoEdicionResponsable() {
         desbloquearDatosPersonaResponsable();
         bloquearSelectorPersonaResponsable(true);

         document.getElementById('formTelefonosResponsable').classList.remove('hidden');
         document.getElementById('formRubrosResponsable').classList.remove('hidden');

         document.getElementById('textoModoTelefonosResponsable').innerText =
             'Puede actualizar los telefonos del responsable.';

         document.getElementById('textoModoRubrosResponsable').innerText =
             'Puede actualizar los rubros del responsable.';
     }

     // Al editar se conserva la persona vinculada y solo se habilitan sus datos.
     // Esto evita reemplazarla accidentalmente desde el selector superior.
     function bloquearSelectorPersonaResponsable(bloqueado) {
         const selector = document.getElementById('modal_id_persona_responsable');
         if (!selector) return;

         selector.disabled = bloqueado;

         if (selector.tomselect) {
             bloqueado ? selector.tomselect.disable() : selector.tomselect.enable();
         }
     }

     function bloquearDatosPersonaResponsable() {
         const ids = [
             'nuevo_domicilio',
             'nuevo_nit',
             'nuevo_correo',
             'nuevo_nombres',
             'nuevo_apellido_paterno',
             'nuevo_apellido_materno',
             'nuevo_apellido_casado',
             'nuevo_ci',
             'nuevo_complemento',
             'nuevo_expedido',
             'nuevo_genero',
             'nuevo_id_ocupacion',
         ];

         ids.forEach(id => {
             const campo = document.getElementById(id);
             if (!campo) return;

             campo.disabled = true;
             campo.tomselect?.disable();
         });

         const fecha = document.querySelector('[name="form_nuevo_fecha_nacimiento"]');
         if (fecha) fecha.disabled = true;

         const buscadorOcupacion = document.querySelector('[data-ocupacion-responsable-buscar]');
         if (buscadorOcupacion) buscadorOcupacion.disabled = true;
     }

     function desbloquearDatosPersonaResponsable() {
         const ids = [
             'nuevo_domicilio',
             'nuevo_nit',
             'nuevo_correo',
             'nuevo_nombres',
             'nuevo_apellido_paterno',
             'nuevo_apellido_materno',
             'nuevo_apellido_casado',
             'nuevo_ci',
             'nuevo_complemento',
             'nuevo_expedido',
             'nuevo_genero',
             'nuevo_id_ocupacion',
         ];

         ids.forEach(id => {
             const campo = document.getElementById(id);
             if (!campo) return;

             campo.disabled = false;
             campo.tomselect?.enable();
         });

         const fecha = document.querySelector('[name="form_nuevo_fecha_nacimiento"]');
         if (fecha) fecha.disabled = false;

         const buscadorOcupacion = document.querySelector('[data-ocupacion-responsable-buscar]');
         if (buscadorOcupacion) buscadorOcupacion.disabled = false;
         bloquearTerritorioResponsable(false);
     }

     function cargarPersonaResponsable() {
         // El selector puede emitir un cambio al sincronizar su valor.
         // Solo la edicion del responsable actual conserva los datos ya cargados.
         if (estaEditandoDatosResponsable()) return;

         const select = document.getElementById('modal_id_persona_responsable');
         const valorSeleccionado = select.value;
         const opcion = select.querySelector(`option[value="${valorSeleccionado}"]`);

         limpiarDatosPersonaResponsable();
         limpiarListasResponsableModal();

         if (!opcion || !opcion.value) {
             prepararModoPersonaNueva();
             return;
         }

         prepararModoPersonaExistente();

         document.getElementById('nuevo_id_persona_existente').value = opcion.value;

         document.getElementById('nuevo_domicilio').value = opcion.dataset.domicilio || '';
         document.getElementById('nuevo_nit').value = opcion.dataset.nit || '';
         document.getElementById('nuevo_correo').value = opcion.dataset.correo || '';
         cargarRutaTerritorioResponsable(opcion.dataset.territorio || '');

         document.getElementById('nuevo_nombres').value = opcion.dataset.nombres || '';
         document.getElementById('nuevo_apellido_paterno').value = opcion.dataset.paterno || '';
         document.getElementById('nuevo_apellido_materno').value = opcion.dataset.materno || '';
         document.getElementById('nuevo_apellido_casado').value = opcion.dataset.casado || '';
         document.getElementById('nuevo_ci').value = opcion.dataset.ci || '';
         document.getElementById('nuevo_complemento').value = opcion.dataset.complemento || '';
         document.getElementById('nuevo_expedido').value = opcion.dataset.expedido || '';
         document.getElementById('nuevo_genero').value = String(opcion.dataset.genero ?? '');
         seleccionarOcupacionResponsableModal(opcion.dataset.idOcupacion || '');

         const fecha = opcion.dataset.fecha ?
             opcion.dataset.fecha.substring(0, 10) :
             '';

         const fechaNacimiento = document.querySelector('[name="form_nuevo_fecha_nacimiento"]');

         if (fechaNacimiento) {

             fechaNacimiento.value = fecha;

             fechaNacimiento.setAttribute('value', fecha);

             fechaNacimiento.dispatchEvent(new InputEvent('input', {
                 bubbles: true
             }));

             fechaNacimiento.dispatchEvent(new Event('change', {
                 bubbles: true
             }));

             fechaNacimiento.dispatchEvent(new Event('blur', {
                 bubbles: true
             }));
         }

         mostrarTelefonosExistentes(opcion.dataset.telefonos, false);
         mostrarRubrosExistentes(opcion.dataset.rubros, false);
     }

     function agregarTelefonoResponsableModal() {
         const numeroInput = document.getElementById('nuevo_telefono');
         const estadoInput = document.getElementById('nuevo_estado_telefono');

         const numero = numeroInput.value.trim();
         const estado = estadoInput.value;

         if (numero === '') {
             mostrarErrorCampoResponsable('nuevo_telefono', 'Ingrese el número de teléfono.');
             return;
         }

         limpiarErrorCampoResponsable('nuevo_telefono');

         telefonosResponsableTemporal.push({
             numero: numero,
             estado: estado
         });

         renderTelefonosResponsable(false);

         numeroInput.value = '';
         estadoInput.value = 'ACTIVO';
     }

     function renderTelefonosResponsable(soloLectura = false) {
         const lista = document.getElementById('listaTelefonosResponsableModal');
         lista.innerHTML = '';

         if (telefonosResponsableTemporal.length === 0) {
             lista.innerHTML = `
                <span id="mensajeSinTelefonosResponsableModal" class="text-sm text-gray-500">
                    No tiene teléfonos registrados.
                </span>
            `;
             return;
         }

         telefonosResponsableTemporal.forEach((telefono, index) => {
             const item = document.createElement('div');

             item.className =
                 'inline-flex items-center gap-2 px-3 py-2 rounded-full bg-white border border-gray-200 shadow-sm text-sm';

             item.innerHTML = `
                <span class="font-medium text-gray-700">${telefono.numero}</span>

                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                    ${telefono.estado}
                </span>

                ${soloLectura ? '' : `
                                          <button type="button"
                                              onclick="quitarTelefonoResponsableModal(${index})"
                                              class="text-red-500 hover:text-red-700 text-base font-bold leading-none">
                                              ×
                                          </button>
                                      `}
            `;

             lista.appendChild(item);
         });
     }

     function quitarTelefonoResponsableModal(index) {
         telefonosResponsableTemporal.splice(index, 1);
         renderTelefonosResponsable(false);
     }

     function mostrarTelefonosExistentes(telefonosJson, soloLectura = true) {
         let telefonos = [];

         try {
             telefonos = JSON.parse(telefonosJson || '[]');
         } catch (e) {
             telefonos = [];
         }

         telefonosResponsableTemporal = telefonos.map(telefono => ({
             id: telefono.id ?? '',
             numero: telefono.numero ?? '',
             estado: normalizarEstadoTelefono(telefono.estado),
         }));

         renderTelefonosResponsable(soloLectura);
     }

     function cerrarSelectorRubroResponsableModal() {
         const contenedor = document.querySelector('[data-rubro-responsable-combobox]');

         contenedor?.classList.remove('is-open');
     }

     function etiquetaRubroCaebPersonaWizard(rubro = {}) {
         const codigo = rubro.codigo_caeb ?? rubro.codigo ?? '';
         const nombre = rubro.nombre ?? '';

         return [codigo, nombre].filter(Boolean).join(' - ') || 'Sin rubro';
     }

     function renderOpcionesRubroResponsableModal(filtro = '') {
         const catalogo = document.getElementById('rubroResponsableSelectorCatalogo');
         const lista = document.querySelector('[data-rubro-responsable-options-list]');
         const idsSeleccionados = rubrosResponsableTemporal
             .map(rubro => String(rubro.id || ''))
             .filter(Boolean);
         const textoFiltro = filtro.trim().toLowerCase();

         if (!catalogo || !lista) return;

         const opciones = Array.from(catalogo.options)
             .filter(option => option.value)
             .filter(option => !idsSeleccionados.includes(String(option.value)))
             .filter(option => {
                 const etiqueta = option.dataset.etiqueta || option.text.trim();
                 return etiqueta.toLowerCase().includes(textoFiltro);
             });

         if (opciones.length === 0) {
             lista.innerHTML = '<div class="ocupacion-persona-vacio">No se encontraron rubros disponibles.</div>';
             return;
         }

         lista.innerHTML = opciones.map(option => `
             <button type="button"
                 class="ocupacion-persona-opcion rubro-responsable-opcion"
                 data-rubro-responsable-option="${escaparHtmlPersonaWizard(option.value)}">
                 <span class="ocupacion-persona-descripcion">
                     ${escaparHtmlPersonaWizard(option.dataset.etiqueta || option.text.trim())}
                 </span>
             </button>
         `).join('');
     }

     function agregarRubroResponsableModal(idRubro) {
         const opcion = Array.from(
             document.getElementById('rubroResponsableSelectorCatalogo')?.options || []
         ).find(item => String(item.value) === String(idRubro));

         if (!opcion) return;

         const yaSeleccionado = rubrosResponsableTemporal.some(
             rubro => String(rubro.id || '') === String(idRubro)
         );

         if (yaSeleccionado) return;

         rubrosResponsableTemporal.push({
             id: opcion.value,
             codigo_caeb: opcion.dataset.codigo || '',
             nombre: opcion.dataset.nombre || opcion.text.trim(),
             estado: 'ACTIVO',
         });

         renderRubrosResponsable(false);
         const buscador = document.querySelector('[data-rubro-responsable-search]');
         if (buscador) buscador.value = '';
         cerrarSelectorRubroResponsableModal();
     }

     function renderRubrosResponsable(soloLectura = false) {
         const lista = document.getElementById('listaRubrosResponsableModal');
         const resumen = document.getElementById('resumenRubrosResponsableModal');

         if (!lista) return;

         lista.innerHTML = '';

         if (resumen) {
             resumen.textContent = `Rubros seleccionados (${rubrosResponsableTemporal.length})`;
         }

         if (rubrosResponsableTemporal.length === 0) {
             lista.innerHTML = `
                <span id="mensajeSinRubrosResponsableModal" class="text-sm text-gray-500">
                    No tiene rubros registrados.
                </span>
            `;
             renderOpcionesRubroResponsableModal(
                 document.querySelector('[data-rubro-responsable-search]')?.value || ''
             );
             return;
         }

         rubrosResponsableTemporal.forEach((rubro, index) => {
             const item = document.createElement('span');
             item.className = 'persona-rubro-chip';

             item.innerHTML = `
                <span>${escaparHtmlPersonaWizard(etiquetaRubroCaebPersonaWizard(rubro))}</span>

                ${soloLectura ? '' : `
                    <button type="button"
                        onclick="quitarRubroResponsableModal(${index})"
                        class="persona-rubro-chip-remove">x</button>
                `}
            `;

             lista.appendChild(item);
         });

         renderOpcionesRubroResponsableModal(
             document.querySelector('[data-rubro-responsable-search]')?.value || ''
         );
     }

     function quitarRubroResponsableModal(index) {
         rubrosResponsableTemporal.splice(index, 1);
         renderRubrosResponsable(false);
     }

     function mostrarRubrosExistentes(rubrosJson, soloLectura = true) {
         let rubros = [];

         try {
             rubros = JSON.parse(rubrosJson || '[]');
         } catch (e) {
             rubros = [];
         }

         rubrosResponsableTemporal = rubros.map(rubro => ({
             id: rubro.id ?? rubro.id_rubro ?? '',
             codigo_caeb: rubro.codigo_caeb ?? rubro.codigo ?? '',
             nombre: rubro.nombre ?? '',
             // Mantiene compatibilidad con rubros viejos que pudieron llegar como 0/1.
             estado: rubro.estado === '0' || rubro.estado === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO',
         }));

         renderRubrosResponsable(soloLectura);
     }

     // Recalcula los numeros visibles cuando se agrega o quita un responsable.
     function actualizarNumerosResponsablesEmpresa() {
         const responsables = document.querySelectorAll('.responsable-agregado');

         responsables.forEach((item, index) => {
             const numero = item.querySelector('.responsables-review-number');
             if (!numero) return;
             numero.textContent = index + 1;
         });

         const botonGestion = document.getElementById('btnGestionarResponsableEmpresa');
         if (botonGestion) {
             botonGestion.textContent = responsables.length ? 'Cambiar responsable' : 'Agregar responsable';
         }

         actualizarProgresoPersonaWizard();
     }

     // Muestra telefonos o rubros dentro de la fila del responsable agregado.
     function chipsResponsableEmpresa(registros, campoPrincipal, campoSecundario) {
         if (!Array.isArray(registros) || registros.length === 0) {
             return '<span class="responsables-review-empty-inline">Sin registros</span>';
         }

         return registros.map((registro, index) => `
            <span class="responsables-review-chip">
                ${index + 1}. ${escaparHtmlPersonaWizard(registro[campoPrincipal] || '-')}
                <small>${escaparHtmlPersonaWizard(registro[campoSecundario] || registro.estado || registro.tipo || '-')}</small>
            </span>
        `).join('');
     }

     // Construye la fila visual de un responsable sin cambiar los input hidden que usa el controlador.
     function plantillaResponsableEmpresa(datos, hiddenTelefonos = '', hiddenRubros = '', archivoRespaldo = null) {
         const nombreCompleto = datos.nombreCompleto || 'Responsable agregado';
         const tipoResponsable = datos.tipoResponsable || 'EXISTENTE';
         const indiceFormulario = Number.isInteger(datos.indiceFormulario) ? datos.indiceFormulario : indiceResponsable;
         const numeroVisible = datos.numeroVisible || indiceFormulario + 1;
         const etiquetaTipo = tipoResponsable === 'EXISTENTE' ? 'Existente' : 'Nuevo';
         const territorioTexto = datos.territorioNombre
             || textoSelectPorValorPersonaWizard('#nuevo_id_territorio', datos.idTerritorio)
             || '-';
         const estado = datos.estadoResponsable || 'ACTIVO';
         const telefonosVisibles = chipsResponsableEmpresa(datos.telefonos || [], 'numero', 'estado');
         const rubrosVisibles = chipsResponsableEmpresa(
             (datos.rubros || []).map(rubro => ({
                 ...rubro,
                 etiqueta: etiquetaRubroCaebPersonaWizard(rubro),
             })),
             'etiqueta',
             'estado'
         );

         return `
            <div class="responsables-review-title">
                <span class="responsables-review-number">${numeroVisible}</span>
                <div>
                    <strong>${escaparHtmlPersonaWizard(nombreCompleto)}</strong>
                    <small>${escaparHtmlPersonaWizard(etiquetaTipo)}${datos.idPersonaExistente ? ' | ID persona: ' + escaparHtmlPersonaWizard(datos.idPersonaExistente) : ' | Persona nueva'}</small>
                </div>

                <span class="responsables-review-pill ${estado === 'ACTIVO' ? 'is-ok' : ''}">${escaparHtmlPersonaWizard(estado)}</span>

                <div class="responsables-review-actions">
                    <button type="button" onclick="editarResponsableEmpresa(this)" class="responsables-review-edit">
                        Editar
                    </button>

                    <button type="button" onclick="quitarResponsableEmpresa(this)" class="responsables-review-remove">
                        Quitar
                    </button>
                </div>
            </div>

            <div class="responsables-review-grid">
                <section>
                    <h6>Identificacion del responsable</h6>
                    ${datoResponsableRevisionPersonaWizard('CI', datos.ci || '-')}
                    ${datoResponsableRevisionPersonaWizard('NIT', datos.nit || '-')}
                    ${datoResponsableRevisionPersonaWizard('Complemento', datos.complemento || '-')}
                    ${datoResponsableRevisionPersonaWizard('Expedido', datos.expedido || '-')}
                </section>

                <section>
                    <h6>Contacto del responsable</h6>
                    ${datoResponsableRevisionPersonaWizard('Correo', datos.correo || '-')}
                    ${datoResponsableRevisionPersonaWizard('Domicilio del responsable', datos.domicilio || '-')}
                    ${datoResponsableRevisionPersonaWizard('Territorio del responsable', territorioTexto)}
                </section>

                <section>
                    <h6>Datos personales del responsable</h6>
                    ${datoResponsableRevisionPersonaWizard('Nacimiento', fechaCortaPersonaWizard(datos.fechaNacimiento))}
                    ${datoResponsableRevisionPersonaWizard('Genero', generoTextoPersonaWizard(datos.genero))}
                    ${datoResponsableRevisionPersonaWizard('Ocupacion', datos.ocupacion || '-')}
                </section>

                <section>
                    <h6>Rol del responsable</h6>
                    ${datoResponsableRevisionPersonaWizard('Rol', datos.rolNombre || '-')}
                    ${respaldoResponsableRevisionPersonaWizard(datos.urlRespaldo, archivoRespaldo, datos.urlRespaldoVer)}
                </section>

                <section class="is-list">
                    <h6>Telefonos del responsable</h6>
                    <div>${telefonosVisibles}</div>
                </section>

                <section class="is-list">
                    <h6>Rubros del responsable</h6>
                    <div>${rubrosVisibles}</div>
                </section>
            </div>

            <input type="hidden" name="responsables[${indiceFormulario}][tipo]" value="${tipoResponsable}">
            <input type="hidden" name="responsables[${indiceFormulario}][id_persona]" value="${datos.idPersonaExistente || ''}">

            <input type="hidden" name="responsables[${indiceFormulario}][domicilio]" value="${datos.domicilio || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][nit]" value="${datos.nit || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][correo]" value="${datos.correo || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][id_territorio]" value="${datos.idTerritorio || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][territorio_nombre]" value="${escaparHtmlPersonaWizard(datos.territorioNombre || territorioTexto)}">

            <input type="hidden" name="responsables[${indiceFormulario}][nombres]" value="${datos.nombres || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][apellido_paterno]" value="${datos.paterno || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][apellido_materno]" value="${datos.materno || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][apellido_casado]" value="${datos.casado || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][ci]" value="${datos.ci || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][complemento]" value="${datos.complemento || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][expedido]" value="${datos.expedido || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][fecha_nacimiento]" value="${datos.fechaNacimiento || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][genero]" value="${datos.genero ?? ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][id_ocupacion]" value="${datos.idOcupacion || ''}">

            <input type="hidden" name="responsables[${indiceFormulario}][id_rol]" value="${datos.idRol || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][fecha_registro]" value="${datos.fechaRegistro || ''}">
            <input type="hidden" name="responsables[${indiceFormulario}][fecha_baja]" value="${datos.fechaBaja || ''}">
            ${datos.urlRespaldo ? `<input type="hidden" name="responsables[${indiceFormulario}][url_respaldo]" value="${datos.urlRespaldo}">` : ''}
            ${datos.urlRespaldoVer ? `<input type="hidden" name="responsables[${indiceFormulario}][url_respaldo_ver]" value="${escaparHtmlPersonaWizard(datos.urlRespaldoVer)}">` : ''}
            <input type="hidden" name="responsables[${indiceFormulario}][estado]" value="${estado}">

            ${hiddenTelefonos}
            ${hiddenRubros}
        `;
     }

     function indiceFormularioResponsableDesdeItem(item) {
         const input = item?.querySelector('input[name^="responsables["]');
         const coincidencia = input?.name?.match(/^responsables\[(\d+)\]/);

         return coincidencia ? Number(coincidencia[1]) : indiceResponsable;
     }

     function sublistaResponsableDesdeItem(item, tipoLista) {
         const patron = tipoLista === 'telefonos'
             ? /\[telefonos\]\[(\d+)\]\[(id|numero|estado)\]$/
             : /\[rubros\]\[(\d+)\]\[(id|codigo_caeb|nombre|estado)\]$/;
         const agrupados = {};

         item.querySelectorAll('input[name]').forEach(input => {
             const coincidencia = input.name.match(patron);
             if (!coincidencia) return;

             agrupados[coincidencia[1]] = agrupados[coincidencia[1]] || {};
             agrupados[coincidencia[1]][coincidencia[2]] = input.value;
         });

         return Object.values(agrupados);
     }

     function seleccionarPersonaResponsableModal(valor) {
         const select = document.getElementById('modal_id_persona_responsable');

         if (select?.tomselect) {
             select.tomselect.setValue(valor || '', true);
         } else if (select) {
             select.value = valor || '';
         }
     }

     function seleccionarOcupacionResponsableModal(valor) {
         const select = document.getElementById('nuevo_id_ocupacion');
         const contenedor = document.querySelector('[data-ocupacion-responsable]');

         if (!select) return;

         select.value = valor || '';
         select.dispatchEvent(new Event('change', { bubbles: true }));
         contenedor?.classList.remove('is-open');
         actualizarOcupacionResponsableModal();
     }

     function actualizarOcupacionResponsableModal() {
         const select = document.getElementById('nuevo_id_ocupacion');
         const buscador = document.querySelector('[data-ocupacion-responsable-buscar]');
         const botonLimpiar = document.querySelector('[data-ocupacion-responsable-limpiar]');
         const opcion = select?.options?.[select.selectedIndex];
         const seleccionValida = Boolean(opcion?.value);

         if (buscador) {
             buscador.value = seleccionValida ? opcion.text.trim() : '';
         }

         botonLimpiar?.classList.toggle('is-visible', seleccionValida);
     }

     function renderizarOcupacionesResponsableModal(filtro = '') {
         const select = document.getElementById('nuevo_id_ocupacion');
         const lista = document.querySelector('[data-ocupacion-responsable-resultados]');
         const textoFiltro = normalizarBusquedaOcupacionPersonaWizard(filtro);

         if (!select || !lista) return;

         const opciones = Array.from(select.options)
             .filter(opcion => opcion.value)
             .filter(opcion => {
                 const codigo = normalizarBusquedaOcupacionPersonaWizard(opcion.dataset.codigo);
                 const descripcion = normalizarBusquedaOcupacionPersonaWizard(opcion.dataset.descripcion);

                 return codigo.includes(textoFiltro) || descripcion.includes(textoFiltro);
             })
             .slice(0, 50);

         if (opciones.length === 0) {
             lista.innerHTML = '<div class="ocupacion-persona-vacio">No se encontraron ocupaciones.</div>';
             return;
         }

         lista.innerHTML = opciones.map(opcion => `
             <button type="button"
                 class="ocupacion-persona-opcion ${String(opcion.value) === String(select.value) ? 'is-selected' : ''}"
                 data-ocupacion-responsable-id="${escaparHtmlPersonaWizard(opcion.value)}">
                 <span class="ocupacion-persona-codigo">${escaparHtmlPersonaWizard(opcion.dataset.codigo || '')}</span>
                 <span class="ocupacion-persona-descripcion">${escaparHtmlPersonaWizard(opcion.dataset.descripcion || '')}</span>
                 <span class="ocupacion-persona-check">
                     ${String(opcion.value) === String(select.value) ? '<i class="fa-solid fa-check"></i>' : ''}
                 </span>
             </button>
         `).join('');
     }

     function descripcionOcupacionResponsableModal() {
         const select = document.getElementById('nuevo_id_ocupacion');
         const opcion = select?.options?.[select.selectedIndex];

         return opcion?.dataset?.descripcion || '';
     }

     function asignarFechaResponsableModal(nombre, valor) {
         const fecha = String(valor || '').trim().split('T')[0].split(' ')[0];
         const campo = document.querySelector(`[name="${nombre}"]`);

         if (!campo) return;

         campo.value = fecha;
         campo.setAttribute('value', fecha);
         campo.dispatchEvent(new InputEvent('input', { bubbles: true }));
         campo.dispatchEvent(new Event('change', { bubbles: true }));
         campo.dispatchEvent(new Event('blur', { bubbles: true }));
     }

     // Encuentra si el responsable ya esta agregado en la lista temporal de la empresa.
     // Se compara por id_persona cuando es una persona existente y por CI cuando es una persona nueva.
     function encontrarResponsableEmpresaAgregado(idPersonaExistente, ci, itemEditando = null) {
         const idNormalizado = String(idPersonaExistente || '').trim();
         const ciNormalizado = String(ci || '').trim().toLowerCase();
         const responsablesAgregados = document.querySelectorAll('#listaResponsablesEmpresa .responsable-agregado');

         return Array.from(responsablesAgregados).find(item => {
             if (itemEditando && item === itemEditando) {
                 return false;
             }

             const idRegistrado = String(valorOcultoResumenPersonaWizard(item, 'id_persona') || '').trim();
             const ciRegistrado = String(valorOcultoResumenPersonaWizard(item, 'ci') || '').trim().toLowerCase();

             return (idNormalizado && idRegistrado === idNormalizado)
                 || (ciNormalizado && ciRegistrado === ciNormalizado);
         });
     }

     // Quita avisos generales del modal para que no queden mensajes viejos al corregir datos.
     function limpiarAvisoModalResponsable() {
         document.getElementById('avisoResponsableDuplicado')?.remove();
     }

     // Muestra un aviso dentro del modal. No abre otro modal y no cierra lo que el usuario esta llenando.
     function mostrarAvisoModalResponsable(mensaje, desplazarAlInicio = true) {
         const cuerpoModal = document.querySelector('#modalNuevoResponsable [data-modal-body-responsable]');

         if (!cuerpoModal) return;

         limpiarAvisoModalResponsable();

         const aviso = document.createElement('div');
         aviso.id = 'avisoResponsableDuplicado';
         aviso.className = 'responsable-modal-warning';
         aviso.textContent = mensaje;

         cuerpoModal.prepend(aviso);

         if (desplazarAlInicio) {
             cuerpoModal.scrollTo({ top: 0, behavior: 'smooth' });
         }
     }

     // Edita la fila temporal del responsable sin convertirlo en datos propios de la empresa.
     function editarResponsableEmpresa(boton) {
         const item = boton.closest('.responsable-agregado');
         if (!item) return;

         limpiarModalResponsable();

         responsableEditandoElemento = item;
         responsableEditandoIndice = indiceFormularioResponsableDesdeItem(item);
         responsableEnReemplazo = false;

         configurarEncabezadoModalResponsable(true);
         document.getElementById('modalNuevoResponsable').classList.remove('hidden');

         const idPersona = valorOcultoResumenPersonaWizard(item, 'id_persona');
         seleccionarPersonaResponsableModal(idPersona);
         document.getElementById('nuevo_id_persona_existente').value = idPersona;
         const opcionPersona = Array.from(document.getElementById('modal_id_persona_responsable')?.options || [])
             .find(opcion => String(opcion.value) === String(idPersona));

         document.getElementById('nuevo_domicilio').value = valorOcultoResumenPersonaWizard(item, 'domicilio');
         document.getElementById('nuevo_nit').value = valorOcultoResumenPersonaWizard(item, 'nit');
         document.getElementById('nuevo_correo').value = valorOcultoResumenPersonaWizard(item, 'correo');
         cargarRutaTerritorioResponsable(valorOcultoResumenPersonaWizard(item, 'id_territorio'));
         document.getElementById('nuevo_nombres').value = valorOcultoResumenPersonaWizard(item, 'nombres');
         document.getElementById('nuevo_apellido_paterno').value = valorOcultoResumenPersonaWizard(item, 'apellido_paterno');
         document.getElementById('nuevo_apellido_materno').value = valorOcultoResumenPersonaWizard(item, 'apellido_materno');
         document.getElementById('nuevo_apellido_casado').value = valorOcultoResumenPersonaWizard(item, 'apellido_casado');
         document.getElementById('nuevo_ci').value = valorOcultoResumenPersonaWizard(item, 'ci');
         document.getElementById('nuevo_complemento').value = valorOcultoResumenPersonaWizard(item, 'complemento');
         document.getElementById('nuevo_expedido').value = valorOcultoResumenPersonaWizard(item, 'expedido');
         const generoResponsable = document.getElementById('nuevo_genero');
         const generoGuardado = valorOcultoResumenPersonaWizard(item, 'genero');
         generoResponsable.value = generoGuardado !== ''
             ? generoGuardado
             : String(opcionPersona?.dataset?.genero ?? '');
         generoResponsable.dispatchEvent(new Event('change', { bubbles: true }));
         seleccionarOcupacionResponsableModal(valorOcultoResumenPersonaWizard(item, 'id_ocupacion'));
         document.getElementById('nuevo_estado_responsable').value = valorOcultoResumenPersonaWizard(item, 'estado') || 'ACTIVO';

         const fechaNacimientoGuardada = valorOcultoResumenPersonaWizard(item, 'fecha_nacimiento')
             || opcionPersona?.dataset?.fecha
             || '';
         asignarFechaResponsableModal('nuevo_fecha_nacimiento', fechaNacimientoGuardada);
         // Recupera las fechas de la relación empresa-responsable al abrir el modal para editar.
         asignarFechaResponsableModal(
             'form_nuevo_fecha_registro',
             valorOcultoResumenPersonaWizard(item, 'fecha_registro')
         );
         asignarFechaResponsableModal(
             'form_nuevo_fecha_baja',
             valorOcultoResumenPersonaWizard(item, 'fecha_baja')
         );
         telefonosResponsableTemporal = sublistaResponsableDesdeItem(item, 'telefonos');
         rubrosResponsableTemporal = sublistaResponsableDesdeItem(item, 'rubros');

         const urlRespaldoActual = valorOcultoResumenPersonaWizard(item, 'url_respaldo');
         const urlRespaldoVerActual = valorOcultoResumenPersonaWizard(item, 'url_respaldo_ver');
         const modalResponsable = document.getElementById('modalNuevoResponsable');
         modalResponsable.dataset.urlRespaldoActual = urlRespaldoActual;
         modalResponsable.dataset.urlRespaldoVerActual = urlRespaldoVerActual;
         mostrarRespaldoGuardadoResponsableModal(urlRespaldoActual, urlRespaldoVerActual);

         prepararModoEdicionResponsable();
         renderTelefonosResponsable(false);
         renderRubrosResponsable(false);
     }

     function agregarNuevoResponsableTemporal() {
         const idPersonaExistente = document.getElementById('nuevo_id_persona_existente').value;

         const domicilio = document.getElementById('nuevo_domicilio').value.trim();
         const nit = document.getElementById('nuevo_nit').value.trim();
         const correo = document.getElementById('nuevo_correo').value.trim();
         const idTerritorio = document.getElementById('nuevo_id_territorio').value;
         const territorioNombre = document.getElementById('nuevo_id_territorio')
             ?.selectedOptions?.[0]?.textContent?.trim() || '';

         const nombres = document.getElementById('nuevo_nombres').value.trim();
         const paterno = document.getElementById('nuevo_apellido_paterno').value.trim();
         const materno = document.getElementById('nuevo_apellido_materno').value.trim();
         const casado = document.getElementById('nuevo_apellido_casado').value.trim();
         const ci = document.getElementById('nuevo_ci').value.trim();
         const complemento = document.getElementById('nuevo_complemento').value.trim();
         const expedido = document.getElementById('nuevo_expedido').value.trim();
         const fechaNacimiento = document.querySelector('[name="form_nuevo_fecha_nacimiento"]')?.value ?? '';
         const genero = document.getElementById('nuevo_genero').value;
         const idOcupacion = document.getElementById('nuevo_id_ocupacion').value;
         const ocupacion = descripcionOcupacionResponsableModal();

         const idRol = document.getElementById('nuevo_id_rol').value;
         const rolNombre = textoSelectPorValorPersonaWizard('#nuevo_id_rol', idRol);
         const respaldoInput = document.getElementById('nuevo_url_respaldo');
         const archivoRespaldo = respaldoInput?.files?.[0] ?? null;
         const modalRespaldo = document.getElementById('modalNuevoResponsable');
         const urlRespaldoActual = modalRespaldo?.dataset.urlRespaldoActual || '';
         const urlRespaldoVerActual = modalRespaldo?.dataset.urlRespaldoVerActual || '';
         const archivoRespaldoAnterior = responsableEditandoElemento && !responsableEnReemplazo
             ? responsableEditandoElemento.querySelector('input[type="file"][name*="[archivo_respaldo]"]')
             : null;
         const respaldoExistenteConservado = Boolean(
             (urlRespaldoActual && responsableEditandoElemento && !responsableEnReemplazo)
             || archivoRespaldoAnterior?.files?.length
         );
         const estadoResponsable = document.getElementById('nuevo_estado_responsable').value;
         const fechaRegistro = document.querySelector('[name="form_nuevo_fecha_registro"]')?.value ?? '';
         const fechaBaja = document.querySelector('[name="form_nuevo_fecha_baja"]')?.value ?? '';

         let primerCampoError = null;

         if (idPersonaExistente === '') {
             primerCampoError = validarCampoResponsable(
                 'nuevo_nombres',
                 nombres,
                 'Ingrese los nombres del responsable.',
                 primerCampoError
             );
             primerCampoError = validarCampoResponsable(
                 'nuevo_apellido_paterno',
                 paterno,
                 'Ingrese el apellido paterno del responsable.',
                 primerCampoError
             );
             primerCampoError = validarCampoResponsable(
                 'nuevo_ci',
                 ci,
                 'Ingrese el CI del responsable.',
                 primerCampoError
             );
             primerCampoError = validarCampoResponsable(
                 'nuevo_correo',
                 correo,
                 'Ingrese el correo del responsable.',
                 primerCampoError
             );
             primerCampoError = validarCampoResponsable(
                 'nuevo_id_territorio',
                 idTerritorio,
                 'Seleccione el territorio del responsable.',
                 primerCampoError
             );
             primerCampoError = validarCampoResponsable(
                 'nuevo_genero',
                 genero,
                 'Seleccione el género del responsable.',
                 primerCampoError
             );
         }

         const campoCorreoResponsable = document.getElementById('nuevo_correo');
         if (correo && !campoCorreoResponsable.checkValidity()) {
             const campoCorreoInvalido = mostrarErrorCampoResponsable(
                 'nuevo_correo',
                 'Ingrese un correo válido para el responsable.'
             );
             primerCampoError = primerCampoError || campoCorreoInvalido;
         }

         primerCampoError = validarCampoResponsable(
             'nuevo_id_rol',
             idRol,
             'Seleccione el rol o cargo del responsable.',
             primerCampoError
         );

         const respaldoEsPdf = !archivoRespaldo ||
             archivoRespaldo.type === 'application/pdf' ||
             archivoRespaldo.name.toLowerCase().endsWith('.pdf');

         if (!respaldoEsPdf) {
             const campoRespaldoInvalido = mostrarErrorCampoResponsable(
                 'nuevo_url_respaldo',
                 'El respaldo del responsable debe ser un PDF.'
             );
             primerCampoError = primerCampoError || campoRespaldoInvalido;
         } else if (!archivoRespaldo && !respaldoExistenteConservado) {
             const campoRespaldoInvalido = mostrarErrorCampoResponsable(
                 'nuevo_url_respaldo',
                 'Adjunte el PDF de respaldo del representante legal.'
             );
             primerCampoError = primerCampoError || campoRespaldoInvalido;
         } else {
             limpiarErrorCampoResponsable('nuevo_url_respaldo');
         }

         const responsableDuplicado = encontrarResponsableEmpresaAgregado(
             idPersonaExistente,
             ci,
             responsableEditandoElemento
         );

         if (responsableDuplicado) {
             const campoDuplicado = idPersonaExistente ? 'modal_id_persona_responsable' : 'nuevo_ci';

             mostrarAvisoModalResponsable(
                 'Este responsable ya fue agregado a la empresa. Cierre este modal y use el boton Editar del responsable existente si necesita corregir datos.'
             );

             mostrarErrorCampoResponsable(
                 campoDuplicado,
                 'Este responsable ya existe en la lista de responsables.'
             );

             document.getElementById(campoDuplicado)?.focus?.();
             return;
         }

         if (primerCampoError) {
             mostrarAvisoModalResponsable(
                 'Faltan datos obligatorios. Revise los campos marcados en rojo.',
                 false
             );
             enfocarPrimerErrorResponsable(primerCampoError);
             return;
         }

         const lista = document.getElementById('listaResponsablesEmpresa');
         document.getElementById('mensajeSinResponsables')?.remove();

         const nombreCompleto = `${nombres} ${paterno} ${materno}`.trim();
         const tipoResponsable = idPersonaExistente ? 'EXISTENTE' : 'NUEVO';
         const indiceDestino = responsableEditandoElemento ? responsableEditandoIndice : indiceResponsable;
         const item = responsableEditandoElemento || document.createElement('div');

         item.className = 'responsable-agregado responsable-review-row';
         item.dataset.indiceResponsable = indiceDestino;

         let hiddenTelefonos = '';
         let hiddenRubros = '';

         telefonosResponsableTemporal.forEach((telefono, index) => {
             hiddenTelefonos += `
                ${telefono.id ? `<input type="hidden" name="responsables[${indiceDestino}][telefonos][${index}][id]" value="${telefono.id}">` : ''}
                <input type="hidden" name="responsables[${indiceDestino}][telefonos][${index}][numero]" value="${telefono.numero}">
                <input type="hidden" name="responsables[${indiceDestino}][telefonos][${index}][estado]" value="${telefono.estado}">
            `;
         });

         rubrosResponsableTemporal.forEach((rubro, index) => {
             hiddenRubros += `
                <input type="hidden" name="responsables[${indiceDestino}][rubros][${index}][id]" value="${rubro.id || ''}">
                <input type="hidden" name="responsables[${indiceDestino}][rubros][${index}][codigo_caeb]" value="${escaparHtmlPersonaWizard(rubro.codigo_caeb || '')}">
                <input type="hidden" name="responsables[${indiceDestino}][rubros][${index}][nombre]" value="${escaparHtmlPersonaWizard(rubro.nombre)}">
                <input type="hidden" name="responsables[${indiceDestino}][rubros][${index}][estado]" value="${escaparHtmlPersonaWizard(rubro.estado)}">
            `;
         });

         item.innerHTML = plantillaResponsableEmpresa({
             tipoResponsable,
             idPersonaExistente,
             domicilio,
             nit,
             correo,
             idTerritorio,
             territorioNombre,
             nombres,
             paterno,
             materno,
             casado,
             ci,
             complemento,
             expedido,
             fechaNacimiento,
             genero,
             idOcupacion,
             ocupacion,
             idRol,
             rolNombre,
             fechaRegistro,
             fechaBaja,
             estadoResponsable,
             nombreCompleto,
             urlRespaldo: urlRespaldoActual,
             urlRespaldoVer: urlRespaldoVerActual,
             indiceFormulario: indiceDestino,
             numeroVisible: responsableEditandoElemento
                 ? Number(item.querySelector('.responsables-review-number')?.textContent) || indiceDestino + 1
                 : indiceDestino + 1,
             telefonos: telefonosResponsableTemporal,
             rubros: rubrosResponsableTemporal,
         }, hiddenTelefonos, hiddenRubros, archivoRespaldo || archivoRespaldoAnterior?.files?.[0] || null);

         // Adjunta el PDF al responsable agregado para enviarlo junto al formulario final.
         if (archivoRespaldo) {
             if (typeof DataTransfer === 'undefined') {
                 mostrarErrorCampoResponsable('nuevo_url_respaldo', 'Su navegador no pudo adjuntar el PDF. Intente nuevamente.');
                 return;
             }

             const archivoTemporal = new DataTransfer();
             archivoTemporal.items.add(archivoRespaldo);

             const inputArchivo = document.createElement('input');
             inputArchivo.type = 'file';
             inputArchivo.name = `responsables[${indiceDestino}][archivo_respaldo]`;
             inputArchivo.className = 'hidden';
             inputArchivo.files = archivoTemporal.files;

             item.appendChild(inputArchivo);
         } else if (archivoRespaldoAnterior) {
             archivoRespaldoAnterior.name = `responsables[${indiceDestino}][archivo_respaldo]`;
             item.appendChild(archivoRespaldoAnterior);
         }

         if (!responsableEditandoElemento) {
             lista.appendChild(item);
             indiceResponsable++;
         }

         actualizarNumerosResponsablesEmpresa();

         responsableEditandoElemento = null;
         responsableEditandoIndice = null;
         responsableEnReemplazo = false;

         cerrarModalResponsable();
         limpiarModalResponsable();
         sincronizarCuentaUsuarioPersona(true);
         refrescarResumenSiEstaEnRevisionPersonaWizard();
     }

     // Reconstruye un responsable ya agregado cuando la pagina vuelve con errores de validacion.
     // Esto evita perder lo guardado desde el modal si fallo un campo externo al modal.
     function rehidratarResponsablePersonaWizard(responsable) {
         const lista = document.getElementById('listaResponsablesEmpresa');
         if (!lista) return;

         document.getElementById('mensajeSinResponsables')?.remove();

         const tipoResponsable = responsable.tipo || 'EXISTENTE';
         const nombreCompleto = responsable.nombre_completo || [
             responsable.nombres,
             responsable.apellido_paterno,
             responsable.apellido_materno
         ].filter(Boolean).join(' ').trim() || 'Responsable agregado';

         let hiddenTelefonos = '';
         let hiddenRubros = '';

         (responsable.telefonos || []).forEach((telefono, index) => {
             hiddenTelefonos += `
                ${telefono.id ? `<input type="hidden" name="responsables[${indiceResponsable}][telefonos][${index}][id]" value="${telefono.id}">` : ''}
                <input type="hidden" name="responsables[${indiceResponsable}][telefonos][${index}][numero]" value="${telefono.numero || ''}">
                <input type="hidden" name="responsables[${indiceResponsable}][telefonos][${index}][estado]" value="${normalizarEstadoTelefono(telefono.estado)}">
            `;
         });

         (responsable.rubros || []).forEach((rubro, index) => {
             hiddenRubros += `
                <input type="hidden" name="responsables[${indiceResponsable}][rubros][${index}][id]" value="${rubro.id || rubro.id_rubro || ''}">
                <input type="hidden" name="responsables[${indiceResponsable}][rubros][${index}][codigo_caeb]" value="${escaparHtmlPersonaWizard(rubro.codigo_caeb || rubro.codigo || '')}">
                <input type="hidden" name="responsables[${indiceResponsable}][rubros][${index}][nombre]" value="${escaparHtmlPersonaWizard(rubro.nombre || '')}">
                <input type="hidden" name="responsables[${indiceResponsable}][rubros][${index}][estado]" value="${escaparHtmlPersonaWizard(rubro.estado || 'ACTIVO')}">
            `;
         });

         const item = document.createElement('div');

         item.className = 'responsable-agregado responsable-review-row';

         item.innerHTML = `
            <span class="font-medium text-gray-700">${nombreCompleto}</span>

            <span class="px-2 py-0.5 rounded-full text-xs font-medium
                ${tipoResponsable === 'EXISTENTE'
                    ? 'bg-blue-100 text-blue-700'
                    : 'bg-green-100 text-green-700'}">
                ${tipoResponsable}
            </span>

            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-cyan-100 text-cyan-700">
                ${responsable.rol_nombre || responsable.rol || ''}
            </span>

            ${responsable.url_respaldo ? `
                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                    PDF
                </span>
            ` : ''}

            <button type="button"
                onclick="quitarResponsableEmpresa(this)"
                class="text-red-500 hover:text-red-700 text-base font-bold leading-none">
                x
            </button>

            <input type="hidden" name="responsables[${indiceResponsable}][tipo]" value="${tipoResponsable}">
            <input type="hidden" name="responsables[${indiceResponsable}][id_persona]" value="${responsable.id_persona || ''}">

            <input type="hidden" name="responsables[${indiceResponsable}][domicilio]" value="${responsable.domicilio || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][nit]" value="${responsable.nit || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][correo]" value="${responsable.correo || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][id_territorio]" value="${responsable.id_territorio || ''}">

            <input type="hidden" name="responsables[${indiceResponsable}][nombres]" value="${responsable.nombres || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][apellido_paterno]" value="${responsable.apellido_paterno || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][apellido_materno]" value="${responsable.apellido_materno || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][apellido_casado]" value="${responsable.apellido_casado || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][ci]" value="${responsable.ci || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][complemento]" value="${responsable.complemento || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][expedido]" value="${responsable.expedido || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][fecha_nacimiento]" value="${responsable.fecha_nacimiento || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][genero]" value="${responsable.genero ?? ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][id_ocupacion]" value="${responsable.id_ocupacion || ''}">

            <input type="hidden" name="responsables[${indiceResponsable}][id_rol]" value="${responsable.id_rol || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][url_respaldo]" value="${responsable.url_respaldo || ''}">
            <input type="hidden" name="responsables[${indiceResponsable}][estado]" value="${responsable.estado || 'ACTIVO'}">

            ${hiddenTelefonos}
            ${hiddenRubros}
        `;

         item.innerHTML = plantillaResponsableEmpresa({
             tipoResponsable,
             idPersonaExistente: responsable.id_persona || '',
             domicilio: responsable.domicilio || '',
             nit: responsable.nit || '',
             correo: responsable.correo || '',
             idTerritorio: responsable.id_territorio || '',
             territorioNombre: responsable.territorio_nombre || '',
             nombres: responsable.nombres || '',
             paterno: responsable.apellido_paterno || '',
             materno: responsable.apellido_materno || '',
             casado: responsable.apellido_casado || '',
             ci: responsable.ci || '',
             complemento: responsable.complemento || '',
             expedido: responsable.expedido || '',
             fechaNacimiento: responsable.fecha_nacimiento || '',
             genero: responsable.genero ?? '',
             idOcupacion: responsable.id_ocupacion || '',
             ocupacion: responsable.ocupacion || '',
             idRol: responsable.id_rol || '',
             rolNombre: responsable.rol_nombre || responsable.rol || '',
             fechaRegistro: responsable.fecha_registro || '',
             fechaBaja: responsable.fecha_baja || '',
             estadoResponsable: responsable.estado || 'ACTIVO',
             nombreCompleto,
             urlRespaldo: responsable.url_respaldo || '',
             urlRespaldoVer: responsable.url_respaldo_ver || '',
             telefonos: responsable.telefonos || [],
             rubros: responsable.rubros || [],
         }, hiddenTelefonos, hiddenRubros);

         lista.appendChild(item);
         actualizarNumerosResponsablesEmpresa();
         indiceResponsable++;
         sincronizarCuentaUsuarioPersona(!tieneErroresServidorPersona);
         refrescarResumenSiEstaEnRevisionPersonaWizard();
     }

     function quitarResponsableEmpresa(boton) {
         boton.closest('.responsable-agregado').remove();

         const lista = document.getElementById('listaResponsablesEmpresa');

         if (lista.children.length === 0) {
             lista.innerHTML = `
                <span id="mensajeSinResponsables" class="responsables-review-empty">
                    Todavía no se registró un responsable.
                </span>
            `;
         }

         actualizarNumerosResponsablesEmpresa();
         sincronizarCuentaUsuarioPersona(true);
         refrescarResumenSiEstaEnRevisionPersonaWizard();
     }

     function limpiarFechaWire(nombre) {
         const campo = document.querySelector(`[name="${nombre}"]`);

         if (!campo) return;

         campo.value = '';
         campo.setAttribute('value', '');

         campo.dispatchEvent(new InputEvent('input', {
             bubbles: true
         }));
         campo.dispatchEvent(new Event('change', {
             bubbles: true
         }));
         campo.dispatchEvent(new Event('blur', {
             bubbles: true
         }));
     }

     function limpiarDatosPersonaResponsable() {
         const ids = [
             'nuevo_id_persona_existente',
             'nuevo_domicilio',
             'nuevo_nit',
             'nuevo_correo',
             'nuevo_id_territorio',
             'nuevo_nombres',
             'nuevo_apellido_paterno',
             'nuevo_apellido_materno',
             'nuevo_apellido_casado',
             'nuevo_ci',
             'nuevo_complemento',
             'nuevo_expedido',
             'nuevo_genero',
             'nuevo_id_ocupacion',
         ];

         ids.forEach(id => {
             const campo = document.getElementById(id);
             if (campo) campo.value = '';
         });

         reiniciarTerritorioResponsable();
         seleccionarOcupacionResponsableModal('');

         const fecha = document.querySelector('[name="form_nuevo_fecha_nacimiento"]');
         if (fecha) fecha.value = '';
     }

     function limpiarListasResponsableModal() {
         telefonosResponsableTemporal = [];
         rubrosResponsableTemporal = [];

         renderTelefonosResponsable(false);
         renderRubrosResponsable(false);
     }

     // Obtiene un nombre legible desde una URL guardada para mostrarlo en el control PDF.
     function nombreArchivoResponsableDesdeUrl(url) {
         const texto = String(url || '').split('?')[0].split('#')[0];
         const nombre = texto.split('/').pop();

         return nombre ? decodeURIComponent(nombre) : 'PDF guardado';
     }

     // Actualiza el texto y el estado de los botones compactos del respaldo PDF.
     function actualizarVistaRespaldoResponsableModal(nombre, estado, url = '', permiteQuitar = false) {
         const nombrePdf = document.getElementById('responsableModalPdfNombre');
         const estadoPdf = document.getElementById('responsableModalPdfEstado');
         const botonVer = document.getElementById('btnVerRespaldoResponsableModal');
         const botonQuitar = document.getElementById('btnQuitarRespaldoResponsableModal');

         if (nombrePdf) nombrePdf.textContent = nombre || '-';
         if (estadoPdf) estadoPdf.textContent = estado || 'Adjunte el PDF de respaldo del representante legal.';

         if (botonVer) {
             botonVer.dataset.pdfUrl = url || '';
             botonVer.disabled = !url;
         }

         if (botonQuitar) {
             botonQuitar.disabled = !permiteQuitar;
         }
     }

     // Libera el URL temporal creado por el navegador cuando se selecciona otro archivo.
     function liberarPdfTemporalResponsableModal() {
         if (pdfTemporalResponsableModal) {
             URL.revokeObjectURL(pdfTemporalResponsableModal);
             pdfTemporalResponsableModal = null;
         }
     }

     // Reinicia el control PDF sin alterar otros campos del responsable.
     function limpiarRespaldoResponsableModal(mensaje = 'Adjunte el PDF de respaldo del representante legal.') {
         const inputPdf = document.getElementById('nuevo_url_respaldo');
         const modal = document.getElementById('modalNuevoResponsable');

         if (inputPdf) inputPdf.value = '';
         if (modal) {
             modal.dataset.urlRespaldoActual = '';
             modal.dataset.urlRespaldoVerActual = '';
         }

         liberarPdfTemporalResponsableModal();
         actualizarVistaRespaldoResponsableModal('-', mensaje, '', false);
         limpiarErrorCampoResponsable('nuevo_url_respaldo');
     }

     // Carga en el control compacto el PDF guardado de un responsable que se esta editando.
     function mostrarRespaldoGuardadoResponsableModal(ruta, urlVisualizacion = '') {
         liberarPdfTemporalResponsableModal();

         if (!ruta) {
             actualizarVistaRespaldoResponsableModal(
                 '-',
                 'Adjunte el PDF de respaldo del representante legal.',
                 '',
                 false
             );
             return;
         }

         actualizarVistaRespaldoResponsableModal(
             nombreArchivoResponsableDesdeUrl(ruta),
             'PDF guardado actualmente.',
             urlVisualizacion,
             false
         );
     }

     function limpiarModalResponsable() {
         limpiarErroresResponsableModal();
         limpiarAvisoModalResponsable();
         limpiarDatosPersonaResponsable();
         limpiarListasResponsableModal();

         const modal = document.getElementById('modalNuevoResponsable');
         if (modal) {
             modal.dataset.urlRespaldoActual = '';
             modal.dataset.urlRespaldoVerActual = '';
         }

         const ids = [
             'nuevo_telefono',
             'nuevo_estado_telefono',
             'nuevo_url_respaldo',
             'nuevo_estado_responsable',
         ];

         ids.forEach(id => {
             const campo = document.getElementById(id);
             if (campo) campo.value = '';
         });

         const estadoTelefono = document.getElementById('nuevo_estado_telefono');
         if (estadoTelefono) estadoTelefono.value = 'ACTIVO';

         const buscarRubro = document.querySelector('[data-rubro-responsable-search]');
         if (buscarRubro) buscarRubro.value = '';

         const estadoResponsable = document.getElementById('nuevo_estado_responsable');
         if (estadoResponsable) estadoResponsable.value = 'ACTIVO';

         // Evita que las fechas de un responsable editado queden en el siguiente registro.
         asignarFechaResponsableModal('form_nuevo_fecha_registro', '');
         asignarFechaResponsableModal('form_nuevo_fecha_baja', '');

         // Limpia el control compacto del PDF cuando se cierra o se agrega el responsable.
         limpiarRespaldoResponsableModal();

         const select = document.getElementById('modal_id_persona_responsable');

         if (select?.tomselect) {
             select.tomselect.clear();
         } else if (select) {
             select.value = '';
         }

         prepararModoPersonaNueva();
     }

     // Limpia el error debajo del campo apenas el usuario vuelve a escribir o seleccionar.
     [
         'numeroTelefono',
         'modal_id_persona_responsable',
         'nuevo_nombres',
         'nuevo_apellido_paterno',
         'nuevo_ci',
         'nuevo_correo',
         'nuevo_id_territorio',
         'nuevo_genero',
         'nuevo_id_rol',
         'nuevo_telefono',
         'nuevo_url_respaldo',
     ].forEach(idCampo => {
         const campo = document.getElementById(idCampo);

         const limpiarValidacionCampo = () => {
             limpiarErrorCampoResponsable(idCampo);

             if (idCampo === 'modal_id_persona_responsable' || idCampo.startsWith('nuevo_')) {
                 limpiarAvisoModalResponsable();
             }
         };

         campo?.addEventListener('input', limpiarValidacionCampo);
         campo?.addEventListener('change', limpiarValidacionCampo);
     });

     // Recupera responsables agregados si el formulario vuelve con errores de validacion.
     if (typeof tieneErroresServidorPersona !== 'undefined' && tieneErroresServidorPersona) {
         responsablesOldPersonaWizard.forEach(responsable => {
             rehidratarResponsablePersonaWizard(responsable);
         });
     }

     // El buscador visible actualiza este select oculto y conserva la carga país-departamento.
     document.getElementById('nuevo_id_pais_responsable')
         ?.addEventListener('change', seleccionarPaisTerritorioResponsable);
 </script>





 <!-- TomSelect PARA BUSCAR PERSONAS DENTRO DEL MODAL -->
 <script>
     const selectorPersonaResponsableModal = document.getElementById('modal_id_persona_responsable');

     if (selectorPersonaResponsableModal && typeof TomSelect !== 'undefined') {
         if (!selectorPersonaResponsableModal.tomselect) {
             new TomSelect(selectorPersonaResponsableModal, {
                 create: false,
                 placeholder: "Buscar por CI o nombre completo",
                 allowEmptyOption: true,
                 maxOptions: 500,

                 onChange: function() {
                     cargarPersonaResponsable();
                 }
             });
         }
     } else {
         // Mantiene operativo el select nativo si el CDN de TomSelect no responde.
         selectorPersonaResponsableModal?.addEventListener('change', cargarPersonaResponsable);
     }

     document.querySelector('[data-rubro-search]')?.addEventListener('focus', function() {
         const contenedor = document.querySelector('[data-rubro-combobox]');
         renderOpcionesRubroPersonaWizard(this.value);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-rubro-search]')?.addEventListener('input', function() {
         document.querySelector('[data-rubro-combobox]')?.classList.add('is-open');
         renderOpcionesRubroPersonaWizard(this.value);
     });

     document.querySelector('[data-rubro-options-list]')?.addEventListener('click', function(event) {
         const boton = event.target.closest('[data-rubro-option]');

         if (!boton || boton.disabled) return;

         agregarRubroPersonaWizard(boton.dataset.rubroOption);
         const busqueda = document.querySelector('[data-rubro-search]');
         if (busqueda) busqueda.value = '';
         cerrarSelectorRubroPersonaWizard();
     });

     document.getElementById('rubrosPersonaLista')?.addEventListener('click', function(event) {
         const boton = event.target.closest('[data-quitar-rubro]');

         if (!boton) return;

         quitarRubroPersonaWizard(boton.dataset.quitarRubro);
     });

     document.querySelector('[data-ocupacion-persona-buscar]')?.addEventListener('focus', function() {
         const campo = document.getElementById('form_id_ocupacion');
         const contenedor = document.querySelector('[data-ocupacion-persona]');
         const filtro = campo?.value ? '' : this.value;

         renderizarOpcionesOcupacionPersonaWizard(filtro);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-ocupacion-persona-buscar]')?.addEventListener('input', function() {
         const campo = document.getElementById('form_id_ocupacion');
         const contenedor = document.querySelector('[data-ocupacion-persona]');

         if (campo) {
             campo.value = '';
             campo.dispatchEvent(new Event('change', { bubbles: true }));
         }

         document.querySelector('[data-ocupacion-persona-limpiar]')?.classList.remove('is-visible');
         renderizarOpcionesOcupacionPersonaWizard(this.value);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-ocupacion-persona-resultados]')?.addEventListener('click', function(event) {
         const opcion = event.target.closest('[data-ocupacion-persona-id]');

         if (!opcion) return;

         seleccionarOcupacionPersonaWizard(opcion.dataset.ocupacionPersonaId);
     });

     document.querySelector('[data-ocupacion-persona-limpiar]')?.addEventListener('click', function() {
         seleccionarOcupacionPersonaWizard('');
         document.querySelector('[data-ocupacion-persona-buscar]')?.focus();
     });

     document.querySelector('[data-rol-cuenta-buscar]')?.addEventListener('focus', function() {
         const selector = document.getElementById('form_id_role');
         const contenedor = document.querySelector('[data-rol-cuenta]');
         const filtro = selector?.value ? '' : this.value;

         renderizarRolesCuentaPersonaWizard(filtro);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-rol-cuenta-buscar]')?.addEventListener('input', function() {
         const selector = document.getElementById('form_id_role');
         const contenedor = document.querySelector('[data-rol-cuenta]');

         if (selector) {
             selector.value = '';
             selector.dispatchEvent(new Event('change', { bubbles: true }));
         }

         document.querySelector('[data-rol-cuenta-limpiar]')?.classList.remove('is-visible');
         renderizarRolesCuentaPersonaWizard(this.value);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-rol-cuenta-resultados]')?.addEventListener('click', function(event) {
         const opcion = event.target.closest('[data-rol-cuenta-id]');

         if (!opcion) return;

         seleccionarRolCuentaPersonaWizard(opcion.dataset.rolCuentaId);
     });

     document.querySelector('[data-rol-cuenta-limpiar]')?.addEventListener('click', function() {
         seleccionarRolCuentaPersonaWizard('');
         document.querySelector('[data-rol-cuenta-buscar]')?.focus();
     });

     document.querySelector('[data-rubro-responsable-search]')?.addEventListener('focus', function() {
         const contenedor = document.querySelector('[data-rubro-responsable-combobox]');
         renderOpcionesRubroResponsableModal(this.value);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-rubro-responsable-search]')?.addEventListener('input', function() {
         const contenedor = document.querySelector('[data-rubro-responsable-combobox]');
         renderOpcionesRubroResponsableModal(this.value);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-rubro-responsable-options-list]')?.addEventListener('click', function(event) {
         const boton = event.target.closest('[data-rubro-responsable-option]');

         if (!boton) return;

         agregarRubroResponsableModal(boton.dataset.rubroResponsableOption);
     });

     document.querySelector('[data-ocupacion-responsable-buscar]')?.addEventListener('focus', function() {
         const select = document.getElementById('nuevo_id_ocupacion');
         const contenedor = document.querySelector('[data-ocupacion-responsable]');
         const filtro = select?.value ? '' : this.value;

         if (this.disabled) return;

         renderizarOcupacionesResponsableModal(filtro);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-ocupacion-responsable-buscar]')?.addEventListener('input', function() {
         const select = document.getElementById('nuevo_id_ocupacion');
         const contenedor = document.querySelector('[data-ocupacion-responsable]');

         if (select) {
             select.value = '';
             select.dispatchEvent(new Event('change', { bubbles: true }));
         }

         document.querySelector('[data-ocupacion-responsable-limpiar]')?.classList.remove('is-visible');
         renderizarOcupacionesResponsableModal(this.value);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-ocupacion-responsable-resultados]')?.addEventListener('click', function(event) {
         const opcion = event.target.closest('[data-ocupacion-responsable-id]');

         if (!opcion) return;

         seleccionarOcupacionResponsableModal(opcion.dataset.ocupacionResponsableId);
     });

     document.querySelector('[data-ocupacion-responsable-limpiar]')?.addEventListener('click', function() {
         seleccionarOcupacionResponsableModal('');
         document.querySelector('[data-ocupacion-responsable-buscar]')?.focus();
     });

     document.querySelector('[data-pais-responsable-buscar]')?.addEventListener('focus', function() {
         const select = document.getElementById('nuevo_id_pais_responsable');
         const contenedor = document.querySelector('[data-pais-responsable]');
         const filtro = select?.value ? '' : this.value;

         if (this.disabled) return;

         renderizarPaisesResponsableModal(filtro);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-pais-responsable-buscar]')?.addEventListener('input', function() {
         const select = document.getElementById('nuevo_id_pais_responsable');
         const contenedor = document.querySelector('[data-pais-responsable]');

         if (select) {
             select.value = '';
             select.dispatchEvent(new Event('change', { bubbles: true }));
         }

         document.querySelector('[data-pais-responsable-limpiar]')?.classList.remove('is-visible');
         renderizarPaisesResponsableModal(this.value);
         contenedor?.classList.add('is-open');
     });

     document.querySelector('[data-pais-responsable-resultados]')?.addEventListener('click', function(event) {
         const opcion = event.target.closest('[data-pais-responsable-id]');

         if (!opcion) return;

         seleccionarPaisResponsableModal(opcion.dataset.paisResponsableId);
     });

     document.querySelector('[data-pais-responsable-limpiar]')?.addEventListener('click', function() {
         seleccionarPaisResponsableModal('');
         document.querySelector('[data-pais-responsable-buscar]')?.focus();
     });

     document.addEventListener('click', function(event) {
         if (!event.target.closest('[data-rubro-combobox]')) {
             cerrarSelectorRubroPersonaWizard();
         }

         if (!event.target.closest('[data-rubro-responsable-combobox]')) {
             cerrarSelectorRubroResponsableModal();
         }

         if (!event.target.closest('[data-ocupacion-persona]')) {
             document.querySelector('[data-ocupacion-persona]')?.classList.remove('is-open');
         }

         if (!event.target.closest('[data-ocupacion-responsable]')) {
             document.querySelector('[data-ocupacion-responsable]')?.classList.remove('is-open');
         }

         if (!event.target.closest('[data-pais-responsable]')) {
             document.querySelector('[data-pais-responsable]')?.classList.remove('is-open');
         }

         if (!event.target.closest('[data-rol-cuenta]')) {
             document.querySelector('[data-rol-cuenta]')?.classList.remove('is-open');
         }
     });

     renderRubrosPersonaWizard();
     actualizarSelectorRubroPersonaWizard();
     actualizarOcupacionPersonaWizard();
     actualizarOcupacionResponsableModal();
     actualizarPaisResponsableModal();
     actualizarRolCuentaPersonaWizard();
     renderRubrosResponsable(false);
 </script>




<!-- Control PDF compacto del responsable -->
 <script>
     document.getElementById('nuevo_url_respaldo').addEventListener('change', function(e) {

         const file = e.target.files[0];

         if (!file) return;

         // Valida PDF antes de habilitar vista previa/guardado.
         const esPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
         if (!esPdf) {
             mostrarErrorCampoResponsable('nuevo_url_respaldo', 'Solo se permiten archivos PDF.');
             e.target.value = '';
             return;
         }

         limpiarErrorCampoResponsable('nuevo_url_respaldo');
         liberarPdfTemporalResponsableModal();

         const modalResponsable = document.getElementById('modalNuevoResponsable');
         if (modalResponsable) {
             modalResponsable.dataset.urlRespaldoActual = '';
             modalResponsable.dataset.urlRespaldoVerActual = '';
         }

         pdfTemporalResponsableModal = URL.createObjectURL(file);

         actualizarVistaRespaldoResponsableModal(
             file.name,
             'PDF seleccionado para guardar como respaldo.',
             pdfTemporalResponsableModal,
             true
         );
     });

     document.getElementById('btnVerRespaldoResponsableModal')?.addEventListener('click', function() {
         const url = this.dataset.pdfUrl;

         if (url) {
             window.open(url, '_blank');
         }
     });

     document.getElementById('btnQuitarRespaldoResponsableModal')?.addEventListener('click', function() {
         const modal = document.getElementById('modalNuevoResponsable');
         const inputPdf = document.getElementById('nuevo_url_respaldo');
         const rutaGuardada = modal?.dataset.urlRespaldoActual || '';
         const urlVisualizacion = modal?.dataset.urlRespaldoVerActual || '';

         if (inputPdf) inputPdf.value = '';
         liberarPdfTemporalResponsableModal();

         if (rutaGuardada) {
             mostrarRespaldoGuardadoResponsableModal(rutaGuardada, urlVisualizacion);
             return;
         }

         if (responsableEditandoElemento && !responsableEnReemplazo) {
             responsableEditandoElemento
                 .querySelector('input[type="file"][name*="[archivo_respaldo]"]')
                 ?.remove();
         }

         actualizarVistaRespaldoResponsableModal(
             '-',
             'El PDF es obligatorio para guardar el representante legal.',
             '',
             false
         );
         limpiarErrorCampoResponsable('nuevo_url_respaldo');
     });
 </script>
