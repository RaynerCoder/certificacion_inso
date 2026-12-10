{{--
    Vista visual temporal del formulario especial.
    Sus controles no tienen atributo name, por lo que todavía no se envían ni guardan.
--}}
<section id="seccionFormularioPrueba" class="tramite-persona-card despacho-formulario" hidden
    aria-labelledby="tituloFormularioPrueba">
    <div class="tramite-persona-head despacho-formulario-head">
        <div class="tramite-persona-head-left">
            <div class="tramite-persona-icon">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <div>
                <h2 id="tituloFormularioPrueba" class="tramite-persona-title">Datos para el despacho aduanero</h2>
                <p class="tramite-persona-subtitle">Registre la factura y agregue cada producto, presentación y lote.</p>
            </div>
        </div>
    </div>

    <div class="tramite-persona-body despacho-formulario-body">
        <section class="despacho-seccion" aria-labelledby="tituloDatosFactura">
            <div class="despacho-seccion-titulo">
                <span class="despacho-numero">1</span>
                <div>
                    <h3 id="tituloDatosFactura">Datos de la factura comercial</h3>
                    <p>La factura se registra una vez para toda la solicitud.</p>
                </div>
            </div>

            <div class="despacho-grid despacho-grid-factura">
                <label class="despacho-campo">
                    <span>N.º de factura comercial</span>
                    <input type="text" placeholder="Número de factura" autocomplete="off" data-visual-only>
                </label>
                <label class="despacho-campo">
                    <span>Fecha de factura</span>
                    <input type="date" data-visual-only>
                </label>
            </div>
        </section>

        <section class="despacho-seccion despacho-seccion-productos" aria-labelledby="tituloProductosLotes">
            <div class="despacho-seccion-titulo">
                <span class="despacho-numero">2</span>
                <div>
                    <h3 id="tituloProductosLotes">Productos, presentaciones y lotes</h3>
                    <p>Cada línea es un conjunto completo. Para registrar otro lote, agregue otra línea con su producto y presentación.</p>
                </div>
            </div>

            <div id="listaLineasDespacho" class="despacho-lista-lineas" aria-live="polite">
                <article class="despacho-linea" data-linea-producto>
                    <div class="despacho-linea-head">
                        <h4 data-titulo-linea>Línea 1 · Producto + presentación + lote</h4>
                        <button type="button" class="despacho-quitar-linea" data-quitar-linea hidden>
                            Quitar línea
                        </button>
                    </div>

                    <div class="despacho-grid despacho-grid-producto">
                        <label class="despacho-campo despacho-campo-producto">
                            <span>Producto registrado</span>
                            <select aria-label="Producto registrado" data-visual-only>
                                <option value="">Seleccione un producto</option>
                            </select>
                        </label>

                        <label class="despacho-campo despacho-campo-presentacion">
                            <span>Presentación autorizada</span>
                            <select aria-label="Presentación autorizada" data-visual-only>
                                <option value="">Seleccione una presentación</option>
                            </select>
                        </label>

                        <label class="despacho-campo despacho-campo-lote">
                            <span>N.º de lote</span>
                            <input type="text" placeholder="Escriba el lote" autocomplete="off" data-visual-only>
                        </label>

                        <label class="despacho-campo despacho-campo-cantidad">
                            <span>Cantidad total</span>
                            <input type="number" min="0" step="any" placeholder="Cantidad" data-visual-only>
                        </label>

                        <label class="despacho-campo despacho-campo-unidad">
                            <span>Unidad de medida</span>
                            <select aria-label="Unidad de medida" data-visual-only>
                                <option value="">Seleccione una unidad</option>
                            </select>
                        </label>
                    </div>

                    <div class="despacho-datos-registro">
                        <strong>Información del registro del producto</strong>
                        <span>Fabricante, país, vigencia e ingredientes se mostrarán al seleccionar un producto.</span>
                    </div>
                </article>
            </div>

            <template id="plantillaLineaDespacho">
                <article class="despacho-linea" data-linea-producto>
                    <div class="despacho-linea-head">
                        <h4 data-titulo-linea></h4>
                        <button type="button" class="despacho-quitar-linea" data-quitar-linea>
                            Quitar línea
                        </button>
                    </div>

                    <div class="despacho-grid despacho-grid-producto">
                        <label class="despacho-campo despacho-campo-producto">
                            <span>Producto registrado</span>
                            <select aria-label="Producto registrado" data-visual-only>
                                <option value="">Seleccione un producto</option>
                            </select>
                        </label>

                        <label class="despacho-campo despacho-campo-presentacion">
                            <span>Presentación autorizada</span>
                            <select aria-label="Presentación autorizada" data-visual-only>
                                <option value="">Seleccione una presentación</option>
                            </select>
                        </label>

                        <label class="despacho-campo despacho-campo-lote">
                            <span>N.º de lote</span>
                            <input type="text" placeholder="Escriba el lote" autocomplete="off" data-visual-only>
                        </label>

                        <label class="despacho-campo despacho-campo-cantidad">
                            <span>Cantidad total</span>
                            <input type="number" min="0" step="any" placeholder="Cantidad" data-visual-only>
                        </label>

                        <label class="despacho-campo despacho-campo-unidad">
                            <span>Unidad de medida</span>
                            <select aria-label="Unidad de medida" data-visual-only>
                                <option value="">Seleccione una unidad</option>
                            </select>
                        </label>
                    </div>

                    <div class="despacho-datos-registro">
                        <strong>Información del registro del producto</strong>
                        <span>Fabricante, país, vigencia e ingredientes se mostrarán al seleccionar un producto.</span>
                    </div>
                </article>
            </template>

            <button type="button" class="despacho-agregar-linea" data-agregar-linea-despacho>
                <i class="fa-solid fa-plus"></i>
                Agregar otro producto + presentación + lote
            </button>
            <p class="despacho-ayuda-lineas">Cada línea puede corresponder a un producto o a otra presentación y lote del mismo producto.</p>
        </section>
    </div>
</section>
