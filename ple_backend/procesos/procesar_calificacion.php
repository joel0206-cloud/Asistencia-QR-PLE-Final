<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/procesos/procesar_calificacion.php
 *
 * Responsabilidad: Endpoint controlador (POST / AJAX) para asentar o modificar
 * calificaciones (`Calificacion`) por parte del Docente (Rol = 2), disparando
 * de forma transaccional e inmutable la bitácora de auditoría (`Registro`)
 * cuando una nota ya existente es modificada.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';
require_once __DIR__ . '/../modelos/Actividad.php';
require_once __DIR__ . '/../modelos/Entrega.php';
require_once __DIR__ . '/../modelos/Calificacion.php';
require_once __DIR__ . '/../modelos/Registro.php';

/**
 * Envía una respuesta JSON estandarizada y finaliza la ejecución del script.
 *
 * @param bool $success Indica si la operación fue exitosa
 * @param string $mensaje Mensaje descriptivo para el usuario
 * @param int $codigoHttp Código de estado HTTP
 * @param array<string, mixed> $datosExtras Datos adicionales opcionales
 */
function responderJsonCalificacion(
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
    responderJsonCalificacion(false, 'Método HTTP no permitido. Se requiere POST.', 405);
}

iniciarSesionSegura();

if (!estaAutenticado() || obtenerRolSesion() !== 2) {
    responderJsonCalificacion(false, 'No autorizado. Debe iniciar sesión como docente.', 403);
}

$usuarioSesion = obtenerUsuarioSesion();
$numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? '');

if ($numeroDocente === '') {
    responderJsonCalificacion(false, 'No se pudo identificar la cuenta del docente en sesión.', 403);
}

// =============================================================================
// 2. Enrutamiento por Acción (`calificar`)
// =============================================================================

$accion = trim((string) ($_POST['accion'] ?? 'calificar'));

try {
    switch ($accion) {
        case 'calificar':
            $entregaId     = (int) ($_POST['entrega_id'] ?? 0);
            $notaRaw       = $_POST['nota'] ?? null;
            $comentarioRaw = isset($_POST['comentario']) ? trim((string) $_POST['comentario']) : null;
            $comentario    = ($comentarioRaw !== '') ? $comentarioRaw : null;

            if ($entregaId <= 0) {
                responderJsonCalificacion(false, 'El identificador de la entrega no es válido.', 422);
            }

            if ($notaRaw === null || $notaRaw === '' || !is_numeric($notaRaw)) {
                responderJsonCalificacion(false, 'La calificación debe ser un valor numérico válido.', 422);
            }

            $nota = round((float) $notaRaw, 2);
            if ($nota < 0.0 || $nota > 100.0) {
                responderJsonCalificacion(
                    false,
                    'La calificación debe encontrarse en el rango de 0 a 100.',
                    422
                );
            }

            // Seguridad jerárquica: Entrega -> Actividad -> Tema -> Curso del Docente
            $entrega = Entrega::obtenerPorId($pdo, $entregaId);
            if ($entrega === null) {
                responderJsonCalificacion(
                    false,
                    'La entrega solicitada no existe o fue anulada.',
                    404
                );
            }

            $actividad = Actividad::obtenerPorId($pdo, $entrega->actividad_id, false);
            if ($actividad === null) {
                responderJsonCalificacion(false, 'La actividad asociada a esta entrega no existe.', 404);
            }

            $tema = Tema::obtenerPorId($pdo, $actividad->tema_id, false);
            if ($tema === null || !Curso::perteneceADocente($pdo, $tema->id_asignacion_docente, $numeroDocente)) {
                responderJsonCalificacion(
                    false,
                    'No tiene permisos para calificar entregas de este curso.',
                    403
                );
            }

            // Buscar si ya existe una calificación activa para esta entrega
            $calificacionExistente = Calificacion::obtenerPorEntrega($pdo, $entregaId);

            // Transacción atómica para asentar nota y, si aplica, escribir en bitácora `registros`
            $pdo->beginTransaction();

            try {
                if ($calificacionExistente === null) {
                    // Caso A: Primera evaluación de la entrega (INSERT en `calificaciones`)
                    $calificacion = new Calificacion([
                        'entrega_id' => $entregaId,
                        'matricula'  => $entrega->matricula,
                        'nota'       => $nota,
                        'comentario' => $comentario,
                        'activo'     => 1,
                    ]);

                    $calificacion->asentarNota($pdo);

                    if ($calificacion->calificacion_id === null || $calificacion->calificacion_id <= 0) {
                        throw new RuntimeException('No fue posible registrar la calificación.');
                    }

                    $pdo->commit();

                    responderJsonCalificacion(
                        true,
                        'Calificación asentada correctamente.',
                        201,
                        [
                            'calificacion_id' => $calificacion->calificacion_id,
                            'nota'            => $calificacion->nota,
                            'auditada'        => false,
                        ]
                    );
                } else {
                    // Caso B: Modificación de calificación existente (solo audita si hubo cambio real en nota o comentario)
                    $notaAnterior       = round((float) $calificacionExistente->nota, 2);
                    $comentarioAnterior = ($calificacionExistente->comentario !== null && trim($calificacionExistente->comentario) !== '')
                        ? trim($calificacionExistente->comentario)
                        : null;
                    $comentarioNuevo    = ($comentario !== null && trim($comentario) !== '')
                        ? trim($comentario)
                        : null;

                    $huboCambioNota       = abs($notaAnterior - $nota) >= 0.005;
                    $huboCambioComentario = ($comentarioAnterior !== $comentarioNuevo);

                    if (!$huboCambioNota && !$huboCambioComentario) {
                        $pdo->commit();

                        responderJsonCalificacion(
                            true,
                            'La calificación se mantiene sin cambios.',
                            200,
                            [
                                'calificacion_id' => $calificacionExistente->calificacion_id,
                                'nota'            => $notaAnterior,
                                'auditada'        => false,
                            ]
                        );
                    }

                    $registro = new Registro([
                        'calificacion_id'     => $calificacionExistente->calificacion_id,
                        'nota_anterior'       => $notaAnterior,
                        'nota_nueva'          => $nota,
                        'comentario_anterior' => $comentarioAnterior,
                        'comentario_nuevo'    => $comentarioNuevo,
                    ]);

                    $registro->registrarCambio($pdo);

                    if ($registro->registro_id === null || $registro->registro_id <= 0) {
                        throw new RuntimeException('No se pudo escribir el registro de auditoría.');
                    }

                    $calificacionExistente->nota       = $nota;
                    $calificacionExistente->comentario = $comentarioNuevo;

                    if (!$calificacionExistente->guardar($pdo)) {
                        throw new RuntimeException('No se pudo actualizar la calificación.');
                    }

                    $pdo->commit();

                    responderJsonCalificacion(
                        true,
                        'Calificación actualizada y registrada en la bitácora de auditoría.',
                        200,
                        [
                            'calificacion_id' => $calificacionExistente->calificacion_id,
                            'registro_id'     => $registro->registro_id,
                            'nota'            => $calificacionExistente->nota,
                            'auditada'        => true,
                        ]
                    );
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

        default:
            responderJsonCalificacion(
                false,
                'Acción no reconocida. La acción válida es "calificar".',
                400
            );
    }
} catch (Throwable $e) {
    error_log('[PLE procesar_calificacion.php] Error: ' . $e->getMessage());
    responderJsonCalificacion(
        false,
        'Ocurrió un error interno al procesar la calificación.',
        500
    );
}

