<style>
    /* Mantiene filtros breves en línea en escritorio y los adapta a pantallas pequeñas. */
    .tramites-atender-filtros-grid {
        display: grid;
        grid-template-columns: minmax(150px, 1.15fr) minmax(145px, 1fr) minmax(175px, 1.3fr) minmax(135px, .95fr) minmax(135px, .95fr) auto;
        align-items: end;
        gap: 9px;
    }
    .tramites-atender-filtros-grid label { min-width: 0; }
    .tramites-atender-filtros-grid label > span:first-child {
        display: block;
        margin-bottom: 4px;
        color: #475569;
        font-size: 12px;
        font-weight: 650;
        line-height: 1.2;
    }
    .tramites-atender-filtro-control {
        display: block;
        width: 100%;
        min-width: 0;
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        background: #fff;
        padding: 0 8px;
        color: #334155;
        font-size: 12px;
        line-height: 1.2;
    }
    .tramites-atender-filtro-control:focus {
        border-color: #0d9488;
        outline: 0;
        box-shadow: 0 0 0 2px rgb(13 148 136 / 14%);
    }
    .tramites-atender-filtros-acciones { display: flex; gap: 6px; white-space: nowrap; }
    .tramites-atender-filtros-acciones button {
        display: inline-flex;
        height: 36px;
        align-items: center;
        justify-content: center;
        gap: 5px;
        border-radius: 6px;
        padding: 0 9px;
        font-size: 12px;
        font-weight: 700;
    }
    @media (max-width: 1180px) {
        .tramites-atender-filtros-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .tramites-atender-filtros-acciones { grid-column: 1 / -1; justify-content: flex-end; }
    }
    @media (max-width: 760px) {
        .tramites-atender-filtros-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; }
    }
    @media (max-width: 520px) {
        .tramites-atender-filtros-grid { grid-template-columns: minmax(0, 1fr); }
        .tramites-atender-filtros-acciones { grid-column: auto; }
        .tramites-atender-filtros-acciones button { flex: 1; }
    }
</style>

<section class="mb-3 rounded-lg border border-slate-200 bg-white p-3" aria-label="Filtros de trámites para atender">
    <form wire:submit="aplicarFiltrosAtender" class="tramites-atender-filtros-grid">
        <label>
            <span>Tipo de certificado</span>
            <select wire:model="tipoFiltroAtenderPendiente" class="tramites-atender-filtro-control">
                @foreach ($tipos as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('tipoFiltroAtenderPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Estado actual</span>
            <select wire:model="estadoFiltroAtenderPendiente" class="tramites-atender-filtro-control">
                @foreach ($estados as $estado => $nombre)
                    <option value="{{ $estado }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('estadoFiltroAtenderPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Derivado por</span>
            <select wire:model="derivadoPorFiltroAtenderPendiente" class="tramites-atender-filtro-control">
                @foreach ($remitentes as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('derivadoPorFiltroAtenderPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Asignado desde</span>
            <input type="date" wire:model="fechaDesdeFiltroAtenderPendiente" class="tramites-atender-filtro-control">
            @error('fechaDesdeFiltroAtenderPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Asignado hasta</span>
            <input type="date" wire:model="fechaHastaFiltroAtenderPendiente" class="tramites-atender-filtro-control">
            @error('fechaHastaFiltroAtenderPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <div class="tramites-atender-filtros-acciones">
            <button type="submit" wire:loading.attr="disabled" wire:target="aplicarFiltrosAtender"
                class="bg-teal-600 text-white hover:bg-teal-700 disabled:cursor-wait disabled:opacity-70">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                Consultar
            </button>
            <button type="button" wire:click="limpiarFiltrosAtender" wire:loading.attr="disabled" wire:target="limpiarFiltrosAtender"
                class="border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 disabled:cursor-wait disabled:opacity-70">
                Limpiar
            </button>
        </div>
    </form>
</section>
