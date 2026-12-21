<div class="despacho-modal-overlay" data-despacho-modal hidden>
    <section class="despacho-modal-dialog" data-despacho-panel role="dialog" aria-modal="true"
        aria-labelledby="despacho-modal-titulo" tabindex="-1">
        <header class="despacho-modal-header">
            <div>
                <p class="despacho-modal-eyebrow">Requisito del trámite</p>
                <h2 id="despacho-modal-titulo">Formulario de despacho aduanero</h2>
            </div>
            <button type="button" class="despacho-modal-cerrar" data-despacho-cerrar aria-label="Cerrar formulario">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <div class="despacho-modal-content">
            <section class="despacho-seccion">
                <div class="despacho-seccion-titulo">
                    <span>1</span>
                    <div><h3>Datos del producto</h3><p>Seleccione un producto registrado del beneficiario.</p></div>
                </div>
                <div class="despacho-campo">
                    <span>Nombre comercial del producto</span>
                    <div class="despacho-select-buscable" data-despacho-selector="id_producto">
                        <select class="despacho-select-nativo" data-despacho-campo="id_producto" tabindex="-1" aria-hidden="true" required>
                            <option value="">Seleccione producto</option>
                        </select>
                        <button type="button" class="despacho-select-control" data-despacho-toggle
                            data-placeholder="Seleccione producto" aria-expanded="false">
                            <span class="despacho-select-valor">
                                <strong data-despacho-label>Seleccione producto</strong>
                                <small data-despacho-detalle-seleccion hidden></small>
                            </span>
                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                        </button>
                        <div class="despacho-select-menu" data-despacho-menu hidden>
                            <div class="despacho-select-buscador">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" data-despacho-search placeholder="Buscar producto" autocomplete="off">
                                <button type="button" class="despacho-select-cerrar" data-despacho-cerrar-menu
                                    title="Cerrar selector" aria-label="Cerrar selector de productos">
                                    <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="despacho-select-opciones" data-despacho-opciones>
                                <div class="despacho-select-vacio" data-despacho-vacio hidden>No hay productos disponibles.</div>
                            </div>
                        </div>
                    </div>
                </div>
                <input type="hidden" data-despacho-campo="id_registro">
                <p class="despacho-ayuda-vacia" data-despacho-sin-productos hidden>
                    Este beneficiario no tiene productos activos registrados para seleccionar.
                </p>
                <div class="despacho-grid despacho-grid-tres despacho-datos-catalogo" data-despacho-detalle-producto hidden>
                    <label class="despacho-campo">País de origen
                        <input type="text" data-despacho-dato="pais" readonly>
                    </label>
                    <label class="despacho-campo">Nombre del fabricante
                        <input type="text" data-despacho-dato="fabricante" readonly>
                    </label>
                    <label class="despacho-campo">Tipo de producto
                        <input type="text" data-despacho-dato="tipo" readonly>
                    </label>
                    <label class="despacho-campo">Fecha de vigencia del registro
                        <input type="text" data-despacho-dato="vigencia" readonly>
                    </label>
                    <label class="despacho-campo">Código de registro
                        <input type="text" data-despacho-dato="codigo_registro" readonly>
                    </label>
                    <div class="despacho-campo despacho-campo-completo">
                        <span>Ingredientes del producto</span>
                        <div class="despacho-tabla-ingredientes-contenedor">
                            <table class="despacho-tabla-ingredientes">
                                <thead><tr><th>Ingrediente</th><th>Porcentaje</th></tr></thead>
                                <tbody data-despacho-ingredientes></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <section class="despacho-seccion">
                <div class="despacho-seccion-titulo">
                    <span>2</span>
                    <div><h3>Datos de la presentación</h3><p>Seleccione la presentación registrada del producto.</p></div>
                </div>
                <div class="despacho-campo">
                    <span>Presentación del producto</span>
                    <div class="despacho-select-buscable" data-despacho-selector="id_presentacion">
                        <select class="despacho-select-nativo" data-despacho-campo="id_presentacion" tabindex="-1" aria-hidden="true" required disabled>
                            <option value="">Seleccione presentación</option>
                        </select>
                        <button type="button" class="despacho-select-control" data-despacho-toggle
                            data-placeholder="Seleccione presentación" aria-expanded="false" disabled>
                            <span class="despacho-select-valor">
                                <strong data-despacho-label>Seleccione presentación</strong>
                                <small data-despacho-detalle-seleccion hidden></small>
                            </span>
                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                        </button>
                        <div class="despacho-select-menu" data-despacho-menu hidden>
                            <div class="despacho-select-buscador">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" data-despacho-search placeholder="Buscar presentación" autocomplete="off">
                                <button type="button" class="despacho-select-cerrar" data-despacho-cerrar-menu
                                    title="Cerrar selector" aria-label="Cerrar selector de presentaciones">
                                    <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="despacho-select-opciones" data-despacho-opciones>
                                <div class="despacho-select-vacio" data-despacho-vacio hidden>El producto no tiene presentaciones registradas.</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="despacho-grid despacho-grid-tres despacho-datos-catalogo" data-despacho-detalle-presentacion hidden>
                    <label class="despacho-campo">Tipo de presentación
                        <input type="text" data-despacho-dato="tipo_presentacion" readonly>
                    </label>
                    <label class="despacho-campo">Cantidad
                        <input type="text" data-despacho-dato="cantidad_presentacion" readonly>
                    </label>
                    <label class="despacho-campo">Unidad
                        <input type="text" data-despacho-dato="unidad_presentacion" readonly>
                    </label>
                    <label class="despacho-campo despacho-campo-completo">Descripción
                        <textarea data-despacho-dato="descripcion_presentacion" rows="2" readonly></textarea>
                    </label>
                </div>
            </section>

            <section class="despacho-seccion">
                <div class="despacho-seccion-titulo">
                    <span>3</span>
                    <div><h3>Datos de importación</h3><p>Ingrese la información de la factura y del lote.</p></div>
                </div>
                <div class="despacho-grid despacho-grid-tres">
                    <label class="despacho-campo">Número de factura comercial
                        <input type="text" data-despacho-campo="numero_factura" maxlength="150" autocomplete="off" required>
                    </label>
                    <label class="despacho-campo">Fecha de factura comercial
                        <input type="date" data-despacho-campo="fecha_factura" required>
                    </label>
                    <label class="despacho-campo">Número de lote
                        <input type="text" data-despacho-campo="numero_lote" maxlength="150" autocomplete="off" required>
                    </label>
                    <label class="despacho-campo">Cantidad total
                        <input type="number" data-despacho-campo="cantidad_total" min="0.01" step="0.01" inputmode="decimal" required>
                    </label>
                    <div class="despacho-campo">
                        <div class="despacho-campo-encabezado">
                            <span>Unidad de importación</span>
                            <button type="button" class="despacho-unidad-nueva" data-despacho-abrir-unidad>
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                Nueva unidad
                            </button>
                        </div>
                        <div class="despacho-select-buscable" data-despacho-selector="id_unidad_importacion">
                            <select class="despacho-select-nativo" data-despacho-campo="id_unidad_importacion" tabindex="-1" aria-hidden="true" required>
                                <option value="">Seleccione unidad</option>
                            </select>
                            <button type="button" class="despacho-select-control" data-despacho-toggle
                                data-placeholder="Seleccione unidad" aria-expanded="false">
                                <span class="despacho-select-valor">
                                    <strong data-despacho-label>Seleccione unidad</strong>
                                    <small data-despacho-detalle-seleccion hidden></small>
                                </span>
                                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="despacho-select-menu" data-despacho-menu hidden>
                                <div class="despacho-select-buscador">
                                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                    <input type="search" data-despacho-search placeholder="Buscar unidad" autocomplete="off">
                                    <button type="button" class="despacho-select-cerrar" data-despacho-cerrar-menu
                                        title="Cerrar selector" aria-label="Cerrar selector de unidades">
                                        <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="despacho-select-opciones" data-despacho-opciones>
                                    <div class="despacho-select-vacio" data-despacho-vacio hidden>No hay unidades disponibles.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <label class="despacho-campo">Partida o subpartida arancelaria
                        <input type="text" data-despacho-campo="partida_arancelaria" maxlength="100" autocomplete="off" required>
                    </label>
                </div>
            </section>

            <p class="despacho-error" data-despacho-error-captura role="alert" hidden></p>
            <div class="despacho-linea-acciones">
                <button type="button" class="despacho-btn-secundario" data-despacho-cancelar-edicion hidden>Cancelar edición</button>
                <button type="button" class="despacho-btn-principal" data-despacho-agregar>Agregar producto a la tabla</button>
            </div>

        </div>

    </section>

    <div class="despacho-unidad-modal" data-despacho-modal-unidad hidden>
        <section class="despacho-unidad-dialog" role="dialog" aria-modal="true" aria-labelledby="despacho-unidad-titulo" tabindex="-1">
            <header class="despacho-unidad-header">
                <span class="despacho-unidad-icon"><i class="fa-solid fa-ruler-combined" aria-hidden="true"></i></span>
                <div>
                    <h2 id="despacho-unidad-titulo">Nueva unidad</h2>
                    <p>Agregue la unidad de importación que no aparece en la lista.</p>
                </div>
                <button type="button" class="despacho-modal-cerrar" data-despacho-cerrar-unidad aria-label="Cerrar nueva unidad">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>
            <div class="despacho-unidad-contenido">
                <label class="despacho-campo">Nombre de la unidad
                    <input type="text" data-despacho-unidad-nombre maxlength="255" placeholder="Ej.: Kilogramo" autocomplete="off" required>
                </label>
                <label class="despacho-campo">Abreviatura
                    <input type="text" data-despacho-unidad-abreviatura maxlength="50" placeholder="Ej.: kg" autocomplete="off">
                </label>
                <p class="despacho-error" data-despacho-unidad-error role="alert" hidden></p>
            </div>
            <footer class="despacho-unidad-acciones">
                <button type="button" class="despacho-btn-secundario" data-despacho-cerrar-unidad>Cancelar</button>
                <button type="button" class="despacho-btn-principal" data-despacho-guardar-unidad>
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Agregar unidad
                </button>
            </footer>
        </section>
    </div>
</div>
