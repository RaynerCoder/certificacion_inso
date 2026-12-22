<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Relaciona una acción de cancelación con el trámite completo afectado. */
class AccionCancelacionTramite extends Model
{
    protected $table = 'acciones_cancelaciones_tramites';
    protected $primaryKey = 'id_accion';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id_accion',
        'id_certificado',
    ];

    public function accion()
    {
        return $this->belongsTo(AccionTramite::class, 'id_accion');
    }

    public function certificado()
    {
        return $this->belongsTo(Certificado::class, 'id_certificado');
    }
}
