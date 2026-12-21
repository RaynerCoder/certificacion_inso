<div class="pagos-table-actions">
    <x-wire-button href="{{ ($vista ?? null) === 'qr' ? route('pagos_qr_show', $pago) : route('pagos_show', $pago) }}" green xs>
        Ver
    </x-wire-button>
    @if (($vista ?? null) === 'qr' && $qr && filled($qr->codigo_qr) && $pago->estado === \App\Models\Pago::ESTADO_POR_PAGAR)
        <x-wire-button
            type="button"
            secondary
            xs
            data-consultar-qr
            data-url-consulta="{{ route('pagos_openbcb_consultar_qr_solo_lectura', $qr) }}">
            Consultar QR
        </x-wire-button>
        <x-wire-button
            type="button"
            green
            xs
            data-conciliar-pago-qr
            data-url-conciliacion="{{ route('pagos_openbcb_consultar_qr', $qr) }}">
            Conciliar pago
        </x-wire-button>
    @endif
    @if (($vista ?? null) !== 'qr' && $pago->tipo_pago !== 'QR')
        <x-wire-button href="{{ route('pagos_edit', $pago) }}" blue xs>
            Editar
        </x-wire-button>
    @endif
</div>
