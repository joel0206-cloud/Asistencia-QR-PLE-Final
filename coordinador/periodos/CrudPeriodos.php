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

    $hoyCreacion = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
    $fechaMinima = $hoyCreacion->format('Y-m-d');
    $fechaMaxima = $hoyCreacion->format('Y') . '-12-31';
    if (validarFormatoFecha($fechaInicio) && ($fechaInicio < $fechaMinima || $fechaInicio > $fechaMaxima)) {
        $errores[] = 'La fecha de inicio debe estar entre hoy y el 31 de diciembre del año actual.';
    }
    if (validarFormatoFecha($fechaFin) && ($fechaFin < $fechaMinima || $fechaFin > $fechaMaxima)) {
        $errores[] = 'La fecha de fin debe estar entre hoy y el 31 de diciembre del año actual.';
    }

    if (empty($errores) && $fechaInicio > $fechaFin) {
        $errores[] = 'La fecha de inicio no puede ser posterior a la fecha de fin.';
    }

    if (!in_array($estado, ['Activo', 'Cerrado'], true)) {
        $estado = 'Activo';
    }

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

        if ($e->getCode() === '23000') {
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

    // Regla de Negocio: Reapertura controlada para evitar reaperturas accidentales
    if ($estadoActual === 'Cerrado') {
        $confirmacionReapertura = (string) ($_POST['confirmar_reapertura'] ?? '');
        if ($confirmacionReapertura !== '1') {
            return [
                'exito'   => false,
                'accion'  => 'error',
                'nombre'  => (string) $periodo['nombre'],
                'mensaje' => 'Para reabrir un periodo escolar cerrado debe marcar la casilla de confirmación expresa.',
                'titulo'  => 'Confirmación requerida',
            ];
        }
    }

    // Regla de Negocio: Advertencia / Auditoría de asignaciones vinculadas antes de cerrar
    $asig = contarAsignacionesPeriodo($pdo, $idPeriodo);

    $transaccionIniciadaAqui = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionIniciadaAqui = true;
        }

        // 1. Actualizar estado del periodo escolar
        $stmt = $pdo->prepare('UPDATE periodos_escolares SET estado = :nuevo WHERE id_periodo = :id');
        $stmt->execute([
            ':nuevo' => $nuevoEstado,
            ':id'    => $idPeriodo,
        ]);

        $alumnosFinalizados = 0;
        if ($nuevoEstado === 'Cerrado') {
            // 2. Al cerrar el periodo, finalizar las asignaciones activas de los alumnos fijando fecha_fin.
            // Para asegurar que no se generen fechas de cierre anteriores a la fecha de inscripción (fecha_inicio),
            // se aplica GREATEST(aa.fecha_inicio, LEAST(p.fecha_fin, CURDATE())).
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
            $stmtCerrarDocentes = $pdo->prepare("
                UPDATE asignaciones_docente 
                SET estado = 'Inactiva' 
                WHERE id_periodo = :id 
                  AND estado = 'Activa'
            ");
            $stmtCerrarDocentes->execute([':id' => $idPeriodo]);
        }
        // Nota: Si el periodo se reactiva ($nuevoEstado === 'Activo'), NO se restauran
        // automáticamente las asignaciones finalizadas para respetar su historial de cierre.

        if ($transaccionIniciadaAqui && $pdo->inTransaction()) {
            $pdo->commit();
        }

        $nombre = (string) $periodo['nombre'];
        if ($nuevoEstado === 'Activo') {
            $msg = "Se ha activado correctamente el periodo escolar {$nombre}.";
        } else {
            $msg = "Se ha cerrado correctamente el periodo escolar {$nombre}.";
            if ($alumnosFinalizados > 0) {
                $msg .= " Se finalizaron {$alumnosFinalizados} asignación(es) activa(s) de alumno(s) conservando su historial.";
            } elseif ($asig['total'] > 0) {
                $msg .= " Se conservan {$asig['docentes']} docentes y {$asig['alumnos']} alumnos en el historial.";
            }
        }

        return [
            'exito'   => true,
            'accion'  => $accion,
            'nombre'  => $nombre,
            'mensaje' => $msg,
            'titulo'  => '',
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
            'mensaje' => 'Ocurrió un error en el servidor al intentar cambiar el estado del periodo escolar.',
            'titulo'  => 'Error en servidor',
        ];
    }
}
