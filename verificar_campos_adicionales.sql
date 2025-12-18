-- Verificación de campos adicionales en tablas principales
-- Campos que podrían haberse agregado después del schema inicial

-- Verificar campos en colegios que no están en el schema original
SELECT 'Campos adicionales en colegios' as tabla,
       COLUMN_NAME,
       DATA_TYPE,
       IS_NULLABLE,
       COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'colegios'
AND TABLE_SCHEMA = DATABASE()
AND COLUMN_NAME NOT IN ('id', 'nombre', 'tipo', 'direccion', 'telefono', 'email', 'zona', 'jornada', 'calendario', 'niveles_educativos', 'descripcion', 'imagen', 'destacado', 'activo', 'created_at', 'updated_at')
ORDER BY ORDINAL_POSITION;

-- Verificar campos en cupos
SELECT 'Campos adicionales en cupos' as tabla,
       COLUMN_NAME,
       DATA_TYPE,
       IS_NULLABLE,
       COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'cupos'
AND TABLE_SCHEMA = DATABASE()
AND COLUMN_NAME NOT IN ('id', 'colegio_id', 'grado', 'cupos_disponibles', 'cupos_ocupados', 'cupos_total', 'fecha_actualizacion')
ORDER BY ORDINAL_POSITION;

-- Verificar campos en usuarios
SELECT 'Campos adicionales en usuarios' as tabla,
       COLUMN_NAME,
       DATA_TYPE,
       IS_NULLABLE,
       COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'usuarios'
AND TABLE_SCHEMA = DATABASE()
AND COLUMN_NAME NOT IN ('id', 'username', 'password', 'email', 'nombre', 'rol', 'colegio_id', 'activo', 'created_at', 'updated_at')
ORDER BY ORDINAL_POSITION;

-- Verificar campos en preinscripciones
SELECT 'Campos adicionales en preinscripciones' as tabla,
       COLUMN_NAME,
       DATA_TYPE,
       IS_NULLABLE,
       COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'preinscripciones'
AND TABLE_SCHEMA = DATABASE()
AND COLUMN_NAME NOT IN ('id', 'nombre_estudiante', 'documento_estudiante', 'colegio_id', 'grado', 'nombre_acudiente', 'telefono_acudiente', 'email_acudiente', 'direccion', 'documentos', 'observaciones', 'estado', 'fecha_solicitud', 'fecha_revision', 'admin_revisor_id')
ORDER BY ORDINAL_POSITION;

-- Verificar todas las tablas que existen actualmente
SELECT 'Tablas en la base de datos' as tipo, TABLE_NAME as nombre
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_TYPE = 'BASE TABLE'
ORDER BY TABLE_NAME;