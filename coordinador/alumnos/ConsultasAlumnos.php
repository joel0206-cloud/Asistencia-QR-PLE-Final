<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: ConsultasAlumnos.php
 * Responsabilidad: Capa de acceso a datos y consultas preparadas (solo lectura) para el catálogo de alumnos y carreras.
 */

declare(strict_types=1);

/**
 * Obtiene el listado de alumnos con su carrera asociada y estado de asignaciones, aplicando filtros y búsqueda.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $busqueda Término de búsqueda (matrícula, nombre o apellidos).
 * @param string $filtroCarrera Identificador de carrera o '' para todas.
 * @param string $filtroEstado Estado del alumno: 'Activo', 'Inactivo' o '' para todos.
 * @param string $filtroGrupo ID del grupo de inglés o '' para todos.
 * @param string $filtroInscripcion 'inscrito', 'no_inscrito' o '' para todos.
 * @return array{0: string, 1: array} SQL WHERE y parámetros.
 */
function construirFiltroAlumnos(string $busqueda, string $filtroCarrera, string $filtroEstado, string $filtroGrupo = '', string $filtroInscripcion = ''): array
{
    $where = ' WHERE 1=1';
    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $where .= ' AND (a.matricula LIKE :busq_mat
                    OR a.nombre LIKE :busq_nom
                    OR a.apellido_paterno LIKE :busq_pat
                    OR a.apellido_materno LIKE :busq_mat_ape
                    OR a.correo_institucional LIKE :busq_cor
                    OR a.telefono LIKE :busq_tel
                    OR CONCAT(a.nombre, " ", a.apellido_paterno, " ", IFNULL(a.apellido_materno, "")) LIKE :busq_comp)';
        $paramBusq = '%' . $busquedaLimpia . '%';
        $params[':busq_mat'] = $paramBusq;
        $params[':busq_nom'] = $paramBusq;
        $params[':busq_pat'] = $paramBusq;
        $params[':busq_mat_ape'] = $paramBusq;
        $params[':busq_cor'] = $paramBusq;
        $params[':busq_tel'] = $paramBusq;
        $params[':busq_comp'] = $paramBusq;
    }

    $filtroCarreraLimpio = trim($filtroCarrera);
    if ($filtroCarreraLimpio !== '' && ctype_digit($filtroCarreraLimpio) && (int) $filtroCarreraLimpio > 0) {
        $where .= ' AND a.id_carrera = :id_carrera';
        $params[':id_carrera'] = (int) $filtroCarreraLimpio;
    }

    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $where .= ' AND a.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    $filtroGrupoLimpio = trim($filtroGrupo);
    if ($filtroGrupoLimpio !== '') {
        if (!ctype_digit($filtroGrupoLimpio) || (int) $filtroGrupoLimpio <= 0) {
            $where .= ' AND 1=0';
        } else {
            $where .= " AND EXISTS (
                SELECT 1 FROM asignaciones_alumno aa
                INNER JOIN grupos g ON g.id_grupo = aa.id_grupo AND g.estado = 'Activo'
                INNER JOIN niveles n ON n.id_nivel = g.id_nivel AND n.estado = 'Activo'
                INNER JOIN asignaciones_docente ad ON ad.id_grupo = aa.id_grupo
                    AND ad.id_periodo = aa.id_periodo AND ad.estado = 'Activa'
                INNER JOIN usuarios u ON u.numero_identificador = ad.numero_docente
                    AND u.id_rol = 2 AND u.estado = 'Activo'
                WHERE aa.matricula = a.matricula AND aa.fecha_fin IS NULL
                    AND aa.id_grupo = :id_grupo_ingles)";
            $params[':id_grupo_ingles'] = (int) $filtroGrupoLimpio;
        }
    }

    if ($filtroInscripcion === 'inscrito') {
        $where .= ' AND EXISTS (SELECT 1 FROM asignaciones_alumno ai WHERE ai.matricula = a.matricula AND ai.fecha_fin IS NULL)';
    } elseif ($filtroInscripcion === 'no_inscrito') {
        $where .= ' AND NOT EXISTS (SELECT 1 FROM asignaciones_alumno ai WHERE ai.matricula = a.matricula AND ai.fecha_fin IS NULL)';
    }

    return [$where, $params];
}

function contarAlumnos(PDO $pdo, string $busqueda = '', string $filtroCarrera = '', string $filtroEstado = '', string $filtroGrupo = '', string $filtroInscripcion = ''): int
{
    [$where, $params] = construirFiltroAlumnos($busqueda, $filtroCarrera, $filtroEstado, $filtroGrupo, $filtroInscripcion);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM alumnos a' . $where);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function obtenerAlumnos(PDO $pdo, string $busqueda = '', string $filtroCarrera = '', string $filtroEstado = '', ?int $limite = null, int $desplazamiento = 0, string $filtroGrupo = '', string $filtroInscripcion = ''): array
{
    $sql = 'SELECT a.matricula,
                   a.nombre,
                   a.apellido_paterno,
                   a.apellido_materno,
                   a.correo_institucional,
                   a.telefono,
                   a.semestre_actual,
                   a.grupo_academico,
                   a.id_carrera,
                   a.sede_modalidad,
                   a.imagen_alumno,
                   a.estado,
                   a.fecha_registro,
                   c.nombre AS nombre_carrera,
                   c.estado AS estado_carrera,
                   (SELECT COUNT(*) FROM asignaciones_alumno aa WHERE aa.matricula = a.matricula AND aa.asignacion_activa = 1) AS tiene_asignacion_activa,
                   (SELECT COUNT(*) FROM asignaciones_alumno aa WHERE aa.matricula = a.matricula) AS total_asignaciones_historicas,
                   (SELECT CONCAT(n.nombre_level, " / ", g.nombre_grupo)
                      FROM asignaciones_alumno aa 
                      INNER JOIN grupos g ON g.id_grupo = aa.id_grupo
                      INNER JOIN niveles n ON n.id_nivel = g.id_nivel
                     WHERE aa.matricula = a.matricula AND aa.fecha_fin IS NULL
                     ORDER BY aa.id_asignacion_alumno DESC
                     LIMIT 1) AS nombre_grupo_ingles
              FROM alumnos a
         LEFT JOIN carreras c ON a.id_carrera = c.id_carrera';

    [$where, $params] = construirFiltroAlumnos($busqueda, $filtroCarrera, $filtroEstado, $filtroGrupo, $filtroInscripcion);
    $sql .= $where;

    $sql .= ' ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC, a.matricula ASC';

    if ($limite !== null) {
        $sql .= ' LIMIT :limite OFFSET :desplazamiento';
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $nombre => $valor) {
        $stmt->bindValue($nombre, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    if ($limite !== null) {
        $stmt->bindValue(':limite', max(1, min(100, $limite)), PDO::PARAM_INT);
        $stmt->bindValue(':desplazamiento', max(0, $desplazamiento), PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene un alumno por su matrícula única (clave primaria).
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $matricula Matrícula del alumno.
 * @return array|null Datos del alumno o null si no existe.
 */
function obtenerAlumnoPorMatricula(PDO $pdo, string $matricula): ?array
{
    $matriculaLimpia = trim($matricula);
    if ($matriculaLimpia === '') {
        return null;
    }

    $stmt = $pdo->prepare('SELECT a.matricula,
                                  a.nombre,
                                  a.apellido_paterno,
                                  a.apellido_materno,
                                  a.correo_institucional,
                                  a.telefono,
                                  a.semestre_actual,
                                  a.grupo_academico,
                                  a.id_carrera,
                                  a.sede_modalidad,
                                  a.imagen_alumno,
                                  a.estado,
                                  a.fecha_registro,
                                  c.nombre AS nombre_carrera
                             FROM alumnos a
                        LEFT JOIN carreras c ON a.id_carrera = c.id_carrera
                            WHERE a.matricula = :matricula
                            LIMIT 1');
    $stmt->execute([':matricula' => $matriculaLimpia]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    return $fila !== false ? $fila : null;
}

/**
 * Verifica si ya existe un alumno con la matrícula proporcionada.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $matricula Matrícula a verificar.
 * @return bool True si existe, false en caso contrario.
 */
function existeMatriculaAlumno(PDO $pdo, string $matricula): bool
{
    $matriculaLimpia = trim($matricula);
    if ($matriculaLimpia === '') {
        return false;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM alumnos WHERE matricula = :matricula');
    $stmt->execute([':matricula' => $matriculaLimpia]);

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Obtiene el catálogo de carreras disponibles.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param bool $soloActivas Si es true, retorna solo carreras activas.
 * @return array Lista asociativa de carreras.
 */
function obtenerCarreras(PDO $pdo, bool $soloActivas = true): array
{
    $sql = 'SELECT id_carrera, nombre, nombre AS nombre_carrera, estado FROM carreras';
    if ($soloActivas) {
        $sql .= " WHERE estado = 'Activo'";
    }
    $sql .= ' ORDER BY nombre ASC';

    $stmt = $pdo->query($sql);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene grupos de inglés activos con docente activo y alumnos inscritos.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array<int, array{id_grupo:int, nombre_grupo:string, nombre_level:string}> Grupos filtrables.
 */
function obtenerGruposInglesAlumnos(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT g.id_grupo, g.nombre_grupo, n.nombre_level
        FROM grupos g
        INNER JOIN niveles n ON n.id_nivel = g.id_nivel
        WHERE g.estado = 'Activo' AND n.estado = 'Activo'
          AND EXISTS (
              SELECT 1 FROM asignaciones_alumno aa
              INNER JOIN asignaciones_docente ad ON ad.id_grupo = aa.id_grupo
                  AND ad.id_periodo = aa.id_periodo AND ad.estado = 'Activa'
              INNER JOIN usuarios u ON u.numero_identificador = ad.numero_docente
                  AND u.id_rol = 2 AND u.estado = 'Activo'
              WHERE aa.id_grupo = g.id_grupo AND aa.fecha_fin IS NULL
          )
        ORDER BY n.nombre_level, g.nombre_grupo, g.id_grupo");
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Cuenta la cantidad de asignaciones y asistencias asociadas a un alumno.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $matricula Matrícula del alumno.
 * @return array{asignaciones: int, asistencias: int, total: int}
 */
function contarDependenciasAlumno(PDO $pdo, string $matricula): array
{
    $matriculaLimpia = trim($matricula);
    if ($matriculaLimpia === '') {
        return ['asignaciones' => 0, 'asistencias' => 0, 'total' => 0];
    }

    $stmtAsig = $pdo->prepare('SELECT COUNT(*) FROM asignaciones_alumno WHERE matricula = :mat');
    $stmtAsig->execute([':mat' => $matriculaLimpia]);
    $asignaciones = (int) $stmtAsig->fetchColumn();

    $stmtAsis = $pdo->prepare('SELECT COUNT(*) FROM asistencias WHERE matricula = :mat');
    $stmtAsis->execute([':mat' => $matriculaLimpia]);
    $asistencias = (int) $stmtAsis->fetchColumn();

    return [
        'asignaciones' => $asignaciones,
        'asistencias'  => $asistencias,
        'total'        => $asignaciones + $asistencias,
    ];
}

/**
 * Obtiene métricas generales sobre los alumnos registrados en el sistema.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{total: int, activos: int, inactivos: int, carreras_representadas: int, total_alumnos: int, alumnos_activos: int, alumnos_inactivos: int, carreras_con_alumnos: int, con_asignacion: int}
 */
function obtenerEstadisticasAlumnos(PDO $pdo): array
{
    $stats = [
        'total'                  => 0,
        'activos'                => 0,
        'inactivos'              => 0,
        'carreras_representadas' => 0,
        'total_alumnos'          => 0,
        'alumnos_activos'        => 0,
        'alumnos_inactivos'      => 0,
        'carreras_con_alumnos'   => 0,
        'con_asignacion'         => 0,
    ];

    try {
        $stmt = $pdo->query('SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN estado = "Activo" THEN 1 ELSE 0 END) AS activos,
            SUM(CASE WHEN estado = "Inactivo" THEN 1 ELSE 0 END) AS inactivos,
            COUNT(DISTINCT id_carrera) AS carreras_representadas
            FROM alumnos');
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila) {
            $total     = (int) ($fila['total'] ?? 0);
            $activos   = (int) ($fila['activos'] ?? 0);
            $inactivos = (int) ($fila['inactivos'] ?? 0);
            $carreras  = (int) ($fila['carreras_representadas'] ?? 0);

            $stats['total']                  = $total;
            $stats['activos']                = $activos;
            $stats['inactivos']              = $inactivos;
            $stats['carreras_representadas'] = $carreras;

            // Alias de compatibilidad bidireccional
            $stats['total_alumnos']          = $total;
            $stats['alumnos_activos']        = $activos;
            $stats['alumnos_inactivos']      = $inactivos;
            $stats['carreras_con_alumnos']   = $carreras;
        }

        // Alumnos con asignación de inglés activa en el ciclo
        $stmtAsig = $pdo->query('SELECT COUNT(DISTINCT matricula) FROM asignaciones_alumno WHERE asignacion_activa = 1');
        $stats['con_asignacion'] = (int) $stmtAsig->fetchColumn();
    } catch (PDOException $e) {
        error_log('[BD Error] Error en obtenerEstadisticasAlumnos: ' . $e->getMessage());
    }

    return $stats;
}
