<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: ConsultasPeriodos.php
 * Responsabilidad: Capa de acceso a datos y consultas preparadas (solo lectura) para periodos escolares.
 */

declare(strict_types=1);

/**
 * Obtiene el listado de periodos escolares con métricas de asignaciones asociadas, aplicando filtros y búsqueda.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $busqueda Término de búsqueda por nombre del periodo.
 * @param string $filtroEstado Filtro por estado: 'Activo', 'Cerrado' o '' (todos).
 * @return array Lista asociativa de registros.
 */
/**
 * Cuenta la cantidad total de periodos que cumplen los filtros seleccionados.
 */
function contarPeriodos(PDO $pdo, string $busqueda = '', string $filtroEstado = ''): int
{
    $sql = 'SELECT COUNT(DISTINCT p.id_periodo)
              FROM periodos_escolares p
             WHERE 1=1';

    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= ' AND p.nombre LIKE :busqueda';
        $params[':busqueda'] = '%' . $busquedaLimpia . '%';
    }

    if (in_array($filtroEstado, ['Activo', 'Cerrado'], true)) {
        $sql .= ' AND p.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}
function obtenerPeriodos(PDO $pdo, string $busqueda = '', string $filtroEstado = '', ?int $limite = null, int $desplazamiento = 0): array
{
    $sql = 'SELECT p.id_periodo,
                   p.nombre,
                   p.fecha_inicio,
                   p.fecha_fin,
                   p.estado,
                   (SELECT COUNT(*) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_docentes,
                   (SELECT COUNT(*) FROM asignaciones_alumno aa WHERE aa.id_periodo = p.id_periodo) AS total_alumnos,
                   (SELECT COUNT(DISTINCT aa.matricula) FROM asignaciones_alumno aa WHERE aa.id_periodo = p.id_periodo AND aa.fecha_fin IS NULL) AS total_alumnos_activos,
                   (SELECT COUNT(DISTINCT ad.id_grupo) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_grupos
              FROM periodos_escolares p
             WHERE 1=1';

    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= ' AND p.nombre LIKE :busqueda';
        $params[':busqueda'] = '%' . $busquedaLimpia . '%';
    }

    if (in_array($filtroEstado, ['Activo', 'Cerrado'], true)) {
        $sql .= ' AND p.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    $sql .= ' ORDER BY p.fecha_inicio DESC, p.id_periodo DESC';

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
 * Obtiene un periodo escolar por su identificador primario.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idPeriodo Identificador del periodo.
 * @return array|null Datos del periodo o null si no existe.
 */
function obtenerPeriodoPorId(PDO $pdo, int $idPeriodo): ?array
{
    if ($idPeriodo <= 0) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id_periodo, nombre, fecha_inicio, fecha_fin, estado FROM periodos_escolares WHERE id_periodo = :id LIMIT 1');
    $stmt->execute([':id' => $idPeriodo]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    return $fila !== false ? $fila : null;
}

/**
 * Verifica si ya existe un nombre de periodo registrado (respetando la restricción UNIQUE de la tabla).
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $nombre Nombre del periodo a comprobar.
 * @param int|null $excluirId Identificador a excluir (en caso de edición).
 * @return bool True si ya existe, false en caso contrario.
 */
function existeNombrePeriodo(PDO $pdo, string $nombre, ?int $excluirId = null): bool
{
    $nombreLimpio = trim($nombre);
    if ($nombreLimpio === '') {
        return false;
    }

    if ($excluirId !== null && $excluirId > 0) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM periodos_escolares WHERE nombre = :nombre AND id_periodo != :excluirId');
        $stmt->execute([
            ':nombre'    => $nombreLimpio,
            ':excluirId' => $excluirId,
        ]);
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM periodos_escolares WHERE nombre = :nombre');
        $stmt->execute([':nombre' => $nombreLimpio]);
    }

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Cuenta la cantidad total de asignaciones (docentes y alumnos) vinculadas a un periodo.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idPeriodo Identificador del periodo.
 * @return array{docentes: int, alumnos: int, total: int} Conteo de dependencias.
 */
function contarAsignacionesPeriodo(PDO $pdo, int $idPeriodo): array
{
    if ($idPeriodo <= 0) {
        return ['docentes' => 0, 'alumnos' => 0, 'alumnos_activos' => 0, 'grupos' => 0, 'sesiones_iniciadas' => 0, 'total' => 0];
    }

    $stmtDoc = $pdo->prepare('SELECT COUNT(*) FROM asignaciones_docente WHERE id_periodo = :id');
    $stmtDoc->execute([':id' => $idPeriodo]);
    $docentes = (int) $stmtDoc->fetchColumn();

    $stmtAlu = $pdo->prepare('SELECT COUNT(*) FROM asignaciones_alumno WHERE id_periodo = :id');
    $stmtAlu->execute([':id' => $idPeriodo]);
    $alumnos = (int) $stmtAlu->fetchColumn();

    $stmtAluAct = $pdo->prepare('SELECT COUNT(*) FROM asignaciones_alumno WHERE id_periodo = :id AND fecha_fin IS NULL');
    $stmtAluAct->execute([':id' => $idPeriodo]);
    $alumnosActivos = (int) $stmtAluAct->fetchColumn();

    // Contar grupos distintos asociados a las asignaciones de este periodo
    $stmtGrupos = $pdo->prepare('SELECT COUNT(DISTINCT id_grupo) FROM asignaciones_docente WHERE id_periodo = :id');
    $stmtGrupos->execute([':id' => $idPeriodo]);
    $grupos = (int) $stmtGrupos->fetchColumn();

    // Contar sesiones de asistencia que sigan con estado 'Iniciada'
    $stmtSes = $pdo->prepare('
        SELECT COUNT(*) 
          FROM sesiones_asistencia sa
          JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
         WHERE ad.id_periodo = :id AND sa.estado = "Iniciada"
    ');
    $stmtSes->execute([':id' => $idPeriodo]);
    $sesionesIniciadas = (int) $stmtSes->fetchColumn();

    return [
        'docentes'           => $docentes,
        'alumnos'            => $alumnos,
        'alumnos_activos'    => $alumnosActivos,
        'grupos'             => $grupos,
        'sesiones_iniciadas' => $sesionesIniciadas,
        'total'              => $docentes + $alumnos,
    ];
}

/**
 * Obtiene métricas generales sobre los periodos escolares para el panel de estadísticas.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{total: int, activos: int, cerrados: int, vigentes: int}
 */
function obtenerEstadisticasPeriodos(PDO $pdo): array
{
    $stats = [
        'total'    => 0,
        'activos'  => 0,
        'cerrados' => 0,
        'vigentes' => 0,
    ];

    try {
        $stmt = $pdo->query('SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN estado = "Activo" THEN 1 ELSE 0 END) AS activos,
            SUM(CASE WHEN estado = "Cerrado" THEN 1 ELSE 0 END) AS cerrados,
            SUM(CASE WHEN estado = "Activo" AND CURDATE() BETWEEN fecha_inicio AND fecha_fin THEN 1 ELSE 0 END) AS vigentes
            FROM periodos_escolares');
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila) {
            $stats['total']    = (int) ($fila['total'] ?? 0);
            $stats['activos']  = (int) ($fila['activos'] ?? 0);
            $stats['cerrados'] = (int) ($fila['cerrados'] ?? 0);
            $stats['vigentes'] = (int) ($fila['vigentes'] ?? 0);
        }
    } catch (PDOException $e) {
        error_log('[BD Error] Error en obtenerEstadisticasPeriodos: ' . $e->getMessage());
    }

    return $stats;
}
