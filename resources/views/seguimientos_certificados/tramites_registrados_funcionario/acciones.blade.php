<div class="flex flex-wrap items-center gap-1.5 text-[11px] leading-none [&_a]:!px-2 [&_a]:!py-1 [&_button]:!px-2 [&_button]:!py-1">
    @php
        $certificado = $seguimiento->certificado;
        $usuarioActual = auth()->user();
        $puedeAbrirPago = $usuarioActual?->esSuperAdministrador()
            || ($usuarioActual?->puede('pagos.ver') ?? false)
            || (int) $certificado?->id_usuario_registro === (int) $usuarioActual?->id;
    @endphp

    <x-wire-button href="{{ route('certificados_show', ['certificado' => $seguimiento->certificado, 'bandeja' => $bandeja]) }}" emerald xs>
        Ver trámite
    </x-wire-button>

    @if ($certificado?->estado === 'POR_PAGAR' && $puedeAbrirPago)
        <x-wire-button type="button" amber xs
            data-abrir-modal-pago
            data-url="{{ route('pagos_openbcb_mostrar_pago', ['certificado' => $certificado, 'modal' => 1]) }}">
            Pagar
        </x-wire-button>
    @endif
</div>
