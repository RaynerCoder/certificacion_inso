<?php

namespace App\Http\Controllers;

use App\Models\PagoOpenBcb;
use App\Services\ConfirmarPagoOpenBcbService;
use App\Services\OpenBcbGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OpenBcbNotificacionController extends Controller
{
    // Recibe el aviso de pago y comprueba su orden consultando OpenBCB.
    public function recibirNotificacionPago(Request $solicitud, ConfirmarPagoOpenBcbService $confirmarPagoOpenBcb, OpenBcbGateway $openBcbGateway): JsonResponse
    {
        // Rechaza avisos que no tengan el token configurado para notificaciones.
        $tokenEsperado = trim((string) config('services.openbcb.notification.token'));
        $tokenRecibido = (string) $solicitud->bearerToken();

        if ($tokenEsperado === '' || $tokenRecibido === '' || ! hash_equals($tokenEsperado, $tokenRecibido)) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'La solicitud requiere un token válido.',
            ], 401);
        }

        // Valida los campos que OpenBCB envía en la notificación.
        $validador = Validator::make($solicitud->all(), [
            'idQR' => ['required', 'string', 'max:100'],
            'idOrdenDestinatario' => ['required', 'string', 'max:100'],
            'eif' => ['nullable', 'string', 'max:50'],
            'ciNitOriginante' => ['nullable', 'string', 'max:30'],
            'nombreOriginante' => ['nullable', 'string', 'max:255'],
            'cuentaOrigen' => ['nullable', 'string', 'max:100'],
            'eifOrigen' => ['nullable', 'string', 'max:50'],
            'tipoNotificacion' => ['nullable', 'in:T1,T2'],
            'codMoneda' => ['required', 'string', 'size:3'],
            'importe' => ['required', 'numeric', 'min:1'],
            'estado' => ['required', 'in:PROCESADO,RECHAZADO,NO PROCESADO'],
            'metaData' => ['nullable', 'array'],
        ]);

        if ($validador->fails()) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'Los datos de la notificación tienen errores.',
                'errores' => array_values($validador->errors()->all()),
            ], 400);
        }

        $datos = $validador->validated();

        // Busca el QR al que corresponde la notificación.
        $pagoOpenBcb = PagoOpenBcb::query()->where('codigo_qr', $datos['idQR'])->first();

        if (! $pagoOpenBcb) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'El QR no corresponde a un pago registrado.',
            ], 403);
        }

        // Acepta el aviso, pero no acredita pagos rechazados o no procesados.
        if ($datos['estado'] !== 'PROCESADO') {
            return response()->json([
                'finalizado' => true,
                'mensaje' => 'Notificación recibida; la operación no acredita el pago.',
            ], 200);
        }

        // Consulta en OpenBCB el estado oficial del QR.
        $respuestaQr = $openBcbGateway->consultarQrGateway($datos['idQR']);

        // Busca en la respuesta oficial la misma orden que indica la notificación.
        $ordenVerificada = collect(data_get($respuestaQr, 'datos.ordenes', []))
            ->first(fn ($orden) =>
                (string) data_get($orden, 'idOrdenDestinatario')
                    === (string) $datos['idOrdenDestinatario']
                && strtoupper(trim((string) data_get($orden, 'estado')))
                    === 'PROCESADO'
            );

        // Deja el pago pendiente si OpenBCB aún no confirma esa orden.
        if (! data_get($respuestaQr, 'finalizado', false) || ! $ordenVerificada) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => 'Notificación recibida; el pago queda pendiente de conciliación.',
            ], 200);
        }

        // Guarda en la base de datos la orden que OpenBCB confirmó.
        DB::transaction(function () use ($pagoOpenBcb, $ordenVerificada, $respuestaQr): void {
            $pagoOpenBcb->ordenes()->updateOrCreate(
                [
                    'codigo_orden_destinatario' => data_get($ordenVerificada,'idOrdenDestinatario'),
                ],
                [
                    'cod_moneda' => data_get($ordenVerificada, 'codMoneda'),
                    'importe' => data_get($ordenVerificada, 'importe'),
                    'fecha_operacion' => data_get(
                        $ordenVerificada,
                        'fecha',
                        data_get($ordenVerificada, 'fechaOperacion')
                    ),
                    'ci_nit_originante' => data_get($ordenVerificada, 'ciNitOriginante'),
                    'nombre_originante' => data_get($ordenVerificada, 'nombreOriginante'),
                    'cuenta_origen' => data_get($ordenVerificada, 'cuentaOrigen'),
                    'eif_origen' => data_get($ordenVerificada, 'eifOrigen'),
                    'estado' => data_get($ordenVerificada, 'estado'),
                    'eif' => data_get($ordenVerificada, 'eif'),
                    'tipo_notificacion' => data_get($ordenVerificada, 'tipoNotificacion'),
                    'metadata' => data_get(
                        $ordenVerificada,
                        'metaData',
                        data_get($respuestaQr, 'datos.metaData')
                    ),
                ]
            );
        });

        // Registra el pago confirmado y crea el seguimiento EN_REVISION del trámite
        $pagoConfirmado = $confirmarPagoOpenBcb->confirmarPago($pagoOpenBcb,$ordenVerificada);

        //  Informar a OpenBCB que el aviso fue recibido.
        return response()->json([
            'finalizado' => true,
            'mensaje' => $pagoConfirmado ? 'Notificación recibida y pago confirmado.' : 'Notificación recibida; el pago local requiere conciliación.',
        ], 200);
    }
}
