<x-admin-layout :title="'Emisión por lote | Certificador'" :breadcrumbs="[
    ['name' => 'Menu', 'href' => route('admin_dashboard')],
    ['name' => 'Trámites finalizados', 'href' => route('seguimientos_finalizados')],
    ['name' => 'Emisión por lote', 'href' => route('seguimientos_finalizados')],
]">
    <main class="mx-auto max-w-5xl space-y-5 px-4 py-5 sm:px-6">
        @include('certificados.emitir_certificado.lote_contenido', ['modalLote' => false])
    </main>
    @include('certificados.emitir_certificado.lote_progreso_script')
</x-admin-layout>
