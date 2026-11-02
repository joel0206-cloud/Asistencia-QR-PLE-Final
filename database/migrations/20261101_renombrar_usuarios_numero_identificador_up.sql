-- ASISTENCIA QR - Migración UP: Renombrar usuarios.numero_docente a usuarios.numero_identificador
-- Archivo: database/migrations/20261101_renombrar_usuarios_numero_identificador_up.sql

DELIMITER //
CREATE PROCEDURE prevalidar_migracion_numero_identificador_up()
BEGIN
    DECLARE col_usuarios INT;
    DECLARE fk_asig_valida INT;
    DECLARE fk_asist_valida INT;

    -- 1. Validar columna numero_docente en usuarios
    SELECT COUNT(*) INTO col_usuarios
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'usuarios'
       AND COLUMN_NAME = 'numero_docente';

    IF col_usuarios = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: usuarios.numero_docente no existe.';
    END IF;

    -- 2. Validar tabla, columna y reglas exactas (RESTRICT/CASCADE) de fk_asig_docente_usuario
    SELECT COUNT(*) INTO fk_asig_valida
      FROM information_schema.REFERENTIAL_CONSTRAINTS rc
      JOIN information_schema.KEY_COLUMN_USAGE kcu
        ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
       AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
     WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
       AND rc.CONSTRAINT_NAME = 'fk_asig_docente_usuario'
       AND rc.TABLE_NAME = 'asignaciones_docente'
       AND rc.REFERENCED_TABLE_NAME = 'usuarios'
       AND rc.DELETE_RULE = 'RESTRICT'
       AND rc.UPDATE_RULE = 'CASCADE'
       AND kcu.COLUMN_NAME = 'numero_docente'
       AND kcu.REFERENCED_COLUMN_NAME = 'numero_docente';

    IF fk_asig_valida = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: fk_asig_docente_usuario no cumple tabla, col o RESTRICT/CASCADE.';
    END IF;

    -- 3. Validar tabla, columna y reglas exactas (RESTRICT/CASCADE) de fk_asistencia_usuario
    SELECT COUNT(*) INTO fk_asist_valida
      FROM information_schema.REFERENTIAL_CONSTRAINTS rc
      JOIN information_schema.KEY_COLUMN_USAGE kcu
        ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
       AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
     WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
       AND rc.CONSTRAINT_NAME = 'fk_asistencia_usuario'
       AND rc.TABLE_NAME = 'asistencias'
       AND rc.REFERENCED_TABLE_NAME = 'usuarios'
       AND rc.DELETE_RULE = 'RESTRICT'
       AND rc.UPDATE_RULE = 'CASCADE'
       AND kcu.COLUMN_NAME = 'numero_docente_registro'
       AND kcu.REFERENCED_COLUMN_NAME = 'numero_docente';

    IF fk_asist_valida = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Error: fk_asistencia_usuario no cumple tabla, col o RESTRICT/CASCADE.';
    END IF;
END //
DELIMITER ;

CALL prevalidar_migracion_numero_identificador_up();
DROP PROCEDURE IF EXISTS prevalidar_migracion_numero_identificador_up;

-- Operaciones ALTER TABLE secuenciales
ALTER TABLE asignaciones_docente 
    DROP FOREIGN KEY fk_asig_docente_usuario;

ALTER TABLE asistencias 
    DROP FOREIGN KEY fk_asistencia_usuario;

ALTER TABLE usuarios 
    CHANGE COLUMN numero_docente numero_identificador VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;

ALTER TABLE asignaciones_docente 
    ADD CONSTRAINT fk_asig_docente_usuario 
    FOREIGN KEY (numero_docente) REFERENCES usuarios (numero_identificador) 
    ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE asistencias 
    ADD CONSTRAINT fk_asistencia_usuario 
    FOREIGN KEY (numero_docente_registro) REFERENCES usuarios (numero_identificador) 
    ON DELETE RESTRICT ON UPDATE CASCADE;

