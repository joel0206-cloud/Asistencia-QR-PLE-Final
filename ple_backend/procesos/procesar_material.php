<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/procesos/procesar_material.php
 *
 * Responsabilidad: Endpoint controlador (POST / AJAX multipart/form-data) para
 * gestionar la subida física y registro en base de datos de recursos didácticos
 * (`Material`), así como su desactivación lógica.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';
require_once __DIR__ . '/../modelos/Material.php';

/**
 * Peso máximo permitido por archivo: 10 MB en bytes.
 */
const PLE_MAX_TAMANO_MATERIAL = 10 * 1024 * 1024;

/**
 * Extensiones permitidas para el material didáctico.
 */
const PLE_EXTENSIONES_MATERIAL = [
    'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'rar'
];

/**
 * Envía una respuesta JSON estandarizada y finaliza la ejecución del script.
 *
 * @param bool $success Indica si la operación fue exitosa
 * @param string $mensaje Mensaje descriptivo para el usuario
 * @param int $codigoHttp Código de estado HTTP
 * @param array<string, mixed> $datosExtras Datos adicionales opcionales
 */
function responderJsonMaterial(
    bool $success,
    string $mensaje,
    int $codigoHttp = 200,
    array $datosExtras = []
): never {
    http_response_code($codigoHttp);
    echo json_encode(
        array_merge(['success' => $success, 'mensaje' => $mensaje], $datosExtras),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

// =============================================================================
// 1. Validación de Método HTTP, Sesión y Rol de Docente (Rol = 2)
// =============================================================================

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responderJsonMaterial(false, 'Método HTTP no permitido. Se requiere POST.', 405);
}

iniciarSesionSegura();

if (!estaAutenticado() || obtenerRolSesion() !== 2) {
    responderJsonMaterial(false, 'No autorizado. Debe iniciar sesión como docente.', 403);
}

$usuarioSesion = obtenerUsuarioSesion();
$numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? '');

if ($numeroDocente === '') {
    responderJsonMaterial(false, 'No se pudo identificar la cuenta del docente en sesión.', 403);
}

// =============================================================================
// 2. Enrutamiento por Acción (`subir` | `eliminar`)
// =============================================================================

$accion = trim((string) ($_POST['accion'] ?? 'subir'));

try {
    switch ($accion) {
        case 'subir':
            $temaId        = (int) ($_POST['tema_id'] ?? 0);
            $actividadId   = isset($_POST['actividad_id']) && (int) $_POST['actividad_id'] > 0
                ? (int) $_POST['actividad_id']
                : null;
            $comentarioRaw = isset($_POST['comentario']) ? trim((string) $_POST['comentario']) : null;
            $comentario    = ($comentarioRaw !== '') ? $comentarioRaw : null;

            if ($temaId <= 0) {
                responderJsonMaterial(false, 'El identificador del tema no es válido.', 422);
            }

            // Seguridad jerárquica: Verificar que el tema exista y pertenezca al docente en sesión
            $tema = Tema::obtenerPorId($pdo, $temaId);
            if ($tema === null || !Curso::perteneceADocente($pdo, $tema->id_asignacion_docente, $numeroDocente)) {
                responderJsonMaterial(
                    false,
                    'No tiene permisos para subir material en este tema.',
                    403
                );
            }

            // Si se especificó una actividad, verificar que exista y pertenezca a ese mismo tema
            if ($actividadId !== null) {
                $actividad = Actividad::obtenerPorId($pdo, $actividadId);
                if ($actividad === null || $actividad->tema_id !== $temaId) {
                    responderJsonMaterial(
                        false,
                        'La actividad indicada no existe o no pertenece al tema seleccionado.',
                        422
                    );
                }
            }

            // Validación del archivo recibido en $_FILES['archivo']
            if (!isset($_FILES['archivo']) || !is_array($_FILES['archivo'])) {
                responderJsonMaterial(false, 'No se recibió ningún archivo para subir.', 422);
            }

            $archivo      = $_FILES['archivo'];
            $codigoError  = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);

            if ($codigoError !== UPLOAD_ERR_OK) {
                $mensajesError = [
                    UPLOAD_ERR_INI_SIZE   => 'El archivo excede el tamaño máximo permitido por el servidor.',
                    UPLOAD_ERR_FORM_SIZE  => 'El archivo excede el tamaño máximo permitido por el formulario.',
                    UPLOAD_ERR_PARTIAL    => 'El archivo se subió solo parcialmente. Intente de nuevo.',
                    UPLOAD_ERR_NO_FILE    => 'Debe seleccionar un archivo para subir.',
                ];
                $msg = $mensajesError[$codigoError] ?? 'Error al recibir el archivo en el servidor.';
                responderJsonMaterial(false, $msg, 422);
            }

            $tamanoBytes = (int) ($archivo['size'] ?? 0);
            if ($tamanoBytes <= 0) {
                responderJsonMaterial(false, 'El archivo seleccionado está vacío.', 422);
            }

            if ($tamanoBytes > PLE_MAX_TAMANO_MATERIAL) {
                responderJsonMaterial(
                    false,
                    'El archivo excede el límite máximo permitido de 10 MB.',
                    422
                );
            }

            $nombreOriginal = trim(basename((string) ($archivo['name'] ?? '')));
            $extension      = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

            if ($extension === '' || !in_array($extension, PLE_EXTENSIONES_MATERIAL, true)) {
                responderJsonMaterial(
                    false,
                    'Extensión no permitida. Formatos aceptados: ' . implode(', ', PLE_EXTENSIONES_MATERIAL) . '.',
                    422
                );
            }

            // Preparación del directorio físico de almacenamiento
            $directorioDestino = __DIR__ . '/../../uploads/ple_archivos/materiales';
            if (!is_dir($directorioDestino) && !mkdir($directorioDestino, 0775, true) && !is_dir($directorioDestino)) {
                responderJsonMaterial(
                    false,
                    'No fue posible crear el directorio de almacenamiento en el servidor.',
                    500
                );
            }

            // Generación de nombre físico único para evitar colisiones
            $nombreFisicoUnico = uniqid('mat_' . $temaId . '_', true) . '.' . $extension;
            $rutaFisicaCompleta = $directorioDestino . '/' . $nombreFisicoUnico;
            $rutaRelativaBd     = 'uploads/ple_archivos/materiales/' . $nombreFisicoUnico;

            if (!move_uploaded_file((string) $archivo['tmp_name'], $rutaFisicaCompleta)) {
                responderJsonMaterial(
                    false,
                    'No se pudo guardar el archivo físicamente en el servidor.',
                    500
                );
            }

            $material = new Material([
                'tema_id'        => $temaId,
                'actividad_id'   => $actividadId,
                'nombre_archivo' => $nombreOriginal,
                'ruta'           => $rutaRelativaBd,
                'tipo_archivo'   => $extension,
                'comentario'     => $comentario,
                'activo'         => 1,
            ]);

            if (!$material->subirMaterial($pdo)) {
                // Limpieza de archivo huérfano si falla la inserción en BD
                if (is_file($rutaFisicaCompleta)) {
                    @unlink($rutaFisicaCompleta);
                }
                responderJsonMaterial(false, 'Error al registrar el material en la base de datos.', 500);
            }

            responderJsonMaterial(
                true,
                'Material subido y registrado correctamente.',
                201,
                [
                    'material_id'    => $material->material_id,
                    'nombre_archivo' => $material->nombre_archivo,
                    'ruta'           => $material->descargarArchivo(),
                ]
            );

        case 'eliminar':
            $materialId = (int) ($_POST['material_id'] ?? 0);

            if ($materialId <= 0) {
                responderJsonMaterial(false, 'El identificador del material no es válido.', 422);
            }

            $material = Material::obtenerPorId($pdo, $materialId);
            if ($material === null) {
                responderJsonMaterial(false, 'El material solicitado no existe o ya fue eliminado.', 404);
            }

            $tema = Tema::obtenerPorId($pdo, $material->tema_id, false);
            if ($tema === null || !Curso::perteneceADocente($pdo, $tema->id_asignacion_docente, $numeroDocente)) {
                responderJsonMaterial(
                    false,
                    'No tiene permisos para eliminar este material.',
                    403
                );
            }

            if (!$material->eliminarMaterial($pdo)) {
                responderJsonMaterial(false, 'No fue posible desactivar el material.', 500);
            }

            responderJsonMaterial(true, 'Material eliminado correctamente.');

        default:
            responderJsonMaterial(
                false,
                'Acción no reconocida. Las acciones válidas son "subir" o "eliminar".',
                400
            );
    }
} catch (Throwable $e) {
    error_log('[PLE procesar_material.php] Error: ' . $e->getMessage());
    responderJsonMaterial(
        false,
        'Ocurrió un error interno al procesar la solicitud del material.',
        500
    );
}