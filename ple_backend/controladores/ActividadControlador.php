<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/ActividadControlador.php
 *
 * Responsabilidad: Recibir y procesar el formulario POST del modal `#modalTarea`
 * desde `ple_frontend/docente/aula.php`, validando la propiedad del curso y tema
 * desde la sesión del servidor.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idCurso       = (int) ($_SESSION['ple_curso_activo_id'] ?? 0);
    $numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? '');
    $idTema        = filter_input(INPUT_GET, 'id_tema', FILTER_VALIDATE_INT)
        ?: filter_input(INPUT_POST, 'id_tema', FILTER_VALIDATE_INT);

    $titulo      = trim((string) ($_POST['titulo'] ?? ''));
    $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
    $tipo        = trim((string) ($_POST['tipo'] ?? 'Tarea'));
    $ponderacion = (float) ($_POST['ponderacion'] ?? $_POST['valor_porcentaje'] ?? 0);

    $fechaLimiteRaw = trim((string) ($_POST['fecha_limite'] ?? ''));
    $fechaLimite    = $fechaLimiteRaw !== ''
        ? str_replace('T', ' ', $fechaLimiteRaw) . (strlen($fechaLimiteRaw) === 16 ? ':00' : '')
        : (new DateTimeImmutable('+7 days', new DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');

    if ($idTema && $idTema > 0 && $titulo !== '') {
        $temaObj = Tema::obtenerPorId($pdo, $idTema);

        if ($temaObj !== null && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)) {
            $actividad = new Actividad([
                'tema_id'      => $idTema,
                'titulo'       => $titulo,
                'descripcion'  => $descripcion !== '' ? $descripcion : null,
                'tipo'         => $tipo !== '' ? $tipo : 'Tarea',
                'ponderacion'  => $ponderacion,
                'fecha_limite' => $fechaLimite,
            ]);
            $actividad->guardar($pdo);
            $idCurso = $temaObj->id_asignacion_docente;
        }
    }

    if ($idCurso > 0) {
        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso);
        exit;
    }
}

header('Location: ../../ple_frontend/docente/index.php');
exit;
