@if (auth()->check() && auth()->user()->tienePermiso('seguimientos_tramite.iniciar') && auth()->user()->tienePermiso('seguimientos_tramite.gestionar') && ($tiposCertificadosCargaLote ?? collect())->isNotEmpty())
    @include('partials.carga_lote_modal_styles')

    <style>
        .tramite-lote-trigger {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: 1px solid #d8e2eb;
            border-radius: 9px;
            background: #fff;
            color: #52647a;
            padding: 8px 11px;
            font-size: 12px;
            font-weight: 600;
            transition: border-color .18s ease, color .18s ease, background .18s ease;
        }

        .tramite-lote-trigger:hover {
            border-color: #0f9f76;
            background: #f0fdf8;
            color: #087858;
        }

        .tramite-lote-dropzone { min-height: 112px; }
        .tramite-lote-file-name { overflow-wrap: anywhere; }
        .tramite-lote-errors, .tramite-lote-success { margin-top: 14px; padding: 12px 14px; border-radius: 10px; font-size: 12px; line-height: 1.5; }
        .tramite-lote-errors { border: 1px solid #fecdd3; background: #fff1f2; color: #be123c; }
        .tramite-lote-success { border: 1px solid #a7f3d0; background: #ecfdf5; color: #047857; }
        .tramite-lote-errors p, .tramite-lote-success p { margin: 0; font-weight: 700; }
        .tramite-lote-errors ul { display: grid; gap: 4px; margin: 7px 0 0; padding-left: 18px; }
        .tramite-lote-ok { border: 0; border-radius: 9px; background: #059669; color: white; padding: 9px 15px; font-size: 13px; font-weight: 700; }
        .tramite-lote-cancel { border: 1px solid #cbd5e1; border-radius: 9px; background: #fff; color: #334155; padding: 9px 15px; font-size: 13px; font-weight: 600; }
        .tramite-lote-ok:disabled { cursor: not-allowed; background: #e2e8f0; color: #64748b; }
        @media (max-width: 640px) {
            .tramite-persona-head { align-items: flex-start; flex-wrap: wrap; }
        }
    </style>

    <div class="lote-modal-overlay" data-modal-lote-tramites hidden>
        <section class="lote-modal-dialog w-full max-w-2xl" role="dialog" aria-modal="true" aria-labelledby="tituloModalLoteTramites" tabindex="-1">
            <div class="lote-modal-header">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700">Personas y Empresas</p>
                    <h2 id="tituloModalLoteTramites" class="mt-1 text-xl font-bold text-slate-900">Carga por lote de trámites</h2>
                    <p class="mt-1 text-sm text-slate-500">Descarga la plantilla, complétala y selecciónala para cargarla.</p>
                </div>
                <button type="button" data-cerrar-modal-lote-tramites
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    aria-label="Cerrar ventana">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <form data-form-lote-tramites action="{{ route('seguimientos_lote_store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="lote-modal-content space-y-5">
                    <p class="text-sm leading-6 text-slate-600">Esta carga es solo para personas naturales.</p>

                    <section class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <path d="M6 3.75h8l4 4v12.5H6a2 2 0 0 1-2-2V5.75a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                        <path d="M14 4v4h4M8 13h8M8 16h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-slate-900">1. Descarga la plantilla Excel</h3>
                                    <p class="mt-1 text-xs leading-5 text-slate-500">Usa el mismo Excel de solicitantes y completa las columnas de trámite del final.</p>
                                </div>
                            </div>
                            <a href="{{ asset('plantillas/plantilla_solicitantes_lote.xlsx') . '?v=' . filemtime(public_path('plantillas/plantilla_solicitantes_lote.xlsx')) }}" download="plantilla_solicitantes_lote.xlsx"
                                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 4v12m0 0 5-5m-5 5-5-5M5 19h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                Descargar plantilla
                            </a>
                        </div>
                    </section>

                    <section class="rounded-xl border border-slate-200 p-4">
                        <div class="mb-3 flex items-start gap-3">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 16V4m0 0L7 9m5-5 5 5M5 14v5h14v-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">2. Selecciona el archivo completado</h3>
                                <p class="mt-1 text-xs leading-5 text-slate-500">Formato permitido: Excel `.xlsx`.</p>
                            </div>
                        </div>

                        <label for="archivoLoteTramites"
                            class="tramite-lote-dropzone flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-center transition hover:border-emerald-400 hover:bg-emerald-50/40">
                            <svg class="mb-2 h-6 w-6 text-slate-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 16V4m0 0L7 9m5-5 5 5M5 14v5h14v-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span class="text-sm font-semibold text-slate-700">Haz clic para elegir el Excel</span>
                            <span class="tramite-lote-file-name mt-1 text-xs text-slate-500" data-nombre-archivo-lote>Aún no se seleccionó ningún archivo</span>
                            <input id="archivoLoteTramites" name="archivo" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="sr-only" required>
                        </label>
                        <p class="mt-3 rounded-lg px-3 py-2 text-sm" data-estado-archivo-lote role="status" aria-live="polite" hidden></p>
                        <div class="tramite-lote-errors" data-errores-lote-tramites aria-live="polite" hidden>
                            <p data-mensaje-errores-lote></p>
                            <ul data-lista-errores-lote></ul>
                        </div>
                        <div class="tramite-lote-success" data-exito-lote-tramites aria-live="polite" hidden>
                            <p data-mensaje-exito-lote></p>
                        </div>
                    </section>
                </div>

                <div class="lote-modal-footer flex-col-reverse sm:flex-row">
                    <button type="button" data-cerrar-modal-lote-tramites
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Cerrar
                    </button>
                    <button type="submit" class="tramite-lote-ok inline-flex h-10 items-center justify-center rounded-lg px-4 text-sm font-semibold text-white" data-enviar-lote-tramites disabled>
                        Validar y finalizar
                    </button>
                </div>
            </form>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.querySelector('[data-modal-lote-tramites]');
            const abrir = document.querySelector('[data-abrir-modal-lote-tramites]');
            const cierres = modal?.querySelectorAll('[data-cerrar-modal-lote-tramites]') || [];
            const formulario = modal?.querySelector('[data-form-lote-tramites]');
            const archivo = modal?.querySelector('#archivoLoteTramites');
            const nombreArchivo = modal?.querySelector('[data-nombre-archivo-lote]');
            const estadoArchivo = modal?.querySelector('[data-estado-archivo-lote]');
            const botonEnviar = modal?.querySelector('[data-enviar-lote-tramites]');
            const panelErrores = modal?.querySelector('[data-errores-lote-tramites]');
            const mensajeErrores = modal?.querySelector('[data-mensaje-errores-lote]');
            const listaErrores = modal?.querySelector('[data-lista-errores-lote]');
            const panelExito = modal?.querySelector('[data-exito-lote-tramites]');
            const mensajeExito = modal?.querySelector('[data-mensaje-exito-lote]');

            const mostrarEstadoArchivo = (tipo, mensaje) => {
                if (!estadoArchivo) return;
                estadoArchivo.textContent = mensaje;
                estadoArchivo.hidden = false;
                estadoArchivo.classList.toggle('bg-rose-50', tipo === 'error');
                estadoArchivo.classList.toggle('text-rose-800', tipo === 'error');
                estadoArchivo.classList.toggle('bg-emerald-50', tipo === 'ok');
                estadoArchivo.classList.toggle('text-emerald-800', tipo === 'ok');
            };

            const archivoValido = () => {
                const seleccionado = archivo?.files?.[0];
                return Boolean(seleccionado
                    && seleccionado.name.toLowerCase().endsWith('.xlsx')
                    && seleccionado.size <= 5 * 1024 * 1024);
            };

            const actualizarBoton = (habilitado) => {
                if (!botonEnviar) return;
                botonEnviar.disabled = !habilitado;
                botonEnviar.classList.toggle('bg-emerald-600', habilitado);
                botonEnviar.classList.toggle('hover:bg-emerald-700', habilitado);
            };

            const ocultarResultados = () => {
                panelErrores.hidden = true;
                panelExito.hidden = true;
                estadoArchivo.hidden = true;
                listaErrores.replaceChildren();
            };

            const cerrarModal = () => {
                modal.hidden = true;
                document.body.classList.remove('overflow-hidden');
                abrir?.focus();
            };

            abrir?.addEventListener('click', () => {
                ocultarResultados();
                modal.hidden = false;
                document.body.classList.add('overflow-hidden');
                modal.querySelector('.lote-modal-dialog')?.focus();
            });

            archivo?.addEventListener('change', () => {
                const seleccionado = archivo.files?.[0];
                ocultarResultados();

                if (!seleccionado) {
                    nombreArchivo.textContent = 'Aún no se seleccionó ningún archivo';
                    actualizarBoton(false);
                    return;
                }

                nombreArchivo.textContent = `${seleccionado.name} · ${(seleccionado.size / 1024).toFixed(0)} KB`;

                if (!seleccionado.name.toLowerCase().endsWith('.xlsx')) {
                    actualizarBoton(false);
                    mostrarEstadoArchivo('error', 'Selecciona un archivo con formato .xlsx.');
                    return;
                }

                if (seleccionado.size > 5 * 1024 * 1024) {
                    actualizarBoton(false);
                    mostrarEstadoArchivo('error', 'El archivo no debe superar 5 MB.');
                    return;
                }

                actualizarBoton(true);
                mostrarEstadoArchivo('ok', 'Archivo seleccionado. Pulsa “Validar y finalizar” para procesarlo.');
            });

            cierres.forEach((boton) => boton.addEventListener('click', cerrarModal));
            modal?.addEventListener('click', (evento) => {
                if (evento.target === modal) cerrarModal();
            });
            document.addEventListener('keydown', (evento) => {
                if (evento.key === 'Escape' && modal && !modal.hidden) cerrarModal();
            });

            formulario?.addEventListener('submit', async (evento) => {
                evento.preventDefault();
                ocultarResultados();

                if (!archivo?.files?.length) {
                    panelErrores.hidden = false;
                    mensajeErrores.textContent = 'Selecciona el Excel completado.';
                    return;
                }

                if (!archivoValido()) {
                    mostrarEstadoArchivo('error', 'Selecciona un archivo .xlsx de hasta 5 MB.');
                    actualizarBoton(false);
                    return;
                }

                const textoOriginal = botonEnviar.textContent;
                botonEnviar.disabled = true;
                botonEnviar.textContent = 'Validando archivo…';

                try {
                    const respuesta = await fetch(formulario.action, {
                        method: 'POST',
                        body: new FormData(formulario),
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const resultado = await respuesta.json();

                    if (!respuesta.ok) {
                        mensajeErrores.textContent = resultado.message || 'No se registró ningún trámite.';
                        (resultado.errores || []).forEach((error) => {
                            const item = document.createElement('li');
                            const fila = error.fila ? `Fila ${error.fila} · ` : '';
                            item.textContent = `${fila}${error.campo}: ${error.mensaje}`;
                            listaErrores.append(item);
                        });
                        panelErrores.hidden = false;
                        return;
                    }

                    mensajeExito.textContent = resultado.message || `Se finalizaron ${resultado.importados || 0} trámites.`;
                    panelExito.hidden = false;
                    formulario.reset();
                    nombreArchivo.textContent = 'Aún no se seleccionó ningún archivo';
                } catch (error) {
                    mensajeErrores.textContent = 'No se pudo conectar con el servidor. No se registró ningún trámite.';
                    panelErrores.hidden = false;
                } finally {
                    actualizarBoton(archivoValido());
                    botonEnviar.textContent = textoOriginal;
                }
            });
        });
    </script>
@endif
