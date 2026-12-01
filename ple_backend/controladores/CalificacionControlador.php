<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/CalificacionControlador.php
 *
 * Responsabilidad: Procesar el asentamiento y modificación de calificaciones
 * con integridad transaccional PDO y bitácora inmutable de auditoría (RF7).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';
require_once __DIR__ . '/../modelos/Entrega.php';
require_once __DIR__ . '/../modelos/Calificacion.php';
require_once __DIR__ . '/../modelos/Registro.php';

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

$idEntrega = filter_input(INPUT_GET, 'id_entrega', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'id_entrega', FILTER_VALIDATE_INT);
$idCalificacion = filter_input(INPUT_GET, 'id_calificacion', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'id_calificacion', FILTER_VALIDATE_INT);

if ((!$idEntrega || $idEntrega <= 0) && $idCalificacion && $idCalificacion > 0) {
    $califTemp = Calificacion::obtenerPorId($pdo, $idCalificacion);
    if ($califTemp !== null) {
        $idEntrega = $califTemp->entrega_id;
    }
}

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

$notaNueva = round((float) $notaRaw, 2);

try {
    $pdo->beginTransaction();

    $calificacionExistente = ($idCalificacion && $idCalificacion > 0)
        ? Calificacion::obtenerPorId($pdo, $idCalificacion)
        : Calificacion::obtenerPorEntrega($pdo, $idEntrega);

    if ($calificacionExistente !== null) {
        $notaAnterior       = round((float) $calificacionExistente->nota, 2);
        $comentarioAnterior = ($calificacionExistente->comentario !== null && trim($calificacionExistente->comentario) !== '')
            ? trim($calificacionExistente->comentario)
            : null;
        $comentarioNuevo    = $comentario !== '' ? $comentario : null;

        $huboCambioNota       = abs($notaAnterior - $notaNueva) >= 0.005;
        $huboCambioComentario = ($comentarioAnterior !== $comentarioNuevo);

        if ($huboCambioNota || $huboCambioComentario) {
            $calificacionExistente->nota       = $notaNueva;
            $calificacionExistente->comentario = $comentarioNuevo;

            if (!$calificacionExistente->guardar($pdo)) {
                throw new RuntimeException('Error al actualizar la calificación en la base de datos.');
            }

            // Registrar evento inmutable en la bitácora de auditoría (RF7)
            $registro = new Registro([
                'calificacion_id'     => $calificacionExistente->calificacion_id,
                'nota_anterior'       => $notaAnterior,
                'nota_nueva'          => $notaNueva,
                'comentario_anterior' => $comentarioAnterior,
                'comentario_nuevo'    => $comentarioNuevo,
            ]);

            if (!$registro->guardar($pdo)) {
                throw new RuntimeException('Error al registrar la bitácora inmutable de auditoría.');
            }
        }
    } else {
        $nuevaCalificacion = new Calificacion([
            'entrega_id' => $idEntrega,
            'matricula'  => $entrega->matricula,
            'nota'       => $notaNueva,
            'comentario' => $comentario !== '' ? $comentario : null,
            'activo'     => 1,
        ]);
        $nuevaCalificacion->asentarNota($pdo);
    }

    $pdo->commit();
    header('Location: ' . $urlRetorno . '&exito=calificacion_asentada');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[PLE CalificacionControlador] Error transaccional: ' . $e->getMessage());
    header('Location: ' . $urlRetorno . '&error=excepcion_bd');
    exit;
}
