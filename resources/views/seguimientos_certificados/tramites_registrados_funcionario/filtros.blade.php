<style>
    /* Mantiene los filtros breves en una fila y los acomoda en pantallas angostas. */
    .tramites-registrados-filtros-grid {
        display: grid;
        align-items: end;
        gap: 9px;
    }
    .tramites-registrados-filtros-grid.con-area {
        grid-template-columns: minmax(145px, 1fr) minmax(155px, 1.1fr) minmax(145px, 1fr) minmax(135px, .95fr) minmax(135px, .95fr) auto;
    }
    .tramites-registrados-filtros-grid.sin-area {
        grid-template-columns: minmax(170px, 1.2fr) minmax(165px, 1.1fr) minmax(150px, 1fr) minmax(150px, 1fr) auto;
    }
    .tramites-registrados-filtros-grid label { min-width: 0; }
    .tramites-registrados-filtros-grid label > span:first-child {
        display: block;
        margin-bottom: 4px;
        color: #475569;
        font-size: 12px;
        font-weight: 650;
        line-height: 1.2;
    }
    .tramites-registrados-filtro-control {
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
    .tramites-registrados-filtro-control:focus {
        border-color: #0d9488;
        outline: 0;
        box-shadow: 0 0 0 2px rgb(13 148 136 / 14%);
    }
    .tramites-registrados-filtros-acciones { display: flex; gap: 6px; white-space: nowrap; }
    .tramites-registrados-filtros-acciones button {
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
        .tramites-registrados-filtros-grid.con-area,
        .tramites-registrados-filtros-grid.sin-area { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .tramites-registrados-filtros-acciones { grid-column: 1 / -1; justify-content: flex-end; }
    }
    @media (max-width: 760px) {
        .tramites-registrados-filtros-grid.con-area,
        .tramites-registrados-filtros-grid.sin-area { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; }
    }
    @media (max-width: 520px) {
        .tramites-registrados-filtros-grid.con-area,
        .tramites-registrados-filtros-grid.sin-area { grid-template-columns: minmax(0, 1fr); }
        .tramites-registrados-filtros-acciones { grid-column: auto; }
        .tramites-registrados-filtros-acciones button { flex: 1; }
    }
</style>

<section class="mb-3 rounded-lg border border-slate-200 bg-white p-3" aria-label="Filtros de trámites registrados">
    <form wire:submit="aplicarFiltrosRegistrados"
        class="tramites-registrados-filtros-grid {{ $mostrarArea ? 'con-area' : 'sin-area' }}">
        @if ($mostrarArea)
            <label>
                <span>Área responsable</span>
                <select wire:model="areaFiltroRegistradosPendiente" class="tramites-registrados-filtro-control">
                    @foreach ($areas as $id => $nombre)
                        <option value="{{ $id }}">{{ $nombre }}</option>
                    @endforeach
                </select>
                @error('areaFiltroRegistradosPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
            </label>
        @endif

        <label>
            <span>Tipo de certificado</span>
            <select wire:model="tipoFiltroRegistradosPendiente" class="tramites-registrados-filtro-control">
                @foreach ($tipos as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('tipoFiltroRegistradosPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Estado actual</span>
            <select wire:model="estadoFiltroRegistradosPendiente" class="tramites-registrados-filtro-control">
                @foreach ($estados as $estado => $nombre)
                    <option value="{{ $estado }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('estadoFiltroRegistradosPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Inicio desde</span>
            <input type="date" wire:model="fechaDesdeFiltroRegistradosPendiente" class="tramites-registrados-filtro-control">
            @error('fechaDesdeFiltroRegistradosPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Inicio hasta</span>
            <input type="date" wire:model="fechaHastaFiltroRegistradosPendiente" class="tramites-registrados-filtro-control">
            @error('fechaHastaFiltroRegistradosPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <div class="tramites-registrados-filtros-acciones">
            <button type="submit" wire:loading.attr="disabled" wire:target="aplicarFiltrosRegistrados"
                class="bg-teal-600 text-white hover:bg-teal-700 disabled:cursor-wait disabled:opacity-70">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                Consultar
            </button>
            <button type="button" wire:click="limpiarFiltrosRegistrados" wire:loading.attr="disabled" wire:target="limpiarFiltrosRegistrados"
                class="border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 disabled:cursor-wait disabled:opacity-70">
                Limpiar
            </button>
        </div>
    </form>
</section>
