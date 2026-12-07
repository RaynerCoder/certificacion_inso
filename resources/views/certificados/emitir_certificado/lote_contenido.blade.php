{{-- Define el modo del contenido: modal o página completa. --}}
@php
    $modalLote = $modalLote ?? false;
@endphp

<div class="space-y-5" data-emision-lote-contenedor>
    @if (! $modalLote)
        <header>
            <p class="text-xs font-bold uppercase tracking-[.14em] text-emerald-700">Certificados</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Confirmar emisión por lote</h1>
            <p class="mt-2 text-sm text-slate-600">
                Revise los trámites y seleccione la plantilla que se usará para cada tipo de certificado.
            </p>
        </header>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <p class="font-bold">Revise los datos antes de continuar:</p>
            <ul class="mt-1 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $mensaje)
                    <li>{{ $mensaje }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('certificados_emitir_lote_guardar') }}" method="POST" class="space-y-5" data-emision-lote-form
        data-preparar-renderizados-url="{{ route('certificados_emitir_lote_render_preparar') }}"
        data-guardar-renderizado-url-template="{{ route('certificados_emitir_lote_render_guardar', ['token' => 'TOKEN_RENDER']) }}"
        data-descartar-renderizados-url-template="{{ route('certificados_emitir_lote_render_descartar', ['token' => 'TOKEN_RENDER']) }}">
        @csrf
        <input type="hidden" name="render_lote_token" value="" data-render-lote-token>

        {{-- Se conservan los seguimientos raíz que se marcaron en la tabla finalizados. --}}
        @foreach ($grupos as $grupo)
            @foreach ($grupo['tramites'] as $seguimiento)
                <input type="hidden" name="seguimientos[]" value="{{ $seguimiento->id }}">
            @endforeach

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 bg-slate-50 px-4 py-4 sm:px-5">
                    <div>
                        <h2 class="font-bold text-slate-900">{{ $grupo['tipo']?->nombre ?: 'Tipo de certificado' }}</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $grupo['tramites']->count() }} trámite{{ $grupo['tramites']->count() === 1 ? '' : 's' }}
                            · {{ $grupo['documentos'] }} certificado{{ $grupo['documentos'] === 1 ? '' : 's' }} por emitir
                        </p>
                    </div>
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">
                        {{ $grupo['plantillas']->count() }} plantilla{{ $grupo['plantillas']->count() === 1 ? '' : 's' }} disponible{{ $grupo['plantillas']->count() === 1 ? '' : 's' }}
                    </span>
                </div>

                <div class="space-y-4 p-4 sm:p-5">
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold text-slate-700">Plantilla para este tipo</span>
                        <select name="plantillas[{{ $grupo['tipo']->id }}]" required
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            <option value="">Seleccione una plantilla</option>
                            @foreach ($grupo['plantillas'] as $plantilla)
                                <option value="{{ $plantilla->id }}" @selected($grupo['plantillas']->count() === 1)>
                                    {{ $plantilla->nombre }} · {{ $plantilla->tamano_papel }} {{ strtolower($plantilla->orientacion) }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <p class="text-xs text-slate-500">
                        El correlativo se asigna por ID de trámite ascendente; el sistema valida nuevamente el código al emitir.
                    </p>

                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-3 py-2.5 font-bold">Trámite</th>
                                    <th class="px-3 py-2.5 font-bold">Solicitante</th>
                                    <th class="px-3 py-2.5 font-bold">Código de certificado</th>
                                    <th class="px-3 py-2.5 text-right font-bold">Documentos</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($grupo['tramites'] as $seguimiento)
                                    @php
                                        $certificado = $seguimiento->certificado;
                                        $solicitante = $certificado?->beneficiario;
                                        $nombreSolicitante = $solicitante?->empresa?->razon_social
                                            ?: trim(implode(' ', array_filter([
                                                $solicitante?->natural?->nombres,
                                                $solicitante?->natural?->apellido_paterno,
                                                $solicitante?->natural?->apellido_materno,
                                            ])));
                                        $documentosPendientes = $grupo['documentos_por_tramite']->get($seguimiento->id, 0);
                                        $numerosPrevistos = $grupo['numeros_por_tramite']->get($seguimiento->id, []);
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap px-3 py-3 font-semibold text-slate-800">#{{ $certificado?->id }}</td>
                                        <td class="px-3 py-3 text-slate-700">{{ $nombreSolicitante ?: 'Sin solicitante' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-slate-700">
                                            @forelse ($numerosPrevistos as $numeroPrevisto)
                                                <span class="mb-1 inline-flex rounded-md bg-blue-50 px-2 py-1 font-semibold text-blue-800">{{ $numeroPrevisto }}</span>
                                            @empty
                                                <span class="text-slate-400">Sin código previsto</span>
                                            @endforelse
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-slate-700">{{ $documentosPendientes }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endforeach

        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
            @if ($modalLote)
                <button type="button" data-cerrar-modal-emision-lote
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                    Cancelar
                </button>
            @else
                <a href="{{ route('seguimientos_finalizados') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                    Volver
                </a>
            @endif
            <button type="submit" data-emision-lote-submit
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-amber-500 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-300">
                <i class="fa-solid fa-file-circle-check"></i>
                Emitir certificados seleccionados
            </button>
        </div>
    </form>

    {{-- Mantiene visible el avance mientras el navegador prepara los renders y el servidor guarda el lote. --}}
    <div class="emision-lote-progreso" data-emision-lote-progreso hidden>
        <section class="emision-lote-progreso__dialog" role="dialog" aria-modal="true" tabindex="-1"
            aria-labelledby="emision-lote-progreso-titulo" aria-describedby="emision-lote-progreso-descripcion">
            <span class="emision-lote-progreso__icono" aria-hidden="true">
                <i class="fa-solid fa-spinner fa-spin"></i>
            </span>
            <h2 id="emision-lote-progreso-titulo">Emitiendo certificados</h2>
            <p id="emision-lote-progreso-descripcion" aria-live="polite">
                Estamos preparando el diseño y generando los PDF. No cierre esta ventana.
            </p>
            <div class="emision-lote-progreso__barra" role="progressbar" aria-label="Emisión en curso">
                <span></span>
            </div>
            <span class="sr-only" data-emision-lote-estado>La emisión está en curso.</span>
        </section>
    </div>
</div>
