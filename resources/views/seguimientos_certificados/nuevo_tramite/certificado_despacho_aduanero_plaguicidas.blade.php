{{--
    Vista visual temporal del formulario especial.
    Sus controles no tienen atributo name, por lo que todavía no se envían ni guardan.
--}}
<section id="seccionFormularioPrueba" class="tramite-persona-card despacho-formulario" hidden
    aria-labelledby="tituloFormularioPrueba"
    data-url-productos="{{ route('seguimientos_productos_registrados') }}">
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
                    <p>Complete un producto, presentación y lote; al agregarlo, aparecerá como una fila en la tabla.</p>
                </div>
            </div>

            <div class="despacho-grid despacho-grid-producto">
                <label class="despacho-campo despacho-campo-producto">
                    <span>Producto registrado</span>
                    <select aria-label="Producto registrado" data-campo-linea="producto" data-visual-only disabled>
                        <option value="">Seleccione primero un beneficiario</option>
                    </select>
                </label>

                <label class="despacho-campo despacho-campo-presentacion">
                    <span>Presentación autorizada</span>
                    <select aria-label="Presentación autorizada" data-campo-linea="presentacion" data-visual-only disabled>
                        <option value="">Seleccione primero un producto</option>
                    </select>
                </label>

                <label class="despacho-campo despacho-campo-lote">
                    <span>N.º de lote</span>
                    <input type="text" placeholder="Escriba el lote" autocomplete="off" data-campo-linea="lote" data-visual-only>
                </label>

                <label class="despacho-campo despacho-campo-cantidad">
                    <span>Cantidad total</span>
                    <input type="number" min="0" step="any" placeholder="Cantidad" data-campo-linea="cantidad" data-visual-only>
                </label>

                <label class="despacho-campo despacho-campo-unidad">
                    <span>Unidad de medida</span>
                    <select aria-label="Unidad de medida" data-campo-linea="unidad" data-visual-only disabled>
                        <option value="">Cargando unidades disponibles</option>
                    </select>
                </label>
            </div>

            <p id="errorLineaDespacho" class="despacho-error-linea" role="alert" hidden>
                Complete todos los campos antes de agregar el producto.
            </p>

            <div class="despacho-acciones-linea">
                <button type="button" class="despacho-agregar-linea" data-agregar-linea-despacho>
                    <i class="fa-solid fa-plus"></i>
                    Registrar
                </button>
            </div>

            <div class="despacho-tabla-resumen">
                <div class="despacho-tabla-resumen-head">
                    <h4>Productos agregados</h4>
                    <span id="contadorLineasDespacho">0 productos</span>
                </div>

                <div class="despacho-tabla-contenedor" role="region" aria-label="Productos y lotes agregados" tabindex="0">
                    <table class="despacho-tabla">
                        <thead>
                            <tr>
                                <th scope="col" class="despacho-col-numero">N.º</th>
                                <th scope="col">Producto</th>
                                <th scope="col">Presentación</th>
                                <th scope="col">N.º de lote</th>
                                <th scope="col">Cantidad total</th>
                                <th scope="col">Unidad</th>
                                <th scope="col" class="despacho-col-accion">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="listaLineasDespacho" aria-live="polite">
                            <tr data-estado-vacio>
                                <td colspan="7" class="despacho-tabla-vacia">Complete los campos y pulse “Registrar”.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</section>
