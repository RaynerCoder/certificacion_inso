<?php

namespace App\Providers;

use App\Models\AccesoUsuario;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // En producción todas las rutas generadas por Laravel deben conservar HTTPS.
        // Esto evita que formularios abiertos por HTTPS intenten enviar sus datos por HTTP.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Directiva Blade para mostrar u ocultar partes de la vista segun permisos dinamicos.
        // Uso: @permiso('productos.ver') ... @endpermiso
        Blade::if('permiso', function (string|array $permisos): bool {
            $usuario = auth()->user();

            return $usuario && $usuario->puede($permisos);
        });

        // Registra accesos correctos, incluidos los que llegan desde AGETIC.
        Event::listen(Login::class, function (Login $evento): void {
            if (! $evento->user instanceof User) {
                return;
            }

            $solicitud = request();
            $proveedor = $solicitud->attributes->get('auth.acceso.proveedor')
                ?? $solicitud->session()->pull('auth.acceso.proveedor', 'LOCAL');
            $usuarioInicioSesion = $solicitud->attributes->get('auth.acceso.usuario_inicio_sesion')
                ?? $solicitud->session()->pull('auth.acceso.usuario_inicio_sesion');

            AccesoUsuario::registrar(
                $solicitud,
                'EXITOSO',
                $evento->user,
                (string) $proveedor,
                is_string($usuarioInicioSesion) && $usuarioInicioSesion !== ''
                    ? $usuarioInicioSesion
                    : null,
            );

            $solicitud->session()->forget([
                'auth.acceso.proveedor',
                'auth.acceso.usuario_inicio_sesion',
            ]);
        });

        // Registra fallos de credenciales sin guardar nunca la contraseña recibida por Fortify.
        Event::listen(Failed::class, function (Failed $evento): void {
            $solicitud = request();
            $usuarioInicioSesion = $solicitud->attributes->get('auth.acceso.usuario_inicio_sesion');

            if (! is_string($usuarioInicioSesion)) {
                $usuarioInicioSesion = (string) ($evento->credentials[Fortify::username()]
                    ?? $solicitud->input(Fortify::username(), ''));
            }

            $usuario = User::query()
                ->where('email', $usuarioInicioSesion)
                ->orWhere('name', $usuarioInicioSesion)
                ->first();

            AccesoUsuario::registrar(
                $solicitud,
                'FALLIDO',
                $usuario,
                'LOCAL',
                $usuarioInicioSesion,
                $solicitud->attributes->get('auth.acceso.motivo', 'CREDENCIALES_INCORRECTAS'),
            );
        });

        // Deja constancia cuando Fortify rechaza nuevos intentos por exceder el límite actual.
        Event::listen(Lockout::class, function (Lockout $evento): void {
            $solicitud = $evento->request;
            $usuarioInicioSesion = (string) $solicitud->input(Fortify::username(), '');
            $usuario = User::query()
                ->where('email', $usuarioInicioSesion)
                ->orWhere('name', $usuarioInicioSesion)
                ->first();

            AccesoUsuario::registrar(
                $solicitud,
                'BLOQUEADO',
                $usuario,
                'LOCAL',
                $usuarioInicioSesion,
                'LIMITE_DE_INTENTOS',
            );
        });
    }
}
