<div class="pagos-table-actions">
    <x-wire-button href="{{ ($vista ?? null) === 'qr' ? route('pagos_qr_show', $pago) : route('pagos_show', $pago) }}" green xs>
        Ver
    </x-wire-button>
    @if (($vista ?? null) !== 'qr' && $pago->tipo_pago !== 'QR' && auth()->user()?->puede('pagos.validar'))
        <x-wire-button href="{{ route('pagos_edit', $pago) }}" blue xs>
            Editar
        </x-wire-button>
    @endif
</div>
