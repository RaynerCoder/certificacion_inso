<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Registro común e inmutable de una cancelación, anulación o ampliación. */
class AccionTramite extends Model
{
    use SoftDeletes, Auditable;

    protected $table = 'acciones_tramites';

    protected $fillable = [
        'id_motivo_accion',
        'detalle',
        'estado',
    ];

    public function motivoAccion()
    {
        return $this->belongsTo(MotivoAccionTramite::class, 'id_motivo_accion');
    }

    public function cancelacionTramite()
    {
        return $this->hasOne(AccionCancelacionTramite::class, 'id_accion');
    }

    public function certificadoEmitidoAfectado()
    {
        return $this->hasOne(AccionCertificadoEmitido::class, 'id_accion');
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
