<x-admin-layout :title="$tituloPagina . ' | Certificador'" :breadcrumbs="[
    ['name' => 'Menú', 'href' => route('admin_dashboard')],
    ['name' => $tituloPagina, 'href' => route('seguimientos_tramites_registrados_funcionario')],
]">
    @php
        // Esta pantalla incluye los trámites del usuario y los de sus áreas autorizadas.
        $bandeja = 'registrados';
    @endphp

    @include('seguimientos_certificados.estilos.bandejas')
    @include('seguimientos_certificados.pago_tramite.estilos')

    <x-slot name="action">
        <x-wire-button href="{{ route('seguimientos_create') }}" blue>
            Nuevo trámite
        </x-wire-button>
    </x-slot>

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <section class="solicitudes-panel">
        <div class="solicitudes-panel-body is-sent-table is-registered-table">
            @livewire('datatables.seguimiento-table', ['bandeja' => $bandeja], key('seguimientos-' . $bandeja))
        </div>
    </section>

    {{-- El pago se abre dentro de esta bandeja y permite retomarlo sin salir de ella. --}}
    <dialog id="modalPagoTramite" class="pago-dialog" aria-label="Pago del trámite">
        <div data-modal-pago-contenido></div>
    </dialog>

    @include('seguimientos_certificados.pago_tramite.script')
</x-admin-layout>
