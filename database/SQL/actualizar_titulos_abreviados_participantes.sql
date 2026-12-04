-- Actualiza el titulo_abreviado de los solicitantes del listado proporcionado.
-- Requiere que naturals.titulo_abreviado ya exista.
-- El CI identifica el registro y los nombres/apellidos se verifican para evitar
-- asignar un titulo a otra persona. Este script no modifica nombres ni apellidos.

DROP TEMPORARY TABLE IF EXISTS tmp_titulos_abreviados;

CREATE TEMPORARY TABLE tmp_titulos_abreviados (
    ci VARCHAR(50) NOT NULL PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    apellido_paterno VARCHAR(100) NOT NULL,
    apellido_materno VARCHAR(100) NOT NULL,
    titulo_abreviado VARCHAR(30) NOT NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Datos cruzados entre el listado con CI y el listado de cargos/titulos.
INSERT INTO tmp_titulos_abreviados
    (ci, nombres, apellido_paterno, apellido_materno, titulo_abreviado)
VALUES
    ('20261201001', 'JUAN CARLOS', 'CANAVIRI', 'TOLA', 'Dr.'),
    ('20261201002', 'MARIBEL', 'CHOQUE', 'TAPIA', 'Dra.'),
    ('20261201003', 'EDWIN FRANCISCO', 'ESCALERA', 'LIQUE', 'Dr.'),
    ('20261201004', 'MAYRON JAVIER', 'MAMANI', 'CORDOVA', 'Dr.'),
    ('20261201005', 'CARLOS GIOVANI', 'CARRION', 'TORREZ', 'Dr.'),
    ('20261201006', 'JHOSELYN', 'NUÑEZ DEL PRADO', 'CHOQUE', 'Dra.'),
    ('20261201007', 'ELIO', 'COCA', 'MAMANI', 'Dr.'),
    ('20261201008', 'EDUARDO', 'HURTADO', 'ZUÑAGUA', 'Lic.'),
    ('20261201009', 'ELUDIA', 'GONZALES', 'ADRIAN', 'Lic.'),
    ('20261201010', 'FELIA EUFEMIA', 'HUANCA', 'TANGARA', 'Lic.'),
    ('20261201011', 'GLADYS AURELIA', 'COPA', 'ALEGRE', 'Lic.'),
    ('20261201012', 'OMAR DANER', 'SANTALLLA', 'TICONA', 'Tec Rad.'),
    ('20261201013', 'JORGE SIMON', 'GARCIA', 'RAMOS', 'Lic.'),
    ('20261201014', 'FABIANA', 'BLANCO', 'MAMANI', 'Aux. Enf.'),
    ('20261201015', 'CLAUDIA', 'NINA', 'POMA', 'Aux. Enf.'),
    ('20261201016', 'OSCAR FELIX', 'LUNA', 'SOLARES', 'Aux. Enf.'),
    ('20261201017', 'ALEX', 'QUISPE', 'CONDORI', 'Aux. Enf.'),
    ('20261201018', 'BRENELY JANNETH', 'LAGUNA', 'ZUNAGUA', 'Aux. Enf.'),
    ('20261201019', 'JAVIER', 'GUTIERREZ', 'MONTAÑO', 'Aux. Enf.'),
    ('20261201020', 'JUANA', 'LIMA', 'CRUZ', 'Aux. Enf.'),
    ('20261201021', 'MARCO ANTONIO', 'MAMANI', 'GUTIERREZ', 'Aux. Enf.'),
    ('20261201022', 'VARINIA ROSMERY', 'ALVAREZ', 'JORGE', 'Aux. Enf.'),
    ('20261201023', 'ERIKA JHAQUELINE', 'BLAZ', 'MAMANI', 'Aux. Enf.'),
    ('20261201024', 'SAID MARTIN', 'CABRERA', 'IBARRA', 'Aux. Enf.'),
    ('20261201025', 'SOLEDAD DEYVI', 'MAGNE', 'SOTO', 'Aux. Enf.'),
    ('20261201026', 'LINEA BEATRIZ', 'IBARRA', 'MURIEL', 'Aux. Enf.'),
    ('20261201027', 'LINEA MERCEDES', 'ARUQUIPA', 'MAMANI', 'Aux. Enf.'),
    ('20261201028', 'EDWIN BORIS', 'CONDORI', 'VILLCA', 'Aux. Enf.'),
    ('20261201029', 'SONIA', 'CASTRO', 'MAMANI', 'Sra.'),
    ('20261201030', 'EUGENIA', 'HUALLPA', 'CONDO', 'Sra.'),
    ('20261201031', 'JOEL GROVER', 'VEGA', 'CRUZ', 'Lic.'),
    ('20261201032', 'MIGUEL ANGEL', 'DELGADILLO', 'TINTAYA', 'Dr.'),
    ('20261201033', 'KEVIN ALEXIS', 'DELGADILLO', 'QUISBERT', 'Lic.'),
    ('20261201034', 'GUILLERMO MANUEL', 'EGUINO', 'LOPEZ', 'Dr.'),
    ('20261201035', 'ALEJANDRA ALICIA', 'MAMANI', 'IRIARTE', 'Lic.'),
    ('20261201036', 'MARY SANDRA', 'MAMANI', 'CASTRO', 'Dr.'),
    ('20261201037', 'NOEMI', 'AQUINO', 'TICONA', 'Sra.'),
    ('20261201038', 'NOEMI', 'CABEZAS', 'MAMANI', 'Lic.'),
    ('20261201039', 'MARCELO BORIS', 'DURAN', 'LARA', 'Dr.'),
    ('20261201040', 'NOEL PABLO', 'GERONIMO', 'HUAYLLAS', 'Lic.'),
    ('20261201041', 'LEYDI CAREM', 'LAURA', 'PARI', 'Aux. Enf.'),
    ('20261201042', 'PAULINA', 'LIMA', 'CRUZ', 'Lic.'),
    ('20261201043', 'FILOMENA', 'MITMA', 'HUANCA', 'Lic.'),
    ('20261201044', 'JHENESIS GIOVANA', 'ROJAS', 'FLORES', 'Dra.'),
    ('20261201045', 'JUAN CARLOS', 'RUEDA', 'MARTINEZ', 'Dr.'),
    ('20261201046', 'SONIA', 'TITO', 'POMA', 'Lic.'),
    ('20261201047', 'MABEL LEYDI', 'TORRICO', 'ZENTENO', 'Lic.'),
    ('20261201048', 'SABINA MARINA', 'YAURIPARA', 'CHOQUE', 'Sra.'),
    ('20261201049', 'SONIA', 'ZAMBRANA', 'LUNA', 'Aux. Enf.');

-- Muestra el resultado del cruce. Las filas que no coincidan se omiten en el UPDATE.
SELECT
    t.ci,
    CONCAT_WS(' ', t.nombres, t.apellido_paterno, t.apellido_materno) AS nombre_del_listado,
    CONCAT_WS(' ', n.nombres, n.apellido_paterno, n.apellido_materno) AS nombre_en_base,
    t.titulo_abreviado,
    CASE
        WHEN n.id IS NULL THEN 'CI NO ENCONTRADO'
        WHEN UPPER(TRIM(COALESCE(n.nombres, ''))) = t.nombres
         AND UPPER(TRIM(COALESCE(n.apellido_paterno, ''))) = t.apellido_paterno
         AND UPPER(TRIM(COALESCE(n.apellido_materno, ''))) = t.apellido_materno
            THEN 'COINCIDE'
        ELSE 'NOMBRE NO COINCIDE'
    END AS verificacion
FROM tmp_titulos_abreviados AS t
LEFT JOIN naturals AS n ON n.ci = t.ci
ORDER BY t.ci;

-- Solo actualiza filas cuyo CI y nombres completos coinciden.
UPDATE naturals AS n
INNER JOIN tmp_titulos_abreviados AS t
    ON t.ci = n.ci
   AND UPPER(TRIM(COALESCE(n.nombres, ''))) = t.nombres
   AND UPPER(TRIM(COALESCE(n.apellido_paterno, ''))) = t.apellido_paterno
   AND UPPER(TRIM(COALESCE(n.apellido_materno, ''))) = t.apellido_materno
SET n.titulo_abreviado = t.titulo_abreviado;

-- Muestra cuántas filas quedaron actualizadas en esta ejecución.
SELECT ROW_COUNT() AS registros_actualizados;

DROP TEMPORARY TABLE IF EXISTS tmp_titulos_abreviados;
