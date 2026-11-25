-- ASISTENCIA QR - Migración de sincronización de esquema (Roles, Alumnos y Horarios en Asignaciones Docente)
-- Archivo: database/migrations/20261116_sincronizar_esquema_horarios_y_roles_up.sql
-- Propósito: Alinear instalaciones basadas en database/control_asistencia_ingles.sql con el esquema real activo.
-- Es idempotente y NO elimina ni sobrescribe datos existentes.

-- 1. Asegurar roles Alumno (3) y Jefatura (4) en el catálogo de roles
INSERT IGNORE INTO `roles` (`id_rol`, `nombre`) VALUES
(1, 'Coordinador'),
(2, 'Docente'),
(3, 'Alumno'),
(4, 'Jefatura');

-- 2. Procedimiento idempotente para agregar columnas faltantes en alumnos y asignaciones_docente
DELIMITER //
CREATE PROCEDURE sincronizar_esquema_asistencia_qr_1_1()
BEGIN
    -- 2.1 Columnas de contacto y activación en tabla alumnos
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'alumnos' AND COLUMN_NAME = 'correo_institucional'
    ) THEN
        ALTER TABLE `alumnos`
            ADD COLUMN `correo_institucional` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER `apellido_materno`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'alumnos' AND COLUMN_NAME = 'telefono'
    ) THEN
        ALTER TABLE `alumnos`
            ADD COLUMN `telefono` VARCHAR(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' AFTER `correo_institucional`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'alumnos' AND COLUMN_NAME = 'contrasena'
    ) THEN
        ALTER TABLE `alumnos`
            ADD COLUMN `contrasena` VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0' AFTER `estado`;
    END IF;

    -- 2.2 Columnas de horario en tabla asignaciones_docente
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'asignaciones_docente' AND COLUMN_NAME = 'dias_semana'
    ) THEN
        ALTER TABLE `asignaciones_docente`
            ADD COLUMN `dias_semana` VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `id_periodo`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'asignaciones_docente' AND COLUMN_NAME = 'hora_inicio'
    ) THEN
        ALTER TABLE `asignaciones_docente`
            ADD COLUMN `hora_inicio` TIME DEFAULT NULL AFTER `dias_semana`;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'asignaciones_docente' AND COLUMN_NAME = 'hora_fin'
    ) THEN
        ALTER TABLE `asignaciones_docente`
            ADD COLUMN `hora_fin` TIME DEFAULT NULL AFTER `hora_inicio`;
    END IF;
END //
DELIMITER ;

CALL sincronizar_esquema_asistencia_qr_1_1();
DROP PROCEDURE IF EXISTS sincronizar_esquema_asistencia_qr_1_1;
