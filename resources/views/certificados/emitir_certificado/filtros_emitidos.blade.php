<style>
    /* Mantiene los cinco filtros y sus acciones en una sola línea en escritorio. */
    .certificados-emitidos-filtros-grid {
        display: grid;
        grid-template-columns: minmax(130px, 1.05fr) minmax(160px, 1.3fr) minmax(125px, .95fr) minmax(132px, 1fr) minmax(132px, 1fr) auto;
        align-items: end;
        gap: 10px;
    }

    .certificados-emitidos-filtros-grid label { min-width: 0; }
    .certificados-emitidos-filtros-grid label > span:first-child {
        display: block;
        margin-bottom: 4px;
        color: #475569;
        font-size: 12px;
        font-weight: 650;
        line-height: 1.2;
    }
    .certificados-emitidos-filtro-control {
        display: block;
        width: 100%;
        min-width: 0;
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #fff;
        padding: 0 9px;
        color: #334155;
        font-size: 13px;
        line-height: 1.2;
    }
    .certificados-emitidos-filtro-control:focus {
        border-color: #0d9488;
        outline: 0;
        box-shadow: 0 0 0 2px rgb(13 148 136 / 14%);
    }
    .certificados-emitidos-filtros-acciones {
        display: flex;
        gap: 7px;
        white-space: nowrap;
    }
    .certificados-emitidos-filtros-acciones button {
        display: inline-flex;
        height: 36px;
        align-items: center;
        justify-content: center;
        gap: 6px;
        border-radius: 6px;
        padding: 0 11px;
        font-size: 12px;
        font-weight: 700;
    }
    @media (max-width: 1180px) {
        .certificados-emitidos-filtros-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .certificados-emitidos-filtros-acciones { grid-column: 1 / -1; justify-content: flex-end; }
    }
    @media (max-width: 760px) {
        .certificados-emitidos-filtros-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; }
    }
    @media (max-width: 520px) {
        .certificados-emitidos-filtros-grid { grid-template-columns: minmax(0, 1fr); }
        .certificados-emitidos-filtros-acciones { grid-column: auto; }
        .certificados-emitidos-filtros-acciones button { flex: 1; }
    }
</style>

<section class="mb-3 rounded-lg border border-slate-200 bg-white p-3" aria-label="Filtros de certificados emitidos">
    <form wire:submit="aplicarFiltros" class="certificados-emitidos-filtros-grid">
        <label>
            <span>Área responsable</span>
            <select wire:model="areaFiltroPendiente" class="certificados-emitidos-filtro-control">
                @foreach ($areas as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('areaFiltroPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Tipo de certificado</span>
            <select wire:model="tipoFiltroPendiente" class="certificados-emitidos-filtro-control">
                @foreach ($tipos as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('tipoFiltroPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Estado</span>
            <select wire:model="estadoFiltroPendiente" class="certificados-emitidos-filtro-control">
                <option value="">Todos</option>
                <option value="EMITIDO">Emitido</option>
                <option value="VENCIDO">Vencido</option>
                <option value="ANULADO">Anulado</option>
            </select>
            @error('estadoFiltroPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Emisión desde</span>
            <input type="date" wire:model="fechaDesdePendiente" class="certificados-emitidos-filtro-control">
            @error('fechaDesdePendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Emisión hasta</span>
            <input type="date" wire:model="fechaHastaPendiente" class="certificados-emitidos-filtro-control">
            @error('fechaHastaPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <div class="certificados-emitidos-filtros-acciones">
            <button type="submit" wire:loading.attr="disabled" wire:target="aplicarFiltros"
                class="bg-teal-600 text-white hover:bg-teal-700 disabled:cursor-wait disabled:opacity-70">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                Consultar
            </button>
            <button type="button" wire:click="limpiarFiltros" wire:loading.attr="disabled" wire:target="limpiarFiltros"
                class="border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 disabled:cursor-wait disabled:opacity-70">
                Limpiar
            </button>
        </div>
    </form>
</section>
