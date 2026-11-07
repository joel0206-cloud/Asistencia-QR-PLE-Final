<?php
/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: PlantillaInscripcionCsv.php
 * Responsabilidad: Generación y descarga segura de la plantilla institucional para inscripción masiva
 *                  tanto en formato Microsoft Excel (.xlsx estilizado) como en CSV (.csv).
 *                  Columnas oficiales: MATRICULA, NOMBRE COMPLETO, GRUPO, TELEFONO DEL ALUMNO.
 */

declare(strict_types=1);

/**
 * Sanitiza un valor para prevenir inyección de fórmulas en hojas de cálculo (CSV / Excel Injection).
 */
function sanitizarCeldaCsv(string $valor): string
{
    $valorLimpio = trim($valor);
    if ($valorLimpio !== '' && in_array($valorLimpio[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $valorLimpio;
    }
    return $valorLimpio;
}

/**
 * Construye el contenido institucional CSV como una cadena binaria UTF-8 con BOM.
 *
 * @param array $asig Datos de la asignación.
 * @return string Contenido CSV formateado.
 */
function generarContenidoPlantillaCsv(array $asig): string
{
    $nombreGrupo = trim((string) ($asig['nombre_grupo'] ?? 'GRUPO'));
    $nombreDocente = trim((string) ($asig['docente_nombre'] ?? 'DOCENTE'));
    $telefonoDocente = trim((string) ($asig['telefono'] ?? ''));
    $nombrePeriodo = trim((string) ($asig['nombre_periodo'] ?? 'PERIODO'));
    $fechaInicio = trim((string) ($asig['fecha_inicio'] ?? ''));
    $fechaFin = trim((string) ($asig['fecha_fin'] ?? ''));

    $periodoTexto = $nombrePeriodo;
    if ($fechaInicio !== '' && $fechaFin !== '') {
        $periodoTexto .= ' (' . $fechaInicio . ' a ' . $fechaFin . ')';
    }

    $stream = fopen('php://temp', 'r+');
    if ($stream === false) {
        return '';
    }

    // Escribir marca de orden de bytes (BOM) UTF-8 para visualización correcta en Excel y LibreOffice
    fprintf($stream, "\xEF\xBB\xBF");

    // Fila 1: Banner institucional
    fputcsv($stream, ['Plantilla de inscripción de alumnos']);

    // Fila 2: Subtítulo
    fputcsv($stream, ['ASISTENCIA QR - Coordinación del Programa de Inglés']);

    // Contexto: DOCENTE, TELÉFONO DEL DOCENTE, GRUPO, PERIODO
    fputcsv($stream, ['DOCENTE:', sanitizarCeldaCsv($nombreDocente)]);
    fputcsv($stream, ['TELÉFONO DEL DOCENTE:', sanitizarCeldaCsv($telefonoDocente)]);
    fputcsv($stream, ['GRUPO:', sanitizarCeldaCsv($nombreGrupo)]);
    fputcsv($stream, ['PERIODO:', sanitizarCeldaCsv($periodoTexto)]);

    // Cabecera de columnas para alumnos
    fputcsv($stream, [
        'MATRICULA',
        'NOMBRE COMPLETO',
        'Grupo',
        'Telefono'
    ]);

    rewind($stream);
    $csv = stream_get_contents($stream);
    fclose($stream);

    return $csv !== false ? $csv : '';
}

/**
 * Genera el paquete OpenXML (.xlsx) auténtico en memoria con estilos institucionales,
 * colores corporativos, bordes y dimensiones uniformes.
 *
 * @param array $asig Datos de la asignación.
 * @return string Contenido binario del archivo ZIP/XLSX.
 */
function generarContenidoPlantillaXlsx(array $asig): string
{
    $nombreGrupo = trim((string) ($asig['nombre_grupo'] ?? 'GRUPO'));
    $nombreDocente = trim((string) ($asig['docente_nombre'] ?? 'DOCENTE'));
    $telefonoDocente = trim((string) ($asig['telefono'] ?? 'S/T'));

    $nombrePeriodo = trim((string) ($asig['nombre_periodo'] ?? 'PERIODO'));
    $fechaInicio = trim((string) ($asig['fecha_inicio'] ?? ''));
    $fechaFin = trim((string) ($asig['fecha_fin'] ?? ''));

    $periodoTexto = $nombrePeriodo;
    if ($fechaInicio !== '' && $fechaFin !== '') {
        $periodoTexto .= ' (' . $fechaInicio . ' a ' . $fechaFin . ')';
    }

    $headers = [
        'MATICULA',
        'NOMBRE COMPLETO',
        'Grupo',
        'Telefono'
    ];

    // Anchos de columna óptimos
    $anchos = [
        1 => 22, // A: MATICULA
        2 => 40, // B: NOMBRE COMPLETO
        3 => 20, // C: Grupo
        4 => 24  // D: Telefono
    ];

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<dimension ref="A1:D30"/>' . "\n";
    // Vista con panel superior congelado en la fila 7 (cabecera de columnas de alumnos)
    $sheetXml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="7" topLeftCell="A8" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . "\n";
    $sheetXml .= '<sheetFormatPr defaultRowHeight="20"/>' . "\n";
    $sheetXml .= '<cols>' . "\n";
    foreach ($anchos as $colNum => $w) {
        $sheetXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>' . "\n";
    }
    $sheetXml .= '</cols>' . "\n";
    $sheetXml .= "<sheetData>\n";

    // Fila 1: Título: "Plantilla de inscripción de alumnos"
    $sheetXml .= '<row r="1" ht="30" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A1" s="1" t="inlineStr"><is><t>Plantilla de inscripción de alumnos</t></is></c>';
    $sheetXml .= '<c r="B1" s="1"/><c r="C1" s="1"/><c r="D1" s="1"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 2: Subtítulo institucional
    $sheetXml .= '<row r="2" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A2" s="2" t="inlineStr"><is><t>ASISTENCIA QR - Coordinación del Programa de Inglés</t></is></c>';
    $sheetXml .= '<c r="B2" s="2"/><c r="C2" s="2"/><c r="D2" s="2"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 3: DOCENTE
    $sheetXml .= '<row r="3" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A3" s="3" t="inlineStr"><is><t>DOCENTE:</t></is></c>';
    $sheetXml .= '<c r="B3" s="4" t="inlineStr"><is><t>' . htmlspecialchars($nombreDocente, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C3" s="4"/><c r="D3" s="4"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 4: TELÉFONO DEL DOCENTE
    $sheetXml .= '<row r="4" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A4" s="3" t="inlineStr"><is><t>TELÉFONO DEL DOCENTE:</t></is></c>';
    $sheetXml .= '<c r="B4" s="4" t="inlineStr"><is><t>' . htmlspecialchars($telefonoDocente, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C4" s="4"/><c r="D4" s="4"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 5: GRUPO
    $sheetXml .= '<row r="5" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A5" s="3" t="inlineStr"><is><t>GRUPO:</t></is></c>';
    $sheetXml .= '<c r="B5" s="4" t="inlineStr"><is><t>' . htmlspecialchars($nombreGrupo, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C5" s="4"/><c r="D5" s="4"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 6: PERIODO
    $sheetXml .= '<row r="6" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A6" s="3" t="inlineStr"><is><t>PERIODO:</t></is></c>';
    $sheetXml .= '<c r="B6" s="4" t="inlineStr"><is><t>' . htmlspecialchars($periodoTexto, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C6" s="4"/><c r="D6" s="4"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 7: Encabezados de columnas de alumnos (MATICULA, NOMBRE COMPLETO, Grupo, Telefono) con fondo BLANCO
    $sheetXml .= '<row r="7" ht="24" customHeight="1">' . "\n";
    $cols = ['A', 'B', 'C', 'D'];
    foreach ($headers as $idx => $h) {
        $colLetter = $cols[$idx];
        $sheetXml .= '<c r="' . $colLetter . '7" s="5" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $sheetXml .= "\n</row>\n";

    // Filas 8 a 27: 20 filas preformateadas listas como TEXTO sobre fondo BLANCO
    // s="10" = Formato texto (@) alineado izquierda con borde tenue, s="11" = Formato texto (@) alineado centro con borde tenue
    for ($rIdx = 8; $rIdx <= 27; $rIdx++) {
        $sheetXml .= '<row r="' . $rIdx . '" ht="22" customHeight="1">' . "\n";
        $sheetXml .= '<c r="A' . $rIdx . '" s="11"/>';
        $sheetXml .= '<c r="B' . $rIdx . '" s="10"/>';
        $sheetXml .= '<c r="C' . $rIdx . '" s="11"/>';
        $sheetXml .= '<c r="D' . $rIdx . '" s="11"/>';
        $sheetXml .= "\n</row>\n";
    }

    $sheetXml .= "</sheetData>\n";
    // Fusiones para los banners superiores y celdas de metadatos (B:D)
    $sheetXml .= '<mergeCells count="6">' . "\n";
    $sheetXml .= '<mergeCell ref="A1:D1"/>' . "\n";
    $sheetXml .= '<mergeCell ref="A2:D2"/>' . "\n";
    $sheetXml .= '<mergeCell ref="B3:D3"/>' . "\n";
    $sheetXml .= '<mergeCell ref="B4:D4"/>' . "\n";
    $sheetXml .= '<mergeCell ref="B5:D5"/>
    <mergeCell ref="B6:D6"/>' . "\n";
    $sheetXml .= '</mergeCells>' . "\n";
    $sheetXml .= '<pageMargins left="0.5" right="0.5" top="0.65" bottom="0.65" header="0.3" footer="0.3"/>' . "\n";
    $sheetXml .= '</worksheet>';

    // Definición de estilos profesionales OpenXML
    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1">'
        . '<numFmt numFmtId="49" formatCode="@"/>' // 49 = Formato de texto explícito en Excel
        . '</numFmts>'
        . '<fonts count="6">'
        . '<font><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>' // 0: Normal
        . '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Arial"/><family val="2"/></font>' // 1: Título A1
        . '<font><sz val="9.5"/><color rgb="FF475569"/><name val="Arial"/><family val="2"/></font>' // 2: Subtítulo A2
        . '<font><b/><sz val="9"/><color rgb="FF9D174D"/><name val="Arial"/><family val="2"/></font>' // 3: Meta labels
        . '<font><b/><sz val="10"/><color rgb="FF000000"/><name val="Arial"/><family val="2"/></font>' // 4: Column headers (Negrita Negro sobre blanco)
        . '<font><b/><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>' // 5: Meta valores negrita (Docente, Grupo, Contacto)
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>' // 0
        . '<fill><patternFill patternType="gray125"/></fill>' // 1
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFBE185D"/><bgColor indexed="64"/></patternFill></fill>' // 2: Rosa primario (#be185d)
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFDF2F8"/><bgColor indexed="64"/></patternFill></fill>' // 3: Rosa claro tenue para metadatos
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>' // 4: Blanco puro (#ffffff)
        . '</fills>'
        . '<borders count="3">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>' // 0: Sin borde
        . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>' // 1: Borde suave estándar
        . '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>' // 2: Borde suave metadatos
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="12">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0: Normal
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 1: Título A1:D1
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 2: Subtítulo A2:D2
        . '<xf numFmtId="0" fontId="3" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 3: Meta label
        . '<xf numFmtId="0" fontId="5" fillId="0" borderId="2" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 4: Meta valor negrita
        . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 5: Cabecera columnas (Blanco con texto negro en negrita)
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 6: Datos normal izq
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 7: Datos izq blanco
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 8: Datos blanco centro
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 9: Datos blanco centro
        . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 10: Texto (@) izq
        . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 11: Texto (@) izq
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $wbRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<bookViews><workbookView/></bookViews>'
        . '<sheets><sheet name="Inscripción" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $archivosZip = [
        '[Content_Types].xml'        => $contentTypesXml,
        '_rels/.rels'                => $relsXml,
        'xl/_rels/workbook.xml.rels' => $wbRelsXml,
        'xl/workbook.xml'            => $workbookXml,
        'xl/styles.xml'              => $stylesXml,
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
 * Genera y fuerza la descarga de la plantilla institucional en formato Excel (.xlsx).
 *
 * @param array $asig Datos de la asignación obtenidos desde la base de datos.
 * @return void
 */
function descargarPlantillaXlsxGrupo(array $asig): void
{
    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    $nombreGrupo = trim((string) ($asig['nombre_grupo'] ?? 'Grupo'));
    $nombreLimpio = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nombreGrupo);
    $nombreArchivo = 'Plantilla_Inscripcion_' . ($nombreLimpio ?: 'Grupo') . '.xlsx';

    $contenido = generarContenidoPlantillaXlsx($asig);

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . strlen($contenido));
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Content-Type-Options: nosniff');

    echo $contenido;
    exit;
}

/**
 * Genera y fuerza la descarga de la plantilla institucional CSV para un grupo específico.
 *
 * @param array $asig Datos de la asignación obtenidos desde la base de datos.
 * @return void
 */
function descargarPlantillaCsvGrupo(array $asig): void
{
    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    $nombreGrupo = trim((string) ($asig['nombre_grupo'] ?? 'GRUPO'));
    $nombreLimpio = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nombreGrupo);
    $nombreArchivo = 'Plantilla_Inscripcion_' . ($nombreLimpio ?: 'Grupo') . '.csv';

    $contenido = generarContenidoPlantillaCsv($asig);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . strlen($contenido));
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-Content-Type-Options: nosniff');

    echo $contenido;
    exit;
}
