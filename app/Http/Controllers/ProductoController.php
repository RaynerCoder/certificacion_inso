<?php

namespace App\Http\Controllers;

use App\Models\CatalogoMedida;
use App\Models\Certificado;
use App\Models\CertificadoProducto;
use App\Models\ClasificacionQuimica;
use App\Models\ClasificacionToxicologica;
use App\Models\Fabricante;
use App\Models\FraseReglamentaria;
use App\Models\FraseReglamentariaProducto;
use App\Models\Ingrediente;
use App\Models\IngredienteProducto;
use App\Models\Persona;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Registro;
use App\Models\Responsable;
use App\Models\Territorio;
use App\Services\EtiquetaPresentacionService;
use App\Services\ArchivoPrivadoService;
use App\Services\FormulaQuimicaPubChemService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductoController extends Controller
{
    public function __construct(
        private EtiquetaPresentacionService $etiquetasPresentaciones,
        private ArchivoPrivadoService $archivosPrivados,
        private FormulaQuimicaPubChemService $formulasQuimicas
    ) {}

    /**
     * Muestra el listado de productos.
     */
    public function index()
    {
        return view('productos.index');
    }

    /**
     * Abre el formulario de registro. Si viene desde un trámite, primero verifica
     * que ese trámite tenga configurado el requisito PRODUCTO.
     */
    public function create(Request $request)
    {
        $tramiteOrigen = null;

        if ($request->filled('form_id_certificado')) {
            $certificado = Certificado::with('tipoCertificado')->findOrFail($request->integer('form_id_certificado'));

            if (! $certificado->requiereEvidencia('PRODUCTO')) {
                return redirect()
                    ->route('certificados_show', [
                        'certificado' => $certificado,
                        'bandeja' => $request->input('bandeja', 'recibidas'),
                    ])
                    ->with('error', 'Este tramite no tiene producto configurado como requisito.');
            }

            $tramiteOrigen = $certificado;
        }

        return view('productos.create', array_merge(
            $this->datosFormularioProducto(),
            compact('tramiteOrigen')
        ));
    }

    /**
     * Guarda el producto y todos sus datos relacionados en una sola transacción.
     * Si algo falla, no queda información guardada a medias.
     */
    public function store(Request $request)
    {
        $datos = $this->validarProducto($request);
        $datos['form_nombre_tecnico'] = $this->nombreTecnicoDesdeIngredientes($request);

        $productoCreado = DB::transaction(function () use ($request, $datos) {
            // Los catálogos creados desde los modales llegan como TEMP-* y aquí se convierten a IDs reales.
            $idFabricante = $this->resolverFabricante($request, $datos['form_id_fabricante']);
            $idClasificacionToxicologica = $this->resolverClasificacionToxicologica(
                $request,
                $datos['form_id_clasificacion_toxicologica']
            );
            $idClasificacionQuimica = $this->resolverClasificacionQuimica(
                $request,
                $datos['form_id_clasificacion_quimica'] ?? null
            );

            $producto = $this->crearProducto(
                $datos,
                $idFabricante,
                $idClasificacionToxicologica,
                $idClasificacionQuimica
            );

            $this->guardarIngredientes($request, $producto);
            $this->sincronizarFrasesReglamentariasProducto(
                $datos['frases_reglamentarias'],
                $producto,
                $datos['frases_reglamentarias_temporales'] ?? []
            );

            // Se conserva la relación entre el índice temporal del formulario y el ID real de la presentación.
            $presentacionesCreadas = $this->guardarPresentaciones($request, $producto);
            $registrosCreados = $this->guardarRegistros($request, $producto, $presentacionesCreadas);

            // El producto pertenece al trámite aunque todavía no tenga registros o lotes.
            $this->relacionarProductoConTramite(
                $datos['form_id_certificado'] ?? null,
                $producto
            );

            // Los registros reales se conservan como una relación adicional.
            $this->relacionarRegistrosConTramite(
                $datos['form_id_certificado'] ?? null,
                $registrosCreados
            );

            return $producto;
        });

        $urlRetorno = $this->urlRetornoSegura($datos['form_retorno'] ?? null);
        $urlDestino = $urlRetorno ?: route('productos_index');
        $mensaje = $urlRetorno
            ? 'Producto registrado correctamente y relacionado al tramite.'
            : 'Producto registrado correctamente.';

        // El formulario normal usa una petición en segundo plano para conservar los datos si hay errores.
        if ($request->expectsJson()) {
            session()->flash('success', $mensaje);

            return response()->json(['redirect' => $urlDestino]);
        }

        return $urlRetorno
            ? redirect()->to($urlRetorno)->with('success', $mensaje)
            : redirect()->route('productos_index')->with('success', $mensaje);
    }

    /**
     * Muestra toda la información relacionada con el producto en una sola pantalla.
     */
    public function show(Producto $producto)
    {
        $producto->load([
            'importadorPersona.natural',
            'importadorPersona.empresa.responsables.persona.natural',
            'importadorPersona.empresa.responsables.rol',
            'territorio',
            'fabricante',
            'clasificacionToxicologica',
            'clasificacionQuimica',
            'ingredientesProductos.ingrediente',
            'frasesReglamentarias',
            'presentaciones.catalogoUnidad',
            'registros.catalogoUnidad',
            'registros.presentacion.catalogoUnidad',
            'registros.certificadosRegistros',
            'aduanas',
        ]);

        return view('productos.show', compact('producto'));
    }

    /**
     * Entrega la etiqueta desde el disco privado de la aplicación.
     * Así la imagen se puede ver aunque el servidor no tenga creado el enlace public/storage.
     */
    public function etiquetaPresentacion(Presentacion $presentacion)
    {
        return $this->archivosPrivados->respuesta($presentacion->url_etiqueta, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Busca en PubChem la fórmula de un ingrediente nuevo antes de que exista en el catálogo.
     * La consulta no crea ni modifica registros; el usuario debe confirmar el resultado.
     */
    public function consultarFormulaQuimicaIngredienteNuevo(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
        ]);
        $nombre = trim($datos['nombre']);

        try {
            $resultado = $this->formulasQuimicas->buscarPorNombre($nombre);
        } catch (\Throwable $exception) {
            Log::warning('No se pudo consultar la fórmula química de un ingrediente nuevo.', [
                'nombre_ingrediente' => $nombre,
                'mensaje' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'No fue posible buscar o traducir el nombre del ingrediente. Inténtelo nuevamente o ingrese la fórmula manualmente.',
                'permite_formula_manual' => true,
            ], 503);
        }

        if ($resultado['estado'] === 'AMBIGUA') {
            return response()->json([
                'encontrada' => false,
                'message' => $this->mensajeBusquedaFormulaIngrediente(
                    'La búsqueda devolvió varias sustancias posibles; no se asociará ninguna fórmula.',
                    $resultado['nombre_ingles'] ?? null
                ),
                'nombre_buscado_ingles' => $resultado['nombre_ingles'] ?? null,
                'permite_formula_manual' => true,
            ]);
        }

        if ($resultado['estado'] !== 'ENCONTRADA') {
            return response()->json([
                'encontrada' => false,
                'message' => $this->mensajeBusquedaFormulaIngrediente(
                    'No se encontró una fórmula química verificable para este nombre. Revise la escritura o ingrésela manualmente.',
                    $resultado['nombre_ingles'] ?? null
                ),
                'nombre_buscado_ingles' => $resultado['nombre_ingles'] ?? null,
                'permite_formula_manual' => true,
            ]);
        }

        return response()->json([
            'encontrada' => true,
            'formula_quimica' => $resultado['formula_quimica'],
            'nombre_buscado_ingles' => $resultado['nombre_ingles'] ?? null,
            'ya_registrada' => false,
        ]);
    }

    /**
     * Busca una única fórmula publicada para un ingrediente existente.
     * La consulta no modifica la base de datos: el usuario aún debe confirmarla.
     */
    public function consultarFormulaQuimicaIngrediente(Ingrediente $ingrediente)
    {
        if (filled($ingrediente->formula_quimica)) {
            return response()->json([
                'encontrada' => true,
                'formula_quimica' => $ingrediente->formula_quimica,
                'ya_registrada' => true,
            ]);
        }

        try {
            $resultado = $this->formulasQuimicas->buscarPorNombre((string) $ingrediente->nombre);
        } catch (\Throwable $exception) {
            Log::warning('No se pudo consultar la fórmula química del ingrediente.', [
                'id_ingrediente' => $ingrediente->id,
                'mensaje' => $exception->getMessage(),
            ]);

            $this->guardarConsultaFormulaTemporal($ingrediente, null, true);

            return response()->json([
                'message' => 'No fue posible buscar o traducir el nombre del ingrediente. Inténtelo nuevamente o ingrese la fórmula manualmente.',
                'permite_formula_manual' => true,
            ], 503);
        }

        if ($resultado['estado'] === 'AMBIGUA') {
            $this->guardarConsultaFormulaTemporal($ingrediente, null, true);

            return response()->json([
                'encontrada' => false,
                'message' => $this->mensajeBusquedaFormulaIngrediente(
                    'La búsqueda devolvió más de una sustancia posible; no se asociará ninguna fórmula.',
                    $resultado['nombre_ingles'] ?? null
                ),
                'nombre_buscado_ingles' => $resultado['nombre_ingles'] ?? null,
                'permite_formula_manual' => true,
            ]);
        }

        if ($resultado['estado'] !== 'ENCONTRADA') {
            $this->guardarConsultaFormulaTemporal($ingrediente, null, true);

            return response()->json([
                'encontrada' => false,
                'message' => $this->mensajeBusquedaFormulaIngrediente(
                    'No se encontró una fórmula química verificable para este ingrediente.',
                    $resultado['nombre_ingles'] ?? null
                ),
                'nombre_buscado_ingles' => $resultado['nombre_ingles'] ?? null,
                'permite_formula_manual' => true,
            ]);
        }

        $this->guardarConsultaFormulaTemporal($ingrediente, $resultado['formula_quimica']);

        return response()->json([
            'encontrada' => true,
            'formula_quimica' => $resultado['formula_quimica'],
            'nombre_buscado_ingles' => $resultado['nombre_ingles'] ?? null,
            'ya_registrada' => false,
        ]);
    }

    /** Indica al usuario si la búsqueda también probó el nombre traducido al inglés. */
    private function mensajeBusquedaFormulaIngrediente(string $mensaje, ?string $nombreIngles): string
    {
        if (! filled($nombreIngles)) {
            return $mensaje;
        }

        return $mensaje.' También se buscó como «'.$nombreIngles.'» en inglés.';
    }

    /**
     * Confirma temporalmente la fórmula obtenida por el servidor.
     * La base de datos no cambia aquí: solo se actualizará con la transacción final del producto.
     */
    public function confirmarFormulaQuimicaIngrediente(Request $request, Ingrediente $ingrediente)
    {
        if (filled($ingrediente->formula_quimica)) {
            return response()->json([
                'formula_quimica' => $ingrediente->formula_quimica,
                'message' => 'Este ingrediente ya tiene una fórmula química registrada.',
            ]);
        }

        $consulta = Cache::get($this->claveConsultaFormulaQuimica($ingrediente), []);
        $formulaManual = $this->normalizarFormulaQuimicaManual(
            (string) $request->input('formula_quimica_manual', '')
        );
        $esManual = $formulaManual !== '';

        if ($esManual && ! ($consulta['permite_formula_manual'] ?? false)) {
            return response()->json([
                'message' => 'Primero consulte la fórmula química antes de ingresarla manualmente.',
            ], 422);
        }

        if ($esManual && ! $this->esFormulaQuimicaManualValida($formulaManual)) {
            return response()->json([
                'message' => 'La fórmula debe usar símbolos químicos, números, paréntesis, puntos o signos de carga.',
            ], 422);
        }

        $formula = $esManual
            ? $formulaManual
            : trim((string) ($consulta['formula_quimica'] ?? ''));

        if ($formula === '') {
            return response()->json([
                'message' => 'La consulta ya no está disponible. Vuelva a buscar la fórmula antes de confirmarla.',
            ], 422);
        }

        $this->guardarConsultaFormulaTemporal($ingrediente, $formula, false, true, $esManual ? 'MANUAL' : 'CONSULTA');

        return response()->json([
            'formula_quimica' => $formula,
            'origen' => $esManual ? 'MANUAL' : 'CONSULTA',
            'message' => 'La fórmula se asociará al ingrediente al guardar el producto.',
        ]);
    }

    /**
     * Reutiliza el formulario de registro y lo carga con los datos guardados.
     */
    public function edit(Producto $producto)
    {
        $producto->load([
            'ingredientesProductos.ingrediente',
            'frasesReglamentarias',
            'presentaciones.catalogoUnidad',
            'registros.catalogoUnidad',
            'registros.presentacion.catalogoUnidad',
            'registros.certificadosRegistros',
        ]);

        return view('productos.create', array_merge(
            $this->datosFormularioProducto($producto),
            $this->datosEdicionProducto($producto),
            compact('producto')
        ));
    }

    /**
     * Actualiza el producto y sincroniza las filas que pertenecen al formulario.
     * Todo se ejecuta dentro de una transacción para no dejar datos a medias.
     */
    public function update(Request $request, Producto $producto)
    {
        $datos = $this->validarProducto($request, $producto);
        $datos['form_nombre_tecnico'] = $this->nombreTecnicoDesdeIngredientes($request);

        DB::transaction(function () use ($request, $datos, $producto) {
            $idFabricante = $this->resolverFabricante($request, $datos['form_id_fabricante']);
            $idClasificacionToxicologica = $this->resolverClasificacionToxicologica(
                $request,
                $datos['form_id_clasificacion_toxicologica']
            );
            $idClasificacionQuimica = $this->resolverClasificacionQuimica(
                $request,
                $datos['form_id_clasificacion_quimica'] ?? null
            );

            $producto->update($this->datosPrincipalesProducto(
                $datos,
                $idFabricante,
                $idClasificacionToxicologica,
                $idClasificacionQuimica
            ));

            $this->sincronizarIngredientesProducto($request, $producto);
            $this->sincronizarFrasesReglamentariasProducto(
                $datos['frases_reglamentarias'],
                $producto,
                $datos['frases_reglamentarias_temporales'] ?? []
            );

            [$presentaciones, $presentacionesConservadas] = $this->sincronizarPresentacionesProducto(
                $request,
                $producto
            );

            $registrosSincronizados = $this->sincronizarRegistrosProducto(
                $request,
                $producto,
                $presentaciones
            );
            $this->relacionarRegistrosConTramitesDelProducto($producto, $registrosSincronizados);
            $this->retirarPresentacionesProducto($producto, $presentacionesConservadas);
        });

        $mensaje = 'Producto actualizado correctamente.';
        // Después de guardar se vuelve al listado para continuar administrando productos.
        $urlDestino = route('productos_index');

        if ($request->expectsJson()) {
            session()->flash('success', $mensaje);

            return response()->json(['redirect' => $urlDestino]);
        }

        return redirect()->to($urlDestino)->with('success', $mensaje);
    }

    /**
     * La eliminación es lógica. Si el producto ya participa en un trámite o en
     * una operación de aduana, se conserva para no perder el historial.
     */
    public function destroy(Producto $producto)
    {
        $relaciones = $this->relacionesQueImpidenEliminarProducto($producto);

        if ($relaciones !== []) {
            session()->flash('swal', [
                'title' => 'No se puede eliminar',
                'text' => 'El producto tiene '.implode(' y ', $relaciones).'.',
                'icon' => 'error',
            ]);

            return redirect()->route('productos_index');
        }

        DB::transaction(function () use ($producto) {
            $producto->ingredientesProductos->each(function (IngredienteProducto $relacion) {
                $relacion->update(['estado' => 'INACTIVO']);
                $relacion->delete();
            });

            $producto->registros->each(function (Registro $registro) {
                $registro->update(['estado' => 'INACTIVO']);
                $registro->delete();
            });

            $producto->presentaciones->each(function (Presentacion $presentacion) {
                $presentacion->update(['estado' => 'INACTIVO']);
                $presentacion->delete();
            });

            $producto->update(['estado' => 'INACTIVO']);
            $producto->delete();
        });

        session()->flash('swal', [
            'title' => 'Producto eliminado',
            'text' => 'El producto se eliminó correctamente.',
            'icon' => 'success',
        ]);

        return redirect()->route('productos_index');
    }

    /**
     * Prepara los catálogos y las presentaciones que necesita el formulario de producto.
     *
     * Este método se usa tanto al crear como al editar. Por ejemplo, entrega fabricantes,
     * unidades y tipos de envase para que la vista solo los muestre, sin hacer consultas.
     * Al editar, también incluye las presentaciones inactivas del producto actual para no
     * ocultar información que ya está relacionada con él.
     */
    private function datosFormularioProducto(?Producto $producto = null): array
    {
        $presentacionesCatalogo = Presentacion::with(['producto', 'catalogoUnidad'])
            ->where(function ($consulta) use ($producto) {
                $consulta->where(function ($activas) {
                    $activas->where('estado', 'ACTIVO')
                        ->whereHas('producto', fn ($productoConsulta) => $productoConsulta->where('estado', 'ACTIVO'));
                });

                if ($producto) {
                    // En edición también se cargan las presentaciones inactivas del producto actual.
                    $consulta->orWhere('id_producto', $producto->id);
                }
            })
            ->orderByDesc('id')
            ->get();

        return [
            'tiposProducto' => Producto::TIPOS_PRODUCTO,
            'clasificacionesToxicologicas' => ClasificacionToxicologica::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('codigo')
                ->get(),

            'fabricantes' => Fabricante::query()
                ->where('estado', 'ACTIVO')
                ->orderByRaw('CASE WHEN razon_social IS NULL OR razon_social = ? THEN 1 ELSE 0 END', [''])
                ->orderBy('razon_social')
                ->orderBy('nombre')
                ->get(),

            'territorios' => Territorio::query()
                ->where('estado', 'ACTIVO')
                ->where('id_ambito', 1)
                ->orderBy('nombre')
                ->get(),

            'importadores' => $this->importadoresDisponibles(),

            // Se muestra un solo ingrediente por nombre aunque existan registros históricos duplicados.
            'ingredientes' => Ingrediente::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('id')
                ->get()
                ->unique(fn (Ingrediente $ingrediente) => mb_strtolower(trim((string) $ingrediente->nombre)))
                ->sortBy(fn (Ingrediente $ingrediente) => mb_strtolower(trim((string) $ingrediente->nombre)))
                ->values(),

            'clasificacionesQuimicas' => ClasificacionQuimica::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('nombre')
                ->get(),

            // Catálogo oficial que se selecciona en el paso Riesgos y seguridad.
            'frasesReglamentariasCatalogo' => FraseReglamentaria::query()
                ->where(function ($consulta) use ($producto) {
                    $consulta->where('estado', 'ACTIVO');

                    // Al editar no se oculta una frase histórica ya asociada al producto.
                    if ($producto) {
                        $consulta->orWhereIn(
                            'id',
                            $producto->frasesReglamentarias->pluck('id')
                        );
                    }
                })
                ->orderBy('tipo')
                ->orderBy('codigo')
                ->get(),

            'catalogosMedidas' => CatalogoMedida::query()
                ->where('estado', 'ACTIVO')
                ->orderBy('tipo')
                ->orderBy('nombre')
                ->get(),

            'presentacionesCatalogo' => $presentacionesCatalogo,

            // Lee los tipos ya usados en presentaciones.
            // No existe una tabla adicional: el valor se obtiene de presentaciones.tipo_presentacion.
            'tiposPresentaciones' => Presentacion::query()
                ->where('estado', 'ACTIVO')
                ->whereNotNull('tipo_presentacion')
                ->where('tipo_presentacion', '!=', '')
                ->select('tipo_presentacion')
                ->distinct()
                ->orderBy('tipo_presentacion')
                ->pluck('tipo_presentacion'),
        ];
    }

    /**
     * Carga los importadores junto con el dato que explica cómo está vinculada cada persona.
     * El ID que se envía al formulario no cambia: esta información solo mejora el selector.
     */
    private function importadoresDisponibles(): Collection
    {
        return Persona::query()
            ->with([
                'natural',
                'empresa.persona',
                'empresa.responsables.persona.natural',
                'empresa.responsables.rol',
                'responsabilidadesEmpresariales.empresa.persona',
                'responsabilidadesEmpresariales.rol',
            ])
            ->where('estado', 'ACTIVO')
            ->orderBy('id')
            ->get()
            ->each(function (Persona $persona) {
                // Atributo temporal para la vista; no se guarda en la tabla personas.
                $persona->setAttribute('detalle_importador', $this->detalleImportador($persona));
            });
    }

    /**
     * Resume qué representa una opción dentro del selector de importadores.
     */
    private function detalleImportador(Persona $persona): string
    {
        if ($persona->empresa) {
            return $this->detalleEmpresaImportadora($persona);
        }

        if ($persona->natural) {
            return $this->detallePersonaNaturalImportadora($persona);
        }

        return 'Persona sin clasificación';
    }

    /**
     * Una empresa se identifica con sus representantes legales activos.
     */
    private function detalleEmpresaImportadora(Persona $personaEmpresa): string
    {
        $empresa = $personaEmpresa->empresa;
        $representantes = $empresa->responsables
            ->filter(fn (Responsable $responsable) => $this->relacionEmpresarialActiva($responsable, $empresa))
            ->filter(fn (Responsable $responsable) => $responsable->rol?->slug === 'solicitante')
            ->map(fn (Responsable $responsable) => $this->nombrePersonaImportador($responsable->persona))
            ->filter()
            ->unique()
            ->values();

        if ($representantes->isEmpty()) {
            return 'Empresa · Sin representante legal activo';
        }

        $etiqueta = $representantes->count() === 1 ? 'Representante legal' : 'Representantes legales';

        return 'Empresa · '.$etiqueta.': '.$representantes->implode(', ');
    }

    /**
     * Para una persona natural muestra cada empresa donde tiene una autorización vigente.
     */
    private function detallePersonaNaturalImportadora(Persona $persona): string
    {
        $detalles = $persona->responsabilidadesEmpresariales
            ->filter(fn (Responsable $responsable) => $this->relacionEmpresarialActiva($responsable))
            ->groupBy('id_empresa')
            ->map(function (Collection $relaciones) {
                $empresa = $relaciones->first()?->empresa;
                $roles = $relaciones->pluck('rol.slug')->filter()->unique();
                $tipoRelacion = match (true) {
                    $roles->contains('solicitante') && $roles->contains('tramitador') => 'Representante legal y tramitador autorizado',
                    $roles->contains('solicitante') => 'Representante legal',
                    default => 'Tramitador autorizado',
                };
                $nombreEmpresa = trim((string) $empresa?->razon_social) ?: 'Empresa #'.$relaciones->first()?->id_empresa;

                return $tipoRelacion.' de '.$nombreEmpresa;
            })
            ->values();

        return $detalles->isNotEmpty() ? $detalles->implode(' · ') : 'Persona natural';
    }

    /**
     * Una relación sirve para el selector solo si la relación, el rol, la persona y la empresa siguen activos.
     */
    private function relacionEmpresarialActiva(Responsable $responsable, $empresa = null): bool
    {
        $empresa ??= $responsable->empresa;
        $rol = $responsable->rol;
        $persona = $responsable->persona;

        return in_array((string) $responsable->estado, ['1', 'ACTIVO'], true)
            && $rol
            && in_array((string) $rol->estado, ['1', 'ACTIVO'], true)
            && in_array($rol->slug, ['solicitante', 'tramitador'], true)
            && $persona
            && in_array((string) $persona->estado, ['1', 'ACTIVO'], true)
            && (bool) $persona->natural
            && $empresa
            && in_array((string) $empresa->estado, ['1', 'ACTIVO'], true)
            && $empresa->persona
            && in_array((string) $empresa->persona->estado, ['1', 'ACTIVO'], true);
    }

    /**
     * Genera el nombre legible de una persona natural para mostrarlo debajo de una empresa.
     */
    private function nombrePersonaImportador(Persona $persona): string
    {
        $nombre = trim(implode(' ', array_filter([
            $persona->natural?->nombres,
            $persona->natural?->apellido_paterno,
            $persona->natural?->apellido_materno,
        ])));

        return $nombre ?: 'Persona #'.$persona->id;
    }

    /**
     * Convierte las relaciones guardadas al mismo formato de los arrays del formulario.
     */
    private function datosEdicionProducto(Producto $producto): array
    {
        $ingredientes = $producto->ingredientesProductos
            ->map(fn (IngredienteProducto $relacion) => [
                'id_ingrediente' => $relacion->id_ingrediente,
                'nombre' => $relacion->ingrediente?->nombre,
                'formula_quimica' => $relacion->ingrediente?->formula_quimica,
                'porcentaje' => $relacion->porcentaje,
                'estado' => $relacion->estado,
            ])
            ->values()
            ->all();

        $presentaciones = $producto->presentaciones
            ->values()
            ->map(fn (Presentacion $presentacion) => [
                'id_presentacion_origen' => $presentacion->id,
                'cantidad' => $presentacion->cantidad,
                'id_catalogo_unidad' => $presentacion->id_catalogo_unidad,
                'tipo_presentacion' => $presentacion->tipo_presentacion,
                'descripcion' => $presentacion->descripcion,
                'estado' => $presentacion->estado,
            ])
            ->all();

        $indicePorPresentacion = $producto->presentaciones
            ->values()
            ->mapWithKeys(fn (Presentacion $presentacion, int $indice) => [$presentacion->id => $indice]);

        $registros = $producto->registros
            ->filter(fn (Registro $registro) => $indicePorPresentacion->has($registro->id_presentacion))
            ->map(fn (Registro $registro) => [
                'id_registro' => $registro->id,
                'codigo_autorizacion' => $registro->codigo_autorizacion,
                'numero_lote' => $registro->numero_lote,
                'fecha_vigencia' => $registro->fecha_vigencia,
                'cantidad' => $registro->cantidad,
                'id_catalogo_unidad' => $registro->id_catalogo_unidad,
                'id_presentacion_temporal' => $indicePorPresentacion->get($registro->id_presentacion),
                'estado' => $registro->estado,
                'bloqueado_eliminacion' => $registro->certificadosRegistros->isNotEmpty(),
            ])
            ->values()
            ->all();

        return [
            'ingredientesIniciales' => $ingredientes,
            'frasesReglamentariasIniciales' => $producto->frasesReglamentarias
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->values()
                ->all(),
            'presentacionesIniciales' => $presentaciones,
            'registrosIniciales' => $registros,
        ];
    }

    /**
     * Devuelve las relaciones externas que obligan a conservar el producto.
     */
    private function relacionesQueImpidenEliminarProducto(Producto $producto): array
    {
        $relaciones = [];

        if ($producto->aduanas()->exists()) {
            $relaciones[] = 'operaciones de aduana';
        }

        if ($producto->registros()->whereHas('certificadosRegistros')->exists()) {
            $relaciones[] = 'registros utilizados por certificados';
        }

        if ($producto->certificadosProductos()->exists()) {
            $relaciones[] = 'trámites que incluyen el producto';
        }

        if ($producto->presentaciones()->whereHas('registros', function ($consulta) use ($producto) {
            $consulta->where('id_producto', '!=', $producto->id);
        })->exists()) {
            $relaciones[] = 'presentaciones utilizadas por otros productos';
        }

        return $relaciones;
    }

    /**
     * Crea solamente la fila principal de productos.
     */
    private function crearProducto(
        array $datos,
        int $idFabricante,
        int $idClasificacionToxicologica,
        ?int $idClasificacionQuimica
    ): Producto {
        return Producto::create($this->datosPrincipalesProducto(
            $datos,
            $idFabricante,
            $idClasificacionToxicologica,
            $idClasificacionQuimica
        ));
    }

    /**
     * Arma los datos principales una sola vez para crear y actualizar.
     */
    private function datosPrincipalesProducto(
        array $datos,
        int $idFabricante,
        int $idClasificacionToxicologica,
        ?int $idClasificacionQuimica
    ): array {
        return [
            'id_importador_persona' => $datos['form_id_importador_persona'],
            'id_territorio_pais' => $datos['form_id_territorio_pais'],
            'id_fabricante' => $idFabricante,
            'id_clasificacion_toxicologica' => $idClasificacionToxicologica,
            'codigo' => $datos['form_codigo'],
            'nombre_comercial' => $datos['form_nombre_comercial'],
            'tipo_producto' => $datos['form_tipo_producto'],
            'nombre_tecnico' => $datos['form_nombre_tecnico'] ?? null,
            'id_clasificacion_quimica' => $idClasificacionQuimica,
            'observacion_toxicologica_muestra' => $datos['form_observacion_toxicologica_muestra'] ?? null,
            'estado' => $datos['form_estado'],
        ];
    }

    /**
     * El nombre técnico es la composición visible: ingrediente 1 + ingrediente 2.
     * Para ingredientes existentes se consulta el catálogo, nunca el texto enviado por el navegador.
     */
    private function nombreTecnicoDesdeIngredientes(Request $request): ?string
    {
        $ingredientes = collect($request->input('ingredientes_productos', []));
        $idsIngredientes = $ingredientes
            ->pluck('id_ingrediente')
            ->filter(fn ($idIngrediente) => ctype_digit((string) $idIngrediente))
            ->map(fn ($idIngrediente) => (int) $idIngrediente)
            ->unique()
            ->values();
        $nombresCatalogo = $idsIngredientes->isEmpty()
            ? collect()
            : Ingrediente::withTrashed()
                ->whereIn('id', $idsIngredientes)
                ->pluck('nombre', 'id');

        $nombres = $ingredientes
            ->map(function (array $ingrediente) use ($nombresCatalogo) {
                $idIngrediente = $ingrediente['id_ingrediente'] ?? null;

                return ctype_digit((string) $idIngrediente)
                    ? $nombresCatalogo->get((int) $idIngrediente)
                    : ($ingrediente['nombre'] ?? null);
            })
            ->map(fn ($nombre) => trim((string) $nombre))
            ->filter()
            ->unique(fn (string $nombre) => mb_strtolower($nombre))
            ->values();

        return $nombres->isEmpty() ? null : $nombres->implode(' + ');
    }

    /**
     * Guarda los ingredientes agregados en la tabla ingredientes_productos.
     */
    private function guardarIngredientes(Request $request, Producto $producto): void
    {
        foreach ($request->input('ingredientes_productos', []) as $ingredienteProducto) {
            $idIngrediente = $this->resolverIngrediente($ingredienteProducto);
            $this->guardarFormulaQuimicaConfirmada(
                $idIngrediente,
                $ingredienteProducto['formula_quimica'] ?? null,
                $this->esTemporal($ingredienteProducto['id_ingrediente'] ?? null)
            );

            IngredienteProducto::create([
                'id_producto' => $producto->id,
                'id_ingrediente' => $idIngrediente,
                'porcentaje' => $ingredienteProducto['porcentaje'],
                'estado' => $ingredienteProducto['estado'] ?? 'ACTIVO',
            ]);
        }
    }

    /**
     * Mantiene las frases de riesgo y seguridad elegidas para el producto.
     * Si una frase se había retirado antes, se reactiva la misma fila para no
     * crear duplicados ni perder su auditoría.
     */
    private function sincronizarFrasesReglamentariasProducto(
        array $idsFrases,
        Producto $producto,
        array $frasesTemporales = []
    ): void
    {
        $idsFrases = collect($idsFrases)
            ->map(fn ($idFrase) => $this->resolverFraseReglamentaria($idFrase, $frasesTemporales))
            ->filter()
            ->unique()
            ->values();

        $relacionesExistentes = FraseReglamentariaProducto::withTrashed()
            ->where('id_producto', $producto->id)
            ->whereIn('id_frase_reglamentaria', $idsFrases)
            ->get()
            ->keyBy(fn (FraseReglamentariaProducto $relacion) => (int) $relacion->id_frase_reglamentaria);

        $relacionesConservadas = [];

        foreach ($idsFrases as $idFrase) {
            $relacion = $relacionesExistentes->get((int) $idFrase);

            if ($relacion) {
                if ($relacion->trashed()) {
                    $relacion->restore();
                }

                $relacion->update(['estado' => 'ACTIVO']);
            } else {
                $relacion = FraseReglamentariaProducto::create([
                    'id_producto' => $producto->id,
                    'id_frase_reglamentaria' => $idFrase,
                    'estado' => 'ACTIVO',
                ]);
            }

            $relacionesConservadas[] = $relacion->id;
        }

        $producto->frasesReglamentariasProductos()
            ->when(
                $relacionesConservadas !== [],
                fn ($consulta) => $consulta->whereNotIn('id', $relacionesConservadas)
            )
            ->get()
            ->each(function (FraseReglamentariaProducto $relacion) {
                $relacion->update(['estado' => 'INACTIVO']);
                $relacion->delete();
            });
    }

    /**
     * Obtiene la frase elegida o crea la que se agregó temporalmente desde el
     * modal. La validación previa garantiza que su código no existe todavía.
     */
    private function resolverFraseReglamentaria($valor, array $frasesTemporales): int
    {
        if (ctype_digit((string) $valor)) {
            return (int) $valor;
        }

        $datosFrase = $frasesTemporales[(string) $valor] ?? null;

        if (! is_array($datosFrase)) {
            throw ValidationException::withMessages([
                'frases_reglamentarias' => 'La frase reglamentaria seleccionada no es válida.',
            ]);
        }

        $codigo = mb_strtoupper(trim((string) ($datosFrase['codigo'] ?? '')), 'UTF-8');
        $fraseExistente = FraseReglamentaria::withTrashed()
            ->whereRaw('UPPER(TRIM(codigo)) = ?', [$codigo])
            ->first();

        if ($fraseExistente) {
            return $fraseExistente->id;
        }

        return FraseReglamentaria::create([
            'tipo' => $datosFrase['tipo'],
            'codigo' => $codigo,
            'descripcion' => trim((string) ($datosFrase['descripcion'] ?? '')),
            'estado' => 'ACTIVO',
        ])->id;
    }

    /**
     * Guarda las presentaciones nuevas y reutiliza las que ya existen.
     * Devuelve un mapa índice temporal => ID real para relacionar luego los registros.
     */
    private function guardarPresentaciones(Request $request, Producto $producto): array
    {
        $presentacionesCreadas = [];
        $presentacionesUnicas = [];

        foreach ($request->input('presentaciones', []) as $indice => $presentacionDato) {
            $idPresentacionOrigen = $presentacionDato['id_presentacion_origen'] ?? null;

            // Si la presentación ya estaba registrada, se reutiliza su ID y no se crea otra fila.
            if ($idPresentacionOrigen) {
                $presentacionesCreadas[$indice] = (int) $idPresentacionOrigen;

                continue;
            }

            $clavePresentacion = $this->clavePresentacionProducto($presentacionDato);

            if (isset($presentacionesUnicas[$clavePresentacion])) {
                $presentacionesCreadas[$indice] = $presentacionesUnicas[$clavePresentacion];

                continue;
            }

            $archivoEtiqueta = $request->file("presentaciones.$indice.url_etiqueta");

            $presentacion = Presentacion::create([
                'id_producto' => $producto->id,
                'url_etiqueta' => null,
                'cantidad' => $presentacionDato['cantidad'],
                'id_catalogo_unidad' => $this->resolverCatalogoUnidad(
                    $request,
                    $presentacionDato['id_catalogo_unidad']
                ),
                'descripcion' => $presentacionDato['descripcion'] ?? null,
                'tipo_presentacion' => $presentacionDato['tipo_presentacion'] ?? null,
                'estado' => $presentacionDato['estado'] ?? 'ACTIVO',
            ]);

            if ($archivoEtiqueta) {
                $presentacion->update([
                    'url_etiqueta' => $this->etiquetasPresentaciones->guardar(
                        $archivoEtiqueta,
                        $producto,
                        $presentacion
                    ),
                ]);
            }

            $presentacionesCreadas[$indice] = $presentacion->id;
            $presentacionesUnicas[$clavePresentacion] = $presentacion->id;
        }

        return $presentacionesCreadas;
    }

    /**
     * Guarda cada registro con su propia unidad y con la presentación que le corresponde.
     */
    private function guardarRegistros(
        Request $request,
        Producto $producto,
        array $presentacionesCreadas
    ): array {
        $registrosCreados = [];

        foreach ($request->input('registros', []) as $registroDato) {
            // Una presentación puede existir sin registro. Nunca se crea una fila
            // si el usuario no ingresó datos propios del registro.
            if (! $this->registroTieneDatos($registroDato)) {
                continue;
            }

            $indicePresentacion = $registroDato['id_presentacion_temporal'] ?? null;

            $registro = Registro::create([
                'id_producto' => $producto->id,
                'codigo_autorizacion' => $registroDato['codigo_autorizacion'] ?? null,
                'numero_lote' => $registroDato['numero_lote'] ?? null,
                'fecha_vigencia' => $registroDato['fecha_vigencia'] ?? null,
                'cantidad' => $registroDato['cantidad'] ?? null,
                'id_catalogo_unidad' => ! empty($registroDato['id_catalogo_unidad'])
                    ? $this->resolverCatalogoUnidad($request, $registroDato['id_catalogo_unidad'])
                    : null,
                'id_presentacion' => $indicePresentacion !== null
                    ? ($presentacionesCreadas[$indicePresentacion] ?? null)
                    : null,
                'estado' => $registroDato['estado'] ?? 'ACTIVO',
            ]);

            $registrosCreados[] = $registro->id;
        }

        return $registrosCreados;
    }

    /**
     * Actualiza la composición sin cambiar los IDs de las filas que ya existen.
     */
    private function sincronizarIngredientesProducto(Request $request, Producto $producto): void
    {
        $relacionesActuales = $producto->ingredientesProductos()
            ->get()
            ->keyBy(fn (IngredienteProducto $relacion) => (string) $relacion->id_ingrediente);

        $relacionesConservadas = [];

        foreach ($request->input('ingredientes_productos', []) as $datosIngrediente) {
            $idIngrediente = $this->resolverIngrediente($datosIngrediente);
            $this->guardarFormulaQuimicaConfirmada(
                $idIngrediente,
                $datosIngrediente['formula_quimica'] ?? null,
                $this->esTemporal($datosIngrediente['id_ingrediente'] ?? null)
            );
            $relacion = $relacionesActuales->get((string) $idIngrediente);
            $datosRelacion = [
                'id_producto' => $producto->id,
                'id_ingrediente' => $idIngrediente,
                'porcentaje' => $datosIngrediente['porcentaje'],
                'estado' => $datosIngrediente['estado'] ?? 'ACTIVO',
            ];

            if ($relacion) {
                $relacion->update($datosRelacion);
            } else {
                $relacion = IngredienteProducto::create($datosRelacion);
            }

            $relacionesConservadas[] = $relacion->id;
        }

        $producto->ingredientesProductos()
            ->when($relacionesConservadas !== [], fn ($consulta) => $consulta->whereNotIn('id', $relacionesConservadas))
            ->get()
            ->each(function (IngredienteProducto $relacion) {
                $relacion->update(['estado' => 'INACTIVO']);
                $relacion->delete();
            });
    }

    /**
     * Actualiza las presentaciones existentes y crea las nuevas.
     * El primer valor devuelto relaciona el índice del formulario con el ID real.
     */
    private function sincronizarPresentacionesProducto(Request $request, Producto $producto): array
    {
        $presentacionesPorIndice = [];
        $presentacionesConservadas = [];
        $presentacionesUnicas = [];

        foreach ($request->input('presentaciones', []) as $indice => $datosPresentacion) {
            $idOrigen = $datosPresentacion['id_presentacion_origen'] ?? null;
            $presentacion = $idOrigen ? Presentacion::find($idOrigen) : null;

            // Una presentación del mismo producto se modifica; una externa solo se reutiliza.
            if ($presentacion) {
                if ((int) $presentacion->id_producto === (int) $producto->id) {
                    $archivoEtiqueta = $request->file("presentaciones.$indice.url_etiqueta");
                    $rutaEtiqueta = $archivoEtiqueta
                        ? $this->etiquetasPresentaciones->guardar($archivoEtiqueta, $producto, $presentacion)
                        : $presentacion->url_etiqueta;

                    $presentacion->update([
                        'url_etiqueta' => $rutaEtiqueta,
                        'cantidad' => $datosPresentacion['cantidad'],
                        'id_catalogo_unidad' => $this->resolverCatalogoUnidad(
                            $request,
                            $datosPresentacion['id_catalogo_unidad']
                        ),
                        'tipo_presentacion' => $datosPresentacion['tipo_presentacion'] ?? null,
                        'descripcion' => $datosPresentacion['descripcion'] ?? null,
                        'estado' => $datosPresentacion['estado'] ?? 'ACTIVO',
                    ]);

                    $presentacionesConservadas[] = $presentacion->id;
                }

                $presentacionesPorIndice[$indice] = $presentacion->id;

                continue;
            }

            $clave = $this->clavePresentacionProducto($datosPresentacion);

            if (isset($presentacionesUnicas[$clave])) {
                $presentacionesPorIndice[$indice] = $presentacionesUnicas[$clave];

                continue;
            }

            $nuevaPresentacion = Presentacion::create([
                'id_producto' => $producto->id,
                'url_etiqueta' => null,
                'cantidad' => $datosPresentacion['cantidad'],
                'id_catalogo_unidad' => $this->resolverCatalogoUnidad(
                    $request,
                    $datosPresentacion['id_catalogo_unidad']
                ),
                'tipo_presentacion' => $datosPresentacion['tipo_presentacion'] ?? null,
                'descripcion' => $datosPresentacion['descripcion'] ?? null,
                'estado' => $datosPresentacion['estado'] ?? 'ACTIVO',
            ]);

            $archivoEtiqueta = $request->file("presentaciones.$indice.url_etiqueta");

            if ($archivoEtiqueta) {
                $nuevaPresentacion->update([
                    'url_etiqueta' => $this->etiquetasPresentaciones->guardar(
                        $archivoEtiqueta,
                        $producto,
                        $nuevaPresentacion
                    ),
                ]);
            }

            $presentacionesPorIndice[$indice] = $nuevaPresentacion->id;
            $presentacionesConservadas[] = $nuevaPresentacion->id;
            $presentacionesUnicas[$clave] = $nuevaPresentacion->id;
        }

        return [$presentacionesPorIndice, array_values(array_unique($presentacionesConservadas))];
    }

    /**
     * Conserva los IDs recibidos, actualiza sus datos y elimina únicamente las
     * filas retiradas que todavía no fueron usadas por un certificado.
     */
    private function sincronizarRegistrosProducto(
        Request $request,
        Producto $producto,
        array $presentacionesPorIndice
    ): array {
        $registrosConservados = [];

        foreach ($request->input('registros', []) as $datosRegistro) {
            // Evita crear o actualizar filas vacías desde la edición.
            if (! $this->registroTieneDatos($datosRegistro)) {
                continue;
            }

            $indicePresentacion = $datosRegistro['id_presentacion_temporal'] ?? null;
            $datosParaGuardar = [
                'id_producto' => $producto->id,
                'codigo_autorizacion' => $datosRegistro['codigo_autorizacion'] ?? null,
                'numero_lote' => $datosRegistro['numero_lote'] ?? null,
                'fecha_vigencia' => $datosRegistro['fecha_vigencia'] ?? null,
                'cantidad' => $datosRegistro['cantidad'] ?? null,
                'id_catalogo_unidad' => ! empty($datosRegistro['id_catalogo_unidad'])
                    ? $this->resolverCatalogoUnidad($request, $datosRegistro['id_catalogo_unidad'])
                    : null,
                'id_presentacion' => $indicePresentacion !== null
                    ? ($presentacionesPorIndice[$indicePresentacion] ?? null)
                    : null,
                'estado' => $datosRegistro['estado'] ?? 'ACTIVO',
            ];

            $idRegistro = $datosRegistro['id_registro'] ?? null;
            $registro = $idRegistro
                ? $producto->registros()->whereKey($idRegistro)->first()
                : null;

            if ($registro) {
                $registro->update($datosParaGuardar);
            } else {
                $registro = Registro::create($datosParaGuardar);
            }

            $registrosConservados[] = $registro->id;
        }

        $registrosRetirados = $producto->registros()
            // Los registros antiguos sin presentación no aparecen en este formulario y se conservan sin cambios.
            ->whereHas('presentacion')
            ->when($registrosConservados !== [], fn ($consulta) => $consulta->whereNotIn('id', $registrosConservados))
            ->get();

        foreach ($registrosRetirados as $registro) {
            if ($registro->certificadosRegistros()->exists()) {
                throw ValidationException::withMessages([
                    'registros' => 'No puede quitar el registro '.($registro->codigo_autorizacion ?: '#'.$registro->id)
                        .' porque ya está relacionado con un certificado.',
                ]);
            }

            $registro->update(['estado' => 'INACTIVO']);
            $registro->delete();
        }

        return array_values(array_unique($registrosConservados));
    }

    /**
     * Retira las presentaciones que ya no aparecen en el formulario. Cuando una
     * todavía tiene registros asociados, se deja inactiva para conservar el historial.
     */
    private function retirarPresentacionesProducto(Producto $producto, array $presentacionesConservadas): void
    {
        $presentacionesRetiradas = $producto->presentaciones()
            ->when($presentacionesConservadas !== [], fn ($consulta) => $consulta->whereNotIn('id', $presentacionesConservadas))
            ->get();

        foreach ($presentacionesRetiradas as $presentacion) {
            if ($presentacion->registros()->exists()) {
                $presentacion->update(['estado' => 'INACTIVO']);

                continue;
            }

            $presentacion->update(['estado' => 'INACTIVO']);
            $presentacion->delete();
        }
    }

    /**
     * Relaciona el producto con su trámite sin depender de que existan registros.
     */
    private function relacionarProductoConTramite($idCertificado, Producto $producto): void
    {
        if (! $idCertificado) {
            return;
        }

        $relacion = CertificadoProducto::withTrashed()
            ->where('id_certificado', $idCertificado)
            ->where('id_producto', $producto->id)
            ->first();

        if ($relacion) {
            if ($relacion->trashed()) {
                $relacion->restore();
            }

            return;
        }

        CertificadoProducto::create([
            'id_certificado' => $idCertificado,
            'id_producto' => $producto->id,
        ]);
    }

    /**
     * Relaciona con el trámite únicamente los registros reales creados en este guardado.
     */
    private function relacionarRegistrosConTramite($idCertificado, array $registrosCreados): void
    {
        if (! $idCertificado || empty($registrosCreados)) {
            return;
        }

        Certificado::find($idCertificado)
            ?->registros()
            ->syncWithoutDetaching($registrosCreados);
    }

    /**
     * Cuando un producto ya pertenece a un trámite, sus registros reales se
     * vinculan a ese trámite al guardarse desde la edición del producto.
     */
    private function relacionarRegistrosConTramitesDelProducto(Producto $producto, array $idsRegistros): void
    {
        if ($idsRegistros === []) {
            return;
        }

        $producto->certificadosProductos()
            ->pluck('id_certificado')
            ->each(function ($idCertificado) use ($idsRegistros) {
                Certificado::find($idCertificado)
                    ?->registros()
                    ->syncWithoutDetaching($idsRegistros);
            });
    }

    // Valida la información enviada antes de iniciar la transacción.
    private function validarProducto(Request $request, ?Producto $producto = null): array
    {
        $this->normalizarCantidadesPresentaciones($request);

        $validador = Validator::make(
            $request->all(),
            [
                'form_codigo' => ['required', 'string', 'max:150'],
                'form_nombre_comercial' => ['required', 'string', 'max:255'],
                'form_tipo_producto' => ['required', Rule::in(array_keys(Producto::TIPOS_PRODUCTO))],
                'form_nombre_tecnico' => ['nullable', 'string', 'max:255'],
                'form_id_clasificacion_quimica' => ['nullable', 'string', 'max:50'],
                'form_id_importador_persona' => ['required', 'integer', 'exists:personas,id'],
                'form_id_territorio_pais' => ['required', 'integer', 'exists:territorios,id'],
                'form_id_fabricante' => ['required', 'string', 'max:50'],
                'form_id_clasificacion_toxicologica' => ['required', 'string', 'max:50'],
                'form_observacion_toxicologica_muestra' => ['nullable', 'string', 'max:2000'],
                'form_estado' => ['required', 'in:ACTIVO,INACTIVO'],

                // Datos temporales de catálogos que se pueden crear desde los modales.
                'form_fabricante_temporal_nombre' => ['nullable', 'string', 'max:255'],
                'form_fabricante_temporal_razon_social' => ['nullable', 'string', 'max:255'],
                'form_fabricante_temporal_descripcion' => ['nullable', 'string'],
                'form_clasificacion_toxicologica_temporal_codigo' => ['nullable', 'string', 'max:150'],
                'form_clasificacion_toxicologica_temporal_descripcion' => ['nullable', 'string', 'max:255'],
                'form_clasificacion_quimica_temporal_nombre' => ['nullable', 'string', 'max:255'],
                'form_clasificacion_quimica_temporal_descripcion' => ['nullable', 'string'],

                // Unidades nuevas creadas desde los select de presentación o registro.
                // Se mantienen separadas porque cada select conserva su propia selección.
                'form_presentacion_unidad_temporal_id' => ['nullable', 'string', 'max:50'],
                'form_presentacion_unidad_temporal_nombre' => ['nullable', 'string', 'max:255'],
                'form_presentacion_unidad_temporal_abreviatura' => ['nullable', 'string', 'max:50'],

                'form_registro_unidad_temporal_id' => ['nullable', 'string', 'max:50'],
                'form_registro_unidad_temporal_nombre' => ['nullable', 'string', 'max:255'],
                'form_registro_unidad_temporal_abreviatura' => ['nullable', 'string', 'max:50'],

                // Compatibilidad con la lista temporal compartida, por si otra vista ya la utiliza.
                'unidades_temporales' => ['nullable', 'array'],
                'unidades_temporales.*.nombre' => ['nullable', 'string', 'max:255'],
                'unidades_temporales.*.abreviatura' => ['nullable', 'string', 'max:50'],

                // Compatibilidad con formularios anteriores que usaban una sola unidad temporal.
                'form_unidad_temporal_id' => ['nullable', 'string', 'max:50'],
                'form_unidad_temporal_nombre' => ['nullable', 'string', 'max:255'],
                'form_unidad_temporal_abreviatura' => ['nullable', 'string', 'max:50'],

                'ingredientes_productos' => ['nullable', 'array'],
                'ingredientes_productos.*.id_ingrediente' => ['required_with:ingredientes_productos', 'string', 'max:50'],
                'ingredientes_productos.*.nombre' => ['nullable', 'string', 'max:255'],
                'ingredientes_productos.*.formula_quimica' => ['required_with:ingredientes_productos', 'string', 'max:255'],
                'ingredientes_productos.*.porcentaje' => ['required_with:ingredientes_productos', 'numeric', 'decimal:0,5', 'min:0', 'max:100'],
                'ingredientes_productos.*.estado' => ['nullable', 'in:ACTIVO,INACTIVO'],

                // Cada producto debe iniciar con al menos una frase vigente de riesgo o seguridad.
                'frases_reglamentarias' => ['required', 'array', 'min:1'],
                'frases_reglamentarias.*' => [
                    'required',
                    'string',
                    'max:50',
                    'distinct',
                ],
                'frases_reglamentarias_temporales' => ['nullable', 'array'],
                'frases_reglamentarias_temporales.*.tipo' => ['nullable', Rule::in(array_keys(FraseReglamentaria::TIPOS))],
                'frases_reglamentarias_temporales.*.codigo' => ['nullable', 'string', 'max:50'],
                'frases_reglamentarias_temporales.*.descripcion' => ['nullable', 'string', 'max:1000'],

                'presentaciones' => ['nullable', 'array'],
                'presentaciones.*.cantidad' => ['required_with:presentaciones', 'numeric', 'decimal:0,2', 'gt:0'],
                'presentaciones.*.id_catalogo_unidad' => ['required_with:presentaciones', 'string', 'max:50'],
                'presentaciones.*.descripcion' => ['nullable', 'string'],
                'presentaciones.*.estado' => ['nullable', 'in:ACTIVO,INACTIVO'],
                'presentaciones.*.id_presentacion_origen' => ['nullable', 'integer', 'exists:presentaciones,id'],
                'presentaciones.*.url_etiqueta' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'presentaciones.*.tipo_presentacion' => ['nullable', 'string', 'max:150'],

                'registros' => ['nullable', 'array'],
                'registros.*.id_registro' => ['nullable', 'integer', 'exists:registros,id'],
                'registros.*.codigo_autorizacion' => ['nullable', 'string', 'max:255'],
                'registros.*.numero_lote' => ['nullable', 'string', 'max:150'],
                'registros.*.fecha_vigencia' => ['nullable', 'date'],
                'registros.*.cantidad' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0'],
                'registros.*.id_catalogo_unidad' => ['nullable', 'string', 'max:50'],
                'registros.*.id_presentacion_temporal' => ['required_with:registros', 'integer'],
                'registros.*.presentacion_texto' => ['nullable', 'string', 'max:255'],
                'registros.*.estado' => ['nullable', 'in:ACTIVO,INACTIVO'],

                'form_id_certificado' => ['nullable', 'integer', 'exists:certificados,id'],
                'form_bandeja' => ['nullable', 'string', 'max:30'],
                'form_retorno' => ['nullable', 'string', 'max:2048'],
            ],
            [
                'required' => 'Este campo es obligatorio.',
                'required_with' => 'Este dato es obligatorio cuando agrega esta fila.',
                'integer' => 'Debe ingresar un numero entero valido.',
                'exists' => 'El registro seleccionado no existe o ya no esta disponible.',
                'in' => 'Seleccione un estado valido.',
                'mimes' => 'La etiqueta debe ser una imagen JPG, PNG o WEBP.',
                'max' => 'El dato ingresado supera el limite permitido.',
                'min' => 'El valor ingresado es menor al permitido.',
                'frases_reglamentarias.required' => 'Seleccione al menos una frase de riesgo o seguridad.',
                'frases_reglamentarias.min' => 'Seleccione al menos una frase de riesgo o seguridad.',
                'frases_reglamentarias.*.distinct' => 'No puede seleccionar la misma frase más de una vez.',
                'form_tipo_producto.in' => 'Seleccione un tipo de producto valido.',
                'ingredientes_productos.*.formula_quimica.required_with' => 'Cada ingrediente debe tener una fórmula química.',
                'presentaciones.*.cantidad.numeric' => 'La cantidad debe ser un número válido.',
                'presentaciones.*.cantidad.decimal' => 'La cantidad puede tener hasta 2 decimales.',
                'presentaciones.*.cantidad.gt' => 'La cantidad debe ser mayor que cero.',
                'registros.*.cantidad.numeric' => 'La cantidad registrada debe ser un número válido.',
                'registros.*.cantidad.decimal' => 'La cantidad registrada puede tener hasta 2 decimales.',
                'registros.*.cantidad.gt' => 'La cantidad registrada debe ser mayor que cero.',
            ],
            [
                'form_codigo' => 'codigo',
                'form_nombre_comercial' => 'nombre comercial',
                'form_tipo_producto' => 'tipo de producto',
                'form_id_importador_persona' => 'importador',
                'form_id_territorio_pais' => 'pais',
                'form_id_fabricante' => 'fabricante',
                'form_id_clasificacion_toxicologica' => 'clasificación toxicológica',
                'form_observacion_toxicologica_muestra' => 'observación toxicológica de muestra',
                'ingredientes_productos.*.id_ingrediente' => 'ingrediente',
                'ingredientes_productos.*.formula_quimica' => 'fórmula química',
                'ingredientes_productos.*.porcentaje' => 'porcentaje',
                'frases_reglamentarias' => 'frases de riesgo y seguridad',
                'frases_reglamentarias.*' => 'frase reglamentaria',
                'frases_reglamentarias_temporales.*.tipo' => 'tipo de frase',
                'frases_reglamentarias_temporales.*.codigo' => 'código de frase',
                'frases_reglamentarias_temporales.*.descripcion' => 'frase reglamentaria',
                'presentaciones.*.cantidad' => 'cantidad',
                'presentaciones.*.id_catalogo_unidad' => 'unidad de presentación',
                'presentaciones.*.id_presentacion_origen' => 'presentacion registrada',
                'presentaciones.*.url_etiqueta' => 'imagen de la etiqueta',
                'registros.*.codigo_autorizacion' => 'codigo de autorizacion',
                'registros.*.numero_lote' => 'número de lote',
                'registros.*.cantidad' => 'cantidad registrada',
                'registros.*.id_catalogo_unidad' => 'unidad del registro',
                'registros.*.id_presentacion_temporal' => 'presentacion del registro',
                'form_id_certificado' => 'tramite',
            ]
        );

        // Los campos TEMP-* necesitan una revisión adicional porque todavía no tienen un ID de base de datos.
        $validador->after(function ($validador) use ($request, $producto) {
            $this->validarFabricanteTemporal($validador, $request);
            $this->validarClasificacionToxicologicaTemporal($validador, $request);
            $this->validarClasificacionQuimicaTemporal($validador, $request);
            $this->validarIngredientesTemporales($validador, $request);
            $this->validarFrasesReglamentariasDisponibles($validador, $request, $producto);
            $this->validarPresentaciones($validador, $request);
            $this->validarRegistros($validador, $request);

            if ($producto) {
                $this->validarIdsEdicionProducto($validador, $request, $producto);
            }
        });

        $datos = $validador->validate();

        if (! empty($datos['form_id_certificado'])) {
            $this->validarTramiteAdmiteProducto(
                (int) $datos['form_id_certificado'],
                (int) $datos['form_id_importador_persona']
            );
        }

        return $datos;
    }

    /**
     * Acepta coma o punto como separador decimal en presentaciones y registros.
     */
    private function normalizarCantidadesPresentaciones(Request $request): void
    {
        $presentaciones = $request->input('presentaciones');

        if (is_array($presentaciones)) {
            foreach ($presentaciones as $indice => $presentacion) {
                if (! is_array($presentacion) || ! array_key_exists('cantidad', $presentacion)) {
                    continue;
                }

                $presentaciones[$indice]['cantidad'] = $this->normalizarCantidadProducto(
                    $presentacion['cantidad']
                );
            }

            $request->merge(['presentaciones' => $presentaciones]);
        }

        $registros = $request->input('registros');

        if (! is_array($registros)) {
            return;
        }

        foreach ($registros as $indice => $registro) {
            if (! is_array($registro)) {
                unset($registros[$indice]);

                continue;
            }

            if (array_key_exists('cantidad', $registro)) {
                $registros[$indice]['cantidad'] = $this->normalizarCantidadProducto(
                    $registro['cantidad']
                );
            }

            // Los campos técnicos pueden llegar vacíos desde el formulario, pero
            // no representan un registro y no deben persistirse.
            if (! $this->registroTieneDatos($registros[$indice])) {
                unset($registros[$indice]);
            }
        }

        $request->merge(['registros' => $registros]);
    }

    /**
     * Una fila representa un registro solo cuando contiene información propia del
     * registro; los IDs técnicos no cuentan como datos reales.
     */
    private function registroTieneDatos(array $registro): bool
    {
        foreach (['codigo_autorizacion', 'numero_lote', 'fecha_vigencia', 'cantidad', 'id_catalogo_unidad'] as $campo) {
            if (filled($registro[$campo] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Normaliza una cantidad escrita en el módulo de productos.
     *
     * Acepta coma o punto decimal y elimina solamente los ceros finales antes de
     * validar. La base conserva el resultado como DECIMAL(10,2).
     */
    private function normalizarCantidadProducto(mixed $valor): ?string
    {
        $cantidad = str_replace(',', '.', trim((string) $valor));

        if ($cantidad === '') {
            return null;
        }

        if (! preg_match('/^\d+(?:\.\d+)?$/', $cantidad)) {
            return $cantidad;
        }

        if (str_contains($cantidad, '.')) {
            $cantidad = rtrim(rtrim($cantidad, '0'), '.');
        }

        return $cantidad;
    }

    /**
     * Verifica las frases existentes y las nuevas agregadas desde el modal.
     * El código se revisa también contra registros eliminados para que nunca se
     * vuelva a utilizar como si fuera una frase distinta.
     */
    private function validarFrasesReglamentariasDisponibles(
        $validador,
        Request $request,
        ?Producto $producto
    ): void {
        $frasesSeleccionadas = $request->input('frases_reglamentarias', []);
        $frasesTemporales = $request->input('frases_reglamentarias_temporales', []);
        $idsSolicitados = collect($frasesSeleccionadas)
            ->filter(fn ($idFrase) => ctype_digit((string) $idFrase))
            ->map(fn ($idFrase) => (int) $idFrase)
            ->unique()
            ->values();
        $idsHistoricos = $producto
            ? $producto->frasesReglamentarias()->pluck('frases_reglamentarias.id')
            : collect();

        $frasesExistentes = $idsSolicitados->isEmpty()
            ? collect()
            : FraseReglamentaria::query()
                ->whereIn('id', $idsSolicitados)
                ->get()
                ->keyBy('id');
        $codigosTemporales = [];

        foreach ($frasesSeleccionadas as $indice => $idFrase) {
            if (ctype_digit((string) $idFrase)) {
                $frase = $frasesExistentes->get((int) $idFrase);

                if (! $frase) {
                    $validador->errors()->add(
                        "frases_reglamentarias.$indice",
                        'La frase reglamentaria seleccionada no existe o fue eliminada.'
                    );

                    continue;
                }

                if ($frase->estado !== 'ACTIVO' && ! $idsHistoricos->contains($frase->id)) {
                    $validador->errors()->add(
                        "frases_reglamentarias.$indice",
                        'La frase reglamentaria seleccionada ya no está activa.'
                    );
                }

                continue;
            }

            $datosTemporales = $frasesTemporales[(string) $idFrase] ?? null;

            if (! $this->esFraseReglamentariaTemporal($idFrase) || ! is_array($datosTemporales)) {
                $validador->errors()->add(
                    "frases_reglamentarias.$indice",
                    'La frase reglamentaria seleccionada no es válida.'
                );

                continue;
            }

            $tipo = mb_strtoupper(trim((string) ($datosTemporales['tipo'] ?? '')), 'UTF-8');
            $codigo = mb_strtoupper(trim((string) ($datosTemporales['codigo'] ?? '')), 'UTF-8');
            $descripcion = trim((string) ($datosTemporales['descripcion'] ?? ''));

            if (! array_key_exists($tipo, FraseReglamentaria::TIPOS)) {
                $validador->errors()->add(
                    "frases_reglamentarias_temporales.$idFrase.tipo",
                    'Seleccione si la nueva frase corresponde a riesgo o seguridad.'
                );
            }

            if ($codigo === '') {
                $validador->errors()->add(
                    "frases_reglamentarias_temporales.$idFrase.codigo",
                    'Ingrese el código de la frase.'
                );
            }

            if ($descripcion === '') {
                $validador->errors()->add(
                    "frases_reglamentarias_temporales.$idFrase.descripcion",
                    'Ingrese el texto de la frase.'
                );
            }

            if ($codigo === '') {
                continue;
            }

            if (isset($codigosTemporales[$codigo])) {
                $validador->errors()->add(
                    "frases_reglamentarias_temporales.$idFrase.codigo",
                    'El código de frase está repetido en este producto.'
                );

                continue;
            }

            $codigosTemporales[$codigo] = true;

            if (FraseReglamentaria::withTrashed()
                ->whereRaw('UPPER(TRIM(codigo)) = ?', [$codigo])
                ->exists()) {
                $validador->errors()->add(
                    "frases_reglamentarias_temporales.$idFrase.codigo",
                    'Ya existe una frase reglamentaria con ese código. Selecciónela del listado.'
                );
            }
        }
    }

    private function esFraseReglamentariaTemporal($valor): bool
    {
        return preg_match('/^TEMP-FRASE-\d+$/', (string) $valor) === 1;
    }

    /**
     * Revisa el fabricante cuando fue creado desde el modal.
     */
    private function validarFabricanteTemporal($validador, Request $request): void
    {
        $valor = $request->input('form_id_fabricante');

        if (! $request->filled('form_id_fabricante') || $this->esIdExistente($valor, Fabricante::class)) {
            return;
        }

        if (! $this->esTemporal($valor) || ! $request->filled('form_fabricante_temporal_nombre')) {
            $validador->errors()->add('form_id_fabricante', 'Seleccione un fabricante valido o registre uno nuevo.');

            return;
        }

        $nombre = trim((string) $request->input('form_fabricante_temporal_nombre'));
        $razonSocial = trim((string) $request->input('form_fabricante_temporal_razon_social', ''));

        if (Fabricante::withTrashed()
            ->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($nombre)])
            ->exists()) {
            $validador->errors()->add(
                'form_id_fabricante',
                'Ya existe un fabricante con el mismo nombre. Selecciónelo del listado.'
            );

            return;
        }

        if ($razonSocial !== '' && Fabricante::withTrashed()
            ->whereRaw('LOWER(TRIM(razon_social)) = ?', [mb_strtolower($razonSocial)])
            ->exists()) {
            $validador->errors()->add(
                'form_id_fabricante',
                'Ya existe un fabricante con la misma razón social. Selecciónelo del listado.'
            );
        }
    }

    /**
     * Revisa la clasificación toxicológica cuando fue agregada desde el modal.
     */
    private function validarClasificacionToxicologicaTemporal($validador, Request $request): void
    {
        $valor = $request->input('form_id_clasificacion_toxicologica');

        if (! $request->filled('form_id_clasificacion_toxicologica') || $this->esIdExistente($valor, ClasificacionToxicologica::class)) {
            return;
        }

        if (
            ! $this->esTemporal($valor) ||
            ! $request->filled('form_clasificacion_toxicologica_temporal_codigo') ||
            ! $request->filled('form_clasificacion_toxicologica_temporal_descripcion')
        ) {
            $validador->errors()->add(
                'form_id_clasificacion_toxicologica',
                'Para registrar una clasificación toxicológica debe ingresar el código y la descripción.'
            );

            return;
        }

        $codigo = trim((string) $request->input('form_clasificacion_toxicologica_temporal_codigo'));
        $descripcion = trim((string) $request->input('form_clasificacion_toxicologica_temporal_descripcion', ''));
        $combinacionExiste = ClasificacionToxicologica::withTrashed()
            ->whereRaw('LOWER(TRIM(codigo)) = ?', [mb_strtolower($codigo)])
            ->whereRaw('LOWER(TRIM(descripcion)) = ?', [mb_strtolower($descripcion)])
            ->exists();

        if ($combinacionExiste) {
            $validador->errors()->add(
                'form_id_clasificacion_toxicologica',
                'Ya existe una clasificación toxicológica con el mismo código y descripción. Selecciónela del listado.'
            );
        }
    }

    /**
     * Comprueba que una clasificación química TEMP-* tenga los datos mínimos para poder crearla.
     */
    private function validarClasificacionQuimicaTemporal($validador, Request $request): void
    {
        $valor = $request->input('form_id_clasificacion_quimica');

        if (! $request->filled('form_id_clasificacion_quimica') || $this->esIdExistente($valor, ClasificacionQuimica::class)) {
            return;
        }

        if (! $this->esTemporal($valor) || ! $request->filled('form_clasificacion_quimica_temporal_nombre')) {
            $validador->errors()->add(
                'form_id_clasificacion_quimica',
                'Seleccione una clasificación química válida o registre una nueva.'
            );

            return;
        }

        $nombre = trim((string) $request->input('form_clasificacion_quimica_temporal_nombre'));
        $nombreYaRegistrado = ClasificacionQuimica::withTrashed()
            ->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($nombre)])
            ->exists();

        if ($nombreYaRegistrado) {
            $validador->errors()->add(
                'form_id_clasificacion_quimica',
                'Ya existe una clasificación química con ese nombre. Selecciónela del listado.'
            );
        }
    }

    /**
     * Normaliza nombres de ingredientes para detectar duplicados aunque cambien mayúsculas, tildes o espacios.
     */
    private function normalizarNombreIngrediente(string $nombre): string
    {
        $nombreConEspaciosUniformes = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);

        return mb_strtolower(Str::ascii($nombreConEspaciosUniformes));
    }

    /**
     * Comprueba que cada ingrediente agregado sea un registro existente o un TEMP-* completo.
     */
    private function validarIngredientesTemporales($validador, Request $request): void
    {
        $ingredientesAgregados = [];
        $nombresAgregados = [];
        $idsExistentes = collect($request->input('ingredientes_productos', []))
            ->pluck('id_ingrediente')
            ->filter(fn ($idIngrediente) => ctype_digit((string) $idIngrediente))
            ->map(fn ($idIngrediente) => (int) $idIngrediente)
            ->unique()
            ->values();
        $ingredientesExistentes = $idsExistentes->isEmpty()
            ? collect()
            : Ingrediente::withTrashed()
                ->whereIn('id', $idsExistentes)
                ->get(['id', 'nombre', 'formula_quimica'])
                ->keyBy('id');

        foreach ($request->input('ingredientes_productos', []) as $indice => $ingredienteProducto) {
            $idIngrediente = $ingredienteProducto['id_ingrediente'] ?? null;

            if (isset($ingredientesAgregados[(string) $idIngrediente])) {
                $validador->errors()->add(
                    "ingredientes_productos.$indice.id_ingrediente",
                    'Este ingrediente ya está agregado. Cambie el porcentaje en la fila existente.'
                );

                continue;
            }

            $ingredientesAgregados[(string) $idIngrediente] = true;

            if (ctype_digit((string) $idIngrediente) && $ingredientesExistentes->has((int) $idIngrediente)) {
                $ingredienteExistente = $ingredientesExistentes->get((int) $idIngrediente);
                $nombreNormalizado = $this->normalizarNombreIngrediente((string) $ingredienteExistente->nombre);

                if (isset($nombresAgregados[$nombreNormalizado])) {
                    $validador->errors()->add(
                        "ingredientes_productos.$indice.id_ingrediente",
                        'Este ingrediente ya está agregado. Cambie el porcentaje en la fila existente.'
                    );

                    continue;
                }

                $nombresAgregados[$nombreNormalizado] = true;

                $consultaFormula = Cache::get($this->claveConsultaFormulaQuimica($ingredienteExistente), []);
                $formulaConfirmada = trim((string) ($consultaFormula['formula_quimica'] ?? ''));

                if (! filled($ingredienteExistente->formula_quimica) &&
                    (! ($consultaFormula['confirmada'] ?? false) || $formulaConfirmada === '')) {
                    $validador->errors()->add(
                        "ingredientes_productos.$indice.formula_quimica",
                        'Busque la fórmula química o ingrésela manualmente antes de agregar este ingrediente.'
                    );
                }

                continue;
            }

            $nombre = trim((string) ($ingredienteProducto['nombre'] ?? ''));

            if (! $this->esTemporal($idIngrediente) || $nombre === '') {
                $validador->errors()->add(
                    "ingredientes_productos.$indice.id_ingrediente",
                    'El ingrediente seleccionado no es válido. Selecciónelo nuevamente o registre uno nuevo.'
                );

                continue;
            }

            $nombreNormalizado = $this->normalizarNombreIngrediente($nombre);

            if (isset($nombresAgregados[$nombreNormalizado])) {
                $validador->errors()->add(
                    "ingredientes_productos.$indice.id_ingrediente",
                    'Este ingrediente ya está agregado. Cambie el porcentaje en la fila existente.'
                );

                continue;
            }

            $nombresAgregados[$nombreNormalizado] = true;

            $formulaTemporal = $this->normalizarFormulaQuimicaManual(
                (string) ($ingredienteProducto['formula_quimica'] ?? '')
            );

            if (! $this->esFormulaQuimicaManualValida($formulaTemporal)) {
                $validador->errors()->add(
                    "ingredientes_productos.$indice.formula_quimica",
                    'Ingrese una fórmula química válida antes de agregar el ingrediente nuevo.'
                );
            }

            if (Ingrediente::withTrashed()
                ->whereRaw('LOWER(TRIM(nombre)) = ?', [$nombreNormalizado])
                ->exists()) {
                $validador->errors()->add(
                    "ingredientes_productos.$indice.id_ingrediente",
                    'Ya existe un ingrediente con ese nombre. Selecciónelo del listado.'
                );
            }
        }
    }

    /**
     * Valida las presentaciones y la unidad que corresponde a cada una.
     */
    private function validarPresentaciones($validador, Request $request): void
    {
        foreach ($request->input('presentaciones', []) as $indice => $presentacionDato) {
            $idPresentacionOrigen = $presentacionDato['id_presentacion_origen'] ?? null;
            $idUnidad = $presentacionDato['id_catalogo_unidad'] ?? null;

            if (! $this->catalogoUnidadValido($request, $idUnidad)) {
                $validador->errors()->add(
                    "presentaciones.$indice.id_catalogo_unidad",
                    'Seleccione una unidad válida o registre una nueva.'
                );
            } elseif ($this->nombreUnidadYaRegistrado($request, $idUnidad)) {
                $validador->errors()->add(
                    "presentaciones.$indice.id_catalogo_unidad",
                    'Ya existe una unidad con ese nombre. Selecciónela de la lista.'
                );
            } elseif ($this->abreviaturaUnidadYaRegistrada($request, $idUnidad)) {
                $validador->errors()->add(
                    "presentaciones.$indice.id_catalogo_unidad",
                    'La abreviatura de la unidad ya está registrada.'
                );
            }

            if ($idPresentacionOrigen && ! $this->presentacionPerteneceAlProductoSolicitado((int) $idPresentacionOrigen, $request)) {
                $validador->errors()->add(
                    "presentaciones.$indice.id_presentacion_origen",
                    'La presentacion seleccionada no pertenece al importador y producto actual.'
                );
            }
        }
    }

    /**
     * Valida la relación de cada registro con su presentación y su unidad.
     */
    private function validarRegistros($validador, Request $request): void
    {
        $presentaciones = $request->input('presentaciones', []);
        $registrosAgregados = [];

        foreach ($request->input('registros', []) as $indice => $registroDato) {
            $indicePresentacion = $registroDato['id_presentacion_temporal'] ?? null;

            if ($indicePresentacion === null || ! array_key_exists($indicePresentacion, $presentaciones)) {
                $validador->errors()->add(
                    "registros.$indice.id_presentacion_temporal",
                    'Seleccione una presentacion agregada para este registro.'
                );

                continue;
            }

            if (
                blank($registroDato['codigo_autorizacion'] ?? null)
                && blank($registroDato['numero_lote'] ?? null)
            ) {
                $validador->errors()->add(
                    "registros.$indice.codigo_autorizacion",
                    'Ingrese el código de autorización o el número de lote al agregar un registro.'
                );
            }

            $idUnidad = $registroDato['id_catalogo_unidad'] ?? null;

            if (filled($registroDato['cantidad'] ?? null) && blank($idUnidad)) {
                $validador->errors()->add(
                    "registros.$indice.id_catalogo_unidad",
                    'Seleccione la unidad cuando registre una cantidad.'
                );
            }

            if (filled($idUnidad) && blank($registroDato['cantidad'] ?? null)) {
                $validador->errors()->add(
                    "registros.$indice.cantidad",
                    'Ingrese la cantidad cuando seleccione una unidad.'
                );
            }

            if ($idUnidad && ! $this->catalogoUnidadValido($request, $idUnidad)) {
                $validador->errors()->add(
                    "registros.$indice.id_catalogo_unidad",
                    'Seleccione una unidad válida o registre una nueva.'
                );
            } elseif ($idUnidad && $this->nombreUnidadYaRegistrado($request, $idUnidad)) {
                $validador->errors()->add(
                    "registros.$indice.id_catalogo_unidad",
                    'Ya existe una unidad con ese nombre. Selecciónela de la lista.'
                );
            } elseif ($idUnidad && $this->abreviaturaUnidadYaRegistrada($request, $idUnidad)) {
                $validador->errors()->add(
                    "registros.$indice.id_catalogo_unidad",
                    'La abreviatura de la unidad ya está registrada.'
                );
            }

            $claveRegistro = $this->claveRegistroProducto($indicePresentacion, $registroDato);

            if (isset($registrosAgregados[$claveRegistro])) {
                $validador->errors()->add(
                    "registros.$indice.codigo_autorizacion",
                    'Este registro ya fue agregado para la presentacion seleccionada.'
                );

                continue;
            }

            $registrosAgregados[$claveRegistro] = true;
        }

        // Para tipos que emiten un documento por lote, el lote es obligatorio:
        // esta misma fila será la que identifique el certificado a emitir.
        if ($request->filled('form_id_certificado')) {
            $certificado = Certificado::with('tipoCertificado')->find($request->integer('form_id_certificado'));

            if ($certificado?->tipoCertificado?->modo_emision === 'POR_LOTE') {
                foreach ($request->input('registros', []) as $indice => $registroDato) {
                    if (blank($registroDato['numero_lote'] ?? null)) {
                        $validador->errors()->add(
                            "registros.$indice.numero_lote",
                            'El número de lote es obligatorio porque este trámite emite un certificado por lote.'
                        );
                    }
                }
            }
        }
    }

    /**
     * Evita que un formulario manipulado intente actualizar registros de otro producto.
     */
    private function validarIdsEdicionProducto($validador, Request $request, Producto $producto): void
    {
        foreach ($request->input('registros', []) as $indice => $registroDato) {
            $idRegistro = $registroDato['id_registro'] ?? null;

            if (! $idRegistro) {
                continue;
            }

            $perteneceAlProducto = $producto->registros()->whereKey($idRegistro)->exists();

            if (! $perteneceAlProducto) {
                $validador->errors()->add(
                    "registros.$indice.id_registro",
                    'El registro seleccionado no pertenece al producto que está editando.'
                );
            }
        }
    }

    /**
     * Impide relacionar un producto con un trámite que no lo pidió o con otro beneficiario.
     */
    private function validarTramiteAdmiteProducto(int $idCertificado, int $idImportadorPersona): void
    {
        $certificado = Certificado::findOrFail($idCertificado);

        if (! $certificado->requiereEvidencia('PRODUCTO')) {
            throw ValidationException::withMessages([
                'form_id_certificado' => 'Este tramite no tiene producto configurado como requisito.',
            ]);
        }

        if ((int) $certificado->id_persona_beneficiario !== $idImportadorPersona) {
            throw ValidationException::withMessages([
                'form_id_importador_persona' => 'El producto debe registrarse para el beneficiario del tramite.',
            ]);
        }
    }

    /**
     * Una presentación registrada solo puede reutilizarse si pertenece al mismo importador y al mismo producto.
     */
    private function presentacionPerteneceAlProductoSolicitado(int $idPresentacion, Request $request): bool
    {
        $presentacion = Presentacion::with('producto')->find($idPresentacion);
        $productoOrigen = $presentacion?->producto;

        if (! $productoOrigen || (string) $productoOrigen->id_importador_persona !== (string) $request->input('form_id_importador_persona')) {
            return false;
        }

        $codigoFormulario = trim((string) $request->input('form_codigo'));
        $nombreFormulario = mb_strtolower(trim((string) $request->input('form_nombre_comercial')));

        if ($codigoFormulario !== '') {
            return mb_strtolower((string) $productoOrigen->codigo) === mb_strtolower($codigoFormulario);
        }

        return $nombreFormulario !== ''
            && mb_strtolower((string) $productoOrigen->nombre_comercial) === $nombreFormulario;
    }

    /**
     * Arma una clave para no guardar dos veces la misma presentación dentro del formulario.
     */
    private function clavePresentacionProducto(array $presentacionDato): string
    {
        return implode('|', [
            mb_strtolower(trim((string) ($presentacionDato['cantidad'] ?? ''))),
            mb_strtolower(trim((string) ($presentacionDato['id_catalogo_unidad'] ?? ''))),
            mb_strtolower(trim((string) ($presentacionDato['descripcion'] ?? ''))),
            mb_strtolower(trim((string) ($presentacionDato['estado'] ?? 'ACTIVO'))),
        ]);
    }

    /**
     * Arma una clave para detectar registros repetidos dentro de la misma presentación.
     */
    private function claveRegistroProducto(string|int $indicePresentacion, array $registroDato): string
    {
        return implode('|', [
            (string) $indicePresentacion,
            mb_strtolower(trim((string) ($registroDato['codigo_autorizacion'] ?? ''))),
            mb_strtolower(trim((string) ($registroDato['numero_lote'] ?? ''))),
            mb_strtolower(trim((string) ($registroDato['fecha_vigencia'] ?? ''))),
            mb_strtolower(trim((string) ($registroDato['cantidad'] ?? ''))),
            mb_strtolower(trim((string) ($registroDato['id_catalogo_unidad'] ?? ''))),
        ]);
    }

    /**
     * Solo permite volver a direcciones internas del sistema.
     */
    private function urlRetornoSegura(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return str_starts_with($url, url('/')) || str_starts_with($url, '/')
            ? $url
            : null;
    }

    /**
     * Identifica los valores creados temporalmente desde los modales.
     */
    private function esTemporal($valor): bool
    {
        return is_string($valor) && str_starts_with($valor, 'TEMP-');
    }

    /**
     * Comprueba que el ID recibido exista realmente en el modelo indicado.
     */
    private function esIdExistente($valor, string $modelo): bool
    {
        return ctype_digit((string) $valor) && $modelo::query()->whereKey($valor)->exists();
    }

    /**
     * Devuelve el fabricante seleccionado o crea el que llegó desde el modal.
     */
    private function resolverFabricante(Request $request, string $valor): int
    {
        if (ctype_digit($valor)) {
            return (int) $valor;
        }

        $nombre = trim((string) $request->input('form_fabricante_temporal_nombre'));
        $fabricante = Fabricante::withTrashed()
            ->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($nombre)])
            ->first();

        if (! $fabricante) {
            $fabricante = Fabricante::create([
                'nombre' => $nombre,
                'razon_social' => filled($request->input('form_fabricante_temporal_razon_social'))
                    ? trim((string) $request->input('form_fabricante_temporal_razon_social'))
                    : null,
                'descripcion' => filled($request->input('form_fabricante_temporal_descripcion'))
                    ? trim((string) $request->input('form_fabricante_temporal_descripcion'))
                    : null,
                'estado' => 'ACTIVO',
            ]);
        } elseif ($fabricante->trashed()) {
            $fabricante->restore();
            $fabricante->estado = 'ACTIVO';
            $fabricante->save();
        }

        return $fabricante->id;
    }

    /**
     * Devuelve la clasificación toxicológica seleccionada o registra la temporal.
     */
    private function resolverClasificacionToxicologica(Request $request, string $valor): int
    {
        if (ctype_digit($valor)) {
            return (int) $valor;
        }

        $codigo = mb_strtoupper(trim((string) $request->input('form_clasificacion_toxicologica_temporal_codigo')), 'UTF-8');
        $descripcion = mb_strtoupper(trim((string) $request->input('form_clasificacion_toxicologica_temporal_descripcion')), 'UTF-8');

        $clasificacion = ClasificacionToxicologica::withTrashed()
            ->whereRaw('LOWER(TRIM(codigo)) = ?', [mb_strtolower($codigo)])
            ->whereRaw('LOWER(TRIM(descripcion)) = ?', [mb_strtolower($descripcion)])
            ->first();

        if (! $clasificacion) {
            $clasificacion = ClasificacionToxicologica::create([
                'codigo' => $codigo,
                'descripcion' => $descripcion,
                'estado' => 'ACTIVO',
            ]);
        } elseif ($clasificacion->trashed()) {
            $clasificacion->restore();
            $clasificacion->estado = 'ACTIVO';
            $clasificacion->save();
        }

        return $clasificacion->id;
    }

    /**
     * Devuelve la clasificación química seleccionada o registra la temporal.
     */
    private function resolverClasificacionQuimica(Request $request, $valor): ?int
    {
        if (blank($valor)) {
            return null;
        }

        if (ctype_digit((string) $valor)) {
            return (int) $valor;
        }

        $nombre = trim((string) $request->input('form_clasificacion_quimica_temporal_nombre'));
        $clasificacion = ClasificacionQuimica::withTrashed()
            ->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($nombre)])
            ->first();

        if (! $clasificacion) {
            $clasificacion = ClasificacionQuimica::create([
                'nombre' => $nombre,
                'descripcion' => $request->input('form_clasificacion_quimica_temporal_descripcion'),
                'estado' => 'ACTIVO',
            ]);
        } elseif ($clasificacion->trashed()) {
            $clasificacion->restore();
            $clasificacion->estado = 'ACTIVO';
            $clasificacion->save();
        }

        return $clasificacion->id;
    }

    /**
     * Obtiene los datos de una unidad TEMP-* creada desde el formulario.
     * La unidad puede haberse creado desde Presentación o desde Registro; el catálogo es el mismo,
     * pero cada select conserva de forma independiente la unidad que tiene seleccionada.
     */
    private function datosUnidadTemporal(Request $request, $valor): ?array
    {
        if (! $this->esTemporal((string) $valor)) {
            return null;
        }

        // Si la vista envía varias unidades temporales, se busca primero por su código TEMP-*.
        $unidad = $request->input("unidades_temporales.$valor");

        if (is_array($unidad)) {
            $nombre = trim((string) ($unidad['nombre'] ?? ''));
            $abreviatura = trim((string) ($unidad['abreviatura'] ?? ''));

            if ($nombre !== '') {
                return [
                    'nombre' => $nombre,
                    'abreviatura' => $abreviatura,
                ];
            }
        }

        // La vista actual guarda por separado la unidad creada desde cada select.
        $prefijos = [
            'form_presentacion_unidad_temporal',
            'form_registro_unidad_temporal',
        ];

        foreach ($prefijos as $prefijo) {
            $idTemporal = $request->input("{$prefijo}_id");

            if ((string) $idTemporal !== (string) $valor) {
                continue;
            }

            $nombre = trim((string) $request->input("{$prefijo}_nombre"));
            $abreviatura = trim((string) $request->input("{$prefijo}_abreviatura"));

            if ($nombre === '') {
                return null;
            }

            return [
                'nombre' => $nombre,
                'abreviatura' => $abreviatura,
            ];
        }

        // Se mantiene este caso para no romper formularios anteriores que usaban un solo TEMP-*.
        if ((string) $request->input('form_unidad_temporal_id') === (string) $valor) {
            $nombre = trim((string) $request->input('form_unidad_temporal_nombre'));
            $abreviatura = trim((string) $request->input('form_unidad_temporal_abreviatura'));

            if ($nombre !== '') {
                return [
                    'nombre' => $nombre,
                    'abreviatura' => $abreviatura,
                ];
            }
        }

        return null;
    }

    /**
     * Acepta una unidad existente del catálogo o una unidad TEMP-* válida.
     */
    private function catalogoUnidadValido(Request $request, $valor): bool
    {
        if (ctype_digit((string) $valor)) {
            return CatalogoMedida::query()
                ->whereKey($valor)
                ->where('tipo', 'unidad de medida')
                ->where('estado', 'ACTIVO')
                ->exists();
        }

        return $this->datosUnidadTemporal($request, $valor) !== null;
    }

    /**
     * Evita usar la misma abreviatura para unidades con nombres distintos.
     */
    private function abreviaturaUnidadYaRegistrada(Request $request, $valor): bool
    {
        $unidad = $this->datosUnidadTemporal($request, $valor);

        if (! $unidad || $unidad['abreviatura'] === '') {
            return false;
        }

        return CatalogoMedida::withTrashed()
            ->where('tipo', 'unidad de medida')
            ->whereRaw('LOWER(TRIM(abreviatura)) = ?', [mb_strtolower($unidad['abreviatura'])])
            ->whereRaw('LOWER(TRIM(nombre)) != ?', [mb_strtolower($unidad['nombre'])])
            ->exists();
    }

    /**
     * Detecta una unidad temporal cuyo nombre ya existe en el catálogo.
     * La abreviatura puede variar, pero el nombre sigue identificando una sola unidad.
     */
    private function nombreUnidadYaRegistrado(Request $request, $valor): bool
    {
        $unidad = $this->datosUnidadTemporal($request, $valor);

        if (! $unidad) {
            return false;
        }

        return CatalogoMedida::withTrashed()
            ->where('tipo', 'unidad de medida')
            ->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($unidad['nombre'])])
            ->exists();
    }

    /**
     * Devuelve el ID real de una unidad. Si viene como TEMP-*, primero la registra en catalogos_medidas.
     */
    private function resolverCatalogoUnidad(Request $request, $valor): int
    {
        if (ctype_digit((string) $valor)) {
            return (int) $valor;
        }

        $datos = $this->datosUnidadTemporal($request, $valor);

        if (! $datos) {
            throw ValidationException::withMessages([
                'unidad' => 'La unidad seleccionada no es válida.',
            ]);
        }

        $unidad = CatalogoMedida::withTrashed()
            ->where('tipo', 'unidad de medida')
            ->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($datos['nombre'])])
            ->first();

        if (! $unidad) {
            $unidad = CatalogoMedida::create([
                'nombre' => $datos['nombre'],
                'tipo' => 'unidad de medida',
                'abreviatura' => $datos['abreviatura'] !== '' ? $datos['abreviatura'] : null,
                'estado' => 'ACTIVO',
            ]);
        } elseif ($unidad->trashed()) {
            $unidad->restore();
            $unidad->estado = 'ACTIVO';
            $unidad->save();
        }

        return $unidad->id;
    }

    /**
     * Devuelve el ingrediente seleccionado o crea el que fue agregado temporalmente.
     */
    private function resolverIngrediente(array $ingredienteProducto): int
    {
        $valor = $ingredienteProducto['id_ingrediente'];

        if (ctype_digit((string) $valor)) {
            return (int) $valor;
        }

        $nombre = trim((string) $ingredienteProducto['nombre']);
        $formulaQuimica = $this->normalizarFormulaQuimicaManual(
            (string) ($ingredienteProducto['formula_quimica'] ?? '')
        );

        if (! $this->esFormulaQuimicaManualValida($formulaQuimica)) {
            throw ValidationException::withMessages([
                'ingredientes_productos' => 'Cada ingrediente debe tener una fórmula química válida.',
            ]);
        }

        $ingrediente = Ingrediente::withTrashed()
            ->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($nombre)])
            ->first();

        if (! $ingrediente) {
            $ingrediente = Ingrediente::create([
                'nombre' => $nombre,
                'formula_quimica' => $formulaQuimica,
                'estado' => 'ACTIVO',
            ]);
        } elseif ($ingrediente->trashed()) {
            $ingrediente->restore();
            $ingrediente->estado = 'ACTIVO';
            if (! filled($ingrediente->formula_quimica)) {
                $ingrediente->formula_quimica = $formulaQuimica;
            }
            $ingrediente->save();
        }

        return $ingrediente->id;
    }

    private function claveConsultaFormulaQuimica(Ingrediente $ingrediente): string
    {
        return 'productos:formula-quimica:'.auth()->id().':'.$ingrediente->id;
    }

    /**
     * Guarda únicamente el resultado temporal de la consulta; nunca persiste el ingrediente.
     */
    private function guardarConsultaFormulaTemporal(
        Ingrediente $ingrediente,
        ?string $formulaQuimica,
        bool $permiteFormulaManual = false,
        bool $confirmada = false,
        ?string $origen = null
    ): void {
        Cache::put(
            $this->claveConsultaFormulaQuimica($ingrediente),
            [
                'formula_quimica' => $formulaQuimica,
                'permite_formula_manual' => $permiteFormulaManual,
                'confirmada' => $confirmada,
                'origen' => $origen,
            ],
            now()->addHours(4)
        );
    }

    /**
     * Convierte subíndices copiados desde una vista a dígitos normales antes de almacenar.
     */
    private function normalizarFormulaQuimicaManual(string $formula): string
    {
        $formula = strtr(trim($formula), [
            '₀' => '0', '₁' => '1', '₂' => '2', '₃' => '3', '₄' => '4',
            '₅' => '5', '₆' => '6', '₇' => '7', '₈' => '8', '₉' => '9',
        ]);

        return preg_replace('/\s+/u', '', $formula) ?? '';
    }

    /**
     * La validación impide texto libre, pero admite notación molecular habitual, sales y paréntesis.
     */
    private function esFormulaQuimicaManualValida(string $formula): bool
    {
        return preg_match('/^(?=.*[A-Z])(?:\d+|[A-Z][a-z]?|[()\[\]{}]|[·.+\-])+$/u', $formula) === 1;
    }

    /**
     * Se ejecuta dentro de la transacción de store/update.
     * La fórmula no se toma del navegador: debe seguir confirmada temporalmente para el usuario.
     */
    private function guardarFormulaQuimicaConfirmada(
        int $idIngrediente,
        ?string $formulaTemporal = null,
        bool $ingredienteTemporal = false
    ): void
    {
        $ingrediente = Ingrediente::find($idIngrediente);

        if (! $ingrediente || filled($ingrediente->formula_quimica)) {
            return;
        }

        $consulta = Cache::get($this->claveConsultaFormulaQuimica($ingrediente));
        $formula = trim((string) ($consulta['formula_quimica'] ?? ''));

        if ((! ($consulta['confirmada'] ?? false) || $formula === '') && $ingredienteTemporal) {
            $formula = $this->normalizarFormulaQuimicaManual((string) $formulaTemporal);
        }

        if ($formula === '' || ! $this->esFormulaQuimicaManualValida($formula)) {
            throw ValidationException::withMessages([
                'ingredientes_productos' => 'Cada ingrediente debe tener una fórmula química válida.',
            ]);
        }

        $ingrediente->update(['formula_quimica' => $formula]);
        Cache::forget($this->claveConsultaFormulaQuimica($ingrediente));
    }
}
