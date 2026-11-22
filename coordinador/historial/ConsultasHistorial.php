<?php
/**
 * ASISTENCIA QR - Módulo de Historial del Coordinador
 * Archivo: ConsultasHistorial.php
 * Responsabilidad: Capa de acceso a datos y consultas de solo lectura para periodos escolares archivados (cerrados).
 */

declare(strict_types=1);

/**
 * Cuenta la cantidad de periodos escolares archivados (Cerrados) que coinciden con los filtros.
 */
function contarPeriodosHistorial(PDO $pdo, string $busqueda = '', string $filtroAnio = ''): int
{
    $sql = "SELECT COUNT(*) FROM periodos_escolares p WHERE p.estado = 'Cerrado'";
    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= " AND p.nombre LIKE :busqueda";
        $params[':busqueda'] = '%' . $busquedaLimpia . '%';
    }

    $filtroAnioLimpio = trim($filtroAnio);
    if ($filtroAnioLimpio !== '' && ctype_digit($filtroAnioLimpio)) {
        $sql .= " AND :anio IN (YEAR(p.fecha_inicio), YEAR(p.fecha_fin))";
        $params[':anio'] = (int) $filtroAnioLimpio;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene el listado de periodos escolares archivados con métricas agregadas de grupos, docentes y alumnos.
 */
function obtenerPeriodosHistorial(PDO $pdo, string $busqueda = '', string $filtroAnio = '', ?int $limite = null, int $desplazamiento = 0): array
{
    $sql = "SELECT p.id_periodo,
                   p.nombre,
                   p.fecha_inicio,
                   p.fecha_fin,
                   p.estado,
                   (SELECT COUNT(DISTINCT ad.id_grupo) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_grupos,
                   (SELECT COUNT(DISTINCT ad.numero_docente) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_docentes,
                   (SELECT COUNT(DISTINCT aa.matricula) FROM asignaciones_alumno aa WHERE aa.id_periodo = p.id_periodo) AS total_alumnos
              FROM periodos_escolares p
             WHERE p.estado = 'Cerrado'";

    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= " AND p.nombre LIKE :busqueda";
        $params[':busqueda'] = '%' . $busquedaLimpia . '%';
    }

    $filtroAnioLimpio = trim($filtroAnio);
    if ($filtroAnioLimpio !== '' && ctype_digit($filtroAnioLimpio)) {
        $sql .= " AND :anio IN (YEAR(p.fecha_inicio), YEAR(p.fecha_fin))";
        $params[':anio'] = (int) $filtroAnioLimpio;
    }

    $sql .= " ORDER BY p.fecha_fin DESC, p.id_periodo DESC";

    if ($limite !== null) {
        $sql .= " LIMIT :limite OFFSET :desplazamiento";
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    if ($limite !== null) {
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene el resumen general de un periodo cerrado por su ID.
 */
function obtenerResumenPeriodoHistorial(PDO $pdo, int $idPeriodo): ?array
{
    if ($idPeriodo <= 0) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT p.id_periodo,
               p.nombre,
               p.fecha_inicio,
               p.fecha_fin,
               p.estado,
               (SELECT COUNT(DISTINCT ad.id_grupo) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_grupos,
               (SELECT COUNT(DISTINCT ad.numero_docente) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_docentes,
               (SELECT COUNT(DISTINCT aa.matricula) FROM asignaciones_alumno aa WHERE aa.id_periodo = p.id_periodo) AS total_alumnos,
               (SELECT COUNT(*) FROM sesiones_asistencia sa JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente WHERE ad.id_periodo = p.id_periodo) AS total_sesiones
          FROM periodos_escolares p
         WHERE p.id_periodo = :id AND p.estado = 'Cerrado'
         LIMIT 1
    ");
    $stmt->execute([':id' => $idPeriodo]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    return $fila !== false ? $fila : null;
}

/**
 * Cuenta la cantidad de docentes y grupos para un periodo cerrado según los filtros aplicados.
 */
function contarDocentesPeriodoHistorial(PDO $pdo, int $idPeriodo, string $busqueda = '', string $filtroNivel = '', string $filtroGrupo = ''): int
{
    $sql = "SELECT COUNT(*)
              FROM asignaciones_docente ad
              JOIN grupos g ON g.id_grupo = ad.id_grupo
              LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
              JOIN usuarios u ON u.numero_identificador = ad.numero_docente
             WHERE ad.id_periodo = :id";

    $params = [':id' => $idPeriodo];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= " AND (g.nombre_grupo LIKE :busq OR u.nombre LIKE :busq OR u.apellido_paterno LIKE :busq OR u.numero_identificador LIKE :busq)";
        $params[':busq'] = '%' . $busquedaLimpia . '%';
    }

    $filtroNivelLimpio = trim($filtroNivel);
    if ($filtroNivelLimpio !== '') {
        $sql .= " AND n.nombre_level = :nivel";
        $params[':nivel'] = $filtroNivelLimpio;
    }

    $filtroGrupoLimpio = trim($filtroGrupo);
    if ($filtroGrupoLimpio !== '') {
        $sql .= " AND g.nombre_grupo = :grupo";
        $params[':grupo'] = $filtroGrupoLimpio;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene las asignaciones de docentes y grupos para un periodo cerrado con paginación opcional y métricas de sesiones.
 */
function obtenerDocentesPeriodoHistorial(
    PDO $pdo,
    int $idPeriodo,
    string $busqueda = '',
    string $filtroNivel = '',
    string $filtroGrupo = '',
    ?int $limite = null,
    int $desplazamiento = 0
): array {
    $sql = "SELECT ad.id_asignacion_docente,
                   ad.fecha_asignacion,
                   ad.estado AS estado_asignacion,
                   g.id_grupo,
                   g.nombre_grupo,
                   n.id_nivel,
                   n.nombre_level AS nombre_nivel,
                   u.numero_identificador,
                   CONCAT(u.nombre, ' ', u.apellido_paterno, ' ', COALESCE(u.apellido_materno, '')) AS docente_nombre,
                   u.correo_institucional AS docente_correo,
                   (SELECT COUNT(*) FROM asignaciones_alumno aa WHERE aa.id_periodo = ad.id_periodo AND aa.id_grupo = ad.id_grupo) AS alumnos_inscritos,
                   (SELECT COUNT(DISTINCT sa.id_sesion) FROM sesiones_asistencia sa WHERE sa.id_asignacion_docente = ad.id_asignacion_docente AND sa.estado = 'Finalizada') AS total_sesiones
              FROM asignaciones_docente ad
              JOIN grupos g ON g.id_grupo = ad.id_grupo
              LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
              JOIN usuarios u ON u.numero_identificador = ad.numero_docente
             WHERE ad.id_periodo = :id";

    $params = [':id' => $idPeriodo];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= " AND (g.nombre_grupo LIKE :busq OR u.nombre LIKE :busq OR u.apellido_paterno LIKE :busq OR u.numero_identificador LIKE :busq)";
        $params[':busq'] = '%' . $busquedaLimpia . '%';
    }

    $filtroNivelLimpio = trim($filtroNivel);
    if ($filtroNivelLimpio !== '') {
        $sql .= " AND n.nombre_level = :nivel";
        $params[':nivel'] = $filtroNivelLimpio;
    }

    $filtroGrupoLimpio = trim($filtroGrupo);
    if ($filtroGrupoLimpio !== '') {
        $sql .= " AND g.nombre_grupo = :grupo";
        $params[':grupo'] = $filtroGrupoLimpio;
    }

    $sql .= " ORDER BY n.id_nivel ASC, g.nombre_grupo ASC";

    if ($limite !== null) {
        $sql .= " LIMIT :limite OFFSET :desplazamiento";
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    if ($limite !== null) {
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Cuenta la cantidad de inscripciones de alumnos en un periodo cerrado según los filtros aplicados.
 */
function contarAlumnosPeriodoHistorial(
    PDO $pdo,
    int $idPeriodo,
    string $busqueda = '',
    string $filtroNivel = '',
    string $filtroCarrera = '',
    string $filtroGrupo = ''
): int {
    $sql = "SELECT COUNT(*)
              FROM asignaciones_alumno aa
              JOIN alumnos a ON a.matricula = aa.matricula
              JOIN carreras c ON c.id_carrera = a.id_carrera
              JOIN grupos g ON g.id_grupo = aa.id_grupo
              LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
             WHERE aa.id_periodo = :id";

    $params = [':id' => $idPeriodo];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= " AND (a.matricula LIKE :busq OR a.nombre LIKE :busq OR a.apellido_paterno LIKE :busq OR g.nombre_grupo LIKE :busq)";
        $params[':busq'] = '%' . $busquedaLimpia . '%';
    }

    $filtroNivelLimpio = trim($filtroNivel);
    if ($filtroNivelLimpio !== '') {
        $sql .= " AND n.nombre_level = :nivel";
        $params[':nivel'] = $filtroNivelLimpio;
    }

    $filtroCarreraLimpio = trim($filtroCarrera);
    if ($filtroCarreraLimpio !== '') {
        $sql .= " AND c.nombre = :carrera";
        $params[':carrera'] = $filtroCarreraLimpio;
    }

    $filtroGrupoLimpio = trim($filtroGrupo);
    if ($filtroGrupoLimpio !== '') {
        $sql .= " AND g.nombre_grupo = :grupo";
        $params[':grupo'] = $filtroGrupoLimpio;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene las inscripciones de alumnos en un periodo cerrado con paginación opcional y métricas de sesiones por grupo.
 */
function obtenerAlumnosPeriodoHistorial(
    PDO $pdo,
    int $idPeriodo,
    string $busqueda = '',
    string $filtroNivel = '',
    string $filtroCarrera = '',
    string $filtroGrupo = '',
    ?int $limite = null,
    int $desplazamiento = 0
): array {
    $sql = "SELECT aa.id_asignacion_alumno,
                   aa.fecha_inicio,
                   aa.fecha_fin,
                   a.matricula,
                   CONCAT(a.nombre, ' ', a.apellido_paterno, ' ', COALESCE(a.apellido_materno, '')) AS alumno_nombre,
                   a.correo_institucional AS alumno_correo,
                   a.semestre_actual,
                   a.grupo_academico,
                   c.nombre AS nombre_carrera,
                   g.id_grupo,
                   g.nombre_grupo,
                   n.nombre_level AS nombre_nivel,
                   (
                       SELECT CONCAT(ud.nombre, ' ', ud.apellido_paterno)
                         FROM asignaciones_docente ad
                         JOIN usuarios ud ON ud.numero_identificador = ad.numero_docente
                        WHERE ad.id_periodo = aa.id_periodo AND ad.id_grupo = aa.id_grupo
                        LIMIT 1
                   ) AS docente_grupo,
                   (
                       SELECT COUNT(DISTINCT sa.id_sesion)
                         FROM sesiones_asistencia sa
                         JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
                        WHERE ad.id_grupo = aa.id_grupo
                          AND ad.id_periodo = aa.id_periodo
                          AND sa.estado = 'Finalizada'
                   ) AS total_sesiones_grupo,
                   (
                       SELECT COUNT(*)
                         FROM asistencias asi
                         JOIN sesiones_asistencia sa ON sa.id_sesion = asi.id_sesion
                         JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
                        WHERE asi.matricula = aa.matricula
                          AND ad.id_grupo = aa.id_grupo
                          AND ad.id_periodo = aa.id_periodo
                          AND sa.estado = 'Finalizada'
                          AND asi.estado_asistencia = 'Asistencia'
                   ) AS total_asistencias_alumno,
                   (
                       SELECT COUNT(*)
                         FROM asistencias asi
                         JOIN sesiones_asistencia sa ON sa.id_sesion = asi.id_sesion
                         JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
                        WHERE asi.matricula = aa.matricula
                          AND ad.id_grupo = aa.id_grupo
                          AND ad.id_periodo = aa.id_periodo
                          AND sa.estado = 'Finalizada'
                          AND asi.estado_asistencia = 'Falta'
                   ) AS total_faltas_alumno,
                   (
                       SELECT COUNT(*)
                         FROM asistencias asi
                         JOIN sesiones_asistencia sa ON sa.id_sesion = asi.id_sesion
                         JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
                        WHERE asi.matricula = aa.matricula
                          AND ad.id_grupo = aa.id_grupo
                          AND ad.id_periodo = aa.id_periodo
                          AND sa.estado = 'Finalizada'
                          AND asi.estado_asistencia = 'Retardo'
                   ) AS total_retardos_alumno
              FROM asignaciones_alumno aa
              JOIN alumnos a ON a.matricula = aa.matricula
              JOIN carreras c ON c.id_carrera = a.id_carrera
              JOIN grupos g ON g.id_grupo = aa.id_grupo
              LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
             WHERE aa.id_periodo = :id";

    $params = [':id' => $idPeriodo];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= " AND (a.matricula LIKE :busq OR a.nombre LIKE :busq OR a.apellido_paterno LIKE :busq OR g.nombre_grupo LIKE :busq)";
        $params[':busq'] = '%' . $busquedaLimpia . '%';
    }

    $filtroNivelLimpio = trim($filtroNivel);
    if ($filtroNivelLimpio !== '') {
        $sql .= " AND n.nombre_level = :nivel";
        $params[':nivel'] = $filtroNivelLimpio;
    }

    $filtroCarreraLimpio = trim($filtroCarrera);
    if ($filtroCarreraLimpio !== '') {
        $sql .= " AND c.nombre = :carrera";
        $params[':carrera'] = $filtroCarreraLimpio;
    }

    $filtroGrupoLimpio = trim($filtroGrupo);
    if ($filtroGrupoLimpio !== '') {
        $sql .= " AND g.nombre_grupo = :grupo";
        $params[':grupo'] = $filtroGrupoLimpio;
    }

    $sql .= " ORDER BY g.nombre_grupo ASC, a.apellido_paterno ASC, a.nombre ASC";

    if ($limite !== null) {
        $sql .= " LIMIT :limite OFFSET :desplazamiento";
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    if ($limite !== null) {
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los grupos distintos disponibles en el periodo archivado para el filtro contextual.
 */
function obtenerGruposPeriodoHistorial(PDO $pdo, int $idPeriodo): array
{
    $stmt = $pdo->prepare("
        SELECT DISTINCT g.id_grupo, g.nombre_grupo
          FROM grupos g
          JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
         WHERE ad.id_periodo = :id
         ORDER BY g.nombre_grupo ASC
    ");
    $stmt->execute([':id' => $idPeriodo]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene la lista de años disponibles en periodos archivados para el selector de filtros.
 */
function obtenerAniosPeriodosHistorial(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT DISTINCT YEAR(fecha_inicio) AS anio 
          FROM periodos_escolares 
         WHERE estado = 'Cerrado' 
         UNION 
        SELECT DISTINCT YEAR(fecha_fin) AS anio 
          FROM periodos_escolares 
         WHERE estado = 'Cerrado'
         ORDER BY anio DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
