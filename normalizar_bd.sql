-- 1. Convertir tablas a InnoDB para soportar Foreign Keys
ALTER TABLE colegios ENGINE = InnoDB;
ALTER TABLE usuarios ENGINE = InnoDB;
ALTER TABLE cupos ENGINE = InnoDB;
ALTER TABLE calificaciones ENGINE = InnoDB;
ALTER TABLE agendamientos ENGINE = InnoDB;

-- 2. Modificaciones en tabla AGENDAMIENTOS
-- Intentar agregar la columna usuario_id (sin IF NOT EXISTS para compatibilidad)
-- Si falla porque existe, el script PHP lo ignorará.
ALTER TABLE agendamientos ADD COLUMN usuario_id INT DEFAULT NULL AFTER email_acudiente;

-- Actualizar usuario_id basado en el email existente
UPDATE agendamientos a
JOIN usuarios u ON a.email_acudiente = u.email
SET a.usuario_id = u.id
WHERE a.usuario_id IS NULL;

-- 3. Limpieza de datos huérfanos antes de constraint
DELETE FROM agendamientos WHERE colegio_id NOT IN (SELECT id FROM colegios);
DELETE FROM agendamientos WHERE admin_revisor_id IS NOT NULL AND admin_revisor_id NOT IN (SELECT id FROM usuarios);

-- 4. Agregar restricciones de Llave Foránea (Foreign Keys)
-- FK en agendamientos -> colegios
ALTER TABLE agendamientos
ADD CONSTRAINT fk_agendamientos_colegios
FOREIGN KEY (colegio_id) REFERENCES colegios(id)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- FK en agendamientos -> usuarios (acudiente)
ALTER TABLE agendamientos
ADD CONSTRAINT fk_agendamientos_usuarios
FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
ON DELETE SET NULL
ON UPDATE CASCADE;

-- FK en agendamientos -> usuarios (admin revisor)
ALTER TABLE agendamientos
ADD CONSTRAINT fk_agendamientos_admin
FOREIGN KEY (admin_revisor_id) REFERENCES usuarios(id)
ON DELETE SET NULL
ON UPDATE CASCADE;

-- 5. Modificaciones en tabla CALIFICACIONES
DELETE FROM calificaciones WHERE colegio_id NOT IN (SELECT id FROM colegios);

ALTER TABLE calificaciones
ADD CONSTRAINT fk_calificaciones_colegios
FOREIGN KEY (colegio_id) REFERENCES colegios(id)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- 6. Modificaciones en tabla CUPOS
DELETE FROM cupos WHERE colegio_id NOT IN (SELECT id FROM colegios);

ALTER TABLE cupos
ADD CONSTRAINT fk_cupos_colegios
FOREIGN KEY (colegio_id) REFERENCES colegios(id)
ON DELETE CASCADE
ON UPDATE CASCADE;
