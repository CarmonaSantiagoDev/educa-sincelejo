-- Script para agregar el campo agendamientos_activos a la tabla colegios
-- Este campo controla si un colegio puede recibir agendamientos o no

-- Agregar el campo agendamientos_activos (por defecto habilitado)
ALTER TABLE colegios ADD COLUMN agendamientos_activos BOOLEAN DEFAULT TRUE;

-- Actualizar colegios existentes para que tengan agendamientos habilitados por defecto
UPDATE colegios SET agendamientos_activos = TRUE WHERE agendamientos_activos IS NULL;

-- Crear un índice para mejorar el rendimiento de las consultas
CREATE INDEX idx_colegios_agendamientos_activos ON colegios(agendamientos_activos);

-- Verificar que el campo se agregó correctamente
SELECT id, nombre, agendamientos_activos FROM colegios LIMIT 5;
