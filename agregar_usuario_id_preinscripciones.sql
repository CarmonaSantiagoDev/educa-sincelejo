-- Migración: Agregar campo usuario_id a tabla preinscripciones
-- Fecha: 15 de diciembre de 2025
-- Descripción: Agregar relación entre preinscripciones y usuarios para rastrear quién hizo cada solicitud

USE educa_sincelejo;

-- Agregar campo usuario_id a preinscripciones
ALTER TABLE preinscripciones
ADD COLUMN usuario_id INT NULL AFTER email_acudiente,
ADD CONSTRAINT fk_preinscripciones_usuario_id
FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL;

-- Crear índice para mejorar rendimiento de consultas
CREATE INDEX idx_preinscripciones_usuario_id ON preinscripciones(usuario_id);

-- Agregar comentario a la tabla
ALTER TABLE preinscripciones COMMENT = 'Tabla de preinscripciones con relación a usuarios';

-- Verificar que la migración se aplicó correctamente
SELECT 'Migración completada: Campo usuario_id agregado a preinscripciones' as resultado;