<?php

namespace App\Livewire\Datatables;

use App\Models\Area;
use App\Models\CertificadoEmitido;
use App\Models\TipoCertificado;
use App\Services\AccesoAreasFuncionarioService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;

/**
 * Bandeja documental: una fila representa un PDF emitido, no el trámite.
 * Así se conserva visible tanto una emisión vigente como una anulación o
 * reemisión posterior del mismo trámite o lote.
 */
class CertificadoEmitidoTable extends DataTableComponent
{
    protected $model = CertificadoEmitido::class;

    // Valores que el usuario está eligiendo antes de presionar Consultar.
    public ?string $areaFiltroPendiente = null;
    public ?string $tipoFiltroPendiente = null;
    public ?string $estadoFiltroPendiente = null;
    public ?string $fechaDesdePendiente = null;
    public ?string $fechaHastaPendiente = null;

    // El query de la tabla usa solo los filtros validados y aplicados.
    #[Locked]
    public array $filtrosAplicados = [];

    /** Aplica los filtros visibles de la franja superior y vuelve a la primera página. */
    public function aplicarFiltros(): void
    {
        // Normaliza las cajas vacías para que la validación las trate como opcionales.
        $this->areaFiltroPendiente = filled($this->areaFiltroPendiente) ? trim($this->areaFiltroPendiente) : null;
        $this->tipoFiltroPendiente = filled($this->tipoFiltroPendiente) ? trim($this->tipoFiltroPendiente) : null;
        $this->estadoFiltroPendiente = filled($this->estadoFiltroPendiente) ? trim($this->estadoFiltroPendiente) : null;
        $this->fechaDesdePendiente = filled($this->fechaDesdePendiente) ? trim($this->fechaDesdePendiente) : null;
        $this->fechaHastaPendiente = filled($this->fechaHastaPendiente) ? trim($this->fechaHastaPendiente) : null;

        $valores = $this->validate([
            'areaFiltroPendiente' => ['nullable', 'integer', 'min:1'],
            'tipoFiltroPendiente' => ['nullable', 'integer', 'min:1'],
            'estadoFiltroPendiente' => ['nullable', Rule::in(['EMITIDO', 'VENCIDO', 'ANULADO'])],
            'fechaDesdePendiente' => ['nullable', 'date_format:Y-m-d'],
            'fechaHastaPendiente' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if ($valores['fechaDesdePendiente'] && $valores['fechaHastaPendiente']
            && $valores['fechaDesdePendiente'] > $valores['fechaHastaPendiente']) {
            $this->addError('fechaHastaPendiente', 'La fecha hasta debe ser igual o posterior a la fecha desde.');
            return;
        }

        $this->resetValidation();
        $this->filtrosAplicados = [
            'area' => $valores['areaFiltroPendiente'],
            'tipo' => $valores['tipoFiltroPendiente'],
            'estado' => $valores['estadoFiltroPendiente'],
            'desde' => $valores['fechaDesdePendiente'],
            'hasta' => $valores['fechaHastaPendiente'],
        ];

        $this->resetPage();
    }

    /** Limpia los filtros del formulario y de la consulta. */
    public function limpiarFiltros(): void
    {
        $this->reset([
            'areaFiltroPendiente',
            'tipoFiltroPendiente',
            'estadoFiltroPendiente',
            'fechaDesdePendiente',
            'fechaHastaPendiente',
            'filtrosAplicados',
        ]);
        $this->resetValidation();
        $this->resetPage();
    }

    public function bulkActions(): array
    {
        return [
            'imprimirSeleccionados' => 'Imprimir certificados seleccionados (un PDF)',
            'descargarSeleccionados' => 'Descargar PDF seleccionados (ZIP)',
            'solicitarAnulacionSeleccionados' => 'Anular seleccionados (motivo común)',
        ];
    }

    /** Abre un único PDF con las emisiones que el usuario marcó en la tabla. */
    public function imprimirSeleccionados(): void
    {
        $ids = $this->idsSeleccionados();

        if ($ids === []) {
            $this->dispatch('certificados-lote-mensaje', tipo: 'error', mensaje: 'Seleccione al menos un certificado para imprimir.');
            return;
        }

        $this->redirect(route('certificados_emitidos_imprimir_seleccionados', ['emisiones' => $ids]), navigate: false);
    }

    public function descargarSeleccionados(): void
    {
        $ids = $this->idsSeleccionados();

        if ($ids === []) {
            $this->dispatch('certificados-lote-mensaje', tipo: 'error', mensaje: 'Seleccione al menos un certificado.');
            return;
        }

        $this->redirect(route('certificados_emitidos_descargar_lote', ['emisiones' => $ids]), navigate: false);
    }

    public function solicitarAnulacionSeleccionados(): void
    {
        if ($this->idsSeleccionados() === []) {
            $this->dispatch('certificados-lote-mensaje', tipo: 'error', mensaje: 'Seleccione al menos un certificado.');
            return;
        }

        $ids = $this->idsSeleccionados();
        $this->dispatch('certificados-solicitar-motivo-lote', emisiones: $ids, cantidad: count($ids));
    }

    private function idsSeleccionados(): array
    {
        return collect($this->getSelectedRows())
            ->map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT))
            ->filter(fn ($id) => $id !== false && $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setTableName('certificados_emitidos');
        // Mantiene los filtros visibles antes de la tabla, en lugar del menú desplegable.
        $this->setConfigurableArea('before-tools', [
            'certificados.emitir_certificado.filtros_emitidos',
            $this->opcionesFiltrosEmitidos(),
        ]);
        // Las columnas con label no se agregan automáticamente al SELECT de
        // Livewire Tables. Estos identificadores permiten cargar el trámite
        // relacionado y construir las rutas de cada emisión.
        $this->setAdditionalSelects([
            'certificados_emitidos.id as id',
            'certificados_emitidos.id_certificado as id_certificado',
            'certificados_emitidos.fecha_inicio as fecha_inicio',
            'certificados_emitidos.fecha_fin as fecha_fin',
            'certificados_emitidos.fecha_anulacion as fecha_anulacion',
            'certificados_emitidos.id_usuario_anulacion as id_usuario_anulacion',
            'certificados_emitidos.motivo_anulacion as motivo_anulacion',
        ]);

        $this->setComponentWrapperAttributes([
            'class' => 'certificados-emitidos-datatable',
        ]);

        $this->setTableWrapperAttributes([
            'class' => 'certificados-emitidos-table-shell overflow-x-auto rounded-lg border border-slate-200 bg-white',
            'default' => false,
        ]);

        $this->setTableAttributes([
            'class' => 'certificados-emitidos-table w-full table-fixed',
            'default' => false,
        ]);

        $this->setTheadAttributes([
            'class' => 'bg-slate-50',
            'default' => false,
        ]);

        $this->setTbodyAttributes([
            'class' => 'divide-y divide-slate-200 bg-white',
            'default' => false,
        ]);

        $this->setBulkActionsThAttributes([
            'class' => 'w-10 min-w-10 px-2 py-2 text-center',
            'data-column' => 'seleccion',
            'style' => 'width: 2.75rem; min-width: 2.75rem;',
            'default' => false,
        ]);

        $this->setBulkActionsTdAttributes([
            'class' => 'w-10 min-w-10 px-2 py-2 text-center align-middle',
            'data-column' => 'seleccion',
            'style' => 'width: 2.75rem; min-width: 2.75rem;',
            'default' => false,
        ]);

        $this->setBulkActionsThCheckboxAttributes([
            'class' => 'm-0 h-4 w-4 cursor-pointer rounded border-slate-300 text-teal-600 focus:ring-teal-500',
            'default' => false,
        ]);

        $this->setBulkActionsTdCheckboxAttributes([
            'class' => 'm-0 h-4 w-4 cursor-pointer rounded border-slate-300 text-teal-600 focus:ring-teal-500',
            'default' => false,
        ]);

        $this->setThAttributes(function (Column $column): array {
            [$identificador, $ancho] = $this->configuracionColumna($column->getTitle());

            return [
                'class' => 'px-3 py-2 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-500',
                'data-column' => $identificador,
                'style' => $ancho,
                'default' => false,
                'default-colors' => false,
                'default-styling' => false,
            ];
        });

        $this->setThSortButtonAttributes(fn (Column $column): array => [
            'class' => 'flex w-full items-center gap-1 truncate text-left text-[11px] font-semibold uppercase tracking-wide text-slate-500',
            'default' => false,
            'default-colors' => false,
            'default-styling' => false,
        ]);

        $this->setTdAttributes(function (Column $column): array {
            [$identificador, $ancho] = $this->configuracionColumna($column->getTitle());
            $datoCorto = in_array($column->getTitle(), [
                'N.º certificado',
                'Fecha de emisión',
                'Estado',
            ], true);

            // Los datos extensos deben conservarse completos. Se parten en
            // líneas dentro de su columna, en lugar de ocultarlos con "...".
            $presentacion = $datoCorto
                ? 'whitespace-nowrap'
                : 'whitespace-normal break-words leading-5';

            return [
                // Mantiene compactos todos los datos de la tabla de certificados emitidos.
                'class' => "px-2.5 py-1.5 align-middle text-[12px] text-slate-800 leading-4 {$presentacion}",
                'data-column' => $identificador,
                'data-label' => $column->getTitle(),
                'style' => $ancho,
                'default' => false,
            ];
        });
    }

    public function builder(): Builder
    {
        CertificadoEmitido::actualizarEstadosVencidos();

        $consulta = CertificadoEmitido::query()
            ->with([
                'certificado.tipoCertificado.area',
                'certificado.beneficiario.natural',
                'certificado.beneficiario.empresa',
                'certificadoRegistro.registro.producto',
                'usuarioAnulacion.funcionario',
            ]);

        if (! (auth()->user()?->puede('certificados.emitir') ?? false)) {
            return $consulta->whereRaw('1 = 0');
        }

        $idsAreas = app(AccesoAreasFuncionarioService::class)->idsAreasVisibles(auth()->user());

        if ($idsAreas !== null) {
            if ($idsAreas === []) {
                return $consulta->whereRaw('1 = 0');
            }

            $consulta->whereHas('certificado.tipoCertificado', fn (Builder $tipo) =>
                $tipo->whereIn('id_area', $idsAreas));
        }

        // El acceso al área sigue siendo obligatorio; los filtros visibles solo estrechan esa consulta.
        $filtros = $this->filtrosAplicados;
        if (filled($filtros['area'] ?? null)) {
            $consulta->whereHas('certificado.tipoCertificado', fn (Builder $tipo) =>
                $tipo->where('id_area', (int) $filtros['area']));
        }
        if (filled($filtros['tipo'] ?? null)) {
            $consulta->whereHas('certificado', fn (Builder $certificado) =>
                $certificado->where('id_tipo_certificado', (int) $filtros['tipo']));
        }
        if (in_array($filtros['estado'] ?? null, ['EMITIDO', 'VENCIDO', 'ANULADO'], true)) {
            $consulta->where('certificados_emitidos.estado', $filtros['estado']);
        }
        if (filled($filtros['desde'] ?? null)) {
            $consulta->whereDate('certificados_emitidos.fecha_emision', '>=', $filtros['desde']);
        }
        if (filled($filtros['hasta'] ?? null)) {
            $consulta->whereDate('certificados_emitidos.fecha_emision', '<=', $filtros['hasta']);
        }

        // Orden inicial silencioso: las emisiones nuevas primero; el ID desempata.
        // Los callbacks de ordenamiento de los encabezados reemplazan este criterio.
        return $consulta
            ->orderBy('certificados_emitidos.fecha_emision', 'desc')
            ->orderBy('certificados_emitidos.id', 'desc');
    }

    /** El selector horizontal usa opciones limitadas a las áreas del usuario. */
    private function opcionesFiltrosEmitidos(): array
    {
        $idsAreas = app(AccesoAreasFuncionarioService::class)->idsAreasVisibles(auth()->user());

        $consultaAreas = Area::query()
            ->where('estado', 1)
            ->orderBy('nombre');
        $consultaTipos = TipoCertificado::query()->orderBy('nombre');

        if ($idsAreas !== null) {
            $consultaAreas->whereIn('id', $idsAreas);
            $consultaTipos->whereIn('id_area', $idsAreas);
        }

        $areas = $consultaAreas->pluck('nombre', 'id')->all();
        $tipos = $consultaTipos->pluck('nombre', 'id')->all();
        $etiquetaTodasAreas = $idsAreas === null
            ? 'Todas las áreas'
            : ($areas === [] ? 'Sin áreas asignadas' : 'Todas mis áreas');

        return [
            'areas' => ['' => $etiquetaTodasAreas] + $areas,
            'tipos' => ['' => 'Todos los tipos'] + $tipos,
        ];
    }

    /** Ya no se usan los filtros plegados de la librería; la franja superior los reemplaza. */
    public function filters(): array
    {
        return [];
    }

    public function columns(): array
    {
        return [
            Column::make('N.º certificado', 'numero_certificado')
                ->searchable()
                ->sortable(function (Builder $consulta, string $direccion) {
                    $direccion = $direccion === 'asc' ? 'asc' : 'desc';
                    $numero = 'certificados_emitidos.numero_certificado';
                    $guiones = "LENGTH($numero) - LENGTH(REPLACE($numero, '-', ''))";
                    $prefijo = "CASE WHEN ($guiones) >= 3 THEN LEFT($numero, LENGTH($numero) - LENGTH(SUBSTRING_INDEX($numero, '-', -3)) - 1) ELSE '' END";
                    $anio = "CAST(SUBSTRING_INDEX(SUBSTRING_INDEX($numero, '-', -2), '-', 1) AS UNSIGNED)";
                    $mes = "CAST(SUBSTRING_INDEX(SUBSTRING_INDEX($numero, '-', -3), '-', 1) AS UNSIGNED)";
                    $correlativo = "CAST(SUBSTRING_INDEX($numero, '-', -1) AS UNSIGNED)";

                    // Ordena los segmentos numéricos como números, no como texto.
                    return $consulta->reorder()
                        ->orderByRaw("$prefijo $direccion")
                        ->orderByRaw("$anio $direccion")
                        ->orderByRaw("$mes $direccion")
                        ->orderByRaw("$correlativo $direccion")
                        ->orderBy('certificados_emitidos.id', $direccion);
                }),

            Column::make('Tipo de certificado')
                ->label(function (CertificadoEmitido $fila) {
                    $nombre = $fila->certificado?->tipoCertificado?->nombre ?: 'Sin tipo';

                    // Una línea compacta evita filas altas; el tooltip conserva el nombre completo.
                    return '<span title="'.e($nombre).'" aria-label="'.e($nombre).'"'
                        .' style="display:block;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;line-height:1.25">'
                        .e($nombre)
                        .'</span>';
                })
                ->html()
                ->searchable(function (Builder $consulta, string $busqueda) {
                    $consulta->orWhereHas('certificado.tipoCertificado', function (Builder $tipo) use ($busqueda) {
                        $tipo->where('nombre', 'like', '%'.$busqueda.'%');
                    });
                }),

            Column::make('Beneficiario')
                ->label(function (CertificadoEmitido $fila) {
                    $nombre = $this->nombreBeneficiario($fila);

                    return '<span class="line-clamp-2" title="'.e($nombre).'">'.e($nombre).'</span>';
                })
                ->html()
                ->searchable(function (Builder $consulta, string $busqueda) {
                    $consulta->orWhereHas('certificado.beneficiario.empresa', function (Builder $empresa) use ($busqueda) {
                        $empresa->where('razon_social', 'like', '%'.$busqueda.'%');
                    })->orWhereHas('certificado.beneficiario.natural', function (Builder $natural) use ($busqueda) {
                        $natural->where('nombres', 'like', '%'.$busqueda.'%')
                            ->orWhere('apellido_paterno', 'like', '%'.$busqueda.'%')
                            ->orWhere('apellido_materno', 'like', '%'.$busqueda.'%');
                    });
                }),

            Column::make('Área responsable')
                ->label(fn (CertificadoEmitido $fila) => $fila->certificado?->tipoCertificado?->area?->nombre ?: 'Sin área'),

            Column::make('Fecha de emisión', 'fecha_emision')
                ->format(fn ($fecha) => $fecha ? Carbon::parse($fecha)->format('d/m/Y H:i') : 'Sin fecha')
                ->sortable(function (Builder $consulta, string $direccion) {
                    $direccion = $direccion === 'asc' ? 'asc' : 'desc';

                    // Mantiene las emisiones más recientes primero por defecto.
                    // El ID desempata cuando varias emisiones comparten fecha y hora.
                    return $consulta->reorder()
                        ->orderBy('certificados_emitidos.fecha_emision', $direccion)
                        ->orderBy('certificados_emitidos.id', $direccion);
                })
                ->setSortingPillDirections('Más antiguas', 'Más recientes'),

            Column::make('Vigencia')
                ->label(function (CertificadoEmitido $fila) {
                    if ($fila->fecha_inicio && ! $fila->fecha_fin) {
                        return 'Indefinida';
                    }

                    return $fila->fecha_inicio && $fila->fecha_fin
                        ? $fila->fecha_inicio->format('d/m/Y').' al '.$fila->fecha_fin->format('d/m/Y')
                        : 'Sin vigencia';
                }),

            Column::make('Estado', 'estado')
                ->format(function (string $estado) {
                    $clase = match ($estado) {
                        'EMITIDO' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                        'VENCIDO' => 'border-amber-200 bg-amber-50 text-amber-700',
                        'ANULADO' => 'border-rose-200 bg-rose-50 text-rose-700',
                        default => 'border-slate-200 bg-slate-50 text-slate-700',
                    };

                    return '<span class="inline-flex rounded-full border px-2.5 py-1 text-[11px] font-bold leading-none '.$clase.'">'.e(ucfirst(mb_strtolower($estado))).'</span>';
                })
                ->html()
                ->sortable(function (Builder $consulta, string $direccion) {
                    $direccion = $direccion === 'asc' ? 'asc' : 'desc';

                    // El estado elegido pasa a ser el criterio principal;
                    // dentro de cada estado se conserva la emisión más reciente primero.
                    return $consulta->reorder()
                        ->orderBy('certificados_emitidos.estado', $direccion)
                        ->orderBy('certificados_emitidos.fecha_emision', 'desc')
                        ->orderBy('certificados_emitidos.id', 'desc');
                }),

            Column::make('Anulación')
                ->label(function (CertificadoEmitido $fila) {
                    if ($fila->estado !== 'ANULADO') {
                        return '—';
                    }

                    $funcionario = $fila->usuarioAnulacion?->funcionario;
                    $nombre = trim(implode(' ', array_filter([
                        $funcionario?->nombres,
                        $funcionario?->apellido_paterno,
                        $funcionario?->apellido_materno,
                    ]))) ?: ($fila->usuarioAnulacion?->name ?: 'Sin funcionario');
                    $fecha = $fila->fecha_anulacion?->format('d/m/Y H:i') ?: 'Sin fecha';
                    $motivo = e($fila->motivo_anulacion ?: 'Sin motivo registrado');

                    return '<div class="min-w-[150px] text-[11px] leading-4">'
                        .'<strong class="block text-rose-700">'.$fecha.'</strong>'
                        .'<span class="block truncate font-semibold text-slate-700" title="'.e($nombre).'">'.e($nombre).'</span>'
                        .'<span class="block line-clamp-1 text-slate-500" title="'.$motivo.'">'.$motivo.'</span>'
                        .'</div>';
                })
                ->html(),

            Column::make('Acciones')
                ->label(fn (CertificadoEmitido $fila) => view('certificados.emitir_certificado.accion', ['emision' => $fila]))
                ->html(),
        ];
    }

    private function nombreBeneficiario(CertificadoEmitido $emision): string
    {
        $persona = $emision->certificado?->beneficiario;

        if ($persona?->empresa) {
            return $persona->empresa->razon_social ?: 'Sin beneficiario';
        }

        $nombre = trim(implode(' ', array_filter([
            $persona?->natural?->nombres,
            $persona?->natural?->apellido_paterno,
            $persona?->natural?->apellido_materno,
        ])));

        return $nombre ?: 'Sin beneficiario';
    }

    /** @return array{string, string} */
    private function configuracionColumna(string $titulo): array
    {
        return match ($titulo) {
            'N.º certificado' => ['numero', 'width: 9rem; min-width: 9rem;'],
            'Tipo de certificado' => ['tipo', 'width: 11.5rem; min-width: 11.5rem;'],
            'Beneficiario' => ['beneficiario', 'width: 13rem; min-width: 13rem;'],
            'Área responsable' => ['area', 'width: 10rem; min-width: 10rem;'],
            'Fecha de emisión' => ['fecha', 'width: 9rem; min-width: 9rem;'],
            'Vigencia' => ['vigencia', 'width: 9.5rem; min-width: 9.5rem;'],
            'Estado' => ['estado', 'width: 6.5rem; min-width: 6.5rem; text-align: center;'],
            'Anulación' => ['anulacion', 'width: 11rem; min-width: 11rem;'],
            'Acciones' => ['acciones', 'width: 14rem; min-width: 14rem;'],
            default => ['general', ''],
        };
    }
}
