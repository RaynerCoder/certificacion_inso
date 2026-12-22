<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PagoOpenBcbOrden extends Model
{
    use SoftDeletes, Auditable;

    protected $table = 'pagos_openbcb_ordenes';

    protected $fillable = [
        'id_pagos_openbcb',
        'codigo_orden_destinatario',
        'cod_moneda',
        'importe',
        'fecha_operacion',
        'ci_nit_originante',
        'nombre_originante',
        'cuenta_origen',
        'eif_origen',
        'estado',
        'eif',
        'tipo_notificacion',
        'metadata',
        'notificacion_json',
    ];

    // Convierte el importe, la fecha y los metadatos a tipos utilizables en PHP.
    protected $casts = [
        'importe' => 'decimal:2',
        'fecha_operacion' => 'datetime',
        'metadata' => 'array',
    ];

    // Relacion muchos a uno (cada orden pertenece a un QR; un QR puede tener varias órdenes)
    public function pagoOpenBcb()
    {
        return $this->belongsTo(
            PagoOpenBcb::class,
            'id_pagos_openbcb'
        );
    }


}
