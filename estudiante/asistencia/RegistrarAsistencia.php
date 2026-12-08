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

if (!$idSesion || $codigoEscaneado === '') {
    notificarError('No se recibió un código QR válido para registrar la asistencia.');
    redirigirPRG('index.php');
}

/**
 * Normaliza una cadena en español eliminando acentos/diacríticos, convirtiendo a mayúsculas
 * y colapsando espacios múltiples para comparar nombres de credenciales ITSJC.
 */
function normalizarTextoCredencialAlumno(string $texto): string
{
    if (class_exists('Normalizer')) {
        $normalizado = Normalizer::normalize($texto, Normalizer::FORM_C);
        if (is_string($normalizado)) {
            $texto = $normalizado;
        }
    }

    $mapaAcentos = [
        'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A', 'Ã' => 'A',
        'á' => 'A', 'à' => 'A', 'ä' => 'A', 'â' => 'A', 'ã' => 'A',
        'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
        'é' => 'E', 'è' => 'E', 'ë' => 'E', 'ê' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
        'í' => 'I', 'ì' => 'I', 'ï' => 'I', 'î' => 'I',
        'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O', 'Õ' => 'O',
        'ó' => 'O', 'ò' => 'O', 'ö' => 'O', 'ô' => 'O', 'õ' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
        'ú' => 'U', 'ù' => 'U', 'ü' => 'U', 'û' => 'U',
        'Ñ' => 'N', 'ñ' => 'N',
    ];
    $sinAcentos = strtr($texto, $mapaAcentos);
    $sinMarcas  = (string) preg_replace('/\p{Mn}/u', '', $sinAcentos);
    $mayusculas = mb_strtoupper($sinMarcas, 'UTF-8');
    return trim((string) preg_replace('/\s+/u', ' ', $mayusculas));
}

/**
 * Compara en memoria las palabras del nombre en sesión contra el segmento
 * anterior a la primera coma del QR oficial ITSJC, sin depender del orden
 * (Nombres + Apellidos o Apellidos + Nombres).
 */
function coincideNombreCredencialPorPalabras(string $valorRecibido, string $nombreAlumnoNorm): bool
{
    $segmentoNombre = explode(',', $valorRecibido, 2)[0];
    $segmentoNorm   = normalizarTextoCredencialAlumno($segmentoNombre);
    $segmentoLimpio = trim((string) preg_replace('/[^A-Z0-9]+/u', ' ', $segmentoNorm));
    $nombreLimpio   = trim((string) preg_replace('/[^A-Z0-9]+/u', ' ', normalizarTextoCredencialAlumno($nombreAlumnoNorm)));

    if ($segmentoLimpio === '' || $nombreLimpio === '') {
        return false;
    }

    $palabrasQr     = preg_split('/\s+/u', $segmentoLimpio, -1, PREG_SPLIT_NO_EMPTY);
    $palabrasAlumno = preg_split('/\s+/u', $nombreLimpio, -1, PREG_SPLIT_NO_EMPTY);

    if (empty($palabrasQr) || empty($palabrasAlumno)) {
        return false;
    }

    $disponibles = $palabrasQr;
    foreach ($palabrasAlumno as $palabra) {
        $idx = array_search($palabra, $disponibles, true);
        if ($idx === false) {
            return false;
        }
        unset($disponibles[$idx]);
    }

    return true;
}

// 3. Anti-suplantación estricta:
//    - Rama principal: el código coincide exactamente con la matrícula en sesión (<= 30 caracteres).
//    - Rama else if de respaldo: QR 2D oficial de credencial física ITSJC cuyo segmento inicial
//      (antes de la primera coma) contiene todas las palabras del nombre del alumno en sesión
//      junto con los campos institucionales "TIPO DE SANGRE" o "NSS".
$matriculaSesionUpper = strtoupper(trim($matriculaSesion));
$identidadVerificada  = false;

if (strlen($codigoEscaneado) <= 30 && $codigoEscaneado === $matriculaSesionUpper) {
    $identidadVerificada = true;
} elseif ($valorRecibido !== '') {
    $stmtNombreAlumno = $pdo->prepare(
        'SELECT nombre, apellido_paterno, apellido_materno
           FROM alumnos
          WHERE matricula = :mat
          LIMIT 1'
    );
    $stmtNombreAlumno->execute([':mat' => $matriculaSesion]);
    $datosAlumnoQr = $stmtNombreAlumno->fetch(PDO::FETCH_ASSOC);

    if ($datosAlumnoQr) {
        $nombreCompletoBd = trim(
            (string) ($datosAlumnoQr['nombre'] ?? '') . ' ' .
            (string) ($datosAlumnoQr['apellido_paterno'] ?? '') . ' ' .
            (string) ($datosAlumnoQr['apellido_materno'] ?? '')
        );
        $nombreAlumnoNorm = normalizarTextoCredencialAlumno($nombreCompletoBd);
        $qrRecibidoNorm   = normalizarTextoCredencialAlumno($valorRecibido);

        $contieneIndicadorItsjc = str_contains($qrRecibidoNorm, 'TIPO DE SANGRE')
            || str_contains($qrRecibidoNorm, 'NSS');

        if ($nombreAlumnoNorm !== ''
            && $contieneIndicadorItsjc
            && coincideNombreCredencialPorPalabras($valorRecibido, $nombreAlumnoNorm)) {
            $identidadVerificada = true;
            $codigoEscaneado     = $matriculaSesionUpper;
        }
    }
}

if (!$identidadVerificada) {
    notificarError('El código QR escaneado no corresponde a tu matrícula institucional.');
    redirigirPRG('index.php');
}

$zona        = new DateTimeZone('America/Mexico_City');
$ahora       = new DateTimeImmutable('now', $zona);
$hoy         = $ahora->format('Y-m-d');
$horaEscaneo = $ahora->format('Y-m-d H:i:s');
$inicioDia   = $ahora->format('Y-m-d 00:00:00');
$finDia      = $ahora->modify('+1 day')->format('Y-m-d 00:00:00');

$nombreGrupoCrudo = obtenerNombreGrupoSesion($pdo, (int) $idSesion);
if ($nombreGrupoCrudo !== '' && strcasecmp($nombreGrupoCrudo, 'la clase') !== 0) {
    $tipoNotificacionAsistencia   = 'tu asistencia a la clase del';
    $nombreNotificacionAsistencia = formatearNombreGrupo($nombreGrupoCrudo);
} else {
    $tipoNotificacionAsistencia   = 'tu asistencia a';
    $nombreNotificacionAsistencia = 'la clase';
}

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
       AND p.estado IN ('Activo', 'Pausado')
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
        notificarCreacionExitosa($tipoNotificacionAsistencia, $nombreNotificacionAsistencia);
    } else {
        $estadoPrevio = obtenerEstadoAsistenciaPrevia($pdo, (int) $idSesion, $matriculaSesion);

        if ($estadoPrevio !== null) {
            notificarActualizacionExitosa($tipoNotificacionAsistencia, $nombreNotificacionAsistencia);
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
        notificarActualizacionExitosa($tipoNotificacionAsistencia, $nombreNotificacionAsistencia);
    } else {
        error_log('[Asistencia Estudiante QR] ' . $e->getMessage());
        notificarError('No se pudo asentar tu asistencia en este momento. Por favor, reintenta.');
    }
}

redirigirPRG('index.php');
