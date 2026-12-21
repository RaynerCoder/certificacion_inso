<?php

namespace App\Livewire\Datatables;

use App\Models\Area;
use App\Models\Certificado;
use App\Models\Persona;
use App\Models\Seguimiento;
use App\Models\TipoCertificado;
use App\Models\User;
use App\Services\AccesoAreasFuncionarioService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;

class SeguimientoTable extends DataTableComponent
{
    protected $model = Seguimiento::class;

    // Mantiene acotado el volumen de cada emisión por lote.
    private const MAX_TRAMITES_POR_EMISION_LOTE = 20;

    /**
     * En la bandeja de finalizados, permite preparar la emisión de los trámites
     * que el funcionario marcó con las casillas de selección de la tabla.
     */
    public function bulkActions(): array
    {
        if ($this->bandeja !== 'finalizados' || ! (auth()->user()?->puede('certificados.emitir') ?? false)) {
            return [];
        }

        return [
            'prepararEmisionSeleccionados' => 'Emitir certificados por lote',
        ];
    }

    /**
     * Redirige al resumen de emisión; el controlador vuelve a comprobar permiso,
     * área, estado y requisitos antes de permitir confirmar el lote.
     */
    public function prepararEmisionSeleccionados(): void
    {
        $ids = collect($this->getSelectedRows())
            ->map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT))
            ->filter(fn ($id) => $id !== false && $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($this->bandeja !== 'finalizados' || ! (auth()->user()?->puede('certificados.emitir') ?? false)) {
            abort(403, 'No tiene permiso para emitir certificados por lote.');
        }

        if ($ids === []) {
            session()->flash('error', 'Seleccione al menos un trámite para emitir por lote.');
            $this->redirect(route('seguimientos_finalizados'), navigate: false);
            return;
        }

        if (count($ids) > self::MAX_TRAMITES_POR_EMISION_LOTE) {
            session()->flash('error', 'Seleccione hasta 20 trámites por lote.');
            $this->redirect(route('seguimientos_finalizados'), navigate: false);
            return;
        }

        // El resumen se carga como contenido del modal dentro de la bandeja.
        $this->dispatch('certificados-abrir-modal-emision-lote', url: route(
            'certificados_emitir_lote_preparar',
            ['seguimientos' => $ids, 'modal' => 1]
        ));
    }

    // Nombre interno de la bandeja. Debe coincidir con las opciones del menú.
    // recibidas: trámites para atender; enviadas: mis trámites del solicitante.
    // registrados y finalizados: limitados a las áreas asignadas; todos: consulta general.
    public string $bandeja = 'recibidas';

    // Valores que se editan en la franja de filtros de Trámites finalizados.
    public ?string $tipoFiltroPendiente = null;
    public ?string $fechaInicioFiltroPendiente = null;
    public ?string $fechaFinalFiltroPendiente = null;

    // Filtros de la consulta general de seguimiento, separados de la bandeja de finalizados.
    public ?string $areaFiltroGeneralPendiente = null;
    public ?string $tipoFiltroGeneralPendiente = null;
    public ?string $estadoFiltroGeneralPendiente = null;
    public ?string $responsableFiltroGeneralPendiente = null;
    public string $fechaTipoFiltroGeneralPendiente = 'inicio';
    public ?string $fechaDesdeFiltroGeneralPendiente = null;
    public ?string $fechaHastaFiltroGeneralPendiente = null;

    // Controles de búsqueda de la bandeja de trámites registrados.
    public ?string $areaFiltroRegistradosPendiente = null;
    public ?string $tipoFiltroRegistradosPendiente = null;
    public ?string $estadoFiltroRegistradosPendiente = null;
    public ?string $fechaDesdeFiltroRegistradosPendiente = null;
    public ?string $fechaHastaFiltroRegistradosPendiente = null;

    // Controles y resultados confirmados para la bandeja de trámites asignados al usuario.
    public ?string $tipoFiltroAtenderPendiente = null;
    public ?string $estadoFiltroAtenderPendiente = null;
    public ?string $derivadoPorFiltroAtenderPendiente = null;
    public ?string $fechaDesdeFiltroAtenderPendiente = null;
    public ?string $fechaHastaFiltroAtenderPendiente = null;

    // La tabla consulta solamente valores que ya fueron validados al presionar Consultar.
    #[Locked]
    public array $filtrosAplicados = [];

    #[Locked]
    public array $filtrosGeneralAplicados = [];

    #[Locked]
    public array $filtrosRegistradosAplicados = [];

    #[Locked]
    public array $filtrosAtenderAplicados = [];

    /** Valida y aplica los filtros de la bandeja de trámites para atender. */
    public function aplicarFiltrosAtender(): void
    {
        if ($this->bandeja !== 'recibidas') {
            return;
        }

        // Los filtros opcionales sin selección se guardan como null.
        foreach ([
            'tipoFiltroAtenderPendiente',
            'estadoFiltroAtenderPendiente',
            'derivadoPorFiltroAtenderPendiente',
            'fechaDesdeFiltroAtenderPendiente',
            'fechaHastaFiltroAtenderPendiente',
        ] as $campo) {
            $this->{$campo} = filled($this->{$campo}) ? trim((string) $this->{$campo}) : null;
        }

        $valores = $this->validate([
            'tipoFiltroAtenderPendiente' => ['nullable', 'integer', 'min:1'],
            'estadoFiltroAtenderPendiente' => ['nullable', Rule::in(array_keys(Certificado::estadosDisponiblesParaEdicion()))],
            'derivadoPorFiltroAtenderPendiente' => ['nullable', 'integer', 'min:1'],
            'fechaDesdeFiltroAtenderPendiente' => ['nullable', 'date_format:Y-m-d'],
            'fechaHastaFiltroAtenderPendiente' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (
            filled($valores['fechaDesdeFiltroAtenderPendiente'])
            && filled($valores['fechaHastaFiltroAtenderPendiente'])
            && $valores['fechaDesdeFiltroAtenderPendiente'] > $valores['fechaHastaFiltroAtenderPendiente']
        ) {
            $this->addError('fechaHastaFiltroAtenderPendiente', 'La fecha Hasta debe ser igual o posterior a Desde.');
            return;
        }

        $this->resetValidation();
        $this->filtrosAtenderAplicados = [
            'tipo' => $valores['tipoFiltroAtenderPendiente'],
            'estado' => $valores['estadoFiltroAtenderPendiente'],
            'derivado_por' => $valores['derivadoPorFiltroAtenderPendiente'],
            'desde' => $valores['fechaDesdeFiltroAtenderPendiente'],
            'hasta' => $valores['fechaHastaFiltroAtenderPendiente'],
        ];

        $this->resetPage();
    }

    /** Limpia los filtros y deja visible toda la bandeja asignada al usuario actual. */
    public function limpiarFiltrosAtender(): void
    {
        if ($this->bandeja !== 'recibidas') {
            return;
        }

        $this->reset([
            'tipoFiltroAtenderPendiente',
            'estadoFiltroAtenderPendiente',
            'derivadoPorFiltroAtenderPendiente',
            'fechaDesdeFiltroAtenderPendiente',
            'fechaHastaFiltroAtenderPendiente',
            'filtrosAtenderAplicados',
        ]);
        $this->resetValidation();
        $this->resetPage();
    }

    /** Valida y aplica filtros de estado, área, responsable y rango de fechas. */
    public function aplicarFiltrosSeguimiento(): void
    {
        if ($this->bandeja !== 'todos') {
            return;
        }

        // Los selectores sin elección llegan como cadena vacía; se normalizan antes de validar.
        foreach ([
            'areaFiltroGeneralPendiente',
            'tipoFiltroGeneralPendiente',
            'estadoFiltroGeneralPendiente',
            'responsableFiltroGeneralPendiente',
            'fechaDesdeFiltroGeneralPendiente',
            'fechaHastaFiltroGeneralPendiente',
        ] as $campo) {
            $this->{$campo} = filled($this->{$campo}) ? trim((string) $this->{$campo}) : null;
        }

        $valores = $this->validate([
            'areaFiltroGeneralPendiente' => ['nullable', 'integer', 'min:1'],
            'tipoFiltroGeneralPendiente' => ['nullable', 'integer', 'min:1'],
            'estadoFiltroGeneralPendiente' => ['nullable', Rule::in(array_keys(Certificado::estadosDisponiblesParaEdicion()))],
            'responsableFiltroGeneralPendiente' => ['nullable', 'integer', 'min:1'],
            'fechaTipoFiltroGeneralPendiente' => ['required', Rule::in(['inicio', 'asignacion', 'finalizacion'])],
            'fechaDesdeFiltroGeneralPendiente' => ['nullable', 'date_format:Y-m-d'],
            'fechaHastaFiltroGeneralPendiente' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (
            filled($valores['fechaDesdeFiltroGeneralPendiente'])
            && filled($valores['fechaHastaFiltroGeneralPendiente'])
            && $valores['fechaDesdeFiltroGeneralPendiente'] > $valores['fechaHastaFiltroGeneralPendiente']
        ) {
            $this->addError('fechaHastaFiltroGeneralPendiente', 'La fecha Hasta debe ser igual o posterior a Desde.');
            return;
        }

        $this->resetValidation();
        $this->filtrosGeneralAplicados = [
            'area' => $valores['areaFiltroGeneralPendiente'],
            'tipo' => $valores['tipoFiltroGeneralPendiente'],
            'estado' => $valores['estadoFiltroGeneralPendiente'],
            'responsable' => $valores['responsableFiltroGeneralPendiente'],
            'fecha_tipo' => $valores['fechaTipoFiltroGeneralPendiente'],
            'desde' => $valores['fechaDesdeFiltroGeneralPendiente'],
            'hasta' => $valores['fechaHastaFiltroGeneralPendiente'],
        ];

        $this->resetPage();
    }

    /** Restablece los controles y vuelve a mostrar todos los trámites de la consulta general. */
    public function limpiarFiltrosSeguimiento(): void
    {
        if ($this->bandeja !== 'todos') {
            return;
        }

        $this->reset([
            'areaFiltroGeneralPendiente',
            'tipoFiltroGeneralPendiente',
            'estadoFiltroGeneralPendiente',
            'responsableFiltroGeneralPendiente',
            'fechaDesdeFiltroGeneralPendiente',
            'fechaHastaFiltroGeneralPendiente',
            'filtrosGeneralAplicados',
        ]);
        $this->fechaTipoFiltroGeneralPendiente = 'inicio';
        $this->resetValidation();
        $this->resetPage();
    }

    /** Valida y aplica filtros en la bandeja de trámites registrados. */
    public function aplicarFiltrosRegistrados(): void
    {
        if ($this->bandeja !== 'registrados') {
            return;
        }

        // Un área solo es seleccionable cuando el usuario puede consultar varias.
        $opciones = $this->opcionesFiltrosRegistrados();
        if (! $opciones['mostrarArea']) {
            $this->areaFiltroRegistradosPendiente = null;
        }

        foreach ([
            'areaFiltroRegistradosPendiente',
            'tipoFiltroRegistradosPendiente',
            'estadoFiltroRegistradosPendiente',
            'fechaDesdeFiltroRegistradosPendiente',
            'fechaHastaFiltroRegistradosPendiente',
        ] as $campo) {
            $this->{$campo} = filled($this->{$campo}) ? trim((string) $this->{$campo}) : null;
        }

        $valores = $this->validate([
            'areaFiltroRegistradosPendiente' => ['nullable', 'integer', 'min:1'],
            'tipoFiltroRegistradosPendiente' => ['nullable', 'integer', 'min:1'],
            'estadoFiltroRegistradosPendiente' => ['nullable', Rule::in(array_keys(Certificado::estadosDisponiblesParaEdicion()))],
            'fechaDesdeFiltroRegistradosPendiente' => ['nullable', 'date_format:Y-m-d'],
            'fechaHastaFiltroRegistradosPendiente' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (
            filled($valores['fechaDesdeFiltroRegistradosPendiente'])
            && filled($valores['fechaHastaFiltroRegistradosPendiente'])
            && $valores['fechaDesdeFiltroRegistradosPendiente'] > $valores['fechaHastaFiltroRegistradosPendiente']
        ) {
            $this->addError('fechaHastaFiltroRegistradosPendiente', 'La fecha Hasta debe ser igual o posterior a Desde.');
            return;
        }

        $this->resetValidation();
        $this->filtrosRegistradosAplicados = [
            'area' => $valores['areaFiltroRegistradosPendiente'],
            'tipo' => $valores['tipoFiltroRegistradosPendiente'],
            'estado' => $valores['estadoFiltroRegistradosPendiente'],
            'desde' => $valores['fechaDesdeFiltroRegistradosPendiente'],
            'hasta' => $valores['fechaHastaFiltroRegistradosPendiente'],
        ];

        $this->resetPage();
    }

    /** Limpia los filtros sin modificar la limitación de áreas de esta bandeja. */
    public function limpiarFiltrosRegistrados(): void
    {
        if ($this->bandeja !== 'registrados') {
            return;
        }

        $this->reset([
            'areaFiltroRegistradosPendiente',
            'tipoFiltroRegistradosPendiente',
            'estadoFiltroRegistradosPendiente',
            'fechaDesdeFiltroRegistradosPendiente',
            'fechaHastaFiltroRegistradosPendiente',
            'filtrosRegistradosAplicados',
        ]);
        $this->resetValidation();
        $this->resetPage();
    }

    /** Valida y aplica los filtros de la bandeja de trámites finalizados. */
    public function aplicarFiltrosFinalizados(): void
    {
        if ($this->bandeja !== 'finalizados') {
            return;
        }

        $this->tipoFiltroPendiente = filled($this->tipoFiltroPendiente) ? trim($this->tipoFiltroPendiente) : null;
        $this->fechaInicioFiltroPendiente = filled($this->fechaInicioFiltroPendiente) ? trim($this->fechaInicioFiltroPendiente) : null;
        $this->fechaFinalFiltroPendiente = filled($this->fechaFinalFiltroPendiente) ? trim($this->fechaFinalFiltroPendiente) : null;

        $valores = $this->validate([
            'tipoFiltroPendiente' => ['nullable', 'integer', 'min:1'],
            'fechaInicioFiltroPendiente' => ['nullable', 'date_format:Y-m-d'],
            'fechaFinalFiltroPendiente' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $this->resetValidation();
        $this->filtrosAplicados = [
            'tipo' => $valores['tipoFiltroPendiente'],
            'inicio' => $valores['fechaInicioFiltroPendiente'],
            'final' => $valores['fechaFinalFiltroPendiente'],
        ];

        $this->resetPage();
    }

    /** Limpia los campos visibles y muestra nuevamente todos los trámites finalizados permitidos. */
    public function limpiarFiltrosFinalizados(): void
    {
        if ($this->bandeja !== 'finalizados') {
            return;
        }

        $this->reset([
            'tipoFiltroPendiente',
            'fechaInicioFiltroPendiente',
            'fechaFinalFiltroPendiente',
            'filtrosAplicados',
        ]);
        $this->resetValidation();
        $this->resetPage();
    }

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setTableName('seguimientos_' . $this->bandeja);

        if ($this->bandeja === 'finalizados') {
            // Permite mostrar 20 filas para seleccionar el máximo admitido por emisión en lote.
            $this->setPerPageAccepted([10, 20, 25, 50]);

            // Presenta los filtros en una franja visible antes de la tabla.
            $this->setConfigurableArea('before-tools', [
                'seguimientos_certificados.tramites_finalizados.filtros',
                $this->opcionesFiltrosFinalizados(),
            ]);

            $this->setAdditionalSelects([
                'seguimientos.fecha_inicio as fecha_inicio',
                'seguimientos.created_at as created_at',
            ]);
        }

        if ($this->bandeja === 'todos') {
            // Los controles se muestran junto a la búsqueda, antes de la tabla.
            $this->setConfigurableArea('before-tools', [
                'seguimientos_certificados.seguimiento_tramite.filtros',
                $this->opcionesFiltrosSeguimiento(),
            ]);
        }

        if ($this->bandeja === 'recibidas') {
            // Los filtros se limitan a los tipos y remitentes presentes en la bandeja actual.
            $this->setConfigurableArea('before-tools', [
                'seguimientos_certificados.tramites_atender.filtros',
                $this->opcionesFiltrosAtender(),
            ]);
        }

        if ($this->bandeja === 'registrados') {
            // La lista de áreas respeta los permisos asignados al usuario actual.
            $this->setConfigurableArea('before-tools', [
                'seguimientos_certificados.tramites_registrados_funcionario.filtros',
                $this->opcionesFiltrosRegistrados(),
            ]);
        }

        // Mis trámites usa el orden de la tabla; Trámites registrados lo aplica en la consulta
        // para no mostrarlo como si fuera un orden elegido manualmente.
        if ($this->bandeja === 'enviadas') {
            $this->setDefaultSort('created_at', 'desc');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Consulta principal
    |--------------------------------------------------------------------------
    */

    public function builder(): Builder
    {
        // La tabla lista un trámite una sola vez. Los movimientos hijos se ven en el historial.
        $query = Seguimiento::query()
            ->with($this->relacionesNecesarias())
            ->whereNull('id_seguimiento_padre');

        if (!auth()->check()) {
            return $query->whereRaw('1 = 0');
        }

        // Cada bandeja conserva su consulta base y sus reglas de acceso.
        $query = match ($this->bandeja) {
            'enviadas' => $this->filtrarSolicitudesEnviadas($query),
            'registrados' => $this->filtrarTramitesRegistradosPorArea($query),
            'recibidas' => $this->filtrarSolicitudesRecibidas($query),
            'todos' => $this->filtrarTodosLosTramites($query),
            'finalizados' => $this->filtrarTramitesFinalizados($query),
            default => $query->whereRaw('1 = 0'),
        };

        return match ($this->bandeja) {
            'finalizados' => $this->aplicarFiltrosFinalizadosAConsulta($query),
            'todos' => $this->aplicarFiltrosSeguimientoAConsulta($query),
            'recibidas' => $this->aplicarFiltrosAtenderAConsulta($query),
            'registrados' => $this->aplicarFiltrosRegistradosAConsulta($query),
            default => $query,
        };
    }

    // Relaciones que usan las columnas. Si agregas una columna con datos relacionados, cárgala aquí.
    private function relacionesNecesarias(): array
    {
        return [
            'certificado.tipoCertificado.plantillaActiva',
            'certificado.beneficiario.natural',
            'certificado.beneficiario.empresa',
            'certificado.beneficiario.empresa.responsables.rol',
            'certificado.tramitador.natural',
            'certificado.tramitador.empresa',
            'certificado.certificadoRequisitos',
            'certificado.emisiones',
            'certificado.certificadosRegistros.registro',
            'certificado.seguimientos',
            'certificado.seguimientos.usuarioOrigen.funcionario.cargos',
            'certificado.seguimientos.usuarioOrigen.persona.empresa',
            'certificado.seguimientos.usuarioOrigen.persona.natural',
            'certificado.seguimientos.usuarioOrigen.roles',
            'certificado.seguimientos.usuarioSiguiente.funcionario.cargos',
            'certificado.seguimientos.usuarioSiguiente.persona.empresa',
            'certificado.seguimientos.usuarioSiguiente.persona.natural',
            'certificado.seguimientos.usuarioSiguiente.roles',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Columnas por pantalla
    |--------------------------------------------------------------------------
    */

    public function columns(): array
    {
        return match ($this->bandeja) {
            'enviadas' => $this->columnasMisTramites(),
            'registrados' => $this->columnasTramitesRegistradosPorArea(),
            'recibidas' => $this->columnasTramitesAtender(),
            'todos' => $this->columnasConsultaGeneral(),
            'finalizados' => $this->columnasTramitesFinalizados(),
            default => [],
        };
    }

    /** Los filtros finales se dibujan como campos visibles, no en el menú de filtros de la tabla. */
    public function filters(): array
    {
        return [];
    }

    /** Las opciones de tipo solo incluyen áreas autorizadas para el usuario. */
    private function opcionesFiltrosFinalizados(): array
    {
        $idsAreas = app(AccesoAreasFuncionarioService::class)->idsAreasVisibles(auth()->user());
        $consultaTipos = TipoCertificado::query()->orderBy('nombre');

        if ($idsAreas !== null) {
            $consultaTipos->whereIn('id_area', $idsAreas);
        }

        return ['tipos' => ['' => 'Todos los tipos'] + $consultaTipos->pluck('nombre', 'id')->all()];
    }

    /** Prepara las listas para los filtros visibles de la consulta general. */
    private function opcionesFiltrosSeguimiento(): array
    {
        $areas = Area::query()
            ->orderBy('nombre')
            ->pluck('nombre', 'id')
            ->all();

        $tipos = TipoCertificado::query()
            ->orderBy('nombre')
            ->pluck('nombre', 'id')
            ->all();

        $responsables = User::query()
            ->whereHas('funcionario')
            ->with('funcionario')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(function (User $usuario) {
                $funcionario = $usuario->funcionario;
                $nombre = collect([
                    $funcionario?->nombres,
                    $funcionario?->apellido_paterno,
                    $funcionario?->apellido_materno,
                ])->filter(fn ($parte) => filled($parte))->implode(' ');

                return [$usuario->id => ($nombre ?: $usuario->name)];
            })
            ->all();

        return [
            'areas' => ['' => 'Todas las áreas'] + $areas,
            'tipos' => ['' => 'Todos los tipos'] + $tipos,
            'estados' => ['' => 'Todos los estados'] + Certificado::estadosDisponiblesParaEdicion(),
            'responsables' => ['' => 'Todos los responsables'] + $responsables,
            'fechas' => [
                'inicio' => 'Inicio del trámite',
                'asignacion' => 'Asignación actual',
                'finalizacion' => 'Finalización',
            ],
        ];
    }

    /** Prepara tipos, estados y remitentes que aparecen en las asignaciones activas del usuario. */
    private function opcionesFiltrosAtender(): array
    {
        $tipos = TipoCertificado::query()
            ->orderBy('nombre')
            ->pluck('nombre', 'id')
            ->all();

        $idsRemitentes = Seguimiento::query()
            ->where('id_usuario_siguiente', auth()->id())
            ->whereNull('fecha_derivacion')
            ->whereNotNull('id_usuario_origen')
            ->distinct()
            ->pluck('id_usuario_origen');

        $remitentes = User::query()
            ->whereIn('id', $idsRemitentes)
            ->with(['funcionario', 'persona.natural', 'persona.empresa'])
            ->get()
            ->mapWithKeys(fn (User $usuario) => [$usuario->id => $usuario->nombreCompleto()])
            ->all();

        return [
            'tipos' => ['' => 'Todos los tipos'] + $tipos,
            'estados' => ['' => 'Todos los estados'] + Certificado::estadosDisponiblesParaEdicion(),
            'remitentes' => ['' => 'Todos'] + $remitentes,
        ];
    }

    /** Aplica los filtros sobre los trámites que ya están asignados al usuario autenticado. */
    private function aplicarFiltrosAtenderAConsulta(Builder $consulta): Builder
    {
        $filtros = $this->filtrosAtenderAplicados;

        if (filled($filtros['tipo'] ?? null)) {
            $consulta->whereHas('certificado', fn (Builder $certificado) =>
                $certificado->where('id_tipo_certificado', (int) $filtros['tipo']));
        }

        if (filled($filtros['estado'] ?? null)) {
            $consulta->whereHas('certificado', fn (Builder $certificado) =>
                $certificado->where('estado', $filtros['estado']));
        }

        // Fecha y remitente se leen del último movimiento que sigue asignado a este usuario.
        if (
            filled($filtros['derivado_por'] ?? null)
            || filled($filtros['desde'] ?? null)
            || filled($filtros['hasta'] ?? null)
        ) {
            $this->filtrarMovimientoActualAsignado($consulta, $filtros);
        }

        return $consulta;
    }

    /** Carga los tipos y las áreas que el usuario puede filtrar en trámites registrados. */
    private function opcionesFiltrosRegistrados(): array
    {
        $idsAreasVisibles = app(AccesoAreasFuncionarioService::class)->idsAreasVisibles(auth()->user());
        $consultaAreas = Area::query()->where('estado', 1)->orderBy('nombre');

        if ($idsAreasVisibles !== null) {
            $consultaAreas->whereIn('id', $idsAreasVisibles);
        }

        $areas = $consultaAreas->pluck('nombre', 'id')->all();
        $tipos = TipoCertificado::query()
            ->orderBy('nombre')
            ->pluck('nombre', 'id')
            ->all();

        return [
            'mostrarArea' => count($areas) > 1,
            'areas' => ['' => 'Todas las áreas'] + $areas,
            'tipos' => ['' => 'Todos los tipos'] + $tipos,
            'estados' => ['' => 'Todos los estados'] + Certificado::estadosDisponiblesParaEdicion(),
        ];
    }

    /** Aplica criterios opcionales conservando el límite de área de la consulta base. */
    private function aplicarFiltrosRegistradosAConsulta(Builder $consulta): Builder
    {
        $filtros = $this->filtrosRegistradosAplicados;

        if (filled($filtros['area'] ?? null)) {
            $consulta->whereHas('certificado.tipoCertificado', fn (Builder $tipo) =>
                $tipo->where('id_area', (int) $filtros['area']));
        }

        if (filled($filtros['tipo'] ?? null)) {
            $consulta->whereHas('certificado', fn (Builder $certificado) =>
                $certificado->where('id_tipo_certificado', (int) $filtros['tipo']));
        }

        if (filled($filtros['estado'] ?? null)) {
            $consulta->whereHas('certificado', fn (Builder $certificado) =>
                $certificado->where('estado', $filtros['estado']));
        }

        // Las fechas comparan el inicio real del trámite y usan created_at como respaldo.
        $fechaInicio = DB::raw('COALESCE(seguimientos.fecha_inicio, seguimientos.created_at)');

        if (filled($filtros['desde'] ?? null)) {
            $consulta->whereDate($fechaInicio, '>=', $filtros['desde']);
        }

        if (filled($filtros['hasta'] ?? null)) {
            $consulta->whereDate($fechaInicio, '<=', $filtros['hasta']);
        }

        // Sin una columna elegida por el usuario, lo último registrado aparece primero.
        // Cuando hay orden manual, se deja que la columna de la tabla lo controle.
        if ($this->getSorts() === []) {
            return $consulta
                ->orderBy('seguimientos.created_at', 'desc')
                ->orderBy('seguimientos.id', 'desc');
        }

        return $consulta;
    }

    /** Restringe remitente y fechas al movimiento activo más reciente de la bandeja. */
    private function filtrarMovimientoActualAsignado(Builder $consulta, array $filtros): void
    {
        $idUsuarioActual = (int) auth()->id();

        $consulta->whereHas('certificado.seguimientos', function (Builder $movimiento) use ($filtros, $idUsuarioActual) {
            $movimiento->whereRaw(
                'seguimientos.id = ('
                    . 'SELECT MAX(asignacion_actual.id) FROM seguimientos AS asignacion_actual'
                    . ' WHERE asignacion_actual.id_certificado = certificados.id'
                    . ' AND asignacion_actual.id_usuario_siguiente = ?'
                    . ' AND asignacion_actual.fecha_derivacion IS NULL'
                    . ' AND asignacion_actual.deleted_at IS NULL)',
                [$idUsuarioActual]
            );

            if (filled($filtros['derivado_por'] ?? null)) {
                $movimiento->where('id_usuario_origen', (int) $filtros['derivado_por']);
            }

            // La fecha corresponde a la asignación, no al inicio global del trámite.
            $fechaAsignacion = DB::raw('COALESCE(seguimientos.fecha_inicio, seguimientos.created_at)');

            if (filled($filtros['desde'] ?? null)) {
                $movimiento->whereDate($fechaAsignacion, '>=', $filtros['desde']);
            }

            if (filled($filtros['hasta'] ?? null)) {
                $movimiento->whereDate($fechaAsignacion, '<=', $filtros['hasta']);
            }
        });
    }

    /** Aplica los filtros de la franja sin alterar las reglas de acceso de la bandeja. */
    private function aplicarFiltrosSeguimientoAConsulta(Builder $consulta): Builder
    {
        $filtros = $this->filtrosGeneralAplicados;

        if (filled($filtros['area'] ?? null)) {
            $consulta->whereHas('certificado.tipoCertificado', fn (Builder $tipo) =>
                $tipo->where('id_area', (int) $filtros['area']));
        }

        if (filled($filtros['tipo'] ?? null)) {
            $consulta->whereHas('certificado', fn (Builder $certificado) =>
                $certificado->where('id_tipo_certificado', (int) $filtros['tipo']));
        }

        if (filled($filtros['estado'] ?? null)) {
            $consulta->whereHas('certificado', fn (Builder $certificado) =>
                $certificado->where('estado', $filtros['estado']));
        }

        if (filled($filtros['responsable'] ?? null)) {
            $this->filtrarPorResponsableActual($consulta, (int) $filtros['responsable']);
        }

        // Desde y Hasta se aplican al único tipo de fecha elegido en el selector.
        if (filled($filtros['desde'] ?? null) || filled($filtros['hasta'] ?? null)) {
            $columnaFecha = match ($filtros['fecha_tipo'] ?? 'inicio') {
                'asignacion' => DB::raw($this->sqlFechaAsignacionActual()),
                'finalizacion' => DB::raw($this->sqlFechaFinalizacion()),
                default => DB::raw('COALESCE(seguimientos.fecha_inicio, seguimientos.created_at)'),
            };

            if (filled($filtros['desde'] ?? null)) {
                $consulta->whereDate($columnaFecha, '>=', $filtros['desde']);
            }

            if (filled($filtros['hasta'] ?? null)) {
                $consulta->whereDate($columnaFecha, '<=', $filtros['hasta']);
            }
        }

        return $consulta;
    }

    /** Filtra por el usuario que recibe la asignación activa o, si no hay, el último movimiento. */
    private function filtrarPorResponsableActual(Builder $consulta, int $idUsuario): void
    {
        $consulta->whereHas('certificado.seguimientos', function (Builder $movimiento) use ($idUsuario) {
            $movimiento->whereRaw(
                'seguimientos.id = COALESCE('
                    . '(SELECT MAX(asignacion_actual.id) FROM seguimientos AS asignacion_actual'
                    . ' WHERE asignacion_actual.id_certificado = certificados.id'
                    . ' AND asignacion_actual.id_usuario_siguiente IS NOT NULL'
                    . ' AND asignacion_actual.fecha_derivacion IS NULL'
                    . ' AND asignacion_actual.estado = ?'
                    . ' AND asignacion_actual.deleted_at IS NULL),'
                    . '(SELECT MAX(ultimo_movimiento.id) FROM seguimientos AS ultimo_movimiento'
                    . ' WHERE ultimo_movimiento.id_certificado = certificados.id'
                    . ' AND ultimo_movimiento.deleted_at IS NULL))',
                ['ACTIVO']
            )->where(function (Builder $usuarioActual) use ($idUsuario) {
                $usuarioActual->where(function (Builder $asignado) use ($idUsuario) {
                    $asignado->whereNotNull('id_usuario_siguiente')
                        ->where('id_usuario_siguiente', $idUsuario);
                })->orWhere(function (Builder $origen) use ($idUsuario) {
                    $origen->whereNull('id_usuario_siguiente')
                        ->where('id_usuario_origen', $idUsuario);
                });
            });
        });
    }

    /** Fecha del movimiento asignado ahora; si no existe, usa la fecha del último movimiento. */
    private function sqlFechaAsignacionActual(): string
    {
        return '(COALESCE('
            . '(SELECT COALESCE(asignacion_actual.fecha_inicio, asignacion_actual.created_at)'
            . ' FROM seguimientos AS asignacion_actual'
            . ' WHERE asignacion_actual.id_certificado = seguimientos.id_certificado'
            . ' AND asignacion_actual.id_usuario_siguiente IS NOT NULL'
            . ' AND asignacion_actual.fecha_derivacion IS NULL'
            . ' AND asignacion_actual.estado = \'ACTIVO\''
            . ' AND asignacion_actual.deleted_at IS NULL'
            . ' ORDER BY asignacion_actual.id DESC LIMIT 1),'
            . '(SELECT COALESCE(ultimo_movimiento.fecha_inicio, ultimo_movimiento.created_at)'
            . ' FROM seguimientos AS ultimo_movimiento'
            . ' WHERE ultimo_movimiento.id_certificado = seguimientos.id_certificado'
            . ' AND ultimo_movimiento.deleted_at IS NULL'
            . ' ORDER BY ultimo_movimiento.id DESC LIMIT 1))';
    }

    /** Fecha de cierre del trámite, tomada del movimiento marcado como FINALIZADO. */
    private function sqlFechaFinalizacion(): string
    {
        return '(SELECT MAX(cierre.fecha_final) FROM seguimientos AS cierre'
            . ' WHERE cierre.id_certificado = seguimientos.id_certificado'
            . ' AND cierre.estado = \'FINALIZADO\' AND cierre.deleted_at IS NULL)';
    }

    /** Aplica tipo y fechas sobre los trámites que ya pasaron el filtro de acceso y estado. */
    private function aplicarFiltrosFinalizadosAConsulta(Builder $consulta): Builder
    {
        $filtros = $this->filtrosAplicados;

        if (filled($filtros['tipo'] ?? null)) {
            $consulta->whereHas('certificado', fn (Builder $certificado) =>
                $certificado->where('id_tipo_certificado', (int) $filtros['tipo']));
        }

        if (filled($filtros['inicio'] ?? null)) {
            $fechaInicio = DB::raw('COALESCE(seguimientos.fecha_inicio, seguimientos.created_at)');
            $consulta->whereDate($fechaInicio, '=', $filtros['inicio']);
        }

        if (filled($filtros['final'] ?? null)) {
            $fechaFinalizacion = DB::raw('(SELECT MAX(cierre.fecha_final) FROM seguimientos AS cierre'
                .' WHERE cierre.id_certificado = seguimientos.id_certificado'
                .' AND cierre.estado = \'FINALIZADO\' AND cierre.deleted_at IS NULL)');
            $consulta->whereDate($fechaFinalizacion, '=', $filtros['final']);
        }

        return $consulta;
    }

    // Mis trámites: muestra lo necesario para que el solicitante revise su solicitud.
    private function columnasMisTramites(bool $tipoCompacto = false, bool $codigoCorto = false): array
    {
        return [
            $this->columnaCodigoTramite($codigoCorto),
            $tipoCompacto ? $this->columnaTipoTramiteCompacta() : $this->columnaTipoTramite(),
            $this->columnaBeneficiario(),
            $this->columnaTramitadorConRelacion(),
            $this->columnaFechaHora(),
            $this->columnaEstado(),
            $this->columnaAcciones(),
        ];
    }

    // El personal ve los trámites correspondientes a sus áreas autorizadas.
    private function columnasTramitesRegistradosPorArea(): array
    {
        return $this->columnasMisTramites(tipoCompacto: true, codigoCorto: true);
    }

    // Seguimiento de Trámites: vista interna para ubicar cualquier trámite.
    private function columnasConsultaGeneral(): array
    {
        return [
            Column::make('Id', 'id')->sortable(),
            $this->columnaTipoTramiteCompacta(),
            $this->columnaBeneficiario(),
            $this->columnaTramitadorConRelacion(),
            $this->columnaUsuarioActualTramite(),
            $this->columnaFechaUsuarioActual(),
            $this->columnaEstado(),
            $this->columnaAcciones(),
        ];
    }

    // Trámites finalizados: muestra cierres y opciones de impresión del certificado.
    private function columnasTramitesFinalizados(): array
    {
        return [
            Column::make('Id', 'id')->sortable(function (Builder $consulta, string $direccion) {
                $direccion = $direccion === 'asc' ? 'asc' : 'desc';

                // El orden seleccionado por ID reemplaza la fecha predeterminada.
                return $consulta->reorder()->orderBy('seguimientos.id', $direccion);
            }),
            $this->columnaTipoTramiteCompacta(),
            $this->columnaBeneficiario(),
            $this->columnaTramitadorConRelacion(),
            $this->columnaFechasTramite(),
            $this->columnaUltimoUsuario(),
            $this->columnaRequisitosCumplidosCompacta(),
            $this->columnaEstado(),
            $this->columnaAcciones(),
        ];
    }

    // Trámites para atender: muestra lo que el usuario debe revisar o derivar.
    private function columnasTramitesAtender(): array
    {
        return [
            Column::make('Id', 'id')->sortable(),
            $this->columnaTipoTramiteCompacta(),
            $this->columnaBeneficiario(),
            $this->columnaTramitadorConRelacion(),
            $this->columnaFechaHoraInicio(),
            $this->columnaDerivadoPor(),
            $this->columnaReferencia(),
            $this->columnaEstado(),
            $this->columnaAcciones(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Columnas reutilizables
    |--------------------------------------------------------------------------
    */

    private function columnaCodigoTramite(bool $codigoCorto = false): Column
    {
        return Column::make($codigoCorto ? 'Código' : 'Código trámite', 'id_certificado')
            ->format(fn ($valor) => $valor ? (string) $valor : 'Sin código')
            ->searchable(function (Builder $query, string $search) {
                if (ctype_digit($search)) {
                    $query->orWhere('id_certificado', (int) $search);
                }
            });
    }

    private function columnaTipoTramite(): Column
    {
        return Column::make('Tipo de trámite', 'id_certificado')
            ->format(fn ($valor, $fila) => $fila->certificado?->tipoCertificado?->nombre ?: 'Sin tipo')
            ->searchable(function (Builder $query, string $search) {
                $query->orWhereHas('certificado.tipoCertificado', function (Builder $consulta) use ($search) {
                    $consulta->where('nombre', 'like', '%' . $search . '%');
                });
            });
    }

    /** Evita que los nombres extensos estiren las filas y conserva el texto completo en el tooltip. */
    private function columnaTipoTramiteCompacta(): Column
    {
        return Column::make('Tipo de trámite', 'id_certificado')
            // label() recibe primero el modelo de la fila y luego la columna.
            ->label(function ($fila) {
                $nombre = $fila->certificado?->tipoCertificado?->nombre ?: 'Sin tipo';

                return '<span title="' . e($nombre) . '" aria-label="' . e($nombre) . '"'
                    . ' style="display:block;max-width:185px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;line-height:1.25">'
                    . e($nombre)
                    . '</span>';
            })
            ->html()
            ->searchable(function (Builder $consulta, string $busqueda) {
                $consulta->orWhereHas('certificado.tipoCertificado', function (Builder $tipo) use ($busqueda) {
                    $tipo->where('nombre', 'like', '%' . $busqueda . '%');
                });
            });
    }

    private function columnaBeneficiario(): Column
    {
        return Column::make('Beneficiario', 'id_certificado')
            ->format(fn ($valor, $fila) => $this->nombrePersona($fila->certificado?->beneficiario, 'Sin beneficiario'))
            ->searchable(function (Builder $query, string $search) {
                $this->buscarPersonaRelacionada($query, 'beneficiario', $search);
            });
    }

    private function columnaTramitador(): Column
    {
        return Column::make('Tramitador', 'id_certificado')
            ->format(fn ($valor, $fila) => $this->nombrePersona($fila->certificado?->tramitador, 'Sin tramitador'))
            ->searchable(function (Builder $query, string $search) {
                $this->buscarPersonaRelacionada($query, 'tramitador', $search);
            });
    }

    // En la bandeja de atención también se aclara cómo representa a la empresa beneficiaria.
    private function columnaTramitadorConRelacion(): Column
    {
        return Column::make('Gestionado por', 'id_certificado')
            ->label(fn ($fila) => $this->htmlTramitadorConRelacion($fila))
            ->html()
            ->searchable(function (Builder $query, string $search) {
                $this->buscarPersonaRelacionada($query, 'tramitador', $search);
            });
    }

    // Para la bandeja de atención se muestra la fecha del seguimiento y la hora real de creación.
    private function columnaFechaHoraInicio(): Column
    {
        return Column::make('Fecha y hora', 'created_at')
            ->format(fn ($valor, $fila) => $this->fechaInicioConHora($fila))
            ->sortable();
    }

    private function columnaFechaHora(): Column
    {
        return Column::make('Inicio del trámite', 'created_at')
            ->format(function ($valor) {
                if (! $valor) {
                    return 'Sin fecha';
                }

                $inicio = Carbon::parse($valor);

                return '<div style="white-space:nowrap;line-height:1.6;font-variant-numeric:tabular-nums">'
                    . '<div><span style="color:#64748b">Hora:</span> <strong style="font-weight:600">' . $inicio->format('H:i') . '</strong></div>'
                    . '<div><span style="color:#64748b">Fecha:</span> ' . $inicio->format('d/m/Y') . '</div>'
                    . '</div>';
            })
            ->html()
            ->sortable();
    }

    private function columnaFechasTramite(): Column
    {
        return Column::make('Inicio / finalización', 'fecha_inicio')
            ->label(fn ($fila) => $this->htmlFechasTramite($fila))
            ->html()
            // Ordena por la fecha de cierre que se muestra en esta bandeja.
            ->sortable(function (Builder $consulta, string $direccion) {
                $direccion = $direccion === 'asc' ? 'asc' : 'desc';

                // El orden elegido por fecha reemplaza el orden inicial de la consulta.
                return $consulta->reorder()
                    ->orderBy(DB::raw($this->sqlFechaFinalizacion()), $direccion)
                    ->orderBy('seguimientos.id', $direccion);
            })
            ->setSortingPillTitle('Fecha de finalización')
            ->setSortingPillDirections('Más antiguos', 'Más recientes');
    }

    private function columnaUsuarioActualTramite(): Column
    {
        return Column::make('Usuario actual')
            ->label(fn ($fila) => $this->htmlUsuarioActualTramite($fila))
            ->html();
    }

    private function columnaFechaUsuarioActual(): Column
    {
        return Column::make('Asignado desde')
            ->label(fn ($fila) => $this->fechaMovimientoActual($fila))
            ->sortable();
    }

    /** Usa un encabezado corto solo en finalizados; el dato sigue indicando cumplidos/total. */
    private function columnaRequisitosCumplidosCompacta(): Column
    {
        return Column::make('Req. cumplidos')
            ->label(fn ($fila) => $this->htmlRequisitosCumplidos($fila))
            ->html();
    }

    private function columnaUltimoUsuario(): Column
    {
        return Column::make('Último usuario')
            ->label(fn ($fila) => $this->htmlUltimoUsuario($fila))
            ->html();
    }

    private function columnaDerivadoPor(): Column
    {
        return Column::make('Derivado por')
            ->label(fn ($fila) => $this->htmlDerivadoPor($fila))
            ->html();
    }

    private function columnaReferencia(): Column
    {
        return Column::make('Referencia')
            ->label(function ($fila) {
                $referencia = $this->movimientoActivoParaUsuario($fila)?->referencia;

                return '<span class="block min-w-[180px] whitespace-normal text-sm font-semibold leading-5 text-slate-700">'
                    . e($referencia ?: 'Sin referencia')
                    . '</span>';
            })
            ->html();
    }

    private function columnaEstado(): Column
    {
        return Column::make('Estado', 'estado')
            ->format(function ($valor, $fila) {
                $estado = $fila->certificado?->estado ?? $valor;

                return $this->chipEstadoTramite($estado);
            })
            ->html()
            // El estado visible pertenece al certificado, no al movimiento de seguimiento.
            ->sortable(function (Builder $consulta, string $direccion) {
                $direccion = $direccion === 'asc' ? 'asc' : 'desc';
                $estadoCertificado = DB::table('certificados as estado_certificado')
                    ->select('estado_certificado.estado')
                    ->whereColumn('estado_certificado.id', 'seguimientos.id_certificado')
                    ->limit(1);

                // El estado visible reemplaza el orden inicial de la consulta.
                return $consulta->reorder()
                    ->orderBy($estadoCertificado, $direccion)
                    ->orderBy('seguimientos.id', $direccion);
            });
    }

    private function columnaAcciones(): Column
    {
        return Column::make('Acciones')
            ->label(function ($fila) {
                if (!$fila->certificado) {
                    return '';
                }

                return view($this->vistaAccionesBandeja(), [
                    'seguimiento' => $fila,
                    'bandeja' => $this->bandeja,
                ]);
            })
            ->html();
    }

    /*
    |--------------------------------------------------------------------------
    | Botones de acción por pantalla
    |--------------------------------------------------------------------------
    */

    // Cada opción del menú tiene su propio archivo de botones.
    private function vistaAccionesBandeja(): string
    {
        return match ($this->bandeja) {
            'enviadas' => 'seguimientos_certificados.mis_tramites_beneficiario.acciones',
            'registrados' => 'seguimientos_certificados.tramites_registrados_funcionario.acciones',
            'recibidas' => 'seguimientos_certificados.tramites_atender.acciones',
            'todos' => 'seguimientos_certificados.seguimiento_tramite.acciones',
            'finalizados' => 'seguimientos_certificados.tramites_finalizados.acciones',
            default => '',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Filtros por bandeja
    |--------------------------------------------------------------------------
    */

    // Mis tramites incluye la solicitud propia y las empresas donde la cuenta tiene un vinculo activo.
    // La misma regla autoriza a representantes legales y tramitadores.
    private function filtrarSolicitudesEnviadas(Builder $query): Builder
    {
        $usuario = auth()->user()?->loadMissing('persona');
        $relacionesEmpresariales = $usuario?->relacionesEmpresarialesParaTramites() ?? collect();
        $idsBeneficiarios = ($relacionesEmpresariales->isNotEmpty()
            ? $relacionesEmpresariales->pluck('empresa.id_persona')
            : collect([$usuario?->persona?->id]))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $soloIniciadosPorTramitador = $relacionesEmpresariales->isNotEmpty()
            && $relacionesEmpresariales->every(fn ($relacion) => $relacion->rol?->slug === 'tramitador');

        return $query->whereHas('certificado', fn (Builder $certificado) => $certificado
            ->whereIn('id_persona_beneficiario', $idsBeneficiarios)
            ->when($soloIniciadosPorTramitador, fn (Builder $consulta) => $consulta
                ->where(fn (Builder $propios) => $propios
                    ->where('id_usuario_registro', $usuario->id)
                    ->orWhereHas('seguimientos', fn (Builder $asignados) => $asignados->where('id_usuario_siguiente', $usuario->id)))));
    }

    // Incluye lo que registró el usuario y los demás trámites de sus áreas autorizadas.
    private function filtrarTramitesRegistradosPorArea(Builder $query): Builder
    {
        $usuario = auth()->user();

        if (! $usuario) {
            return $query->whereRaw('1 = 0');
        }

        $idsAreas = app(AccesoAreasFuncionarioService::class)->idsAreasVisibles($usuario);

        // Administradores conservan el acceso global de esta bandeja.
        if ($idsAreas === null) {
            return $query;
        }

        return $query->where(function (Builder $visibles) use ($usuario, $idsAreas) {
            // El funcionario puede seguir viendo los trámites que registró aunque
            // el tipo de certificado no pertenezca a sus áreas habituales.
            $visibles->whereHas('certificado', fn (Builder $certificado) =>
                $certificado->where('id_usuario_registro', $usuario->id));

            // Los demás trámites siguen limitados a las áreas autorizadas.
            if ($idsAreas !== []) {
                $visibles->orWhereHas('certificado.tipoCertificado', fn (Builder $tipo) =>
                    $tipo->whereIn('id_area', $idsAreas));
            }
        });
    }

    // Trámites para atender: muestra la asignación abierta más reciente dirigida al usuario actual.
    private function filtrarSolicitudesRecibidas(Builder $query): Builder
    {
        return $query->whereHas('certificado.seguimientos', function (Builder $consulta) {
            $consulta->where('id_usuario_siguiente', auth()->id())
                ->whereNull('fecha_derivacion')
                ->whereRaw(
                    'seguimientos.id = ('
                        . 'SELECT MAX(asignacion_actual.id) FROM seguimientos AS asignacion_actual'
                        . ' WHERE asignacion_actual.id_certificado = certificados.id'
                        . ' AND asignacion_actual.id_usuario_siguiente IS NOT NULL'
                        . ' AND asignacion_actual.fecha_derivacion IS NULL'
                        . ' AND asignacion_actual.deleted_at IS NULL)'
                );
        });
    }

    // Seguimiento de Trámites:
    // Solo usuarios internos autorizados pueden consultar todo el flujo.
    private function filtrarTodosLosTramites(Builder $query): Builder
    {
        if (!$this->usuarioPuedeConsultarTodosLosTramites()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->latest('id');
    }

    // Trámites finalizados:
    // Muestra trámites cerrados que todavía no tienen un documento vigente.
    // Al anular todas sus emisiones, vuelve a aparecer para permitir reemitirlo.
    private function filtrarTramitesFinalizados(Builder $query): Builder
    {
        if (!$this->usuarioPuedeConsultarTodosLosTramites()) {
            return $query->whereRaw('1 = 0');
        }

        $query = $query
            ->whereHas('certificado', function (Builder $consulta) {
                $consulta->whereIn('estado', ['APROBADO', 'EMITIDO'])
                    ->orWhereHas('seguimientos', fn (Builder $movimiento) => $movimiento->where('estado', 'FINALIZADO'));
            })
            // EMITIDO y VENCIDO representan documentos oficiales no anulados.
            // Si existe cualquiera, el trámite queda visible en Certificados emitidos.
            ->whereDoesntHave('certificado.emisiones', fn (Builder $emision) =>
                $emision->whereIn('estado', ['EMITIDO', 'VENCIDO']));

        $query = $this->filtrarPorAreasResponsables($query);

        // Predeterminado: fecha de finalización más reciente primero; el ID desempata descendentemente.
        return $query
            ->orderBy(DB::raw($this->sqlFechaFinalizacion()), 'desc')
            ->orderBy('seguimientos.id', 'desc');
    }

    private function filtrarPorAreasResponsables(Builder $query): Builder
    {
        $idsAreas = app(AccesoAreasFuncionarioService::class)->idsAreasVisibles(auth()->user());

        if ($idsAreas === null) {
            return $query;
        }

        if ($idsAreas === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('certificado.tipoCertificado', fn (Builder $tipo) =>
            $tipo->whereIn('id_area', $idsAreas));
    }

    private function usuarioPuedeConsultarTodosLosTramites(): bool
    {
        $usuario = auth()->user();
        $usuario?->loadMissing('funcionario.cargos');

        return (bool) $usuario
            && (
                $usuario->tieneRol('administrador')
                || $usuario->tieneRol('funcionario')
                || $this->usuarioInternoActivo($usuario)
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers de presentación
    |--------------------------------------------------------------------------
    */

    private function chipEstadoTramite(?string $estado): string
    {
        $clase = Certificado::claseEstadoCertificado($estado);
        $texto = Certificado::textoEstadoCertificado($estado);

        return '<span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-black leading-none ' . $clase . '">'
            . e($texto)
            . '</span>';
    }

    private function htmlRequisitosCumplidos(Seguimiento $seguimiento): string
    {
        $requisitos = $seguimiento->certificado?->certificadoRequisitos;

        if (!$requisitos || $requisitos->isEmpty()) {
            return '<span class="text-slate-500" title="Este certificado no tiene requisitos configurados">Sin requisitos</span>';
        }

        $cumplidos = $requisitos->where('cumple', 'SI')->count();
        $total = $requisitos->count();
        $descripcion = $cumplidos . ' de ' . $total . ' requisitos cumplidos';

        return '<span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-black text-emerald-700"'
            . ' title="' . e($descripcion) . '" aria-label="' . e($descripcion) . '">'
            . e($cumplidos . '/' . $total)
            . '</span>';
    }

    private function htmlFechasTramite(Seguimiento $seguimiento): string
    {
        $fechaInicio = $seguimiento->fecha_inicio ?: $seguimiento->created_at;
        $fechaFinal = $this->ultimoMovimiento($seguimiento)?->fecha_final;

        $mostrarFecha = function ($fecha): string {
            if (!$fecha) {
                return '<span>Sin fecha</span>';
            }

            $fecha = Carbon::parse($fecha);

            return '<span style="font-weight:700;font-variant-numeric:tabular-nums">' . e($fecha->format('H:i')) . '</span>'
                . '<span aria-hidden="true" style="color:#94a3b8;text-align:center">|</span>'
                . '<span style="font-variant-numeric:tabular-nums">' . e($fecha->format('d/m/Y')) . '</span>';
        };

        $estiloFila = 'display:grid;grid-template-columns:36px 35px 5px auto;column-gap:4px;align-items:center;white-space:nowrap';

        return '<div style="display:inline-grid;row-gap:2px;font-size:13px;line-height:20px;color:#334155">'
            . '<div style="' . $estiloFila . '"><span style="font-weight:600">Inicio:</span>' . $mostrarFecha($fechaInicio) . '</div>'
            . '<div style="' . $estiloFila . '"><span style="font-weight:600">Fin:</span>' . $mostrarFecha($fechaFinal) . '</div>'
            . '</div>';
    }

    private function htmlUsuarioActualTramite(Seguimiento $seguimiento): string
    {
        $movimiento = $this->movimientoActualDelTramite($seguimiento);

        return $this->htmlUsuarioFuncionario(
            $movimiento?->usuarioSiguiente ?: $movimiento?->usuarioOrigen,
            'Sin usuario actual',
            $seguimiento
        );
    }

    private function htmlUltimoUsuario(Seguimiento $seguimiento): string
    {
        $ultimoMovimiento = $this->ultimoMovimiento($seguimiento);

        return $this->htmlUsuarioFuncionario(
            $ultimoMovimiento?->usuarioSiguiente ?: $ultimoMovimiento?->usuarioOrigen,
            'Sin usuario'
        );
    }

    private function htmlDerivadoPor(Seguimiento $seguimiento): string
    {
        return $this->htmlUsuarioFuncionario(
            $this->movimientoActivoParaUsuario($seguimiento)?->usuarioOrigen,
            'Sin origen'
        );
    }

    private function htmlTramitadorConRelacion(Seguimiento $seguimiento): string
    {
        $gestor = $seguimiento->certificado
            ? app(\App\Services\GestionTramitadoresService::class)->gestorActual($seguimiento->certificado)
            : ['persona' => null, 'tipo' => 'Sin gestor externo autorizado'];
        $nombre = $this->nombrePersona($gestor['persona'], 'Sin gestor asignado');
        $tipoRelacion = $gestor['tipo'];

        return '<div class="min-w-[160px] leading-5">'
            . '<strong class="block whitespace-normal text-slate-800">' . e($nombre) . '</strong>'
            . '<div class="text-xs font-semibold text-emerald-700"' . '>' . e($tipoRelacion) . '</div>'
            . '</div>';
    }

    private function htmlUsuarioFuncionario($usuario, string $textoVacio, ?Seguimiento $contexto = null): string
    {
        if (!$usuario) {
            return '<span class="text-slate-500">' . e($textoVacio) . '</span>';
        }

        $funcionario = $usuario->funcionario;
        $nombreFuncionario = $funcionario
            ? trim(implode(' ', array_filter([
                $funcionario->nombres,
                $funcionario->apellido_paterno,
                $funcionario->apellido_materno,
            ])))
            : '';

        if ($funcionario) {
            $cargo = $funcionario->cargos?->pluck('nombre')->filter()->first() ?: 'Sin cargo';

            return '<div class="min-w-[160px]">'
                . '<strong class="text-slate-800">' . e($nombreFuncionario ?: ($usuario->email ?: 'Sin funcionario')) . '</strong>'
                . '<div class="text-xs font-semibold text-slate-500"' . ($contexto ? ' style="color:#2563eb"' : '') . '>' . e($cargo) . '</div>'
                . '</div>';
        }

        $nombrePersona = $this->nombrePersona($usuario->persona, $usuario->name ?: 'Sin usuario');
        $detalleUsuario = $usuario->roles?->pluck('name')->filter()->unique()->implode(', ') ?: 'Sin rol';
        if ($contexto) {
            $persona = $usuario->persona;
            $empresa = $contexto->certificado?->beneficiario?->empresa;

            if ($empresa && $persona?->natural) {
                $relaciones = $empresa->responsables->filter(fn ($relacion) =>
                    (int) $relacion->id_persona === (int) $persona->id
                    && $this->estadoActivo($relacion->estado)
                    && $this->estadoActivo($relacion->rol?->estado));

                $detalleUsuario = match (true) {
                    $relaciones->contains(fn ($relacion) => $relacion->rol?->slug === 'solicitante') => 'Representante legal',
                    $relaciones->contains(fn ($relacion) => $relacion->rol?->slug === 'tramitador') => 'Tramitador',
                    $empresa->responsables->contains(fn ($relacion) => (int) $relacion->id_persona === (int) $persona->id
                        && (filled($relacion->fecha_baja) || (string) $relacion->estado === 'INACTIVO')
                        && $relacion->rol?->slug === 'tramitador') => 'Ex-Tramitador',
                    $empresa->responsables->contains(fn ($relacion) => (int) $relacion->id_persona === (int) $persona->id
                        && (filled($relacion->fecha_baja) || (string) $relacion->estado === 'INACTIVO')
                        && $relacion->rol?->slug === 'solicitante') => 'Ex-representante legal',
                    default => 'Relación con la empresa no identificada',
                };
            } elseif ($persona?->natural) {
                $detalleUsuario = (int) $persona->id === (int) $contexto->certificado?->id_persona_beneficiario
                    ? 'Persona natural'
                    : 'Tramitador de persona natural';
            } elseif ($persona?->empresa) {
                $detalleUsuario = 'Empresa';
            }
        }

        return '<div class="min-w-[160px]">'
            . '<strong class="text-slate-800">' . e($nombrePersona) . '</strong>'
            . '<div class="text-xs font-semibold text-slate-500"' . ($contexto ? ' style="color:#2563eb"' : '') . '>' . e($detalleUsuario) . '</div>'
            . '</div>';
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers de datos
    |--------------------------------------------------------------------------
    */

    private function ultimoMovimiento(Seguimiento $seguimiento): ?Seguimiento
    {
        return $seguimiento->certificado?->seguimientos?->sortByDesc('id')->first();
    }

    private function movimientoActualDelTramite(Seguimiento $seguimiento): ?Seguimiento
    {
        $movimientoActivo = $seguimiento->certificado?->seguimientos
            ?->filter(fn ($movimiento) => $movimiento->id_usuario_siguiente && !$movimiento->fecha_derivacion)
            ->sortByDesc('id')
            ->first();

        return $movimientoActivo ?: $this->ultimoMovimiento($seguimiento);
    }

    private function fechaMovimientoActual(Seguimiento $seguimiento): string
    {
        $movimiento = $this->movimientoActualDelTramite($seguimiento);

        return $this->formatearFechaHora($movimiento?->fecha_inicio ?: $movimiento?->created_at);
    }

    private function fechaInicioConHora(Seguimiento $seguimiento): string
    {
        $fecha = $seguimiento->fecha_inicio ?: $seguimiento->created_at;

        if (!$fecha) {
            return 'Sin fecha';
        }

        return $this->formatearFechaHora($fecha);
    }

    private function movimientoActivoParaUsuario(Seguimiento $seguimiento): ?Seguimiento
    {
        $movimientoActivo = $seguimiento->certificado?->seguimientos
            ?->filter(fn ($movimiento) => (int) $movimiento->id_usuario_siguiente === (int) auth()->id()
                && !$movimiento->fecha_derivacion)
            ->sortByDesc('id')
            ->first();

        return $movimientoActivo ?: $this->ultimoMovimiento($seguimiento);
    }

    private function formatearFechaHora($fecha): string
    {
        return $fecha ? Carbon::parse($fecha)->format('d/m/Y H:i') : 'Sin fecha';
    }

    private function nombrePersona(?Persona $persona, string $textoVacio): string
    {
        if (!$persona) {
            return $textoVacio;
        }

        if ($persona->empresa) {
            return $persona->empresa->razon_social ?: $textoVacio;
        }

        if ($persona->natural) {
            $nombreCompleto = trim(implode(' ', array_filter([
                $persona->natural->nombres,
                $persona->natural->apellido_paterno,
                $persona->natural->apellido_materno,
            ])));

            return $nombreCompleto ?: $textoVacio;
        }

        return 'Persona #' . $persona->id;
    }

    private function tipoRelacionDelTramitador(Seguimiento $seguimiento): string
    {
        $certificado = $seguimiento->certificado;
        $empresaBeneficiaria = $certificado?->beneficiario?->empresa;
        $idTramitador = $certificado?->tramitador?->id;

        if (!$idTramitador) {
            return 'Sin tramitador asignado';
        }

        if (! $empresaBeneficiaria) {
            return (int) $idTramitador === (int) $certificado?->id_persona_beneficiario
                ? 'Persona natural'
                : 'Tramitador de persona natural';
        }

        $esRepresentanteLegal = $empresaBeneficiaria->responsables->contains(function ($responsable) use ($idTramitador) {
            return (int) $responsable->id_persona === (int) $idTramitador
                && $this->estadoActivo($responsable->estado)
                && $responsable->rol?->slug === 'solicitante'
                && $this->estadoActivo($responsable->rol?->estado);
        });

        if ($esRepresentanteLegal) {
            return 'Representante legal';
        }

        $relaciones = $empresaBeneficiaria->responsables->where('id_persona', $idTramitador);
        if ($relaciones->contains(fn ($relacion) => $this->estadoActivo($relacion->estado)
            && $relacion->rol?->slug === 'tramitador')) {
            return 'Tramitador';
        }
        if ($relaciones->contains(fn ($relacion) => (filled($relacion->fecha_baja) || (string) $relacion->estado === 'INACTIVO')
            && $relacion->rol?->slug === 'tramitador')) {
            return 'Ex-Tramitador';
        }
        if ($relaciones->contains(fn ($relacion) => (filled($relacion->fecha_baja) || (string) $relacion->estado === 'INACTIVO')
            && $relacion->rol?->slug === 'solicitante')) {
            return 'Ex-representante legal';
        }

        return 'Relación con la empresa no identificada';
    }

    private function buscarPersonaRelacionada(Builder $query, string $relacion, string $search): void
    {
        $query->orWhereHas('certificado.' . $relacion . '.empresa', function (Builder $consulta) use ($search) {
            $consulta->where('razon_social', 'like', '%' . $search . '%');
        })
            ->orWhereHas('certificado.' . $relacion . '.natural', function (Builder $consulta) use ($search) {
                $consulta->where('nombres', 'like', '%' . $search . '%')
                    ->orWhere('apellido_paterno', 'like', '%' . $search . '%')
                    ->orWhere('apellido_materno', 'like', '%' . $search . '%');
            });
    }

    // Acepta los dos formatos usados en el sistema: 1 y ACTIVO.
    private function estadoActivo($estado): bool
    {
        return in_array((string) $estado, ['1', 'ACTIVO'], true);
    }

    // Reglas para identificar funcionarios internos que pueden consultar la bandeja general.
    private function usuarioInternoActivo($usuario): bool
    {
        return $this->estadoActivo($usuario?->estado)
            && (bool) $usuario?->funcionario
            && $usuario->funcionario->cargos->contains(fn ($cargo) => $this->estadoActivo($cargo->estado));
    }
}
