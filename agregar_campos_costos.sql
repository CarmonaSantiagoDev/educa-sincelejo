-- Script para agregar campos de costos a la tabla colegios
-- Ejecutar este script en MySQL si los campos no existen

-- Verificar si el campo valor_matricula existe
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'colegios' 
     AND COLUMN_NAME = 'valor_matricula') = 0,
    'ALTER TABLE colegios ADD COLUMN valor_matricula DECIMAL(10,2) DEFAULT 0.00 COMMENT "Valor de la matrícula en pesos colombianos";',
    'SELECT "Campo valor_matricula ya existe" as mensaje;'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verificar si el campo costo_mensual existe
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'colegios' 
     AND COLUMN_NAME = 'costo_mensual') = 0,
    'ALTER TABLE colegios ADD COLUMN costo_mensual DECIMAL(10,2) DEFAULT 0.00 COMMENT "Costo mensual en pesos colombianos";',
    'SELECT "Campo costo_mensual ya existe" as mensaje;'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verificar si el campo fecha_inicio_inscripcion existe
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'colegios' 
     AND COLUMN_NAME = 'fecha_inicio_inscripcion') = 0,
    'ALTER TABLE colegios ADD COLUMN fecha_inicio_inscripcion DATE NULL COMMENT "Fecha de inicio de inscripciones";',
    'SELECT "Campo fecha_inicio_inscripcion ya existe" as mensaje;'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verificar si el campo fecha_fin_inscripcion existe
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'colegios' 
     AND COLUMN_NAME = 'fecha_fin_inscripcion') = 0,
    'ALTER TABLE colegios ADD COLUMN fecha_fin_inscripcion DATE NULL COMMENT "Fecha de fin de inscripciones";',
    'SELECT "Campo fecha_fin_inscripcion ya existe" as mensaje;'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verificar si el campo inscripciones_activas existe
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'colegios' 
     AND COLUMN_NAME = 'inscripciones_activas') = 0,
    'ALTER TABLE colegios ADD COLUMN inscripciones_activas BOOLEAN DEFAULT TRUE COMMENT "Indica si las inscripciones están activas";',
    'SELECT "Campo inscripciones_activas ya existe" as mensaje;'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Crear índices para mejorar el rendimiento
CREATE INDEX IF NOT EXISTS idx_inscripciones_fechas ON colegios(fecha_inicio_inscripcion, fecha_fin_inscripcion, inscripciones_activas);
CREATE INDEX IF NOT EXISTS idx_colegio_tipo ON colegios(tipo);
CREATE INDEX IF NOT EXISTS idx_colegio_activo ON colegios(activo);

-- Mostrar la estructura final de la tabla
DESCRIBE colegios; 