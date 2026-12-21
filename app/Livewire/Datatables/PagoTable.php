<?php

namespace App\Livewire\Datatables;

use App\Models\Persona;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\Pago;
use App\Models\PagoOpenBcb;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class PagoTable extends DataTableComponent
{
    protected $model = Pago::class;

    public string $vista = 'registrados';

    // Conserva la vista seleccionada al cargar la tabla Livewire.
    public function mount(string $vista = 'registrados'): void
    {
        $this->vista = $vista === 'qr' ? 'qr' : 'registrados';
    }

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setDefaultSort('id', 'desc');
    }

    // Carga las relaciones que se muestran en columnas para evitar consultas por cada fila.
    public function builder(): Builder
    {
        $consulta = Pago::query()
            ->with([
                'clientePersona.natural',
                'clientePersona.empresa',
                'certificados',
            ]);

        if ($this->vista === 'qr') {
            $consulta
                ->where('tipo_pago', 'QR')
                ->with([
                    'codigosQrOpenBcb' => fn ($consultaQr) => $consultaQr->orderByDesc('id'),
                ]);
        }

        return $consulta;
    }

    public function columns(): array
    {
        if ($this->vista === 'qr') {
            return $this->columnasPagosQr();
        }

        return $this->columnasPagosRegistrados();
    }

    // Define las columnas de la lista general de pagos.
    private function columnasPagosRegistrados(): array
    {
        return [
            Column::make('ID pago', 'id')
                ->sortable(),

            Column::make('Trámite')
                ->label(fn (Pago $fila) => view('pagos.tramite', [
                    'certificado' => $fila->certificados->first(),
                ])),

            Column::make('Beneficiario', 'id_cliente')
                ->format(fn ($valor, Pago $fila) => $this->nombrePersona($fila->clientePersona))
                ->sortable(),

            Column::make('Método', 'tipo_pago')
                ->format(fn ($valor) => Pago::TIPOS_PAGOS[$valor] ?? ($valor ?: 'Sin método'))
                ->sortable(),

            Column::make('Fecha pago', 'fecha')
                ->format(fn ($valor) => $this->fechaCorta($valor))
                ->sortable(),

            Column::make('Monto', 'monto')
                ->format(fn ($valor) => number_format((float) $valor, 2, ',', '.') . ' Bs.')
                ->sortable(),

            Column::make('Número de factura', 'factura')
                ->format(fn ($valor) => filled($valor) ? $valor : 'Sin factura')
                ->sortable()
                ->searchable(),

            Column::make('Estado', 'fecha_validacion')
                ->format(fn ($fechaValidacion) => $fechaValidacion ? 'Confirmado' : 'Pendiente'),

            Column::make('Acciones')
                ->label(fn (Pago $fila) => view('pagos.accion', [
                    'pago' => $fila,
                    'certificado' => $fila->certificados->first(),
                    'vista' => 'registrados',
                ])),
        ];
    }

    // Define las columnas específicas para revisar pagos mediante QR.
    private function columnasPagosQr(): array
    {
        return [
            Column::make('ID pago', 'id')
                ->sortable(),

            Column::make('Trámite')
                ->label(fn (Pago $fila) => view('pagos.tramite', [
                    'certificado' => $fila->certificados->first(),
                ])),

            Column::make('Beneficiario', 'id_cliente')
                ->format(fn ($valor, Pago $fila) => $this->nombrePersona($fila->clientePersona))
                ->sortable(),

            Column::make('Monto', 'monto')
                ->format(fn ($valor) => number_format((float) $valor, 2, ',', '.') . ' Bs.')
                ->sortable(),

            Column::make('Estado del pago', 'fecha_validacion')
                ->format(fn ($fechaValidacion) => $fechaValidacion ? 'Confirmado' : 'Pendiente'),

            Column::make('Estado del QR')
                ->label(fn (Pago $fila) => $this->estadoQr($fila)),

            Column::make('Vencimiento')
                ->label(fn (Pago $fila) => $this->fechaCorta($this->ultimoQr($fila)?->fecha_vencimiento)),

            Column::make('Acciones')
                ->label(fn (Pago $fila) => view('pagos.accion', [
                    'pago' => $fila,
                    'qr' => $this->ultimoQr($fila),
                    'certificado' => $fila->certificados->first(),
                    'vista' => 'qr',
                ])),
        ];
    }

    // Indica si el último QR del pago está vigente, vencido o ya se utilizó.
    private function estadoQr(Pago $pago): string
    {
        if ($pago->fecha_validacion) {
            return 'Utilizado';
        }

        $ultimoQr = $this->ultimoQr($pago);

        if (! $ultimoQr) {
            return 'Sin QR';
        }

        return $ultimoQr->estadoParaPago($pago);
    }

    // Devuelve el QR más reciente relacionado con el pago.
    private function ultimoQr(Pago $pago): ?PagoOpenBcb
    {
        return $pago->codigosQrOpenBcb->first();
    }

    // Devuelve una fecha corta para tablas; si no hay dato, no inventa estados.
    private function fechaCorta($fecha): string
    {
        return $fecha ? Carbon::parse($fecha)->format('d/m/Y') : 'Sin fecha';
    }

    // Nombre del cliente asociado al pago: empresa si existe, persona natural si corresponde.
    private function nombrePersona(?Persona $persona): string
    {
        if (!$persona) {
            return 'Sin cliente';
        }

        if ($persona->empresa) {
            return $persona->empresa->razon_social ?: 'Sin razon social';
        }

        if ($persona->natural) {
            return trim(implode(' ', array_filter([
                $persona->natural->nombres,
                $persona->natural->apellido_paterno,
                $persona->natural->apellido_materno,
            ]))) ?: 'Sin nombre';
        }

        return 'Persona #' . $persona->id;
    }

}
