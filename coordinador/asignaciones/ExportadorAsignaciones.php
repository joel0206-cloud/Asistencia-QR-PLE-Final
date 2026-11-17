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
 * Genera el paquete ZIP/OpenXML (.xlsx) auténtico en memoria para una asignación específica con su lista de alumnos.
 */
function generarXlsxDetalleGrupoAlumnos(array $asig, array $alumnos): string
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

    $anchos = [
        1 => 8,  // A: #
        2 => 18, // B: MATRÍCULA
        3 => 42, // C: NOMBRE COMPLETO
        4 => 20, // D: GRUPO
        5 => 20, // E: TELÉFONO
        6 => 16  // F: ESTADO
    ];

    $totalFilas = max(10, count($alumnos) + 7);

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<dimension ref="A1:F' . $totalFilas . '"/>' . "\n";
    $sheetXml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="7" topLeftCell="A8" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . "\n";
    $sheetXml .= '<sheetFormatPr defaultRowHeight="20"/>' . "\n";
    $sheetXml .= '<cols>' . "\n";
    foreach ($anchos as $colNum => $w) {
        $sheetXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>' . "\n";
    }
    $sheetXml .= '</cols>' . "\n";
    $sheetXml .= "<sheetData>\n";

    // Fila 1: Título
    $sheetXml .= '<row r="1" ht="30" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A1" s="1" t="inlineStr"><is><t>Lista de Alumnos Registrados - Grupo ' . htmlspecialchars($nombreGrupo, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="B1" s="1"/><c r="C1" s="1"/><c r="D1" s="1"/><c r="E1" s="1"/><c r="F1" s="1"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 2: Subtítulo
    $sheetXml .= '<row r="2" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A2" s="2" t="inlineStr"><is><t>ASISTENCIA QR - Coordinación del Programa de Inglés</t></is></c>';
    $sheetXml .= '<c r="B2" s="2"/><c r="C2" s="2"/><c r="D2" s="2"/><c r="E2" s="2"/><c r="F2" s="2"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 3: DOCENTE
    $sheetXml .= '<row r="3" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A3" s="3" t="inlineStr"><is><t>DOCENTE:</t></is></c>';
    $sheetXml .= '<c r="B3" s="4" t="inlineStr"><is><t>' . htmlspecialchars($nombreDocente, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C3" s="4"/><c r="D3" s="4"/><c r="E3" s="4"/><c r="F3" s="4"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 4: TELÉFONO DOCENTE
    $sheetXml .= '<row r="4" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A4" s="3" t="inlineStr"><is><t>TELÉFONO DEL DOCENTE:</t></is></c>';
    $sheetXml .= '<c r="B4" s="4" t="inlineStr"><is><t>' . htmlspecialchars($telefonoDocente, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C4" s="4"/><c r="D4" s="4"/><c r="E4" s="4"/><c r="F4" s="4"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 5: GRUPO
    $sheetXml .= '<row r="5" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A5" s="3" t="inlineStr"><is><t>GRUPO:</t></is></c>';
    $sheetXml .= '<c r="B5" s="4" t="inlineStr"><is><t>' . htmlspecialchars($nombreGrupo . ' (' . ($asig['nombre_level'] ?? '') . ')', ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C5" s="4"/><c r="D5" s="4"/><c r="E5" s="4"/><c r="F5" s="4"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 6: PERIODO
    $sheetXml .= '<row r="6" ht="22" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A6" s="3" t="inlineStr"><is><t>PERIODO:</t></is></c>';
    $sheetXml .= '<c r="B6" s="4" t="inlineStr"><is><t>' . htmlspecialchars($periodoTexto, ENT_XML1, 'UTF-8') . '</t></is></c>';
    $sheetXml .= '<c r="C6" s="4"/><c r="D6" s="4"/><c r="E6" s="4"/><c r="F6" s="4"/>' . "\n";
    $sheetXml .= '</row>' . "\n";

    // Fila 7: Cabeceras de columnas (fondo blanco con texto negro negrita)
    $sheetXml .= '<row r="7" ht="24" customHeight="1">' . "\n";
    $sheetXml .= '<c r="A7" s="5" t="inlineStr"><is><t>#</t></is></c>';
    $sheetXml .= '<c r="B7" s="5" t="inlineStr"><is><t>MATRICULA</t></is></c>';
    $sheetXml .= '<c r="C7" s="5" t="inlineStr"><is><t>NOMBRE COMPLETO</t></is></c>';
    $sheetXml .= '<c r="D7" s="5" t="inlineStr"><is><t>Grupo</t></is></c>';
    $sheetXml .= '<c r="E7" s="5" t="inlineStr"><is><t>Telefono</t></is></c>';
    $sheetXml .= '<c r="F7" s="5" t="inlineStr"><is><t>Estado</t></is></c>';
    $sheetXml .= '</row>' . "\n";

    // Filas 8+: Alumnos registrados
    $idx = 1;
    $filaActual = 8;
    if (!empty($alumnos)) {
        foreach ($alumnos as $al) {
            $mat = (string) ($al['matricula'] ?? '');
            $nom = (string) ($al['nombre_completo'] ?? '');
            $grp = (string) ($al['grupo_academico'] ?? $nombreGrupo);
            $tel = (string) ($al['telefono'] ?? '');
            $est = (string) ($al['estado_alumno'] ?? ($al['estado'] ?? 'Activo'));

            $sheetXml .= '<row r="' . $filaActual . '" ht="20">' . "\n";
            $sheetXml .= '<c r="A' . $filaActual . '" s="8"><v>' . $idx . '</v></c>';
            $sheetXml .= '<c r="B' . $filaActual . '" s="10" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones($mat), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $sheetXml .= '<c r="C' . $filaActual . '" s="6" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones($nom), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $sheetXml .= '<c r="D' . $filaActual . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones($grp), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $sheetXml .= '<c r="E' . $filaActual . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones($tel), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $sheetXml .= '<c r="F' . $filaActual . '" s="8" t="inlineStr"><is><t>' . htmlspecialchars(sanitizarParaFormulaAsignaciones($est), ENT_XML1, 'UTF-8') . '</t></is></c>';
            $sheetXml .= '</row>' . "\n";

            $idx++;
            $filaActual++;
        }
    } else {
        $sheetXml .= '<row r="' . $filaActual . '" ht="24">' . "\n";
        $sheetXml .= '<c r="A' . $filaActual . '" s="8"><v>1</v></c>';
        $sheetXml .= '<c r="B' . $filaActual . '" s="6" t="inlineStr"><is><t>Sin alumnos inscritos</t></is></c>';
        $sheetXml .= '<c r="C' . $filaActual . '" s="6"/><c r="D' . $filaActual . '" s="6"/><c r="E' . $filaActual . '" s="6"/><c r="F' . $filaActual . '" s="6"/>' . "\n";
        $sheetXml .= '</row>' . "\n";
        $filaActual++;
    }

    $sheetXml .= "</sheetData>\n";
    $sheetXml .= '<mergeCells count="6">' . "\n";
    $sheetXml .= '<mergeCell ref="A1:F1"/>' . "\n";
    $sheetXml .= '<mergeCell ref="A2:F2"/>' . "\n";
    $sheetXml .= '<mergeCell ref="B3:F3"/>' . "\n";
    $sheetXml .= '<mergeCell ref="B4:F4"/>' . "\n";
    $sheetXml .= '<mergeCell ref="B5:F5"/>' . "\n";
    $sheetXml .= '<mergeCell ref="B6:F6"/>' . "\n";
    $sheetXml .= '</mergeCells>' . "\n";
    $sheetXml .= '<pageMargins left="0.5" right="0.5" top="0.65" bottom="0.65" header="0.3" footer="0.3"/>' . "\n";
    $sheetXml .= '</worksheet>';

    // Definición de estilos profesionales OpenXML
    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1">'
        . '<numFmt numFmtId="49" formatCode="@"/>'
        . '</numFmts>'
        . '<fonts count="6">'
        . '<font><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>' // 0: Normal
        . '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Arial"/><family val="2"/></font>' // 1: Título A1
        . '<font><sz val="9.5"/><color rgb="FF475569"/><name val="Arial"/><family val="2"/></font>' // 2: Subtítulo A2
        . '<font><b/><sz val="9"/><color rgb="FF9D174D"/><name val="Arial"/><family val="2"/></font>' // 3: Meta labels
        . '<font><b/><sz val="10"/><color rgb="FF000000"/><name val="Arial"/><family val="2"/></font>' // 4: Column headers
        . '<font><b/><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>' // 5: Meta valores
        . '</fonts>'
        . '<fills count="5">'
        . '<fill><patternFill patternType="none"/></fill>' // 0
        . '<fill><patternFill patternType="gray125"/></fill>' // 1
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFBE185D"/><bgColor indexed="64"/></patternFill></fill>' // 2: Rosa primario (#be185d)
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFDF2F8"/><bgColor indexed="64"/></patternFill></fill>' // 3: Rosa claro tenue
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>' // 4: Blanco puro
        . '</fills>'
        . '<borders count="3">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="12">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0: Normal
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 1: Título
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 2: Subtítulo
        . '<xf numFmtId="0" fontId="3" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 3: Meta label
        . '<xf numFmtId="0" fontId="5" fillId="0" borderId="2" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 4: Meta valor negrita
        . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 5: Cabecera columnas
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 6: Datos izq
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 7
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 8: Datos centro
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 9
        . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 10: Texto (@)
        . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 11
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

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Alumnos" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $archivosZip = [
        '[Content_Types].xml'        => $contentTypesXml,
        '_rels/.rels'                => $relsXml,
        'xl/_rels/workbook.xml.rels' => $workbookRelsXml,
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
 * Genera el archivo CSV con la lista de alumnos para una asignación específica.
 */
function generarCsvDetalleGrupoAlumnos(array $asig, array $alumnos): string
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

    $memoria = fopen('php://temp', 'r+');
    if (!$memoria) {
        return '';
    }

    fwrite($memoria, "\xEF\xBB\xBF");
    fputcsv($memoria, ['Lista de Alumnos Registrados - Grupo ' . $nombreGrupo]);
    fputcsv($memoria, ['ASISTENCIA QR - Coordinación del Programa de Inglés']);
    fputcsv($memoria, ['DOCENTE:', sanitizarParaFormulaAsignaciones($nombreDocente)]);
    fputcsv($memoria, ['TELÉFONO DEL DOCENTE:', sanitizarParaFormulaAsignaciones($telefonoDocente)]);
    fputcsv($memoria, ['GRUPO:', sanitizarParaFormulaAsignaciones($nombreGrupo . ' (' . ($asig['nombre_level'] ?? '') . ')')]);
    fputcsv($memoria, ['PERIODO:', sanitizarParaFormulaAsignaciones($periodoTexto)]);
    fputcsv($memoria, ['#', 'MATRICULA', 'NOMBRE COMPLETO', 'Grupo', 'Telefono', 'Estado']);

    $idx = 1;
    if (!empty($alumnos)) {
        foreach ($alumnos as $al) {
            fputcsv($memoria, [
                $idx++,
                sanitizarParaFormulaAsignaciones((string) ($al['matricula'] ?? '')),
                sanitizarParaFormulaAsignaciones((string) ($al['nombre_completo'] ?? '')),
                sanitizarParaFormulaAsignaciones((string) ($al['grupo_academico'] ?? $nombreGrupo)),
                sanitizarParaFormulaAsignaciones((string) ($al['telefono'] ?? '')),
                sanitizarParaFormulaAsignaciones((string) ($al['estado_alumno'] ?? ($al['estado'] ?? 'Activo'))),
            ]);
        }
    } else {
        fputcsv($memoria, [1, 'Sin alumnos inscritos', '', '', '', '']);
    }

    rewind($memoria);
    $contenido = stream_get_contents($memoria);
    fclose($memoria);
    return is_string($contenido) ? $contenido : '';
}

/**
 * Genera el archivo PDF con la lista de alumnos para una asignación específica.
 */
function generarPdfDetalleGrupoAlumnos(array $asig, array $alumnos): string
{
    $nombreGrupo = trim((string) ($asig['nombre_grupo'] ?? 'GRUPO'));
    $nombreNivel = trim((string) ($asig['nombre_level'] ?? 'NIVEL'));
    $nombreDocente = trim((string) ($asig['docente_nombre'] ?? 'DOCENTE'));
    $nombrePeriodo = trim((string) ($asig['nombre_periodo'] ?? 'PERIODO'));
    $fechaInicio = trim((string) ($asig['fecha_inicio'] ?? ''));
    $fechaFin = trim((string) ($asig['fecha_fin'] ?? ''));
    $fechaHoy = date('Y-m-d H:i:s');

    $periodoTexto = $nombrePeriodo;
    if ($fechaInicio !== '' && $fechaFin !== '') {
        $periodoTexto .= ' (' . $fechaInicio . ' a ' . $fechaFin . ')';
    }

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";

    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>\nendobj\n";

    $stream = "BT\n";
    $stream .= "/F2 15 Tf\n50 740 Td\n(SISTEMA DE CONTROL DE ASISTENCIA QR) Tj\n";
    $stream .= "/F2 11 Tf\n0 -18 Td\n(Lista de Alumnos Registrados - Grupo: " . addcslashes($nombreGrupo . ' (' . $nombreNivel . ')', "()\\") . ") Tj\n";
    $stream .= "/F1 9 Tf\n0 -16 Td\n(Docente: " . addcslashes($nombreDocente, "()\\") . "   |   Periodo: " . addcslashes($periodoTexto, "()\\") . ") Tj\n";
    $stream .= "/F1 8.5 Tf\n0 -14 Td\n(Fecha de emision: " . $fechaHoy . "   |   Total alumnos: " . count($alumnos) . ") Tj\n";
    $stream .= "ET\n";

    $stream .= "0.75 0.1 0.36 RG\n1.5 w\n50 678 m 562 678 l S\n";

    $y = 650;
    // Cabecera tabla
    $stream .= "0.12 0.16 0.24 rg\n50 " . ($y - 5) . " 512 20 re\nf\n";

    $stream .= "1 1 1 rg\nBT\n/F2 8 Tf\n";
    $stream .= "55 " . ($y + 2) . " Td (#) Tj\n";
    $stream .= "25 0 Td (MATRICULA) Tj\n";
    $stream .= "80 0 Td (NOMBRE COMPLETO) Tj\n";
    $stream .= "185 0 Td (GRUPO ACAD.) Tj\n";
    $stream .= "85 0 Td (TELEFONO) Tj\n";
    $stream .= "80 0 Td (ESTADO) Tj\n";
    $stream .= "ET\n";

    $y -= 20;
    $zebra = false;

    if (empty($alumnos)) {
        $stream .= "0.5 0.5 0.5 rg\nBT\n/F1 9 Tf\n";
        $stream .= "200 " . ($y - 12) . " Td (No hay alumnos inscritos en este grupo.) Tj\n";
        $stream .= "ET\n";
    } else {
        $idx = 1;
        foreach ($alumnos as $al) {
            if ($zebra) {
                $stream .= "0.96 0.97 0.99 rg\n50 " . ($y - 4) . " 512 18 re\nf\n";
            }
            $zebra = !$zebra;

            $mat = (string) ($al['matricula'] ?? '');
            $nom = (string) ($al['nombre_completo'] ?? '');
            $grp = (string) ($al['grupo_academico'] ?? $nombreGrupo);
            $tel = (string) ($al['telefono'] ?? '');
            $est = (string) ($al['estado_alumno'] ?? ($al['estado'] ?? 'Activo'));

            $stream .= "0.15 0.18 0.25 rg\nBT\n/F1 8 Tf\n";
            $stream .= "55 " . ($y + 1) . " Td (" . $idx . ") Tj\n";
            $stream .= "25 0 Td (" . addcslashes($mat, "()\\") . ") Tj\n";
            $stream .= "80 0 Td (" . addcslashes(mb_substr($nom, 0, 32), "()\\") . ") Tj\n";
            $stream .= "185 0 Td (" . addcslashes(mb_substr($grp, 0, 14), "()\\") . ") Tj\n";
            $stream .= "85 0 Td (" . addcslashes(mb_substr($tel, 0, 14), "()\\") . ") Tj\n";
            $stream .= "80 0 Td (" . addcslashes($est, "()\\") . ") Tj\n";
            $stream .= "ET\n";

            $stream .= "0.90 0.92 0.95 RG\n0.5 w\n50 " . ($y - 4) . " m 562 " . ($y - 4) . " l S\n";

            $y -= 18;
            $idx++;
            if ($y < 65) {
                break;
            }
        }
    }

    $stream .= "BT\n/F1 8 Tf\n50 35 Td\n(Reporte oficial emitido por el Sistema de Asistencia QR - Coordinacion de Ingles.) Tj\nET\n";
    $stream .= "0.85 0.85 0.85 RG\n0.5 w\n50 48 m 562 48 l S\n";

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
 * Empaqueta múltiples archivos en un buffer ZIP estándar.
 */
function crearPaqueteZipArchivos(array $archivos): string
{
    $zipData = '';
    $cdData = '';
    $offset = 0;

    foreach ($archivos as $nombre => $contenido) {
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
    $eocd = pack('VvvvvVVv', 0x06054b50, 0, 0, count($archivos), count($archivos), $cdLen, $offset, 0);
    return $zipData . $cdData . $eocd;
}

/**
 * Limpia un nombre de grupo para usarlo con seguridad en nombres de archivo.
 */
function sanitizarNombreArchivoGrupo(string $nombre): string
{
    $limpio = preg_replace('/[^a-zA-Z0-9_\-]/', '_', trim($nombre));
    $limpio = preg_replace('/_+/', '_', (string) $limpio);
    return trim((string) $limpio, '_');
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
 * Si hay 2 o más grupos/asignaciones en los resultados, genera un archivo CSV individual
 * por cada grupo con su lista de alumnos y estado, y los entrega empaquetados en un archivo ZIP.
 */
function exportarAsignacionesCsv(PDO $pdo, string $busqueda = '', string $periodo = '', string $nivel = '', string $grupo = '', string $docente = '', string $estado = ''): void
{
    $asignaciones = obtenerAsignaciones($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);

    // Si hay 2 o más asignaciones/grupos filtrados, crear un archivo individual por grupo con alumnos
    if (count($asignaciones) >= 2) {
        $archivosZip = [];
        $contadorGrupos = [];

        foreach ($asignaciones as $asig) {
            $idAsig = (int) $asig['id_asignacion_docente'];
            $detalle = obtenerDetalleAlumnosAsignacion($pdo, $idAsig);
            $alumnos = $detalle['inscritos'] ?? [];

            $nombreBase = sanitizarNombreArchivoGrupo((string) ($asig['nombre_grupo'] ?? 'Grupo'));
            if ($nombreBase === '') {
                $nombreBase = 'Grupo_' . $idAsig;
            }
            if (isset($contadorGrupos[$nombreBase])) {
                $contadorGrupos[$nombreBase]++;
                $nombreArchivoGrupo = 'Grupo_' . $nombreBase . '_' . $contadorGrupos[$nombreBase] . '.csv';
            } else {
                $contadorGrupos[$nombreBase] = 1;
                $nombreArchivoGrupo = 'Grupo_' . $nombreBase . '.csv';
            }

            $archivosZip[$nombreArchivoGrupo] = generarCsvDetalleGrupoAlumnos($asig, $alumnos);
        }

        $paqueteZip = crearPaqueteZipArchivos($archivosZip);
        $nombreZip = 'asignaciones_grupos_' . date('Y-m-d') . '.zip';

        if (!headers_sent()) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $nombreZip . '"');
            header('Content-Length: ' . strlen($paqueteZip));
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        echo $paqueteZip;
        exit;
    }

    // Si solo hay 1 asignación en el resultado, exportar directamente con su lista de alumnos
    if (count($asignaciones) === 1) {
        $asig = $asignaciones[0];
        $detalle = obtenerDetalleAlumnosAsignacion($pdo, (int) $asig['id_asignacion_docente']);
        $alumnos = $detalle['inscritos'] ?? [];
        $contenido = generarCsvDetalleGrupoAlumnos($asig, $alumnos);
        $nombreGrupo = sanitizarNombreArchivoGrupo((string) ($asig['nombre_grupo'] ?? 'Grupo'));
        $nombreArchivo = 'Grupo_' . ($nombreGrupo ?: 'Asignacion') . '_' . date('Y-m-d') . '.csv';
    } else {
        $contenido = generarContenidoAsignacionesCsv($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
        $nombreArchivo = 'asignaciones_' . date('Y-m-d') . '.csv';
    }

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
 * Si hay 2 o más grupos/asignaciones en los resultados, genera un archivo XLSX individual
 * por cada grupo con su lista de alumnos y estado, y los entrega empaquetados en un archivo ZIP.
 */
function exportarAsignacionesXlsx(PDO $pdo, string $busqueda = '', string $periodo = '', string $nivel = '', string $grupo = '', string $docente = '', string $estado = ''): void
{
    $asignaciones = obtenerAsignaciones($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);

    // Si hay 2 o más asignaciones/grupos filtrados, crear un archivo individual por grupo con alumnos
    if (count($asignaciones) >= 2) {
        $archivosZip = [];
        $contadorGrupos = [];

        foreach ($asignaciones as $asig) {
            $idAsig = (int) $asig['id_asignacion_docente'];
            $detalle = obtenerDetalleAlumnosAsignacion($pdo, $idAsig);
            $alumnos = $detalle['inscritos'] ?? [];

            $nombreBase = sanitizarNombreArchivoGrupo((string) ($asig['nombre_grupo'] ?? 'Grupo'));
            if ($nombreBase === '') {
                $nombreBase = 'Grupo_' . $idAsig;
            }
            if (isset($contadorGrupos[$nombreBase])) {
                $contadorGrupos[$nombreBase]++;
                $nombreArchivoGrupo = 'Grupo_' . $nombreBase . '_' . $contadorGrupos[$nombreBase] . '.xlsx';
            } else {
                $contadorGrupos[$nombreBase] = 1;
                $nombreArchivoGrupo = 'Grupo_' . $nombreBase . '.xlsx';
            }

            $archivosZip[$nombreArchivoGrupo] = generarXlsxDetalleGrupoAlumnos($asig, $alumnos);
        }

        $paqueteZip = crearPaqueteZipArchivos($archivosZip);
        $nombreZip = 'asignaciones_grupos_' . date('Y-m-d') . '.zip';

        if (!headers_sent()) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $nombreZip . '"');
            header('Content-Length: ' . strlen($paqueteZip));
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        echo $paqueteZip;
        exit;
    }

    // Si solo hay 1 asignación en el resultado, exportar directamente con su lista de alumnos
    if (count($asignaciones) === 1) {
        $asig = $asignaciones[0];
        $detalle = obtenerDetalleAlumnosAsignacion($pdo, (int) $asig['id_asignacion_docente']);
        $alumnos = $detalle['inscritos'] ?? [];
        $paqueteXlsx = generarXlsxDetalleGrupoAlumnos($asig, $alumnos);
        $nombreGrupo = sanitizarNombreArchivoGrupo((string) ($asig['nombre_grupo'] ?? 'Grupo'));
        $nombreArchivo = 'Grupo_' . ($nombreGrupo ?: 'Asignacion') . '_' . date('Y-m-d') . '.xlsx';
    } else {
        $paqueteXlsx = generarContenidoAsignacionesXlsx($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
        $nombreArchivo = 'asignaciones_' . date('Y-m-d') . '.xlsx';
    }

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
 * Si hay 2 o más grupos/asignaciones en los resultados, genera un archivo PDF individual
 * por cada grupo con su lista de alumnos y estado, y los entrega empaquetados en un archivo ZIP.
 */
function exportarAsignacionesPdf(PDO $pdo, string $busqueda = '', string $periodo = '', string $nivel = '', string $grupo = '', string $docente = '', string $estado = ''): void
{
    $asignaciones = obtenerAsignaciones($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);

    // Si hay 2 o más asignaciones/grupos filtrados, crear un archivo individual por grupo con alumnos
    if (count($asignaciones) >= 2) {
        $archivosZip = [];
        $contadorGrupos = [];

        foreach ($asignaciones as $asig) {
            $idAsig = (int) $asig['id_asignacion_docente'];
            $detalle = obtenerDetalleAlumnosAsignacion($pdo, $idAsig);
            $alumnos = $detalle['inscritos'] ?? [];

            $nombreBase = sanitizarNombreArchivoGrupo((string) ($asig['nombre_grupo'] ?? 'Grupo'));
            if ($nombreBase === '') {
                $nombreBase = 'Grupo_' . $idAsig;
            }
            if (isset($contadorGrupos[$nombreBase])) {
                $contadorGrupos[$nombreBase]++;
                $nombreArchivoGrupo = 'Grupo_' . $nombreBase . '_' . $contadorGrupos[$nombreBase] . '.pdf';
            } else {
                $contadorGrupos[$nombreBase] = 1;
                $nombreArchivoGrupo = 'Grupo_' . $nombreBase . '.pdf';
            }

            $archivosZip[$nombreArchivoGrupo] = generarPdfDetalleGrupoAlumnos($asig, $alumnos);
        }

        $paqueteZip = crearPaqueteZipArchivos($archivosZip);
        $nombreZip = 'asignaciones_grupos_' . date('Y-m-d') . '.zip';

        if (!headers_sent()) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $nombreZip . '"');
            header('Content-Length: ' . strlen($paqueteZip));
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        echo $paqueteZip;
        exit;
    }

    // Si solo hay 1 asignación en el resultado, exportar directamente con su lista de alumnos
    if (count($asignaciones) === 1) {
        $asig = $asignaciones[0];
        $detalle = obtenerDetalleAlumnosAsignacion($pdo, (int) $asig['id_asignacion_docente']);
        $alumnos = $detalle['inscritos'] ?? [];
        $pdf = generarPdfDetalleGrupoAlumnos($asig, $alumnos);
        $nombreGrupo = sanitizarNombreArchivoGrupo((string) ($asig['nombre_grupo'] ?? 'Grupo'));
        $nombreArchivo = 'Grupo_' . ($nombreGrupo ?: 'Asignacion') . '_' . date('Y-m-d') . '.pdf';
    } else {
        $pdf = generarContenidoAsignacionesPdf($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
        $nombreArchivo = 'asignaciones_' . date('Y-m-d') . '.pdf';
    }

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
