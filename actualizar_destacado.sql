-- Script para agregar el campo 'destacado' a la tabla colegios
-- Ejecutar este script en la base de datos para actualizar la estructura

-- Agregar el campo destacado a la tabla colegios
ALTER TABLE `colegios` ADD COLUMN `destacado` TINYINT(1) DEFAULT 0 AFTER `imagen`;

-- Marcar algunos colegios como destacados (ejemplo)
UPDATE `colegios` SET `destacado` = 1 WHERE `id` IN (1, 2, 5);

-- Verificar que el campo se agregó correctamente
SELECT `id`, `nombre`, `destacado` FROM `colegios` ORDER BY `destacado` DESC, `nombre` ASC; 