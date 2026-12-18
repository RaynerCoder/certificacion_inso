<?php

namespace App\Http\Controllers;

use App\Models\PagoOpenBcb;
use App\Models\OpenbcbCredencial;
use App\Services\ConfirmarPagoOpenBcbService;
use App\Services\OpenBcbService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class OpenBcbNotificacionController extends Controller
{
    private const MENSAJE_NOTIFICACION_RECIBIDA = 'Operación ejecutada correctamente';
    private const MENSAJE_SOLICITUD_INVALIDA = 'Los datos de la solicitud tiene errores';
    private const MENSAJE_TOKEN_REQUERIDO = 'La solicitud requiere un token de autorización';
    private const MENSAJE_ACCESO_PROHIBIDO = 'El acceso al recurso solicitado está prohibido';

    // Recibe la notificacion, verifica el QR y procesa el pago correspondiente.
    public function recibirNotificacionPago(
        Request $solicitud,
        ConfirmarPagoOpenBcbService $confirmarPago,
        OpenBcbService $openBcb
    ): JsonResponse {
        // Comprueba que el aviso tenga el token Bearer configurado.
        $credencialesEntidad = OpenbcbCredencial::query()
            ->where('id_entidad', (string) config('services.openbcb.entity_id'))
            ->first();
        $tokenEsperado = trim((string) (
            $credencialesEntidad?->token_notificacion
            ?: config('services.openbcb.notification.token')
        ));
        $tokenRecibido = trim(
            (string) $solicitud->bearerToken()
        );

        if (
            $tokenEsperado === ''
            || $tokenRecibido === ''
            || ! hash_equals($tokenEsperado, $tokenRecibido)
        ) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => self::MENSAJE_TOKEN_REQUERIDO,
                'datos' => '',
            ], 401);
        }

        // Valida los datos necesarios para identificar y comprobar el pago.
        $validador = Validator::make(
            $solicitud->all(),
            [
                'idQR' => ['required', 'string', 'max:100'],
                'idOrdenDestinatario' => ['required', 'string', 'max:100'],
                'eif' => ['nullable', 'string', 'max:50'],
                'ciNitOriginante' => ['nullable', 'string', 'max:30'],
                'nombreOriginante' => ['nullable', 'string', 'max:255'],
                'cuentaOrigen' => ['nullable', 'string', 'max:100'],
                'eifOrigen' => ['nullable', 'string', 'max:50'],
                'tipoNotificacion' => ['nullable', 'in:T1,T2'],
                'codMoneda' => ['required', 'string'],
                'importe' => ['required', 'numeric'],
                'estado' => ['required', 'in:PROCESADO,RECHAZADO,NO PROCESADO'],
                'metaData' => ['nullable', 'array'],
            ],
            [],
            [
                'idQR' => 'idQR',
                'idOrdenDestinatario' => 'idOrdenDestinatario',
                'codMoneda' => 'codMoneda',
                'importe' => 'importe',
                'estado' => 'estado',
            ]
        );

        if ($validador->fails()) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => self::MENSAJE_SOLICITUD_INVALIDA,
                'errores' => array_values($validador->errors()->all()),
            ], 400);
        }

        $datos = $validador->validated();

        // Busca el pago registrado en el sistema que corresponde al codigo QR.
        $pagoOpenBcb = PagoOpenBcb::query()
            ->where('codigo_qr', $datos['idQR'])
            ->first();

        if (! $pagoOpenBcb) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => self::MENSAJE_ACCESO_PROHIBIDO,
                'datos' => '',
            ], 403);
        }

        // Reconoce el aviso, pero no confirma una operacion que no fue procesada.
        if (strtoupper(trim($datos['estado'])) !== 'PROCESADO') {
            return response()->json([
                'finalizado' => true,
                'mensaje' => self::MENSAJE_NOTIFICACION_RECIBIDA,
                'datos' => $datos,
            ], 200);
        }

        // Consulta el QR para confirmar la orden con la respuesta oficial.
        try {
            $respuestaQr = $openBcb->consultarEstadoQrServicio($datos['idQR']);
        } catch (Throwable $error) {
            report($error);

            return response()->json([
                'finalizado' => true,
                'mensaje' => self::MENSAJE_NOTIFICACION_RECIBIDA,
                'datos' => $datos,
            ], 200);
        }

        if (! data_get($respuestaQr, 'finalizado', false)) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => self::MENSAJE_NOTIFICACION_RECIBIDA,
                'datos' => $datos,
            ], 200);
        }

        // Compara el QR consultado con el codigo QR de la notificacion.
        $idQrConsultado = trim((string) data_get($respuestaQr, 'datos.idQr', ''));
        $idEntidadConsultada = trim((string) data_get($respuestaQr, 'datos.idEntidad', ''));
        $idEntidadConfigurada = trim((string) config('services.openbcb.entity_id'));
        $idQrNotificado = trim((string) $datos['idQR']);

        if (
            $idQrConsultado === ''
            || $idQrConsultado !== $idQrNotificado
            || $idEntidadConsultada === ''
            || $idEntidadConsultada !== $idEntidadConfigurada
        ) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => self::MENSAJE_NOTIFICACION_RECIBIDA,
                'datos' => $datos,
            ], 200);
        }

        // Busca la orden solo si pertenece al QR y coincide con el aviso recibido.
        $ordenesQr = data_get($respuestaQr, 'datos.ordenes', []);
        $ordenesQr = is_array($ordenesQr) ? $ordenesQr : [];
        $ordenEncontrada = null;

        foreach ($ordenesQr as $orden) {
            if (! is_array($orden)) {
                continue;
            }

            $idOrdenQr = trim(
                (string) data_get($orden, 'idOrdenDestinatario', '')
            );
            $idQrDeLaOrden = trim(
                (string) data_get($orden, 'idQr', '')
            );

            if (
                $idOrdenQr === trim((string) $datos['idOrdenDestinatario'])
                && $idQrDeLaOrden === $idQrNotificado
            ) {
                $ordenEncontrada = $orden;
                break;
            }
        }

        if (! $ordenEncontrada) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => self::MENSAJE_NOTIFICACION_RECIBIDA,
                'datos' => $datos,
            ], 200);
        }

        // Comprueba que OpenBCB confirme la orden como procesada.
        $estadoOrden = strtoupper(
            trim((string) data_get($ordenEncontrada, 'estado', ''))
        );

        if ($estadoOrden !== 'PROCESADO') {
            return response()->json([
                'finalizado' => true,
                'mensaje' => self::MENSAJE_NOTIFICACION_RECIBIDA,
                'datos' => $datos,
            ], 200);
        }

        // Comprueba que el importe y la moneda del aviso coincidan con la orden oficial.
        $monedaAviso = strtoupper(trim((string) $datos['codMoneda']));
        $monedaOrden = strtoupper(
            trim((string) data_get($ordenEncontrada, 'codMoneda', ''))
        );
        $importeAviso = round((float) $datos['importe'], 2);
        $importeOrden = data_get($ordenEncontrada, 'importe');

        if (
            ! is_numeric($importeOrden)
            || $monedaOrden === ''
            || $monedaAviso !== $monedaOrden
            || $importeAviso !== round((float) $importeOrden, 2)
        ) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => self::MENSAJE_NOTIFICACION_RECIBIDA,
                'datos' => $datos,
            ], 200);
        }

        // Prepara los datos oficiales de la orden para guardarlos.
        $datosOrden = [
            'cod_moneda' => data_get($ordenEncontrada, 'codMoneda'),
            'importe' => data_get($ordenEncontrada, 'importe'),
            'fecha_operacion' => data_get($ordenEncontrada, 'fecha')
                ?? data_get($ordenEncontrada, 'fechaOperacion'),
            'ci_nit_originante' => data_get($ordenEncontrada, 'ciNitOriginante'),
            'nombre_originante' => data_get($ordenEncontrada, 'nombreOriginante'),
            'cuenta_origen' => data_get($ordenEncontrada, 'cuentaOrigen'),
            'eif_origen' => data_get($ordenEncontrada, 'eifOrigen'),
            'estado' => data_get($ordenEncontrada, 'estado'),
            'eif' => data_get($ordenEncontrada, 'eif'),
            'tipo_notificacion' => data_get($ordenEncontrada, 'tipoNotificacion'),
            'metadata' => data_get($ordenEncontrada, 'metaData')
                ?? data_get($respuestaQr, 'datos.metaData'),
        ];

        // El servicio valida el pago y guarda la orden solo si los datos coinciden.
        $pagoConfirmado = $confirmarPago->confirmarPago(
            $pagoOpenBcb,
            $ordenEncontrada,
            $datosOrden
        );

        if (! $pagoConfirmado) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => self::MENSAJE_NOTIFICACION_RECIBIDA,
                'datos' => $datos,
            ], 200);
        }

        // Devuelve el acuse de recepcion definido para la notificacion.
        return response()->json([
            'finalizado' => true,
            'mensaje' => self::MENSAJE_NOTIFICACION_RECIBIDA,
            'datos' => $datos,
        ], 200);
    }
}
