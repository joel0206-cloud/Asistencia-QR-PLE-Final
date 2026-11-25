<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/TemaControlador.php
 *
 * Responsabilidad: Recibir y procesar las peticiones POST de los formularios modales
 * de Temas (`crear` con orden autoincremental, `editar`, `eliminar` por baja lógica,
 * `reactivar` y `clonar` selección) desde `ple_frontend/docente/aula.php`,
 * validando curso y docente desde la sesión.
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

    // Verificar que el curso activo en sesión pertenezca legítimamente al docente
    $cursoValido = ($idCurso > 0 && Curso::perteneceADocente($pdo, $idCurso, $numeroDocente));

    switch ($accion) {
        case 'crear':
            $tituloRaw      = $_POST['titulo'] ?? $_POST['titulo_tema'] ?? '';
            $titulo         = trim((string) $tituloRaw);
            $descripcionRaw = trim((string) ($_POST['descripcion'] ?? ''));
            $descripcion    = $descripcionRaw !== '' ? $descripcionRaw : null;

            if ($cursoValido && $titulo !== '') {
                // Verificar si ya existe un tema desactivado (`activo = 0`) con el mismo título en este curso;
                // de ser así, reactivarlo en cascada para restaurar sus actividades y calificaciones en lugar de crear un duplicado vacío
                $stmtInactivoPrevio = $pdo->prepare(
                    'SELECT tema_id
                       FROM temas
                      WHERE id_asignacion_docente = :curso_id
                        AND activo = 0
                        AND LOWER(TRIM(titulo)) = LOWER(TRIM(:titulo))
                      ORDER BY tema_id ASC
                      LIMIT 1'
                );
                $stmtInactivoPrevio->execute([
                    ':curso_id' => $idCurso,
                    ':titulo'   => $titulo,
                ]);
                $idTemaInactivoPrevio = (int) $stmtInactivoPrevio->fetchColumn();

                if ($idTemaInactivoPrevio > 0) {
                    if ($descripcion !== null) {
                        $stmtUpdDesc = $pdo->prepare('UPDATE temas SET descripcion = :descripcion WHERE tema_id = :id');
                        $stmtUpdDesc->execute([
                            ':descripcion' => $descripcion,
                            ':id'          => $idTemaInactivoPrevio,
                        ]);
                    }
                    Tema::reactivarTema($pdo, $idTemaInactivoPrevio);
                    $_SESSION['ple_flash_mensaje'] = sprintf(
                        'Se ha reactivado el tema "%s" junto con sus actividades, materiales e historial de calificaciones.',
                        $titulo
                    );
                    $_SESSION['ple_flash_tipo'] = 'exito';
                } else {
                    // TAREA 1: Cálculo dinámico de orden autoincremental para el curso actual
                    $stmtOrden = $pdo->prepare(
                        'SELECT COALESCE(MAX(orden), 0) + 1 FROM temas WHERE id_asignacion_docente = :curso_id AND activo = 1'
                    );
                    $stmtOrden->execute([':curso_id' => $idCurso]);
                    $orden = (int) $stmtOrden->fetchColumn();
                    if ($orden <= 0) {
                        $orden = 1;
                    }

                    if (Tema::crear($pdo, $idCurso, $titulo, $descripcion, $orden)) {
                        $_SESSION['ple_flash_mensaje'] = sprintf('El tema "%s" se ha creado correctamente.', $titulo);
                        $_SESSION['ple_flash_tipo']    = 'exito';
                    }
                }
            }
            break;

        case 'editar':
            $idTema = filter_input(INPUT_GET, 'id_tema', FILTER_VALIDATE_INT)
                ?: filter_input(INPUT_POST, 'id_tema', FILTER_VALIDATE_INT);

            if ($idTema && $idTema > 0) {
                $temaObj = Tema::obtenerPorId($pdo, $idTema);

                if (
                    $temaObj !== null
                    && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)
                ) {
                    $tituloNuevo = trim((string) ($_POST['titulo'] ?? ''));
                    $descNueva   = trim((string) ($_POST['descripcion'] ?? ''));
                    $ordenNuevo  = filter_input(INPUT_POST, 'orden', FILTER_VALIDATE_INT);

                    if ($tituloNuevo !== '') {
                        $temaObj->titulo      = $tituloNuevo;
                        $temaObj->descripcion = $descNueva !== '' ? $descNueva : null;
                        $temaObj->orden       = ($ordenNuevo !== false && $ordenNuevo !== null && $ordenNuevo > 0)
                            ? $ordenNuevo
                            : $temaObj->orden;
                        if ($temaObj->guardar($pdo)) {
                            $_SESSION['ple_flash_mensaje'] = sprintf('El tema "%s" se ha actualizado correctamente.', $tituloNuevo);
                            $_SESSION['ple_flash_tipo']    = 'exito';
                        }
                    }

                    $idCurso = $temaObj->id_asignacion_docente;
                }
            }
            break;

        case 'eliminar':
            $idTema = filter_input(INPUT_GET, 'id_tema', FILTER_VALIDATE_INT)
                ?: filter_input(INPUT_POST, 'id_tema', FILTER_VALIDATE_INT);

            if ($idTema && $idTema > 0) {
                $temaObj = Tema::obtenerPorId($pdo, $idTema);

                if (
                    $temaObj !== null
                    && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)
                ) {
                    if (Tema::desactivarTema($pdo, $idTema)) {
                        $_SESSION['ple_flash_mensaje'] = sprintf(
                            'El tema "%s" fue desactivado. Sus actividades, entregas y calificaciones se conservan intactas para cuando desees reactivarlo.',
                            $temaObj->titulo
                        );
                        $_SESSION['ple_flash_tipo'] = 'exito';
                    } else {
                        $_SESSION['ple_flash_mensaje'] = 'No fue posible desactivar el tema seleccionado.';
                        $_SESSION['ple_flash_tipo']    = 'error';
                    }
                    $idCurso = $temaObj->id_asignacion_docente;
                }
            }
            break;

        case 'reactivar':
            $idTema = filter_input(INPUT_GET, 'id_tema', FILTER_VALIDATE_INT)
                ?: filter_input(INPUT_POST, 'id_tema', FILTER_VALIDATE_INT);

            if ($idTema && $idTema > 0) {
                // Buscar incluso si activo = 0 ($soloActivo = false)
                $temaObj = Tema::obtenerPorId($pdo, $idTema, false);

                if (
                    $temaObj !== null
                    && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)
                ) {
                    if (Tema::reactivarTema($pdo, $idTema)) {
                        $_SESSION['ple_flash_mensaje'] = sprintf(
                            'El tema "%s" ha sido reactivado junto con todas sus actividades, materiales e historial de calificaciones.',
                            $temaObj->titulo
                        );
                        $_SESSION['ple_flash_tipo'] = 'exito';
                    } else {
                        $_SESSION['ple_flash_mensaje'] = 'Ocurrió un error al intentar reactivar el tema.';
                        $_SESSION['ple_flash_tipo']    = 'error';
                    }
                    $idCurso = $temaObj->id_asignacion_docente;
                }
            }
            break;

        case 'clonar':
            $temasSeleccionados = $_POST['temas_clonar'] ?? [];
            if ($cursoValido && is_array($temasSeleccionados) && !empty($temasSeleccionados)) {
                // TAREA 3: Blindaje en backend para ignorar temas cuyo título ya exista en el curso destino
                $stmtExistentes = $pdo->prepare(
                    'SELECT LOWER(TRIM(titulo)) FROM temas WHERE id_asignacion_docente = :curso_actual AND activo = 1'
                );
                $stmtExistentes->execute([':curso_actual' => $idCurso]);
                $titulosExistentes = array_map(
                    static fn(mixed $t): string => mb_strtolower(trim((string) $t), 'UTF-8'),
                    $stmtExistentes->fetchAll(PDO::FETCH_COLUMN)
                );

                $idsAutorizados = [];
                foreach ($temasSeleccionados as $idCandidato) {
                    $idTemaOrigen = (int) $idCandidato;
                    if ($idTemaOrigen <= 0) {
                        continue;
                    }
                    $temaOrigenObj = Tema::obtenerPorId($pdo, $idTemaOrigen);
                    if (
                        $temaOrigenObj !== null
                        && Curso::perteneceADocente($pdo, $temaOrigenObj->id_asignacion_docente, $numeroDocente, false)
                    ) {
                        $tituloCandidato = mb_strtolower(trim($temaOrigenObj->titulo), 'UTF-8');
                        if (in_array($tituloCandidato, $titulosExistentes, true)) {
                            continue;
                        }
                        $titulosExistentes[] = $tituloCandidato;
                        $idsAutorizados[]    = $idTemaOrigen;
                    }
                }

                if (!empty($idsAutorizados)) {
                    Tema::clonarSeleccion($pdo, $idsAutorizados, $idCurso);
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
