<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/procesos/procesar_tema.php
 *
 * Responsabilidad: Endpoint controlador (POST / AJAX) para gestionar las
 * operaciones del modelo `Tema` (creación individual y clonación de temarios).
 * Devuelve respuestas exclusivamente en formato JSON.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';

/**
 * Envía una respuesta JSON estandarizada y finaliza la ejecución del script.
 *
 * @param bool $success Indica si la operación fue exitosa
 * @param string $mensaje Mensaje descriptivo para el usuario
 * @param int $codigoHttp Código de estado HTTP
 * @param array<string, mixed> $datosExtras Datos adicionales opcionales
 */
function responderJsonTema(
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
    responderJsonTema(false, 'Método HTTP no permitido. Se requiere POST.', 405);
}

iniciarSesionSegura();

if (!estaAutenticado() || obtenerRolSesion() !== 2) {
    responderJsonTema(false, 'No autorizado. Debe iniciar sesión como docente.', 403);
}

$usuarioSesion = obtenerUsuarioSesion();
$numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? '');

if ($numeroDocente === '') {
    responderJsonTema(false, 'No se pudo identificar la cuenta del docente en sesión.', 403);
}

// =============================================================================
// 2. Enrutamiento por Acción (`crear` | `clonar`)
// =============================================================================

$accion = trim((string) ($_POST['accion'] ?? ''));

try {
    switch ($accion) {
        case 'crear':
            $idAsignacionDocente = (int) ($_POST['id_asignacion_docente'] ?? 0);
            $titulo              = trim((string) ($_POST['titulo'] ?? ''));
            $descripcionRaw      = isset($_POST['descripcion']) ? trim((string) $_POST['descripcion']) : null;
            $descripcion         = ($descripcionRaw !== '') ? $descripcionRaw : null;
            $orden               = (int) ($_POST['orden'] ?? 1);

            if ($idAsignacionDocente <= 0) {
                responderJsonTema(false, 'El identificador del curso no es válido.', 422);
            }

            if ($titulo === '') {
                responderJsonTema(false, 'El título del tema es obligatorio.', 422);
            }

            if (mb_strlen($titulo, 'UTF-8') > 200) {
                responderJsonTema(false, 'El título del tema no puede exceder los 200 caracteres.', 422);
            }

            if ($orden <= 0) {
                $orden = 1;
            }

            if (!Curso::perteneceADocente($pdo, $idAsignacionDocente, $numeroDocente)) {
                responderJsonTema(
                    false,
                    'No tiene permisos sobre este curso o la asignación no se encuentra activa.',
                    403
                );
            }

            $tema = new Tema([
                'id_asignacion_docente' => $idAsignacionDocente,
                'titulo'                => $titulo,
                'descripcion'           => $descripcion,
                'orden'                 => $orden,
                'activo'                => 1,
            ]);

            $tema->crearTema($pdo);

            if ($tema->tema_id === null || $tema->tema_id <= 0) {
                responderJsonTema(false, 'No fue posible registrar el tema en la base de datos.', 500);
            }

            responderJsonTema(
                true,
                'Tema creado correctamente.',
                201,
                ['tema_id' => $tema->tema_id]
            );

        case 'clonar':
            $cursoOrigenId  = (int) ($_POST['curso_origen_id'] ?? 0);
            $cursoDestinoId = (int) ($_POST['curso_destino_id'] ?? 0);

            if ($cursoOrigenId <= 0 || $cursoDestinoId <= 0) {
                responderJsonTema(
                    false,
                    'Debe especificar un curso de origen y un curso de destino válidos.',
                    422
                );
            }

            if ($cursoOrigenId === $cursoDestinoId) {
                responderJsonTema(
                    false,
                    'El curso de origen y el curso de destino no pueden ser el mismo.',
                    422
                );
            }

            if (
                !Curso::perteneceADocente($pdo, $cursoOrigenId, $numeroDocente, false)
                || !Curso::perteneceADocente($pdo, $cursoDestinoId, $numeroDocente, true)
            ) {
                responderJsonTema(
                    false,
                    'No tiene permisos para modificar el temario del curso destino.',
                    403
                );
            }

            $clonadoExitoso = Tema::clonarTemario($pdo, $cursoOrigenId, $cursoDestinoId);

            if (!$clonadoExitoso) {
                responderJsonTema(
                    false,
                    'No se pudo clonar el temario. Verifique que el curso origen tenga temas activos.',
                    400
                );
            }

            responderJsonTema(true, 'Temario clonado exitosamente en el curso destino.');

        default:
            responderJsonTema(
                false,
                'Acción no reconocida. Las acciones válidas son "crear" o "clonar".',
                400
            );
    }
} catch (Throwable $e) {
    error_log('[PLE procesar_tema.php] Error: ' . $e->getMessage());
    responderJsonTema(
        false,
        'Ocurrió un error interno al procesar la solicitud del tema.',
        500
    );
}

