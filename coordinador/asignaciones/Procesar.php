<?php
/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: Procesar.php
 * Responsabilidad: Controlador de peticiones de escritura bajo el patrón POST/Redirect/GET (PRG).
 *                  Ejecuta operaciones CRUD y despacha notificaciones flash estandarizadas.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/CrudAsignaciones.php';
require_once __DIR__ . '/InscripcionCsv.php';
require_once __DIR__ . '/InscripcionManual.php';
require_once __DIR__ . '/PlantillaInscripcionCsv.php';

// Detectar si la petición espera respuesta en formato JSON (AJAX)
$esPeticionAjax = (
    ($_POST['formato'] ?? '') === 'json' ||
    str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') ||
    (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest')
);

// Exigir método POST
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    if ($esPeticionAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $urlFallback = (($_REQUEST['origen'] ?? '') === 'docentes') ? '../docentes/AltaDocentes.php#asignaciones' : 'Index.php';
    redirigirPRG($urlFallback);
}

// Validación de Token CSRF
if (!csrfAsignacionesValido($_POST['csrf_token'] ?? null)) {
    if ($esPeticionAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['exito' => false, 'mensaje' => 'El token de seguridad ha expirado o no es válido. Por favor recargue la página.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    notificarError('El token de seguridad ha expirado o no es válido. Por favor recargue la página e intente nuevamente.');
    $urlFallback = (($_POST['origen'] ?? '') === 'docentes') ? '../docentes/AltaDocentes.php#asignaciones' : 'Index.php';
    redirigirPRG($urlFallback);
}

$accion = (string) ($_POST['accion'] ?? '');

/**
 * Extrae y normaliza los días de clase recibidos vía POST (array o string).
 */
function normalizarDiasSemanaPost(): string {
    if (!empty($_POST['dias_seleccionados']) && is_array($_POST['dias_seleccionados'])) {
        $orden = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        $sel = array_map('trim', $_POST['dias_seleccionados']);
        $filtrados = [];
        foreach ($orden as $d) {
            if (in_array($d, $sel, true)) {
                $filtrados[] = $d;
            }
        }
        if (!empty($filtrados)) {
            if ($filtrados === ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes']) {
                return 'Lunes a Viernes';
            }
            return implode(', ', $filtrados);
        }
    }
    return trim((string) ($_POST['dias_semana'] ?? ''));
}

switch ($accion) {
    case 'validar_csv_alumnos':
        header('Content-Type: application/json; charset=UTF-8');
        $idAsignacion = (int) ($_POST['id_asignacion_docente'] ?? 0);
        $archivo = $_FILES['archivo_csv'] ?? null;

        if (!$archivo || empty($archivo['tmp_name']) || (int) $archivo['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['exito' => false, 'mensaje' => 'Debe seleccionar un archivo CSV válido.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $resVal = procesarYValidarCsvAlumnos($pdo, $idAsignacion, (string) $archivo['tmp_name']);
        echo json_encode($resVal, JSON_UNESCAPED_UNICODE);
        exit;

    case 'inscribir_alumnos_manual':
    case 'inscribir_alumnos_csv':
        $periodo    = (int) ($_POST['id_periodo'] ?? 0);
        $grupo      = (int) ($_POST['id_grupo'] ?? 0);
        $matriculas = is_array($_POST['matriculas'] ?? null) ? $_POST['matriculas'] : [];

        $r = inscribirAlumnos($pdo, $periodo, $grupo, $matriculas);

        if ($esPeticionAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode($r, JSON_UNESCAPED_UNICODE);
            exit;
        }
        break;

    case 'crear_docente':
        $periodo    = (int) ($_POST['id_periodo'] ?? 0);
        $grupo      = (int) ($_POST['id_grupo'] ?? 0);
        $docente    = trim((string) ($_POST['numero_docente'] ?? ''));
        $diasSemana = normalizarDiasSemanaPost();
        $horaInicio = trim((string) ($_POST['hora_inicio'] ?? ''));
        $horaFin    = trim((string) ($_POST['hora_fin'] ?? ''));
        $r = crearAsignacionDocente($pdo, $periodo, $grupo, $docente, $diasSemana, $horaInicio, $horaFin);
        break;

    case 'reasignar_docente':
        $idAsignacion = (int) ($_POST['id_asignacion_docente'] ?? 0);
        $docente      = trim((string) ($_POST['numero_docente'] ?? ''));
        $diasSemana   = normalizarDiasSemanaPost();
        $horaInicio   = trim((string) ($_POST['hora_inicio'] ?? ''));
        $horaFin      = trim((string) ($_POST['hora_fin'] ?? ''));
        $r = reasignarDocente($pdo, $idAsignacion, $docente, $diasSemana, $horaInicio, $horaFin);
        break;

    case 'toggle_docente':
        $idAsignacion = (int) ($_POST['id_asignacion_docente'] ?? 0);
        $r = cambiarEstadoAsignacionDocente($pdo, $idAsignacion);
        break;

    case 'inscribir_alumnos':
        $periodo    = (int) ($_POST['id_periodo'] ?? 0);
        $grupo      = (int) ($_POST['id_grupo'] ?? 0);
        $matriculas = is_array($_POST['matriculas'] ?? null) ? $_POST['matriculas'] : [];
        $r = inscribirAlumnos($pdo, $periodo, $grupo, $matriculas);
        break;

    case 'baja_alumno':
        $idAsignacionAlumno = (int) ($_POST['id_asignacion_alumno'] ?? 0);
        $r = darBajaAlumno($pdo, $idAsignacionAlumno);
        break;

    case 'cambiar_grupo_alumno':
        $idAsignacionAlumno = (int) ($_POST['id_asignacion_alumno'] ?? 0);
        $idNuevoGrupo       = (int) ($_POST['id_grupo_nuevo'] ?? 0);
        $r = cambiarGrupoAlumno($pdo, $idAsignacionAlumno, $idNuevoGrupo);
        break;

    default:
        $r = resultadoAsignacion(false, 'La operación solicitada no es válida.');
        break;
}

// Despacho de notificaciones flash estandarizadas
if ($r['exito']) {
    $tipo = $r['tipo'] ?? 'el registro';
    $nombre = $r['nombre'] ?? '';

    switch ($r['accion'] ?? '') {
        case 'crear':
            notificarCreacionExitosa($tipo, $nombre);
            break;
        case 'editar':
            notificarActualizacionExitosa($tipo, $nombre);
            break;
        case 'activar':
            notificarActivacionExitosa($tipo, $nombre);
            break;
        case 'desactivar':
            notificarDesactivacionExitosa($tipo, $nombre);
            break;
        default:
            notificarActualizacionExitosa($tipo, $nombre);
            break;
    }
} else {
    notificarError($r['mensaje'] ?? 'Ha ocurrido un error al procesar la solicitud.');
}

$urlRedireccion = (($_POST['origen'] ?? '') === 'docentes') 
    ? '../docentes/AltaDocentes.php#asignaciones' 
    : 'Index.php';

redirigirPRG($urlRedireccion);
