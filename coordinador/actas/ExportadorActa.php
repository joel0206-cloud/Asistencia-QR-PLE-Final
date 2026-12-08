<?php
/**
 * ASISTENCIA QR - Módulo Actas de Calificaciones
 * Archivo: ExportadorActa.php
 * Responsabilidad: Exportación oficial en Excel (.xlsx) y PDF (.pdf) del concentrado de
 *                  calificaciones del acta académica (periodos activos, pausados o cerrados).
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Mitiga inyección de fórmulas en celdas de hojas de cálculo (CSV/XLSX).
 */
function actaSanitizarFormula(string $valor): string
{
    if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $valor;
    }
    return $valor;
}

/**
 * Convierte texto UTF-8 a Windows-1252 seguro para cadenas nativas de PDF.
 */
function actaTextoPdfWinAnsi(string $texto): string
{
    $normalizado = trim((string) preg_replace('/\s+/u', ' ', $texto));
    if (function_exists('iconv')) {
        $conv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $normalizado);
        if ($conv !== false) {
            return $conv;
        }
    }
    return $normalizado;
}

/**
 * Construye el nombre base seguro del archivo a descargar.
 */
function actaNombreArchivoBase(array $asignacion, string $nombreGrupoFmt): string
{
    $partes = [
        'Acta',
        (string) ($asignacion['nombre_level'] ?? 'Nivel'),
        $nombreGrupoFmt,
        (string) ($asignacion['nombre_periodo'] ?? 'Periodo'),
    ];
    $limpio = preg_replace('/[^A-Za-z0-9_-]+/', '_', implode('_', $partes)) ?? 'Acta_Calificaciones';
    $limpio = trim($limpio, '_');
    return $limpio !== '' ? $limpio : 'Acta_Calificaciones';
}

/**
 * Exporta el concentrado de calificaciones del acta a Microsoft Excel (.xlsx)
 * reutilizando la estructura tabular de unidades y actividades de PhpSpreadsheet.
 */
function exportarActaCoordinadorXlsx(
    array $asignacion,
    string $nombreGrupoFmt,
    array $unidadesCompletas,
    array $filasExportar,
    string $busqueda = ''
): void {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Acta Calificaciones');

    $nivel = trim((string) ($asignacion['nombre_level'] ?? ''));
    $periodo = trim((string) ($asignacion['nombre_periodo'] ?? ''));
    $estadoPeriodo = trim((string) ($asignacion['estado_periodo'] ?? ''));
    $docente = trim((string) ($asignacion['docente_nombre'] ?? 'Por asignar'));
    $fechaEmision = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('d/m/Y H:i');

    $metaLinea = "Periodo: {$periodo}" . ($estadoPeriodo !== '' ? " ({$estadoPeriodo})" : '')
        . " | Docente: {$docente} | Emitido: {$fechaEmision} hrs";
    if ($busqueda !== '') {
        $metaLinea .= " | Filtro: {$busqueda}";
    }

    // Filas 4 y 5: Cabecera de 2 niveles compatible con el formato docente (unidades -> actividades + prom. unidad)
    $sheet->setCellValue('A4', 'Alumno');
    $sheet->setCellValue('A5', 'Matrícula');

    $colActual = 2; // Inicia en columna B
    $bloquesUnidades = [];

    foreach ($unidadesCompletas as $unidad) {
        $tituloUnidad = trim((string) ($unidad['titulo'] ?? 'Unidad'));
        $actividades = is_array($unidad['actividades'] ?? null) ? $unidad['actividades'] : [];
        $totalAct = count($actividades);

        $colInicio = $colActual;
        if ($totalAct > 0) {
            foreach ($actividades as $act) {
                $letraCol = Coordinate::stringFromColumnIndex($colActual);
                $ponderacionTxt = rtrim(rtrim(number_format((float) ($act['ponderacion'] ?? 0), 2, '.', ''), '0'), '.');
                $tituloTarea = sprintf('%s (%s%%)', (string) ($act['titulo'] ?? 'Actividad'), $ponderacionTxt);
                $sheet->setCellValue($letraCol . '5', actaSanitizarFormula($tituloTarea));
                $colActual++;
            }
            $letraPromU = Coordinate::stringFromColumnIndex($colActual);
            $sheet->setCellValue($letraPromU . '5', 'Prom. Unidad');
            $colActual++;
        } else {
            $letraCol = Coordinate::stringFromColumnIndex($colActual);
            $sheet->setCellValue($letraCol . '5', 'Promedio');
            $colActual++;
        }

        $colFin = $colActual - 1;
        $letraInicio = Coordinate::stringFromColumnIndex($colInicio);
        $letraFin = Coordinate::stringFromColumnIndex($colFin);
        $sheet->setCellValue($letraInicio . '4', actaSanitizarFormula($tituloUnidad));
        if ($colFin > $colInicio) {
            $sheet->mergeCells(sprintf('%s4:%s4', $letraInicio, $letraFin));
        }

        $bloquesUnidades[] = [
            'tema_id'     => (int) ($unidad['tema_id'] ?? 0),
            'actividades' => $actividades,
        ];
    }

    $colPromedio = $colActual;
    $colEstatus = $colActual + 1;
    $letraPromedio = Coordinate::stringFromColumnIndex($colPromedio);
    $letraEstatus = Coordinate::stringFromColumnIndex($colEstatus);

    $sheet->setCellValue($letraPromedio . '4', '');
    $sheet->setCellValue($letraPromedio . '5', 'Promedio Final');
    $sheet->setCellValue($letraEstatus . '4', '');
    $sheet->setCellValue($letraEstatus . '5', 'Estatus');

    // Encabezado institucional superior (Filas 1 y 2)
    $sheet->setCellValue('A1', actaSanitizarFormula("ACTA DE CALIFICACIONES — {$nivel} — {$nombreGrupoFmt}"));
    $sheet->mergeCells(sprintf('A1:%s1', $letraEstatus));
    $sheet->setCellValue('A2', actaSanitizarFormula($metaLinea));
    $sheet->mergeCells(sprintf('A2:%s2', $letraEstatus));

    // Datos de alumnos (Fila 6 en adelante)
    $filaExcel = 6;
    foreach ($filasExportar as $filaAlumno) {
        $nombreAlumno = actaSanitizarFormula(trim((string) ($filaAlumno['nombre'] ?? '')));
        $matricula = actaSanitizarFormula(trim((string) ($filaAlumno['matricula'] ?? '')));

        $sheet->setCellValue('A' . $filaExcel, sprintf("%s\n%s", $nombreAlumno, $matricula));
        $sheet->getStyle('A' . $filaExcel)->getAlignment()->setWrapText(true);

        $colCursor = 2;
        foreach ($bloquesUnidades as $bloqueU) {
            $idTema = $bloqueU['tema_id'];
            foreach ($bloqueU['actividades'] as $act) {
                $letraCol = Coordinate::stringFromColumnIndex($colCursor);
                $idAct = (int) ($act['actividad_id'] ?? 0);
                $nota = $filaAlumno['notas'][$idAct] ?? null;

                if ($nota !== null) {
                    $sheet->setCellValue($letraCol . $filaExcel, round((float) $nota, 2));
                    $sheet->getStyle($letraCol . $filaExcel)->getNumberFormat()->setFormatCode('0.00');
                } else {
                    $sheet->setCellValue($letraCol . $filaExcel, '—');
                }
                $colCursor++;
            }

            $letraPromUnidad = Coordinate::stringFromColumnIndex($colCursor);
            $promUnidad = (float) ($filaAlumno['promedios_unidad'][$idTema] ?? 0.0);
            $sheet->setCellValue($letraPromUnidad . $filaExcel, round($promUnidad, 2));
            $sheet->getStyle($letraPromUnidad . $filaExcel)->getNumberFormat()->setFormatCode('0.00');
            $sheet->getStyle($letraPromUnidad . $filaExcel)->getFont()->setBold(true);
            $colCursor++;
        }

        $promedioFinal = round((float) ($filaAlumno['promedio'] ?? 0.0), 2);
        $aprobado = !empty($filaAlumno['aprobado']);

        $sheet->setCellValue($letraPromedio . $filaExcel, $promedioFinal);
        $sheet->getStyle($letraPromedio . $filaExcel)->getNumberFormat()->setFormatCode('0.00');
        $sheet->getStyle($letraPromedio . $filaExcel)->getFont()->setBold(true);

        $sheet->setCellValue($letraEstatus . $filaExcel, $aprobado ? 'Aprobado' : 'Reprobado');
        $sheet->getStyle($letraEstatus . $filaExcel)->getFont()->setBold(true)->getColor()->setRGB($aprobado ? '15803D' : 'B91C1C');

        $filaExcel++;
    }

    $ultimaFila = max(5, $filaExcel - 1);

    // Estilos generales
    $sheet->getStyle('A1')->applyFromArray([
        'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '9D174D']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension(1)->setRowHeight(26);

    $sheet->getStyle('A2')->applyFromArray([
        'font' => ['size' => 9.5, 'color' => ['rgb' => '334155']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FDF2F8']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
    ]);
    $sheet->getRowDimension(2)->setRowHeight(20);
    $sheet->getRowDimension(3)->setRowHeight(8);

    $sheet->getStyle(sprintf('A4:%s5', $letraEstatus))->applyFromArray([
        'font' => ['bold' => true, 'color' => ['rgb' => '0F172A']],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical'   => Alignment::VERTICAL_CENTER,
            'wrapText'   => true,
        ],
    ]);
    $sheet->getStyle('A4:A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    $sheet->getRowDimension(4)->setRowHeight(22);
    $sheet->getRowDimension(5)->setRowHeight(28);

    $sheet->getStyle(sprintf('B6:%s%d', $letraEstatus, $ultimaFila))
        ->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
        ->setVertical(Alignment::VERTICAL_CENTER);

    $sheet->getStyle(sprintf('A4:%s%d', $letraEstatus, $ultimaFila))->applyFromArray([
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color'       => ['rgb' => 'CBD5E1'],
            ],
        ],
    ]);

    $sheet->getColumnDimension('A')->setWidth(36);
    for ($idx = 2; $idx <= $colEstatus; $idx++) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($idx))->setAutoSize(true);
    }

    $nombreArchivo = actaNombreArchivoBase($asignacion, $nombreGrupoFmt) . '.xlsx';

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: public');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

/**
 * Exporta el concentrado oficial del acta a PDF horizontal (842x595 pt) en PHP puro.
 */
function exportarActaCoordinadorPdf(
    array $asignacion,
    string $nombreGrupoFmt,
    array $unidadesCompletas,
    array $filasExportar,
    string $busqueda = ''
): void {
    $nivel = trim((string) ($asignacion['nombre_level'] ?? ''));
    $periodo = trim((string) ($asignacion['nombre_periodo'] ?? ''));
    $estadoPeriodo = trim((string) ($asignacion['estado_periodo'] ?? ''));
    $docente = trim((string) ($asignacion['docente_nombre'] ?? 'Por asignar'));
    $fechaEmision = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('d/m/Y H:i');

    $totalAlumnos = count($filasExportar);
    $totalAprobados = 0;
    $sumaPromedios = 0.0;
    foreach ($filasExportar as $f) {
        if (!empty($f['aprobado'])) {
            $totalAprobados++;
        }
        $sumaPromedios += (float) ($f['promedio'] ?? 0.0);
    }
    $totalReprobados = $totalAlumnos - $totalAprobados;
    $promedioGeneral = $totalAlumnos > 0 ? number_format($sumaPromedios / $totalAlumnos, 2) : '0.00';

    // Layout horizontal: ancho usable 802 pt (x de 20 a 822)
    $xNum = 22.0;
    $xMat = 48.0;
    $xAlu = 118.0;
    $xProm = 710.0;
    $xEst = 766.0;

    $totalUnidades = count($unidadesCompletas);
    $xUnidadesInicio = 355.0;
    $anchoZonaUnidades = $xProm - $xUnidadesInicio - 6.0;
    $anchoColUnidad = $totalUnidades > 0 ? ($anchoZonaUnidades / $totalUnidades) : 0.0;
    $maxCharsAlumno = 38;

    $filasPorPagina = 18;
    $paginas = array_chunk($filasExportar, $filasPorPagina);
    if (empty($paginas)) {
        $paginas = [[]];
    }
    $totalPaginas = count($paginas);

    $pdf = "%PDF-1.4\n";
    $offsets = [];
    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $kidsRefs = [];
    for ($p = 0; $p < $totalPaginas; $p++) {
        $kidsRefs[] = (5 + ($p * 2)) . ' 0 R';
    }
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [" . implode(' ', $kidsRefs) . "] /Count " . $totalPaginas . " >>\nendobj\n";

    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";

    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

    foreach ($paginas as $idxPag => $filasPag) {
        $numPag = $idxPag + 1;
        $pageObjId = 5 + ($idxPag * 2);
        $streamObjId = $pageObjId + 1;

        $stream = '';
        // Encabezado superior institucional (rosa/vino Coordinación)
        $stream .= "0.616 0.090 0.302 rg\n0 545 842 50 re\nf\n";
        $stream .= "BT\n/F2 13 Tf\n1 1 1 rg\n20 573 Td\n(" . addcslashes(actaTextoPdfWinAnsi('INSTITUTO TECNOLOGICO SUPERIOR DE JESUS CARRANZA'), "()\\") . ") Tj\nET\n";
        $stream .= "BT\n/F1 9 Tf\n1 1 1 rg\n20 557 Td\n(" . addcslashes(actaTextoPdfWinAnsi("COORDINACION DE LENGUAS EXTRANJERAS - ACTA DE CALIFICACIONES ({$nivel} - {$nombreGrupoFmt})"), "()\\") . ") Tj\nET\n";

        // Bloque metadatos
        $stream .= "0.99 0.95 0.97 rg\n0 498 842 47 re\nf\n";
        $metaTxt = "Periodo: {$periodo}" . ($estadoPeriodo !== '' ? " ({$estadoPeriodo})" : '')
            . "  |  Docente: {$docente}  |  Emitido: {$fechaEmision} hrs";
        if ($busqueda !== '') {
            $metaTxt .= "  |  Filtro: {$busqueda}";
        }
        $resumenTxt = "Alumnos: {$totalAlumnos}  |  Aprobados: {$totalAprobados}  |  Reprobados: {$totalReprobados}  |  Promedio General: {$promedioGeneral}  |  Pagina {$numPag} de {$totalPaginas}";

        $stream .= "BT\n/F2 8.2 Tf\n0.12 0.16 0.22 rg\n20 526 Td\n(" . addcslashes(actaTextoPdfWinAnsi($metaTxt), "()\\") . ") Tj\nET\n";
        $stream .= "BT\n/F1 8 Tf\n0.35 0.40 0.47 rg\n20 510 Td\n(" . addcslashes(actaTextoPdfWinAnsi($resumenTxt), "()\\") . ") Tj\nET\n";

        // Cabecera de tabla
        $stream .= "0.118 0.161 0.231 rg\n15 470 812 22 re\nf\n";
        $stream .= "BT\n/F2 8 Tf\n1 1 1 rg\n";
        $stream .= sprintf("%.1f 478 Td\n(#) Tj\n", $xNum);
        $stream .= "ET\n";
        $stream .= "BT\n/F2 8 Tf\n1 1 1 rg\n" . sprintf("%.1f 478 Td\n(Matricula) Tj\nET\n", $xMat);
        $stream .= "BT\n/F2 8 Tf\n1 1 1 rg\n" . sprintf("%.1f 478 Td\n(Alumno) Tj\nET\n", $xAlu);

        foreach ($unidadesCompletas as $idxU => $unidad) {
            $xColU = $xUnidadesInicio + ($idxU * $anchoColUnidad);
            $tituloCortoU = trim((string) ($unidad['titulo'] ?? ('U' . ($idxU + 1))));
            $maxCharsU = max(5, (int) floor($anchoColUnidad / 4.8));
            if (mb_strlen($tituloCortoU, 'UTF-8') > $maxCharsU) {
                $tituloCortoU = mb_substr($tituloCortoU, 0, max(3, $maxCharsU - 2), 'UTF-8') . '..';
            }
            $stream .= "BT\n/F2 7.5 Tf\n1 1 1 rg\n" . sprintf("%.1f 478 Td\n(%s) Tj\nET\n", $xColU, addcslashes(actaTextoPdfWinAnsi($tituloCortoU), "()\\"));
        }

        $stream .= "BT\n/F2 8 Tf\n1 1 1 rg\n" . sprintf("%.1f 478 Td\n(Promedio) Tj\nET\n", $xProm);
        $stream .= "BT\n/F2 8 Tf\n1 1 1 rg\n" . sprintf("%.1f 478 Td\n(Estatus) Tj\nET\n", $xEst);

        $y = 452.0;
        $numFila = ($idxPag * $filasPorPagina) + 1;
        $zebra = false;

        foreach ($filasPag as $fila) {
            if ($zebra) {
                $stream .= "0.97 0.98 0.99 rg\n15 " . ($y - 6) . " 812 20 re\nf\n";
            }
            $zebra = !$zebra;

            $matricula = actaTextoPdfWinAnsi((string) ($fila['matricula'] ?? ''));
            $nombreRaw = trim((string) ($fila['nombre'] ?? ''));
            if (mb_strlen($nombreRaw, 'UTF-8') > $maxCharsAlumno) {
                $nombreRaw = mb_substr($nombreRaw, 0, $maxCharsAlumno - 2, 'UTF-8') . '..';
            }
            $nombreWin = actaTextoPdfWinAnsi($nombreRaw);
            $promedioTxt = number_format((float) ($fila['promedio'] ?? 0.0), 2);
            $aprobado = !empty($fila['aprobado']);
            $estatusTxt = $aprobado ? 'Aprobado' : 'Reprobado';

            $stream .= "BT\n/F1 8 Tf\n0.15 0.18 0.25 rg\n" . sprintf("%.1f %.1f Td\n(%d) Tj\nET\n", $xNum, $y, $numFila++);
            $stream .= "BT\n/F2 8 Tf\n0.15 0.18 0.25 rg\n" . sprintf("%.1f %.1f Td\n(%s) Tj\nET\n", $xMat, $y, addcslashes($matricula, "()\\"));
            $stream .= "BT\n/F1 8 Tf\n0.15 0.18 0.25 rg\n" . sprintf("%.1f %.1f Td\n(%s) Tj\nET\n", $xAlu, $y, addcslashes($nombreWin, "()\\"));

            foreach ($unidadesCompletas as $idxU => $unidad) {
                $xColU = $xUnidadesInicio + ($idxU * $anchoColUnidad);
                $idTema = (int) ($unidad['tema_id'] ?? 0);
                $notaU = number_format((float) ($fila['promedios_unidad'][$idTema] ?? 0.0), 2);
                $stream .= "BT\n/F1 8 Tf\n0.15 0.18 0.25 rg\n" . sprintf("%.1f %.1f Td\n(%s) Tj\nET\n", $xColU, $y, $notaU);
            }

            $stream .= "BT\n/F2 8.2 Tf\n0.12 0.16 0.22 rg\n" . sprintf("%.1f %.1f Td\n(%s) Tj\nET\n", $xProm, $y, $promedioTxt);
            $colorEst = $aprobado ? '0.082 0.502 0.239 rg' : '0.725 0.110 0.110 rg';
            $stream .= "BT\n/F2 8 Tf\n{$colorEst}\n" . sprintf("%.1f %.1f Td\n(%s) Tj\nET\n", $xEst, $y, $estatusTxt);

            $stream .= "0.90 0.92 0.95 RG\n0.5 w\n15 " . ($y - 6) . " m 827 " . ($y - 6) . " l S\n";
            $y -= 20.0;
        }

        // Pie de página
        $stream .= "0.85 0.87 0.90 RG\n0.5 w\n15 42 m 827 42 l S\n";
        $stream .= "BT\n/F1 8 Tf\n0.40 0.45 0.52 rg\n20 26 Td\n(" . addcslashes(actaTextoPdfWinAnsi('Documento oficial emitido por Coordinacion de Lenguas Extranjeras ITSJC - ASISTENCIA QR'), "()\\") . ") Tj\nET\n";
        $stream .= "BT\n/F2 8 Tf\n0.30 0.35 0.42 rg\n750 26 Td\n(Pagina {$numPag} de {$totalPaginas}) Tj\nET\n";

        $offsets[$pageObjId] = strlen($pdf);
        $pdf .= $pageObjId . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Contents " . $streamObjId . " 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>\nendobj\n";

        $offsets[$streamObjId] = strlen($pdf);
        $pdf .= $streamObjId . " 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";
    }

    $totalObjetos = 4 + ($totalPaginas * 2);
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . ($totalObjetos + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= $totalObjetos; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . ($totalObjetos + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n";

    $nombreArchivo = actaNombreArchivoBase($asignacion, $nombreGrupoFmt) . '.pdf';

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $pdf;
    exit;
}
