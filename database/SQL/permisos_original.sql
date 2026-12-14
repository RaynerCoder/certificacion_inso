-- Esquema original de la tabla permisos, reconstruido desde la migración
-- 2026_05_17_172206_create_permisos_table.php y PermisoSeeder.php.
-- Incluye los 40 permisos base del seeder original.
-- Este archivo crea solo la tabla permisos; no es un respaldo completo de la BD.
-- Ejecutar únicamente en una BD donde permisos todavía no exista y users sí exista.

SET NAMES utf8mb4;

CREATE TABLE `permisos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` tinyint NOT NULL DEFAULT 1,
  `id_usuario_registro` bigint unsigned DEFAULT NULL,
  `id_usuario_modificacion` bigint unsigned DEFAULT NULL,
  `id_usuario_eliminacion` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permisos_nombre_unique` (`nombre`),
  KEY `permisos_id_usuario_registro_foreign` (`id_usuario_registro`),
  KEY `permisos_id_usuario_modificacion_foreign` (`id_usuario_modificacion`),
  KEY `permisos_id_usuario_eliminacion_foreign` (`id_usuario_eliminacion`),
  CONSTRAINT `permisos_id_usuario_registro_foreign`
    FOREIGN KEY (`id_usuario_registro`) REFERENCES `users` (`id`),
  CONSTRAINT `permisos_id_usuario_modificacion_foreign`
    FOREIGN KEY (`id_usuario_modificacion`) REFERENCES `users` (`id`),
  CONSTRAINT `permisos_id_usuario_eliminacion_foreign`
    FOREIGN KEY (`id_usuario_eliminacion`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permisos` (`id`, `nombre`, `estado`) VALUES
  (1, 'dashboard.ver', 1),
  (2, 'personas.ver', 1),
  (3, 'productos.ver', 1),
  (4, 'certificados.emitir', 1),
  (5, 'pagos.validar', 1),
  (6, 'seguimientos_tramite.gestionar', 1),
  (7, 'roles.gestionar', 1),
  (8, 'seguimientos_tramite.iniciar', 1),
  (9, 'seguimientos_tramite.enviados', 1),
  (10, 'seguimientos_tramite.atender', 1),
  (11, 'seguimientos_tramite.consulta_general', 1),
  (12, 'seguimientos_tramite.historial', 1),
  (13, 'territorios.ver', 1),
  (14, 'usuarios.ver', 1),
  (15, 'permisos.ver', 1),
  (16, 'areas.ver', 1),
  (17, 'cargos.ver', 1),
  (18, 'responsables.ver', 1),
  (19, 'tramitadores.ver', 1),
  (20, 'tipos_empresas.ver', 1),
  (21, 'tipos_certificados.gestionar', 1),
  (22, 'requisitos.ver', 1),
  (23, 'tipos_evidencias.ver', 1),
  (24, 'plantillas_certificados.ver', 1),
  (25, 'fabricantes.ver', 1),
  (26, 'clasificaciones_toxicologicas.ver', 1),
  (27, 'ingredientes.ver', 1),
  (28, 'presentaciones.ver', 1),
  (29, 'registros.ver', 1),
  (30, 'procedencias.ver', 1),
  (31, 'pagos.ver', 1),
  (32, 'certificados.ver', 1),
  (33, 'empresas.ver', 1),
  (34, 'personas_naturales.ver', 1),
  (35, 'rubros.ver', 1),
  (36, 'seguimientos_tramite.ver', 1),
  (37, 'reportes.ver', 1),
  (38, 'seguimientos_tramite.registrados', 1),
  (39, 'tramitadores.validar', 1),
  (40, 'tipos_certificados.configurar', 1);
