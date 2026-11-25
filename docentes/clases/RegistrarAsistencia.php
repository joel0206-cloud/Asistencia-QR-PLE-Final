<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$idRecibido = $_POST['id_sesion'] ?? null;
$idSesion = is_scalar($idRecibido) ? filter_var($idRecibido, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
$modoRetorno = in_array($_POST['modo_retorno'] ?? '', ['manual', 'qr'], true) ? (string) $_POST['modo_retorno'] : 'manual';
$destino = $idSesion ? 'Sesion.php?id=' . $idSesion . '&modo=' . $modoRetorno : 'Index.php';
$token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
if ($token === '' || !hash_equals((string) ($_SESSION['csrf_clases_docente'] ?? ''), $token)) {
    notificarError('La sesión del formulario expiró. Vuelve a intentarlo.');
    redirigirPRG($destino);
}

$docente = (string) $usuarioSesion['numero_docente'];
$ahora = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));

// -------------------------------------------------------------------------
// CASO 1: Registro masivo en lote (Modo Manual completo)
// -------------------------------------------------------------------------
$asistenciasLote = $_POST['asistencias_lote'] ?? null;
$observacionesLote = is_array($_POST['observaciones_lote'] ?? null) ? $_POST['observaciones_lote'] : [];
if (is_array($asistenciasLote) && $asistenciasLote !== []) {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT s.id_sesion, s.estado, s.fecha_hora_inicio,
                                     ad.id_grupo, ad.id_periodo, ad.estado AS estado_asignacion,
                                     g.nombre_grupo, g.estado AS estado_grupo, p.estado AS estado_periodo
                                FROM sesiones_asistencia s
                                JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
                                JOIN grupos g ON g.id_grupo = ad.id_grupo
                                JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                               WHERE s.id_sesion = :sesion AND ad.numero_docente = :docente FOR UPDATE");
        $stmt->execute([':sesion' => $idSesion, ':docente' => $docente]);
        $sesion = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sesion || $sesion['estado'] !== 'Iniciada' || $sesion['estado_asignacion'] !== 'Activa'
            || $sesion['estado_grupo'] !== 'Activo' || $sesion['estado_periodo'] !== 'Activo') {
            throw new DomainException('La clase no está disponible para registrar asistencia.');
        }
        $fechaClase = substr((string) $sesion['fecha_hora_inicio'], 0, 10);
        if ($fechaClase !== $ahora->format('Y-m-d')) {
            throw new DomainException('Solo puedes registrar asistencia el día en que se inició la clase.');
        }

        // Obtener matrículas válidas inscritas
        $inscritosStmt = $pdo->prepare("SELECT a.matricula FROM asignaciones_alumno aa
                                          JOIN alumnos a ON a.matricula = aa.matricula
                                         WHERE aa.id_grupo = :grupo AND aa.id_periodo = :periodo
                                           AND a.estado = 'Activo' AND aa.fecha_inicio <= :fecha_inicio
                                           AND (aa.fecha_fin IS NULL OR aa.fecha_fin >= :fecha_fin)");
        $inscritosStmt->execute([
            ':grupo' => $sesion['id_grupo'],
            ':periodo' => $sesion['id_periodo'],
            ':fecha_inicio' => $fechaClase,
            ':fecha_fin' => $fechaClase
        ]);
        $alumnosValidos = array_fill_keys($inscritosStmt->fetchAll(PDO::FETCH_COLUMN), true);

        // Sentencias preparadas reutilizables con soporte de observaciones
        $stmtCheck = $pdo->prepare('SELECT id_asistencia FROM asistencias WHERE id_sesion = :sesion AND matricula = :matricula FOR UPDATE');
        $stmtUpdate = $pdo->prepare("UPDATE asistencias SET estado_asistencia = :estado, observacion = :obs, metodo_registro = 'Manual', numero_docente_registro = :docente WHERE id_asistencia = :id");
        $stmtInsert = $pdo->prepare("INSERT INTO asistencias (id_sesion, matricula, estado_asistencia, observacion, metodo_registro, numero_docente_registro) VALUES (:sesion, :matricula, :estado, :obs, 'Manual', :docente)");

        $estadosPermitidos = ['Asistencia', 'Retardo', 'Falta', 'Permiso'];
        $actualizados = 0;

        foreach ($asistenciasLote as $mat => $est) {
            $matStr = is_string($mat) ? trim($mat) : '';
            $estStr = is_string($est) ? trim($est) : '';
            if (!isset($alumnosValidos[$matStr]) || !in_array($estStr, $estadosPermitidos, true)) {
                continue;
            }

            $rawObs = is_string($observacionesLote[$matStr] ?? null) ? trim($observacionesLote[$matStr]) : '';
            $obsVal = $rawObs !== '' ? mb_substr($rawObs, 0, 255) : null;

            $stmtCheck->execute([':sesion' => $idSesion, ':matricula' => $matStr]);
            $idExistente = $stmtCheck->fetchColumn();

            if ($idExistente) {
                $stmtUpdate->execute([':estado' => $estStr, ':obs' => $obsVal, ':docente' => $docente, ':id' => $idExistente]);
            } else {
                $stmtInsert->execute([':sesion' => $idSesion, ':matricula' => $matStr, ':estado' => $estStr, ':obs' => $obsVal, ':docente' => $docente]);
            }
            $actualizados++;
        }

        $pdo->commit();
        notificarActualizacionExitosa('la lista de asistencia del grupo', (string) $sesion['nombre_grupo']);
    } catch (DomainException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        notificarError($e->getMessage());
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('[Asistencia lote docente] ' . $e->getMessage());
        notificarError('No se pudo guardar la lista de asistencia. Inténtalo de nuevo.');
    }
    redirigirPRG($destino);
}

// -------------------------------------------------------------------------
// CASO 2: Registro individual (Por código QR o guardado fila por fila)
// -------------------------------------------------------------------------
$matricula = is_string($_POST['matricula'] ?? null) ? trim($_POST['matricula']) : '';
$metodo = is_string($_POST['metodo'] ?? null) ? $_POST['metodo'] : '';
$estado = is_string($_POST['estado_asistencia'] ?? null) ? $_POST['estado_asistencia'] : '';
$rawObsIndiv = is_string($_POST['observacion'] ?? null) ? trim($_POST['observacion']) : '';
$observacionIndiv = $rawObsIndiv !== '' ? mb_substr($rawObsIndiv, 0, 255) : null;

if (!$idSesion || $matricula === '' || strlen($matricula) > 30 || !in_array($metodo, ['Manual', 'QR'], true)
    || !in_array($estado, ['Asistencia', 'Retardo', 'Falta', 'Permiso'], true)
    || ($metodo === 'QR' && $estado !== 'Asistencia')) {
    notificarError('Los datos de asistencia no son válidos.');
    redirigirPRG($destino);
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT s.id_sesion, s.estado, s.fecha_hora_inicio,
                                 ad.id_grupo, ad.id_periodo, ad.estado AS estado_asignacion,
                                 g.nombre_grupo, g.estado AS estado_grupo, p.estado AS estado_periodo
                            FROM sesiones_asistencia s
                            JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
                            JOIN grupos g ON g.id_grupo = ad.id_grupo
                            JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                           WHERE s.id_sesion = :sesion AND ad.numero_docente = :docente FOR UPDATE");
    $stmt->execute([':sesion' => $idSesion, ':docente' => $docente]);
    $sesion = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$sesion || $sesion['estado'] !== 'Iniciada' || $sesion['estado_asignacion'] !== 'Activa'
        || $sesion['estado_grupo'] !== 'Activo' || $sesion['estado_periodo'] !== 'Activo') {
        throw new DomainException('La clase no está disponible para registrar asistencia.');
    }
    $fechaClase = substr((string) $sesion['fecha_hora_inicio'], 0, 10);
    if ($fechaClase !== $ahora->format('Y-m-d')) {
        throw new DomainException('Solo puedes registrar asistencia el día en que se inició la clase.');
    }
    $inscrito = $pdo->prepare("SELECT a.matricula, CONCAT(a.nombre, ' ', a.apellido_paterno) AS nombre_alumno
                                FROM asignaciones_alumno aa
                                JOIN alumnos a ON a.matricula = aa.matricula
                               WHERE aa.matricula = :matricula AND aa.id_grupo = :grupo AND aa.id_periodo = :periodo
                                 AND a.estado = 'Activo' AND aa.fecha_inicio <= :fecha_inicio
                                 AND (aa.fecha_fin IS NULL OR aa.fecha_fin >= :fecha_fin) LIMIT 1");
    $inscrito->execute([':matricula' => $matricula, ':grupo' => $sesion['id_grupo'], ':periodo' => $sesion['id_periodo'], ':fecha_inicio' => $fechaClase, ':fecha_fin' => $fechaClase]);
    $alumnoInfo = $inscrito->fetch(PDO::FETCH_ASSOC);
    if (!$alumnoInfo) {
        throw new DomainException('La matrícula ' . $matricula . ' no corresponde a un alumno activo en este grupo.');
    }
    $nombreAlumno = (string) $alumnoInfo['nombre_alumno'];

    $existente = $pdo->prepare('SELECT id_asistencia FROM asistencias WHERE id_sesion = :sesion AND matricula = :matricula FOR UPDATE');
    $existente->execute([':sesion' => $idSesion, ':matricula' => $matricula]);
    $idAsistencia = $existente->fetchColumn();
    if ($idAsistencia && $metodo === 'QR') {
        throw new DomainException('La asistencia de ' . $nombreAlumno . ' (' . $matricula . ') ya fue registrada con anterioridad.');
    }
    $escaneo = $metodo === 'QR' ? $ahora->format('Y-m-d H:i:s') : null;
    if ($idAsistencia) {
        $guardar = $pdo->prepare('UPDATE asistencias SET estado_asistencia = :estado, observacion = :obs, metodo_registro = :metodo, fecha_hora_escaneo = :escaneo, numero_docente_registro = :docente WHERE id_asistencia = :id');
        $guardar->execute([':estado' => $estado, ':obs' => $observacionIndiv, ':metodo' => $metodo, ':escaneo' => $escaneo, ':docente' => $docente, ':id' => $idAsistencia]);
    } else {
        $guardar = $pdo->prepare('INSERT INTO asistencias (id_sesion, matricula, estado_asistencia, observacion, metodo_registro, fecha_hora_escaneo, numero_docente_registro) VALUES (:sesion, :matricula, :estado, :obs, :metodo, :escaneo, :docente)');
        $guardar->execute([':sesion' => $idSesion, ':matricula' => $matricula, ':estado' => $estado, ':obs' => $observacionIndiv, ':metodo' => $metodo, ':escaneo' => $escaneo, ':docente' => $docente]);
    }
    $pdo->commit();
    if ($metodo === 'QR') {
        notificarCreacionExitosa('asistencia por código QR a', $nombreAlumno . ' (' . $matricula . ')');
    } elseif ($idAsistencia) {
        notificarActualizacionExitosa('la asistencia de', $nombreAlumno . ' (' . $matricula . ')');
    } else {
        notificarCreacionExitosa('la asistencia de', $nombreAlumno . ' (' . $matricula . ')');
    }
} catch (DomainException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    notificarError($e->getMessage());
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[Asistencia docente] ' . $e->getMessage());
    notificarError('No se pudo guardar la asistencia. Inténtalo de nuevo.');
}
redirigirPRG($destino);
