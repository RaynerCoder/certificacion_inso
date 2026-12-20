<x-admin-layout title="Entidad y cuentas | OpenBCB" :breadcrumbs="[
    ['name' => 'Menú', 'href' => route('admin_dashboard')],
    ['name' => 'Interoperabilidad'],
    ['name' => 'OpenBCB'],
    ['name' => 'Entidad y cuentas'],
]">

    <x-slot name="action">
        <div class="flex flex-wrap items-center justify-end gap-2">
            <button id="abrirActualizarEntidad" type="button" hidden
                class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                Actualizar entidad
            </button>
            <button id="abrirCrearCuenta" type="button" hidden
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-teal-700 px-4 text-sm font-semibold text-white">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                Crear cuenta
            </button>
            <button id="consultarEntidad" data-url="{{ route('interoperabilidad_openbcb_entidad_cuentas_consultar') }}"
                type="button"
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-teal-700 px-4 text-sm font-semibold text-white">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                Consultar entidad
            </button>
        </div>
    </x-slot>

    @include('interoperabilidad.openbcb.entidad_cuentas_estilos')

    <main class="openbcb-entity-page space-y-4 text-slate-900">
        <section class="openbcb-card">
            <div class="openbcb-entity-heading">
                <h2 class="openbcb-card-title">Información de la entidad consultada</h2>
                <p>Consulta por ID una entidad registrada en OpenBCB y muestra sus datos y cuentas asociadas.</p>
            </div>

            <div class="openbcb-result-grid">
                <div class="openbcb-result-item">
                    <p class="openbcb-label">Estado de la consulta</p>
                    <span id="estadoConsultaEntidad" class="openbcb-status-chip openbcb-status-neutral">Sin consultar</span>
                </div>
                <div class="openbcb-result-item openbcb-result-message">
                    <p class="openbcb-label">Respuesta de OpenBCB</p>
                    <p id="mensajeConsultaEntidad" class="openbcb-value">Presiona “Consultar entidad”.</p>
                </div>
                <div class="openbcb-result-item openbcb-result-id">
                    <p class="openbcb-label">ID de entidad</p>
                    <p id="idEntidad" class="openbcb-value">Sin dato</p>
                </div>
            </div>

            <div class="openbcb-entity-details">
                <section class="openbcb-data-section openbcb-data-section-divided">
                    <h3 class="openbcb-section-title">Datos de la entidad</h3>
                    <div class="openbcb-detail-grid openbcb-detail-grid-single">
                        <div class="openbcb-detail-item">
                            <p class="openbcb-label">Dirección</p>
                            <p id="direccionEntidad" class="openbcb-value">Sin dato</p>
                        </div>
                    </div>
                </section>

                <section class="openbcb-data-section openbcb-data-section-divided">
                    <h3 class="openbcb-section-title">Datos de contacto</h3>
                    <div class="openbcb-detail-grid openbcb-detail-grid-contacto">
                        <div class="openbcb-detail-item">
                            <p class="openbcb-label">Nombre</p>
                            <p id="nombreContacto" class="openbcb-value">Sin dato</p>
                        </div>
                        <div class="openbcb-detail-item">
                            <p class="openbcb-label">Celular</p>
                            <p id="celularContacto" class="openbcb-value">Sin dato</p>
                        </div>
                        <div class="openbcb-detail-item">
                            <p class="openbcb-label">Correo</p>
                            <p id="correoContacto" class="openbcb-value">Sin dato</p>
                        </div>
                    </div>
                </section>

                <section class="openbcb-data-section">
                    <h3 class="openbcb-section-title">Configuración de notificaciones</h3>
                    <div class="openbcb-detail-grid openbcb-detail-grid-notificaciones">
                        <div class="openbcb-detail-item">
                            <p class="openbcb-label">URL de notificación</p>
                            <div class="openbcb-sensitive">
                                <span id="urlNotificacionEntidad">Sin dato</span>
                                <button type="button" class="openbcb-eye" data-revelar="urlNotificacionEntidad"
                                    data-etiqueta="URL de notificación" aria-label="Ver URL de notificación"
                                    title="Ver URL de notificación" hidden>
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="openbcb-detail-item">
                            <p class="openbcb-label">Token de notificación</p>
                            <div class="openbcb-sensitive">
                                <span id="tokenNotificacionEntidad">Sin dato</span>
                                <button type="button" class="openbcb-eye" data-revelar="tokenNotificacionEntidad"
                                    data-etiqueta="token de notificación" aria-label="Ver token de notificación"
                                    title="Ver token de notificación" hidden>
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </section>

        <div id="modalEdicionActualizacion" class="openbcb-modal" aria-hidden="true" hidden>
            <section id="panelActualizarEntidad" class="openbcb-card openbcb-modal-dialog" role="dialog"
                aria-modal="true" aria-labelledby="tituloEdicionEntidad">
            <div class="openbcb-card-heading">
                <div>
                    <h2 id="tituloEdicionEntidad" class="openbcb-card-title">Actualizar entidad</h2>
                    <p id="descripcionActualizacionEntidad" class="openbcb-heading-description">Edita los datos que se enviarán a OpenBCB.</p>
                </div>
                <button id="cerrarActualizarEntidad" type="button" class="openbcb-close" aria-label="Cerrar actualización">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div id="formularioActualizacionEntidad" class="openbcb-update-content">
                <div class="openbcb-update-warning" role="note">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <p><strong>Atención:</strong> solo puedes actualizar la entidad asociada a las credenciales actuales.
                        Si está CREADO, OpenBCB la activa; si está ACTIVO, actualiza sus datos. Una entidad INACTIVA no se
                        reactiva por este servicio. Si acepta el cambio, genera credenciales nuevas y las anteriores dejan
                        de funcionar. El envío se realiza después de confirmar. Las cuentas se incluyen sin cambios; para modificar una,
                        usa Editar en su fila.</p>
                </div>

                <p class="text-xs text-slate-500">Completa solo los datos que quieras enviar. Los campos vacíos se omiten del PUT.</p>

                <section class="openbcb-update-section">
                    <h3 class="openbcb-section-title">Datos de la entidad</h3>
                    <div class="openbcb-form-grid">
                        <label class="openbcb-field">
                            <span>ID de entidad</span>
                            <input id="actualizarIdEntidad" type="text" readonly placeholder="Consulta la entidad primero">
                        </label>
                        <label class="openbcb-field">
                            <span>Calle</span>
                            <input id="actualizarCalle" type="text" placeholder="Calle registrada">
                        </label>
                        <label class="openbcb-field">
                            <span>Número</span>
                            <input id="actualizarNumero" type="text" placeholder="Número">
                        </label>
                    </div>
                </section>

                <section class="openbcb-update-section">
                    <h3 class="openbcb-section-title">Datos de contacto</h3>
                    <div class="openbcb-form-grid">
                        <label class="openbcb-field">
                            <span>Nombre de contacto</span>
                            <input id="actualizarNombreContacto" type="text" placeholder="Nombre completo">
                        </label>
                        <label class="openbcb-field">
                            <span>Celular de contacto</span>
                            <input id="actualizarCelular" type="tel" inputmode="numeric" pattern="[0-9]{7,8}"
                                title="Ingresa 7 u 8 dígitos si registras un celular." placeholder="Celular">
                        </label>
                        <label class="openbcb-field">
                            <span>Correo de contacto</span>
                            <input id="actualizarCorreo" type="email" placeholder="correo@dominio.com">
                        </label>
                    </div>
                </section>

                <section class="openbcb-update-section">
                    <h3 class="openbcb-section-title">Configuración de notificaciones</h3>
                    <div class="openbcb-form-grid openbcb-notification-grid">
                        <label class="openbcb-field openbcb-notification-url">
                            <span>URL de notificación</span>
                            <input id="actualizarUrlNotificacion" type="url" placeholder="https://dominio-publico/notificaciones">
                            <small>Si la registras, debe usar HTTPS y estar disponible desde Internet.</small>
                        </label>
                        <label class="openbcb-field">
                            <span>Token de notificación</span>
                            <div class="openbcb-password-field">
                                <input id="actualizarToken" type="password" autocomplete="new-password" placeholder="Token de notificación">
                                <button id="alternarVisibilidadToken" type="button" class="openbcb-eye openbcb-password-toggle"
                                    data-alternar-visibilidad="actualizarToken" data-etiqueta="token de notificación"
                                    aria-label="Ver token de notificación" title="Ver token de notificación">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <small>Opcional. Si lo registras, se mantiene oculto en pantalla.</small>
                        </label>
                    </div>
                </section>

                <label class="openbcb-field">
                    <span>Motivo de la actualización</span>
                    <textarea id="motivoActualizacionEntidad" maxlength="1000" required rows="3"
                        placeholder="Indica por qué se actualizan los datos de la entidad"></textarea>
                    <small>El motivo quedará registrado junto con el usuario y la fecha del cambio.</small>
                </label>

                <p id="estadoActualizacionEntidad" class="openbcb-account-feedback" role="status" aria-live="polite"></p>

                <div class="openbcb-update-footer">
                    <button id="guardarActualizacionEntidad"
                        data-url="{{ route('interoperabilidad_openbcb_entidad_cuentas_actualizar') }}"
                        type="button" class="openbcb-primary-button">
                        Guardar cambios
                    </button>
                </div>
            </div>

            <div id="confirmacionActualizacionEntidad" class="openbcb-update-content openbcb-confirmation-content" hidden>
                <div class="openbcb-update-warning" role="note">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <p>Revisa el motivo antes de confirmar. Si OpenBCB acepta el cambio, las credenciales anteriores dejarán de funcionar.</p>
                </div>

                <div class="openbcb-confirmation-summary">
                    <span>Motivo de la actualización</span>
                    <p id="resumenMotivoActualizacion"></p>
                </div>

                <div id="procesoActualizacionEntidad" class="openbcb-update-progress" role="status" aria-live="polite" hidden>
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Enviando los datos a OpenBCB. Espera a que termine la actualización.</span>
                </div>

                <div id="estadoConfirmacionActualizacion" class="openbcb-update-result" role="status" aria-live="polite" hidden></div>

                <section id="resultadoOpenBcbActualizacion" class="openbcb-credentials-result" hidden>
                    <h3>Respuesta de OpenBCB</h3>
                    <p id="mensajeOpenBcbActualizacion" class="openbcb-credentials-message"></p>
                    <div class="openbcb-response-toolbar">
                        <span>JSON devuelto por OpenBCB</span>
                        <button id="copiarRespuestaOpenBcb" type="button" class="openbcb-secondary-button">Copiar JSON</button>
                    </div>
                    <pre id="jsonRespuestaOpenBcbActualizacion" class="openbcb-response-json" tabindex="0"></pre>
                    <p class="openbcb-credentials-note">El JSON contiene las credenciales de la entidad. Guárdalas en un lugar seguro.</p>
                    <p id="rutaArchivoRespuestaOpenBcb" class="openbcb-credentials-note" hidden></p>
                </section>

                <div class="openbcb-update-footer openbcb-confirmation-footer">
                    <button id="volverEdicionEntidad" type="button" class="openbcb-secondary-button">Volver a la edición</button>
                    <button id="cancelarConfirmacionActualizacion" type="button" class="openbcb-secondary-button">Cancelar</button>
                    <button id="confirmarEnvioActualizacion" type="button" class="openbcb-primary-button">Confirmar y enviar</button>
                    <button id="cerrarResultadoActualizacion" type="button" class="openbcb-primary-button" hidden>Cerrar</button>
                </div>
            </div>
            </section>
        </div>

        <div id="modalEditarCuenta" class="openbcb-modal" aria-hidden="true" hidden>
            <section class="openbcb-card openbcb-modal-dialog openbcb-account-dialog" role="dialog"
                aria-modal="true" aria-labelledby="tituloEditarCuenta" aria-describedby="avisoImpactoCuenta">
                <div class="openbcb-card-heading">
                    <div>
                        <h2 id="tituloEditarCuenta" class="openbcb-card-title">Editar cuenta de OpenBCB</h2>
                        <p class="openbcb-heading-description">Se actualizará únicamente esta cuenta.</p>
                    </div>
                    <button id="cerrarModalEditarCuenta" type="button" class="openbcb-close" aria-label="Cerrar edición de cuenta">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form id="formEditarCuenta" class="openbcb-update-content">
                    <div id="avisoImpactoCuenta" class="openbcb-update-warning" role="note">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                        <p>Si cambias la EIF, la referencia EIF o el titular, OpenBCB usará los datos nuevos para procesar los pagos de los QR vigentes y transferir los pagos pendientes. Los pagos ya transferidos no cambian. Confirma que la nueva cuenta destino sea correcta antes de guardar.</p>
                    </div>

                    <div class="openbcb-form-grid openbcb-account-form-grid">
                        <label class="openbcb-field">
                            <span>CTA de OpenBCB</span>
                            <input id="editarCuentaCta" type="text" readonly>
                        </label>
                        <label class="openbcb-field">
                            <span>EIF</span>
                            <input id="editarCuentaEif" type="text" maxlength="50">
                        </label>
                        <label class="openbcb-field">
                            <span>Cuenta de la EIF</span>
                            <input id="editarCuentaReferencia" type="text" maxlength="100">
                        </label>
                        <label class="openbcb-field">
                            <span>CI/NIT del titular</span>
                            <input id="editarCuentaCiNit" type="text" maxlength="30">
                        </label>
                        <label class="openbcb-field">
                            <span>Nombre del titular</span>
                            <input id="editarCuentaTitular" type="text" maxlength="255">
                        </label>
                        <label class="openbcb-field">
                            <span>Estado</span>
                            <select id="editarCuentaEstado" required>
                                <option value="ACTIVO">Activo</option>
                                <option value="INACTIVO">Inactivo</option>
                            </select>
                            <small id="notaCuentaSuspendida" hidden></small>
                        </label>
                    </div>

                    <label class="openbcb-field">
                        <span>Motivo de la edición</span>
                        <textarea id="motivoEdicionCuenta" rows="3" maxlength="1000" required
                            placeholder="Indica por qué se modifica esta cuenta"></textarea>
                        <small>El motivo quedará registrado junto con tu usuario y la fecha.</small>
                    </label>

                    <p id="estadoEdicionCuenta" class="openbcb-account-feedback" role="status" aria-live="polite"></p>

                    <div class="openbcb-account-modal-footer">
                        <button id="cancelarEdicionCuenta" type="button" class="openbcb-secondary-button">Cancelar</button>
                        <button id="guardarEdicionCuenta"
                            data-url="{{ route('interoperabilidad_openbcb_cuenta_actualizar', ['cta' => '__CTA__']) }}"
                            type="submit" class="openbcb-primary-button">Guardar cambios</button>
                    </div>
                </form>
            </section>
        </div>

        <div id="modalCrearCuenta" class="openbcb-modal" aria-hidden="true" hidden>
            <section class="openbcb-card openbcb-modal-dialog openbcb-account-dialog" role="dialog"
                aria-modal="true" aria-labelledby="tituloCrearCuenta">
                <div class="openbcb-card-heading">
                    <div>
                        <h2 id="tituloCrearCuenta" class="openbcb-card-title">Crear cuenta en OpenBCB</h2>
                        <p class="openbcb-heading-description">Registra una cuenta nueva para la entidad consultada.</p>
                    </div>
                    <button id="cerrarModalCrearCuenta" type="button" class="openbcb-close" aria-label="Cerrar creación de cuenta">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form id="formCrearCuenta" class="openbcb-update-content">
                    <p class="openbcb-account-note">OpenBCB devolverá la cta asignada al crear la cuenta y la mostrará en la tabla si la operación se completa.</p>

                    <div class="openbcb-form-grid openbcb-account-form-grid">
                        <label class="openbcb-field">
                            <span>EIF</span>
                            <input id="crearCuentaEif" type="text" maxlength="50" required>
                        </label>
                        <label class="openbcb-field">
                            <span>Cuenta de la EIF</span>
                            <input id="crearCuentaReferencia" type="text" maxlength="100" required>
                        </label>
                        <label class="openbcb-field">
                            <span>CI/NIT del titular</span>
                            <input id="crearCuentaCiNit" type="text" maxlength="30" required>
                        </label>
                        <label class="openbcb-field">
                            <span>Nombre del titular</span>
                            <input id="crearCuentaTitular" type="text" maxlength="255" required>
                        </label>
                    </div>

                    <p id="estadoCreacionCuenta" class="openbcb-account-feedback" role="status" aria-live="polite"></p>

                    <div class="openbcb-account-modal-footer">
                        <button id="cancelarCreacionCuenta" type="button" class="openbcb-secondary-button">Cancelar</button>
                        <button id="guardarCreacionCuenta"
                            data-url="{{ route('interoperabilidad_openbcb_cuenta_crear') }}"
                            type="submit" class="openbcb-primary-button">Crear cuenta</button>
                    </div>
                </form>
            </section>
        </div>

        <section class="space-y-2">
            <h2 class="text-base font-bold">Cuentas registradas en OpenBCB</h2>

            <div class="openbcb-table-box">
                <div class="openbcb-toolbar">
                    <input id="buscarCuenta" type="search" placeholder="Buscar cuenta">

                    <div class="openbcb-toolbar-actions">
                        <details class="openbcb-columns">
                            <summary>Columnas</summary>
                            <div class="openbcb-columns-menu">
                                <label><input type="checkbox" data-columna="eif" checked> EIF</label>
                                <label><input type="checkbox" data-columna="eifCuenta" checked> Cuenta de la EIF</label>
                                <label><input type="checkbox" data-columna="cta" checked> CTA de OpenBCB</label>
                                <label><input type="checkbox" data-columna="ciNitTitular" checked> CI/NIT del titular</label>
                                <label><input type="checkbox" data-columna="nombreTitular" checked> Nombre del titular</label>
                                <label><input type="checkbox" data-columna="estado" checked> Estado</label>
                                <label><input type="checkbox" data-columna="acciones" checked> Acción</label>
                            </div>
                        </details>

                        <select id="filasPorPagina" aria-label="Filas por página">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="all">Todas</option>
                        </select>
                    </div>
                </div>

                <div class="openbcb-table-wrap">
                    <table class="openbcb-table">
                        <thead>
                            <tr>
                                <th data-col="eif"><button type="button" data-ordenar="eif">EIF ↕</button></th>
                                <th data-col="eifCuenta"><button type="button" data-ordenar="eifCuenta">Cuenta de la EIF ↕</button></th>
                                <th data-col="cta"><button type="button" data-ordenar="cta">CTA de OpenBCB ↕</button>
                                </th>
                                <th data-col="ciNitTitular"><button type="button" data-ordenar="ciNitTitular">CI/NIT del titular ↕</button></th>
                                <th data-col="nombreTitular"><button type="button" data-ordenar="nombreTitular">Nombre del titular ↕</button></th>
                                <th data-col="estado"><button type="button" data-ordenar="estado">Estado ↕</button>
                                </th>
                                <th data-col="acciones">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tablaCuentas">
                            <tr>
                                <td colspan="7">Presiona “Consultar entidad” para cargar las cuentas.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="openbcb-footer">
                    <span id="contadorCuentas">0 cuentas</span>
                    <div class="openbcb-pager">
                        <button id="paginaAnterior" type="button">Anterior</button>
                        <span id="paginaActual">1 / 1</span>
                        <button id="paginaSiguiente" type="button">Siguiente</button>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('interoperabilidad.openbcb.entidad_cuentas_script')
</x-admin-layout>
