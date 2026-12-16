<script>
    (function() 
    {
        function iniciarModuloPago() 
        {
            const modalPagoTramite = document.getElementById('modalPagoTramite');
            const contenedorContenidoModal = modalPagoTramite?.querySelector('[data-modal-pago-contenido]');
            const tokenCsrfLaravel = @json(csrf_token());
            const htmlCargandoPago = `
                <div class="pago-modal-loading" role="status">
                    <span class="pago-spinner" aria-hidden="true"></span>
                    <strong>Cargando información del pago</strong>
                </div>
            `;

            // Carga el detalle del pago dentro del modal.
            async function cargarDetallePagoEnModal(url, abrirModal = true) 
            {
                if (!modalPagoTramite || !contenedorContenidoModal) {
                    // Quita modal de la direccion para abrir la pantalla completa.
                    const direccionCompleta = new URL(url,window.location.href);

                    direccionCompleta.searchParams.delete('modal');
                    window.location.href = direccionCompleta.toString();
                    return;
                }

                contenedorContenidoModal.innerHTML = htmlCargandoPago;

                if (abrirModal && !modalPagoTramite.open) {
                    modalPagoTramite.showModal();
                }

                try {
                    const respuestaVista = await fetch(url, {
                        headers: {
                            'Accept': 'text/html',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!respuestaVista.ok) {
                        throw new Error(
                            'No se pudo cargar la información del pago.'
                        );
                    }

                    // Coloca la pantalla recibida y activa sus botones.
                    contenedorContenidoModal.innerHTML = await respuestaVista.text();

                    activarControlesDelPago(contenedorContenidoModal);
                } 
                catch (error) {
                    contenedorContenidoModal.innerHTML = `
                        <div class="pago-modal-loading is-error" role="alert">
                            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                            <strong>No se pudo abrir el pago</strong>
                            <p></p>
                            <button type="button" class="pago-action" data-cerrar-modal-pago>
                                Cerrar
                            </button>
                        </div>
                    `;

                    // Muestra el error como texto para que no se interprete como HTML.
                    contenedorContenidoModal.querySelector('p').textContent =
                        error.message ||
                        'Ocurrió un error al cargar el pago.';
                }
            }

            // SE INICIA LA SOLICITUD DEL QR A OPENCBC 
            // Pide generar el QR y devuelve el resultado recibido del servidor.
            async function generarCodigoQr(rutaControlador) {
                //Enviamos la solicitud
                const respuestaGeneracion = await fetch(rutaControlador, {
                    method: 'POST',
                    headers: {
                        // Laravel revisa este token antes de aceptar la solicitud.
                        'X-CSRF-TOKEN': tokenCsrfLaravel,
                        'Accept': 'application/json',
                    },
                });

                let resultadoGeneracion;

                try {
                    resultadoGeneracion = await respuestaGeneracion.json();
                } 
                catch {
                    throw new Error(
                        `El servidor devolvió una respuesta no válida. ` +
                        `HTTP ${respuestaGeneracion.status}.`
                    );
                }

                if (!resultadoGeneracion || typeof resultadoGeneracion !== 'object')
                {
                    throw new Error('El servidor devolvió una respuesta vacía o no válida.');
                }

                // Revisa si la solicitud fallo o si el servidor rechazo la generacion.
                if (!respuestaGeneracion.ok || !resultadoGeneracion.finalizado)
                {
                    const erroresGeneracion =
                        Array.isArray(resultadoGeneracion.errores) ?
                        resultadoGeneracion.errores :
                        [];

                    const mensajeError = [
                            resultadoGeneracion.mensaje ||
                            resultadoGeneracion.message,
                            ...erroresGeneracion
                        ]
                        .filter(Boolean)
                        .join(' ');

                    throw new Error(
                        mensajeError ||
                        `Error HTTP ${respuestaGeneracion.status}.`
                    );
                }

                return resultadoGeneracion;
            }

            // Actualiza el modal o la pantalla para mostrar el QR generado.
            async function actualizarVistaDelPago(contenedorPago) {
                const seccionPago =
                    contenedorPago.closest('[data-contenido-pago]');

                const direccionModal = seccionPago?.dataset.urlModal;

                if (modalPagoTramite?.open && direccionModal) {
                    await cargarDetallePagoEnModal(direccionModal, false);
                    return;
                }

                window.location.reload();
            }

            // Muestra el tiempo que falta para que venza el QR.
            function iniciarContadorDeVencimientoQr(contenedorPago) {
                const elementoFechaVencimiento =
                    contenedorPago.querySelector('[data-qr-vencimiento]');

                const elementoContadorVencimiento =
                    contenedorPago.querySelector('[data-qr-contador]');

                const botonRenovarQr =
                    contenedorPago.querySelector('[data-generar-nuevo-qr]');

                if (!elementoFechaVencimiento || !elementoContadorVencimiento)
                {
                    return;
                }

                const fechaHoraVencimiento = new Date(elementoFechaVencimiento.dataset.qrVencimiento);

                // No inicia el contador si no puede interpretar la fecha.
                if (Number.isNaN(fechaHoraVencimiento.getTime()))
                {
                    elementoContadorVencimiento.textContent = 'No se pudo leer el vencimiento del QR.';
                    return;
                }

                function actualizarTiempoRestante() {
                    const milisegundosHastaVencer =
                        fechaHoraVencimiento.getTime() - Date.now();

                    if (milisegundosHastaVencer <= 0) {
                        elementoContadorVencimiento.textContent =
                            'Código QR vencido';

                        if (botonRenovarQr) {
                            botonRenovarQr.disabled = false;
                            botonRenovarQr.title =
                                'Generar un nuevo código QR';
                        }

                        return false;
                    }

                    const segundosHastaVencer = Math.floor(
                        milisegundosHastaVencer / 1000
                    );

                    const horasRestantes = Math.floor(
                        segundosHastaVencer / 3600
                    );

                    const minutosRestantes = Math.floor(
                        (segundosHastaVencer % 3600) / 60
                    );

                    const segundosRestantes = segundosHastaVencer % 60;

                    elementoContadorVencimiento.textContent =
                        `${horasRestantes} h ` +
                        `${String(minutosRestantes).padStart(2, '0')} min ` +
                        `${String(segundosRestantes).padStart(2, '0')} s`;

                    return true;
                }

                actualizarTiempoRestante();

                const temporizadorContadorQr = window.setInterval(() => {
                    // Detiene el contador si se cerro el modal o vencio el QR.
                    const pagoYaNoEstaEnPantalla = !contenedorPago.isConnected;

                    const qrYaVencio = !actualizarTiempoRestante();

                    if (pagoYaNoEstaEnPantalla || qrYaVencio) {
                        window.clearInterval(temporizadorContadorQr);
                    }
                }, 1000);
            }

            // Muestra por que fallo la generacion y permite volver a intentarlo.
            function mostrarErrorAlGenerarQr(contenedorEstadoQr, botonGenerarQr, mensajeError) 
            {
                contenedorEstadoQr.classList.add('is-error');
                contenedorEstadoQr.innerHTML = `
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <strong>No se pudo generar el QR</strong>
                    <p></p>
                `;

                contenedorEstadoQr.querySelector('p').textContent = mensajeError;

                botonGenerarQr.hidden = false;
                botonGenerarQr.disabled = false;
            }

            // Prepara la generacion automatica del primer QR y su reintento.
            function configurarGeneracionInicialQr(contenedorPago) {
                const botonGenerarQr = contenedorPago.querySelector('[data-auto-generar-qr]');

                const contenedorEstadoQr = contenedorPago.querySelector('[data-qr-estado]');

                if (!botonGenerarQr || !contenedorEstadoQr) {
                    return;
                }

                let generacionQrEnCurso = false;

                async function generarPrimerQr() {
                    // Evita enviar solicitudes repetidas al pulsar varias veces.
                    if (generacionQrEnCurso) {
                        return;
                    }

                    generacionQrEnCurso = true;
                    botonGenerarQr.hidden = true;
                    botonGenerarQr.disabled = true;

                    try {
                        await generarCodigoQr(botonGenerarQr.dataset.url);
                        await actualizarVistaDelPago(contenedorPago);
                    } catch (error) {
                        generacionQrEnCurso = false;

                        mostrarErrorAlGenerarQr(
                            contenedorEstadoQr,
                            botonGenerarQr,
                            error.message ||
                            'Intenta nuevamente en unos momentos.'
                        );
                    }
                }

                botonGenerarQr.addEventListener('click', generarPrimerQr);

                // Genera el QR al abrir el pago si todavia no existe uno vigente.
                generarPrimerQr();
            }

            // Prepara el boton que genera un reemplazo cuando vence el QR.
            function configurarRenovacionDeQrVencido(contenedorPago) {
                const botonRenovarQr =
                    contenedorPago.querySelector(
                        '[data-generar-nuevo-qr]'
                    );

                if (!botonRenovarQr) {
                    return;
                }

                botonRenovarQr.addEventListener('click', async () => {
                    if (botonRenovarQr.disabled) {
                        return;
                    }

                    botonRenovarQr.disabled = true;

                    try {
                        await generarCodigoQr(botonRenovarQr.dataset.url);
                        await actualizarVistaDelPago(contenedorPago);
                    } catch (error) {
                        botonRenovarQr.disabled = false;

                        if (window.Swal) {
                            Swal.fire({
                                icon: 'error',
                                title: 'No se pudo generar el QR',
                                text: error.message,
                                confirmButtonColor: '#0f766e',
                            });
                        } else {
                            window.alert(error.message);
                        }
                    }
                });
            }

            // Prepara los botones para compartir o descargar la imagen del QR.
            function configurarCompartirODescargarQr(contenedorPago) {
                const botonCompartirQr =
                    contenedorPago.querySelector('[data-compartir-qr]');

                if (!botonCompartirQr) {
                    return;
                }

                botonCompartirQr.addEventListener('click', async () => {
                    botonCompartirQr.disabled = true;

                    try {
                        const respuestaImagenQr = await fetch(
                            botonCompartirQr.dataset.url
                        );

                        if (!respuestaImagenQr.ok) {
                            throw new Error(
                                'No se pudo obtener la imagen del QR.'
                            );
                        }

                        const imagenQr = await respuestaImagenQr.blob();

                        const nombreArchivoQr =
                            botonCompartirQr.dataset.nombre ||
                            'codigo-qr.jpg';

                        const archivoQr = new File(
                            [imagenQr],
                            nombreArchivoQr, {
                                type: imagenQr.type || 'image/jpeg',
                            }
                        );

                        // Comprueba si el navegador permite compartir archivos.
                        const sePuedeCompartirQr =
                            navigator.share &&
                            navigator.canShare?.({
                                files: [archivoQr],
                            });

                        if (sePuedeCompartirQr) {
                            await navigator.share({
                                title: 'Código QR del trámite',
                                text: 'Código QR para realizar el pago del trámite.',
                                files: [archivoQr],
                            });

                            return;
                        }

                        // Crea un enlace temporal para descargar la imagen.
                        const direccionTemporalImagen =
                            URL.createObjectURL(imagenQr);

                        const enlaceDescargaQr =
                            document.createElement('a');

                        enlaceDescargaQr.href = direccionTemporalImagen;
                        enlaceDescargaQr.download = nombreArchivoQr;
                        document.body.appendChild(enlaceDescargaQr);
                        enlaceDescargaQr.click();
                        enlaceDescargaQr.remove();

                        // Libera la direccion temporal despues de iniciar la descarga.
                        window.setTimeout(() => {
                            URL.revokeObjectURL(direccionTemporalImagen);
                        }, 1000);
                    } catch (error) {
                        // No muestra error si el usuario cancelo la ventana de compartir.
                        if (
                            error.name !== 'AbortError' &&
                            window.Swal
                        ) {
                            Swal.fire({
                                icon: 'error',
                                title: 'No se pudo compartir el QR',
                                text: error.message,
                                confirmButtonColor: '#0f766e',
                            });
                        }
                    } finally {
                        botonCompartirQr.disabled = false;
                    }
                });
            }

            // Activa los controles que aparecen en la pantalla del pago.
            function activarControlesDelPago(contenedorPago) {
                iniciarContadorDeVencimientoQr(contenedorPago);
                configurarGeneracionInicialQr(contenedorPago);
                configurarRenovacionDeQrVencido(contenedorPago);
                configurarCompartirODescargarQr(contenedorPago);
            }

            // Atiende los botones para abrir o cerrar el detalle del pago.
            function atenderClicsDelPago(evento) {
                const elementoPulsado = evento.target;

                if (!(elementoPulsado instanceof Element)) {
                    return;
                }

                const botonAbrirPago = elementoPulsado.closest(
                    '[data-abrir-modal-pago]'
                );

                if (botonAbrirPago) {
                    evento.preventDefault();
                    cargarDetallePagoEnModal(botonAbrirPago.dataset.url);
                    return;
                }

                const botonCerrarPago = elementoPulsado.closest(
                    '[data-cerrar-modal-pago]'
                );

                if (!botonCerrarPago) {
                    return;
                }

                const ventanaModal = botonCerrarPago.closest('dialog');

                if (ventanaModal) {
                    ventanaModal.close();
                    return;
                }

                const direccionDeRetorno =
                    botonCerrarPago.dataset.urlRetorno;

                if (direccionDeRetorno) {
                    window.location.href = direccionDeRetorno;
                }
            }

            document.addEventListener('click', atenderClicsDelPago);

            // Limpia el contenido al cerrar el modal para cargarlo nuevamente despues.
            modalPagoTramite?.addEventListener('close', () => {
                if (contenedorContenidoModal) {
                    contenedorContenidoModal.innerHTML = '';
                }
            });

            // Activa los controles si el pago se muestra como una pagina completa.
            function activarVistaCompletaDelPago() {
                const contenedorPagoCompleto = document.querySelector(
                    '.pago-modal-backdrop [data-contenido-pago]'
                );

                if (contenedorPagoCompleto) {
                    activarControlesDelPago(contenedorPagoCompleto);
                }
            }

            // SEGUNDO PRINCIPAL: Activa los controles de pago en vista completa.
            activarVistaCompletaDelPago();
        }

        // PRINCIPAL: Espera a que cargue la pagina para activar los controles del pago.
        if (document.readyState === 'loading')
        {
            document.addEventListener('DOMContentLoaded', iniciarModuloPago, { once: true });
        } 
        else {
            iniciarModuloPago();
        }
    })();
</script>
