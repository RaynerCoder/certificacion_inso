<style>
    .lote-modal-overlay {
        position: fixed !important;
        inset: 0 !important;
        z-index: 1200 !important;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 12px;
        background: rgba(15, 23, 42, .52);
    }

    .lote-modal-overlay[hidden],
    .lote-modal-overlay.hidden {
        display: none !important;
    }

    .lote-modal-dialog {
        width: min(680px, 100%);
        max-height: calc(100vh - 24px);
        max-height: calc(100dvh - 24px);
        overflow-y: auto;
        overscroll-behavior: contain;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 24px 70px rgba(15, 23, 42, .24);
    }

    .lote-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 17px 20px;
        border-bottom: 1px solid #e7edf3;
        background: #fff;
    }

    .lote-modal-content { padding: 18px 20px; }

    .lote-modal-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        padding: 15px 20px;
        border-top: 1px solid #e7edf3;
        background: #fff;
    }

    @media (max-width: 640px), (max-height: 620px) {
        .lote-modal-overlay { align-items: flex-start; padding: 8px; }
        .lote-modal-dialog {
            width: 100%;
            max-height: calc(100vh - 16px);
            max-height: calc(100dvh - 16px);
            margin: 0;
            border-radius: 12px;
        }
        .lote-modal-header { padding: 13px 15px; }
        .lote-modal-content { padding: 14px 15px; }
        .lote-modal-footer { flex-wrap: wrap; padding: 12px 15px; }
    }
</style>
