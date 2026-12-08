-- ============================================================================
-- ASISTENCIA QR + Plataforma de Lenguas Extranjeras (PLE) - CLE ITSJC
-- Script único oficial de instalación limpia
-- Generado a partir de la estructura verificada de `plataforma_asistencia_ple_ingles`
-- Fecha: 2026-12-08 12:34:13
-- Compatible con MySQL 8.0+ y MariaDB 10.6+
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET time_zone = "-06:00";
SET FOREIGN_KEY_CHECKS = 0;

START TRANSACTION;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `actividades`
-- ----------------------------------------------------------------------------
CREATE TABLE `actividades` (
  `actividad_id` int unsigned NOT NULL AUTO_INCREMENT,
  `tema_id` int unsigned NOT NULL,
  `titulo` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `tipo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ponderacion` decimal(5,2) NOT NULL,
  `fecha_publicacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_limite` datetime NOT NULL,
  `permite_entrega_tardia` tinyint(1) NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`actividad_id`),
  KEY `idx_actividades_tema_activo` (`tema_id`,`activo`),
  CONSTRAINT `fk_actividades_tema` FOREIGN KEY (`tema_id`) REFERENCES `temas` (`tema_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `alumnos`
-- ----------------------------------------------------------------------------
CREATE TABLE `alumnos` (
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_paterno` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_materno` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo_institucional` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semestre_actual` tinyint unsigned NOT NULL,
  `grupo_academico` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_grupo_academico` int unsigned DEFAULT NULL,
  `id_carrera` int unsigned NOT NULL,
  `sede_modalidad` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `imagen_alumno` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `contrasena` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`matricula`),
  UNIQUE KEY `telefono` (`matricula`),
  KEY `fk_alumnos_carrera` (`id_carrera`),
  KEY `fk_alumnos_grupo_academico` (`id_grupo_academico`),
  CONSTRAINT `fk_alumnos_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_alumnos_grupo_academico` FOREIGN KEY (`id_grupo_academico`) REFERENCES `grupos_academicos` (`id_grupo_academico`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `alumnos_grupos_respaldo_historico`
-- ----------------------------------------------------------------------------
CREATE TABLE `alumnos_grupos_respaldo_historico` (
  `id_respaldo` int unsigned NOT NULL AUTO_INCREMENT,
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_carrera_original` int unsigned DEFAULT NULL,
  `semestre_original` tinyint unsigned DEFAULT NULL,
  `grupo_academico_original` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sede_modalidad_original` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_respaldo` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_respaldo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `asignaciones_alumno`
-- ----------------------------------------------------------------------------
CREATE TABLE `asignaciones_alumno` (
  `id_asignacion_alumno` int unsigned NOT NULL AUTO_INCREMENT,
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_grupo` int unsigned NOT NULL,
  `id_periodo` int unsigned NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date DEFAULT NULL,
  `asignacion_activa` tinyint GENERATED ALWAYS AS ((case when (`fecha_fin` is null) then 1 else NULL end)) STORED,
  PRIMARY KEY (`id_asignacion_alumno`),
  UNIQUE KEY `uq_alumno_periodo_asignacion_activa` (`matricula`,`id_periodo`,`asignacion_activa`),
  KEY `fk_asig_alumno_periodo` (`id_periodo`),
  KEY `idx_asig_alumno_activa` (`matricula`,`fecha_fin`),
  KEY `idx_asig_alumno_grupo_periodo` (`id_grupo`,`id_periodo`),
  CONSTRAINT `fk_asig_alumno_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupos` (`id_grupo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_asig_alumno_matricula` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_asig_alumno_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodos_escolares` (`id_periodo`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `asignaciones_docente`
-- ----------------------------------------------------------------------------
CREATE TABLE `asignaciones_docente` (
  `id_asignacion_docente` int unsigned NOT NULL AUTO_INCREMENT,
  `numero_docente` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_grupo` int unsigned NOT NULL,
  `id_periodo` int unsigned NOT NULL,
  `dias_semana` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL,
  `estado` enum('Activa','Inactiva') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activa',
  `asignacion_activa` tinyint GENERATED ALWAYS AS ((case when (`estado` = _utf8mb4'Activa') then 1 else NULL end)) STORED,
  `fecha_asignacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_asignacion_docente`),
  UNIQUE KEY `uq_grupo_periodo_docente_activo` (`id_grupo`,`id_periodo`,`asignacion_activa`),
  KEY `fk_asig_docente_periodo` (`id_periodo`),
  KEY `idx_asig_docente_usuario` (`numero_docente`),
  KEY `idx_asig_docente_grupo_periodo` (`id_grupo`,`id_periodo`,`estado`),
  CONSTRAINT `fk_asig_docente_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupos` (`id_grupo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_asig_docente_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodos_escolares` (`id_periodo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_asig_docente_usuario` FOREIGN KEY (`numero_docente`) REFERENCES `usuarios` (`numero_identificador`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `asistencias`
-- ----------------------------------------------------------------------------
CREATE TABLE `asistencias` (
  `id_asistencia` int unsigned NOT NULL AUTO_INCREMENT,
  `id_sesion` int unsigned NOT NULL,
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado_asistencia` enum('Asistencia','Retardo','Falta','Permiso') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_hora_escaneo` datetime DEFAULT NULL,
  `metodo_registro` enum('QR','Manual','Sistema') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_docente_registro` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_asistencia`),
  UNIQUE KEY `uq_asistencia_sesion_alumno` (`id_sesion`,`matricula`),
  KEY `idx_asistencia_estado` (`estado_asistencia`),
  KEY `idx_asistencia_matricula` (`matricula`),
  KEY `idx_asistencia_fecha_escaneo` (`fecha_hora_escaneo`),
  KEY `fk_asistencia_usuario` (`numero_docente_registro`),
  CONSTRAINT `fk_asistencia_alumno` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_asistencia_sesion` FOREIGN KEY (`id_sesion`) REFERENCES `sesiones_asistencia` (`id_sesion`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_asistencia_usuario` FOREIGN KEY (`numero_docente_registro`) REFERENCES `usuarios` (`numero_identificador`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `calificaciones`
-- ----------------------------------------------------------------------------
CREATE TABLE `calificaciones` (
  `calificacion_id` int unsigned NOT NULL AUTO_INCREMENT,
  `entrega_id` int unsigned NOT NULL,
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nota` decimal(5,2) NOT NULL,
  `comentario` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `fecha_calificacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`calificacion_id`),
  UNIQUE KEY `uq_calificacion_entrega_activa` (`entrega_id`,`activo`),
  KEY `fk_calificaciones_alumno` (`matricula`),
  CONSTRAINT `fk_calificaciones_alumno` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_calificaciones_entrega` FOREIGN KEY (`entrega_id`) REFERENCES `entregas` (`entrega_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `carreras`
-- ----------------------------------------------------------------------------
CREATE TABLE `carreras` (
  `id_carrera` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo_terminacion` char(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id_carrera`),
  UNIQUE KEY `nombre` (`nombre`),
  UNIQUE KEY `codigo_terminacion` (`codigo_terminacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `catalogo_periodo_niveles`
-- ----------------------------------------------------------------------------
CREATE TABLE `catalogo_periodo_niveles` (
  `id_catalogo_nivel` int unsigned NOT NULL AUTO_INCREMENT,
  `id_plantilla` int unsigned NOT NULL,
  `id_nivel` int unsigned NOT NULL,
  `numero_modulo` tinyint unsigned NOT NULL COMMENT 'Módulo seriado 1..10 del CLE',
  `semestre_sugerido` tinyint unsigned NOT NULL COMMENT 'Semestre regular sugerido (2..6); permite recursamiento de semestres avanzados',
  PRIMARY KEY (`id_catalogo_nivel`),
  UNIQUE KEY `uq_cat_plantilla_nivel` (`id_plantilla`,`id_nivel`),
  KEY `idx_cpn_nivel` (`id_nivel`),
  CONSTRAINT `fk_cpn_nivel` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id_nivel`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cpn_plantilla` FOREIGN KEY (`id_plantilla`) REFERENCES `catalogo_periodos_cle` (`id_plantilla`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `catalogo_periodos_cle`
-- ----------------------------------------------------------------------------
CREATE TABLE `catalogo_periodos_cle` (
  `id_plantilla` int unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_bloque` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ciclo_semestral` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Semestre Par o Semestre Impar',
  `mes_inicio` tinyint unsigned NOT NULL,
  `dia_inicio` tinyint unsigned NOT NULL DEFAULT '1',
  `mes_fin` tinyint unsigned NOT NULL,
  `dia_fin` tinyint unsigned NOT NULL DEFAULT '30',
  `orden_anual` tinyint unsigned NOT NULL DEFAULT '1',
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id_plantilla`),
  UNIQUE KEY `uq_catalogo_periodos_cle_clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `entregas`
-- ----------------------------------------------------------------------------
CREATE TABLE `entregas` (
  `entrega_id` int unsigned NOT NULL AUTO_INCREMENT,
  `actividad_id` int unsigned NOT NULL,
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `archivos_ruta` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_entrega` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_anulacion` datetime DEFAULT NULL,
  `tardio` tinyint(1) NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`entrega_id`),
  KEY `idx_entregas_actividad_alumno` (`actividad_id`,`matricula`,`activo`),
  KEY `fk_entregas_alumno` (`matricula`),
  CONSTRAINT `fk_entregas_actividad` FOREIGN KEY (`actividad_id`) REFERENCES `actividades` (`actividad_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_entregas_alumno` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `extensiones_tarea`
-- ----------------------------------------------------------------------------
CREATE TABLE `extensiones_tarea` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_tarea` int unsigned NOT NULL,
  `matricula_alumno` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nueva_fecha_limite` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_extension_tarea_alumno` (`id_tarea`,`matricula_alumno`),
  KEY `idx_extension_matricula` (`matricula_alumno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `grupos`
-- ----------------------------------------------------------------------------
CREATE TABLE `grupos` (
  `id_grupo` int unsigned NOT NULL AUTO_INCREMENT,
  `id_nivel` int unsigned NOT NULL,
  `nombre_grupo` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id_grupo`),
  UNIQUE KEY `uq_grupo_nivel_nombre` (`id_nivel`,`nombre_grupo`),
  CONSTRAINT `fk_grupos_nivel` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id_nivel`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `grupos_academicos`
-- ----------------------------------------------------------------------------
CREATE TABLE `grupos_academicos` (
  `id_grupo_academico` int unsigned NOT NULL AUTO_INCREMENT,
  `id_carrera` int unsigned NOT NULL,
  `semestre` tinyint unsigned NOT NULL,
  `sede` enum('A','C','E') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'A=Escolarizado (Carranza), C=Sayula, E=Matías',
  `codigo` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Código canónico [Semestre][Terminación]-[Sede], ej: 202-A',
  `nombre_descriptivo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_grupo_academico`),
  UNIQUE KEY `uq_ga_codigo` (`codigo`),
  KEY `idx_ga_carrera_estado` (`id_carrera`,`estado`),
  CONSTRAINT `fk_ga_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `material`
-- ----------------------------------------------------------------------------
CREATE TABLE `material` (
  `material_id` int unsigned NOT NULL AUTO_INCREMENT,
  `tema_id` int unsigned NOT NULL,
  `actividad_id` int unsigned DEFAULT NULL,
  `nombre_archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruta` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_archivo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `comentario` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `fecha_subida` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`material_id`),
  KEY `idx_material_tema_activo` (`tema_id`,`activo`),
  KEY `idx_material_actividad` (`actividad_id`),
  CONSTRAINT `fk_material_actividad` FOREIGN KEY (`actividad_id`) REFERENCES `actividades` (`actividad_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_material_tema` FOREIGN KEY (`tema_id`) REFERENCES `temas` (`tema_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `niveles`
-- ----------------------------------------------------------------------------
CREATE TABLE `niveles` (
  `id_nivel` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre_level` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id_nivel`),
  UNIQUE KEY `codigo_nivel` (`nombre_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `periodo_escolar_niveles`
-- ----------------------------------------------------------------------------
CREATE TABLE `periodo_escolar_niveles` (
  `id_periodo_nivel` int unsigned NOT NULL AUTO_INCREMENT,
  `id_periodo` int unsigned NOT NULL,
  `id_nivel` int unsigned NOT NULL,
  `semestre_sugerido` tinyint unsigned DEFAULT NULL COMMENT 'Semestre regular sugerido (informativo; alumnos de semestres avanzados pueden recursar)',
  PRIMARY KEY (`id_periodo_nivel`),
  UNIQUE KEY `uq_periodo_escolar_nivel` (`id_periodo`,`id_nivel`),
  KEY `idx_pen_nivel` (`id_nivel`),
  CONSTRAINT `fk_pen_nivel` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id_nivel`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pen_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodos_escolares` (`id_periodo`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `periodos_escolares`
-- ----------------------------------------------------------------------------
CREATE TABLE `periodos_escolares` (
  `id_periodo` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `estado` enum('Activo','Pausado','Cerrado') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `id_plantilla_cle` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id_periodo`),
  UNIQUE KEY `nombre` (`nombre`),
  KEY `fk_pe_plantilla_cle` (`id_plantilla_cle`),
  CONSTRAINT `fk_pe_plantilla_cle` FOREIGN KEY (`id_plantilla_cle`) REFERENCES `catalogo_periodos_cle` (`id_plantilla`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `registros`
-- ----------------------------------------------------------------------------
CREATE TABLE `registros` (
  `registro_id` int unsigned NOT NULL AUTO_INCREMENT,
  `calificacion_id` int unsigned NOT NULL,
  `nota_anterior` decimal(5,2) NOT NULL,
  `nota_nueva` decimal(5,2) NOT NULL,
  `comentario_anterior` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `comentario_nuevo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `fecha_modificacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`registro_id`),
  KEY `idx_registros_calificacion_fecha` (`calificacion_id`,`fecha_modificacion`),
  CONSTRAINT `fk_registros_calificacion` FOREIGN KEY (`calificacion_id`) REFERENCES `calificaciones` (`calificacion_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `roles`
-- ----------------------------------------------------------------------------
CREATE TABLE `roles` (
  `id_rol` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `sesiones_asistencia`
-- ----------------------------------------------------------------------------
CREATE TABLE `sesiones_asistencia` (
  `id_sesion` int unsigned NOT NULL AUTO_INCREMENT,
  `id_asignacion_docente` int unsigned NOT NULL,
  `fecha_hora_inicio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_hora_fin` datetime DEFAULT NULL,
  `estado` enum('Iniciada','Finalizada') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Iniciada',
  PRIMARY KEY (`id_sesion`),
  KEY `idx_sesion_asignacion_fecha` (`id_asignacion_docente`,`fecha_hora_inicio`),
  CONSTRAINT `fk_sesion_asignacion_docente` FOREIGN KEY (`id_asignacion_docente`) REFERENCES `asignaciones_docente` (`id_asignacion_docente`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `temas`
-- ----------------------------------------------------------------------------
CREATE TABLE `temas` (
  `tema_id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_asignacion_docente` int unsigned NOT NULL,
  `titulo` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `orden` int NOT NULL DEFAULT '1',
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`tema_id`),
  KEY `idx_temas_asignacion_orden` (`id_asignacion_docente`,`orden`,`activo`),
  CONSTRAINT `fk_temas_asignacion_docente` FOREIGN KEY (`id_asignacion_docente`) REFERENCES `asignaciones_docente` (`id_asignacion_docente`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Estructura de tabla para `usuarios`
-- ----------------------------------------------------------------------------
CREATE TABLE `usuarios` (
  `numero_identificador` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_rol` int unsigned NOT NULL,
  `nombre` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_paterno` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_materno` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo_institucional` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contrasena_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contrasena_visible` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`numero_identificador`),
  UNIQUE KEY `correo_institucional` (`correo_institucional`),
  KEY `fk_usuarios_rol` (`id_rol`),
  CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Datos esenciales de catálogos institucionales
-- ============================================================================

-- Catálogo `roles` (4 registros)
INSERT INTO `roles` (`id_rol`, `nombre`) VALUES
(1, 'Coordinador'),
(2, 'Docente'),
(3, 'Alumno'),
(4, 'Jefatura');

-- Catálogo `niveles` (10 registros)
INSERT INTO `niveles` (`id_nivel`, `nombre_level`, `estado`) VALUES
(1, 'A1-1', 'Activo'),
(2, 'A1-2', 'Activo'),
(3, 'A1-3', 'Activo'),
(4, 'A2-4', 'Activo'),
(5, 'A2-5', 'Activo'),
(6, 'B1-1', 'Activo'),
(7, 'B1-2', 'Activo'),
(8, 'B1-3', 'Activo'),
(9, 'B1-4', 'Activo'),
(10, 'B1-5', 'Activo');

-- Catálogo `carreras` (5 registros)
INSERT INTO `carreras` (`id_carrera`, `nombre`, `codigo_terminacion`, `estado`) VALUES
(1, 'Ingenieria En Sistemas Computacionales', '02', 'Activo'),
(2, 'Ingenieria En Gestion Empresarial', '03', 'Activo'),
(3, 'Licenciatura en Medicina Veterinaria y Zootecnia', NULL, 'Activo'),
(4, 'Ingenieria Forestal', '04', 'Activo'),
(5, 'Ingenieria En Agronomia', '05', 'Activo');

-- Catálogo `catalogo_periodos_cle` (4 registros)
INSERT INTO `catalogo_periodos_cle` (`id_plantilla`, `clave`, `nombre_bloque`, `ciclo_semestral`, `mes_inicio`, `dia_inicio`, `mes_fin`, `dia_fin`, `orden_anual`, `estado`) VALUES
(1, 'FEB_ABR', 'FEBRERO - ABRIL', 'Semestre Par (Feb - Jul)', 2, 1, 4, 30, 1, 'Activo'),
(2, 'MAY_JUL', 'MAYO - JULIO', 'Semestre Par (Feb - Jul)', 5, 1, 7, 31, 2, 'Activo'),
(3, 'AGO_OCT', 'AGOSTO - OCTUBRE', 'Semestre Impar (Ago - Dic)', 8, 1, 10, 15, 3, 'Activo'),
(4, 'OCT_DIC', 'OCTUBRE - DICIEMBRE', 'Semestre Impar (Ago - Dic)', 10, 16, 12, 20, 4, 'Activo');

-- Catálogo `catalogo_periodo_niveles` (10 registros)
INSERT INTO `catalogo_periodo_niveles` (`id_catalogo_nivel`, `id_plantilla`, `id_nivel`, `numero_modulo`, `semestre_sugerido`) VALUES
(1, 1, 1, 1, 2),
(2, 1, 5, 5, 4),
(3, 1, 9, 9, 6),
(4, 2, 2, 2, 2),
(5, 2, 6, 6, 4),
(6, 2, 10, 10, 6),
(7, 3, 3, 3, 3),
(8, 3, 7, 7, 5),
(9, 4, 4, 4, 3),
(10, 4, 8, 8, 5);

-- Catálogo `grupos_academicos` (108 registros)
INSERT INTO `grupos_academicos` (`id_grupo_academico`, `id_carrera`, `semestre`, `sede`, `codigo`, `nombre_descriptivo`, `estado`, `fecha_creacion`) VALUES
(1, 1, 1, 'A', '102-A', '102-A ISC Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(2, 1, 1, 'C', '102-C', '102-C ISC Sayula', 'Activo', '2026-11-22 13:44:24'),
(3, 1, 1, 'E', '102-E', '102-E ISC Matías', 'Activo', '2026-11-22 13:44:24'),
(4, 1, 2, 'A', '202-A', '202-A ISC Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(5, 1, 2, 'C', '202-C', '202-C ISC Sayula', 'Activo', '2026-11-22 13:44:24'),
(6, 1, 2, 'E', '202-E', '202-E ISC Matías', 'Activo', '2026-11-22 13:44:24'),
(7, 1, 3, 'A', '302-A', '302-A ISC Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(8, 1, 3, 'C', '302-C', '302-C ISC Sayula', 'Activo', '2026-11-22 13:44:24'),
(9, 1, 3, 'E', '302-E', '302-E ISC Matías', 'Activo', '2026-11-22 13:44:24'),
(10, 1, 4, 'A', '402-A', '402-A ISC Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(11, 1, 4, 'C', '402-C', '402-C ISC Sayula', 'Activo', '2026-11-22 13:44:24'),
(12, 1, 4, 'E', '402-E', '402-E ISC Matías', 'Activo', '2026-11-22 13:44:24'),
(13, 1, 5, 'A', '502-A', '502-A ISC Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(14, 1, 5, 'C', '502-C', '502-C ISC Sayula', 'Activo', '2026-11-22 13:44:24'),
(15, 1, 5, 'E', '502-E', '502-E ISC Matías', 'Activo', '2026-11-22 13:44:24'),
(16, 1, 6, 'A', '602-A', '602-A ISC Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(17, 1, 6, 'C', '602-C', '602-C ISC Sayula', 'Activo', '2026-11-22 13:44:24'),
(18, 1, 6, 'E', '602-E', '602-E ISC Matías', 'Activo', '2026-11-22 13:44:24'),
(19, 1, 7, 'A', '702-A', '702-A ISC Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(20, 1, 7, 'C', '702-C', '702-C ISC Sayula', 'Activo', '2026-11-22 13:44:24'),
(21, 1, 7, 'E', '702-E', '702-E ISC Matías', 'Activo', '2026-11-22 13:44:24'),
(22, 1, 8, 'A', '802-A', '802-A ISC Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(23, 1, 8, 'C', '802-C', '802-C ISC Sayula', 'Activo', '2026-11-22 13:44:24'),
(24, 1, 8, 'E', '802-E', '802-E ISC Matías', 'Activo', '2026-11-22 13:44:24'),
(25, 1, 9, 'A', '902-A', '902-A ISC Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(26, 1, 9, 'C', '902-C', '902-C ISC Sayula', 'Activo', '2026-11-22 13:44:24'),
(27, 1, 9, 'E', '902-E', '902-E ISC Matías', 'Activo', '2026-11-22 13:44:24'),
(28, 2, 1, 'A', '103-A', '103-A IGEM Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(29, 2, 1, 'C', '103-C', '103-C IGEM Sayula', 'Activo', '2026-11-22 13:44:24'),
(30, 2, 1, 'E', '103-E', '103-E IGEM Matías', 'Activo', '2026-11-22 13:44:24'),
(31, 2, 2, 'A', '203-A', '203-A IGEM Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(32, 2, 2, 'C', '203-C', '203-C IGEM Sayula', 'Activo', '2026-11-22 13:44:24'),
(33, 2, 2, 'E', '203-E', '203-E IGEM Matías', 'Activo', '2026-11-22 13:44:24'),
(34, 2, 3, 'A', '303-A', '303-A IGEM Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(35, 2, 3, 'C', '303-C', '303-C IGEM Sayula', 'Activo', '2026-11-22 13:44:24'),
(36, 2, 3, 'E', '303-E', '303-E IGEM Matías', 'Activo', '2026-11-22 13:44:24'),
(37, 2, 4, 'A', '403-A', '403-A IGEM Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(38, 2, 4, 'C', '403-C', '403-C IGEM Sayula', 'Activo', '2026-11-22 13:44:24'),
(39, 2, 4, 'E', '403-E', '403-E IGEM Matías', 'Activo', '2026-11-22 13:44:24'),
(40, 2, 5, 'A', '503-A', '503-A IGEM Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(41, 2, 5, 'C', '503-C', '503-C IGEM Sayula', 'Activo', '2026-11-22 13:44:24'),
(42, 2, 5, 'E', '503-E', '503-E IGEM Matías', 'Activo', '2026-11-22 13:44:24'),
(43, 2, 6, 'A', '603-A', '603-A IGEM Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(44, 2, 6, 'C', '603-C', '603-C IGEM Sayula', 'Activo', '2026-11-22 13:44:24'),
(45, 2, 6, 'E', '603-E', '603-E IGEM Matías', 'Activo', '2026-11-22 13:44:24'),
(46, 2, 7, 'A', '703-A', '703-A IGEM Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(47, 2, 7, 'C', '703-C', '703-C IGEM Sayula', 'Activo', '2026-11-22 13:44:24'),
(48, 2, 7, 'E', '703-E', '703-E IGEM Matías', 'Activo', '2026-11-22 13:44:24'),
(49, 2, 8, 'A', '803-A', '803-A IGEM Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(50, 2, 8, 'C', '803-C', '803-C IGEM Sayula', 'Activo', '2026-11-22 13:44:24'),
(51, 2, 8, 'E', '803-E', '803-E IGEM Matías', 'Activo', '2026-11-22 13:44:24'),
(52, 2, 9, 'A', '903-A', '903-A IGEM Escolarizado', 'Activo', '2026-11-22 13:44:24'),
(53, 2, 9, 'C', '903-C', '903-C IGEM Sayula', 'Activo', '2026-11-22 13:44:24'),
(54, 2, 9, 'E', '903-E', '903-E IGEM Matías', 'Activo', '2026-11-22 13:44:24'),
(55, 4, 1, 'A', '104-A', '104-A IGFO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(56, 4, 1, 'C', '104-C', '104-C IGFO Sayula', 'Activo', '2026-12-02 16:48:58'),
(57, 4, 1, 'E', '104-E', '104-E IGFO Matías', 'Activo', '2026-12-02 16:48:58'),
(58, 5, 1, 'A', '105-A', '105-A IAGRO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(59, 5, 1, 'C', '105-C', '105-C IAGRO Sayula', 'Activo', '2026-12-02 16:48:58'),
(60, 5, 1, 'E', '105-E', '105-E IAGRO Matías', 'Activo', '2026-12-02 16:48:58'),
(61, 4, 2, 'A', '204-A', '204-A IGFO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(62, 4, 2, 'C', '204-C', '204-C IGFO Sayula', 'Activo', '2026-12-02 16:48:58'),
(63, 4, 2, 'E', '204-E', '204-E IGFO Matías', 'Activo', '2026-12-02 16:48:58'),
(64, 5, 2, 'A', '205-A', '205-A IAGRO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(65, 5, 2, 'C', '205-C', '205-C IAGRO Sayula', 'Activo', '2026-12-02 16:48:58'),
(66, 5, 2, 'E', '205-E', '205-E IAGRO Matías', 'Activo', '2026-12-02 16:48:58'),
(67, 4, 3, 'A', '304-A', '304-A IGFO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(68, 4, 3, 'C', '304-C', '304-C IGFO Sayula', 'Activo', '2026-12-02 16:48:58'),
(69, 4, 3, 'E', '304-E', '304-E IGFO Matías', 'Activo', '2026-12-02 16:48:58'),
(70, 5, 3, 'A', '305-A', '305-A IAGRO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(71, 5, 3, 'C', '305-C', '305-C IAGRO Sayula', 'Activo', '2026-12-02 16:48:58'),
(72, 5, 3, 'E', '305-E', '305-E IAGRO Matías', 'Activo', '2026-12-02 16:48:58'),
(73, 4, 4, 'A', '404-A', '404-A IGFO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(74, 4, 4, 'C', '404-C', '404-C IGFO Sayula', 'Activo', '2026-12-02 16:48:58'),
(75, 4, 4, 'E', '404-E', '404-E IGFO Matías', 'Activo', '2026-12-02 16:48:58'),
(76, 5, 4, 'A', '405-A', '405-A IAGRO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(77, 5, 4, 'C', '405-C', '405-C IAGRO Sayula', 'Activo', '2026-12-02 16:48:58'),
(78, 5, 4, 'E', '405-E', '405-E IAGRO Matías', 'Activo', '2026-12-02 16:48:58'),
(79, 4, 5, 'A', '504-A', '504-A IGFO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(80, 4, 5, 'C', '504-C', '504-C IGFO Sayula', 'Activo', '2026-12-02 16:48:58'),
(81, 4, 5, 'E', '504-E', '504-E IGFO Matías', 'Activo', '2026-12-02 16:48:58'),
(82, 5, 5, 'A', '505-A', '505-A IAGRO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(83, 5, 5, 'C', '505-C', '505-C IAGRO Sayula', 'Activo', '2026-12-02 16:48:58'),
(84, 5, 5, 'E', '505-E', '505-E IAGRO Matías', 'Activo', '2026-12-02 16:48:58'),
(85, 4, 6, 'A', '604-A', '604-A IGFO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(86, 4, 6, 'C', '604-C', '604-C IGFO Sayula', 'Activo', '2026-12-02 16:48:58'),
(87, 4, 6, 'E', '604-E', '604-E IGFO Matías', 'Activo', '2026-12-02 16:48:58'),
(88, 5, 6, 'A', '605-A', '605-A IAGRO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(89, 5, 6, 'C', '605-C', '605-C IAGRO Sayula', 'Activo', '2026-12-02 16:48:58'),
(90, 5, 6, 'E', '605-E', '605-E IAGRO Matías', 'Activo', '2026-12-02 16:48:58'),
(91, 4, 7, 'A', '704-A', '704-A IGFO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(92, 4, 7, 'C', '704-C', '704-C IGFO Sayula', 'Activo', '2026-12-02 16:48:58'),
(93, 4, 7, 'E', '704-E', '704-E IGFO Matías', 'Activo', '2026-12-02 16:48:58'),
(94, 5, 7, 'A', '705-A', '705-A IAGRO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(95, 5, 7, 'C', '705-C', '705-C IAGRO Sayula', 'Activo', '2026-12-02 16:48:58'),
(96, 5, 7, 'E', '705-E', '705-E IAGRO Matías', 'Activo', '2026-12-02 16:48:58'),
(97, 4, 8, 'A', '804-A', '804-A IGFO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(98, 4, 8, 'C', '804-C', '804-C IGFO Sayula', 'Activo', '2026-12-02 16:48:58'),
(99, 4, 8, 'E', '804-E', '804-E IGFO Matías', 'Activo', '2026-12-02 16:48:58'),
(100, 5, 8, 'A', '805-A', '805-A IAGRO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(101, 5, 8, 'C', '805-C', '805-C IAGRO Sayula', 'Activo', '2026-12-02 16:48:58'),
(102, 5, 8, 'E', '805-E', '805-E IAGRO Matías', 'Activo', '2026-12-02 16:48:58'),
(103, 4, 9, 'A', '904-A', '904-A IGFO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(104, 4, 9, 'C', '904-C', '904-C IGFO Sayula', 'Activo', '2026-12-02 16:48:58'),
(105, 4, 9, 'E', '904-E', '904-E IGFO Matías', 'Activo', '2026-12-02 16:48:58'),
(106, 5, 9, 'A', '905-A', '905-A IAGRO Escolarizado', 'Activo', '2026-12-02 16:48:58'),
(107, 5, 9, 'C', '905-C', '905-C IAGRO Sayula', 'Activo', '2026-12-02 16:48:58'),
(108, 5, 9, 'E', '905-E', '905-E IAGRO Matías', 'Activo', '2026-12-02 16:48:58');

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;
