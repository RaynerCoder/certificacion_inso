{{-- Acciones de "Mis trámites": consulta, pago, cancelación y descarga del certificado. --}}
<div class="flex flex-wrap items-center gap-1.5 text-[11px] leading-none [&_a]:!px-2 [&_a]:!py-1 [&_button]:!px-2 [&_button]:!py-1">
    <x-wire-button href="{{ route('certificados_show', ['certificado' => $seguimiento->certificado, 'bandeja' => $bandeja]) }}" emerald xs>
        Ver trámite
    </x-wire-button>

    @if (in_array($seguimiento->certificado?->estado, ['EMITIDO', 'VENCIDO'], true) && filled($seguimiento->certificado?->url_documento))
        <x-wire-button href="{{ route('certificados_descargar', ['certificado' => $seguimiento->certificado, 'visualizar' => 1]) }}" amber xs>
            Ver certificado
        </x-wire-button>
    @endif

    {{-- Permite retomar el pago cuando el trámite todavía no fue enviado a revisión. --}}
    @if ($seguimiento->certificado?->estado === 'POR_PAGAR')
        <x-wire-button type="button" amber xs
            data-abrir-modal-pago
            data-url="{{ route('pagos_openbcb_mostrar_pago', ['certificado' => $seguimiento->certificado, 'modal' => 1]) }}">
            Pagar
        </x-wire-button>
    @endif

    @php
        $tramite = $seguimiento->certificado;
        $puedeCancelarCorreccion = $tramite?->estado === 'OBSERVADO'
            && $tramite->seguimientos->contains(fn ($movimiento) =>
                in_array($movimiento->estado, \App\Models\Seguimiento::ESTADOS_MOVIMIENTO_CORRECCION, true)
                && $movimiento->fecha_derivacion === null
                && (int) $movimiento->id_usuario_siguiente === (int) auth()->id()
            );
        $puedeCancelar = $tramite?->estado === 'POR_PAGAR' || $puedeCancelarCorreccion;
    @endphp

    @if ($puedeCancelar)
        <x-wire-button type="button" red xs
            data-cancelar-tramite
            data-url="{{ route('seguimientos_cancelar_tramite', ['certificado' => $tramite]) }}"
            data-motivos-url="{{ route('acciones_tramites_motivos') }}"
            data-estado-tramite="{{ $tramite->estado }}">
            Cancelar trámite
        </x-wire-button>
    @endif
</div>
