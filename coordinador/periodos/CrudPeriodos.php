<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: CrudPeriodos.php
 * Responsabilidad: Capa lógica de validación, seguridad CSRF y operaciones transaccionales:
 *                  - Inicializar periodos predefinidos CLE-ITSJC con niveles vinculados
 *                  - Crear y editar periodos (preservando inmutabilidad de cerrados)
 *                  - Pausar y Reanudar periodos (posponiendo cierre sin interrumpir actividades)
 *                  - Terminar periodos (limpiando asignaciones de docentes y alumnos conservando el historial)
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasPeriodos.php';

const CSRF_CLAVE_PERIODOS = 'csrf_token_periodos';

/**
 * Genera u obtiene el token CSRF para el módulo de periodos escolares.
 */
function obtenerCsrfTokenPeriodos(): string
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    if (empty($_SESSION[CSRF_CLAVE_PERIODOS]) || !is_string($_SESSION[CSRF_CLAVE_PERIODOS])) {
        $_SESSION[CSRF_CLAVE_PERIODOS] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION[CSRF_CLAVE_PERIODOS];
}

/**
 * Valida el token CSRF recibido en una petición POST.
 */
function validarCsrfPeriodos(string $tokenRecibido): bool
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    $tokenSesion = $_SESSION[CSRF_CLAVE_PERIODOS] ?? '';
    if (!is_string($tokenSesion) || $tokenSesion === '' || $tokenRecibido === '') {
        return false;
    }

    return hash_equals($tokenSesion, $tokenRecibido);
}

/**
 * Valida si una fecha cumple con el formato estándar YYYY-MM-DD y es válida en el calendario.
 */
function validarFormatoFecha(string $fecha): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return false;
    }
    [$ano, $mes, $dia] = explode('-', $fecha);
    return checkdate((int) $mes, (int) $dia, (int) $ano);
}

/**
 * Sincroniza los niveles de inglés vinculados a un periodo escolar en `periodo_escolar_niveles`
 * y asegura que dichos niveles estén en estado 'Activo'.
 *
 * @param PDO $pdo
 * @param int $idPeriodo
 * @param array<int|string> $idsNiveles
 */
function sincronizarNivelesPeriodo(PDO $pdo, int $idPeriodo, array $idsNiveles): void
{
    if ($idPeriodo <= 0) {
        return;
    }

    $nivelesLimpios = [];
    foreach ($idsNiveles as $idNivRaw) {
        $idNiv = (int) $idNivRaw;
        if ($idNiv > 0) {
            $nivelesLimpios[$idNiv] = $idNiv;
        }
    }

    // Mapa de semestre regular sugerido por nivel según catálogo CLE
    $mapaSemestre = [1 => 2, 2 => 2, 3 => 3, 4 => 3, 5 => 4, 6 => 4, 7 => 5, 8 => 5, 9 => 6, 10 => 6];
    try {
        $filasCat = $pdo->query('SELECT id_nivel, semestre_sugerido FROM catalogo_periodo_niveles')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($filasCat as $fc) {
            $mapaSemestre[(int) $fc['id_nivel']] = (int) $fc['semestre_sugerido'];
        }
    } catch (PDOException $e) {
        // Usar respaldo local si no existe la tabla de catálogo
    }

    try {
        $stmtDel = $pdo->prepare('DELETE FROM periodo_escolar_niveles WHERE id_periodo = :id');
        $stmtDel->execute([':id' => $idPeriodo]);

        if (!empty($nivelesLimpios)) {
            $stmtIns = $pdo->prepare('
                INSERT INTO periodo_escolar_niveles (id_periodo, id_nivel, semestre_sugerido)
                VALUES (:id_periodo, :id_nivel, :semestre)
            ');
            $stmtActNivel = $pdo->prepare("UPDATE niveles SET estado = 'Activo' WHERE id_nivel = :id_nivel");

            foreach ($nivelesLimpios as $idNiv) {
                $stmtIns->execute([
                    ':id_periodo' => $idPeriodo,
                    ':id_nivel'   => $idNiv,
                    ':semestre'   => $mapaSemestre[$idNiv] ?? null,
                ]);
                $stmtActNivel->execute([':id_nivel' => $idNiv]);
            }
        }
        // Sincronizar catálogo global de niveles según los periodos vigentes (Activo / Pausado)
        sincronizarEstadoGlobalNivelesPorPeriodosVigentes($pdo);
    } catch (PDOException $e) {
        error_log('[BD Aviso] No se pudo sincronizar periodo_escolar_niveles: ' . $e->getMessage());
    }
}

/**
 * Sincroniza el estado Activo/Inactivo del catálogo `niveles` acorde a los periodos vigentes.
 * - Si existen periodos Activos/Pausados con niveles vinculados, solo esos niveles permanecen Activos.
 * - Si no hay ningún periodo vigente, todos los niveles regresan a estado Activo.
 */
function sincronizarEstadoGlobalNivelesPorPeriodosVigentes(PDO $pdo): void
{
    try {
        $totalPeriodosVigentes = (int) $pdo->query("SELECT COUNT(*) FROM periodos_escolares WHERE estado IN ('Activo', 'Pausado')")->fetchColumn();
        if ($totalPeriodosVigentes === 0) {
            $pdo->exec("UPDATE niveles SET estado = 'Activo'");
            return;
        }

        $totalVinculados = (int) $pdo->query("
            SELECT COUNT(DISTINCT pen.id_nivel)
              FROM periodo_escolar_niveles pen
              INNER JOIN periodos_escolares p ON p.id_periodo = pen.id_periodo
             WHERE p.estado IN ('Activo', 'Pausado')
        ")->fetchColumn();

        if ($totalVinculados === 0) {
            return;
        }

        $pdo->exec("
            UPDATE niveles n
               SET n.estado = CASE
                   WHEN n.id_nivel IN (
                       SELECT pen.id_nivel
                         FROM periodo_escolar_niveles pen
                         INNER JOIN periodos_escolares p ON p.id_periodo = pen.id_periodo
                        WHERE p.estado IN ('Activo', 'Pausado')
                       UNION
                       SELECT g.id_nivel
                         FROM asignaciones_docente ad
                         INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
                         INNER JOIN periodos_escolares p2 ON p2.id_periodo = ad.id_periodo
                        WHERE ad.estado = 'Activa'
                          AND p2.estado IN ('Activo', 'Pausado')
                   ) THEN 'Activo'
                   ELSE 'Inactivo'
               END
        ");
    } catch (PDOException $e) {
        error_log('[BD Aviso] No se pudo sincronizar estado global de niveles: ' . $e->getMessage());
    }
}

/**
 * Verifica si la tabla `periodos_escolares` dispone de la columna `id_plantilla_cle`.
 */
function soportaColumnaPlantillaCle(PDO $pdo): bool
{
    static $soporta = null;
    if ($soporta !== null) {
        return $soporta;
    }
    try {
        $cnt = (int) $pdo->query("
            SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'periodos_escolares'
               AND COLUMN_NAME = 'id_plantilla_cle'
        ")->fetchColumn();
        $soporta = ($cnt > 0);
    } catch (PDOException $e) {
        $soporta = false;
    }
    return $soporta;
}

/**
 * Procesa la inicialización múltiple de periodos predefinidos del catálogo CLE-ITSJC ("Iniciar Periodo").
 *
 * @param PDO $pdo
 * @return array{exito:bool, mensaje:string, nombres_creados:string[], errores:string[]}
 */
function procesarIniciarPeriodosPredefinidos(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfPeriodos($token)) {
        return [
            'exito'           => false,
            'mensaje'         => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente nuevamente.',
            'nombres_creados' => [],
            'errores'         => ['Token CSRF no válido.'],
        ];
    }

    $seleccionadosRaw = $_POST['plantillas_seleccionadas'] ?? [];
    if (!is_array($seleccionadosRaw) || empty($seleccionadosRaw)) {
        return [
            'exito'           => false,
            'mensaje'         => 'Seleccione al menos un periodo para inicializar.',
            'nombres_creados' => [],
            'errores'         => ['No se seleccionó ningún periodo predefinido.'],
        ];
    }

    $nombresPost = is_array($_POST['iniciar_nombre'] ?? null) ? $_POST['iniciar_nombre'] : [];
    $fechasInicioPost = is_array($_POST['iniciar_fecha_inicio'] ?? null) ? $_POST['iniciar_fecha_inicio'] : [];
    $fechasFinPost = is_array($_POST['iniciar_fecha_fin'] ?? null) ? $_POST['iniciar_fecha_fin'] : [];
    $nivelesPost = is_array($_POST['iniciar_niveles'] ?? null) ? $_POST['iniciar_niveles'] : [];

    $plantillasCatalogo = obtenerPlantillasPredefinidasCle($pdo);
    $mapaPlantillas = [];
    foreach ($plantillasCatalogo as $pl) {
        $mapaPlantillas[(int) $pl['id_plantilla']] = $pl;
    }

    $aInsertar = [];
    $nombresEnLote = [];
    $errores = [];

    foreach ($seleccionadosRaw as $idPlRaw) {
        $idPl = (int) $idPlRaw;
        if ($idPl <= 0 || !isset($mapaPlantillas[$idPl])) {
            $errores[] = 'Una de las plantillas de periodo seleccionadas no es válida.';
            continue;
        }

        $plantilla = $mapaPlantillas[$idPl];
        $etiquetaBloque = (string) $plantilla['nombre_bloque'];

        $nombre = trim((string) ($nombresPost[$idPl] ?? ''));
        $fechaInicio = trim((string) ($fechasInicioPost[$idPl] ?? ''));
        $fechaFin = trim((string) ($fechasFinPost[$idPl] ?? ''));
        $idsNiveles = isset($nivelesPost[$idPl]) && is_array($nivelesPost[$idPl])
            ? array_values(array_unique(array_filter(array_map('intval', $nivelesPost[$idPl]), static fn(int $n): bool => $n > 0)))
            : [];

        // Si no se enviaron niveles explícitos, usar los niveles oficiales de la plantilla
        if (empty($idsNiveles) && !empty($plantilla['niveles'])) {
            $idsNiveles = array_map(static fn(array $n): int => (int) $n['id_nivel'], $plantilla['niveles']);
        }

        if ($nombre === '') {
            $errores[] = "El nombre del periodo para el bloque '{$etiquetaBloque}' es obligatorio.";
            continue;
        }
        if (mb_strlen($nombre, 'UTF-8') > 80) {
            $errores[] = "El nombre '{$nombre}' excede el límite de 80 caracteres.";
            continue;
        }
        if ($fechaInicio === '' || !validarFormatoFecha($fechaInicio)) {
            $errores[] = "La fecha de inicio de '{$nombre}' no es válida.";
            continue;
        }
        if ($fechaFin === '' || !validarFormatoFecha($fechaFin)) {
            $errores[] = "La fecha de fin de '{$nombre}' no es válida.";
            continue;
        }
        if ($fechaInicio > $fechaFin) {
            $errores[] = "En '{$nombre}', la fecha de inicio no puede ser posterior a la fecha de fin.";
            continue;
        }
        if (empty($idsNiveles)) {
            $errores[] = "Debe mantener al menos un nivel de inglés vinculado para '{$nombre}'.";
            continue;
        }

        $claveUpper = mb_strtoupper($nombre, 'UTF-8');
        if (isset($nombresEnLote[$claveUpper])) {
            $errores[] = "El nombre '{$nombre}' está duplicado en la selección actual.";
            continue;
        }
        $nombresEnLote[$claveUpper] = true;

        if (existeNombrePeriodo($pdo, $nombre)) {
            $errores[] = "Ya existe un periodo registrado con el nombre '{$nombre}'. Si ya concluyó o desea abrir otro ciclo, ajuste el año o distintivo.";
            continue;
        }

        $aInsertar[] = [
            'id_plantilla' => $idPl,
            'nombre'       => $nombre,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin'    => $fechaFin,
            'niveles'      => $idsNiveles,
        ];
    }

    if (!empty($errores) || empty($aInsertar)) {
        return [
            'exito'           => false,
            'mensaje'         => !empty($errores) ? implode(' ', $errores) : 'No se encontraron periodos válidos para inicializar.',
            'nombres_creados' => [],
            'errores'         => $errores,
        ];
    }

    $tieneColPlantilla = soportaColumnaPlantillaCle($pdo);
    $transaccionPropia = false;

    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionPropia = true;
        }

        if ($tieneColPlantilla) {
            $stmtInsert = $pdo->prepare("
                INSERT INTO periodos_escolares (nombre, fecha_inicio, fecha_fin, estado, id_plantilla_cle)
                VALUES (:nombre, :fecha_inicio, :fecha_fin, 'Activo', :id_plantilla)
            ");
        } else {
            $stmtInsert = $pdo->prepare("
                INSERT INTO periodos_escolares (nombre, fecha_inicio, fecha_fin, estado)
                VALUES (:nombre, :fecha_inicio, :fecha_fin, 'Activo')
            ");
        }

        $nombresCreados = [];
        foreach ($aInsertar as $item) {
            $paramsIns = [
                ':nombre'       => $item['nombre'],
                ':fecha_inicio' => $item['fecha_inicio'],
                ':fecha_fin'    => $item['fecha_fin'],
            ];
            if ($tieneColPlantilla) {
                $paramsIns[':id_plantilla'] = $item['id_plantilla'];
            }

            $stmtInsert->execute($paramsIns);
            $idNuevoPeriodo = (int) $pdo->lastInsertId();

            sincronizarNivelesPeriodo($pdo, $idNuevoPeriodo, $item['niveles']);
            $nombresCreados[] = $item['nombre'];
        }

        if ($transaccionPropia && $pdo->inTransaction()) {
            $pdo->commit();
        }

        return [
            'exito'           => true,
            'mensaje'         => 'Periodos inicializados correctamente.',
            'nombres_creados' => $nombresCreados,
            'errores'         => [],
        ];
    } catch (PDOException $e) {
        if ($transaccionPropia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] Error en procesarIniciarPeriodosPredefinidos: ' . $e->getMessage());

        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        if ($driverCode === 1062) {
            return [
                'exito'           => false,
                'mensaje'         => 'Uno de los periodos seleccionados ya se encuentra registrado en el sistema.',
                'nombres_creados' => [],
                'errores'         => ['Nombre de periodo duplicado.'],
            ];
        }

        return [
            'exito'           => false,
            'mensaje'         => 'Ocurrió un error al inicializar los periodos seleccionados.',
            'nombres_creados' => [],
            'errores'         => ['Error interno en la base de datos.'],
        ];
    }
}

/**
 * Procesa la creación manual / extraordinaria de un nuevo periodo escolar.
 */
function procesarCreacionPeriodo(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfPeriodos($token)) {
        return [
            'exito'   => false,
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente nuevamente.',
            'errores' => ['Token CSRF no válido.'],
        ];
    }

    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $fechaInicio = trim((string) ($_POST['fecha_inicio'] ?? ''));
    $fechaFin = trim((string) ($_POST['fecha_fin'] ?? ''));
    $nivelesRaw = is_array($_POST['niveles_periodo'] ?? null) ? $_POST['niveles_periodo'] : [];

    $errores = [];

    if ($nombre === '') {
        $errores[] = 'El nombre del periodo escolar es obligatorio.';
    } elseif (mb_strlen($nombre, 'UTF-8') > 80) {
        $errores[] = 'El nombre del periodo no puede superar los 80 caracteres.';
    }

    if ($fechaInicio === '') {
        $errores[] = 'La fecha de inicio es obligatoria.';
    } elseif (!validarFormatoFecha($fechaInicio)) {
        $errores[] = 'La fecha de inicio no tiene un formato válido (AAAA-MM-DD).';
    }

    if ($fechaFin === '') {
        $errores[] = 'La fecha de fin es obligatoria.';
    } elseif (!validarFormatoFecha($fechaFin)) {
        $errores[] = 'La fecha de fin no tiene un formato válido (AAAA-MM-DD).';
    }

    // [MODO PRUEBAS TEMPORAL] Desactivada restricción de fechas pasadas para permitir pruebas de periodos de meses anteriores
    /*
    $hoyCreacion = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
    $fechaMinima = $hoyCreacion->format('Y') . '-01-01';
    $fechaMaxima = ((int) $hoyCreacion->format('Y') + 1) . '-12-31';
    if (validarFormatoFecha($fechaInicio) && ($fechaInicio < $fechaMinima || $fechaInicio > $fechaMaxima)) {
        $errores[] = 'La fecha de inicio debe estar dentro del ciclo escolar actual o siguiente.';
    }
    if (validarFormatoFecha($fechaFin) && ($fechaFin < $fechaMinima || $fechaFin > $fechaMaxima)) {
        $errores[] = 'La fecha de fin debe estar dentro del ciclo escolar actual o siguiente.';
    }
    */

    if (empty($errores) && $fechaInicio > $fechaFin) {
        $errores[] = 'La fecha de inicio no puede ser posterior a la fecha de fin.';
    }

    $estado = 'Activo';

    if (empty($errores) && existeNombrePeriodo($pdo, $nombre)) {
        $errores[] = "Ya existe un periodo escolar registrado con el nombre '{$nombre}'.";
    }

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'mensaje' => 'Se encontraron errores de validación.',
            'errores' => $errores,
        ];
    }

    $transaccionPropia = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionPropia = true;
        }

        $stmt = $pdo->prepare('INSERT INTO periodos_escolares (nombre, fecha_inicio, fecha_fin, estado) VALUES (:nombre, :fecha_inicio, :fecha_fin, :estado)');
        $stmt->execute([
            ':nombre'       => $nombre,
            ':fecha_inicio' => $fechaInicio,
            ':fecha_fin'    => $fechaFin,
            ':estado'       => $estado,
        ]);
        $idPeriodo = (int) $pdo->lastInsertId();

        if (!empty($nivelesRaw)) {
            sincronizarNivelesPeriodo($pdo, $idPeriodo, $nivelesRaw);
        }

        if ($transaccionPropia && $pdo->inTransaction()) {
            $pdo->commit();
        }

        return [
            'exito'   => true,
            'mensaje' => "Se ha creado correctamente el periodo escolar {$nombre}.",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        if ($transaccionPropia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] Error en procesarCreacionPeriodo: ' . $e->getMessage());

        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        if ($sqlState === '23000' || $driverCode === 1062) {
            return [
                'exito'   => false,
                'mensaje' => "El nombre de periodo escolar '{$nombre}' ya existe.",
                'errores' => ["El nombre '{$nombre}' ya está registrado."],
            ];
        }

        return [
            'exito'   => false,
            'mensaje' => 'Ocurrió un error en el servidor al intentar registrar el periodo escolar.',
            'errores' => ['Error interno en la base de datos.'],
        ];
    }
}

/**
 * Procesa la edición de un periodo escolar existente (Activo o Pausado).
 */
function procesarEdicionPeriodo(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfPeriodos($token)) {
        return [
            'exito'   => false,
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente nuevamente.',
            'nombre'  => '',
            'errores' => ['Token CSRF no válido.'],
        ];
    }

    $idPeriodo = (int) ($_POST['id_periodo'] ?? 0);
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $fechaInicio = trim((string) ($_POST['fecha_inicio'] ?? ''));
    $fechaFin = trim((string) ($_POST['fecha_fin'] ?? ''));
    $nivelesRaw = is_array($_POST['niveles_periodo'] ?? null) ? $_POST['niveles_periodo'] : [];
    $actualizarNiveles = isset($_POST['actualizar_niveles_periodo']);

    $errores = [];

    if ($idPeriodo <= 0) {
        return [
            'exito'   => false,
            'mensaje' => 'Identificador de periodo escolar no válido.',
            'nombre'  => '',
            'errores' => ['Identificador no válido.'],
        ];
    }

    $periodoActual = obtenerPeriodoPorId($pdo, $idPeriodo);
    if (!$periodoActual) {
        return [
            'exito'   => false,
            'mensaje' => 'El periodo escolar seleccionado no existe o fue eliminado.',
            'nombre'  => '',
            'errores' => ['Registro no encontrado.'],
        ];
    }

    if ($periodoActual['estado'] === 'Cerrado') {
        return [
            'exito'   => false,
            'mensaje' => 'Este periodo escolar ya fue terminado y se encuentra archivado. Sus datos son inmutables y no pueden modificarse.',
            'nombre'  => (string) $periodoActual['nombre'],
            'errores' => ['El periodo archivado no puede ser modificado.'],
        ];
    }

    if ($nombre === '') {
        $errores[] = 'El nombre del periodo escolar es obligatorio.';
    } elseif (mb_strlen($nombre, 'UTF-8') > 80) {
        $errores[] = 'El nombre del periodo no puede superar los 80 caracteres.';
    }

    if ($fechaInicio === '') {
        $errores[] = 'La fecha de inicio es obligatoria.';
    } elseif (!validarFormatoFecha($fechaInicio)) {
        $errores[] = 'La fecha de inicio no tiene un formato válido (AAAA-MM-DD).';
    }

    if ($fechaFin === '') {
        $errores[] = 'La fecha de fin es obligatoria.';
    } elseif (!validarFormatoFecha($fechaFin)) {
        $errores[] = 'La fecha de fin no tiene un formato válido (AAAA-MM-DD).';
    }

    if (empty($errores) && $fechaInicio > $fechaFin) {
        $errores[] = 'La fecha de inicio no puede ser posterior a la fecha de fin.';
    }

    // Conservar el estado operativo actual ('Activo' o 'Pausado')
    $estadoConservar = in_array($periodoActual['estado'], ['Activo', 'Pausado'], true)
        ? (string) $periodoActual['estado']
        : 'Activo';

    if (empty($errores) && existeNombrePeriodo($pdo, $nombre, $idPeriodo)) {
        $errores[] = "Ya existe otro periodo escolar con el nombre '{$nombre}'.";
    }

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'mensaje' => implode(' ', $errores),
            'nombre'  => $nombre,
            'errores' => $errores,
        ];
    }

    $transaccionPropia = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionPropia = true;
        }

        $stmt = $pdo->prepare('UPDATE periodos_escolares SET nombre = :nombre, fecha_inicio = :fecha_inicio, fecha_fin = :fecha_fin, estado = :estado WHERE id_periodo = :id');
        $stmt->execute([
            ':nombre'       => $nombre,
            ':fecha_inicio' => $fechaInicio,
            ':fecha_fin'    => $fechaFin,
            ':estado'       => $estadoConservar,
            ':id'           => $idPeriodo,
        ]);

        if ($actualizarNiveles) {
            sincronizarNivelesPeriodo($pdo, $idPeriodo, $nivelesRaw);
        }

        if ($transaccionPropia && $pdo->inTransaction()) {
            $pdo->commit();
        }

        return [
            'exito'   => true,
            'mensaje' => "Se ha actualizado correctamente el periodo escolar {$nombre}.",
            'nombre'  => $nombre,
            'errores' => [],
        ];
    } catch (PDOException $e) {
        if ($transaccionPropia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] Error en procesarEdicionPeriodo: ' . $e->getMessage());

        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        if ($sqlState === '23000' || $driverCode === 1062) {
            return [
                'exito'   => false,
                'mensaje' => "El nombre de periodo escolar '{$nombre}' ya existe.",
                'nombre'  => $nombre,
                'errores' => ["El nombre '{$nombre}' ya está registrado."],
            ];
        }

        return [
            'exito'   => false,
            'mensaje' => 'Ocurrió un error en el servidor al intentar actualizar el periodo escolar.',
            'nombre'  => $nombre,
            'errores' => ['Error interno en la base de datos.'],
        ];
    }
}

/**
 * Procesa la acción de Pausar (Activo -> Pausado) o Reanudar (Pausado -> Activo) un periodo escolar.
 * - Al Pausar: pospone su finalización permitiendo que docentes y alumnos concluyan sus actividades
 *   (pases de lista y escaneo QR sin bloqueo por fecha_fin), mientras bloquea nuevas inscripciones.
 * - Al Reanudar: reactiva el periodo en modo Activo ordinario habilitando nuevamente inscripciones.
 *
 * @param PDO $pdo
 * @return array{exito:bool, accion:string, nombre:string, mensaje:string, titulo:string}
 */
function procesarPausarReanudarPeriodo(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfPeriodos($token)) {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => '',
            'mensaje' => 'Token de seguridad inválido o expirado.',
            'titulo'  => 'Sesión expirada',
        ];
    }

    $idPeriodo = (int) ($_POST['id_periodo'] ?? 0);
    if ($idPeriodo <= 0) {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => '',
            'mensaje' => 'Identificador de periodo escolar no válido.',
            'titulo'  => 'Dato inválido',
        ];
    }

    $transaccionPropia = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionPropia = true;
        }

        $stmtLock = $pdo->prepare('SELECT id_periodo, nombre, estado FROM periodos_escolares WHERE id_periodo = :id FOR UPDATE');
        $stmtLock->execute([':id' => $idPeriodo]);
        $periodo = $stmtLock->fetch(PDO::FETCH_ASSOC);

        if (!$periodo) {
            throw new RuntimeException('El periodo escolar seleccionado no existe.');
        }

        $nombre = (string) $periodo['nombre'];
        $estadoActual = (string) $periodo['estado'];

        if ($estadoActual === 'Cerrado') {
            throw new RuntimeException('El periodo escolar ya fue terminado y archivado de forma definitiva; no puede pausarse ni reanudarse.');
        }

        if ($estadoActual === 'Activo') {
            $nuevoEstado = 'Pausado';
            $accion = 'pausar';
            $titulo = 'Periodo pausado';
            $mensaje = "Se ha pausado el periodo escolar {$nombre}. Su finalización queda pospuesta mientras docentes y alumnos concluyen sus actividades pendientes.";
        } elseif ($estadoActual === 'Pausado') {
            $nuevoEstado = 'Activo';
            $accion = 'reanudar';
            $titulo = 'Periodo reanudado';
            $mensaje = "Se ha activado correctamente el periodo escolar {$nombre}.";
        } else {
            throw new RuntimeException('Estado del periodo no reconocido para esta operación.');
        }

        $stmtUpd = $pdo->prepare('UPDATE periodos_escolares SET estado = :estado WHERE id_periodo = :id');
        $stmtUpd->execute([
            ':estado' => $nuevoEstado,
            ':id'     => $idPeriodo,
        ]);

        if ($transaccionPropia && $pdo->inTransaction()) {
            $pdo->commit();
        }

        return [
            'exito'   => true,
            'accion'  => $accion,
            'nombre'  => $nombre,
            'mensaje' => $mensaje,
            'titulo'  => $titulo,
        ];
    } catch (Throwable $e) {
        if ($transaccionPropia && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] Error en procesarPausarReanudarPeriodo: ' . $e->getMessage());

        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => '',
            'mensaje' => $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Ocurrió un error al actualizar el estado de pausa del periodo escolar. Verifique haber ejecutado la migración de base de datos.',
            'titulo'  => 'Error en servidor',
        ];
    }
}

/**
 * Alias compatible para controladores previos que invocan procesarToggleEstadoPeriodo.
 */
function procesarToggleEstadoPeriodo(PDO $pdo): array
{
    return procesarPausarReanudarPeriodo($pdo);
}

/**
 * Procesa el término definitivo de uno o varios periodos escolares seleccionados ("Terminar Periodo").
 * Reglas de integridad e historial:
 *  1. Verifica que ningún periodo seleccionado tenga sesiones de asistencia con estado 'Iniciada'.
 *  2. Limpia las asignaciones activas de docentes (`asignaciones_docente.estado = 'Inactiva'`) conservando su historial.
 *  3. Termina las asignaciones activas de alumnos (`asignaciones_alumno.fecha_fin = ...`) conservando su historial.
 *  4. Inactiva únicamente los grupos que NO sigan activos en otro periodo 'Activo' o 'Pausado'.
 *  5. Archiva los periodos seleccionados en estado 'Cerrado'.
 *
 * @param PDO $pdo
 * @return array{exito:bool, nombres_terminados:string[], mensaje:string, errores:string[]}
 */
function procesarTerminarPeriodos(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfPeriodos($token)) {
        return [
            'exito'              => false,
            'nombres_terminados' => [],
            'mensaje'            => 'Token de seguridad inválido o expirado.',
            'errores'            => ['Token CSRF no válido.'],
        ];
    }

    $idsRecibidos = $_POST['periodos_terminar'] ?? [];
    if (!is_array($idsRecibidos) || empty($idsRecibidos)) {
        return [
            'exito'              => false,
            'nombres_terminados' => [],
            'mensaje'            => 'Seleccione al menos un periodo escolar para terminar.',
            'errores'            => ['Sin periodos seleccionados.'],
        ];
    }

    $idsPeriodos = array_values(array_unique(array_filter(array_map('intval', $idsRecibidos), static fn(int $id): bool => $id > 0)));
    if (empty($idsPeriodos)) {
        return [
            'exito'              => false,
            'nombres_terminados' => [],
            'mensaje'            => 'Los identificadores de periodo recibidos no son válidos.',
            'errores'            => ['Identificadores inválidos.'],
        ];
    }

    $transaccionIniciadaAqui = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionIniciadaAqui = true;
        }

        $stmtLock = $pdo->prepare('SELECT id_periodo, nombre, estado FROM periodos_escolares WHERE id_periodo = :id FOR UPDATE');
        $stmtSesAbiertas = $pdo->prepare("
            SELECT COUNT(*)
              FROM sesiones_asistencia sa
              INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = sa.id_asignacion_docente
             WHERE ad.id_periodo = :id AND sa.estado = 'Iniciada'
        ");

        $periodosValidados = [];
        foreach ($idsPeriodos as $idP) {
            $stmtLock->execute([':id' => $idP]);
            $fila = $stmtLock->fetch(PDO::FETCH_ASSOC);
            if (!$fila) {
                throw new RuntimeException('Uno de los periodos seleccionados no existe en el sistema.');
            }
            if (!in_array((string) $fila['estado'], ['Activo', 'Pausado'], true)) {
                throw new RuntimeException("El periodo '{$fila['nombre']}' ya se encuentra cerrado y archivado.");
            }

            $stmtSesAbiertas->execute([':id' => $idP]);
            $sesionesIniciadas = (int) $stmtSesAbiertas->fetchColumn();
            if ($sesionesIniciadas > 0) {
                throw new RuntimeException("No se puede terminar el periodo '{$fila['nombre']}' porque tiene {$sesionesIniciadas} sesión(es) de pase de lista en curso sin finalizar. Solicite a los docentes cerrar sus sesiones activas primero.");
            }

            $periodosValidados[] = $fila;
        }

        $stmtCerrarPeriodo = $pdo->prepare("UPDATE periodos_escolares SET estado = 'Cerrado' WHERE id_periodo = :id");

        // Finalizar asignaciones activas de alumnos conservando el 100% de su historial
        $stmtCerrarAlumnos = $pdo->prepare("
            UPDATE asignaciones_alumno aa
            INNER JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
            SET aa.fecha_fin = GREATEST(aa.fecha_inicio, LEAST(p.fecha_fin, CURDATE()))
            WHERE aa.id_periodo = :id
              AND aa.fecha_fin IS NULL
        ");

        // Limpiar carga activa de docentes marcando Inactiva y preservando el 100% de su historial
        $stmtCerrarDocentes = $pdo->prepare("
            UPDATE asignaciones_docente
            SET estado = 'Inactiva'
            WHERE id_periodo = :id
              AND estado = 'Activa'
        ");

        // Inactivar únicamente los grupos que ya no tengan ninguna asignación activa en otro periodo vigente (Activo o Pausado)
        $stmtCerrarGruposSeguros = $pdo->prepare("
            UPDATE grupos g
            SET g.estado = 'Inactivo'
            WHERE g.estado = 'Activo'
              AND g.id_grupo IN (
                  SELECT id_grupo FROM asignaciones_docente WHERE id_periodo = :id_ad
                  UNION
                  SELECT id_grupo FROM asignaciones_alumno WHERE id_periodo = :id_aa
              )
              AND NOT EXISTS (
                  SELECT 1
                    FROM asignaciones_docente ad2
                    INNER JOIN periodos_escolares p2 ON p2.id_periodo = ad2.id_periodo
                   WHERE ad2.id_grupo = g.id_grupo
                     AND ad2.estado = 'Activa'
                     AND p2.estado IN ('Activo', 'Pausado')
              )
              AND NOT EXISTS (
                  SELECT 1
                    FROM asignaciones_alumno aa2
                    INNER JOIN periodos_escolares p3 ON p3.id_periodo = aa2.id_periodo
                   WHERE aa2.id_grupo = g.id_grupo
                     AND aa2.fecha_fin IS NULL
                     AND p3.estado IN ('Activo', 'Pausado')
              )
        ");

        $nombresTerminados = [];
        $totalAlumnosLiberados = 0;
        $totalDocentesLiberados = 0;

        foreach ($periodosValidados as $per) {
            $idP = (int) $per['id_periodo'];

            $stmtCerrarPeriodo->execute([':id' => $idP]);

            $stmtCerrarAlumnos->execute([':id' => $idP]);
            $totalAlumnosLiberados += $stmtCerrarAlumnos->rowCount();

            $stmtCerrarDocentes->execute([':id' => $idP]);
            $totalDocentesLiberados += $stmtCerrarDocentes->rowCount();

            $stmtCerrarGruposSeguros->execute([
                ':id_ad' => $idP,
                ':id_aa' => $idP,
            ]);

            $nombresTerminados[] = (string) $per['nombre'];
        }

        sincronizarEstadoGlobalNivelesPorPeriodosVigentes($pdo);

        if ($transaccionIniciadaAqui && $pdo->inTransaction()) {
            $pdo->commit();
        }

        $listaTexto = implode(', ', $nombresTerminados);
        $msg = count($nombresTerminados) === 1
            ? "el periodo escolar {$listaTexto} (docentes liberados: {$totalDocentesLiberados}, alumnos liberados: {$totalAlumnosLiberados}; historial preservado)"
            : "los periodos escolares: {$listaTexto} (docentes liberados: {$totalDocentesLiberados}, alumnos liberados: {$totalAlumnosLiberados}; historial preservado)";

        return [
            'exito'              => true,
            'nombres_terminados' => $nombresTerminados,
            'resumen_notificacion' => $msg,
            'mensaje'            => "Se concluyó correctamente {$msg}.",
            'errores'            => [],
        ];
    } catch (Throwable $e) {
        if ($transaccionIniciadaAqui && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] Error en procesarTerminarPeriodos: ' . $e->getMessage());

        return [
            'exito'              => false,
            'nombres_terminados' => [],
            'mensaje'            => $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Ocurrió un error en el servidor al intentar terminar los periodos seleccionados.',
            'errores'            => [$e->getMessage()],
        ];
    }
}
