<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpenBcbCredencial extends Model
{
    protected $table = 'openbcb_credenciales';

    protected $fillable = [
        'id_entidad',
        'token_credencial',
        'token_notificacion',
        'key_id',
        'shared_secret',
        'motivo_actualizacion',
        'actualizado_por',
        'ultima_actualizacion',
    ];

    protected function casts(): array
    {
        return [
            'token_credencial' => 'encrypted',
            'token_notificacion' => 'encrypted',
            'key_id' => 'encrypted',
            'shared_secret' => 'encrypted',
            'ultima_actualizacion' => 'datetime',
        ];
    }

    public function actualizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por');
    }
}
