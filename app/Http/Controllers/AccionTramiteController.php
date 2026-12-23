<?php

namespace App\Http\Controllers;

use App\Models\AccionTramite;
use App\Models\Certificado;
use App\Models\CertificadoEmitido;
use App\Models\MotivoAccionTramite;
use App\Models\Seguimiento;
use App\Services\GestionTramitadoresService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Registra acciones administrativas separadas del historial de derivaciones. */
class AccionTramiteController extends Controller
{
    public function __construct(private GestionTramitadoresService $gestionTramitadores) {}

    /** Devuelve los motivos activos de una clase de acción. */
    public function motivosPorTipo(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'tipo_accion' => ['required', 'string', Rule::in(MotivoAccionTramite::TIPOS_ACCION)],
        ]);

        $motivos = MotivoAccionTramite::query()
            ->where('tipo_accion', $datos['tipo_accion'])
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'requiere_detalle']);

        return response()->json(['data' => $motivos]);
    }

    /** Cancela el trámite completo mientras está por pagar o asignado para corregir. */
    public function cancelarTramite(Request $request, Certificado $certificado): JsonResponse
    {
        $usuario = $request->user();
        abort_unless(
            $usuario && $this->gestionTramitadores->usuarioPuedeResponderCorreccion($usuario, $certificado),
            403
        );

        $datos = $request->validate([
            'id_motivo_accion' => [
                'required',
                'integer',
                Rule::exists('motivos_acciones_tramites', 'id')
                    ->where('tipo_accion', 'CANCELAR_TRAMITE')
                    ->where('estado', 'ACTIVO')
                    ->whereNull('deleted_at'),
            ],
            'detalle' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($certificado, $datos) {
            $tramite = Certificado::query()->lockForUpdate()->findOrFail($certificado->id);

            if (! in_array($tramite->estado, ['POR_PAGAR', 'OBSERVADO'], true)) {
                throw ValidationException::withMessages([
                    'id_motivo_accion' => 'Solo se puede cancelar un trámite por pagar o asignado para corrección.',
                ]);
            }

            // Busca y bloquea la etapa que corresponde al estado actual del trámite.
            $consultaSeguimientoActual = $tramite->seguimientos()
                ->whereNull('fecha_derivacion');

            if ($tramite->estado === 'OBSERVADO') {
                $consultaSeguimientoActual
                    ->whereIn('estado', Seguimiento::ESTADOS_MOVIMIENTO_CORRECCION)
                    ->where('id_usuario_siguiente', $usuario->id);
            } else {
                $consultaSeguimientoActual->where('estado', 'PENDIENTE_PAGO');
            }

            $seguimientoActual = $consultaSeguimientoActual
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($tramite->estado === 'OBSERVADO') {
                $asignacionActivaValida = $seguimientoActual
                    && in_array($seguimientoActual->estado, Seguimiento::ESTADOS_MOVIMIENTO_CORRECCION, true)
                    && (int) $seguimientoActual->id_usuario_siguiente === (int) $usuario->id;

                if (! $asignacionActivaValida) {
                    abort(403, 'El trámite observado no está asignado a su cuenta para corregir.');
                }
            }

            $motivo = $this->motivoActivo($datos['id_motivo_accion'], 'CANCELAR_TRAMITE');
            $detalle = $this->detalleValidado($motivo, $datos['detalle'] ?? null);

            $accion = AccionTramite::create([
                'id_motivo_accion' => $motivo->id,
                'detalle' => $detalle,
                'estado' => 'ACTIVO',
            ]);

            $accion->cancelacionTramite()->create([
                'id_certificado' => $tramite->id,
            ]);

            $momentoCancelacion = now();

            // Cierra la etapa pendiente sin borrar su registro histórico.
            if ($seguimientoActual) {
                $seguimientoActual->update([
                    'fecha_derivacion' => $momentoCancelacion,
                ]);
            }

            $tramite->update(['estado' => 'CANCELADO']);

            // Registra el cierre en la cadena de seguimiento del mismo trámite.
            Seguimiento::create([
                'id_seguimiento_padre' => $seguimientoActual?->id,
                'id_certificado' => $tramite->id,
                'fecha_inicio' => $momentoCancelacion,
                'fecha_derivacion' => $momentoCancelacion,
                'fecha_final' => $momentoCancelacion,
                'descripcion_final' => null,
                'referencia' => null,
                'id_usuario_anterior' => $seguimientoActual?->id_usuario_siguiente,
                'id_usuario_origen' => $usuario->id,
                'id_usuario_siguiente' => null,
                'estado' => 'CANCELADO',
            ]);

            return response()->json([
                'message' => 'El trámite fue cancelado.',
                'data' => $accion->load('motivoAccion', 'cancelacionTramite.certificado'),
            ], 201);
        });
    }

    /** Anula una emisión individual y conserva el documento y su historial. */
    public function anularCertificadoEmitido(
        Request $request,
        Certificado $certificado,
        CertificadoEmitido $emision
    ): JsonResponse {
        abort_unless($request->user()?->puede('certificados.emitir'), 403);
        abort_unless((int) $emision->id_certificado === (int) $certificado->id, 404);

        $datos = $request->validate([
            'id_motivo_accion' => [
                'required',
                'integer',
                Rule::exists('motivos_acciones_tramites', 'id')
                    ->where('tipo_accion', 'ANULAR_CERTIFICADO')
                    ->where('estado', 'ACTIVO')
                    ->whereNull('deleted_at'),
            ],
            'detalle' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($datos, $certificado, $emision) {
            $tramite = Certificado::query()->lockForUpdate()->findOrFail($certificado->id);
            $documento = CertificadoEmitido::query()->lockForUpdate()->findOrFail($emision->id);
            abort_unless((int) $documento->id_certificado === (int) $tramite->id, 404);

            if (! $documento->estaVigente()) {
                throw ValidationException::withMessages([
                    'id_motivo_accion' => 'Este certificado no está vigente o ya fue anulado.',
                ]);
            }

            $motivo = $this->motivoActivo($datos['id_motivo_accion'], 'ANULAR_CERTIFICADO');
            $detalle = $this->detalleValidado($motivo, $datos['detalle'] ?? null);

            $accion = AccionTramite::create([
                'id_motivo_accion' => $motivo->id,
                'detalle' => $detalle,
                'estado' => 'ACTIVO',
            ]);

            $accion->certificadoEmitidoAfectado()->create([
                'id_certificado_emitido' => $documento->id,
            ]);

            $documento->update(['estado' => 'ANULADO']);
            $tramite->update([
                // El trámite solo conserva EMITIDO si todavía tiene alguna emisión activa.
                // Si se anuló la última, no debe volver a APROBADO: ya no queda emisión vigente.
                'estado' => $tramite->emisiones()->where('estado', 'EMITIDO')->exists()
                    ? 'EMITIDO'
                    : 'ANULADO',
            ]);

            return response()->json([
                'message' => 'El certificado emitido fue anulado.',
                'data' => $accion->load('motivoAccion', 'certificadoEmitidoAfectado.certificadoEmitido'),
            ], 201);
        });
    }

    /** Registra una ampliación de vigencia sobre una emisión concreta. */
    public function ampliarCertificadoEmitido(Request $request, CertificadoEmitido $emision): JsonResponse
    {
        abort_unless($request->user()?->puede('certificados.emitir'), 403);

        $datos = $request->validate([
            'id_motivo_accion' => [
                'required',
                'integer',
                Rule::exists('motivos_acciones_tramites', 'id')
                    ->where('tipo_accion', 'AMPLIAR_CERTIFICADO')
                    ->where('estado', 'ACTIVO')
                    ->whereNull('deleted_at'),
            ],
            'fecha_vigencia_nueva' => ['required', 'date'],
            'detalle' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($datos, $emision) {
            $documento = CertificadoEmitido::query()->lockForUpdate()->findOrFail($emision->id);

            if (! $documento->estaVigente()) {
                throw ValidationException::withMessages([
                    'fecha_vigencia_nueva' => 'No se puede ampliar un certificado que ya fue anulado.',
                ]);
            }

            $motivo = $this->motivoActivo($datos['id_motivo_accion'], 'AMPLIAR_CERTIFICADO');
            $detalle = $this->detalleValidado($motivo, $datos['detalle'] ?? null);
            $fechaNueva = Carbon::parse($datos['fecha_vigencia_nueva'])->startOfDay();
            $fechaBase = $documento->fecha_fin?->copy()->startOfDay() ?? today()->startOfDay();
            if ($fechaBase->lt(today()->startOfDay())) {
                $fechaBase = today()->startOfDay();
            }

            if (! $fechaNueva->gt($fechaBase)) {
                throw ValidationException::withMessages([
                    'fecha_vigencia_nueva' => 'La nueva fecha debe ser posterior a la vigencia actual.',
                ]);
            }

            $accion = AccionTramite::create([
                'id_motivo_accion' => $motivo->id,
                'detalle' => $detalle,
                'estado' => 'ACTIVO',
            ]);

            $accion->certificadoEmitidoAfectado()->create([
                'id_certificado_emitido' => $documento->id,
                'fecha_vigencia_nueva' => $fechaNueva->toDateString(),
            ]);

            $documento->update([
                'fecha_fin' => $fechaNueva->toDateString(),
                'estado' => 'EMITIDO',
            ]);

            return response()->json([
                'message' => 'La vigencia del certificado fue ampliada.',
                'data' => $accion->load('motivoAccion', 'certificadoEmitidoAfectado.certificadoEmitido'),
            ], 201);
        });
    }

    private function motivoActivo(int $idMotivo, string $tipoAccion): MotivoAccionTramite
    {
        return MotivoAccionTramite::query()
            ->whereKey($idMotivo)
            ->where('tipo_accion', $tipoAccion)
            ->where('estado', 'ACTIVO')
            ->firstOrFail();
    }

    private function detalleValidado(MotivoAccionTramite $motivo, ?string $detalle): ?string
    {
        $detalle = filled($detalle) ? trim($detalle) : null;

        if ($motivo->requiere_detalle && $detalle === null) {
            throw ValidationException::withMessages([
                'detalle' => 'Explique el motivo seleccionado.',
            ]);
        }

        return $detalle;
    }
}
