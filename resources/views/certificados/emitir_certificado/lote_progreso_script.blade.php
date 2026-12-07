@once
    <style>
        .emision-lote-progreso[hidden] { display: none !important; }
        .emision-lote-progreso {
            position: fixed;
            inset: 0;
            z-index: 1400;
            display: grid;
            place-items: center;
            padding: 16px;
            background: rgb(15 23 42 / 58%);
        }
        .emision-lote-progreso__dialog {
            width: min(440px, 100%);
            padding: 28px 24px;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 24px 70px rgb(15 23 42 / 28%);
            text-align: center;
        }
        .emision-lote-progreso__icono {
            display: grid;
            width: 48px;
            height: 48px;
            margin: 0 auto 14px;
            place-items: center;
            border-radius: 50%;
            background: #d1fae5;
            color: #059669;
            font-size: 22px;
        }
        .emision-lote-progreso__dialog h2 { margin: 0; color: #0f172a; font-size: 18px; font-weight: 800; }
        .emision-lote-progreso__dialog p { margin: 8px 0 18px; color: #475569; font-size: 14px; line-height: 1.5; }
        .emision-lote-progreso__barra {
            height: 8px;
            overflow: hidden;
            border-radius: 999px;
            background: #e2e8f0;
        }
        .emision-lote-progreso__barra span {
            display: block;
            width: 38%;
            height: 100%;
            border-radius: inherit;
            background: #059669;
            animation: emision-lote-avance 1.25s ease-in-out infinite;
        }
        @keyframes emision-lote-avance {
            from { transform: translateX(-110%); }
            to { transform: translateX(280%); }
        }
        @media (prefers-reduced-motion: reduce) {
            .emision-lote-progreso__barra span { animation-duration: 3s; }
        }
    </style>

    <script>
        (() => {
            // Delegación de eventos: también detecta el formulario cuando el modal lo carga por AJAX.
            if (window.emisionLoteProgresoInicializado) return;
            window.emisionLoteProgresoInicializado = true;

            function esperarCondicion(condicion, tiempoMaximo = 90000) {
                return new Promise((resolver, rechazar) => {
                    const inicio = Date.now();
                    const revisar = () => {
                        try {
                            if (condicion()) {
                                resolver();
                                return;
                            }
                        } catch {
                            // El iframe puede estar cargando una página nueva; se vuelve a revisar.
                        }

                        if (Date.now() - inicio >= tiempoMaximo) {
                            rechazar(new Error('La vista previa de un certificado no terminó de cargar.'));
                            return;
                        }

                        window.setTimeout(revisar, 100);
                    };

                    revisar();
                });
            }

            async function subirRenderizadoDocumento(documento, token, formulario, indice) {
                const iframe = document.createElement('iframe');
                iframe.title = 'Preparación de certificado';
                iframe.setAttribute('aria-hidden', 'true');
                iframe.style.cssText = 'position:fixed;left:-10000px;top:0;width:1280px;height:1000px;border:0;visibility:hidden;pointer-events:none;';

                try {
                    const carga = new Promise((resolver, rechazar) => {
                        iframe.addEventListener('load', resolver, { once: true });
                        iframe.addEventListener('error', () => rechazar(new Error('No se pudo abrir la plantilla de un certificado.')), { once: true });
                    });
                    document.body.appendChild(iframe);
                    iframe.src = documento.url_render;
                    await carga;

                    await esperarCondicion(() => {
                        const ventana = iframe.contentWindow;
                        return typeof ventana?.prepararVistaQrEmision === 'function'
                            && typeof ventana?.actualizarDatosCertificadoEmision === 'function'
                            && iframe.contentDocument?.querySelector('[data-documento-renderizado]');
                    });

                    const ventana = iframe.contentWindow;
                    await ventana.prepararVistaQrEmision();
                    await ventana.actualizarDatosCertificadoEmision({
                        'emision.numero_certificado': documento.numero_certificado,
                        emision_numero_certificado: documento.numero_certificado,
                        'certificado.codigo': documento.numero_certificado,
                        certificado_codigo: documento.numero_certificado,
                    });

                    const formularioEmision = iframe.contentDocument.querySelector('form[data-preparar-numero-url]');
                    const imagen = formularioEmision?.querySelector('[data-documento-renderizado]')?.value;
                    const codigoQr = formularioEmision?.querySelector('[data-codigo-verificacion]')?.value || '';
                    if (!imagen || imagen.length > 7_500_000) {
                        throw new Error('El render de un certificado es demasiado grande. Reduce el tamaño de las imágenes de la plantilla e inténtalo nuevamente.');
                    }
                    if (documento.requiere_qr && !codigoQr) {
                        throw new Error('No se pudo preparar el código QR de un certificado del lote.');
                    }

                    const datos = new FormData();
                    datos.append('indice', String(indice));
                    datos.append('form_documento_renderizado', imagen);
                    if (codigoQr) datos.append('form_codigo_verificacion', codigoQr);

                    const csrf = formulario.querySelector('input[name="_token"]')?.value || '';
                    const urlGuardar = formulario.dataset.guardarRenderizadoUrlTemplate
                        .replace('TOKEN_RENDER', encodeURIComponent(token));
                    const respuesta = await fetch(urlGuardar, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: datos,
                    });
                    const contenido = await respuesta.json().catch(() => ({}));
                    if (!respuesta.ok || !contenido.guardado) {
                        throw new Error(contenido.message || 'No se pudo guardar el render de un certificado del lote.');
                    }
                } finally {
                    iframe.remove();
                }
            }

            document.addEventListener('submit', async (evento) => {
                const formulario = evento.target.closest('form[data-emision-lote-form]');
                if (!formulario) return;

                evento.preventDefault();

                // Evita que un doble clic envíe dos veces la misma emisión.
                if (formulario.dataset.emisionEnCurso === '1') {
                    return;
                }

                if (!formulario.reportValidity()) return;

                formulario.dataset.emisionEnCurso = '1';
                formulario.setAttribute('aria-busy', 'true');

                const contenedor = formulario.closest('[data-emision-lote-contenedor]');
                const progreso = contenedor?.querySelector('[data-emision-lote-progreso]');
                if (progreso) {
                    progreso.hidden = false;
                    progreso.querySelector('[role="dialog"]')?.focus({ preventScroll: true });
                }

                // Desactiva acciones secundarias y cambia el botón para comunicar el estado.
                formulario.querySelectorAll('button').forEach((boton) => {
                    boton.disabled = true;
                    boton.classList.add('cursor-not-allowed', 'opacity-70');
                });

                const botonEnviar = formulario.querySelector('[data-emision-lote-submit]');
                if (botonEnviar) {
                    botonEnviar.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Emitiendo…';
                }

                document.body.style.overflow = 'hidden';

                const csrf = formulario.querySelector('input[name="_token"]')?.value || '';
                const campoToken = formulario.querySelector('[data-render-lote-token]');
                const textoProgreso = progreso?.querySelector('#emision-lote-progreso-descripcion');
                let tokenRenderizado = '';

                try {
                    const respuestaPlan = await fetch(formulario.dataset.prepararRenderizadosUrl, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: new FormData(formulario),
                    });
                    const plan = await respuestaPlan.json().catch(() => ({}));
                    if (!respuestaPlan.ok || !plan.token || !Array.isArray(plan.documentos)) {
                        throw new Error(plan.message || 'No se pudo preparar el render de los certificados seleccionados.');
                    }

                    tokenRenderizado = plan.token;
                    if (campoToken) campoToken.value = tokenRenderizado;

                    for (const [indice, documento] of plan.documentos.entries()) {
                        if (textoProgreso) {
                            textoProgreso.textContent = `Preparando certificado ${indice + 1} de ${plan.documentos.length}…`;
                        }

                        await subirRenderizadoDocumento(documento, tokenRenderizado, formulario, indice);
                    }

                    if (textoProgreso) textoProgreso.textContent = 'Guardando las emisiones y generando los PDF…';
                    HTMLFormElement.prototype.submit.call(formulario);
                } catch (error) {
                    if (tokenRenderizado) {
                        const urlDescartar = formulario.dataset.descartarRenderizadosUrlTemplate
                            .replace('TOKEN_RENDER', encodeURIComponent(tokenRenderizado));
                        await fetch(urlDescartar, {
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                        }).catch(() => {});
                    }

                    if (campoToken) campoToken.value = '';
                    delete formulario.dataset.emisionEnCurso;
                    formulario.removeAttribute('aria-busy');
                    formulario.querySelectorAll('button').forEach((boton) => {
                        boton.disabled = false;
                        boton.classList.remove('cursor-not-allowed', 'opacity-70');
                    });
                    if (botonEnviar) {
                        botonEnviar.innerHTML = '<i class="fa-solid fa-file-circle-check"></i> Emitir certificados seleccionados';
                    }
                    if (progreso) progreso.hidden = true;
                    document.body.style.overflow = '';
                    window.alert(error?.message || 'No se pudo preparar la emisión por lote. Intenta nuevamente.');
                }
            });
        })();
    </script>
@endonce
