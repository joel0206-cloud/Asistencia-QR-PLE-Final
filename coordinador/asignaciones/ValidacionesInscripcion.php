<?php
/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: ValidacionesInscripcion.php
 * Responsabilidad: Reglas de validación compartidas para inscripción manual y masiva (CSV).
 *                  Verifica existencia en MySQL, estado activo y unicidad de asignación activa (fecha_fin IS NULL).
 */

declare(strict_types=1);

/**
 * Consulta los datos principales de un alumno por su matrícula.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $matricula Matrícula a consultar.
 * @return array|null Datos del alumno o null si no existe.
 */
function consultarAlumnoPorMatricula(PDO $pdo, string $matricula): ?array
{
    $matLimpia = strtoupper(trim($matricula));
    $stmt = $pdo->prepare('
        SELECT a.matricula,
               CONCAT(a.nombre, " ", a.apellido_paterno, IFNULL(CONCAT(" ", a.apellido_materno), "")) AS nombre_completo,
               a.nombre, a.apellido_paterno, a.apellido_materno,
               a.correo_institucional,
               a.telefono, a.grupo_academico, a.semestre_actual,
               a.estado, c.nombre AS carrera_nombre
          FROM alumnos a
          LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
         WHERE a.matricula = :mat
         LIMIT 1
    ');
    $stmt->execute([':mat' => $matLimpia]);
    $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
    return $alumno ?: null;
}

/**
 * Verifica si un alumno tiene una asignación activa (fecha_fin IS NULL) en cualquier periodo.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $matricula Matrícula a verificar.
 * @return array|null Datos de la asignación activa o null si no tiene.
 */
function verificarAsignacionActivaAlumno(PDO $pdo, string $matricula): ?array
{
    $matLimpia = strtoupper(trim($matricula));
    $stmt = $pdo->prepare('
        SELECT aa.id_asignacion_alumno, aa.id_periodo, aa.id_grupo, aa.fecha_inicio,
               p.nombre AS nombre_periodo, p.nombre AS periodo_nombre,
               g.nombre_grupo, n.nombre_level
          FROM asignaciones_alumno aa
         INNER JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
         INNER JOIN grupos g ON g.id_grupo = aa.id_grupo
         INNER JOIN niveles n ON n.id_nivel = g.id_nivel
         WHERE aa.matricula = :mat
           AND aa.fecha_fin IS NULL
         LIMIT 1
    ');
    $stmt->execute([':mat' => $matLimpia]);
    $asig = $stmt->fetch(PDO::FETCH_ASSOC);
    return $asig ?: null;
}

/**
 * Consulta y valida el estado de disponibilidad de un alumno respecto a una asignación y periodo.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $matricula Matrícula a verificar.
 * @param int $idPeriodo ID del periodo escolar destino.
 * @param int $idGrupo ID del grupo destino.
 * @return array{
 *     encontrado: bool,
 *     activo: bool,
 *     alumno: ?array,
 *     inscrito_mismo_grupo: bool,
 *     asignacion_activa: ?array,
 *     estado_codigo: string,
 *     estado_texto: string,
 *     es_valido: bool
 * }
 */
function verificarDisponibilidadAlumno(PDO $pdo, string $matricula, int $idPeriodo, int $idGrupo): array
{
    // 1. Buscar en la tabla de alumnos
    $alumno = consultarAlumnoPorMatricula($pdo, $matricula);

    if (!$alumno) {
        return [
            'encontrado'           => false,
            'activo'               => false,
            'alumno'               => null,
            'inscrito_mismo_grupo' => false,
            'asignacion_activa'    => null,
            'estado_codigo'        => 'NO_ENCONTRADO',
            'estado_texto'         => 'No registrado en el padrón de alumnos',
            'es_valido'            => false,
        ];
    }

    if ($alumno['estado'] !== 'Activo') {
        return [
            'encontrado'           => true,
            'activo'               => false,
            'alumno'               => $alumno,
            'inscrito_mismo_grupo' => false,
            'asignacion_activa'    => null,
            'estado_codigo'        => 'INACTIVO',
            'estado_texto'         => 'Alumno con estado Inactivo',
            'es_valido'            => false,
        ];
    }

    // 2. Verificar si tiene asignación activa (fecha_fin IS NULL) en cualquier periodo
    $asigActiva = verificarAsignacionActivaAlumno($pdo, $matricula);

    if ($asigActiva) {
        $mismoGrupoYPeriodo = ((int) $asigActiva['id_periodo'] === $idPeriodo && (int) $asigActiva['id_grupo'] === $idGrupo);

        if ($mismoGrupoYPeriodo) {
            return [
                'encontrado'           => true,
                'activo'               => true,
                'alumno'               => $alumno,
                'inscrito_mismo_grupo' => true,
                'asignacion_activa'    => $asigActiva,
                'estado_codigo'        => 'DUPLICADO',
                'estado_texto'         => 'Ya se encuentra inscrito en este grupo',
                'es_valido'            => false,
            ];
        }

        return [
            'encontrado'           => true,
            'activo'               => true,
            'alumno'               => $alumno,
            'inscrito_mismo_grupo' => false,
            'asignacion_activa'    => $asigActiva,
            'estado_codigo'        => 'ASIGNACION_ACTIVA',
            'estado_texto'         => "Tiene asignación activa en {$asigActiva['periodo_nombre']} ({$asigActiva['nombre_level']} - {$asigActiva['nombre_grupo']})",
            'es_valido'            => false,
        ];
    }

    // 3. Alumno activo y disponible
    return [
        'encontrado'           => true,
        'activo'               => true,
        'alumno'               => $alumno,
        'inscrito_mismo_grupo' => false,
        'asignacion_activa'    => null,
        'estado_codigo'        => 'VALIDO',
        'estado_texto'         => 'Disponible para inscribir',
        'es_valido'            => true,
    ];
}

