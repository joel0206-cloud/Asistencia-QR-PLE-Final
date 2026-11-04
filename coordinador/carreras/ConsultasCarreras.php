<?php
/**
 * ASISTENCIA QR - Módulo de Carreras
 * Archivo: ConsultasCarreras.php
 * Responsabilidad: Capa de acceso a datos y consultas preparadas (solo lectura) para el catálogo de carreras.
 */

declare(strict_types=1);

/**
 * Normaliza un nombre de carrera recortando espacios extremos y colapsando espacios internos.
 *
 * @param string $nombre Nombre a normalizar.
 * @return string Nombre limpio.
 */
function normalizarNombreCarrera(string $nombre): string
{
    $limpio = trim($nombre);
    $limpio = (string) preg_replace('/\s+/u', ' ', $limpio);
    return $limpio;
}

/**
 * Obtiene el listado completo de carreras con la cantidad de alumnos asociados,
 * aplicando filtros de búsqueda por nombre real y estado.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $busqueda Término de búsqueda por nombre de la carrera.
 * @param string $filtroEstado Estado: 'Activo', 'Inactivo' o '' para todas.
 * @return array Lista asociativa de carreras.
 */
/**
 * Cuenta el total de carreras que cumplen con los filtros.
 */
function contarCarrerasGestion(PDO $pdo, string $busqueda = '', string $filtroEstado = ''): int
{
    $sql = 'SELECT COUNT(DISTINCT c.id_carrera)
              FROM carreras c
             WHERE 1=1';

    $params = [];

    $busquedaLimpia = normalizarNombreCarrera($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= ' AND c.nombre LIKE :busq';
        $params[':busq'] = '%' . $busquedaLimpia . '%';
    }

    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND c.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}
function obtenerCarrerasGestion(PDO $pdo, string $busqueda = '', string $filtroEstado = '', ?int $limite = null, int $desplazamiento = 0): array
{
    $sql = 'SELECT c.id_carrera,
                   c.nombre,
                   c.estado,
                   COUNT(a.matricula) AS total_alumnos
              FROM carreras c
         LEFT JOIN alumnos a ON c.id_carrera = a.id_carrera
             WHERE 1=1';

    $params = [];

    $busquedaLimpia = normalizarNombreCarrera($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= ' AND c.nombre LIKE :busq';
        $params[':busq'] = '%' . $busquedaLimpia . '%';
    }

    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND c.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    $sql .= ' GROUP BY c.id_carrera, c.nombre, c.estado
              ORDER BY c.id_carrera ASC';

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
 * Obtiene una carrera específica por su identificador único.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idCarrera Identificador de la carrera.
 * @return array|null Datos de la carrera o null si no existe.
 */
function obtenerCarreraPorId(PDO $pdo, int $idCarrera): ?array
{
    if ($idCarrera <= 0) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT c.id_carrera,
                                  c.nombre,
                                  c.estado,
                                  (SELECT COUNT(*) FROM alumnos a WHERE a.id_carrera = c.id_carrera) AS total_alumnos
                             FROM carreras c
                            WHERE c.id_carrera = :id
                            LIMIT 1');
    $stmt->execute([':id' => $idCarrera]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    return $fila ?: null;
}

/**
 * Verifica si ya existe una carrera registrada con el mismo nombre (insensible a mayúsculas/minúsculas).
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $nombre Nombre de la carrera a verificar.
 * @param int|null $excluirId ID de carrera a excluir (útil en edición).
 * @return bool True si ya existe un duplicado, false en caso contrario.
 */
function existeNombreCarrera(PDO $pdo, string $nombre, ?int $excluirId = null): bool
{
    $nombreLimpio = normalizarNombreCarrera($nombre);
    if ($nombreLimpio === '') {
        return false;
    }

    $sql = 'SELECT COUNT(*) FROM carreras WHERE LOWER(TRIM(nombre)) = LOWER(:nombre)';
    $params = [':nombre' => $nombreLimpio];

    if ($excluirId !== null && $excluirId > 0) {
        $sql .= ' AND id_carrera != :excluir_id';
        $params[':excluir_id'] = $excluirId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Cuenta la cantidad total de alumnos asociados a una carrera.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idCarrera Identificador de la carrera.
 * @return int Cantidad de alumnos asociados.
 */
function contarAlumnosPorCarrera(PDO $pdo, int $idCarrera): int
{
    if ($idCarrera <= 0) {
        return 0;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM alumnos WHERE id_carrera = :id');
    $stmt->execute([':id' => $idCarrera]);

    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene métricas generales sobre el catálogo de carreras.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{total: int, activas: int, inactivas: int, alumnos_vinculados: int}
 */
function obtenerEstadisticasCarreras(PDO $pdo): array
{
    $stats = [
        'total'              => 0,
        'activas'            => 0,
        'inactivas'          => 0,
        'alumnos_vinculados' => 0,
    ];

    try {
        $stmt = $pdo->query('SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN estado = "Activo" THEN 1 ELSE 0 END) AS activas,
            SUM(CASE WHEN estado = "Inactivo" THEN 1 ELSE 0 END) AS inactivas
            FROM carreras');
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila) {
            $stats['total']     = (int) ($fila['total'] ?? 0);
            $stats['activas']   = (int) ($fila['activas'] ?? 0);
            $stats['inactivas'] = (int) ($fila['inactivas'] ?? 0);
        }

        $stmtAlu = $pdo->query('SELECT COUNT(*) FROM alumnos a INNER JOIN carreras c ON a.id_carrera = c.id_carrera');
        $stats['alumnos_vinculados'] = (int) $stmtAlu->fetchColumn();
    } catch (PDOException $e) {
        error_log('[BD Error] Error en obtenerEstadisticasCarreras: ' . $e->getMessage());
    }

    return $stats;
}

