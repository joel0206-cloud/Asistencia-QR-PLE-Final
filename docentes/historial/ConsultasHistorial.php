<?php
/**
 * ASISTENCIA QR - Portal Docente
 * Archivo: ConsultasHistorial.php
 * Responsabilidad: Consultas optimizadas de solo lectura para el historial de pases de lista del docente.
 */

declare(strict_types=1);

/**
 * Obtiene el periodo escolar vigente actual (Activo, o Pausado si no hay Activo).
 */
function obtenerPeriodoActivoDocente(PDO $pdo): ?array
{
    $stmt = $pdo->query("SELECT id_periodo, nombre, fecha_inicio, fecha_fin, estado
                           FROM periodos_escolares
                          WHERE estado IN ('Activo', 'Pausado')
                          ORDER BY FIELD(estado, 'Activo', 'Pausado'), fecha_inicio DESC
                          LIMIT 1");
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila ?: null;
}

/**
 * Obtiene los periodos vigentes (Activo y Pausado) donde el docente tiene asignaciones.
 */
function obtenerPeriodosVigentesDocente(PDO $pdo, string $numeroDocente): array
{
    $stmt = $pdo->prepare(
        "SELECT p.id_periodo, p.nombre, p.fecha_inicio, p.fecha_fin, p.estado
           FROM periodos_escolares p
           INNER JOIN asignaciones_docente ad ON ad.id_periodo = p.id_periodo
          WHERE ad.numero_docente = :docente
            AND ad.estado = 'Activa'
            AND p.estado IN ('Activo', 'Pausado')
          GROUP BY p.id_periodo, p.nombre, p.fecha_inicio, p.fecha_fin, p.estado
          ORDER BY FIELD(p.estado, 'Activo', 'Pausado'), p.fecha_inicio DESC"
    );
    $stmt->execute([':docente' => $numeroDocente]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene la lista de periodos cerrados en los que el docente impartió clases.
 */
function obtenerPeriodosCerradosDocente(PDO $pdo, string $numeroDocente): array
{
    $sql = "SELECT DISTINCT p.id_periodo, p.nombre, p.fecha_inicio, p.fecha_fin, p.estado
              FROM periodos_escolares p
              INNER JOIN asignaciones_docente ad ON ad.id_periodo = p.id_periodo
             WHERE ad.numero_docente = :docente
               AND p.estado = 'Cerrado'
             ORDER BY p.fecha_inicio DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':docente' => $numeroDocente]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene la lista de periodos en los que el docente tiene sesiones de clase registradas.
 */
function obtenerPeriodosHistorialDocente(PDO $pdo, string $numeroDocente): array
{
    $sql = "SELECT DISTINCT p.id_periodo, p.nombre, p.fecha_inicio, p.fecha_fin, p.estado
              FROM periodos_escolares p
              INNER JOIN asignaciones_docente ad ON ad.id_periodo = p.id_periodo
             WHERE ad.numero_docente = :docente
             ORDER BY p.fecha_inicio DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':docente' => $numeroDocente]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los grupos del docente que tienen sesiones registradas.
 */
function obtenerGruposHistorialDocente(PDO $pdo, string $numeroDocente, int $idPeriodo = 0, bool $soloActivos = false): array
{
    $sql = "SELECT DISTINCT g.id_grupo, g.nombre_grupo, n.nombre_level
              FROM grupos g
              INNER JOIN niveles n ON n.id_nivel = g.id_nivel
              INNER JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
              INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
             WHERE ad.numero_docente = :docente";
    $params = [':docente' => $numeroDocente];

    if ($idPeriodo > 0) {
        $sql .= " AND ad.id_periodo = :periodo";
        $params[':periodo'] = $idPeriodo;
    }
    if ($soloActivos) {
        $sql .= " AND p.estado IN ('Activo', 'Pausado') AND ad.estado = 'Activa' AND g.estado = 'Activo'";
    }

    $sql .= " ORDER BY n.nombre_level ASC, g.nombre_grupo ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Construye condiciones WHERE y parámetros para el historial de sesiones del docente.
 */
function condicionesHistorialDocente(
    string $numeroDocente,
    string $busqueda,
    int $periodo,
    int $grupo,
    string $estado,
    string $fechaDesde,
    string $fechaHasta,
    array &$params,
    ?string $estadoPeriodo = null
): string {
    $params = [':docente' => $numeroDocente];
    $where = " WHERE ad.numero_docente = :docente";

    if ($busqueda !== '') {
        $where .= " AND (g.nombre_grupo LIKE :busqueda OR n.nombre_level LIKE :busqueda OR p.nombre LIKE :busqueda)";
        $params[':busqueda'] = '%' . $busqueda . '%';
    }

    if ($periodo > 0) {
        $where .= " AND ad.id_periodo = :periodo";
        $params[':periodo'] = $periodo;
    }

    if ($estadoPeriodo === 'Vigente') {
        $where .= " AND p.estado IN ('Activo', 'Pausado')";
    } elseif ($estadoPeriodo !== null && in_array($estadoPeriodo, ['Activo', 'Pausado', 'Cerrado'], true)) {
        $where .= " AND p.estado = :estado_periodo";
        $params[':estado_periodo'] = $estadoPeriodo;
    }

    if ($grupo > 0) {
        $where .= " AND ad.id_grupo = :grupo";
        $params[':grupo'] = $grupo;
    }

    if ($estado !== '' && in_array($estado, ['Iniciada', 'Finalizada'], true)) {
        $where .= " AND s.estado = :estado";
        $params[':estado'] = $estado;
    }

    if ($fechaDesde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
        $where .= " AND DATE(s.fecha_hora_inicio) >= :fecha_desde";
        $params[':fecha_desde'] = $fechaDesde;
    }

    if ($fechaHasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
        $where .= " AND DATE(s.fecha_hora_inicio) <= :fecha_hasta";
        $params[':fecha_hasta'] = $fechaHasta;
    }

    return $where;
}

/**
 * Cuenta el total de sesiones que cumplen los filtros del docente.
 *
 * @param PDO $pdo
 * @param string $numeroDocente
 * @param string $busqueda
 * @param int $periodo
 * @param int $grupo
 * @param string $estado
 * @param string $fechaDesde
 * @param string $fechaHasta
 * @param string|null $estadoPeriodo
 * @return int
 */
function contarSesionesHistorialDocente(
    PDO $pdo,
    string $numeroDocente,
    string $busqueda = '',
    int $periodo = 0,
    int $grupo = 0,
    string $estado = '',
    string $fechaDesde = '',
    string $fechaHasta = '',
    ?string $estadoPeriodo = null
): int {
    $params = [];
    $where = condicionesHistorialDocente($numeroDocente, $busqueda, $periodo, $grupo, $estado, $fechaDesde, $fechaHasta, $params, $estadoPeriodo);
    $sql = "SELECT COUNT(*)
              FROM sesiones_asistencia s
              INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
              INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
              INNER JOIN niveles n ON n.id_nivel = g.id_nivel
              INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo" . $where;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene las sesiones del historial con métricas de asistencia, faltas y retardos calculadas.
 *
 * @param PDO $pdo
 * @param string $numeroDocente
 * @param string $busqueda
 * @param int $periodo
 * @param int $grupo
 * @param string $estado
 * @param string $fechaDesde
 * @param string $fechaHasta
 * @param int|null $limite
 * @param int $desplazamiento
 * @param string|null $estadoPeriodo
 * @return array<int, array<string, mixed>>
 */
function obtenerSesionesHistorialDocente(
    PDO $pdo,
    string $numeroDocente,
    string $busqueda = '',
    int $periodo = 0,
    int $grupo = 0,
    string $estado = '',
    string $fechaDesde = '',
    string $fechaHasta = '',
    ?int $limite = null,
    int $desplazamiento = 0,
    ?string $estadoPeriodo = null
): array {
    $params = [];
    $where = condicionesHistorialDocente($numeroDocente, $busqueda, $periodo, $grupo, $estado, $fechaDesde, $fechaHasta, $params, $estadoPeriodo);

    $sql = "SELECT s.id_sesion, s.id_asignacion_docente, s.fecha_hora_inicio, s.fecha_hora_fin, s.estado,
                   DATE(s.fecha_hora_inicio) AS fecha_emision,
                   TIME(s.fecha_hora_inicio) AS hora_emision,
                   g.id_grupo, g.nombre_grupo,
                   n.id_nivel, n.nombre_level,
                   p.id_periodo, p.nombre AS nombre_periodo, p.fecha_inicio AS periodo_inicio, p.fecha_fin AS periodo_fin,
                   ad.dias_semana, ad.hora_inicio AS horario_inicio, ad.hora_fin AS horario_fin,
                   CASE
                       WHEN s.estado = 'Finalizada' THEN COUNT(DISTINCT a.matricula)
                       ELSE (SELECT COUNT(DISTINCT aa.matricula) FROM asignaciones_alumno aa 
                              WHERE aa.id_grupo = ad.id_grupo AND aa.id_periodo = ad.id_periodo
                                AND aa.fecha_fin IS NULL)
                   END AS total_alumnos_grupo,
                   COUNT(a.id_asistencia) AS total_registros,
                   SUM(CASE WHEN a.estado_asistencia = 'Asistencia' THEN 1 ELSE 0 END) AS total_asistencias,
                   SUM(CASE WHEN a.estado_asistencia = 'Retardo' THEN 1 ELSE 0 END) AS total_retardos,
                   SUM(CASE WHEN a.estado_asistencia = 'Falta' THEN 1 ELSE 0 END) AS total_faltas,
                   SUM(CASE WHEN a.estado_asistencia = 'Permiso' THEN 1 ELSE 0 END) AS total_permisos,
                   SUM(CASE WHEN a.metodo_registro = 'QR' THEN 1 ELSE 0 END) AS total_qr,
                   SUM(CASE WHEN a.metodo_registro = 'Manual' THEN 1 ELSE 0 END) AS total_manual
              FROM sesiones_asistencia s
              INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
              INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
              INNER JOIN niveles n ON n.id_nivel = g.id_nivel
              INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
              LEFT JOIN asistencias a ON a.id_sesion = s.id_sesion"
        . $where
        . " GROUP BY s.id_sesion, s.id_asignacion_docente, s.fecha_hora_inicio, s.fecha_hora_fin, s.estado,
                     g.id_grupo, g.nombre_grupo, n.id_nivel, n.nombre_level,
                     p.id_periodo, p.nombre, p.fecha_inicio, p.fecha_fin,
                     ad.dias_semana, ad.hora_inicio, ad.hora_fin
            ORDER BY s.fecha_hora_inicio DESC, s.id_sesion DESC";

    if ($limite !== null && $limite > 0) {
        $sql .= " LIMIT :limite OFFSET :desplazamiento";
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $clave => $valor) {
        $stmt->bindValue($clave, $valor);
    }
    if ($limite !== null && $limite > 0) {
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * =========================================================================
 * CONSULTAS PARA REPORTES ACADÉMICOS Y OBSERVACIONES
 * =========================================================================
 */

/**
 * Obtiene los periodos escolares donde el docente tiene grupos asignados.
 */
function obtenerPeriodosDocenteParaReportes(PDO $pdo, string $numeroDocente): array
{
    $sql = "SELECT DISTINCT p.id_periodo, p.nombre, p.nombre AS nombre_periodo, p.fecha_inicio, p.fecha_fin, p.estado
              FROM periodos_escolares p
              INNER JOIN asignaciones_docente ad ON ad.id_periodo = p.id_periodo
             WHERE ad.numero_docente = :docente
             ORDER BY p.fecha_inicio DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':docente' => $numeroDocente]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los periodos vigentes (Activo y Pausado) donde el docente tiene grupos asignados.
 */
function obtenerPeriodosDocenteParaReportesActivo(PDO $pdo, string $numeroDocente): array
{
    $sql = "SELECT p.id_periodo, p.nombre, p.nombre AS nombre_periodo, p.fecha_inicio, p.fecha_fin, p.estado
              FROM periodos_escolares p
              INNER JOIN asignaciones_docente ad ON ad.id_periodo = p.id_periodo
             WHERE ad.numero_docente = :docente
               AND p.estado IN ('Activo', 'Pausado')
               AND ad.estado = 'Activa'
             GROUP BY p.id_periodo, p.nombre, p.fecha_inicio, p.fecha_fin, p.estado
             ORDER BY FIELD(p.estado, 'Activo', 'Pausado'), p.fecha_inicio DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':docente' => $numeroDocente]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los grupos del docente para un periodo específico.
 */
function obtenerGruposDocenteParaReportes(PDO $pdo, string $numeroDocente, int $idPeriodo = 0, bool $soloActivos = false): array
{
    $sql = "SELECT DISTINCT g.id_grupo, g.nombre_grupo, n.nombre_level, p.id_periodo, p.nombre AS nombre_periodo
              FROM grupos g
              INNER JOIN niveles n ON n.id_nivel = g.id_nivel
              INNER JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
              INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
             WHERE ad.numero_docente = :docente";
    $params = [':docente' => $numeroDocente];

    if ($idPeriodo > 0) {
        $sql .= " AND ad.id_periodo = :periodo";
        $params[':periodo'] = $idPeriodo;
    }
    if ($soloActivos) {
        $sql .= " AND p.estado IN ('Activo', 'Pausado') AND ad.estado = 'Activa' AND g.estado = 'Activo'";
    }

    $sql .= " ORDER BY n.nombre_level ASC, g.nombre_grupo ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene el total de clases finalizadas impartidas a un grupo por el docente.
 *
 * @param PDO $pdo
 * @param string $numeroDocente
 * @param int $idGrupo
 * @param int $idPeriodo
 * @return int
 */
function obtenerTotalClasesGrupo(PDO $pdo, string $numeroDocente, int $idGrupo, int $idPeriodo): int
{
    $sql = "SELECT COUNT(DISTINCT s.id_sesion)
              FROM sesiones_asistencia s
              INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
             WHERE ad.numero_docente = :docente
               AND ad.id_grupo = :grupo
               AND ad.id_periodo = :periodo
               AND s.estado = 'Finalizada'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':docente' => $numeroDocente, ':grupo' => $idGrupo, ':periodo' => $idPeriodo]);
    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene el concentrado de alumnos, asistencias, incidencias y notas para un grupo y periodo.
 *
 * @param PDO $pdo
 * @param string $numeroDocente
 * @param int $idGrupo
 * @param int $idPeriodo
 * @return array<int, array<string, mixed>>
 */
function obtenerReporteAcademicoAlumnos(PDO $pdo, string $numeroDocente, int $idGrupo, int $idPeriodo): array
{
    $totalSesiones = obtenerTotalClasesGrupo($pdo, $numeroDocente, $idGrupo, $idPeriodo);

    $sql = "SELECT a.matricula,
                   a.nombre,
                   a.apellido_paterno,
                   a.apellido_materno,
                   CONCAT(a.nombre, ' ', a.apellido_paterno, IFNULL(CONCAT(' ', a.apellido_materno), '')) AS nombre_completo,
                   a.grupo_academico,
                   COALESCE(c.nombre, 'Sin carrera asignada') AS nombre_carrera,
                   COUNT(CASE WHEN r.estado_asistencia = 'Asistencia' THEN 1 END) AS total_asistencias,
                   COUNT(CASE WHEN r.estado_asistencia = 'Retardo' THEN 1 END) AS total_retardos,
                   COUNT(CASE WHEN r.estado_asistencia = 'Permiso' THEN 1 END) AS total_permisos,
                   COUNT(CASE WHEN r.estado_asistencia = 'Falta' THEN 1 END) AS total_faltas,
                   GROUP_CONCAT(
                       DISTINCT CASE 
                           WHEN r.observacion IS NOT NULL AND TRIM(r.observacion) != '' 
                           THEN CONCAT(DATE_FORMAT(r.fecha_hora_inicio, '%d/%m'), ' (', r.estado_asistencia, '): ', r.observacion)
                           ELSE NULL 
                       END 
                       SEPARATOR ' | '
                   ) AS observaciones_acumuladas
              FROM asignaciones_alumno aa
              INNER JOIN alumnos a ON a.matricula = aa.matricula
              LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
              LEFT JOIN (
                  SELECT a2.matricula, a2.estado_asistencia, a2.observacion, s2.fecha_hora_inicio
                    FROM asistencias a2
                    INNER JOIN sesiones_asistencia s2 ON s2.id_sesion = a2.id_sesion
                    INNER JOIN asignaciones_docente ad2 ON ad2.id_asignacion_docente = s2.id_asignacion_docente
                   WHERE ad2.id_grupo = :grupo_sub 
                     AND ad2.id_periodo = :periodo_sub 
                     AND ad2.numero_docente = :docente
                     AND s2.estado = 'Finalizada'
              ) r ON r.matricula = a.matricula
             WHERE aa.id_grupo = :grupo 
               AND aa.id_periodo = :periodo 
               AND aa.fecha_fin IS NULL
               AND a.estado = 'Activo'
             GROUP BY a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno, a.grupo_academico, c.nombre
             ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':grupo_sub'   => $idGrupo,
        ':periodo_sub' => $idPeriodo,
        ':docente'     => $numeroDocente,
        ':grupo'       => $idGrupo,
        ':periodo'     => $idPeriodo
    ]);
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Enriquecer cada fila con cálculos de porcentaje y semáforo
    foreach ($filas as &$f) {
        $asist = (int) $f['total_asistencias'];
        $ret = (int) $f['total_retardos'];
        $perm = (int) $f['total_permisos'];
        $faltas = (int) $f['total_faltas'];

        // Se considera asistencia cumplida las Asistencias plenas. (Los permisos no penalizan pero no son clase presencial)
        if ($totalSesiones > 0) {
            $porcentaje = round(($asist / $totalSesiones) * 100, 1);
        } else {
            $porcentaje = 100.0;
        }

        $f['total_sesiones'] = $totalSesiones;
        $f['porcentaje_asistencia'] = $porcentaje;

        if ($porcentaje >= 80.0) {
            $f['estado_academico'] = 'Regular';
            $f['clase_estado'] = 'status-regular';
        } elseif ($porcentaje >= 60.0) {
            $f['estado_academico'] = 'En Riesgo';
            $f['clase_estado'] = 'status-riesgo';
        } else {
            $f['estado_academico'] = 'Crítico';
            $f['clase_estado'] = 'status-critico';
        }
    }
    unset($f);

    return $filas;
}

/**
 * Calcula las métricas globales para la cabecera del reporte académico.
 *
 * @param array<int, array<string, mixed>> $alumnosReporte
 * @param int $totalSesiones
 * @return array{total_sesiones: int, total_alumnos: int, promedio_grupal: float, alumnos_regulares: int, alumnos_en_riesgo: int, alumnos_criticos: int}
 */
function calcularMetricasReporteAcademico(array $alumnosReporte, int $totalSesiones): array
{
    $totalAlumnos = count($alumnosReporte);
    $regulares = 0;
    $enRiesgo = 0;
    $criticos = 0;
    $sumaPorcentajes = 0.0;

    foreach ($alumnosReporte as $a) {
        $pct = (float) $a['porcentaje_asistencia'];
        $sumaPorcentajes += $pct;
        if ($pct >= 80.0) {
            $regulares++;
        } elseif ($pct >= 60.0) {
            $enRiesgo++;
        } else {
            $criticos++;
        }
    }

    $promedioGrupal = $totalAlumnos > 0 ? round($sumaPorcentajes / $totalAlumnos, 1) : 0.0;

    return [
        'total_sesiones' => $totalSesiones,
        'total_alumnos' => $totalAlumnos,
        'promedio_grupal' => $promedioGrupal,
        'alumnos_regulares' => $regulares,
        'alumnos_en_riesgo' => $enRiesgo,
        'alumnos_criticos' => $criticos,
    ];
}

/**
 * Obtiene el listado completo de asistencias registradas en una sesión histórica o finalizada
 * directamente desde la tabla `asistencias` (sin exigir `aa.fecha_fin IS NULL` ni `a.estado = 'Activo'`).
 * Devuelve exactamente las mismas claves que `obtenerListaAsistencia()` para la vista y exportadores.
 *
 * @param PDO $pdo Conexión activa
 * @param int $idSesion Identificador de la sesión de pase de lista
 * @return array<int, array<string, mixed>>
 */
function obtenerAsistenciasHistoricasSesion(PDO $pdo, int $idSesion): array
{
    if ($idSesion <= 0) {
        return [];
    }

    $stmt = $pdo->prepare("
        SELECT DISTINCT
               a.matricula,
               a.apellido_paterno,
               a.apellido_materno,
               a.nombre,
               CONCAT(a.nombre, ' ', a.apellido_paterno, IFNULL(CONCAT(' ', a.apellido_materno), '')) AS nombre_completo,
               a.grupo_academico,
               a.semestre_actual,
               asis.estado_asistencia,
               asis.metodo_registro,
               COALESCE(asis.fecha_hora_escaneo, asis.fecha_registro) AS fecha_hora_escaneo,
               asis.observacion
          FROM asistencias asis
         INNER JOIN alumnos a ON a.matricula = asis.matricula
         WHERE asis.id_sesion = :id_sesion
         ORDER BY a.apellido_paterno, a.apellido_materno, a.nombre, a.matricula
    ");
    $stmt->execute([':id_sesion' => $idSesion]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


