<?php
/**
 * Consultas de solo lectura para el Portal Docente.
 * Todas las consultas se limitan al numero del docente autenticado.
 */
declare(strict_types=1);

function normalizarTextoDocente(?string $valor, int $maximo = 80): string
{
    return mb_substr(trim((string) $valor), 0, $maximo, 'UTF-8');
}

function normalizarIdDocente(mixed $valor): int
{
    $valor = is_scalar($valor) ? (string) $valor : '';
    return ctype_digit($valor) && (int) $valor > 0 ? (int) $valor : 0;
}

function obtenerResumenDocente(PDO $pdo, string $numeroDocente): array
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS grupos,
                COUNT(DISTINCT ad.id_periodo) AS periodos,
                COUNT(DISTINCT aa.matricula) AS alumnos
           FROM asignaciones_docente ad
           INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
           INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
           LEFT JOIN asignaciones_alumno aa
             ON aa.id_grupo = ad.id_grupo
            AND aa.id_periodo = ad.id_periodo
            AND aa.fecha_fin IS NULL
          WHERE ad.numero_docente = :docente
            AND ad.estado = 'Activa'
            AND g.estado = 'Activo'
            AND p.estado IN ('Activo', 'Pausado')"
    );
    $stmt->execute([':docente' => $numeroDocente]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    // Asistencias del día para este docente (si existen registros en asistencias)
    $asistenciasHoy = 0;
    $faltasHoy = 0;
    $justificacionesHoy = 0;

    try {
        $stmtHoy = $pdo->prepare(
            "SELECT a.estado_asistencia, COUNT(*) AS total
               FROM asistencias a
               INNER JOIN sesiones_asistencia s ON s.id_sesion = a.id_sesion
               INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
              WHERE ad.numero_docente = :docente
                AND DATE(a.fecha_registro) = CURDATE()
              GROUP BY a.estado_asistencia"
        );
        $stmtHoy->execute([':docente' => $numeroDocente]);
        $filasHoy = $stmtHoy->fetchAll(PDO::FETCH_ASSOC);

        foreach ($filasHoy as $f) {
            $est = mb_strtolower((string) $f['estado_asistencia'], 'UTF-8');
            $cant = (int) $f['total'];
            if ($est === 'asistencia' || $est === 'presente') {
                $asistenciasHoy += $cant;
            } elseif ($est === 'falta') {
                $faltasHoy += $cant;
            } elseif ($est === 'justificado' || $est === 'justificante' || $est === 'retardo' || $est === 'permiso') {
                $justificacionesHoy += $cant;
            }
        }
    } catch (PDOException $e) {
        // En caso de que la tabla asistencias no esté inicializada
    }

    return [
        'grupos' => (int) ($fila['grupos'] ?? 0),
        'periodos' => (int) ($fila['periodos'] ?? 0),
        'alumnos' => (int) ($fila['alumnos'] ?? 0),
        'asistencias_hoy' => $asistenciasHoy,
        'faltas_hoy' => $faltasHoy,
        'justificaciones_hoy' => $justificacionesHoy,
    ];
}

function contarGruposDocente(PDO $pdo, string $numeroDocente, string $busqueda = '', int $periodo = 0, int $nivel = 0): int
{
    $sql = "SELECT COUNT(*)
              FROM asignaciones_docente ad
              INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
              INNER JOIN niveles n ON n.id_nivel = g.id_nivel
              INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
             WHERE ad.numero_docente = :docente";
    $params = [':docente' => $numeroDocente];

    if ($busqueda !== '') {
        $sql .= ' AND (g.nombre_grupo LIKE :busqueda_grupo OR n.nombre_level LIKE :busqueda_nivel OR p.nombre LIKE :busqueda_periodo)';
        $params[':busqueda_grupo'] = $params[':busqueda_nivel'] = $params[':busqueda_periodo'] = '%' . $busqueda . '%';
    }
    if ($periodo > 0) {
        $sql .= ' AND ad.id_periodo = :periodo';
        $params[':periodo'] = $periodo;
    } else {
        $sql .= " AND ad.estado = 'Activa' AND g.estado = 'Activo' AND p.estado IN ('Activo', 'Pausado')";
    }
    if ($nivel > 0) {
        $sql .= ' AND n.id_nivel = :nivel';
        $params[':nivel'] = $nivel;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function obtenerGruposDocente(PDO $pdo, string $numeroDocente, string $busqueda, int $periodo, int $nivel, int $limite, int $desplazamiento): array
{
    $sql = "SELECT ad.id_asignacion_docente, ad.id_grupo, ad.id_periodo, ad.dias_semana, ad.hora_inicio, ad.hora_fin, ad.fecha_asignacion, ad.estado AS estado_asignacion,
                   g.nombre_grupo, g.estado AS estado_grupo,
                   n.nombre_level,
                   p.nombre AS nombre_periodo, p.fecha_inicio, p.fecha_fin, p.estado AS estado_periodo,
                   COUNT(aa.id_asignacion_alumno) AS total_alumnos,
                   (SELECT s.id_sesion FROM sesiones_asistencia s 
                     WHERE s.id_asignacion_docente = ad.id_asignacion_docente AND s.estado = 'Iniciada' AND p.estado IN ('Activo', 'Pausado')
                     LIMIT 1) AS id_sesion_activa
              FROM asignaciones_docente ad
              INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
              INNER JOIN niveles n ON n.id_nivel = g.id_nivel
              INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
              LEFT JOIN asignaciones_alumno aa
                ON aa.id_grupo = ad.id_grupo
               AND aa.id_periodo = ad.id_periodo
               AND (aa.fecha_fin IS NULL OR p.estado = 'Cerrado')
             WHERE ad.numero_docente = :docente";
    $params = [':docente' => $numeroDocente];

    if ($busqueda !== '') {
        $sql .= ' AND (g.nombre_grupo LIKE :busqueda_grupo OR n.nombre_level LIKE :busqueda_nivel OR p.nombre LIKE :busqueda_periodo)';
        $params[':busqueda_grupo'] = $params[':busqueda_nivel'] = $params[':busqueda_periodo'] = '%' . $busqueda . '%';
    }
    if ($periodo > 0) {
        $sql .= ' AND ad.id_periodo = :periodo';
        $params[':periodo'] = $periodo;
    } else {
        $sql .= " AND ad.estado = 'Activa' AND g.estado = 'Activo' AND p.estado IN ('Activo', 'Pausado')";
    }
    if ($nivel > 0) {
        $sql .= ' AND n.id_nivel = :nivel';
        $params[':nivel'] = $nivel;
    }

    $sql .= ' GROUP BY ad.id_asignacion_docente, ad.id_grupo, ad.id_periodo, ad.fecha_asignacion, ad.estado, g.nombre_grupo, g.estado, n.nombre_level, p.nombre, p.fecha_inicio, p.fecha_fin, p.estado';
    $sql .= ' ORDER BY p.fecha_inicio DESC, n.nombre_level ASC, g.nombre_grupo ASC LIMIT :limite OFFSET :desplazamiento';

    $stmt = $pdo->prepare($sql);
    foreach ($params as $clave => $valor) {
        $stmt->bindValue($clave, $valor);
    }
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerPeriodosDocente(PDO $pdo, string $numeroDocente): array
{
    $stmt = $pdo->prepare(
        "SELECT DISTINCT p.id_periodo, p.nombre, p.estado, p.fecha_inicio
           FROM asignaciones_docente ad
           INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
          WHERE ad.numero_docente = :docente
          ORDER BY p.fecha_inicio DESC"
    );
    $stmt->execute([':docente' => $numeroDocente]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerNivelesDocente(PDO $pdo, string $numeroDocente): array
{
    $stmt = $pdo->prepare(
        "SELECT DISTINCT n.id_nivel, n.nombre_level
           FROM asignaciones_docente ad
           INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
           INNER JOIN niveles n ON n.id_nivel = g.id_nivel
          WHERE ad.numero_docente = :docente
          ORDER BY n.nombre_level ASC"
    );
    $stmt->execute([':docente' => $numeroDocente]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerGrupoDocente(PDO $pdo, string $numeroDocente, int $idAsignacion): ?array
{
    if ($idAsignacion <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT ad.id_asignacion_docente, ad.id_grupo, ad.id_periodo, ad.fecha_asignacion,
                ad.dias_semana, ad.hora_inicio, ad.hora_fin, ad.estado AS estado_asignacion,
                g.nombre_grupo, g.estado AS estado_grupo, n.nombre_level,
                p.nombre AS nombre_periodo, p.fecha_inicio, p.fecha_fin, p.estado AS estado_periodo
           FROM asignaciones_docente ad
           INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
           INNER JOIN niveles n ON n.id_nivel = g.id_nivel
           INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
          WHERE ad.id_asignacion_docente = :asignacion
            AND ad.numero_docente = :docente
          LIMIT 1"
    );
    $stmt->execute([':asignacion' => $idAsignacion, ':docente' => $numeroDocente]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila ?: null;
}

function contarAlumnosGrupoDocente(PDO $pdo, array $grupo, string $busqueda = ''): int
{
    $esPeriodoCerrado = (($grupo['estado_periodo'] ?? '') === 'Cerrado');
    $condicionFechaFin = $esPeriodoCerrado ? '' : ' AND aa.fecha_fin IS NULL';
    $sql = "SELECT COUNT(DISTINCT aa.matricula)
              FROM asignaciones_alumno aa
              INNER JOIN alumnos a ON a.matricula = aa.matricula
              LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
             WHERE aa.id_grupo = :grupo
               AND aa.id_periodo = :periodo" . $condicionFechaFin;
    $params = [':grupo' => (int) $grupo['id_grupo'], ':periodo' => (int) $grupo['id_periodo']];
    if ($busqueda !== '') {
        $sql .= ' AND (a.matricula LIKE :busqueda_matricula OR a.nombre LIKE :busqueda_nombre OR a.apellido_paterno LIKE :busqueda_paterno OR a.apellido_materno LIKE :busqueda_materno OR c.nombre LIKE :busqueda_carrera)';
        foreach (['matricula', 'nombre', 'paterno', 'materno', 'carrera'] as $campoBusqueda) {
            $params[':busqueda_' . $campoBusqueda] = '%' . $busqueda . '%';
        }
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function obtenerAlumnosGrupoDocente(PDO $pdo, array $grupo, string $busqueda, int $limite, int $desplazamiento): array
{
    $esPeriodoCerrado = (($grupo['estado_periodo'] ?? '') === 'Cerrado');
    $condicionFechaFin = $esPeriodoCerrado ? '' : ' AND aa.fecha_fin IS NULL';
    $sql = "SELECT DISTINCT a.matricula,
                   a.apellido_paterno, a.apellido_materno, a.nombre,
                   CONCAT(a.nombre, ' ', a.apellido_paterno, IFNULL(CONCAT(' ', a.apellido_materno), '')) AS nombre_completo,
                   c.nombre AS nombre_carrera, a.semestre_actual, a.grupo_academico
              FROM asignaciones_alumno aa
              INNER JOIN alumnos a ON a.matricula = aa.matricula
              LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
             WHERE aa.id_grupo = :grupo
               AND aa.id_periodo = :periodo" . $condicionFechaFin;
    $params = [':grupo' => (int) $grupo['id_grupo'], ':periodo' => (int) $grupo['id_periodo']];
    if ($busqueda !== '') {
        $sql .= ' AND (a.matricula LIKE :busqueda_matricula OR a.nombre LIKE :busqueda_nombre OR a.apellido_paterno LIKE :busqueda_paterno OR a.apellido_materno LIKE :busqueda_materno OR c.nombre LIKE :busqueda_carrera)';
        foreach (['matricula', 'nombre', 'paterno', 'materno', 'carrera'] as $campoBusqueda) {
            $params[':busqueda_' . $campoBusqueda] = '%' . $busqueda . '%';
        }
    }
    $sql .= ' ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC LIMIT :limite OFFSET :desplazamiento';
    $stmt = $pdo->prepare($sql);
    foreach ($params as $clave => $valor) {
        $stmt->bindValue($clave, $valor);
    }
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerPerfilDocente(PDO $pdo, string $numeroDocente): ?array
{
    $stmt = $pdo->prepare(
        "SELECT numero_identificador, nombre, apellido_paterno, apellido_materno,
                correo_institucional, telefono, estado, fecha_registro
           FROM usuarios
          WHERE numero_identificador = :docente AND id_rol = 2
          LIMIT 1"
    );
    $stmt->execute([':docente' => $numeroDocente]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila ?: null;
}
