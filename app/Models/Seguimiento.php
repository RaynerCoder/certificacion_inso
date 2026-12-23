<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Seguimiento extends Model
{
    use SoftDeletes, Auditable;

    // Estados que puede representar el historial de etapas del trámite.
    // ANULADO corresponde al trámite/emisiones, no a una etapa de seguimiento.
    public const ESTADOS_SEGUIMIENTO = [
        'PENDIENTE_PAGO' => 'Pendiente de pago',
        'EN_REVISION' => 'En revisión',
        'OBSERVADO' => 'Observado',
        'APROBADO' => 'Aprobado',
        'ACTIVO' => 'Activo',
        'FINALIZADO' => 'Finalizado',
        'CANCELADO' => 'Cancelado',
    ];

    // ACTIVO se conserva solo para que los movimientos antiguos sigan funcionando.
    public const ESTADOS_MOVIMIENTO_REVISION = ['EN_REVISION', 'ACTIVO'];
    public const ESTADOS_MOVIMIENTO_CORRECCION = ['OBSERVADO', 'ACTIVO'];
    public const ESTADOS_MOVIMIENTO_ABIERTO = ['EN_REVISION', 'OBSERVADO', 'APROBADO', 'ACTIVO'];

    // La tabla fisica se mantiene como seguimientos para respetar la base de datos actual.
    // En la interfaz este modelo representa el flujo de tramite_seguimientos.
    protected $table = 'seguimientos';
    protected $fillable = [
        'id_seguimiento_padre',
        'id_certificado',
        'fecha_inicio',
        'fecha_derivacion',
        'fecha_final',
        'descripcion_final',
        'referencia',
        'id_usuario_anterior',
        'id_usuario_origen',
        'id_usuario_siguiente',
        'estado',
    ];

    // Estas fechas registran el momento exacto de cada etapa del tramite.
    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_derivacion' => 'datetime',
        'fecha_final' => 'datetime',
    ];

    // Relacion muchos a uno (un tramite seguimiento puede partir de un movimiento padre).
    public function seguimientoPadre()
    {
        return $this->belongsTo(Seguimiento::class, 'id_seguimiento_padre');
    }

    // Relacion uno a muchos (un tramite seguimiento padre puede tener movimientos hijos).
    public function seguimientosHijos()
    {
        return $this->hasMany(Seguimiento::class, 'id_seguimiento_padre');
    }

    // Relacion muchos a uno (cada movimiento pertenece al certificado/tramite solicitado).
    public function certificado()
    {
        return $this->belongsTo(Certificado::class, 'id_certificado');
    }

    // Usuario que tenia el tramite antes de este movimiento.
    public function usuarioAnterior()
    {
        return $this->belongsTo(User::class, 'id_usuario_anterior');
    }

    // Usuario que genera o envia este movimiento del tramite.
    public function usuarioOrigen()
    {
        return $this->belongsTo(User::class, 'id_usuario_origen');
    }

    // Usuario o funcionario que recibira el siguiente paso del tramite.
    public function usuarioSiguiente()
    {
        return $this->belongsTo(User::class, 'id_usuario_siguiente');
    }

    /**
     * Presenta únicamente el estado real guardado, sin deducir estados desde
     * la descripción ni desde la referencia del movimiento.
     */
    public function estadoVisualHistorial(): array
    {
        $estado = mb_strtoupper(trim((string) $this->estado));

        return match ($estado) {
            'FINALIZADO' => ['label' => 'Finalizado', 'class' => 'is-success', 'filter' => 'finalizado'],
            'ACTIVO' => ['label' => 'Activo', 'class' => 'is-neutral', 'filter' => 'activo'],
            'EN_REVISION' => ['label' => 'En revisión', 'class' => 'is-neutral', 'filter' => 'en_revision'],
            'OBSERVADO' => ['label' => 'Observado', 'class' => 'is-danger', 'filter' => 'observado'],
            'APROBADO' => ['label' => 'Aprobado', 'class' => 'is-success', 'filter' => 'aprobado'],
            'PENDIENTE_PAGO' => ['label' => 'Pendiente de pago', 'class' => 'is-neutral', 'filter' => 'pendiente_pago'],
            'CANCELADO' => ['label' => 'Cancelado', 'class' => 'is-danger', 'filter' => 'cancelado'],
            default => [
                'label' => $estado !== '' ? ucfirst(mb_strtolower(str_replace('_', ' ', $estado))) : 'Movimiento',
                'class' => 'is-neutral',
                'filter' => $estado !== '' ? mb_strtolower($estado) : 'movimiento',
            ],
        };
    }
}
