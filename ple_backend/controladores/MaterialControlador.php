<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/MaterialControlador.php
 *
 * Responsabilidad: Recibir y procesar los formularios POST de gestión de Material Didáctico
 * (subida masiva / bulk upload con nombres automáticos, edición de metadatos y baja lógica)
 * desde `ple_frontend/docente/aula.php`, validando la sesión del docente y pertenencia del curso.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/rutas_uploads.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';
require_once __DIR__ . '/../modelos/Material.php';

/**
 * Formatea el nombre base del archivo (sin extensión) para utilizarlo como título legible:
 * reemplaza guiones y guiones bajos por espacios, colapsa espacios múltiples y capitaliza
 * la primera letra en UTF-8.
 */
function formatearTituloDesdeArchivo(string $nombreOriginalArchivo): string
{
    $nombreSinExtension = (string) pathinfo($nombreOriginalArchivo, PATHINFO_FILENAME);
    $reemplazado        = str_replace(['-', '_'], ' ', $nombreSinExtension);
    $limpio             = trim((string) preg_replace('/\s+/', ' ', $reemplazado));

    if ($limpio === '') {
        return 'Material de apoyo';
    }

    $primeraLetra = mb_strtoupper(mb_substr($limpio, 0, 1, 'UTF-8'), 'UTF-8');
    $restoTexto   = mb_substr($limpio, 1, null, 'UTF-8');

    return mb_substr($primeraLetra . $restoTexto, 0, 150, 'UTF-8');
}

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
    // ACCIÓN 3: Subida masiva (Bulk Upload) de material vinculado a la actividad
    // =========================================================================
    if ($idActividad && $idActividad > 0 && isset($_FILES['archivos_material']) && is_array($_FILES['archivos_material']['name'])) {
        try {
            $actividad = Actividad::obtenerPorId($pdo, $idActividad);

            if ($actividad !== null) {
                $temaObj = Tema::obtenerPorId($pdo, $actividad->tema_id);

                if ($temaObj !== null && Curso::perteneceADocente($pdo, $temaObj->id_asignacion_docente, $numeroDocente)) {
                    $idCurso            = $temaObj->id_asignacion_docente;
                    $comentarioMaterial = trim((string) ($_POST['comentario'] ?? ''));
                    $directorioDestino  = asegurarDirectorioUpload(UPLOADS_DIR_MATERIALES);

                    if ($directorioDestino !== null) {
                        $nombresArchivos = $_FILES['archivos_material']['name'];
                        $rutasTemporales = $_FILES['archivos_material']['tmp_name'];
                        $codigosError    = $_FILES['archivos_material']['error'];
                        $totalArchivos   = count($nombresArchivos);

                        for ($i = 0; $i < $totalArchivos; $i++) {
                            if (($codigosError[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                                continue;
                            }

                            $archivoTmp            = (string) ($rutasTemporales[$i] ?? '');
                            $nombreOriginalArchivo = basename((string) ($nombresArchivos[$i] ?? ''));

                            if ($archivoTmp === '' || $nombreOriginalArchivo === '') {
                                continue;
                            }

                            // REGLA DE NEGOCIO: Extraer nombre sin extensión, formatear y usar como título
                            $tituloFormateado = formatearTituloDesdeArchivo($nombreOriginalArchivo);
                            $extension        = strtolower((string) pathinfo($nombreOriginalArchivo, PATHINFO_EXTENSION));

                            $nombreFisico = sprintf('mat_%d_%s.%s', $idActividad, bin2hex(random_bytes(6)), $extension);
                            $rutaFisica   = $directorioDestino . DIRECTORY_SEPARATOR . $nombreFisico;
                            $rutaRelativa = construirRutaRelativaUpload(UPLOADS_REL_MATERIALES, $nombreFisico);

                            if (move_uploaded_file($archivoTmp, $rutaFisica)) {
                                Material::crear($pdo, [
                                    'tema_id'        => $actividad->tema_id,
                                    'actividad_id'   => $idActividad,
                                    'nombre_archivo' => $tituloFormateado,
                                    'ruta'           => $rutaRelativa,
                                    'tipo_archivo'   => strtoupper($extension !== '' ? $extension : 'ARCHIVO'),
                                    'comentario'     => $comentarioMaterial !== '' ? $comentarioMaterial : null,
                                ]);
                            }
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('[PLE MaterialControlador Bulk Upload] Error: ' . $e->getMessage());
        }
    }

    if ($idCurso > 0) {
        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso);
        exit;
    }
}

header('Location: ../../ple_frontend/docente/index.php');
exit;
