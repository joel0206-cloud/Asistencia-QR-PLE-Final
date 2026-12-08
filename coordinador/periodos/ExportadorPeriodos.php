<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: ExportadorPeriodos.php
 * Responsabilidad: Generación y descarga segura de exportaciones oficiales en XLSX, PDF y CSV.
 * Conforme con las directrices de la Skill: exportaciones-reportes.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasPeriodos.php';

if (!function_exists('sanitizarParaFormula')) {
    function sanitizarParaFormula(string $valor): string
    {
        if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@'], true)) {
            return "'" . $valor;
        }
        return $valor;
    }
}

/**
 * Formatea los niveles vinculados de un periodo como texto plano legible para exportaciones.
 */
function formatearNivelesExportPeriodo(array $periodo): string
{
    $niveles = $periodo['niveles_vinculados'] ?? [];
    if (empty($niveles) || !is_array($niveles)) {
        return 'General / Todos';
    }
    $etiquetas = [];
    foreach ($niveles as $nv) {
        $nom = (string) ($nv['nombre_level'] ?? '');
        $sem = (string) ($nv['semestre_romano'] ?? '');
        $etiquetas[] = $sem !== '' ? "{$nom} (Sem. {$sem})" : $nom;
    }
    return implode(', ', $etiquetas);
}

/**
 * Convierte texto UTF-8 a WinAnsi (ISO-8859-1) seguro para flujos PDF nativos.
 */
function textoPdfWinAnsiPeriodos(string $texto): string
{
    $conv = @iconv('UTF-8', 'WINDOWS-1252//TRANSLIT//IGNORE', $texto);
    return $conv !== false ? $conv : $texto;
}

/**
 * Exporta el catálogo de periodos escolares en formato CSV respetando filtros y búsqueda.
 */
function exportarPeriodosCsv(PDO $pdo, string $busqueda = '', string $filtroEstado = 'vigentes'): void
{
    $periodos = obtenerPeriodos($pdo, $busqueda, $filtroEstado);
    $fechaHoy = date('Y-m-d');
    $nombreArchivo = 'periodos_' . $fechaHoy . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";

    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, [
            'ID Periodo',
            'Nombre del Periodo',
            'Niveles y Semestres CLE',
            'Fecha de Inicio',
            'Fecha de Fin',
            'Estado',
            'Docentes Activos',
            'Alumnos Activos',
            'Fecha de Exportación',
        ]);

        foreach ($periodos as $p) {
            fputcsv($salida, [
                $p['id_periodo'],
                sanitizarParaFormula((string) $p['nombre']),
                sanitizarParaFormula(formatearNivelesExportPeriodo($p)),
                $p['fecha_inicio'],
                $p['fecha_fin'],
                sanitizarParaFormula((string) $p['estado']),
                (int) ($p['total_docentes_activos'] ?? $p['total_docentes'] ?? 0),
                (int) ($p['total_alumnos_activos'] ?? $p['total_alumnos'] ?? 0),
                $fechaHoy,
            ]);
        }

        fclose($salida);
    }
    exit;
}

/**
 * Genera un archivo OpenXML (.xlsx) auténtico y válido mediante empaquetado ZIP en memoria.
 */
function exportarPeriodosXlsx(PDO $pdo, string $busqueda = '', string $filtroEstado = 'vigentes'): void
{
    $periodos = obtenerPeriodos($pdo, $busqueda, $filtroEstado);
    $fechaHoy = date('Y-m-d');
    $nombreArchivo = 'periodos_' . $fechaHoy . '.xlsx';

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";

    $headers = [
        'ID Periodo',
        'Nombre del Periodo',
        'Niveles y Semestres CLE',
        'Fecha Inicio',
        'Fecha Fin',
        'Estado',
        'Docentes Activos',
        'Alumnos Activos',
        'Fecha Exportación',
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
    foreach ($periodos as $p) {
        $sheetXml .= '<row r="' . $r . '">';
        $sheetXml .= '<c r="A' . $r . '"><v>' . (int) $p['id_periodo'] . '</v></c>';

        $safeNombre = htmlspecialchars(sanitizarParaFormula((string) $p['nombre']), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="B' . $r . '" t="inlineStr"><is><t>' . $safeNombre . '</t></is></c>';

        $safeNiveles = htmlspecialchars(sanitizarParaFormula(formatearNivelesExportPeriodo($p)), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . $safeNiveles . '</t></is></c>';

        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . (string) $p['fecha_inicio'] . '</t></is></c>';
        $sheetXml .= '<c r="E' . $r . '" t="inlineStr"><is><t>' . (string) $p['fecha_fin'] . '</t></is></c>';

        $safeEstado = htmlspecialchars(sanitizarParaFormula((string) $p['estado']), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="F' . $r . '" t="inlineStr"><is><t>' . $safeEstado . '</t></is></c>';

        $sheetXml .= '<c r="G' . $r . '"><v>' . (int) ($p['total_docentes_activos'] ?? $p['total_docentes'] ?? 0) . '</v></c>';
        $sheetXml .= '<c r="H' . $r . '"><v>' . (int) ($p['total_alumnos_activos'] ?? $p['total_alumnos'] ?? 0) . '</v></c>';
        $sheetXml .= '<c r="I' . $r . '" t="inlineStr"><is><t>' . $fechaHoy . '</t></is></c>';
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

    $wbRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>'
        . '<sheet name="PeriodosEscolares" sheetId="1" r:id="rId1"/>'
        . '</sheets>'
        . '</workbook>';

    $archivosZip = [
        '[Content_Types].xml'        => $contentTypesXml,
        '_rels/.rels'                => $relsXml,
        'xl/_rels/workbook.xml.rels' => $wbRelsXml,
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
    $paqueteXlsx = $zipData . $cdData . $eocd;

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . strlen($paqueteXlsx));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $paqueteXlsx;
    exit;
}

/**
 * Genera un documento PDF 1.4 auténtico, multi-página y estructurado para impresión oficial.
 */
function exportarPeriodosPdf(PDO $pdo, string $busqueda = '', string $filtroEstado = 'vigentes'): void
{
    $periodos = obtenerPeriodos($pdo, $busqueda, $filtroEstado);
    $fechaHoy = date('Y-m-d H:i:s');
    $nombreArchivo = 'periodos_' . date('Y-m-d') . '.pdf';

    $filtroTexto = 'Vigentes (Activos y Pausados)';
    if ($filtroEstado === 'Activo') {
        $filtroTexto = 'Solo Activos';
    } elseif ($filtroEstado === 'Pausado') {
        $filtroTexto = 'Solo Pausados';
    } elseif ($filtroEstado === 'Cerrado') {
        $filtroTexto = 'Solo Cerrados';
    } elseif ($filtroEstado === '') {
        $filtroTexto = 'Todos los estados';
    }
    if ($busqueda !== '') {
        $filtroTexto .= ' (Busqueda: "' . $busqueda . '")';
    }

    $registrosPorPagina = 25;
    $paginas = !empty($periodos) ? array_chunk($periodos, $registrosPorPagina) : [[]];
    $totalPaginas = count($paginas);

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $pageKids = [];
    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + ($p * 2 - 1);
        $pageKids[] = $pageObjId . ' 0 R';
    }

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

        if ($p === 1) {
            $stream .= "/F2 15 Tf\n40 740 Td\n(CONTROL DE ASISTENCIA QR - PROGRAMA DE INGLES CLE-ITSJC) Tj\n";
            $stream .= "/F2 11 Tf\n0 -18 Td\n(Catalogo Oficial de Periodos Escolares y Niveles Vinculados) Tj\n";
            $stream .= "/F1 8.5 Tf\n0 -15 Td\n(Emision: " . $fechaHoy . "   |   Filtro: " . addcslashes(textoPdfWinAnsiPeriodos($filtroTexto), "()\\") . "   |   Total: " . count($periodos) . ") Tj\n";
            $stream .= "ET\n";

            $stream .= "0.85 0.25 0.45 RG\n1.5 w\n40 692 m 572 692 l S\n";
            $y = 665;
        } else {
            $stream .= "/F2 11 Tf\n40 745 Td\n(CONTROL DE ASISTENCIA QR - Periodos Escolares - Continuacion) Tj\n";
            $stream .= "/F1 8 Tf\n0 -14 Td\n(Emision: " . $fechaHoy . "   |   Filtro: " . addcslashes(textoPdfWinAnsiPeriodos($filtroTexto), "()\\") . ") Tj\n";
            $stream .= "ET\n";

            $stream .= "0.85 0.25 0.45 RG\n1.0 w\n40 722 m 572 722 l S\n";
            $y = 695;
        }

        $stream .= "0.12 0.16 0.24 rg\n40 " . ($y - 5) . " 532 20 re\nf\n";

        $stream .= "1 1 1 rg\nBT\n/F2 8 Tf\n";
        $stream .= "45 " . ($y + 2) . " Td (ID) Tj\n";
        $stream .= "25 0 Td (PERIODO ESCOLAR) Tj\n";
        $stream .= "130 0 Td (NIVELES CLE) Tj\n";
        $stream .= "135 0 Td (VIGENCIA) Tj\n";
        $stream .= "105 0 Td (ESTADO) Tj\n";
        $stream .= "50 0 Td (CARGA) Tj\n";
        $stream .= "ET\n";

        $y -= 20;
        $zebra = false;

        if (empty($itemsPagina)) {
            $stream .= "0.5 0.5 0.5 rg\nBT\n/F1 9.5 Tf\n";
            $stream .= "150 " . ($y - 10) . " Td (No hay periodos escolares registrados con los filtros aplicados.) Tj\n";
            $stream .= "ET\n";
        } else {
            foreach ($itemsPagina as $item) {
                if ($zebra) {
                    $stream .= "0.96 0.97 0.99 rg\n40 " . ($y - 4) . " 532 18 re\nf\n";
                }
                $zebra = !$zebra;

                $stream .= "0.15 0.18 0.25 rg\nBT\n/F1 8 Tf\n";
                $stream .= "45 " . ($y + 1) . " Td (" . (int) $item['id_periodo'] . ") Tj\n";

                $nombreTxt = mb_substr((string) $item['nombre'], 0, 26, 'UTF-8');
                $stream .= "25 0 Td (" . addcslashes(textoPdfWinAnsiPeriodos($nombreTxt), "()\\") . ") Tj\n";

                $nivelesCodigos = array_map(static fn(array $nv): string => (string) $nv['nombre_level'], $item['niveles_vinculados'] ?? []);
                $nivelesTxt = !empty($nivelesCodigos) ? implode(', ', $nivelesCodigos) : 'General';
                $nivelesTxt = mb_substr($nivelesTxt, 0, 28, 'UTF-8');
                $stream .= "130 0 Td (" . addcslashes(textoPdfWinAnsiPeriodos($nivelesTxt), "()\\") . ") Tj\n";

                $vigenciaTxt = (string) $item['fecha_inicio'] . ' a ' . (string) $item['fecha_fin'];
                $stream .= "135 0 Td (" . addcslashes($vigenciaTxt, "()\\") . ") Tj\n";

                $estadoTxt = (string) $item['estado'];
                $stream .= "105 0 Td (" . addcslashes(textoPdfWinAnsiPeriodos($estadoTxt), "()\\") . ") Tj\n";

                $docCnt = (int) ($item['total_docentes_activos'] ?? $item['total_docentes'] ?? 0);
                $aluCnt = (int) ($item['total_alumnos_activos'] ?? $item['total_alumnos'] ?? 0);
                $asigTxt = "{$docCnt}D / {$aluCnt}A";
                $stream .= "50 0 Td (" . addcslashes($asigTxt, "()\\") . ") Tj\n";
                $stream .= "ET\n";

                $stream .= "0.90 0.92 0.95 RG\n0.5 w\n40 " . ($y - 4) . " m 572 " . ($y - 4) . " l S\n";
                $y -= 18;
            }
        }

        $stream .= "BT\n/F1 8 Tf\n40 35 Td\n(Documento oficial de la Coordinacion de Lenguas Extranjeras ITSJC. ASISTENCIA QR.) Tj\n";
        $stream .= "/F2 8 Tf\n440 0 Td\n(Pagina " . $p . " de " . $totalPaginas . ") Tj\n";
        $stream .= "ET\n";
        $stream .= "0.85 0.85 0.85 RG\n0.5 w\n40 48 m 572 48 l S\n";

        $offsets[$pageObjId] = strlen($pdf);
        $pdf .= $pageObjId . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents " . $streamObjId . " 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>\nendobj\n";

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

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $pdf;
    exit;
}

/**
 * Escucha las peticiones GET para exportaciones (xlsx, pdf, csv) antes de generar salida HTML.
 */
function manejarExportacionesPeriodos(PDO $pdo): void
{
    if (!isset($_GET['exportar'])) {
        return;
    }

    $formato = strtolower(trim((string) $_GET['exportar']));
    $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
    $filtroEstado = trim((string) ($_GET['estado'] ?? 'vigentes'));
    if (!in_array($filtroEstado, ['vigentes', 'Activo', 'Pausado', 'Cerrado'], true)) {
        $filtroEstado = 'vigentes';
    }

    if ($formato === 'csv') {
        exportarPeriodosCsv($pdo, $busqueda, $filtroEstado);
    } elseif ($formato === 'xlsx') {
        exportarPeriodosXlsx($pdo, $busqueda, $filtroEstado);
    } elseif ($formato === 'pdf') {
        exportarPeriodosPdf($pdo, $busqueda, $filtroEstado);
    }
}
