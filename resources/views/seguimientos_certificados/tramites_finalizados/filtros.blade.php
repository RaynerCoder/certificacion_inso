<style>
    /* Mantiene los filtros de esta bandeja en una fila y los adapta a pantallas menores. */
    .tramites-finalizados-filtros-grid {
        display: grid;
        grid-template-columns: minmax(220px, 1.35fr) minmax(170px, 1fr) minmax(190px, 1.1fr) auto;
        align-items: end;
        gap: 10px;
    }

    .tramites-finalizados-filtros-grid label { min-width: 0; }
    .tramites-finalizados-filtros-grid label > span:first-child {
        display: block;
        margin-bottom: 4px;
        color: #475569;
        font-size: 12px;
        font-weight: 650;
        line-height: 1.2;
    }
    .tramites-finalizados-filtro-control {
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
    .tramites-finalizados-filtro-control:focus {
        border-color: #0d9488;
        outline: 0;
        box-shadow: 0 0 0 2px rgb(13 148 136 / 14%);
    }
    .tramites-finalizados-filtros-acciones { display: flex; gap: 7px; white-space: nowrap; }
    .tramites-finalizados-filtros-acciones button {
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
    @media (max-width: 980px) {
        .tramites-finalizados-filtros-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .tramites-finalizados-filtros-acciones { grid-column: 1 / -1; justify-content: flex-end; }
    }
    @media (max-width: 640px) {
        .tramites-finalizados-filtros-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; }
    }
    @media (max-width: 480px) {
        .tramites-finalizados-filtros-grid { grid-template-columns: minmax(0, 1fr); }
        .tramites-finalizados-filtros-acciones { grid-column: auto; }
        .tramites-finalizados-filtros-acciones button { flex: 1; }
    }
</style>

<section class="mb-3 rounded-lg border border-slate-200 bg-white p-3" aria-label="Filtros de trámites finalizados">
    <form wire:submit="aplicarFiltrosFinalizados" class="tramites-finalizados-filtros-grid">
        <label>
            <span>Tipo de certificado</span>
            <select wire:model="tipoFiltroPendiente" class="tramites-finalizados-filtro-control">
                @foreach ($tipos as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('tipoFiltroPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Fecha de inicio</span>
            <input type="date" wire:model="fechaInicioFiltroPendiente" class="tramites-finalizados-filtro-control">
            @error('fechaInicioFiltroPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Fecha de finalización</span>
            <input type="date" wire:model="fechaFinalFiltroPendiente" class="tramites-finalizados-filtro-control">
            @error('fechaFinalFiltroPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <div class="tramites-finalizados-filtros-acciones">
            <button type="submit" wire:loading.attr="disabled" wire:target="aplicarFiltrosFinalizados"
                class="bg-teal-600 text-white hover:bg-teal-700 disabled:cursor-wait disabled:opacity-70">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                Consultar
            </button>
            <button type="button" wire:click="limpiarFiltrosFinalizados" wire:loading.attr="disabled" wire:target="limpiarFiltrosFinalizados"
                class="border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 disabled:cursor-wait disabled:opacity-70">
                Limpiar
            </button>
        </div>
    </form>
</section>
