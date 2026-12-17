<x-admin-layout title="Productos | Certificador" :breadcrumbs="[
    [
        'name' => 'Menú',
        'href' => route('admin_dashboard'),
    ],
    [
        'name' => 'Gestión de Productos',
        'href' => '#',
    ],
    [
        'name' => 'Productos',
        'href' => route('productos_index'),
    ],
]">
    <x-slot name="action">
        <x-wire-button href="{{ route('productos_create') }}" blue>
            Nuevo producto
        </x-wire-button>
    </x-slot>

    {{-- Listado principal: las columnas se configuran en app/Livewire/Datatables/ProductoTable.php. --}}
    <div id="productos-listado">
        @livewire('datatables.producto-table')
    </div>

    <style>
        /* Densidad visual limitada al listado del módulo Productos. */
        #productos-listado table {
            font-size: 0.8125rem;
        }

        #productos-listado thead th {
            padding: 0.5rem 0.75rem !important;
            font-size: 0.6875rem !important;
        }

        #productos-listado tbody td {
            padding: 0.5rem 0.75rem !important;
        }

        #productos-listado .producto-nombre-comercial,
        #productos-listado .producto-importador-natural,
        #productos-listado .producto-importador-empresa {
            font-size: 0.8125rem !important;
            line-height: 1.2 !important;
        }

        #productos-listado .producto-importador-detalle {
            margin-top: 2px !important;
            font-size: 0.6875rem !important;
            line-height: 1.2 !important;
        }

        #productos-listado .producto-chip-estado {
            padding: 0.125rem 0.5rem !important;
            font-size: 0.6875rem !important;
            line-height: 1.2 !important;
        }

        #productos-listado .producto-acciones {
            gap: 0.25rem;
        }

        #productos-listado .producto-acciones a,
        #productos-listado .producto-acciones button {
            min-height: 1.625rem !important;
            padding: 0.25rem 0.45rem !important;
            font-size: 0.6875rem !important;
            line-height: 1.1 !important;
        }

        @media (max-width: 640px) {
            #productos-listado thead th,
            #productos-listado tbody td {
                padding: 0.4375rem 0.625rem !important;
            }
        }
    </style>

    @push('js')
        <script>
            // Se escucha el documento porque Livewire puede volver a dibujar las filas de la tabla.
            document.addEventListener('submit', function (evento) {
                const formulario = evento.target.closest('.delete-form');

                if (!formulario) {
                    return;
                }

                evento.preventDefault();

                Swal.fire({
                    title: '¿Está seguro?',
                    text: 'El producto se marcará como inactivo y dejará de aparecer en el listado.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                }).then((resultado) => {
                    if (resultado.isConfirmed) {
                        formulario.submit();
                    }
                });
            });
        </script>
    @endpush
</x-admin-layout>
