<?php
/**
 * ASISTENCIA QR - Portal Docente
 * Archivo: ExportadorSesion.php
 * Responsabilidad: Exportación del pase de lista de una sesión en Excel (.xlsx), PDF (.pdf) y CSV (.csv)
 * Conforme con las directrices de la Skill: exportaciones-reportes.
 */

declare(strict_types=1);

function sanitizarFormulaSesion(string $valor): string
{
    if ($valor !== '' && in_array($valor[0], ['=', '+', '-', '@'], true)) {
        return "'" . $valor;
    }
    return $valor;
}

function limpiarNombreGrupoSesion(string $nombreGrupo, ?string $nombreNivel): string
{
    $grupoLimpio = trim($nombreGrupo);
    $nivelLimpio = trim((string) preg_replace('/^nivel\s+/iu', '', trim((string) $nombreNivel)));
    if ($nivelLimpio !== '' && mb_stripos($grupoLimpio, $nivelLimpio, 0, 'UTF-8') === 0) {
        $recortado = ltrim(mb_substr($grupoLimpio, mb_strlen($nivelLimpio, 'UTF-8'), null, 'UTF-8'), " \t\n\r\0\x0B-–—");
        if ($recortado !== '') {
            return $recortado;
        }
    }
    return $grupoLimpio;
}

/**
 * 1. Exportación a formato CSV (.csv)
 */
function exportarPaseListaCsv(array $sesion, array $alumnos): void
{
    $nombreArchivo = 'asistencia_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $sesion['nombre_grupo']) . '_' . substr((string) $sesion['fecha_hora_inicio'], 0, 10) . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, ['INSTITUTO TECNOLÓGICO SUPERIOR DE JESÚS CARRANZA']);
        fputcsv($salida, ['COORDINACIÓN DE LENGUAS EXTRANJERAS - CONTROL DE ASISTENCIA']);
        fputcsv($salida, []);

        $horarioTexto = (!empty($sesion['dias_semana']) ? $sesion['dias_semana'] : '') .
            ((!empty($sesion['hora_inicio']) && !empty($sesion['hora_fin']))
                ? ' (' . substr((string) $sesion['hora_inicio'], 0, 5) . ' - ' . substr((string) $sesion['hora_fin'], 0, 5) . ' hrs)'
                : '');

        fputcsv($salida, ['Grupo:', limpiarNombreGrupoSesion((string) $sesion['nombre_grupo'], $sesion['nombre_level'] ?? null), 'Nivel:', $sesion['nombre_level'] ?? '—', 'Periodo:', $sesion['nombre_periodo']]);
        fputcsv($salida, ['Fecha Sesión:', $sesion['fecha_hora_inicio'], 'Horario:', $horarioTexto !== '' ? $horarioTexto : 'No especificado', 'Total Alumnos:', count($alumnos) . ' inscritos']);
        fputcsv($salida, []);
        fputcsv($salida, ['Matrícula', 'Nombre del Alumno', 'Grupo Académico', 'Estado Asistencia', 'Observación / Incidencia', 'Método Registro', 'Hora Escaneo']);

        foreach ($alumnos as $a) {
            fputcsv($salida, [
                sanitizarFormulaSesion((string) $a['matricula']),
                sanitizarFormulaSesion((string) $a['nombre_completo']),
                sanitizarFormulaSesion((string) $a['grupo_academico']),
                $a['estado_asistencia'] ?? 'Pendiente',
                sanitizarFormulaSesion((string) ($a['observacion'] ?? '—')),
                $a['metodo_registro'] ?? '—',
                $a['fecha_hora_escaneo'] ?? '—'
            ]);
        }
        fclose($salida);
    }
    exit;
}

/**
 * 2. Exportación a formato Excel XLSX nativo con diseño institucional estructurado
 */
function exportarPaseListaXlsx(array $sesion, array $alumnos): void
{
    $nombreArchivo = 'asistencia_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $sesion['nombre_grupo']) . '_' . substr((string) $sesion['fecha_hora_inicio'], 0, 10) . '.xlsx';

    $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];

    // Fila 1: Título institucional unificado (Merge A1:G1)
    $r1 = '<row r="1" ht="28" customHeight="1">';
    foreach ($cols as $c) {
        $val = ($c === 'A') ? 'INSTITUTO TECNOLÓGICO SUPERIOR DE JESÚS CARRANZA' : '';
        $r1 .= '<c r="' . $c . '1" s="1" t="inlineStr"><is><t>' . htmlspecialchars($val, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $r1 .= '</row>';

    // Fila 2: Subtítulo institucional unificado (Merge A2:G2)
    $r2 = '<row r="2" ht="22" customHeight="1">';
    foreach ($cols as $c) {
        $val = ($c === 'A') ? 'COORDINACIÓN DE LENGUAS EXTRANJERAS - PASE DE LISTA DE ASISTENCIA' : '';
        $r2 .= '<c r="' . $c . '2" s="2" t="inlineStr"><is><t>' . htmlspecialchars($val, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $r2 .= '</row>';

    // Fila 3: Espaciador
    $r3 = '<row r="3" ht="8" customHeight="1"/>';

    // Fila 4: Metadatos de la sesión - Bloque 1
    $r4 = '<row r="4" ht="20" customHeight="1">'
        . '<c r="A4" s="3" t="inlineStr"><is><t>Grupo:</t></is></c>'
        . '<c r="B4" s="4" t="inlineStr"><is><t>' . htmlspecialchars(limpiarNombreGrupoSesion((string) $sesion['nombre_grupo'], $sesion['nombre_level'] ?? null), ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="C4" s="3" t="inlineStr"><is><t>Nivel:</t></is></c>'
        . '<c r="D4" s="4" t="inlineStr"><is><t>' . htmlspecialchars((string) ($sesion['nombre_level'] ?? '—'), ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="E4" s="3" t="inlineStr"><is><t>Periodo:</t></is></c>'
        . '<c r="F4" s="4" t="inlineStr"><is><t>' . htmlspecialchars((string) $sesion['nombre_periodo'], ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="G4" s="4" t="inlineStr"><is><t></t></is></c>'
        . '</row>';

    // Fila 5: Metadatos de la sesión - Bloque 2
    $horarioTexto = (!empty($sesion['dias_semana']) ? (string) $sesion['dias_semana'] : '') .
        ((!empty($sesion['hora_inicio']) && !empty($sesion['hora_fin']))
            ? ' (' . substr((string) $sesion['hora_inicio'], 0, 5) . ' - ' . substr((string) $sesion['hora_fin'], 0, 5) . ' hrs)'
            : '');

    $r5 = '<row r="5" ht="20" customHeight="1">'
        . '<c r="A5" s="3" t="inlineStr"><is><t>Fecha Sesión:</t></is></c>'
        . '<c r="B5" s="4" t="inlineStr"><is><t>' . htmlspecialchars((string) $sesion['fecha_hora_inicio'], ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="C5" s="3" t="inlineStr"><is><t>Horario:</t></is></c>'
        . '<c r="D5" s="4" t="inlineStr"><is><t>' . htmlspecialchars($horarioTexto !== '' ? $horarioTexto : 'No especificado', ENT_XML1, 'UTF-8') . '</t></is></c>'
        . '<c r="E5" s="3" t="inlineStr"><is><t>Total Alumnos:</t></is></c>'
        . '<c r="F5" s="4" t="inlineStr"><is><t>' . count($alumnos) . ' inscritos</t></is></c>'
        . '<c r="G5" s="4" t="inlineStr"><is><t></t></is></c>'
        . '</row>';

    // Fila 6: Espaciador
    $r6 = '<row r="6" ht="10" customHeight="1"/>';

    // Fila 7: Cabeceras de tabla
    $headers = [
        'A' => ['Matrícula', 5],
        'B' => ['Nombre del Alumno', 6],
        'C' => ['Grupo Académico', 5],
        'D' => ['Estado Asistencia', 5],
        'E' => ['Observación / Incidencia', 6],
        'F' => ['Método Registro', 5],
        'G' => ['Hora Escaneo', 5]
    ];

    $r7 = '<row r="7" ht="24" customHeight="1">';
    foreach ($headers as $c => $h) {
        $r7 .= '<c r="' . $c . '7" s="' . $h[1] . '" t="inlineStr"><is><t>' . htmlspecialchars($h[0], ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $r7 .= '</row>';

    // Filas 8+: Alumnos
    $filasAlumnos = '';
    $rowIdx = 8;
    foreach ($alumnos as $a) {
        $obs = !empty($a['observacion']) ? (string) $a['observacion'] : '—';
        $filasAlumnos .= '<row r="' . $rowIdx . '" ht="20" customHeight="1">'
            . '<c r="A' . $rowIdx . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaSesion((string) $a['matricula']), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="B' . $rowIdx . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaSesion((string) $a['nombre_completo']), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="C' . $rowIdx . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaSesion((string) $a['grupo_academico']), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="D' . $rowIdx . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) ($a['estado_asistencia'] ?? 'Pendiente'), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="E' . $rowIdx . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarFormulaSesion($obs), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="F' . $rowIdx . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) ($a['metodo_registro'] ?? '—'), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '<c r="G' . $rowIdx . '" s="7" t="inlineStr"><is><t>' . htmlspecialchars((string) ($a['fecha_hora_escaneo'] ?? '—'), ENT_XML1, 'UTF-8') . '</t></is></c>'
            . '</row>';
        $rowIdx++;
    }

    $sheetData = $r1 . $r2 . $r3 . $r4 . $r5 . $r6 . $r7 . $filasAlumnos;

    // Configuración de anchos de columna y combinación de celdas A1:G1 y A2:G2
    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<cols>'
        . '<col min="1" max="1" width="18" customWidth="1"/>'
        . '<col min="2" max="2" width="36" customWidth="1"/>'
        . '<col min="3" max="3" width="18" customWidth="1"/>'
        . '<col min="4" max="4" width="20" customWidth="1"/>'
        . '<col min="5" max="5" width="34" customWidth="1"/>'
        . '<col min="6" max="6" width="18" customWidth="1"/>'
        . '<col min="7" max="7" width="22" customWidth="1"/>'
        . '</cols>'
        . '<sheetData>' . $sheetData . '</sheetData>'
        . '<mergeCells count="2">'
        . '<mergeCell ref="A1:G1"/>'
        . '<mergeCell ref="A2:G2"/>'
        . '</mergeCells>'
        . '</worksheet>';

    // Hoja de estilos con fuentes, rellenos institucionales y bordes finos
    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="7">'
        . '<font><sz val="10"/><color rgb="FF1F2937"/><name val="Segoe UI"/></font>' // 0: normal
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>' // 1: th
        . '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>' // 2: title
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Segoe UI"/></font>' // 3: subtitle
        . '<font><b/><sz val="9.5"/><color rgb="FF374151"/><name val="Segoe UI"/></font>' // 4: label
        . '<font><sz val="10"/><color rgb="FF1F2937"/><name val="Segoe UI"/></font>' // 5: normal value
        . '<font><b/><sz val="10"/><color rgb="FF111827"/><name val="Segoe UI"/></font>' // 6: bold data
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF073B25"/></patternFill></fill>' // 2: banner verde institucional
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF087A3D"/></patternFill></fill>' // 3: cabeceras de tabla
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/></patternFill></fill>' // 4: fondo sutil para etiquetas
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>' // 0: sin borde
        . '<border>' // 1: borde fino
        . '<left style="thin"><color rgb="FFD1D5DB"/></left>'
        . '<right style="thin"><color rgb="FFD1D5DB"/></right>'
        . '<top style="thin"><color rgb="FFD1D5DB"/></top>'
        . '<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
        . '<diagonal/>'
        . '</border>'
        . '</borders>'
        . '<cellXfs count="9">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0: normal
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 1: banner título
        . '<xf numFmtId="0" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 2: banner subtítulo
        . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 3: meta etiqueta
        . '<xf numFmtId="0" fontId="5" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 4: meta valor
        . '<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 5: th centrado
        . '<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 6: th izquierda
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 7: celda datos centrado
        . '<xf numFmtId="0" fontId="6" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 8: celda datos nombre
        . '</cellXfs>'
        . '</styleSheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Pase de Lista" sheetId="1" r:id="rId1"/></sheets>'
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
 * 3. Exportación a formato PDF (.pdf) nativo
 */
function exportarPaseListaPdf(array $sesion, array $alumnos): void
{
    $nombreArchivo = 'asistencia_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $sesion['nombre_grupo']) . '_' . substr((string) $sesion['fecha_hora_inicio'], 0, 10) . '.pdf';

    $filasPorPagina = 22;
    $totalAlumnos = count($alumnos);
    $totalPaginas = max(1, (int) ceil($totalAlumnos / $filasPorPagina));

    // Conteo de estados para resumen institucional
    $totAsist = 0;
    $totFalt = 0;
    $totRet = 0;
    $totPerm = 0;
    $totPend = 0;
    foreach ($alumnos as $a) {
        $est = $a['estado_asistencia'] ?? 'Pendiente';
        if ($est === 'Asistencia') $totAsist++;
        elseif ($est === 'Falta') $totFalt++;
        elseif ($est === 'Retardo') $totRet++;
        elseif ($est === 'Permiso') $totPerm++;
        else $totPend++;
    }

    $horarioTexto = (!empty($sesion['dias_semana']) ? (string) $sesion['dias_semana'] : '') .
        ((!empty($sesion['hora_inicio']) && !empty($sesion['hora_fin']))
            ? ' (' . substr((string) $sesion['hora_inicio'], 0, 5) . ' - ' . substr((string) $sesion['hora_fin'], 0, 5) . ' hrs)'
            : '');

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
        $stream .= "BT\n/F1 9 Tf\n1 1 1 rg\n20 558 Td\n(COORDINACION DE LENGUAS EXTRANJERAS - PASE DE LISTA DE ASISTENCIA) Tj\nET\n";

        // Meta Información
        $stream .= "0.95 0.96 0.98 rg\n0 500 842 38 re\nf\n";
        $stream .= "BT\n/F2 8.5 Tf\n0.12 0.16 0.22 rg\n20 522 Td\n(Grupo: " . addcslashes(limpiarNombreGrupoSesion((string)$sesion['nombre_grupo'], $sesion['nombre_level'] ?? null), "()\\") . "  |  Periodo: " . addcslashes((string)$sesion['nombre_periodo'], "()\\") . "  |  Nivel: " . addcslashes((string)($sesion['nombre_level'] ?? '—'), "()\\") . "  |  Fecha: " . addcslashes((string)$sesion['fecha_hora_inicio'], "()\\") . ") Tj\nET\n";
        $stream .= "BT\n/F1 7.5 Tf\n0.35 0.4 0.45 rg\n20 508 Td\n(Resumen: Asistencias: " . $totAsist . " | Faltas: " . $totFalt . " | Retardos: " . $totRet . " | Permisos: " . $totPerm . " | Total: " . $totalAlumnos . " alumnos  |  Pagina " . $p . " de " . $totalPaginas . ") Tj\nET\n";

        // Cabecera de Tabla
        $stream .= "0.031 0.478 0.239 rg\n15 478 812 18 re\nf\n";
        $stream .= "BT\n/F2 8 Tf\n1 1 1 rg\n";
        $stream .= "20 484 Td\n(#) Tj\n";
        $stream .= "40 484 Td\n(Matricula) Tj\n";
        $stream .= "110 484 Td\n(Nombre del Alumno) Tj\n";
        $stream .= "310 484 Td\n(Grupo Acad.) Tj\n";
        $stream .= "390 484 Td\n(Estado) Tj\n";
        $stream .= "460 484 Td\n(Observacion / Incidencia) Tj\n";
        $stream .= "660 484 Td\n(Metodo) Tj\n";
        $stream .= "720 484 Td\n(Hora Escaneo) Tj\n";
        $stream .= "ET\n";

        // Filas de datos
        $y = 460;
        $rowNum = $inicioIdx + 1;
        foreach ($alumnosPagina as $a) {
            $fondoColor = ($rowNum % 2 === 0) ? "0.97 0.98 0.99 rg\n" : "1 1 1 rg\n";
            $stream .= $fondoColor . "15 " . ($y - 4) . " 812 16 re\nf\n";
            $stream .= "0.85 0.88 0.9 rg\n15 " . ($y - 4) . " 812 0.5 re\nf\n";

            $obsCorta = !empty($a['observacion']) ? substr((string)$a['observacion'], 0, 42) : '—';
            $horaCorta = !empty($a['fecha_hora_escaneo']) ? substr((string)$a['fecha_hora_escaneo'], 11, 8) : '—';
            $estado = $a['estado_asistencia'] ?? 'Pendiente';

            $stream .= "BT\n/F1 7.5 Tf\n0.15 0.18 0.22 rg\n";
            $stream .= "20 " . $y . " Td\n(" . $rowNum . ") Tj\n";
            $stream .= "40 " . $y . " Td\n(" . addcslashes((string)$a['matricula'], "()\\") . ") Tj\n";
            $stream .= "110 " . $y . " Td\n(" . addcslashes(substr((string)$a['nombre_completo'], 0, 38), "()\\") . ") Tj\n";
            $stream .= "310 " . $y . " Td\n(" . addcslashes((string)$a['grupo_academico'], "()\\") . ") Tj\n";
            $stream .= "390 " . $y . " Td\n(" . addcslashes((string)$estado, "()\\") . ") Tj\n";
            $stream .= "460 " . $y . " Td\n(" . addcslashes($obsCorta, "()\\") . ") Tj\n";
            $stream .= "660 " . $y . " Td\n(" . addcslashes((string)($a['metodo_registro'] ?? '—'), "()\\") . ") Tj\n";
            $stream .= "720 " . $y . " Td\n(" . addcslashes($horaCorta, "()\\") . ") Tj\n";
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
