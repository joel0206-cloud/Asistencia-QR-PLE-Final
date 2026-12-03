-- =============================================================================
-- MIGRACIÓN UP: Catálogo Oficial de Periodos CLE-ITSJC, Multi-Nivel, Pausa y Cierre
-- Base de datos objetivo: control_asistencia_ingles_test / control_asistencia_ingles
-- Compatible con MySQL 8.0 / 8.4+ y phpMyAdmin
-- Fecha: 2026-12-02
-- =============================================================================

-- 1. Homologar nomenclatura oficial CLE-ITSJC en niveles 4 y 5 (idempotente si ya se actualizaron)
UPDATE `niveles` SET `nombre_level` = 'A2-4' WHERE `id_nivel` = 4 AND `nombre_level` = 'A1-4';
UPDATE `niveles` SET `nombre_level` = 'A2-5' WHERE `id_nivel` = 5 AND `nombre_level` = 'A1-5';

-- 2. Crear catálogo de bloques predefinidos de la Coordinación de Lenguas Extranjeras (CLE)
CREATE TABLE IF NOT EXISTS `catalogo_periodos_cle` (
  `id_plantilla` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `clave` VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_bloque` VARCHAR(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ciclo_semestral` VARCHAR(40) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Semestre Par o Semestre Impar',
  `mes_inicio` TINYINT UNSIGNED NOT NULL,
  `dia_inicio` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `mes_fin` TINYINT UNSIGNED NOT NULL,
  `dia_fin` TINYINT UNSIGNED NOT NULL DEFAULT 30,
  `orden_anual` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `estado` ENUM('Activo', 'Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`id_plantilla`),
  UNIQUE KEY `uq_catalogo_periodos_cle_clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Poblar los 4 bloques predefinidos oficiales del CLE-ITSJC
INSERT IGNORE INTO `catalogo_periodos_cle`
  (`id_plantilla`, `clave`, `nombre_bloque`, `ciclo_semestral`, `mes_inicio`, `dia_inicio`, `mes_fin`, `dia_fin`, `orden_anual`, `estado`)
VALUES
  (1, 'FEB_ABR', 'FEBRERO - ABRIL', 'Semestre Par (Feb - Jul)', 2, 1, 4, 30, 1, 'Activo'),
  (2, 'MAY_JUL', 'MAYO - JULIO', 'Semestre Par (Feb - Jul)', 5, 1, 7, 31, 2, 'Activo'),
  (3, 'AGO_OCT', 'AGOSTO - OCTUBRE', 'Semestre Impar (Ago - Dic)', 8, 1, 10, 15, 3, 'Activo'),
  (4, 'OCT_DIC', 'OCTUBRE - DICIEMBRE', 'Semestre Impar (Ago - Dic)', 10, 16, 12, 20, 4, 'Activo');

-- 4. Crear tabla de relación oficial Plantilla CLE <-> Niveles y Semestres (10 módulos de la lona)
CREATE TABLE IF NOT EXISTS `catalogo_periodo_niveles` (
  `id_catalogo_nivel` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_plantilla` INT UNSIGNED NOT NULL,
  `id_nivel` INT UNSIGNED NOT NULL,
  `numero_modulo` TINYINT UNSIGNED NOT NULL COMMENT 'Módulo seriado 1..10 del CLE',
  `semestre_sugerido` TINYINT UNSIGNED NOT NULL COMMENT 'Semestre regular sugerido (2..6); permite recursamiento de semestres avanzados',
  PRIMARY KEY (`id_catalogo_nivel`),
  UNIQUE KEY `uq_cat_plantilla_nivel` (`id_plantilla`, `id_nivel`),
  KEY `idx_cpn_nivel` (`id_nivel`),
  CONSTRAINT `fk_cpn_plantilla` FOREIGN KEY (`id_plantilla`) REFERENCES `catalogo_periodos_cle` (`id_plantilla`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_cpn_nivel` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id_nivel`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Poblar los 10 módulos seriados por bloque y semestre regular sugerido
INSERT IGNORE INTO `catalogo_periodo_niveles`
  (`id_plantilla`, `id_nivel`, `numero_modulo`, `semestre_sugerido`)
VALUES
  -- FEBRERO - ABRIL: Sem II (A1-1), Sem IV (A2-5), Sem VI (B1-4)
  (1, 1, 1, 2),
  (1, 5, 5, 4),
  (1, 9, 9, 6),
  -- MAYO - JULIO: Sem II (A1-2), Sem IV (B1-1), Sem VI (B1-5)
  (2, 2, 2, 2),
  (2, 6, 6, 4),
  (2, 10, 10, 6),
  -- AGOSTO - OCTUBRE: Sem III (A1-3), Sem V (B1-2)
  (3, 3, 3, 3),
  (3, 7, 7, 5),
  -- OCTUBRE - DICIEMBRE: Sem III (A2-4), Sem V (B1-3)
  (4, 4, 4, 3),
  (4, 8, 8, 5);

-- 6. Ampliar ENUM de estado en periodos_escolares para soportar 'Pausado' y trazabilidad de plantilla
ALTER TABLE `periodos_escolares`
  MODIFY COLUMN `estado` ENUM('Activo', 'Pausado', 'Cerrado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo';

ALTER TABLE `periodos_escolares`
  ADD COLUMN `id_plantilla_cle` INT UNSIGNED NULL DEFAULT NULL AFTER `estado`,
  ADD CONSTRAINT `fk_pe_plantilla_cle` FOREIGN KEY (`id_plantilla_cle`) REFERENCES `catalogo_periodos_cle` (`id_plantilla`) ON UPDATE CASCADE ON DELETE SET NULL;

-- 7. Crear tabla pivote periodo_escolar_niveles (vincula cada periodo real con sus niveles habilitados)
CREATE TABLE IF NOT EXISTS `periodo_escolar_niveles` (
  `id_periodo_nivel` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_periodo` INT UNSIGNED NOT NULL,
  `id_nivel` INT UNSIGNED NOT NULL,
  `semestre_sugerido` TINYINT UNSIGNED NULL DEFAULT NULL COMMENT 'Semestre regular sugerido (informativo; alumnos de semestres avanzados pueden recursar)',
  PRIMARY KEY (`id_periodo_nivel`),
  UNIQUE KEY `uq_periodo_escolar_nivel` (`id_periodo`, `id_nivel`),
  KEY `idx_pen_nivel` (`id_nivel`),
  CONSTRAINT `fk_pen_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodos_escolares` (`id_periodo`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pen_nivel` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id_nivel`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Vincular retroactivamente en periodo_escolar_niveles los niveles que ya tengan grupos asignados en periodos existentes
INSERT IGNORE INTO `periodo_escolar_niveles` (`id_periodo`, `id_nivel`, `semestre_sugerido`)
SELECT DISTINCT ad.id_periodo, g.id_nivel, cpn.semestre_sugerido
  FROM `asignaciones_docente` ad
  INNER JOIN `grupos` g ON g.id_grupo = ad.id_grupo
  LEFT JOIN `catalogo_periodo_niveles` cpn ON cpn.id_nivel = g.id_nivel;
