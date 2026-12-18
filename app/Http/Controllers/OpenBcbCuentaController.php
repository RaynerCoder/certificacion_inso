<?php

namespace App\Http\Controllers;

use App\Exceptions\OpenBcbHttpException;
use App\Models\OpenBcbCuentaActualizacion;
use App\Services\OpenBcbService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class OpenBcbCuentaController extends Controller
{
    // Crea una cuenta en OpenBCB y devuelve la CTA asignada por el BCB.
    public function crear(
        Request $solicitud,
        OpenBcbService $openBcbService
    ): JsonResponse {
        $datos = $solicitud->validate([
            'eif' => ['required', 'string', 'max:50'],
            'eifCuenta' => ['required', 'string', 'max:100'],
            'ciNitTitular' => ['required', 'string', 'max:30'],
            'nombreTitular' => ['required', 'string', 'max:255'],
        ]);

        try {
            $respuesta = $openBcbService->crearCuenta($datos);

            if (! data_get($respuesta, 'finalizado', false)) {
                return response()->json($respuesta);
            }

            $cuentaCreada = data_get($respuesta, 'datos', []);

            if (blank(data_get($cuentaCreada, 'cta'))) {
                return response()->json([
                    'finalizado' => false,
                    'mensaje' => 'OpenBCB no devolvió la CTA asignada. Consulta la entidad antes de volver a crear la cuenta.',
                ], 502);
            }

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
                'mensaje' => 'No se pudo confirmar la creación. Consulta la entidad antes de volver a intentarlo.',
            ], 502);
        }
    }

    // Actualiza una cuenta en OpenBCB y guarda el motivo del cambio.
    public function actualizar(
        Request $solicitud,
        string $cta,
        OpenBcbService $openBcbService
    ): JsonResponse {
        $datosValidados = $solicitud->validate([
            'motivo_edicion' => ['required', 'string', 'max:1000'],
            'eif' => ['sometimes', 'required', 'string', 'max:50'],
            'eifCuenta' => ['sometimes', 'required', 'string', 'max:100'],
            'ciNitTitular' => ['sometimes', 'required', 'string', 'max:30'],
            'nombreTitular' => ['sometimes', 'required', 'string', 'max:255'],
            'estado' => ['sometimes', 'required', 'in:ACTIVO,INACTIVO'],
        ]);

        $motivo = trim($datosValidados['motivo_edicion']);
        unset($datosValidados['motivo_edicion']);

        if ($datosValidados === []) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'No hay cambios para enviar en esta cuenta.',
            ], 422);
        }

        try {
            // Envia a OpenBCB solo los campos de la cuenta que se modifican.
            $respuesta = $openBcbService->actualizarCuenta($cta, $datosValidados);

            if (! data_get($respuesta, 'finalizado', false)) {
                return response()->json($respuesta);
            }

            $datosCuenta = data_get($respuesta, 'datos', []);
            $ctaDevuelta = trim((string) data_get($datosCuenta, 'cta', ''));

            if ($ctaDevuelta === '' || $ctaDevuelta !== trim($cta)) {
                return response()->json([
                    'finalizado' => false,
                    'mensaje' => 'OpenBCB no devolvio la CTA solicitada. Verifica el resultado antes de continuar.',
                ], 502);
            }

            // Registra quien hizo el cambio, cuando lo hizo y por que.
            OpenBcbCuentaActualizacion::create([
                'id_entidad' => (string) config('services.openbcb.entity_id'),
                'cta' => $cta,
                'motivo' => $motivo,
                'actualizado_por' => $solicitud->user()?->getAuthIdentifier(),
                'fecha_actualizacion' => now(),
            ]);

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
                'mensaje' => 'No se pudo completar la actualizacion de la cuenta. Verifica OpenBCB antes de volver a enviarla.',
            ], 502);
        }
    }
}
