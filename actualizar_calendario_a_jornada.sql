-- Script para cambiar el campo calendario por jornada con opciones Mañana/Tarde
-- Ejecutar este script en la base de datos

-- 1. Agregar nueva columna jornada_simple
ALTER TABLE colegios ADD COLUMN jornada_simple ENUM('mañana', 'tarde') NULL AFTER calendario;

-- 2. Migrar datos existentes de calendario a jornada_simple
-- A = mañana, B = tarde
UPDATE colegios SET jornada_simple = 'mañana' WHERE calendario = 'A';
UPDATE colegios SET jornada_simple = 'tarde' WHERE calendario = 'B';

-- 3. Eliminar la columna calendario
ALTER TABLE colegios DROP COLUMN calendario;

-- 4. Renombrar jornada_simple a calendario (para mantener compatibilidad con el código existente)
ALTER TABLE colegios CHANGE COLUMN jornada_simple calendario ENUM('mañana', 'tarde') NOT NULL;
