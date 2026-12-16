-- Corrige únicamente el permiso de acceso a Solicitantes.
-- La aplicación actual busca 'personas.ver' en permisos.nombre;
-- en el volcado, ese código está en permisos.codigo y nombre es una etiqueta.
-- Se conserva el ID del permiso y, por tanto, sus asignaciones a roles y usuarios.

SELECT `id`, `codigo`, `nombre`, `estado`
FROM `permisos`
WHERE `codigo` = 'personas.ver';

UPDATE `permisos`
SET `nombre` = `codigo`,
    `updated_at` = CURRENT_TIMESTAMP
WHERE `codigo` = 'personas.ver';
