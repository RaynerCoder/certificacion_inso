<x-admin-layout
    title="Detalle del pago | Certificador"
    :breadcrumbs="[
        ['name' => 'Menú', 'href' => route('admin_dashboard')],
        ['name' => 'Pagos', 'href' => route('pagos_index')],
        ['name' => 'Pago ' . $pago->id],
    ]">

    @php
        // Presenta la fecha del pago y la fecha de validación en formatos adecuados.
        $mostrarFecha = fn ($fecha) => filled($fecha)
            ? \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y')
            : 'Sin fecha registrada';
        $mostrarFechaHora = fn ($fecha) => filled($fecha)
            ? \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y H:i')
            : 'Sin fecha registrada';
        $mostrarFechaRegistro = fn ($fecha) => filled($fecha)
            ? \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y H:i:s')
            : 'Sin fecha registrada';
    @endphp

    <div class="space-y-5">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Detalle del pago #{{ $pago->id }}</h1>
                <p class="mt-1 text-sm text-slate-500">Información del trámite, el pago y su comprobante.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-wire-button href="{{ route('pagos_index') }}" secondary
                    onclick="if (window.history.length > 1) { window.history.back(); return false; }">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Volver
                </x-wire-button>

                @if ($pago->tipo_pago !== 'QR')
                    <x-wire-button href="{{ route('pagos_edit', $pago) }}" blue>
                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                        Editar pago
                    </x-wire-button>
                @endif
            </div>
        </header>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                <h2 class="font-semibold text-slate-800">Trámite y beneficiario</h2>
            </div>

            <dl class="grid gap-x-8 px-5 py-2 sm:grid-cols-2 xl:grid-cols-2">
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Número de trámite</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $certificado->codigo ?: 'Sin número registrado' }}</dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Tipo de certificado</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $certificado->tipoCertificado?->nombre ?? 'Sin tipo registrado' }}</dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Beneficiario</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $nombreBeneficiario }}</dd>
                    <span class="mt-1 block text-xs text-slate-500">{{ $tipoBeneficiario }}</span>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Correo / NIT</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">
                        {{ $certificado->beneficiario?->correo ?? $pago->clientePersona?->correo ?? 'Sin correo' }}
                        · {{ $certificado->beneficiario?->nit ?? $pago->clientePersona?->nit ?? 'Sin NIT' }}
                    </dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Quién inició el trámite</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $nombreTramitador }}</dd>
                    <span class="mt-1 block text-xs text-slate-500">{{ $rolTramitador }}</span>
                </div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                <h2 class="font-semibold text-slate-800">Datos del pago</h2>
            </div>

            <dl class="grid gap-x-8 px-5 py-2 sm:grid-cols-2 xl:grid-cols-3">
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Tipo de pago</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ \App\Models\Pago::TIPOS_PAGOS[$pago->tipo_pago] ?? ($pago->tipo_pago ?: 'Sin tipo registrado') }}</dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Procedencia</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $pago->procedencia?->descripcion ?? 'Sin procedencia registrada' }}</dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Fecha de pago</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $mostrarFecha($pago->fecha) }}</dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Monto</dt>
                    <dd class="mt-1 break-words text-sm font-bold text-emerald-700">{{ number_format((float) $pago->monto, 2, ',', '.') }} Bs.</dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Número de factura</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ filled($pago->factura) ? $pago->factura : 'No registrada' }}</dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Estado del pago</dt>
                    <dd class="mt-1 break-words text-sm font-medium {{ $pago->estado === \App\Models\Pago::ESTADO_PAGADO ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ $pago->fecha_validacion ? $pago->etiquetaEstadoPago() . ' el ' . $mostrarFechaHora($pago->fecha_validacion) : $pago->etiquetaEstadoPago() }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                <h2 class="font-semibold text-slate-800">Registro y comprobante</h2>
            </div>

            <dl class="grid gap-x-8 px-5 py-2 sm:grid-cols-2 xl:grid-cols-3">
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Registrado por</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">
                        @if ($nombreFuncionario === 'Sin funcionario registrado')
                            Sin funcionario asignado
                        @else
                            {{ $nombreFuncionario }}
                            @if ($cargoFuncionario !== 'Sin cargo registrado')
                                <span class="mt-1 block text-xs text-slate-500">{{ $cargoFuncionario }}</span>
                            @endif
                        @endif
                    </dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Comprobante</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">
                        @if ($tieneComprobanteDisponible)
                            <a href="{{ route('pagos_comprobante', $pago) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-emerald-700 underline">
                                <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                Abrir comprobante PDF
                            </a>
                        @elseif ($pago->comprobante)
                            Archivo registrado, pero no disponible
                        @else
                            No se adjuntó comprobante
                        @endif
                    </dd>
                </div>
                <div class="border-b border-slate-100 py-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">Fecha de registro</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $mostrarFechaRegistro($pago->created_at) }}</dd>
                </div>
            </dl>
        </section>

        @if ($pago->tipo_pago === 'QR')
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                    <h2 class="font-semibold text-slate-800">Códigos QR asociados a este pago</h2>
                    <p class="mt-1 text-sm text-slate-500">Desde cada registro puedes abrir la información completa del QR y sus órdenes, si existen.</p>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($pago->codigosQrOpenBcb as $qr)
                        <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                            <dl class="grid min-w-0 flex-1 gap-x-8 gap-y-3 sm:grid-cols-2 xl:grid-cols-4">
                                <div>
                                    <dt class="text-xs font-semibold uppercase text-slate-500">Fecha de generación</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $mostrarFechaHora($qr->created_at) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase text-slate-500">Importe</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ number_format((float) $qr->importe, 2, ',', '.') }} {{ $qr->cod_moneda }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase text-slate-500">Estado del QR</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $qr->etiquetaEstado() }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase text-slate-500">Vencimiento</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $mostrarFechaHora($qr->fecha_vencimiento) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase text-slate-500">Órdenes recibidas</dt>
                                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $qr->ordenes_count }}</dd>
                                </div>
                            </dl>

                            <x-wire-button href="{{ route('pagos_qr_show', $pago) }}" green>
                                Ver detalle del QR
                            </x-wire-button>
                        </div>
                    @empty
                        <p class="px-5 py-4 text-sm text-slate-600">Todavía no se generó un QR para este pago.</p>
                    @endforelse
                </div>
            </section>
        @endif
    </div>
</x-admin-layout>
