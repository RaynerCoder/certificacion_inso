<div class="pagos-table-actions">
    <x-wire-button href="{{ ($vista ?? null) === 'qr' ? route('pagos_qr_show', $pago) : route('pagos_show', $pago) }}" green xs>
        Ver
    </x-wire-button>
    @if (($vista ?? null) === 'qr' && $qr && filled($qr->codigo_qr) && !$pago->fecha_validacion)
        <x-wire-button
            type="button"
            secondary
            xs
            data-consultar-qr
            data-url-consulta="{{ route('pagos_openbcb_consultar_qr_solo_lectura', $qr) }}">
            Consultar
        </x-wire-button>
    @endif
    @if (($vista ?? null) !== 'qr' && $pago->tipo_pago !== 'QR')
        <x-wire-button href="{{ route('pagos_edit', $pago) }}" blue xs>
            Editar
        </x-wire-button>
    @endif
</div>
