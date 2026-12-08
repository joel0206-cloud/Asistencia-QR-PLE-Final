<?php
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

if (!$idCurso || $numeroDocente === '' || !Curso::perteneceADocente($pdo, $idCurso, $numeroDocente)) {
    header('Location: ../../ple_frontend/docente/index.php');
    exit;
}

$acta = Acta::construir($pdo, $idCurso);

$spreadsheet = new Spreadsheet();
$sheet       = $spreadsheet->getActiveSheet();
$sheet->setTitle('Calificaciones PLE');

$sheet->setCellValue('A1', 'Alumno');
$sheet->setCellValue('A2', 'Matrícula');

$colActual = 2;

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

    $sheet->setCellValue($letraInicio . '1', (string) $unidad['titulo']);
    if ($totalTareas > 1) {
        $sheet->mergeCells(sprintf('%s1:%s1', $letraInicio, $letraFin));
    }

    foreach ($actividades as $act) {
        $letraCol       = Coordinate::stringFromColumnIndex($colActual);
        $ponderacionTxt = rtrim(rtrim(number_format((float) $act['ponderacion'], 2, '.', ''), '0'), '.');
        $tituloTarea    = sprintf('%s (%s%%)', $act['titulo'], $ponderacionTxt);

        $sheet->setCellValue($letraCol . '2', $tituloTarea);
        $colActual++;
    }
}

$letraPromedio = Coordinate::stringFromColumnIndex($colActual);
$sheet->setCellValue($letraPromedio . '1', '');
$sheet->setCellValue($letraPromedio . '2', 'Promedio Final');

$filaActual = 3;

foreach ($acta['filas'] as $filaAlumno) {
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

$sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

if ($colActual >= 2) {
    $rangoCalificaciones = sprintf('B1:%s%d', $letraPromedio, $ultimaFila);
    $sheet->getStyle($rangoCalificaciones)
        ->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
        ->setVertical(Alignment::VERTICAL_CENTER);
}

$rangoTablaCompleta = sprintf('A1:%s%d', $letraPromedio, $ultimaFila);
$sheet->getStyle($rangoTablaCompleta)->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color'       => ['rgb' => 'CBD5E1'],
        ],
    ],
]);

$sheet->getColumnDimension('A')->setWidth(36);
for ($colIdx = 2; $colIdx <= $colActual; $colIdx++) {
    $letra = Coordinate::stringFromColumnIndex($colIdx);
    $sheet->getColumnDimension($letra)->setAutoSize(true);
}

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
