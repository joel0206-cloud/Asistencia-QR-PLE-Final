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

/**
 * Obtiene el periodo escolar vigente (Activo, o Pausado si no hay Activo).
 */
function obtenerPeriodoActivoCoordinador(PDO $pdo): ?array
{
    $stmt = $pdo->query("
        SELECT id_periodo, nombre, fecha_inicio, fecha_fin, estado
          FROM periodos_escolares
         WHERE estado IN ('Activo', 'Pausado')
         ORDER BY FIELD(estado, 'Activo', 'Pausado'), fecha_inicio DESC, id_periodo DESC
         LIMIT 1
    ");
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila !== false ? $fila : null;
}

/**
 * Obtiene todos los periodos vigentes (Activo y Pausado) para selectores de historial.
 */
function obtenerPeriodosVigentesCoordinador(PDO $pdo): array
{
    return $pdo->query("
        SELECT id_periodo, nombre, fecha_inicio, fecha_fin, estado
          FROM periodos_escolares
         WHERE estado IN ('Activo', 'Pausado')
         ORDER BY FIELD(estado, 'Activo', 'Pausado'), fecha_inicio DESC, id_periodo DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Construye las condiciones de estado del periodo para consultas operativas.
 * 'Vigente' equivale a Activo + Pausado.
 */
function condicionesEstadoPeriodoHistorial(string $estadoPeriodo, array &$params, array &$where): void
{
    if ($estadoPeriodo === 'Vigente') {
        $where = ["p.estado IN ('Activo', 'Pausado')"];
        $params = [];
        return;
    }
    $where = ["p.estado = :estado_periodo"];
    $params = [':estado_periodo' => $estadoPeriodo];
}

/**
 * Obtiene los docentes que tienen asignaciones/sesiones en un periodo o estado de periodo.
 */
function obtenerDocentesConSesionesHistorial(PDO $pdo, int $idPeriodo = 0, string $estadoPeriodo = 'Vigente'): array
{
    $params = [];
    $where = [];
    condicionesEstadoPeriodoHistorial($estadoPeriodo, $params, $where);

    if ($idPeriodo > 0) {
        $where[] = "p.id_periodo = :id_periodo";
        $params[':id_periodo'] = $idPeriodo;
    }

    $sql = "
        SELECT DISTINCT u.numero_identificador,
               CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno) AS nombre_completo
          FROM usuarios u
          JOIN asignaciones_docente ad ON ad.numero_docente = u.numero_identificador
          JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
         WHERE " . implode(' AND ', $where) . "
         ORDER BY nombre_completo ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los grupos de inglés con asignaciones en un periodo o estado de periodo.
 */
function obtenerGruposConSesionesHistorial(PDO $pdo, int $idPeriodo = 0, string $estadoPeriodo = 'Vigente'): array
{
    $params = [];
    $where = [];
    condicionesEstadoPeriodoHistorial($estadoPeriodo, $params, $where);

    if ($idPeriodo > 0) {
        $where[] = "p.id_periodo = :id_periodo";
        $params[':id_periodo'] = $idPeriodo;
    }

    $sql = "
        SELECT DISTINCT g.id_grupo,
               g.nombre_grupo,
               n.nombre_level
          FROM grupos g
          LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
          JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
          JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
         WHERE " . implode(' AND ', $where) . "
         ORDER BY n.nombre_level ASC, g.nombre_grupo ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Construye dinámicamente la cláusula WHERE y parámetros para consultar sesiones de asistencia del coordinador.
 */
function construirWhereSesionesCoordinador(
    string $estadoPeriodo = 'Vigente',
    int $idPeriodo = 0,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroGrupo = 0,
    string $filtroEstado = ''
): array {
    $where = [];
    $params = [];
    condicionesEstadoPeriodoHistorial($estadoPeriodo, $params, $where);

    if ($idPeriodo > 0) {
        $where[] = "p.id_periodo = :id_periodo";
        $params[':id_periodo'] = $idPeriodo;
    }

    $busq = trim($busqueda);
    if ($busq !== '') {
        $where[] = "(CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno) LIKE :busq_doc
                  OR u.numero_identificador LIKE :busq_num
                  OR g.nombre_grupo LIKE :busq_gpo
                  OR n.nombre_level LIKE :busq_niv
                  OR p.nombre LIKE :busq_per)";
        $like = '%' . $busq . '%';
        $params[':busq_doc'] = $like;
        $params[':busq_num'] = $like;
        $params[':busq_gpo'] = $like;
        $params[':busq_niv'] = $like;
        $params[':busq_per'] = $like;
    }

    $doc = trim($filtroDocente);
    if ($doc !== '') {
        $where[] = "ad.numero_docente = :docente";
        $params[':docente'] = $doc;
    }

    if ($filtroGrupo > 0) {
        $where[] = "ad.id_grupo = :id_grupo";
        $params[':id_grupo'] = $filtroGrupo;
    }

    if (in_array($filtroEstado, ['Iniciada', 'Finalizada'], true)) {
        $where[] = "sa.estado = :estado_sesion";
        $params[':estado_sesion'] = $filtroEstado;
    }

    return [implode(' AND ', $where), $params];
}

/**
 * Cuenta las sesiones de asistencia emitidas por docentes según filtros y estado del periodo.
 */
function contarSesionesHistorialCoordinador(
    PDO $pdo,
    string $estadoPeriodo = 'Vigente',
    int $idPeriodo = 0,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroGrupo = 0,
    string $filtroEstado = ''
): int {
    [$whereSql, $params] = construirWhereSesionesCoordinador($estadoPeriodo, $idPeriodo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);

    $sql = "
        SELECT COUNT(DISTINCT sa.id_sesion)
          FROM sesiones_asistencia sa
          JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
          JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
          JOIN usuarios u ON u.numero_identificador = ad.numero_docente
          JOIN grupos g ON g.id_grupo = ad.id_grupo
          LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
         WHERE $whereSql
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene las sesiones de asistencia emitidas por los docentes con métricas de pase de lista.
 */
function obtenerSesionesHistorialCoordinador(
    PDO $pdo,
    string $estadoPeriodo = 'Vigente',
    int $idPeriodo = 0,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroGrupo = 0,
    string $filtroEstado = '',
    ?int $limite = null,
    int $desplazamiento = 0
): array {
    [$whereSql, $params] = construirWhereSesionesCoordinador($estadoPeriodo, $idPeriodo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);

    $sql = "
        SELECT sa.id_sesion,
               sa.fecha_hora_inicio,
               sa.fecha_hora_fin,
               sa.estado,
               ad.id_asignacion_docente,
               ad.numero_docente,
               CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno) AS nombre_docente,
               ad.dias_semana,
               ad.hora_inicio,
               ad.hora_fin,
               g.id_grupo,
               g.nombre_grupo,
               COALESCE(n.nombre_level, 'N/A') AS nombre_level,
               p.id_periodo,
               p.nombre AS nombre_periodo,
               p.estado AS estado_periodo,
               (SELECT COUNT(DISTINCT aa.matricula)
                  FROM asignaciones_alumno aa
                 WHERE aa.id_grupo = ad.id_grupo
                   AND aa.id_periodo = ad.id_periodo) AS total_alumnos,
               SUM(CASE WHEN a.estado_asistencia = 'Asistencia' THEN 1 ELSE 0 END) AS total_presentes,
               SUM(CASE WHEN a.estado_asistencia = 'Falta' THEN 1 ELSE 0 END) AS total_inasistencias,
               SUM(CASE WHEN a.estado_asistencia = 'Retardo' THEN 1 ELSE 0 END) AS total_retardos,
               SUM(CASE WHEN a.estado_asistencia = 'Permiso' THEN 1 ELSE 0 END) AS total_justificados
          FROM sesiones_asistencia sa
          JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
          JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
          JOIN usuarios u ON u.numero_identificador = ad.numero_docente
          JOIN grupos g ON g.id_grupo = ad.id_grupo
          LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
          LEFT JOIN asistencias a ON a.id_sesion = sa.id_sesion
         WHERE $whereSql
         GROUP BY sa.id_sesion, sa.fecha_hora_inicio, sa.fecha_hora_fin, sa.estado,
                  ad.id_asignacion_docente, ad.numero_docente, u.nombre, u.apellido_paterno, u.apellido_materno,
                  ad.dias_semana, ad.hora_inicio, ad.hora_fin,
                  g.id_grupo, g.nombre_grupo, n.nombre_level,
                  p.id_periodo, p.nombre, p.estado
         ORDER BY sa.fecha_hora_inicio DESC, sa.id_sesion DESC
    ";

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
 * Obtiene los datos de cabecera de una sesión específica para auditoría del coordinador.
 */
function obtenerDetalleSesionCoordinador(PDO $pdo, int $idSesion): ?array
{
    if ($idSesion <= 0) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT sa.id_sesion,
               sa.fecha_hora_inicio,
               sa.fecha_hora_fin,
               sa.estado,
               ad.id_asignacion_docente,
               ad.numero_docente,
               CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno) AS nombre_docente,
               ad.dias_semana,
               ad.hora_inicio,
               ad.hora_fin,
               g.id_grupo,
               g.nombre_grupo,
               COALESCE(n.nombre_level, 'N/A') AS nombre_level,
               p.id_periodo,
               p.nombre AS nombre_periodo,
               p.estado AS estado_periodo
          FROM sesiones_asistencia sa
          JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
          JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
          JOIN usuarios u ON u.numero_identificador = ad.numero_docente
          JOIN grupos g ON g.id_grupo = ad.id_grupo
          LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
         WHERE sa.id_sesion = :id_sesion
         LIMIT 1
    ");
    $stmt->execute([':id_sesion' => $idSesion]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila !== false ? $fila : null;
}

/**
 * Obtiene el listado completo de alumnos de la sesión y su estado de asistencia registrado.
 */
function obtenerAsistenciasSesionCoordinador(PDO $pdo, int $idSesion, int $idGrupo, int $idPeriodo): array
{
    $stmt = $pdo->prepare("
        SELECT al.matricula,
               CONCAT_WS(' ', al.apellido_paterno, al.apellido_materno, al.nombre) AS nombre_completo,
               al.grupo_academico,
               COALESCE(c.nombre, 'Sin carrera') AS nombre_carrera,
               COALESCE(a.estado_asistencia, 'Sin registro') AS estado_asistencia,
               COALESCE(a.metodo_registro, '-') AS metodo,
               COALESCE(a.fecha_hora_escaneo, a.fecha_registro) AS fecha_hora
          FROM asignaciones_alumno aa
          JOIN alumnos al ON al.matricula = aa.matricula
          LEFT JOIN carreras c ON c.id_carrera = al.id_carrera
          LEFT JOIN asistencias a ON a.matricula = aa.matricula AND a.id_sesion = :id_sesion
         WHERE aa.id_grupo = :id_grupo
           AND aa.id_periodo = :id_periodo
         ORDER BY al.apellido_paterno ASC, al.apellido_materno ASC, al.nombre ASC
    ");
    $stmt->execute([
        ':id_sesion' => $idSesion,
        ':id_grupo' => $idGrupo,
        ':id_periodo' => $idPeriodo,
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * =========================================================================
 * REPORTES GENERALES DE PERIODOS TERMINADOS (COORDINADOR)
 * =========================================================================
 */

/**
 * Obtiene el catálogo de periodos escolares cerrados para el selector de reportes.
 *
 * @return array<int, array<string, mixed>>
 */
function obtenerPeriodosCerradosParaReporte(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT id_periodo, nombre, fecha_inicio, fecha_fin
          FROM periodos_escolares
         WHERE estado = 'Cerrado'
         ORDER BY fecha_fin DESC, id_periodo DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los niveles académicos asociados a los grupos de un periodo específico.
 *
 * @return array<int, array<string, mixed>>
 */
function obtenerNivelesDisponiblesPeriodo(PDO $pdo, int $idPeriodo): array
{
    $stmt = $pdo->prepare("
        SELECT DISTINCT n.id_nivel, n.nombre_level
          FROM grupos g
          JOIN niveles n ON n.id_nivel = g.id_nivel
          JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
         WHERE ad.id_periodo = :id
         ORDER BY n.nombre_level ASC
    ");
    $stmt->execute([':id' => $idPeriodo]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene métricas ejecutivas consolidadas de un periodo escolar concluido.
 *
 * @return array<string, int|float>
 */
function obtenerMetricasPeriodoTerminado(PDO $pdo, int $idPeriodo): array
{
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(DISTINCT ad.id_grupo) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_grupos,
            (SELECT COUNT(DISTINCT ad.numero_docente) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_docentes,
            (SELECT COUNT(DISTINCT aa.matricula) FROM asignaciones_alumno aa WHERE aa.id_periodo = p.id_periodo) AS total_alumnos,
            (SELECT COUNT(DISTINCT sa.id_sesion) FROM sesiones_asistencia sa 
             JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente 
             WHERE ad.id_periodo = p.id_periodo AND sa.estado = 'Finalizada') AS total_clases,
            (SELECT COUNT(*) FROM asistencias a 
             JOIN sesiones_asistencia sa ON sa.id_sesion = a.id_sesion 
             JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente 
             WHERE ad.id_periodo = p.id_periodo AND a.estado_asistencia = 'Asistencia') AS total_asistencias,
            (SELECT COUNT(*) FROM asistencias a 
             JOIN sesiones_asistencia sa ON sa.id_sesion = a.id_sesion 
             JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente 
             WHERE ad.id_periodo = p.id_periodo AND a.estado_asistencia = 'Falta') AS total_faltas,
            (SELECT COUNT(*) FROM asistencias a 
             JOIN sesiones_asistencia sa ON sa.id_sesion = a.id_sesion 
             JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente 
             WHERE ad.id_periodo = p.id_periodo AND a.estado_asistencia = 'Retardo') AS total_retardos,
            (SELECT COUNT(*) FROM asistencias a 
             JOIN sesiones_asistencia sa ON sa.id_sesion = a.id_sesion 
             JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente 
             WHERE ad.id_periodo = p.id_periodo AND a.estado_asistencia = 'Justificado') AS total_justificados
        FROM periodos_escolares p
        WHERE p.id_periodo = :id_periodo
        LIMIT 1
    ");
    $stmt->execute([':id_periodo' => $idPeriodo]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$res) {
        return [
            'total_grupos'       => 0,
            'total_docentes'     => 0,
            'total_alumnos'      => 0,
            'total_clases'       => 0,
            'total_asistencias'  => 0,
            'total_faltas'       => 0,
            'total_retardos'     => 0,
            'total_justificados' => 0,
            'promedio_general'   => 0.0,
        ];
    }

    $totalRegistros = (int) $res['total_asistencias'] + (int) $res['total_faltas'] + (int) $res['total_retardos'] + (int) $res['total_justificados'];
    $asistenciaEfectiva = (int) $res['total_asistencias'] + ((int) $res['total_retardos'] * 0.8);
    $res['promedio_general'] = $totalRegistros > 0 ? round(($asistenciaEfectiva / $totalRegistros) * 100, 1) : 0.0;

    return $res;
}

/**
 * Cuenta la cantidad de grupos en el reporte general de periodo terminado con filtros.
 */
function contarGruposReportePeriodoTerminado(PDO $pdo, int $idPeriodo, string $busqueda = '', string $filtroDocente = '', int $filtroNivel = 0): int
{
    $sql = "SELECT COUNT(*)
              FROM asignaciones_docente ad
              JOIN grupos g ON g.id_grupo = ad.id_grupo
              LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
              JOIN usuarios u ON u.numero_identificador = ad.numero_docente
             WHERE ad.id_periodo = :id_periodo";
    $params = [':id_periodo' => $idPeriodo];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= " AND (g.nombre_grupo LIKE :busq OR n.nombre_level LIKE :busq OR CONCAT(u.nombre, ' ', u.apellido_paterno) LIKE :busq)";
        $params[':busq'] = '%' . $busquedaLimpia . '%';
    }
    $filtroDocenteLimpio = trim($filtroDocente);
    if ($filtroDocenteLimpio !== '') {
        $sql .= " AND ad.numero_docente = :docente";
        $params[':docente'] = $filtroDocenteLimpio;
    }
    if ($filtroNivel > 0) {
        $sql .= " AND g.id_nivel = :nivel";
        $params[':nivel'] = $filtroNivel;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene el listado consolidado de grupos y desempeño de asistencias en un periodo concluido.
 *
 * @return array<int, array<string, mixed>>
 */
function obtenerGruposReportePeriodoTerminado(
    PDO $pdo,
    int $idPeriodo,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroNivel = 0,
    ?int $limite = null,
    int $desplazamiento = 0
): array {
    $sql = "SELECT 
                ad.id_asignacion_docente,
                ad.id_grupo,
                ad.id_periodo,
                g.nombre_grupo,
                g.id_nivel,
                COALESCE(n.nombre_level, 'Sin nivel') AS nombre_nivel,
                COALESCE(n.nombre_level, 'Sin nivel') AS nombre_level,
                u.numero_identificador AS numero_docente,
                CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno) AS nombre_docente,
                (SELECT COUNT(*) FROM asignaciones_alumno aa WHERE aa.id_periodo = ad.id_periodo AND aa.id_grupo = ad.id_grupo) AS total_alumnos,
                (SELECT COUNT(*) FROM sesiones_asistencia sa WHERE sa.id_asignacion_docente = ad.id_asignacion_docente AND sa.estado = 'Finalizada') AS total_clases,
                (SELECT COUNT(*) FROM asistencias a 
                 JOIN sesiones_asistencia sa ON sa.id_sesion = a.id_sesion 
                 WHERE sa.id_asignacion_docente = ad.id_asignacion_docente AND a.estado_asistencia = 'Asistencia') AS total_asistencias,
                (SELECT COUNT(*) FROM asistencias a 
                 JOIN sesiones_asistencia sa ON sa.id_sesion = a.id_sesion 
                 WHERE sa.id_asignacion_docente = ad.id_asignacion_docente AND a.estado_asistencia = 'Falta') AS total_faltas,
                (SELECT COUNT(*) FROM asistencias a 
                 JOIN sesiones_asistencia sa ON sa.id_sesion = a.id_sesion 
                 WHERE sa.id_asignacion_docente = ad.id_asignacion_docente AND a.estado_asistencia = 'Retardo') AS total_retardos,
                (SELECT COUNT(*) FROM asistencias a 
                 JOIN sesiones_asistencia sa ON sa.id_sesion = a.id_sesion 
                 WHERE sa.id_asignacion_docente = ad.id_asignacion_docente AND a.estado_asistencia = 'Justificado') AS total_justificados
            FROM asignaciones_docente ad
            JOIN grupos g ON g.id_grupo = ad.id_grupo
            LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
            JOIN usuarios u ON u.numero_identificador = ad.numero_docente
            WHERE ad.id_periodo = :id_periodo";

    $params = [':id_periodo' => $idPeriodo];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= " AND (g.nombre_grupo LIKE :busq OR n.nombre_level LIKE :busq OR CONCAT(u.nombre, ' ', u.apellido_paterno) LIKE :busq)";
        $params[':busq'] = '%' . $busquedaLimpia . '%';
    }
    $filtroDocenteLimpio = trim($filtroDocente);
    if ($filtroDocenteLimpio !== '') {
        $sql .= " AND ad.numero_docente = :docente";
        $params[':docente'] = $filtroDocenteLimpio;
    }
    if ($filtroNivel > 0) {
        $sql .= " AND g.id_nivel = :nivel";
        $params[':nivel'] = $filtroNivel;
    }

    $sql .= " ORDER BY g.nombre_grupo ASC";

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
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($filas as &$f) {
        $totalReg = (int) $f['total_asistencias'] + (int) $f['total_faltas'] + (int) $f['total_retardos'] + (int) $f['total_justificados'];
        $asistEfectiva = (int) $f['total_asistencias'] + ((int) $f['total_retardos'] * 0.8);
        $f['promedio_asistencia'] = $totalReg > 0 ? round(($asistEfectiva / $totalReg) * 100, 1) : 0.0;
    }
    unset($f);

    return $filas;
}
