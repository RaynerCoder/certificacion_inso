@php
    $datosDespachoCorreccion = json_decode((string) ($valorFormularioDespacho ?? ''), true);
    $lineasDespachoCorreccion = is_array($datosDespachoCorreccion)
        ? ($datosDespachoCorreccion['lineas'] ?? [])
        : [];
@endphp

@if ($lineasDespachoCorreccion !== [])
    <div class="space-y-3">
        <p class="text-xs text-slate-600">Corrija los datos de importación indicados en la observación. Los datos registrados del producto se conservan.</p>
        @foreach ($lineasDespachoCorreccion as $indiceLinea => $lineaDespachoCorreccion)
            @php
                $productoCorreccion = $lineaDespachoCorreccion['producto'] ?? [];
                $importacionCorreccion = $lineaDespachoCorreccion['importacion'] ?? [];
                $prefijoCorreccion = "formularios_despacho_correccion.$idRequisitoCertificado.lineas.$indiceLinea";
            @endphp
            <fieldset class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <legend class="px-1 text-sm font-semibold text-slate-800">
                    {{ $productoCorreccion['nombre_comercial'] ?? 'Producto' }}
                    <span class="font-normal text-slate-500">· {{ $loop->iteration }}</span>
                </legend>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Número de factura comercial
                        <input class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-normal"
                            name="formularios_despacho_correccion[{{ $idRequisitoCertificado }}][lineas][{{ $indiceLinea }}][numero_factura]"
                            value="{{ old($prefijoCorreccion . '.numero_factura', $importacionCorreccion['numero_factura'] ?? '') }}"
                            maxlength="150" required>
                        @error($prefijoCorreccion . '.numero_factura')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Fecha de factura comercial
                        <input type="date" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-normal"
                            name="formularios_despacho_correccion[{{ $idRequisitoCertificado }}][lineas][{{ $indiceLinea }}][fecha_factura]"
                            value="{{ old($prefijoCorreccion . '.fecha_factura', $importacionCorreccion['fecha_factura'] ?? '') }}" required>
                        @error($prefijoCorreccion . '.fecha_factura')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Número de lote
                        <input class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-normal"
                            name="formularios_despacho_correccion[{{ $idRequisitoCertificado }}][lineas][{{ $indiceLinea }}][numero_lote]"
                            value="{{ old($prefijoCorreccion . '.numero_lote', $importacionCorreccion['numero_lote'] ?? '') }}"
                            maxlength="150" required>
                        @error($prefijoCorreccion . '.numero_lote')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Cantidad total
                        <input type="number" min="0.01" step="0.01" inputmode="decimal"
                            class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-normal"
                            name="formularios_despacho_correccion[{{ $idRequisitoCertificado }}][lineas][{{ $indiceLinea }}][cantidad_total]"
                            value="{{ old($prefijoCorreccion . '.cantidad_total', $importacionCorreccion['cantidad_total'] ?? '') }}" required>
                        @error($prefijoCorreccion . '.cantidad_total')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Unidad de importación
                        <input class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-normal"
                            name="formularios_despacho_correccion[{{ $idRequisitoCertificado }}][lineas][{{ $indiceLinea }}][unidad_importacion]"
                            value="{{ old($prefijoCorreccion . '.unidad_importacion', $importacionCorreccion['unidad_importacion'] ?? '') }}"
                            maxlength="100" required>
                        @error($prefijoCorreccion . '.unidad_importacion')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="grid gap-1 text-xs font-semibold text-slate-700">Partida o subpartida arancelaria
                        <input class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-normal"
                            name="formularios_despacho_correccion[{{ $idRequisitoCertificado }}][lineas][{{ $indiceLinea }}][partida_arancelaria]"
                            value="{{ old($prefijoCorreccion . '.partida_arancelaria', $importacionCorreccion['partida_arancelaria'] ?? '') }}"
                            maxlength="100" required>
                        @error($prefijoCorreccion . '.partida_arancelaria')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                </div>
            </fieldset>
        @endforeach
    </div>
@else
    <span class="cert-correction-note">No se encontraron datos del formulario para corregir.</span>
@endif
