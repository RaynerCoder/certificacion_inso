<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Motivos permitidos para cancelar trámites, anular emisiones o ampliarlas.
 */
class MotivoAccionTramite extends Model
{
    use SoftDeletes, Auditable;

    public const TIPOS_ACCION = [
        'CANCELAR_TRAMITE',
        'ANULAR_CERTIFICADO',
        'AMPLIAR_CERTIFICADO',
    ];

    protected $table = 'motivos_acciones_tramites';

    protected $fillable = [
        'tipo_accion',
        'codigo',
        'nombre',
        'requiere_detalle',
        'estado',
    ];

    protected $casts = [
        'requiere_detalle' => 'boolean',
    ];

    public function accionesTramites()
    {
        return $this->hasMany(AccionTramite::class, 'id_motivo_accion');
    }

    public function usuarioRegistro()
    {
        return $this->belongsTo(User::class, 'id_usuario_registro');
    }

    public function usuarioModificacion()
    {
        return $this->belongsTo(User::class, 'id_usuario_modificacion');
    }

    public function usuarioEliminacion()
    {
        return $this->belongsTo(User::class, 'id_usuario_eliminacion');
    }
}
