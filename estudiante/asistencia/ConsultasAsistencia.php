<?php
declare(strict_types=1);

/**
 * Consultas compartidas por la vista, el endpoint de polling y el registro.
 * Archivo: estudiante/asistencia/ConsultasAsistencia.php
 */

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

/**
 * Normaliza el nombre de un grupo escolar para que siempre lleve un único prefijo "Grupo ".
 * Ejemplo: "B" -> "Grupo B", "Grupo B" -> "Grupo B", "grupo Grupo B" -> "Grupo B".
 */
function formatearNombreGrupo(?string $nombreGrupo): string
{
    $limpio = trim((string) $nombreGrupo);
    if ($limpio === '') {
        return '';
    }

    $sinPrefijo = trim((string) preg_replace('/^(grupo\s+)+/iu', '', $limpio));
    if ($sinPrefijo === '') {
        return 'Grupo';
    }

    return 'Grupo ' . $sinPrefijo;
}

function obtenerPaseListaAlumno(PDO $pdo, string $matricula): ?array
{
    $zona      = new DateTimeZone('America/Mexico_City');
    $ahora     = new DateTimeImmutable('now', $zona);
    $hoy       = $ahora->format('Y-m-d');
    $inicioDia = $ahora->format('Y-m-d 00:00:00');
    $finDia    = $ahora->modify('+1 day')->format('Y-m-d 00:00:00');

    $sql = "SELECT s.id_sesion, s.fecha_hora_inicio, s.estado AS estado_sesion,
                   g.nombre_grupo, COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                   p.nombre AS nombre_periodo,
                   CONCAT(d.nombre, ' ', d.apellido_paterno,
                          IFNULL(CONCAT(' ', d.apellido_materno), '')) AS nombre_docente,
                   ad.dias_semana, ad.hora_inicio, ad.hora_fin,
                   ast.id_asistencia, ast.estado_asistencia,
                   ast.fecha_hora_escaneo, ast.metodo_registro
              FROM asignaciones_alumno aa
              JOIN alumnos a ON a.matricula = aa.matricula AND a.estado = 'Activo'
              JOIN grupos g ON g.id_grupo = aa.id_grupo
              LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
              JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
              JOIN asignaciones_docente ad
                ON ad.id_grupo = aa.id_grupo
               AND ad.id_periodo = aa.id_periodo
               AND ad.estado = 'Activa'
              JOIN usuarios d
                ON d.numero_identificador = ad.numero_docente
               AND d.id_rol = 2
              JOIN sesiones_asistencia s
                ON s.id_asignacion_docente = ad.id_asignacion_docente
               AND s.estado = 'Iniciada'
              LEFT JOIN asistencias ast
                ON ast.id_sesion = s.id_sesion
               AND ast.matricula = aa.matricula
             WHERE aa.matricula = :matricula
               AND g.estado = 'Activo'
               AND p.estado = 'Activo'
               AND p.fecha_inicio <= :hoy_periodo_ini
               AND p.fecha_fin    >= :hoy_periodo_fin
               AND aa.fecha_inicio <= :hoy_inicio
               AND (aa.fecha_fin IS NULL OR aa.fecha_fin >= :hoy_fin)
               AND s.fecha_hora_inicio >= :inicio_dia
               AND s.fecha_hora_inicio <  :fin_dia
             ORDER BY s.fecha_hora_inicio DESC
             LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':matricula'       => $matricula,
        ':hoy_periodo_ini' => $hoy,
        ':hoy_periodo_fin' => $hoy,
        ':hoy_inicio'      => $hoy,
        ':hoy_fin'         => $hoy,
        ':inicio_dia'      => $inicioDia,
        ':fin_dia'         => $finDia,
    ]);

    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila ?: null;
}

function obtenerNombreGrupoSesion(PDO $pdo, int $idSesion): string
{
    $stmt = $pdo->prepare(
        "SELECT g.nombre_grupo
           FROM sesiones_asistencia s
           JOIN asignaciones_docente ad
             ON ad.id_asignacion_docente = s.id_asignacion_docente
           JOIN grupos g ON g.id_grupo = ad.id_grupo
          WHERE s.id_sesion = :sesion
          LIMIT 1"
    );
    $stmt->execute([':sesion' => $idSesion]);

    return (string) ($stmt->fetchColumn() ?: 'la clase');
}

function obtenerEstadoAsistenciaPrevia(PDO $pdo, int $idSesion, string $matricula): ?string
{
    $stmt = $pdo->prepare(
        'SELECT estado_asistencia FROM asistencias
          WHERE id_sesion = :sesion AND matricula = :matricula
          LIMIT 1'
    );
    $stmt->execute([':sesion' => $idSesion, ':matricula' => $matricula]);

    $valor = $stmt->fetchColumn();
    return $valor === false ? null : (string) $valor;
}

function esSesionVigenteHoy(PDO $pdo, int $idSesion, string $inicioDia, string $finDia): bool
{
    $hoy = substr($inicioDia, 0, 10);

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
           FROM sesiones_asistencia s
           JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
           JOIN grupos g ON g.id_grupo = ad.id_grupo
           JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
          WHERE s.id_sesion = :sesion
            AND s.estado = 'Iniciada'
            AND s.fecha_hora_inicio >= :inicio_dia
            AND s.fecha_hora_inicio <  :fin_dia
            AND ad.estado = 'Activa'
            AND g.estado = 'Activo'
            AND p.estado = 'Activo'
            AND p.fecha_inicio <= :hoy_periodo_ini
            AND p.fecha_fin    >= :hoy_periodo_fin"
    );
    $stmt->execute([
        ':sesion'          => $idSesion,
        ':inicio_dia'      => $inicioDia,
        ':fin_dia'         => $finDia,
        ':hoy_periodo_ini' => $hoy,
        ':hoy_periodo_fin' => $hoy,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

function alumnoInscritoActivo(PDO $pdo, string $matricula, string $hoy): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
           FROM asignaciones_alumno aa
           JOIN alumnos a ON a.matricula = aa.matricula
           JOIN grupos g ON g.id_grupo = aa.id_grupo
           JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
          WHERE aa.matricula = :matricula
            AND a.estado = 'Activo'
            AND g.estado = 'Activo'
            AND p.estado = 'Activo'
            AND p.fecha_inicio <= :hoy_periodo_ini
            AND p.fecha_fin    >= :hoy_periodo_fin
            AND aa.fecha_inicio <= :hoy_inicio
            AND (aa.fecha_fin IS NULL OR aa.fecha_fin >= :hoy_fin)"
    );
    $stmt->execute([
        ':matricula'       => $matricula,
        ':hoy_periodo_ini' => $hoy,
        ':hoy_periodo_fin' => $hoy,
        ':hoy_inicio'      => $hoy,
        ':hoy_fin'         => $hoy,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

function obtenerPeriodosAlumno(PDO $pdo, string $matricula): array
{
    $sql = "SELECT DISTINCT p.id_periodo, p.nombre, p.fecha_inicio, p.fecha_fin, p.estado
              FROM asignaciones_alumno aa
              JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
             WHERE aa.matricula = :matricula
             ORDER BY p.fecha_inicio DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':matricula' => $matricula]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerGruposAlumno(PDO $pdo, string $matricula): array
{
    $sql = "SELECT DISTINCT g.id_grupo, g.nombre_grupo,
                   COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                   p.id_periodo, p.nombre AS nombre_periodo, p.fecha_inicio
              FROM asignaciones_alumno aa
              JOIN grupos g ON g.id_grupo = aa.id_grupo
              LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
              JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
             WHERE aa.matricula = :matricula
             ORDER BY p.fecha_inicio DESC, g.nombre_grupo";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':matricula' => $matricula]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerMetricasAlumno(
    PDO $pdo,
    string $matricula,
    ?int $idPeriodo = null,
    ?int $idGrupo = null
): array {
    $where  = ' WHERE a.matricula = :matricula';
    $params = [':matricula' => $matricula];

    if ($idPeriodo !== null) {
        $where .= ' AND ad.id_periodo = :periodo';
        $params[':periodo'] = $idPeriodo;
    }

    if ($idGrupo !== null) {
        $where .= ' AND ad.id_grupo = :grupo';
        $params[':grupo'] = $idGrupo;
    }

    $sql = "SELECT
                COUNT(*) AS total_sesiones,
                SUM(CASE WHEN a.estado_asistencia = 'Asistencia' THEN 1 ELSE 0 END) AS asistencias,
                SUM(CASE WHEN a.estado_asistencia = 'Retardo'    THEN 1 ELSE 0 END) AS retardos,
                SUM(CASE WHEN a.estado_asistencia = 'Falta'      THEN 1 ELSE 0 END) AS faltas,
                SUM(CASE WHEN a.estado_asistencia = 'Permiso'    THEN 1 ELSE 0 END) AS permisos
              FROM asistencias a
              JOIN sesiones_asistencia s
                ON s.id_sesion = a.id_sesion
              JOIN asignaciones_docente ad
                ON ad.id_asignacion_docente = s.id_asignacion_docente"
            . $where;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $total       = (int) ($fila['total_sesiones'] ?? 0);
    $asistencias = (int) ($fila['asistencias'] ?? 0);
    $retardos    = (int) ($fila['retardos'] ?? 0);
    $faltas      = (int) ($fila['faltas'] ?? 0);
    $permisos    = (int) ($fila['permisos'] ?? 0);

    $presentes  = $asistencias + $retardos + $permisos;
    $porcentaje = $total > 0 ? (int) round(($presentes / $total) * 100) : 0;

    return [
        'total_sesiones' => $total,
        'asistencias'    => $asistencias,
        'retardos'       => $retardos,
        'faltas'         => $faltas,
        'permisos'       => $permisos,
        'presentes'      => $presentes,
        'porcentaje'     => $porcentaje,
    ];
}

function obtenerHistorialAlumno(
    PDO $pdo,
    string $matricula,
    ?int $idPeriodo = null,
    ?int $idGrupo = null,
    int $limite = 20
): array {
    $limite = max(1, min(100, $limite));

    $where  = ' WHERE a.matricula = :matricula';
    $params = [':matricula' => $matricula];

    if ($idPeriodo !== null) {
        $where .= ' AND ad.id_periodo = :periodo';
        $params[':periodo'] = $idPeriodo;
    }

    if ($idGrupo !== null) {
        $where .= ' AND ad.id_grupo = :grupo';
        $params[':grupo'] = $idGrupo;
    }

    $sql = "SELECT a.id_asistencia, a.estado_asistencia, a.metodo_registro,
                   a.fecha_hora_escaneo, a.fecha_registro,
                   s.fecha_hora_inicio,
                   g.nombre_grupo,
                   COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                   p.nombre AS nombre_periodo
              FROM asistencias a
              JOIN sesiones_asistencia s
                ON s.id_sesion = a.id_sesion
              JOIN asignaciones_docente ad
                ON ad.id_asignacion_docente = s.id_asignacion_docente
              JOIN grupos g
                ON g.id_grupo = ad.id_grupo
              LEFT JOIN niveles n
                ON n.id_nivel = g.id_nivel
              JOIN periodos_escolares p
                ON p.id_periodo = ad.id_periodo"
            . $where . "
              ORDER BY s.fecha_hora_inicio DESC
              LIMIT " . $limite;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
