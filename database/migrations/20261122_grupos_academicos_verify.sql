-- =============================================================================
-- VERIFICACIÓN DE INTEGRIDAD: Grupos Académicos y Terminaciones
-- Base de datos objetivo: control_asistencia_ingles_test
-- =============================================================================

-- 1. Verificar carreras y sus terminaciones
SELECT id_carrera, nombre, codigo_terminacion, estado
  FROM carreras
 ORDER BY id_carrera;

-- 2. Conteo de grupos académicos por carrera
SELECT c.id_carrera, c.nombre, c.codigo_terminacion,
       COUNT(ga.id_grupo_academico) AS total_grupos
  FROM carreras c
  LEFT JOIN grupos_academicos ga ON ga.id_carrera = c.id_carrera
 GROUP BY c.id_carrera, c.nombre, c.codigo_terminacion
 ORDER BY c.id_carrera;

-- 3. Verificar que no existan códigos duplicados en grupos_academicos
SELECT codigo, COUNT(*) AS duplicados
  FROM grupos_academicos
 GROUP BY codigo
HAVING COUNT(*) > 1;

-- 4. Verificar integridad de alumnos (17 alumnos)
SELECT a.matricula,
       CONCAT(a.nombre, ' ', a.apellido_paterno) AS nombre_completo,
       c.nombre AS carrera,
       c.codigo_terminacion,
       a.semestre_actual,
       a.grupo_academico AS valor_textual,
       ga.codigo AS grupo_relacionado_fk,
       CASE 
         WHEN ga.id_grupo_academico IS NOT NULL THEN 'VINCULADO_OFICIAL'
         ELSE 'PENDIENTE_TERMINACION_OFICIAL'
       END AS estado_vinculacion
  FROM alumnos a
  JOIN carreras c ON c.id_carrera = a.id_carrera
  LEFT JOIN grupos_academicos ga ON ga.id_grupo_academico = a.id_grupo_academico
 ORDER BY a.id_carrera, a.semestre_actual, a.matricula;
