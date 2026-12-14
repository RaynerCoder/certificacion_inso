<script>
    (function iniciarModuloPago() {
        // Referencias al modal y al espacio donde se carga el contenido del pago.
        const modalPago = document.getElementById('modalPagoTramite');
        const contenidoModal = modalPago?.querySelector('[data-modal-pago-contenido]');

        // Mensaje visible mientras se carga el detalle del pago.
        const contenidoCargando = `
            <div class="pago-modal-loading" role="status">
                <span class="pago-spinner" aria-hidden="true"></span>
                <strong>Cargando información del pago</strong>
            </div>
        `;

        // CARGAR EL CONTENIDO DEL PAGO

        // Solicita la vista del pago al servidor y la presenta en el modal.
        async function cargarContenidoModal(url, abrirModal = true) {
            // Si no existe un modal en esta página, abre el pago como una página completa.
            if (!modalPago || !contenidoModal) {
                window.location.href = url.replace(/[?&]modal=1/, '');
                return;
            }

            contenidoModal.innerHTML = contenidoCargando;

            // Abre el modal solo cuando se pidió mostrarlo.
            if (abrirModal && !modalPago.open) {
                modalPago.showModal();
            }

            try {
                const respuesta = await fetch(url, {
                    headers: {
                        'Accept': 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!respuesta.ok) {
                    throw new Error('No se pudo cargar la información del pago.');
                }

                // Inserta el contenido recibido y conecta sus botones y contador.
                contenidoModal.innerHTML = await respuesta.text();
                inicializarContenidoPago(contenidoModal);
            } catch (error) {
                // Muestra el error dentro del modal.
                contenidoModal.innerHTML = `
                    <div class="pago-modal-loading is-error" role="alert">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        <strong>No se pudo abrir el pago</strong>
                        <p></p>
                        <button type="button" class="pago-action" data-cerrar-modal-pago>
                            Cerrar
                        </button>
                    </div>
                `;

                // Inserta el mensaje como texto para evitar tratarlo como HTML.
                contenidoModal.querySelector('p').textContent = error.message;
            }
        }

        // CONTADOR DEL VENCIMIENTO DEL QR

        // Actualiza cada segundo el tiempo disponible para pagar con el QR.
        function iniciarContador(contenedorvistapago) {
            const vencimientoQr = contenedorvistapago.querySelector('[data-qr-vencimiento]');
            const contadorQr = contenedorvistapago.querySelector('[data-qr-contador]');
            const botonNuevoQr = contenedorvistapago.querySelector('[data-generar-nuevo-qr]');

            // Si la vista no tiene fecha o contador, no hay nada que actualizar.
            if (!vencimientoQr || !contadorQr) {
                return;
            }

            const fechaVencimiento = new Date(
                vencimientoQr.dataset.qrVencimiento
            );

            // Calcula cuánto falta y muestra el resultado en la pantalla.
            function actualizarContadorQr() {
                const milisegundosRestantes =
                    fechaVencimiento.getTime() - Date.now();

                if (milisegundosRestantes <= 0) {
                    contadorQr.textContent = 'Código QR vencido';

                    // Permite solicitar un reemplazo cuando el QR haya vencido.
                    if (botonNuevoQr) {
                        botonNuevoQr.disabled = false;
                        botonNuevoQr.title =
                            'Generar un código QR para reemplazar el vencido';
                    }

                    return false;
                }

                const totalSegundos = Math.floor(milisegundosRestantes / 1000);
                const horas = Math.floor(totalSegundos / 3600);
                const minutos = Math.floor((totalSegundos % 3600) / 60);
                const segundos = totalSegundos % 60;

                contadorQr.textContent =
                    `${horas} h ${String(minutos).padStart(2, '0')} min ${String(segundos).padStart(2, '0')} s`;

                return true;
            }

            actualizarContadorQr();

            // Detiene el contador si se cerró la vista o el QR venció.
            const intervaloQr = window.setInterval(function () {
                if (!contenedorvistapago.isConnected || !actualizarContadorQr()) {
                    window.clearInterval(intervaloQr);
                }
            }, 1000);
        }

        
        // GENERACIÓN DEL PRIMER QR

        // Prepara la generación inicial del QR cuando la vista lo solicita.
        function iniciarGeneracionQr(contenedorvistapago) {
            const botonGenerarQr = contenedorvistapago.querySelector('[data-auto-generar-qr]');
            const estadoGeneracion = contenedorvistapago.querySelector('[data-qr-estado]');

            // Ambos elementos deben existir para poder mostrar el resultado.
            if (!botonGenerarQr || !estadoGeneracion) {
                return;
            }

            let generandoQr = false;

            // Muestra el error y habilita nuevamente el botón de reintento.
            function mostrarErrorGeneracion(mensaje) {
                estadoGeneracion.classList.add('is-error');
                estadoGeneracion.innerHTML = `
                    <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    <strong>No se pudo generar el QR</strong>
                    <p></p>
                `;

                estadoGeneracion.querySelector('p').textContent = mensaje;
                botonGenerarQr.hidden = false;
                botonGenerarQr.disabled = false;
            }

            // Envía a Laravel la solicitud de generación del QR.
            async function generarQr() {
                // Evita enviar solicitudes duplicadas mientras una está en curso.
                if (generandoQr) {
                    return;
                }

                generandoQr = true;
                botonGenerarQr.hidden = true;
                botonGenerarQr.disabled = true;

                try {
                    const respuesta = await fetch(botonGenerarQr.dataset.url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'Accept': 'application/json',
                        },
                    });

                    const resultado = await respuesta.json();

                    if (!respuesta.ok || !resultado.finalizado) {
                        throw new Error(
                            resultado.mensaje || 'OpenBCB no respondió correctamente.'
                        );
                    }

                    // Recarga la vista para mostrar el QR guardado por el controlador.
                    const contenidoPago =
                        botonGenerarQr.closest('[data-contenido-pago]');
                    const urlModal = contenidoPago?.dataset.urlModal;

                    if (modalPago?.open && urlModal) {
                        await cargarContenidoModal(urlModal, false);
                    } else {
                        window.location.reload();
                    }
                } catch (error) {
                    generandoQr = false;

                    mostrarErrorGeneracion(
                        error.message || 'Intenta nuevamente en unos momentos.'
                    );
                }
            }

            // Permite volver a intentar si la generación anterior falla.
            botonGenerarQr.addEventListener('click', generarQr);

            // IMPORTANTE: genera automáticamente si la vista no tiene QR vigente.
            generarQr();
        }

        // RENOVAR UN QR VENCIDO

        // Solicita un QR nuevo cuando se pulsa el botón de renovación.
        function iniciarNuevoQr(contenedorvistapago) {
            const botonNuevoQr = contenedorvistapago.querySelector('[data-generar-nuevo-qr]');

            if (!botonNuevoQr) {
                return;
            }

            botonNuevoQr.addEventListener('click', async function () {
                // No envía otra solicitud mientras el botón está bloqueado.
                if (botonNuevoQr.disabled) {
                    return;
                }

                botonNuevoQr.disabled = true;

                try {
                    const respuesta = await fetch(botonNuevoQr.dataset.url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'Accept': 'application/json',
                        },
                    });

                    const resultado = await respuesta.json();

                    if (!respuesta.ok || !resultado.finalizado) {
                        throw new Error(
                            resultado.mensaje || 'No se pudo generar un nuevo código QR.'
                        );
                    }

                    // Recarga el contenido para mostrar el QR nuevo.
                    const contenidoPago =
                        botonNuevoQr.closest('[data-contenido-pago]');
                    const urlModal = contenidoPago?.dataset.urlModal;

                    if (modalPago?.open && urlModal) {
                        await cargarContenidoModal(urlModal, false);
                    } else {
                        window.location.reload();
                    }
                } catch (error) {
                    botonNuevoQr.disabled = false;

                    if (window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: 'No se pudo generar el QR',
                            text: error.message,
                            confirmButtonColor: '#0f766e',
                        });
                    }
                }
            });
        }

        // COMPARTIR O DESCARGAR LA IMAGEN DEL QR

        // Comparte la imagen si el navegador lo permite; si no, la descarga.
        function iniciarCompartirQr(contenedorvistapago) {
            const botonCompartir = contenedorvistapago.querySelector('[data-compartir-qr]');

            if (!botonCompartir) {
                return;
            }

            botonCompartir.addEventListener('click', async function () {
                botonCompartir.disabled = true;

                try {
                    // Obtiene la imagen desde la ruta protegida de Laravel.
                    const respuestaImagen = await fetch(botonCompartir.dataset.url);

                    if (!respuestaImagen.ok) {
                        throw new Error('No se pudo preparar la imagen del QR.');
                    }

                    const imagenQr = await respuestaImagen.blob();
                    const archivoQr = new File(
                        [imagenQr],
                        botonCompartir.dataset.nombre,
                        { type: imagenQr.type || 'image/jpeg' }
                    );

                    // Usa el menú de compartir del dispositivo si está disponible.
                    if (
                        navigator.share &&
                        navigator.canShare?.({ files: [archivoQr] })
                    ) {
                        await navigator.share({
                            title: 'Código QR del trámite',
                            text: 'Código QR para realizar el pago del trámite.',
                            files: [archivoQr],
                        });

                        return;
                    }

                    // Si no se puede compartir, descarga la imagen como alternativa.
                    const enlaceDescarga = document.createElement('a');
                    enlaceDescarga.href = URL.createObjectURL(imagenQr);
                    enlaceDescarga.download = botonCompartir.dataset.nombre;
                    enlaceDescarga.click();
                    URL.revokeObjectURL(enlaceDescarga.href);

                    if (window.Swal) {
                        Swal.fire({
                            icon: 'info',
                            title: 'QR descargado',
                            text: 'Este navegador no permite compartir archivos directamente.',
                            confirmButtonColor: '#0f766e',
                        });
                    }
                } catch (error) {
                    // Cancelar el menú de compartir no se muestra como error.
                    if (error.name !== 'AbortError' && window.Swal) {
                        Swal.fire({
                            icon: 'error',
                            title: 'No se pudo compartir el QR',
                            text: error.message,
                            confirmButtonColor: '#0f766e',
                        });
                    }
                } finally {
                    botonCompartir.disabled = false;
                }
            });
        }

        // INICIALIZAR LOS ELEMENTOS DE LA VISTA

        // Activa los métodos correspondientes a los botones presentes.
        function inicializarContenidoPago(contenedorvistapago) {
            iniciarContador(contenedorvistapago);
            iniciarGeneracionQr(contenedorvistapago);
            iniciarNuevoQr(contenedorvistapago);
            iniciarCompartirQr(contenedorvistapago);
        }

        // ABRIR Y CERRAR EL MODAL

        // Atiende los clics para abrir el pago o cerrar el modal.
        document.addEventListener('click', function (evento) {
            const botonAbrir = evento.target.closest('[data-abrir-modal-pago]');

            if (botonAbrir) {
                evento.preventDefault();
                cargarContenidoModal(botonAbrir.dataset.url);
                return;
            }

            const botonCerrar = evento.target.closest('[data-cerrar-modal-pago]');

            if (!botonCerrar) {
                return;
            }

            const dialogo = botonCerrar.closest('dialog');

            if (dialogo) {
                dialogo.close();
                return;
            }

            // Si no es un modal, regresa a la URL indicada por la vista.
            window.location.href = botonCerrar.dataset.urlRetorno;
        });

        // Limpia el contenido cargado cuando se cierra el modal.
        modalPago?.addEventListener('close', function () {
            if (contenidoModal) {
                contenidoModal.innerHTML = '';
            }
        });

        // INICIALIZAR LA PÁGINA

        // Activa la vista completa si el pago no se abrió dentro de un modal.
        document.addEventListener('DOMContentLoaded', function () {
            const contenidoDirecto = document.querySelector(
                '.pago-modal-backdrop [data-contenido-pago]'
            );

            if (contenidoDirecto) {
                inicializarContenidoPago(contenidoDirecto);
            }
        });
    })();
</script>