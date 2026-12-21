<style>
    .tramite-requisito-formulario-detalle {
        width: 100%;
        margin: 0 0 16px;
    }

    .despacho-requisito {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #dce5ed;
        border-radius: 9px;
        background: #f8fafc;
        padding: 11px 13px;
    }

    .despacho-requisito-acciones {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        margin-bottom: 10px;
    }

    .despacho-abrir-modal,
    .despacho-btn-principal,
    .despacho-btn-secundario {
        display: inline-flex;
        min-height: 38px;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        padding: 0 14px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: background .15s ease, border-color .15s ease;
    }

    .despacho-abrir-modal,
    .despacho-btn-principal {
        border: 1px solid #078b83;
        background: #078b83;
        color: #fff;
    }

    .despacho-abrir-modal:hover,
    .despacho-btn-principal:hover {
        background: #06766f;
    }

    .despacho-btn-secundario {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #334155;
    }

    .despacho-btn-secundario:hover {
        background: #f8fafc;
    }

    .despacho-btn-secundario[hidden],
    .despacho-error[hidden],
    .despacho-ayuda-vacia[hidden],
    [data-despacho-detalle-producto][hidden],
    [data-despacho-detalle-presentacion][hidden],
    .despacho-modal-overlay[hidden] {
        display: none !important;
    }

    .despacho-modal-overlay {
        position: fixed;
        z-index: 1201;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 14px;
        background: rgba(15, 23, 42, .55);
    }

    .despacho-modal-dialog {
        display: flex;
        width: min(1120px, 100%);
        max-height: calc(100vh - 28px);
        max-height: calc(100dvh - 28px);
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #dce5ed;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 24px 70px rgba(15, 23, 42, .24);
        outline: none;
    }

    .despacho-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        border-bottom: 1px solid #e2e8f0;
        background: #f0fdfa;
        padding: 16px 20px;
    }

    .despacho-modal-eyebrow {
        margin: 0 0 3px;
        color: #078b83;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    .despacho-modal-header h2 {
        margin: 0;
        color: #102a43;
        font-size: 17px;
        font-weight: 800;
    }

    .despacho-modal-cerrar {
        display: inline-flex;
        width: 36px;
        height: 36px;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        border: 1px solid #dce5ed;
        border-radius: 8px;
        background: #fff;
        color: #475569;
        cursor: pointer;
    }

    .despacho-modal-cerrar:hover {
        background: #f8fafc;
        color: #0f172a;
    }

    .despacho-modal-content {
        display: grid;
        gap: 17px;
        overflow-y: auto;
        padding: 17px 20px;
    }

    .despacho-seccion {
        display: grid;
        gap: 12px;
        padding: 14px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
    }

    .despacho-seccion-titulo {
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    .despacho-seccion-titulo > span {
        display: inline-flex;
        width: 27px;
        height: 27px;
        flex: 0 0 27px;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: #e7f7f2;
        color: #078b83;
        font-size: 12px;
        font-weight: 800;
    }

    .despacho-seccion-titulo h3 {
        margin: 0;
        color: #102a43;
        font-size: 13px;
        font-weight: 800;
    }

    .despacho-seccion-titulo p {
        margin: 3px 0 0;
        color: #64748b;
        font-size: 11px;
        line-height: 1.45;
    }

    .despacho-grid {
        display: grid;
        gap: 11px 13px;
    }

    .despacho-grid-dos {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .despacho-grid-tres {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .despacho-campo {
        display: grid;
        min-width: 0;
        gap: 8px;
        color: #334155;
        font-size: 11px;
        font-weight: 700;
    }

    .despacho-campo-encabezado {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .despacho-unidad-nueva {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border: 0;
        background: transparent;
        color: #078b83;
        padding: 0;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
    }

    .despacho-unidad-nueva:hover {
        color: #06766f;
        text-decoration: underline;
    }

    .despacho-campo input,
    .despacho-campo select,
    .despacho-campo textarea {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        min-height: 38px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        padding: 8px 10px;
        color: #0f172a;
        font: inherit;
        font-weight: 400;
    }

    .despacho-campo input:focus,
    .despacho-campo select:focus,
    .despacho-campo textarea:focus {
        border-color: #059669;
        outline: 0;
        box-shadow: 0 0 0 3px rgba(5, 150, 105, .12);
    }

    .despacho-campo select:disabled {
        background: #f8fafc;
        color: #94a3b8;
        cursor: not-allowed;
    }

    /* Selector buscable local del formulario; el select nativo conserva el valor enviado. */
    .despacho-select-buscable {
        position: relative;
        width: 100%;
        min-width: 0;
    }

    .despacho-select-nativo {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        clip-path: inset(50%) !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }

    .despacho-select-control {
        display: flex;
        width: 100%;
        min-height: 42px;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        box-sizing: border-box;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #fff;
        padding: 8px 11px;
        color: #0f172a;
        font: inherit;
        text-align: left;
        transition: border-color 150ms ease, box-shadow 150ms ease;
        cursor: pointer;
    }

    .despacho-select-control:hover:not(:disabled),
    .despacho-select-buscable.is-open .despacho-select-control {
        border-color: #0d9488;
        box-shadow: none;
    }

    .despacho-select-buscable.is-open .despacho-select-control {
        visibility: hidden;
    }

    .despacho-select-control:focus-visible {
        border-color: #059669;
        outline: 0;
        box-shadow: 0 0 0 3px rgba(5, 150, 105, .12);
    }

    .despacho-select-control:disabled {
        background: #f8fafc;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .despacho-select-valor {
        display: grid;
        flex: 1;
        min-width: 0;
    }

    .despacho-select-valor strong {
        overflow: hidden;
        color: #0f172a;
        font-size: 13px;
        font-weight: 900;
        line-height: 1.15;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .despacho-select-valor small {
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.2;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: pre-line;
    }

    .despacho-select-valor small[hidden] {
        display: none;
    }

    .despacho-select-control > i {
        color: #64748b;
        flex: 0 0 auto;
        font-size: 11px;
    }

    .despacho-select-menu[hidden] {
        display: none !important;
    }

    .despacho-select-menu {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        z-index: 80;
        display: none;
        overflow: hidden;
        border: 1px solid #0d9488;
        border-radius: 10px;
        background: #fff;
        box-shadow: none;
    }

    .despacho-select-buscable.is-open .despacho-select-menu:not([hidden]) {
        display: block;
    }

    .despacho-select-buscador {
        display: flex;
        min-height: 40px;
        align-items: center;
        gap: 10px;
        padding: 0 12px;
        border-bottom: 1px solid #e2e8f0;
        color: #64748b;
        background: #fff;
    }

    .despacho-select-buscador input {
        appearance: none;
        min-width: 0;
        width: 100%;
        min-height: 0;
        border: 0;
        border-radius: 0;
        background: transparent;
        box-shadow: none;
        color: #0f172a;
        font-size: 12px;
        font-weight: 400;
        outline: 0;
        padding: 0;
    }

    .despacho-select-buscador input:focus {
        border: 0;
        outline: 0;
        box-shadow: none;
    }

    .despacho-select-buscador > i {
        flex: 0 0 auto;
        font-size: 12px;
    }

    .despacho-select-cerrar {
        display: inline-flex;
        width: 26px;
        height: 26px;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: #64748b;
        cursor: pointer;
    }

    .despacho-select-cerrar:hover,
    .despacho-select-cerrar:focus-visible {
        background: #f1f5f9;
        color: #0f766e;
        outline: none;
    }

    .despacho-select-opciones {
        max-height: 220px;
        overflow-y: auto;
        border: 0;
        background: #fff;
    }

    .despacho-select-opcion {
        display: flex;
        width: 100%;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        border: 0;
        border-bottom: 1px solid #e2e8f0;
        background: #fff;
        padding: 5px 8px;
        text-align: left;
        transition: background 160ms ease;
        cursor: pointer;
    }

    .despacho-select-opcion:last-child {
        border-bottom: 0;
    }

    .despacho-select-opcion:hover,
    .despacho-select-opcion.is-selected {
        background: #f0fdfa;
    }

    .despacho-select-opcion-main {
        display: grid;
        flex: 1;
        min-width: 0;
    }

    .despacho-select-opcion-main strong {
        display: block;
        color: #0f172a;
        font-size: 12px;
        font-weight: 900;
        line-height: 1.2;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .despacho-select-opcion small {
        display: block;
        margin-top: 2px;
        color: #64748b;
        font-size: 11px;
        font-weight: 400;
        line-height: 1.25;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .despacho-select-marca {
        flex: 0 0 auto;
        color: #0d9488;
        font-size: 13px;
    }

    .despacho-select-vacio[hidden] {
        display: none !important;
    }

    .despacho-select-vacio {
        padding: 12px;
        color: #64748b;
        font-size: 12px;
        font-weight: 800;
        text-align: center;
    }

    .despacho-campo input:read-only,
    .despacho-campo textarea:read-only {
        background: #f8fafc;
        color: #475569;
        cursor: default;
    }

    .despacho-campo textarea {
        min-height: 58px;
        resize: vertical;
    }

    .despacho-campo-completo {
        grid-column: 1 / -1;
    }

    .despacho-tabla-ingredientes-contenedor {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #d6e2ee;
        border-radius: 8px;
        background: #fff;
    }

    .despacho-tabla-ingredientes {
        width: 100%;
        border-collapse: collapse;
        color: #102a43;
        font-size: 11px;
    }

    .despacho-tabla-ingredientes th,
    .despacho-tabla-ingredientes td {
        padding: 8px 10px;
        border-bottom: 1px solid #e8edf3;
        text-align: left;
        overflow-wrap: anywhere;
    }

    .despacho-tabla-ingredientes th {
        background: #f5f8fc;
        color: #64748b;
        font-size: 10px;
        font-weight: 800;
    }

    .despacho-tabla-ingredientes tbody tr:last-child td {
        border-bottom: 0;
    }

    .despacho-tabla-ingredientes th:last-child,
    .despacho-tabla-ingredientes td:last-child {
        width: 150px;
    }

    .despacho-ayuda-vacia {
        margin: 0;
        border: 1px solid #fde68a;
        border-radius: 8px;
        background: #fffbeb;
        color: #92400e;
        padding: 9px 11px;
        font-size: 11px;
    }

    .despacho-error {
        margin: 0;
        border: 1px solid #fecaca;
        border-radius: 8px;
        background: #fef2f2;
        color: #991b1b;
        padding: 9px 11px;
        font-size: 12px;
    }

    .despacho-linea-acciones {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 8px;
    }

    .despacho-lista {
        display: grid;
        gap: 10px;
    }

    .despacho-tabla-contenedor {
        max-width: 100%;
        overflow-x: auto;
        overscroll-behavior-x: contain;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #d6e2ee;
        border-radius: 9px;
        background: #fff;
    }

    .despacho-tabla {
        width: 100%;
        min-width: 1000px;
        border-collapse: separate;
        border-spacing: 0;
        color: #102a43;
        font-size: 11px;
    }

    .despacho-tabla th {
        padding: 9px;
        border-bottom: 1px solid #dce4ed;
        background: #f5f8fc;
        color: #64748b;
        font-size: 10px;
        font-weight: 800;
        text-align: left;
        white-space: nowrap;
    }

    .despacho-tabla td {
        padding: 9px;
        border-bottom: 1px solid #e8edf3;
        vertical-align: top;
        overflow-wrap: anywhere;
    }

    .despacho-tabla tbody tr:last-child td {
        border-bottom: 0;
    }

    .despacho-tabla tbody tr:nth-child(even) {
        background: #fbfcfe;
    }

    .despacho-tabla-vacia {
        padding: 16px !important;
        color: #64748b;
        text-align: center;
    }

    .despacho-celda-secundaria {
        display: block;
        margin-top: 3px;
        color: #64748b;
        font-size: 10px;
    }

    .despacho-celda-acciones {
        display: flex;
        gap: 6px;
        white-space: nowrap;
    }

    .despacho-celda-acciones button {
        min-height: 28px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #fff;
        color: #334155;
        padding: 4px 7px;
        font-size: 10px;
        font-weight: 700;
        cursor: pointer;
    }

    .despacho-celda-acciones button:last-child {
        border-color: #fecaca;
        color: #b91c1c;
    }

    .despacho-hidden-inputs {
        display: none;
    }

    /* La línea superior del resumen queda redundante cuando este requisito tiene tabla propia. */
    body:has([data-despacho-formulario]) .tramite-documentos-summary {
        border-top: 0;
    }

    .despacho-unidad-modal[hidden] {
        display: none !important;
    }

    .despacho-unidad-modal {
        position: fixed;
        z-index: 1220;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow-y: auto;
        padding: 14px;
        background: rgba(15, 23, 42, .48);
    }

    .despacho-unidad-dialog {
        width: min(500px, 100%);
        overflow: hidden;
        border: 1px solid #dce5ed;
        border-radius: 13px;
        background: #fff;
        box-shadow: 0 24px 70px rgba(15, 23, 42, .25);
        outline: none;
    }

    .despacho-unidad-header {
        display: flex;
        align-items: center;
        gap: 11px;
        border-bottom: 1px solid #e2e8f0;
        background: #f0fdfa;
        padding: 14px 16px;
    }

    .despacho-unidad-icon {
        display: inline-flex;
        width: 36px;
        height: 36px;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: #078b83;
        color: #fff;
    }

    .despacho-unidad-header > div {
        min-width: 0;
        flex: 1;
    }

    .despacho-unidad-header h2 {
        margin: 0;
        color: #102a43;
        font-size: 15px;
        font-weight: 800;
    }

    .despacho-unidad-header p {
        margin: 3px 0 0;
        color: #64748b;
        font-size: 11px;
        line-height: 1.4;
    }

    .despacho-unidad-contenido {
        display: grid;
        gap: 14px;
        padding: 16px;
    }

    .despacho-unidad-acciones {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 8px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 12px 16px;
    }

    @media (max-width: 760px) {
        .despacho-modal-overlay {
            align-items: flex-start;
            padding: 8px;
        }

        .despacho-modal-dialog {
            max-height: calc(100vh - 16px);
            max-height: calc(100dvh - 16px);
            border-radius: 11px;
        }

        .despacho-modal-header,
        .despacho-modal-content {
            padding-right: 13px;
            padding-left: 13px;
        }

        .despacho-grid-tres {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .despacho-unidad-modal {
            padding: 8px;
        }
    }

    @media (max-width: 520px) {
        .despacho-requisito-acciones {
            align-items: stretch;
            flex-direction: column;
        }

        .despacho-requisito-acciones button {
            width: 100%;
        }

        .despacho-grid-dos,
        .despacho-grid-tres {
            grid-template-columns: minmax(0, 1fr);
        }

        .despacho-campo-completo {
            grid-column: auto;
        }

        .despacho-linea-acciones {
            justify-content: stretch;
        }

        .despacho-linea-acciones button {
            flex: 1 1 100%;
        }

        .despacho-unidad-acciones button {
            flex: 1 1 100%;
        }
    }
</style>
