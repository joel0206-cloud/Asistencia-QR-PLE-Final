<?php
/**
 * ASISTENCIA QR - Módulo de Grupos
 * Archivo: ConsultasGrupos.php
 * Responsabilidad: Capa de acceso a datos y consultas preparadas (solo lectura) para grupos.
 */

declare(strict_types=1);

/**
 * Obtiene el listado de grupos con su nivel asociado y conteo de asignaciones, aplicando filtros y búsqueda.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param string $busqueda Término de búsqueda (por nombre de grupo o código de nivel).
 * @param string $filtroNivel Identificador o código de nivel a filtrar, o '' para todos.
 * @param string $filtroEstado Estado a filtrar: 'Activo', 'Inactivo' o '' para todos.
 * @return array Lista asociativa de grupos.
 */
/**
 * Cuenta la cantidad total de grupos que cumplen con los filtros seleccionados.
 */
function contarGrupos(PDO $pdo, string $busqueda = '', string $filtroNivel = '', string $filtroEstado = ''): int
{
    $sql = 'SELECT COUNT(DISTINCT g.id_grupo)
              FROM grupos g
         LEFT JOIN niveles n ON g.id_nivel = n.id_nivel
             WHERE 1=1';

    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= ' AND (g.nombre_grupo LIKE :busqueda OR n.nombre_level LIKE :busqueda_nivel)';
        $params[':busqueda'] = '%' . $busquedaLimpia . '%';
        $params[':busqueda_nivel'] = '%' . $busquedaLimpia . '%';
    }

    $filtroNivelLimpio = trim($filtroNivel);
    if ($filtroNivelLimpio !== '' && ctype_digit($filtroNivelLimpio) && (int) $filtroNivelLimpio > 0) {
        $sql .= ' AND g.id_nivel = :id_nivel';
        $params[':id_nivel'] = (int) $filtroNivelLimpio;
    }

    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND g.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    // Excluir grupos que pertenecen a periodos escolares cerrados (archivados en historial)
    $sql .= " AND NOT EXISTS (
        SELECT 1 FROM asignaciones_docente ad 
        JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo 
        WHERE ad.id_grupo = g.id_grupo AND p.estado = 'Cerrado'
    ) AND NOT EXISTS (
        SELECT 1 FROM asignaciones_alumno aa 
        JOIN periodos_escolares p2 ON p2.id_periodo = aa.id_periodo 
        WHERE aa.id_grupo = g.id_grupo AND p2.estado = 'Cerrado'
    )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}
function obtenerGrupos(PDO $pdo, string $busqueda = '', string $filtroNivel = '', string $filtroEstado = '', ?int $limite = null, int $desplazamiento = 0): array
{
    $sql = 'SELECT g.id_grupo,
                   g.id_nivel,
                   g.nombre_grupo,
                   g.estado,
                   n.nombre_level,
                   n.estado AS estado_nivel,
                   (SELECT COUNT(*) FROM asignaciones_alumno aa WHERE aa.id_grupo = g.id_grupo) AS total_alumnos,
                   (SELECT COUNT(*) FROM asignaciones_docente ad WHERE ad.id_grupo = g.id_grupo) AS total_docentes
              FROM grupos g
         LEFT JOIN niveles n ON g.id_nivel = n.id_nivel
             WHERE 1=1';

    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= ' AND (g.nombre_grupo LIKE :busqueda OR n.nombre_level LIKE :busqueda_nivel)';
        $params[':busqueda'] = '%' . $busquedaLimpia . '%';
        $params[':busqueda_nivel'] = '%' . $busquedaLimpia . '%';
    }

    $filtroNivelLimpio = trim($filtroNivel);
    if ($filtroNivelLimpio !== '' && ctype_digit($filtroNivelLimpio) && (int) $filtroNivelLimpio > 0) {
        $sql .= ' AND g.id_nivel = :id_nivel';
        $params[':id_nivel'] = (int) $filtroNivelLimpio;
    }

    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND g.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }

    // Excluir grupos que pertenecen a periodos escolares cerrados (archivados en historial)
    $sql .= " AND NOT EXISTS (
        SELECT 1 FROM asignaciones_docente ad 
        JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo 
        WHERE ad.id_grupo = g.id_grupo AND p.estado = 'Cerrado'
    ) AND NOT EXISTS (
        SELECT 1 FROM asignaciones_alumno aa 
        JOIN periodos_escolares p2 ON p2.id_periodo = aa.id_periodo 
        WHERE aa.id_grupo = g.id_grupo AND p2.estado = 'Cerrado'
    )";

    $sql .= ' ORDER BY n.id_nivel ASC, g.nombre_grupo ASC, g.id_grupo ASC';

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
 * Obtiene los datos de un grupo por su identificador primario.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idGrupo Identificador primario.
 * @return array|null Datos del grupo o null si no existe.
 */
function obtenerGrupoPorId(PDO $pdo, int $idGrupo): ?array
{
    if ($idGrupo <= 0) {
        return null;
    }

    $stmt = $pdo->prepare('
        SELECT g.id_grupo,
               g.id_nivel,
               g.nombre_grupo,
               g.estado,
               n.nombre_level
          FROM grupos g
     LEFT JOIN niveles n ON g.id_nivel = n.id_nivel
         WHERE g.id_grupo = :id
         LIMIT 1
    ');
    $stmt->execute([':id' => $idGrupo]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    return $fila !== false ? $fila : null;
}

/**
 * Verifica si ya existe un grupo con el mismo nombre dentro del MISMO nivel (regla de unicidad).
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idNivel Identificador del nivel.
 * @param string $nombreGrupo Nombre del grupo.
 * @param int|null $excluirIdGrupo Identificador a excluir en caso de edición.
 * @return bool True si ya existe un duplicado en el mismo nivel.
 */
function existeNombreGrupoEnNivel(PDO $pdo, int $idNivel, string $nombreGrupo, ?int $excluirIdGrupo = null): bool
{
    $nombreLimpio = trim($nombreGrupo);
    if ($idNivel <= 0 || $nombreLimpio === '') {
        return false;
    }

    if ($excluirIdGrupo !== null && $excluirIdGrupo > 0) {
        $stmt = $pdo->prepare('
            SELECT COUNT(*)
              FROM grupos
             WHERE id_nivel = :id_nivel
               AND LOWER(nombre_grupo) = LOWER(:nombre)
               AND id_grupo != :excluir_id
        ');
        $stmt->execute([
            ':id_nivel'    => $idNivel,
            ':nombre'      => $nombreLimpio,
            ':excluir_id'  => $excluirIdGrupo,
        ]);
    } else {
        $stmt = $pdo->prepare('
            SELECT COUNT(*)
              FROM grupos
             WHERE id_nivel = :id_nivel
               AND LOWER(nombre_grupo) = LOWER(:nombre)
        ');
        $stmt->execute([
            ':id_nivel' => $idNivel,
            ':nombre'   => $nombreLimpio,
        ]);
    }

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Cuenta la cantidad de dependencias que tiene un grupo en asignaciones de alumnos y docentes.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idGrupo Identificador del grupo.
 * @return array Asociativo con 'alumnos' y 'docentes'.
 */
function contarDependenciasGrupo(PDO $pdo, int $idGrupo): array
{
    if ($idGrupo <= 0) {
        return ['alumnos' => 0, 'docentes' => 0, 'total' => 0];
    }

    $stmtAlumnos = $pdo->prepare('SELECT COUNT(*) FROM asignaciones_alumno WHERE id_grupo = :id');
    $stmtAlumnos->execute([':id' => $idGrupo]);
    $totalAlumnos = (int) $stmtAlumnos->fetchColumn();

    $stmtDocentes = $pdo->prepare('SELECT COUNT(*) FROM asignaciones_docente WHERE id_grupo = :id');
    $stmtDocentes->execute([':id' => $idGrupo]);
    $totalDocentes = (int) $stmtDocentes->fetchColumn();

    return [
        'alumnos'  => $totalAlumnos,
        'docentes' => $totalDocentes,
        'total'    => $totalAlumnos + $totalDocentes,
    ];
}

/**
 * Obtiene métricas estadísticas de grupos para las tarjetas de resumen.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array Asociativo con 'total', 'activos', 'inactivos', 'niveles_con_grupos'.
 */
function obtenerEstadisticasGrupos(PDO $pdo): array
{
    $stats = [
        'total'              => 0,
        'activos'            => 0,
        'inactivos'          => 0,
        'niveles_con_grupos' => 0,
    ];

    try {
        $stmt = $pdo->query("
            SELECT COUNT(*) AS total,
                   SUM(CASE WHEN g.estado = 'Activo' THEN 1 ELSE 0 END) AS activos,
                   SUM(CASE WHEN g.estado = 'Inactivo' THEN 1 ELSE 0 END) AS inactivos,
                   COUNT(DISTINCT g.id_nivel) AS niveles_con_grupos
              FROM grupos g
             WHERE NOT EXISTS (
                 SELECT 1 FROM asignaciones_docente ad 
                 JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo 
                 WHERE ad.id_grupo = g.id_grupo AND p.estado = 'Cerrado'
             ) AND NOT EXISTS (
                 SELECT 1 FROM asignaciones_alumno aa 
                 JOIN periodos_escolares p2 ON p2.id_periodo = aa.id_periodo 
                 WHERE aa.id_grupo = g.id_grupo AND p2.estado = 'Cerrado'
             )
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $stats['total']              = (int) ($row['total'] ?? 0);
            $stats['activos']            = (int) ($row['activos'] ?? 0);
            $stats['inactivos']          = (int) ($row['inactivos'] ?? 0);
            $stats['niveles_con_grupos'] = (int) ($row['niveles_con_grupos'] ?? 0);
        }
    } catch (PDOException $e) {
        error_log('[BD Error] Error en obtenerEstadisticasGrupos: ' . $e->getMessage());
    }

    return $stats;
}

/**
 * Obtiene la lista de niveles disponibles para los selectores de creación, edición y filtros.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param bool $soloActivos Si es true, retorna solo niveles con estado 'Activo'.
 * @return array Lista de niveles.
 */
function obtenerNivelesParaSelector(PDO $pdo, bool $soloActivos = false): array
{
    $sql = 'SELECT id_nivel, nombre_level, estado FROM niveles';
    if ($soloActivos) {
        $sql .= ' WHERE estado = "Activo"';
    }
    $sql .= ' ORDER BY id_nivel ASC';

    $stmt = $pdo->query($sql);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
