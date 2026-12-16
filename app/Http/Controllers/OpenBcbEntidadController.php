<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\OpenBcbService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Throwable;
use App\Models\OpenBcbCredencial;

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

            if (!data_get($respuesta, 'finalizado', false)) {
                return response()->json($respuesta, 422);
            }

            return response()->json($respuesta);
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
            'direccion' => ['required', 'array'],
            'direccion.calle' => ['required', 'string', 'max:255'],
            'direccion.numero' => ['nullable', 'string', 'max:50'],
            'datosContacto' => ['required', 'array'],
            'datosContacto.nombre' => ['required', 'string', 'max:255'],
            'datosContacto.celular' => ['nullable', 'string', 'max:30'],
            'datosContacto.correo' => ['required', 'email', 'max:255'],
            'datosTecnicos' => ['required', 'array'],
            'datosTecnicos.urlNotificacion' => [
                'required',
                'url',
                'starts_with:https://',
            ],
            'datosTecnicos.token' => ['nullable', 'string', 'max:1000'],
            'cuentas' => ['required', 'array', 'min:1'],
            'cuentas.*.eif' => ['required', 'string', 'max:50'],
            'cuentas.*.eifCuenta' => ['required', 'string', 'max:100'],
            'cuentas.*.ciNitTitular' => ['required', 'string', 'max:30'],
            'cuentas.*.nombreTitular' => ['required', 'string', 'max:255'],
        ]);

        // Separa el motivo porque no forma parte del cuerpo que se envía a OpenBCB.
        $motivo = $entrada['motivo_actualizacion'];
        unset($entrada['motivo_actualizacion']);

        try {
            // Envía el PUT firmado con las credenciales actuales de .env.
            $respuesta = $openBcbService->actualizarEntidad($entrada);

            // Si OpenBCB rechaza la solicitud, no modifica las credenciales guardadas.
            if (!data_get($respuesta, 'finalizado', false)) {
                return response()->json($respuesta, 422);
            }

            // Obtiene de la respuesta los datos de la entidad y sus credenciales nuevas.
            $datos = data_get($respuesta, 'datos', []);

            // Comprueba que la respuesta incluya todas las credenciales necesarias.
            foreach (['idEntidad', 'token', 'keyId', 'sharedSecret'] as $campo) {
                if (blank(data_get($datos, $campo))) {
                    return response()->json(['finalizado' => false,'mensaje' => 'OpenBCB no devolvió todas las credenciales necesarias.',], 502);
                }
            }

            // Evita guardar credenciales asociadas a otra entidad.
            if ((string) $datos['idEntidad'] !== (string) config('services.openbcb.entity_id')) {
                return response()->json(['finalizado' => false, 'mensaje' => 'OpenBCB devolvió un ID de entidad distinto.', ], 502);
            }

            // Guarda las credenciales nuevas, el motivo y el usuario que realizó el cambio.
            OpenBcbCredencial::updateOrCreate(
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

            // Devuelve una confirmación sin exponer las credenciales en la pantalla.
            return response()->json(['finalizado' => true,'mensaje' => 'Actualización aceptada y credenciales guardadas.',
                'datos' => [
                    'idEntidad' => $datos['idEntidad'],
                ],
            ]);
        } 
        catch (Throwable $error) {
            report($error);
            return response()->json(['finalizado' => false,'mensaje' => 'No se pudo completar la actualización de la entidad.',], 502);
        }
    }


}
