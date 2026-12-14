<?php

namespace App\Services;

use App\Models\Certificado;
use App\Models\EvidenciaRequisito;
use App\Models\Funcionario;
use App\Models\Natural;
use App\Models\RequisitoCertificado;
use App\Models\RequisitoTipoCertificado;
use App\Models\RevisionRequisito;
use App\Models\Seguimiento;
use App\Models\TipoCertificado;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ImportadorTramitesLote
{
    private const EVIDENCIAS_ADMITIDAS = ['PRESENCIAL', 'CALIFICACION'];

    public function __construct(private ImportadorParticipantesExcel $lectorExcel) {}

    /**
     * Tipos activos que pueden resolverse con las columnas de esta plantilla:
     * un requisito presencial, de calificación o ambos.
     */
    public function tiposDisponibles(): Collection
    {
        return TipoCertificado::query()
            ->with([
                'area',
                'tipoCertificadoRequisitos.tipoEvidencia',
                'tipoCertificadoRequisitos.dependenciasRequisitos',
            ])
            ->where('estado', 'ACTIVO')
            ->orderBy('id')
            ->get()
            ->filter(fn (TipoCertificado $tipo) => $this->tipoCompatible($tipo) && $this->receptorInicial($tipo) !== null)
            ->values();
    }

    /**
     * Procesa el archivo completo. Primero valida todas las filas; solo entonces
     * registra y cierra todos los trámites dentro de una única transacción.
     *
     * @return array{importados:int,tramites:array<int,array{id:int,solicitante:string,tipo:string}>,errores:array<int,array{fila:?int,campo:string,mensaje:string}>}
     */
    public function importar(UploadedFile $archivo, User $usuario): array
    {
        $lectura = $this->lectorExcel->leerFilasParaTramites($archivo);
        if ($lectura['errores'] !== []) {
            return $this->resultadoError($lectura['errores']);
        }

        $tipos = $this->tiposDisponibles()->keyBy('id');
        $idsCi = collect($lectura['filas'])
            ->map(fn (array $fila) => $this->normalizarClave($fila['ci']))
            ->unique()
            ->values();

        $naturales = Natural::query()
            ->with('persona.empresa')
            ->whereIn(DB::raw('LOWER(TRIM(ci))'), $idsCi->map(fn ($ci) => mb_strtolower($ci))->all())
            ->get();

        $naturalesPorClave = [];
        foreach ($naturales as $natural) {
            $persona = $natural->persona;
            if (! $persona || $persona->estado !== 'ACTIVO' || $persona->empresa) {
                continue;
            }

            $clave = $this->claveSolicitante((string) $natural->ci, (string) $natural->complemento);
            $naturalesPorClave[$clave] ??= $natural;
        }

        $idsPersonas = collect($naturalesPorClave)->map(fn (Natural $natural) => (int) $natural->id_persona)->unique();
        $idsTipos = $tipos->keys()->map(fn ($id) => (int) $id);
        $tramitesAbiertos = Certificado::query()
            ->whereIn('id_persona_beneficiario', $idsPersonas)
            ->whereIn('id_tipo_certificado', $idsTipos)
            ->whereIn('estado', ['EN_REVISION', 'OBSERVADO', 'POR_PAGAR', 'PAGADO'])
            ->get(['id_persona_beneficiario', 'id_tipo_certificado'])
            ->mapWithKeys(fn (Certificado $certificado) => [
                $this->claveTramite((int) $certificado->id_persona_beneficiario, (int) $certificado->id_tipo_certificado) => true,
            ]);

        $receptores = [];
        $errores = [];
        $filasParaRegistrar = [];
        $clavesEnArchivo = [];

        foreach ($lectura['filas'] as $fila) {
            $numeroFila = $fila['fila'];
            $tipo = $tipos->get($fila['id_tipo_certificado']);

            if (! $tipo) {
                $this->agregarError($errores, $numeroFila, 'ID tipo de certificado', 'El ID no corresponde a un tipo activo admitido para esta carga.');
                continue;
            }

            $claveSolicitante = $this->claveSolicitante($fila['ci'], $fila['complemento']);
            $natural = $naturalesPorClave[$claveSolicitante] ?? null;
            if (! $natural) {
                $this->agregarError($errores, $numeroFila, 'CI *', 'No se encontró una persona natural activa con ese CI y complemento. Regístrala primero en Personas y Empresas.');
                continue;
            }

            $asignaciones = $tipo->tipoCertificadoRequisitos
                ->where('estado', 'ACTIVO')
                ->values();
            $asignacionAsistencia = $asignaciones->first(
                fn (RequisitoTipoCertificado $asignacion) => mb_strtoupper((string) $asignacion->tipoEvidencia?->codigo) === 'PRESENCIAL'
            );
            $asignacionNota = $asignaciones->first(
                fn (RequisitoTipoCertificado $asignacion) => mb_strtoupper((string) $asignacion->tipoEvidencia?->codigo) === 'CALIFICACION'
            );
            $asistencia = $fila['asistencia_verificada'];
            $nota = $fila['nota'];

            if ($asignacionAsistencia && $asistencia !== 'SI') {
                $this->agregarError($errores, $numeroFila, 'Asistencia verificada', 'Este certificado requiere asistencia verificada en Sí.');
            } elseif (! $asignacionAsistencia && $asistencia !== '') {
                $this->agregarError($errores, $numeroFila, 'Asistencia verificada', 'Este certificado no requiere asistencia; deja la celda vacía.');
            }

            if ($asignacionNota && $nota === null) {
                $this->agregarError($errores, $numeroFila, 'Nota', 'Este tipo de certificado requiere una nota.');
            } elseif (! $asignacionNota && $nota !== null) {
                $this->agregarError($errores, $numeroFila, 'Nota', 'Este tipo de certificado no requiere nota; deja la celda vacía.');
            } elseif ($asignacionNota && $nota !== null) {
                $minima = $asignacionNota->calificacion_minima_aprobacion;
                if ($minima === null) {
                    $this->agregarError($errores, $numeroFila, 'Nota', 'El requisito no tiene configurada una nota mínima; revisa la configuración del certificado.');
                } elseif ($nota < (float) $minima) {
                    $this->agregarError($errores, $numeroFila, 'Nota', 'La nota debe ser igual o mayor a '.$minima.' para finalizar el trámite.');
                }
            }

            if (! array_key_exists((int) $tipo->id, $receptores)) {
                $receptores[$tipo->id] = $this->receptorInicial($tipo);
            }
            $receptor = $receptores[$tipo->id];
            if (! $receptor) {
                $this->agregarError($errores, $numeroFila, 'ID tipo de certificado', 'El tipo no tiene un funcionario receptor activo configurado para su área.');
                continue;
            }

            if (! $usuario->tieneRol('administrador') && (int) $receptor->usuario?->id !== (int) $usuario->id) {
                $this->agregarError($errores, $numeroFila, 'ID tipo de certificado', 'Tu usuario no es el funcionario receptor de este tipo de certificado.');
            }

            $idBeneficiario = (int) $natural->id_persona;
            if ($tramitesAbiertos->has($this->claveTramite($idBeneficiario, (int) $tipo->id))) {
                $this->agregarError($errores, $numeroFila, 'CI *', 'Este solicitante ya tiene un trámite abierto para este tipo de certificado.');
            }

            $claveCarga = $claveSolicitante.'|'.$tipo->id;
            if (isset($clavesEnArchivo[$claveCarga])) {
                $this->agregarError($errores, $numeroFila, 'CI *', 'El solicitante ya tiene otra fila para este tipo de certificado en el mismo archivo.');
            } else {
                $clavesEnArchivo[$claveCarga] = true;
            }

            $filasParaRegistrar[] = [
                'fila' => $numeroFila,
                'natural' => $natural,
                'tipo' => $tipo,
                'receptor' => $receptor,
                'asignaciones' => $asignaciones,
                'nota' => $nota,
                'descripcion_final' => $fila['descripcion_final'],
            ];
        }

        if ($errores !== []) {
            return $this->resultadoError($errores);
        }

        try {
            $tramites = DB::transaction(function () use ($filasParaRegistrar, $usuario): array {
                $registrados = [];

                foreach ($filasParaRegistrar as $fila) {
                    /** @var Natural $natural */
                    $natural = $fila['natural'];
                    /** @var TipoCertificado $tipo */
                    $tipo = $fila['tipo'];
                    /** @var Funcionario $receptor */
                    $receptor = $fila['receptor'];
                    $momento = now();

                    $certificado = Certificado::create([
                        'id_tipo_certificado' => $tipo->id,
                        'id_persona_beneficiario' => $natural->id_persona,
                        'id_persona_tramitador' => $natural->id_persona,
                        'descripcion' => $tipo->nombre,
                        'estado' => 'EN_REVISION',
                    ]);

                    foreach ($fila['asignaciones'] as $asignacion) {
                        $codigoEvidencia = mb_strtoupper((string) $asignacion->tipoEvidencia?->codigo);
                        $requisito = RequisitoCertificado::create([
                            'id_certificado' => $certificado->id,
                            'id_requisito' => $asignacion->id_requisito,
                            'orden' => $asignacion->orden,
                            'cumple' => 'SI',
                            'estado' => 'ACTIVO',
                        ]);

                        $evidencia = null;
                        if ($codigoEvidencia === 'PRESENCIAL') {
                            $evidencia = EvidenciaRequisito::create([
                                'id_requisito_certificado' => $requisito->id,
                                'id_tipo_evidencia' => $asignacion->id_tipo_evidencia,
                                'valor' => 'Asistencia verificada: Sí',
                                'estado' => 'REGISTRADO',
                                'id_usuario_registro' => $usuario->id,
                                'id_usuario_modificacion' => $usuario->id,
                            ]);
                        }

                        RevisionRequisito::create([
                            'id_requisito_certificado' => $requisito->id,
                            'id_evidencia_requisito' => $evidencia?->id,
                            'id_usuario_revisor' => $usuario->id,
                            'resultado_cumple' => 'SI',
                            'calificacion_obtenida' => $codigoEvidencia === 'CALIFICACION' ? $fila['nota'] : null,
                            'estado' => 'ACTIVO',
                        ]);
                    }

                    $seguimientoInicial = Seguimiento::create([
                        'id_seguimiento_padre' => null,
                        'id_certificado' => $certificado->id,
                        'fecha_inicio' => $momento,
                        'fecha_derivacion' => null,
                        'fecha_final' => null,
                        'descripcion_final' => null,
                        'referencia' => null,
                        'id_usuario_anterior' => null,
                        'id_usuario_origen' => $usuario->id,
                        'id_usuario_siguiente' => $receptor->usuario->id,
                        'estado' => 'EN_REVISION',
                    ]);

                    $certificado->update(['estado' => 'APROBADO']);
                    $seguimientoInicial->update([
                        'fecha_derivacion' => $momento,
                    ]);

                    // Registra que todos los requisitos ya cumplen antes del cierre del trámite importado.
                    $seguimientoAprobado = Seguimiento::create([
                        'id_seguimiento_padre' => $seguimientoInicial->id,
                        'id_certificado' => $certificado->id,
                        'fecha_inicio' => $momento,
                        'fecha_derivacion' => null,
                        'fecha_final' => null,
                        'descripcion_final' => null,
                        'referencia' => 'Todos los requisitos cumplen; trámite pendiente de cierre.',
                        'id_usuario_anterior' => $receptor->usuario->id,
                        'id_usuario_origen' => $usuario->id,
                        'id_usuario_siguiente' => $receptor->usuario->id,
                        'estado' => 'APROBADO',
                    ]);

                    $seguimientoAprobado->update(['fecha_derivacion' => $momento]);

                    Seguimiento::create([
                        'id_seguimiento_padre' => $seguimientoAprobado->id,
                        'id_certificado' => $certificado->id,
                        'fecha_inicio' => $momento,
                        'fecha_derivacion' => $momento,
                        'fecha_final' => $momento,
                        'descripcion_final' => $fila['descripcion_final'],
                        'referencia' => null,
                        'id_usuario_anterior' => $receptor->usuario->id,
                        'id_usuario_origen' => $usuario->id,
                        'id_usuario_siguiente' => null,
                        'estado' => 'FINALIZADO',
                    ]);

                    // El trámite importado ya está cerrado, por eso el certificado también queda FINALIZADO.
                    $certificado->update(['estado' => 'FINALIZADO']);

                    $registrados[] = [
                        'id' => (int) $certificado->id,
                        'solicitante' => trim(implode(' ', array_filter([
                            $natural->nombres,
                            $natural->apellido_paterno,
                            $natural->apellido_materno,
                        ]))),
                        'tipo' => (string) $tipo->nombre,
                    ];
                }

                return $registrados;
            });

            return [
                'importados' => count($tramites),
                'tramites' => $tramites,
                'errores' => [],
            ];
        } catch (Throwable $error) {
            Log::error('Falló la carga por lote de trámites. La transacción fue cancelada.', [
                'exception' => $error,
                'filas' => count($filasParaRegistrar),
            ]);

            return $this->resultadoError([[
                'fila' => null,
                'campo' => 'Archivo',
                'mensaje' => 'No se registró ningún trámite porque ocurrió un error al guardar el lote. Revisa la configuración y vuelve a intentarlo.',
            ]]);
        }
    }

    private function tipoCompatible(TipoCertificado $tipo): bool
    {
        $asignaciones = $tipo->tipoCertificadoRequisitos
            ->where('estado', 'ACTIVO')
            ->values();

        if ($asignaciones->count() < 1) {
            return false;
        }

        $asistencia = 0;
        $calificacion = 0;
        foreach ($asignaciones as $asignacion) {
            $codigo = mb_strtoupper((string) $asignacion->tipoEvidencia?->codigo);
            if (! in_array($codigo, self::EVIDENCIAS_ADMITIDAS, true)) {
                return false;
            }

            if ($asignacion->dependenciasRequisitos->contains(fn ($dependencia) => $dependencia->estado === 'ACTIVO')) {
                return false;
            }

            if ($codigo === 'PRESENCIAL') {
                $asistencia++;
            } else {
                $calificacion++;
                if ($asignacion->calificacion_minima_aprobacion === null) {
                    return false;
                }
            }
        }

        return $asistencia <= 1
            && $calificacion <= 1
            && ($asistencia + $calificacion) >= 1;
    }

    private function receptorInicial(TipoCertificado $tipo): ?Funcionario
    {
        if (! $tipo->id_area) {
            return null;
        }

        return Funcionario::query()
            ->with('usuario')
            ->whereKey($tipo->id_funcionario_receptor_inicial)
            ->whereHas('usuario', fn ($query) => $query->where('estado', 1))
            ->whereHas('cargos', fn ($query) => $query
                ->where('cargos.id_area', $tipo->id_area)
                ->where('cargos.estado', 1)
                ->whereNull('funcionarios_cargos.deleted_at'))
            ->first();
    }

    private function claveSolicitante(string $ci, string $complemento): string
    {
        return $this->normalizarClave($ci).'|'.$this->normalizarClave($complemento);
    }

    private function claveTramite(int $idPersona, int $idTipo): string
    {
        return $idPersona.'|'.$idTipo;
    }

    private function normalizarClave(string $valor): string
    {
        return Str::upper(trim($valor));
    }

    private function agregarError(array &$errores, ?int $fila, string $campo, string $mensaje): void
    {
        $errores[] = compact('fila', 'campo', 'mensaje');
    }

    private function resultadoError(array $errores): array
    {
        return [
            'importados' => 0,
            'tramites' => [],
            'errores' => $errores,
        ];
    }
}
