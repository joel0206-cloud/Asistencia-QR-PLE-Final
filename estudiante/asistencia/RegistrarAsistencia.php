<?php
declare(strict_types=1);

/**
 * Controlador de registro de asistencia con código QR - Portal Estudiantil
 * Archivo: estudiante/asistencia/RegistrarAsistencia.php
 *
 * Registra la asistencia del alumno de forma atómica e idempotente,
 * validando sesión, rol, token CSRF y coincidencia estricta con la matrícula.
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/ContextoAlumno.php';
require_once __DIR__ . '/ConsultasAsistencia.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

$contexto = contextoAlumno($pdo);

if ($contexto['estado'] === 'no_autenticado') {
    redirigirLogin();
}

if ($contexto['estado'] !== 'ok') {
    http_response_code(403);
    exit('Acceso no autorizado.');
}

$matriculaSesion = $contexto['matricula'];

// 1. Validar CSRF
$token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
if (!validarCsrfAsistencia($token)) {
    notificarError('La sesión del escáner expiró. Por favor, intenta de nuevo.');
    redirigirPRG('index.php');
}

// 2. Validar parámetros y normalizar contenido del código QR institucional
$idSesion = filter_var(
    $_POST['id_sesion'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$valorRecibido = is_string($_POST['codigo_escaneado'] ?? null)
    ? trim($_POST['codigo_escaneado'])
    : '';

if (strlen($valorRecibido) > 512) {
    $valorRecibido = '';
}

$codigoEscaneado = '';
if ($valorRecibido !== '') {
    if (preg_match('/^https?:\/\//i', $valorRecibido) === 1) {
        $partesUrl = parse_url($valorRecibido);
        $queryParams = [];
        if (!empty($partesUrl['query'])) {
            parse_str($partesUrl['query'], $queryParams);
        }
        $candidatoUrl = $queryParams['matricula'] ?? $queryParams['id'] ?? $queryParams['m'] ?? '';
        if (is_string($candidatoUrl) && trim($candidatoUrl) !== '') {
            $codigoEscaneado = strtoupper(trim($candidatoUrl));
        } elseif (!empty($partesUrl['path'])) {
            $segmentos = array_values(array_filter(explode('/', $partesUrl['path']), 'strlen'));
            $ultimoSegmento = !empty($segmentos) ? rawurldecode((string) end($segmentos)) : '';
            if (preg_match('/^[A-Za-z0-9\-_]{4,30}$/', trim($ultimoSegmento)) === 1) {
                $codigoEscaneado = strtoupper(trim($ultimoSegmento));
            }
        }
    } elseif (preg_match('/^(?:MATR[IÍ]CULA|ALUMNO|ID|CONTROL|NO\.?\s*CONTROL)\s*[:=\-]\s*([A-Za-z0-9\-_]+)$/iu', $valorRecibido, $coincidencias) === 1) {
        $codigoEscaneado = strtoupper(trim($coincidencias[1]));
    } else {
        $codigoEscaneado = strtoupper($valorRecibido);
    }
}

if (!$idSesion || $codigoEscaneado === '' || strlen($codigoEscaneado) > 30) {
    notificarError('No se recibió un código QR válido para registrar la asistencia.');
    redirigirPRG('index.php');
}

// 3. Anti-suplantación estricta: el QR debe corresponder a la matrícula en sesión
if ($codigoEscaneado !== strtoupper(trim($matriculaSesion))) {
    notificarError('El código QR escaneado no corresponde a tu matrícula institucional.');
    redirigirPRG('index.php');
}

$zona        = new DateTimeZone('America/Mexico_City');
$ahora       = new DateTimeImmutable('now', $zona);
$hoy         = $ahora->format('Y-m-d');
$horaEscaneo = $ahora->format('Y-m-d H:i:s');
$inicioDia   = $ahora->format('Y-m-d 00:00:00');
$finDia      = $ahora->modify('+1 day')->format('Y-m-d 00:00:00');

$nombreGrupo = obtenerNombreGrupoSesion($pdo, (int) $idSesion);

// 4. Inserción atómica sin bloqueos exclusivos de lectura
$sqlInsert = "INSERT INTO asistencias
    (id_sesion, matricula, estado_asistencia, metodo_registro,
     fecha_hora_escaneo, numero_docente_registro)
    SELECT s.id_sesion, aa.matricula, 'Asistencia', 'QR', :escaneo, ad.numero_docente
      FROM sesiones_asistencia s
      JOIN asignaciones_docente ad
        ON ad.id_asignacion_docente = s.id_asignacion_docente
      JOIN grupos g ON g.id_grupo = ad.id_grupo
      JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
      JOIN asignaciones_alumno aa
        ON aa.id_grupo = ad.id_grupo
       AND aa.id_periodo = ad.id_periodo
      JOIN alumnos a ON a.matricula = aa.matricula
     WHERE s.id_sesion = :sesion
       AND s.estado = 'Iniciada'
       AND s.fecha_hora_inicio >= :inicio_dia
       AND s.fecha_hora_inicio <  :fin_dia
       AND ad.estado = 'Activa'
       AND g.estado = 'Activo'
       AND p.estado = 'Activo'
       AND p.fecha_inicio <= :hoy_periodo_ini
       AND p.fecha_fin    >= :hoy_periodo_fin
       AND aa.matricula = :matricula
       AND a.estado = 'Activo'
       AND aa.fecha_inicio <= :hoy_inicio
       AND (aa.fecha_fin IS NULL OR aa.fecha_fin >= :hoy_fin)
     LIMIT 1";

try {
    $stmt = $pdo->prepare($sqlInsert);
    $stmt->execute([
        ':sesion'          => (int) $idSesion,
        ':escaneo'         => $horaEscaneo,
        ':inicio_dia'      => $inicioDia,
        ':fin_dia'         => $finDia,
        ':hoy_periodo_ini' => $hoy,
        ':hoy_periodo_fin' => $hoy,
        ':matricula'       => $matriculaSesion,
        ':hoy_inicio'      => $hoy,
        ':hoy_fin'         => $hoy,
    ]);

    if ($stmt->rowCount() === 1) {
        notificarCreacionExitosa('tu asistencia a la clase del grupo', $nombreGrupo);
    } else {
        $estadoPrevio = obtenerEstadoAsistenciaPrevia($pdo, (int) $idSesion, $matriculaSesion);

        if ($estadoPrevio !== null) {
            notificarActualizacionExitosa('tu asistencia a la clase del grupo', $nombreGrupo);
        } elseif (!esSesionVigenteHoy($pdo, (int) $idSesion, $inicioDia, $finDia)) {
            notificarError('La sesión de pase de lista ya no está activa o el profesor ha finalizado la clase.');
        } elseif (!alumnoInscritoActivo($pdo, $matriculaSesion, $hoy)) {
            notificarError('No estás inscrito como alumno activo en este grupo escolar.');
        } else {
            notificarError('No se pudo asentar tu asistencia en este momento. Por favor, reintenta.');
        }
    }
} catch (PDOException $e) {
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        notificarActualizacionExitosa('tu asistencia a la clase del grupo', $nombreGrupo);
    } else {
        error_log('[Asistencia Estudiante QR] ' . $e->getMessage());
        notificarError('No se pudo asentar tu asistencia en este momento. Por favor, reintenta.');
    }
}

redirigirPRG('index.php');
