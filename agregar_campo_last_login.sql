-- Agregar campo last_login a la tabla usuarios
-- Este script actualiza la estructura de la tabla para incluir el seguimiento del último inicio de sesión

ALTER TABLE usuarios ADD COLUMN last_login TIMESTAMP NULL AFTER updated_at;

-- Actualizar registros existentes con una fecha por defecto (opcional)
-- UPDATE usuarios SET last_login = NOW() WHERE last_login IS NULL;

-- Crear índice para optimizar consultas de último login
CREATE INDEX idx_usuarios_last_login ON usuarios(last_login);

-- Verificar que el campo se agregó correctamente
DESCRIBE usuarios;