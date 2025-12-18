-- Agregar campos de costos para colegios privados
ALTER TABLE `colegios` 
ADD COLUMN `valor_matricula` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Valor de la matrícula para colegios privados',
ADD COLUMN `costo_mensual` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Costo mensual para colegios privados';
 
-- Actualizar colegios existentes para que los campos no sean NULL
UPDATE `colegios` SET `valor_matricula` = NULL, `costo_mensual` = NULL WHERE `tipo` != 'privado'; 