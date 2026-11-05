<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/MaterialControlador.php
 *
 * Responsabilidad: Recibir y procesar los formularios POST de gestión de Material Didáctico
 * (subir nuevo recurso, editar metadatos y baja lógica por ID específico)
 * desde `ple_frontend/docente/aula.php`, validando la sesión del docente y pertenencia del curso.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';
require_once __DIR__ . '/../modelos/Material.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion        = trim((string) ($_GET['accion'] ?? $_POST['accion'] ?? 'subir'));
    $idCurso       = (int) ($_SESSION['ple_curso_activo_id'] ?? 0);
    $numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? '');
    $idActividad   = filter_input(INPUT_GET, 'id_actividad', FILTER_VALIDATE_INT)
        ?: filter_input(INPUT_POST, 'id_actividad', FILTER_VALIDATE_INT);

    // =========================================================================
    // ACCIÓN 1: Editar metadatos de material (nombre_archivo, comentario)
    // =========================================================================
    if ($accion === 'editar') {
        $idMaterial = filter_input(INPUT_GET, 'id_material', FILTER_VALIDATE_INT)
            ?: filter_input(INPUT_POST, 'id_material', FILTER_VALIDATE_INT);

        if ($idMaterial && $idMaterial > 0) {
            $material = Material::obtenerPorId($pdo, $idMaterial);
            if ($material !== null) {
                $temaObj = Tema::obtenerPorId($pdo, $material->tema_id);
                if ($temaObj !== null && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)) {
                    $nombreNuevo     = trim((string) ($_POST['nombre_material'] ?? $_POST['nombre_archivo'] ?? ''));
                    $comentarioNuevo = trim((string) ($_POST['comentario'] ?? ''));

                    if ($nombreNuevo !== '') {
                        $material->nombre_archivo = $nombreNuevo;
                        $material->comentario     = $comentarioNuevo !== '' ? $comentarioNuevo : null;
                        $material->guardar($pdo);
                    }
                    $idCurso = $temaObj->id_asignacion_docente;
                }
            }
        }

        if ($idCurso > 0) {
            header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso . '&exito=material_actualizado');
            exit;
        }
    }

    // =========================================================================
    // ACCIÓN 2: Baja lógica de material específico (Soft-Delete por ID)
    // =========================================================================
    if ($accion === 'eliminar') {
        $idMaterial = filter_input(INPUT_GET, 'id_material', FILTER_VALIDATE_INT)
            ?: filter_input(INPUT_POST, 'id_material', FILTER_VALIDATE_INT);

        if ($idMaterial && $idMaterial > 0) {
            $material = Material::obtenerPorId($pdo, $idMaterial);
            if ($material !== null) {
                $temaObj = Tema::obtenerPorId($pdo, $material->tema_id);
                if ($temaObj !== null && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)) {
                    $material->eliminar($pdo);
                    $idCurso = $temaObj->id_asignacion_docente;
                }
            }
        }

        if ($idCurso > 0) {
            header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso . '&exito=material_eliminado');
            exit;
        }
    }

    // =========================================================================
    // ACCIÓN 3: Subida de nuevo material vinculado a la actividad
    // =========================================================================
    if ($idActividad && $idActividad > 0 && isset($_FILES['archivo_material']) && $_FILES['archivo_material']['error'] === UPLOAD_ERR_OK) {
        $actividad = Actividad::obtenerPorId($pdo, $idActividad);

        if ($actividad !== null) {
            $temaObj = Tema::obtenerPorId($pdo, $actividad->tema_id);

            if ($temaObj !== null && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)) {
                $archivoTmp     = (string) $_FILES['archivo_material']['tmp_name'];
                $nombreOriginal = basename((string) $_FILES['archivo_material']['name']);
                $extension      = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

                $nombrePersonalizado = trim((string) ($_POST['nombre_material'] ?? ''));
                $nombreMostrar       = $nombrePersonalizado !== '' ? $nombrePersonalizado : $nombreOriginal;
                $comentarioMaterial  = trim((string) ($_POST['comentario'] ?? ''));

                $directorioDestino = __DIR__ . '/../../uploads/ple/materiales';
                if (!is_dir($directorioDestino)) {
                    mkdir($directorioDestino, 0775, true);
                }

                $nombreFisico = sprintf('mat_%d_%s.%s', $idActividad, bin2hex(random_bytes(6)), $extension);
                $rutaFisica   = $directorioDestino . '/' . $nombreFisico;
                $rutaRelativa = 'uploads/ple/materiales/' . $nombreFisico;

                if (move_uploaded_file($archivoTmp, $rutaFisica)) {
                    $nuevoMaterial = new Material([
                        'tema_id'        => $actividad->tema_id,
                        'actividad_id'   => $idActividad,
                        'nombre_archivo' => $nombreMostrar,
                        'ruta'           => $rutaRelativa,
                        'tipo_archivo'   => strtoupper($extension !== '' ? $extension : 'ARCHIVO'),
                        'comentario'     => $comentarioMaterial !== '' ? $comentarioMaterial : null,
                    ]);
                    $nuevoMaterial->guardar($pdo);
                }

                $idCurso = $temaObj->id_asignacion_docente;
            }
        }
    }

    if ($idCurso > 0) {
        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso);
        exit;
    }
}

header('Location: ../../ple_frontend/docente/index.php');
exit;
