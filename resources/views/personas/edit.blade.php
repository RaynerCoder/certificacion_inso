<x-admin-layout title="Persona y Empresas | Certificador" :breadcrumbs="[
    [
        'name' => 'Menu',
        'href' => route('admin_dashboard'),
    ],
    [
        'name' => 'Personas y Empresas',
        'href' => '#',
    ],
    [
        'name' => 'Editar Persona',
        'href' => route('personas_edit', $persona),
    ],
]">

    @php
        $tipoRegistroActual = $persona->empresa ? 'EMPRESA' : 'NATURAL';

        // Mensajes cortos para mostrar errores de edicion sin nombres tecnicos.
        if (! function_exists('mensajePersonaWizard')) {
            function mensajePersonaWizard(string $campo): string
            {
                $campoBase = preg_replace('/\.\d+\..*/', '', $campo);

                $mensajes = [
                    'form_tipo_registro' => 'Seleccione el tipo de registro.',
                    'form_id_pais' => 'Seleccione pais.',
                    'form_id_territorio' => 'Seleccione departamento.',
                    'form_correo' => 'Ingrese un correo electronico valido.',
                    'form_ci' => 'Ingrese el CI.',
                    'form_nombres' => 'Ingrese los nombres.',
                    'form_apellido_paterno' => 'Ingrese el apellido paterno.',
                    'form_genero' => 'Seleccione el genero.',
                'form_expedido' => 'Seleccione el lugar de expedición.',
                'form_id_ocupacion' => 'Seleccione la ocupación.',
                    'form_id_tipo_empresa' => 'Seleccione el tipo de empresa.',
                    'form_razon_social' => 'Ingrese el nombre legal o razón social de la empresa.',
                    'form_matricula' => 'Ingrese la matrícula de comercio.',
                    'form_usuario_name' => 'Ingrese el nombre de usuario.',
                    'form_usuario_email' => 'Ingrese un correo de acceso valido.',
                    'form_usuario_password' => 'Ingrese una contrasena de al menos 8 caracteres.',
                    'form_id_role' => 'Seleccione el rol de acceso.',
                    'telefonos' => 'Agregue al menos un telefono valido.',
                    'rubros' => 'Revise los rubros agregados.',
                    'responsables' => 'Revise los responsables agregados.',
                ];

                if (str_starts_with($campo, 'responsables.') && str_contains($campo, '.id_rol')) {
                    return 'Seleccione el rol del responsable.';
                }

                if (str_starts_with($campo, 'responsables.') && str_contains($campo, '.archivo_respaldo')) {
                    return 'Adjunte el PDF de respaldo del representante legal.';
                }

                if (str_starts_with($campo, 'responsables.') && str_contains($campo, '.correo')) {
                    return 'Ingrese el correo del responsable.';
                }

                if (str_starts_with($campo, 'responsables.') && str_contains($campo, '.id_territorio')) {
                    return 'Seleccione el territorio del responsable.';
                }

                if (str_starts_with($campo, 'responsables.') && str_contains($campo, '.nombres')) {
                    return 'Ingrese los nombres del responsable.';
                }

                if (str_starts_with($campo, 'responsables.') && str_contains($campo, '.apellido_paterno')) {
                    return 'Ingrese el apellido paterno del responsable.';
                }

                if (str_starts_with($campo, 'responsables.') && str_contains($campo, '.genero')) {
                    return 'Seleccione el género del responsable.';
                }

                return $mensajes[$campo] ?? $mensajes[$campoBase] ?? 'Revise este dato: ' . str_replace(['form_', '_'], ['', ' '], $campoBase) . '.';
            }
        }
    @endphp

    @include('personas.create.estilos')

    {{-- Formulario principal: conserva la ruta actual y envia todo al controlador existente. --}}
    <form id="formPersonaWizard" action="{{ route('personas_update', $persona) }}" method="POST" enctype="multipart/form-data" novalidate
        class="persona-wizard" autocomplete="off" data-modo-formulario="edit" data-persona-id="{{ $persona->id }}"
        data-cuenta-existente="{{ $usuarioCuentaAcceso ? '1' : '0' }}"
        data-tiene-errores="{{ ($errors->any() || session('error')) ? '1' : '0' }}">
        @csrf
        @method('PUT')

        {{-- Encabezado compacto de edicion.
             Se mantiene bajo para que el usuario vea rapido las burbujas y el formulario. --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="relative px-5 py-4">
                {{-- Linea superior verde: conserva identidad visual sin agrandar el encabezado. --}}
                <div class="absolute inset-x-0 top-0 h-1 bg-emerald-600"></div>
                <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">

                    {{-- Informacion principal del modo edicion. --}}
                    <div>

                        <h1 class="text-lg font-extrabold tracking-tight text-slate-800">
                            Editar Persona
                        </h1>

                        <p class="mt-0.5 text-xs leading-snug text-slate-500">
                            Actualice los datos por pasos y guarde los cambios al final.
                        </p>

                    </div>

                    {{-- Acciones superiores de edicion: permiten salir sin enviar cambios. --}}
                    <div class="persona-edit-top-actions">
                        <a href="{{ route('personas_show', $persona) }}" class="persona-btn persona-btn-light">
                            Salir sin guardar
                        </a>

                        <div id="estadoBorrador"
                            class="inline-flex items-center gap-2 rounded-full
                           border border-slate-200 bg-slate-50
                           px-3 py-1.5 text-xs font-bold text-slate-700 shadow-sm">

                            <span class="relative flex h-2 w-2">

                                <span
                                    class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75">
                                </span>

                                <span class="relative inline-flex h-2 w-2 rounded-full bg-amber-500">
                                </span>

                            </span>

                            Modo edicion

                        </div>

                    </div>

                </div>

            </div>

        </div>

        {{-- Burbujas horizontales: siempre se mantienen en fila, con scroll en pantallas pequenas. --}}
        <div class="persona-stepper-card">
            <div id="pasosPersonaWizard" class="persona-stepper">
                <button type="button" data-wizard-ir="0" class="paso-burbuja">
                    <span class="paso-circulo">1</span>
                    <span>Tipo</span>
                </button>

                <button type="button" data-wizard-ir="1" class="paso-burbuja">
                    <span class="paso-circulo">2</span>
                    <span>Datos generales</span>
                </button>

                <button type="button" data-wizard-ir="2" class="paso-burbuja">
                    <span class="paso-circulo">3</span>
                    <span>Datos específicos</span>
                </button>

                <button type="button" data-wizard-ir="3" class="paso-burbuja">
                    <span class="paso-circulo">4</span>
                    <span>Complementos</span>
                </button>

                <button type="button" data-wizard-ir="4" class="paso-burbuja">
                    <span class="paso-circulo">5</span>
                    <span id="etiquetaPasoAccesoPersona">Cuenta</span>
                </button>

                <button type="button" data-wizard-ir="5" class="paso-burbuja">
                    <span class="paso-circulo">6</span>
                    <span>Revisión</span>
                </button>
            </div>
        </div>

        <div class="persona-wizard-layout">
            {{-- Columna izquierda: formulario paso a paso. --}}
            <section class="persona-form-card">
                <div class="persona-form-head">
                    <div class="persona-form-head-left">
                        <div class="persona-form-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6M7 4h10a2 2 0 012 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V6a2 2 0 012-2z" />
                            </svg>
                        </div>

                        <div>
                            <h2 id="tituloPasoWizard" class="persona-form-title">
                                Tipo de Registro
                            </h2>
                            <p id="subtituloPasoWizard" class="persona-form-subtitle">
                                Elija si registrara una persona natural o una empresa.
                            </p>
                        </div>
                    </div>

                    <span id="etiquetaTipoWizard" class="persona-type-pill">
                        Sin tipo seleccionado
                    </span>
                </div>

                {{-- Selector de tipo visual; el select real queda oculto, pero se sigue enviando igual. --}}
                <div class="persona-type-tabs">
                    <div class="persona-type-tabs-inner">
                        <button type="button" data-tipo-rapido="NATURAL" class="tipo-rapido">
                            Persona Natural
                            <span>CI, telefonos y rubros</span>
                        </button>

                        <button type="button" data-tipo-rapido="EMPRESA" class="tipo-rapido">
                            Empresa
                            <span>Tipo, matrícula de comercio y responsables</span>
                        </button>
                    </div>
                </div>

                <div class="persona-form-body">
                    <div class="wizard-persona-step" data-wizard-step="0">
                        {{-- Select real para mantener el nombre form_tipo_registro del controlador. --}}
                        <div class="sr-only">
                            <x-wire-native-select label="Tipo de registro" id="tipo_registro" name="form_tipo_registro">
                                <option value="">Seleccione el tipo de registro</option>
                                <option value="NATURAL" @selected(old('form_tipo_registro', $tipoRegistroActual) === 'NATURAL')>Persona natural</option>
                                <option value="EMPRESA" @selected(old('form_tipo_registro', $tipoRegistroActual) === 'EMPRESA')>Empresa</option>
                            </x-wire-native-select>
                        </div>

                        {{-- <div class="persona-empty-step">
                            <strong>Seleccione una opcion para empezar.</strong>
                            <span>Despues podra avanzar y retroceder con las burbujas superiores.</span>
                        </div> --}}
                    </div>

                    <div class="wizard-persona-step persona-wizard-flat hidden" data-wizard-step="1">
                        @include('personas.create.informacion-general')
                    </div>

                    <div class="wizard-persona-step persona-wizard-flat hidden" data-wizard-step="2">
                        @include('personas.create.persona-natural')
                        @include('personas.create.empresa')
                    </div>

                    <div class="wizard-persona-step persona-wizard-flat hidden space-y-5" data-wizard-step="3">
                        {{-- Bloque separado: telefonos comunes para persona natural y empresa. --}}
                        <div class="wizard-section-block">
                            <div class="wizard-section-heading">
                                <span class="wizard-section-number">1</span>
                                <div>
                                    <h3>Telefonos de contacto</h3>
                                    <p>Agregue uno o varios numeros para comunicarse.</p>
                                </div>
                            </div>

                            @include('personas.create.telefonos')
                        </div>

                        {{-- Bloque separado: se usa para persona natural y empresa. --}}
                        <div id="bloque_rubros_wizard" class="wizard-section-block is-soft">
                            <div class="wizard-section-heading">
                                <span class="wizard-section-number">2</span>
                                <div>
                                    <h3>Rubros o actividad económica</h3>
                                    <p>Seleccione los rubros relacionados con el registro.</p>
                                </div>
                            </div>

                            @include('personas.create.rubros')
                        </div>

                    </div>

                    <div class="wizard-persona-step persona-wizard-flat hidden space-y-5" data-wizard-step="4">
                        <div id="bloque_responsables_wizard" class="wizard-section-block is-soft hidden">
                            <div class="wizard-section-heading">
                                <span class="wizard-section-number">1</span>
                                <div class="min-w-0 flex-1">
                                    <h3>Responsable o representante legal</h3>
                                    <p>Registre a la persona que utilizara la cuenta de acceso de la empresa.</p>
                                </div>

                                <div id="accion_responsables_wizard" class="responsables-wizard-action">
                                    <button id="btnGestionarResponsableEmpresa" type="button" onclick="abrirModalResponsable()">
                                        Agregar responsable
                                    </button>
                                </div>
                            </div>

                            @include('personas.create.responsables')
                        </div>

                        @include('personas.create.cuenta-usuario', ['modoCuenta' => 'editar'])
                    </div>

                    <div class="wizard-persona-step hidden" data-wizard-step="5">
                        <div class="persona-review-intro">
                            <h3>Resumen antes de guardar</h3>
                            <p>Verifique los datos principales antes de enviar el registro definitivo.</p>
                        </div>

                        <div id="resumenPersonaWizard" class="persona-review-grid"></div>
                    </div>
                </div>

                {{-- Acciones inferiores del wizard. --}}
                <div class="persona-actions">
                    <p id="ayudaPersonaWizard" class="persona-help">
                        Seleccione el tipo de registro para comenzar.
                    </p>

                    {{-- Estado de envio: evita que el usuario piense que la actualizacion se quedo detenida. --}}
                    <div id="estadoEnvioPersona" class="persona-submit-status" aria-live="polite">
                        <span class="persona-submit-spinner"></span>
                        <span>Actualizando datos...</span>
                        <span class="persona-submit-progress"></span>
                    </div>

                    <div class="persona-buttons">
                        <a href="{{ route('personas_show', $persona) }}" class="persona-btn persona-btn-light">
                            Salir sin guardar
                        </a>

                        <button type="button" id="btnPasoAnterior" class="persona-btn persona-btn-light">
                            Anterior
                        </button>

                        <button type="button" id="btnGuardarBorrador" class="persona-btn persona-btn-light hidden">
                            Edicion
                        </button>

                        <button type="button" id="btnPasoSiguiente" class="persona-btn persona-btn-primary">
                            Siguiente
                        </button>

                        {{-- Boton final: actualiza en base de datos solo al llegar al ultimo paso. --}}
                        <button id="btnGuardarRegistro" type="submit" class="persona-btn persona-btn-primary hidden">
                            Actualizar registro
                        </button>
                    </div>
                </div>
            </section>

            {{-- Columna derecha: progreso del registro. --}}
            <aside class="persona-progress-card">
                <h2 class="persona-progress-title">
                    Progreso
                </h2>
                <p class="persona-progress-subtitle">
                    Avance de las secciones principales.
                </p>

                <div class="persona-progress-list">
                    <div id="progresoTipo" class="progreso-item">
                        <span class="progreso-punto">1</span>
                        <div class="progreso-item-box">
                            <div class="progreso-item-top">
                                <p class="progreso-label">Tipo seleccionado</p>
                                <span class="progreso-estado">Pendiente</span>
                            </div>
                        </div>
                    </div>

                    <div id="progresoGenerales" class="progreso-item">
                        <span class="progreso-punto">2</span>
                        <div class="progreso-item-box">
                            <div class="progreso-item-top">
                                <p class="progreso-label">Datos generales</p>
                                <span class="progreso-estado">Pendiente</span>
                            </div>
                        </div>
                    </div>

                    <div id="progresoEspecificos" class="progreso-item">
                        <span class="progreso-punto">3</span>
                        <div class="progreso-item-box">
                            <div class="progreso-item-top">
                                <p class="progreso-label">Datos especificos</p>
                                <span class="progreso-estado">Pendiente</span>
                            </div>
                        </div>
                    </div>

                    <div id="progresoTelefonos" class="progreso-item">
                        <span class="progreso-punto">4</span>
                        <div class="progreso-item-box">
                            <div class="progreso-item-top">
                                <p class="progreso-label">Telefonos pendientes</p>
                                <span class="progreso-estado">Pendiente</span>
                            </div>
                        </div>
                    </div>

                    <div id="progresoComplementos" class="progreso-item">
                        <span class="progreso-punto">5</span>
                        <div class="progreso-item-box">
                            <div class="progreso-item-top">
                                <p class="progreso-label">Rubros / Responsables</p>
                                <span class="progreso-estado">Pendiente</span>
                            </div>
                        </div>
                    </div>

                    <div id="progresoCuentaUsuario" class="progreso-item">
                        <span class="progreso-punto">6</span>
                        <div class="progreso-item-box">
                            <div class="progreso-item-top">
                                <p class="progreso-label">Cuenta de usuario</p>
                                <span class="progreso-estado">Pendiente</span>
                            </div>
                        </div>
                    </div>
                </div>

                @if (session('error') || $errors->any())
                    {{-- Historial de errores de edicion: se muestra debajo del progreso para no romper el wizard. --}}
                    <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-4 text-sm text-red-700">
                        <p class="font-bold">No se pudo actualizar</p>
                        <p class="mt-1 text-xs text-red-600">
                            Estos son los datos que falta corregir:
                        </p>

                        <ul class="mt-3 space-y-2">
                            @if (session('error'))
                                <li class="flex gap-2">
                                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-red-500"></span>
                                    <span>{{ session('error') }}</span>
                                </li>
                            @endif

                            @foreach ($errors->getBag('default')->keys() as $campoError)
                                <li class="flex gap-2">
                                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-red-500"></span>
                                    <span>
                                        <strong>{{ mensajePersonaWizard($campoError) }}</strong>
                                        <span class="block text-xs font-medium text-red-600">
                                            {{ $errors->first($campoError) }}
                                        </span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </form>

    @include('personas.create.scripts')

    {{-- Precarga las listas dinamicas.
         Si hubo error de validacion, usa old() para no perder lo que el usuario agrego antes de enviar. --}}
    <script>
        const tieneErroresEdicion = @json($errors->any());
        const telefonosRegistrados = @json(old('telefonos', $telefonosRegistrados));
        const responsablesRegistrados = @json(old('responsables', $responsablesRegistrados));

        // Si vuelve por errores, el script general ya recupera old(); aqui solo precargamos datos guardados.
        if (!tieneErroresEdicion) {
            telefonosRegistrados.forEach((telefono) => {
                document.getElementById('numeroTelefono').value = telefono.numero || '';
                document.getElementById('estadoTelefono').value = normalizarEstadoTelefono(telefono.estado);
                agregarTelefonoPersona(telefono.id || '');
            });


            responsablesRegistrados.forEach((responsable) => {
                rehidratarResponsablePersonaWizard({
                    ...responsable,
                    tipo: responsable.tipo || 'EXISTENTE'
                });
            });
        }

        tipoRegistroAnterior = tipoPersonaWizard();
        cambiarTipoRegistro(false);
        if (!tieneErroresEdicion) {
            mostrarPasoPersonaWizard(0);
        }
    </script>

    @include('personas.mayusculas')
</x-admin-layout>
