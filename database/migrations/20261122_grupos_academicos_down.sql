-- =============================================================================
-- MIGRACIÓN DOWN: Reversión Completa de Grupos Académicos y Terminaciones
-- Base de datos objetivo: control_asistencia_ingles_test
-- Fecha: 2026-11-22
-- =============================================================================

-- 1. Restaurar valores textuales originales de los alumnos desde la tabla de respaldo
UPDATE alumnos a
  JOIN alumnos_grupos_respaldo_historico r ON r.matricula = a.matricula
   SET a.grupo_academico = r.grupo_academico_original,
       a.id_grupo_academico = NULL;

-- 2. Eliminar clave foránea y columna en alumnos
ALTER TABLE alumnos DROP FOREIGN KEY fk_alumnos_grupo_academico;
ALTER TABLE alumnos DROP COLUMN id_grupo_academico;

-- 3. Eliminar tabla de respaldo histórico
DROP TABLE IF EXISTS alumnos_grupos_respaldo_historico;

-- 4. Eliminar tabla grupos_academicos
DROP TABLE IF EXISTS grupos_academicos;

-- 5. Eliminar columna en carreras
ALTER TABLE carreras DROP COLUMN codigo_terminacion;
