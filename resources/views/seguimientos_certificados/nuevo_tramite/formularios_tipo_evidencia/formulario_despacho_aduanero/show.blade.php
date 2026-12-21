@php
    $lineasDespacho = is_array($datosFormularioDespacho ?? null)
        ? ($datosFormularioDespacho['lineas'] ?? [])
        : [];
@endphp

@if ($lineasDespacho !== [])
    <div class="mt-3 space-y-3" aria-label="Datos del despacho aduanero">
        @foreach ($lineasDespacho as $lineaDespacho)
            @php
                $productoDespacho = $lineaDespacho['producto'] ?? [];
                $registroDespacho = $lineaDespacho['registro'] ?? [];
                $presentacionDespacho = $lineaDespacho['presentacion'] ?? [];
                $importacionDespacho = $lineaDespacho['importacion'] ?? [];
                $ingredientesDespacho = collect($productoDespacho['ingredientes'] ?? [])
                    ->map(fn ($ingrediente) => trim(($ingrediente['nombre'] ?? '') . ' ' . ($ingrediente['porcentaje'] ?? '') . '%'))
                    ->filter()
                    ->implode(', ');
            @endphp
            <article class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
                <h5 class="font-semibold text-slate-800">
                    {{ $productoDespacho['nombre_comercial'] ?? 'Producto' }}
                    @if (filled($productoDespacho['codigo'] ?? null))
                        <span class="font-normal text-slate-500">· {{ $productoDespacho['codigo'] }}</span>
                    @endif
                </h5>
                <dl class="mt-2 grid gap-x-5 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
                    <div><dt class="text-xs text-slate-500">País de origen</dt><dd>{{ $productoDespacho['pais_origen'] ?? 'No registrado' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Fabricante</dt><dd>{{ $productoDespacho['fabricante'] ?? 'No registrado' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Tipo de producto</dt><dd>{{ $productoDespacho['tipo'] ?? 'No registrado' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Registro y vigencia</dt><dd>{{ $registroDespacho['codigo_autorizacion'] ?? 'Sin código' }} · {{ $registroDespacho['fecha_vigencia'] ?? 'Sin fecha' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Presentación</dt><dd>{{ collect([$presentacionDespacho['tipo'] ?? '', $presentacionDespacho['cantidad'] ?? '', $presentacionDespacho['unidad'] ?? ''])->filter()->implode(' · ') ?: 'No registrada' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Ingredientes y porcentaje</dt><dd>{{ $ingredientesDespacho ?: 'No registrados' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Factura y fecha</dt><dd>{{ $importacionDespacho['numero_factura'] ?? '—' }} · {{ $importacionDespacho['fecha_factura'] ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Lote</dt><dd>{{ $importacionDespacho['numero_lote'] ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Cantidad importada</dt><dd>{{ $importacionDespacho['cantidad_total'] ?? '—' }} {{ $importacionDespacho['unidad_importacion'] ?? '' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Partida arancelaria</dt><dd>{{ $importacionDespacho['partida_arancelaria'] ?? '—' }}</dd></div>
                </dl>
            </article>
        @endforeach
    </div>
@else
    <div class="review-evidence-reference is-empty">
        <i class="fa-regular fa-rectangle-list"></i>
        <span>No se encontraron datos del formulario.</span>
    </div>
@endif
