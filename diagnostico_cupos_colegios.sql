-- Diagnóstico de relaciones cupos-colegios
-- Ejecutar en phpMyAdmin o MySQL Workbench

-- 1. Totales
SELECT 'Total cupos' as descripcion, COUNT(*) as cantidad FROM cupos
UNION ALL
SELECT 'Total colegios activos', COUNT(*) FROM colegios WHERE activo = 1;

-- 2. Cupos huérfanos (sin colegio relacionado)
SELECT 'Cupos huérfanos' as descripcion, COUNT(*) as cantidad
FROM cupos c LEFT JOIN colegios co ON c.colegio_id = co.id
WHERE co.id IS NULL;

-- 3. Colegios sin cupos
SELECT 'Colegios sin cupos' as descripcion, COUNT(*) as cantidad
FROM colegios co LEFT JOIN cupos c ON co.id = c.colegio_id
WHERE c.id IS NULL AND co.activo = 1;

-- 4. Verificar foreign key constraint
SELECT 'Foreign Key existe' as descripcion,
       CASE WHEN COUNT(*) > 0 THEN 'SI' ELSE 'NO' END as estado
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_NAME = 'cupos' AND COLUMN_NAME = 'colegio_id' AND REFERENCED_TABLE_NAME IS NOT NULL;

-- 5. Mostrar algunos cupos huérfanos
SELECT 'Cupos huérfanos - Ejemplos' as descripcion, c.id, c.colegio_id, c.grado
FROM cupos c LEFT JOIN colegios co ON c.colegio_id = co.id
WHERE co.id IS NULL LIMIT 5;

-- 6. Mostrar algunos colegios sin cupos
SELECT 'Colegios sin cupos - Ejemplos' as descripcion, co.id, co.nombre
FROM colegios co LEFT JOIN cupos c ON co.id = c.colegio_id
WHERE c.id IS NULL AND co.activo = 1 LIMIT 5;