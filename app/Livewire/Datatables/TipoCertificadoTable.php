<?php

namespace App\Livewire\Datatables;

use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use App\Models\TipoCertificado;

class TipoCertificadoTable extends DataTableComponent
{
    protected $model = TipoCertificado::class;

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setDefaultSort('id', 'desc');
        $this->setPerPageAccepted([10, 20, 25, 50]);
        $this->setDefaultPerPage(20);
    }

    public function columns(): array
    {
        return [
            Column::make("ID", "id")
                ->sortable(),
            Column::make("Nombre", "nombre")
                ->sortable(),
            Column::make("Estado", "estado")
                ->format(fn ($estado) => view('tablas.chip_estado', [
                    'estado' => $estado,
                ]))
                ->sortable(),
            Column::make('Acciones')
                ->label(function($fila){
                    return view('tipos_certificados.accion', ['tipoCertificado' => $fila]);
                }),                 
        ];
    }
}
