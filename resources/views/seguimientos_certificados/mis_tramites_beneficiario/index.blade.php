<x-admin-layout :title="$tituloPagina . ' | Certificador'" :breadcrumbs="[
    [
        'name' => 'Menu',
        'href' => route('admin_dashboard'),
    ],
    [
        'name' => $tituloPagina,
        'href' => route('seguimientos_mis_tramites_beneficiario'),
    ],
]">
    @php
        // Pantalla: tramites que el solicitante inicio o envio.
        // La tabla sigue viviendo en Livewire: app/Livewire/Datatables/SeguimientoTable.php.
        $bandeja = 'enviadas';
    @endphp
    @include('seguimientos_certificados.estilos.bandejas')
    @include('seguimientos_certificados.pago_tramite.estilos')

    @if ($bandeja !== 'todos')
        <x-slot name="action">
            <x-wire-button href="{{ route('seguimientos_create') }}" blue>
                Nuevo tramite
            </x-wire-button>
        </x-slot>
    @endif

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <section class="solicitudes-panel">
        <div class="solicitudes-panel-body is-sent-table">
            @livewire('datatables.seguimiento-table', ['bandeja' => $bandeja], key('seguimientos-' . $bandeja))
        </div>
    </section>

    {{-- El pago se carga aquí sin abandonar ni recargar la bandeja de trámites. --}}
    <dialog id="modalPagoTramite" class="pago-dialog" aria-label="Pago del trámite">
        <div data-modal-pago-contenido></div>
    </dialog>

    @include('seguimientos_certificados.pago_tramite.script')

    <script>
        (() => {
            const tokenCsrf = @json(csrf_token());

            document.addEventListener('click', async (evento) => {
                const boton = evento.target.closest('[data-cancelar-tramite]');
                if (!boton || boton.disabled) return;

                boton.disabled = true;

                try {
                    const urlMotivos = new URL(boton.dataset.motivosUrl, window.location.href);
                    urlMotivos.searchParams.set('tipo_accion', 'CANCELAR_TRAMITE');

                    const respuestaMotivos = await fetch(urlMotivos, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const datosMotivos = await respuestaMotivos.json();

                    if (!respuestaMotivos.ok) {
                        throw new Error(datosMotivos.message || 'No se pudieron cargar los motivos de cancelación.');
                    }

                    const motivos = datosMotivos.data || [];
                    if (motivos.length === 0) {
                        throw new Error('No hay motivos activos de cancelación configurados.');
                    }

                    const yaFuePagado = boton.dataset.estadoTramite === 'OBSERVADO';
                    const advertenciaPago = yaFuePagado
                        ? 'El trámite ya fue pagado. Si lo cancela, no habrá devolución del pago.'
                        : 'Al cancelar, el trámite se cerrará y no se emitirá ningún certificado. Si el pago ya fue confirmado, no habrá devolución.';

                    const confirmacion = await Swal.fire({
                        title: '¿Cancelar el trámite?',
                        icon: 'warning',
                        html: `
                            <p class="mb-3 text-left text-sm">${advertenciaPago}</p>
                            <label class="mb-1 block text-left text-sm font-semibold" for="motivo-cancelacion-tramite">Motivo de cancelación</label>
                            <select id="motivo-cancelacion-tramite" class="swal2-select" style="display:flex;width:100%;margin:0 0 12px">
                                <option value="">Seleccione un motivo</option>
                            </select>
                            <div id="detalle-cancelacion-tramite-contenedor" hidden>
                                <label class="mb-1 block text-left text-sm font-semibold" for="detalle-cancelacion-tramite">Detalle</label>
                                <textarea id="detalle-cancelacion-tramite" class="swal2-textarea" style="display:flex;width:100%;margin:0" maxlength="2000"></textarea>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Sí, cancelar trámite',
                        cancelButtonText: 'Volver',
                        confirmButtonColor: '#dc2626',
                        focusConfirm: false,
                        didOpen: () => {
                            const selectorMotivo = Swal.getPopup().querySelector('#motivo-cancelacion-tramite');
                            const contenedorDetalle = Swal.getPopup().querySelector('#detalle-cancelacion-tramite-contenedor');
                            const campoDetalle = Swal.getPopup().querySelector('#detalle-cancelacion-tramite');

                            motivos.forEach((motivo) => {
                                const opcion = document.createElement('option');
                                opcion.value = motivo.id;
                                opcion.textContent = motivo.nombre;
                                opcion.dataset.requiereDetalle = motivo.requiere_detalle ? '1' : '0';
                                selectorMotivo.appendChild(opcion);
                            });

                            selectorMotivo.addEventListener('change', () => {
                                const requiereDetalle = selectorMotivo.selectedOptions[0]?.dataset.requiereDetalle === '1';
                                contenedorDetalle.hidden = !requiereDetalle;
                                campoDetalle.required = requiereDetalle;
                                if (!requiereDetalle) campoDetalle.value = '';
                            });
                        },
                        preConfirm: () => {
                            const selectorMotivo = Swal.getPopup().querySelector('#motivo-cancelacion-tramite');
                            const campoDetalle = Swal.getPopup().querySelector('#detalle-cancelacion-tramite');
                            const opcionSeleccionada = selectorMotivo.selectedOptions[0];
                            const detalle = campoDetalle.value.trim();

                            if (!selectorMotivo.value) {
                                Swal.showValidationMessage('Seleccione el motivo de cancelación.');
                                return false;
                            }

                            if (opcionSeleccionada.dataset.requiereDetalle === '1' && !detalle) {
                                Swal.showValidationMessage('Explique el motivo seleccionado.');
                                return false;
                            }

                            return {
                                id_motivo_accion: Number(selectorMotivo.value),
                                detalle: detalle || null,
                            };
                        },
                    });

                    if (!confirmacion.isConfirmed) return;

                    const respuestaCancelacion = await fetch(boton.dataset.url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': tokenCsrf,
                        },
                        body: JSON.stringify(confirmacion.value),
                    });
                    const resultadoCancelacion = await respuestaCancelacion.json();

                    if (!respuestaCancelacion.ok) {
                        const primerError = Object.values(resultadoCancelacion.errors || {}).flat()[0];
                        throw new Error(primerError || resultadoCancelacion.message || 'No se pudo cancelar el trámite.');
                    }

                    await Swal.fire({
                        title: 'Trámite cancelado',
                        text: resultadoCancelacion.message || 'El trámite fue cancelado correctamente.',
                        icon: 'success',
                    });

                    window.location.reload();
                } catch (error) {
                    await Swal.fire({
                        title: 'No se pudo cancelar',
                        text: error.message || 'Ocurrió un error al cancelar el trámite.',
                        icon: 'error',
                    });
                } finally {
                    boton.disabled = false;
                }
            });
        })();
    </script>
</x-admin-layout>
