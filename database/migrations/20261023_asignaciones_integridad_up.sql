-- ASISTENCIA QR - Migración de integridad para asignaciones.
-- Ejecutar únicamente después de comprobar que la consulta de prevalidación no devuelve filas.
-- No elimina tablas ni registros; conserva el historial de asignaciones inactivas.

-- PREVALIDACIÓN OBLIGATORIA: debe devolver cero filas antes de aplicar la migración.
SELECT id_grupo, id_periodo, COUNT(*) AS docentes_activos
  FROM asignaciones_docente
 WHERE estado = 'Activa'
 GROUP BY id_grupo, id_periodo
HAVING COUNT(*) > 1;

-- Permite un alumno activo por periodo, en lugar de bloquear su historial en otros periodos.
ALTER TABLE asignaciones_alumno
    DROP INDEX uq_alumno_asignacion_activa,
    ADD UNIQUE KEY uq_alumno_periodo_asignacion_activa (matricula, id_periodo, asignacion_activa);

-- Conserva docentes inactivos como historial y restringe a uno activo por grupo y periodo.
ALTER TABLE asignaciones_docente
    ADD COLUMN asignacion_activa TINYINT
        GENERATED ALWAYS AS (CASE WHEN estado = 'Activa' THEN 1 ELSE NULL END) STORED AFTER estado,
    ADD UNIQUE KEY uq_grupo_periodo_docente_activo (id_grupo, id_periodo, asignacion_activa);
