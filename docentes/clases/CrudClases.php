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
$retornoValido = in_array($retornoPost, ['Index.php', '../panel_docente.php', '../grupos/Index.php', '../grupos/Index.php?tab=asistencia', '../grupos/Index.php?tab=grupos'], true) ? $retornoPost : 'Index.php';

$token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
if ($token === '' || !hash_equals((string) ($_SESSION['csrf_clases_docente'] ?? ''), $token)) {
    notificarError('La sesión del formulario expiró. Vuelve a intentarlo.');
    redirigirPRG($retornoValido);
}

$accion = is_string($_POST['accion'] ?? null) ? $_POST['accion'] : '';
$idRecibido = $_POST[$accion === 'crear' ? 'id_asignacion' : 'id_sesion'] ?? null;
$id = is_scalar($idRecibido) ? filter_var($idRecibido, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
if ($id === false || $id === null || !in_array($accion, ['crear', 'finalizar', 'cancelar'], true)) {
    notificarError('Selecciona una clase válida.');
    redirigirPRG($retornoValido);
}

$modoDestino = in_array($_POST['modo'] ?? '', ['manual', 'qr'], true) ? '&modo=' . $_POST['modo'] : '';
$idNuevaSesion = 0;
$nombre = '';

try {
    $pdo->beginTransaction();
    if ($accion === 'crear') {
        $stmt = $pdo->prepare("SELECT ad.id_asignacion_docente, g.nombre_grupo, p.fecha_inicio, p.fecha_fin, p.estado AS estado_periodo
                                 FROM asignaciones_docente ad
                                 JOIN grupos g ON g.id_grupo = ad.id_grupo
                                 JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                                WHERE ad.id_asignacion_docente = :id AND ad.numero_docente = :docente
                                  AND ad.estado = 'Activa' AND g.estado = 'Activo' AND p.estado IN ('Activo', 'Pausado')
                                FOR UPDATE");
        $stmt->execute([':id' => $id, ':docente' => $docente]);
        $asignacion = $stmt->fetch(PDO::FETCH_ASSOC);
        $hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');
        $periodoPausado = ($asignacion['estado_periodo'] ?? '') === 'Pausado';
        if (!$asignacion || $hoy < $asignacion['fecha_inicio'] || (!$periodoPausado && $hoy > $asignacion['fecha_fin'])) {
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
    } elseif ($accion === 'cancelar') {
        $stmt = $pdo->prepare("SELECT s.id_sesion, s.estado, g.nombre_grupo, p.estado AS estado_periodo
                                 FROM sesiones_asistencia s
                                 JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
                                 JOIN grupos g ON g.id_grupo = ad.id_grupo
                                 JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                                WHERE s.id_sesion = :id AND ad.numero_docente = :docente FOR UPDATE");
        $stmt->execute([':id' => $id, ':docente' => $docente]);
        $clase = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$clase || $clase['estado'] !== 'Iniciada') {
            throw new DomainException('La sesión ya fue finalizada o no se encuentra abierta.');
        }
        if (($clase['estado_periodo'] ?? '') !== 'Activo') {
            throw new DomainException('El periodo escolar ha concluido y sus registros están bloqueados contra modificaciones.');
        }

        $borrarAsistencias = $pdo->prepare('DELETE FROM asistencias WHERE id_sesion = :id');
        $borrarAsistencias->execute([':id' => $id]);

        $borrarSesion = $pdo->prepare("DELETE FROM sesiones_asistencia WHERE id_sesion = :id AND estado = 'Iniciada'");
        $borrarSesion->execute([':id' => $id]);
        if ($borrarSesion->rowCount() !== 1) {
            throw new DomainException('No se pudo cancelar la sesión de pase de lista.');
        }

        $nombre = (string) $clase['nombre_grupo'];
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
        if (($clase['estado_periodo'] ?? '') === 'Cerrado') {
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
                                       AND aa.fecha_fin IS NULL");
        $inscritos->execute([':asignacion' => $clase['id_asignacion_docente'], ':fecha_inicio' => $fechaClase]);
        $matriculas = $inscritos->fetchAll(PDO::FETCH_COLUMN);
        $alumnosValidos = array_fill_keys($matriculas, true);

        // Obtener asistencias ya existentes (por ejemplo, escaneadas vía QR)
        $stmtExistentes = $pdo->prepare('SELECT id_asistencia, matricula, estado_asistencia, observacion, metodo_registro FROM asistencias WHERE id_sesion = :sesion FOR UPDATE');
        $stmtExistentes->execute([':sesion' => $id]);
        $existentesPorMatricula = [];
        foreach ($stmtExistentes->fetchAll(PDO::FETCH_ASSOC) as $filaExist) {
            $existentesPorMatricula[(string) $filaExist['matricula']] = $filaExist;
        }

        // 1. Guardar las selecciones y observaciones manuales enviadas desde la pantalla del pase de lista
        $asistenciasLote = is_array($_POST['asistencias_lote'] ?? null) ? $_POST['asistencias_lote'] : [];
        $observacionesLote = is_array($_POST['observaciones_lote'] ?? null) ? $_POST['observaciones_lote'] : [];
        $estadosPermitidos = ['Asistencia', 'Retardo', 'Falta', 'Permiso'];

        if ($asistenciasLote !== [] || $observacionesLote !== []) {
            $stmtUpdateManual = $pdo->prepare('UPDATE asistencias SET estado_asistencia = :estado, observacion = :obs, metodo_registro = :metodo, numero_docente_registro = :docente WHERE id_asistencia = :id_asist');
            $stmtInsertManual = $pdo->prepare("INSERT INTO asistencias (id_sesion, matricula, estado_asistencia, observacion, metodo_registro, numero_docente_registro) VALUES (:sesion, :matricula, :estado, :obs, 'Manual', :docente)");

            foreach ($asistenciasLote as $mat => $est) {
                $matStr = trim((string) $mat);
                $estStr = is_string($est) ? trim($est) : '';
                if ($estStr === 'Presente') {
                    $estStr = 'Asistencia';
                }
                if (!isset($alumnosValidos[$matStr]) || !in_array($estStr, $estadosPermitidos, true)) {
                    continue;
                }

                $rawObs = is_string($observacionesLote[$matStr] ?? null) ? trim($observacionesLote[$matStr]) : '';
                $obsVal = $rawObs !== '' ? mb_substr($rawObs, 0, 255) : null;

                if (isset($existentesPorMatricula[$matStr])) {
                    $filaPrev = $existentesPorMatricula[$matStr];
                    // Preservar método 'QR' si el estado coincide con el ya escaneado
                    $metodoFinal = ($filaPrev['estado_asistencia'] === $estStr && !empty($filaPrev['metodo_registro']))
                        ? (string) $filaPrev['metodo_registro']
                        : 'Manual';
                    $obsFinal = $obsVal ?? ($filaPrev['observacion'] !== '' ? $filaPrev['observacion'] : null);
                    $stmtUpdateManual->execute([
                        ':estado'   => $estStr,
                        ':obs'      => $obsFinal,
                        ':metodo'   => $metodoFinal,
                        ':docente'  => $docente,
                        ':id_asist' => $filaPrev['id_asistencia'],
                    ]);
                } else {
                    $stmtInsertManual->execute([
                        ':sesion'    => $id,
                        ':matricula' => $matStr,
                        ':estado'    => $estStr,
                        ':obs'       => $obsVal,
                        ':docente'   => $docente,
                    ]);
                    $existentesPorMatricula[$matStr] = ['estado_asistencia' => $estStr];
                }
            }

            // Si el docente escribió observación en un alumno sin marcar radio (se asentará como Falta con su observación o actualizará el registro QR)
            $stmtUpdateSoloObs = $pdo->prepare('UPDATE asistencias SET observacion = :obs WHERE id_asistencia = :id_asist');
            foreach ($observacionesLote as $matObs => $textoObs) {
                $matStr = trim((string) $matObs);
                if (!isset($alumnosValidos[$matStr]) || isset($asistenciasLote[$matStr])) {
                    continue;
                }
                $rawObs = is_string($textoObs) ? trim($textoObs) : '';
                if ($rawObs === '') {
                    continue;
                }
                $obsVal = mb_substr($rawObs, 0, 255);
                if (isset($existentesPorMatricula[$matStr]['id_asistencia'])) {
                    $stmtUpdateSoloObs->execute([
                        ':obs'      => $obsVal,
                        ':id_asist' => $existentesPorMatricula[$matStr]['id_asistencia'],
                    ]);
                }
            }
        }

        // 2. Asentar como 'Falta' a los alumnos pendientes que quedaron sin marcar ni escanear
        $guardarFalta = $pdo->prepare("INSERT INTO asistencias (id_sesion, matricula, estado_asistencia, observacion, metodo_registro, numero_docente_registro)
                                     VALUES (:sesion, :matricula, 'Falta', :obs, 'Sistema', :docente)");
        foreach ($matriculas as $matricula) {
            if (!isset($existentesPorMatricula[$matricula])) {
                $rawObsPend = is_string($observacionesLote[$matricula] ?? null) ? trim($observacionesLote[$matricula]) : '';
                $obsPend = $rawObsPend !== '' ? mb_substr($rawObsPend, 0, 255) : null;
                $guardarFalta->execute([
                    ':sesion'    => $id,
                    ':matricula' => $matricula,
                    ':obs'       => $obsPend,
                    ':docente'   => $docente,
                ]);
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
    } elseif ($accion === 'cancelar') {
        $nombreLimpio = trim($nombre);
        $etiquetaGrupoCancelado = stripos($nombreLimpio, 'grupo ') === 0
            ? $nombreLimpio
            : 'el grupo ' . $nombreLimpio;
        notificarEliminacionExitosa('el pase de lista cancelado de', $etiquetaGrupoCancelado);
        redirigirPRG('../panel_docente.php');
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
