<?php
declare(strict_types=1);

/** Consultas de sesiones, siempre limitadas al docente autenticado. */
function gruposDisponiblesParaClase(PDO $pdo, string $docente): array
{
    $sql = "SELECT ad.id_asignacion_docente, ad.dias_semana, ad.hora_inicio, ad.hora_fin,
                   g.nombre_grupo, n.nombre_level, p.nombre AS nombre_periodo,
                   p.estado AS estado_periodo, p.fecha_inicio, p.fecha_fin,
                   (SELECT s.id_sesion FROM sesiones_asistencia s 
                     WHERE s.id_asignacion_docente = ad.id_asignacion_docente AND s.estado = 'Iniciada' 
                     LIMIT 1) AS id_sesion_activa,
                   (SELECT COUNT(*) FROM asignaciones_alumno aa 
                     WHERE aa.id_grupo = ad.id_grupo AND aa.id_periodo = ad.id_periodo AND aa.fecha_fin IS NULL) AS total_alumnos
              FROM asignaciones_docente ad
              JOIN grupos g ON g.id_grupo = ad.id_grupo
              JOIN niveles n ON n.id_nivel = g.id_nivel
              JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
             WHERE ad.numero_docente = :docente AND ad.estado = 'Activa'
               AND g.estado = 'Activo'
               AND p.estado = 'Activo'
             ORDER BY p.fecha_inicio DESC, n.nombre_level, g.nombre_grupo";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':docente' => $docente]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function condicionesClases(string $docente, string $busqueda, string $estado, array &$params): string
{
    $params = [':docente' => $docente];
    $where = ' WHERE ad.numero_docente = :docente';
    if ($busqueda !== '') {
        $where .= ' AND (g.nombre_grupo LIKE :grupo OR p.nombre LIKE :periodo OR n.nombre_level LIKE :nivel)';
        $params[':grupo'] = $params[':periodo'] = $params[':nivel'] = '%' . $busqueda . '%';
    }
    if ($estado !== '') {
        $where .= ' AND s.estado = :estado';
        $params[':estado'] = $estado;
    }
    return $where;
}

function contarClasesDocente(PDO $pdo, string $docente, string $busqueda, string $estado): int
{
    $params = [];
    $where = condicionesClases($docente, $busqueda, $estado, $params);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM sesiones_asistencia s JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente JOIN grupos g ON g.id_grupo = ad.id_grupo LEFT JOIN niveles n ON n.id_nivel = g.id_nivel JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo' . $where);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function obtenerClasesDocente(PDO $pdo, string $docente, string $busqueda, string $estado, int $limite, int $desplazamiento): array
{
    $params = [];
    $where = condicionesClases($docente, $busqueda, $estado, $params);
    $sql = 'SELECT s.id_sesion, s.fecha_hora_inicio, s.fecha_hora_fin, s.estado, g.nombre_grupo, COALESCE(n.nombre_level, \'Sin nivel asignado\') AS nombre_level, p.nombre AS nombre_periodo, p.estado AS estado_periodo
              FROM sesiones_asistencia s JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente JOIN grupos g ON g.id_grupo = ad.id_grupo LEFT JOIN niveles n ON n.id_nivel = g.id_nivel JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo'
        . $where . ' ORDER BY s.fecha_hora_inicio DESC, s.id_sesion DESC LIMIT :limite OFFSET :desplazamiento';
    $stmt = $pdo->prepare($sql);
    foreach ($params as $clave => $valor) {
        $stmt->bindValue($clave, $valor);
    }
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerSesionDocente(PDO $pdo, string $docente, int $idSesion): ?array
{
    $stmt = $pdo->prepare("SELECT s.id_sesion, s.id_asignacion_docente, s.fecha_hora_inicio, s.fecha_hora_fin, s.estado,
                                 ad.id_grupo, ad.id_periodo, ad.dias_semana, ad.hora_inicio, ad.hora_fin, ad.estado AS estado_asignacion,
                                 g.nombre_grupo, g.estado AS estado_grupo,
                                 n.nombre_level,
                                 p.nombre AS nombre_periodo, p.estado AS estado_periodo
                            FROM sesiones_asistencia s
                            JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
                            JOIN grupos g ON g.id_grupo = ad.id_grupo
                            JOIN niveles n ON n.id_nivel = g.id_nivel
                            JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                           WHERE s.id_sesion = :id AND ad.numero_docente = :docente LIMIT 1");
    $stmt->execute([':id' => $idSesion, ':docente' => $docente]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function obtenerListaAsistencia(PDO $pdo, array $sesion): array
{
    $stmt = $pdo->prepare("SELECT DISTINCT a.matricula,
                                 a.apellido_paterno, a.apellido_materno, a.nombre,
                                 CONCAT(a.nombre, ' ', a.apellido_paterno, IFNULL(CONCAT(' ', a.apellido_materno), '')) AS nombre_completo,
                                 a.grupo_academico, a.semestre_actual,
                                 r.estado_asistencia, r.metodo_registro, r.fecha_hora_escaneo, r.observacion
                            FROM asignaciones_alumno aa
                            JOIN alumnos a ON a.matricula = aa.matricula
                            LEFT JOIN asistencias r ON r.id_sesion = :sesion AND r.matricula = a.matricula
                           WHERE aa.id_grupo = :grupo AND aa.id_periodo = :periodo
                             AND a.estado = 'Activo'
                             AND aa.fecha_inicio <= :fecha_inicio
                             AND (aa.fecha_fin IS NULL OR aa.fecha_fin >= :fecha_fin)
                           ORDER BY a.apellido_paterno, a.apellido_materno, a.nombre, a.matricula");
    $fecha = substr((string) $sesion['fecha_hora_inicio'], 0, 10);
    $stmt->execute([':sesion' => $sesion['id_sesion'], ':grupo' => $sesion['id_grupo'], ':periodo' => $sesion['id_periodo'], ':fecha_inicio' => $fecha, ':fecha_fin' => $fecha]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
