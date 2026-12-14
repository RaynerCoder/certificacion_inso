-- Compatibiliza la tabla permisos actual con el código anterior de la aplicación.
-- Conserva las columnas codigo, modulo y accion, los IDs, estados y relaciones
-- con permisos_roles y permisos_users.
-- Exporta primero la tabla permisos desde phpMyAdmin.
-- Ejecutar una sola vez sobre la estructura mostrada en permisos (1).sql.

-- El código anterior busca el código del permiso en la columna nombre.
UPDATE `permisos`
SET `nombre` = `codigo`;

-- El índice del volcado llamado permisos_nombre_unique está puesto sobre codigo.
-- Se conservan ambos valores únicos, pero cada columna queda con su índice correcto.
-- Los campos nuevos quedan opcionales para que el formulario anterior pueda crear
-- permisos enviando únicamente nombre y estado.
ALTER TABLE `permisos`
  DROP INDEX `permisos_nombre_unique`,
  MODIFY COLUMN `codigo` varchar(255) COLLATE utf8mb4_unicode_ci NULL,
  MODIFY COLUMN `modulo` varchar(120) COLLATE utf8mb4_unicode_ci NULL,
  MODIFY COLUMN `accion` varchar(120) COLLATE utf8mb4_unicode_ci NULL,
  ADD UNIQUE KEY `permisos_codigo_unique` (`codigo`),
  ADD UNIQUE KEY `permisos_nombre_unique` (`nombre`);
