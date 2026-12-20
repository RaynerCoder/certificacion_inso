<style>
    .openbcb-card {
        overflow: hidden;
        border: 1px solid #d7e0ea;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 2px 7px rgb(15 23 42 / 5%);
    }

    .openbcb-modal[hidden] {
        display: none !important;
    }

    .openbcb-modal:not([hidden]) {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgb(15 23 42 / 50%);
    }

    .openbcb-modal-dialog {
        display: flex;
        width: min(1280px, 96vw);
        max-height: 90vh;
        flex-direction: column;
    }

    .openbcb-account-dialog {
        width: min(760px, 96vw);
    }

    .openbcb-modal-dialog > .openbcb-update-content {
        min-height: 0;
        overflow-y: auto;
        padding: 16px 18px;
    }

    .openbcb-modal-dialog .openbcb-table-wrap {
        max-width: 100%;
        overflow-x: auto;
        overscroll-behavior-x: contain;
    }

    .openbcb-card-title {
        padding: 9px 14px;
        border-bottom: 1px solid #e2e8f0;
        background: #fff;
        color: #172033;
        font-size: 16px;
        font-weight: 800;
    }

    #modalEdicionActualizacion .openbcb-card-title,
    #modalEditarCuenta .openbcb-card-title,
    #modalCrearCuenta .openbcb-card-title {
        font-size: 18px !important;
        line-height: 1.35;
    }

    .openbcb-entity-heading {
        border-bottom: 1px solid #e2e8f0;
        padding: 8px 14px;
    }

    .openbcb-entity-heading .openbcb-card-title {
        border: 0;
        padding: 0;
    }

    .openbcb-entity-heading p {
        margin-top: 3px;
        color: #64748b;
        font-size: 12px;
    }

    .openbcb-card-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px 12px;
    }

    .openbcb-card-heading .openbcb-card-title {
        border: 0;
        padding: 0;
    }

    .openbcb-heading-description {
        margin-top: 3px;
        color: #64748b;
        font-size: 12px;
    }

    .openbcb-close {
        flex: 0 0 auto;
        padding: 3px 6px;
        color: #64748b;
    }

    .openbcb-update-content {
        display: grid;
        gap: 12px;
        padding: 12px;
    }

    .openbcb-update-warning {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        border: 1px solid #f3d18a;
        border-radius: 8px;
        background: #fff8e7;
        padding: 9px 11px;
        color: #76520d;
        font-size: 12px;
        line-height: 1.5;
    }

    .openbcb-update-warning i {
        margin-top: 2px;
    }

    .openbcb-update-section {
        display: grid;
        gap: 9px;
        padding-top: 12px;
        border-top: 1px solid #e2e8f0;
    }

    .openbcb-update-section .openbcb-section-title {
        margin: 0;
        color: #172033;
        font-size: 14px;
    }

    .openbcb-form-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px 14px;
    }

    .openbcb-notification-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .openbcb-notification-url {
        grid-column: 1 / -1;
    }

    #formularioActualizacionEntidad[hidden],
    #confirmacionActualizacionEntidad[hidden],
    #procesoActualizacionEntidad[hidden],
    #estadoConfirmacionActualizacion[hidden],
    #resultadoOpenBcbActualizacion[hidden],
    #cerrarResultadoActualizacion[hidden],
    .openbcb-confirmation-footer button[hidden] {
        display: none !important;
    }

    #confirmacionActualizacionEntidad:not([hidden]) {
        width: 100%;
        align-self: stretch;
    }

    #panelActualizarEntidad.openbcb-confirmation-size {
        width: min(680px, 96vw);
    }

    #panelActualizarEntidad.openbcb-response-size {
        width: min(900px, 96vw);
    }

    .openbcb-update-info,
    .openbcb-update-result,
    .openbcb-update-progress {
        border: 1px solid #dbe4ee;
        border-radius: 8px;
        background: #f8fafc;
        padding: 11px 13px;
        color: #334155;
        font-size: 13px;
        line-height: 1.5;
    }

    .openbcb-update-info {
        display: grid;
        gap: 5px;
        border-color: #cce9e3;
        background: #f0fdfa;
        color: #245b54;
    }

    .openbcb-update-info p {
        margin: 0;
    }

    .openbcb-update-info .openbcb-confirmation-question {
        color: #173f3a;
        font-weight: 700;
    }

    .openbcb-update-progress {
        display: flex;
        align-items: center;
        gap: 10px;
        border-color: #99f6e4;
        background: #f0fdfa;
        color: #115e59;
    }

    .openbcb-update-result.is-success {
        border-color: #86efac;
        background: #f0fdf4;
        color: #166534;
    }

    .openbcb-update-result.is-error {
        border-color: #fca5a5;
        background: #fef2f2;
        color: #991b1b;
    }

    .openbcb-credentials-result {
        display: grid;
        gap: 10px;
        border-top: 1px solid #e2e8f0;
        padding-top: 12px;
    }

    .openbcb-credentials-result h3 {
        margin: 0;
        color: #172033;
        font-size: 14px;
    }

    .openbcb-credentials-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 14px;
    }

    .openbcb-credentials-note,
    .openbcb-credentials-message {
        margin: 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .openbcb-response-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
    }

    .openbcb-response-json {
        max-height: min(42vh, 420px);
        overflow: auto;
        margin: 0;
        border: 1px solid #dbe4ee;
        border-radius: 8px;
        background: #f8fafc;
        padding: 12px;
        color: #172033;
        font-family: Consolas, 'Courier New', monospace;
        font-size: 12px;
        line-height: 1.5;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        user-select: text;
    }

    .openbcb-confirmation-footer {
        justify-content: flex-end;
        flex-wrap: wrap;
        border-top: 1px solid #e2e8f0;
        padding-top: 12px;
    }

    #confirmacionActualizacionEntidad .openbcb-confirmation-footer {
        align-items: center;
        justify-content: flex-end;
        flex-direction: row;
    }

    .openbcb-password-field {
        position: relative;
        width: 100%;
    }

    .openbcb-password-field input {
        padding-right: 38px;
    }

    .openbcb-password-toggle {
        position: absolute;
        top: 50%;
        right: 5px;
        transform: translateY(-50%);
    }

    .openbcb-field {
        display: grid;
        min-width: 0;
        gap: 4px;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
    }

    .openbcb-field input,
    .openbcb-edit-table input {
        width: 100%;
        min-width: 0;
        height: 34px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #fff;
        padding: 6px 9px;
        color: #172033;
        font-size: 13px;
        font-weight: 400;
    }

    .openbcb-field select,
    .openbcb-field textarea {
        width: 100%;
        min-width: 0;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #fff;
        padding: 7px 9px;
        color: #172033;
        font-size: 13px;
        font-weight: 400;
    }

    .openbcb-field select {
        height: 34px;
    }

    .openbcb-field textarea {
        resize: vertical;
    }

    .openbcb-account-form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .openbcb-account-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        border-top: 1px solid #e2e8f0;
        padding-top: 12px;
    }

    .openbcb-account-feedback {
        min-height: 18px;
        color: #475569;
        font-size: 12px;
    }

    .openbcb-account-feedback:empty {
        display: none;
    }

    .openbcb-account-note {
        border-left: 3px solid #0f766e;
        border-radius: 4px;
        background: #f0fdfa;
        padding: 9px 11px;
        color: #115e59;
        font-size: 12px;
        line-height: 1.45;
    }

    .openbcb-field input:focus,
    .openbcb-edit-table input:focus,
    .openbcb-field select:focus,
    .openbcb-field textarea:focus {
        border-color: #0f766e;
        outline: 2px solid rgb(15 118 110 / 14%);
    }

    .openbcb-field input[readonly] {
        background: #f8fafc;
        color: #64748b;
    }

    .openbcb-field small {
        color: #64748b;
        font-size: 11px;
        font-weight: 400;
    }

    .openbcb-account-heading,
    .openbcb-update-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .openbcb-secondary-button,
    .openbcb-disabled-button {
        display: inline-flex;
        min-height: 34px;
        align-items: center;
        justify-content: center;
        gap: 6px;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 12px;
        font-weight: 600;
    }

    .openbcb-secondary-button {
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #334155;
    }

    .openbcb-disabled-button {
        background: #cbd5e1;
        color: #64748b;
        cursor: not-allowed;
    }

    .openbcb-update-footer {
        position: sticky;
        bottom: -16px;
        z-index: 2;
        border-top: 1px solid #e2e8f0;
        padding: 12px 0 2px;
        background: #fff;
        color: #64748b;
        font-size: 12px;
    }

    .openbcb-update-footer span {
        flex: 1 1 auto;
    }

    .openbcb-edit-table {
        min-width: 850px;
        table-layout: fixed;
    }

    .openbcb-edit-table th:nth-child(1),
    .openbcb-edit-table td:nth-child(1) {
        width: 12%;
    }

    .openbcb-edit-table th:nth-child(2),
    .openbcb-edit-table td:nth-child(2) {
        width: 15%;
    }

    .openbcb-edit-table th:nth-child(3),
    .openbcb-edit-table td:nth-child(3) {
        width: 16%;
    }

    .openbcb-edit-table th:nth-child(4),
    .openbcb-edit-table td:nth-child(4) {
        width: 15%;
    }

    .openbcb-edit-table th:nth-child(5),
    .openbcb-edit-table td:nth-child(5) {
        width: 22%;
    }

    .openbcb-edit-table th:nth-child(6),
    .openbcb-edit-table td:nth-child(6) {
        width: 10%;
    }

    .openbcb-edit-table th:nth-child(7),
    .openbcb-edit-table td:nth-child(7) {
        width: 10%;
    }

    .openbcb-edit-table td {
        padding: 5px 7px;
    }

    .openbcb-edit-table input {
        height: 30px;
        padding: 4px 7px;
    }

    .openbcb-edit-table input:disabled {
        background: #f8fafc;
        color: #475569;
        cursor: default;
        opacity: 1;
    }

    .openbcb-edit-table tbody tr.openbcb-account-editing {
        background: #f0fdfa;
    }

    .openbcb-edit-account {
        padding: 5px 6px;
        color: #0f766e;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .openbcb-edit-account:hover:not(:disabled) {
        color: #115e59;
        text-decoration: underline;
    }

    .openbcb-edit-account:disabled,
    #agregarCuentaActualizacion:disabled {
        color: #94a3b8;
        cursor: not-allowed;
        opacity: .65;
    }

    .openbcb-account-editing .openbcb-edit-account {
        color: #b91c1c;
    }

    .openbcb-remove-account {
        padding: 5px 7px;
        color: #b91c1c;
    }

    .openbcb-modal-dialog .openbcb-existing-account {
        color: #64748b;
        font-size: 11px;
        white-space: nowrap;
    }

    #abrirActualizarEntidad[hidden] {
        display: none !important;
    }

    .openbcb-label {
        margin-bottom: 2px;
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .openbcb-value {
        color: #172033;
        font-size: 14px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .openbcb-status-chip {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 3px 9px;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.4;
    }

    .openbcb-status-neutral {
        background: #f1f5f9;
        color: #475569;
    }

    .openbcb-status-loading {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .openbcb-status-success {
        background: #dcfce7;
        color: #166534;
    }

    .openbcb-status-error {
        background: #fee2e2;
        color: #b91c1c;
    }

    .openbcb-result-grid {
        display: grid;
        grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.4fr) minmax(0, 0.7fr);
        align-items: center;
        gap: 0;
        border-bottom: 1px solid #e2e8f0;
        padding: 6px 12px;
    }

    .openbcb-entity-details {
        padding: 0 12px;
    }

    .openbcb-result-item {
        min-width: 0;
        padding: 5px 10px;
    }

    .openbcb-result-message,
    .openbcb-result-id {
        padding-left: 14px;
        border-left: 1px solid #e2e8f0;
    }

    .openbcb-data-section {
        padding: 7px 0;
    }

    .openbcb-data-section-divided {
        padding-bottom: 7px;
        border-bottom: 1px solid #e2e8f0;
    }

    .openbcb-section-title {
        margin-bottom: 2px;
        color: #172033;
        font-size: 13px;
        font-weight: 700;
    }

    .openbcb-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        column-gap: 18px;
        row-gap: 0;
    }

    .openbcb-detail-grid-single {
        grid-template-columns: minmax(0, 1fr);
    }

    .openbcb-detail-grid-contacto {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .openbcb-detail-grid-notificaciones {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .openbcb-detail-item {
        min-width: 0;
        padding: 4px 0;
    }

    .openbcb-sensitive {
        display: flex;
        width: 100%;
        min-width: 0;
        align-items: center;
        gap: 14px;
    }

    .openbcb-sensitive span {
        flex: 1 1 auto;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .openbcb-table-box {
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 1px 3px rgb(15 23 42 / 8%);
    }

    .openbcb-toolbar,
    .openbcb-footer {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 16px;
    }

    .openbcb-toolbar-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-left: auto;
    }

    .openbcb-toolbar input,
    .openbcb-toolbar select,
    .openbcb-toolbar summary,
    .openbcb-pager button {
        min-height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #fff;
        padding: 7px 10px;
        color: #334155;
        font-size: 12px;
    }

    .openbcb-toolbar input {
        width: 154px;
        min-width: 154px;
    }

    .openbcb-toolbar select {
        min-width: 64px;
    }

    .openbcb-columns {
        position: relative;
    }

    .openbcb-columns summary {
        cursor: pointer;
        list-style: none;
    }

    .openbcb-columns-menu {
        position: absolute;
        z-index: 10;
        top: 40px;
        right: 0;
        display: grid;
        min-width: 190px;
        gap: 8px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        padding: 12px;
        box-shadow: 0 8px 20px rgb(15 23 42 / 12%);
        font-size: 12px;
    }

    .openbcb-table-wrap {
        overflow-x: auto;
        width: calc(100% - 32px);
        max-width: calc(100% - 32px);
        min-width: 0;
        margin: 0 16px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
    }

    .openbcb-table {
        width: 100%;
        min-width: 0;
        table-layout: auto;
        border-collapse: separate;
        border-spacing: 0;
    }

    .openbcb-table th {
        padding: 9px 10px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #64748b;
        text-align: left;
        font-size: 10px;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .openbcb-table td {
        padding: 9px 10px;
        border-bottom: 1px solid #e2e8f0;
        color: #0f172a;
        font-size: 12px;
        vertical-align: middle;
        overflow-wrap: anywhere;
    }

    .openbcb-table td[data-col="acciones"] {
        text-align: center;
        white-space: nowrap;
    }

    .openbcb-row-action-button {
        display: inline-flex;
        min-height: 28px;
        align-items: center;
        justify-content: center;
        border: 1px solid #0f766e;
        border-radius: 5px;
        background: #0f766e;
        padding: 4px 10px;
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
    }

    .openbcb-row-action-button:hover:not(:disabled) {
        border-color: #0b625b;
        background: #0b625b;
    }

    .openbcb-row-action-button:disabled {
        border-color: #cbd5e1;
        background: #e2e8f0;
        color: #64748b;
        cursor: not-allowed;
    }

    @media (max-width: 1199px) {
        .openbcb-table-wrap {
            overflow: visible;
        }

        .openbcb-table,
        .openbcb-table tbody {
            display: block;
            width: 100%;
        }

        .openbcb-table thead {
            display: none;
        }

        .openbcb-table tbody {
            display: grid;
            gap: 10px;
            padding: 4px;
        }

        .openbcb-table tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            background: #fff;
        }

        .openbcb-table tbody tr:nth-child(even) {
            background: #fff;
        }

        .openbcb-table td {
            display: block;
            min-width: 0;
            border: 0;
            padding: 8px 12px;
            white-space: normal;
        }

        .openbcb-table td::before {
            display: block;
            margin-bottom: 4px;
            color: #64748b;
            content: attr(data-label);
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .openbcb-table td[data-col="nombreTitular"],
        .openbcb-table td[data-col="acciones"],
        .openbcb-table td[colspan] {
            grid-column: 1 / -1;
        }

        .openbcb-table td[colspan]::before {
            display: none;
        }

        .openbcb-modal-dialog .openbcb-table-wrap {
            overflow-x: auto;
        }

        .openbcb-modal-dialog .openbcb-edit-table {
            display: table;
            width: 100%;
            min-width: 900px;
        }

        .openbcb-modal-dialog .openbcb-edit-table thead {
            display: table-header-group;
        }

        .openbcb-modal-dialog .openbcb-edit-table tbody {
            display: table-row-group;
            padding: 0;
        }

        .openbcb-modal-dialog .openbcb-edit-table tbody tr {
            display: table-row;
            overflow: visible;
            border: 0;
            border-radius: 0;
        }

        .openbcb-modal-dialog .openbcb-edit-table td {
            display: table-cell;
            padding: 5px 7px;
        }

        .openbcb-modal-dialog .openbcb-edit-table td::before {
            display: none;
        }
    }

    .openbcb-table tbody tr:nth-child(even) {
        background: #f8fafc;
    }

    .openbcb-eye {
        display: inline-flex;
        width: 28px;
        height: 28px;
        flex: 0 0 28px;
        align-items: center;
        justify-content: center;
        border: 0;
        border-radius: 50%;
        background: transparent;
        padding: 0;
        color: #0f766e;
        cursor: pointer;
    }

    .openbcb-table .openbcb-eye {
        margin-left: 12px;
    }

    .openbcb-eye:hover {
        background: transparent;
        color: #075e5b;
    }

    .openbcb-eye:focus-visible {
        outline: 2px solid #0f766e;
        outline-offset: 2px;
    }

    .openbcb-eye[hidden] {
        display: none !important;
    }

    .openbcb-status {
        display: inline-flex;
        border: 1px solid #86efac;
        border-radius: 999px;
        background: #ecfdf5;
        padding: 3px 9px;
        color: #047857;
        font-size: 10px;
    }

    .openbcb-footer {
        color: #64748b;
        font-size: 12px;
    }

    .openbcb-pager {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    @media (max-width: 1024px) {
        .openbcb-modal-dialog .openbcb-form-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 900px) {
        .openbcb-detail-grid-contacto {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .openbcb-modal:not([hidden]) {
            align-items: flex-start;
            padding: 8px;
        }

        .openbcb-modal-dialog {
            width: 100%;
            max-height: calc(100vh - 16px);
            max-height: calc(100dvh - 16px);
        }

        .openbcb-modal-dialog > .openbcb-update-content {
            padding: 12px;
        }

        .openbcb-result-grid,
        .openbcb-detail-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .openbcb-entity-details {
            padding: 0 10px;
        }

        .openbcb-result-item {
            padding: 8px 0;
        }

        .openbcb-result-message,
        .openbcb-result-id {
            padding: 8px 0 0;
            border-top: 1px solid #e2e8f0;
            border-left: 0;
        }

        .openbcb-detail-grid {
            column-gap: 0;
        }

        .openbcb-toolbar {
            align-items: stretch;
        }

        .openbcb-toolbar input {
            width: 100%;
            min-width: 0;
        }

        .openbcb-toolbar-actions {
            justify-content: flex-end;
            width: 100%;
        }

        .openbcb-footer {
            align-items: flex-start;
        }

        .openbcb-form-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .openbcb-credentials-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .openbcb-account-modal-footer {
            flex-wrap: wrap;
        }

        .openbcb-account-heading,
        .openbcb-update-footer {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    .openbcb-table [hidden] {
        display: none !important;
    }

    .openbcb-entity-page {
        font-size: 13px;
    }

    .openbcb-entity-page :is(h1, h2, h3, p, span, label, small, button, th, td, input, textarea, select, summary, option, a) {
        font-size: 13px;
    }

    .openbcb-entity-page .openbcb-table td::before {
        font-size: 13px;
    }

    .openbcb-entity-page #tablaCuentas th {
        padding: 7px 8px;
    }

    .openbcb-entity-page #tablaCuentas td {
        padding: 5px 8px;
    }

    .openbcb-entity-page #tablaCuentas .openbcb-status {
        padding: 2px 7px;
        font-size: 10px;
        line-height: 1.2;
    }

    .openbcb-entity-page #tablaCuentas .openbcb-row-action-button {
        font-size: 11px;
    }

    .openbcb-modal-dialog :is(h1, h2, h3, p, span, label, small, button, th, td, input, textarea, select, summary, option, a) {
        font-size: 12px;
    }

    .openbcb-modal-dialog .openbcb-edit-table th {
        padding: 6px 7px;
    }

    .openbcb-modal-dialog .openbcb-edit-table td {
        padding: 3px 6px;
    }

    .openbcb-modal-dialog .openbcb-edit-table input {
        height: 28px;
        padding: 3px 6px;
    }

    .openbcb-modal-dialog .openbcb-edit-table .openbcb-status {
        padding: 2px 6px;
        font-size: 10px;
        line-height: 1.15;
    }

    .openbcb-modal-dialog .openbcb-field input:focus,
    .openbcb-modal-dialog .openbcb-field select:focus,
    .openbcb-modal-dialog .openbcb-field textarea:focus,
    .openbcb-modal-dialog .openbcb-edit-table input:focus {
        border-color: #34a98b !important;
        outline: 0 !important;
        box-shadow: 0 0 0 3px rgb(52 168 139 / 17%) !important;
    }

    .openbcb-primary-button {
        display: inline-flex;
        min-height: 34px;
        align-items: center;
        justify-content: center;
        border: 1px solid #0f766e;
        border-radius: 6px;
        background: #0f766e;
        padding: 6px 12px;
        color: #fff;
        font-weight: 600;
        cursor: pointer;
    }

    .openbcb-primary-button:hover {
        border-color: #0b625b;
        background: #0b625b;
    }

    .openbcb-modal-dialog #guardarActualizacionEntidad {
        margin-left: auto;
        align-self: flex-end;
    }

    @media (max-width: 1199px) {
        .openbcb-entity-page #tablaCuentas td {
            padding: 6px 8px;
        }
    }

    @media (max-width: 640px) {
        .openbcb-modal-dialog .openbcb-update-footer {
            align-items: flex-end;
        }

        .openbcb-modal-dialog .openbcb-update-footer span {
            width: 100%;
        }

        #panelActualizarEntidad.openbcb-confirmation-size {
            width: 100%;
            max-height: calc(100vh - 16px);
            max-height: calc(100dvh - 16px);
        }

        #panelActualizarEntidad.openbcb-response-size {
            width: 100%;
            max-height: calc(100vh - 16px);
            max-height: calc(100dvh - 16px);
        }

        #confirmacionActualizacionEntidad .openbcb-confirmation-footer {
            align-items: stretch;
            flex-direction: column-reverse;
        }

        #confirmacionActualizacionEntidad .openbcb-confirmation-footer button {
            width: 100%;
        }
    }
</style>
