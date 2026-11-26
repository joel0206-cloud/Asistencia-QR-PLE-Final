<?php
declare(strict_types=1);

/**
 * Endpoint JSON de solo lectura para sondeo de pase de lista activo.
 * Archivo: estudiante/asistencia/EstadoPaseLista.php
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/ContextoAlumno.php';
require_once __DIR__ . '/ConsultasAsistencia.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function responderJson(int $codigo, array $payload): void
{
    http_response_code($codigo);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    responderJson(405, ['ok' => false, 'error' => 'metodo_no_permitido']);
}

$contexto = contextoAlumno($pdo);

if ($contexto['estado'] === 'no_autenticado') {
    responderJson(401, ['ok' => false, 'error' => 'no_autenticado']);
}

if ($contexto['estado'] !== 'ok') {
    responderJson(403, ['ok' => false, 'error' => 'rol_no_permitido']);
}

$matricula = $contexto['matricula'];

// Liberar el archivo de sesión antes de consultar la base de datos
session_write_close();

$pase = obtenerPaseListaAlumno($pdo, $matricula);

if ($pase === null) {
    responderJson(200, ['ok' => true, 'activo' => false]);
}

responderJson(200, [
    'ok'            => true,
    'activo'        => true,
    'id_sesion'     => (int) $pase['id_sesion'],
    'grupo'         => (string) $pase['nombre_grupo'],
    'nivel'         => (string) $pase['nombre_level'],
    'docente'       => (string) $pase['nombre_docente'],
    'hora_inicio'   => (string) $pase['fecha_hora_inicio'],
    'ya_registrado' => !empty($pase['id_asistencia']),
    'estado'        => (string) ($pase['estado_asistencia'] ?? 'Pendiente'),
    'metodo'        => $pase['metodo_registro'] ?? null,
    'hora_registro' => $pase['fecha_hora_escaneo'] ?? null,
]);
