<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/procesos/procesar_entrega.php
 *
 * Responsabilidad: Endpoint controlador (POST / AJAX multipart/form-data) para
 * gestionar el ciclo de entregas de actividades por parte del Alumno (Rol = 3),
 * incluyendo reemplazo con marca de anulación y validación automática de retraso.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/AlumnoPLE.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';
require_once __DIR__ . '/../modelos/Entrega.php';

/**
 * Peso máximo permitido por entrega: 10 MB en bytes.
 */
const PLE_MAX_TAMANO_ENTREGA = 10 * 1024 * 1024;

/**
 * Extensiones permitidas para las entregas de los alumnos.
 */
const PLE_EXTENSIONES_ENTREGA = [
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
function responderJsonEntrega(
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
// 1. Validación de Método HTTP, Sesión y Rol de Alumno (Rol = 3)
// =============================================================================

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responderJsonEntrega(false, 'Método HTTP no permitido. Se requiere POST.', 405);
}

iniciarSesionSegura();

if (!estaAutenticado() || obtenerRolSesion() !== 3) {
    responderJsonEntrega(false, 'No autorizado. Debe iniciar sesión como alumno.', 403);
}

$usuarioSesion = obtenerUsuarioSesion();
$matricula = trim((string) ($usuarioSesion['matricula'] ?? $_SESSION['matricula'] ?? ''));

if ($matricula === '') {
    responderJsonEntrega(false, 'No se pudo identificar la matrícula del alumno en sesión.', 403);
}

// =============================================================================
// 2. Enrutamiento por Acción (`entregar`)
// =============================================================================

$accion = trim((string) ($_POST['accion'] ?? 'entregar'));

try {
    switch ($accion) {
        case 'entregar':
            $actividadId = (int) ($_POST['actividad_id'] ?? 0);

            if ($actividadId <= 0) {
                responderJsonEntrega(false, 'El identificador de la actividad no es válido.', 422);
            }

            // Obtener la actividad y su tema padre para determinar el curso
            $actividad = Actividad::obtenerPorId($pdo, $actividadId);
            if ($actividad === null) {
                responderJsonEntrega(false, 'La actividad solicitada no existe o ya no se encuentra activa.', 404);
            }

            $tema = Tema::obtenerPorId($pdo, $actividad->tema_id);
            if ($tema === null) {
                responderJsonEntrega(false, 'El tema al que pertenece esta actividad no se encuentra disponible.', 404);
            }

            // Seguridad jerárquica: Verificar que el alumno esté activamente inscrito en el curso
            if (!AlumnoPLE::estaInscritoEnCurso($pdo, $matricula, $tema->id_asignacion_docente)) {
                responderJsonEntrega(
                    false,
                    'No tiene permisos para enviar entregas en esta actividad porque no está inscrito activamente en el curso.',
                    403
                );
            }

            // Validación del archivo recibido en $_FILES['archivo']
            if (!isset($_FILES['archivo']) || !is_array($_FILES['archivo'])) {
                responderJsonEntrega(false, 'No se recibió ningún archivo para la entrega.', 422);
            }

            $archivo     = $_FILES['archivo'];
            $codigoError = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);

            if ($codigoError !== UPLOAD_ERR_OK) {
                $mensajesError = [
                    UPLOAD_ERR_INI_SIZE  => 'El archivo excede el tamaño máximo permitido por el servidor.',
                    UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo permitido por el formulario.',
                    UPLOAD_ERR_PARTIAL   => 'El archivo se subió solo parcialmente. Intente de nuevo.',
                    UPLOAD_ERR_NO_FILE   => 'Debe seleccionar un archivo para realizar la entrega.',
                ];
                $msg = $mensajesError[$codigoError] ?? 'Error al recibir el archivo en el servidor.';
                responderJsonEntrega(false, $msg, 422);
            }

            $tamanoBytes = (int) ($archivo['size'] ?? 0);
            if ($tamanoBytes <= 0) {
                responderJsonEntrega(false, 'El archivo seleccionado está vacío.', 422);
            }

            if ($tamanoBytes > PLE_MAX_TAMANO_ENTREGA) {
                responderJsonEntrega(
                    false,
                    'El archivo excede el límite máximo permitido de 10 MB.',
                    422
                );
            }

            $nombreOriginal = trim(basename((string) ($archivo['name'] ?? '')));
            $extension      = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

            if ($extension === '' || !in_array($extension, PLE_EXTENSIONES_ENTREGA, true)) {
                responderJsonEntrega(
                    false,
                    'Extensión no permitida. Formatos aceptados: ' . implode(', ', PLE_EXTENSIONES_ENTREGA) . '.',
                    422
                );
            }

            // Preparación del directorio físico de almacenamiento
            $directorioDestino = __DIR__ . '/../../uploads/ple_archivos/entregas';
            if (!is_dir($directorioDestino) && !mkdir($directorioDestino, 0775, true) && !is_dir($directorioDestino)) {
                responderJsonEntrega(
                    false,
                    'No fue posible crear el directorio de almacenamiento para entregas en el servidor.',
                    500
                );
            }

            // Generación de nombre físico único para evitar colisiones
            $matriculaSegura    = preg_replace('/[^A-Za-z0-9\-_]/', '', $matricula) ?: 'alumno';
            $nombreFisicoUnico  = uniqid('ent_' . $actividadId . '_' . $matriculaSegura . '_', true) . '.' . $extension;
            $rutaFisicaCompleta = $directorioDestino . '/' . $nombreFisicoUnico;
            $rutaRelativaBd     = 'uploads/ple_archivos/entregas/' . $nombreFisicoUnico;

            if (!move_uploaded_file((string) $archivo['tmp_name'], $rutaFisicaCompleta)) {
                responderJsonEntrega(
                    false,
                    'No se pudo guardar el archivo de la entrega físicamente en el servidor.',
                    500
                );
            }

            // Flujo del Diagrama de Secuencia dentro de una transacción atómica
            $pdo->beginTransaction();

            try {
                // 1. Verificar si existe una entrega activa previa para reemplazarla (Soft-Delete + fecha_anulacion)
                $entregaAnterior = Entrega::obtenerActivaPorAlumno($pdo, $actividadId, $matricula);
                $fueReemplazo    = false;

                if ($entregaAnterior !== null) {
                    $entregaAnterior->remplazarEntrega($pdo);
                    $fueReemplazo = true;
                }

                // 2. Instanciar la nueva entrega e hidratar sus propiedades
                $nuevaEntrega = new Entrega([
                    'actividad_id'  => $actividadId,
                    'matricula'     => $matricula,
                    'archivos_ruta' => $rutaRelativaBd,
                    'activo'        => 1,
                ]);

                // 3. Evaluar retraso contra la fecha_limite de la actividad antes de guardar
                $nuevaEntrega->evaluarRetraso($actividad->fecha_limite);

                // 4. Persistir la nueva entrega
                if (!$nuevaEntrega->adjuntarArchivo($pdo)) {
                    throw new RuntimeException('No se pudo insertar el registro de la entrega.');
                }

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                // Eliminar el archivo huérfano si falló la transacción en BD
                if (is_file($rutaFisicaCompleta)) {
                    @unlink($rutaFisicaCompleta);
                }
                throw $e;
            }

            $mensajeRespuesta = $fueReemplazo
                ? 'Entrega reemplazada correctamente.'
                : 'Entrega registrada correctamente.';

            if ($nuevaEntrega->tardio) {
                $mensajeRespuesta .= ' (Registrada fuera del tiempo límite).';
            }

            responderJsonEntrega(
                true,
                $mensajeRespuesta,
                201,
                [
                    'entrega_id'    => $nuevaEntrega->entrega_id,
                    'fecha_entrega' => $nuevaEntrega->fecha_entrega,
                    'tardio'        => $nuevaEntrega->tardio,
                    'reemplazo'     => $fueReemplazo,
                    'archivos_ruta' => $nuevaEntrega->archivos_ruta,
                ]
            );

        default:
            responderJsonEntrega(
                false,
                'Acción no reconocida. La acción válida es "entregar".',
                400
            );
    }
} catch (Throwable $e) {
    error_log('[PLE procesar_entrega.php] Error: ' . $e->getMessage());
    responderJsonEntrega(
        false,
        'Ocurrió un error interno al procesar la entrega de la actividad.',
        500
    );
}

