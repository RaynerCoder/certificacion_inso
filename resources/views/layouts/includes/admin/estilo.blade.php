{{-- Estilos locales: mejoran la lectura del menu sin cambiar el layout general. --}}
<style>
    .cert-topbar-brand {
        display: inline-flex;
        min-width: 0;
        align-items: center;
        gap: 10px;
        color: #0f172a;
        text-decoration: none;
    }

    .cert-topbar-brand-icon {
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        object-fit: contain;
    }

    .cert-topbar-brand-name {
        overflow: hidden;
        color: #0f172a;
        font-size: 1.35rem;
        font-weight: 800;
        letter-spacing: -.015em;
        line-height: 1.1;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .cert-topbar-brand:focus-visible {
        border-radius: 8px;
        outline: 3px solid rgba(8, 122, 55, .2);
        outline-offset: 3px;
    }

    .cert-topbar-actions {
        display: flex;
        flex: 0 0 auto;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }

    @media (max-width: 640px) {
        .cert-topbar-brand {
            gap: 7px;
        }

        .cert-topbar-brand-icon {
            width: 34px;
            height: 34px;
            flex-basis: 34px;
        }

        .cert-topbar-brand-name {
            max-width: 145px;
            font-size: 1rem;
        }

        .cert-topbar-brand-institution {
            display: none;
        }
    }

    .cert-topbar-profile-trigger {
        display: inline-flex;
        min-height: 48px;
        max-width: min(400px, 42vw);
        align-items: center;
        gap: 10px;
        border-radius: 10px;
        background: #ffffff;
        padding: 5px 8px;
        text-align: left;
        line-height: 1.2;
        transition: background 160ms ease, box-shadow 160ms ease;
    }

    .cert-topbar-profile-trigger:hover {
        background: #f8fafc;
    }

    .cert-topbar-profile-trigger:focus {
        outline: none;
        box-shadow: 0 0 0 3px #d1fae5;
    }

    .cert-topbar-avatar {
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        border-radius: 9999px;
        object-fit: cover;
        box-shadow: 0 0 0 1px #d1fae5;
    }

    .cert-topbar-avatar-initials {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #d1fae5;
        color: #047857;
        font-size: 12px;
        font-weight: 900;
    }

    .cert-topbar-profile-text {
        display: block;
        min-width: 0;
    }

    .cert-topbar-profile-name,
    .cert-topbar-profile-detail-line,
    .cert-topbar-profile-role {
        display: block;
        max-width: 305px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .cert-topbar-profile-name {
        color: #0f172a;
        font-size: 13px;
        font-weight: 900;
    }

    .cert-topbar-profile-detail-line,
    .cert-topbar-profile-role {
        margin-top: 2px;
        font-size: 12px;
        font-weight: 700;
    }

    .cert-topbar-profile-detail-label {
        margin-right: 3px;
        color: #1d4ed8;
        font-weight: 800;
    }

    .cert-topbar-profile-detail {
        color: #475569;
    }

    .cert-topbar-profile-detail.is-representation {
        color: #1d4ed8;
        font-weight: 800;
    }

    .cert-topbar-profile-role {
        color: #047857;
    }

    .cert-topbar-profile-chevron {
        flex: 0 0 auto;
        color: #94a3b8;
        font-size: 11px;
    }

    .cert-topbar-profile-menu {
        width: 24rem !important;
        max-width: calc(100vw - 1rem);
    }

    .cert-topbar-companies {
        border-bottom: 1px solid #e2e8f0;
        padding: 12px 16px 8px;
    }

    .cert-topbar-companies-title {
        display: block;
        color: #64748b;
        font-size: 11px;
        font-weight: 900;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .cert-topbar-companies-list {
        display: block;
        width: 100%;
        max-height: 14rem;
        overflow-x: hidden;
        overflow-y: auto;
        margin-top: 7px;
    }

    .cert-topbar-company-item {
        display: flex;
        width: 100%;
        min-width: 0;
        align-items: center;
        gap: 10px;
        border-top: 1px solid #f1f5f9;
        padding: 9px 0;
    }

    .cert-topbar-company-item:first-child {
        border-top: 0;
    }

    .cert-topbar-company-icon {
        display: inline-flex;
        width: 32px;
        height: 32px;
        flex: 0 0 32px;
        align-items: center;
        justify-content: center;
        border: 1px solid #dbeafe;
        border-radius: 8px;
        background: #eff6ff;
        color: #2563eb;
    }

    .cert-topbar-company-text {
        display: block;
        flex: 1 1 auto;
        min-width: 0;
    }

    .cert-topbar-company-text strong,
    .cert-topbar-company-text small {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .cert-topbar-company-text strong {
        color: #1e293b;
        font-size: 12px;
        font-weight: 900;
    }

    .cert-topbar-company-text small {
        margin-top: 2px;
        color: #2563eb;
        font-size: 11px;
        font-weight: 800;
    }

    .cert-notification-panel {
        width: min(26rem, calc(100vw - 1rem));
    }

    .cert-notification-heading {
        min-width: 0;
    }

    .cert-notification-actions {
        white-space: nowrap;
    }

    .cert-notification-list {
        max-height: min(28rem, calc(100vh - 9rem));
    }

    .tramite-notification-item,
    .tramite-notification-item p,
    .tramite-notification-item strong {
        overflow-wrap: anywhere;
    }

    /* El borde azul permite reconocer de inmediato las solicitudes de tramitadores. */
    .tramite-notification-item.notificacion-tramitador {
        border-left: 4px solid #3b82f6;
    }

    /* Identifica los pagos ya confirmados por OpenBCB en la campana. */
    .tramite-notification-item.notificacion-pago-openbcb {
        border-left: 4px solid #a78bfa !important;
    }

    .tramite-notification-item.notificacion-pago-openbcb.notificacion-nueva {
        background-color: #f5f3ff !important;
    }

    .tramite-notification-item.notificacion-pago-openbcb.notificacion-pendiente,
    .tramite-notification-item.notificacion-pago-openbcb.notificacion-atendida {
        background-color: #ffffff !important;
    }

    /* Mantiene visible la accion del aviso de pago en la carga inicial y por AJAX. */
    .tramite-notification-item.notificacion-pago-openbcb .tramite-notification-open {
        border: 1px solid #7c6bb0;
        background-color: #7c6bb0;
        color: #ffffff;
        cursor: pointer;
    }

    .tramite-notification-item.notificacion-pago-openbcb .tramite-notification-open:hover {
        border-color: #67598f;
        background-color: #67598f;
        color: #ffffff;
    }

    /* El estado se reconoce sin depender solo del texto del boton. */
    .tramite-notification-item.notificacion-nueva {
        background-color: rgba(236, 253, 245, .72);
    }

    .tramite-notification-item.notificacion-nueva:not(.notificacion-tramitador) {
        border-left: 4px solid #22c55e;
    }

    .tramite-notification-item.notificacion-pendiente {
        background-color: #ffffff;
    }

    .tramite-notification-item.notificacion-pendiente:not(.notificacion-tramitador) {
        border-left: 4px solid #f59e0b;
    }

    .tramite-notification-item.notificacion-atendida {
        background-color: #f8fafc;
    }

    .tramite-notification-item.notificacion-atendida:not(.notificacion-tramitador) {
        border-left: 4px solid #94a3b8;
    }

    .notificacion-boton-atendida {
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #475569;
    }

    .notificacion-boton-atendida:hover {
        border-color: #94a3b8;
        background-color: #f1f5f9;
        color: #0f172a;
    }

    @media (max-width: 1024px) {
        .cert-topbar-profile-trigger {
            max-width: 42vw;
        }

        .cert-topbar-profile-name,
        .cert-topbar-profile-detail-line,
        .cert-topbar-profile-role {
            max-width: 32vw;
        }
    }

    @media (max-width: 640px) {
        .cert-notification-panel {
            position: fixed !important;
            top: 4.25rem !important;
            right: .5rem !important;
            left: .5rem !important;
            width: auto !important;
            max-width: none !important;
            margin-top: 0 !important;
        }

        .cert-notification-header {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
        }

        .cert-notification-list {
            max-height: calc(100vh - 12rem);
        }

        .cert-topbar-profile-trigger {
            max-width: 54vw;
            gap: 7px;
            padding-inline: 6px;
        }

        .cert-topbar-avatar {
            width: 30px;
            height: 30px;
            flex-basis: 30px;
        }

        .cert-topbar-profile-name,
        .cert-topbar-profile-detail-line,
        .cert-topbar-profile-role {
            max-width: 34vw;
        }

        .cert-topbar-profile-name {
            font-size: 12px;
        }

        .cert-topbar-profile-detail-line,
        .cert-topbar-profile-role {
            font-size: 10px;
        }
    }

    .cert-sidebar {
        background: #1f2937;
        border-right: 1px solid #374151;
    }

    .cert-sidebar-scroll {
        display: flex;
        flex-direction: column;
        height: 100%;
        overflow-y: auto;
        padding: 12px;
        background: #1f2937;
    }

    .cert-sidebar-menu {
        flex: 1 1 auto;
        padding-top: 2px;
    }

    .cert-sidebar-theme-panel {
        margin-top: 12px;
        border: 1px solid #374151;
        border-radius: 8px;
        background: #111827;
        padding: 8px;
    }

    .cert-sidebar-theme-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        color: #e2e8f0;
        font-size: 11px;
        font-weight: 900;
    }

    .cert-sidebar-theme-title span {
        color: #94a3b8;
        font-size: 11px;
        font-weight: 600;
    }

    .cert-sidebar-theme-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
        margin-top: 7px;
    }

    .cert-theme-option {
        display: flex;
        min-height: 30px;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border: 1px solid #4b5563;
        border-radius: 7px;
        background: transparent;
        color: #cbd5e1;
        font-size: 11px;
        font-weight: 800;
        transition: all 160ms ease;
    }

    .cert-theme-option:hover {
        border-color: #10b981;
        color: #ffffff;
    }

    .cert-theme-option.is-selected {
        border-color: #34d399;
        background: #065f46;
        color: #ffffff;
    }

    .cert-sidebar-section {
        margin-bottom: 6px;
    }

    .cert-menu-link,
    .cert-menu-button {
        position: relative;
        display: flex;
        width: 100%;
        align-items: center;
        gap: 10px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #cbd5e1;
        padding: 8px 10px;
        text-align: left;
        transition: background 160ms ease, color 160ms ease;
    }

    .cert-menu-link:hover,
    .cert-menu-button:hover {
        background: #374151;
        color: #ffffff;
    }

    .cert-menu-link.is-active,
    .cert-menu-button.is-active {
        background: #065f46;
        color: #ffffff;
        box-shadow: inset 3px 0 0 #34d399;
    }

    .cert-menu-link.is-disabled,
    .cert-submenu-link.is-disabled {
        cursor: not-allowed;
        opacity: 0.55;
    }

    .cert-menu-icon {
        display: inline-flex;
        width: 30px;
        height: 30px;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: rgba(209, 250, 229, 0.10);
        color: #d1fae5;
        font-size: 14px;
    }

    .cert-menu-link.is-active .cert-menu-icon,
    .cert-menu-button.is-active .cert-menu-icon {
        background: rgba(52, 211, 153, 0.18);
        color: #a7f3d0;
    }

    .cert-menu-text {
        min-width: 0;
        flex: 1;
    }

    .cert-menu-title {
        display: block;
        font-size: 14px;
        font-weight: 800;
        line-height: 1.1;
    }

    .cert-menu-description {
        display: block;
        margin-top: 2px;
        color: #94a3b8;
        font-size: 11px;
        font-weight: 500;
        line-height: 1.2;
    }

    .cert-menu-chevron {
        color: #94a3b8;
        font-size: 11px;
    }

    .cert-submenu {
        margin: 5px 0 7px 16px;
        border-left: 1px solid #4b5563;
        padding-left: 10px;
    }

    .cert-submenu-link {
        display: flex;
        align-items: center;
        gap: 9px;
        border-radius: 7px;
        color: #cbd5e1;
        padding: 7px 9px;
        font-size: 13px;
        font-weight: 700;
        transition: background 160ms ease, color 160ms ease;
    }

    .cert-submenu-link:hover {
        background: #374151;
        color: #ffffff;
    }

    .cert-submenu-link.is-active {
        background: #d1fae5;
        color: #065f46;
    }

    .cert-submenu-toggle {
        width: 100%;
        border: 0;
        background: transparent;
        cursor: pointer;
        text-align: left;
    }

    .cert-submenu-chevron {
        margin-left: auto;
        color: #94a3b8;
        font-size: 10px;
    }

    .cert-submenu-nested {
        margin-left: 10px;
    }

    .cert-submenu-icon {
        display: inline-flex;
        width: 20px;
        justify-content: center;
        color: currentColor;
        font-size: 12px;
    }

    .cert-module-pill {
        border-radius: 999px;
        background: rgba(148, 163, 184, 0.14);
        color: #94a3b8;
        padding: 2px 7px;
        font-size: 10px;
        font-weight: 800;
    }

    .cert-sidebar[data-sidebar-theme="light"] {
        background: #ffffff;
        border-right-color: #e5e7eb;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-sidebar-scroll {
        background: #ffffff;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-sidebar-theme-panel {
        border-color: #e2e8f0;
        background: #f8fafc;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-sidebar-theme-title {
        color: #0f172a;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-theme-option {
        border-color: #e2e8f0;
        background: #ffffff;
        color: #475569;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-theme-option:hover {
        border-color: #059669;
        color: #047857;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-theme-option.is-selected {
        border-color: #059669;
        background: #d1fae5;
        color: #047857;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-link,
    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-button {
        color: #334155;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-link:hover,
    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-button:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-link.is-active,
    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-button.is-active {
        background: #d1fae5;
        color: #047857;
        box-shadow: inset 3px 0 0 #059669;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-icon {
        background: #f1f5f9;
        color: #64748b;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-link.is-active .cert-menu-icon,
    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-button.is-active .cert-menu-icon {
        background: #a7f3d0;
        color: #065f46;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-description,
    .cert-sidebar[data-sidebar-theme="light"] .cert-menu-chevron {
        color: #64748b;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-submenu {
        border-left-color: #cbd5e1;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-submenu-link {
        color: #475569;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-submenu-link:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-submenu-link.is-active {
        background: #059669;
        color: #ffffff;
    }

    .cert-sidebar[data-sidebar-theme="light"] .cert-module-pill {
        background: #e2e8f0;
        color: #475569;
    }

</style>
