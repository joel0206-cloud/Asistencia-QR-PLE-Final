<?php
/**
 * ASISTENCIA QR - Módulo de Niveles
 * Archivo: ConsultasNiveles.php
 * Responsabilidad: Capa de acceso a datos y consultas preparadas (solo lectura) para niveles.
 */

declare(strict_types=1);

/**
 * Obtiene el listado de niveles con métricas de grupos asociados, aplicando filtros y búsqueda en el servidor.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $busqueda Término de búsqueda por código de nivel.
 * @param string $filtroEstado Filtro por estado: 'Activo', 'Inactivo' o '' (todos).
 * @return array Lista de registros asociativos.
 */
/**
 * Cuenta el total de niveles que coinciden con los filtros aplicados.
 */
function contarNiveles(PDO $pdo, string $busqueda = '', string $filtroEstado = '', string $filtroGrupos = ''): int
{
    $sql = 'SELECT COUNT(DISTINCT n.id_nivel)
              FROM niveles n
         LEFT JOIN grupos g ON g.id_nivel = n.id_nivel
             WHERE 1=1';

    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= ' AND n.nombre_level LIKE :busqueda';
        $params[':busqueda'] = '%' . $busquedaLimpia . '%';
    }

    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND n.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    if ($filtroGrupos === 'con_grupos') {
        $sql .= ' GROUP BY n.id_nivel HAVING COUNT(g.id_grupo) > 0';
        $sqlCount = 'SELECT COUNT(*) FROM (' . $sql . ') AS t_niveles_con_grupos';
        $stmt = $pdo->prepare($sqlCount);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } elseif ($filtroGrupos === 'sin_grupos') {
        $sql .= ' GROUP BY n.id_nivel HAVING COUNT(g.id_grupo) = 0';
        $sqlCount = 'SELECT COUNT(*) FROM (' . $sql . ') AS t_niveles_sin_grupos';
        $stmt = $pdo->prepare($sqlCount);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}
function obtenerNiveles(PDO $pdo, string $busqueda = '', string $filtroEstado = '', ?int $limite = null, int $desplazamiento = 0, string $filtroGrupos = ''): array
{
    $sql = 'SELECT n.id_nivel,
                   n.nombre_level,
                   n.estado,
                   COUNT(g.id_grupo) AS total_grupos,
                   SUM(CASE WHEN g.estado = "Activo" THEN 1 ELSE 0 END) AS grupos_activos
              FROM niveles n
         LEFT JOIN grupos g ON g.id_nivel = n.id_nivel
             WHERE 1=1';

    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= ' AND n.nombre_level LIKE :busqueda';
        $params[':busqueda'] = '%' . $busquedaLimpia . '%';
    }

    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND n.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    $sql .= ' GROUP BY n.id_nivel, n.nombre_level, n.estado';

    if ($filtroGrupos === 'con_grupos') {
        $sql .= ' HAVING COUNT(g.id_grupo) > 0';
    } elseif ($filtroGrupos === 'sin_grupos') {
        $sql .= ' HAVING COUNT(g.id_grupo) = 0';
    }

    $sql .= ' ORDER BY n.id_nivel ASC';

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
 * Obtiene un nivel específico por su identificador primario.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idNivel Identificador primario.
 * @return array|null Datos del nivel o null si no existe.
 */
function obtenerNivelPorId(PDO $pdo, int $idNivel): ?array
{
    if ($idNivel <= 0) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id_nivel, nombre_level, estado FROM niveles WHERE id_nivel = :id LIMIT 1');
    $stmt->execute([':id' => $idNivel]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    return $fila !== false ? $fila : null;
}

/**
 * Verifica si ya existe un código de nivel registrado en la base de datos (respetando la restricción UNIQUE).
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $codigo Código del nivel a comprobar.
 * @param int|null $excluirId Identificador a excluir (en caso de edición).
 * @return bool True si ya existe, false en caso contrario.
 */
function existeCodigoNivel(PDO $pdo, string $codigo, ?int $excluirId = null): bool
{
    $codigoLimpio = trim($codigo);
    if ($codigoLimpio === '') {
        return false;
    }

    if ($excluirId !== null && $excluirId > 0) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM niveles WHERE nombre_level = :codigo AND id_nivel != :excluirId');
        $stmt->execute([
            ':codigo'     => $codigoLimpio,
            ':excluirId'  => $excluirId,
        ]);
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM niveles WHERE nombre_level = :codigo');
        $stmt->execute([':codigo' => $codigoLimpio]);
    }

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Cuenta la cantidad de grupos asociados a un nivel para comprobar dependencias.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idNivel Identificador del nivel.
 * @param bool $soloActivos Si es true, cuenta únicamente grupos con estado 'Activo'.
 * @return int Total de grupos encontrados.
 */
function contarGruposAsociados(PDO $pdo, int $idNivel, bool $soloActivos = false): int
{
    if ($idNivel <= 0) {
        return 0;
    }

    $sql = 'SELECT COUNT(*) FROM grupos WHERE id_nivel = :id';
    if ($soloActivos) {
        $sql .= ' AND estado = "Activo"';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idNivel]);

    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene métricas generales sobre los niveles para el encabezado de estadísticas.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array Métricas: total, activos, inactivos, con_grupos.
 */
function obtenerEstadisticasNiveles(PDO $pdo): array
{
    $stats = [
        'total'      => 0,
        'activos'    => 0,
        'inactivos'  => 0,
        'con_grupos' => 0,
    ];

    try {
        $stmt = $pdo->query('SELECT COUNT(*) AS total,
                                    SUM(CASE WHEN estado = "Activo" THEN 1 ELSE 0 END) AS activos,
                                    SUM(CASE WHEN estado = "Inactivo" THEN 1 ELSE 0 END) AS inactivos
                            FROM niveles');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $stats['total']     = (int) ($row['total'] ?? 0);
            $stats['activos']   = (int) ($row['activos'] ?? 0);
            $stats['inactivos'] = (int) ($row['inactivos'] ?? 0);
        }

        // Niveles que tienen al menos un grupo asignado
        $stmtGrupos = $pdo->query('SELECT COUNT(DISTINCT id_nivel) FROM grupos');
        $stats['con_grupos'] = (int) $stmtGrupos->fetchColumn();
    } catch (PDOException $e) {
        error_log('[BD Error] Error en obtenerEstadisticasNiveles: ' . $e->getMessage());
    }

    return $stats;
}
