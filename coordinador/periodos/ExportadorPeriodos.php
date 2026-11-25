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
    /**
     * Sanitiza valores de texto para prevenir inyección de fórmulas en CSV y hojas de cálculo.
     *
     * @param string $valor Texto original.
     * @return string Texto neutralizado.
     */
    function sanitizarParaFormula(string $valor): string
    {
        if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@'], true)) {
            return "'" . $valor;
        }
        return $valor;
    }
}

/**
 * Exporta el catálogo de periodos escolares en formato CSV respetando filtros y búsqueda.
 */
function exportarPeriodosCsv(PDO $pdo, string $busqueda = '', string $filtroEstado = ''): void
{
    $periodos = obtenerPeriodos($pdo, $busqueda, $filtroEstado);
    $fechaHoy = date('Y-m-d');
    $nombreArchivo = 'periodos_' . $fechaHoy . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Marca BOM para compatibilidad completa con Microsoft Excel en UTF-8
    echo "\xEF\xBB\xBF";

    $salida = fopen('php://output', 'w');
    if ($salida) {
        // Encabezados descriptivos
        fputcsv($salida, [
            'ID Periodo',
            'Nombre del Periodo',
            'Fecha de Inicio',
            'Fecha de Fin',
            'Estado',
            'Docentes Asignados',
            'Alumnos Asignados',
            'Fecha de Exportación',
        ]);

        foreach ($periodos as $p) {
            fputcsv($salida, [
                $p['id_periodo'],
                sanitizarParaFormula((string) $p['nombre']),
                $p['fecha_inicio'],
                $p['fecha_fin'],
                sanitizarParaFormula((string) $p['estado']),
                (int) ($p['total_docentes'] ?? 0),
                (int) ($p['total_alumnos'] ?? 0),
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
function exportarPeriodosXlsx(PDO $pdo, string $busqueda = '', string $filtroEstado = ''): void
{
    $periodos = obtenerPeriodos($pdo, $busqueda, $filtroEstado);
    $fechaHoy = date('Y-m-d');
    $nombreArchivo = 'periodos_' . $fechaHoy . '.xlsx';

    // 1. Construir xl/worksheets/sheet1.xml
    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";

    // Encabezados
    $headers = ['ID Periodo', 'Nombre del Periodo', 'Fecha Inicio', 'Fecha Fin', 'Estado', 'Docentes Asignados', 'Alumnos Asignados', 'Fecha Exportación'];
    $sheetXml .= '<row r="1">';
    $c = 1;
    foreach ($headers as $h) {
        $colLetter = chr(64 + $c);
        $safeH = htmlspecialchars($h, ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="' . $colLetter . '1" t="inlineStr"><is><t>' . $safeH . '</t></is></c>';
        $c++;
    }
    $sheetXml .= '</row>' . "\n";

    // Filas de datos
    $r = 2;
    foreach ($periodos as $p) {
        $sheetXml .= '<row r="' . $r . '">';
        // A: ID (número)
        $sheetXml .= '<c r="A' . $r . '"><v>' . (int) $p['id_periodo'] . '</v></c>';
        // B: Nombre (string)
        $safeNombre = htmlspecialchars(sanitizarParaFormula((string) $p['nombre']), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="B' . $r . '" t="inlineStr"><is><t>' . $safeNombre . '</t></is></c>';
        // C: Fecha Inicio (string)
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . (string) $p['fecha_inicio'] . '</t></is></c>';
        // D: Fecha Fin (string)
        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . (string) $p['fecha_fin'] . '</t></is></c>';
        // E: Estado (string)
        $safeEstado = htmlspecialchars(sanitizarParaFormula((string) $p['estado']), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="E' . $r . '" t="inlineStr"><is><t>' . $safeEstado . '</t></is></c>';
        // F: Docentes (número)
        $sheetXml .= '<c r="F' . $r . '"><v>' . (int) ($p['total_docentes'] ?? 0) . '</v></c>';
        // G: Alumnos (número)
        $sheetXml .= '<c r="G' . $r . '"><v>' . (int) ($p['total_alumnos'] ?? 0) . '</v></c>';
        // H: Fecha (string)
        $sheetXml .= '<c r="H' . $r . '" t="inlineStr"><is><t>' . $fechaHoy . '</t></is></c>';
        $sheetXml .= '</row>' . "\n";
        $r++;
    }

    $sheetXml .= '</sheetData>' . "\n";
    $sheetXml .= '</worksheet>';

    // 2. Archivos estándar OpenXML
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

    // Empaquetador ZIP estándar PKZIP 2.0 (compatible con zlib nativo)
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
function exportarPeriodosPdf(PDO $pdo, string $busqueda = '', string $filtroEstado = ''): void
{
    $periodos = obtenerPeriodos($pdo, $busqueda, $filtroEstado);
    $fechaHoy = date('Y-m-d H:i:s');
    $nombreArchivo = 'periodos_' . date('Y-m-d') . '.pdf';

    $filtroTexto = 'Todos los estados';
    if ($filtroEstado === 'Activo') {
        $filtroTexto = 'Solo Activos';
    } elseif ($filtroEstado === 'Cerrado') {
        $filtroTexto = 'Solo Cerrados';
    }
    if ($busqueda !== '') {
        $filtroTexto .= ' (Búsqueda: "' . $busqueda . '")';
    }

    // Paginación: 28 registros por página para garantizar legibilidad y márgenes de impresión
    $registrosPorPagina = 28;
    $paginas = !empty($periodos) ? array_chunk($periodos, $registrosPorPagina) : [[]];
    $totalPaginas = count($paginas);

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    // Objeto 1: Catálogo principal
    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    // IDs de páginas: cada página i tendrá su Page Object y su Contents Stream Object
    // Objetos 3 y 4 son las fuentes globales
    $pageKids = [];
    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + ($p * 2 - 1);
        $pageKids[] = $pageObjId . ' 0 R';
    }

    // Objeto 2: Árbol de Páginas
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [" . implode(' ', $pageKids) . "] /Count " . $totalPaginas . " >>\nendobj\n";

    // Objeto 3: Fuente Helvetica Normal
    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";

    // Objeto 4: Fuente Helvetica Negrita
    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

    // Generar cada una de las páginas y sus streams de contenido
    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + ($p * 2 - 1);
        $streamObjId = 4 + ($p * 2);
        $itemsPagina = $paginas[$p - 1];

        // Construcción del stream de contenido
        $stream = "BT\n";

        if ($p === 1) {
            // Título Principal
            $stream .= "/F2 16 Tf\n50 740 Td\n(CONTROL DE ASISTENCIA QR - PROGRAMA DE INGLES) Tj\n";
            // Subtítulo
            $stream .= "/F2 12 Tf\n0 -20 Td\n(Catalogo Oficial de Periodos Escolares) Tj\n";
            // Metadatos del reporte
            $stream .= "/F1 9 Tf\n0 -16 Td\n(Fecha de emision: " . $fechaHoy . "   |   Filtros: " . addcslashes($filtroTexto, "()\\") . "   |   Total: " . count($periodos) . ") Tj\n";
            $stream .= "ET\n";

            // Línea separadora institucional
            $stream .= "0.85 0.25 0.45 RG\n1.5 w\n50 690 m 562 690 l S\n";
            $y = 660;
        } else {
            // Encabezado compacto en páginas continuas
            $stream .= "/F2 11 Tf\n50 745 Td\n(CONTROL DE ASISTENCIA QR - Periodos Escolares - Continuacion) Tj\n";
            $stream .= "/F1 8 Tf\n0 -14 Td\n(Emision: " . $fechaHoy . "   |   Filtros: " . addcslashes($filtroTexto, "()\\") . ") Tj\n";
            $stream .= "ET\n";

            $stream .= "0.85 0.25 0.45 RG\n1.0 w\n50 722 m 562 722 l S\n";
            $y = 695;
        }

        // Encabezado de la tabla (Caja de fondo azul marino institucional)
        $stream .= "0.12 0.16 0.24 rg\n50 " . ($y - 5) . " 512 22 re\nf\n";

        // Texto de encabezados de columna
        $stream .= "1 1 1 rg\nBT\n/F2 9 Tf\n";
        $stream .= "58 " . ($y + 2) . " Td (ID) Tj\n";
        $stream .= "40 0 Td (NOMBRE DEL PERIODO) Tj\n";
        $stream .= "150 0 Td (FECHA INICIO) Tj\n";
        $stream .= "80 0 Td (FECHA FIN) Tj\n";
        $stream .= "80 0 Td (ESTADO) Tj\n";
        $stream .= "70 0 Td (ASIGNACIONES) Tj\n";
        $stream .= "ET\n";

        // Filas de datos
        $y -= 22;
        $zebra = false;

        if (empty($itemsPagina)) {
            $stream .= "0.5 0.5 0.5 rg\nBT\n/F1 10 Tf\n";
            $stream .= "180 " . ($y - 10) . " Td (No hay periodos escolares registrados con los filtros aplicados.) Tj\n";
            $stream .= "ET\n";
        } else {
            foreach ($itemsPagina as $item) {
                if ($zebra) {
                    $stream .= "0.96 0.97 0.99 rg\n50 " . ($y - 4) . " 512 18 re\nf\n";
                }
                $zebra = !$zebra;

                $stream .= "0.15 0.18 0.25 rg\nBT\n/F1 9 Tf\n";
                $stream .= "58 " . ($y + 1) . " Td (" . (int) $item['id_periodo'] . ") Tj\n";

                $nombreTxt = (string) $item['nombre'];
                $stream .= "40 0 Td (" . addcslashes($nombreTxt, "()\\") . ") Tj\n";

                $fInicioTxt = (string) $item['fecha_inicio'];
                $stream .= "150 0 Td (" . addcslashes($fInicioTxt, "()\\") . ") Tj\n";

                $fFinTxt = (string) $item['fecha_fin'];
                $stream .= "80 0 Td (" . addcslashes($fFinTxt, "()\\") . ") Tj\n";

                $estadoTxt = (string) $item['estado'];
                $stream .= "80 0 Td (" . addcslashes($estadoTxt, "()\\") . ") Tj\n";

                $asigTxt = (int) ($item['total_docentes'] ?? 0) . " Docentes / " . (int) ($item['total_alumnos'] ?? 0) . " Alumnos";
                $stream .= "70 0 Td (" . addcslashes($asigTxt, "()\\") . ") Tj\n";
                $stream .= "ET\n";

                // Línea sutil divisoria
                $stream .= "0.90 0.92 0.95 RG\n0.5 w\n50 " . ($y - 4) . " m 562 " . ($y - 4) . " l S\n";

                $y -= 18;
            }
        }

        // Pie de página con numeración dinámica "Página p de N"
        $stream .= "BT\n/F1 8 Tf\n50 35 Td\n(Documento oficial de la Coordinacion del Programa de Ingles. ASISTENCIA QR.) Tj\n";
        $stream .= "/F2 8 Tf\n420 0 Td\n(Pagina " . $p . " de " . $totalPaginas . ") Tj\n";
        $stream .= "ET\n";
        $stream .= "0.85 0.85 0.85 RG\n0.5 w\n50 48 m 562 48 l S\n";

        // Objeto Page
        $offsets[$pageObjId] = strlen($pdf);
        $pdf .= $pageObjId . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents " . $streamObjId . " 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>\nendobj\n";

        // Objeto Content Stream
        $offsets[$streamObjId] = strlen($pdf);
        $pdf .= $streamObjId . " 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";
    }

    $totalObjetos = 4 + ($totalPaginas * 2);

    // Tabla de referencias cruzadas (XREF)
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
    $filtroEstado = trim((string) ($_GET['estado'] ?? ''));
    if (!in_array($filtroEstado, ['Activo', 'Cerrado'], true)) {
        $filtroEstado = '';
    }

    if ($formato === 'csv') {
        exportarPeriodosCsv($pdo, $busqueda, $filtroEstado);
    } elseif ($formato === 'xlsx') {
        exportarPeriodosXlsx($pdo, $busqueda, $filtroEstado);
    } elseif ($formato === 'pdf') {
        exportarPeriodosPdf($pdo, $busqueda, $filtroEstado);
    }
}
