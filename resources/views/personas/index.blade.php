<x-admin-layout title="Personas y Empresas | Certificador" :breadcrumbs="[
    [
        'name' => 'Menú',
        'href' => route('admin_dashboard'),
    ],
    [
        'name' => 'Personas y Empresas',
        'href' => '#',
    ],
    [
        'name' => 'Listado',
        'href' => route('personas_index'),
    ],
]">


    <x-slot name="action">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                data-abrir-modal-carga-lote
                class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 16V4m0 0L7 9m5-5 5 5M5 14v5h14v-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                Carga por lote
            </button>

            <x-wire-button href="{{ route('personas_create') }}" blue>
                Nuevo Solicitante
            </x-wire-button>
        </div>
    </x-slot>


    <style>
        .personas-table-scroll { width:100%; max-width:100%; min-width:0; }
        .personas-table-scroll > div { min-width:0; max-width:100%; }
        .personas-table-scroll table { width:100%; min-width:0; table-layout:auto; }
        .personas-table-scroll th,
        .personas-table-scroll td {
            box-sizing:border-box; padding:10px 12px !important; height:auto;
            vertical-align:middle; line-height:1.4; text-align:left;
            white-space:normal !important; overflow-wrap:break-word;
        }
        .personas-table-scroll th { font-size:11px; }
        .personas-table-scroll th:nth-child(2) { width:40%; }
        .personas-table-scroll th:nth-child(3) { width:auto; }
        .personas-table-scroll th:nth-child(1),
        .personas-table-scroll th:nth-child(4),
        .personas-table-scroll th:nth-child(5),
        .personas-table-scroll th:nth-child(6),
        .personas-table-scroll th:nth-child(7),
        .personas-table-scroll td:nth-child(1),
        .personas-table-scroll td:nth-child(4),
        .personas-table-scroll td:nth-child(5),
        .personas-table-scroll td:nth-child(6),
        .personas-table-scroll td:nth-child(7) {
            width:1%; white-space:nowrap !important; overflow-wrap:normal;
            padding-left:8px !important; padding-right:8px !important;
        }
        .personas-table-scroll td:nth-child(2) *,
        .personas-table-scroll td:nth-child(3) * { min-width:0; max-width:100%; white-space:normal; }
        .personas-table-scroll td:last-child > div {
            display:flex; gap:6px; flex-wrap:nowrap; align-items:center;
        }
        .personas-table-scroll td:last-child > div > * { margin:0 !important; }
        @media(max-width:1199px) {
            .personas-table-scroll table,
            .personas-table-scroll tbody { display:block; width:100%; }
            .personas-table-scroll thead { display:none; }
            .personas-table-scroll tbody { display:grid; gap:12px; padding:4px; }
            .personas-table-scroll tbody tr {
                display:grid; grid-template-columns:repeat(2,minmax(0,1fr));
                background:white; border:1px solid #e2e8f0; border-radius:10px;
                overflow:hidden;
            }
            .personas-table-scroll tbody td {
                display:block; width:auto !important; min-width:0 !important;
                border:0 !important; padding:8px 12px !important;
            }
            .personas-table-scroll tbody td::before {
                content:attr(data-label); display:block; margin-bottom:4px;
                color:#64748b; font-size:11px; font-weight:600;
            }
            .personas-table-scroll tbody td:nth-child(2),
            .personas-table-scroll tbody td:nth-child(3),
            .personas-table-scroll tbody td:last-child { grid-column:1 / -1; }
            .personas-table-scroll tbody td:nth-child(2) { font-size:14px; }
            .personas-table-scroll tbody td:last-child { border-top:1px solid #f1f5f9 !important; }
            .personas-table-scroll tbody td:last-child > div { flex-wrap:wrap; }
            .personas-table-scroll tbody td[colspan] { grid-column:1 / -1; }
            .personas-table-scroll tbody td[colspan]::before { display:none; }
        }
    </style>

    @include('partials.carga_lote_modal_styles')

    <div class="personas-table-scroll">
        @livewire('datatables.persona-table')
    </div>

    <div id="modalCargaLotePersonas"
        class="lote-modal-overlay hidden"
        aria-hidden="true">
        <div class="lote-modal-dialog w-full max-w-2xl"
            role="dialog" aria-modal="true" aria-labelledby="tituloModalCargaLotePersonas" tabindex="-1">
            <div class="lote-modal-header">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700">Personas y Empresas</p>
                    <h2 id="tituloModalCargaLotePersonas" class="mt-1 text-xl font-bold text-slate-900">
                        Carga por lote de solicitantes
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">Descarga la plantilla, complétala y selecciónala para cargarla.</p>
                </div>
                <button type="button" data-cerrar-modal-carga-lote
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    aria-label="Cerrar ventana">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <div class="lote-modal-content space-y-5">
                <p class="text-sm leading-6 text-slate-600">
                    Esta carga es solo para personas naturales.
                </p>

                <section class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M6 3.75h8l4 4v12.5H6a2 2 0 0 1-2-2V5.75a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                    <path d="M14 4v4h4M8 13h8M8 16h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">1. Descarga la plantilla Excel</h3>
                                <p class="mt-1 text-xs leading-5 text-slate-500">Usa una fila por solicitante y conserva los encabezados. Las columnas de trámite del final pueden quedar vacías; se usan después en Nuevo trámite.</p>
                            </div>
                        </div>
                        <a href="{{ asset('plantillas/plantilla_solicitantes_lote.xlsx') . '?v=' . filemtime(public_path('plantillas/plantilla_solicitantes_lote.xlsx')) }}" download="plantilla_solicitantes_lote.xlsx"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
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

                    <label for="archivoCargaLotePersonas"
                        class="flex min-h-28 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-center transition hover:border-emerald-400 hover:bg-emerald-50/40">
                        <svg class="mb-2 h-6 w-6 text-slate-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 16V4m0 0L7 9m5-5 5 5M5 14v5h14v-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span class="text-sm font-semibold text-slate-700">Haz clic para elegir el Excel</span>
                        <span id="nombreArchivoCargaLote" class="mt-1 text-xs text-slate-500">Aún no se seleccionó ningún archivo</span>
                        <input id="archivoCargaLotePersonas" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="sr-only">
                    </label>
                    <p id="estadoArchivoCargaLote" class="mt-3 hidden rounded-lg px-3 py-2 text-sm" role="status" aria-live="polite"></p>
                </section>

            </div>

            <div class="lote-modal-footer flex-col-reverse sm:flex-row">
                <button type="button" data-cerrar-modal-carga-lote
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Cerrar
                </button>
                <button id="botonValidarCargarLote" type="button" disabled
                    class="inline-flex h-10 cursor-not-allowed items-center justify-center rounded-lg bg-slate-200 px-4 text-sm font-semibold text-slate-500">
                    Validar y cargar
                </button>
            </div>
        </div>
    </div>

    @push('js')
        <script>
            const modalCargaLotePersonas = document.getElementById('modalCargaLotePersonas');
            const botonAbrirCargaLotePersonas = document.querySelector('[data-abrir-modal-carga-lote]');
            const botonesCerrarCargaLotePersonas = modalCargaLotePersonas?.querySelectorAll('[data-cerrar-modal-carga-lote]') || [];
            const archivoCargaLotePersonas = document.getElementById('archivoCargaLotePersonas');
            const nombreArchivoCargaLote = document.getElementById('nombreArchivoCargaLote');
            const estadoArchivoCargaLote = document.getElementById('estadoArchivoCargaLote');
            const botonValidarCargarLote = document.getElementById('botonValidarCargarLote');
            const urlImportarParticipantesLote = @json(route('personas_lote_importar'));

            const abrirModalCargaLotePersonas = () => {
                if (!modalCargaLotePersonas) return;
                modalCargaLotePersonas.classList.remove('hidden');
                modalCargaLotePersonas.classList.add('flex');
                modalCargaLotePersonas.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
                modalCargaLotePersonas.querySelector('[role="dialog"]')?.focus();
            };

            const cerrarModalCargaLotePersonas = () => {
                if (!modalCargaLotePersonas) return;
                modalCargaLotePersonas.classList.add('hidden');
                modalCargaLotePersonas.classList.remove('flex');
                modalCargaLotePersonas.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('overflow-hidden');
                botonAbrirCargaLotePersonas?.focus();
            };

            botonAbrirCargaLotePersonas?.addEventListener('click', abrirModalCargaLotePersonas);
            botonesCerrarCargaLotePersonas.forEach(boton => boton.addEventListener('click', cerrarModalCargaLotePersonas));

            modalCargaLotePersonas?.addEventListener('click', evento => {
                if (evento.target === modalCargaLotePersonas) cerrarModalCargaLotePersonas();
            });

            document.addEventListener('keydown', evento => {
                if (evento.key === 'Escape' && modalCargaLotePersonas && !modalCargaLotePersonas.classList.contains('hidden')) {
                    cerrarModalCargaLotePersonas();
                }
            });

            const actualizarBotonCarga = (habilitado) => {
                if (!botonValidarCargarLote) return;
                botonValidarCargarLote.disabled = !habilitado;
                botonValidarCargarLote.classList.toggle('cursor-not-allowed', !habilitado);
                botonValidarCargarLote.classList.toggle('bg-slate-200', !habilitado);
                botonValidarCargarLote.classList.toggle('text-slate-500', !habilitado);
                botonValidarCargarLote.classList.toggle('cursor-pointer', habilitado);
                botonValidarCargarLote.classList.toggle('bg-emerald-600', habilitado);
                botonValidarCargarLote.classList.toggle('text-white', habilitado);
                botonValidarCargarLote.classList.toggle('hover:bg-emerald-700', habilitado);
            };

            const mostrarEstadoCarga = (tipo, mensaje, errores = []) => {
                if (!estadoArchivoCargaLote) return;

                estadoArchivoCargaLote.className = tipo === 'error'
                    ? 'mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800'
                    : 'mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800';
                estadoArchivoCargaLote.replaceChildren();

                const texto = document.createElement('p');
                texto.textContent = mensaje;
                estadoArchivoCargaLote.appendChild(texto);

                if (errores.length) {
                    const lista = document.createElement('ul');
                    lista.className = 'mt-2 list-disc space-y-1 pl-5';

                    errores.forEach((error) => {
                        const elemento = document.createElement('li');
                        const ubicacion = error.fila ? `Fila ${error.fila} · ` : '';
                        elemento.textContent = `${ubicacion}${error.campo || 'Archivo'}: ${error.mensaje || 'Revisa este dato.'}`;
                        lista.appendChild(elemento);
                    });

                    estadoArchivoCargaLote.appendChild(lista);
                }
            };

            const archivoSeleccionadoValido = () => {
                const archivo = archivoCargaLotePersonas?.files?.[0];
                return Boolean(
                    archivo
                    && archivo.name.toLowerCase().endsWith('.xlsx')
                    && archivo.size <= 5 * 1024 * 1024
                );
            };

            archivoCargaLotePersonas?.addEventListener('change', () => {
                const archivo = archivoCargaLotePersonas.files?.[0];
                if (!archivo) {
                    nombreArchivoCargaLote.textContent = 'Aún no se seleccionó ningún archivo';
                    estadoArchivoCargaLote.classList.add('hidden');
                    actualizarBotonCarga(false);
                    return;
                }

                nombreArchivoCargaLote.textContent = `${archivo.name} · ${(archivo.size / 1024).toFixed(0)} KB`;

                if (!archivo.name.toLowerCase().endsWith('.xlsx')) {
                    actualizarBotonCarga(false);
                    mostrarEstadoCarga('error', 'Selecciona un archivo con formato .xlsx.');
                    return;
                }

                if (archivo.size > 5 * 1024 * 1024) {
                    actualizarBotonCarga(false);
                    mostrarEstadoCarga('error', 'El archivo no debe superar 5 MB.');
                    return;
                }

                actualizarBotonCarga(true);
                mostrarEstadoCarga('ok', 'Archivo seleccionado. Pulsa “Validar y cargar” para procesarlo.');
            });

            botonValidarCargarLote?.addEventListener('click', async () => {
                const archivo = archivoCargaLotePersonas?.files?.[0];
                if (!archivoSeleccionadoValido()) {
                    mostrarEstadoCarga('error', 'Selecciona un archivo .xlsx de hasta 5 MB.');
                    actualizarBotonCarga(false);
                    return;
                }

                const textoOriginal = botonValidarCargarLote.textContent.trim();
                actualizarBotonCarga(false);
                botonValidarCargarLote.textContent = 'Procesando…';

                const formulario = new FormData();
                formulario.append('archivo', archivo);

                try {
                    const respuesta = await fetch(urlImportarParticipantesLote, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: formulario,
                    });
                    const resultado = await respuesta.json().catch(() => ({}));

                    if (!respuesta.ok) {
                        mostrarEstadoCarga(
                            'error',
                            resultado.message || 'No se importó ningún solicitante. Revisa el reporte.',
                            resultado.errores || []
                        );
                        return;
                    }

                    const totalRegistrado = Number.parseInt(resultado.importados, 10);
                    const cantidad = Number.isFinite(totalRegistrado) ? totalRegistrado : 0;
                    const etiquetaSolicitante = cantidad === 1 ? 'solicitante' : 'solicitantes';
                    archivoCargaLotePersonas.value = '';
                    nombreArchivoCargaLote.textContent = 'Aún no se seleccionó ningún archivo';
                    actualizarBotonCarga(false);
                    cerrarModalCargaLotePersonas();

                    await Swal.fire({
                        icon: 'success',
                        title: 'Carga completada',
                        text: 'Total de solicitantes registrados: ' + cantidad + ' ' + etiquetaSolicitante + '.',
                        confirmButtonText: 'Aceptar',
                        confirmButtonColor: '#059669',
                        allowOutsideClick: false,
                    });

                    window.location.reload();
                } catch (error) {
                    mostrarEstadoCarga('error', 'No se pudo conectar con el sistema. Intenta nuevamente.');
                } finally {
                    botonValidarCargarLote.textContent = textoOriginal;
                    if (archivoCargaLotePersonas?.files?.length) {
                        actualizarBotonCarga(archivoSeleccionadoValido());
                    }
                }
            });

            const formulariosEliminarPersona = document.querySelectorAll('.delete-form');

            formulariosEliminarPersona.forEach(elemento => {
                elemento.addEventListener('submit', function(e) {
                    e.preventDefault();

                    Swal.fire({
                        title: '¿Está seguro?',
                        text: 'El registro quedará inactivo y conservará su información.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Sí, eliminar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            elemento.submit();
                        }
                    });
                });
            });
        </script>
    @endpush


</x-admin-layout>
