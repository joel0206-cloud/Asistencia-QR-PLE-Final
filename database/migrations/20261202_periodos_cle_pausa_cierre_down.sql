-- =============================================================================
-- MIGRACIÓN DOWN: Revertir Catálogo Oficial de Periodos CLE-ITSJC y Estado Pausado
-- Base de datos objetivo: control_asistencia_ingles_test / control_asistencia_ingles
-- Fecha: 2026-12-02
-- =============================================================================

-- 1. Reanudar a 'Activo' cualquier periodo en estado 'Pausado' antes de reducir el ENUM
UPDATE `periodos_escolares` SET `estado` = 'Activo' WHERE `estado` = 'Pausado';

-- 2. Eliminar tabla pivote de niveles por periodo escolar
DROP TABLE IF EXISTS `periodo_escolar_niveles`;

-- 3. Quitar referencia a plantilla CLE y restaurar ENUM original en periodos_escolares
ALTER TABLE `periodos_escolares`
  DROP FOREIGN KEY `fk_pe_plantilla_cle`,
  DROP COLUMN `id_plantilla_cle`,
  MODIFY COLUMN `estado` ENUM('Activo', 'Cerrado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo';

-- 4. Eliminar tablas de catálogo CLE
DROP TABLE IF EXISTS `catalogo_periodo_niveles`;
DROP TABLE IF EXISTS `catalogo_periodos_cle`;
