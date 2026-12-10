<?php

namespace App\Http\Controllers;

use App\Models\Certificado;
use App\Models\Pago;
use App\Models\PagoOpenBcb;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OpenBcbNotificacionController extends Controller
{
    // Recibe y procesa el aviso de pago enviado por OpenBCB.
    public function recibir(Request $solicitud): JsonResponse
    {
        // Comprueba el token Bearer configurado para las notificaciones.
        $tokenEsperado = trim((string) config('services.openbcb.notification.token'));
        $tokenRecibido = (string) $solicitud->bearerToken();

        if ($tokenEsperado === '' || $tokenRecibido === '' || ! hash_equals($tokenEsperado, $tokenRecibido))
        {
            return response()->json(['finalizado' => false, 'mensaje' => 'La solicitud requiere un token de autorización válido.',], 401);
        }

        // Valida el cuerpo según los campos del contrato de notificaciones.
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
                'mensaje' => 'Los datos de la solicitud tienen errores.',
                'errores' => array_values($validador->errors()->all()),
            ], 400);
        }

        $datos = $validador->validated();

        // Busca el QR que OpenBCB identifica en la notificación.
        $pagoOpenBcb = PagoOpenBcb::query()->where('codigo_qr', $datos['idQR'])->first();

        if (! $pagoOpenBcb) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'El QR no corresponde a un pago registrado.',
            ], 403);
        }

        DB::transaction(function () use ($pagoOpenBcb, $datos): void {
            // Guarda la orden o actualiza la existente si OpenBCB reenvía el aviso.
            $pagoOpenBcb->orden()->updateOrCreate(
                ['codigo_orden_destinatario' => $datos['idOrdenDestinatario']],
                [
                    'cod_moneda' => $datos['codMoneda'],
                    'importe' => $datos['importe'],
                    'ci_nit_originante' => $datos['ciNitOriginante'] ?? null,
                    'nombre_originante' => $datos['nombreOriginante'] ?? null,
                    'cuenta_origen' => $datos['cuentaOrigen'] ?? null,
                    'eif_origen' => $datos['eifOrigen'] ?? null,
                    'estado' => $datos['estado'],
                    'eif' => $datos['eif'] ?? null,
                    'tipo_notificacion' => $datos['tipoNotificacion'] ?? null,
                    'metadata' => $datos['metaData'] ?? null,
                ]
            );

            // Solo confirma el pago cuando OpenBCB informa PROCESADO.
            if ($datos['estado'] !== 'PROCESADO') {
                return;
            }

            // Bloquea el pago para evitar confirmarlo dos veces.
            $pago = Pago::query()->lockForUpdate()->find($pagoOpenBcb->id_pago);

            if (!$pago || $pago->fecha_validacion || round((float) $datos['importe'], 2) !== round((float) $pago->monto, 2) || mb_strtoupper(trim($datos['codMoneda']))
                !== mb_strtoupper(trim((string) $pagoOpenBcb->cod_moneda))
            ) {
                return;
            }

            // Marca como pagado el pago y los certificados relacionados.
            $pago->update(['fecha_validacion' => now()]);

            $pago->certificados()->get()->each(fn (Certificado $certificado) => $certificado->marcarComoPagado());
        });

        // Confirma a OpenBCB que la notificación quedó recibida.
        return response()->json([
            'finalizado' => true,
            'mensaje' => 'Operación ejecutada correctamente.',
            'datos' => $datos,
        ], 200);
    }
}