<div class="flex flex-wrap items-center gap-1.5 text-[11px] leading-none [&_a]:!px-2 [&_a]:!py-1 [&_button]:!px-2 [&_button]:!py-1">
    <x-wire-button href="{{ route('certificados_show', ['certificado' => $seguimiento->certificado, 'bandeja' => $bandeja]) }}" emerald xs>
        Ver trámite
    </x-wire-button>

    @if ($seguimiento->certificado?->estado === 'POR_PAGAR')
        <x-wire-button type="button" amber xs
            data-abrir-modal-pago
            data-url="{{ route('pagos_openbcb_mostrar_pago', ['certificado' => $seguimiento->certificado, 'modal' => 1]) }}">
            Pagar
        </x-wire-button>
    @endif
</div>
