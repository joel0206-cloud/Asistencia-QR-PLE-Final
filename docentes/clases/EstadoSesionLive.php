<?php
/**
 * ASISTENCIA QR - Endpoint de Monitoreo en Tiempo Real de Asistencia
 * Archivo: docentes/clases/EstadoSesionLive.php
 *
 * Devuelve en formato JSON liviano el estado de los alumnos y contadores
 * para actualizar en tiempo real la pantalla del docente cuando los
 * alumnos pasan lista desde sus hogares.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/ConsultasClases.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$idSesion = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$docente = (string) ($usuarioSesion['numero_docente'] ?? '');

if (!$idSesion || $docente === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Parámetros inválidos']);
    exit;
}

$sesion = obtenerSesionDocente($pdo, $docente, (int) $idSesion);
if ($sesion === null) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Clase no encontrada']);
    exit;
}

$alumnos = obtenerListaAsistencia($pdo, $sesion);

$stats = [
    'total'       => count($alumnos),
    'asistencias' => 0,
    'faltas'      => 0,
    'retardos'    => 0,
    'permisos'    => 0,
    'pendientes'  => 0,
];

$listaJson = [];
foreach ($alumnos as $al) {
    $est = (string) ($al['estado_asistencia'] ?? 'Pendiente');
    if ($est === 'Asistencia') {
        $stats['asistencias']++;
    } elseif ($est === 'Falta') {
        $stats['faltas']++;
    } elseif ($est === 'Retardo') {
        $stats['retardos']++;
    } elseif ($est === 'Permiso') {
        $stats['permisos']++;
    } else {
        $stats['pendientes']++;
    }

    $horaFormatted = !empty($al['fecha_hora_escaneo']) ? date('d/m/Y H:i', strtotime((string) $al['fecha_hora_escaneo'])) . ' hrs' : '—';

    $listaJson[] = [
        'matricula'   => (string) $al['matricula'],
        'estado'      => $est,
        'observacion' => (string) ($al['observacion'] ?? ''),
        'metodo'      => (string) ($al['metodo_registro'] ?? '—'),
        'hora'        => $horaFormatted,
    ];
}

echo json_encode([
    'ok'            => true,
    'id_sesion'     => (int) $sesion['id_sesion'],
    'estado_sesion' => (string) $sesion['estado'],
    'stats'         => $stats,
    'alumnos'       => $listaJson,
], JSON_UNESCAPED_UNICODE);

