<x-admin-layout title="Pago del trámite | Certificador" :breadcrumbs="[
    ['name' => $nombreBandejaRetornoPago, 'href' => $urlRetornoPago],
    ['name' => 'Pago del trámite'],
]">
    @include('seguimientos_certificados.pago_tramite.estilos')

    {{-- Respaldo para abrir el pago directamente mediante su URL. --}}
    <div class="pago-modal-backdrop">
        @include('seguimientos_certificados.pago_tramite.contenido')
    </div>

    @include('seguimientos_certificados.pago_tramite.script')
</x-admin-layout>
