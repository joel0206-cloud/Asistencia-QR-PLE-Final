-- Reversión de 20261023_asignaciones_integridad_up.sql.
-- Antes de ejecutarla, confirmar que no existen alumnos activos en más de un periodo.

SELECT matricula, COUNT(*) AS periodos_activos
  FROM asignaciones_alumno
 WHERE asignacion_activa = 1
 GROUP BY matricula
HAVING COUNT(*) > 1;

ALTER TABLE asignaciones_docente
    DROP INDEX uq_grupo_periodo_docente_activo,
    DROP COLUMN asignacion_activa;

ALTER TABLE asignaciones_alumno
    DROP INDEX uq_alumno_periodo_asignacion_activa,
    ADD UNIQUE KEY uq_alumno_asignacion_activa (matricula, asignacion_activa);
