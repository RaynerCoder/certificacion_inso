<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpenBcbCuentaActualizacion extends Model
{
    protected $table = 'openbcb_cuenta_actualizaciones';

    protected $fillable = [
        'id_entidad',
        'cta',
        'motivo',
        'actualizado_por',
        'fecha_actualizacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha_actualizacion' => 'datetime',
        ];
    }

    public function actualizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por');
    }
}
