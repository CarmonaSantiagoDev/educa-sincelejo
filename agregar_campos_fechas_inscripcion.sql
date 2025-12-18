-- Agregar campos de fechas de inscripción a la tabla colegios
ALTER TABLE colegios 
ADD COLUMN fecha_inicio_inscripcion DATE NULL,
ADD COLUMN fecha_fin_inscripcion DATE NULL,
ADD COLUMN inscripciones_activas BOOLEAN DEFAULT TRUE;

-- Crear índice para optimizar consultas por fechas
CREATE INDEX idx_colegios_fechas_inscripcion ON colegios(fecha_inicio_inscripcion, fecha_fin_inscripcion, inscripciones_activas); 