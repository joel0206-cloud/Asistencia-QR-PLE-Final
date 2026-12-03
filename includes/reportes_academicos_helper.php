<?php
/**
 * ASISTENCIA QR - Helper Compartido de Reportes Académicos
 * Archivo: includes/reportes_academicos_helper.php
 * Responsabilidad:
 *   - Consultar asignaciones horarias en formato 24h y sesiones reales impartidas.
 *   - Agrupar sesiones reales por Mes, Semana y Clase Individual.
 *   - Calcular métricas académicas filtradas (todo, mes, semana, clase).
 *   - Exportar Reportes Académicos oficiales a Excel (.xlsx), PDF (.pdf) y CSV (.csv)
 *     para Portal Docente y Portal Coordinador.
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

/**
 * Retorna la abreviatura institucional de la carrera (ISC, IGEM, IAGRO, LMVZ, IGFO).
 */
function repAcadAbreviarCarrera(string $carrera): string
{
    $limpio = mb_strtoupper(trim($carrera), 'UTF-8');
    if (str_contains($limpio, 'SISTEMAS') || str_contains($limpio, 'ISC')) {
        return 'ISC';
    }
    if (str_contains($limpio, 'GESTION') || str_contains($limpio, 'GESTIÓN') || str_contains($limpio, 'IGEM')) {
        return 'IGEM';
    }
    if (str_contains($limpio, 'AGRONOMIA') || str_contains($limpio, 'AGRONOMÍA') || str_contains($limpio, 'IAGRO') || str_contains($limpio, 'IAGR')) {
        return 'IAGRO';
    }
    if (str_contains($limpio, 'VETERINARIA') || str_contains($limpio, 'ZOOTECNIA') || str_contains($limpio, 'LMVZ')) {
        return 'LMVZ';
    }
    if (str_contains($limpio, 'FORESTAL') || str_contains($limpio, 'IGFO') || str_contains($limpio, 'IGF')) {
        return 'IGFO';
    }
    return $carrera !== '' ? $carrera : 'S/C';
}

/**
 * Abrevia los nombres de meses en etiquetas de periodo (ej. OCTUBRE - NOVIEMBRE 2026 -> OCT - NOV 2026).
 */
function repAcadAbreviarMesesPeriodo(string $periodo): string
{
    $meses = [
        'ENERO' => 'ENE', 'FEBRERO' => 'FEB', 'MARZO' => 'MAR', 'ABRIL' => 'ABR',
        'MAYO' => 'MAY', 'JUNIO' => 'JUN', 'JULIO' => 'JUL', 'AGOSTO' => 'AGO',
        'SEPTIEMBRE' => 'SEP', 'OCTUBRE' => 'OCT', 'NOVIEMBRE' => 'NOV', 'DICIEMBRE' => 'DIC',
    ];
    $texto = str_ireplace(array_keys($meses), array_values($meses), $periodo);
    return preg_replace('/\b20(\d{2})\b/', '$1', $texto) ?? $texto;
}

/**
 * Sanitiza celdas contra inyección de fórmulas en Excel/CSV.
 */
function repAcadSanitizarFormula(string $valor): string
{
    if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@'], true)) {
        return "'" . $valor;
    }
    return $valor;
}

/**
 * Convierte texto UTF-8 a WinAnsi seguro para PDF Type1.
 */
function repAcadTextoPdf(string $texto): string
{
    $convertido = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texto);
    if ($convertido === false) {
        $convertido = preg_replace('/[^\x20-\x7E]/', '?', $texto) ?? $texto;
    }
    return addcslashes($convertido, "()\\");
}

/**
 * Formatea una hora de BD (HH:MM:SS) a formato 24h (HH:MM).
 */
function repAcadFormatearHora24(?string $hora): string
{
    if ($hora === null || trim($hora) === '') {
        return '';
    }
    return substr(trim($hora), 0, 5);
}

/**
 * Formatea un rango horario en formato 24 horas (ej. "18:00 - 20:00 hrs").
 */
function repAcadFormatearRango24(?string $horaInicio, ?string $horaFin): string
{
    $ini = repAcadFormatearHora24($horaInicio);
    $fin = repAcadFormatearHora24($horaFin);
    if ($ini !== '' && $fin !== '') {
        return $ini . ' - ' . $fin . ' hrs';
    }
    if ($ini !== '') {
        return $ini . ' hrs';
    }
    return 'Horario no especificado';
}

/**
 * Formatea el nombre de un grupo junto con su nivel eliminando cualquier duplicidad.
 *
 * Ejemplos:
 *   - Grupo "A1-5", Nivel "A1-5"             -> "A1-5"
 *   - Grupo "A1 - 5", Nivel "A1-5"           -> "A1-5"
 *   - Grupo "A1-A-ESCOLARIZADO", Nivel "A1-1"-> "A1-A-ESCOLARIZADO"
 *   - Grupo "A1-2REPITE", Nivel "A1-2"       -> "A1-2REPITE"
 *   - Grupo "A1-3A", Nivel "A1-3"            -> "A1-3A"
 *   - Grupo "B1-2Grupo B", Nivel "B1-2"      -> "B1-2Grupo B"
 *   - Grupo "Matutino", Nivel "A1-1"         -> "A1-1 — Matutino"
 */
function repAcadFormatearGrupoNivel(?string $nombreGrupo, ?string $nombreNivel): string
{
    $grupo = trim((string) $nombreGrupo);
    $nivel = trim((string) $nombreNivel);

    if ($grupo === '') {
        return $nivel;
    }
    if ($nivel === '') {
        return $grupo;
    }

    $grpClean = strtoupper((string) preg_replace('/[^a-zA-Z0-9]/', '', $grupo));
    $lvlClean = strtoupper((string) preg_replace('/[^a-zA-Z0-9]/', '', $nivel));

    // 1. Si son equivalentes ignorando espacios y caracteres especiales (ej. "A1-5" y "A1 - 5")
    if ($grpClean === $lvlClean) {
        return (stripos($grupo, ' ') !== false) ? $nivel : $grupo;
    }

    // 2. Si el grupo ya contiene el nivel completo (ej. "A1-2REPITE", "A1-3A", "B1-2Grupo B")
    if ($lvlClean !== '' && stripos($grpClean, $lvlClean) !== false) {
        return $grupo;
    }

    if (stripos($grupo, $nivel) !== false) {
        return $grupo;
    }

    // 3. Si el grupo comienza con el código marco del nivel (ej. "A1", "A2", "B1", "B2")
    $marcoNivel = '';
    if (preg_match('/^([a-zA-Z]+[0-9])/i', $nivel, $m)) {
        $marcoNivel = strtoupper($m[1]);
    }
    if ($marcoNivel !== '' && str_starts_with($grpClean, $marcoNivel)) {
        return $grupo;
    }

    // 4. Si el nombre del grupo es un sufijo simple (ej. "REPITE", "A", "Grupo B"), unificar con el nivel sin duplicidad
    return $nivel . $grupo;
}

/**
 * Renderiza la insignia visual oficial para Grupo y Nivel en tablas y vistas.
 * Produce un único identificador integrado e inequívoco sin duplicidades visuales.
 */
function repAcadRenderizarBadgeGrupoNivel(?string $nombreGrupo, ?string $nombreNivel, string $claseBadge = 'badge-nivel'): string
{
    $grupo = trim((string) $nombreGrupo);
    $nivel = trim((string) $nombreNivel);

    if ($grupo === '' && $nivel === '') {
        return '<span class="' . htmlspecialchars($claseBadge, ENT_QUOTES, 'UTF-8') . '">—</span>';
    }

    $identificador = repAcadFormatearGrupoNivel($nombreGrupo, $nombreNivel);
    return '<span class="' . htmlspecialchars($claseBadge, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($identificador, ENT_QUOTES, 'UTF-8') . '</span>';
}

/**
 * Nombres de días en español (ISO-8601: 1=Lunes .. 7=Domingo).
 */
function repAcadNombreDiaIso(int $diaIso): string
{
    $dias = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];
    return $dias[$diaIso] ?? 'Día';
}

/**
 * Nombres de meses en español (1..12).
 */
function repAcadNombreMes(int $mes): string
{
    $meses = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];
    return $meses[$mes] ?? 'Mes';
}

/**
 * Obtiene la asignación horaria oficial (días y horario 24h) de un docente en un grupo y periodo.
 *
 * @return array{dias_semana: string, hora_inicio: string, hora_fin: string, horario_24h: string}|null
 */
function obtenerAsignacionHorariaGrupo(PDO $pdo, string $numeroDocente, int $idGrupo, int $idPeriodo): ?array
{
    if ($numeroDocente === '' || $idGrupo <= 0 || $idPeriodo <= 0) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT ad.dias_semana, ad.hora_inicio, ad.hora_fin
          FROM asignaciones_docente ad
         WHERE ad.numero_docente = :docente
           AND ad.id_grupo = :grupo
           AND ad.id_periodo = :periodo
         ORDER BY ad.id_asignacion_docente DESC
         LIMIT 1
    ");
    $stmt->execute([
        ':docente' => $numeroDocente,
        ':grupo'   => $idGrupo,
        ':periodo' => $idPeriodo,
    ]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$fila) {
        return null;
    }

    $dias = trim((string) ($fila['dias_semana'] ?? ''));
    $hIni = (string) ($fila['hora_inicio'] ?? '');
    $hFin = (string) ($fila['hora_fin'] ?? '');

    return [
        'dias_semana' => $dias !== '' ? $dias : 'Días no especificados',
        'hora_inicio' => repAcadFormatearHora24($hIni),
        'hora_fin'    => repAcadFormatearHora24($hFin),
        'horario_24h' => repAcadFormatearRango24($hIni, $hFin),
    ];
}

/**
 * Obtiene las sesiones reales finalizadas de un docente/grupo/periodo y las agrupa
 * dinámicamente en Meses, Semanas y Clases Individuales (solo días con clase real).
 *
 * @return array{
 *   total_sesiones: int,
 *   meses: array<int, array<string, mixed>>,
 *   semanas: array<int, array<string, mixed>>,
 *   clases: array<int, array<string, mixed>>
 * }
 */
function obtenerCalendarioSesionesReporte(PDO $pdo, string $numeroDocente, int $idGrupo, int $idPeriodo): array
{
    $vacio = [
        'total_sesiones' => 0,
        'meses'          => [],
        'semanas'        => [],
        'clases'         => [],
    ];

    if ($numeroDocente === '' || $idGrupo <= 0 || $idPeriodo <= 0) {
        return $vacio;
    }

    $stmt = $pdo->prepare("
        SELECT s.id_sesion,
               s.fecha_hora_inicio,
               s.fecha_hora_fin,
               ad.hora_inicio AS horario_inicio,
               ad.hora_fin AS horario_fin,
               ad.dias_semana
          FROM sesiones_asistencia s
          INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
         WHERE ad.numero_docente = :docente
           AND ad.id_grupo = :grupo
           AND ad.id_periodo = :periodo
           AND s.estado = 'Finalizada'
         ORDER BY s.fecha_hora_inicio DESC
    ");
    $stmt->execute([
        ':docente' => $numeroDocente,
        ':grupo'   => $idGrupo,
        ':periodo' => $idPeriodo,
    ]);
    $sesiones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($sesiones)) {
        return $vacio;
    }

    $mesesMap = [];
    $semanasMap = [];
    $clases = [];

    foreach ($sesiones as $s) {
        $ts = strtotime((string) $s['fecha_hora_inicio']);
        if ($ts === false) {
            continue;
        }

        $diaIso = (int) date('N', $ts);
        $nombreDia = repAcadNombreDiaIso($diaIso);
        $anio = (int) date('Y', $ts);
        $mesNum = (int) date('n', $ts);
        $claveMes = date('Y-m', $ts);
        $fechaIso = date('Y-m-d', $ts);
        $fechaBonita = date('d/m/Y', $ts);
        $fechaCorta = date('d', $ts) . ' ' . substr(repAcadNombreMes($mesNum), 0, 3);

        // Horario 24h: priorizar horario oficial de asignación si existe, o la hora real de la sesión
        $hIni = !empty($s['horario_inicio']) ? (string) $s['horario_inicio'] : date('H:i:s', $ts);
        $hFin = !empty($s['horario_fin'])
            ? (string) $s['horario_fin']
            : (!empty($s['fecha_hora_fin']) ? substr((string) $s['fecha_hora_fin'], 11, 8) : '');
        $horario24 = repAcadFormatearRango24($hIni, $hFin);

        // 1. Clase individual
        $clases[] = [
            'id_sesion'   => (int) $s['id_sesion'],
            'dia'         => $nombreDia,
            'fecha_iso'   => $fechaIso,
            'fecha'       => $fechaBonita,
            'fecha_corta' => $fechaCorta . ' ' . $anio,
            'horario_24h' => $horario24,
            'etiqueta'    => $nombreDia . ' ' . $fechaBonita . ' (' . $horario24 . ')',
        ];

        // 2. Agrupación por Mes
        if (!isset($mesesMap[$claveMes])) {
            $mesesMap[$claveMes] = [
                'valor'    => $claveMes,
                'etiqueta' => repAcadNombreMes($mesNum) . ' ' . $anio,
                'total'    => 0,
                'dias_cnt' => [],
            ];
        }
        $mesesMap[$claveMes]['total']++;
        $mesesMap[$claveMes]['dias_cnt'][$nombreDia] = ($mesesMap[$claveMes]['dias_cnt'][$nombreDia] ?? 0) + 1;

        // 3. Agrupación por Semana (Lunes a Domingo)
        $lunesTs = strtotime('monday this week', $ts);
        if ((int) date('N', $ts) === 7) {
            // En PHP 'monday this week' sobre domingo puede saltar a la siguiente semana según versión
            $lunesTs = strtotime('-6 days', strtotime(date('Y-m-d', $ts)));
        } else {
            $lunesTs = strtotime('-' . ($diaIso - 1) . ' days', strtotime(date('Y-m-d', $ts)));
        }
        $domingoTs = strtotime('+6 days', $lunesTs);
        $semIniIso = date('Y-m-d', $lunesTs);
        $semFinIso = date('Y-m-d', $domingoTs);
        $claveSemana = $semIniIso . '|' . $semFinIso;

        if (!isset($semanasMap[$claveSemana])) {
            $mesIni = substr(repAcadNombreMes((int) date('n', $lunesTs)), 0, 3);
            $mesFin = substr(repAcadNombreMes((int) date('n', $domingoTs)), 0, 3);
            $rangoTexto = date('d', $lunesTs) . ($mesIni !== $mesFin ? ' ' . $mesIni : '')
                . ' al ' . date('d', $domingoTs) . ' ' . $mesFin . ' ' . date('Y', $domingoTs);

            $semanasMap[$claveSemana] = [
                'valor'        => $claveSemana,
                'fecha_inicio' => $semIniIso,
                'fecha_fin'    => $semFinIso,
                'etiqueta'     => 'Semana del ' . $rangoTexto,
                'total'        => 0,
                'fechas_dia'   => [],
            ];
        }
        $semanasMap[$claveSemana]['total']++;
        $resDia = substr($nombreDia, 0, 3) . ' ' . date('d/m', $ts);
        if (!in_array($resDia, $semanasMap[$claveSemana]['fechas_dia'], true)) {
            $semanasMap[$claveSemana]['fechas_dia'][] = $resDia;
        }
    }

    // Construir descripciones legibles de meses y semanas
    $meses = [];
    foreach ($mesesMap as $m) {
        $partes = [];
        foreach ($m['dias_cnt'] as $dNombre => $cnt) {
            $partes[] = $cnt . ' ' . $dNombre;
        }
        $meses[] = [
            'valor'       => $m['valor'],
            'etiqueta'    => $m['etiqueta'],
            'total'       => $m['total'],
            'descripcion' => implode(', ', $partes),
        ];
    }

    $semanas = [];
    foreach ($semanasMap as $sem) {
        $fechasOrdenadas = array_reverse($sem['fechas_dia']);
        $semanas[] = [
            'valor'       => $sem['valor'],
            'etiqueta'    => $sem['etiqueta'],
            'total'       => $sem['total'],
            'descripcion' => 'Clases: ' . implode(', ', $fechasOrdenadas),
        ];
    }

    return [
        'total_sesiones' => count($clases),
        'meses'          => $meses,
        'semanas'        => $semanas,
        'clases'         => $clases,
    ];
}

/**
 * Valida y construye la cláusula SQL adicional y la etiqueta legible del alcance seleccionado.
 *
 * @param string $alcance 'todo' | 'mes' | 'semana' | 'clase'
 * @param string $valor   YYYY-MM | YYYY-MM-DD|YYYY-MM-DD | id_sesion
 * @param string $aliasSesion Alias de sesiones_asistencia en la consulta SQL (ej. 's' o 's2')
 * @param array<string, mixed> $params Parámetros PDO por referencia
 * @return array{sql: string, etiqueta: string, alcance_normalizado: string}
 */
function construirFiltroAlcanceReporte(
    string $alcance,
    string $valor,
    string $aliasSesion,
    array &$params,
    string $sufijoParam = ''
): array {
    $alcanceLimpio = strtolower(trim($alcance));
    $valorLimpio = trim($valor);

    if ($alcanceLimpio === 'mes' && preg_match('/^(\d{4})-(\d{2})$/', $valorLimpio, $m)) {
        $anio = (int) $m[1];
        $mes = (int) $m[2];
        if ($mes >= 1 && $mes <= 12) {
            $pKey = ':rep_mes' . $sufijoParam;
            $params[$pKey] = $valorLimpio;
            return [
                'sql'                 => " AND DATE_FORMAT({$aliasSesion}.fecha_hora_inicio, '%Y-%m') = {$pKey}",
                'etiqueta'            => 'Mes: ' . repAcadNombreMes($mes) . ' ' . $anio,
                'alcance_normalizado' => 'mes',
            ];
        }
    }

    if ($alcanceLimpio === 'semana' && preg_match('/^(\d{4}-\d{2}-\d{2})\|(\d{4}-\d{2}-\d{2})$/', $valorLimpio, $m)) {
        $ini = $m[1];
        $fin = $m[2];
        $pIni = ':rep_sem_ini' . $sufijoParam;
        $pFin = ':rep_sem_fin' . $sufijoParam;
        $params[$pIni] = $ini;
        $params[$pFin] = $fin;
        return [
            'sql'                 => " AND DATE({$aliasSesion}.fecha_hora_inicio) BETWEEN {$pIni} AND {$pFin}",
            'etiqueta'            => 'Semana: ' . date('d/m/Y', strtotime($ini)) . ' al ' . date('d/m/Y', strtotime($fin)),
            'alcance_normalizado' => 'semana',
        ];
    }

    if ($alcanceLimpio === 'clase' && ctype_digit($valorLimpio) && (int) $valorLimpio > 0) {
        $idSesion = (int) $valorLimpio;
        $pSes = ':rep_sesion' . $sufijoParam;
        $params[$pSes] = $idSesion;
        return [
            'sql'                 => " AND {$aliasSesion}.id_sesion = {$pSes}",
            'etiqueta'            => 'Clase individual (Sesión #' . $idSesion . ')',
            'alcance_normalizado' => 'clase',
        ];
    }

    return [
        'sql'                 => '',
        'etiqueta'            => 'Ciclo Completo',
        'alcance_normalizado' => 'todo',
    ];
}

/**
 * Obtiene el total de sesiones finalizadas de un grupo/docente/periodo aplicando el filtro de alcance.
 */
function obtenerTotalClasesGrupoFiltrado(
    PDO $pdo,
    string $numeroDocente,
    int $idGrupo,
    int $idPeriodo,
    string $alcance = 'todo',
    string $valor = ''
): int {
    $params = [
        ':docente' => $numeroDocente,
        ':grupo'   => $idGrupo,
        ':periodo' => $idPeriodo,
    ];
    $filtro = construirFiltroAlcanceReporte($alcance, $valor, 's', $params);

    $sql = "SELECT COUNT(DISTINCT s.id_sesion)
              FROM sesiones_asistencia s
              INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
             WHERE ad.numero_docente = :docente
               AND ad.id_grupo = :grupo
               AND ad.id_periodo = :periodo
               AND s.estado = 'Finalizada'" . $filtro['sql'];

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene el concentrado académico de alumnos filtrado por todo el ciclo, mes, semana o clase individual.
 *
 * @return array<int, array<string, mixed>>
 */
function obtenerReporteAcademicoAlumnosFiltrado(
    PDO $pdo,
    string $numeroDocente,
    int $idGrupo,
    int $idPeriodo,
    string $alcance = 'todo',
    string $valor = ''
): array {
    $totalSesiones = obtenerTotalClasesGrupoFiltrado($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);

    $params = [
        ':grupo_sub'   => $idGrupo,
        ':periodo_sub' => $idPeriodo,
        ':docente'     => $numeroDocente,
        ':grupo'       => $idGrupo,
        ':periodo'     => $idPeriodo,
    ];
    $filtro = construirFiltroAlcanceReporte($alcance, $valor, 's2', $params, '_sub');

    $sql = "SELECT a.matricula,
                   a.nombre,
                   a.apellido_paterno,
                   a.apellido_materno,
                   CONCAT(a.nombre, ' ', a.apellido_paterno, IFNULL(CONCAT(' ', a.apellido_materno), '')) AS nombre_completo,
                   a.grupo_academico,
                   COALESCE(c.nombre, 'Sin carrera asignada') AS nombre_carrera,
                   COUNT(CASE WHEN r.estado_asistencia = 'Asistencia' THEN 1 END) AS total_asistencias,
                   COUNT(CASE WHEN r.estado_asistencia = 'Retardo' THEN 1 END) AS total_retardos,
                   COUNT(CASE WHEN r.estado_asistencia = 'Permiso' THEN 1 END) AS total_permisos,
                   COUNT(CASE WHEN r.estado_asistencia = 'Falta' THEN 1 END) AS total_faltas,
                   GROUP_CONCAT(
                       DISTINCT CASE
                           WHEN r.observacion IS NOT NULL AND TRIM(r.observacion) != ''
                           THEN CONCAT(DATE_FORMAT(r.fecha_hora_inicio, '%d/%m'), ' (', r.estado_asistencia, '): ', r.observacion)
                           ELSE NULL
                       END
                       SEPARATOR ' | '
                   ) AS observaciones_acumuladas
              FROM asignaciones_alumno aa
              INNER JOIN alumnos a ON a.matricula = aa.matricula
              LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
              LEFT JOIN (
                  SELECT a2.matricula, a2.estado_asistencia, a2.observacion, s2.fecha_hora_inicio
                    FROM asistencias a2
                    INNER JOIN sesiones_asistencia s2 ON s2.id_sesion = a2.id_sesion
                    INNER JOIN asignaciones_docente ad2 ON ad2.id_asignacion_docente = s2.id_asignacion_docente
                   WHERE ad2.id_grupo = :grupo_sub
                     AND ad2.id_periodo = :periodo_sub
                     AND ad2.numero_docente = :docente
                     AND s2.estado = 'Finalizada'{$filtro['sql']}
              ) r ON r.matricula = a.matricula
             WHERE aa.id_grupo = :grupo
               AND aa.id_periodo = :periodo
               AND a.estado = 'Activo'
             GROUP BY a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno, a.grupo_academico, c.nombre
             ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($filas as &$f) {
        $asist = (int) $f['total_asistencias'];
        $porcentaje = $totalSesiones > 0 ? round(($asist / $totalSesiones) * 100, 1) : 100.0;

        $f['total_sesiones'] = $totalSesiones;
        $f['porcentaje_asistencia'] = $porcentaje;

        if ($porcentaje >= 80.0) {
            $f['estado_academico'] = 'Regular';
            $f['clase_estado'] = 'status-regular';
        } elseif ($porcentaje >= 60.0) {
            $f['estado_academico'] = 'En Riesgo';
            $f['clase_estado'] = 'status-riesgo';
        } else {
            $f['estado_academico'] = 'Crítico';
            $f['clase_estado'] = 'status-critico';
        }
    }
    unset($f);

    return $filas;
}

/**
 * Calcula las métricas resumen del reporte académico.
 *
 * @param array<int, array<string, mixed>> $alumnosReporte
 * @return array{total_sesiones: int, total_alumnos: int, promedio_grupal: float, alumnos_regulares: int, alumnos_en_riesgo: int, alumnos_criticos: int}
 */
function calcularMetricasReporteCompartido(array $alumnosReporte, int $totalSesiones): array
{
    $totalAlumnos = count($alumnosReporte);
    $regulares = 0;
    $enRiesgo = 0;
    $criticos = 0;
    $sumaPorcentajes = 0.0;

    foreach ($alumnosReporte as $a) {
        $pct = (float) $a['porcentaje_asistencia'];
        $sumaPorcentajes += $pct;
        if ($pct >= 80.0) {
            $regulares++;
        } elseif ($pct >= 60.0) {
            $enRiesgo++;
        } else {
            $criticos++;
        }
    }

    $promedioGrupal = $totalAlumnos > 0 ? round($sumaPorcentajes / $totalAlumnos, 1) : 0.0;

    return [
        'total_sesiones'    => $totalSesiones,
        'total_alumnos'     => $totalAlumnos,
        'promedio_grupal'   => $promedioGrupal,
        'alumnos_regulares' => $regulares,
        'alumnos_en_riesgo' => $enRiesgo,
        'alumnos_criticos'  => $criticos,
    ];
}

/**
 * Obtiene una etiqueta descriptiva completa para el filtro (en caso de clase individual consulta fecha y horario real).
 */
function obtenerEtiquetaDetalleAlcance(
    PDO $pdo,
    string $numeroDocente,
    int $idGrupo,
    int $idPeriodo,
    string $alcance,
    string $valor
): string {
    $dummy = [];
    $info = construirFiltroAlcanceReporte($alcance, $valor, 's', $dummy);

    if ($info['alcance_normalizado'] === 'clase' && ctype_digit(trim($valor))) {
        $stmt = $pdo->prepare("
            SELECT s.fecha_hora_inicio, ad.hora_inicio, ad.hora_fin
              FROM sesiones_asistencia s
              INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
             WHERE s.id_sesion = :id_sesion
               AND ad.numero_docente = :docente
               AND ad.id_grupo = :grupo
               AND ad.id_periodo = :periodo
             LIMIT 1
        ");
        $stmt->execute([
            ':id_sesion' => (int) trim($valor),
            ':docente'   => $numeroDocente,
            ':grupo'     => $idGrupo,
            ':periodo'   => $idPeriodo,
        ]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($fila) {
            $ts = strtotime((string) $fila['fecha_hora_inicio']);
            if ($ts !== false) {
                $dia = repAcadNombreDiaIso((int) date('N', $ts));
                $fecha = date('d/m/Y', $ts);
                $rango24 = repAcadFormatearRango24((string) ($fila['hora_inicio'] ?? ''), (string) ($fila['hora_fin'] ?? ''));
                return 'Clase: ' . $dia . ' ' . $fecha . ' (' . $rango24 . ')';
            }
        }
    }

    return $info['etiqueta'];
}

/**
 * =========================================================================
 * CONSULTAS ESPECÍFICAS PARA REPORTES ACADÉMICOS EN PORTAL COORDINADOR
 * =========================================================================
 */

/**
 * Obtiene todos los docentes que tienen asignaciones en un periodo dado (o en el ciclo activo).
 */
function obtenerDocentesParaReporteCoordinador(PDO $pdo, int $idPeriodo = 0): array
{
    $sql = "SELECT DISTINCT u.numero_identificador AS numero_docente,
                   CONCAT_WS(' ', u.nombre, u.apellido_paterno, u.apellido_materno) AS nombre_completo
              FROM usuarios u
              INNER JOIN asignaciones_docente ad ON ad.numero_docente = u.numero_identificador
             WHERE u.id_rol = 2";
    $params = [];
    if ($idPeriodo > 0) {
        $sql .= " AND ad.id_periodo = :periodo";
        $params[':periodo'] = $idPeriodo;
    }
    $sql .= " ORDER BY nombre_completo ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene los grupos asignados a un docente en un periodo específico, incluyendo días y horario 24h.
 */
function obtenerGruposDeDocenteCoordinador(PDO $pdo, string $numeroDocente, int $idPeriodo = 0): array
{
    if ($numeroDocente === '') {
        return [];
    }

    $sql = "SELECT DISTINCT g.id_grupo,
                   g.nombre_grupo,
                   COALESCE(n.nombre_level, 'Sin nivel') AS nombre_level,
                   ad.dias_semana,
                   ad.hora_inicio,
                   ad.hora_fin,
                   p.id_periodo,
                   p.nombre AS nombre_periodo
              FROM asignaciones_docente ad
              INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
              LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
              INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
             WHERE ad.numero_docente = :docente";
    $params = [':docente' => $numeroDocente];
    if ($idPeriodo > 0) {
        $sql .= " AND ad.id_periodo = :periodo";
        $params[':periodo'] = $idPeriodo;
    }
    $sql .= " ORDER BY nombre_level ASC, g.nombre_grupo ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene el nombre completo de un docente por su número identificador.
 */
function obtenerNombreDocentePorNumero(PDO $pdo, string $numeroDocente): string
{
    if ($numeroDocente === '') {
        return 'Docente';
    }
    $stmt = $pdo->prepare("
        SELECT CONCAT_WS(' ', nombre, apellido_paterno, apellido_materno)
          FROM usuarios
         WHERE numero_identificador = :docente
         LIMIT 1
    ");
    $stmt->execute([':docente' => $numeroDocente]);
    $nombre = $stmt->fetchColumn();
    return $nombre ? (string) $nombre : $numeroDocente;
}

/**
 * =========================================================================
 * EXPORTACIONES OFICIALES COMPARTIDAS (CSV, XLSX, PDF)
 * =========================================================================
 */

/**
 * Exporta el Reporte Académico a CSV (.csv) con UTF-8 BOM y sanitización.
 */
function exportarReporteAcademicoCompartidoCsv(
    PDO $pdo,
    string $numeroDocente,
    int $idGrupo,
    int $idPeriodo,
    string $nombreGrupo,
    string $nombrePeriodo,
    string $alcance = 'todo',
    string $valor = ''
): void {
    $alumnos = obtenerReporteAcademicoAlumnosFiltrado($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);
    $totalSesiones = obtenerTotalClasesGrupoFiltrado($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);
    $metricas = calcularMetricasReporteCompartido($alumnos, $totalSesiones);
    $horario = obtenerAsignacionHorariaGrupo($pdo, $numeroDocente, $idGrupo, $idPeriodo);
    $etiquetaAlcance = obtenerEtiquetaDetalleAlcance($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);
    $nombreDocente = obtenerNombreDocentePorNumero($pdo, $numeroDocente);

    $slug = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nombreGrupo) ?: 'grupo';
    $nombreArchivo = 'reporte_academico_' . $slug . '_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, ['INSTITUTO TECNOLÓGICO SUPERIOR DE JESÚS CARRANZA']);
        fputcsv($salida, ['COORDINACIÓN DE LENGUAS EXTRANJERAS - REPORTE ACADÉMICO DE ASISTENCIAS']);
        fputcsv($salida, ['Docente:', $nombreDocente . ' (' . $numeroDocente . ')', 'Grupo:', $nombreGrupo, 'Periodo:', $nombrePeriodo]);
        fputcsv($salida, [
            'Días y Horario (24h):',
            $horario ? ($horario['dias_semana'] . ' | ' . $horario['horario_24h']) : 'No especificado',
            'Alcance:',
            $etiquetaAlcance,
            'Clases:',
            $totalSesiones,
            'Promedio:',
            $metricas['promedio_grupal'] . '%',
        ]);
        fputcsv($salida, []);
        fputcsv($salida, [
            '#',
            'Matrícula',
            'Nombre Completo del Alumno',
            'Carrera / Grupo Académico',
            'Asistencias',
            'Retardos',
            'Permisos',
            'Faltas',
            '% Asistencia',
            'Estado',
            'Observaciones e Incidencias',
        ]);

        $idx = 1;
        foreach ($alumnos as $a) {
            $obs = !empty($a['observaciones_acumuladas']) ? (string) $a['observaciones_acumuladas'] : 'Sin incidencias';
            $carreraGrupo = $a['nombre_carrera'] . (!empty($a['grupo_academico']) ? ' (' . $a['grupo_academico'] . ')' : '');
            fputcsv($salida, [
                $idx++,
                repAcadSanitizarFormula((string) $a['matricula']),
                repAcadSanitizarFormula((string) $a['nombre_completo']),
                repAcadSanitizarFormula($carreraGrupo),
                (int) $a['total_asistencias'],
                (int) $a['total_retardos'],
                (int) $a['total_permisos'],
                (int) $a['total_faltas'],
                $a['porcentaje_asistencia'] . '%',
                (string) $a['estado_academico'],
                repAcadSanitizarFormula($obs),
            ]);
        }
        fclose($salida);
    }
    exit;
}

/**
 * Exporta el Reporte Académico a Excel (.xlsx) válido OOXML.
 * @param string $tema 'docente' (esmeralda) | 'coordinador' (vino/rosa)
 */
function exportarReporteAcademicoCompartidoXlsx(
    PDO $pdo,
    string $numeroDocente,
    int $idGrupo,
    int $idPeriodo,
    string $nombreGrupo,
    string $nombrePeriodo,
    string $alcance = 'todo',
    string $valor = '',
    string $tema = 'docente'
): void {
    $alumnos = obtenerReporteAcademicoAlumnosFiltrado($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);
    $totalSesiones = obtenerTotalClasesGrupoFiltrado($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);
    $metricas = calcularMetricasReporteCompartido($alumnos, $totalSesiones);
    $horario = obtenerAsignacionHorariaGrupo($pdo, $numeroDocente, $idGrupo, $idPeriodo);
    $etiquetaAlcance = obtenerEtiquetaDetalleAlcance($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);
    $nombreDocente = obtenerNombreDocentePorNumero($pdo, $numeroDocente);

    $slug = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nombreGrupo) ?: 'grupo';
    $nombreArchivo = 'reporte_academico_' . $slug . '_' . date('Y-m-d') . '.xlsx';

    $colorPrimario = ($tema === 'coordinador') ? 'FF9D174D' : 'FF065F46';
    $colorSecundario = ($tema === 'coordinador') ? 'FFBE185D' : 'FF047857';
    $colorMetaBg = ($tema === 'coordinador') ? 'FFFDF2F8' : 'FFECFDF5';
    $colorMetaTxt = ($tema === 'coordinador') ? 'FF831843' : 'FF064E3B';

    $horarioTexto = $horario ? ($horario['dias_semana'] . ' (' . $horario['horario_24h'] . ')') : 'No especificado';

    $r1 = '<row r="1" ht="26" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>INSTITUTO TECNOLÓGICO SUPERIOR DE JESÚS CARRANZA</t></is></c></row>';
    $r2 = '<row r="2" ht="20" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>COORDINACIÓN DE LENGUAS EXTRANJERAS - REPORTE ACADÉMICO DE ASISTENCIAS</t></is></c></row>';
    $r3 = '<row r="3" ht="18" customHeight="1">'
        . '<c r="A3" s="3" t="inlineStr"><is><t>Docente:</t></is></c>'
        . '<c r="B3" s="4" t="inlineStr"><is><t>' . htmlspecialchars(repAcadSanitizarFormula($nombreDocente . ' (' . $numeroDocente . ')'), ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="E3" s="3" t="inlineStr"><is><t>Grupo:</t></is></c>'
        . '<c r="F3" s="4" t="inlineStr"><is><t>' . htmlspecialchars(repAcadSanitizarFormula($nombreGrupo), ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="I3" s="3" t="inlineStr"><is><t>Periodo:</t></is></c>'
        . '<c r="J3" s="4" t="inlineStr"><is><t>' . htmlspecialchars(repAcadSanitizarFormula($nombrePeriodo), ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '</row>';
    $r4 = '<row r="4" ht="18" customHeight="1">'
        . '<c r="A4" s="3" t="inlineStr"><is><t>Horario (24h):</t></is></c>'
        . '<c r="B4" s="4" t="inlineStr"><is><t>' . htmlspecialchars(repAcadSanitizarFormula($horarioTexto), ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="E4" s="3" t="inlineStr"><is><t>Alcance:</t></is></c>'
        . '<c r="F4" s="4" t="inlineStr"><is><t>' . htmlspecialchars(repAcadSanitizarFormula($etiquetaAlcance), ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="I4" s="3" t="inlineStr"><is><t>Clases / Prom:</t></is></c>'
        . '<c r="J4" s="4" t="inlineStr"><is><t>' . $totalSesiones . ' clases | ' . $metricas['promedio_grupal'] . '%</t></is></c>'
        . '</row>';
    $r5 = '<row r="5" ht="10"/>';
    $r6 = '<row r="6" ht="22" customHeight="1">'
        . '<c r="A6" s="5" t="inlineStr"><is><t>#</t></is></c>'
        . '<c r="B6" s="5" t="inlineStr"><is><t>Matrícula</t></is></c>'
        . '<c r="C6" s="5" t="inlineStr"><is><t>Nombre Completo del Alumno</t></is></c>'
        . '<c r="D6" s="5" t="inlineStr"><is><t>Carrera / Grupo Académico</t></is></c>'
        . '<c r="E6" s="5" t="inlineStr"><is><t>Asist.</t></is></c>'
        . '<c r="F6" s="5" t="inlineStr"><is><t>Ret.</t></is></c>'
        . '<c r="G6" s="5" t="inlineStr"><is><t>Perm.</t></is></c>'
        . '<c r="H6" s="5" t="inlineStr"><is><t>Faltas</t></is></c>'
        . '<c r="I6" s="5" t="inlineStr"><is><t>% Asist.</t></is></c>'
        . '<c r="J6" s="5" t="inlineStr"><is><t>Estado</t></is></c>'
        . '<c r="K6" s="5" t="inlineStr"><is><t>Observaciones e Incidencias</t></is></c>'
        . '</row>';

    $filasData = '';
    $fila = 7;
    $idx = 1;
    foreach ($alumnos as $a) {
        $obs = !empty($a['observaciones_acumuladas']) ? (string) $a['observaciones_acumuladas'] : 'Sin incidencias';
        $carreraGrupo = $a['nombre_carrera'] . (!empty($a['grupo_academico']) ? ' (' . $a['grupo_academico'] . ')' : '');

        $filasData .= '<row r="' . $fila . '" ht="20" customHeight="1">'
            . '<c r="A' . $fila . '" s="7"><v>' . $idx++ . '</v></c>'
            . '<c r="B' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars(repAcadSanitizarFormula((string) $a['matricula']), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="C' . $fila . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars(repAcadSanitizarFormula((string) $a['nombre_completo']), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="D' . $fila . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars(repAcadSanitizarFormula($carreraGrupo), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="E' . $fila . '" s="7"><v>' . (int) $a['total_asistencias'] . '</v></c>'
            . '<c r="F' . $fila . '" s="7"><v>' . (int) $a['total_retardos'] . '</v></c>'
            . '<c r="G' . $fila . '" s="7"><v>' . (int) $a['total_permisos'] . '</v></c>'
            . '<c r="H' . $fila . '" s="7"><v>' . (int) $a['total_faltas'] . '</v></c>'
            . '<c r="I' . $fila . '" s="7" t="inlineStr"><is><t>' . $a['porcentaje_asistencia'] . '%</t></is></c>'
            . '<c r="J' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $a['estado_academico'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="K' . $fila . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars(repAcadSanitizarFormula($obs), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '</row>';
        $fila++;
    }

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<cols>'
        . '<col min="1" max="1" width="6" customWidth="1"/>'
        . '<col min="2" max="2" width="15" customWidth="1"/>'
        . '<col min="3" max="3" width="30" customWidth="1"/>'
        . '<col min="4" max="4" width="28" customWidth="1"/>'
        . '<col min="5" max="5" width="10" customWidth="1"/>'
        . '<col min="6" max="6" width="10" customWidth="1"/>'
        . '<col min="7" max="7" width="10" customWidth="1"/>'
        . '<col min="8" max="8" width="10" customWidth="1"/>'
        . '<col min="9" max="9" width="12" customWidth="1"/>'
        . '<col min="10" max="10" width="14" customWidth="1"/>'
        . '<col min="11" max="11" width="38" customWidth="1"/>'
        . '</cols>'
        . '<sheetData>' . $r1 . $r2 . $r3 . $r4 . $r5 . $r6 . $filasData . '</sheetData>'
        . '<mergeCells count="8">'
        . '<mergeCell ref="A1:K1"/>'
        . '<mergeCell ref="A2:K2"/>'
        . '<mergeCell ref="B3:D3"/>'
        . '<mergeCell ref="F3:H3"/>'
        . '<mergeCell ref="J3:K3"/>'
        . '<mergeCell ref="B4:D4"/>'
        . '<mergeCell ref="F4:H4"/>'
        . '<mergeCell ref="J4:K4"/>'
        . '</mergeCells>'
        . '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="5">'
        . '<font><sz val="10"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="' . $colorMetaTxt . '"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="' . $colorPrimario . '"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="' . $colorSecundario . '"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="' . $colorMetaBg . '"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFD1D5DB"/></left><right style="thin"><color rgb="FFD1D5DB"/></right><top style="thin"><color rgb="FFD1D5DB"/></top><bottom style="thin"><color rgb="FFD1D5DB"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="8">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '</cellXfs>'
        . '</styleSheet>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Reporte Academico" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $tmp = tempnam(sys_get_temp_dir(), 'rep_acad_');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) === true) {
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . (string) filesize($tmp));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        readfile($tmp);
        @unlink($tmp);
        exit;
    }
}

/**
 * Exporta el Reporte Académico a PDF (.pdf) nativo horizontal A4.
 * @param string $tema 'docente' (esmeralda) | 'coordinador' (vino/rosa)
 */
function exportarReporteAcademicoCompartidoPdf(
    PDO $pdo,
    string $numeroDocente,
    int $idGrupo,
    int $idPeriodo,
    string $nombreGrupo,
    string $nombrePeriodo,
    string $alcance = 'todo',
    string $valor = '',
    string $tema = 'docente'
): void {
    $alumnos = obtenerReporteAcademicoAlumnosFiltrado($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);
    $totalSesiones = obtenerTotalClasesGrupoFiltrado($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);
    $metricas = calcularMetricasReporteCompartido($alumnos, $totalSesiones);
    $horario = obtenerAsignacionHorariaGrupo($pdo, $numeroDocente, $idGrupo, $idPeriodo);
    $etiquetaAlcance = obtenerEtiquetaDetalleAlcance($pdo, $numeroDocente, $idGrupo, $idPeriodo, $alcance, $valor);
    $nombreDocente = obtenerNombreDocentePorNumero($pdo, $numeroDocente);

    $slug = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nombreGrupo) ?: 'grupo';
    $nombreArchivo = 'reporte_academico_' . $slug . '_' . date('Y-m-d') . '.pdf';

    $rgbPrimario = ($tema === 'coordinador') ? '0.62 0.09 0.30' : '0.02 0.37 0.27';
    $horarioTexto = $horario ? ($horario['dias_semana'] . ' (' . $horario['horario_24h'] . ')') : 'No especificado';

    $filasPorPagina = 22;
    $totalAlumnos = count($alumnos);
    $totalPaginas = max(1, (int) ceil($totalAlumnos / $filasPorPagina));

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $kidsRefs = [];
    for ($p = 1; $p <= $totalPaginas; $p++) {
        $kidsRefs[] = (4 + $p * 2 - 1) . ' 0 R';
    }
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [ " . implode(' ', $kidsRefs) . " ] /Count " . $totalPaginas . " >>\nendobj\n";

    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";

    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + $p * 2 - 1;
        $streamObjId = 4 + $p * 2;

        $inicioIdx = ($p - 1) * $filasPorPagina;
        $alumnosPagina = array_slice($alumnos, $inicioIdx, $filasPorPagina);

        $stream = "q\n";
        // Banner superior
        $stream .= $rgbPrimario . " rg\n0 548 842 47 re\nf\n";
        $stream .= "BT\n/F2 13 Tf\n1 1 1 rg\n20 573 Td\n(" . repAcadTextoPdf('INSTITUTO TECNOLÓGICO SUPERIOR DE JESÚS CARRANZA') . ") Tj\nET\n";
        $stream .= "BT\n/F1 9.5 Tf\n0.92 0.96 0.94 rg\n20 556 Td\n(" . repAcadTextoPdf('COORDINACIÓN DE LENGUAS EXTRANJERAS - REPORTE ACADÉMICO DE ASISTENCIAS') . ") Tj\nET\n";

        // Metadatos
        $meta1 = 'Docente: ' . $nombreDocente . ' (' . $numeroDocente . ')   |   Grupo: ' . $nombreGrupo . '   |   Periodo: ' . $nombrePeriodo;
        $meta2 = 'Horario (24h): ' . $horarioTexto . '   |   Alcance: ' . $etiquetaAlcance . '   |   Clases: ' . $totalSesiones . '   |   Promedio: ' . $metricas['promedio_grupal'] . '%';
        $stream .= "BT\n/F1 8.5 Tf\n0.15 0.18 0.22 rg\n20 532 Td\n(" . repAcadTextoPdf($meta1) . ") Tj\nET\n";
        $stream .= "BT\n/F1 8.5 Tf\n0.25 0.30 0.35 rg\n20 518 Td\n(" . repAcadTextoPdf($meta2) . ") Tj\nET\n";

        // Encabezado de tabla
        $stream .= $rgbPrimario . " rg\n15 486 812 20 re\nf\n";
        $stream .= "BT\n/F2 8 Tf\n1 1 1 rg\n";
        $stream .= "1 0 0 1 20 493 Tm (#) Tj\n";
        $stream .= "1 0 0 1 40 493 Tm (Matricula) Tj\n";
        $stream .= "1 0 0 1 105 493 Tm (Nombre del Alumno) Tj\n";
        $stream .= "1 0 0 1 275 493 Tm (Carrera / Grupo) Tj\n";
        $stream .= "1 0 0 1 445 493 Tm (Asist.) Tj\n";
        $stream .= "1 0 0 1 482 493 Tm (Ret.) Tj\n";
        $stream .= "1 0 0 1 515 493 Tm (Perm.) Tj\n";
        $stream .= "1 0 0 1 552 493 Tm (Faltas) Tj\n";
        $stream .= "1 0 0 1 592 493 Tm (% Asist.) Tj\n";
        $stream .= "1 0 0 1 642 493 Tm (Estado) Tj\n";
        $stream .= "1 0 0 1 700 493 Tm (Incidencias) Tj\n";
        $stream .= "ET\n";

        $y = 470;
        $rowNum = $inicioIdx + 1;

        if (empty($alumnosPagina)) {
            $stream .= "BT\n/F1 9 Tf\n0.4 0.4 0.4 rg\n300 450 Td\n(" . repAcadTextoPdf('No se encontraron alumnos registrados para este grupo.') . ") Tj\nET\n";
        } else {
            foreach ($alumnosPagina as $a) {
                if ($rowNum % 2 === 0) {
                    $stream .= "0.96 0.97 0.98 rg\n15 " . ($y - 4) . " 812 17 re\nf\n";
                }
                $stream .= "0.86 0.88 0.90 rg\n15 " . ($y - 4) . " 812 0.5 re\nf\n";

                $carreraCorta = mb_substr((string) $a['nombre_carrera'], 0, 30, 'UTF-8');
                $nombreCorto = mb_substr((string) $a['nombre_completo'], 0, 32, 'UTF-8');
                $obsCorta = !empty($a['observaciones_acumuladas'])
                    ? mb_substr((string) $a['observaciones_acumuladas'], 0, 28, 'UTF-8')
                    : 'Sin incidencias';

                $stream .= "BT\n/F1 7.5 Tf\n0.12 0.15 0.20 rg\n";
                $stream .= "1 0 0 1 20 " . $y . " Tm (" . $rowNum . ") Tj\n";
                $stream .= "1 0 0 1 40 " . $y . " Tm (" . repAcadTextoPdf((string) $a['matricula']) . ") Tj\n";
                $stream .= "1 0 0 1 105 " . $y . " Tm (" . repAcadTextoPdf($nombreCorto) . ") Tj\n";
                $stream .= "1 0 0 1 275 " . $y . " Tm (" . repAcadTextoPdf($carreraCorta) . ") Tj\n";
                $stream .= "1 0 0 1 452 " . $y . " Tm (" . (int) $a['total_asistencias'] . ") Tj\n";
                $stream .= "1 0 0 1 488 " . $y . " Tm (" . (int) $a['total_retardos'] . ") Tj\n";
                $stream .= "1 0 0 1 522 " . $y . " Tm (" . (int) $a['total_permisos'] . ") Tj\n";
                $stream .= "1 0 0 1 560 " . $y . " Tm (" . (int) $a['total_faltas'] . ") Tj\n";
                $stream .= "1 0 0 1 595 " . $y . " Tm (" . $a['porcentaje_asistencia'] . "%) Tj\n";
                $stream .= "1 0 0 1 642 " . $y . " Tm (" . repAcadTextoPdf((string) $a['estado_academico']) . ") Tj\n";
                $stream .= "1 0 0 1 700 " . $y . " Tm (" . repAcadTextoPdf($obsCorta) . ") Tj\n";
                $stream .= "ET\n";

                $y -= 18;
                $rowNum++;
            }
        }

        // Pie de página
        $pieTexto = 'Generado el ' . date('d/m/Y H:i') . ' hrs   |   ASISTENCIA QR   |   Pagina ' . $p . ' de ' . $totalPaginas;
        $stream .= "BT\n/F1 8 Tf\n0.45 0.48 0.52 rg\n20 20 Td\n(" . repAcadTextoPdf($pieTexto) . ") Tj\nET\n";
        $stream .= "Q\n";

        $offsets[$pageObjId] = strlen($pdf);
        $pdf .= $pageObjId . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents " . $streamObjId . " 0 R >>\nendobj\n";

        $offsets[$streamObjId] = strlen($pdf);
        $pdf .= $streamObjId . " 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $totalObjs = 4 + ($totalPaginas * 2);
    $pdf .= "xref\n0 " . ($totalObjs + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= $totalObjs; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
    }
    $pdf .= "trailer\n<< /Size " . ($totalObjs + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . (string) strlen($pdf));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo $pdf;
    exit;
}

/**
 * Renderiza el componente HTML accesible del botón desplegable inteligente
 * ("Exportar por Período / Clase...") con 3 niveles (Mes, Semana, Clase)
 * y botones de descarga Excel (.xlsx), PDF (.pdf) y CSV (.csv).
 *
 * @param string $urlBaseExportacion URL base con los query params de contexto (sin exportar/alcance/valor)
 * @param array{total_sesiones: int, meses: array<int, array<string, mixed>>, semanas: array<int, array<string, mixed>>, clases: array<int, array<string, mixed>>} $calendario
 * @param string $etiquetaGrupo Etiqueta corta del grupo para el tag del encabezado
 */
function renderizarExportadorInteligenteReporte(
    string $urlBaseExportacion,
    array $calendario,
    string $etiquetaGrupo = ''
): string {
    $meses = $calendario['meses'] ?? [];
    $semanas = $calendario['semanas'] ?? [];
    $clases = $calendario['clases'] ?? [];
    $totalSesiones = (int) ($calendario['total_sesiones'] ?? 0);

    ob_start();
    ?>
    <div class="rep-smart-export-wrap"
         data-smart-exporter
         data-export-base="<?= htmlspecialchars($urlBaseExportacion, ENT_QUOTES, 'UTF-8') ?>">
      <button type="button"
              class="rep-btn-smart-trigger"
              data-smart-trigger
              aria-haspopup="true"
              aria-expanded="false">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M4 16v1a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3v-1"></path>
          <polyline points="7 10 12 15 17 10"></polyline>
          <line x1="12" y1="15" x2="12" y2="3"></line>
        </svg>
        <span>Exportar por Período / Clase...</span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
      </button>

      <div class="rep-smart-dropdown" data-smart-dropdown role="region" aria-label="Exportación filtrada por mes, semana o clase">
        <div class="rep-dd-header">
          <div>
            <h4 class="rep-dd-title">Exportación por Calendario de Clases</h4>
            <p class="rep-dd-subtitle">Solo se muestran las clases reales impartidas en este grupo</p>
          </div>
          <?php if ($etiquetaGrupo !== ''): ?>
            <span class="rep-dd-tag"><?= htmlspecialchars($etiquetaGrupo, ENT_QUOTES, 'UTF-8') ?></span>
          <?php endif; ?>
        </div>

        <div class="rep-dd-tabs" role="tablist" aria-label="Nivel de agrupación del reporte">
          <button type="button" class="rep-dd-tab is-active" data-smart-tab="mes" role="tab" aria-selected="true">Mes Completo</button>
          <button type="button" class="rep-dd-tab" data-smart-tab="semana" role="tab" aria-selected="false">Por Semana</button>
          <button type="button" class="rep-dd-tab" data-smart-tab="clase" role="tab" aria-selected="false">Solo una Clase</button>
        </div>

        <!-- Panel 1: Meses -->
        <div class="rep-dd-panel is-active" data-smart-panel="mes" role="tabpanel">
          <?php if (empty($meses)): ?>
            <div class="rep-dd-empty">Aún no hay sesiones finalizadas para agrupar por mes.</div>
          <?php else: ?>
            <div class="rep-dd-grid-2">
              <?php foreach ($meses as $idx => $m): ?>
                <?php
                $textoClases = ((int) $m['total']) === 1 ? '1 clase' : ((int) $m['total']) . ' clases';
                $labelResumen = $m['etiqueta'] . ' — ' . $textoClases . ' (' . $m['descripcion'] . ')';
                ?>
                <button type="button"
                        class="rep-dd-option <?= $idx === 0 ? 'is-selected' : '' ?>"
                        data-smart-option
                        data-scope="mes"
                        data-value="<?= htmlspecialchars((string) $m['valor'], ENT_QUOTES, 'UTF-8') ?>"
                        data-label="<?= htmlspecialchars($labelResumen, ENT_QUOTES, 'UTF-8') ?>"
                        aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>">
                  <span class="rep-dd-option-top">
                    <span class="rep-dd-option-title"><?= htmlspecialchars((string) $m['etiqueta'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="rep-dd-option-count"><?= htmlspecialchars($textoClases, ENT_QUOTES, 'UTF-8') ?></span>
                  </span>
                  <span class="rep-dd-option-desc"><?= htmlspecialchars((string) $m['descripcion'], ENT_QUOTES, 'UTF-8') ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Panel 2: Semanas -->
        <div class="rep-dd-panel" data-smart-panel="semana" role="tabpanel">
          <?php if (empty($semanas)): ?>
            <div class="rep-dd-empty">Aún no hay sesiones finalizadas para agrupar por semana.</div>
          <?php else: ?>
            <div class="rep-dd-stack">
              <?php foreach ($semanas as $idx => $sem): ?>
                <?php
                $textoClases = ((int) $sem['total']) === 1 ? '1 clase' : ((int) $sem['total']) . ' clases';
                $labelResumen = $sem['etiqueta'] . ' — ' . $textoClases . ' (' . $sem['descripcion'] . ')';
                ?>
                <button type="button"
                        class="rep-dd-option <?= $idx === 0 ? 'is-selected' : '' ?>"
                        data-smart-option
                        data-scope="semana"
                        data-value="<?= htmlspecialchars((string) $sem['valor'], ENT_QUOTES, 'UTF-8') ?>"
                        data-label="<?= htmlspecialchars($labelResumen, ENT_QUOTES, 'UTF-8') ?>"
                        aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>">
                  <span class="rep-dd-option-top">
                    <span class="rep-dd-option-title"><?= htmlspecialchars((string) $sem['etiqueta'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="rep-dd-option-count"><?= htmlspecialchars($textoClases, ENT_QUOTES, 'UTF-8') ?></span>
                  </span>
                  <span class="rep-dd-option-desc"><?= htmlspecialchars((string) $sem['descripcion'], ENT_QUOTES, 'UTF-8') ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Panel 3: Clases Individuales -->
        <div class="rep-dd-panel" data-smart-panel="clase" role="tabpanel">
          <?php if (empty($clases)): ?>
            <div class="rep-dd-empty">Aún no hay sesiones finalizadas para exportar de forma individual.</div>
          <?php else: ?>
            <div class="rep-dd-grid-2">
              <?php foreach ($clases as $idx => $cl): ?>
                <button type="button"
                        class="rep-dd-option <?= $idx === 0 ? 'is-selected' : '' ?>"
                        data-smart-option
                        data-scope="clase"
                        data-value="<?= (int) $cl['id_sesion'] ?>"
                        data-label="<?= htmlspecialchars('Clase: ' . (string) $cl['etiqueta'], ENT_QUOTES, 'UTF-8') ?>"
                        aria-pressed="<?= $idx === 0 ? 'true' : 'false' ?>">
                  <span class="rep-dd-option-top">
                    <span class="rep-dd-option-title"><?= htmlspecialchars((string) $cl['dia'] . ' ' . (string) $cl['fecha_corta'], ENT_QUOTES, 'UTF-8') ?></span>
                  </span>
                  <span class="rep-dd-option-desc"><?= htmlspecialchars((string) $cl['horario_24h'], ENT_QUOTES, 'UTF-8') ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="rep-dd-summary">
          <span>Alcance seleccionado (<?= $totalSesiones ?> <?= $totalSesiones === 1 ? 'clase total' : 'clases totales' ?> en el periodo):</span>
          <strong data-smart-summary>Selecciona una opción</strong>
        </div>

        <div class="rep-dd-actions">
          <a href="#" class="rep-dd-download dl-xlsx" data-smart-format="xlsx" title="Descargar reporte filtrado en Excel (.xlsx)">Excel (.xlsx)</a>
          <a href="#" class="rep-dd-download dl-pdf" data-smart-format="pdf" title="Descargar reporte filtrado en PDF (.pdf)">PDF (.pdf)</a>
          <a href="#" class="rep-dd-download dl-csv" data-smart-format="csv" title="Descargar reporte filtrado en CSV (.csv)">CSV</a>
        </div>
      </div>
    </div>
    <?php
    return (string) ob_get_clean();
}

