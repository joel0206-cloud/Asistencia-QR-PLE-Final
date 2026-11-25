<?php
/**
 * ASISTENCIA QR - Módulo de Carreras y Grupos Académicos
 * Archivo: ConsultasCarreras.php
 * Responsabilidad: Capa de acceso a datos y consultas preparadas (solo lectura) para el catálogo de carreras y grupos académicos.
 */

declare(strict_types=1);

/**
 * Normaliza un nombre de carrera recortando espacios extremos y colapsando espacios internos.
 */
function normalizarNombreCarrera(string $nombre): string
{
    $limpio = trim($nombre);
    $limpio = (string) preg_replace('/\s+/u', ' ', $limpio);
    return $limpio;
}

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

/**
 * Obtiene el listado de carreras con totales de alumnos y grupos académicos asociados.
 */
function obtenerCarrerasGestion(PDO $pdo, string $busqueda = '', string $filtroEstado = '', ?int $limite = null, int $desplazamiento = 0): array
{
    $sql = 'SELECT c.id_carrera,
                   c.nombre,
                   c.codigo_terminacion,
                   c.estado,
                   COUNT(DISTINCT a.matricula) AS total_alumnos,
                   (SELECT COUNT(*) FROM grupos_academicos ga WHERE ga.id_carrera = c.id_carrera) AS total_grupos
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

    $sql .= ' GROUP BY c.id_carrera, c.nombre, c.codigo_terminacion, c.estado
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
 */
function obtenerCarreraPorId(PDO $pdo, int $idCarrera): ?array
{
    if ($idCarrera <= 0) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT c.id_carrera,
                                  c.nombre,
                                  c.codigo_terminacion,
                                  c.estado,
                                  (SELECT COUNT(*) FROM alumnos a WHERE a.id_carrera = c.id_carrera) AS total_alumnos,
                                  (SELECT COUNT(*) FROM grupos_academicos ga WHERE ga.id_carrera = c.id_carrera) AS total_grupos
                             FROM carreras c
                            WHERE c.id_carrera = :id
                            LIMIT 1');
    $stmt->execute([':id' => $idCarrera]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    return $fila ?: null;
}

/**
 * Verifica si ya existe una carrera registrada con el mismo nombre.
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
 * Verifica si un código de terminación institucional ya está asignado a otra carrera.
 */
function existeCodigoTerminacion(PDO $pdo, string $terminacion, ?int $excluirId = null): bool
{
    $term = trim($terminacion);
    if ($term === '') {
        return false;
    }

    $sql = 'SELECT COUNT(*) FROM carreras WHERE codigo_terminacion = :term';
    $params = [':term' => $term];

    if ($excluirId !== null && $excluirId > 0) {
        $sql .= ' AND id_carrera != :excluir_id';
        $params[':excluir_id'] = $excluirId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Comprueba si una carrera tiene grupos académicos registrados.
 */
function carreraTieneGruposAcademicos(PDO $pdo, int $idCarrera): bool
{
    if ($idCarrera <= 0) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM grupos_academicos WHERE id_carrera = :id');
    $stmt->execute([':id' => $idCarrera]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Cuenta la cantidad total de alumnos asociados a una carrera.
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
 */
function obtenerEstadisticasCarreras(PDO $pdo): array
{
    $stats = [
        'total'              => 0,
        'activas'            => 0,
        'inactivas'          => 0,
        'alumnos_vinculados' => 0,
        'grupos_academicos'  => 0,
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

        $stmtGa = $pdo->query('SELECT COUNT(*) FROM grupos_academicos');
        $stats['grupos_academicos'] = (int) $stmtGa->fetchColumn();
    } catch (PDOException $e) {
        error_log('[BD Error] Error en obtenerEstadisticasCarreras: ' . $e->getMessage());
    }

    return $stats;
}

// =============================================================================
// CONSULTAS PARA GRUPOS ACADÉMICOS
// =============================================================================

/**
 * Cuenta los grupos académicos según los filtros aplicados.
 */
function contarGruposAcademicosGestion(
    PDO $pdo,
    int $idCarrera = 0,
    int $semestre = 0,
    string $sede = '',
    string $filtroEstado = '',
    string $busqueda = ''
): int {
    $sql = 'SELECT COUNT(*)
              FROM grupos_academicos ga
              JOIN carreras c ON c.id_carrera = ga.id_carrera
             WHERE 1=1';
    $params = [];

    if ($idCarrera > 0) {
        $sql .= ' AND ga.id_carrera = :carrera';
        $params[':carrera'] = $idCarrera;
    }
    if ($semestre >= 1 && $semestre <= 9) {
        $sql .= ' AND ga.semestre = :semestre';
        $params[':semestre'] = $semestre;
    }
    if (in_array($sede, ['A', 'C', 'E'], true)) {
        $sql .= ' AND ga.sede = :sede';
        $params[':sede'] = $sede;
    }
    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND ga.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }
    $busq = trim($busqueda);
    if ($busq !== '') {
        $sql .= ' AND (ga.codigo LIKE :busq OR ga.nombre_descriptivo LIKE :busq OR c.nombre LIKE :busq)';
        $params[':busq'] = '%' . $busq . '%';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene los grupos académicos con paginación y conteo de alumnos asociados.
 */
function obtenerGruposAcademicosGestion(
    PDO $pdo,
    int $idCarrera = 0,
    int $semestre = 0,
    string $sede = '',
    string $filtroEstado = '',
    string $busqueda = '',
    ?int $limite = null,
    int $desplazamiento = 0
): array {
    $sql = 'SELECT ga.id_grupo_academico,
                   ga.id_carrera,
                   c.nombre AS nombre_carrera,
                   c.codigo_terminacion,
                   ga.semestre,
                   ga.sede,
                   ga.codigo,
                   ga.nombre_descriptivo,
                   ga.estado,
                   ga.fecha_creacion,
                   (SELECT COUNT(*) FROM alumnos a WHERE a.id_grupo_academico = ga.id_grupo_academico) AS total_alumnos
              FROM grupos_academicos ga
              JOIN carreras c ON c.id_carrera = ga.id_carrera
             WHERE 1=1';
    $params = [];

    if ($idCarrera > 0) {
        $sql .= ' AND ga.id_carrera = :carrera';
        $params[':carrera'] = $idCarrera;
    }
    if ($semestre >= 1 && $semestre <= 9) {
        $sql .= ' AND ga.semestre = :semestre';
        $params[':semestre'] = $semestre;
    }
    if (in_array($sede, ['A', 'C', 'E'], true)) {
        $sql .= ' AND ga.sede = :sede';
        $params[':sede'] = $sede;
    }
    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND ga.estado = :estado';
        $params[':estado'] = $filtroEstado;
    }
    $busq = trim($busqueda);
    if ($busq !== '') {
        $sql .= ' AND (ga.codigo LIKE :busq OR ga.nombre_descriptivo LIKE :busq OR c.nombre LIKE :busq)';
        $params[':busq'] = '%' . $busq . '%';
    }

    $sql .= ' ORDER BY ga.id_carrera ASC, ga.semestre ASC, ga.sede ASC';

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
 * Obtiene un grupo académico por ID.
 */
function obtenerGrupoAcademicoPorId(PDO $pdo, int $idGrupo): ?array
{
    if ($idGrupo <= 0) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT ga.*, c.nombre AS nombre_carrera, c.codigo_terminacion,
                                  (SELECT COUNT(*) FROM alumnos a WHERE a.id_grupo_academico = ga.id_grupo_academico) AS total_alumnos
                             FROM grupos_academicos ga
                             JOIN carreras c ON c.id_carrera = ga.id_carrera
                            WHERE ga.id_grupo_academico = :id
                            LIMIT 1');
    $stmt->execute([':id' => $idGrupo]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    return $res ?: null;
}

/**
 * Verifica si ya existe un grupo académico con el mismo código canónico.
 */
function existeCodigoGrupoAcademico(PDO $pdo, string $codigo, ?int $excluirId = null): bool
{
    $cod = trim($codigo);
    if ($cod === '') {
        return false;
    }
    $sql = 'SELECT COUNT(*) FROM grupos_academicos WHERE codigo = :codigo';
    $params = [':codigo' => $cod];
    if ($excluirId !== null && $excluirId > 0) {
        $sql .= ' AND id_grupo_academico != :excluir_id';
        $params[':excluir_id'] = $excluirId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Verifica si ya existe un grupo para la misma carrera, semestre y sede.
 */
function existeGrupoPorCarreraSemestreSede(PDO $pdo, int $idCarrera, int $semestre, string $sede, ?int $excluirId = null): bool
{
    $sql = 'SELECT COUNT(*) FROM grupos_academicos WHERE id_carrera = :carrera AND semestre = :semestre AND sede = :sede';
    $params = [
        ':carrera'  => $idCarrera,
        ':semestre' => $semestre,
        ':sede'     => $sede,
    ];
    if ($excluirId !== null && $excluirId > 0) {
        $sql .= ' AND id_grupo_academico != :excluir_id';
        $params[':excluir_id'] = $excluirId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}
