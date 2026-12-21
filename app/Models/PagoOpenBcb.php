<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PagoOpenBcb extends Model
{
    use SoftDeletes, Auditable;

    public const ESTADO_VIGENTE = 'VIGENTE';
    public const ESTADO_UTILIZADO = 'UTILIZADO';
    public const ESTADO_VENCIDO = 'VENCIDO';

    protected $table = 'pagos_openbcb';

    // Datos del QR que Laravel puede guardar al crear o actualizar el registro.
    protected $fillable = [
        'id_pago',
        'codigo_qr',
        'importe',
        'cod_moneda',
        'cuenta_destino',
        'fecha_vencimiento',
        'estado',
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

    // Persiste el vencimiento cuando un QR vigente ya pasó su fecha límite.
    public function sincronizarVencimiento(): void
    {
        if (
            $this->estado !== self::ESTADO_VIGENTE
            || ! $this->fecha_vencimiento
            || $this->fecha_vencimiento->isFuture()
        ) {
            return;
        }

        $actualizados = static::query()
            ->whereKey($this->getKey())
            ->where('estado', self::ESTADO_VIGENTE)
            ->whereNotNull('fecha_vencimiento')
            ->where('fecha_vencimiento', '<=', now())
            ->update([
                'estado' => self::ESTADO_VENCIDO,
                'updated_at' => now(),
            ]);

        if ($actualizados > 0) {
            $this->estado = self::ESTADO_VENCIDO;
            return;
        }

        $this->estado = static::query()->whereKey($this->getKey())->value('estado');
    }

    // Devuelve la etiqueta del estado almacenado del QR.
    public function etiquetaEstado(): string
    {
        $this->sincronizarVencimiento();

        return match ($this->estado) {
            self::ESTADO_UTILIZADO => 'Utilizado',
            self::ESTADO_VENCIDO => 'Vencido',
            default => 'Vigente',
        };
    }
}
