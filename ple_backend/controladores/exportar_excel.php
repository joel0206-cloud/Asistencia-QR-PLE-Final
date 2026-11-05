<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/exportar_excel.php
 *
 * Responsabilidad: Exportar el Acta de Calificaciones (RF7-5) a CSV nativo
 * (abre directamente en Excel). Sin librerías externas.
 * Uso: exportar_excel.php?id={id_curso}
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Acta.php';

$idCurso       = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$numeroDocente = trim((string) ($usuarioSesion['numero_docente'] ?? ''));

// Seguridad: el curso debe existir y pertenecer al docente en sesión
if (!$idCurso || $numeroDocente === '' || !Curso::perteneceADocente($pdo, $idCurso, $numeroDocente)) {
    header('Location: ../../ple_frontend/docente/index.php');
    exit;
}

$acta = Acta::construir($pdo, $idCurso);

// Headers HTTP de descarga
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="calificaciones.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$salida = fopen('php://output', 'w');

// BOM UTF-8 para que Excel muestre correctamente acentos y ñ
fwrite($salida, "\xEF\xBB\xBF");

// Fila 1: Alumno | Matrícula | Unidades (título + celdas vacías por colspan) | Promedio Final
$filaUnidades = ['Alumno', 'Matrícula'];
// Fila 2: nombres de tareas bajo su unidad
$filaTareas = ['', ''];

foreach ($acta['unidades'] as $unidad) {
    $totalTareas    = count($unidad['actividades']);
    $filaUnidades[] = $unidad['titulo'];
    for ($i = 1; $i < $totalTareas; $i++) {
        $filaUnidades[] = '';
    }

    foreach ($unidad['actividades'] as $act) {
        $filaTareas[] = sprintf('%s (%s%%)', $act['titulo'], rtrim(rtrim(number_format($act['ponderacion'], 2, '.', ''), '0'), '.'));
    }
}

$filaUnidades[] = 'Promedio Final';
$filaTareas[]   = '';

fputcsv($salida, $filaUnidades);
fputcsv($salida, $filaTareas);

// Filas de alumnos
foreach ($acta['filas'] as $fila) {
    $registro = [$fila['nombre'], $fila['matricula']];

    foreach ($acta['unidades'] as $unidad) {
        foreach ($unidad['actividades'] as $act) {
            $nota       = $fila['notas'][$act['actividad_id']] ?? null;
            $registro[] = $nota !== null ? number_format($nota, 2, '.', '') : '';
        }
    }

    $registro[] = number_format($fila['promedio'], 2, '.', '');
    fputcsv($salida, $registro);
}

fclose($salida);
exit;

