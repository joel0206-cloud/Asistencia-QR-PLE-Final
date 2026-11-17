<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/exportar_excel.php
 *
 * Responsabilidad: Exportar el Acta de Calificaciones (RF7-5) a un archivo
 * nativo .xlsx utilizando PhpSpreadsheet con celdas combinadas (Merge Cells)
 * para las Unidades, cabeceras en negrita y alineación centrada.
 * Uso: exportar_excel.php?id={id_curso}
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Acta.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$idCurso       = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$numeroDocente = trim((string) ($usuarioSesion['numero_docente'] ?? ''));

// Seguridad: el curso debe existir y pertenecer al docente en sesión
if (!$idCurso || $numeroDocente === '' || !Curso::perteneceADocente($pdo, $idCurso, $numeroDocente)) {
    header('Location: ../../ple_frontend/docente/index.php');
    exit;
}

$acta = Acta::construir($pdo, $idCurso);

$spreadsheet = new Spreadsheet();
$sheet       = $spreadsheet->getActiveSheet();
$sheet->setTitle('Calificaciones PLE');

// =========================================================================
// 1. CONSTRUCCIÓN DE CABECERAS COMPLEJAS (FILAS 1 Y 2)
// =========================================================================
// Fila 1: "Alumno" en A1 | Fila 2: "Matrícula" bajo Alumno en A2
$sheet->setCellValue('A1', 'Alumno');
$sheet->setCellValue('A2', 'Matrícula');

$colActual = 2; // Inicia en la columna B (índice 2)

foreach ($acta['unidades'] as $unidad) {
    $actividades = $unidad['actividades'];
    $totalTareas = count($actividades);

    if ($totalTareas === 0) {
        continue;
    }

    $colInicio = $colActual;
    $colFin    = $colActual + $totalTareas - 1;

    $letraInicio = Coordinate::stringFromColumnIndex($colInicio);
    $letraFin    = Coordinate::stringFromColumnIndex($colFin);

    // Fila 1: Nombre de la Unidad y combinación de celdas superiores (ej. B1:C1)
    $sheet->setCellValue($letraInicio . '1', (string) $unidad['titulo']);
    if ($totalTareas > 1) {
        $sheet->mergeCells(sprintf('%s1:%s1', $letraInicio, $letraFin));
    }

    // Fila 2: Nombres de las Tareas debajo de su respectiva Unidad
    foreach ($actividades as $act) {
        $letraCol       = Coordinate::stringFromColumnIndex($colActual);
        $ponderacionTxt = rtrim(rtrim(number_format((float) $act['ponderacion'], 2, '.', ''), '0'), '.');
        $tituloTarea    = sprintf('%s (%s%%)', $act['titulo'], $ponderacionTxt);

        $sheet->setCellValue($letraCol . '2', $tituloTarea);
        $colActual++;
    }
}

// Columna final: "Promedio Final" en la Fila 2 (combinando o rotulando cabecera)
$letraPromedio = Coordinate::stringFromColumnIndex($colActual);
$sheet->setCellValue($letraPromedio . '1', '');
$sheet->setCellValue($letraPromedio . '2', 'Promedio Final');

// =========================================================================
// 2. RELLENO DE DATOS DE ALUMNOS (FILAS 3 EN ADELANTE)
// =========================================================================
$filaActual = 3;

foreach ($acta['filas'] as $filaAlumno) {
    // Columna A: Nombre del Alumno y Matrícula debajo/integrada
    $nombreCompleto = trim((string) $filaAlumno['nombre']);
    $matricula      = trim((string) $filaAlumno['matricula']);
    $sheet->setCellValue('A' . $filaActual, sprintf("%s\n%s", $nombreCompleto, $matricula));
    $sheet->getStyle('A' . $filaActual)->getAlignment()->setWrapText(true);

    $colTarea = 2;
    foreach ($acta['unidades'] as $unidad) {
        foreach ($unidad['actividades'] as $act) {
            $letraCol = Coordinate::stringFromColumnIndex($colTarea);
            $idAct    = (int) $act['actividad_id'];
            $nota     = $filaAlumno['notas'][$idAct] ?? null;

            if ($nota !== null) {
                $sheet->setCellValue($letraCol . $filaActual, round((float) $nota, 2));
                $sheet->getStyle($letraCol . $filaActual)
                    ->getNumberFormat()
                    ->setFormatCode('0.00');
            } else {
                $sheet->setCellValue($letraCol . $filaActual, '—');
            }

            $colTarea++;
        }
    }

    // Promedio Final del alumno
    $sheet->setCellValue($letraPromedio . $filaActual, round((float) $filaAlumno['promedio'], 2));
    $sheet->getStyle($letraPromedio . $filaActual)
        ->getNumberFormat()
        ->setFormatCode('0.00');
    $sheet->getStyle($letraPromedio . $filaActual)
        ->getFont()
        ->setBold(true);

    $filaActual++;
}

$ultimaFila = max(2, $filaActual - 1);

// =========================================================================
// 3. ESTILOS DE PHPSPREADSHEET (NEGRITA, CENTRADO, ANCHO DE COLUMNAS)
// =========================================================================
$rangoCabeceras = sprintf('A1:%s2', $letraPromedio);

$sheet->getStyle($rangoCabeceras)->applyFromArray([
    'font' => [
        'bold'  => true,
        'color' => ['rgb' => '0F172A'],
    ],
    'fill' => [
        'fillType'   => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'F1F5F9'],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical'   => Alignment::VERTICAL_CENTER,
        'wrapText'   => true,
    ],
]);

// Alinear A1 y A2 a la izquierda para coincidir con la columna de Alumno/Matrícula
$sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

// Centrar todas las columnas de calificaciones y promedio final (B1 hasta última columna/fila)
if ($colActual >= 2) {
    $rangoCalificaciones = sprintf('B1:%s%d', $letraPromedio, $ultimaFila);
    $sheet->getStyle($rangoCalificaciones)
        ->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
        ->setVertical(Alignment::VERTICAL_CENTER);
}

// Bordes sutiles para toda la tabla
$rangoTablaCompleta = sprintf('A1:%s%d', $letraPromedio, $ultimaFila);
$sheet->getStyle($rangoTablaCompleta)->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color'       => ['rgb' => 'CBD5E1'],
        ],
    ],
]);

// Ancho fijo/automático para "Alumno" y demás columnas
$sheet->getColumnDimension('A')->setWidth(36);
for ($colIdx = 2; $colIdx <= $colActual; $colIdx++) {
    $letra = Coordinate::stringFromColumnIndex($colIdx);
    $sheet->getColumnDimension($letra)->setAutoSize(true);
}

// =========================================================================
// 4. CABECERAS HTTP Y SALIDA DEL ARCHIVO .XLSX
// =========================================================================
if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="Calificaciones_PLE.xlsx"');
header('Cache-Control: max-age=0');
header('Pragma: public');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
