<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/CalificacionControlador.php
 *
 * Responsabilidad: Procesar el asentamiento de calificaciones y retroalimentación
 * por parte del docente desde el submódulo "Por Calificar", sin depender de
 * inputs ocultos en el formulario (leyendo el curso en sesión y `id_entrega` en URL).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';
require_once __DIR__ . '/../modelos/Entrega.php';
require_once __DIR__ . '/../modelos/Calificacion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../ple_frontend/docente/index.php');
    exit;
}

$idCursoSesion = (int) ($_SESSION['ple_curso_activo_id'] ?? 0);
$numeroDocente = trim((string) ($usuarioSesion['numero_docente'] ?? ''));

if ($idCursoSesion <= 0 || $numeroDocente === '') {
    header('Location: ../../ple_frontend/docente/index.php?error=sesion_curso_invalida');
    exit;
}

$urlRetorno = '../../ple_frontend/docente/aula.php?id=' . $idCursoSesion;

if (!Curso::perteneceADocente($pdo, $idCursoSesion, $numeroDocente)) {
    header('Location: ../../ple_frontend/docente/index.php?error=curso_no_autorizado');
    exit;
}

$idEntrega = filter_input(INPUT_GET, 'id_entrega', FILTER_VALIDATE_INT);
if ($idEntrega === false || $idEntrega === null || $idEntrega <= 0) {
    header('Location: ' . $urlRetorno . '&error=entrega_invalida');
    exit;
}

$entrega   = Entrega::obtenerPorId($pdo, $idEntrega);
$actividad = $entrega !== null ? Actividad::obtenerPorId($pdo, $entrega->actividad_id) : null;
$tema      = $actividad !== null ? Tema::obtenerPorId($pdo, $actividad->tema_id) : null;

if ($entrega === null || $actividad === null || $tema === null || $tema->id_asignacion_docente !== $idCursoSesion) {
    header('Location: ' . $urlRetorno . '&error=entrega_no_autorizada');
    exit;
}

$notaRaw    = filter_input(INPUT_POST, 'nota', FILTER_VALIDATE_FLOAT);
$comentario = trim((string) ($_POST['comentario'] ?? ''));

if ($notaRaw === false || $notaRaw === null || $notaRaw < 0 || $notaRaw > 100) {
    header('Location: ' . $urlRetorno . '&error=nota_fuera_de_rango');
    exit;
}

try {
    $calificacionExistente = Calificacion::obtenerPorEntrega($pdo, $idEntrega);

    if ($calificacionExistente !== null) {
        $calificacionExistente->nota       = (float) $notaRaw;
        $calificacionExistente->comentario = $comentario !== '' ? $comentario : null;
        $calificacionExistente->guardar($pdo);
    } else {
        $nuevaCalificacion = new Calificacion([
            'entrega_id' => $idEntrega,
            'matricula'  => $entrega->matricula,
            'nota'       => (float) $notaRaw,
            'comentario' => $comentario !== '' ? $comentario : null,
            'activo'     => 1,
        ]);
        $nuevaCalificacion->asentarNota($pdo);
    }

    header('Location: ' . $urlRetorno . '&exito=calificacion_asentada');
    exit;
} catch (Throwable $e) {
    header('Location: ' . $urlRetorno . '&error=excepcion_bd');
    exit;
}

