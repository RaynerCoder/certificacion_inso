<?php

namespace App\Http\Controllers;

use App\Exceptions\OpenBcbHttpException;
use App\Models\Certificado;
use App\Models\Pago;
use App\Models\PagoOpenBcb;
use App\Models\User;
use App\Services\ConfirmarPagoOpenBcbService;
use App\Services\AccesoAreasFuncionarioService;
use App\Services\GestionTramitadoresService;
use App\Services\OpenBcbService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class OpenBcbPagoController extends Controller
{
    // Recibe los servicios para consultar permisos, OpenBCB y confirmar pagos.
    public function __construct(
        private OpenBcbService $openBcbService,
        private GestionTramitadoresService $gestionTramitadores,
        private ConfirmarPagoOpenBcbService $confirmarPagoOpenBcb,
        private AccesoAreasFuncionarioService $accesoAreasFuncionario
    ) {
    }

    // Muestra el pago y el QR mas reciente del tramite autorizado.
    public function mostrarPago(Request $solicitud, Certificado $certificado)
    {
        $this->validarAccesoAlTramite($solicitud, $certificado);

        if (! $certificado->requiereEvidencia('PAGO')) {
            abort(404, 'Este trámite no tiene un pago configurado.');
        }

        $certificado->load([
            'tipoCertificado',
            'beneficiario',
            'tramitador',
            'pagos.codigosQrOpenBcb.ordenes',
        ]);

        $pago = $certificado->pagos
            ->where('tipo_pago', 'QR')
            ->sortByDesc('id')
            ->first();

        if (! $pago) {
            abort(404, 'Este trámite no tiene un pago QR registrado.');
        }

        $qrMasReciente = $pago->codigosQrOpenBcb
            ->sortByDesc('id')
            ->first();

        // El regreso debe apuntar a una bandeja que la cuenta actual pueda abrir.
        $puedeVerTramitesRegistrados = $solicitud->user()?->puede(
            'seguimientos_tramite.registrados'
        ) ?? false;
        $rutaRetornoPago = $puedeVerTramitesRegistrados
            ? 'seguimientos_tramites_registrados_funcionario'
            : 'seguimientos_mis_tramites_beneficiario';

        $datosVista = [
            'certificado' => $certificado,
            'pago' => $pago,
            'ultimoQrOpenBcb' => $qrMasReciente,
            'urlRetornoPago' => route($rutaRetornoPago),
            'nombreBandejaRetornoPago' => $puedeVerTramitesRegistrados
                ? 'Trámites registrados'
                : 'Mis trámites',
        ];

        if ($solicitud->boolean('modal')) {
            return view(
                'seguimientos_certificados.pago_tramite.contenido',
                $datosVista
            );
        }

        return view(
            'seguimientos_certificados.pago_tramite.index',
            $datosVista
        );
    }

    // Solicita a OpenBCB un QR, guarda su imagen y relaciona el QR con el pago.
    public function generarQr(Request $solicitud, Pago $pago)
    {
        $this->validarAccesoAlPago($solicitud, $pago);

        if ($pago->estado === Pago::ESTADO_PAGADO) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'Este pago ya fue confirmado.',
            ], 422);
        }

        if ($pago->tipo_pago !== 'QR') {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'El pago seleccionado no utiliza el tipo de pago QR.',
            ], 422);
        }

        if ((float) $pago->monto <= 0) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'El monto del pago debe ser mayor a cero.',
            ], 422);
        }

        $qrMasReciente = $pago->codigosQrOpenBcb()->latest('id')->first();

        $fechaVencimientoQr = $qrMasReciente?->fecha_vencimiento ?? $qrMasReciente?->created_at?->copy()->addDay();

        $qrSigueVigente = $qrMasReciente && filled($qrMasReciente->imagen_qr_path) && $fechaVencimientoQr?->isFuture();

        if ($qrSigueVigente) {
            return response()->json([
                'finalizado' => true,
                'mensaje' => 'Este pago ya tiene un código QR vigente.',
                'datos' => [
                    'idPagoOpenBcb' => $qrMasReciente->id,
                    'idPago' => $pago->id,
                    'idQr' => $qrMasReciente->codigo_qr,
                    'qrExistente' => true,
                ],
            ]);
        }

        // Prepara los datos del pago y de la cuenta receptora para POST /v1/qr.
        $cuentaDestino = config('services.openbcb.qr.cta_destino');
        
        $importe = (float) $pago->monto;

        // Arma una glosa con el tipo de certificado y el numero del tramite.
        $certificado = $pago->certificados()
            ->with('tipoCertificado')
            ->first();
        $nombreTipoCertificado = trim((string) $certificado?->tipoCertificado?->nombre);
        $glosa = 'INSO - Pago';

        if ($certificado) {
            $glosa .= ' de '.($nombreTipoCertificado !== '' ? $nombreTipoCertificado : 'Certificado');
            $glosa .= ' - Tramite '.$certificado->id;
        } else {
            $glosa .= ' #'.$pago->id;
        }

        $datosSolicitudQr = [
            'titularDestinatario' => config('services.openbcb.qr.titular_destinatario'),
            'ciNitDestinatario' => config('services.openbcb.qr.ci_nit_destinatario'),
            'eif' => config('services.openbcb.qr.eif'),
            'cuentaDestino' => $cuentaDestino,

            // Asigna el importe completo del pago a la cuenta seleccionada.
            'cuentaDestinoDistribucion' => [
                $cuentaDestino => $importe,
            ],

            'codMoneda' => config('services.openbcb.qr.cod_moneda','BOB'),
            'importe' => $importe,
            'glosa' => $glosa,
            'fechaVencimiento' => now()->addDay()->format('Y-m-d H:i:s'),
            'unicoUso' => true,
            'codigoServicio' => config('services.openbcb.qr.codigo_servicio','0'),

            // Envia el ID del pago para identificar a que pago pertenece este QR.
            'metaData' => [
                'idPago' => (int) $pago->id,
            ],
        ];

        try {
            $respuestaOpenBcb = $this->openBcbService->generarQrServicio($datosSolicitudQr);
        } catch (OpenBcbHttpException $error) {
            return response()->json(
                $error->respuestaOpenBcb,
                $error->httpStatus
            );
        }

        if (! data_get($respuestaOpenBcb, 'finalizado', false)) {
            return response()->json($respuestaOpenBcb);
        }

        $identificadorQr = data_get(
            $respuestaOpenBcb,
            'datos.idQr'
        );

        if (blank($identificadorQr)) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'OpenBCB no devolvió el identificador del QR.',
            ], 502);
        }

        $imagenQrBase64 = data_get(
            $respuestaOpenBcb,
            'datos.imagenQr'
        );

        if (blank($imagenQrBase64)) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'OpenBCB no devolvió la imagen del QR.',
            ], 502);
        }

        $qrGuardado = PagoOpenBcb::create([
            'id_pago' => $pago->id,
            'codigo_qr' => $identificadorQr,
            'importe' => $datosSolicitudQr['importe'],
            'cod_moneda' => $datosSolicitudQr['codMoneda'],
            'cuenta_destino' => $datosSolicitudQr['cuentaDestino'],
            'fecha_vencimiento' => $datosSolicitudQr['fechaVencimiento'],
            'estado' => PagoOpenBcb::ESTADO_VIGENTE,
            'glosa' => $datosSolicitudQr['glosa'],
            'unico_uso' => $datosSolicitudQr['unicoUso'],
            'datos_solicitud' => $datosSolicitudQr,
            'imagen_qr_path' => null,
        ]);

        $rutaImagenQr = null;

        try {
            $rutaImagenQr = $this->guardarImagenQr(
                $qrGuardado->id,
                $qrGuardado->created_at->format('Ymd'),
                $imagenQrBase64
            );

            $qrGuardado->update(['imagen_qr_path' => $rutaImagenQr]);
        } catch (Throwable $error) {
            if ($rutaImagenQr) {
                Storage::disk('local')->delete($rutaImagenQr);
            }

            $qrGuardado->forceDelete();

            throw $error;
        }

        return response()->json([
            'finalizado' => data_get($respuestaOpenBcb, 'finalizado'),
            'mensaje' => data_get($respuestaOpenBcb, 'mensaje'),
            'datos' => [
                'idPagoOpenBcb' => $qrGuardado->id,
                'idPago' => $pago->id,
                'idQr' => $qrGuardado->codigo_qr,
            ],
        ]);
    }

    // Consulta el QR, guarda las ordenes devueltas y revisa si el pago fue confirmado.
    public function consultarEstadoQrYRegistrarPago(
        Request $solicitud,
        PagoOpenBcb $pagoOpenBcb
    ): JsonResponse {
        $pago = $pagoOpenBcb->pago;

        if (! $pago) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'No se encontro el pago relacionado con este QR.',
            ], 404);
        }

        $this->validarAccesoAlPago($solicitud, $pago);

        $idQrSolicitado = trim((string) $pagoOpenBcb->codigo_qr);

        if ($idQrSolicitado === '') {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'Este registro no tiene un identificador de QR.',
            ], 422);
        }

        // Consulta en OpenBCB el estado actual del QR.
        try {
            $respuestaOpenBcb = $this->openBcbService->consultarEstadoQrServicio(
                $idQrSolicitado
            );
        } catch (OpenBcbHttpException $error) {
            return response()->json(
                $error->respuestaOpenBcb,
                $error->httpStatus
            );
        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'finalizado' => false,
                'mensaje' => 'No se pudo consultar el QR en OpenBCB.',
            ], 502);
        }

        if (! data_get($respuestaOpenBcb, 'finalizado', false)) {
            return response()->json($respuestaOpenBcb);
        }

        $datosQr = data_get($respuestaOpenBcb, 'datos', []);
        $idQrDevuelto = trim((string) data_get($datosQr, 'idQr', ''));
        $idEntidadDevuelta = trim((string) data_get($datosQr, 'idEntidad', ''));
        $idEntidadConfigurada = trim((string) config('services.openbcb.entity_id'));

        // Confirma que OpenBCB respondio sobre el QR de la entidad configurada.
        if (
            $idQrDevuelto === ''
            || $idQrDevuelto !== $idQrSolicitado
            || $idEntidadDevuelta === ''
            || $idEntidadDevuelta !== $idEntidadConfigurada
        ) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'La respuesta de OpenBCB no corresponde al QR de la entidad configurada.',
            ], 502);
        }

        $ordenes = data_get($datosQr, 'ordenes', []);
        $ordenes = is_array($ordenes) ? $ordenes : [];
        $pagoConfirmado = false;

        foreach ($ordenes as $orden) {
            if (! is_array($orden)) {
                continue;
            }

            // Ignora las ordenes que no pertenecen al QR consultado.
            $idQrDeLaOrden = trim((string) data_get($orden, 'idQr', ''));

            if ($idQrDeLaOrden !== $idQrSolicitado) {
                continue;
            }

            $identificadorOrden = data_get(
                $orden,
                'idOrdenDestinatario'
            );

            if (blank($identificadorOrden)) {
                continue;
            }

            // Prepara los datos de la orden oficial que se guardara si coincide con el pago.
            $datosOrden = [
                'cod_moneda' => data_get($orden, 'codMoneda'),
                'importe' => data_get($orden, 'importe'),
                'fecha_operacion' => data_get($orden, 'fecha')
                    ?? data_get($orden, 'fechaOperacion'),
                'ci_nit_originante' => data_get($orden, 'ciNitOriginante'),
                'nombre_originante' => data_get($orden, 'nombreOriginante'),
                'cuenta_origen' => data_get($orden, 'cuentaOrigen'),
                'eif_origen' => data_get($orden, 'eifOrigen'),
                'estado' => data_get($orden, 'estado'),
                'eif' => data_get($orden, 'eif'),
                'tipo_notificacion' => data_get($orden, 'tipoNotificacion'),
                'metadata' => data_get($orden, 'metaData')
                    ?? data_get($respuestaOpenBcb, 'datos.metaData'),
            ];

            // Registra el pago solo si estado, importe y moneda coinciden.
            $ordenConfirmoPago = $this->confirmarPagoOpenBcb->confirmarPago(
                $pagoOpenBcb,
                $orden,
                $datosOrden
            );

            if ($ordenConfirmoPago) {
                $pagoConfirmado = true;
            }
        }

        if ($pagoConfirmado) {
            $mensaje = 'OpenBCB confirmo el pago y el tramite paso a revision.';
        } elseif ($ordenes === []) {
            $mensaje = 'OpenBCB no devolvio ordenes pagadas. El pago sigue pendiente.';
        } else {
            $mensaje = 'OpenBCB devolvio ordenes, pero ninguna cumplio las validaciones del pago.';
        }

        return response()->json([
            'finalizado' => true,
            'mensaje' => $mensaje,
            'datos' => [
                'idQr' => $idQrDevuelto,
                'pagoConfirmado' => $pagoConfirmado,
                'ordenes' => $pagoOpenBcb->ordenes()->get(),
            ],
        ]);
    }

    // Consulta OpenBCB y devuelve la respuesta sin guardar cambios en el pago.
    public function consultarEstadoQrSinModificarPago(
        Request $solicitud,
        PagoOpenBcb $pagoOpenBcb
    ): JsonResponse {
        $pago = $pagoOpenBcb->pago;

        if (! $pago) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'No se encontro el pago relacionado con este QR.',
            ], 404);
        }

        $this->validarAccesoAlPago($solicitud, $pago);

        if (blank($pagoOpenBcb->codigo_qr)) {
            return response()->json([
                'finalizado' => false,
                'mensaje' => 'Este registro no tiene un identificador de QR.',
            ], 422);
        }

        try {
            $respuestaOpenBcb = $this->openBcbService->consultarEstadoQrServicio(
                $pagoOpenBcb->codigo_qr
            );
        } catch (OpenBcbHttpException $error) {
            return response()->json(
                $error->respuestaOpenBcb,
                $error->httpStatus
            );
        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'finalizado' => false,
                'mensaje' => 'No se pudo consultar el QR en OpenBCB.',
            ], 502);
        }

        return response()->json($respuestaOpenBcb);
    }

    // Devuelve la imagen del QR solo a una persona autorizada.
    public function mostrarImagenQr(
        Request $solicitud,
        PagoOpenBcb $pagoOpenBcb
    ) {
        $pago = $pagoOpenBcb->pago;

        if (! $pago) {
            abort(404, 'No se encontró el pago relacionado con este QR.');
        }

        $this->validarAccesoAlPago($solicitud, $pago);

        $rutaImagenQr = $pagoOpenBcb->imagen_qr_path;

        if (blank($rutaImagenQr)) {
            abort(404, 'No se encontró la imagen del código QR.');
        }

        $discoImagen = Storage::disk('local')->exists($rutaImagenQr)
            ? 'local'
            : 'public';

        if (! Storage::disk($discoImagen)->exists($rutaImagenQr)) {
            abort(404, 'No se encontró la imagen del código QR.');
        }

        // Normaliza los archivos antiguos al nombre basado en el ID de su fila QR.
        $fechaQr = $pagoOpenBcb->created_at?->format('Ymd') ?? now()->format('Ymd');
        $rutaConNombreActual = $this->rutaImagenQr($pagoOpenBcb->id, $fechaQr);

        if ($rutaImagenQr !== $rutaConNombreActual) {
            if (! Storage::disk($discoImagen)->exists($rutaConNombreActual)) {
                $movido = Storage::disk($discoImagen)->move($rutaImagenQr, $rutaConNombreActual);

                if (! $movido) {
                    abort(500, 'No se pudo actualizar el nombre del archivo QR.');
                }
            }

            $pagoOpenBcb->forceFill(['imagen_qr_path' => $rutaConNombreActual])->saveQuietly();
            $rutaImagenQr = $rutaConNombreActual;
        }

        return Storage::disk($discoImagen)->response(
            $rutaImagenQr,
            null,
            [
                'Content-Type' => 'image/jpeg',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    // Verifica que el usuario tenga acceso al tramite relacionado con el pago.
    private function validarAccesoAlPago(
        Request $solicitud,
        Pago $pago
    ): Certificado {
        $certificado = $pago->certificados()->first();

        if (! $certificado) {
            abort(404, 'El pago no está relacionado con ningún trámite.');
        }

        $this->validarAccesoAlTramite($solicitud, $certificado);

        return $certificado;
    }

    // Comprueba que el usuario pueda consultar el tramite.
    private function validarAccesoAlTramite(
        Request $solicitud,
        Certificado $certificado
    ): void {
        $usuario = $solicitud->user();
        $puedeConsultarTramite = $usuario
            && (
                $this->gestionTramitadores->usuarioPuedeConsultarTramite($usuario, $certificado)
                || $this->usuarioConAccesoDePagoEnUnidad($usuario, $certificado)
            );

        if (! $puedeConsultarTramite) {
            abort(403, 'No tiene permiso para consultar este trámite.');
        }
    }

    /** Permite al personal con permiso de pagos consultar trámites de sus áreas activas. */
    private function usuarioConAccesoDePagoEnUnidad(User $usuario, Certificado $certificado): bool
    {
        if (! $usuario->puede('pagos.ver')) {
            return false;
        }

        $certificado->loadMissing('tipoCertificado');
        $idAreaTramite = (int) $certificado->tipoCertificado?->id_area;

        if ($idAreaTramite <= 0) {
            return false;
        }

        $idsAreasVisibles = $this->accesoAreasFuncionario->idsAreasVisibles($usuario);

        return $idsAreasVisibles === null
            || in_array($idAreaTramite, $idsAreasVisibles, true);
    }

    // Decodifica y guarda la imagen QR que OpenBCB devuelve en Base64.
    private function guardarImagenQr(
        int $idFilaQr,
        string $fechaCreacion,
        string $imagenQrBase64
    ): string {
        $base64SinPrefijo = preg_replace(
            '/^data:image\/[a-zA-Z0-9.+-]+;base64,/',
            '',
            $imagenQrBase64
        );

        $contenidoImagen = base64_decode($base64SinPrefijo, true);

        if ($contenidoImagen === false) {
            throw new RuntimeException(
                'OpenBCB devolvió una imagen QR inválida.'
            );
        }

        $rutaImagenQr = $this->rutaImagenQr($idFilaQr, $fechaCreacion);

        $imagenGuardada = Storage::disk('local')->put(
            $rutaImagenQr,
            $contenidoImagen
        );

        if (! $imagenGuardada) {
            throw new RuntimeException(
                'No se pudo guardar la imagen del código QR.'
            );
        }

        return $rutaImagenQr;
    }

    // El ID de la fila del QR y su fecha forman el nombre único del archivo.
    private function rutaImagenQr(int $idFilaQr, string $fechaCreacion): string
    {
        return 'openbcb/qr/'.sprintf('qr%d%s.jpg', $idFilaQr, $fechaCreacion);
    }
}
