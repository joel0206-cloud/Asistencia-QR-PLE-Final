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
        $sql .= ' AND EXISTS (
            SELECT 1 FROM grupos g
            JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
            JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
            WHERE g.id_nivel = n.id_nivel AND g.estado = "Activo" AND p.estado IN ("Activo", "Pausado")
        )';
    } elseif ($filtroGrupos === 'sin_grupos') {
        $sql .= ' AND NOT EXISTS (
            SELECT 1 FROM grupos g
            JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
            JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
            WHERE g.id_nivel = n.id_nivel AND g.estado = "Activo" AND p.estado IN ("Activo", "Pausado")
        )';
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
                   (
                       SELECT COUNT(DISTINCT g.id_grupo)
                         FROM grupos g
                         JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
                         JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                        WHERE g.id_nivel = n.id_nivel
                          AND g.estado = "Activo"
                          AND p.estado IN ("Activo", "Pausado")
                   ) AS total_grupos,
                   (
                       SELECT COUNT(DISTINCT g.id_grupo)
                         FROM grupos g
                         JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
                         JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                        WHERE g.id_nivel = n.id_nivel
                          AND g.estado = "Activo"
                          AND p.estado IN ("Activo", "Pausado")
                   ) AS grupos_activos
              FROM niveles n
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
        $sql .= ' AND EXISTS (
            SELECT 1 FROM grupos g
            JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
            JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
            WHERE g.id_nivel = n.id_nivel AND g.estado = "Activo" AND p.estado IN ("Activo", "Pausado")
        )';
    } elseif ($filtroGrupos === 'sin_grupos') {
        $sql .= ' AND NOT EXISTS (
            SELECT 1 FROM grupos g
            JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
            JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
            WHERE g.id_nivel = n.id_nivel AND g.estado = "Activo" AND p.estado IN ("Activo", "Pausado")
        )';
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

    $sql = 'SELECT COUNT(DISTINCT g.id_grupo)
              FROM grupos g
              JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
              JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
             WHERE g.id_nivel = :id AND p.estado IN ("Activo", "Pausado")';
    if ($soloActivos) {
        $sql .= ' AND g.estado = "Activo"';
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

        // Niveles que tienen al menos un grupo asignado en el ciclo escolar activo
        $stmtGrupos = $pdo->query('
            SELECT COUNT(DISTINCT g.id_nivel) 
              FROM grupos g
              JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo
              JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
             WHERE g.estado = "Activo" AND p.estado IN ("Activo", "Pausado")
        ');
        $stats['con_grupos'] = (int) $stmtGrupos->fetchColumn();
    } catch (PDOException $e) {
        error_log('[BD Error] Error en obtenerEstadisticasNiveles: ' . $e->getMessage());
    }

    return $stats;
}
