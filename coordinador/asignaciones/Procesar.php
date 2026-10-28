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

// Exigir método POST
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirigirPRG('Index.php');
}

// Validación de Token CSRF
if (!csrfAsignacionesValido($_POST['csrf_token'] ?? null)) {
    notificarError('El token de seguridad ha expirado o no es válido. Por favor recargue la página e intente nuevamente.');
    redirigirPRG('Index.php');
}

$accion = (string) ($_POST['accion'] ?? '');

switch ($accion) {
    case 'crear_docente':
        $periodo = (int) ($_POST['id_periodo'] ?? 0);
        $grupo   = (int) ($_POST['id_grupo'] ?? 0);
        $docente = trim((string) ($_POST['numero_docente'] ?? ''));
        $r = crearAsignacionDocente($pdo, $periodo, $grupo, $docente);
        break;

    case 'reasignar_docente':
        $idAsignacion = (int) ($_POST['id_asignacion_docente'] ?? 0);
        $docente      = trim((string) ($_POST['numero_docente'] ?? ''));
        $r = reasignarDocente($pdo, $idAsignacion, $docente);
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

redirigirPRG('Index.php');
