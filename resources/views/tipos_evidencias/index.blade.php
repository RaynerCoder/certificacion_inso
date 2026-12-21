<x-admin-layout title="Tipos de Evidencias | Certificador" :breadcrumbs="[
    [
        'name' => 'Menu',
        'href' => route('admin_dashboard'),
    ],
    [
        'name' => 'Certificados',
        'href' => '',
    ],
    [
        'name' => 'Tipos de Evidencias',
        'href' => route('tipos_evidencias_index'),
    ],
]">
    <style>
        .tipos-evidencias-tabla {
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
            overscroll-behavior-inline: contain;
            -webkit-overflow-scrolling: touch;
        }

        .tipos-evidencias-tabla table {
            width: 100%;
            min-width: 820px;
            table-layout: fixed;
        }

        .tipos-evidencias-tabla th,
        .tipos-evidencias-tabla td {
            padding-top: 10px !important;
            padding-bottom: 10px !important;
            vertical-align: middle;
            white-space: normal !important;
            word-break: normal;
            overflow-wrap: break-word;
        }

        .tipos-evidencias-tabla th:first-child,
        .tipos-evidencias-tabla td:first-child {
            width: 6%;
            min-width: 50px;
            text-align: center;
            white-space: nowrap !important;
        }

        /* Los códigos pueden ser largos; se ajustan en varias líneas dentro de su columna. */
        .tipos-evidencias-tabla th:nth-child(2),
        .tipos-evidencias-tabla td:nth-child(2) {
            width: 23%;
            min-width: 190px;
            overflow-wrap: anywhere;
            white-space: normal !important;
            word-break: normal;
            line-height: 1.35;
        }

        .tipos-evidencias-tabla th:nth-child(3),
        .tipos-evidencias-tabla td:nth-child(3) {
            width: 23%;
            min-width: 180px;
        }

        .tipos-evidencias-tabla th:nth-child(4),
        .tipos-evidencias-tabla td:nth-child(4) {
            width: 14%;
            min-width: 100px;
            text-align: center;
            white-space: nowrap !important;
        }

        .tipos-evidencias-tabla th:nth-child(5),
        .tipos-evidencias-tabla td:nth-child(5) {
            width: 12%;
            min-width: 100px;
            text-align: center;
            white-space: nowrap !important;
        }

        .tipos-evidencias-tabla th:last-child,
        .tipos-evidencias-tabla td:last-child {
            width: 22%;
            min-width: 150px;
            text-align: center;
            white-space: nowrap !important;
        }

        .tipos-evidencias-tabla th:first-child button,
        .tipos-evidencias-tabla th:nth-child(4) button,
        .tipos-evidencias-tabla th:nth-child(5) button,
        .tipos-evidencias-tabla th:last-child > div {
            width: 100%;
            justify-content: center;
            text-align: center;
        }

        .tipos-evidencias-tabla td:nth-child(5) .tabla-chip {
            margin-right: auto;
            margin-left: auto;
        }

        .tipos-evidencias-acciones {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            white-space: nowrap;
        }

        .tipos-evidencias-acciones form {
            display: inline-flex;
            margin: 0;
        }

        /* En móvil cada fila se vuelve una tarjeta para evitar una tabla diminuta y desplazable. */
        @media (max-width: 760px) {
            .tipos-evidencias-tabla {
                overflow-x: visible;
            }

            .tipos-evidencias-tabla table {
                width: 100%;
                min-width: 0;
                table-layout: auto;
                border-collapse: separate;
                border-spacing: 0 10px;
            }

            .tipos-evidencias-tabla thead {
                position: absolute;
                width: 1px;
                height: 1px;
                margin: -1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
                clip-path: inset(50%);
            }

            .tipos-evidencias-tabla tbody,
            .tipos-evidencias-tabla tbody tr {
                display: block;
                width: 100%;
            }

            .tipos-evidencias-tabla tbody tr {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                overflow: hidden;
                border: 1px solid #dbe4ee;
                border-radius: 10px;
                background: #fff;
                box-shadow: 0 1px 3px rgb(15 23 42 / 6%);
            }

            .tipos-evidencias-tabla tbody tr:nth-child(even) {
                background: #fff;
            }

            .tipos-evidencias-tabla td {
                display: grid;
                grid-template-columns: minmax(76px, 0.7fr) minmax(0, 1.3fr);
                align-items: start;
                gap: 8px;
                width: auto !important;
                min-width: 0 !important;
                padding: 10px !important;
                border-bottom: 1px solid #edf1f5;
                text-align: left !important;
                white-space: normal !important;
                overflow-wrap: anywhere;
            }

            .tipos-evidencias-tabla td::before {
                color: #64748b;
                font-size: 10px;
                font-weight: 700;
                letter-spacing: 0.03em;
                text-transform: uppercase;
            }

            .tipos-evidencias-tabla td:nth-child(1)::before { content: 'ID'; }
            .tipos-evidencias-tabla td:nth-child(2)::before { content: 'Código'; }
            .tipos-evidencias-tabla td:nth-child(3)::before { content: 'Nombre'; }
            .tipos-evidencias-tabla td:nth-child(4)::before { content: 'Peso máximo'; }
            .tipos-evidencias-tabla td:nth-child(5)::before { content: 'Estado'; }
            .tipos-evidencias-tabla td:nth-child(6)::before { content: 'Acciones'; }

            .tipos-evidencias-tabla td:last-child {
                grid-column: 1 / -1;
            }

            .tipos-evidencias-tabla td:last-child {
                align-items: center;
                border-bottom: 0;
            }

            .tipos-evidencias-tabla td:nth-child(5) .tabla-chip {
                margin: 0;
                justify-self: start;
            }

            .tipos-evidencias-tabla .tipos-evidencias-acciones {
                justify-content: flex-start;
                flex-wrap: wrap;
                gap: 6px;
            }
        }

        @media (max-width: 480px) {
            .tipos-evidencias-tabla tbody tr {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>

    <x-slot name="action">
        <x-wire-button type="button" blue data-crear-tipo-evidencia onclick="abrirModalCrearTipoEvidencia()">
            Nuevo
        </x-wire-button>
    </x-slot>

    {{-- Tabla principal del CRUD. La logica esta en app/Livewire/Datatables/TipoEvidenciaTable.php --}}
    <div class="tipos-evidencias-tabla">
        @livewire('datatables.tipo-evidencia-table')
    </div>

    {{-- MODAL PARA CREAR UN NUEVO TIPO DE EVIDENCIA --}}
    <div id="modalCrearTipoEvidencia" class="hidden fixed inset-0 z-[9999] bg-black/45 items-center justify-center p-4">
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-2">
                <h2 class="text-lg font-bold text-slate-800">Nuevo tipo de evidencia</h2>
                <button type="button" onclick="cerrarModalCrearTipoEvidencia()"
                    class="rounded-lg px-3 py-1 text-xl font-bold text-slate-500 hover:bg-slate-100">
                    x
                </button>
            </div>

            <form action="{{ route('tipos_evidencias_store') }}" method="POST" class="space-y-2 px-5 pb-4 pt-2">
                @csrf

                <input type="hidden" name="form_modal" value="crear">

                <x-wire-input label="Codigo" id="crear_codigo" name="form_codigo" type="text"
                    placeholder="Ejemplo: PDF" :value="old('form_codigo')" />

                <x-wire-input label="Nombre" id="crear_nombre" name="form_nombre" type="text"
                    placeholder="Ejemplo: Documento PDF" :value="old('form_nombre')" />

                <x-wire-textarea label="Descripcion" id="crear_descripcion" name="form_descripcion"
                    placeholder="Ejemplo: Archivo PDF presentado por el solicitante." rows="3" :value="old('form_descripcion')" />

                <x-wire-input label="Peso maximo (MB)" id="crear_tamanio_maximo_mb" name="form_tamanio_maximo_mb"
                    type="number" min="0" max="100" placeholder="Ejemplo: 10" :value="old('form_tamanio_maximo_mb', 0)"
                    hint="Use 0 cuando no se suba archivo para este tipo de evidencia." />

                <x-wire-native-select label="Estado" id="crear_estado" name="form_estado">
                    <option value="ACTIVO" @selected(old('form_modal') !== 'crear' || old('form_estado') === 'ACTIVO')>Activo</option>
                    <option value="INACTIVO" @selected(old('form_modal') === 'crear' && old('form_estado') === 'INACTIVO')>Inactivo</option>
                </x-wire-native-select>

                <div class="flex justify-end gap-3 border-t border-slate-100 pt-2">
                    <x-wire-button type="button" onclick="cerrarModalCrearTipoEvidencia()" secondary>
                        Cancelar
                    </x-wire-button>
                    <x-wire-button type="submit" blue>
                        Guardar
                    </x-wire-button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL PARA EDITAR TIPO DE EVIDENCIA --}}
    <div id="modalEditarTipoEvidencia"
        class="hidden fixed inset-0 z-[9999] bg-black/45 items-center justify-center p-4">
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-2">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">Editar tipo de evidencia</h2>
                </div>
                <button type="button" onclick="cerrarModalEditarTipoEvidencia()"
                    class="rounded-lg px-3 py-1 text-xl font-bold text-slate-500 hover:bg-slate-100">
                    x
                </button>
            </div>

            <form id="formEditarTipoEvidencia" action="#" method="POST" class="space-y-2 px-5 pb-4 pt-2">
                @csrf
                @method('PUT')
                {{-- Permite reabrir este modal si Laravel devuelve errores de validacion. --}}
                <input type="hidden" name="form_modal" value="editar">
                <input type="hidden" id="editar_id_tipo_evidencia" name="form_id_tipo_evidencia" value="{{ old('form_id_tipo_evidencia') }}">

                <x-wire-input label="Codigo" id="editar_codigo" name="form_codigo" type="text"
                    placeholder="Ejemplo: PDF" :value="old('form_codigo')" />

                <x-wire-input label="Nombre" id="editar_nombre" name="form_nombre" type="text"
                    placeholder="Ejemplo: Documento PDF" :value="old('form_nombre')" />

                <x-wire-textarea label="Descripcion" id="editar_descripcion" name="form_descripcion"
                    placeholder="Ejemplo: Archivo PDF presentado por el solicitante." rows="3" :value="old('form_descripcion')" />

                <x-wire-input label="Peso maximo (MB)" id="editar_tamanio_maximo_mb" name="form_tamanio_maximo_mb"
                    type="number" min="0" max="100" placeholder="Ejemplo: 10" :value="old('form_tamanio_maximo_mb', 0)"
                    hint="Use 0 cuando no se suba archivo para este tipo de evidencia." />

                <x-wire-native-select label="Estado" id="editar_estado" name="form_estado">
                    <option value="ACTIVO" @selected(old('form_modal') !== 'editar' || old('form_estado') === 'ACTIVO')>Activo</option>
                    <option value="INACTIVO" @selected(old('form_modal') === 'editar' && old('form_estado') === 'INACTIVO')>Inactivo</option>
                </x-wire-native-select>

                <div class="flex justify-end gap-3 border-t border-slate-100 pt-2">
                    <x-wire-button type="button" onclick="cerrarModalEditarTipoEvidencia()" secondary>
                        Cancelar
                    </x-wire-button>
                    <x-wire-button type="submit" blue>
                        Actualizar
                    </x-wire-button>
                </div>
            </form>
        </div>
    </div>

    @push('js')
        <script>
            // Ruta para editar el tipo de evidencia.
            const rutaActualizarTipoEvidencia = @json(route('tipos_evidencias_update', ['tipoEvidencia' => '__ID__']));

            // Muestra el modal de creacion desde el boton Nuevo.
            function abrirModalCrearTipoEvidencia() {
                const modal = document.getElementById('modalCrearTipoEvidencia');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            // Oculta el modal de creacion.
            function cerrarModalCrearTipoEvidencia() {
                const modal = document.getElementById('modalCrearTipoEvidencia');
                limpiarErroresModalTipoEvidencia(modal);
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            // Carga datos de la fila y prepara la ruta PUT para editar el registro correcto.
            function abrirModalEditarTipoEvidencia(id, codigo, nombre, descripcion, tamanioMaximoMb, estado) {
                document.getElementById('editar_id_tipo_evidencia').value = id;
                document.getElementById('editar_codigo').value = codigo || '';
                document.getElementById('editar_nombre').value = nombre || '';
                document.getElementById('editar_descripcion').value = descripcion || '';
                document.getElementById('editar_tamanio_maximo_mb').value = tamanioMaximoMb || '0';
                document.getElementById('editar_estado').value = estado || 'ACTIVO';
                document.getElementById('formEditarTipoEvidencia').action = rutaActualizarTipoEvidencia.replace('__ID__', id);

                const modal = document.getElementById('modalEditarTipoEvidencia');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            // Oculta el modal de edicion.
            function cerrarModalEditarTipoEvidencia() {
                const modal = document.getElementById('modalEditarTipoEvidencia');
                limpiarErroresModalTipoEvidencia(modal);
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            // Limpia mensajes required de WireUI al cerrar el modal para que no reaparezcan al volver a abrir.
            function limpiarErroresModalTipoEvidencia(modal) {
                if (!modal) {
                    return;
                }
                modal.querySelectorAll('[group-invalidated]').forEach((elemento) => {
                    elemento.removeAttribute('group-invalidated');
                });

                modal.querySelectorAll('label.text-negative-600, label.text-red-600').forEach((elemento) => {
                    elemento.remove();
                });
            }

            // SE ENCARGA DE MOSTRAR EL MODAL PARA CREAR O EDITAR.
            document.addEventListener('click', function(e) {
                const botonCrear = e.target.closest('[data-crear-tipo-evidencia]');
                const botonEditar = e.target.closest('[data-editar-tipo-evidencia]');

                if (botonCrear) {
                    abrirModalCrearTipoEvidencia();
                    return;
                }

                if (!botonEditar) {
                    return;
                }

                abrirModalEditarTipoEvidencia(
                    botonEditar.dataset.id,
                    botonEditar.dataset.codigo,
                    botonEditar.dataset.nombre,
                    botonEditar.dataset.descripcion,
                    botonEditar.dataset.tamanioMaximoMb,
                    botonEditar.dataset.estado
                );
            });

            // Confirma la eliminación lógica incluso cuando Livewire vuelve a renderizar la tabla.
            document.addEventListener('submit', function(e) {
                const formulario = e.target.closest('.delete-form');

                if (!formulario) {
                    return;
                }

                e.preventDefault();

                Swal.fire({
                    title: 'Eliminar tipo de evidencia',
                    text: 'El tipo de evidencia se marcará como Inactivo y dejará de aparecer en el listado si no está relacionado con otros datos.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        formulario.submit();
                    }
                });
            });

            // Reabre el modal correcto cuando Laravel devuelve errores de validacion.
            @if ($errors->any() && old('form_modal') === 'crear')
                abrirModalCrearTipoEvidencia();
            @endif

            @if ($errors->any() && old('form_modal') === 'editar')
                abrirModalEditarTipoEvidencia(
                    @json(old('form_id_tipo_evidencia')),
                    @json(old('form_codigo')),
                    @json(old('form_nombre')),
                    @json(old('form_descripcion')),
                    @json(old('form_tamanio_maximo_mb', 0)),
                    @json(old('form_estado', 'ACTIVO'))
                );
            @endif
        </script>
    @endpush

</x-admin-layout>
