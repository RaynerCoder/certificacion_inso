@push('js')
    <script>
        // Espera a que la vista esté cargada para conectar el botón, la tabla y los filtros.
        document.addEventListener('DOMContentLoaded', () => {
            const boton = document.getElementById('consultarEntidad');
            const botonAbrirActualizacion = document.getElementById('abrirActualizarEntidad');
            const botonAbrirCrearCuenta = document.getElementById('abrirCrearCuenta');
            const botonGuardarActualizacion = document.getElementById('guardarActualizacionEntidad');
            const estadoActualizacion = document.getElementById('estadoActualizacionEntidad');
            const modalEdicionActualizacion = document.getElementById('modalEdicionActualizacion');
            const panelActualizarEntidad = document.getElementById('panelActualizarEntidad');
            const formularioActualizacionEntidad = document.getElementById('formularioActualizacionEntidad');
            const confirmacionActualizacionEntidad = document.getElementById('confirmacionActualizacionEntidad');
            const procesoActualizacionEntidad = document.getElementById('procesoActualizacionEntidad');
            const estadoConfirmacionActualizacion = document.getElementById('estadoConfirmacionActualizacion');
            const resultadoOpenBcbActualizacion = document.getElementById('resultadoOpenBcbActualizacion');
            const mensajeOpenBcbActualizacion = document.getElementById('mensajeOpenBcbActualizacion');
            const jsonRespuestaOpenBcbActualizacion = document.getElementById('jsonRespuestaOpenBcbActualizacion');
            const botonCopiarRespuestaOpenBcb = document.getElementById('copiarRespuestaOpenBcb');
            const botonCerrarActualizacion = document.getElementById('cerrarActualizarEntidad');
            const descripcionActualizacionEntidad = document.getElementById('descripcionActualizacionEntidad');
            const botonVolverEdicion = document.getElementById('volverEdicionEntidad');
            const botonCancelarConfirmacion = document.getElementById('cancelarConfirmacionActualizacion');
            const botonConfirmarActualizacion = document.getElementById('confirmarEnvioActualizacion');
            const botonCerrarResultadoActualizacion = document.getElementById('cerrarResultadoActualizacion');
            const modalEditarCuenta = document.getElementById('modalEditarCuenta');
            const modalCrearCuenta = document.getElementById('modalCrearCuenta');
            const formularioEditarCuenta = document.getElementById('formEditarCuenta');
            const formularioCrearCuenta = document.getElementById('formCrearCuenta');
            const botonGuardarCuenta = document.getElementById('guardarEdicionCuenta');
            const botonGuardarCreacionCuenta = document.getElementById('guardarCreacionCuenta');
            const botonCerrarCreacionCuenta = document.getElementById('cerrarModalCrearCuenta');
            const botonCancelarCreacionCuenta = document.getElementById('cancelarCreacionCuenta');
            const estadoEdicionCuenta = document.getElementById('estadoEdicionCuenta');
            const estadoCreacionCuenta = document.getElementById('estadoCreacionCuenta');
            const campoMotivoActualizacion = document.getElementById('motivoActualizacionEntidad');
            const tabla = document.getElementById('tablaCuentas');
            const busqueda = document.getElementById('buscarCuenta');
            const filasPorPagina = document.getElementById('filasPorPagina');
            const etiquetasColumnas = {
                eif: 'EIF',
                eifCuenta: 'Cuenta de la EIF',
                cta: 'CTA de OpenBCB',
                ciNitTitular: 'CI/NIT del titular',
                nombreTitular: 'Nombre del titular',
                estado: 'Estado',
                acciones: 'Acción',
            };

            // Guarda las cuentas recibidas y el estado actual de la tabla.
            let cuentas = [];
            let pagina = 1;
            let estadoConsultaCuentas = 'pendiente';
            let cuentaEnEdicion = null;
            let creacionCuentaEnCurso = false;
            let actualizacionEnCurso = false;
            let botonFilaEdicion = null;
            let orden = {
                campo: 'eif',
                direccion: 'asc'
            };

            // Compara cuentas con el mismo criterio para las dos tablas.
            const compararCuentas = (a, b, campo, direccion) => {
                const comparacion = String(a[campo] ?? '').localeCompare(
                    String(b[campo] ?? ''),
                    undefined,
                    { numeric: true, sensitivity: 'base' }
                );

                return direccion === 'asc' ? comparacion : -comparacion;
            };

            const formatearEstadoCuenta = estado => {
                const valor = String(estado ?? '').trim();
                return valor
                    ? valor.charAt(0).toLocaleUpperCase() + valor.slice(1).toLocaleLowerCase()
                    : 'Sin dato';
            };

            // Coloca texto en un elemento sin interpretar el valor como HTML.
            const ponerTexto = (id, valor, alternativo = 'Sin dato') => {
                const elemento = document.getElementById(id);
                const texto = valor === null || valor === undefined ? '' : String(valor).trim();

                elemento.textContent = texto || alternativo;
            };

            // Abre el modal con los datos de la cuenta seleccionada.
            const abrirModalEditarCuenta = (cuenta, botonAbrir) => {
                cuentaEnEdicion = { ...cuenta };
                botonFilaEdicion = botonAbrir;

                document.getElementById('editarCuentaCta').value = cuenta.cta ?? '';
                document.getElementById('editarCuentaEif').value = cuenta.eif ?? '';
                document.getElementById('editarCuentaReferencia').value = cuenta.eifCuenta ?? '';
                document.getElementById('editarCuentaCiNit').value = cuenta.ciNitTitular ?? '';
                document.getElementById('editarCuentaTitular').value = cuenta.nombreTitular ?? '';
                document.getElementById('motivoEdicionCuenta').value = '';
                estadoEdicionCuenta.textContent = '';
                botonGuardarCuenta.disabled = false;
                botonGuardarCuenta.textContent = 'Guardar cambios';

                const estadoActual = String(cuenta.estado ?? '').trim().toUpperCase();
                const selectorEstado = document.getElementById('editarCuentaEstado');
                const notaSuspendida = document.getElementById('notaCuentaSuspendida');
                const estadoSePuedeEditar = ['ACTIVO', 'INACTIVO'].includes(estadoActual);

                selectorEstado.disabled = !estadoSePuedeEditar;
                selectorEstado.hidden = !estadoSePuedeEditar;
                selectorEstado.value = estadoSePuedeEditar ? estadoActual : '';
                notaSuspendida.hidden = estadoSePuedeEditar;

                if (!estadoSePuedeEditar) {
                    notaSuspendida.textContent = estadoActual === 'SUSPENDIDO'
                        ? 'Estado actual: Suspendido. OpenBCB libera la cuenta al dia siguiente o mediante su administrador.'
                        : `Estado actual: ${formatearEstadoCuenta(cuenta.estado)}. No se enviara un cambio de estado.`;
                }

                modalEditarCuenta.hidden = false;
                modalEditarCuenta.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
                document.getElementById('editarCuentaEif').focus();
            };

            // Cierra el modal y devuelve el foco a la fila seleccionada.
            const cerrarModalEditarCuenta = () => {
                modalEditarCuenta.hidden = true;
                modalEditarCuenta.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('overflow-hidden');
                cuentaEnEdicion = null;

                if (botonFilaEdicion?.isConnected) {
                    botonFilaEdicion.focus();
                }

                botonFilaEdicion = null;
            };

            // Abre el formulario para registrar una cuenta nueva en OpenBCB.
            const abrirModalCrearCuenta = () => {
                formularioCrearCuenta.reset();
                estadoCreacionCuenta.textContent = '';
                botonGuardarCreacionCuenta.disabled = false;
                botonGuardarCreacionCuenta.textContent = 'Crear cuenta';
                modalCrearCuenta.hidden = false;
                modalCrearCuenta.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
                document.getElementById('crearCuentaEif').focus();
            };

            // Cierra el formulario de creación y devuelve el foco al botón.
            const cerrarModalCrearCuenta = () => {
                modalCrearCuenta.hidden = true;
                modalCrearCuenta.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('overflow-hidden');
                if (!botonAbrirCrearCuenta.hidden) {
                    botonAbrirCrearCuenta.focus();
                }
            };

            botonAbrirCrearCuenta.addEventListener('click', abrirModalCrearCuenta);
            botonCerrarCreacionCuenta.addEventListener('click', () => {
                if (!creacionCuentaEnCurso) {
                    cerrarModalCrearCuenta();
                }
            });
            botonCancelarCreacionCuenta.addEventListener('click', () => {
                if (!creacionCuentaEnCurso) {
                    cerrarModalCrearCuenta();
                }
            });
            modalCrearCuenta.addEventListener('click', evento => {
                if (evento.target === modalCrearCuenta && !creacionCuentaEnCurso) {
                    cerrarModalCrearCuenta();
                }
            });

            // Envia los datos de la cuenta nueva y agrega a la tabla la CTA devuelta por OpenBCB.
            formularioCrearCuenta.addEventListener('submit', async evento => {
                evento.preventDefault();

                if (!formularioCrearCuenta.reportValidity()) {
                    return;
                }

                const tokenCsrf = document.querySelector('meta[name="csrf-token"]')?.content;

                if (!tokenCsrf) {
                    estadoCreacionCuenta.textContent = 'No se encontro el token de seguridad. Recarga la pagina antes de continuar.';
                    return;
                }

                const datosCuenta = {
                    eif: document.getElementById('crearCuentaEif').value.trim(),
                    eifCuenta: document.getElementById('crearCuentaReferencia').value.trim(),
                    ciNitTitular: document.getElementById('crearCuentaCiNit').value.trim(),
                    nombreTitular: document.getElementById('crearCuentaTitular').value.trim(),
                };

                botonGuardarCreacionCuenta.disabled = true;
                botonAbrirCrearCuenta.disabled = true;
                creacionCuentaEnCurso = true;
                botonGuardarCreacionCuenta.textContent = 'Enviando...';
                estadoCreacionCuenta.textContent = 'Creando la cuenta en OpenBCB.';

                try {
                    const respuestaHttp = await fetch(botonGuardarCreacionCuenta.dataset.url, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': tokenCsrf,
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(datosCuenta),
                    });

                    const tipoContenido = respuestaHttp.headers.get('content-type') || '';

                    if (!tipoContenido.includes('application/json')) {
                        throw new Error(`El servidor devolvio una respuesta inesperada (HTTP ${respuestaHttp.status}). Consulta la entidad antes de volver a crear la cuenta.`);
                    }

                    const respuesta = await respuestaHttp.json();

                    if (!respuestaHttp.ok || !respuesta.finalizado) {
                        creacionCuentaEnCurso = false;
                        const erroresLaravel = Object.values(respuesta.errors || {}).flat();
                        const erroresOpenBcb = Array.isArray(respuesta.errores) ? respuesta.errores : [];
                        const detalle = [respuesta.mensaje, ...erroresLaravel, ...erroresOpenBcb]
                            .filter(Boolean)
                            .join(' ');

                        estadoCreacionCuenta.textContent = detalle || `No se pudo crear la cuenta (HTTP ${respuestaHttp.status}).`;

                        if (respuestaHttp.status < 500) {
                            botonGuardarCreacionCuenta.disabled = false;
                            botonAbrirCrearCuenta.disabled = false;
                            botonGuardarCreacionCuenta.textContent = 'Crear cuenta';
                        } else {
                            botonGuardarCreacionCuenta.textContent = 'Consultar entidad antes de reintentar';
                        }

                        return;
                    }

                    const cuentaDevuelta = respuesta.datos || {};
                    cuentas.push({
                        ...cuentaDevuelta,
                        eif: cuentaDevuelta.eif ?? datosCuenta.eif,
                        eifCuenta: cuentaDevuelta.eifCuenta ?? datosCuenta.eifCuenta,
                        ciNitTitular: cuentaDevuelta.ciNitTitular ?? datosCuenta.ciNitTitular,
                        nombreTitular: cuentaDevuelta.nombreTitular ?? datosCuenta.nombreTitular,
                        estado: cuentaDevuelta.estado ?? 'ACTIVO',
                    });

                    pagina = 1;
                    renderizar();
                    creacionCuentaEnCurso = false;
                    botonGuardarCreacionCuenta.disabled = false;
                    botonAbrirCrearCuenta.disabled = false;
                    cerrarModalCrearCuenta();

                    if (window.Swal?.fire) {
                        await window.Swal.fire({
                            icon: 'success',
                            title: 'Cuenta creada',
                            text: [
                                respuesta.mensaje,
                                cuentaDevuelta.cta ? `CTA asignada: ${cuentaDevuelta.cta}.` : '',
                            ].filter(Boolean).join(' '),
                            confirmButtonText: 'Aceptar',
                        });
                    }
                } catch (error) {
                    creacionCuentaEnCurso = false;
                    estadoCreacionCuenta.textContent = error.message || 'No se pudo confirmar la creación. Consulta la entidad antes de volver a intentarlo.';
                    botonGuardarCreacionCuenta.textContent = 'Consultar entidad antes de reintentar';
                }
            });

            // Envia solo los campos modificados y el motivo de la edicion.
            formularioEditarCuenta.addEventListener('submit', async evento => {
                evento.preventDefault();

                if (!cuentaEnEdicion || !formularioEditarCuenta.reportValidity()) {
                    return;
                }

                const tokenCsrf = document.querySelector('meta[name="csrf-token"]')?.content;

                if (!tokenCsrf) {
                    estadoEdicionCuenta.textContent = 'No se encontro el token de seguridad. Recarga la pagina antes de continuar.';
                    return;
                }

                const valoresFormulario = {
                    eif: document.getElementById('editarCuentaEif').value.trim(),
                    eifCuenta: document.getElementById('editarCuentaReferencia').value.trim(),
                    ciNitTitular: document.getElementById('editarCuentaCiNit').value.trim(),
                    nombreTitular: document.getElementById('editarCuentaTitular').value.trim(),
                };
                const datosCambiar = {};

                Object.entries(valoresFormulario).forEach(([campo, valor]) => {
                    if (valor !== String(cuentaEnEdicion[campo] ?? '').trim()) {
                        datosCambiar[campo] = valor;
                    }
                });

                const selectorEstado = document.getElementById('editarCuentaEstado');
                const estadoOriginal = String(cuentaEnEdicion.estado ?? '').trim().toUpperCase();

                if (!selectorEstado.disabled && selectorEstado.value !== estadoOriginal) {
                    datosCambiar.estado = selectorEstado.value;
                }

                const motivo = document.getElementById('motivoEdicionCuenta').value.trim();

                if (Object.keys(datosCambiar).length === 0) {
                    estadoEdicionCuenta.textContent = 'No hay cambios en los datos de esta cuenta.';
                    return;
                }

                botonGuardarCuenta.disabled = true;
                botonGuardarCuenta.textContent = 'Enviando...';
                estadoEdicionCuenta.textContent = 'Actualizando la cuenta en OpenBCB.';

                try {
                    const url = botonGuardarCuenta.dataset.url.replace(
                        '__CTA__',
                        encodeURIComponent(String(cuentaEnEdicion.cta))
                    );
                    const respuestaHttp = await fetch(url, {
                        method: 'PUT',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': tokenCsrf,
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            ...datosCambiar,
                            motivo_edicion: motivo,
                        }),
                    });

                    const tipoContenido = respuestaHttp.headers.get('content-type') || '';

                    if (!tipoContenido.includes('application/json')) {
                        throw new Error(`El servidor devolvio una respuesta inesperada (HTTP ${respuestaHttp.status}). Consulta la entidad antes de volver a enviar.`);
                    }

                    const respuesta = await respuestaHttp.json();

                    if (!respuestaHttp.ok || !respuesta.finalizado) {
                        const erroresValidacion = Object.values(respuesta.errors || {}).flat();
                        const erroresOpenBcb = Array.isArray(respuesta.errores)
                            ? respuesta.errores
                            : [];
                        const detalle = [respuesta.mensaje, ...erroresValidacion, ...erroresOpenBcb]
                            .filter(Boolean)
                            .join(' ');

                        estadoEdicionCuenta.textContent = detalle || `No se pudo actualizar la cuenta (HTTP ${respuestaHttp.status}).`;

                        if (respuestaHttp.status < 500) {
                            botonGuardarCuenta.disabled = false;
                            botonGuardarCuenta.textContent = 'Guardar cambios';
                        } else {
                            botonGuardarCuenta.textContent = 'Consultar entidad antes de reenviar';
                        }

                        return;
                    }

                    const cuentaDevuelta = respuesta.datos && typeof respuesta.datos === 'object'
                        ? respuesta.datos
                        : {};
                    const indiceCuenta = cuentas.findIndex(
                        cuenta => String(cuenta.cta) === String(cuentaEnEdicion.cta)
                    );

                    if (indiceCuenta !== -1) {
                        cuentas[indiceCuenta] = {
                            ...cuentas[indiceCuenta],
                            ...datosCambiar,
                            ...cuentaDevuelta,
                            cta: cuentaEnEdicion.cta,
                        };
                    }

                    renderizar();
                    cerrarModalEditarCuenta();

                    if (window.Swal?.fire) {
                        await window.Swal.fire({
                            icon: 'success',
                            title: 'Cuenta actualizada',
                            text: respuesta.mensaje || '',
                            confirmButtonText: 'Aceptar',
                        });
                    }
                } catch (error) {
                    estadoEdicionCuenta.textContent = error.message || 'No se pudo confirmar el resultado. Consulta la entidad antes de reenviar.';
                    botonGuardarCuenta.textContent = 'Consultar entidad antes de reenviar';
                }
            });

            document.getElementById('cerrarModalEditarCuenta').addEventListener('click', cerrarModalEditarCuenta);
            document.getElementById('cancelarEdicionCuenta').addEventListener('click', cerrarModalEditarCuenta);

            modalEditarCuenta.addEventListener('click', evento => {
                if (evento.target === modalEditarCuenta && !botonGuardarCuenta.disabled) {
                    cerrarModalEditarCuenta();
                }
            });

            // Rellena la vista de actualización con los datos consultados, sin enviarlos a OpenBCB.
            const prepararVistaActualizacion = (datos) => {
                const direccion = datos.direccion || {};
                const contacto = datos.datosContacto || {};
                const tecnicos = datos.datosTecnicos || {};

                document.getElementById('actualizarIdEntidad').value = datos.idEntidad ?? '';
                document.getElementById('actualizarCalle').value = direccion.calle ?? '';
                document.getElementById('actualizarNumero').value = direccion.numero ?? '';
                document.getElementById('actualizarNombreContacto').value = contacto.nombre ?? '';
                document.getElementById('actualizarCelular').value = contacto.celular ?? '';
                document.getElementById('actualizarCorreo').value = contacto.correo ?? '';
                document.getElementById('actualizarUrlNotificacion').value = tecnicos.urlNotificacion ?? '';
                document.getElementById('actualizarToken').value = tecnicos.token ?? '';

                botonAbrirActualizacion.hidden = false;
                botonAbrirCrearCuenta.hidden = false;
                botonAbrirCrearCuenta.disabled = false;
            };

            // Abre el formulario de actualizacion en un modal centrado.
            const abrirEditorActualizacion = () => {
                campoMotivoActualizacion.value = '';
                estadoActualizacion.textContent = '';
                descripcionActualizacionEntidad.textContent = 'Edita los datos que se enviarán a OpenBCB.';
                panelActualizarEntidad.classList.remove('openbcb-confirmation-size');
                panelActualizarEntidad.classList.remove('openbcb-response-size');
                formularioActualizacionEntidad.hidden = false;
                confirmacionActualizacionEntidad.hidden = true;
                procesoActualizacionEntidad.hidden = true;
                estadoConfirmacionActualizacion.hidden = true;
                estadoConfirmacionActualizacion.textContent = '';
                resultadoOpenBcbActualizacion.hidden = true;
                jsonRespuestaOpenBcbActualizacion.textContent = '';
                botonGuardarActualizacion.disabled = false;
                botonGuardarActualizacion.textContent = 'Guardar cambios';
                botonConfirmarActualizacion.disabled = false;
                botonConfirmarActualizacion.textContent = 'Confirmar y enviar';
                botonConfirmarActualizacion.hidden = false;
                botonVolverEdicion.hidden = false;
                botonCancelarConfirmacion.hidden = false;
                botonCerrarResultadoActualizacion.hidden = true;

                const campoToken = document.getElementById('actualizarToken');
                campoToken.type = 'password';
                actualizarIconoDato(document.getElementById('alternarVisibilidadToken'), false);
                modalEdicionActualizacion.hidden = false;
                modalEdicionActualizacion.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
                document.getElementById('actualizarCalle').focus();
            };

            // Cierra el formulario y devuelve el foco al boton que lo abrio.
            const cerrarEditorActualizacion = () => {
                if (actualizacionEnCurso) {
                    return;
                }

                modalEdicionActualizacion.hidden = true;
                modalEdicionActualizacion.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('overflow-hidden');
                panelActualizarEntidad.classList.remove('openbcb-confirmation-size');
                panelActualizarEntidad.classList.remove('openbcb-response-size');
                formularioActualizacionEntidad.hidden = false;
                confirmacionActualizacionEntidad.hidden = true;
                procesoActualizacionEntidad.hidden = true;
                resultadoOpenBcbActualizacion.hidden = true;
                jsonRespuestaOpenBcbActualizacion.textContent = '';
                if (!botonAbrirActualizacion.hidden) {
                    botonAbrirActualizacion.focus();
                }
            };

            botonAbrirActualizacion.addEventListener('click', abrirEditorActualizacion);

            document.getElementById('cerrarActualizarEntidad').addEventListener('click', () => {
                cerrarEditorActualizacion();
            });

            // Comprueba los campos del formulario antes de mostrar el paso de confirmación.
            const abrirConfirmacionActualizacion = () => {
                estadoActualizacion.textContent = '';

                const camposAValidar = [
                    'actualizarNombreContacto',
                    'actualizarCelular',
                    'actualizarCorreo',
                    'actualizarUrlNotificacion',
                    'motivoActualizacionEntidad',
                ];

                for (const idCampo of camposAValidar) {
                    if (!document.getElementById(idCampo).reportValidity()) {
                        return;
                    }
                }

                const tieneDireccion = ['actualizarCalle', 'actualizarNumero'].some(idCampo =>
                    document.getElementById(idCampo).value.trim() !== ''
                );

                if (!tieneDireccion) {
                    estadoActualizacion.textContent = 'OpenBCB requiere una dirección. Completa Calle o Número.';
                    document.getElementById('actualizarCalle').focus();
                    return;
                }

                const cuentasCompletas = cuentas.length === 0 || cuentas.every(cuenta =>
                    ['eif', 'eifCuenta', 'ciNitTitular', 'nombreTitular']
                        .every(campo => String(cuenta[campo] ?? '').trim() !== '')
                );

                if (!cuentasCompletas) {
                    estadoActualizacion.textContent = 'Consulta una entidad con sus cuentas completas antes de actualizar.';
                    return;
                }

                const datosEditables = [
                    'actualizarCalle', 'actualizarNumero', 'actualizarNombreContacto',
                    'actualizarCelular', 'actualizarCorreo', 'actualizarUrlNotificacion', 'actualizarToken',
                ].some(idCampo => document.getElementById(idCampo).value.trim() !== '');

                if (!datosEditables && cuentas.length === 0) {
                    estadoActualizacion.textContent = 'Completa al menos un dato que quieras enviar a OpenBCB.';
                    return;
                }

                descripcionActualizacionEntidad.textContent = 'Confirma si deseas enviar los cambios a OpenBCB.';
                procesoActualizacionEntidad.hidden = true;
                estadoConfirmacionActualizacion.hidden = true;
                estadoConfirmacionActualizacion.textContent = '';
                resultadoOpenBcbActualizacion.hidden = true;
                jsonRespuestaOpenBcbActualizacion.textContent = '';
                botonConfirmarActualizacion.hidden = false;
                botonVolverEdicion.hidden = false;
                botonCancelarConfirmacion.hidden = false;
                botonCerrarResultadoActualizacion.hidden = true;
                formularioActualizacionEntidad.hidden = true;
                confirmacionActualizacionEntidad.hidden = false;
                panelActualizarEntidad.classList.add('openbcb-confirmation-size');
                botonConfirmarActualizacion.focus();
            };

            // Muestra la confirmación dentro del mismo modal del formulario.
            botonGuardarActualizacion.addEventListener('click', abrirConfirmacionActualizacion);
            botonCerrarActualizacion.addEventListener('click', cerrarEditorActualizacion);
            botonCerrarResultadoActualizacion.addEventListener('click', cerrarEditorActualizacion);
            botonCancelarConfirmacion.addEventListener('click', cerrarEditorActualizacion);

            // Cierra el modal si se pulsa fuera, salvo mientras OpenBCB procesa el cambio.
            modalEdicionActualizacion.addEventListener('click', evento => {
                if (evento.target === modalEdicionActualizacion && !actualizacionEnCurso) {
                    cerrarEditorActualizacion();
                }
            });

            // Impide cerrar el modal durante el envío para no interrumpir la espera de respuesta.
            document.addEventListener('keydown', evento => {
                if (evento.key !== 'Escape') {
                    return;
                }

                if (!modalCrearCuenta.hidden && !creacionCuentaEnCurso) {
                    cerrarModalCrearCuenta();
                } else if (!modalEditarCuenta.hidden && !botonGuardarCuenta.disabled) {
                    cerrarModalEditarCuenta();
                } else if (actualizacionEnCurso) {
                    return;
                } else if (!modalEdicionActualizacion.hidden) {
                    cerrarEditorActualizacion();
                }
            });

            // Regresa al formulario para corregir los datos o el motivo.
            botonVolverEdicion.addEventListener('click', () => {
                if (!estadoConfirmacionActualizacion.hidden) {
                    estadoActualizacion.textContent = estadoConfirmacionActualizacion.textContent;
                }
                descripcionActualizacionEntidad.textContent = 'Edita los datos que se enviarán a OpenBCB.';
                confirmacionActualizacionEntidad.hidden = true;
                formularioActualizacionEntidad.hidden = false;
                panelActualizarEntidad.classList.remove('openbcb-confirmation-size');
                panelActualizarEntidad.classList.remove('openbcb-response-size');
                campoMotivoActualizacion.focus();
            });

            // Copia el JSON completo de OpenBCB, incluidas las credenciales devueltas.
            botonCopiarRespuestaOpenBcb.addEventListener('click', async () => {
                const texto = jsonRespuestaOpenBcbActualizacion.textContent;

                try {
                    if (navigator.clipboard?.writeText) {
                        await navigator.clipboard.writeText(texto);
                    } else {
                        const auxiliar = document.createElement('textarea');
                        auxiliar.value = texto;
                        auxiliar.style.position = 'fixed';
                        auxiliar.style.opacity = '0';
                        document.body.appendChild(auxiliar);
                        auxiliar.select();
                        document.execCommand('copy');
                        auxiliar.remove();
                    }

                    botonCopiarRespuestaOpenBcb.textContent = 'JSON copiado';
                    window.setTimeout(() => {
                        botonCopiarRespuestaOpenBcb.textContent = 'Copiar JSON';
                    }, 1800);
                } catch (error) {
                    jsonRespuestaOpenBcbActualizacion.focus();
                }
            });

            // Envía una sola vez el PUT después de validar y confirmar los datos.
            botonConfirmarActualizacion.addEventListener('click', async () => {
                if (actualizacionEnCurso) {
                    return;
                }

                const tokenCsrf = document.querySelector('meta[name="csrf-token"]')?.content;

                if (!tokenCsrf) {
                    estadoConfirmacionActualizacion.textContent = 'No se encontró el token de seguridad de la página. Recárgala antes de enviar.';
                    estadoConfirmacionActualizacion.className = 'openbcb-update-result is-error';
                    estadoConfirmacionActualizacion.hidden = false;
                    return;
                }

                const valor = id => document.getElementById(id).value.trim();
                // Conserva las cuentas consultadas porque el PUT de entidad las incluye en su contrato.
                const cuentasSolicitud = cuentas.map(cuenta => ({
                    eif: String(cuenta.eif ?? '').trim(),
                    eifCuenta: String(cuenta.eifCuenta ?? '').trim(),
                    ciNitTitular: String(cuenta.ciNitTitular ?? '').trim(),
                    nombreTitular: String(cuenta.nombreTitular ?? '').trim(),
                }));

                // Solo incluye datos con valor; los campos vacíos no se envían a OpenBCB.
                const datosSolicitud = {
                    motivo_actualizacion: campoMotivoActualizacion.value.trim(),
                };
                const direccion = {
                    calle: valor('actualizarCalle'),
                    numero: valor('actualizarNumero'),
                };
                const datosContacto = {
                    nombre: valor('actualizarNombreContacto'),
                    celular: valor('actualizarCelular'),
                    correo: valor('actualizarCorreo'),
                };
                const datosTecnicos = {
                    urlNotificacion: valor('actualizarUrlNotificacion'),
                    token: valor('actualizarToken'),
                };

                for (const [nombreGrupo, campos] of Object.entries({ direccion, datosContacto, datosTecnicos })) {
                    const camposConValor = Object.fromEntries(
                        Object.entries(campos).filter(([, contenido]) => contenido !== '')
                    );

                    if (Object.keys(camposConValor).length > 0) {
                        datosSolicitud[nombreGrupo] = camposConValor;
                    }
                }

                if (cuentasSolicitud.length > 0) {
                    datosSolicitud.cuentas = cuentasSolicitud;
                }

                actualizacionEnCurso = true;
                botonGuardarActualizacion.disabled = true;
                botonConfirmarActualizacion.disabled = true;
                botonVolverEdicion.disabled = true;
                botonCancelarConfirmacion.disabled = true;
                botonCerrarActualizacion.disabled = true;
                procesoActualizacionEntidad.hidden = false;
                estadoConfirmacionActualizacion.hidden = true;
                resultadoOpenBcbActualizacion.hidden = true;
                document.getElementById('rutaArchivoRespuestaOpenBcb').hidden = true;
                descripcionActualizacionEntidad.textContent = 'Esperando la respuesta de OpenBCB.';

                try {
                    const respuestaHttp = await fetch(botonGuardarActualizacion.dataset.url, {
                        method: 'PUT',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': tokenCsrf,
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(datosSolicitud),
                    });

                    const tipoContenido = respuestaHttp.headers.get('content-type') || '';

                    if (!tipoContenido.includes('application/json')) {
                        throw new Error(`La respuesta HTTP ${respuestaHttp.status} no confirmó el resultado. Consulta la entidad antes de volver a enviar.`);
                    }

                    const respuesta = await respuestaHttp.json();
                    const archivoRespuesta = respuestaHttp.headers.get('X-OpenBCB-Response-Archive');
                    const respuestaArchivada = respuestaHttp.headers.get('X-OpenBCB-Response-Archived') === 'true';
                    const respuestaVinoDeOpenBcb =
                        respuestaHttp.headers.get('X-OpenBCB-Response-Received') === 'true'
                        || respuesta?.finalizado === true;

                    if (respuestaVinoDeOpenBcb) {
                        mensajeOpenBcbActualizacion.textContent = respuesta?.mensaje || '';
                        jsonRespuestaOpenBcbActualizacion.textContent = JSON.stringify(respuesta, null, 2);
                        const rutaArchivoRespuesta = document.getElementById('rutaArchivoRespuestaOpenBcb');
                        rutaArchivoRespuesta.textContent = respuestaArchivada && archivoRespuesta
                            ? `Copia cifrada guardada en el servidor: storage/app/private/${archivoRespuesta}`
                            : 'No se pudo guardar la copia cifrada en el servidor. Copia el JSON de esta ventana antes de cerrarla.';
                        rutaArchivoRespuesta.hidden = false;
                        resultadoOpenBcbActualizacion.hidden = false;
                        panelActualizarEntidad.classList.remove('openbcb-confirmation-size');
                        panelActualizarEntidad.classList.add('openbcb-response-size');
                    }

                    if (!respuestaHttp.ok || !respuesta.finalizado) {
                        const erroresOpenBcb = Array.isArray(respuesta.errores)
                            ? respuesta.errores.join(' ')
                            : '';
                        const erroresLaravel = Object.values(respuesta.errors || {}).flat().join(' ');
                        const detalle = [respuesta.mensaje, erroresOpenBcb, erroresLaravel]
                            .filter(Boolean)
                            .join(' ');

                        const guardadoLocalFallido =
                            respuestaHttp.headers.get('X-OpenBCB-Credential-Storage') === 'failed';
                        const mensajeError = guardadoLocalFallido
                            ? 'OpenBCB devolvió esta respuesta, pero el sistema no pudo guardarla en la base de datos. Copia el JSON y no repitas el PUT.'
                            : detalle || `OpenBCB no confirmó la actualización (HTTP ${respuestaHttp.status}).`;
                        estadoConfirmacionActualizacion.textContent = mensajeError;
                        estadoConfirmacionActualizacion.className = 'openbcb-update-result is-error';
                        estadoConfirmacionActualizacion.hidden = false;
                        procesoActualizacionEntidad.hidden = true;
                        descripcionActualizacionEntidad.textContent = guardadoLocalFallido
                            ? 'OpenBCB respondió; falló el guardado local.'
                            : 'OpenBCB no confirmó la actualización.';

                        // Una respuesta de rechazo deja volver a corregir; un fallo del servidor no se reenvía a ciegas.
                        if (respuestaHttp.status < 500) {
                            botonGuardarActualizacion.disabled = false;
                            botonGuardarActualizacion.textContent = 'Guardar cambios';
                            botonConfirmarActualizacion.hidden = true;
                            botonVolverEdicion.hidden = false;
                            botonCancelarConfirmacion.hidden = false;
                        } else {
                            botonVolverEdicion.hidden = true;
                            botonCancelarConfirmacion.hidden = true;
                            botonConfirmarActualizacion.hidden = true;
                            botonCerrarResultadoActualizacion.hidden = false;
                        }

                        return;
                    }

                    procesoActualizacionEntidad.hidden = true;
                    estadoConfirmacionActualizacion.textContent = respuestaArchivada && archivoRespuesta
                        ? `OpenBCB respondió finalizado: true. Las credenciales cifradas quedaron en la base de datos y la respuesta cifrada en storage/app/private/${archivoRespuesta}.`
                        : 'OpenBCB respondió finalizado: true y las credenciales quedaron en la base de datos, pero no se pudo crear la copia cifrada de la respuesta en el servidor.';
                    estadoConfirmacionActualizacion.className = 'openbcb-update-result is-success';
                    estadoConfirmacionActualizacion.hidden = false;
                    resultadoOpenBcbActualizacion.hidden = false;
                    descripcionActualizacionEntidad.textContent = 'Actualización confirmada por OpenBCB.';
                    botonVolverEdicion.hidden = true;
                    botonCancelarConfirmacion.hidden = true;
                    botonConfirmarActualizacion.hidden = true;
                    botonCerrarResultadoActualizacion.hidden = false;
                } catch (error) {
                    // Un fallo de conexión puede ocurrir después de que OpenBCB haya aplicado el cambio.
                    procesoActualizacionEntidad.hidden = true;
                    estadoConfirmacionActualizacion.textContent = error.message || 'No se pudo confirmar el resultado. Consulta la entidad antes de volver a enviar.';
                    estadoConfirmacionActualizacion.className = 'openbcb-update-result is-error';
                    estadoConfirmacionActualizacion.hidden = false;
                    descripcionActualizacionEntidad.textContent = 'No se pudo confirmar el resultado.';
                    botonVolverEdicion.hidden = true;
                    botonCancelarConfirmacion.hidden = true;
                    botonConfirmarActualizacion.hidden = true;
                    botonCerrarResultadoActualizacion.hidden = false;
                } finally {
                    actualizacionEnCurso = false;
                    botonConfirmarActualizacion.disabled = false;
                    botonVolverEdicion.disabled = false;
                    botonCancelarConfirmacion.disabled = false;
                    botonCerrarActualizacion.disabled = false;
                }
            });

            // Cambia el texto y el color de la etiqueta según el resultado de la consulta.
            const ponerEstadoConsulta = (estado, texto) => {
                const elemento = document.getElementById('estadoConsultaEntidad');

                elemento.textContent = texto;
                elemento.classList.remove(
                    'openbcb-status-neutral',
                    'openbcb-status-loading',
                    'openbcb-status-success',
                    'openbcb-status-error'
                );
                elemento.classList.add(`openbcb-status-${estado}`);
            };

            // Oculta el dato sensible y deja disponible el icono para verlo.
            const prepararDatoOculto = (id, valor) => {
                const elemento = document.getElementById(id);
                const dato = valor === null || valor === undefined ? '' : String(valor).trim();

                elemento.dataset.valor = dato;
                elemento.dataset.visible = 'false';
                elemento.textContent = dato ? '••••••••' : 'Sin dato';

                const botonMostrar = document.querySelector(`[data-revelar="${id}"]`);
                botonMostrar.hidden = !dato;
                actualizarIconoDato(botonMostrar, false);
            };

            // Cambia el icono y el texto accesible del control que revela el dato.
            const actualizarIconoDato = (boton, visible) => {
                const icono = boton.querySelector('i');
                const etiqueta = boton.dataset.etiqueta || 'dato';

                icono.className = visible ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
                boton.setAttribute('aria-label', `${visible ? 'Ocultar' : 'Ver'} ${etiqueta}`);
                boton.title = `${visible ? 'Ocultar' : 'Ver'} ${etiqueta}`;
            };

            // Atiende los controles con icono de ojo para ver u ocultar datos sensibles.
            document.addEventListener('click', (evento) => {
                const botonAlternarVisibilidad = evento.target.closest('[data-alternar-visibilidad]');

                if (botonAlternarVisibilidad) {
                    const campo = document.getElementById(botonAlternarVisibilidad.dataset.alternarVisibilidad);
                    const mostrar = campo.type === 'password';

                    campo.type = mostrar ? 'text' : 'password';
                    actualizarIconoDato(botonAlternarVisibilidad, mostrar);
                    return;
                }

                const botonMostrar = evento.target.closest('[data-revelar]');

                if (!botonMostrar) {
                    return;
                }

                const dato = document.getElementById(botonMostrar.dataset.revelar);
                const mostrar = dato.dataset.visible !== 'true';

                dato.textContent = mostrar ? dato.dataset.valor : '••••••••';
                dato.dataset.visible = String(mostrar);
                actualizarIconoDato(botonMostrar, mostrar);
            });

            // Agrega una celda normal o una celda con el dato oculto.
            const agregarCelda = (fila, campo, valor, sensible = false) => {
                const celda = document.createElement('td');
                celda.dataset.col = campo;
                celda.dataset.label = etiquetasColumnas[campo] || '';

                // Los datos no sensibles se muestran directamente como texto.
                if (!sensible) {
                    const texto = valor === null || valor === undefined || String(valor).trim() === ''
                        ? 'Sin dato'
                        : String(valor);
                    celda.textContent = texto;
                    fila.appendChild(celda);
                    return;
                }

                // Los datos sensibles se muestran ocultos hasta presionar el icono del ojo.
                const dato = document.createElement('span');
                dato.id = `cuenta-${fila.dataset.indice}-${campo}`;
                dato.dataset.valor = valor === null || valor === undefined ? '' : String(valor).trim();
                dato.dataset.visible = 'false';
                dato.textContent = dato.dataset.valor ? '••••••••' : 'Sin dato';

                const botonMostrar = document.createElement('button');
                botonMostrar.type = 'button';
                botonMostrar.className = 'openbcb-eye';
                botonMostrar.dataset.revelar = dato.id;
                botonMostrar.dataset.etiqueta = campo === 'eifCuenta'
                    ? 'cuenta de la EIF'
                    : 'CTA de OpenBCB';
                botonMostrar.hidden = !dato.dataset.valor;

                const icono = document.createElement('i');
                icono.className = 'fa-solid fa-eye';
                icono.setAttribute('aria-hidden', 'true');
                botonMostrar.appendChild(icono);
                actualizarIconoDato(botonMostrar, false);

                celda.append(dato, botonMostrar);
                fila.appendChild(celda);
            };

            // Filtra, ordena y dibuja en la tabla solamente las cuentas de la página actual.
            const renderizar = () => {
                const filtro = busqueda.value.trim().toLocaleLowerCase();

                // Aplica la búsqueda y ordena las cuentas por la columna seleccionada.
                const filtradas = cuentas
                    .filter(cuenta =>
                        Object.values(cuenta)
                            .join(' ')
                            .toLocaleLowerCase()
                            .includes(filtro)
                    )
                    .sort((a, b) => compararCuentas(a, b, orden.campo, orden.direccion));

                // Define cuántas filas mostrar en cada página.
                const limite = filasPorPagina.value === 'all'
                    ? filtradas.length || 1
                    : Number(filasPorPagina.value);

                // Calcula las páginas y las cuentas visibles.
                const totalPaginas = Math.max(1, Math.ceil(filtradas.length / limite));
                pagina = Math.min(pagina, totalPaginas);

                const inicio = (pagina - 1) * limite;
                const visibles = filtradas.slice(inicio, inicio + limite);

                // Limpia las filas anteriores antes de dibujar el resultado actualizado.
                tabla.replaceChildren();

                // Recorre las cuentas visibles y agrega sus datos a cada fila.
                visibles.forEach((cuenta, indice) => {
                    const fila = document.createElement('tr');
                    fila.dataset.indice = `${inicio + indice}`;

                    agregarCelda(fila, 'eif', cuenta.eif);
                    agregarCelda(fila, 'eifCuenta', cuenta.eifCuenta, true);
                    agregarCelda(fila, 'cta', cuenta.cta, true);
                    agregarCelda(fila, 'ciNitTitular', cuenta.ciNitTitular);
                    agregarCelda(fila, 'nombreTitular', cuenta.nombreTitular);

                    // Muestra el estado de la cuenta.
                    const celdaEstado = document.createElement('td');
                    celdaEstado.dataset.col = 'estado';
                    celdaEstado.dataset.label = etiquetasColumnas.estado;

                    const estado = document.createElement('span');
                    estado.className = 'openbcb-status';
                    estado.textContent = formatearEstadoCuenta(cuenta.estado);

                    celdaEstado.appendChild(estado);
                    fila.appendChild(celdaEstado);

                    const celdaAcciones = document.createElement('td');
                    celdaAcciones.dataset.col = 'acciones';
                    celdaAcciones.dataset.label = etiquetasColumnas.acciones;

                    const botonEditar = document.createElement('button');
                    botonEditar.type = 'button';
                    botonEditar.className = 'openbcb-row-action-button';
                    botonEditar.textContent = 'Editar';
                    botonEditar.disabled = !String(cuenta.cta ?? '').trim();
                    botonEditar.setAttribute(
                        'aria-label',
                        `Editar cuenta ${String(cuenta.cta ?? '').trim() || 'sin CTA'}`
                    );
                    botonEditar.addEventListener('click', () => abrirModalEditarCuenta(cuenta, botonEditar));
                    celdaAcciones.appendChild(botonEditar);
                    fila.appendChild(celdaAcciones);

                    tabla.appendChild(fila);
                });

                // Muestra un mensaje si no hay cuentas o si ninguna coincide con la búsqueda.
                if (visibles.length === 0) {
                    const fila = document.createElement('tr');
                    const celda = document.createElement('td');

                    celda.colSpan = 7;
                    if (cuentas.length) {
                        celda.textContent = 'No hay cuentas que coincidan con la búsqueda.';
                    } else if (estadoConsultaCuentas === 'correcta') {
                        celda.textContent = 'OpenBCB no devolvió cuentas.';
                    } else if (estadoConsultaCuentas === 'consultando') {
                        celda.textContent = 'Consultando cuentas en OpenBCB.';
                    } else if (estadoConsultaCuentas === 'error') {
                        celda.textContent = 'No se cargaron cuentas porque la consulta falló.';
                    } else {
                        celda.textContent = 'Presiona “Consultar entidad” para cargar las cuentas.';
                    }

                    fila.appendChild(celda);
                    tabla.appendChild(fila);
                }

                // Actualiza el contador y los controles de paginación.
                document.getElementById('contadorCuentas').textContent =
                    `Mostrando ${filtradas.length ? inicio + 1 : 0} a ${Math.min(
                        inicio + visibles.length,
                        filtradas.length
                    )} de ${filtradas.length} cuentas`;

                document.getElementById('paginaActual').textContent =
                    `${pagina} / ${totalPaginas}`;

                document.getElementById('paginaAnterior').disabled = pagina <= 1;
                document.getElementById('paginaSiguiente').disabled = pagina >= totalPaginas;

                // Oculta o muestra columnas según las casillas seleccionadas.
                document.querySelectorAll('[data-col]').forEach(celda => {
                    const casilla = document.querySelector(
                        `[data-columna="${celda.dataset.col}"]`
                    );

                    celda.hidden = casilla ? !casilla.checked : false;
                });
            };

            // Consulta al controlador de Laravel cuando se presiona el botón.
            boton.addEventListener('click', async () => {
                boton.disabled = true;
                botonAbrirActualizacion.hidden = true;
                botonAbrirCrearCuenta.hidden = true;
                estadoConsultaCuentas = 'consultando';
                ponerEstadoConsulta('loading', 'Consultando…');
                renderizar();

                try {
                    const respuestaHttp = await fetch(boton.dataset.url, {
                        headers: {
                            Accept: 'application/json'
                        },
                        credentials: 'same-origin',
                    });

                    // Comprueba que Laravel haya respondido con JSON y no con una página HTML.
                    const tipoContenido = respuestaHttp.headers.get('content-type') || '';

                    if (!tipoContenido.includes('application/json')) {
                        throw new Error(
                            `El servidor devolvió una respuesta que no es JSON (HTTP ${respuestaHttp.status}). Revisa la ruta, tu sesión y los permisos.`
                        );
                    }

                    // Convierte la respuesta JSON del controlador en un objeto JavaScript.
                    const respuesta = await respuestaHttp.json();

                    // Muestra el mensaje del controlador si la consulta no terminó correctamente.
                    if (!respuestaHttp.ok || !respuesta.finalizado) {
                        throw new Error(
                            respuesta.mensaje || 'No se pudo consultar OpenBCB.'
                        );
                    }

                    // Separa los grupos de datos que vienen dentro de respuesta.datos.
                    const datos = respuesta.datos || {};
                    const direccion = datos.direccion || {};
                    const contacto = datos.datosContacto || {};
                    const tecnicos = datos.datosTecnicos || {};

                    // Muestra el resultado general de la consulta.
                    ponerEstadoConsulta('success', 'Correcta');
                    ponerTexto('mensajeConsultaEntidad', respuesta.mensaje);
                    ponerTexto('idEntidad', datos.idEntidad);
                    prepararVistaActualizacion(datos);

                    // Muestra la dirección y los datos de contacto que devolvió OpenBCB.
                    ponerTexto(
                        'direccionEntidad',
                        [
                            direccion.calle,
                            direccion.numero ? `N.º ${direccion.numero}` : ''
                        ]
                            .filter(Boolean)
                            .join(', ')
                    );

                    ponerTexto('nombreContacto', contacto.nombre);
                    ponerTexto('celularContacto', contacto.celular);
                    ponerTexto('correoContacto', contacto.correo);

                    // Oculta la URL y el token hasta que se presione el icono del ojo.
                    prepararDatoOculto(
                        'urlNotificacionEntidad',
                        tecnicos.urlNotificacion
                    );

                    prepararDatoOculto(
                        'tokenNotificacionEntidad',
                        tecnicos.token
                    );

                    // Guarda la lista recibida y vuelve a dibujar la tabla.
                    cuentas = Array.isArray(datos.cuentas) ? datos.cuentas : [];
                    estadoConsultaCuentas = 'correcta';
                    pagina = 1;
                    renderizar();
                } catch (error) {
                    // Muestra el error devuelto por Laravel o el problema de conexión.
                    estadoConsultaCuentas = 'error';
                    cuentas = [];
                    pagina = 1;
                    botonAbrirActualizacion.hidden = true;
                    botonAbrirCrearCuenta.hidden = true;
                    botonAbrirCrearCuenta.disabled = false;
                    cerrarModalCrearCuenta();
                    cerrarEditorActualizacion();
                    ponerEstadoConsulta('error', 'Error');
                    ponerTexto(
                        'mensajeConsultaEntidad',
                        error.message,
                        'Falló la consulta a OpenBCB.'
                    );
                    const mensajeSinDatos = 'Sin dato';
                    [
                        'idEntidad',
                        'direccionEntidad',
                        'nombreContacto',
                        'celularContacto',
                        'correoContacto',
                    ].forEach(id => ponerTexto(id, null, mensajeSinDatos));

                    ['urlNotificacionEntidad', 'tokenNotificacionEntidad'].forEach(id => {
                        const elemento = document.getElementById(id);
                        elemento.dataset.valor = '';
                        elemento.dataset.visible = 'false';
                        elemento.textContent = mensajeSinDatos;

                        const botonMostrar = document.querySelector(`[data-revelar="${id}"]`);
                        botonMostrar.hidden = true;
                        actualizarIconoDato(botonMostrar, false);
                    });

                    renderizar();
                } finally {
                    // Permite volver a consultar cuando termine la petición.
                    boton.disabled = false;
                }
            });

            // Reinicia la paginación cuando se escribe una búsqueda nueva.
            busqueda.addEventListener('input', () => {
                pagina = 1;
                renderizar();
            });

            // Actualiza la tabla cuando cambia la cantidad de filas por página.
            filasPorPagina.addEventListener('change', () => {
                pagina = 1;
                renderizar();
            });

            // Actualiza la tabla al mostrar u ocultar una columna.
            document.querySelectorAll('[data-columna]').forEach(casilla => {
                casilla.addEventListener('change', renderizar);
            });

            // Ordena la tabla al presionar el encabezado de una columna.
            document.querySelectorAll('[data-ordenar]').forEach(botonOrden => {
                botonOrden.addEventListener('click', () => {
                    const campo = botonOrden.dataset.ordenar;

                    orden = {
                        campo,
                        direccion:
                            orden.campo === campo && orden.direccion === 'asc'
                                ? 'desc'
                                : 'asc',
                    };

                    renderizar();
                });
            });

            // Cambia a la página anterior si existe.
            document.getElementById('paginaAnterior').addEventListener('click', () => {
                if (pagina > 1) {
                    pagina--;
                }

                renderizar();
            });

            // Cambia a la página siguiente si existe.
            document.getElementById('paginaSiguiente').addEventListener('click', () => {
                pagina++;
                renderizar();
            });

            // Dibuja la tabla vacía al abrir la pantalla.
            renderizar();
        });
    </script>
@endpush
