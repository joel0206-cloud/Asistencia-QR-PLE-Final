<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/ActividadControlador.php
 *
 * Responsabilidad: Recibir y procesar los formularios POST de los modales de
 * Actividades (`crear`, `editar` y `eliminar` por baja lógica) desde
 * `ple_frontend/docente/aula.php`, validando la sesión del servidor.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion        = trim((string) ($_GET['accion'] ?? $_POST['accion'] ?? 'crear'));
    $idCurso       = (int) ($_SESSION['ple_curso_activo_id'] ?? 0);
    $numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? '');

    switch ($accion) {
        case 'crear':
            $idTema = filter_input(INPUT_GET, 'id_tema', FILTER_VALIDATE_INT)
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

                if (
                    $temaObj !== null
                    && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)
                ) {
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
            break;

        case 'editar':
            $idActividad = filter_input(INPUT_GET, 'id_actividad', FILTER_VALIDATE_INT)
                ?: filter_input(INPUT_POST, 'id_actividad', FILTER_VALIDATE_INT);

            if ($idActividad && $idActividad > 0) {
                $actividadObj = Actividad::obtenerPorId($pdo, $idActividad);

                if ($actividadObj !== null) {
                    $temaObj = Tema::obtenerPorId($pdo, $actividadObj->tema_id);

                    if (
                        $temaObj !== null
                        && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)
                    ) {
                        $tituloNuevo     = trim((string) ($_POST['titulo'] ?? ''));
                        $descNueva       = trim((string) ($_POST['descripcion'] ?? ''));
                        $ponderacionNueva = (float) ($_POST['ponderacion'] ?? $actividadObj->ponderacion);
                        $fechaRaw        = trim((string) ($_POST['fecha_limite'] ?? ''));

                        if ($tituloNuevo !== '') {
                            $actividadObj->titulo      = $tituloNuevo;
                            $actividadObj->descripcion = $descNueva !== '' ? $descNueva : null;
                            $actividadObj->ponderacion = $ponderacionNueva;

                            if ($fechaRaw !== '') {
                                $actividadObj->fecha_limite = str_replace('T', ' ', $fechaRaw)
                                    . (strlen($fechaRaw) === 16 ? ':00' : '');
                            }

                            $actividadObj->editarActividad($pdo);
                        }

                        $idCurso = $temaObj->id_asignacion_docente;
                    }
                }
            }
            break;

        case 'eliminar':
            $idActividad = filter_input(INPUT_GET, 'id_actividad', FILTER_VALIDATE_INT)
                ?: filter_input(INPUT_POST, 'id_actividad', FILTER_VALIDATE_INT);

            if ($idActividad && $idActividad > 0) {
                $actividadObj = Actividad::obtenerPorId($pdo, $idActividad);

                if ($actividadObj !== null) {
                    $temaObj = Tema::obtenerPorId($pdo, $actividadObj->tema_id);

                    if (
                        $temaObj !== null
                        && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)
                    ) {
                        $actividadObj->desactivarActividad($pdo, $idActividad);
                        $idCurso = $temaObj->id_asignacion_docente;
                    }
                }
            }
            break;
    }

    if ($idCurso > 0) {
        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso);
        exit;
    }
}

header('Location: ../../ple_frontend/docente/index.php');
exit;
