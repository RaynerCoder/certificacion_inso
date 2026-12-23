<?php

use App\Http\Controllers\TerritorioController;
use App\Http\Controllers\FabricanteController;
use App\Http\Controllers\ClasificacionToxicologicaController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\ParticipantesLoteController;
use App\Http\Controllers\NaturalController;
use App\Http\Controllers\TipoEmpresaController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\ResponsableController;
use App\Http\Controllers\RubroController;
use App\Http\Controllers\TipoCertificadoController;
use App\Http\Controllers\RequisitoController;
use App\Http\Controllers\CertificadoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\PresentacionController;
use App\Http\Controllers\RegistroController;
use App\Http\Controllers\IngredienteController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\PermisoController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\CargoController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Controllers\AccionTramiteController;
use App\Http\Controllers\ProcedenciaController;
use App\Http\Controllers\PagoController;
use App\Models\Certificado;
use App\Http\Controllers\TipoEvidenciaController;
use App\Http\Controllers\TramitadorController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\OpenBcbEntidadController;
use App\Http\Controllers\OpenBcbCuentaController;
use App\Http\Controllers\OpenBcbPagoController;

use Illuminate\Support\Facades\Route;



Route::get('/', function () {
    $usuario = auth()->user()?->loadMissing('persona', 'funcionario.cargos', 'roles');
    $personaId = $usuario?->persona?->id;

    $puedeVerResumenInstitucional = $usuario?->tieneRol('administrador') ?? false;

    $consultaTramites = Certificado::query();

    if (! $puedeVerResumenInstitucional) {
        $consultaTramites->where(function ($consulta) use ($usuario, $personaId) {
            if (! $usuario) {
                $consulta->whereRaw('1 = 0');
                return;
            }

            // Solicitante o tramitador: cuenta solo los trámites vinculados a su persona.
            if ($personaId) {
                $consulta->where('id_persona_beneficiario', $personaId)
                    ->orWhere('id_persona_tramitador', $personaId);
            }

            // Funcionario INSO: cuenta lo que registró o lo que pasó por su bandeja.
            $consulta->orWhere('id_usuario_registro', $usuario->id)
                ->orWhereHas('seguimientos', function ($seguimiento) use ($usuario) {
                    $seguimiento->where('id_usuario_origen', $usuario->id)
                        ->orWhere('id_usuario_siguiente', $usuario->id)
                        ->orWhere('id_usuario_anterior', $usuario->id);
                });
        });
    }

    if (! $puedeVerResumenInstitucional && ! $personaId && ! $usuario?->funcionario) {
        $consultaTramites->whereRaw('1 = 0');
    }

    $estado = fn (array $estados) => (clone $consultaTramites)->whereIn('estado', $estados)->count();

    $resumenInicio = [
        'es_usuario_externo' => ! $puedeVerResumenInstitucional,
        'titulo' => $puedeVerResumenInstitucional ? 'Resumen institucional' : 'Resumen de mis trámites',
        'detalle' => $puedeVerResumenInstitucional
            ? 'Vista general de los trámites registrados en el sistema.'
            : 'Estos datos corresponden únicamente a los trámites donde usted participa.',
        'total' => (clone $consultaTramites)->count(),
        'en_revision' => $estado(['PENDIENTE', 'EN_REVISION', 'DERIVADO']),
        'observados' => $estado(['OBSERVADO', 'CORRECCION_SOLICITADA']),
        'finalizados' => $estado(['FINALIZADO', 'APROBADO', 'EMITIDO']),
    ];

    return view('admin.dashboard', compact('resumenInicio'));
})->name('admin_dashboard');

// Página independiente para que cualquier cuenta autenticada cambie su contraseña.
Route::view('/cambio-password', 'profile.cambio_password')->name('cambio_password');

/* =========================
   CAPACITACIONES - PROTOTIPO VISUAL
========================= */
// Estas rutas permiten revisar el diseño antes de conectar modelos y procesos de guardado.
Route::view('/capacitaciones/prototipo', 'capacitaciones.index')->name('capacitaciones_index');
Route::view('/capacitaciones/crear/prototipo', 'capacitaciones.create')->name('capacitaciones_create');
Route::view('/capacitaciones/preinscripciones/prototipo', 'capacitaciones.preinscripciones')
    ->name('capacitaciones_preinscripciones_index');

/* =========================
   REPORTES
========================= */
Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes_index')->middleware('permiso:reportes.ver');



/* =========================
   TERRITORIOS
========================= */
Route::get('/territorios', [TerritorioController::class, 'index'])->name('territorios_index');
Route::post('/territorios', [TerritorioController::class, 'store'])->name('territorios_store');
Route::get('/territorios/{territorio}/edit', [TerritorioController::class, 'edit'])->name('territorios_edit');
Route::put('/territorios/{territorio}', [TerritorioController::class, 'update'])->name('territorios_update');
Route::delete('/territorios/{territorio}', [TerritorioController::class, 'destroy'])->name('territorios_destroy');



/* =========================
   PERSONAS
========================= */
Route::get('/personas', [PersonaController::class, 'index'])->name('personas_index');
Route::get('/personas/create', [PersonaController::class, 'create'])->name('personas_create');
Route::post('/personas', [PersonaController::class, 'store'])->name('personas_store');
Route::post('/personas/carga-lote', [ParticipantesLoteController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('personas_lote_importar');
Route::get('/personas/territorios/{territorio}/hijos', [PersonaController::class, 'territoriosHijos'])
    ->name('personas_territorios_hijos');
Route::get('/personas/territorios/{territorio}/ruta', [PersonaController::class, 'rutaTerritorio'])
    ->name('personas_territorio_ruta');
Route::get('/personas/{persona}/edit', [PersonaController::class, 'edit'])->name('personas_edit');
Route::put('/personas/{persona}', [PersonaController::class, 'update'])->name('personas_update');
Route::delete('/personas/{persona}', [PersonaController::class, 'destroy'])->name('personas_destroy');
Route::get('/personas/{persona}',[PersonaController::class, 'show'])->name('personas_show');



/* =========================
   PERSONAS NATURALES
========================= */
Route::get('/personas-naturales', [NaturalController::class, 'index'])->name('personas_naturales_index');
Route::get('/personas-naturales/create', [NaturalController::class, 'create'])->name('personas_naturales_create');
Route::post('/personas-naturales', [NaturalController::class, 'store'])->name('personas_naturales_store');
Route::get('/personas-naturales/{natural}/edit', [NaturalController::class, 'edit'])->name('personas_naturales_edit');
Route::put('/personas-naturales/{natural}', [NaturalController::class, 'update'])->name('personas_naturales_update');
Route::delete('/personas-naturales/{natural}', [NaturalController::class, 'destroy'])->name('personas_naturales_destroy');


/* =========================
   TIPOS DE EMPRESAS
========================= */
Route::get('/tipos-empresas', [TipoEmpresaController::class, 'index'])->name('tipos_empresas_index');
Route::get('/tipos-empresas/create', [TipoEmpresaController::class, 'create'])->name('tipos_empresas_create');
Route::post('/tipos-empresas', [TipoEmpresaController::class, 'store'])->name('tipos_empresas_store');
Route::get('/tipos-empresas/{tipoEmpresa}/edit', [TipoEmpresaController::class, 'edit'])->name('tipos_empresas_edit');
Route::put('/tipos-empresas/{tipoEmpresa}', [TipoEmpresaController::class, 'update'])->name('tipos_empresas_update');
Route::delete('/tipos-empresas/{tipoEmpresa}', [TipoEmpresaController::class, 'destroy'])->name('tipos_empresas_destroy');


/* =========================
   EMPRESAS
========================= */
Route::get('/empresas/buscar/{empresa}', [EmpresaController::class, 'buscar'])->name('empresas_buscar');
Route::get('/empresas', [EmpresaController::class, 'index'])->name('empresas_index');
Route::get('/empresas/create', [EmpresaController::class, 'create'])->name('empresas_create');
Route::post('/empresas', [EmpresaController::class, 'store'])->name('empresas_store');
Route::get('/empresas/{empresa}/edit', [EmpresaController::class, 'edit'])->name('empresas_edit');
Route::put('/empresas/{empresa}', [EmpresaController::class, 'update'])->name('empresas_update');
Route::delete('/empresas/{empresa}', [EmpresaController::class, 'destroy'])->name('empresas_destroy');




/* =========================
   RESPONSABLES
========================= */
Route::get('/responsables', [ResponsableController::class, 'index'])->name('responsables_index');
Route::get('/responsables/create', [ResponsableController::class, 'create'])->name('responsables_create');
Route::post('/responsables', [ResponsableController::class, 'store'])->name('responsables_store');
Route::get('/responsables/{responsable}/respaldo', [ResponsableController::class, 'respaldo'])->name('responsables_respaldo');
Route::get('/responsables/{responsable}', [ResponsableController::class, 'show'])->name('responsables_show');
Route::get('/responsables/{responsable}/edit', [ResponsableController::class, 'edit'])->name('responsables_edit');
Route::put('/responsables/{responsable}', [ResponsableController::class, 'update'])->name('responsables_update');
Route::delete('/responsables/{responsable}', [ResponsableController::class, 'destroy'])->name('responsables_destroy');


/* =========================
   TRAMITADORES
========================= */
Route::get('/tramitadores', [TramitadorController::class, 'index'])->name('tramitadores_index')->middleware('permiso:tramitadores.ver,tramitadores.validar');
Route::get('/tramitadores/create', [TramitadorController::class, 'create'])->name('tramitadores_create')->middleware('permiso:tramitadores.ver');
Route::get('/tramitadores/buscar-persona', [TramitadorController::class, 'buscarPersona'])
    ->name('tramitadores_buscar_persona')
    ->middleware(['permiso:tramitadores.ver', 'throttle:30,1']);
Route::get('/tramitadores/territorios/{territorio}/hijos', [TramitadorController::class, 'territoriosHijos'])
    ->name('tramitadores_territorios_hijos')
    ->middleware('permiso:tramitadores.ver');
Route::get('/tramitadores/territorios/{territorio}/ruta', [TramitadorController::class, 'rutaTerritorio'])
    ->name('tramitadores_territorio_ruta')
    ->middleware('permiso:tramitadores.ver');
Route::post('/tramitadores', [TramitadorController::class, 'store'])->name('tramitadores_store')->middleware('permiso:tramitadores.ver');
Route::get('/tramitadores/{tramitador}/edit', [TramitadorController::class, 'edit'])->name('tramitadores_edit')->middleware('permiso:tramitadores.validar');
Route::put('/tramitadores/{tramitador}', [TramitadorController::class, 'update'])->name('tramitadores_update')->middleware('permiso:tramitadores.validar');
Route::get('/tramitadores/{tramitador}', [TramitadorController::class, 'show'])->name('tramitadores_show')->middleware('permiso:tramitadores.ver,tramitadores.validar');
Route::get('/tramitadores/{tramitador}/carta', [TramitadorController::class, 'descargarCarta'])
    ->name('tramitadores_carta')
    ->middleware('permiso:tramitadores.ver,tramitadores.validar');
Route::post('/tramitadores/{tramitador}/dar-baja', [TramitadorController::class, 'darBaja'])
    ->name('tramitadores_baja')
    ->middleware('permiso:tramitadores.ver,tramitadores.validar');
Route::post('/tramitadores/{tramitador}/solicitar-nuevamente', [TramitadorController::class, 'solicitarNuevamente'])
    ->name('tramitadores_solicitar_nuevamente')
    ->middleware('permiso:tramitadores.ver');



/* =========================
   RUBROS
========================= */
Route::get('/rubros', [RubroController::class, 'index'])->name('rubros_index');
Route::get('/rubros/create', [RubroController::class, 'create'])->name('rubros_create');
Route::post('/rubros', [RubroController::class, 'store'])->name('rubros_store');
Route::get('/rubros/{rubro}/edit', [RubroController::class, 'edit'])->name('rubros_edit');
Route::put('/rubros/{rubro}', [RubroController::class, 'update'])->name('rubros_update');
Route::delete('/rubros/{rubro}', [RubroController::class, 'destroy'])->name('rubros_destroy');



/* =========================
   TIPOS DE CERTIFICADOR
========================= */
Route::get('/tipos-certificados', [TipoCertificadoController::class, 'index'])->name('tipos_certificados_index');
Route::post('/tipos-certificados', [TipoCertificadoController::class, 'store'])->name('tipos_certificados_store');
Route::patch('/tipos-certificados/{tipoCertificado}/datos-basicos', [TipoCertificadoController::class, 'actualizarDatosBasicos'])
    ->name('tipos_certificados_update_basico');
Route::get('/tipos-certificados/{tipoCertificado}/configuracion', [TipoCertificadoController::class, 'configurar'])
    ->name('tipos_certificados_configuracion');
Route::put('/tipos-certificados/{tipoCertificado}/configuracion', [TipoCertificadoController::class, 'actualizarConfiguracion'])
    ->name('tipos_certificados_configuracion_update');
Route::get('/tipos-certificados/{tipoCertificado}', [TipoCertificadoController::class, 'show'])->name('tipos_certificados_show');



/* =========================
   REQUISITOS
========================= */
Route::get('/requisitos', [RequisitoController::class, 'index'])->name('requisitos_index');
Route::get('/requisitos/create', [RequisitoController::class, 'create'])->name('requisitos_create');
Route::post('/requisitos', [RequisitoController::class, 'store'])->name('requisitos_store');
Route::get('/requisitos/{requisito}/edit', [RequisitoController::class, 'edit'])->name('requisitos_edit');
Route::put('/requisitos/{requisito}', [RequisitoController::class, 'update'])->name('requisitos_update');
Route::delete('/requisitos/{requisito}', [RequisitoController::class, 'destroy'])->name('requisitos_destroy');



/* =========================
   TRAMITES
========================= */



/* =========================
   CERTIFICADOS
========================= */
Route::get('/certificados', [CertificadoController::class, 'index'])->name('certificados_index');
Route::get('/certificados/create', [CertificadoController::class, 'create'])->name('certificados_create');
Route::post('/certificados', [CertificadoController::class, 'store'])->name('certificados_store');
Route::get('/certificados-emitidos', [CertificadoController::class, 'emitidos'])
    ->name('certificados_emitidos_index')
    ->middleware('permiso:certificados.emitir');
// Preparación y confirmación de la emisión múltiple desde Trámites finalizados.
Route::get('/certificados/emitir-lote/preparar', [CertificadoController::class, 'prepararEmisionLote'])
    ->name('certificados_emitir_lote_preparar')
    ->middleware('permiso:certificados.emitir');
Route::post('/certificados/emitir-lote/preparar-renderizados', [CertificadoController::class, 'prepararRenderizadosEmisionLote'])
    ->name('certificados_emitir_lote_render_preparar')
    ->middleware('permiso:certificados.emitir');
Route::post('/certificados/emitir-lote/renderizados/{token}', [CertificadoController::class, 'guardarRenderizadoEmisionLote'])
    ->name('certificados_emitir_lote_render_guardar')
    ->middleware('permiso:certificados.emitir');
Route::delete('/certificados/emitir-lote/renderizados/{token}', [CertificadoController::class, 'descartarRenderizadosEmisionLote'])
    ->name('certificados_emitir_lote_render_descartar')
    ->middleware('permiso:certificados.emitir');
Route::post('/certificados/emitir-lote', [CertificadoController::class, 'guardarEmisionLote'])
    ->name('certificados_emitir_lote_guardar')
    ->middleware('permiso:certificados.emitir');
Route::get('/certificados/plantillas', [CertificadoController::class, 'plantillas'])->name('certificados_plantillas_index');
Route::get('/certificados/plantillas/create', [CertificadoController::class, 'crearPlantilla'])->name('certificados_plantillas_create');
Route::post('/certificados/plantillas', [CertificadoController::class, 'guardarPlantilla'])->name('certificados_plantillas_store');
Route::put('/certificados/plantillas/guardar/{plantillaCertificado}', [CertificadoController::class, 'actualizarPlantilla'])->name('certificados_plantillas_update');
Route::post('/certificados/plantillas/{plantillaCertificado}/reutilizar', [CertificadoController::class, 'reutilizarPlantilla'])->name('certificados_plantillas_reutilizar');
Route::delete('/certificados/plantillas/{plantillaCertificado}', [CertificadoController::class, 'eliminarPlantilla'])->name('certificados_plantillas_destroy');
Route::get('/certificados/plantillas/archivo/{plantillaCertificado}', [CertificadoController::class, 'archivoPlantilla'])->name('certificados_plantillas_archivo');
Route::get('/certificados/plantillas/{plantillaCertificado}', [CertificadoController::class, 'verPlantilla'])->name('certificados_plantillas_show');
Route::get('/certificados/plantillas/{plantillaCertificado}/edit', [CertificadoController::class, 'editarPlantilla'])->name('certificados_plantillas_edit');
Route::get('/certificados/{certificado}/emitir', [CertificadoController::class, 'emitir'])->name('certificados_emitir');
Route::post('/certificados/{certificado}/emitir/preparar-qr', [CertificadoController::class, 'prepararQrEmision'])
    ->name('certificados_emitir_preparar_qr');
Route::post('/certificados/{certificado}/emitir/preparar-numero', [CertificadoController::class, 'prepararNumeroEmision'])
    ->name('certificados_emitir_preparar_numero');
Route::post('/certificados/{certificado}/emitir', [CertificadoController::class, 'guardarEmision'])->name('certificados_emitir_guardar');
Route::post('/certificados/{certificado}/enviar-solicitante', [CertificadoController::class, 'enviarCertificadoSolicitante'])
    ->name('certificados_enviar_solicitante')
    ->middleware('permiso:certificados.emitir');
Route::post('/certificados/{certificado}/emitidos/{emision}/anular', [CertificadoController::class, 'anularEmision'])
    ->name('certificados_emitidos_anular')
    ->middleware('permiso:certificados.emitir');
Route::post('/certificados/emitidos/anular-lote', [CertificadoController::class, 'anularEmisionesLote'])
    ->name('certificados_emitidos_anular_lote')
    ->middleware('permiso:certificados.emitir');
Route::get('/certificados/emitidos/descargar-lote', [CertificadoController::class, 'descargarEmisionesLote'])
    ->name('certificados_emitidos_descargar_lote')
    ->middleware('permiso:certificados.emitir');
Route::get('/certificados/emitidos/imprimir-lote', [CertificadoController::class, 'imprimirEmisionesSeleccionadas'])
    ->name('certificados_emitidos_imprimir_seleccionados')
    ->middleware('permiso:certificados.emitir');
Route::get('/certificados/emitidos/lote/{token}/imprimir', [CertificadoController::class, 'imprimirEmisionesLote'])
    ->name('certificados_emitidos_imprimir_lote')
    ->middleware('permiso:certificados.emitir');
Route::get('/certificados/{certificado}/descargar', [CertificadoController::class, 'descargar'])
    ->name('certificados_descargar');
Route::get('/certificados/{certificado}/emitidos/{emision}/descargar', [CertificadoController::class, 'descargarEmitido'])
    ->name('certificados_emitidos_descargar');
Route::get('/certificados/{certificado}/evidencias/{evidenciaRequisito}/archivo', [CertificadoController::class, 'descargarEvidencia'])
    ->name('certificados_evidencias_descargar');
Route::get('/certificados/{certificado}/edit', [CertificadoController::class, 'edit'])->name('certificados_edit');
Route::put('/certificados/{certificado}', [CertificadoController::class, 'update'])->name('certificados_update');
Route::delete('/certificados/{certificado}', [CertificadoController::class, 'destroy'])->name('certificados_destroy');
Route::post('/certificados/{certificado}/productos/vincular', [CertificadoController::class, 'vincularProductoExistente'])
    ->name('certificados_productos_vincular')
    ->middleware('permiso:seguimientos_tramite.gestionar');
Route::get('/certificados/{certificado}',[CertificadoController::class, 'show'])->name('certificados_show');



/* =========================
   FABRICANTES
========================= */
Route::get('/fabricantes', [FabricanteController::class, 'index'])->name('fabricantes_index');
Route::get('/fabricantes/create', [FabricanteController::class, 'create'])->name('fabricantes_create');
Route::post('/fabricantes', [FabricanteController::class, 'store'])->name('fabricantes_store');
Route::get('/fabricantes/{fabricante}/edit', [FabricanteController::class, 'edit'])->name('fabricantes_edit');
Route::put('/fabricantes/{fabricante}', [FabricanteController::class, 'update'])->name('fabricantes_update');
Route::delete('/fabricantes/{fabricante}', [FabricanteController::class, 'destroy'])->name('fabricantes_destroy');



/* =========================
   CLASIFICACIONES TOXICOLÓGICAS
========================= */
Route::get('/clasificaciones-toxicologicas', [ClasificacionToxicologicaController::class, 'index'])->name('clasificaciones_toxicologicas_index');
Route::get('/clasificaciones-toxicologicas/create', [ClasificacionToxicologicaController::class, 'create'])->name('clasificaciones_toxicologicas_create');
Route::post('/clasificaciones-toxicologicas', [ClasificacionToxicologicaController::class, 'store'])->name('clasificaciones_toxicologicas_store');
Route::get('/clasificaciones-toxicologicas/{clasificacionToxicologica}/edit', [ClasificacionToxicologicaController::class, 'edit'])->name('clasificaciones_toxicologicas_edit');
Route::put('/clasificaciones-toxicologicas/{clasificacionToxicologica}', [ClasificacionToxicologicaController::class, 'update'])->name('clasificaciones_toxicologicas_update');
Route::delete('/clasificaciones-toxicologicas/{clasificacionToxicologica}', [ClasificacionToxicologicaController::class, 'destroy'])->name('clasificaciones_toxicologicas_destroy');



/* =========================
   INGREDIENTES
========================= */
Route::get('/ingredientes', [IngredienteController::class, 'index'])->name('ingredientes_index');
Route::get('/ingredientes/create', [IngredienteController::class, 'create'])->name('ingredientes_create');
Route::post('/ingredientes', [IngredienteController::class, 'store'])->name('ingredientes_store');
Route::get('/ingredientes/{ingrediente}/edit', [IngredienteController::class, 'edit'])->name('ingredientes_edit');
Route::put('/ingredientes/{ingrediente}', [IngredienteController::class, 'update'])->name('ingredientes_update');
Route::delete('/ingredientes/{ingrediente}', [IngredienteController::class, 'destroy'])->name('ingredientes_destroy');
Route::get('/ingredientes/{ingrediente}',[IngredienteController::class, 'show'])->name('ingredientes_show');



/* =========================
   PRODUCTOS
========================= */
Route::get('/productos', [ProductoController::class, 'index'])->name('productos_index');
Route::get('/productos/create', [ProductoController::class, 'create'])->name('productos_create');
Route::post('/productos', [ProductoController::class, 'store'])->name('productos_store');
Route::post('/productos/ingredientes/nuevos/consultar-formula-quimica', [ProductoController::class, 'consultarFormulaQuimicaIngredienteNuevo'])
    ->name('productos_ingredientes_nuevos_consultar_formula_quimica');
Route::post('/productos/ingredientes/{ingrediente}/consultar-formula-quimica', [ProductoController::class, 'consultarFormulaQuimicaIngrediente'])
    ->name('productos_ingredientes_consultar_formula_quimica');
Route::post('/productos/ingredientes/{ingrediente}/confirmar-formula-quimica', [ProductoController::class, 'confirmarFormulaQuimicaIngrediente'])
    ->name('productos_ingredientes_confirmar_formula_quimica');
Route::get('/productos/presentaciones/{presentacion}/etiqueta', [ProductoController::class, 'etiquetaPresentacion'])
    ->name('productos_presentaciones_etiqueta');
Route::get('/productos/{producto}/edit', [ProductoController::class, 'edit'])->name('productos_edit');
Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos_update');
Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->name('productos_destroy');
Route::get('/productos/{producto}',[ProductoController::class, 'show'])->name('productos_show');



/* =========================
   PRESENTACIONES
========================= */
Route::get('/presentaciones', [PresentacionController::class, 'index'])->name('presentaciones_index');
Route::get('/presentaciones/create', [PresentacionController::class, 'create'])->name('presentaciones_create');
Route::post('/presentaciones', [PresentacionController::class, 'store'])->name('presentaciones_store');
Route::get('/presentaciones/{presentacion}/edit', [PresentacionController::class, 'edit'])->name('presentaciones_edit');
Route::put('/presentaciones/{presentacion}', [PresentacionController::class, 'update'])->name('presentaciones_update');
Route::delete('/presentaciones/{presentacion}', [PresentacionController::class, 'destroy'])->name('presentaciones_destroy');
Route::get('/presentaciones/{presentacion}',[PresentacionController::class, 'show'])->name('presentaciones_show');



/* =========================
   REGISTROS
========================= */
Route::get('/registros', [RegistroController::class, 'index'])->name('registros_index');
Route::get('/registros/create', [RegistroController::class, 'create'])->name('registros_create');
Route::post('/registros', [RegistroController::class, 'store'])->name('registros_store');
Route::get('/registros/{registro}/edit', [RegistroController::class, 'edit'])->name('registros_edit');
Route::put('/registros/{registro}', [RegistroController::class, 'update'])->name('registros_update');
Route::delete('/registros/{registro}', [RegistroController::class, 'destroy'])->name('registros_destroy');
Route::get('/registros/{registro}',[RegistroController::class, 'show'])->name('registros_show');



/* =========================
   USUARIOS
========================= */
Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios_index');
Route::get('/usuarios/create', [UsuarioController::class, 'create'])->name('usuarios_create');
Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios_store');
Route::get('/usuarios/{usuario}/edit', [UsuarioController::class, 'edit'])->name('usuarios_edit');
Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios_update');
Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios_destroy');
Route::get('/usuarios/{usuario}',[UsuarioController::class, 'show'])->name('usuarios_show');



/* =========================
   ROLES
========================= */
Route::get('/roles', [RolController::class, 'index'])->name('roles_index');
Route::get('/roles/create', [RolController::class, 'create'])->name('roles_create');
Route::post('/roles', [RolController::class, 'store'])->name('roles_store');
Route::get('/roles/{rol}/edit', [RolController::class, 'edit'])->name('roles_edit');
Route::put('/roles/{rol}', [RolController::class, 'update'])->name('roles_update');
Route::delete('/roles/{rol}', [RolController::class, 'destroy'])->name('roles_destroy');
Route::get('/roles/{rol}',[RolController::class, 'show'])->name('roles_show');



/* =========================
   PERMISOS
========================= */
Route::get('/permisos', [PermisoController::class, 'index'])->name('permisos_index');
Route::get('/permisos/create', [PermisoController::class, 'create'])->name('permisos_create');
Route::post('/permisos', [PermisoController::class, 'store'])->name('permisos_store');
Route::get('/permisos/{permiso}/edit', [PermisoController::class, 'edit'])->name('permisos_edit');
Route::put('/permisos/{permiso}', [PermisoController::class, 'update'])->name('permisos_update');
Route::delete('/permisos/{permiso}', [PermisoController::class, 'destroy'])->name('permisos_destroy');
Route::get('/permisos/{permiso}',[PermisoController::class, 'show'])->name('permisos_show');


/* =========================
   AREAS
========================= */
Route::get('/areas', [AreaController::class, 'index'])->name('areas_index');
Route::get('/areas/create', [AreaController::class, 'create'])->name('areas_create');
Route::post('/areas', [AreaController::class, 'store'])->name('areas_store');
Route::get('/areas/{area}/edit', [AreaController::class, 'edit'])->name('areas_edit');
Route::put('/areas/{area}', [AreaController::class, 'update'])->name('areas_update');
Route::delete('/areas/{area}', [AreaController::class, 'destroy'])->name('areas_destroy');
Route::get('/areas/{area}', [AreaController::class, 'show'])->name('areas_show');



/* =========================
   CARGOS
========================= */
Route::get('/cargos', [CargoController::class, 'index'])->name('cargos_index');
Route::get('/cargos/create', [CargoController::class, 'create'])->name('cargos_create');
Route::post('/cargos', [CargoController::class, 'store'])->name('cargos_store');
Route::get('/cargos/{cargo}/edit', [CargoController::class, 'edit'])->name('cargos_edit');
Route::put('/cargos/{cargo}', [CargoController::class, 'update'])->name('cargos_update');
Route::delete('/cargos/{cargo}', [CargoController::class, 'destroy'])->name('cargos_destroy');
Route::get('/cargos/{cargo}',[CargoController::class, 'show'])->name('cargos_show');



/* =========================
   SEGUIMIENTOS - TRAMITE
========================= */
Route::get('/seguimientos', [SeguimientoController::class, 'index'])->name('seguimientos_index')->middleware('permiso:seguimientos_tramite.atender');
Route::get('/seguimientos/mis-solicitudes', [SeguimientoController::class, 'index'])->name('seguimientos_mis_tramites_beneficiario')->middleware('permiso:seguimientos_tramite.enviados');
Route::get('/seguimientos/acciones/motivos', [AccionTramiteController::class, 'motivosPorTipo'])
    ->name('acciones_tramites_motivos')
    ->middleware('permiso:seguimientos_tramite.enviados');
Route::post('/seguimientos/{certificado}/cancelar-tramite', [AccionTramiteController::class, 'cancelarTramite'])
    ->name('seguimientos_cancelar_tramite')
    ->middleware(['permiso:seguimientos_tramite.enviados', 'throttle:10,1']);
Route::get('/seguimientos/registrados-por-mi', [SeguimientoController::class, 'index'])->name('seguimientos_tramites_registrados_funcionario')->middleware('permiso:seguimientos_tramite.registrados');
Route::get('/seguimientos/todos', [SeguimientoController::class, 'index'])->name('seguimientos_todos')->middleware('permiso:seguimientos_tramite.consulta_general');
Route::get('/seguimientos/finalizados', [SeguimientoController::class, 'index'])->name('seguimientos_finalizados')->middleware('permiso:seguimientos_tramite.consulta_general');
Route::get('/seguimientos/create', [SeguimientoController::class, 'create'])->name('seguimientos_create')->middleware('permiso:seguimientos_tramite.iniciar');
Route::post('/seguimientos', [SeguimientoController::class, 'store'])->name('seguimientos_store')->middleware(['permiso:seguimientos_tramite.iniciar', 'throttle:10,1']);
Route::post('/seguimientos/carga-lote', [SeguimientoController::class, 'importarTramitesLote'])->name('seguimientos_lote_store')->middleware(['permiso:seguimientos_tramite.iniciar', 'permiso:seguimientos_tramite.gestionar', 'throttle:3,1']);
Route::get('/seguimientos/{seguimiento}/historial', [SeguimientoController::class, 'historial'])->name('seguimientos_tramite_historial')->middleware('permiso:seguimientos_tramite.historial');
Route::post('/seguimientos/{seguimiento}/asignar-tecnico', [SeguimientoController::class, 'asignarTecnico'])->name('seguimientos_asignar_tecnico')->middleware('permiso:seguimientos_tramite.gestionar');
Route::post('/seguimientos/{seguimiento}/derivar-tecnico', [SeguimientoController::class, 'derivarTecnico'])->name('seguimientos_derivar_tecnico')->middleware('permiso:seguimientos_tramite.gestionar');
Route::post('/seguimientos/{seguimiento}/revision-tecnica', [SeguimientoController::class, 'revisarTecnico'])->name('seguimientos_revision_tecnica')->middleware('permiso:seguimientos_tramite.gestionar');
Route::post('/seguimientos/{seguimiento}/finalizar-tramite', [SeguimientoController::class, 'finalizarTramite'])->name('seguimientos_finalizar_tramite')->middleware('permiso:seguimientos_tramite.gestionar');
Route::post('/seguimientos/{seguimiento}/notificar-correccion', [SeguimientoController::class, 'notificarCorreccionSolicitante'])->name('seguimientos_notificar_correccion')->middleware('permiso:seguimientos_tramite.gestionar');
Route::post('/seguimientos/{seguimiento}/registrar-correccion-recibida', [SeguimientoController::class, 'registrarCorreccionRecibida'])->name('seguimientos_registrar_correccion_recibida')->middleware('permiso:seguimientos_tramite.gestionar');
Route::post('/seguimientos/{seguimiento}/reenviar-correccion', [SeguimientoController::class, 'reenviarCorreccion'])->name('seguimientos_reenviar_correccion')->middleware('permiso:seguimientos_tramite.enviados');
Route::get('/seguimientos/{seguimiento}/edit', [SeguimientoController::class, 'edit'])->name('seguimientos_edit');
Route::put('/seguimientos/{seguimiento}', [SeguimientoController::class, 'update'])->name('seguimientos_update');
Route::delete('/seguimientos/{seguimiento}', [SeguimientoController::class, 'destroy'])->name('seguimientos_destroy');
Route::get('/seguimientos/{seguimiento}', [SeguimientoController::class, 'show'])->name('seguimientos_show')->middleware('permiso:seguimientos_tramite.historial');
Route::get('/notificaciones/tramites', [SeguimientoController::class, 'notificacionesTramites'])->name('notificaciones_tramites');
Route::post('/notificaciones/tramites/{notificacion}/leer', [SeguimientoController::class, 'marcarNotificacionTramite'])->name('notificaciones_tramites_leer');
Route::post('/notificaciones/tramites/leer-todas', [SeguimientoController::class, 'marcarTodasNotificacionesTramite'])->name('notificaciones_tramites_leer_todas');


/* =========================
   PROCEDENCIA
========================= */
Route::get('/procedencias', [ProcedenciaController::class, 'index'])->name('procedencias_index');
Route::get('/procedencias/create', [ProcedenciaController::class, 'create'])->name('procedencias_create');
Route::post('/procedencias', [ProcedenciaController::class, 'store'])->name('procedencias_store');
Route::get('/procedencias/{procedencia}/edit', [ProcedenciaController::class, 'edit'])->name('procedencias_edit');
Route::put('/procedencias/{procedencia}', [ProcedenciaController::class, 'update'])->name('procedencias_update');
Route::delete('/procedencias/{procedencia}', [ProcedenciaController::class, 'destroy'])->name('procedencias_destroy');
Route::get('/procedencias/{procedencia}',[ProcedenciaController::class, 'show'])->name('procedencias_show');



/* =========================
   PAGO
========================= */
Route::get('/pagos', [PagoController::class, 'index'])->name('pagos_index');
Route::get('/pagos/qr', [PagoController::class, 'qrIndex'])->name('pagos_qr_index');
Route::get('/pagos/qr/{pago}', [PagoController::class, 'showQr'])->name('pagos_qr_show');
Route::get('/pagos/create', [PagoController::class, 'create'])->name('pagos_create');
Route::post('/pagos', [PagoController::class, 'store'])->name('pagos_store');
Route::get('/pagos/{pago}/comprobante', [PagoController::class, 'comprobante'])->name('pagos_comprobante');
Route::get('/pagos/{pago}/edit', [PagoController::class, 'edit'])->name('pagos_edit');
Route::put('/pagos/{pago}', [PagoController::class, 'update'])->name('pagos_update');
Route::delete('/pagos/{pago}', [PagoController::class, 'destroy'])->name('pagos_destroy');
Route::get('/pagos/{pago}', [PagoController::class, 'show'])->name('pagos_show');


/* =========================
   OPENBCB - INTEROPERABILIDAD
========================= */
// Abre la pantalla visual de entidad y cuentas de OpenBCB.
Route::view('/interoperabilidad/openbcb/entidad-cuentas', 'interoperabilidad.openbcb.entidad_cuentas')->name('interoperabilidad_openbcb_entidad_cuentas')->middleware('permiso:pagos.ver,pagos.validar');

// Consulta a OpenBCB los datos de la entidad y sus cuentas.
Route::get('/interoperabilidad/openbcb/entidad-cuentas/consultar',[OpenBcbEntidadController::class, 'consultar'])->name('interoperabilidad_openbcb_entidad_cuentas_consultar')->middleware('permiso:pagos.ver,pagos.validar');

// Crea una cuenta nueva en OpenBCB para la entidad configurada.
Route::post('/interoperabilidad/openbcb/cuentas', [OpenBcbCuentaController::class, 'crear'])->name('interoperabilidad_openbcb_cuenta_crear')->middleware('permiso:pagos.ver,pagos.validar');

// Actualiza una sola cuenta de OpenBCB y registra el motivo del cambio.
Route::put('/interoperabilidad/openbcb/cuentas/{cta}', [OpenBcbCuentaController::class, 'actualizar'])->name('interoperabilidad_openbcb_cuenta_actualizar')->middleware('permiso:pagos.ver,pagos.validar');

// Ruta protegida para actualizar la entidad.
Route::put('/interoperabilidad/openbcb/entidad-cuentas/actualizar',[OpenBcbEntidadController::class, 'actualizar'])->name('interoperabilidad_openbcb_entidad_cuentas_actualizar')->middleware('permiso:pagos.ver,pagos.validar');

// Genera un QR de OpenBCB para un pago registrado.
Route::post('/pagos/{pago}/openbcb/generar-qr', [OpenBcbPagoController::class, 'generarQr'])->name('pagos_openbcb_generar_qr');

// Consulta OpenBCB y guarda o actualiza las operaciones encontradas para el QR.
Route::post('/pagos/openbcb/{pagoOpenBcb}/consultar', [OpenBcbPagoController::class, 'consultarEstadoQrYRegistrarPago'])->name('pagos_openbcb_consultar_qr');

// Consulta el estado del QR para mostrarlo sin modificar el pago ni sus ordenes.
Route::get('/pagos/openbcb/{pagoOpenBcb}/consultar-estado', [OpenBcbPagoController::class, 'consultarEstadoQrSinModificarPago'])->name('pagos_openbcb_consultar_qr_solo_lectura');

// Abre el detalle del pago para un trámite que requiere evidencia PAGO.
Route::get('/pagos/openbcb/tramites/{certificado}', [OpenBcbPagoController::class, 'mostrarPago'])->name('pagos_openbcb_mostrar_pago');

// Entrega la imagen del QR después de verificar que pertenece al usuario.
Route::get('/pagos/openbcb/{pagoOpenBcb}/imagen-qr', [OpenBcbPagoController::class, 'mostrarImagenQr'])->name('pagos_openbcb_mostrar_imagen_qr');



/* =========================
   TIPOS DE EVIDENCIA
========================= */
Route::get('/tipos_evidencias', [TipoEvidenciaController::class, 'index'])->name('tipos_evidencias_index');
Route::get('/tipos_evidencias/create', [TipoEvidenciaController::class, 'create'])->name('tipos_evidencias_create');
Route::post('/tipos_evidencias', [TipoEvidenciaController::class, 'store'])->name('tipos_evidencias_store');
Route::get('/tipos_evidencias/{tipoEvidencia}/edit', [TipoEvidenciaController::class, 'edit'])->name('tipos_evidencias_edit');
Route::put('/tipos_evidencias/{tipoEvidencia}', [TipoEvidenciaController::class, 'update'])->name('tipos_evidencias_update');
Route::delete('/tipos_evidencias/{tipoEvidencia}', [TipoEvidenciaController::class, 'destroy'])->name('tipos_evidencias_destroy');




/* =========================
   INGREDIENTES
========================= */
Route::get('/ingredientes', [IngredienteController::class, 'index'])->name('ingredientes_index');
Route::get('/ingredientes/create', [IngredienteController::class, 'create'])->name('ingredientes_create');
Route::post('/ingredientes', [IngredienteController::class, 'store'])->name('ingredientes_store');
Route::get('/ingredientes/{ingrediente}/edit', [IngredienteController::class, 'edit'])->name('ingredientes_edit');
Route::put('/ingredientes/{ingrediente}', [IngredienteController::class, 'update'])->name('ingredientes_update');
Route::delete('/ingredientes/{ingrediente}', [IngredienteController::class, 'destroy'])->name('ingredientes_destroy');




/* =========================
   REGISTROS
========================= */
Route::get('/registros', [RegistroController::class, 'index'])->name('registros_index');
Route::get('/registros/create', [RegistroController::class, 'create'])->name('registros_create');
Route::post('/registros', [RegistroController::class, 'store'])->name('registros_store');
Route::get('/registros/{registro}/edit', [RegistroController::class, 'edit'])->name('registros_edit');
Route::put('/registros/{registro}', [RegistroController::class, 'update'])->name('registros_update');
Route::delete('/registros/{registro}', [RegistroController::class, 'destroy'])->name('registros_destroy');


/* =========================
   SERVICIOS DEL OPENBCB
========================= */
