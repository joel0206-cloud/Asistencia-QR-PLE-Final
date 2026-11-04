-- ============================================================================
-- PLATAFORMA DE LENGUAS EXTRANJERAS (PLE) - MIGRACIÓN 01
-- Archivo: database/ple_migraciones/01_esquema_ple.sql
-- Base de datos destino: control_asistencia_ingles
-- Descripción: Creación no invasiva de las 6 tablas operativas de la PLE
--              (temas, actividades, material, entregas, calificaciones, registros)
--              ancladas mediante llaves foráneas a `asignaciones_docente`
--              y `alumnos` del sistema base Asistencia-QR.
-- ============================================================================

SET NAMES utf8mb4;
START TRANSACTION;

-- ----------------------------------------------------------------------------
-- 1. Tabla: `temas`
-- Pivote: Se reemplaza `curso_id` y `usuario_id` por `id_asignacion_docente`,
-- el cual vincula el tema directamente con el curso (grupo, nivel, periodo)
-- y su docente titular en `asignaciones_docente`.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `temas` (
  `tema_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_asignacion_docente` int UNSIGNED NOT NULL,
  `titulo` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orden` int NOT NULL DEFAULT 1,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`tema_id`),
  KEY `idx_temas_asignacion_orden` (`id_asignacion_docente`, `orden`, `activo`),
  CONSTRAINT `fk_temas_asignacion_docente`
    FOREIGN KEY (`id_asignacion_docente`)
    REFERENCES `asignaciones_docente` (`id_asignacion_docente`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabla: `actividades`
-- Se crea antes que `material` porque un material puede adjuntarse opcionalmente
-- a una actividad específica (`actividad_id`).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `actividades` (
  `actividad_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `tema_id` int UNSIGNED NOT NULL,
  `titulo` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ponderacion` decimal(5,2) NOT NULL,
  `fecha_publicacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_limite` datetime NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`actividad_id`),
  KEY `idx_actividades_tema_activo` (`tema_id`, `activo`),
  CONSTRAINT `fk_actividades_tema`
    FOREIGN KEY (`tema_id`)
    REFERENCES `temas` (`tema_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabla: `material`
-- Relacionada obligatoriamente a un `tema_id` (relación "Complementa") y
-- opcionalmente a una `actividad_id` (relación "Adjunta", cardinalidad 0..1).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `material` (
  `material_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `tema_id` int UNSIGNED NOT NULL,
  `actividad_id` int UNSIGNED DEFAULT NULL,
  `nombre_archivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruta` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_archivo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `comentario` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_subida` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`material_id`),
  KEY `idx_material_tema_activo` (`tema_id`, `activo`),
  KEY `idx_material_actividad` (`actividad_id`),
  CONSTRAINT `fk_material_tema`
    FOREIGN KEY (`tema_id`)
    REFERENCES `temas` (`tema_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_material_actividad`
    FOREIGN KEY (`actividad_id`)
    REFERENCES `actividades` (`actividad_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabla: `entregas`
-- Pivote: Se reemplaza `usuario_id` por `matricula` (varchar(30)) anclada a la
-- tabla `alumnos` del sistema base. Usa `tardio` según el diagrama definitivo.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `entregas` (
  `entrega_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `actividad_id` int UNSIGNED NOT NULL,
  `matricula` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `archivos_ruta` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_entrega` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_anulacion` datetime DEFAULT NULL,
  `tardio` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`entrega_id`),
  KEY `idx_entregas_actividad_alumno` (`actividad_id`, `matricula`, `activo`),
  KEY `fk_entregas_alumno` (`matricula`),
  CONSTRAINT `fk_entregas_actividad`
    FOREIGN KEY (`actividad_id`)
    REFERENCES `actividades` (`actividad_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_entregas_alumno`
    FOREIGN KEY (`matricula`)
    REFERENCES `alumnos` (`matricula`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabla: `calificaciones`
-- Pivote: Se reemplaza `usuario_id` por `matricula` (varchar(30)) anclada a la
-- tabla `alumnos` y vinculada a la entrega evaluada (`entrega_id`).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `calificaciones` (
  `calificacion_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `entrega_id` int UNSIGNED NOT NULL,
  `matricula` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nota` decimal(5,2) NOT NULL,
  `comentario` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_calificacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`calificacion_id`),
  UNIQUE KEY `uq_calificacion_entrega_activa` (`entrega_id`, `activo`),
  KEY `fk_calificaciones_alumno` (`matricula`),
  CONSTRAINT `fk_calificaciones_entrega`
    FOREIGN KEY (`entrega_id`)
    REFERENCES `entregas` (`entrega_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_calificaciones_alumno`
    FOREIGN KEY (`matricula`)
    REFERENCES `alumnos` (`matricula`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabla: `registros`
-- Bitácora inmutable de auditoría de cambios en calificaciones.
-- No incluye columna `activo` (soft-delete) por tratarse de un historial de
-- auditoría inalterable.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `registros` (
  `registro_id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `calificacion_id` int UNSIGNED NOT NULL,
  `nota_anterior` decimal(5,2) NOT NULL,
  `nota_nueva` decimal(5,2) NOT NULL,
  `comentario_anterior` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comentario_nuevo` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_modificacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`registro_id`),
  KEY `idx_registros_calificacion_fecha` (`calificacion_id`, `fecha_modificacion`),
  CONSTRAINT `fk_registros_calificacion`
    FOREIGN KEY (`calificacion_id`)
    REFERENCES `calificaciones` (`calificacion_id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
