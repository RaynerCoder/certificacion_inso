<style>
    /* Presenta los filtros alineados y los reorganiza al reducirse el ancho disponible. */
    .seguimiento-general-filtros-grid {
        display: grid;
        grid-template-columns: minmax(115px, 1fr) minmax(145px, 1.25fr) minmax(120px, .95fr) minmax(145px, 1.2fr) minmax(145px, 1.15fr) minmax(125px, .9fr) minmax(125px, .9fr) auto;
        align-items: end;
        gap: 9px;
    }
    .seguimiento-general-filtros-grid label { min-width: 0; }
    .seguimiento-general-filtros-grid label > span:first-child {
        display: block;
        margin-bottom: 4px;
        color: #475569;
        font-size: 12px;
        font-weight: 650;
        line-height: 1.2;
    }
    .seguimiento-general-filtro-control {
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
    .seguimiento-general-filtro-control:focus {
        border-color: #0d9488;
        outline: 0;
        box-shadow: 0 0 0 2px rgb(13 148 136 / 14%);
    }
    .seguimiento-general-filtros-acciones { display: flex; gap: 6px; white-space: nowrap; }
    .seguimiento-general-filtros-acciones button {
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
    @media (max-width: 1380px) {
        .seguimiento-general-filtros-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .seguimiento-general-filtros-acciones { grid-column: 1 / -1; justify-content: flex-end; }
    }
    @media (max-width: 760px) {
        .seguimiento-general-filtros-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 9px; }
    }
    @media (max-width: 520px) {
        .seguimiento-general-filtros-grid { grid-template-columns: minmax(0, 1fr); }
        .seguimiento-general-filtros-acciones { grid-column: auto; }
        .seguimiento-general-filtros-acciones button { flex: 1; }
    }
</style>

<section class="mb-3 rounded-lg border border-slate-200 bg-white p-3" aria-label="Filtros de seguimiento de trámites">
    <form wire:submit="aplicarFiltrosSeguimiento" class="seguimiento-general-filtros-grid">
        <label>
            <span>Área</span>
            <select wire:model="areaFiltroGeneralPendiente" class="seguimiento-general-filtro-control">
                @foreach ($areas as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('areaFiltroGeneralPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Tipo de certificado</span>
            <select wire:model="tipoFiltroGeneralPendiente" class="seguimiento-general-filtro-control">
                @foreach ($tipos as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('tipoFiltroGeneralPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Estado actual</span>
            <select wire:model="estadoFiltroGeneralPendiente" class="seguimiento-general-filtro-control">
                @foreach ($estados as $estado => $nombre)
                    <option value="{{ $estado }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('estadoFiltroGeneralPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Responsable actual</span>
            <select wire:model="responsableFiltroGeneralPendiente" class="seguimiento-general-filtro-control">
                @foreach ($responsables as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('responsableFiltroGeneralPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Fecha a filtrar</span>
            <select wire:model="fechaTipoFiltroGeneralPendiente" class="seguimiento-general-filtro-control">
                @foreach ($fechas as $tipo => $nombre)
                    <option value="{{ $tipo }}">{{ $nombre }}</option>
                @endforeach
            </select>
            @error('fechaTipoFiltroGeneralPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Desde</span>
            <input type="date" wire:model="fechaDesdeFiltroGeneralPendiente" class="seguimiento-general-filtro-control">
            @error('fechaDesdeFiltroGeneralPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <label>
            <span>Hasta</span>
            <input type="date" wire:model="fechaHastaFiltroGeneralPendiente" class="seguimiento-general-filtro-control">
            @error('fechaHastaFiltroGeneralPendiente') <small class="mt-1 block text-xs text-red-600">{{ $message }}</small> @enderror
        </label>

        <div class="seguimiento-general-filtros-acciones">
            <button type="submit" wire:loading.attr="disabled" wire:target="aplicarFiltrosSeguimiento"
                class="bg-teal-600 text-white hover:bg-teal-700 disabled:cursor-wait disabled:opacity-70">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                Consultar
            </button>
            <button type="button" wire:click="limpiarFiltrosSeguimiento" wire:loading.attr="disabled" wire:target="limpiarFiltrosSeguimiento"
                class="border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 disabled:cursor-wait disabled:opacity-70">
                Limpiar
            </button>
        </div>
    </form>
</section>
