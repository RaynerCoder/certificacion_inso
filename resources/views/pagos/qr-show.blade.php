<x-admin-layout
    title="Detalle de pago QR | Certificador"
    :breadcrumbs="[
        ['name' => 'Menú', 'href' => route('admin_dashboard')],
        ['name' => 'Pagos', 'href' => route('pagos_qr_index')],
        ['name' => 'Pagos por QR', 'href' => route('pagos_qr_index')],
        ['name' => 'Detalle'],
    ]">

    @php
        // Formatea la fecha de cada registro QR y muestra legible la metadata recibida.
        $mostrarFecha = fn ($fecha) => filled($fecha)
            ? \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y H:i:s')
            : 'Sin dato';
        $mostrarJson = function ($valor) {
            if (blank($valor)) {
                return null;
            }

            if (is_string($valor)) {
                $decodificado = json_decode($valor, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $valor = $decodificado;
                }
            }

            return json_encode($valor, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        };
    @endphp

    <div class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Detalle del pago por QR</h1>
                <p class="mt-1 text-sm text-slate-500">En esta sección se muestran los códigos QR generados para este pago y las notificaciones recibidas sobre su estado.</p>
            </div>

            <x-wire-button href="{{ route('pagos_qr_index') }}" secondary
                onclick="if (window.history.length > 1) { window.history.back(); return false; }">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                Volver
            </x-wire-button>
        </header>

        <section class="space-y-4">
            @forelse ($pago->codigosQrOpenBcb as $qr)
                <article class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-5 py-4">
                        <div>
                            <h3 class="font-semibold text-slate-800">Registro QR #{{ $qr->id }}</h3>
                        </div>
                        <span class="rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-700">Pago #{{ $qr->id_pago }}</span>
                    </div>

                    <div class="grid gap-x-8 px-5 py-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div class="border-b border-slate-100 py-3"><div class="text-xs font-semibold uppercase text-slate-500">Importe</div><div class="mt-1 text-sm font-medium text-slate-800">{{ number_format((float) $qr->importe, 2, ',', '.') }} {{ $qr->cod_moneda ?: 'Sin moneda' }}</div></div>
                        <div class="border-b border-slate-100 py-3"><div class="text-xs font-semibold uppercase text-slate-500">Moneda</div><div class="mt-1 text-sm font-medium text-slate-800">{{ $qr->cod_moneda ?: 'Sin dato' }}</div></div>
                        <div class="border-b border-slate-100 py-3"><div class="text-xs font-semibold uppercase text-slate-500">Cuenta destino</div><div class="mt-1 break-all text-sm font-medium text-slate-800">{{ $qr->cuenta_destino ?: 'Sin dato' }}</div></div>
                        <div class="border-b border-slate-100 py-3"><div class="text-xs font-semibold uppercase text-slate-500">Estado del QR</div><div class="mt-1 text-sm font-medium text-slate-800">{{ $qr->estadoParaPago($pago) }}</div></div>
                        <div class="border-b border-slate-100 py-3"><div class="text-xs font-semibold uppercase text-slate-500">Vencimiento</div><div class="mt-1 text-sm font-medium text-slate-800">{{ $mostrarFecha($qr->fecha_vencimiento) }}</div></div>
                        <div class="border-b border-slate-100 py-3"><div class="text-xs font-semibold uppercase text-slate-500">Uso único</div><div class="mt-1 text-sm font-medium text-slate-800">{{ $qr->unico_uso ? 'Sí' : 'No' }}</div></div>
                        <div class="border-b border-slate-100 py-3"><div class="text-xs font-semibold uppercase text-slate-500">Glosa</div><div class="mt-1 break-words text-sm font-medium text-slate-800">{{ $qr->glosa ?: 'Sin dato' }}</div></div>
                        <div class="border-b border-slate-100 py-3"><div class="text-xs font-semibold uppercase text-slate-500">Fecha de registro</div><div class="mt-1 text-sm font-medium text-slate-800">{{ $mostrarFecha($qr->created_at) }}</div></div>
                    </div>

                    <div class="border-t border-slate-200 px-5 py-4">
                        <h4 class="mb-3 text-sm font-semibold text-slate-700">Órdenes informadas para este QR</h4>
                        @forelse ($qr->ordenes as $orden)
                            <div class="mb-4 rounded-md border border-slate-200 p-4 last:mb-0">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <h5 class="font-semibold text-slate-800">Orden #{{ $orden->id }}</h5>
                                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800">{{ $orden->estado ?: 'Sin estado' }}</span>
                                </div>
                                <dl class="grid gap-x-8 sm:grid-cols-2 xl:grid-cols-3">
                                    <div class="border-b border-slate-100 py-2"><dt class="text-xs font-semibold uppercase text-slate-500">Código de orden</dt><dd class="mt-1 break-all text-sm text-slate-800">{{ $orden->codigo_orden_destinatario ?: 'Sin dato' }} <span class="block text-xs text-slate-500">QR relacionado #{{ $orden->id_pagos_openbcb }}</span></dd></div>
                                    <div class="border-b border-slate-100 py-2"><dt class="text-xs font-semibold uppercase text-slate-500">Importe y moneda</dt><dd class="mt-1 text-sm text-slate-800">{{ number_format((float) $orden->importe, 2, ',', '.') }} {{ $orden->cod_moneda ?: '' }}</dd></div>
                                    <div class="border-b border-slate-100 py-2"><dt class="text-xs font-semibold uppercase text-slate-500">Fecha de operación</dt><dd class="mt-1 text-sm text-slate-800">{{ $mostrarFecha($orden->fecha_operacion) }}</dd></div>
                                    <div class="border-b border-slate-100 py-2"><dt class="text-xs font-semibold uppercase text-slate-500">Originante</dt><dd class="mt-1 break-words text-sm text-slate-800">{{ $orden->nombre_originante ?: 'Sin nombre' }} · CI/NIT: {{ $orden->ci_nit_originante ?: 'Sin dato' }}</dd></div>
                                    <div class="border-b border-slate-100 py-2"><dt class="text-xs font-semibold uppercase text-slate-500">Cuenta de origen</dt><dd class="mt-1 break-all text-sm text-slate-800">{{ $orden->cuenta_origen ?: 'Sin dato' }}</dd></div>
                                    <div class="border-b border-slate-100 py-2"><dt class="text-xs font-semibold uppercase text-slate-500">EIF de origen</dt><dd class="mt-1 break-words text-sm text-slate-800">{{ $orden->eif_origen ?: 'Sin dato' }}</dd></div>
                                    <div class="border-b border-slate-100 py-2"><dt class="text-xs font-semibold uppercase text-slate-500">EIF informado</dt><dd class="mt-1 break-words text-sm text-slate-800">{{ $orden->eif ?: 'Sin dato' }}</dd></div>
                                    <div class="border-b border-slate-100 py-2"><dt class="text-xs font-semibold uppercase text-slate-500">Tipo de notificación</dt><dd class="mt-1 break-words text-sm text-slate-800">{{ $orden->tipo_notificacion ?: 'Sin dato' }}</dd></div>
                                    <div class="border-b border-slate-100 py-2"><dt class="text-xs font-semibold uppercase text-slate-500">Fecha de registro</dt><dd class="mt-1 text-sm text-slate-800">{{ $mostrarFecha($orden->created_at) }}</dd></div>
                                </dl>

                                @if ($json = $mostrarJson($orden->metadata))
                                    <div class="mt-4">
                                        <h6 class="mb-2 text-xs font-semibold uppercase text-slate-500">Metadata recibida</h6>
                                        <pre class="max-h-72 overflow-auto rounded bg-slate-900 p-4 text-xs leading-5 text-slate-100">{{ $json }}</pre>
                                    </div>
                                @else
                                    <p class="mt-3 text-xs text-slate-500">La orden no tiene metadata guardada.</p>
                                @endif
                            </div>
                        @empty
                            <p class="rounded-md bg-slate-50 px-4 py-3 text-sm text-slate-600">Todavía no hay órdenes guardadas para este QR.</p>
                        @endforelse
                    </div>
                </article>
            @empty
                <div class="rounded-lg border border-dashed border-slate-300 bg-white px-5 py-8 text-center text-sm text-slate-600">
                    Este pago todavía no tiene un registro QR guardado.
                </div>
            @endforelse
        </section>
    </div>
</x-admin-layout>
