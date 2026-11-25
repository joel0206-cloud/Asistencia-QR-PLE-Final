<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/ActividadControlador.php
 *
 * Responsabilidad: Recibir y procesar los formularios POST de los modales de
 * Actividades (`crear`, `editar` y `eliminar` por baja lógica) desde
 * `ple_frontend/docente/aula.php`, validando la sesión del servidor y que la
 * suma de ponderaciones por unidad nunca exceda el 100%.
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

            if ($idTema && $idTema > 0 && $titulo !== '' && $ponderacion > 0) {
                $temaObj = Tema::obtenerPorId($pdo, $idTema);

                if (
                    $temaObj !== null
                    && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)
                ) {
                    $idCurso = $temaObj->id_asignacion_docente;

                    try {
                        $pdo->beginTransaction();

                        // TAREA 2: Validación defensiva de suma de ponderación por unidad (<= 100%)
                        $stmtSuma = $pdo->prepare(
                            'SELECT COALESCE(SUM(ponderacion), 0) FROM actividades WHERE tema_id = :id_tema AND activo = 1 FOR UPDATE'
                        );
                        $stmtSuma->execute([':id_tema' => $idTema]);
                        $sumaActual = (float) $stmtSuma->fetchColumn();

                        if (($sumaActual + $ponderacion) > 100.0) {
                            throw new RuntimeException(
                                sprintf('La ponderación total de la unidad (%.2f%%) excede el límite máximo del 100%%.', $sumaActual + $ponderacion)
                            );
                        }

                        $permiteEntregaTardia = isset($_POST['permite_entrega_tardia'])
                            && (int) $_POST['permite_entrega_tardia'] === 1;

                        $actividad = new Actividad([
                            'tema_id'                => $idTema,
                            'titulo'                 => $titulo,
                            'descripcion'            => $descripcion !== '' ? $descripcion : null,
                            'tipo'                   => $tipo !== '' ? $tipo : 'Tarea',
                            'ponderacion'            => $ponderacion,
                            'fecha_limite'           => $fechaLimite,
                            'permite_entrega_tardia' => $permiteEntregaTardia,
                        ]);
                        $actividad->guardar($pdo);

                        $pdo->commit();
                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log('[PLE ActividadControlador::crear] ' . $e->getMessage());
                        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso . '&error=ponderacion_excedida');
                        exit;
                    }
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
                        $idCurso          = $temaObj->id_asignacion_docente;
                        $tituloNuevo      = trim((string) ($_POST['titulo'] ?? ''));
                        $descNueva        = trim((string) ($_POST['descripcion'] ?? ''));
                        $ponderacionNueva = (float) ($_POST['ponderacion'] ?? $actividadObj->ponderacion);
                        $fechaRaw         = trim((string) ($_POST['fecha_limite'] ?? ''));

                        if ($tituloNuevo !== '' && $ponderacionNueva > 0) {
                            try {
                                $pdo->beginTransaction();

                                // TAREA 2: Validación defensiva de suma de ponderación excluyendo la tarea actual
                                $stmtSuma = $pdo->prepare(
                                    'SELECT COALESCE(SUM(ponderacion), 0)
                                       FROM actividades
                                      WHERE tema_id = :id_tema
                                        AND actividad_id != :id_actividad
                                        AND activo = 1
                                      FOR UPDATE'
                                );
                                $stmtSuma->execute([
                                    ':id_tema'      => $actividadObj->tema_id,
                                    ':id_actividad' => $idActividad,
                                ]);
                                $sumaOtros = (float) $stmtSuma->fetchColumn();

                                if (($sumaOtros + $ponderacionNueva) > 100.0) {
                                    throw new RuntimeException(
                                        sprintf('La ponderación total de la unidad (%.2f%%) excede el límite máximo del 100%%.', $sumaOtros + $ponderacionNueva)
                                    );
                                }

                                $actividadObj->titulo                 = $tituloNuevo;
                                $actividadObj->descripcion            = $descNueva !== '' ? $descNueva : null;
                                $actividadObj->ponderacion            = $ponderacionNueva;
                                $actividadObj->permite_entrega_tardia = isset($_POST['permite_entrega_tardia'])
                                    && (int) $_POST['permite_entrega_tardia'] === 1;

                                if ($fechaRaw !== '') {
                                    $actividadObj->fecha_limite = str_replace('T', ' ', $fechaRaw)
                                        . (strlen($fechaRaw) === 16 ? ':00' : '');
                                }

                                $actividadObj->editarActividad($pdo);
                                $pdo->commit();
                            } catch (Throwable $e) {
                                if ($pdo->inTransaction()) {
                                    $pdo->rollBack();
                                }
                                error_log('[PLE ActividadControlador::editar] ' . $e->getMessage());
                                header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso . '&error=ponderacion_excedida');
                                exit;
                            }
                        }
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
                        if ($actividadObj->desactivarActividad($pdo, $idActividad)) {
                            $_SESSION['ple_flash_mensaje'] = sprintf(
                                'La actividad "%s" fue desactivada. Su historial de entregas, prórrogas y calificaciones se conserva intacto.',
                                $actividadObj->titulo
                            );
                            $_SESSION['ple_flash_tipo'] = 'exito';
                        } else {
                            $_SESSION['ple_flash_mensaje'] = 'No fue posible desactivar la actividad seleccionada.';
                            $_SESSION['ple_flash_tipo']    = 'error';
                        }
                        $idCurso = $temaObj->id_asignacion_docente;
                    }
                }
            }
            break;

        case 'reactivar':
            $idActividad = filter_input(INPUT_GET, 'id_actividad', FILTER_VALIDATE_INT)
                ?: filter_input(INPUT_POST, 'id_actividad', FILTER_VALIDATE_INT);

            if ($idActividad && $idActividad > 0) {
                $actividadObj = Actividad::obtenerPorId($pdo, $idActividad, false);

                if ($actividadObj !== null) {
                    $temaObj = Tema::obtenerPorId($pdo, $actividadObj->tema_id, false);

                    if (
                        $temaObj !== null
                        && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)
                    ) {
                        $idCurso = $temaObj->id_asignacion_docente;

                        try {
                            $pdo->beginTransaction();

                            $stmtSuma = $pdo->prepare(
                                'SELECT COALESCE(SUM(ponderacion), 0) FROM actividades WHERE tema_id = :id_tema AND activo = 1 FOR UPDATE'
                            );
                            $stmtSuma->execute([':id_tema' => $actividadObj->tema_id]);
                            $sumaActual = (float) $stmtSuma->fetchColumn();

                            if (($sumaActual + $actividadObj->ponderacion) > 100.0) {
                                throw new RuntimeException(
                                    sprintf(
                                        'No se puede reactivar "%s" (%s%%) porque la unidad ya acumula %s%% y excedería el límite máximo del 100%%.',
                                        $actividadObj->titulo,
                                        number_format($actividadObj->ponderacion, 0),
                                        number_format($sumaActual, 0)
                                    )
                                );
                            }

                            Actividad::reactivarPorId($pdo, $idActividad);
                            $pdo->commit();

                            $_SESSION['ple_flash_mensaje'] = sprintf(
                                'La actividad "%s" ha sido reactivada junto con sus materiales, entregas y calificaciones.',
                                $actividadObj->titulo
                            );
                            $_SESSION['ple_flash_tipo'] = 'exito';
                        } catch (Throwable $e) {
                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }
                            error_log('[PLE ActividadControlador::reactivar] ' . $e->getMessage());
                            $_SESSION['ple_flash_mensaje'] = $e->getMessage();
                            $_SESSION['ple_flash_tipo']    = 'error';
                            header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso . '&error=ponderacion_excedida');
                            exit;
                        }
                    }
                }
            }
            break;

        case 'extender_tiempo':
        case 'otorgar_extension':
        case 'otorgar_prorroga_lote':
            $idTarea = filter_input(INPUT_GET, 'id_tarea', FILTER_VALIDATE_INT)
                ?: filter_input(INPUT_POST, 'id_tarea', FILTER_VALIDATE_INT)
                ?: filter_input(INPUT_GET, 'id_actividad', FILTER_VALIDATE_INT)
                ?: filter_input(INPUT_POST, 'id_actividad', FILTER_VALIDATE_INT);

            $matriculasRaw = $_POST['matriculas'] ?? [];
            if (!is_array($matriculasRaw)) {
                $matriculasRaw = [$matriculasRaw];
            }
            $matriculaAlumno = trim((string) ($_GET['matricula_alumno'] ?? $_POST['matricula_alumno'] ?? $_GET['matricula'] ?? $_POST['matricula'] ?? ''));
            if ($matriculaAlumno !== '') {
                $matriculasRaw[] = $matriculaAlumno;
            }

            $nuevaFechaRaw = trim((string) ($_POST['nueva_fecha_limite'] ?? $_POST['fecha_limite'] ?? ''));

            if ($idTarea && $idTarea > 0 && !empty($matriculasRaw) && $nuevaFechaRaw !== '') {
                $actividadObj = Actividad::obtenerPorId($pdo, $idTarea);

                if ($actividadObj !== null) {
                    $temaObj = Tema::obtenerPorId($pdo, $actividadObj->tema_id);

                    if (
                        $temaObj !== null
                        && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)
                    ) {
                        $idCurso = $temaObj->id_asignacion_docente;
                        $totalActualizados = Actividad::otorgarProrrogaPorLote(
                            $pdo,
                            $idTarea,
                            $matriculasRaw,
                            $nuevaFechaRaw
                        );

                        if ($totalActualizados > 0) {
                            $_SESSION['ple_flash_mensaje'] = sprintf(
                                'Se ha otorgado la prórroga correctamente a %d %s.',
                                $totalActualizados,
                                $totalActualizados === 1 ? 'alumno' : 'alumnos'
                            );
                            $_SESSION['ple_flash_tipo'] = 'exito';
                        }

                        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso . '&tab=calificados');
                        exit;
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
