<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Throwable;

/**
 * Historial de accesos locales y por Ciudadanía Digital.
 * Cada registro representa un intento y no se modifica después de crearse.
 */
class AccesoUsuario extends Model
{
    protected $table = 'accesos_usuarios';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'nombre_completo',
        'correo',
        'usuario_inicio_sesion',
        'proveedor_acceso',
        'ip_address',
        'user_agent',
        'resultado',
        'motivo',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario');
    }

    /** Registra el intento sin guardar contraseñas ni tokens de autenticación. */
    public static function registrar(
        Request $solicitud,
        string $resultado,
        ?User $usuario,
        string $proveedor,
        ?string $usuarioInicioSesion = null,
        ?string $motivo = null,
    ): void {
        try {
            static::query()->create([
                'id_usuario' => $usuario?->id,
                'nombre_completo' => static::nombreCompletoPerfil($usuario),
                'correo' => $usuario?->email,
                'usuario_inicio_sesion' => $usuarioInicioSesion === null
                    ? null
                    : mb_substr($usuarioInicioSesion, 0, 255),
                'proveedor_acceso' => $proveedor,
                'ip_address' => $solicitud->ip(),
                'user_agent' => mb_substr((string) $solicitud->userAgent(), 0, 2000),
                'resultado' => $resultado,
                'motivo' => $motivo,
                'created_at' => now(),
            ]);
        } catch (Throwable $error) {
            // Un problema del historial no debe impedir que una cuenta válida ingrese.
            report($error);
        }
    }

    /** Obtiene nombres del perfil personal y nunca usa users.name como reemplazo. */
    private static function nombreCompletoPerfil(?User $usuario): ?string
    {
        if (! $usuario) {
            return null;
        }

        $usuario->loadMissing(['funcionario', 'persona.natural', 'persona.empresa']);

        $partesNombre = [
            $usuario->funcionario?->nombres,
            $usuario->funcionario?->apellido_paterno,
            $usuario->funcionario?->apellido_materno,
            $usuario->persona?->natural?->nombres,
            $usuario->persona?->natural?->apellido_paterno,
            $usuario->persona?->natural?->apellido_materno,
            $usuario->persona?->empresa?->razon_social,
        ];

        // La cuenta puede no tener una ficha personal completa; no guardamos su alias.
        if (! collect($partesNombre)->contains(fn ($parte) => filled($parte))) {
            return null;
        }

        $nombreCompleto = trim($usuario->nombreCompleto());

        return $nombreCompleto !== '' ? $nombreCompleto : null;
    }
}
