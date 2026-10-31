<?php
/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: InscripcionManual.php
 * Responsabilidad: Búsqueda reactiva de alumnos disponibles por matrícula, nombre o correo institucional
 *                  con soporte para debounce y exclusión automática de asignaciones activas.
 */

declare(strict_types=1);

require_once __DIR__ . '/ValidacionesInscripcion.php';

/**
 * Busca alumnos activos que no tengan asignación activa en el sistema, filtrando por término.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $termino Término de búsqueda (matrícula, nombre o correo).
 * @param int $limite Límite máximo de resultados para respuesta rápida.
 * @return array Lista de alumnos disponibles.
 */
function buscarAlumnosDisponiblesManual(PDO $pdo, string $termino = '', int $limite = 50): array
{
    $terminoLimpio = trim($termino);

    $sql = '
        SELECT a.matricula,
               CONCAT(a.nombre, " ", a.apellido_paterno, IFNULL(CONCAT(" ", a.apellido_materno), "")) AS nombre_completo,
               IFNULL(NULLIF(a.correo_institucional, ""), CONCAT(LOWER(a.matricula), "@itsjc.edu.mx")) AS correo_institucional,
               a.grupo_academico,
               a.telefono,
               a.semestre_actual,
               a.estado,
               c.nombre AS carrera_nombre
          FROM alumnos a
          LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
         WHERE a.estado = "Activo"
           AND NOT EXISTS (
               SELECT 1 
                 FROM asignaciones_alumno aa 
                WHERE aa.matricula = a.matricula 
                  AND aa.fecha_fin IS NULL
           )
    ';

    $params = [];
    if ($terminoLimpio !== '') {
        $sql .= ' AND (
            a.matricula LIKE :term_mat
            OR a.correo_institucional LIKE :term_cor
            OR CONCAT(LOWER(a.matricula), "@itsjc.edu.mx") LIKE :term_cor
            OR a.nombre LIKE :term_nom
            OR a.apellido_paterno LIKE :term_pat
            OR a.apellido_materno LIKE :term_mat_ape
            OR CONCAT(a.nombre, " ", a.apellido_paterno, " ", IFNULL(a.apellido_materno, "")) LIKE :term_comp
        )';
        $like = '%' . $terminoLimpio . '%';
        $params[':term_mat']     = $like;
        $params[':term_cor']     = $like;
        $params[':term_nom']     = $like;
        $params[':term_pat']     = $like;
        $params[':term_mat_ape'] = $like;
        $params[':term_comp']    = $like;
    }

    $sql .= ' ORDER BY a.apellido_paterno ASC, a.nombre ASC LIMIT ' . (int) $limite;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

