<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PagoOpenBcb extends Model
{
    use SoftDeletes, Auditable;

    protected $table = 'pagos_openbcb';

    // Datos del QR que Laravel puede guardar al crear o actualizar el registro.
    protected $fillable = [
        'id_pago',
        'codigo_qr',
        'importe',
        'cod_moneda',
        'cuenta_destino',
        'fecha_vencimiento',
        'glosa',
        'unico_uso',
        'datos_solicitud',
        'imagen_qr_path',
    ];

    protected $casts = [
        'importe' => 'decimal:2',
        'fecha_vencimiento' => 'datetime',
        'unico_uso' => 'boolean',
        'datos_solicitud' => 'array',
    ];

    // Relacion muchos a uno (muchos códigos QR de OpenBCB pertenecen a un pago)
    public function pago()
    {
        return $this->belongsTo(Pago::class, 'id_pago');
    }

    // Relacion uno a uno (cada QR pagado tiene un solo registro de orden de pago)
    public function orden()
    {
        return $this->hasOne(
            PagoOpenBcbOrden::class,
            'id_pagos_openbcb'
        );
    }    
}
