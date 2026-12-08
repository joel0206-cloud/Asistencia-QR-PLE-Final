<?php
/**
 * ASISTENCIA QR - Módulo de Historial del Coordinador
 * Archivo: ExportadorHistorial.php
 * Responsabilidad: Exportación oficial completa a Excel (.xlsx), PDF (.pdf) y CSV (.csv)
 * Conforme con las directrices de la Skill: exportaciones-reportes.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasHistorial.php';

function sanitizarFormulaHistorial(string $valor): string
{
    if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@'], true)) {
        return "'" . $valor;
    }
    return $valor;
}

/**
 * =========================================================================
 * 1. EXPORTACIONES EN CSV (.csv)
 * =========================================================================
 */
function exportarPeriodosHistorialCsv(PDO $pdo, string $busqueda = '', string $filtroAnio = ''): void
{
    $periodos = obtenerPeriodosHistorial($pdo, $busqueda, $filtroAnio);
    $nombreArchivo = 'historial_periodos_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, ['#', 'ID Periodo', 'Nombre del Periodo', 'Fecha de Inicio', 'Fecha de Fin', 'Total Grupos', 'Total Docentes', 'Total Alumnos', 'Estado']);
        $i = 1;
        foreach ($periodos as $p) {
            fputcsv($salida, [
                $i++,
                $p['id_periodo'],
                sanitizarFormulaHistorial($p['nombre']),
                $p['fecha_inicio'],
                $p['fecha_fin'],
                $p['total_grupos'],
                $p['total_docentes'],
                $p['total_alumnos'],
                $p['estado']
            ]);
        }
        fclose($salida);
    }
    exit;
}

function exportarDocentesHistorialCsv(PDO $pdo, int $idPeriodo, string $busqueda = '', string $filtroNivel = '', string $nombrePeriodo = '', string $filtroGrupo = ''): void
{
    $docentes = obtenerDocentesPeriodoHistorial($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroGrupo);
    $nombreArchivo = 'historial_docentes_periodo_' . $idPeriodo . '_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, ['#', 'Nivel', 'Grupo', 'No. Identificador', 'Docente', 'Correo Institucional', 'Alumnos Inscritos', 'Sesiones Impartidas', 'Estado Asignación']);
        $i = 1;
        foreach ($docentes as $d) {
            fputcsv($salida, [
                $i++,
                sanitizarFormulaHistorial($d['nombre_nivel'] ?? 'Sin nivel'),
                sanitizarFormulaHistorial($d['nombre_grupo']),
                sanitizarFormulaHistorial($d['numero_identificador']),
                sanitizarFormulaHistorial($d['docente_nombre']),
                sanitizarFormulaHistorial($d['docente_correo']),
                $d['alumnos_inscritos'],
                $d['total_sesiones'] ?? 0,
                $d['estado_asignacion']
            ]);
        }
        fclose($salida);
    }
    exit;
}

function exportarAlumnosHistorialCsv(PDO $pdo, int $idPeriodo, string $busqueda = '', string $filtroNivel = '', string $filtroCarrera = '', string $nombrePeriodo = '', string $filtroGrupo = ''): void
{
    $alumnos = obtenerAlumnosPeriodoHistorial($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroCarrera, $filtroGrupo);
    $nombreArchivo = 'historial_alumnos_periodo_' . $idPeriodo . '_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, ['#', 'Matrícula', 'Alumno', 'Carrera', 'Semestre', 'G. Académico', 'Nivel Inglés', 'Grupo Inglés', 'Docente', 'Sesiones Grupo', 'Asistencias Alumno', '% Asistencia', 'Fecha Inicio', 'Fecha Fin']);
        $i = 1;
        foreach ($alumnos as $a) {
            $totalSes = (int) ($a['total_sesiones_grupo'] ?? 0);
            $totalAsi = (int) ($a['total_asistencias_alumno'] ?? 0);
            $pct = $totalSes > 0 ? round(($totalAsi / $totalSes) * 100) . '%' : '0%';
            fputcsv($salida, [
                $i++,
                sanitizarFormulaHistorial($a['matricula']),
                sanitizarFormulaHistorial($a['alumno_nombre']),
                sanitizarFormulaHistorial($a['nombre_carrera']),
                $a['semestre_actual'],
                sanitizarFormulaHistorial($a['grupo_academico']),
                sanitizarFormulaHistorial($a['nombre_nivel'] ?? 'Sin nivel'),
                sanitizarFormulaHistorial($a['nombre_grupo']),
                sanitizarFormulaHistorial($a['docente_grupo'] ?? 'Sin docente'),
                $totalSes,
                $totalAsi,
                $pct,
                $a['fecha_inicio'],
                $a['fecha_fin'] ?? 'N/A'
            ]);
        }
        fclose($salida);
    }
    exit;
}

/**
 * =========================================================================
 * 2. EXPORTACIONES EN EXCEL (.xlsx binario nativo OpenXML)
 * =========================================================================
 */
function exportarPeriodosHistorialXlsx(PDO $pdo, string $busqueda = '', string $filtroAnio = ''): void
{
    $periodos = obtenerPeriodosHistorial($pdo, $busqueda, $filtroAnio);
    $nombreArchivo = 'historial_periodos_' . date('Y-m-d') . '.xlsx';

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";
    $sheetXml .= '<row r="1">';
    $headers = ['#', 'ID', 'Periodo Escolar', 'Fecha Inicio', 'Fecha Fin', 'Grupos', 'Docentes', 'Alumnos', 'Estado'];
    foreach ($headers as $idx => $h) {
        $colLetter = chr(65 + $idx);
        $sheetXml .= '<c r="' . $colLetter . '1" t="inlineStr"><is><t>' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $sheetXml .= '</row>' . "\n";

    $r = 2;
    $i = 1;
    foreach ($periodos as $p) {
        $sheetXml .= '<row r="' . $r . '">';
        $sheetXml .= '<c r="A' . $r . '"><v>' . $i++ . '</v></c>';
        $sheetXml .= '<c r="B' . $r . '"><v>' . (int) $p['id_periodo'] . '</v></c>';
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $p['nombre']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $p['fecha_inicio'], ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="E' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $p['fecha_fin'], ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="F' . $r . '"><v>' . (int) $p['total_grupos'] . '</v></c>';
        $sheetXml .= '<c r="G' . $r . '"><v>' . (int) $p['total_docentes'] . '</v></c>';
        $sheetXml .= '<c r="H' . $r . '"><v>' . (int) $p['total_alumnos'] . '</v></c>';
        $sheetXml .= '<c r="I' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $p['estado'], ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '</row>' . "\n";
        $r++;
    }
    $sheetXml .= '</sheetData></worksheet>';

    emitirZipXlsx($nombreArchivo, $sheetXml, 'PeriodosArchivados');
}

function exportarDocentesHistorialXlsx(PDO $pdo, int $idPeriodo, string $busqueda = '', string $filtroNivel = '', string $nombrePeriodo = '', string $filtroGrupo = ''): void
{
    $docentes = obtenerDocentesPeriodoHistorial($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroGrupo);
    $nombreArchivo = 'historial_docentes_periodo_' . $idPeriodo . '_' . date('Y-m-d') . '.xlsx';

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";
    $sheetXml .= '<row r="1">';
    $headers = ['#', 'Nivel', 'Grupo', 'No. Identificador', 'Docente', 'Correo Institucional', 'Alumnos Inscritos', 'Sesiones Impartidas', 'Estado Asignación'];
    foreach ($headers as $idx => $h) {
        $colLetter = chr(65 + $idx);
        $sheetXml .= '<c r="' . $colLetter . '1" t="inlineStr"><is><t>' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $sheetXml .= '</row>' . "\n";

    $r = 2;
    $i = 1;
    foreach ($docentes as $d) {
        $sheetXml .= '<row r="' . $r . '">';
        $sheetXml .= '<c r="A' . $r . '"><v>' . $i++ . '</v></c>';
        $sheetXml .= '<c r="B' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) ($d['nombre_nivel'] ?? 'Sin nivel')), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $d['nombre_grupo']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $d['numero_identificador']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="E' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $d['docente_nombre']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="F' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $d['docente_correo']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="G' . $r . '"><v>' . (int) $d['alumnos_inscritos'] . '</v></c>';
        $sheetXml .= '<c r="H' . $r . '"><v>' . (int) ($d['total_sesiones'] ?? 0) . '</v></c>';
        $sheetXml .= '<c r="I' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $d['estado_asignacion'], ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '</row>' . "\n";
        $r++;
    }
    $sheetXml .= '</sheetData></worksheet>';

    emitirZipXlsx($nombreArchivo, $sheetXml, 'DocentesGrupos');
}

function exportarAlumnosHistorialXlsx(PDO $pdo, int $idPeriodo, string $busqueda = '', string $filtroNivel = '', string $filtroCarrera = '', string $nombrePeriodo = '', string $filtroGrupo = ''): void
{
    $alumnos = obtenerAlumnosPeriodoHistorial($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroCarrera, $filtroGrupo);
    $nombreArchivo = 'historial_alumnos_periodo_' . $idPeriodo . '_' . date('Y-m-d') . '.xlsx';

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";
    $sheetXml .= '<row r="1">';
    $headers = ['#', 'Matrícula', 'Alumno', 'Carrera', 'Semestre', 'G. Académico', 'Nivel Inglés', 'Grupo Inglés', 'Docente', 'Sesiones Grupo', 'Asistencias Alumno', '% Asistencia', 'Fecha Inicio', 'Fecha Fin'];
    foreach ($headers as $idx => $h) {
        $colLetter = chr(65 + $idx);
        $sheetXml .= '<c r="' . $colLetter . '1" t="inlineStr"><is><t>' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $sheetXml .= '</row>' . "\n";

    $r = 2;
    $i = 1;
    foreach ($alumnos as $a) {
        $totalSes = (int) ($a['total_sesiones_grupo'] ?? 0);
        $totalAsi = (int) ($a['total_asistencias_alumno'] ?? 0);
        $pct = $totalSes > 0 ? round(($totalAsi / $totalSes) * 100) . '%' : '0%';

        $sheetXml .= '<row r="' . $r . '">';
        $sheetXml .= '<c r="A' . $r . '"><v>' . $i++ . '</v></c>';
        $sheetXml .= '<c r="B' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $a['matricula']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $a['alumno_nombre']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $a['nombre_carrera']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="E' . $r . '"><v>' . (int) $a['semestre_actual'] . '</v></c>';
        $sheetXml .= '<c r="F' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $a['grupo_academico']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="G' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) ($a['nombre_nivel'] ?? 'Sin nivel')), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="H' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $a['nombre_grupo']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="I' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) ($a['docente_grupo'] ?? 'Sin docente')), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="J' . $r . '"><v>' . $totalSes . '</v></c>';
        $sheetXml .= '<c r="K' . $r . '"><v>' . $totalAsi . '</v></c>';
        $sheetXml .= '<c r="L' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars($pct, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="M' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $a['fecha_inicio'], ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="N' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) ($a['fecha_fin'] ?? 'N/A'), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '</row>' . "\n";
        $r++;
    }
    $sheetXml .= '</sheetData></worksheet>';

    emitirZipXlsx($nombreArchivo, $sheetXml, 'AlumnosInscritos');
}

function emitirZipXlsx(string $nombreArchivo, string $sheetXml, string $sheetName): void
{
    $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '</Types>';

    $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $wbRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>'
        . '<sheet name="' . htmlspecialchars($sheetName, ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>'
        . '</sheets>'
        . '</workbook>';

    $archivosZip = [
        '[Content_Types].xml'        => $contentTypesXml,
        '_rels/.rels'                => $relsXml,
        'xl/_rels/workbook.xml.rels' => $wbRelsXml,
        'xl/workbook.xml'            => $workbookXml,
        'xl/worksheets/sheet1.xml'   => $sheetXml,
    ];

    $tempZip = tempnam(sys_get_temp_dir(), 'xlsx_hist_');
    $zip = new ZipArchive();
    if ($zip->open($tempZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('No se pudo crear el archivo XLSX.');
    }
    foreach ($archivosZip as $rutaEnZip => $contenidoXml) {
        $zip->addFromString($rutaEnZip, $contenidoXml);
    }
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . (string) filesize($tempZip));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    readfile($tempZip);
    @unlink($tempZip);
    exit;
}

/**
 * =========================================================================
 * 3. EXPORTACIONES EN PDF (.pdf)
 * =========================================================================
 */
function exportarPeriodosHistorialPdf(PDO $pdo, string $busqueda = '', string $filtroAnio = ''): void
{
    $periodos = obtenerPeriodosHistorial($pdo, $busqueda, $filtroAnio);
    $nombreArchivo = 'historial_periodos_' . date('Y-m-d') . '.pdf';

    $filasPorPagina = 22;
    $paginas = !empty($periodos) ? array_chunk($periodos, $filasPorPagina) : [[]];
    $totalPaginas = count($paginas);
    $fechaHoy = date('d/m/Y H:i');

    $pdf = "%PDF-1.4\n";
    $offsets = [];
    $pageKids = [];

    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageKids[] = (4 + ($p * 2 - 1)) . " 0 R";
    }

    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [" . implode(' ', $pageKids) . "] /Count " . $totalPaginas . " >>\nendobj\n";

    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";

    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + ($p * 2 - 1);
        $streamObjId = 4 + ($p * 2);
        $itemsPagina = $paginas[$p - 1];

        $stream = "BT\n";
        $stream .= "/F2 14 Tf\n50 740 Td\n(CONTROL DE ASISTENCIA QR - PROGRAMA DE INGLES) Tj\n";
        $stream .= "/F2 11 Tf\n0 -18 Td\n(Historial de Periodos Escolares Archivados) Tj\n";
        $stream .= "/F1 8 Tf\n0 -14 Td\n(Fecha de emision: " . $fechaHoy . "   |   Total: " . count($periodos) . " periodos) Tj\n";
        $stream .= "ET\n";

        // Línea rosa institucional
        $stream .= "0.85 0.15 0.45 RG\n1.5 w\n50 690 m 562 690 l S\n";
        $y = 665;

        // Cabecera tabla
        $stream .= "0.12 0.16 0.24 rg\n50 " . ($y - 5) . " 512 20 re\nf\n";
        $stream .= "1 1 1 rg\nBT\n/F2 8.5 Tf\n";
        $stream .= "58 " . ($y + 2) . " Td (#) Tj\n";
        $stream .= "30 0 Td (PERIODO ESCOLAR) Tj\n";
        $stream .= "170 0 Td (INICIO) Tj\n";
        $stream .= "70 0 Td (FIN) Tj\n";
        $stream .= "70 0 Td (GRUPOS) Tj\n";
        $stream .= "55 0 Td (DOCENTES) Tj\n";
        $stream .= "65 0 Td (ALUMNOS) Tj\n";
        $stream .= "ET\n";

        $y -= 22;
        $i = ($p - 1) * $filasPorPagina + 1;

        if (empty($itemsPagina)) {
            $stream .= "0 0 0 rg\nBT\n/F1 9 Tf\n200 " . $y . " Td (No hay periodos en el historial.) Tj\nET\n";
        } else {
            foreach ($itemsPagina as $per) {
                $stream .= "0.95 0.95 0.95 rg\n50 " . ($y - 3) . " 512 16 re\nf\n";
                $stream .= "0.15 0.15 0.15 rg\nBT\n/F1 8 Tf\n";
                $stream .= "58 " . ($y + 1) . " Td (" . $i++ . ") Tj\n";
                $stream .= "30 0 Td (" . addcslashes(substr((string) $per['nombre'], 0, 32), "()\\") . ") Tj\n";
                $stream .= "170 0 Td (" . (string) $per['fecha_inicio'] . ") Tj\n";
                $stream .= "70 0 Td (" . (string) $per['fecha_fin'] . ") Tj\n";
                $stream .= "70 0 Td (" . (int) $per['total_grupos'] . ") Tj\n";
                $stream .= "55 0 Td (" . (int) $per['total_docentes'] . ") Tj\n";
                $stream .= "65 0 Td (" . (int) $per['total_alumnos'] . ") Tj\n";
                $stream .= "ET\n";
                $y -= 18;
            }
        }

        // Pie de página
        $stream .= "0.5 0.5 0.5 rg\nBT\n/F1 8 Tf\n260 30 Td (Pagina " . $p . " de " . $totalPaginas . ") Tj\nET\n";

        $offsets[$pageObjId] = strlen($pdf);
        $pdf .= $pageObjId . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents " . $streamObjId . " 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>\nendobj\n";

        $offsets[$streamObjId] = strlen($pdf);
        $pdf .= $streamObjId . " 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $totalObjs = 4 + ($totalPaginas * 2);
    $pdf .= "xref\n0 " . ($totalObjs + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($k = 1; $k <= $totalObjs; $k++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$k] ?? 0);
    }
    $pdf .= "trailer\n<< /Size " . ($totalObjs + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . (string) strlen($pdf));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $pdf;
    exit;
}

/**
 * =========================================================================
 * 4. EXPORTACIONES DE SESIONES DE ASISTENCIA DOCENTES (CICLO ACTIVO / CERRADO)
 * =========================================================================
 */
function exportarSesionesHistorialCoordinadorCsv(
    PDO $pdo,
    string $estadoPeriodo = 'Vigente',
    int $idPeriodo = 0,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroGrupo = 0,
    string $filtroEstado = ''
): void {
    $sesiones = obtenerSesionesHistorialCoordinador($pdo, $estadoPeriodo, $idPeriodo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
    $nombreArchivo = 'historial_pases_lista_' . strtolower($estadoPeriodo) . '_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, ['#', 'Fecha Emisión', 'Docente', 'No. Docente', 'Grupo', 'Nivel', 'Periodo', 'Total Alumnos', 'Presentes', 'Inasistencias', 'Retardos', 'Justificados', 'Estado']);
        $i = 1;
        foreach ($sesiones as $s) {
            fputcsv($salida, [
                $i++,
                date('d/m/Y H:i', strtotime((string) $s['fecha_hora_inicio'])),
                sanitizarFormulaHistorial((string) $s['nombre_docente']),
                sanitizarFormulaHistorial((string) $s['numero_docente']),
                sanitizarFormulaHistorial((string) $s['nombre_grupo']),
                sanitizarFormulaHistorial((string) $s['nombre_level']),
                sanitizarFormulaHistorial((string) $s['nombre_periodo']),
                (int) $s['total_alumnos'],
                (int) $s['total_presentes'],
                (int) $s['total_inasistencias'],
                (int) $s['total_retardos'],
                (int) $s['total_justificados'],
                (string) $s['estado']
            ]);
        }
        fclose($salida);
    }
    exit;
}

function exportarSesionesHistorialCoordinadorXlsx(
    PDO $pdo,
    string $estadoPeriodo = 'Vigente',
    int $idPeriodo = 0,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroGrupo = 0,
    string $filtroEstado = ''
): void {
    $sesiones = obtenerSesionesHistorialCoordinador($pdo, $estadoPeriodo, $idPeriodo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
    $nombreArchivo = 'historial_pases_lista_' . strtolower($estadoPeriodo) . '_' . date('Y-m-d') . '.xlsx';

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";
    $sheetXml .= '<row r="1">';
    $headers = ['#', 'Fecha Emisión', 'Docente', 'No. Docente', 'Grupo', 'Nivel', 'Periodo', 'Total Alumnos', 'Presentes', 'Inasistencias', 'Retardos', 'Justificados', 'Estado'];
    foreach ($headers as $idx => $h) {
        $colLetter = chr(65 + $idx);
        $sheetXml .= '<c r="' . $colLetter . '1" t="inlineStr"><is><t>' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $sheetXml .= '</row>' . "\n";

    $r = 2;
    $i = 1;
    foreach ($sesiones as $s) {
        $sheetXml .= '<row r="' . $r . '">';
        $sheetXml .= '<c r="A' . $r . '"><v>' . $i++ . '</v></c>';
        $sheetXml .= '<c r="B' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(date('d/m/Y H:i', strtotime((string) $s['fecha_hora_inicio'])), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $s['nombre_docente']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $s['numero_docente']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="E' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $s['nombre_grupo']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="F' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $s['nombre_level']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="G' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $s['nombre_periodo']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="H' . $r . '"><v>' . (int) $s['total_alumnos'] . '</v></c>';
        $sheetXml .= '<c r="I' . $r . '"><v>' . (int) $s['total_presentes'] . '</v></c>';
        $sheetXml .= '<c r="J' . $r . '"><v>' . (int) $s['total_inasistencias'] . '</v></c>';
        $sheetXml .= '<c r="K' . $r . '"><v>' . (int) $s['total_retardos'] . '</v></c>';
        $sheetXml .= '<c r="L' . $r . '"><v>' . (int) $s['total_justificados'] . '</v></c>';
        $sheetXml .= '<c r="M' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $s['estado'], ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '</row>' . "\n";
        $r++;
    }
    $sheetXml .= '</sheetData></worksheet>';

    emitirZipXlsx($nombreArchivo, $sheetXml, 'PasesDeLista');
}

function exportarSesionesHistorialCoordinadorPdf(
    PDO $pdo,
    string $estadoPeriodo = 'Vigente',
    int $idPeriodo = 0,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroGrupo = 0,
    string $filtroEstado = ''
): void {
    $sesiones = obtenerSesionesHistorialCoordinador($pdo, $estadoPeriodo, $idPeriodo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
    $nombreArchivo = 'historial_pases_lista_' . strtolower($estadoPeriodo) . '_' . date('Y-m-d') . '.pdf';

    $filasPorPagina = 22;
    $paginas = !empty($sesiones) ? array_chunk($sesiones, $filasPorPagina) : [[]];
    $totalPaginas = count($paginas);
    $fechaHoy = date('d/m/Y H:i');

    $pdf = "%PDF-1.4\n";
    $offsets = [];
    $pageKids = [];
    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageKids[] = (4 + ($p * 2 - 1)) . " 0 R";
    }

    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [" . implode(' ', $pageKids) . "] /Count " . $totalPaginas . " >>\nendobj\n";
    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";
    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

    $subtitulo = $estadoPeriodo === 'Vigente' ? 'Historial de Pases de Lista - Ciclo Vigente' : 'Historial de Pases de Lista - Periodos Concluidos';

    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + ($p * 2 - 1);
        $streamObjId = 4 + ($p * 2);
        $itemsPagina = $paginas[$p - 1];

        $stream = "BT\n";
        $stream .= "/F2 14 Tf\n50 740 Td\n(CONTROL DE ASISTENCIA QR - COORDINACION DE INGLES) Tj\n";
        $stream .= "/F2 11 Tf\n0 -18 Td\n(" . $subtitulo . ") Tj\n";
        $stream .= "/F1 8 Tf\n0 -14 Td\n(Fecha de emision: " . $fechaHoy . "   |   Total: " . count($sesiones) . " sesiones) Tj\n";
        $stream .= "ET\n";
        $stream .= "0.85 0.15 0.45 RG\n1.5 w\n50 690 m 562 690 l S\n";
        $y = 665;

        $stream .= "0.12 0.16 0.24 rg\n50 " . ($y - 5) . " 512 20 re\nf\n";
        $stream .= "1 1 1 rg\nBT\n/F2 8 Tf\n";
        $stream .= "55 " . $y . " Td (#) Tj\n";
        $stream .= "25 0 Td (Fecha) Tj\n";
        $stream .= "75 0 Td (Docente) Tj\n";
        $stream .= "135 0 Td (Grupo) Tj\n";
        $stream .= "65 0 Td (P / I / R / J) Tj\n";
        $stream .= "85 0 Td (Estado) Tj\n";
        $stream .= "ET\n";
        $y -= 22;

        if (empty($itemsPagina)) {
            $stream .= "0.4 0.4 0.4 rg\nBT\n/F1 10 Tf\n55 " . $y . " Td (No se encontraron sesiones registradas con los filtros actuales.) Tj\nET\n";
        } else {
            $numFila = (($p - 1) * $filasPorPagina) + 1;
            foreach ($itemsPagina as $s) {
                $stream .= "0.15 0.15 0.15 rg\nBT\n/F1 8 Tf\n";
                $stream .= "55 " . $y . " Td (" . $numFila++ . ") Tj\n";
                $stream .= "25 0 Td (" . date('d/m/Y H:i', strtotime((string) $s['fecha_hora_inicio'])) . ") Tj\n";
                $docStr = mb_substr((string) $s['nombre_docente'], 0, 24, 'UTF-8');
                $docWin = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $docStr) ?: $docStr;
                $stream .= "75 0 Td (" . addcslashes($docWin, "()\\") . ") Tj\n";
                $gpoStr = (string) $s['nombre_grupo'] . ' (' . (string) $s['nombre_level'] . ')';
                $stream .= "135 0 Td (" . addcslashes(substr($gpoStr, 0, 14), "()\\") . ") Tj\n";
                $conteos = (int) $s['total_presentes'] . ' / ' . (int) $s['total_inasistencias'] . ' / ' . (int) $s['total_retardos'] . ' / ' . (int) $s['total_justificados'];
                $stream .= "65 0 Td (" . $conteos . ") Tj\n";
                $stream .= "85 0 Td (" . addcslashes((string) $s['estado'], "()\\") . ") Tj\n";
                $stream .= "ET\n";
                $y -= 18;
            }
        }

        $stream .= "0.5 0.5 0.5 rg\nBT\n/F1 8 Tf\n260 30 Td (Pagina " . $p . " de " . $totalPaginas . ") Tj\nET\n";

        $offsets[$pageObjId] = strlen($pdf);
        $pdf .= $pageObjId . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents " . $streamObjId . " 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>\nendobj\n";
        $offsets[$streamObjId] = strlen($pdf);
        $pdf .= $streamObjId . " 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $totalObjs = 4 + ($totalPaginas * 2);
    $pdf .= "xref\n0 " . ($totalObjs + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($k = 1; $k <= $totalObjs; $k++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$k] ?? 0);
    }
    $pdf .= "trailer\n<< /Size " . ($totalObjs + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . (string) strlen($pdf));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $pdf;
    exit;
}

/**
 * =========================================================================
 * 4. EXPORTADORES DE REPORTES GENERALES DE PERIODOS TERMINADOS
 * =========================================================================
 */

/**
 * Exporta el reporte general consolidado de un periodo terminado a CSV.
 */
function exportarReporteGeneralPeriodoTerminadoCsv(
    PDO $pdo,
    int $idPeriodo,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroNivel = 0,
    string $nombrePeriodo = ''
): void {
    $filas = obtenerGruposReportePeriodoTerminado($pdo, $idPeriodo, $busqueda, $filtroDocente, $filtroNivel);
    $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $nombrePeriodo ?: ('periodo_' . $idPeriodo));
    $nombreArchivo = 'reporte_general_periodo_' . $slug . '_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, [
            '#',
            'Periodo Escolar',
            'Grupo',
            'Nivel',
            'No. Docente',
            'Docente Titular',
            'Alumnos Inscritos',
            'Clases Impartidas',
            'Total Asistencias',
            'Total Faltas',
            'Total Retardos',
            'Total Justificados',
            '% Asistencia Promedio',
            'Rendimiento'
        ]);

        $i = 1;
        foreach ($filas as $f) {
            $pct = (float) $f['promedio_asistencia'];
            $rendimiento = $pct >= 85 ? 'Optimo' : ($pct >= 70 ? 'Regular' : 'Critico');
            fputcsv($salida, [
                $i++,
                sanitizarFormulaHistorial($nombrePeriodo),
                sanitizarFormulaHistorial((string) $f['nombre_grupo']),
                sanitizarFormulaHistorial((string) $f['nombre_level']),
                sanitizarFormulaHistorial((string) $f['numero_docente']),
                sanitizarFormulaHistorial((string) $f['nombre_docente']),
                (int) $f['total_alumnos'],
                (int) $f['total_clases'],
                (int) $f['total_asistencias'],
                (int) $f['total_faltas'],
                (int) $f['total_retardos'],
                (int) $f['total_justificados'],
                $pct . '%',
                $rendimiento
            ]);
        }
        fclose($salida);
    }
    exit;
}

/**
 * Exporta el reporte general consolidado de un periodo terminado a Excel (.xlsx).
 */
function exportarReporteGeneralPeriodoTerminadoXlsx(
    PDO $pdo,
    int $idPeriodo,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroNivel = 0,
    string $nombrePeriodo = ''
): void {
    $filas = obtenerGruposReportePeriodoTerminado($pdo, $idPeriodo, $busqueda, $filtroDocente, $filtroNivel);
    $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $nombrePeriodo ?: ('periodo_' . $idPeriodo));
    $nombreArchivo = 'reporte_general_periodo_' . $slug . '_' . date('Y-m-d') . '.xlsx';

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";

    $sheetXml .= '<row r="1">';
    $headers = [
        '#',
        'Periodo Escolar',
        'Grupo',
        'Nivel',
        'No. Docente',
        'Docente Titular',
        'Alumnos Inscritos',
        'Clases Impartidas',
        'Asistencias',
        'Faltas',
        'Retardos',
        'Justificados',
        '% Asistencia Promedio',
        'Rendimiento'
    ];
    foreach ($headers as $idx => $h) {
        $colLetter = chr(65 + $idx);
        $sheetXml .= '<c r="' . $colLetter . '1" t="inlineStr"><is><t>' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $sheetXml .= '</row>' . "\n";

    $r = 2;
    $i = 1;
    foreach ($filas as $f) {
        $pct = (float) $f['promedio_asistencia'];
        $rendimiento = $pct >= 85 ? 'Óptimo' : ($pct >= 70 ? 'Regular' : 'Crítico');

        $sheetXml .= '<row r="' . $r . '">';
        $sheetXml .= '<c r="A' . $r . '"><v>' . $i++ . '</v></c>';
        $sheetXml .= '<c r="B' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial($nombrePeriodo), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $f['nombre_grupo']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $f['nombre_level']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="E' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $f['numero_docente']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="F' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaHistorial((string) $f['nombre_docente']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="G' . $r . '"><v>' . (int) $f['total_alumnos'] . '</v></c>';
        $sheetXml .= '<c r="H' . $r . '"><v>' . (int) $f['total_clases'] . '</v></c>';
        $sheetXml .= '<c r="I' . $r . '"><v>' . (int) $f['total_asistencias'] . '</v></c>';
        $sheetXml .= '<c r="J' . $r . '"><v>' . (int) $f['total_faltas'] . '</v></c>';
        $sheetXml .= '<c r="K' . $r . '"><v>' . (int) $f['total_retardos'] . '</v></c>';
        $sheetXml .= '<c r="L' . $r . '"><v>' . (int) $f['total_justificados'] . '</v></c>';
        $sheetXml .= '<c r="M' . $r . '" t="inlineStr"><is><t>' . $pct . '%</t></is></c>';
        $sheetXml .= '<c r="N' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars($rendimiento, ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '</row>' . "\n";
        $r++;
    }
    $sheetXml .= '</sheetData></worksheet>';

    emitirZipXlsx($nombreArchivo, $sheetXml, 'ReportePeriodoTerminado');
}

/**
 * Exporta el reporte general consolidado de un periodo terminado a PDF institucional.
 */
function exportarReporteGeneralPeriodoTerminadoPdf(
    PDO $pdo,
    int $idPeriodo,
    string $busqueda = '',
    string $filtroDocente = '',
    int $filtroNivel = 0,
    string $nombrePeriodo = ''
): void {
    $filas = obtenerGruposReportePeriodoTerminado($pdo, $idPeriodo, $busqueda, $filtroDocente, $filtroNivel);
    $metricas = obtenerMetricasPeriodoTerminado($pdo, $idPeriodo);
    $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $nombrePeriodo ?: ('periodo_' . $idPeriodo));
    $nombreArchivo = 'reporte_general_periodo_' . $slug . '_' . date('Y-m-d') . '.pdf';

    $filasPorPagina = 20;
    $totalPaginas = max(1, (int) ceil(count($filas) / $filasPorPagina));

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $kidsStr = '';
    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + ($p * 2) - 1;
        $kidsStr .= $pageObjId . " 0 R ";
    }
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [" . trim($kidsStr) . "] /Count " . $totalPaginas . " >>\nendobj\n";

    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";

    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + ($p * 2) - 1;
        $streamObjId = 4 + ($p * 2);
        $inicioIndex = ($p - 1) * $filasPorPagina;
        $itemsPagina = array_slice($filas, $inicioIndex, $filasPorPagina);

        $stream = "";
        // Encabezado institucional
        $stream .= "0.85 0.14 0.46 rg\n10 742 592 40 re\nf\n";
        $stream .= "1 1 1 rg\nBT\n/F2 13 Tf\n30 762 Td (ASISTENCIA QR - REPORTE GENERAL DE PERIODO CONCLUIDO) Tj\nET\n";
        $stream .= "1 1 1 rg\nBT\n/F1 9 Tf\n30 748 Td (Ciclo Escolar: " . addcslashes(repAcadTextoPdf($nombrePeriodo), "()\\") . " | Emitido el " . date('d/m/Y H:i') . ") Tj\nET\n";

        // Resumen KPIs en primera página
        $y = 720;
        if ($p === 1) {
            $stream .= "0.95 0.95 0.97 rg\n30 685 552 42 re\nf\n";
            $stream .= "0.8 0.8 0.85 RG\n0.8 w\n30 685 552 42 re\nS\n";

            $stream .= "0.15 0.15 0.2 rg\nBT\n/F2 8 Tf\n45 712 Td (GRUPOS) Tj\n";
            $stream .= "100 0 Td (DOCENTES) Tj\n";
            $stream .= "110 0 Td (ALUMNOS) Tj\n";
            $stream .= "105 0 Td (CLASES) Tj\n";
            $stream .= "110 0 Td (% ASISTENCIA) Tj\n";
            $stream .= "ET\n";

            $stream .= "0.85 0.14 0.46 rg\nBT\n/F2 12 Tf\n45 694 Td (" . (int) $metricas['total_grupos'] . ") Tj\n";
            $stream .= "100 0 Td (" . (int) $metricas['total_docentes'] . ") Tj\n";
            $stream .= "110 0 Td (" . (int) $metricas['total_alumnos'] . ") Tj\n";
            $stream .= "105 0 Td (" . (int) $metricas['total_clases'] . ") Tj\n";
            $stream .= "110 0 Td (" . number_format((float) $metricas['promedio_general'], 1) . "%) Tj\n";
            $stream .= "ET\n";
            $y = 660;
        }

        // Cabecera de tabla
        $stream .= "0.92 0.93 0.96 rg\n30 " . ($y - 5) . " 552 18 re\nf\n";
        $stream .= "0.2 0.2 0.3 rg\nBT\n/F2 8 Tf\n";
        $stream .= "35 " . $y . " Td (#) Tj\n";
        $stream .= "20 0 Td (Grupo / Nivel) Tj\n";
        $stream .= "140 0 Td (Docente Titular) Tj\n";
        $stream .= "150 0 Td (Alumnos) Tj\n";
        $stream .= "50 0 Td (Clases) Tj\n";
        $stream .= "50 0 Td (Asist / Fal) Tj\n";
        $stream .= "65 0 Td (% Promedio) Tj\n";
        $stream .= "ET\n";
        $y -= 20;

        if (empty($itemsPagina)) {
            $stream .= "0.4 0.4 0.4 rg\nBT\n/F1 9 Tf\n45 " . $y . " Td (No se encontraron registros de grupos en este periodo.) Tj\nET\n";
        } else {
            $numFila = (($p - 1) * $filasPorPagina) + 1;
            foreach ($itemsPagina as $f) {
                $stream .= "0.15 0.15 0.15 rg\nBT\n/F1 8 Tf\n";
                $stream .= "35 " . $y . " Td (" . $numFila++ . ") Tj\n";
                $grpStr = (string) $f['nombre_grupo'] . ' (' . (string) $f['nombre_level'] . ')';
                $stream .= "20 0 Td (" . addcslashes(repAcadTextoPdf(mb_substr($grpStr, 0, 22, 'UTF-8')), "()\\") . ") Tj\n";
                $docStr = (string) $f['nombre_docente'];
                $stream .= "140 0 Td (" . addcslashes(repAcadTextoPdf(mb_substr($docStr, 0, 26, 'UTF-8')), "()\\") . ") Tj\n";
                $stream .= "150 0 Td (" . (int) $f['total_alumnos'] . ") Tj\n";
                $stream .= "50 0 Td (" . (int) $f['total_clases'] . ") Tj\n";
                $conteos = (int) $f['total_asistencias'] . ' / ' . (int) $f['total_faltas'];
                $stream .= "50 0 Td (" . $conteos . ") Tj\n";
                $pct = (float) $f['promedio_asistencia'];
                $stream .= "65 0 Td (" . number_format($pct, 1) . "%) Tj\n";
                $stream .= "ET\n";
                $y -= 18;
            }
        }

        // Pie de página
        $stream .= "0.5 0.5 0.5 rg\nBT\n/F1 8 Tf\n260 25 Td (Pagina " . $p . " de " . $totalPaginas . ") Tj\nET\n";

        $offsets[$pageObjId] = strlen($pdf);
        $pdf .= $pageObjId . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents " . $streamObjId . " 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>\nendobj\n";
        $offsets[$streamObjId] = strlen($pdf);
        $pdf .= $streamObjId . " 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $totalObjs = 4 + ($totalPaginas * 2);
    $pdf .= "xref\n0 " . ($totalObjs + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($k = 1; $k <= $totalObjs; $k++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$k] ?? 0);
    }
    $pdf .= "trailer\n<< /Size " . ($totalObjs + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . (string) strlen($pdf));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $pdf;
    exit;
}
