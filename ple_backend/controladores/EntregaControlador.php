<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/EntregaControlador.php
 *
 * Responsabilidad: Procesar el envío de archivos de tareas y la anulación
 * lógica de entregas por parte del alumno en sesión (RF6), sin depender de
 * inputs ocultos de usuario o actividad en el formulario.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_alumno.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/AlumnoPLE.php';
require_once __DIR__ . '/../modelos/Actividad.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Entrega.php';
require_once __DIR__ . '/../modelos/Calificacion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../ple_frontend/alumno/index.php');
    exit;
}

$matriculaSesion   = trim((string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id'] ?? ''));
$idActividadSesion = (int) ($_SESSION['ple_actividad_activa_id'] ?? 0);
$idActividadGet    = filter_input(INPUT_GET, 'id_actividad', FILTER_VALIDATE_INT);
$idActividad       = ($idActividadGet !== false && $idActividadGet !== null && $idActividadGet > 0)
    ? $idActividadGet
    : $idActividadSesion;

if ($matriculaSesion === '' || $idActividad <= 0) {
    header('Location: ../../ple_frontend/alumno/index.php');
    exit;
}

$urlRetorno = '../../ple_frontend/alumno/tarea.php?id=' . $idActividad;

// Verificar que la actividad exista y que el alumno pertenezca al curso de dicha actividad
$actividad = Actividad::obtenerPorId($pdo, $idActividad);
$tema      = $actividad !== null ? Tema::obtenerPorId($pdo, $actividad->tema_id) : null;

if (
    $actividad === null
    || $tema === null
    || !AlumnoPLE::estaInscritoEnCurso($pdo, $matriculaSesion, $tema->id_asignacion_docente)
) {
    header('Location: ../../ple_frontend/alumno/index.php?error=no_autorizado');
    exit;
}

$accion = trim((string) ($_GET['accion'] ?? 'entregar'));

// Guardia de Regla de Negocio: Si la entrega activa ya fue calificada por el docente,
// queda bloqueada contra anulación o reemplazo de archivo.
$entregaActivaActual = Entrega::obtenerActivaPorAlumno($pdo, $idActividad, $matriculaSesion);
if (
    $entregaActivaActual !== null
    && $entregaActivaActual->entrega_id !== null
    && Calificacion::obtenerPorEntrega($pdo, $entregaActivaActual->entrega_id) !== null
) {
    header('Location: ' . $urlRetorno . '&error=entrega_ya_calificada');
    exit;
}

// ============================================================================
// ACCIÓN 1: Anular entrega activa del alumno (Baja lógica con fecha_anulacion)
// ============================================================================
if ($accion === 'anular') {
    if ($entregaActivaActual === null) {
        header('Location: ' . $urlRetorno . '&error=sin_entrega');
        exit;
    }

    try {
        $entregaActivaActual->remplazarEntrega($pdo);
        header('Location: ' . $urlRetorno . '&exito=entrega_anulada');
        exit;
    } catch (Throwable $e) {
        header('Location: ' . $urlRetorno . '&error=excepcion_bd');
        exit;
    }
}

// ============================================================================
// ACCIÓN 2: Subir y registrar entrega del alumno (RF6)
// ============================================================================
Actividad::asegurarEsquemaExtensiones($pdo);

$tzPle       = new DateTimeZone('America/Mexico_City');
$fechaActual = new DateTime('now', $tzPle);
$fechaLimite = new DateTime((string) $actividad->fecha_limite, $tzPle);

$stmtExt = $pdo->prepare(
    'SELECT nueva_fecha_limite
       FROM extensiones_tarea
      WHERE id_tarea = :id_tarea
        AND matricula_alumno = :matricula
      LIMIT 1'
);
$stmtExt->execute([
    ':id_tarea'  => $idActividad,
    ':matricula' => $matriculaSesion,
]);
$filaExt = $stmtExt->fetch(PDO::FETCH_ASSOC);

$tieneExtensionActiva = false;
$fechaLimiteEvaluar   = (string) $actividad->fecha_limite;

if ($filaExt && !empty($filaExt['nueva_fecha_limite'])) {
    $fechaExtObj = new DateTime((string) $filaExt['nueva_fecha_limite'], $tzPle);
    if ($fechaActual <= $fechaExtObj) {
        $tieneExtensionActiva = true;
        $fechaLimiteEvaluar   = (string) $filaExt['nueva_fecha_limite'];
    }
}

if ($fechaActual > $fechaLimite && !$actividad->permite_entrega_tardia && !$tieneExtensionActiva) {
    header('Location: ' . $urlRetorno . '&error=tiempo_expirado');
    exit;
}

if (!isset($_FILES['archivo_entrega']) || $_FILES['archivo_entrega']['error'] !== UPLOAD_ERR_OK) {
    header('Location: ' . $urlRetorno . '&error=archivo_invalido');
    exit;
}

$archivoTmp     = (string) $_FILES['archivo_entrega']['tmp_name'];
$nombreOriginal = basename((string) $_FILES['archivo_entrega']['name']);
$extension      = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

$extensionesPermitidas = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'zip'];
if (!in_array($extension, $extensionesPermitidas, true)) {
    header('Location: ' . $urlRetorno . '&error=formato_no_permitido');
    exit;
}

$directorioDestino = __DIR__ . '/../../uploads/ple_entregas';
if (!is_dir($directorioDestino) && !mkdir($directorioDestino, 0755, true) && !is_dir($directorioDestino)) {
    header('Location: ' . $urlRetorno . '&error=directorio_inaccesible');
    exit;
}

$nombreLimpio = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreOriginal) ?: ('entrega.' . $extension);
$nombreFisico = sprintf('ent_%d_%s_%s_%s', $idActividad, $matriculaSesion, date('YmdHis'), $nombreLimpio);
$rutaFisica   = $directorioDestino . '/' . $nombreFisico;
$rutaRelativa = 'uploads/ple_entregas/' . $nombreFisico;

if (!move_uploaded_file($archivoTmp, $rutaFisica)) {
    header('Location: ' . $urlRetorno . '&error=fallo_almacenamiento');
    exit;
}

try {
    // Si existía una entrega activa previa no calificada, la reemplazamos lógicamente
    if ($entregaActivaActual !== null) {
        $entregaActivaActual->remplazarEntrega($pdo);
    }

    $nuevaEntrega = new Entrega([
        'actividad_id'  => $idActividad,
        'matricula'     => $matriculaSesion,
        'archivos_ruta' => $rutaRelativa,
        'activo'        => 1,
    ]);
    $nuevaEntrega->evaluarRetraso($fechaLimiteEvaluar);

    if ($nuevaEntrega->adjuntarArchivo($pdo)) {
        header('Location: ' . $urlRetorno . '&exito=entrega_registrada');
        exit;
    }

    header('Location: ' . $urlRetorno . '&error=no_se_pudo_registrar');
    exit;
} catch (Throwable $e) {
    header('Location: ' . $urlRetorno . '&error=excepcion_bd');
    exit;
}

