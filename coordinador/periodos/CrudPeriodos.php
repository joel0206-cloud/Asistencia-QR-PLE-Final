<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: CrudPeriodos.php
 * Responsabilidad: Capa lógica de validación, seguridad CSRF y operaciones de escritura (Crear, Editar, Toggle Estado).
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
 * Procesa la creación de un nuevo periodo escolar.
 *
 * @param PDO $pdo Instancia PDO.
 * @return array ['exito' => bool, 'mensaje' => string, 'errores' => array]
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
    $estado = trim((string) ($_POST['estado'] ?? 'Activo'));

    $errores = [];

    // Validaciones del servidor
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

    if (!in_array($estado, ['Activo', 'Cerrado'], true)) {
        $estado = 'Activo';
    }
    // Todo periodo nuevo nace estrictamente como Activo
    $estado = 'Activo';

    if (empty($errores)) {
        if (existeNombrePeriodo($pdo, $nombre)) {
            $errores[] = "Ya existe un periodo escolar registrado con el nombre '{$nombre}'.";
        }
    }

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'mensaje' => 'Se encontraron errores de validación.',
            'errores' => $errores,
        ];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO periodos_escolares (nombre, fecha_inicio, fecha_fin, estado) VALUES (:nombre, :fecha_inicio, :fecha_fin, :estado)');
        $stmt->execute([
            ':nombre'       => $nombre,
            ':fecha_inicio' => $fechaInicio,
            ':fecha_fin'    => $fechaFin,
            ':estado'       => $estado,
        ]);

        return [
            'exito'   => true,
            'mensaje' => "Se ha creado correctamente el periodo escolar {$nombre}.",
            'errores' => [],
        ];
    } catch (PDOException $e) {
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
 * Procesa la edición de un periodo escolar existente.
 *
 * @param PDO $pdo Instancia PDO.
 * @return array ['exito' => bool, 'mensaje' => string, 'nombre' => string, 'errores' => array]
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
    $estado = trim((string) ($_POST['estado'] ?? 'Activo'));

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

    $esCerrado = ($periodoActual['estado'] === 'Cerrado');

    if ($nombre === '') {
        $errores[] = 'El nombre del periodo escolar es obligatorio.';
    } elseif (mb_strlen($nombre, 'UTF-8') > 80) {
        $errores[] = 'El nombre del periodo no puede superar los 80 caracteres.';
    }

    // Regla de Negocio: En periodos cerrados las fechas son inmutables para proteger el historial académico
    if ($esCerrado) {
        if ($fechaInicio !== (string) $periodoActual['fecha_inicio'] || $fechaFin !== (string) $periodoActual['fecha_fin']) {
            return [
                'exito'   => false,
                'mensaje' => 'No está permitido modificar las fechas de un periodo escolar cerrado para proteger el historial académico.',
                'nombre'  => $nombre,
                'errores' => ['Las fechas de un periodo escolar cerrado son inmutables.'],
            ];
        }
        $fechaInicio = (string) $periodoActual['fecha_inicio'];
        $fechaFin = (string) $periodoActual['fecha_fin'];
        $estado = 'Cerrado';
    } else {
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

        if (!in_array($estado, ['Activo', 'Cerrado'], true)) {
            $estado = $periodoActual['estado'];
        }
    }

    if ($periodoActual['estado'] === 'Cerrado') {
        return [
            'exito'   => false,
            'mensaje' => 'Este periodo escolar ya fue terminado y se encuentra archivado. Sus datos son inmutables y no pueden modificarse.',
            'nombre'  => (string) $periodoActual['nombre'],
            'errores' => ['El periodo archivado no puede ser modificado.'],
        ];
    }

    if (empty($errores)) {
        if (existeNombrePeriodo($pdo, $nombre, $idPeriodo)) {
            $errores[] = "Ya existe otro periodo escolar con el nombre '{$nombre}'.";
        }
    }

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'mensaje' => 'Se encontraron errores de validación.',
            'nombre'  => $nombre,
            'errores' => $errores,
        ];
    }

    try {
        $stmt = $pdo->prepare('UPDATE periodos_escolares SET nombre = :nombre, fecha_inicio = :fecha_inicio, fecha_fin = :fecha_fin, estado = :estado WHERE id_periodo = :id');
        $stmt->execute([
            ':nombre'       => $nombre,
            ':fecha_inicio' => $fechaInicio,
            ':fecha_fin'    => $fechaFin,
            ':estado'       => $estado,
            ':id'           => $idPeriodo,
        ]);

        return [
            'exito'   => true,
            'mensaje' => "Se ha actualizado correctamente el periodo escolar {$nombre}.",
            'nombre'  => $nombre,
            'errores' => [],
        ];
    } catch (PDOException $e) {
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
 * Procesa el cambio de estado (Toggle: Activo <-> Cerrado) de un periodo escolar.
 *
 * @param PDO $pdo Instancia PDO.
 * @return array ['exito' => bool, 'accion' => string, 'nombre' => string, 'mensaje' => string, 'titulo' => string]
 */
function procesarToggleEstadoPeriodo(PDO $pdo): array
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

    $periodo = obtenerPeriodoPorId($pdo, $idPeriodo);
    if (!$periodo) {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => '',
            'mensaje' => 'El periodo escolar seleccionado no existe.',
            'titulo'  => 'No encontrado',
        ];
    }

    $estadoActual = (string) $periodo['estado'];
    $nuevoEstado = ($estadoActual === 'Activo') ? 'Cerrado' : 'Activo';
    $accion = ($nuevoEstado === 'Activo') ? 'activar' : 'desactivar';

    if ($estadoActual === 'Cerrado') {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => (string) $periodo['nombre'],
            'mensaje' => 'El periodo escolar ya se encuentra cerrado de forma definitiva y no puede ser modificado ni reabierto.',
            'titulo'  => 'Operación no permitida',
        ];
    }

    if ($nuevoEstado !== 'Cerrado') {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => (string) $periodo['nombre'],
            'mensaje' => 'Estado destino no válido.',
            'titulo'  => 'Operación no permitida',
        ];
    }

    // Regla de Negocio: Verificar que no existan sesiones de asistencia abiertas/iniciadas
    $asig = contarAsignacionesPeriodo($pdo, $idPeriodo);
    if (!empty($asig['sesiones_iniciadas']) && $asig['sesiones_iniciadas'] > 0) {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => (string) $periodo['nombre'],
            'mensaje' => "No se puede terminar el periodo porque existen {$asig['sesiones_iniciadas']} sesión(es) de asistencia iniciada(s) sin finalizar. Solicite a los docentes finalizar sus sesiones antes de terminar el ciclo.",
            'titulo'  => 'Sesiones de asistencia activas',
        ];
    }

    $transaccionIniciadaAqui = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionIniciadaAqui = true;
        }

        // Bloqueo de fila FOR UPDATE
        $stmtLock = $pdo->prepare('SELECT id_periodo, estado FROM periodos_escolares WHERE id_periodo = :id FOR UPDATE');
        $stmtLock->execute([':id' => $idPeriodo]);
        $periodoBloqueado = $stmtLock->fetch(PDO::FETCH_ASSOC);

        if (!$periodoBloqueado || $periodoBloqueado['estado'] !== 'Activo') {
            throw new RuntimeException('El periodo escolar ya fue cerrado o no está disponible para terminar.');
        }

        // 1. Actualizar estado del periodo escolar a Cerrado
        $stmt = $pdo->prepare('UPDATE periodos_escolares SET estado = "Cerrado" WHERE id_periodo = :id');
        $stmt->execute([':id' => $idPeriodo]);

        // 2. Finalizar asignaciones activas de alumnos fijando fecha_fin y liberándolos
        // Nota: `asignacion_activa` es una columna generada automáticamente por MySQL basada en `fecha_fin IS NULL`.
        $stmtCerrarAlumnos = $pdo->prepare('
            UPDATE asignaciones_alumno aa
            INNER JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
            SET aa.fecha_fin = GREATEST(aa.fecha_inicio, LEAST(p.fecha_fin, CURDATE()))
            WHERE aa.id_periodo = :id
              AND aa.fecha_fin IS NULL
        ');
        $stmtCerrarAlumnos->execute([':id' => $idPeriodo]);
        $alumnosFinalizados = $stmtCerrarAlumnos->rowCount();

        // 3. Desactivar asignaciones docentes vinculadas que estén activas
        // Nota: `asignacion_activa` es una columna generada automáticamente por MySQL basada en `estado = "Activa"`.
        $stmtCerrarDocentes = $pdo->prepare("
            UPDATE asignaciones_docente 
            SET estado = 'Inactiva'
            WHERE id_periodo = :id 
              AND estado = 'Activa'
        ");
        $stmtCerrarDocentes->execute([':id' => $idPeriodo]);
        $docentesDesactivados = $stmtCerrarDocentes->rowCount();

        // 4. Inactivar los grupos de este ciclo para permitir crear nuevos grupos limpios
        $stmtCerrarGrupos = $pdo->prepare("
            UPDATE grupos 
            SET estado = 'Inactivo' 
            WHERE id_grupo IN (
                SELECT id_grupo FROM asignaciones_docente WHERE id_periodo = :id_periodo_ad
                UNION
                SELECT id_grupo FROM asignaciones_alumno WHERE id_periodo = :id_periodo_aa
            ) AND estado = 'Activo'
        ");
        $stmtCerrarGrupos->execute([
            ':id_periodo_ad' => $idPeriodo,
            ':id_periodo_aa' => $idPeriodo,
        ]);
        $gruposInactivados = $stmtCerrarGrupos->rowCount();

        // 5. Restablecer el catálogo de niveles a estado Activo para el próximo ciclo
        $pdo->exec("UPDATE niveles SET estado = 'Activo'");

        // 6. Purgar grupos huérfanos sin asignaciones para dejar el catálogo limpio
        $pdo->exec("DELETE FROM grupos WHERE id_grupo NOT IN (SELECT id_grupo FROM asignaciones_docente UNION SELECT id_grupo FROM asignaciones_alumno)");

        if ($transaccionIniciadaAqui && $pdo->inTransaction()) {
            $pdo->commit();
        }

        $nombre = (string) $periodo['nombre'];
        $msg = "Se ha terminado y archivado correctamente el periodo escolar {$nombre}.";
        if ($alumnosFinalizados > 0 || $docentesDesactivados > 0 || $gruposInactivados > 0) {
            $msg .= " Se liberaron {$alumnosFinalizados} alumno(s) para nuevas inscripciones, se archivaron {$docentesDesactivados} asignación(es) docente(s) y se concluyeron {$gruposInactivados} grupo(s).";
        }

        return [
            'exito'   => true,
            'accion'  => 'desactivar',
            'nombre'  => $nombre,
            'mensaje' => $msg,
            'titulo'  => 'Periodo terminado',
        ];
    } catch (Throwable $e) {
        if ($transaccionIniciadaAqui && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] Error en procesarToggleEstadoPeriodo: ' . $e->getMessage());

        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => (string) $periodo['nombre'],
            'mensaje' => $e instanceof RuntimeException ? $e->getMessage() : 'Ocurrió un error en el servidor al intentar terminar el periodo escolar.',
            'titulo'  => 'Error en servidor',
        ];
    }
}
