<?php
/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: ConsultasAsignaciones.php
 * Responsabilidad: Capa de lectura y consultas optimizadas para asignaciones de docentes y alumnos.
 */

declare(strict_types=1);

/**
 * Obtiene las asignaciones de docentes a grupos y periodos escolares aplicando filtros opcionales.
 */
/**
 * Cuenta la cantidad total de asignaciones que cumplen los criterios de búsqueda y filtros.
 */
function contarAsignaciones(
    PDO $pdo,
    string $busqueda = '',
    string $periodo = '',
    string $nivel = '',
    string $grupo = '',
    string $docente = '',
    string $estado = ''
): int {
    $sql = 'SELECT COUNT(*)
              FROM asignaciones_docente ad
              INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
              INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
              INNER JOIN niveles n ON n.id_nivel = g.id_nivel
              INNER JOIN usuarios u ON u.numero_identificador = ad.numero_docente
             WHERE 1=1';

    $params = [];

    if ($busqueda !== '') {
        $sql .= " AND CONCAT_WS(' ', p.nombre, n.nombre_level, g.nombre_grupo, u.nombre, u.apellido_paterno, u.apellido_materno, u.correo_institucional, ad.numero_docente) LIKE :busqueda";
        $params[':busqueda'] = '%' . $busqueda . '%';
    }

    if (ctype_digit($periodo) && (int) $periodo > 0) {
        $sql .= ' AND ad.id_periodo = :periodo';
        $params[':periodo'] = (int) $periodo;
    } else {
        // En el panel operativo se muestran asignaciones de periodos vigentes (Activo y Pausado)
        $sql .= " AND p.estado IN ('Activo', 'Pausado')";
    }

    if (ctype_digit($nivel) && (int) $nivel > 0) {
        $sql .= ' AND n.id_nivel = :nivel';
        $params[':nivel'] = (int) $nivel;
    }

    if (ctype_digit($grupo) && (int) $grupo > 0) {
        $sql .= ' AND ad.id_grupo = :grupo';
        $params[':grupo'] = (int) $grupo;
    }

    if ($docente !== '') {
        $sql .= ' AND ad.numero_docente = :docente';
        $params[':docente'] = $docente;
    }

    if (in_array($estado, ['Activa', 'Inactiva'], true)) {
        $sql .= ' AND ad.estado = :estado';
        $params[':estado'] = $estado;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}
function obtenerAsignaciones(
    PDO $pdo,
    string $busqueda = '',
    string $periodo = '',
    string $nivel = '',
    string $grupo = '',
    string $docente = '',
    string $estado = '',
    ?int $limite = null,
    int $desplazamiento = 0
): array {
    $sql = 'SELECT ad.id_asignacion_docente, ad.numero_docente, ad.id_grupo, ad.id_periodo,
                   ad.dias_semana, ad.hora_inicio, ad.hora_fin, ad.estado, ad.fecha_asignacion,
                   p.nombre AS nombre_periodo, p.fecha_inicio, p.fecha_fin, p.estado AS estado_periodo,
                   g.nombre_grupo, g.estado AS estado_grupo, n.id_nivel, n.nombre_level,
                   CONCAT(u.nombre, " ", u.apellido_paterno, IFNULL(CONCAT(" ", u.apellido_materno), "")) AS docente_nombre,
                   u.correo_institucional, u.telefono,
                   (SELECT COUNT(*) 
                      FROM asignaciones_alumno aa 
                     WHERE aa.id_grupo = ad.id_grupo 
                       AND aa.id_periodo = ad.id_periodo 
                       AND aa.fecha_fin IS NULL) AS total_alumnos
              FROM asignaciones_docente ad
              INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
              INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
              INNER JOIN niveles n ON n.id_nivel = g.id_nivel
              INNER JOIN usuarios u ON u.numero_identificador = ad.numero_docente
             WHERE 1=1';

    $params = [];

    if ($busqueda !== '') {
        $sql .= " AND CONCAT_WS(' ', p.nombre, n.nombre_level, g.nombre_grupo, u.nombre, u.apellido_paterno, u.apellido_materno, u.correo_institucional, ad.numero_docente) LIKE :busqueda";
        $params[':busqueda'] = '%' . $busqueda . '%';
    }

    if (ctype_digit($periodo) && (int) $periodo > 0) {
        $sql .= ' AND ad.id_periodo = :periodo';
        $params[':periodo'] = (int) $periodo;
    } else {
        // En el panel operativo se muestran asignaciones de periodos vigentes (Activo y Pausado)
        $sql .= " AND p.estado IN ('Activo', 'Pausado')";
    }

    if (ctype_digit($nivel) && (int) $nivel > 0) {
        $sql .= ' AND n.id_nivel = :nivel';
        $params[':nivel'] = (int) $nivel;
    }

    if (ctype_digit($grupo) && (int) $grupo > 0) {
        $sql .= ' AND ad.id_grupo = :grupo';
        $params[':grupo'] = (int) $grupo;
    }

    if ($docente !== '') {
        $sql .= ' AND ad.numero_docente = :docente';
        $params[':docente'] = $docente;
    }

    if (in_array($estado, ['Activa', 'Inactiva'], true)) {
        $sql .= ' AND ad.estado = :estado';
        $params[':estado'] = $estado;
    }

    $sql .= ' ORDER BY p.fecha_inicio DESC, n.nombre_level ASC, g.nombre_grupo ASC, ad.fecha_asignacion DESC';

    if ($limite !== null) {
        $sql .= ' LIMIT :limite OFFSET :desplazamiento';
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
 * Obtiene los datos completos de una asignación de docente por su ID.
 */
function obtenerAsignacionPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT ad.*, 
                                  p.nombre AS nombre_periodo, p.fecha_inicio, p.fecha_fin, p.estado AS estado_periodo, 
                                  g.nombre_grupo, g.estado AS estado_grupo, g.id_nivel,
                                  n.nombre_level,
                                  CONCAT(u.nombre, " ", u.apellido_paterno, IFNULL(CONCAT(" ", u.apellido_materno), "")) AS docente_nombre,
                                  u.correo_institucional, u.telefono
                             FROM asignaciones_docente ad 
                             INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo 
                             INNER JOIN grupos g ON g.id_grupo = ad.id_grupo 
                             INNER JOIN niveles n ON n.id_nivel = g.id_nivel 
                             INNER JOIN usuarios u ON u.numero_identificador = ad.numero_docente 
                            WHERE ad.id_asignacion_docente = :id 
                            LIMIT 1');
    $stmt->execute([':id' => $id]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila ?: null;
}

/**
 * Obtiene los niveles vinculados a cada periodo desde `periodo_escolar_niveles`.
 * Devuelve un mapa [id_periodo => [ ['id_nivel', 'nombre_level', 'semestre_romano'], ... ]].
 * Si la tabla pivote aún no existe, responde con un mapa vacío sin romper la vista.
 *
 * @param int[] $idsPeriodos
 * @return array<int, array<int, array{id_nivel:int, nombre_level:string, semestre_romano:string}>>
 */
function obtenerNivelesVinculadosPeriodosAsignaciones(PDO $pdo, array $idsPeriodos): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $idsPeriodos), static fn(int $id): bool => $id > 0)));
    if (empty($ids)) {
        return [];
    }

    $mapa = [];
    foreach ($ids as $idP) {
        $mapa[$idP] = [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $romanos = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI'];

    try {
        $stmt = $pdo->prepare(
            "SELECT pen.id_periodo, n.id_nivel, n.nombre_level, pen.semestre_sugerido
               FROM periodo_escolar_niveles pen
               INNER JOIN niveles n ON n.id_nivel = pen.id_nivel
              WHERE pen.id_periodo IN ({$placeholders})
              ORDER BY n.nombre_level ASC"
        );
        $stmt->execute($ids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $idP = (int) $fila['id_periodo'];
            $sem = $fila['semestre_sugerido'] !== null ? (int) $fila['semestre_sugerido'] : 0;
            $mapa[$idP][] = [
                'id_nivel'        => (int) $fila['id_nivel'],
                'nombre_level'    => (string) $fila['nombre_level'],
                'semestre_romano' => $romanos[$sem] ?? '',
            ];
        }
    } catch (PDOException $e) {
        error_log('[BD] obtenerNivelesVinculadosPeriodosAsignaciones: ' . $e->getMessage());
    }

    return $mapa;
}

/**
 * Obtiene los periodos escolares disponibles para asignar (solo Activo).
 */
function obtenerPeriodosAsignables(PDO $pdo): array
{
    return $pdo->query("SELECT id_periodo, nombre, fecha_inicio, fecha_fin, estado 
                          FROM periodos_escolares 
                         WHERE estado = 'Activo' 
                         ORDER BY fecha_inicio DESC")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los periodos vigentes (Activo y Pausado) para filtros y consultas operativas.
 */
function obtenerPeriodosOperativos(PDO $pdo): array
{
    return $pdo->query("SELECT id_periodo, nombre, fecha_inicio, fecha_fin, estado 
                          FROM periodos_escolares 
                         WHERE estado IN ('Activo', 'Pausado') 
                         ORDER BY fecha_inicio DESC")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene todos los periodos escolares (para filtros históricos).
 */
function obtenerTodosPeriodos(PDO $pdo): array
{
    return $pdo->query("SELECT id_periodo, nombre, fecha_inicio, fecha_fin, estado 
                          FROM periodos_escolares 
                         ORDER BY fecha_inicio DESC")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los niveles activos disponibles.
 */
function obtenerNivelesAsignables(PDO $pdo): array
{
    return $pdo->query("SELECT id_nivel, nombre_level 
                          FROM niveles 
                         WHERE estado = 'Activo' 
                         ORDER BY nombre_level ASC")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los grupos activos con su nivel asociado.
 */
function obtenerGruposAsignables(PDO $pdo): array
{
    return $pdo->query("SELECT g.id_grupo, g.id_nivel, g.nombre_grupo, n.nombre_level 
                          FROM grupos g 
                          INNER JOIN niveles n ON n.id_nivel = g.id_nivel 
                         WHERE g.estado = 'Activo' 
                           AND n.estado = 'Activo' 
                         ORDER BY n.nombre_level ASC, g.nombre_grupo ASC")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene la lista de docentes activos (id_rol = 2).
 */
function obtenerDocentesAsignables(PDO $pdo): array
{
    return $pdo->query("SELECT numero_identificador AS numero_docente, 
                               CONCAT(nombre, ' ', apellido_paterno, IFNULL(CONCAT(' ', apellido_materno), '')) AS nombre_completo,
                               correo_institucional, 
                               telefono 
                          FROM usuarios 
                         WHERE id_rol = 2 
                           AND estado = 'Activo' 
                         ORDER BY nombre ASC, apellido_paterno ASC")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene el detalle de una asignación junto con los alumnos inscritos (activos)
 * y los alumnos disponibles (activos que aún no tienen grupo en este periodo).
 */
/**
 * Retorna la sigla institucional abreviada de una carrera.
 */
function obtenerSiglaCarreraAsignacion(?string $nombreCarrera): string
{
    if (empty($nombreCarrera)) {
        return 'S/C';
    }
    $c = mb_strtoupper(trim($nombreCarrera), 'UTF-8');
    if (str_contains($c, 'SISTEMAS') || $c === 'ISC') {
        return 'ISC';
    }
    if (str_contains($c, 'GESTION') || str_contains($c, 'GESTIÓN') || $c === 'IGE' || $c === 'IGEM') {
        return 'IGE';
    }
    if (str_contains($c, 'VETERINARIA') || str_contains($c, 'ZOOTECNIA') || $c === 'LMVZ') {
        return 'LMVZ';
    }
    if (str_contains($c, 'FORESTAL') || $c === 'IGFO' || $c === 'IGF') {
        return 'IGFO';
    }
    if (str_contains($c, 'AGRONOM') || str_contains($c, 'AGRONOMÍA') || $c === 'IAGRO' || $c === 'IAGR') {
        return 'IAGRO';
    }
    return mb_substr($nombreCarrera, 0, 5, 'UTF-8');
}

/**
 * Obtiene el detalle completo para el modal de gestión de alumnos de una asignación.
 * Retorna: datos del grupo, lista de inscritos activos, alumnos disponibles para inscribir y catálogo de carreras.
 */
function obtenerDetalleAlumnosAsignacion(PDO $pdo, int $idAsignacion): array
{
    $asignacion = obtenerAsignacionPorId($pdo, $idAsignacion);
    if (!$asignacion) {
        return ['asignacion' => null, 'inscritos' => [], 'disponibles' => [], 'carreras' => []];
    }

    // 1. Alumnos inscritos actualmente en este grupo y periodo (fecha_fin IS NULL)
    $inscritos = $pdo->prepare('SELECT aa.id_asignacion_alumno, aa.fecha_inicio,
                                       a.matricula,
                                       CONCAT(a.nombre, " ", a.apellido_paterno, IFNULL(CONCAT(" ", a.apellido_materno), "")) AS nombre_completo,
                                       a.correo_institucional,
                                       a.grupo_academico, a.semestre_actual, a.telefono,
                                       a.estado AS estado_alumno,
                                       a.id_carrera,
                                       c.nombre AS nombre_carrera,
                                       g.nombre_grupo,
                                       n.nombre_level
                                  FROM asignaciones_alumno aa 
                                  INNER JOIN alumnos a ON a.matricula = aa.matricula 
                                  INNER JOIN grupos g ON g.id_grupo = aa.id_grupo
                                  INNER JOIN niveles n ON n.id_nivel = g.id_nivel
                                  LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
                                 WHERE aa.id_grupo = :grupo 
                                   AND aa.id_periodo = :periodo 
                                   AND aa.fecha_fin IS NULL 
                                 ORDER BY a.apellido_paterno ASC, a.nombre ASC');
    $inscritos->execute([
        ':grupo'   => $asignacion['id_grupo'],
        ':periodo' => $asignacion['id_periodo'],
    ]);

    $listaInscritos = $inscritos->fetchAll(PDO::FETCH_ASSOC);
    foreach ($listaInscritos as &$alu) {
        $alu['sigla_carrera'] = obtenerSiglaCarreraAsignacion($alu['nombre_carrera'] ?? null);
    }
    unset($alu);

    // 2. Alumnos activos disponibles para inscribir (no asignados activamente en este periodo)
    $disponibles = $pdo->prepare('SELECT a.matricula,
                                         CONCAT(a.nombre, " ", a.apellido_paterno, IFNULL(CONCAT(" ", a.apellido_materno), "")) AS nombre_completo,
                                         a.correo_institucional,
                                         a.grupo_academico, a.semestre_actual, a.telefono,
                                         a.id_carrera,
                                         c.nombre AS nombre_carrera
                                    FROM alumnos a 
                                    LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
                                   WHERE a.estado = "Activo" 
                                     AND NOT EXISTS (
                                         SELECT 1 
                                           FROM asignaciones_alumno aa 
                                          WHERE aa.matricula = a.matricula
                                            AND aa.fecha_fin IS NULL
                                     )
                                   ORDER BY a.apellido_paterno ASC, a.nombre ASC');
    $disponibles->execute();

    $listaDisponibles = $disponibles->fetchAll(PDO::FETCH_ASSOC);
    foreach ($listaDisponibles as &$alu) {
        $alu['sigla_carrera'] = obtenerSiglaCarreraAsignacion($alu['nombre_carrera'] ?? null);
    }
    unset($alu);

    // 3. Catálogo de carreras activas con su sigla abreviada
    $carrerasRaw = $pdo->query("SELECT id_carrera, nombre, codigo_terminacion FROM carreras WHERE estado = 'Activo' ORDER BY id_carrera ASC")->fetchAll(PDO::FETCH_ASSOC);
    $carreras = [];
    foreach ($carrerasRaw as $car) {
        $carreras[] = [
            'id_carrera' => (int) $car['id_carrera'],
            'nombre'     => (string) $car['nombre'],
            'sigla'      => obtenerSiglaCarreraAsignacion($car['nombre']),
        ];
    }

    return [
        'asignacion'   => $asignacion,
        'inscritos'    => $listaInscritos,
        'disponibles'  => $listaDisponibles,
        'carreras'     => $carreras,
        'estadisticas' => obtenerEstadisticasAsignaciones($pdo),
    ];
}

/**
 * Obtiene métricas globales de asignaciones para las tarjetas informativas.
 */
function obtenerEstadisticasAsignaciones(PDO $pdo): array
{
    $row = $pdo->query("SELECT COUNT(*) AS total, 
                               SUM(ad.estado = 'Activa') AS activas,
                               SUM(ad.estado = 'Inactiva') AS inactivas,
                               COUNT(DISTINCT CASE WHEN ad.estado = 'Activa' THEN ad.numero_docente END) AS docentes 
                          FROM asignaciones_docente ad
                          JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                         WHERE p.estado IN ('Activo', 'Pausado')")->fetch(PDO::FETCH_ASSOC) ?: [];

    $alumnos = (int) $pdo->query("
        SELECT COUNT(*) 
          FROM asignaciones_alumno aa
          JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
         WHERE aa.fecha_fin IS NULL AND p.estado IN ('Activo', 'Pausado')
    ")->fetchColumn();

    return [
        'total'    => (int) ($row['total'] ?? 0),
        'activas'  => (int) ($row['activas'] ?? 0),
        'inactivas' => (int) ($row['inactivas'] ?? 0),
        'docentes' => (int) ($row['docentes'] ?? 0),
        'alumnos'  => $alumnos,
    ];
}
