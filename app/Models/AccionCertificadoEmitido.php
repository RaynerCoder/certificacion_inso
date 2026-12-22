<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Relaciona una anulación o ampliación con una emisión concreta. */
class AccionCertificadoEmitido extends Model
{
    protected $table = 'acciones_certificados_emitidos';
    protected $primaryKey = 'id_accion';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id_accion',
        'id_certificado_emitido',
        'fecha_vigencia_nueva',
    ];

    protected $casts = [
        'fecha_vigencia_nueva' => 'date',
    ];

    public function accion()
    {
        return $this->belongsTo(AccionTramite::class, 'id_accion');
    }

    public function certificadoEmitido()
    {
        return $this->belongsTo(CertificadoEmitido::class, 'id_certificado_emitido');
    }
}
