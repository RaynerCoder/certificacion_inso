<?php

namespace App\Services;

use App\Models\Natural;
use App\Models\Persona;
use App\Models\Role;
use App\Models\Territorio;
use App\Models\User;
use App\Support\NombreUsuarioPersona;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PharData;
use RecursiveIteratorIterator;
use Throwable;

class ImportadorParticipantesExcel
{
    private const MAX_ARCHIVO_BYTES = 5 * 1024 * 1024;
    private const MAX_CONTENIDO_BYTES = 20 * 1024 * 1024;
    private const MAX_XML_BYTES = 5 * 1024 * 1024;
    private const MAX_ENTRADAS = 100;
    private const MAX_FILAS = 500;
    private const FILA_ENCABEZADOS = 6;

    private const CAMPOS_ENCABEZADOS = [
        'ci' => 'ci',
        'complemento' => 'complemento',
        'expedido' => 'expedido',
        'nombres' => 'nombres',
        'tituloprofesional' => 'titulo_abreviado',
        'tituloprofesionalabreviado' => 'titulo_abreviado',
        'tituloprofesionalsrdretc' => 'titulo_abreviado',
        'tituloabreviado' => 'titulo_abreviado',
        'apellidopaterno' => 'apellido_paterno',
        'apellidomaterno' => 'apellido_materno',
        'genero' => 'genero',
        'generofom' => 'genero',
        'correo' => 'correo',
        'pais' => 'pais',
        'departamento' => 'departamento',
        'fechadenacimiento' => 'fecha_nacimiento',
    ];

    private const ENCABEZADOS_TRAMITE = [
        14 => 'id_tipo_certificado',
        15 => 'asistencia_verificada',
        16 => 'nota',
        17 => 'descripcion_final',
    ];

    /**
     * Valida el libro completo antes de insertar el primer registro.
     *
     * @return array{importados:int, errores:array<int, array{fila:?int,campo:string,mensaje:string}>}
     */
    public function importar(UploadedFile $archivo): array
    {
        try {
            $libro = $this->leerLibro($archivo);
        } catch (Throwable $error) {
            Log::warning('No se pudo leer el Excel de carga por lote de solicitantes.', [
                'exception_class' => get_class($error),
                'exception_message' => $error->getMessage(),
            ]);

            return $this->resultadoConError(
                'Archivo',
                'No se pudo leer el Excel. Descarga nuevamente la plantilla y conserva sus encabezados.'
            );
        }

        $errores = [];
        $mapaColumnas = $this->mapearEncabezados($libro['filas'][self::FILA_ENCABEZADOS] ?? [], $errores);

        if ($errores !== []) {
            return ['importados' => 0, 'errores' => $errores];
        }

        $filasParticipantes = $this->filasParticipantes($libro['filas'], $mapaColumnas, $errores);

        if ($errores !== []) {
            return ['importados' => 0, 'errores' => $errores];
        }

        if ($filasParticipantes === []) {
            return $this->resultadoConError('Archivo', 'El Excel no contiene solicitantes para registrar.');
        }

        if (count($filasParticipantes) > self::MAX_FILAS) {
            return $this->resultadoConError(
                'Archivo',
                'El archivo supera el máximo de 500 solicitantes por carga.'
            );
        }

        try {
            $rolSolicitante = Role::query()
                ->where('slug', 'solicitante')
                ->where('estado', 1)
                ->whereNull('deleted_at')
                ->first();

            if (! $rolSolicitante) {
                return $this->resultadoConError(
                    'Sistema',
                    'No se encontró el rol activo de solicitante. No se registró ningún solicitante.'
                );
            }

            $territorios = Territorio::query()
                ->where('estado', 'ACTIVO')
                ->get(['id', 'id_ambito', 'id_padre_territorio', 'nombre']);

            $paises = $territorios->where('id_ambito', 1)->values();
            $departamentos = $territorios->where('id_ambito', 2)->values();

            $correosEnArchivo = [];
            $ciEnArchivo = [];
            foreach ($filasParticipantes as $fila) {
                $correo = $this->normalizarCorreo($fila['valores']['correo'] ?? '');
                $ci = $this->normalizarIdentificador($fila['valores']['ci'] ?? '');
                if ($correo !== '') {
                    $correosEnArchivo[$correo] = $correo;
                }
                if ($ci !== '') {
                    $ciEnArchivo[$ci] = $ci;
                }
            }

            $correosExistentesPersonas = $this->valoresExistentes(
                Persona::withTrashed()->whereIn(DB::raw('LOWER(TRIM(correo))'), array_values($correosEnArchivo)),
                'correo',
                'correo'
            );
            $correosExistentesUsuarios = $this->valoresExistentes(
                User::withTrashed()->whereIn(DB::raw('LOWER(TRIM(email))'), array_values($correosEnArchivo)),
                'email',
                'correo'
            );
            $ciExistentes = $this->valoresExistentes(
                Natural::withTrashed()->whereIn(DB::raw('LOWER(TRIM(ci))'), array_values($ciEnArchivo)),
                'ci',
                'ci'
            );

            $filasValidas = [];
            $primerasFilasPorCorreo = [];
            $primerasFilasPorCi = [];

            foreach ($filasParticipantes as $fila) {
                $erroresAntesDeFila = count($errores);
                $numeroFila = $fila['numero'];
                $valores = $fila['valores'];
                $formulas = $fila['formulas'];

                foreach ($formulas as $campo) {
                    $this->agregarError(
                        $errores,
                        $numeroFila,
                        $this->etiquetaCampo($campo),
                        'No se permiten fórmulas en esta celda. Escribe o pega un valor.'
                    );
                }

                $ci = $this->texto($valores['ci'] ?? null);
                $complemento = $this->texto($valores['complemento'] ?? null);
                $expedidoTexto = $this->texto($valores['expedido'] ?? null);
                $nombres = $this->texto($valores['nombres'] ?? null);
                $tituloAbreviado = $this->texto($valores['titulo_abreviado'] ?? null);
                $apellidoPaterno = $this->texto($valores['apellido_paterno'] ?? null);
                $apellidoMaterno = $this->texto($valores['apellido_materno'] ?? null);
                $generoTexto = $this->texto($valores['genero'] ?? null);
                $correo = $this->normalizarCorreo($valores['correo'] ?? null);
                $paisTexto = $this->texto($valores['pais'] ?? null);
                $departamentoTexto = $this->texto($valores['departamento'] ?? null);
                $fechaTexto = $this->texto($valores['fecha_nacimiento'] ?? null);

                $this->validarTextoObligatorio($errores, $numeroFila, 'ci', $ci, 50);
                $this->validarTextoObligatorio($errores, $numeroFila, 'nombres', $nombres, 100);
                $this->validarTextoObligatorio($errores, $numeroFila, 'apellido_paterno', $apellidoPaterno, 100);
                $this->validarTextoObligatorio($errores, $numeroFila, 'correo', $correo, 50);
                $this->validarTextoObligatorio($errores, $numeroFila, 'pais', $paisTexto, 255);
                $this->validarTextoObligatorio($errores, $numeroFila, 'departamento', $departamentoTexto, 255);

                $this->validarLongitud($errores, $numeroFila, 'complemento', $complemento, 10);
                $this->validarLongitud($errores, $numeroFila, 'expedido', $expedidoTexto, 10);
                $this->validarLongitud($errores, $numeroFila, 'titulo_abreviado', $tituloAbreviado, 30);
                $this->validarLongitud($errores, $numeroFila, 'apellido_materno', $apellidoMaterno, 100);

                if ($correo !== '' && filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                    $this->agregarError($errores, $numeroFila, 'Correo *', 'Escribe un correo electrónico válido.');
                }

                $genero = $this->resolverGenero($generoTexto);
                if ($genero === null) {
                    $this->agregarError(
                        $errores,
                        $numeroFila,
                        'Género *',
                        'Usa F para femenino o M para masculino.'
                    );
                }

                $expedido = $this->resolverExpedido($expedidoTexto);
                if ($expedidoTexto !== '' && $expedido === null) {
                    $this->agregarError(
                        $errores,
                        $numeroFila,
                        'Expedido',
                        'Usa uno de los códigos válidos: LP, CB, SC, OR, PT, CH, TJ, BN, PD o EX.'
                    );
                }

                $pais = $this->buscarTerritorio($paises, $paisTexto);
                if ($paisTexto !== '' && ! $pais) {
                    $this->agregarError($errores, $numeroFila, 'País *', 'El país no existe o está inactivo en el sistema.');
                }

                $departamento = $pais
                    ? $this->buscarDepartamento($departamentos, $pais->id, $departamentoTexto)
                    : null;

                if ($departamentoTexto !== '' && $pais && ! $departamento) {
                    $this->agregarError(
                        $errores,
                        $numeroFila,
                        'Departamento *',
                        'El departamento no existe para el país seleccionado o está inactivo.'
                    );
                }

                $fechaNacimiento = null;
                if ($fechaTexto !== '') {
                    $fechaNacimiento = $this->resolverFecha($fechaTexto);
                    if ($fechaNacimiento === null) {
                        $this->agregarError(
                            $errores,
                            $numeroFila,
                            'Fecha de nacimiento',
                            'Escribe una fecha válida en formato dd/mm/aaaa.'
                        );
                    }
                }

                $ciNormalizado = $this->normalizarIdentificador($ci);
                $correoNormalizado = $this->normalizarCorreo($correo);

                if ($correoNormalizado !== '') {
                    if (isset($primerasFilasPorCorreo[$correoNormalizado])) {
                        $this->agregarError(
                            $errores,
                            $numeroFila,
                            'Correo *',
                            'Este correo está repetido en la fila '.$primerasFilasPorCorreo[$correoNormalizado].'.'
                        );
                        $this->agregarError(
                            $errores,
                            $primerasFilasPorCorreo[$correoNormalizado],
                            'Correo *',
                            'Este correo está repetido en la fila '.$numeroFila.'.'
                        );
                    } else {
                        $primerasFilasPorCorreo[$correoNormalizado] = $numeroFila;
                    }

                    if (isset($correosExistentesPersonas[$correoNormalizado])) {
                        $this->agregarError($errores, $numeroFila, 'Correo *', 'Este correo ya está registrado en Personas.');
                    }
                    if (isset($correosExistentesUsuarios[$correoNormalizado])) {
                        $this->agregarError($errores, $numeroFila, 'Correo *', 'Este correo ya está asociado a una cuenta del sistema.');
                    }
                }

                if ($ciNormalizado !== '') {
                    if (isset($primerasFilasPorCi[$ciNormalizado])) {
                        $this->agregarError(
                            $errores,
                            $numeroFila,
                            'CI *',
                            'Este CI está repetido en la fila '.$primerasFilasPorCi[$ciNormalizado].'.'
                        );
                        $this->agregarError(
                            $errores,
                            $primerasFilasPorCi[$ciNormalizado],
                            'CI *',
                            'Este CI está repetido en la fila '.$numeroFila.'.'
                        );
                    } else {
                        $primerasFilasPorCi[$ciNormalizado] = $numeroFila;
                    }

                    if (isset($ciExistentes[$ciNormalizado])) {
                        $this->agregarError($errores, $numeroFila, 'CI *', 'Este CI ya está registrado en el sistema.');
                    }
                }

                if (count($errores) === $erroresAntesDeFila) {
                    $filasValidas[] = [
                        'fila' => $numeroFila,
                        'ci' => $ci,
                        'complemento' => $complemento !== '' ? $complemento : null,
                        'expedido' => $expedido,
                        'nombres' => $nombres,
                        'titulo_abreviado' => $tituloAbreviado !== '' ? $tituloAbreviado : null,
                        'apellido_paterno' => $apellidoPaterno,
                        'apellido_materno' => $apellidoMaterno !== '' ? $apellidoMaterno : null,
                        'genero' => $genero,
                        'correo' => $correoNormalizado,
                        'id_territorio' => $departamento?->id,
                        'fecha_nacimiento' => $fechaNacimiento,
                    ];
                }
            }

            if ($errores !== []) {
                return ['importados' => 0, 'errores' => $errores];
            }

            DB::transaction(function () use ($filasValidas, $rolSolicitante): void {
                $nombresUsuarioUsados = [];

                foreach ($filasValidas as $fila) {
                    $nombreUsuario = $this->nombreUsuarioUnico(
                        $fila['nombres'],
                        $fila['apellido_paterno'],
                        $nombresUsuarioUsados
                    );

                    $usuario = User::create([
                        'name' => $nombreUsuario,
                        'email' => $fila['correo'],
                        'password' => Str::random(48),
                        'estado' => 1,
                    ]);
                    $usuario->roles()->sync([$rolSolicitante->id]);

                    $persona = Persona::create([
                        'id_usuario' => $usuario->id,
                        'domicilio' => null,
                        'nit' => null,
                        'correo' => $fila['correo'],
                        'id_territorio' => $fila['id_territorio'],
                        'estado' => 'ACTIVO',
                    ]);

                    Natural::create([
                        'id_persona' => $persona->id,
                        'id_ocupacion' => null,
                        'ci' => $fila['ci'],
                        'complemento' => $fila['complemento'],
                        'expedido' => $fila['expedido'],
                        'nombres' => $fila['nombres'],
                        'titulo_abreviado' => $fila['titulo_abreviado'],
                        'apellido_paterno' => $fila['apellido_paterno'],
                        'apellido_materno' => $fila['apellido_materno'],
                        'apellido_casado' => null,
                        'fecha_nacimiento' => $fila['fecha_nacimiento'],
                        'genero' => $fila['genero'],
                    ]);
                }
            });

            return ['importados' => count($filasValidas), 'errores' => []];
        } catch (Throwable $error) {
            Log::error('Falló la carga por lote de solicitantes.', ['exception' => $error]);

            return $this->resultadoConError(
                'Archivo',
                'No se completó el registro. La transacción fue cancelada y no se importó ningún solicitante.'
            );
        }
    }

    /**
     * Lee la misma plantilla de solicitantes para iniciar y finalizar trámites en lote.
     * No escribe en la base de datos; devuelve errores por fila para que el importador
     * de trámites pueda validar todo el archivo antes de registrar cualquier caso.
     *
     * @return array{filas:array<int,array{fila:int,ci:string,complemento:string,id_tipo_certificado:int,asistencia_verificada:string,nota:?float,descripcion_final:string}>,errores:array<int,array{fila:?int,campo:string,mensaje:string}>}
     */
    public function leerFilasParaTramites(UploadedFile $archivo): array
    {
        try {
            $libro = $this->leerLibro($archivo);
        } catch (Throwable $error) {
            Log::warning('No se pudo leer el Excel de carga por lote de trámites.', [
                'exception_class' => get_class($error),
                'exception_message' => $error->getMessage(),
            ]);

            return [
                'filas' => [],
                'errores' => [[
                    'fila' => null,
                    'campo' => 'Archivo',
                    'mensaje' => 'No se pudo leer el Excel. Descarga la plantilla actualizada y conserva sus encabezados.',
                ]],
            ];
        }

        $errores = [];
        $this->mapearEncabezados($libro['filas'][self::FILA_ENCABEZADOS] ?? [], $errores);

        $encabezados = $libro['filas'][self::FILA_ENCABEZADOS]['celdas'] ?? [];
        foreach (self::ENCABEZADOS_TRAMITE as $columna => $campo) {
            $esperado = match ($campo) {
                'id_tipo_certificado' => 'idtipodecertificado',
                'asistencia_verificada' => 'asistenciaverificadasino',
                'nota' => 'notasolo si aplica',
                'descripcion_final' => 'descripcionfinaldeltramite',
            };
            $esperado = str_replace(' ', '', $esperado);
            $actual = $this->normalizarEncabezado((string) ($encabezados[$columna] ?? ''));

            if ($actual !== $esperado) {
                $errores[] = [
                    'fila' => self::FILA_ENCABEZADOS,
                    'campo' => 'Encabezados',
                    'mensaje' => 'Falta o no coincide la columna «'.($encabezados[$columna] ?? 'trámite').'». Descarga la plantilla actualizada.',
                ];
            }
        }

        if ($errores !== []) {
            return ['filas' => [], 'errores' => $errores];
        }

        $filasTramites = [];
        $filasPorClave = [];

        foreach ($libro['filas'] as $numeroFila => $fila) {
            if ($numeroFila <= self::FILA_ENCABEZADOS) {
                continue;
            }

            $celdas = $fila['celdas'] ?? [];
            $tieneContenido = false;
            for ($columna = 2; $columna <= 17; $columna++) {
                $valor = trim((string) ($celdas[$columna] ?? ''));
                // El país es opcional para esta carga y no debe convertir el ejemplo en una fila de trámite.
                if ($columna === 10) {
                    continue;
                }
                if ($valor !== '') {
                    $tieneContenido = true;
                    break;
                }
            }

            foreach ($celdas as $columna => $valor) {
                if (($columna < 2 || $columna > 17) && trim((string) $valor) !== '') {
                    $errores[] = [
                        'fila' => $numeroFila,
                        'campo' => 'Excel',
                        'mensaje' => 'Hay datos fuera de las columnas de la plantilla.',
                    ];
                    $tieneContenido = true;
                }
            }

            foreach (($fila['formulas'] ?? []) as $columna => $_) {
                if ($columna < 2 || $columna > 17) {
                    $errores[] = [
                        'fila' => $numeroFila,
                        'campo' => 'Excel',
                        'mensaje' => 'Hay fórmulas fuera de las columnas de la plantilla.',
                    ];
                    $tieneContenido = true;
                }
            }

            if (! $tieneContenido) {
                continue;
            }

            foreach (($fila['formulas'] ?? []) as $columna => $_) {
                if ($columna >= 2 && $columna <= 17) {
                    $errores[] = [
                        'fila' => $numeroFila,
                        'campo' => 'Excel',
                        'mensaje' => 'No se permiten fórmulas. Reemplázalas por valores escritos.',
                    ];
                }
            }

            $ci = trim((string) ($celdas[2] ?? ''));
            $complemento = trim((string) ($celdas[3] ?? ''));
            $idTipoTexto = trim((string) ($celdas[14] ?? ''));
            $asistenciaTexto = trim((string) ($celdas[15] ?? ''));
            $notaTexto = trim((string) ($celdas[16] ?? ''));
            $descripcion = trim((string) ($celdas[17] ?? ''));
            $idTipo = filter_var($idTipoTexto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $asistenciaNormalizada = $this->normalizarEncabezado($asistenciaTexto);
            $asistencia = match ($asistenciaNormalizada) {
                'si' => 'SI',
                'no' => 'NO',
                default => null,
            };

            if ($ci === '') {
                $errores[] = ['fila' => $numeroFila, 'campo' => 'CI *', 'mensaje' => 'Escribe el CI del solicitante registrado.'];
            }
            if ($idTipo === false) {
                $errores[] = ['fila' => $numeroFila, 'campo' => 'ID tipo de certificado *', 'mensaje' => 'Escribe un ID numérico válido.'];
            }
            if ($asistenciaTexto !== '' && $asistencia === null) {
                $errores[] = ['fila' => $numeroFila, 'campo' => 'Asistencia verificada (Sí/No)', 'mensaje' => 'Escribe Sí o No, o deja la celda vacía si no aplica al certificado.'];
            }
            if ($descripcion === '') {
                $errores[] = ['fila' => $numeroFila, 'campo' => 'Descripción final del trámite *', 'mensaje' => 'Este campo es obligatorio.'];
            } elseif (mb_strlen($descripcion) > 2000) {
                $errores[] = ['fila' => $numeroFila, 'campo' => 'Descripción final del trámite *', 'mensaje' => 'No debe superar 2000 caracteres.'];
            }

            $nota = null;
            if ($notaTexto !== '') {
                $notaNormalizada = str_replace(',', '.', $notaTexto);
                if (! is_numeric($notaNormalizada) || (float) $notaNormalizada < 0 || (float) $notaNormalizada > 100) {
                    $errores[] = ['fila' => $numeroFila, 'campo' => 'Nota', 'mensaje' => 'Escribe una nota numérica entre 0 y 100.'];
                } else {
                    $nota = round((float) $notaNormalizada, 2);
                }
            }

            if ($ci !== '' && $idTipo !== false) {
                $clave = mb_strtoupper($ci).'|'.mb_strtoupper($complemento).'|'.$idTipo;
                if (isset($filasPorClave[$clave])) {
                    $errores[] = [
                        'fila' => $numeroFila,
                        'campo' => 'CI *',
                        'mensaje' => 'Este solicitante y tipo de certificado ya aparecen en la fila '.$filasPorClave[$clave].'.',
                    ];
                } else {
                    $filasPorClave[$clave] = $numeroFila;
                }
            }

            $filasTramites[] = [
                'fila' => (int) $numeroFila,
                'ci' => $ci,
                'complemento' => $complemento,
                'id_tipo_certificado' => $idTipo === false ? 0 : (int) $idTipo,
                'asistencia_verificada' => $asistencia ?? '',
                'nota' => $nota,
                'descripcion_final' => $descripcion,
            ];

            if (count($filasTramites) > self::MAX_FILAS) {
                $errores[] = ['fila' => null, 'campo' => 'Archivo', 'mensaje' => 'El archivo supera el máximo de 500 trámites por carga.'];
                break;
            }
        }

        if ($filasTramites === [] && $errores === []) {
            $errores[] = ['fila' => null, 'campo' => 'Archivo', 'mensaje' => 'El Excel no contiene filas para iniciar trámites.'];
        }

        return ['filas' => $filasTramites, 'errores' => $errores];
    }

    /** @return array{filas:array<int, array{celdas:array<int,string>,formulas:array<int,true>}>} */
    private function leerLibro(UploadedFile $archivo): array
    {
        $ruta = $archivo->getRealPath();
        $tamano = $archivo->getSize();

        if (! $ruta || ! is_file($ruta) || $tamano === false || $tamano < 4 || $tamano > self::MAX_ARCHIVO_BYTES) {
            throw new \RuntimeException('Tamaño de archivo no permitido.');
        }

        $firma = file_get_contents($ruta, false, null, 0, 4);
        if ($firma !== "PK\x03\x04") {
            throw new \RuntimeException('El archivo no es un libro XLSX.');
        }

        $rutaTemporal = tempnam(sys_get_temp_dir(), 'participantes_');
        if ($rutaTemporal === false) {
            throw new \RuntimeException('No se pudo preparar el archivo temporal para leer el Excel.');
        }

        $rutaZip = $rutaTemporal.'.zip';

        try {
            if (! @rename($rutaTemporal, $rutaZip) || ! @copy($ruta, $rutaZip)) {
                throw new \RuntimeException('No se pudo preparar el archivo temporal para leer el Excel.');
            }

            return $this->leerLibroDesdeZip($rutaZip);
        } finally {
            @unlink($rutaZip);
            @unlink($rutaTemporal);
        }
    }

    /** @return array{filas:array<int, array{celdas:array<int,string>,formulas:array<int,true>}>} */
    private function leerLibroDesdeZip(string $rutaZip): array
    {
        $archivoZip = new PharData($rutaZip, \FilesystemIterator::SKIP_DOTS, null, \Phar::ZIP);
        $cantidadEntradas = 0;
        $tamanoDescomprimido = 0;

        foreach (new RecursiveIteratorIterator($archivoZip) as $entrada) {
            if ($entrada->isDir()) {
                continue;
            }

            $cantidadEntradas++;
            $tamanoDescomprimido += max(0, (int) $entrada->getSize());
            $rutaEntrada = str_replace('\\', '/', $entrada->getPathname());
            $nombreEntrada = strtolower($entrada->getFilename());

            if (
                $cantidadEntradas > self::MAX_ENTRADAS
                || $tamanoDescomprimido > self::MAX_CONTENIDO_BYTES
                || $entrada->isLink()
                || preg_match('~(?:^|/)\.\.(?:/|$)~', $rutaEntrada)
                || in_array($nombreEntrada, ['vbaproject.bin'], true)
                || preg_match('~/(?:externallinks?|embeddings)(?:/|$)~i', $rutaEntrada)
            ) {
                throw new \RuntimeException('El libro contiene elementos no admitidos.');
            }
        }

        $contenidoLibro = $this->contenidoEntrada($archivoZip, 'xl/workbook.xml');
        $contenidoRelaciones = $this->contenidoEntrada($archivoZip, 'xl/_rels/workbook.xml.rels');
        $documentoLibro = $this->documentoXml($contenidoLibro);
        $documentoRelaciones = $this->documentoXml($contenidoRelaciones);
        $xpathLibro = $this->xpath($documentoLibro);
        $xpathRelaciones = $this->xpath($documentoRelaciones, 'http://schemas.openxmlformats.org/package/2006/relationships', 'rel');

        $hoja = null;
        foreach ($xpathLibro->query('/m:workbook/m:sheets/m:sheet') ?: [] as $nodoHoja) {
            if (
                $nodoHoja instanceof DOMElement
                && in_array($nodoHoja->getAttribute('name'), ['Solicitantes', 'Participantes'], true)
            ) {
                $hoja = $nodoHoja;
                break;
            }
        }

        if (! $hoja || in_array($hoja->getAttribute('state'), ['hidden', 'veryHidden'], true)) {
            throw new \RuntimeException('No se encontró una hoja válida de solicitantes.');
        }

        $idRelacion = $hoja->getAttributeNS(
            'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
            'id'
        );
        $rutaHoja = null;
        $rutaCadenasCompartidas = null;

        foreach ($xpathRelaciones->query('/rel:Relationships/rel:Relationship') ?: [] as $relacion) {
            if (! $relacion instanceof DOMElement) {
                continue;
            }

            if ($relacion->getAttribute('TargetMode') === 'External') {
                throw new \RuntimeException('El libro contiene una relación externa.');
            }

            $tipo = $relacion->getAttribute('Type');
            $destino = $this->resolverDestinoXml($relacion->getAttribute('Target'));

            if ($relacion->getAttribute('Id') === $idRelacion) {
                $rutaHoja = $destino;
            }
            if (str_ends_with($tipo, '/sharedStrings')) {
                $rutaCadenasCompartidas = $destino;
            }
        }

        if (! $rutaHoja) {
            throw new \RuntimeException('No se encontró la hoja vinculada.');
        }

        $cadenasCompartidas = [];
        if ($rutaCadenasCompartidas) {
            $contenidoCadenas = $this->contenidoEntrada($archivoZip, $rutaCadenasCompartidas, false);
            if ($contenidoCadenas !== null) {
                $xpathCadenas = $this->xpath($this->documentoXml($contenidoCadenas));
                foreach ($xpathCadenas->query('/m:sst/m:si') ?: [] as $cadena) {
                    $cadenasCompartidas[] = $cadena->textContent;
                }
            }
        }

        $documentoHoja = $this->documentoXml($this->contenidoEntrada($archivoZip, $rutaHoja));
        $xpathHoja = $this->xpath($documentoHoja);
        $filas = [];

        foreach ($xpathHoja->query('/m:worksheet/m:sheetData/m:row') ?: [] as $nodoFila) {
            if (! $nodoFila instanceof DOMElement) {
                continue;
            }

            $numeroFila = (int) $nodoFila->getAttribute('r');
            if ($numeroFila < 1 || $numeroFila > 10000) {
                throw new \RuntimeException('El libro contiene una fila fuera del rango permitido.');
            }

            $celdas = [];
            $formulas = [];

            foreach ($xpathHoja->query('./m:c', $nodoFila) ?: [] as $nodoCelda) {
                if (! $nodoCelda instanceof DOMElement) {
                    continue;
                }

                $referencia = strtoupper($nodoCelda->getAttribute('r'));
                if (! preg_match('/^([A-Z]+)[0-9]+$/', $referencia, $coincidencias)) {
                    throw new \RuntimeException('El libro contiene una referencia de celda inválida.');
                }

                $numeroColumna = $this->numeroColumna($coincidencias[1]);
                if ($numeroColumna > 40) {
                    throw new \RuntimeException('El libro contiene demasiadas columnas.');
                }

                if ($xpathHoja->query('./m:f', $nodoCelda)?->length > 0) {
                    $formulas[$numeroColumna] = true;
                }

                $tipo = $nodoCelda->getAttribute('t');
                if ($tipo === 'inlineStr') {
                    $valor = '';
                    foreach ($xpathHoja->query('./m:is//m:t', $nodoCelda) ?: [] as $texto) {
                        $valor .= $texto->textContent;
                    }
                } else {
                    $nodosValor = $xpathHoja->query('./m:v', $nodoCelda);
                    $valor = $nodosValor && $nodosValor->length > 0 ? $nodosValor->item(0)->textContent : '';

                    if ($tipo === 's' && $valor !== '') {
                        $indiceCadena = filter_var($valor, FILTER_VALIDATE_INT);
                        if ($indiceCadena === false || ! array_key_exists($indiceCadena, $cadenasCompartidas)) {
                            throw new \RuntimeException('El libro contiene una referencia de texto inválida.');
                        }
                        $valor = $cadenasCompartidas[$indiceCadena];
                    }
                }

                $celdas[$numeroColumna] = (string) $valor;
            }

            $filas[$numeroFila] = ['celdas' => $celdas, 'formulas' => $formulas];
        }

        return ['filas' => $filas];
    }

    private function contenidoEntrada(PharData $archivo, string $ruta, bool $obligatoria = true): ?string
    {
        if (! $archivo->offsetExists($ruta)) {
            if ($obligatoria) {
                throw new \RuntimeException('Falta un componente requerido del libro.');
            }
            return null;
        }

        $entrada = $archivo[$ruta];
        if ($entrada->isDir() || $entrada->getSize() > self::MAX_XML_BYTES) {
            throw new \RuntimeException('Un componente del libro supera el tamaño permitido.');
        }

        return $entrada->getContent();
    }

    private function documentoXml(string $contenido): DOMDocument
    {
        if (
            strlen($contenido) > self::MAX_XML_BYTES
            || preg_match('/<!DOCTYPE|<!ENTITY/i', $contenido)
        ) {
            throw new \RuntimeException('El libro contiene XML no admitido.');
        }

        $documento = new DOMDocument();
        $documento->resolveExternals = false;
        $documento->substituteEntities = false;

        $erroresLibxmlPrevios = libxml_use_internal_errors(true);
        $cargado = $documento->loadXML($contenido, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($erroresLibxmlPrevios);

        if (! $cargado || $documento->doctype !== null) {
            throw new \RuntimeException('El XML del libro está dañado.');
        }

        return $documento;
    }

    private function xpath(DOMDocument $documento, ?string $namespace = null, string $prefijo = 'm'): DOMXPath
    {
        $xpath = new DOMXPath($documento);
        $xpath->registerNamespace(
            $prefijo,
            $namespace ?? 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
        );

        return $xpath;
    }

    private function resolverDestinoXml(string $destino): ?string
    {
        $destino = rawurldecode(str_replace('\\', '/', trim($destino)));
        if ($destino === '' || str_starts_with($destino, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $destino)) {
            return null;
        }

        $destino = ltrim($destino, '/');
        if (! str_starts_with($destino, 'xl/')) {
            $destino = 'xl/'.$destino;
        }

        foreach (explode('/', $destino) as $segmento) {
            if ($segmento === '..' || $segmento === '.') {
                return null;
            }
        }

        return $destino;
    }

    /** @param array<int, string> $errores */
    private function mapearEncabezados(array $fila, array &$errores): array
    {
        $mapa = [];
        $camposEncontrados = [];

        foreach (self::CAMPOS_ENCABEZADOS as $encabezado => $campo) {
            $camposEncontrados[$campo] = false;
        }

        for ($columna = 2; $columna <= 13; $columna++) {
            $valor = $fila['celdas'][$columna] ?? '';
            $clave = $this->normalizarEncabezado($valor);

            if (! isset(self::CAMPOS_ENCABEZADOS[$clave])) {
                $this->agregarError(
                    $errores,
                    self::FILA_ENCABEZADOS,
                    'Encabezados',
                    'Falta o no coincide un encabezado de la plantilla. Descarga la plantilla y conserva sus 12 encabezados.'
                );
                return [];
            }

            $campo = self::CAMPOS_ENCABEZADOS[$clave];
            if ($camposEncontrados[$campo]) {
                $this->agregarError($errores, self::FILA_ENCABEZADOS, 'Encabezados', 'Hay un encabezado repetido: '.$valor.'.');
                return [];
            }

            $mapa[$columna] = $campo;
            $camposEncontrados[$campo] = true;
        }

        if (in_array(false, $camposEncontrados, true)) {
            $this->agregarError(
                $errores,
                self::FILA_ENCABEZADOS,
                'Encabezados',
                'Falta uno o más encabezados. Descarga la plantilla y conserva sus 12 encabezados.'
            );
        }

        return $mapa;
    }

    private function filasParticipantes(array $filas, array $mapaColumnas, array &$errores): array
    {
        $participantes = [];

        foreach ($filas as $numeroFila => $fila) {
            if ($numeroFila <= self::FILA_ENCABEZADOS) {
                continue;
            }

            $valores = [];
            $formulas = [];
            $tieneContenido = false;

            foreach ($mapaColumnas as $columna => $campo) {
                $valor = $fila['celdas'][$columna] ?? '';
                $valores[$campo] = $valor;

                if (isset($fila['formulas'][$columna])) {
                    $formulas[] = $campo;
                    $tieneContenido = true;
                }

                // El país por sí solo no convierte una fila vacía en un solicitante.
                if ($campo !== 'pais' && trim($valor) !== '') {
                    $tieneContenido = true;
                }
            }

            foreach ($fila['celdas'] as $columna => $valor) {
                if (($columna < 2 || $columna > 17) && trim($valor) !== '') {
                    $this->agregarError(
                        $errores,
                        $numeroFila,
                        'Fila',
                        'Hay datos fuera de las columnas de la plantilla.'
                    );
                    $tieneContenido = true;
                }
            }

            if (! $tieneContenido) {
                continue;
            }

            $participantes[] = [
                'numero' => $numeroFila,
                'valores' => $valores,
                'formulas' => $formulas,
            ];

            if (count($participantes) > self::MAX_FILAS) {
                $this->agregarError(
                    $errores,
                    null,
                    'Archivo',
                    'El archivo supera el máximo de 500 solicitantes por carga.'
                );
                return $participantes;
            }
        }

        return $participantes;
    }

    private function numeroColumna(string $letras): int
    {
        $numero = 0;
        foreach (str_split($letras) as $letra) {
            $numero = ($numero * 26) + (ord($letra) - 64);
        }

        return $numero;
    }

    private function normalizarEncabezado(string $texto): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii(trim($texto)))) ?? '';
    }

    private function texto(mixed $valor): string
    {
        if ($valor === null) {
            return '';
        }

        return trim((string) $valor);
    }

    private function validarTextoObligatorio(array &$errores, int $fila, string $campo, string $valor, int $maximo): void
    {
        if ($valor === '') {
            $this->agregarError($errores, $fila, $this->etiquetaCampo($campo), 'Este campo es obligatorio.');
            return;
        }

        $this->validarLongitud($errores, $fila, $campo, $valor, $maximo);
    }

    private function validarLongitud(array &$errores, int $fila, string $campo, string $valor, int $maximo): void
    {
        if ($valor !== '' && mb_strlen($valor, 'UTF-8') > $maximo) {
            $this->agregarError(
                $errores,
                $fila,
                $this->etiquetaCampo($campo),
                'No debe superar '.$maximo.' caracteres.'
            );
        }
    }

    private function resolverGenero(string $valor): ?int
    {
        return match ($this->normalizarTexto($valor)) {
            'f', 'femenino', '0' => 0,
            'm', 'masculino', '1' => 1,
            default => null,
        };
    }

    private function resolverExpedido(string $valor): ?string
    {
        if ($valor === '') {
            return null;
        }

        $normalizado = $this->normalizarTexto($valor);
        foreach (Natural::EXPEDIDOS as $codigo => $nombre) {
            if ($normalizado === $this->normalizarTexto($codigo) || $normalizado === $this->normalizarTexto($nombre)) {
                return $codigo;
            }
        }

        return null;
    }

    private function buscarTerritorio($paises, string $nombre): ?Territorio
    {
        $coincidencias = $paises->filter(
            fn (Territorio $territorio) => $this->normalizarTexto($territorio->nombre) === $this->normalizarTexto($nombre)
        );

        return $coincidencias->count() === 1 ? $coincidencias->first() : null;
    }

    private function buscarDepartamento($departamentos, int $idPais, string $nombre): ?Territorio
    {
        $coincidencias = $departamentos->filter(
            fn (Territorio $territorio) => (int) $territorio->id_padre_territorio === $idPais
                && $this->normalizarTexto($territorio->nombre) === $this->normalizarTexto($nombre)
        );

        return $coincidencias->count() === 1 ? $coincidencias->first() : null;
    }

    private function resolverFecha(string $valor): ?string
    {
        if (is_numeric($valor)) {
            $numeroExcel = (float) $valor;
            if ($numeroExcel < 1 || $numeroExcel > 2958465) {
                return null;
            }

            try {
                return (new \DateTimeImmutable('1899-12-30'))
                    ->modify('+'.(int) floor($numeroExcel).' days')
                    ->format('Y-m-d 00:00:00');
            } catch (Throwable) {
                return null;
            }
        }

        foreach (['!d/m/Y', '!d-m-Y', '!Y-m-d'] as $formato) {
            $fecha = \DateTimeImmutable::createFromFormat($formato, $valor);
            $erroresFecha = \DateTimeImmutable::getLastErrors();

            if (
                $fecha instanceof \DateTimeImmutable
                && ($erroresFecha === false || ($erroresFecha['warning_count'] === 0 && $erroresFecha['error_count'] === 0))
            ) {
                return $fecha->format('Y-m-d 00:00:00');
            }
        }

        return null;
    }

    private function normalizarTexto(string $valor): string
    {
        $valor = Str::lower(Str::ascii(trim($valor)));
        return preg_replace('/\s+/', ' ', $valor) ?? '';
    }

    private function normalizarCorreo(mixed $valor): string
    {
        return Str::lower($this->texto($valor));
    }

    private function normalizarIdentificador(mixed $valor): string
    {
        return Str::lower($this->texto($valor));
    }

    private function valoresExistentes($consulta, string $columna, string $campo): array
    {
        if ($consulta->getQuery()->wheres === []) {
            return [];
        }

        return $consulta->pluck($columna)
            ->map(fn ($valor) => $campo === 'correo'
                ? $this->normalizarCorreo($valor)
                : $this->normalizarIdentificador($valor))
            ->filter()
            ->flip()
            ->all();
    }

    private function nombreUsuarioUnico(string $nombres, string $apellidoPaterno, array &$usados): string
    {
        $base = trim(NombreUsuarioPersona::generar($nombres, $apellidoPaterno), '_');
        $base = $base !== '' ? $base : 'participante';
        $candidato = $base;
        $sufijo = 2;

        while (
            isset($usados[Str::lower($candidato)])
            || User::withTrashed()->whereRaw('LOWER(name) = ?', [Str::lower($candidato)])->exists()
        ) {
            $candidato = $base.'_'.$sufijo;
            $sufijo++;
        }

        $usados[Str::lower($candidato)] = true;
        return $candidato;
    }

    private function etiquetaCampo(string $campo): string
    {
        return match ($campo) {
            'ci' => 'CI *',
            'complemento' => 'Complemento',
            'expedido' => 'Expedido',
            'nombres' => 'Nombres *',
            'titulo_abreviado' => 'Título profesional',
            'apellido_paterno' => 'Apellido paterno *',
            'apellido_materno' => 'Apellido materno',
            'genero' => 'Género *',
            'correo' => 'Correo *',
            'pais' => 'País *',
            'departamento' => 'Departamento *',
            'fecha_nacimiento' => 'Fecha de nacimiento',
            default => $campo,
        };
    }

    private function agregarError(array &$errores, ?int $fila, string $campo, string $mensaje): void
    {
        $errores[] = [
            'fila' => $fila,
            'campo' => $campo,
            'mensaje' => $mensaje,
        ];
    }

    private function resultadoConError(string $campo, string $mensaje): array
    {
        return [
            'importados' => 0,
            'errores' => [[
                'fila' => null,
                'campo' => $campo,
                'mensaje' => $mensaje,
            ]],
        ];
    }
}
