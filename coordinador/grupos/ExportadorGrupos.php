<?php
/**
 * ASISTENCIA QR - Módulo de Grupos
 * Archivo: ExportadorGrupos.php
 * Responsabilidad: Generación y descarga segura de exportaciones oficiales en XLSX, PDF y CSV.
 * Conforme con las directrices de la Skill: exportaciones-reportes.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasGrupos.php';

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
 * Exporta el catálogo de grupos en formato CSV respetando filtros y búsqueda.
 */
function exportarGruposCsv(PDO $pdo, string $busqueda = '', string $filtroNivel = '', string $filtroEstado = ''): void
{
    $grupos = obtenerGrupos($pdo, $busqueda, $filtroNivel, $filtroEstado);
    $fechaHoy = date('Y-m-d');
    $nombreArchivo = 'grupos_' . $fechaHoy . '.csv';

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
            'ID Grupo',
            'Nivel Asociado',
            'Nombre del Grupo',
            'Estado',
            'Total Alumnos Asignados',
            'Total Docentes Asignados',
            'Fecha de Exportación',
        ]);

        foreach ($grupos as $g) {
            fputcsv($salida, [
                $g['id_grupo'],
                sanitizarParaFormula((string) ($g['nombre_level'] ?? 'Sin Nivel')),
                sanitizarParaFormula((string) $g['nombre_grupo']),
                sanitizarParaFormula((string) $g['estado']),
                (int) ($g['total_alumnos'] ?? 0),
                (int) ($g['total_docentes'] ?? 0),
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
function exportarGruposXlsx(PDO $pdo, string $busqueda = '', string $filtroNivel = '', string $filtroEstado = ''): void
{
    $grupos = obtenerGrupos($pdo, $busqueda, $filtroNivel, $filtroEstado);
    $fechaHoy = date('Y-m-d');
    $nombreArchivo = 'grupos_' . $fechaHoy . '.xlsx';

    // 1. Construir xl/worksheets/sheet1.xml
    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";

    // Encabezados
    $headers = ['ID Grupo', 'Nivel Asociado', 'Nombre del Grupo', 'Estado', 'Total Alumnos', 'Total Docentes', 'Fecha de Exportación'];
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
    foreach ($grupos as $g) {
        $sheetXml .= '<row r="' . $r . '">';
        // A: ID Grupo (número)
        $sheetXml .= '<c r="A' . $r . '"><v>' . (int) $g['id_grupo'] . '</v></c>';
        // B: Nivel (string)
        $safeNivel = htmlspecialchars(sanitizarParaFormula((string) ($g['nombre_level'] ?? 'N/A')), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="B' . $r . '" t="inlineStr"><is><t>' . $safeNivel . '</t></is></c>';
        // C: Nombre Grupo (string)
        $safeNombre = htmlspecialchars(sanitizarParaFormula((string) $g['nombre_grupo']), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . $safeNombre . '</t></is></c>';
        // D: Estado (string)
        $safeEstado = htmlspecialchars(sanitizarParaFormula((string) $g['estado']), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . $safeEstado . '</t></is></c>';
        // E: Alumnos (número)
        $sheetXml .= '<c r="E' . $r . '"><v>' . (int) ($g['total_alumnos'] ?? 0) . '</v></c>';
        // F: Docentes (número)
        $sheetXml .= '<c r="F' . $r . '"><v>' . (int) ($g['total_docentes'] ?? 0) . '</v></c>';
        // G: Fecha (string)
        $sheetXml .= '<c r="G' . $r . '" t="inlineStr"><is><t>' . $fechaHoy . '</t></is></c>';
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

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Grupos" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>';

    // 3. Empaquetador ZIP estándar PKZIP 2.0 (compatible con zlib nativo)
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
 * Genera un documento PDF 1.4 auténtico, estructurado y formateado para impresión oficial.
 */
function exportarGruposPdf(PDO $pdo, string $busqueda = '', string $filtroNivel = '', string $filtroEstado = ''): void
{
    $grupos = obtenerGrupos($pdo, $busqueda, $filtroNivel, $filtroEstado);
    $fechaHoy = date('Y-m-d H:i:s');
    $nombreArchivo = 'grupos_' . date('Y-m-d') . '.pdf';

    $filtroTexto = 'Todos los estados';
    if ($filtroEstado === 'Activo') {
        $filtroTexto = 'Solo Activos';
    } elseif ($filtroEstado === 'Inactivo') {
        $filtroTexto = 'Solo Inactivos';
    }
    if ($filtroNivel !== '') {
        $filtroTexto .= ' (Nivel ID: ' . $filtroNivel . ')';
    }
    if ($busqueda !== '') {
        $filtroTexto .= ' (Búsqueda: "' . $busqueda . '")';
    }

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    // Objeto 1: Catálogo
    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    // Objeto 2: Árbol de Páginas
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";

    // Objeto 3: Página Carta (612 x 792 pt)
    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>\nendobj\n";

    // Construcción del contenido gráfico y de texto (Stream)
    $stream = "BT\n";

    // Título Principal
    $stream .= "/F2 16 Tf\n50 740 Td\n(CONTROL DE ASISTENCIA QR - PROGRAMA DE INGLES) Tj\n";

    // Subtítulo
    $stream .= "/F2 12 Tf\n0 -20 Td\n(Catalogo Oficial de Grupos Academicos) Tj\n";

    // Metadatos del reporte
    $stream .= "/F1 9 Tf\n0 -16 Td\n(Fecha de emision: " . $fechaHoy . "   |   Filtros: " . addcslashes($filtroTexto, "()\\") . "   |   Total: " . count($grupos) . ") Tj\n";
    $stream .= "ET\n";

    // Línea separadora decorativa institucional
    $stream .= "0.85 0.25 0.45 RG\n1.5 w\n50 690 m 562 690 l S\n";

    // Encabezado de la tabla (Caja de fondo azul marino institucional)
    $y = 660;
    $stream .= "0.12 0.16 0.24 rg\n50 " . ($y - 5) . " 512 22 re\nf\n";

    // Texto de encabezados de columna
    $stream .= "1 1 1 rg\nBT\n/F2 9 Tf\n";
    $stream .= "60 " . ($y + 2) . " Td (ID) Tj\n";
    $stream .= "50 0 Td (NIVEL) Tj\n";
    $stream .= "110 0 Td (NOMBRE DEL GRUPO) Tj\n";
    $stream .= "150 0 Td (ESTADO) Tj\n";
    $stream .= "80 0 Td (ALUMNOS / DOCENTES) Tj\n";
    $stream .= "ET\n";

    // Filas de datos
    $y -= 22;
    $zebra = false;

    if (empty($grupos)) {
        $stream .= "0.5 0.5 0.5 rg\nBT\n/F1 10 Tf\n";
        $stream .= "180 " . ($y - 10) . " Td (No hay grupos registrados con los filtros aplicados.) Tj\n";
        $stream .= "ET\n";
    } else {
        foreach ($grupos as $g) {
            // Fondo alternado
            if ($zebra) {
                $stream .= "0.96 0.97 0.99 rg\n50 " . ($y - 4) . " 512 18 re\nf\n";
            }
            $zebra = !$zebra;

            // Texto del registro
            $stream .= "0.15 0.18 0.25 rg\nBT\n/F1 9 Tf\n";
            $stream .= "60 " . ($y + 1) . " Td (" . (int) $g['id_grupo'] . ") Tj\n";

            $nivelTxt = (string) ($g['nombre_level'] ?? 'N/A');
            $stream .= "50 0 Td (" . addcslashes($nivelTxt, "()\\") . ") Tj\n";

            $nombreGrupoTxt = (string) $g['nombre_grupo'];
            $stream .= "110 0 Td (" . addcslashes($nombreGrupoTxt, "()\\") . ") Tj\n";

            $estadoTxt = (string) $g['estado'];
            $stream .= "150 0 Td (" . addcslashes($estadoTxt, "()\\") . ") Tj\n";

            $asignacionesTxt = (int) ($g['total_alumnos'] ?? 0) . " alum. / " . (int) ($g['total_docentes'] ?? 0) . " doc.";
            $stream .= "80 0 Td (" . addcslashes($asignacionesTxt, "()\\") . ") Tj\n";
            $stream .= "ET\n";

            // Línea sutil divisoria
            $stream .= "0.90 0.92 0.95 RG\n0.5 w\n50 " . ($y - 4) . " m 562 " . ($y - 4) . " l S\n";

            $y -= 18;
            if ($y < 70) {
                // Si la tabla supera la página (gestión segura)
                break;
            }
        }
    }

    // Pie de página institucional
    $stream .= "BT\n/F1 8 Tf\n50 35 Td\n(Documento administrativo oficial generado para la Coordinacion del Programa de Ingles. ASISTENCIA QR.) Tj\nET\n";
    $stream .= "0.85 0.85 0.85 RG\n0.5 w\n50 48 m 562 48 l S\n";

    // Objeto 4: Stream de Contenido
    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";

    // Objeto 5: Fuente Helvetica Normal
    $offsets[5] = strlen($pdf);
    $pdf .= "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";

    // Objeto 6: Fuente Helvetica Negrita
    $offsets[6] = strlen($pdf);
    $pdf .= "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

    // Tabla de referencias cruzadas (XREF)
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 7\n0000000000 65535 f \n";
    for ($i = 1; $i <= 6; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n";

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
function manejarExportacionesGrupos(PDO $pdo): void
{
    if (!isset($_GET['exportar'])) {
        return;
    }

    $formato = strtolower(trim((string) $_GET['exportar']));
    $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
    $filtroNivel = trim((string) ($_GET['nivel'] ?? ''));
    $filtroEstado = trim((string) ($_GET['estado'] ?? ''));
    if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $filtroEstado = '';
    }

    if ($formato === 'csv') {
        exportarGruposCsv($pdo, $busqueda, $filtroNivel, $filtroEstado);
    } elseif ($formato === 'xlsx') {
        exportarGruposXlsx($pdo, $busqueda, $filtroNivel, $filtroEstado);
    } elseif ($formato === 'pdf') {
        exportarGruposPdf($pdo, $busqueda, $filtroNivel, $filtroEstado);
    }
}
