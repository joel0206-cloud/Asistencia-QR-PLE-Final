<?php
/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: ExportadorAsignaciones.php
 * Responsabilidad: Generación y descarga segura de reportes en XLSX, PDF y CSV.
 * Conforme con las directrices de la Skill: exportaciones-reportes.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasAsignaciones.php';

/**
 * Sanitiza valores de texto para prevenir inyección de fórmulas en CSV y hojas de cálculo.
 */
function sanitizarParaFormulaAsignaciones(string $valor): string
{
    if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@'], true)) {
        return "'" . $valor;
    }
    return $valor;
}

/**
 * Genera el contenido binario del CSV de asignaciones.
 */
function generarContenidoAsignacionesCsv(PDO $pdo, string $busqueda = '', string $periodo = '', string $nivel = '', string $grupo = '', string $docente = '', string $estado = ''): string
{
    $asignaciones = obtenerAsignaciones($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
    $memoria = fopen('php://temp', 'r+');
    if (!$memoria) {
        return '';
    }

    // Marca BOM para UTF-8 en Excel
    fwrite($memoria, "\xEF\xBB\xBF");

    fputcsv($memoria, [
        'ID Asignación',
        'Periodo Escolar',
        'Vigencia Inicio',
        'Vigencia Fin',
        'Nivel',
        'Grupo',
        'No. Docente',
        'Nombre Docente',
        'Correo Institucional',
        'Teléfono Docente',
        'Alumnos Inscritos',
        'Estado Asignación',
        'Fecha Registro',
    ]);

    foreach ($asignaciones as $a) {
        fputcsv($memoria, [
            $a['id_asignacion_docente'],
            sanitizarParaFormulaAsignaciones((string) $a['nombre_periodo']),
            $a['fecha_inicio'],
            $a['fecha_fin'],
            sanitizarParaFormulaAsignaciones((string) $a['nombre_level']),
            sanitizarParaFormulaAsignaciones((string) $a['nombre_grupo']),
            sanitizarParaFormulaAsignaciones((string) $a['numero_docente']),
            sanitizarParaFormulaAsignaciones((string) $a['docente_nombre']),
            sanitizarParaFormulaAsignaciones((string) $a['correo_institucional']),
            sanitizarParaFormulaAsignaciones((string) ($a['telefono'] ?? 'N/A')),
            (int) ($a['total_alumnos'] ?? 0),
            sanitizarParaFormulaAsignaciones((string) $a['estado']),
            $a['fecha_asignacion'],
        ]);
    }

    rewind($memoria);
    $contenido = stream_get_contents($memoria);
    fclose($memoria);
    return is_string($contenido) ? $contenido : '';
}

/**
 * Genera el paquete ZIP/OpenXML (.xlsx) auténtico en memoria.
 */
function generarContenidoAsignacionesXlsx(PDO $pdo, string $busqueda = '', string $periodo = '', string $nivel = '', string $grupo = '', string $docente = '', string $estado = ''): string
{
    $asignaciones = obtenerAsignaciones($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";

    $headers = [
        'ID Asignación',
        'Periodo Escolar',
        'Vigencia Inicio',
        'Vigencia Fin',
        'Nivel',
        'Grupo',
        'No. Docente',
        'Nombre Docente',
        'Correo Institucional',
        'Teléfono Docente',
        'Alumnos Inscritos',
        'Estado Asignación',
        'Fecha Registro',
    ];

    $sheetXml .= '<row r="1">';
    $c = 1;
    foreach ($headers as $h) {
        $colLetter = chr(64 + $c);
        $safeH = htmlspecialchars($h, ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="' . $colLetter . '1" t="inlineStr"><is><t>' . $safeH . '</t></is></c>';
        $c++;
    }
    $sheetXml .= '</row>' . "\n";

    $r = 2;
    foreach ($asignaciones as $a) {
        $sheetXml .= '<row r="' . $r . '">';
        $sheetXml .= '<c r="A' . $r . '"><v>' . (int) $a['id_asignacion_docente'] . '</v></c>';
        $sheetXml .= '<c r="B' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones((string) $a['nombre_periodo']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $a['fecha_inicio'], ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $a['fecha_fin'], ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="E' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones((string) $a['nombre_level']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="F' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones((string) $a['nombre_grupo']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="G' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones((string) $a['numero_docente']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="H' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones((string) $a['docente_nombre']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="I' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones((string) $a['correo_institucional']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="J' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones((string) ($a['telefono'] ?? 'N/A')), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="K' . $r . '"><v>' . (int) ($a['total_alumnos'] ?? 0) . '</v></c>';
        $sheetXml .= '<c r="L' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones((string) $a['estado']), ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '<c r="M' . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $a['fecha_asignacion'], ENT_XML1, 'UTF-8') . '</t></is></c>';
        $sheetXml .= '</row>' . "\n";
        $r++;
    }

    $sheetXml .= '</sheetData>' . "\n";
    $sheetXml .= '</worksheet>';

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

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Asignaciones" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>';

    $archivosZip = [
        '[Content_Types].xml'        => $contentTypesXml,
        '_rels/.rels'                => $relsXml,
        'xl/_rels/workbook.xml.rels' => $workbookRelsXml,
        'xl/workbook.xml'            => $workbookXml,
        'xl/worksheets/sheet1.xml'   => $sheetXml,
    ];

    $zipData = '';
    $cdData = '';
    $offset = 0;

    foreach ($archivosZip as $nombre => $contenido) {
        $cLen = strlen($contenido);
        $crc = crc32($contenido);
        $zContenido = gzdeflate($contenido);
        $zLen = strlen($zContenido);

        $lh = pack('VvvvVVVVvv', 0x04034b50, 20, 0, 8, 0, $crc, $zLen, $cLen, strlen($nombre), 0);
        $zipData .= $lh . $nombre . $zContenido;

        $cd = pack('VvvvvVVVVvvvvvVV', 0x02014b50, 20, 20, 0, 8, 0, $crc, $zLen, $cLen, strlen($nombre), 0, 0, 0, 0, 32, $offset);
        $cdData .= $cd . $nombre;

        $offset += strlen($lh) + strlen($nombre) + $zLen;
    }

    $cdLen = strlen($cdData);
    $eocd = pack('VvvvvVVv', 0x06054b50, 0, 0, count($archivosZip), count($archivosZip), $cdLen, $offset, 0);
    return $zipData . $cdData . $eocd;
}

/**
 * Genera el documento binario PDF 1.4 estructurado en memoria.
 */
function generarContenidoAsignacionesPdf(PDO $pdo, string $busqueda = '', string $periodo = '', string $nivel = '', string $grupo = '', string $docente = '', string $estado = ''): string
{
    $asignaciones = obtenerAsignaciones($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
    $fechaHoy = date('Y-m-d H:i:s');

    $filtroTexto = 'Todos los estados';
    if ($estado === 'Activa') {
        $filtroTexto = 'Solo Activas';
    } elseif ($estado === 'Inactiva') {
        $filtroTexto = 'Solo Inactivas';
    }
    if ($busqueda !== '') {
        $filtroTexto .= ' (Búsqueda: "' . $busqueda . '")';
    }

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";

    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 792 612] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>\nendobj\n";

    $stream = "BT\n";
    $stream .= "/F2 16 Tf\n50 560 Td\n(SISTEMA DE CONTROL DE ASISTENCIA QR - REPORTE DE ASIGNACIONES) Tj\n";
    $stream .= "/F2 11 Tf\n0 -20 Td\n(Asignaciones Academicas: Periodos, Niveles, Grupos, Docentes y Alumnos) Tj\n";
    $stream .= "/F1 9 Tf\n0 -16 Td\n(Fecha de emision: " . $fechaHoy . "   |   Filtros: " . addcslashes($filtroTexto, "()\\") . "   |   Total: " . count($asignaciones) . ") Tj\n";
    $stream .= "ET\n";

    $stream .= "0.85 0.25 0.45 RG\n1.5 w\n50 515 m 742 515 l S\n";

    $y = 485;
    $stream .= "0.12 0.16 0.24 rg\n50 " . ($y - 5) . " 692 22 re\nf\n";

    $stream .= "1 1 1 rg\nBT\n/F2 8.5 Tf\n";
    $stream .= "55 " . ($y + 2) . " Td (PERIODO ESCOLAR) Tj\n";
    $stream .= "135 0 Td (NIVEL / GRUPO) Tj\n";
    $stream .= "130 0 Td (DOCENTE ASIGNADO) Tj\n";
    $stream .= "170 0 Td (CONTACTO / CORREO) Tj\n";
    $stream .= "110 0 Td (ALUMNOS) Tj\n";
    $stream .= "65 0 Td (ESTADO) Tj\n";
    $stream .= "ET\n";

    $y -= 22;
    $zebra = false;

    if (empty($asignaciones)) {
        $stream .= "0.5 0.5 0.5 rg\nBT\n/F1 10 Tf\n";
        $stream .= "260 " . ($y - 12) . " Td (No hay asignaciones registradas con los criterios seleccionados.) Tj\n";
        $stream .= "ET\n";
    } else {
        foreach ($asignaciones as $a) {
            if ($zebra) {
                $stream .= "0.96 0.97 0.99 rg\n50 " . ($y - 4) . " 692 20 re\nf\n";
            }
            $zebra = !$zebra;

            $stream .= "0.15 0.18 0.25 rg\nBT\n/F1 8 Tf\n";
            $stream .= "55 " . ($y + 2) . " Td (" . addcslashes(mb_substr((string) $a['nombre_periodo'], 0, 22), "()\\") . ") Tj\n";
            $nivelGrupo = (string) $a['nombre_level'] . ' - ' . (string) $a['nombre_grupo'];
            $stream .= "135 0 Td (" . addcslashes($nivelGrupo, "()\\") . ") Tj\n";
            $stream .= "130 0 Td (" . addcslashes(mb_substr((string) $a['docente_nombre'], 0, 26), "()\\") . ") Tj\n";
            $stream .= "170 0 Td (" . addcslashes(mb_substr((string) $a['correo_institucional'], 0, 26), "()\\") . ") Tj\n";
            $stream .= "110 0 Td (" . (int) ($a['total_alumnos'] ?? 0) . " inscritos) Tj\n";
            $stream .= "65 0 Td (" . addcslashes((string) $a['estado'], "()\\") . ") Tj\n";
            $stream .= "ET\n";

            $stream .= "0.90 0.92 0.95 RG\n0.5 w\n50 " . ($y - 4) . " m 742 " . ($y - 4) . " l S\n";

            $y -= 20;
            if ($y < 65) {
                break;
            }
        }
    }

    $stream .= "BT\n/F1 8 Tf\n50 35 Td\n(Documento oficial de asignacion academica generado para la Coordinacion de Ingles. ASISTENCIA QR.) Tj\nET\n";
    $stream .= "0.85 0.85 0.85 RG\n0.5 w\n50 48 m 742 48 l S\n";

    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";

    $offsets[5] = strlen($pdf);
    $pdf .= "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";

    $offsets[6] = strlen($pdf);
    $pdf .= "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 7\n0000000000 65535 f \n";
    for ($i = 1; $i <= 6; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n";

    return $pdf;
}

/**
 * Descarga el CSV enviando encabezados HTTP.
 */
function exportarAsignacionesCsv(PDO $pdo, string $busqueda = '', string $periodo = '', string $nivel = '', string $grupo = '', string $docente = '', string $estado = ''): void
{
    $contenido = generarContenidoAsignacionesCsv($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
    $nombreArchivo = 'asignaciones_' . date('Y-m-d') . '.csv';

    if (!headers_sent()) {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    echo $contenido;
    exit;
}

/**
 * Descarga el XLSX enviando encabezados HTTP.
 */
function exportarAsignacionesXlsx(PDO $pdo, string $busqueda = '', string $periodo = '', string $nivel = '', string $grupo = '', string $docente = '', string $estado = ''): void
{
    $paqueteXlsx = generarContenidoAsignacionesXlsx($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
    $nombreArchivo = 'asignaciones_' . date('Y-m-d') . '.xlsx';

    if (!headers_sent()) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . strlen($paqueteXlsx));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    echo $paqueteXlsx;
    exit;
}

/**
 * Descarga el PDF enviando encabezados HTTP.
 */
function exportarAsignacionesPdf(PDO $pdo, string $busqueda = '', string $periodo = '', string $nivel = '', string $grupo = '', string $docente = '', string $estado = ''): void
{
    $pdf = generarContenidoAsignacionesPdf($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
    $nombreArchivo = 'asignaciones_' . date('Y-m-d') . '.pdf';

    if (!headers_sent()) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    echo $pdf;
    exit;
}

/**
 * Escucha las peticiones GET para exportaciones (xlsx, pdf, csv) antes de generar salida HTML.
 */
function manejarExportacionesAsignaciones(PDO $pdo): void
{
    if (!isset($_GET['exportar'])) {
        return;
    }

    $formato = strtolower(trim((string) $_GET['exportar']));
    $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
    $periodo = trim((string) ($_GET['periodo'] ?? ''));
    $nivel = trim((string) ($_GET['nivel'] ?? ''));
    $grupo = trim((string) ($_GET['grupo'] ?? ''));
    $docente = trim((string) ($_GET['docente'] ?? ''));
    $estado = trim((string) ($_GET['estado'] ?? ''));
    if (!in_array($estado, ['Activa', 'Inactiva'], true)) {
        $estado = '';
    }

    if ($formato === 'csv') {
        exportarAsignacionesCsv($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
    } elseif ($formato === 'xlsx') {
        exportarAsignacionesXlsx($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
    } elseif ($formato === 'pdf') {
        exportarAsignacionesPdf($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
    }
}
