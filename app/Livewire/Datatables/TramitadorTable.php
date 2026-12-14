<?php

namespace App\Livewire\Datatables;

use App\Models\Responsable;
use App\Models\Seguimiento;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;

class TramitadorTable extends DataTableComponent
{
    protected $model = Responsable::class;

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        // Muestra primero los tramitadores registrados recientemente.
        $this->setDefaultSort('id', 'desc');
    }

    public function builder(): Builder
    {
        $empresa = auth()->user()?->empresaDeAccesoActiva();
        $esValidadorInso = ! $empresa
            && (auth()->user()?->puede('tramitadores.validar') ?? false);
        $esSqlite = (new Responsable())->getConnection()->getDriverName() === 'sqlite';
        $nombreTramitadorSql = $esSqlite
            ? "TRIM(COALESCE(naturals.nombres, '') || ' ' || COALESCE(naturals.apellido_paterno, '') || ' ' || COALESCE(naturals.apellido_materno, ''))"
            : "TRIM(CONCAT_WS(' ', naturals.nombres, naturals.apellido_paterno, naturals.apellido_materno))";
        $detalleTramitesSql = $esSqlite
            ? "json_group_array(json_object('codigo', certificados.id, 'nombre', tipos_certificados.nombre))"
            : "JSON_ARRAYAGG(JSON_OBJECT('codigo', certificados.id, 'nombre', tipos_certificados.nombre))";

        return Responsable::query()
            ->select('responsables.*')
            // Datos calculados para ordenar y buscar sin cargar texto repetido en responsables.
            ->selectRaw("empresas.razon_social as nombre_empresa")
            ->selectRaw("personas_empresa.nit as nit_empresa")
            ->selectRaw("personas.correo as correo_tramitador")
            ->selectRaw("naturals.ci as ci_tramitador")
            ->selectRaw($nombreTramitadorSql.' as nombre_tramitador')
            ->selectSub(
                Seguimiento::query()
                    ->selectRaw('COUNT(DISTINCT certificados.id)')
                    ->join('certificados', 'seguimientos.id_certificado', '=', 'certificados.id')
                    ->whereColumn('seguimientos.id_usuario_siguiente', 'personas.id_usuario')
                    ->whereIn('seguimientos.estado', Seguimiento::ESTADOS_MOVIMIENTO_ABIERTO)
                    ->whereNull('seguimientos.fecha_derivacion')
                    ->where('certificados.estado', 'OBSERVADO')
                    ->whereColumn('certificados.id_persona_beneficiario', 'empresas.id_persona')
                    ->whereNull('certificados.deleted_at'),
                'tramites_pendientes'
            )
            ->selectSub(
                Seguimiento::query()
                    ->selectRaw($detalleTramitesSql)
                    ->join('certificados', 'seguimientos.id_certificado', '=', 'certificados.id')
                    ->leftJoin('tipos_certificados', 'certificados.id_tipo_certificado', '=', 'tipos_certificados.id')
                    ->whereColumn('seguimientos.id_usuario_siguiente', 'personas.id_usuario')
                    ->whereIn('seguimientos.estado', Seguimiento::ESTADOS_MOVIMIENTO_ABIERTO)
                    ->whereNull('seguimientos.fecha_derivacion')
                    ->where('certificados.estado', 'OBSERVADO')
                    ->whereColumn('certificados.id_persona_beneficiario', 'empresas.id_persona')
                    ->whereNull('certificados.deleted_at'),
                'detalle_tramites_pendientes'
            )
            ->join('roles', 'responsables.id_rol', '=', 'roles.id')
            ->leftJoin('empresas', 'responsables.id_empresa', '=', 'empresas.id')
            ->leftJoin('personas as personas_empresa', 'empresas.id_persona', '=', 'personas_empresa.id')
            ->leftJoin('personas', 'responsables.id_persona', '=', 'personas.id')
            ->leftJoin('naturals', 'personas.id', '=', 'naturals.id_persona')
            // Solo se listan responsables cuyo rol corresponde a tramitador.
            ->where(function (Builder $query) {
                $query->where('roles.slug', 'tramitador')
                    ->orWhere('roles.name', 'like', '%TRAMITADOR%');
            })
            // Los datos históricos duplicados se conservan, pero solo se muestra la relación más reciente.
            ->whereRaw('responsables.id = (
                SELECT MAX(relacion_actual.id)
                FROM responsables AS relacion_actual
                WHERE relacion_actual.id_empresa = responsables.id_empresa
                  AND relacion_actual.id_persona = responsables.id_persona
                  AND relacion_actual.id_rol = responsables.id_rol
                  AND relacion_actual.deleted_at IS NULL
            )')
            ->when(
                $empresa,
                fn (Builder $query) => $query->where('responsables.id_empresa', $empresa->id),
                fn (Builder $query) => $esValidadorInso ? $query : $query->whereRaw('1 = 0')
            )
            ->with([
                'empresa.persona',
                'persona.natural',
                'persona.telefonos',
                'rol',
            ]);
    }

    public function columns(): array
    {
        return [
            Column::make('Id', 'id')
                ->sortable(),

            Column::make('Empresa', 'id_empresa')
                ->format(fn ($valorIdEmpresa, Responsable $fila) => $fila->nombre_empresa ?: 'Sin empresa')
                ->sortable(fn (Builder $query, string $direction) => $query->orderBy('empresas.razon_social', $direction))
                ->searchable(function (Builder $query, string $searchTerm) {
                    $query->orWhere('empresas.razon_social', 'like', "%{$searchTerm}%")
                        ->orWhere('personas_empresa.nit', 'like', "%{$searchTerm}%");
                }),

            Column::make('NIT', 'id_empresa')
                ->format(fn ($valorIdEmpresa, Responsable $fila) => $fila->nit_empresa ?: 'Sin NIT')
                ->sortable(fn (Builder $query, string $direction) => $query->orderBy('personas_empresa.nit', $direction)),

            Column::make('Tramitador', 'id_persona')
                ->format(fn ($valorIdPersona, Responsable $fila) => $fila->nombre_tramitador ?: 'Sin nombre')
                ->sortable(function (Builder $query, string $direction) {
                    return $query
                        ->orderBy('naturals.nombres', $direction)
                        ->orderBy('naturals.apellido_paterno', $direction)
                        ->orderBy('naturals.apellido_materno', $direction);
                })
                ->searchable(function (Builder $query, string $searchTerm) {
                    $query->orWhere('naturals.nombres', 'like', "%{$searchTerm}%")
                        ->orWhere('naturals.apellido_paterno', 'like', "%{$searchTerm}%")
                        ->orWhere('naturals.apellido_materno', 'like', "%{$searchTerm}%")
                        ->orWhere('naturals.ci', 'like', "%{$searchTerm}%");
                }),

            Column::make('CI', 'id_persona')
                ->format(fn ($valorIdPersona, Responsable $fila) => $fila->ci_tramitador ?: 'Sin CI')
                ->sortable(fn (Builder $query, string $direction) => $query->orderBy('naturals.ci', $direction)),

            Column::make('Fecha registro', 'fecha_registro')
                ->format(fn ($fecha) => $fecha
                    ? \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y H:i')
                    : 'Sin fecha')
                ->sortable(),

            Column::make('Estado', 'estado')
                ->label(function (Responsable $fila) {
                    return view('tablas.chip_estado', [
                        'estado' => $fila->estado ?: 'ACTIVO',
                    ]);
                })
                ->html()
                ->sortable(),

            Column::make('Acciones')
                ->label(function ($fila) {
                    return view('tramitadores.accion', ['tramitador' => $fila]);
                })
                ->html(),
        ];
    }
}
