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
        'apellidopaterno' => 'apellido_paterno',
        'apellidomaterno' => 'apellido_materno',
        'genero' => 'genero',
        'generofom' => 'genero',
        'correo' => 'correo',
        'pais' => 'pais',
        'departamento' => 'departamento',
        'fechadenacimiento' => 'fecha_nacimiento',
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
            Log::warning('No se pudo leer el Excel de carga por lote de participantes.', [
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
            return $this->resultadoConError('Archivo', 'El Excel no contiene participantes para registrar.');
        }

        if (count($filasParticipantes) > self::MAX_FILAS) {
            return $this->resultadoConError(
                'Archivo',
                'El archivo supera el máximo de 500 participantes por carga.'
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
                    'No se encontró el rol activo de solicitante. No se registró ningún participante.'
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
            Log::error('Falló la carga por lote de participantes.', ['exception' => $error]);

            return $this->resultadoConError(
                'Archivo',
                'No se completó el registro. La transacción fue cancelada y no se importó ningún participante.'
            );
        }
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
            if ($nodoHoja instanceof DOMElement && $nodoHoja->getAttribute('name') === 'Participantes') {
                $hoja = $nodoHoja;
                break;
            }
        }

        if (! $hoja || in_array($hoja->getAttribute('state'), ['hidden', 'veryHidden'], true)) {
            throw new \RuntimeException('No se encontró la hoja Participantes visible.');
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

        for ($columna = 2; $columna <= 12; $columna++) {
            $valor = $fila['celdas'][$columna] ?? '';
            $clave = $this->normalizarEncabezado($valor);

            if (! isset(self::CAMPOS_ENCABEZADOS[$clave])) {
                $this->agregarError(
                    $errores,
                    self::FILA_ENCABEZADOS,
                    'Encabezados',
                    'Falta o no coincide un encabezado de la plantilla. Descarga la plantilla y conserva sus 11 encabezados.'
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
                'Falta uno o más encabezados. Descarga la plantilla y conserva sus 11 encabezados.'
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

                // Bolivia viene preseleccionada en las filas vacías de la plantilla.
                if ($campo !== 'pais' && trim($valor) !== '') {
                    $tieneContenido = true;
                }
            }

            foreach ($fila['celdas'] as $columna => $valor) {
                if (($columna < 2 || $columna > 12) && trim($valor) !== '') {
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
                    'El archivo supera el máximo de 500 participantes por carga.'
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
