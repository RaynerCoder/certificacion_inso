<?php

namespace App\Services;

use App\Models\Certificado;
use App\Models\Funcionario;
use App\Models\NotificacionTramite;
use App\Models\Pago;
use App\Models\PagoOpenBcb;
use App\Models\Seguimiento;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ConfirmarPagoOpenBcbService
{
    // Valida el pago, guarda la orden y avanza el tramite en una transaccion.
    public function confirmarPago(
        PagoOpenBcb $pagoOpenBcb,
        array $ordenOpenBcb,
        array $datosOrden,
        ?string $notificacionJson = null
    ): bool {
        $estadoOrden = strtoupper(trim((string) data_get($ordenOpenBcb, 'estado')));
        $importeOrden = data_get($ordenOpenBcb, 'importe');
        $monedaOrden = strtoupper(trim((string) data_get($ordenOpenBcb, 'codMoneda')));
        $monedaQr = strtoupper(trim((string) $pagoOpenBcb->cod_moneda));

        // Solo se aceptan órdenes procesadas con importe y moneda válidos.
        if (
            $estadoOrden !== 'PROCESADO'
            || ! is_numeric($importeOrden)
            || $monedaOrden === ''
            || $monedaOrden !== $monedaQr
        ) {
            return false;
        }

        return DB::transaction(function () use (
            $pagoOpenBcb,
            $importeOrden,
            $monedaOrden,
            $ordenOpenBcb,
            $datosOrden,
            $notificacionJson
        ): bool {
            // Bloquea el pago para evitar confirmaciones simultáneas duplicadas.
            $pago = Pago::query()
                ->lockForUpdate()
                ->find($pagoOpenBcb->id_pago);

            // El importe procesado debe coincidir con el pago registrado.
            if (
                ! $pago
                || round((float) $importeOrden, 2) !== round((float) $pago->monto, 2)
            ) {
                return false;
            }

            // Guarda la orden solo despues de validar el monto y la moneda.
            $idOrdenDestinatario = trim(
                (string) data_get($ordenOpenBcb, 'idOrdenDestinatario', '')
            );

            if ($idOrdenDestinatario === '') {
                return false;
            }

            // Conserva el cuerpo original solo cuando la confirmación pasa las validaciones.
            if ($notificacionJson !== null && trim($notificacionJson) !== '') {
                $datosOrden['notificacion_json'] = $notificacionJson;
            }

            $pagoOpenBcb->ordenes()->updateOrCreate(
                ['codigo_orden_destinatario' => $idOrdenDestinatario],
                $datosOrden
            );

            // Guarda el estado local y conserva la primera fecha de validación.
            $pago->estado = Pago::ESTADO_PAGADO;
            $pago->fecha_validacion ??= now();

            // Registra al funcionario que concilia desde la aplicación.
            // Las notificaciones automáticas de OpenBCB no tienen usuario autenticado.
            if (auth()->check() && ! $pago->id_funcionario) {
                $pago->id_funcionario = auth()->id();
            }

            $pago->save();

            // El QR asociado a la orden procesada queda marcado como utilizado.
            $pagoOpenBcb->update(['estado' => PagoOpenBcb::ESTADO_UTILIZADO]);

            // Actualiza los certificados relacionados y abre su revisión.
            foreach ($pago->certificados()->get() as $certificado) {
                if ($certificado->estado === 'POR_PAGAR') {
                    $certificado->marcarComoPagado();
                    $certificado->refresh();
                }

                if ($certificado->estado === 'PAGADO') {
                    $this->registrarRevisionPosteriorAlPago(
                        $certificado,
                        (float) $importeOrden,
                        $monedaOrden
                    );
                }
            }

            return true;
        });
    }

    // Cierra la espera de pago y crea una nueva etapa EN_REVISION.
    private function registrarRevisionPosteriorAlPago(
        Certificado $certificado,
        float $importeConfirmado,
        string $monedaConfirmada
    ): void {
        $seguimientoPago = Seguimiento::query()
            ->where('id_certificado', $certificado->id)
            ->where('estado', 'PENDIENTE_PAGO')
            ->latest('id')
            ->lockForUpdate()
            ->first();

        if (! $seguimientoPago) {
            return;
        }

        // Evita duplicar la etapa aunque OpenBCB reenvíe la notificación.
        $revisionYaCreada = Seguimiento::withTrashed()
            ->where('id_seguimiento_padre', $seguimientoPago->id)
            ->where('id_certificado', $certificado->id)
            ->exists();

        if ($revisionYaCreada) {
            return;
        }

        $momentoRevision = now();
        $usuarioReceptor = $this->usuarioReceptorInicial($certificado);

        // Conserva PENDIENTE_PAGO en el historial y registra cuándo terminó esa etapa.
        $seguimientoPago->update(['fecha_derivacion' => $momentoRevision]);

        // Crea una nueva fila para que el trámite pase a revisión.
        Seguimiento::create([
            'id_seguimiento_padre' => $seguimientoPago->id,
            'id_certificado' => $certificado->id,
            'fecha_inicio' => $momentoRevision,
            'fecha_derivacion' => null,
            'fecha_final' => null,
            'descripcion_final' => null,
            'referencia' => $usuarioReceptor
                ? 'Pago confirmado por OpenBCB; inicio de revisión del trámite.'
                : 'Pago confirmado por OpenBCB; falta asignar responsable.',
            'id_usuario_anterior' => $seguimientoPago->id_usuario_siguiente,
            'id_usuario_origen' => null,
            'id_usuario_siguiente' => $usuarioReceptor?->id,
            'estado' => 'EN_REVISION',
        ]);

        // Notifica al responsable si se encontró uno activo.
        if ($usuarioReceptor) {
            NotificacionTramite::create([
                'id_usuario_destino' => $usuarioReceptor->id,
                'id_usuario_emisor' => null,
                'id_certificado' => $certificado->id,
                'titulo' => NotificacionTramite::TITULO_PAGO_CONFIRMADO_OPENBCB,
                'mensaje' => $this->mensajePagoConfirmado(
                    $importeConfirmado,
                    $monedaConfirmada
                ),
                'estado' => 'ACTIVO',
            ]);
        }
    }

    /**
     * Prepara el texto corto que verá el responsable en la notificación de pago.
     */
    private function mensajePagoConfirmado(float $importe, string $moneda): string
    {
        $importeVisible = number_format($importe, 2, ',', '.');
        $monedaVisible = strtoupper(trim($moneda));

        return "Pago confirmado: {$importeVisible} {$monedaVisible}. El trámite está listo para revisión.";
    }

    // Busca al funcionario receptor configurado y activo para el tipo de certificado.
    private function usuarioReceptorInicial(Certificado $certificado): ?User
    {
        $tipoCertificado = $certificado->tipoCertificado;
        $area = $tipoCertificado?->area;

        if (
            ! $tipoCertificado
            || ! $area
            || ! in_array((string) $area->estado, ['1', 'ACTIVO'], true)
            || ! $tipoCertificado->id_funcionario_receptor_inicial
        ) {
            return null;
        }

        $funcionario = Funcionario::query()
            ->with('usuario')
            ->whereKey($tipoCertificado->id_funcionario_receptor_inicial)
            ->whereHas('usuario', fn ($consulta) => $consulta->where('estado', 1))
            ->whereHas('cargos', fn ($consulta) => $consulta
                ->where('cargos.id_area', $area->id)
                ->where('cargos.estado', 1)
                ->whereNull('funcionarios_cargos.deleted_at'))
            ->first();

        return $funcionario?->usuario;
    }
}
