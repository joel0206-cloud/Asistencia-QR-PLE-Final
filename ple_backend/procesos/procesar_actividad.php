<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/procesos/procesar_actividad.php
 *
 * Responsabilidad: Endpoint controlador (POST / AJAX) para gestionar las
 * operaciones del modelo `Actividad` (publicación, habilitación de prórroga
 * y desactivación lógica). Devuelve respuestas exclusivamente en formato JSON.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';

/**
 * Envía una respuesta JSON estandarizada y finaliza la ejecución del script.
 *
 * @param bool $success Indica si la operación fue exitosa
 * @param string $mensaje Mensaje descriptivo para el usuario
 * @param int $codigoHttp Código de estado HTTP
 * @param array<string, mixed> $datosExtras Datos adicionales opcionales
 */
function responderJsonActividad(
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

/**
 * Valida y normaliza una cadena de fecha/hora (ej. input HTML5 `datetime-local`)
 * al formato estándar de MySQL (`Y-m-d H:i:s`).
 *
 * @param string $fechaRaw Fecha cruda recibida por POST
 * @return string|null Fecha formateada o null si el formato es inválido
 */
function normalizarFechaHoraMySql(string $fechaRaw): ?string
{
    $limpia = trim(str_replace('T', ' ', $fechaRaw));
    if ($limpia === '') {
        return null;
    }

    try {
        $dt = new DateTimeImmutable($limpia, new DateTimeZone('America/Mexico_City'));
        return $dt->format('Y-m-d H:i:s');
    } catch (Throwable) {
        return null;
    }
}

// =============================================================================
// 1. Validación de Método HTTP, Sesión y Rol de Docente (Rol = 2)
// =============================================================================

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responderJsonActividad(false, 'Método HTTP no permitido. Se requiere POST.', 405);
}

iniciarSesionSegura();

if (!estaAutenticado() || obtenerRolSesion() !== 2) {
    responderJsonActividad(false, 'No autorizado. Debe iniciar sesión como docente.', 403);
}

$usuarioSesion = obtenerUsuarioSesion();
$numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? '');

if ($numeroDocente === '') {
    responderJsonActividad(false, 'No se pudo identificar la cuenta del docente en sesión.', 403);
}

// =============================================================================
// 2. Enrutamiento por Acción (`crear` | `prorroga` | `desactivar`)
// =============================================================================

$accion = trim((string) ($_POST['accion'] ?? ''));

try {
    switch ($accion) {
        case 'crear':
            $temaId         = (int) ($_POST['tema_id'] ?? 0);
            $titulo         = trim((string) ($_POST['titulo'] ?? ''));
            $descripcionRaw = isset($_POST['descripcion']) ? trim((string) $_POST['descripcion']) : null;
            $descripcion    = ($descripcionRaw !== '') ? $descripcionRaw : null;
            $tipo           = trim((string) ($_POST['tipo'] ?? ''));
            $ponderacion    = (float) ($_POST['ponderacion'] ?? 0.0);
            $fechaLimiteRaw = (string) ($_POST['fecha_limite'] ?? '');
            $fechaLimite    = normalizarFechaHoraMySql($fechaLimiteRaw);

            if ($temaId <= 0) {
                responderJsonActividad(false, 'El identificador del tema no es válido.', 422);
            }

            if ($titulo === '' || mb_strlen($titulo, 'UTF-8') > 200) {
                responderJsonActividad(
                    false,
                    'El título de la actividad es obligatorio y no debe superar los 200 caracteres.',
                    422
                );
            }

            if ($tipo === '' || mb_strlen($tipo, 'UTF-8') > 50) {
                responderJsonActividad(
                    false,
                    'El tipo de actividad es obligatorio y no debe superar los 50 caracteres.',
                    422
                );
            }

            if ($ponderacion < 0 || $ponderacion > 100) {
                responderJsonActividad(
                    false,
                    'La ponderación debe ser un valor numérico entre 0 y 100.',
                    422
                );
            }

            if ($fechaLimite === null) {
                responderJsonActividad(
                    false,
                    'La fecha límite proporcionada no tiene un formato válido.',
                    422
                );
            }

            // Verificar que el tema exista y pertenezca a un curso activo del docente en sesión
            $tema = Tema::obtenerPorId($pdo, $temaId);
            if ($tema === null || !Curso::perteneceADocente($pdo, $tema->id_asignacion_docente, $numeroDocente)) {
                responderJsonActividad(
                    false,
                    'No tiene permisos para publicar actividades en este tema.',
                    403
                );
            }

            $actividad = new Actividad([
                'tema_id'      => $temaId,
                'titulo'       => $titulo,
                'descripcion'  => $descripcion,
                'tipo'         => $tipo,
                'ponderacion'  => $ponderacion,
                'fecha_limite' => $fechaLimite,
                'activo'       => 1,
            ]);

            $actividad->publicarActividad($pdo);

            if ($actividad->actividad_id === null || $actividad->actividad_id <= 0) {
                responderJsonActividad(false, 'No fue posible publicar la actividad en la base de datos.', 500);
            }

            responderJsonActividad(
                true,
                'Actividad publicada correctamente.',
                201,
                ['actividad_id' => $actividad->actividad_id]
            );

        case 'prorroga':
            $actividadId        = (int) ($_POST['actividad_id'] ?? 0);
            $nuevaFechaRaw      = (string) ($_POST['nueva_fecha_limite'] ?? '');
            $nuevaFechaLimite   = normalizarFechaHoraMySql($nuevaFechaRaw);

            if ($actividadId <= 0) {
                responderJsonActividad(false, 'El identificador de la actividad no es válido.', 422);
            }

            if ($nuevaFechaLimite === null) {
                responderJsonActividad(false, 'La nueva fecha límite no tiene un formato válido.', 422);
            }

            $actividad = Actividad::obtenerPorId($pdo, $actividadId);
            if ($actividad === null) {
                responderJsonActividad(false, 'La actividad solicitada no existe o fue desactivada.', 404);
            }

            $tema = Tema::obtenerPorId($pdo, $actividad->tema_id, false);
            if ($tema === null || !Curso::perteneceADocente($pdo, $tema->id_asignacion_docente, $numeroDocente)) {
                responderJsonActividad(
                    false,
                    'No tiene permisos para modificar la fecha límite de esta actividad.',
                    403
                );
            }

            if (!$actividad->habilitarProrroga($pdo, $nuevaFechaLimite)) {
                responderJsonActividad(false, 'No se pudo actualizar la prórroga de la actividad.', 500);
            }

            responderJsonActividad(
                true,
                'Prórroga habilitada correctamente.',
                200,
                ['nueva_fecha_limite' => $actividad->fecha_limite]
            );

        case 'desactivar':
            $actividadId = (int) ($_POST['actividad_id'] ?? 0);

            if ($actividadId <= 0) {
                responderJsonActividad(false, 'El identificador de la actividad no es válido.', 422);
            }

            $actividad = Actividad::obtenerPorId($pdo, $actividadId);
            if ($actividad === null) {
                responderJsonActividad(false, 'La actividad solicitada no existe o ya se encuentra inactiva.', 404);
            }

            $tema = Tema::obtenerPorId($pdo, $actividad->tema_id, false);
            if ($tema === null || !Curso::perteneceADocente($pdo, $tema->id_asignacion_docente, $numeroDocente)) {
                responderJsonActividad(
                    false,
                    'No tiene permisos para desactivar esta actividad.',
                    403
                );
            }

            if (!$actividad->desactivarActividad($pdo)) {
                responderJsonActividad(false, 'No fue posible desactivar la actividad.', 500);
            }

            responderJsonActividad(true, 'Actividad desactivada correctamente.');

        default:
            responderJsonActividad(
                false,
                'Acción no reconocida. Las acciones válidas son "crear", "prorroga" o "desactivar".',
                400
            );
    }
} catch (Throwable $e) {
    error_log('[PLE procesar_actividad.php] Error: ' . $e->getMessage());
    responderJsonActividad(
        false,
        'Ocurrió un error interno al procesar la solicitud de la actividad.',
        500
    );
}

