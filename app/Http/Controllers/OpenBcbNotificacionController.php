<?php

namespace App\Http\Controllers;

use App\Models\PagoOpenBcb;
use App\Services\ConfirmarPagoOpenBcbService;
use App\Services\OpenBcbService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OpenBcbNotificacionController extends Controller
{
    // Recibe la notificacion, verifica el QR y procesa el pago correspondiente.
    public function recibirNotificacionPago(
        Request $solicitud,
        ConfirmarPagoOpenBcbService $confirmarPago,
        OpenBcbService $openBcb
    ): JsonResponse {
        // Comprueba que el aviso tenga el token Bearer configurado.
        $tokenEsperado = trim(
            (string) config('services.openbcb.notification.token')
        );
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
                'mensaje' => 'Falta el token Bearer o no coincide con el configurado.',
            ], 401);
        }

        // Comprueba que el aviso tenga los campos y formatos requeridos.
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
                'mensaje' => 'La notificacion contiene datos invalidos.',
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
                'mensaje' => 'No existe un pago registrado para el codigo QR recibido.',
            ], 403);
        }

        // Reconoce el aviso, pero no confirma una operacion que no fue procesada.
        if (strtoupper(trim($datos['estado'])) !== 'PROCESADO') {
            return response()->json([
                'finalizado' => true,
                'mensaje' => 'Aviso recibido, pero el pago no fue confirmado.',
                'datos' => $datos,
            ], 200);
        }

        // Consulta a OpenBCB para verificar el estado actual del QR.
        $respuestaQr = $openBcb->consultarEstadoQrServicio($datos['idQR']);

        if (! data_get($respuestaQr, 'finalizado', false)) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => 'Aviso recibido, pero no se pudo verificar el QR. El pago sigue pendiente.',
                'datos' => $datos,
            ], 200);
        }

        // Compara el QR consultado con el codigo QR de la notificacion.
        $idQrConsultado = trim((string) data_get($respuestaQr, 'datos.idQr', ''));
        $idQrNotificado = trim((string) $datos['idQR']);

        if ($idQrConsultado === '' || $idQrConsultado !== $idQrNotificado) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => 'Aviso recibido, pero el QR consultado no coincide. El pago sigue pendiente.',
                'datos' => $datos,
            ], 200);
        }

        // Busca la orden indicada en el aviso dentro de la respuesta del QR.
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

            if ($idOrdenQr === trim((string) $datos['idOrdenDestinatario'])) {
                $ordenEncontrada = $orden;
                break;
            }
        }

        if (! $ordenEncontrada) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => 'Aviso recibido, pero la orden no aparecio en la consulta del QR. El pago sigue pendiente.',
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
                'mensaje' => 'La orden no figura como procesada en OpenBCB. El pago sigue pendiente.',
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
                'mensaje' => 'La orden fue procesada, pero sus datos no coinciden con el pago registrado. El pago no se confirmo.',
                'datos' => $datos,
            ], 200);
        }

        // Informa que OpenBCB confirmo la orden y el pago se registro correctamente.
        return response()->json([
            'finalizado' => true,
            'mensaje' => 'OpenBCB confirmo la orden. El pago se registro y el tramite paso a revision.',
            'datos' => $datos,
        ], 200);
    }
}
