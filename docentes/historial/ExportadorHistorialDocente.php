<?php
/**
 * ASISTENCIA QR - Portal Docente
 * Archivo: ExportadorHistorialDocente.php
 * Responsabilidad: Exportación oficial completa a Excel (.xlsx), PDF (.pdf) y CSV (.csv)
 * Conforme con las directrices de la Skill: exportaciones-reportes.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasHistorial.php';
require_once __DIR__ . '/../../includes/reportes_academicos_helper.php';

function sanitizarFormulaHistorialDocente(string $valor): string
{
    if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@'], true)) {
        return "'" . $valor;
    }
    return $valor;
}

/**
 * =========================================================================
 * 1. EXPORTACIÓN EN CSV (.csv)
 * =========================================================================
 */
function exportarHistorialDocenteCsv(
    PDO $pdo,
    string $numeroDocente,
    string $busqueda = '',
    int $periodo = 0,
    int $grupo = 0,
    string $estado = '',
    string $fechaDesde = '',
    string $fechaHasta = '',
    ?string $estadoPeriodo = null
): void {
    $sesiones = obtenerSesionesHistorialDocente(
        $pdo,
        $numeroDocente,
        $busqueda,
        $periodo,
        $grupo,
        $estado,
        $fechaDesde,
        $fechaHasta,
        null,
        0,
        $estadoPeriodo
    );
    $nombreArchivo = 'historial_pases_lista_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, ['INSTITUTO TECNOLÓGICO SUPERIOR DE JESÚS CARRANZA']);
        fputcsv($salida, ['COORDINACIÓN DE LENGUAS EXTRANJERAS - HISTORIAL DE PASES DE LISTA']);
        fputcsv($salida, ['Docente:', $numeroDocente, 'Fecha Generación:', date('Y-m-d H:i:s')]);
        fputcsv($salida, []);
        fputcsv($salida, [
            '#',
            'ID Sesión',
            'Fecha Emisión',
            'Hora Inicio',
            'Hora Fin',
            'Grupo',
            'Nivel',
            'Periodo Escolar',
            'Horario y Días',
            'Total Alumnos Grupo',
            'Asistieron',
            'Faltas',
            'Permisos',
            'Retardos',
            'Total Registrados en Lista',
            'Estado'
        ]);

        $i = 1;
        foreach ($sesiones as $s) {
            $horarioTexto = (!empty($s['dias_semana']) ? $s['dias_semana'] . ' ' : '') .
                ((!empty($s['horario_inicio']) && !empty($s['horario_fin']))
                    ? substr((string) $s['horario_inicio'], 0, 5) . '-' . substr((string) $s['horario_fin'], 0, 5)
                    : '');
            $alumnosGrupo = max((int) ($s['total_alumnos_grupo'] ?? 0), (int) ($s['total_registros'] ?? 0));

            fputcsv($salida, [
                $i++,
                $s['id_sesion'],
                $s['fecha_emision'],
                $s['hora_emision'],
                $s['fecha_hora_fin'] ? substr((string) $s['fecha_hora_fin'], 11, 8) : '—',
                sanitizarFormulaHistorialDocente((string) $s['nombre_grupo']),
                sanitizarFormulaHistorialDocente((string) $s['nombre_level']),
                sanitizarFormulaHistorialDocente((string) $s['nombre_periodo']),
                sanitizarFormulaHistorialDocente($horarioTexto !== '' ? $horarioTexto : 'Horario no especificado'),
                $alumnosGrupo,
                (int) $s['total_asistencias'],
                (int) $s['total_faltas'],
                (int) $s['total_permisos'],
                (int) $s['total_retardos'],
                (int) $s['total_registros'],
                $s['estado']
            ]);
        }
        fclose($salida);
    }
    exit;
}

/**
 * =========================================================================
 * 2. EXPORTACIÓN EN EXCEL (.xlsx)
 * =========================================================================
 */
function exportarHistorialDocenteXlsx(
    PDO $pdo,
    string $numeroDocente,
    string $busqueda = '',
    int $periodo = 0,
    int $grupo = 0,
    string $estado = '',
    string $fechaDesde = '',
    string $fechaHasta = '',
    ?string $estadoPeriodo = null
): void {
    $sesiones = obtenerSesionesHistorialDocente(
        $pdo,
        $numeroDocente,
        $busqueda,
        $periodo,
        $grupo,
        $estado,
        $fechaDesde,
        $fechaHasta,
        null,
        0,
        $estadoPeriodo
    );
    $nombreArchivo = 'historial_pases_lista_' . date('Y-m-d') . '.xlsx';

    $colsLetters = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P'];

    // Fila 1: Título institucional banner
    $r1 = '<row r="1" ht="26" customHeight="1">';
    foreach ($colsLetters as $c) {
        $val = ($c === 'A') ? 'INSTITUTO TECNOLÓGICO SUPERIOR DE JESÚS CARRANZA' : '';
        $r1 .= '<c r="' . $c . '1" s="1" t="inlineStr"><is><t>' . htmlspecialchars($val, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $r1 .= '</row>';

    // Fila 2: Subtítulo banner
    $r2 = '<row r="2" ht="22" customHeight="1">';
    foreach ($colsLetters as $c) {
        $val = ($c === 'A') ? 'COORDINACIÓN DE LENGUAS EXTRANJERAS - HISTORIAL GENERAL DE PASES DE LISTA' : '';
        $r2 .= '<c r="' . $c . '2" s="2" t="inlineStr"><is><t>' . htmlspecialchars($val, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $r2 .= '</row>';

    // Fila 3: Espaciador
    $r3 = '<row r="3" ht="8" customHeight="1"/>';

    // Fila 4: Metadatos
    $r4 = '<row r="4" ht="20" customHeight="1">'
        . '<c r="A4" s="3" t="inlineStr"><is><t>Docente:</t></is></c>'
        . '<c r="B4" s="4" t="inlineStr"><is><t>' . htmlspecialchars($numeroDocente, ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="C4" s="3" t="inlineStr"><is><t>Generado:</t></is></c>'
        . '<c r="D4" s="4" t="inlineStr"><is><t>' . date('d/m/Y H:i:s') . '</t></is></c>'
        . '<c r="E4" s="3" t="inlineStr"><is><t>Sesiones:</t></is></c>'
        . '<c r="F4" s="4" t="inlineStr"><is><t>' . count($sesiones) . '</t></is></c>'
        . '</row>';

    // Fila 5: Espaciador
    $r5 = '<row r="5" ht="8" customHeight="1"/>';

    // Fila 6: Cabecera
    $headers = [
        'A' => '#',
        'B' => 'ID Sesión',
        'C' => 'Fecha Emisión',
        'D' => 'Hora Inicio',
        'E' => 'Hora Fin',
        'F' => 'Grupo',
        'G' => 'Nivel',
        'H' => 'Periodo Escolar',
        'I' => 'Horario y Días',
        'J' => 'Total Alumnos',
        'K' => 'Asistieron',
        'L' => 'Faltas',
        'M' => 'Permisos',
        'N' => 'Retardos',
        'O' => 'Total en Lista',
        'P' => 'Estado'
    ];

    $r6 = '<row r="6" ht="24" customHeight="1">';
    foreach ($headers as $col => $txt) {
        $r6 .= '<c r="' . $col . '6" s="5" t="inlineStr"><is><t>' . htmlspecialchars($txt, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $r6 .= '</row>';

    $filasData = '';
    $fila = 7;
    $idx = 1;
    foreach ($sesiones as $s) {
        $horarioTexto = (!empty($s['dias_semana']) ? $s['dias_semana'] . ' ' : '') .
            ((!empty($s['horario_inicio']) && !empty($s['horario_fin']))
                ? substr((string) $s['horario_inicio'], 0, 5) . '-' . substr((string) $s['horario_fin'], 0, 5)
                : '');

        $finTexto = $s['fecha_hora_fin'] ? substr((string) $s['fecha_hora_fin'], 11, 8) : '—';
        $alumnosGrupo = max((int) ($s['total_alumnos_grupo'] ?? 0), (int) ($s['total_registros'] ?? 0));

        $filasData .= '<row r="' . $fila . '" ht="20" customHeight="1">'
            . '<c r="A' . $fila . '" s="7"><v>' . $idx++ . '</v></c>'
            . '<c r="B' . $fila . '" s="7"><v>' . (int) $s['id_sesion'] . '</v></c>'
            . '<c r="C' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $s['fecha_emision'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="D' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $s['hora_emision'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="E' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars($finTexto, ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="F' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $s['nombre_grupo'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="G' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $s['nombre_level'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="H' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $s['nombre_periodo'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="I' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars($horarioTexto !== '' ? $horarioTexto : 'Horario no especificado', ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="J' . $fila . '" s="7"><v>' . $alumnosGrupo . '</v></c>'
            . '<c r="K' . $fila . '" s="7"><v>' . (int) $s['total_asistencias'] . '</v></c>'
            . '<c r="L' . $fila . '" s="7"><v>' . (int) $s['total_faltas'] . '</v></c>'
            . '<c r="M' . $fila . '" s="7"><v>' . (int) $s['total_permisos'] . '</v></c>'
            . '<c r="N' . $fila . '" s="7"><v>' . (int) $s['total_retardos'] . '</v></c>'
            . '<c r="O' . $fila . '" s="7"><v>' . (int) $s['total_registros'] . '</v></c>'
            . '<c r="P' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $s['estado'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '</row>';
        $fila++;
    }

    $sheetData = $r1 . $r2 . $r3 . $r4 . $r5 . $r6 . $filasData;

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<cols>'
        . '<col min="1" max="1" width="8" customWidth="1"/>'
        . '<col min="2" max="2" width="12" customWidth="1"/>'
        . '<col min="3" max="3" width="15" customWidth="1"/>'
        . '<col min="4" max="4" width="14" customWidth="1"/>'
        . '<col min="5" max="5" width="14" customWidth="1"/>'
        . '<col min="6" max="6" width="16" customWidth="1"/>'
        . '<col min="7" max="7" width="14" customWidth="1"/>'
        . '<col min="8" max="8" width="22" customWidth="1"/>'
        . '<col min="9" max="9" width="26" customWidth="1"/>'
        . '<col min="10" max="10" width="16" customWidth="1"/>'
        . '<col min="11" max="11" width="14" customWidth="1"/>'
        . '<col min="12" max="12" width="12" customWidth="1"/>'
        . '<col min="13" max="13" width="12" customWidth="1"/>'
        . '<col min="14" max="14" width="12" customWidth="1"/>'
        . '<col min="15" max="15" width="16" customWidth="1"/>'
        . '<col min="16" max="16" width="16" customWidth="1"/>'
        . '</cols>'
        . '<sheetData>' . $sheetData . '</sheetData>'
        . '<mergeCells count="2">'
        . '<mergeCell ref="A1:P1"/>'
        . '<mergeCell ref="A2:P2"/>'
        . '</mergeCells>'
        . '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="6">'
        . '<font><sz val="10"/><color rgb="FF1F2937"/><name val="Segoe UI"/></font>' // 0: normal
        . '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>' // 1: title
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>' // 2: subtitle
        . '<font><b/><sz val="9.5"/><color rgb="FF374151"/><name val="Segoe UI"/></font>' // 3: label
        . '<font><sz val="10"/><color rgb="FF1F2937"/><name val="Segoe UI"/></font>' // 4: meta val
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>' // 5: th
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF073B25"/></fgColor></fill>' // 2: banner verde
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF087A3D"/></fgColor></fill>' // 3: cabeceras th
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/></fgColor></fill>' // 4: sutil meta
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFD1D5DB"/></left><right style="thin"><color rgb="FFD1D5DB"/></right><top style="thin"><color rgb="FFD1D5DB"/></top><bottom style="thin"><color rgb="FFD1D5DB"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellXfs count="8">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0: default
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 1: banner título
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 2: banner subtítulo
        . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 3: meta label
        . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 4: meta valor
        . '<xf numFmtId="0" fontId="5" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 5: th
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 6: celda izq
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 7: celda centro
        . '</cellXfs>'
        . '</styleSheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Historial de Clases" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $tmpZip = tempnam(sys_get_temp_dir(), 'xlsx_');
    $zip = new ZipArchive();
    if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . filesize($tmpZip));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;
    }
}

/**
 * =========================================================================
 * 3. EXPORTACIÓN EN PDF (.pdf)
 * =========================================================================
 */
function exportarHistorialDocentePdf(
    PDO $pdo,
    string $numeroDocente,
    string $busqueda = '',
    int $periodo = 0,
    int $grupo = 0,
    string $estado = '',
    string $fechaDesde = '',
    string $fechaHasta = '',
    ?string $estadoPeriodo = null
): void {
    $sesiones = obtenerSesionesHistorialDocente(
        $pdo,
        $numeroDocente,
        $busqueda,
        $periodo,
        $grupo,
        $estado,
        $fechaDesde,
        $fechaHasta,
        null,
        0,
        $estadoPeriodo
    );
    $nombreArchivo = 'historial_pases_lista_' . date('Y-m-d') . '.pdf';

    $filasPorPagina = 24;
    $totalFilas = count($sesiones);
    $totalPaginas = max(1, (int) ceil($totalFilas / $filasPorPagina));

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    // Objeto 1: Catalog
    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    // Objeto 2: Pages
    $kids = [];
    for ($p = 1; $p <= $totalPaginas; $p++) {
        $kids[] = (4 + $p * 2 - 1) . " 0 R";
    }
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [" . implode(" ", $kids) . "] /Count " . $totalPaginas . " >>\nendobj\n";

    // Objeto 3: Fuente Helvetica
    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";

    // Objeto 4: Fuente Helvetica-Bold
    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + $p * 2 - 1;
        $streamObjId = 4 + $p * 2;

        $inicioIdx = ($p - 1) * $filasPorPagina;
        $itemsPagina = array_slice($sesiones, $inicioIdx, $filasPorPagina);

        $stream = "";
        // Encabezado institucional
        $stream .= "0.03 0.23 0.15 rg\nBT\n/F2 13 Tf\n50 740 Td (INSTITUTO TECNOLOGICO SUPERIOR DE JESUS CARRANZA) Tj\nET\n";
        $stream .= "0.15 0.2 0.15 rg\nBT\n/F2 10.5 Tf\n50 724 Td (COORDINACION DE LENGUAS EXTRANJERAS - HISTORIAL DE ASISTENCIAS) Tj\nET\n";
        $stream .= "0.4 0.45 0.4 rg\nBT\n/F1 8.5 Tf\n50 708 Td (Docente: " . addcslashes($numeroDocente, "()\\") . " | Reporte generado: " . date('d/m/Y H:i') . ") Tj\nET\n";

        // Línea verde separadora
        $stream .= "0.05 0.48 0.24 RG\n1.5 w\n50 695 m 562 695 l S\n";
        $y = 675;

        // Cabecera tabla
        $stream .= "0.03 0.23 0.15 rg\n50 " . ($y - 5) . " 512 18 re\nf\n";
        $stream .= "1 1 1 rg\nBT\n/F2 8 Tf\n";
        $stream .= "55 " . ($y + 1) . " Td (#) Tj\n";
        $stream .= "20 0 Td (FECHA EMISION) Tj\n";
        $stream .= "78 0 Td (GRUPO) Tj\n";
        $stream .= "70 0 Td (NIVEL) Tj\n";
        $stream .= "65 0 Td (ALUMNOS) Tj\n";
        $stream .= "55 0 Td (ASIST) Tj\n";
        $stream .= "45 0 Td (FALTAS) Tj\n";
        $stream .= "45 0 Td (PERM) Tj\n";
        $stream .= "45 0 Td (ESTADO) Tj\n";
        $stream .= "ET\n";

        $y -= 20;
        $i = ($p - 1) * $filasPorPagina + 1;

        if (empty($itemsPagina)) {
            $stream .= "0.4 0.4 0.4 rg\nBT\n/F1 8.5 Tf\n200 " . $y . " Td (No hay sesiones registradas en el historial.) Tj\nET\n";
        } else {
            foreach ($itemsPagina as $ses) {
                // Alternar color de fondo
                if ($i % 2 === 0) {
                    $stream .= "0.96 0.98 0.96 rg\n50 " . ($y - 3) . " 512 15 re\nf\n";
                }
                $alumnosGrupo = max((int) ($ses['total_alumnos_grupo'] ?? 0), (int) ($ses['total_registros'] ?? 0));
                $stream .= "0.15 0.2 0.15 rg\nBT\n/F1 7.5 Tf\n";
                $stream .= "55 " . ($y + 1) . " Td (" . $i++ . ") Tj\n";
                $stream .= "20 0 Td (" . (string) $ses['fecha_emision'] . " " . substr((string) $ses['hora_emision'], 0, 5) . ") Tj\n";
                $stream .= "78 0 Td (" . addcslashes(substr((string) $ses['nombre_grupo'], 0, 14), "()\\") . ") Tj\n";
                $stream .= "70 0 Td (" . addcslashes(substr((string) $ses['nombre_level'], 0, 14), "()\\") . ") Tj\n";
                $stream .= "65 0 Td (" . $alumnosGrupo . ") Tj\n";
                $stream .= "55 0 Td (" . (int) $ses['total_asistencias'] . ") Tj\n";
                $stream .= "45 0 Td (" . (int) $ses['total_faltas'] . ") Tj\n";
                $stream .= "45 0 Td (" . (int) $ses['total_permisos'] . ") Tj\n";
                $stream .= "45 0 Td (" . (string) $ses['estado'] . ") Tj\n";
                $stream .= "ET\n";
                $y -= 15;
            }
        }

        // Pie de página
        $stream .= "0.5 0.55 0.5 rg\nBT\n/F1 8 Tf\n260 30 Td (Pagina " . $p . " de " . $totalPaginas . ") Tj\nET\n";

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
 * 4. EXPORTACIÓN DE REPORTE ACADÉMICO EN EXCEL (.xlsx)
 * =========================================================================
 */
function exportarReporteAcademicoXlsx(
    PDO $pdo,
    string $numeroDocente,
    int $idGrupo,
    int $idPeriodo,
    string $nombreGrupo,
    string $nombrePeriodo
): void {
    $alumnos = obtenerReporteAcademicoAlumnos($pdo, $numeroDocente, $idGrupo, $idPeriodo);
    $totalSesiones = obtenerTotalClasesGrupo($pdo, $numeroDocente, $idGrupo, $idPeriodo);
    $metricas = calcularMetricasReporteAcademico($alumnos, $totalSesiones);

    $nombreArchivo = 'reporte_academico_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $nombreGrupo) . '_' . date('Y-m-d') . '.xlsx';

    $r1 = '<row r="1" ht="26" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>INSTITUTO TECNOLÓGICO SUPERIOR DE JESÚS CARRANZA</t></is></c></row>';
    $r2 = '<row r="2" ht="20" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>COORDINACIÓN DE LENGUAS EXTRANJERAS - REPORTE ACADÉMICO DE ASISTENCIAS</t></is></c></row>';
    $r3 = '<row r="3" ht="18" customHeight="1">'
        . '<c r="A3" s="3" t="inlineStr"><is><t>Grupo:</t></is></c>'
        . '<c r="B3" s="4" t="inlineStr"><is><t>' . htmlspecialchars($nombreGrupo, ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="C3" s="3" t="inlineStr"><is><t>Periodo:</t></is></c>'
        . '<c r="D3" s="4" t="inlineStr"><is><t>' . htmlspecialchars($nombrePeriodo, ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="E3" s="3" t="inlineStr"><is><t>Clases:</t></is></c>'
        . '<c r="F3" s="4"><v>' . $totalSesiones . '</v></c>'
        . '<c r="G3" s="3" t="inlineStr"><is><t>Promedio:</t></is></c>'
        . '<c r="H3" s="4" t="inlineStr"><is><t>' . $metricas['promedio_grupal'] . '%</t></is></c>'
        . '</row>';
    $r4 = '<row r="4" ht="12"/>';
    $r5 = '<row r="5" ht="22" customHeight="1">'
        . '<c r="A5" s="5" t="inlineStr"><is><t>#</t></is></c>'
        . '<c r="B5" s="5" t="inlineStr"><is><t>Matrícula</t></is></c>'
        . '<c r="C5" s="6" t="inlineStr"><is><t>Nombre Completo del Alumno</t></is></c>'
        . '<c r="D5" s="6" t="inlineStr"><is><t>Carrera / Grupo Académico</t></is></c>'
        . '<c r="E5" s="5" t="inlineStr"><is><t>Asist.</t></is></c>'
        . '<c r="F5" s="5" t="inlineStr"><is><t>Ret.</t></is></c>'
        . '<c r="G5" s="5" t="inlineStr"><is><t>Perm.</t></is></c>'
        . '<c r="H5" s="5" t="inlineStr"><is><t>Faltas</t></is></c>'
        . '<c r="I5" s="5" t="inlineStr"><is><t>% Asist.</t></is></c>'
        . '<c r="J5" s="5" t="inlineStr"><is><t>Estado</t></is></c>'
        . '<c r="K5" s="6" t="inlineStr"><is><t>Observaciones e Incidencias del Alumno</t></is></c>'
        . '</row>';

    $filasData = '';
    $fila = 6;
    $idx = 1;
    foreach ($alumnos as $a) {
        $obs = !empty($a['observaciones_acumuladas']) ? (string) $a['observaciones_acumuladas'] : 'Sin incidencias';
        $carreraGrupo = $a['nombre_carrera'] . (!empty($a['grupo_academico']) ? ' (' . $a['grupo_academico'] . ')' : '');

        $filasData .= '<row r="' . $fila . '" ht="20" customHeight="1">'
            . '<c r="A' . $fila . '" s="7"><v>' . $idx++ . '</v></c>'
            . '<c r="B' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $a['matricula'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="C' . $fila . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars((string) $a['nombre_completo'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="D' . $fila . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($carreraGrupo, ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="E' . $fila . '" s="7"><v>' . (int) $a['total_asistencias'] . '</v></c>'
            . '<c r="F' . $fila . '" s="7"><v>' . (int) $a['total_retardos'] . '</v></c>'
            . '<c r="G' . $fila . '" s="7"><v>' . (int) $a['total_permisos'] . '</v></c>'
            . '<c r="H' . $fila . '" s="7"><v>' . (int) $a['total_faltas'] . '</v></c>'
            . '<c r="I' . $fila . '" s="7" t="inlineStr"><is><t>' . $a['porcentaje_asistencia'] . '%</t></is></c>'
            . '<c r="J' . $fila . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) $a['estado_academico'], ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="K' . $fila . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars($obs, ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '</row>';
        $fila++;
    }

    $sheetData = $r1 . $r2 . $r3 . $r4 . $r5 . $filasData;

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<cols>'
        . '<col min="1" max="1" width="6" customWidth="1"/>'
        . '<col min="2" max="2" width="14" customWidth="1"/>'
        . '<col min="3" max="3" width="30" customWidth="1"/>'
        . '<col min="4" max="4" width="28" customWidth="1"/>'
        . '<col min="5" max="5" width="10" customWidth="1"/>'
        . '<col min="6" max="6" width="10" customWidth="1"/>'
        . '<col min="7" max="7" width="10" customWidth="1"/>'
        . '<col min="8" max="8" width="10" customWidth="1"/>'
        . '<col min="9" max="9" width="12" customWidth="1"/>'
        . '<col min="10" max="10" width="14" customWidth="1"/>'
        . '<col min="11" max="11" width="36" customWidth="1"/>'
        . '</cols>'
        . '<sheetData>' . $sheetData . '</sheetData>'
        . '<mergeCells count="2">'
        . '<mergeCell ref="A1:K1"/>'
        . '<mergeCell ref="A2:K2"/>'
        . '</mergeCells>'
        . '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="6">'
        . '<font><sz val="10"/><color rgb="FF1F2937"/><name val="Segoe UI"/></font>'
        . '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>'
        . '<font><b/><sz val="9.5"/><color rgb="FF374151"/><name val="Segoe UI"/></font>'
        . '<font><sz val="10"/><color rgb="FF1F2937"/><name val="Segoe UI"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>'
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF073B25"/></fgColor></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF087A3D"/></fgColor></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/></fgColor></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFD1D5DB"/></left><right style="thin"><color rgb="FFD1D5DB"/></right><top style="thin"><color rgb="FFD1D5DB"/></top><bottom style="thin"><color rgb="FFD1D5DB"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellXfs count="8">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="5" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '</cellXfs>'
        . '</styleSheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Reporte Academico" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $tmpZip = tempnam(sys_get_temp_dir(), 'xlsx_');
    $zip = new ZipArchive();
    if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . filesize($tmpZip));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;
    }
}

/**
 * =========================================================================
 * 5. EXPORTACIÓN DE REPORTE ACADÉMICO EN PDF (.pdf)
 * =========================================================================
 */
function exportarReporteAcademicoPdf(
    PDO $pdo,
    string $numeroDocente,
    int $idGrupo,
    int $idPeriodo,
    string $nombreGrupo,
    string $nombrePeriodo
): void {
    $alumnos = obtenerReporteAcademicoAlumnos($pdo, $numeroDocente, $idGrupo, $idPeriodo);
    $totalSesiones = obtenerTotalClasesGrupo($pdo, $numeroDocente, $idGrupo, $idPeriodo);
    $metricas = calcularMetricasReporteAcademico($alumnos, $totalSesiones);

    $nombreArchivo = 'reporte_academico_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $nombreGrupo) . '_' . date('Y-m-d') . '.pdf';

    $filasPorPagina = 22;
    $totalFilas = count($alumnos);
    $totalPaginas = max(1, (int) ceil($totalFilas / $filasPorPagina));

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    // Objeto 1: Catalog
    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    // Objeto 2: Pages
    $kids = [];
    for ($p = 1; $p <= $totalPaginas; $p++) {
        $kids[] = (4 + $p * 2 - 1) . " 0 R";
    }
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [" . implode(" ", $kids) . "] /Count " . $totalPaginas . " >>\nendobj\n";

    // Objeto 3: Fuente Helvetica
    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n";

    // Objeto 4: Fuente Helvetica-Bold
    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n";

    for ($p = 1; $p <= $totalPaginas; $p++) {
        $pageObjId = 4 + $p * 2 - 1;
        $streamObjId = 4 + $p * 2;

        $inicioIdx = ($p - 1) * $filasPorPagina;
        $alumnosPagina = array_slice($alumnos, $inicioIdx, $filasPorPagina);

        $stream = "q\n";

        // Banner Institucional Verde
        $stream .= "0.027 0.231 0.145 rg\n0 542 842 53 re\nf\n";
        $stream .= "BT\n/F2 13 Tf\n1 1 1 rg\n20 574 Td\n(INSTITUTO TECNOLOGICO SUPERIOR DE JESUS CARRANZA) Tj\nET\n";
        $stream .= "BT\n/F1 9 Tf\n1 1 1 rg\n20 558 Td\n(COORDINACION DE LENGUAS EXTRANJERAS - REPORTE ACADEMICO DE ASISTENCIA) Tj\nET\n";

        // Meta Información
        $stream .= "0.95 0.96 0.98 rg\n0 500 842 38 re\nf\n";
        $stream .= "BT\n/F2 8.5 Tf\n0.12 0.16 0.22 rg\n20 522 Td\n(Grupo: " . addcslashes($nombreGrupo, "()\\") . "  |  Periodo: " . addcslashes($nombrePeriodo, "()\\") . "  |  Clases impartidas: " . $totalSesiones . "  |  Promedio Grupal: " . $metricas['promedio_grupal'] . "%  |  Alumnos en Riesgo: " . $metricas['alumnos_en_riesgo'] . ") Tj\nET\n";
        $stream .= "BT\n/F1 7.5 Tf\n0.4 0.45 0.5 rg\n20 508 Td\n(Fecha de emision: " . date('d/m/Y H:i') . " hrs  |  Pagina " . $p . " de " . $totalPaginas . ") Tj\nET\n";

        // Cabecera de Tabla
        $stream .= "0.031 0.478 0.239 rg\n15 478 812 18 re\nf\n";
        $stream .= "BT\n/F2 8 Tf\n1 1 1 rg\n";
        $stream .= "20 484 Td\n(#) Tj\n";
        $stream .= "35 484 Td\n(Matricula) Tj\n";
        $stream .= "100 484 Td\n(Nombre del Alumno) Tj\n";
        $stream .= "270 484 Td\n(Carrera / Grupo) Tj\n";
        $stream .= "450 484 Td\n(Asist.) Tj\n";
        $stream .= "490 484 Td\n(Ret.) Tj\n";
        $stream .= "520 484 Td\n(Perm.) Tj\n";
        $stream .= "560 484 Td\n(Faltas) Tj\n";
        $stream .= "600 484 Td\n(% Cumpl.) Tj\n";
        $stream .= "650 484 Td\n(Estado) Tj\n";
        $stream .= "710 484 Td\n(Incidencias / Notas) Tj\n";
        $stream .= "ET\n";

        // Filas de datos
        $y = 460;
        $rowNum = $inicioIdx + 1;
        foreach ($alumnosPagina as $a) {
            $fondoColor = ($rowNum % 2 === 0) ? "0.97 0.98 0.99 rg\n" : "1 1 1 rg\n";
            $stream .= $fondoColor . "15 " . ($y - 4) . " 812 16 re\nf\n";
            $stream .= "0.85 0.88 0.9 rg\n15 " . ($y - 4) . " 812 0.5 re\nf\n";

            $carreraCorta = substr((string)$a['nombre_carrera'], 0, 32);
            $obsCorta = !empty($a['observaciones_acumuladas']) ? substr((string)$a['observaciones_acumuladas'], 0, 30) : 'Sin incidencias';

            $stream .= "BT\n/F1 7.5 Tf\n0.15 0.18 0.22 rg\n";
            $stream .= "20 " . $y . " Td\n(" . $rowNum . ") Tj\n";
            $stream .= "35 " . $y . " Td\n(" . addcslashes((string)$a['matricula'], "()\\") . ") Tj\n";
            $stream .= "100 " . $y . " Td\n(" . addcslashes((string)$a['nombre_completo'], "()\\") . ") Tj\n";
            $stream .= "270 " . $y . " Td\n(" . addcslashes($carreraCorta, "()\\") . ") Tj\n";
            $stream .= "455 " . $y . " Td\n(" . (int)$a['total_asistencias'] . ") Tj\n";
            $stream .= "495 " . $y . " Td\n(" . (int)$a['total_retardos'] . ") Tj\n";
            $stream .= "525 " . $y . " Td\n(" . (int)$a['total_permisos'] . ") Tj\n";
            $stream .= "565 " . $y . " Td\n(" . (int)$a['total_faltas'] . ") Tj\n";
            $stream .= "605 " . $y . " Td\n(" . $a['porcentaje_asistencia'] . "%) Tj\n";
            $stream .= "650 " . $y . " Td\n(" . addcslashes((string)$a['estado_academico'], "()\\") . ") Tj\n";
            $stream .= "710 " . $y . " Td\n(" . addcslashes($obsCorta, "()\\") . ") Tj\n";
            $stream .= "ET\n";

            $y -= 18;
            $rowNum++;
        }

        $stream .= "Q\n";

        $streamLen = strlen($stream);

        $offsets[$pageObjId] = strlen($pdf);
        $pdf .= $pageObjId . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents " . $streamObjId . " 0 R >>\nendobj\n";

        $offsets[$streamObjId] = strlen($pdf);
        $pdf .= $streamObjId . " 0 obj\n<< /Length " . $streamLen . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $totalObjs = 4 + $totalPaginas * 2;
    $pdf .= "xref\n0 " . ($totalObjs + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= $totalObjs; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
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
 * Escucha las peticiones GET para exportaciones (xlsx, pdf, csv) antes de generar salida HTML.
 */
function manejarExportacionesHistorialDocente(PDO $pdo, string $numeroDocente): void
{
    if (!isset($_GET['exportar'])) {
        return;
    }

    $formato = strtolower(trim((string) $_GET['exportar']));
    $tipo = strtolower(trim((string) ($_GET['tipo'] ?? '')));
    $periodo = (int) ($_GET['periodo'] ?? 0);
    $grupo = (int) ($_GET['grupo'] ?? 0);

    // Caso A: Exportación de Reporte Académico por Grupo/Periodo (con soporte de alcance: todo, mes, semana, clase)
    if ($tipo === 'reporte_academico' || (isset($_GET['tab']) && $_GET['tab'] === 'reportes')) {
        $nombreGrupo = trim((string) ($_GET['nombre_grupo'] ?? 'Grupo'));
        $nombrePeriodo = trim((string) ($_GET['nombre_periodo'] ?? 'Periodo'));
        $alcance = trim((string) ($_GET['alcance'] ?? 'todo'));
        $valor = trim((string) ($_GET['valor'] ?? ''));

        $totalFinalizadas = obtenerTotalClasesGrupoFiltrado($pdo, $numeroDocente, $grupo, $periodo, $alcance, $valor);
        if ($totalFinalizadas <= 0) {
            if (function_exists('notificarError')) {
                notificarError('No existen pases de lista finalizados para exportar en el grupo seleccionado.');
            }
            header('Location: Index.php?tab=reportes&rep_grupo=' . $grupo);
            exit;
        }

        if ($formato === 'xlsx') {
            exportarReporteAcademicoCompartidoXlsx($pdo, $numeroDocente, $grupo, $periodo, $nombreGrupo, $nombrePeriodo, $alcance, $valor, 'docente');
        } elseif ($formato === 'pdf') {
            exportarReporteAcademicoCompartidoPdf($pdo, $numeroDocente, $grupo, $periodo, $nombreGrupo, $nombrePeriodo, $alcance, $valor, 'docente');
        } elseif ($formato === 'csv') {
            exportarReporteAcademicoCompartidoCsv($pdo, $numeroDocente, $grupo, $periodo, $nombreGrupo, $nombrePeriodo, $alcance, $valor);
        }
        return;
    }

    // Caso B: Exportación de Historial de Clases (Ciclo Activo o General)
    $tabOrigen = trim((string) ($_GET['tab'] ?? ''));
    if ($tabOrigen === 'general') {
        $busqueda = trim((string) ($_GET['busqueda_gen'] ?? $_GET['busqueda'] ?? ''));
        $periodo = (int) ($_GET['periodo_gen'] ?? $_GET['periodo'] ?? 0);
        $grupo = (int) ($_GET['grupo_gen'] ?? $_GET['grupo'] ?? 0);
        $estado = trim((string) ($_GET['estado_gen'] ?? $_GET['estado'] ?? ''));
        $estadoPeriodo = 'Cerrado';
    } else {
        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $periodo = (int) ($_GET['periodo'] ?? $_GET['id_periodo'] ?? 0);
        $grupo = (int) ($_GET['grupo'] ?? 0);
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $estadoPeriodo = ($tabOrigen === 'clases') ? 'Vigente' : null;
    }

    $fechaDesde = trim((string) ($_GET['fecha_desde'] ?? ''));
    $fechaHasta = trim((string) ($_GET['fecha_hasta'] ?? ''));

    if (isset($_GET['estado_periodo']) && in_array($_GET['estado_periodo'], ['Vigente', 'Activo', 'Pausado', 'Cerrado'], true)) {
        $estadoPeriodo = (string) $_GET['estado_periodo'];
    }

    if ($formato === 'csv') {
        exportarHistorialDocenteCsv($pdo, $numeroDocente, $busqueda, $periodo, $grupo, $estado, $fechaDesde, $fechaHasta, $estadoPeriodo);
    } elseif ($formato === 'xlsx') {
        exportarHistorialDocenteXlsx($pdo, $numeroDocente, $busqueda, $periodo, $grupo, $estado, $fechaDesde, $fechaHasta, $estadoPeriodo);
    } elseif ($formato === 'pdf') {
        exportarHistorialDocentePdf($pdo, $numeroDocente, $busqueda, $periodo, $grupo, $estado, $fechaDesde, $fechaHasta, $estadoPeriodo);
    }
}

