<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/TemaControlador.php
 *
 * Responsabilidad: Recibir y procesar las peticiones POST de los formularios modales
 * de Temas (`crear`, `editar`, `eliminar` por baja lógica y `clonar` selección)
 * desde `ple_frontend/docente/aula.php`, validando curso y docente desde la sesión.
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

            $orden = filter_input(INPUT_POST, 'orden', FILTER_VALIDATE_INT);
            $orden = ($orden !== false && $orden !== null && $orden > 0) ? $orden : 1;

            if ($cursoValido && $titulo !== '') {
                Tema::crear($pdo, $idCurso, $titulo, $descripcion, $orden);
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
                        $temaObj->guardar($pdo);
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
                    Tema::desactivarTema($pdo, $idTema);
                    $idCurso = $temaObj->id_asignacion_docente;
                }
            }
            break;

        case 'clonar':
            $temasSeleccionados = $_POST['temas_clonar'] ?? [];
            if ($cursoValido && is_array($temasSeleccionados) && !empty($temasSeleccionados)) {
                $idsAutorizados = [];
                foreach ($temasSeleccionados as $idCandidato) {
                    $idTemaOrigen = (int) $idCandidato;
                    if ($idTemaOrigen <= 0) {
                        continue;
                    }
                    $temaOrigenObj = Tema::obtenerPorId($pdo, $idTemaOrigen);
                    if (
                        $temaOrigenObj !== null
                        && Curso::perteneceADocente($pdo, $temaOrigenObj->id_asignacion_docente, $numeroDocente)
                    ) {
                        $idsAutorizados[] = $idTemaOrigen;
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
