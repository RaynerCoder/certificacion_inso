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

    // Relacion uno a muchos (un QR puede tener varias órdenes de pago)
    public function ordenes()
    {
        return $this->hasMany(
            PagoOpenBcbOrden::class,
            'id_pagos_openbcb'
        );
    }

    // Determina si este QR está disponible, vencido o ya fue utilizado para confirmar el pago.
    public function estadoParaPago(Pago $pago): string
    {
        if ($pago->fecha_validacion) {
            return 'Utilizado';
        }

        if (! $this->fecha_vencimiento) {
            return 'Sin vencimiento';
        }

        return $this->fecha_vencimiento->isFuture() ? 'Vigente' : 'Vencido';
    }
}
