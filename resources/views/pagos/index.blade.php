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

        .swal2-popup.openbcb-query-modal {
            padding: 1.25rem;
        }

        .swal2-popup.openbcb-query-modal .swal2-title {
            margin: 0 0 .75rem;
            font-size: 1.35rem;
        }

        .swal2-popup.openbcb-query-modal .swal2-html-container {
            margin: 0;
        }

        .openbcb-query-result-grid {
            display: grid;
            grid-template-columns: minmax(0, .85fr) minmax(0, 1.4fr) minmax(0, 1.15fr);
            align-items: center;
            gap: 0;
            padding: 6px 4px;
            border-bottom: 1px solid #e2e8f0;
        }

        .openbcb-query-result-item {
            min-width: 0;
            padding: 5px 10px;
        }

        .openbcb-query-result-message,
        .openbcb-query-result-identifiers {
            padding-left: 14px;
            border-left: 1px solid #e2e8f0;
        }

        @media (max-width: 640px) {
            .openbcb-query-result-grid {
                grid-template-columns: 1fr;
            }

            .openbcb-query-result-message,
            .openbcb-query-result-identifiers {
                padding: 8px 10px 0;
                border-top: 1px solid #e2e8f0;
                border-left: 0;
            }
        }

        .openbcb-query-label {
            margin-bottom: 2px;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .openbcb-query-value {
            color: #172033;
            font-size: 13px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .openbcb-query-chip {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 3px 9px;
            background: #dcfce7;
            color: #166534;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.4;
        }

        .openbcb-query-orders-empty {
            display: block;
            margin-top: 8px;
            padding: 8px 12px;
            border-radius: 5px;
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            text-align: left;
        }

        .openbcb-query-orders {
            border-collapse: collapse;
            width: 100%;
            min-width: 620px;
            text-align: left;
            font-size: 12px;
        }

        .openbcb-query-orders thead {
            position: sticky;
            top: 0;
            background: #edf7f6;
            color: #0f766e;
        }

        .openbcb-query-orders th,
        .openbcb-query-orders td {
            padding: 8px 9px;
            border-bottom: 1px solid #e2e8f0;
        }

        .openbcb-query-orders tbody tr:nth-child(even) {
            background: #f8fbfb;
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
                    return String(valor ?? '').replace(/[&<>"']/g, caracter => ({
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;',
                    })[caracter]);
                }

                // Organiza el resultado de OpenBCB para mostrarlo en el modal.
                function crearContenidoConsultaQr(datos, mensajeOpenBcb) {
                    const ordenes = Array.isArray(datos.ordenes) ? datos.ordenes : [];
                    const identificadorQr = escaparTextoModal(datos.idQr);
                    const identificadorEntidad = escaparTextoModal(datos.idEntidad);
                    const respuestaOpenBcb = escaparTextoModal(mensajeOpenBcb);

                    const resumen = `
                        <div class="openbcb-query-result-grid" style="text-align:left;line-height:1.45">
                            <div class="openbcb-query-result-item">
                                <div class="openbcb-query-label">Estado de la consulta</div>
                                <span class="openbcb-query-chip">Correcta</span>
                            </div>
                            <div class="openbcb-query-result-item openbcb-query-result-message">
                                <div class="openbcb-query-label">Respuesta de OpenBCB</div>
                                <div class="openbcb-query-value">${respuestaOpenBcb}</div>
                            </div>
                            <div class="openbcb-query-result-item openbcb-query-result-identifiers">
                                <div class="openbcb-query-label">ID QR</div>
                                <div class="openbcb-query-value">${identificadorQr}</div>
                                <div class="openbcb-query-label" style="margin-top:6px">ID de entidad</div>
                                <div class="openbcb-query-value">${identificadorEntidad}</div>
                            </div>
                        </div>`;

                    if (ordenes.length === 0) {
                        return resumen + `
                            <div class="openbcb-query-orders-empty">OpenBCB no devolvió órdenes pagadas para este QR.</div>`;
                    }

                    const filasOrdenes = ordenes.map(orden => `
                        <tr>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0;word-break:break-all">${escaparTextoModal(orden?.idOrdenDestinatario)}</td>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0">${escaparTextoModal(orden?.estado)}</td>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0;white-space:nowrap">${escaparTextoModal(orden?.importe)} ${escaparTextoModal(orden?.codMoneda)}</td>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0;white-space:nowrap">${escaparTextoModal(orden?.fecha)}</td>
                            <td style="padding:9px;border-bottom:1px solid #e2e8f0">${escaparTextoModal(orden?.nombreOriginante)}</td>
                        </tr>`
                    ).join('');

                    return resumen + `
                        <div class="openbcb-query-label" style="margin-top:12px">
                            Órdenes devueltas
                        </div>
                        <div style="max-height:280px;overflow:auto;border:1px solid #e2e8f0;border-radius:8px">
                            <table class="openbcb-query-orders">
                                <thead>
                                    <tr>
                                        <th>ID de orden</th>
                                        <th>Estado</th>
                                        <th>Importe</th>
                                        <th>Fecha</th>
                                        <th>Pagador</th>
                                    </tr>
                                </thead>
                                <tbody>${filasOrdenes}</tbody>
                            </table>
                        </div>`;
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
                        text: 'Se consultará el estado actual en OpenBCB.',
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
                            title: 'Estado del QR en OpenBCB',
                            html: crearContenidoConsultaQr(resultado.datos || {}, resultado.mensaje),
                            width: 'min(900px, 95vw)',
                            customClass: { popup: 'openbcb-query-modal' },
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

                // Pide confirmacion antes de conciliar y cambiar el estado del pago.
                document.addEventListener('click', async evento => {
                    const botonConciliar = evento.target.closest('[data-conciliar-pago-qr]');

                    if (!botonConciliar) {
                        return;
                    }

                    const confirmacion = await Swal.fire({
                        icon: 'warning',
                        title: 'Verificar y registrar pago',
                        text: 'Se consultara OpenBCB. El pago se registrara solo si coinciden el QR, la orden procesada, el importe y la moneda.',
                        showCancelButton: true,
                        confirmButtonText: 'Si, verificar y registrar',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#0f766e',
                        cancelButtonColor: '#64748b',
                        reverseButtons: true,
                    });

                    if (!confirmacion.isConfirmed) {
                        return;
                    }

                    const urlConciliacion = botonConciliar.dataset.urlConciliacion;
                    const tokenCsrf = document.querySelector('meta[name="csrf-token"]')?.content;

                    if (!urlConciliacion || !tokenCsrf) {
                        Swal.fire({
                            icon: 'error',
                            title: 'No se pudo iniciar la conciliacion',
                            text: 'Recarga la pagina e intenta nuevamente.',
                            confirmButtonColor: '#0f766e',
                        });
                        return;
                    }

                    botonConciliar.disabled = true;

                    Swal.fire({
                        title: 'Verificando pago',
                        text: 'Esperando la respuesta actual de OpenBCB.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => Swal.showLoading(),
                    });

                    try {
                        const respuestaHttp = await fetch(urlConciliacion, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': tokenCsrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                        });

                        const tipoContenido = respuestaHttp.headers.get('content-type') || '';

                        if (!tipoContenido.includes('application/json')) {
                            throw new Error(`El servidor devolvio una respuesta inesperada (HTTP ${respuestaHttp.status}).`);
                        }

                        const resultado = await respuestaHttp.json();

                        if (!respuestaHttp.ok || !resultado.finalizado) {
                            const errores = Array.isArray(resultado.errores)
                                ? resultado.errores.join(' ')
                                : '';
                            const detalle = [resultado.mensaje, errores]
                                .filter(Boolean)
                                .join(' ');

                            throw new Error(detalle || `No se pudo conciliar el pago (HTTP ${respuestaHttp.status}).`);
                        }

                        const pagoConfirmado = resultado.datos?.pagoConfirmado === true;

                        await Swal.fire({
                            icon: pagoConfirmado ? 'success' : 'info',
                            title: pagoConfirmado ? 'Pago registrado' : 'Pago pendiente',
                            text: resultado.mensaje || 'OpenBCB respondio la consulta.',
                            confirmButtonText: 'Cerrar',
                            confirmButtonColor: '#0f766e',
                        });

                        // La confirmación puede haberse guardado durante esta consulta aunque
                        // la respuesta no la reporte como nueva; vuelve a consultar la tabla.
                        window.location.reload();
                    } catch (error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'No se pudo verificar el pago',
                            text: error.message || 'Ocurrio un error al consultar OpenBCB.',
                            confirmButtonText: 'Cerrar',
                            confirmButtonColor: '#0f766e',
                        });
                    } finally {
                        botonConciliar.disabled = false;
                    }
                });
            </script>
        @endpush
    @endif
</x-admin-layout>
