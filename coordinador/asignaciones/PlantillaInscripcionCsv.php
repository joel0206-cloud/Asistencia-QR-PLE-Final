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

    $stream = fopen('php://temp', 'r+');
    if ($stream === false) {
        return '';
    }

    // Escribir marca de orden de bytes (BOM) UTF-8 para visualización correcta en Excel y LibreOffice
    fprintf($stream, "\xEF\xBB\xBF");

    // 1. Encabezado institucional de exactamente 3 filas
    fputcsv($stream, ['GRUPO', sanitizarCeldaCsv($nombreGrupo)]);
    fputcsv($stream, ['DOCENTE', sanitizarCeldaCsv($nombreDocente)]);
    fputcsv($stream, ['CONTACTO DOCENTE', sanitizarCeldaCsv($telefonoDocente)]);

    // 2. Línea en blanco separadora
    fputcsv($stream, []);

    // 3. Cabecera obligatoria de exactamente 4 columnas para alumnos
    fputcsv($stream, [
        'MATRICULA',
        'NOMBRE COMPLETO',
        'GRUPO',
        'TELEFONO DEL ALUMNO'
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
    $nivelGrupo = trim((string) ($asig['nombre_level'] ?? 'NIVEL'));

    $headers = [
        'MATRICULA',
        'NOMBRE COMPLETO',
        'GRUPO',
        'TELEFONO DEL ALUMNO'
    ];

    // Anchos de columna óptimos y uniformes para cada campo
    $anchos = [
        1 => 20, // A: MATRICULA (centrado)
        2 => 38, // B: NOMBRE COMPLETO (izquierda)
        3 => 18, // C: GRUPO (centrado)
        4 => 22  // D: TELEFONO DEL ALUMNO (centrado)
    ];

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<dimension ref="A1:D30"/>' . "\n";
    // Vista con panel superior congelado en la fila 6 (cabecera de columnas de alumnos)
    $sheetXml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="6" topLeftCell="A7" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . "\n";
    $sheetXml .= '<sheetFormatPr defaultRowHeight="20"/>' . "\n";
    $sheetXml .= '<cols>' . "\n";
    foreach ($anchos as $colNum => $w) {
        $sheetXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>' . "\n";
    }
    $sheetXml .= '</cols>' . "\n";
    $sheetXml .= "<sheetData>\n";

    // Fila 1: Banner institucional
    $sheetXml .= '<row r="1" ht="30" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A1" s="1" t="inlineStr"><is><t>INSTITUTO TECNOLÓGICO SUPERIOR DE CIUDAD CONSTITUCIÓN</t></is></c>';
    $sheetXml .= '<c r="B1" s="1"/><c r="C1" s="1"/><c r="D1" s="1"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 2: Subtítulo
    $sheetXml .= '<row r="2" ht="24" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A2" s="2" t="inlineStr"><is><t>PLANTILLA INSTITUCIONAL - INSCRIPCIÓN DE ALUMNOS A GRUPO</t></is></c>';
    $sheetXml .= '<c r="B2" s="2"/><c r="C2" s="2"/><c r="D2" s="2"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 3: Información de Grupo y Docente
    $sheetXml .= '<row r="3" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A3" s="3" t="inlineStr"><is><t>GRUPO DE INGLÉS:</t></is></c>';
    $sheetXml .= '<c r="B3" s="4" t="inlineStr"><is><t>' . htmlspecialchars($nivelGrupo . ' - ' . $nombreGrupo, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C3" s="3" t="inlineStr"><is><t>DOCENTE ASIGNADO:</t></is></c>';
    $sheetXml .= '<c r="D3" s="4" t="inlineStr"><is><t>' . htmlspecialchars($nombreDocente, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '</row>' . "\n";

    // Fila 4: Contacto e instrucciones
    $sheetXml .= '<row r="4" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A4" s="3" t="inlineStr"><is><t>TELÉFONO DOCENTE:</t></is></c>';
    $sheetXml .= '<c r="B4" s="4" t="inlineStr"><is><t>' . htmlspecialchars($telefonoDocente, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C4" s="3" t="inlineStr"><is><t>INSTRUCCIONES:</t></is></c>';
    $sheetXml .= '<c r="D4" s="4" t="inlineStr"><is><t>Capture matrícula (obligatoria) y grupo de carrera.</t></is></c>';
    $sheetXml .= '</row>' . "\n";

    // Fila 5: Separador suave
    $sheetXml .= '<row r="5" ht="10" customHeight="1"><c r="A5"/><c r="B5"/><c r="C5"/><c r="D5"/></row>' . "\n";

    // Fila 6: Encabezados de columnas de alumnos (Fondo Frambuesa institucional #8C234A, texto blanco y negrita)
    $sheetXml .= '<row r="6" ht="28" customHeight="1">' . "\n";
    $cols = ['A', 'B', 'C', 'D'];
    foreach ($headers as $idx => $h) {
        $colLetter = $cols[$idx];
        $sheetXml .= '<c r="' . $colLetter . '6" s="5" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $sheetXml .= "\n</row>\n";

    // Filas 7 a 26: 20 filas preformateadas listas con bordes, alturas uniformes y estilos de celdas
    for ($rIdx = 7; $rIdx <= 26; $rIdx++) {
        $esImpar = ($rIdx % 2 === 1);
        $sTexto  = $esImpar ? 7 : 6;  // 6=blanco izquierda, 7=zebra izquierda
        $sCentro = $esImpar ? 9 : 8;  // 8=blanco centrado, 9=zebra centrado

        $sheetXml .= '<row r="' . $rIdx . '" ht="22" customHeight="1">' . "\n";
        $sheetXml .= '<c r="A' . $rIdx . '" s="' . $sCentro . '" t="inlineStr"><is><t></t></is></c>';
        $sheetXml .= '<c r="B' . $rIdx . '" s="' . $sTexto  . '" t="inlineStr"><is><t></t></is></c>';
        $sheetXml .= '<c r="C' . $rIdx . '" s="' . $sCentro . '" t="inlineStr"><is><t></t></is></c>';
        $sheetXml .= '<c r="D' . $rIdx . '" s="' . $sCentro . '" t="inlineStr"><is><t></t></is></c>';
        $sheetXml .= "\n</row>\n";
    }

    $sheetXml .= "</sheetData>\n";
    // Fusiones para los banners superiores
    $sheetXml .= '<mergeCells count="2">' . "\n";
    $sheetXml .= '<mergeCell ref="A1:D1"/>' . "\n";
    $sheetXml .= '<mergeCell ref="A2:D2"/>' . "\n";
    $sheetXml .= '</mergeCells>' . "\n";
    $sheetXml .= '<pageMargins left="0.5" right="0.5" top="0.65" bottom="0.65" header="0.3" footer="0.3"/>' . "\n";
    $sheetXml .= '</worksheet>';

    // Definición de estilos profesionales OpenXML (Paleta institucional de ASISTENCIA QR)
    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="5">'
        . '<font><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>' // 0: Normal
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial"/><family val="2"/></font>' // 1: Banner/Cabecera
        . '<font><b/><sz val="9.5"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>' // 2: Subtítulo
        . '<font><b/><sz val="9"/><color rgb="FF8C234A"/><name val="Arial"/><family val="2"/></font>' // 3: Meta labels
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/><family val="2"/></font>' // 4: Column headers
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>' // 0
        . '<fill><patternFill patternType="gray125"/></fill>' // 1
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF8C234A"/><bgColor indexed="64"/></patternFill></fill>' // 2: Vino institucional
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFDF2F8"/><bgColor indexed="64"/></patternFill></fill>' // 3: Rosa tenue meta
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>' // 4: Zebra gris tenue
        . '</fills>'
        . '<borders count="3">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>' // 0: Sin borde
        . '<border><left style="thin"><color rgb="FF5B132F"/></left><right style="thin"><color rgb="FF5B132F"/></right><top style="thin"><color rgb="FF5B132F"/></top><bottom style="medium"><color rgb="FF5B132F"/></bottom><diagonal/></border>' // 1: Borde cabecera
        . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>' // 2: Borde celdas datos
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="10">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0: Normal
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 1: Banner A1:D1
        . '<xf numFmtId="0" fontId="2" fillId="4" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 2: Subtítulo A2:D2
        . '<xf numFmtId="0" fontId="3" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 3: Meta label
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 4: Meta valor
        . '<xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 5: Cabecera columnas
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 6: Datos blanco izq
        . '<xf numFmtId="0" fontId="0" fillId="4" borderId="2" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 7: Datos zebra izq
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 8: Datos blanco centro
        . '<xf numFmtId="0" fontId="0" fillId="4" borderId="2" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 9: Datos zebra centro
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
