<x-admin-layout
    title="Pagos | Certificador"
    :breadcrumbs="[
        ['name' => 'Menú', 'href' => route('admin_dashboard')],
        ['name' => 'Pagos', 'href' => route('pagos_index')],
    ]">

    @php
        $vistaPagos = $vistaPagos ?? 'registrados';
    @endphp

    <h2 class="mb-3 text-lg font-semibold text-gray-800">Pagos</h2>

    {{-- Cambia entre los pagos generales y los pagos por QR. --}}
    <nav class="mb-4 flex gap-6 border-b border-gray-200" aria-label="Secciones de pagos">
        <a href="{{ route('pagos_index') }}"
            @class([
                'border-b-2 px-1 pb-3 text-sm font-medium',
                'border-emerald-600 text-emerald-700' => $vistaPagos !== 'qr',
                'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' => $vistaPagos === 'qr',
            ])
            @if ($vistaPagos !== 'qr') aria-current="page" @endif>
            Pagos registrados
        </a>
        <a href="{{ route('pagos_qr_index') }}"
            @class([
                'border-b-2 px-1 pb-3 text-sm font-medium',
                'border-emerald-600 text-emerald-700' => $vistaPagos === 'qr',
                'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' => $vistaPagos !== 'qr',
            ])
            @if ($vistaPagos === 'qr') aria-current="page" @endif>
            Pagos por QR
        </a>
    </nav>

    <style>
        .pagos-table-shell {
            overflow-x: auto;
            overscroll-behavior-inline: contain;
            width: 100%;
            -webkit-overflow-scrolling: touch;
        }

        .pagos-table-shell > div,
        .pagos-table-shell > div > div {
            max-width: none !important;
            width: 100% !important;
        }

        .pagos-table-shell table {
            table-layout: auto;
            width: 100% !important;
        }

        .pagos-table-shell th,
        .pagos-table-shell td {
            vertical-align: middle;
            white-space: normal !important;
        }

        .pagos-table-actions {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
        }

        @media (max-width: 900px) {
            .pagos-table-shell table {
                min-width: 780px;
            }
        }
    </style>

    {{-- Este listado consulta pagos existentes; el registro se realiza desde el trámite correspondiente. --}}
    <div class="pagos-table-shell">
        @livewire('datatables.pago-table', ['vista' => $vistaPagos])
    </div>

    @if ($vistaPagos === 'qr')
        @push('js')
            <script>
                // Convierte los datos recibidos en texto seguro antes de mostrarlos en el modal.
                function escaparTextoModal(valor) {
                    return String(valor ?? 'Sin dato').replace(/[&<>"']/g, caracter => ({
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;',
                    })[caracter]);
                }

                // Presenta las ordenes que OpenBCB devuelve para el QR consultado.
                function crearContenidoConsultaQr(datos) {
                    const ordenes = Array.isArray(datos.ordenes) ? datos.ordenes : [];
                    const identificadorQr = escaparTextoModal(datos.idQr);
                    const identificadorEntidad = escaparTextoModal(datos.idEntidad);

                    const resumen = `
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;text-align:left;margin-bottom:18px">
                            <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px">
                                <div style="font-size:12px;color:#64748b">CODIGO QR</div>
                                <div style="margin-top:4px;word-break:break-all">${identificadorQr}</div>
                            </div>
                            <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px">
                                <div style="font-size:12px;color:#64748b">ID DE ENTIDAD</div>
                                <div style="margin-top:4px">${identificadorEntidad}</div>
                            </div>
                        </div>`;

                    if (ordenes.length === 0) {
                        return resumen + `
                            <div style="padding:14px;border-radius:8px;background:#f8fafc;color:#475569;text-align:left">
                                OpenBCB no devolvio ordenes pagadas para este QR.
                            </div>
                            <p style="margin:14px 0 0;color:#64748b;font-size:13px;text-align:left">
                                Esta consulta solo muestra la respuesta; no guarda ordenes ni cambia el estado del pago.
                            </p>`;
                    }

                    const filasOrdenes = ordenes.map((orden, indice) => `
                        <tr>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0">${escaparTextoModal(orden.idOrdenDestinatario)}</td>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0">${escaparTextoModal(orden.estado)}</td>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0">${escaparTextoModal(orden.importe)} ${escaparTextoModal(orden.codMoneda)}</td>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0">${escaparTextoModal(orden.fecha)}</td>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0">${escaparTextoModal(orden.nombreOriginante)}</td>
                        </tr>`).join('');

                    return resumen + `
                        <div style="margin-bottom:8px;text-align:left;font-weight:600;color:#334155">
                            Ordenes devueltas: ${ordenes.length}
                        </div>
                        <div style="max-height:320px;overflow:auto;border:1px solid #e2e8f0;border-radius:8px">
                            <table style="width:100%;border-collapse:collapse;text-align:left;font-size:13px">
                                <thead style="position:sticky;top:0;background:#f8fafc">
                                    <tr>
                                        <th style="padding:9px">Codigo de orden</th>
                                        <th style="padding:9px">Estado</th>
                                        <th style="padding:9px">Importe</th>
                                        <th style="padding:9px">Fecha</th>
                                        <th style="padding:9px">Originante</th>
                                    </tr>
                                </thead>
                                <tbody>${filasOrdenes}</tbody>
                            </table>
                        </div>
                        <p style="margin:14px 0 0;color:#64748b;font-size:13px;text-align:left">
                            Esta consulta solo muestra la respuesta; no guarda ordenes ni cambia el estado del pago.
                        </p>`;
                }

                // Consulta el QR seleccionado y muestra la respuesta de OpenBCB en un modal.
                document.addEventListener('click', async evento => {
                    const botonConsulta = evento.target.closest('[data-consultar-qr]');

                    if (!botonConsulta) {
                        return;
                    }

                    const urlConsulta = botonConsulta.dataset.urlConsulta;

                    if (!urlConsulta) {
                        return;
                    }

                    botonConsulta.disabled = true;

                    Swal.fire({
                        title: 'Consultando QR',
                        text: 'Se consultara el estado actual en OpenBCB.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => Swal.showLoading(),
                    });

                    try {
                        const respuestaHttp = await fetch(urlConsulta, {
                            method: 'GET',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                            cache: 'no-store',
                        });

                        const resultado = await respuestaHttp.json();

                        if (!respuestaHttp.ok || !resultado.finalizado) {
                            const errores = Array.isArray(resultado.errores)
                                ? resultado.errores.join(' ')
                                : '';
                            const detalle = [resultado.mensaje, resultado.detalle, errores]
                                .filter(Boolean)
                                .join(' ');

                            throw new Error(detalle || `No se pudo consultar el QR. HTTP ${respuestaHttp.status}.`);
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'Consulta completada',
                            html: crearContenidoConsultaQr(resultado.datos || {}),
                            width: 820,
                            confirmButtonText: 'Cerrar',
                            confirmButtonColor: '#0f766e',
                        });
                    } catch (error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'No se pudo consultar el QR',
                            text: error.message || 'Ocurrio un error al consultar OpenBCB.',
                            confirmButtonText: 'Cerrar',
                            confirmButtonColor: '#0f766e',
                        });
                    } finally {
                        botonConsulta.disabled = false;
                    }
                });
            </script>
        @endpush
    @endif
</x-admin-layout>
