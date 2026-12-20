<?php

namespace App\Http\Controllers;

use App\Exceptions\OpenBcbHttpException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\OpenBcbService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;
use App\Models\OpenbcbCredencial;

class OpenBcbEntidadController extends Controller
{


    // Abre la pantalla.
    public function index(): View
    {
        return view('interoperabilidad.openbcb.entidad_cuentas');
    }

    
    // Consulta en OpenBCB los datos de la entidad y sus cuentas.
    public function consultar(OpenBcbService $openBcbService): JsonResponse
    {
        try {
            $respuesta = $openBcbService->obtenerEntidad();

            return response()->json($respuesta);
        } catch (OpenBcbHttpException $error) {
            return response()->json(
                $error->respuestaOpenBcb,
                $error->httpStatus
            );
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'finalizado' => false,
                'mensaje' => 'No se pudo consultar la entidad en OpenBCB.',
            ], 502);
        }
    }



    // Envía la actualización a OpenBCB y guarda las nuevas credenciales si fue aceptada.
    public function actualizar(Request $solicitud, OpenBcbService $openBcbService): JsonResponse {
        // Valida los datos que se enviarán y el motivo que se guardará
        $entrada = $solicitud->validate([
            'motivo_actualizacion' => ['required', 'string', 'max:1000'],
            'direccion' => [
                'required',
                'array',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $tieneDato = is_array($value) && collect(['calle', 'numero'])
                        ->contains(static fn (string $campo): bool =>
                            isset($value[$campo])
                            && is_scalar($value[$campo])
                            && trim((string) $value[$campo]) !== ''
                        );

                    if (! $tieneDato) {
                        $fail('OpenBCB requiere una dirección. Completa Calle o Número.');
                    }
                },
            ],
            'direccion.calle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'direccion.numero' => ['sometimes', 'nullable', 'string', 'max:50'],
            'datosContacto' => ['required', 'array'],
            'datosContacto.nombre' => ['required', 'string', 'max:255'],
            'datosContacto.celular' => ['sometimes', 'nullable', 'string', 'regex:/^[0-9]{7,8}$/'],
            'datosContacto.correo' => ['sometimes', 'nullable', 'email', 'max:255'],
            'datosTecnicos' => ['sometimes', 'array'],
            'datosTecnicos.urlNotificacion' => [
                'sometimes',
                'nullable',
                'string',
                'url',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $this->urlNotificacionEsPublica($value)) {
                        $fail('La URL debe usar HTTPS y un dominio publico, sin IP, nombres internos ni credenciales.');
                    }
                },
            ],
            'datosTecnicos.token' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'cuentas' => ['sometimes', 'array'],
            'cuentas.*.eif' => ['required', 'string', 'max:50'],
            'cuentas.*.eifCuenta' => ['required', 'string', 'max:100'],
            'cuentas.*.ciNitTitular' => ['required', 'string', 'max:30'],
            'cuentas.*.nombreTitular' => ['required', 'string', 'max:255'],
        ]);

        // Separa el motivo porque no forma parte del cuerpo que se envía a OpenBCB.
        $motivo = $entrada['motivo_actualizacion'];
        unset($entrada['motivo_actualizacion']);

        // Omite grupos vacíos para no enviar valores vacíos como cambios.
        foreach (['direccion', 'datosContacto', 'datosTecnicos'] as $grupo) {
            if (! isset($entrada[$grupo]) || ! is_array($entrada[$grupo])) {
                continue;
            }

            $entrada[$grupo] = array_filter(
                $entrada[$grupo],
                static fn (mixed $valor): bool => $valor !== null && (! is_string($valor) || trim($valor) !== '')
            );

            if ($entrada[$grupo] === []) {
                unset($entrada[$grupo]);
            }
        }

        if (($entrada['cuentas'] ?? null) === []) {
            unset($entrada['cuentas']);
        }

        if ($entrada === []) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'Completa al menos un dato para actualizar la entidad.',
            ], 422);
        }

        $archivoRespuesta = null;

        try {
            // Envía el PUT firmado con las credenciales actuales de .env.
            $respuesta = $openBcbService->actualizarEntidad($entrada);
            $archivoRespuesta = $this->archivarRespuestaOpenBcbEntidad(
                (string) config('services.openbcb.entity_id'),
                $respuesta,
                200
            );

            // Si OpenBCB rechaza la solicitud, no modifica las credenciales guardadas.
            if (!data_get($respuesta, 'finalizado', false)) {
                return response()->json($respuesta)
                    ->header('X-OpenBCB-Response-Received', 'true')
                    ->header('X-OpenBCB-Response-Archived', $archivoRespuesta ? 'true' : 'false')
                    ->header('X-OpenBCB-Response-Archive', $archivoRespuesta ?? '')
                    ->header('Cache-Control', 'no-store, private');
            }

            // Obtiene de la respuesta los datos de la entidad y sus credenciales nuevas.
            $datos = data_get($respuesta, 'datos', []);

            // Comprueba que la respuesta incluya todas las credenciales necesarias.
            foreach (['idEntidad', 'token', 'keyId', 'sharedSecret'] as $campo) {
                if (blank(data_get($datos, $campo))) {
                    return response()->json($respuesta, 502)
                        ->header('X-OpenBCB-Response-Received', 'true')
                        ->header('X-OpenBCB-Response-Archived', $archivoRespuesta ? 'true' : 'false')
                        ->header('X-OpenBCB-Response-Archive', $archivoRespuesta ?? '')
                        ->header('X-OpenBCB-Credential-Storage', 'failed')
                        ->header('Cache-Control', 'no-store, private');
                }
            }

            // Evita guardar credenciales asociadas a otra entidad.
            if ((string) $datos['idEntidad'] !== (string) config('services.openbcb.entity_id')) {
                return response()->json($respuesta, 502)
                    ->header('X-OpenBCB-Response-Received', 'true')
                    ->header('X-OpenBCB-Response-Archived', $archivoRespuesta ? 'true' : 'false')
                    ->header('X-OpenBCB-Response-Archive', $archivoRespuesta ?? '')
                    ->header('X-OpenBCB-Credential-Storage', 'failed')
                    ->header('Cache-Control', 'no-store, private');
            }

            // Guarda las credenciales nuevas, el motivo y el usuario que realizó el cambio.
            OpenbcbCredencial::updateOrCreate(
                ['id_entidad' => (string) $datos['idEntidad']],
                [
                    'token_credencial' => $datos['token'],
                    'key_id' => $datos['keyId'],
                    'shared_secret' => $datos['sharedSecret'],
                    'motivo_actualizacion' => $motivo,
                    'actualizado_por' => $solicitud->user()?->getAuthIdentifier(),
                    'ultima_actualizacion' => now(),
                ]
            );

            return response()
                ->json($respuesta)
                ->header('X-OpenBCB-Response-Received', 'true')
                ->header('X-OpenBCB-Response-Archived', $archivoRespuesta ? 'true' : 'false')
                ->header('X-OpenBCB-Response-Archive', $archivoRespuesta ?? '')
                ->header('Cache-Control', 'no-store, private');
        } 
        catch (OpenBcbHttpException $error) {
            $archivoRespuesta = $this->archivarRespuestaOpenBcbEntidad(
                (string) config('services.openbcb.entity_id'),
                $error->respuestaOpenBcb,
                $error->httpStatus
            );

            return response()->json(
                $error->respuestaOpenBcb,
                $error->httpStatus
            )
                ->header('X-OpenBCB-Response-Received', 'true')
                ->header('X-OpenBCB-Response-Archived', $archivoRespuesta ? 'true' : 'false')
                ->header('X-OpenBCB-Response-Archive', $archivoRespuesta ?? '')
                ->header('Cache-Control', 'no-store, private');
        }
        catch (Throwable $error) {
            report($error);

            // Si OpenBCB ya aceptó el PUT, conserva su respuesta para que el usuario
            // pueda copiar las credenciales aunque falle el guardado local.
            if (isset($respuesta) && data_get($respuesta, 'finalizado', false)) {
                return response()->json($respuesta, 500)
                    ->header('X-OpenBCB-Response-Received', 'true')
                    ->header('X-OpenBCB-Response-Archived', $archivoRespuesta ? 'true' : 'false')
                    ->header('X-OpenBCB-Response-Archive', $archivoRespuesta ?? '')
                    ->header('X-OpenBCB-Credential-Storage', 'failed')
                    ->header('Cache-Control', 'no-store, private');
            }

            return response()->json(['finalizado' => false,'mensaje' => 'No se pudo completar la actualización de la entidad.',], 502);
        }
    }

    // Guarda el cuerpo exacto de OpenBCB cifrado en el almacenamiento privado del servidor.
    private function archivarRespuestaOpenBcbEntidad(string $idEntidad, mixed $respuesta, int $httpStatus): ?string
    {
        try {
            $idEntidadSeguro = preg_replace('/[^A-Za-z0-9_-]/', '_', $idEntidad) ?: 'entidad';
            $directorio = 'openbcb/respuestas-entidad/'.$idEntidadSeguro;
            $nombreArchivo = now()->format('Ymd_His_u')
                .'_http'.$httpStatus.'_'.Str::uuid().'.json.enc';
            $contenido = is_string($respuesta)
                ? $respuesta
                : json_encode(
                    $respuesta,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
                );

            $ruta = $directorio.'/'.$nombreArchivo;
            $guardado = Storage::disk('local')->put(
                $ruta,
                Crypt::encryptString($contenido),
                ['visibility' => 'private']
            );

            if (! $guardado) {
                Log::error('No se pudo archivar la respuesta de actualización de entidad OpenBCB.', [
                    'id_entidad' => $idEntidadSeguro,
                    'http_status' => $httpStatus,
                ]);
            }

            return $guardado ? $ruta : null;
        } catch (Throwable $error) {
            report($error);

            return null;
        }
    }

    // Comprueba que la URL de notificacion use HTTPS y un dominio publico.
    private function urlNotificacionEsPublica(mixed $url): bool
    {
        if (! is_string($url) || $url === '') {
            return false;
        }

        $partesUrl = parse_url($url);

        if (! is_array($partesUrl) || strtolower($partesUrl['scheme'] ?? '') !== 'https') {
            return false;
        }

        if (isset($partesUrl['user']) || isset($partesUrl['pass'])) {
            return false;
        }

        $dominio = strtolower(rtrim(trim($partesUrl['host'] ?? '', '[]'), '.'));

        if (
            $dominio === ''
            || filter_var($dominio, FILTER_VALIDATE_IP) !== false
            || ! str_contains($dominio, '.')
            || filter_var($dominio, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
        ) {
            return false;
        }

        if ($dominio === 'localhost' || str_ends_with($dominio, '.localhost')) {
            return false;
        }

        foreach (['.local', '.internal', '.svc', '.cluster.local'] as $sufijoInterno) {
            if (str_ends_with($dominio, $sufijoInterno)) {
                return false;
            }
        }

        return true;
    }


}
