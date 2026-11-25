-- =============================================================================
-- MIGRACIÓN UP: Catálogo de Grupos Académicos y Terminaciones de Carrera
-- Base de datos objetivo: control_asistencia_ingles_test
-- Fecha: 2026-11-22
-- =============================================================================

-- 1. Normalizar nombre de Agronomía (remover posibles retornos de carro)
UPDATE carreras 
   SET nombre = TRIM(REPLACE(REPLACE(nombre, '\r', ''), '\n', ''))
 WHERE id_carrera = 5;

-- 2. Agregar columna codigo_terminacion a carreras si no existe
ALTER TABLE carreras
  ADD COLUMN codigo_terminacion CHAR(2) NULL UNIQUE AFTER nombre;

-- 3. Configurar terminaciones confirmadas institucionales (02 para ISC, 04 para IGE)
UPDATE carreras SET codigo_terminacion = '02' WHERE id_carrera = 1;
UPDATE carreras SET codigo_terminacion = '04' WHERE id_carrera = 2;

-- 4. Crear tabla grupos_academicos
CREATE TABLE IF NOT EXISTS grupos_academicos (
  id_grupo_academico INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_carrera INT UNSIGNED NOT NULL,
  semestre TINYINT UNSIGNED NOT NULL,
  sede ENUM('A', 'C', 'E') NOT NULL COMMENT 'A=Escolarizado (Carranza), C=Sayula, E=Matías',
  codigo VARCHAR(10) NOT NULL COMMENT 'Código canónico [Semestre][Terminación]-[Sede], ej: 202-A',
  nombre_descriptivo VARCHAR(100) NULL,
  estado ENUM('Activo', 'Inactivo') NOT NULL DEFAULT 'Activo',
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ga_carrera FOREIGN KEY (id_carrera) REFERENCES carreras (id_carrera) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_ga_semestre CHECK (semestre BETWEEN 1 AND 9),
  CONSTRAINT uq_ga_codigo UNIQUE (codigo),
  CONSTRAINT uq_ga_carrera_sem_sede UNIQUE (id_carrera, semestre, sede),
  INDEX idx_ga_carrera_estado (id_carrera, estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Poblar grupos institucionales confirmados (Sistemas 02 y Gestión 04)
-- Sistemas Computacionales (id_carrera = 1)
INSERT INTO grupos_academicos (id_carrera, semestre, sede, codigo, nombre_descriptivo) VALUES
(1, 1, 'A', '102-A', '102-A ISC Escolarizado'), (1, 1, 'C', '102-C', '102-C ISC Sayula'), (1, 1, 'E', '102-E', '102-E ISC Matías'),
(1, 2, 'A', '202-A', '202-A ISC Escolarizado'), (1, 2, 'C', '202-C', '202-C ISC Sayula'), (1, 2, 'E', '202-E', '202-E ISC Matías'),
(1, 3, 'A', '302-A', '302-A ISC Escolarizado'), (1, 3, 'C', '302-C', '302-C ISC Sayula'), (1, 3, 'E', '302-E', '302-E ISC Matías'),
(1, 4, 'A', '402-A', '402-A ISC Escolarizado'), (1, 4, 'C', '402-C', '402-C ISC Sayula'), (1, 4, 'E', '402-E', '402-E ISC Matías'),
(1, 5, 'A', '502-A', '502-A ISC Escolarizado'), (1, 5, 'C', '502-C', '502-C ISC Sayula'), (1, 5, 'E', '502-E', '502-E ISC Matías'),
(1, 6, 'A', '602-A', '602-A ISC Escolarizado'), (1, 6, 'C', '602-C', '602-C ISC Sayula'), (1, 6, 'E', '602E', '602-E ISC Matías'),
(1, 7, 'A', '702-A', '702-A ISC Escolarizado'), (1, 7, 'C', '702-C', '702-C ISC Sayula'), (1, 7, 'E', '702-E', '702-E ISC Matías'),
(1, 8, 'A', '802-A', '802-A ISC Escolarizado'), (1, 8, 'C', '802-C', '802-C ISC Sayula'), (1, 8, 'E', '802-E', '802-E ISC Matías'),
(1, 9, 'A', '902-A', '902-A ISC Escolarizado'), (1, 9, 'C', '902-C', '902-C ISC Sayula'), (1, 9, 'E', '902-E', '902-E ISC Matías'),

-- Gestión Empresarial (id_carrera = 2)
(2, 1, 'A', '104-A', '104-A IGE Escolarizado'), (2, 1, 'C', '104-C', '104-C IGE Sayula'), (2, 1, 'E', '104-E', '104-E IGE Matías'),
(2, 2, 'A', '204-A', '204-A IGE Escolarizado'), (2, 2, 'C', '204-C', '204-C IGE Sayula'), (2, 2, 'E', '204-E', '204-E IGE Matías'),
(2, 3, 'A', '304-A', '304-A IGE Escolarizado'), (2, 3, 'C', '304-C', '304-C IGE Sayula'), (2, 3, 'E', '304-E', '304-E IGE Matías'),
(2, 4, 'A', '404-A', '404-A IGE Escolarizado'), (2, 4, 'C', '404-C', '404-C IGE Sayula'), (2, 4, 'E', '404-E', '404-E IGE Matías'),
(2, 5, 'A', '504-A', '504-A IGE Escolarizado'), (2, 5, 'C', '504-C', '504-C IGE Sayula'), (2, 5, 'E', '504-E', '504-E IGE Matías'),
(2, 6, 'A', '604-A', '604-A IGE Escolarizado'), (2, 6, 'C', '604-C', '604-C IGE Sayula'), (2, 6, 'E', '604-E', '604-E IGE Matías'),
(2, 7, 'A', '704-A', '704-A IGE Escolarizado'), (2, 7, 'C', '704-C', '704-C IGE Sayula'), (2, 7, 'E', '704-E', '704-E IGE Matías'),
(2, 8, 'A', '804-A', '804-A IGE Escolarizado'), (2, 8, 'C', '804-C', '804-C IGE Sayula'), (2, 8, 'E', '804-E', '804-E IGE Matías'),
(2, 9, 'A', '904-A', '904-A IGE Escolarizado'), (2, 9, 'C', '904-C', '904-C IGE Sayula'), (2, 9, 'E', '904-E', '904-E IGE Matías');

-- Corregir el código 602E que tenía falta de guion en inserción
UPDATE grupos_academicos SET codigo = '602-E' WHERE codigo = '602E';

-- 6. Crear tabla de respaldo histórico de grupos de alumnos antes de cualquier modificación
CREATE TABLE IF NOT EXISTS alumnos_grupos_respaldo_historico (
  id_respaldo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  matricula VARCHAR(30) NOT NULL,
  id_carrera_original INT UNSIGNED,
  semestre_original TINYINT UNSIGNED,
  grupo_academico_original VARCHAR(30),
  sede_modalidad_original VARCHAR(80),
  fecha_respaldo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO alumnos_grupos_respaldo_historico (matricula, id_carrera_original, semestre_original, grupo_academico_original, sede_modalidad_original)
SELECT matricula, id_carrera, semestre_actual, grupo_academico, sede_modalidad
  FROM alumnos;

-- 7. Modificar tabla alumnos para vincular id_grupo_academico conservando grupo_academico
ALTER TABLE alumnos
  ADD COLUMN id_grupo_academico INT UNSIGNED NULL AFTER grupo_academico,
  ADD CONSTRAINT fk_alumnos_grupo_academico
    FOREIGN KEY (id_grupo_academico) REFERENCES grupos_academicos (id_grupo_academico)
    ON UPDATE CASCADE ON DELETE SET NULL;

-- 8. Normalizar alumnos compatibles de Sistemas Computacionales (id_carrera = 1)
UPDATE alumnos a
  JOIN grupos_academicos ga ON ga.id_carrera = a.id_carrera AND ga.semestre = a.semestre_actual AND ga.sede = 'A'
   SET a.id_grupo_academico = ga.id_grupo_academico,
       a.grupo_academico = ga.codigo
 WHERE a.id_carrera = 1;

-- 9. Normalizar alumnos compatibles de Gestión Empresarial (id_carrera = 2) hacia su terminación oficial 04
UPDATE alumnos a
  JOIN grupos_academicos ga ON ga.id_carrera = a.id_carrera AND ga.semestre = a.semestre_actual AND ga.sede = 'A'
   SET a.id_grupo_academico = ga.id_grupo_academico,
       a.grupo_academico = ga.codigo
 WHERE a.id_carrera = 2;

-- Nota: Los alumnos de carreras 3, 4 y 5 (Veterinaria, Forestal, Agronomía)
-- permanecen con id_grupo_academico = NULL y conservan intacto su texto grupo_academico.
