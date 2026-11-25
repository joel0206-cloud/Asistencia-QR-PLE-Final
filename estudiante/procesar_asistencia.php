<?php
/**
 * Procesador de Asistencia con Código QR - Portal Estudiantil
 * Archivo: estudiante/procesar_asistencia.php
 *
 * Registra la asistencia del alumno cuando escanea su código QR
 * institucional desde su hogar, validando autenticidad y coincidencia
 * estricta con la matrícula en sesión.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notificaciones.php';
require_once __DIR__ . '/../config/conexion.php';

iniciarSesionSegura();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

if (!estaAutenticado()) {
    redirigirLogin();
}

$usuarioSesion = obtenerUsuarioSesion();
if ($usuarioSesion === null) {
    redirigirLogin();
}

// 0. Verificar que la sesión pertenezca estrictamente al rol Alumno
$stmtRol = $pdo->prepare("SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'alumno'");
$stmtRol->execute();
$idRolAlumno = (int) $stmtRol->fetchColumn();
if ((int) ($usuarioSesion['id_rol'] ?? 0) !== $idRolAlumno) {
    http_response_code(403);
    notificarError('Acceso denegado: solo los estudiantes pueden registrar su asistencia en este módulo.');
    redirigirLogin();
}

// 1. Validar CSRF
$token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
if ($token === '' || !hash_equals((string) ($_SESSION['csrf_asistencia_alumno'] ?? ''), $token)) {
    notificarError('La sesión del escáner expiró. Por favor, intenta de nuevo.');
    redirigirPRG('asistencia.php');
}

// 2. Validar parámetros recibidos
$idSesion = filter_var($_POST['id_sesion'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$codigoEscaneado = is_string($_POST['codigo_escaneado'] ?? null) ? strtoupper(trim($_POST['codigo_escaneado'])) : '';

if (!$idSesion || $codigoEscaneado === '' || strlen($codigoEscaneado) > 30) {
    notificarError('No se recibió un código QR válido para registrar la asistencia.');
    redirigirPRG('asistencia.php');
}

$matriculaSesion = strtoupper(trim((string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id'])));
$ahora = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
$hoy = $ahora->format('Y-m-d');
$horaEscaneo = $ahora->format('Y-m-d H:i:s');

// 3. Regla Anti-Suplantación Estricta: El QR escaneado debe ser exactamente igual a la matrícula del alumno en sesión
if ($codigoEscaneado !== $matriculaSesion) {
    notificarError('El código QR escaneado no corresponde a tu matrícula institucional (' . $matriculaSesion . ').');
    redirigirPRG('asistencia.php');
}

try {
    $pdo->beginTransaction();

    // 4. Validar que la sesión de clase esté Iniciada hoy y con grupo/asignación/periodo activos
    $stmtSesion = $pdo->prepare("SELECT s.id_sesion, s.estado, s.fecha_hora_inicio,
                                        ad.id_grupo, ad.id_periodo, ad.numero_docente, ad.estado AS estado_asignacion,
                                        g.nombre_grupo, g.estado AS estado_grupo, p.estado AS estado_periodo
                                   FROM sesiones_asistencia s
                                   JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
                                   JOIN grupos g ON g.id_grupo = ad.id_grupo
                                   JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
                                  WHERE s.id_sesion = :sesion
                                    AND s.estado = 'Iniciada'
                                    AND SUBSTRING(s.fecha_hora_inicio, 1, 10) = :hoy
                                    FOR UPDATE");
    $stmtSesion->execute([':sesion' => $idSesion, ':hoy' => $hoy]);
    $sesion = $stmtSesion->fetch(PDO::FETCH_ASSOC);

    if (!$sesion || $sesion['estado_periodo'] !== 'Activo' || $sesion['estado_grupo'] !== 'Activo' || $sesion['estado_asignacion'] !== 'Activa') {
        throw new DomainException('La sesión de pase de lista ya no está activa o el profesor ha finalizado la clase.');
    }

    // 5. Validar que el alumno pertenezca legalmente al grupo activo
    $stmtInscrito = $pdo->prepare("SELECT aa.matricula
                                     FROM asignaciones_alumno aa
                                     JOIN alumnos a ON a.matricula = aa.matricula
                                    WHERE aa.matricula = :matricula
                                      AND aa.id_grupo = :grupo
                                      AND aa.id_periodo = :periodo
                                      AND a.estado = 'Activo'
                                      AND aa.fecha_inicio <= :hoy_inicio
                                      AND (aa.fecha_fin IS NULL OR aa.fecha_fin >= :hoy_fin)
                                    LIMIT 1");
    $stmtInscrito->execute([
        ':matricula'  => $matriculaSesion,
        ':grupo'      => $sesion['id_grupo'],
        ':periodo'    => $sesion['id_periodo'],
        ':hoy_inicio' => $hoy,
        ':hoy_fin'    => $hoy
    ]);
    if (!$stmtInscrito->fetchColumn()) {
        throw new DomainException('No estás inscrito como alumno activo en este grupo escolar.');
    }

    // 6. Comprobar si ya existe registro de asistencia en esta sesión (no sobrescribir registros previos)
    $stmtExistente = $pdo->prepare("SELECT id_asistencia, estado_asistencia
                                      FROM asistencias
                                     WHERE id_sesion = :sesion
                                       AND matricula = :matricula
                                     FOR UPDATE");
    $stmtExistente->execute([':sesion' => $idSesion, ':matricula' => $matriculaSesion]);
    $asistenciaPrevia = $stmtExistente->fetch(PDO::FETCH_ASSOC);

    $nombreGrupo = (string) $sesion['nombre_grupo'];
    $docenteClase = (string) $sesion['numero_docente'];

    if ($asistenciaPrevia) {
        throw new DomainException('Tu registro en esta clase ya fue asentado previamente como «' . $asistenciaPrevia['estado_asistencia'] . '».');
    }

    // Insertar nuevo registro de Asistencia por QR
    $stmtInsert = $pdo->prepare("INSERT INTO asistencias
                                    (id_sesion, matricula, estado_asistencia, metodo_registro, fecha_hora_escaneo, numero_docente_registro)
                                  VALUES
                                    (:sesion, :matricula, 'Asistencia', 'QR', :escaneo, :docente)");
    $stmtInsert->execute([
        ':sesion'    => $idSesion,
        ':matricula' => $matriculaSesion,
        ':escaneo'   => $horaEscaneo,
        ':docente'   => $docenteClase
    ]);

    $pdo->commit();
    notificarCreacionExitosa('tu asistencia a la clase del grupo', $nombreGrupo);
} catch (DomainException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    notificarError($e->getMessage());
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Asistencia Estudiante QR] ' . $e->getMessage());
    notificarError('No se pudo asentar tu asistencia en este momento. Por favor, reintenta.');
}

redirigirPRG('asistencia.php');

