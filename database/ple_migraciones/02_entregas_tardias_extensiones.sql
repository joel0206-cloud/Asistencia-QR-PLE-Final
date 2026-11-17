-- ============================================================================
-- PLATAFORMA DE LENGUAS EXTRANJERAS (PLE) - MIGRACIÓN 02
-- Archivo: database/ple_migraciones/02_entregas_tardias_extensiones.sql
-- Descripción: Añade soporte para entregas fuera de tiempo (`permite_entrega_tardia`)
--              y tabla de extensiones individuales por alumno (`extensiones_tarea`).
-- ============================================================================

SET NAMES utf8mb4;
START TRANSACTION;

-- 1. Añadir columna `permite_entrega_tardia` a la tabla de tareas (`actividades`)
ALTER TABLE `actividades`
  ADD COLUMN `permite_entrega_tardia` TINYINT(1) NOT NULL DEFAULT 0 AFTER `fecha_limite`;

-- 2. Crear tabla `extensiones_tarea` para prórrogas individuales por alumno
CREATE TABLE IF NOT EXISTS `extensiones_tarea` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_tarea` INT UNSIGNED NOT NULL,
  `matricula_alumno` VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nueva_fecha_limite` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_extension_tarea_alumno` (`id_tarea`, `matricula_alumno`),
  KEY `idx_extension_matricula` (`matricula_alumno`),
  CONSTRAINT `fk_extensiones_tarea_actividad`
    FOREIGN KEY (`id_tarea`)
    REFERENCES `actividades` (`actividad_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_extensiones_tarea_alumno`
    FOREIGN KEY (`matricula_alumno`)
    REFERENCES `alumnos` (`matricula`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
