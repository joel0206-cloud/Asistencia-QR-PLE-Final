<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: ConsultasPeriodos.php
 * Responsabilidad: Capa de acceso a datos y consultas preparadas (solo lectura) para periodos escolares,
 *                  catálogo predefinido CLE-ITSJC y niveles vinculados por semestre.
 */

declare(strict_types=1);

/**
 * Convierte un número de semestre (1..9) a su representación romana institucional (I..IX).
 */
function convertirSemestreRomanoPeriodo(?int $semestre): string
{
    if ($semestre === null || $semestre <= 0) {
        return '';
    }
    $mapa = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
    ];
    return $mapa[$semestre] ?? ($semestre . '°');
}

/**
 * Construye la cláusula WHERE para el filtro de estado de periodos.
 * Soporta: 'vigentes' (Activo + Pausado), 'Activo', 'Pausado', 'Cerrado' o '' (todos).
 */
function construirCondicionEstadoPeriodos(string $filtroEstado, array &$params): string
{
    if ($filtroEstado === 'vigentes') {
        return " AND p.estado IN ('Activo', 'Pausado')";
    }
    if (in_array($filtroEstado, ['Activo', 'Pausado', 'Cerrado'], true)) {
        $params[':estado'] = $filtroEstado;
        return ' AND p.estado = :estado';
    }
    return '';
}

/**
 * Cuenta la cantidad total de periodos que cumplen los filtros seleccionados.
 */
function contarPeriodos(PDO $pdo, string $busqueda = '', string $filtroEstado = 'vigentes'): int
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

    $sql .= construirCondicionEstadoPeriodos($filtroEstado, $params);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene los niveles vinculados a un conjunto de periodos desde `periodo_escolar_niveles`
 * (con respaldo automático desde los grupos asignados si un periodo previo no tenía vínculos).
 *
 * @param PDO $pdo
 * @param int[] $idsPeriodos
 * @return array<int, array<int, array{id_nivel:int, nombre_level:string, semestre_sugerido:?int, semestre_romano:string}>>
 */
function obtenerNivelesVinculadosPorPeriodos(PDO $pdo, array $idsPeriodos): array
{
    $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $idsPeriodos), static fn(int $id): bool => $id > 0)));
    if (empty($idsLimpios)) {
        return [];
    }

    $mapa = [];
    foreach ($idsLimpios as $idP) {
        $mapa[$idP] = [];
    }

    $placeholders = implode(',', array_fill(0, count($idsLimpios), '?'));

    try {
        $sql = "SELECT pen.id_periodo,
                       n.id_nivel,
                       n.nombre_level,
                       COALESCE(pen.semestre_sugerido, cpn.semestre_sugerido) AS semestre_sugerido
                  FROM periodo_escolar_niveles pen
                  INNER JOIN niveles n ON n.id_nivel = pen.id_nivel
                  LEFT JOIN catalogo_periodo_niveles cpn ON cpn.id_nivel = n.id_nivel
                 WHERE pen.id_periodo IN ({$placeholders})
                 ORDER BY n.id_nivel ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($idsLimpios);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $idP = (int) $fila['id_periodo'];
            $sem = $fila['semestre_sugerido'] !== null ? (int) $fila['semestre_sugerido'] : null;
            $mapa[$idP][(int) $fila['id_nivel']] = [
                'id_nivel'          => (int) $fila['id_nivel'],
                'nombre_level'      => (string) $fila['nombre_level'],
                'semestre_sugerido' => $sem,
                'semestre_romano'   => convertirSemestreRomanoPeriodo($sem),
            ];
        }
    } catch (PDOException $e) {
        // Respaldo silencioso si aún no existe la tabla pivote en otra estación
    }

    // Completar con niveles inferidos de asignaciones para periodos anteriores sin registros explícitos
    try {
        $sqlFallback = "SELECT DISTINCT ad.id_periodo, n.id_nivel, n.nombre_level
                          FROM asignaciones_docente ad
                          INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
                          INNER JOIN niveles n ON n.id_nivel = g.id_nivel
                         WHERE ad.id_periodo IN ({$placeholders})
                         ORDER BY n.id_nivel ASC";
        $stmtFb = $pdo->prepare($sqlFallback);
        $stmtFb->execute($idsLimpios);
        $mapaSemPorDefecto = [1 => 2, 2 => 2, 3 => 3, 4 => 3, 5 => 4, 6 => 4, 7 => 5, 8 => 5, 9 => 6, 10 => 6];
        foreach ($stmtFb->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $idP = (int) $fila['id_periodo'];
            $idNiv = (int) $fila['id_nivel'];
            if (!isset($mapa[$idP][$idNiv])) {
                $sem = $mapaSemPorDefecto[$idNiv] ?? null;
                $mapa[$idP][$idNiv] = [
                    'id_nivel'          => $idNiv,
                    'nombre_level'      => (string) $fila['nombre_level'],
                    'semestre_sugerido' => $sem,
                    'semestre_romano'   => convertirSemestreRomanoPeriodo($sem),
                ];
            }
        }
    } catch (PDOException $e) {
        // Ignorar si falla
    }

    foreach ($mapa as $idP => $nivelesMap) {
        ksort($nivelesMap);
        $mapa[$idP] = array_values($nivelesMap);
    }

    return $mapa;
}

/**
 * Obtiene el listado de periodos escolares con métricas de asignaciones y niveles vinculados.
 */
function obtenerPeriodos(PDO $pdo, string $busqueda = '', string $filtroEstado = 'vigentes', ?int $limite = null, int $desplazamiento = 0): array
{
    $sql = "SELECT p.id_periodo,
                   p.nombre,
                   p.fecha_inicio,
                   p.fecha_fin,
                   p.estado,
                   (SELECT COUNT(*) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_docentes,
                   (SELECT COUNT(*) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo AND ad.estado = 'Activa') AS total_docentes_activos,
                   (SELECT COUNT(*) FROM asignaciones_alumno aa WHERE aa.id_periodo = p.id_periodo) AS total_alumnos,
                   (SELECT COUNT(DISTINCT aa.matricula) FROM asignaciones_alumno aa WHERE aa.id_periodo = p.id_periodo AND aa.fecha_fin IS NULL) AS total_alumnos_activos,
                   (SELECT COUNT(DISTINCT ad.id_grupo) FROM asignaciones_docente ad WHERE ad.id_periodo = p.id_periodo) AS total_grupos,
                   (SELECT COUNT(*)
                      FROM sesiones_asistencia sa
                      INNER JOIN asignaciones_docente ad2 ON ad2.id_asignacion_docente = sa.id_asignacion_docente
                     WHERE ad2.id_periodo = p.id_periodo AND sa.estado = 'Iniciada') AS sesiones_iniciadas
              FROM periodos_escolares p
             WHERE 1=1";

    $params = [];

    $busquedaLimpia = trim($busqueda);
    if ($busquedaLimpia !== '') {
        $sql .= ' AND p.nombre LIKE :busqueda';
        $params[':busqueda'] = '%' . $busquedaLimpia . '%';
    }

    $sql .= construirCondicionEstadoPeriodos($filtroEstado, $params);

    $sql .= " ORDER BY FIELD(p.estado, 'Activo', 'Pausado', 'Cerrado'), p.fecha_inicio DESC, p.id_periodo DESC";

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

    $periodos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($periodos)) {
        return [];
    }

    $ids = array_map(static fn(array $r): int => (int) $r['id_periodo'], $periodos);
    $mapaNiveles = obtenerNivelesVinculadosPorPeriodos($pdo, $ids);

    foreach ($periodos as &$p) {
        $idP = (int) $p['id_periodo'];
        $p['niveles_vinculados'] = $mapaNiveles[$idP] ?? [];
        $p['ids_niveles'] = array_map(static fn(array $n): int => (int) $n['id_nivel'], $p['niveles_vinculados']);
    }
    unset($p);

    return $periodos;
}

/**
 * Obtiene todos los niveles del catálogo institucional con su semestre regular sugerido por el CLE.
 */
function obtenerCatalogoNivelesConSemestre(PDO $pdo): array
{
    $mapaSemPorDefecto = [1 => 2, 2 => 2, 3 => 3, 4 => 3, 5 => 4, 6 => 4, 7 => 5, 8 => 5, 9 => 6, 10 => 6];

    try {
        $sql = "SELECT n.id_nivel,
                       n.nombre_level,
                       n.estado,
                       cpn.numero_modulo,
                       cpn.semestre_sugerido
                  FROM niveles n
                  LEFT JOIN catalogo_periodo_niveles cpn ON cpn.id_nivel = n.id_nivel
                 ORDER BY n.id_nivel ASC";
        $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $filas = $pdo->query("SELECT id_nivel, nombre_level, estado FROM niveles ORDER BY id_nivel ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    $resultado = [];
    foreach ($filas as $f) {
        $idNiv = (int) $f['id_nivel'];
        $sem = isset($f['semestre_sugerido']) && $f['semestre_sugerido'] !== null
            ? (int) $f['semestre_sugerido']
            : ($mapaSemPorDefecto[$idNiv] ?? null);
        $resultado[] = [
            'id_nivel'          => $idNiv,
            'nombre_level'      => (string) $f['nombre_level'],
            'estado'            => (string) $f['estado'],
            'numero_modulo'     => isset($f['numero_modulo']) ? (int) $f['numero_modulo'] : $idNiv,
            'semestre_sugerido' => $sem,
            'semestre_romano'   => convertirSemestreRomanoPeriodo($sem),
        ];
    }

    return $resultado;
}

/**
 * Obtiene las 4 plantillas predefinidas oficiales de la Coordinación de Lenguas Extranjeras (CLE-ITSJC)
 * junto con sus niveles y semestres vinculados.
 */
function obtenerPlantillasPredefinidasCle(PDO $pdo): array
{
    $nivelesCat = obtenerCatalogoNivelesConSemestre($pdo);
    $nivelesPorId = [];
    foreach ($nivelesCat as $n) {
        $nivelesPorId[$n['id_nivel']] = $n;
    }

    try {
        $plantillas = $pdo->query("
            SELECT id_plantilla, clave, nombre_bloque, ciclo_semestral,
                   mes_inicio, dia_inicio, mes_fin, dia_fin, orden_anual
              FROM catalogo_periodos_cle
             WHERE estado = 'Activo'
             ORDER BY orden_anual ASC, id_plantilla ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($plantillas)) {
            $rels = $pdo->query("
                SELECT cpn.id_plantilla, cpn.id_nivel, cpn.numero_modulo, cpn.semestre_sugerido, n.nombre_level
                  FROM catalogo_periodo_niveles cpn
                  INNER JOIN niveles n ON n.id_nivel = cpn.id_nivel
                 ORDER BY cpn.numero_modulo ASC, n.id_nivel ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

            $porPlantilla = [];
            foreach ($rels as $r) {
                $idPl = (int) $r['id_plantilla'];
                $sem = (int) $r['semestre_sugerido'];
                $porPlantilla[$idPl][] = [
                    'id_nivel'          => (int) $r['id_nivel'],
                    'nombre_level'      => (string) $r['nombre_level'],
                    'numero_modulo'     => (int) $r['numero_modulo'],
                    'semestre_sugerido' => $sem,
                    'semestre_romano'   => convertirSemestreRomanoPeriodo($sem),
                ];
            }

            foreach ($plantillas as &$pl) {
                $idPl = (int) $pl['id_plantilla'];
                $pl['niveles'] = $porPlantilla[$idPl] ?? [];
            }
            unset($pl);

            return $plantillas;
        }
    } catch (PDOException $e) {
        // Respaldo en memoria si la migración aún no se ejecutó en otra máquina
    }

    // Respaldo fiel al cartel oficial CLE-ITSJC
    $definicionesRespaldo = [
        [
            'id_plantilla'    => 1,
            'clave'           => 'FEB_ABR',
            'nombre_bloque'   => 'FEBRERO - ABRIL',
            'ciclo_semestral' => 'Semestre Par (Feb - Jul)',
            'mes_inicio'      => 2, 'dia_inicio' => 1, 'mes_fin' => 4, 'dia_fin' => 30,
            'ids_niveles'     => [1, 5, 9],
        ],
        [
            'id_plantilla'    => 2,
            'clave'           => 'MAY_JUL',
            'nombre_bloque'   => 'MAYO - JULIO',
            'ciclo_semestral' => 'Semestre Par (Feb - Jul)',
            'mes_inicio'      => 5, 'dia_inicio' => 1, 'mes_fin' => 7, 'dia_fin' => 31,
            'ids_niveles'     => [2, 6, 10],
        ],
        [
            'id_plantilla'    => 3,
            'clave'           => 'AGO_OCT',
            'nombre_bloque'   => 'AGOSTO - OCTUBRE',
            'ciclo_semestral' => 'Semestre Impar (Ago - Dic)',
            'mes_inicio'      => 8, 'dia_inicio' => 1, 'mes_fin' => 10, 'dia_fin' => 15,
            'ids_niveles'     => [3, 7],
        ],
        [
            'id_plantilla'    => 4,
            'clave'           => 'OCT_DIC',
            'nombre_bloque'   => 'OCTUBRE - DICIEMBRE',
            'ciclo_semestral' => 'Semestre Impar (Ago - Dic)',
            'mes_inicio'      => 10, 'dia_inicio' => 16, 'mes_fin' => 12, 'dia_fin' => 20,
            'ids_niveles'     => [4, 8],
        ],
    ];

    $salida = [];
    foreach ($definicionesRespaldo as $def) {
        $nivs = [];
        foreach ($def['ids_niveles'] as $idNiv) {
            if (isset($nivelesPorId[$idNiv])) {
                $nivs[] = $nivelesPorId[$idNiv];
            }
        }
        $def['niveles'] = $nivs;
        $salida[] = $def;
    }

    return $salida;
}

/**
 * Obtiene todos los nombres de periodos ya registrados (mapa en mayúsculas -> estado)
 * para mostrar avisos preventivos en el modal "Iniciar Periodo".
 */
function obtenerMapaNombresPeriodosExistentes(PDO $pdo): array
{
    $mapa = [];
    try {
        $filas = $pdo->query('SELECT nombre, estado FROM periodos_escolares')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($filas as $f) {
            $clave = mb_strtoupper(trim((string) $f['nombre']), 'UTF-8');
            $mapa[$clave] = (string) $f['estado'];
        }
    } catch (PDOException $e) {
        // Ignorar
    }
    return $mapa;
}

/**
 * Obtiene todos los periodos actualmente operativos ('Activo' o 'Pausado') susceptibles de terminarse
 * desde el modal "Terminar Periodo".
 */
function obtenerPeriodosParaTerminar(PDO $pdo): array
{
    return obtenerPeriodos($pdo, '', 'vigentes', null, 0);
}

/**
 * Obtiene un periodo escolar por su identificador primario.
 */
function obtenerPeriodoPorId(PDO $pdo, int $idPeriodo): ?array
{
    if ($idPeriodo <= 0) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id_periodo, nombre, fecha_inicio, fecha_fin, estado FROM periodos_escolares WHERE id_periodo = :id LIMIT 1');
    $stmt->execute([':id' => $idPeriodo]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fila === false) {
        return null;
    }

    $mapaNiv = obtenerNivelesVinculadosPorPeriodos($pdo, [$idPeriodo]);
    $fila['niveles_vinculados'] = $mapaNiv[$idPeriodo] ?? [];
    $fila['ids_niveles'] = array_map(static fn(array $n): int => (int) $n['id_nivel'], $fila['niveles_vinculados']);

    return $fila;
}

/**
 * Verifica si ya existe un nombre de periodo registrado (respetando la restricción UNIQUE de la tabla).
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
 * Cuenta la cantidad total de asignaciones (docentes y alumnos) y sesiones abiertas vinculadas a un periodo.
 */
function contarAsignacionesPeriodo(PDO $pdo, int $idPeriodo): array
{
    if ($idPeriodo <= 0) {
        return [
            'docentes'           => 0,
            'docentes_activos'   => 0,
            'alumnos'            => 0,
            'alumnos_activos'    => 0,
            'grupos'             => 0,
            'sesiones_iniciadas' => 0,
            'total'              => 0,
        ];
    }

    $stmtDoc = $pdo->prepare('SELECT COUNT(*) FROM asignaciones_docente WHERE id_periodo = :id');
    $stmtDoc->execute([':id' => $idPeriodo]);
    $docentes = (int) $stmtDoc->fetchColumn();

    $stmtDocAct = $pdo->prepare("SELECT COUNT(*) FROM asignaciones_docente WHERE id_periodo = :id AND estado = 'Activa'");
    $stmtDocAct->execute([':id' => $idPeriodo]);
    $docentesActivos = (int) $stmtDocAct->fetchColumn();

    $stmtAlu = $pdo->prepare('SELECT COUNT(*) FROM asignaciones_alumno WHERE id_periodo = :id');
    $stmtAlu->execute([':id' => $idPeriodo]);
    $alumnos = (int) $stmtAlu->fetchColumn();

    $stmtAluAct = $pdo->prepare('SELECT COUNT(*) FROM asignaciones_alumno WHERE id_periodo = :id AND fecha_fin IS NULL');
    $stmtAluAct->execute([':id' => $idPeriodo]);
    $alumnosActivos = (int) $stmtAluAct->fetchColumn();

    $stmtGrupos = $pdo->prepare('SELECT COUNT(DISTINCT id_grupo) FROM asignaciones_docente WHERE id_periodo = :id');
    $stmtGrupos->execute([':id' => $idPeriodo]);
    $grupos = (int) $stmtGrupos->fetchColumn();

    $stmtSes = $pdo->prepare("
        SELECT COUNT(*)
          FROM sesiones_asistencia sa
          JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
         WHERE ad.id_periodo = :id AND sa.estado = 'Iniciada'
    ");
    $stmtSes->execute([':id' => $idPeriodo]);
    $sesionesIniciadas = (int) $stmtSes->fetchColumn();

    return [
        'docentes'           => $docentes,
        'docentes_activos'   => $docentesActivos,
        'alumnos'            => $alumnos,
        'alumnos_activos'    => $alumnosActivos,
        'grupos'             => $grupos,
        'sesiones_iniciadas' => $sesionesIniciadas,
        'total'              => $docentes + $alumnos,
    ];
}

/**
 * Obtiene métricas generales sobre los periodos escolares para el panel de estadísticas.
 */
function obtenerEstadisticasPeriodos(PDO $pdo): array
{
    $stats = [
        'total'     => 0,
        'activos'   => 0,
        'pausados'  => 0,
        'operativos' => 0,
        'cerrados'  => 0,
        'vigentes'  => 0,
    ];

    try {
        $stmt = $pdo->query("SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN estado = 'Activo' THEN 1 ELSE 0 END) AS activos,
            SUM(CASE WHEN estado = 'Pausado' THEN 1 ELSE 0 END) AS pausados,
            SUM(CASE WHEN estado IN ('Activo', 'Pausado') THEN 1 ELSE 0 END) AS operativos,
            SUM(CASE WHEN estado = 'Cerrado' THEN 1 ELSE 0 END) AS cerrados,
            SUM(CASE WHEN (estado = 'Activo' AND CURDATE() BETWEEN fecha_inicio AND fecha_fin) OR estado = 'Pausado' THEN 1 ELSE 0 END) AS vigentes
            FROM periodos_escolares");
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila) {
            $stats['total']      = (int) ($fila['total'] ?? 0);
            $stats['activos']    = (int) ($fila['activos'] ?? 0);
            $stats['pausados']   = (int) ($fila['pausados'] ?? 0);
            $stats['operativos'] = (int) ($fila['operativos'] ?? 0);
            $stats['cerrados']   = (int) ($fila['cerrados'] ?? 0);
            $stats['vigentes']   = (int) ($fila['vigentes'] ?? 0);
        }
    } catch (PDOException $e) {
        error_log('[BD Error] Error en obtenerEstadisticasPeriodos: ' . $e->getMessage());
    }

    return $stats;
}
