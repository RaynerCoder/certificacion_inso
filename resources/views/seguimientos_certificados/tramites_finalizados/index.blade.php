<x-admin-layout :title="$tituloPagina . ' | Certificador'" :breadcrumbs="[
    [
        'name' => 'Menu',
        'href' => route('admin_dashboard'),
    ],
    [
        'name' => $tituloPagina,
        'href' => route('seguimientos_finalizados'),
    ],
]">
    @php
        // Bandeja exclusiva para tramites cerrados.
        // La consulta y columnas estan en app/Livewire/Datatables/SeguimientoTable.php.
        $bandeja = 'finalizados';
    @endphp

    @include('seguimientos_certificados.estilos.bandejas')

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if (session('success') && ! session('emisiones_lote_token'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <section class="solicitudes-panel">
        <div class="solicitudes-panel-body is-final-table">
            @livewire('datatables.seguimiento-table', ['bandeja' => $bandeja], key('seguimientos-' . $bandeja))
        </div>
    </section>

    {{-- Reutiliza la estructura responsiva del modal de carga por lote del sistema. --}}
    @include('partials.carga_lote_modal_styles')
    <style>
        .lote-modal-emision-dialog { width: min(960px, 100%); }
    </style>

    @if (session('emisiones_lote_token'))
        @php
            $tokenImpresionLote = (string) session('emisiones_lote_token');
            $cantidadDocumentosEmitidos = (int) session('emisiones_lote_cantidad', 0);
        @endphp
        <div id="modal-emision-lote-completada" class="lote-modal-overlay" role="presentation">
            <section class="lote-modal-dialog" role="dialog" aria-modal="true"
                aria-labelledby="modal-emision-lote-completada-titulo" aria-describedby="modal-emision-lote-completada-descripcion">
                <header class="lote-modal-header">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Emisión completada</p>
                        <h2 id="modal-emision-lote-completada-titulo" class="mt-1 text-lg font-black text-slate-900 sm:text-xl">
                            Certificados emitidos correctamente
                        </h2>
                    </div>
                    <button type="button" data-cerrar-modal-emision-completada
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                        aria-label="Cerrar ventana">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </header>

                <div class="lote-modal-content space-y-3 text-sm text-slate-700">
                    <p id="modal-emision-lote-completada-descripcion">
                        Se emitieron <strong>{{ $cantidadDocumentosEmitidos }} certificado{{ $cantidadDocumentosEmitidos === 1 ? '' : 's' }}</strong>.
                        Cada PDF quedó guardado individualmente en Certificados emitidos.
                    </p>
                    <p>La impresión abrirá un solo PDF con todos los certificados, uno por página.</p>
                </div>

                <footer class="lote-modal-footer">
                    <button type="button" data-cerrar-modal-emision-completada
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                        Cerrar
                    </button>
                    <a href="{{ route('certificados_emitidos_index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                        Ver certificados emitidos
                    </a>
                    <a href="{{ route('certificados_emitidos_imprimir_lote', ['token' => $tokenImpresionLote]) }}"
                        target="_blank" rel="noopener"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-amber-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-amber-600">
                        <i class="fa-solid fa-print"></i>
                        Imprimir todos
                    </a>
                </footer>
            </section>
        </div>
        <script>
            (() => {
                const modal = document.getElementById('modal-emision-lote-completada');
                if (!modal) return;

                document.body.style.overflow = 'hidden';

                const cerrarModal = () => {
                    modal.hidden = true;
                    document.body.style.overflow = '';
                };

                modal.addEventListener('click', (evento) => {
                    if (evento.target === modal || evento.target.closest('[data-cerrar-modal-emision-completada]')) {
                        cerrarModal();
                    }
                });

                document.addEventListener('keydown', (evento) => {
                    if (evento.key === 'Escape' && !modal.hidden) cerrarModal();
                });
            })();
        </script>
    @endif

    <div id="modal-emision-lote" class="lote-modal-overlay" hidden>
        <section class="lote-modal-dialog lote-modal-emision-dialog" role="dialog" aria-modal="true"
            aria-labelledby="modal-emision-lote-titulo" tabindex="-1">
            <header class="lote-modal-header">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Certificados</p>
                    <h2 id="modal-emision-lote-titulo" class="mt-1 text-lg font-black text-slate-900 sm:text-xl">
                        Confirmar emisión por lote
                    </h2>
                    <p class="mt-1 text-sm text-slate-600">Revise los trámites y seleccione la plantilla de cada tipo.</p>
                </div>
                <button type="button" data-cerrar-modal-emision-lote
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800"
                    aria-label="Cerrar ventana">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </header>

            <div id="modal-emision-lote-contenido" class="lote-modal-content" tabindex="-1">
                <div data-cargando-emision-lote class="flex min-h-40 items-center justify-center gap-3 text-sm font-semibold text-slate-600">
                    <i class="fa-solid fa-circle-notch fa-spin text-lg text-emerald-600"></i>
                    Preparando los trámites seleccionados…
                </div>
            </div>
        </section>
    </div>

    @once
        <script>
            (() => {
                const modal = document.getElementById('modal-emision-lote');
                const contenido = document.getElementById('modal-emision-lote-contenido');
                let solicitudEmisionLote = null;

                if (!modal || !contenido) return;

                const cerrarModal = () => {
                    solicitudEmisionLote?.abort();
                    solicitudEmisionLote = null;
                    modal.hidden = true;
                    document.body.style.overflow = '';
                };

                // El modal pide al servidor el mismo resumen que antes se mostraba en una página aparte.
                window.addEventListener('certificados-abrir-modal-emision-lote', async (evento) => {
                    const url = evento.detail?.url;
                    if (!url) return;

                    modal.hidden = false;
                    document.body.style.overflow = 'hidden';
                    solicitudEmisionLote?.abort();
                    solicitudEmisionLote = new AbortController();
                    const controlador = solicitudEmisionLote;
                    const tiempoLimiteCarga = window.setTimeout(() => controlador.abort(), 30000);
                    contenido.innerHTML = '<div class="flex min-h-40 items-center justify-center gap-3 text-sm font-semibold text-slate-600"><i class="fa-solid fa-circle-notch fa-spin text-lg text-emerald-600"></i>Preparando los trámites seleccionados…</div>';

                    try {
                        const respuesta = await fetch(url, {
                            credentials: 'same-origin',
                            signal: controlador.signal,
                            headers: {
                                'Accept': 'text/html',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });

                        if (respuesta.status === 422) {
                            const detalle = await respuesta.json().catch(() => ({}));
                            contenido.innerHTML = '<div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900" role="alert"></div>';
                            contenido.querySelector('[role="alert"]').textContent = detalle.message || 'Revise los trámites seleccionados e intente nuevamente.';
                            return;
                        }

                        // Si el servidor detecta un cambio o un error de permisos,
                        // muestra el mensaje en la bandeja en lugar de incrustarla en el modal.
                        if (respuesta.redirected) {
                            window.location.assign(respuesta.url);
                            return;
                        }

                        if (!respuesta.ok) {
                            throw new Error('No se pudo preparar la emisión. Intente nuevamente.');
                        }

                        contenido.innerHTML = await respuesta.text();
                        contenido.focus({ preventScroll: true });
                    } catch (error) {
                        if (error.name === 'AbortError') {
                            if (solicitudEmisionLote === controlador && !modal.hidden) {
                                contenido.innerHTML = '<div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900" role="alert"></div>';
                                contenido.querySelector('[role="alert"]').textContent = 'La preparación está tardando demasiado. Cierre el modal e intente nuevamente.';
                            }
                            return;
                        }
                        contenido.innerHTML = '<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert"></div>';
                        contenido.querySelector('[role="alert"]').textContent = error.message || 'No se pudo preparar la emisión. Intente nuevamente.';
                    } finally {
                        window.clearTimeout(tiempoLimiteCarga);
                        if (solicitudEmisionLote === controlador) solicitudEmisionLote = null;
                    }
                });

                // Los botones de cerrar incluyen el encabezado fijo y el contenido cargado dinámicamente.
                modal.addEventListener('click', (evento) => {
                    if (evento.target === modal || evento.target.closest('[data-cerrar-modal-emision-lote]')) {
                        cerrarModal();
                    }
                });

                document.addEventListener('keydown', (evento) => {
                    if (evento.key === 'Escape' && !modal.hidden) cerrarModal();
                });
            })();
        </script>
    @endonce
    @include('certificados.emitir_certificado.lote_progreso_script')
</x-admin-layout>
