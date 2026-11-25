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

$docente = (string) $usuarioSesion['numero_docente'];
$retornoPost = is_string($_POST['retorno'] ?? null) ? trim($_POST['retorno']) : '';
$retornoValido = in_array($retornoPost, ['Index.php', '../grupos/Index.php', '../grupos/Index.php?tab=asistencia', '../grupos/Index.php?tab=grupos'], true) ? $retornoPost : 'Index.php';

$token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
if ($token === '' || !hash_equals((string) ($_SESSION['csrf_clases_docente'] ?? ''), $token)) {
    notificarError('La sesión del formulario expiró. Vuelve a intentarlo.');
    redirigirPRG($retornoValido);
}

$accion = is_string($_POST['accion'] ?? null) ? $_POST['accion'] : '';
$idRecibido = $_POST[$accion === 'crear' ? 'id_asignacion' : 'id_sesion'] ?? null;
$id = is_scalar($idRecibido) ? filter_var($idRecibido, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
if ($id === false || $id === null || !in_array($accion, ['crear', 'finalizar'], true)) {
    notificarError('Selecciona una clase válida.');
    redirigirPRG($retornoValido);
}

$modoDestino = in_array($_POST['modo'] ?? '', ['manual', 'qr'], true) ? '&modo=' . $_POST['modo'] : '';
$idNuevaSesion = 0;
$nombre = '';

try {
    $pdo->beginTransaction();
    if ($accion === 'crear') {
        $stmt = $pdo->prepare("SELECT ad.id_asignacion_docente, g.nombre_grupo, p.fecha_inicio, p.fecha_fin
                                 FROM asignaciones_docente ad
                                 JOIN grupos g ON g.id_grupo = ad.id_grupo
                                 JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                                WHERE ad.id_asignacion_docente = :id AND ad.numero_docente = :docente
                                  AND ad.estado = 'Activa' AND g.estado = 'Activo' AND p.estado = 'Activo'
                                FOR UPDATE");
        $stmt->execute([':id' => $id, ':docente' => $docente]);
        $asignacion = $stmt->fetch(PDO::FETCH_ASSOC);
        $hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');
        if (!$asignacion || $hoy < $asignacion['fecha_inicio'] || $hoy > $asignacion['fecha_fin']) {
            throw new DomainException('El grupo ya no está disponible para crear una clase en este periodo.');
        }
        $abierta = $pdo->prepare("SELECT id_sesion FROM sesiones_asistencia WHERE id_asignacion_docente = :id AND estado = 'Iniciada' LIMIT 1");
        $abierta->execute([':id' => $id]);
        $idSesionExistente = $abierta->fetchColumn();
        if ($idSesionExistente) {
            $pdo->rollBack();
            redirigirPRG('Sesion.php?id=' . (int) $idSesionExistente . $modoDestino);
        }
        $inicio = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');
        $crear = $pdo->prepare("INSERT INTO sesiones_asistencia (id_asignacion_docente, fecha_hora_inicio, estado) VALUES (:id, :inicio, 'Iniciada')");
        $crear->execute([':id' => $id, ':inicio' => $inicio]);
        $idNuevaSesion = (int) $pdo->lastInsertId();
        $nombre = (string) $asignacion['nombre_grupo'];
    } else {
        $stmt = $pdo->prepare("SELECT s.id_sesion, s.id_asignacion_docente, s.estado, s.fecha_hora_inicio, g.nombre_grupo, p.estado AS estado_periodo
                                 FROM sesiones_asistencia s
                                 JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
                                 JOIN grupos g ON g.id_grupo = ad.id_grupo
                                 JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                                WHERE s.id_sesion = :id AND ad.numero_docente = :docente FOR UPDATE");
        $stmt->execute([':id' => $id, ':docente' => $docente]);
        $clase = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$clase || $clase['estado'] !== 'Iniciada') {
            throw new DomainException('La clase ya fue finalizada o no está disponible.');
        }
        if (($clase['estado_periodo'] ?? '') !== 'Activo') {
            throw new DomainException('El periodo escolar ha concluido y sus registros están bloqueados contra modificaciones.');
        }
        $fin = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');
        if ($fin < $clase['fecha_hora_inicio']) {
            throw new DomainException('La fecha de cierre no puede ser anterior al inicio.');
        }
        $fechaClase = substr((string) $clase['fecha_hora_inicio'], 0, 10);
        $inscritos = $pdo->prepare("SELECT DISTINCT a.matricula FROM asignaciones_alumno aa
                                      JOIN alumnos a ON a.matricula = aa.matricula
                                      JOIN asignaciones_docente ad ON ad.id_grupo = aa.id_grupo AND ad.id_periodo = aa.id_periodo
                                     WHERE ad.id_asignacion_docente = :asignacion AND a.estado = 'Activo'
                                       AND aa.fecha_inicio <= :fecha_inicio
                                       AND (aa.fecha_fin IS NULL OR aa.fecha_fin >= :fecha_fin)");
        $inscritos->execute([':asignacion' => $clase['id_asignacion_docente'], ':fecha_inicio' => $fechaClase, ':fecha_fin' => $fechaClase]);
        $matriculas = $inscritos->fetchAll(PDO::FETCH_COLUMN);
        $registrados = $pdo->prepare('SELECT matricula FROM asistencias WHERE id_sesion = :sesion');
        $registrados->execute([':sesion' => $id]);
        $yaRegistrados = array_fill_keys($registrados->fetchAll(PDO::FETCH_COLUMN), true);
        $guardarFalta = $pdo->prepare("INSERT INTO asistencias (id_sesion, matricula, estado_asistencia, metodo_registro, numero_docente_registro)
                                     VALUES (:sesion, :matricula, 'Falta', 'Sistema', :docente)");
        foreach ($matriculas as $matricula) {
            if (!isset($yaRegistrados[$matricula])) {
                $guardarFalta->execute([':sesion' => $id, ':matricula' => $matricula, ':docente' => $docente]);
            }
        }
        $actualizar = $pdo->prepare("UPDATE sesiones_asistencia SET estado = 'Finalizada', fecha_hora_fin = :fin WHERE id_sesion = :id AND estado = 'Iniciada'");
        $actualizar->execute([':fin' => $fin, ':id' => $id]);
        if ($actualizar->rowCount() !== 1) {
            throw new DomainException('La clase ya fue finalizada.');
        }
        $nombre = (string) $clase['nombre_grupo'];
    }
    $pdo->commit();
    if ($accion === 'crear') {
        notificarCreacionExitosa('el pase de lista del grupo', $nombre);
        redirigirPRG('Sesion.php?id=' . $idNuevaSesion . $modoDestino);
    } else {
        notificarFinalizacionExitosa('Grupo', $nombre);
    }
} catch (DomainException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    notificarError($e->getMessage());
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Clases docente] ' . $e->getMessage());
    notificarError('No se pudo guardar la clase. Inténtalo de nuevo.');
}
redirigirPRG($retornoValido);
