<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ArchivosDocentes.php
 * Responsabilidad: Plantilla CSV y exportaciones seguras XLSX, PDF y CSV.
 */

declare(strict_types=1);

require_once __DIR__ . '/FuncionesDocentes.php';
require_once __DIR__ . '/ConsultasDocentes.php';

/**
 * Neutraliza valores que una hoja de cálculo podría interpretar como fórmulas.
 */
function sanitizarValorExportacionDocentes(string $valor): string
{
    $valorSinEspacios = ltrim($valor, " \t\r\n");
    if ($valorSinEspacios !== '' && in_array($valorSinEspacios[0], ['=', '+', '-', '@'], true)) {
        return "'" . $valor;
    }

    return $valor;
}

/**
 * Descarga la plantilla CSV oficial para importación masiva de docentes.
 */
/**
 * Descarga la plantilla oficial en formato Microsoft Excel (.xlsx) para docentes (solo encabezados).
 */
function descargarPlantillaXlsx(): void
{
    $encabezados = ['Numero Docente', 'Nombre(s)', 'Apellido Paterno', 'Apellido Materno', 'Correo institucional', 'Telefono', 'Contraseña'];
    $anchos = [18, 24, 22, 22, 34, 18, 20];

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    $sheetXml .= '<dimension ref="A1:G1"/>';
    $sheetXml .= '<sheetViews><sheetView showGridLines="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
    $sheetXml .= '<sheetFormatPr defaultRowHeight="20"/><cols>';
    foreach ($anchos as $idx => $ancho) {
        $col = $idx + 1;
        $sheetXml .= '<col min="' . $col . '" max="' . $col . '" width="' . $ancho . '" customWidth="1"/>';
    }
    $sheetXml .= '</cols><sheetData><row r="1" ht="28" customHeight="1">';
    foreach ($encabezados as $idx => $enc) {
        $sheetXml .= '<c r="' . chr(65 + $idx) . '1" s="1" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars($enc, ENT_XML1, 'UTF-8') . '</t></is></c>';
    }
    $sheetXml .= '</row></sheetData>';
    $sheetXml .= '<pageMargins left="0.5" right="0.5" top="0.65" bottom="0.65" header="0.3" footer="0.3"/>';
    $sheetXml .= '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1"><numFmt numFmtId="49" formatCode="@"/></numFmts>'
        . '<fonts count="2">'
        . '<font><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
        . '</fonts>'
        . '<fills count="3">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF059669"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FF047857"/></left><right style="thin"><color rgb="FF047857"/></right><top style="thin"><color rgb="FF047857"/></top><bottom style="medium"><color rgb="FF047857"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $wbRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Docentes" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $archivos = [
        '[Content_Types].xml'        => $contentTypesXml,
        '_rels/.rels'                => $relsXml,
        'xl/_rels/workbook.xml.rels' => $wbRelsXml,
        'xl/workbook.xml'            => $workbookXml,
        'xl/styles.xml'              => $stylesXml,
        'xl/worksheets/sheet1.xml'   => $sheetXml,
    ];

    $contenido = empaquetarXlsxDocentes($archivos);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="plantilla_alta_docentes.xlsx"');
    header('Content-Length: ' . strlen($contenido));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo $contenido;
    exit;
}

function descargarPlantillaCsv(): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="plantilla_alta_docentes.csv"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida !== false) {
        fputcsv($salida, ['Numero Docente', 'Nombre(s)', 'Apellido Paterno', 'Apellido Materno', 'Correo institucional', 'Telefono', 'Contraseña']);
        fclose($salida);
    }
    exit;
}

/**
 * Exporta el directorio de docentes a CSV respetando búsqueda y estado.
 */
function exportarDocentesCsv(PDO $pdo, string $busqueda = '', string $filtroEstado = ''): void
{
    $docentes = obtenerDocentes($pdo, $busqueda, $filtroEstado);
    $nombreArchivo = 'docentes_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";

    $salida = fopen('php://output', 'w');
    if ($salida !== false) {
        fputcsv($salida, [
            'Clave Docente',
            'Nombre',
            'Apellido Paterno',
            'Apellido Materno',
            'Correo Institucional',
            'Teléfono',
            'Estado',
            'Fecha de Registro',
        ]);

        foreach ($docentes as $docente) {
            fputcsv($salida, [
                sanitizarValorExportacionDocentes((string) $docente['numero_docente']),
                sanitizarValorExportacionDocentes((string) $docente['nombre']),
                sanitizarValorExportacionDocentes((string) $docente['apellido_paterno']),
                sanitizarValorExportacionDocentes((string) ($docente['apellido_materno'] ?? '')),
                sanitizarValorExportacionDocentes((string) $docente['correo_institucional']),
                sanitizarValorExportacionDocentes((string) ($docente['telefono'] ?? '')),
                sanitizarValorExportacionDocentes((string) $docente['estado']),
                sanitizarValorExportacionDocentes((string) ($docente['fecha_registro'] ?? '')),
            ]);
        }

        fclose($salida);
    }
    exit;
}

/**
 * Construye un XLSX OpenXML real, sin dependencias externas.
 */
function convertirFechaExcelDocentes(string $fecha): ?float
{
    $partes = date_parse($fecha);
    if ($partes['error_count'] > 0 || $partes['warning_count'] > 0 || empty($partes['year']) || empty($partes['month']) || empty($partes['day'])) {
        return null;
    }

    $segundos = gmmktime(
        (int) ($partes['hour'] ?? 0),
        (int) ($partes['minute'] ?? 0),
        (int) ($partes['second'] ?? 0),
        (int) $partes['month'],
        (int) $partes['day'],
        (int) $partes['year']
    );

    return ($segundos / 86400) + 25569;
}

/**
 * Empaqueta las partes OpenXML en un ZIP compatible con XLSX.
 *
 * @param array<string, string> $archivos
 */
function empaquetarXlsxDocentes(array $archivos): string
{
    $datosZip = '';
    $directorioCentral = '';
    $offset = 0;
    foreach ($archivos as $nombre => $contenido) {
        $tamano = strlen($contenido);
        $crc = crc32($contenido);
        $comprimido = gzdeflate($contenido);
        $tamanoComprimido = strlen($comprimido);
        $cabeceraLocal = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 8, 0, 0, $crc, $tamanoComprimido, $tamano, strlen($nombre), 0);
        $datosZip .= $cabeceraLocal . $nombre . $comprimido;

        $cabeceraCentral = pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 8, 0, 0, $crc, $tamanoComprimido, $tamano, strlen($nombre), 0, 0, 0, 0, 32, $offset);
        $directorioCentral .= $cabeceraCentral . $nombre;
        $offset += strlen($cabeceraLocal) + strlen($nombre) + $tamanoComprimido;
    }

    $finDirectorio = pack('VvvvvVVv', 0x06054b50, 0, 0, count($archivos), count($archivos), strlen($directorioCentral), $offset, 0);
    return $datosZip . $directorioCentral . $finDirectorio;
}

/**
 * Construye el XLSX institucional de docentes con estilos, filtro y panel congelado.
 */
function construirXlsxDocentes(array $docentes): string
{
    $encabezados = ['Clave Docente', 'Nombre', 'Apellido Paterno', 'Apellido Materno', 'Correo Institucional', 'Teléfono', 'Estado', 'Fecha de Registro'];
    $ultimaFila = max(1, count($docentes) + 1);

    $celdaTexto = static function (string $referencia, string $valor, int $estilo): string {
        $seguro = htmlspecialchars(sanitizarValorExportacionDocentes($valor), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<c r="' . $referencia . '" s="' . $estilo . '" t="inlineStr"><is><t xml:space="preserve">' . $seguro . '</t></is></c>';
    };
    $celdaNumero = static function (string $referencia, float $valor, int $estilo): string {
        $numero = rtrim(rtrim(number_format($valor, 10, '.', ''), '0'), '.');
        return '<c r="' . $referencia . '" s="' . $estilo . '"><v>' . $numero . '</v></c>';
    };

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    $sheetXml .= '<dimension ref="A1:H' . $ultimaFila . '"/>';
    $sheetXml .= '<sheetViews><sheetView showGridLines="0" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
    $sheetXml .= '<sheetFormatPr defaultRowHeight="19"/><cols>';
    foreach ([18, 24, 23, 23, 38, 18, 14, 22] as $indice => $ancho) {
        $columna = $indice + 1;
        $sheetXml .= '<col min="' . $columna . '" max="' . $columna . '" width="' . $ancho . '" customWidth="1"/>';
    }
    $sheetXml .= '</cols><sheetData><row r="1" ht="30" customHeight="1">';
    foreach ($encabezados as $indice => $encabezado) {
        $sheetXml .= $celdaTexto(chr(65 + $indice) . '1', $encabezado, 1);
    }
    $sheetXml .= '</row>';

    $numeroFila = 2;
    foreach ($docentes as $docente) {
        $alternada = $numeroFila % 2 === 1;
        $estiloTexto = $alternada ? 3 : 2;
        $estiloCentro = $alternada ? 5 : 4;
        $estiloFecha = $alternada ? 7 : 6;
        $lineasTexto = max(
            1,
            (int) ceil(strlen((string) $docente['nombre']) / 22),
            (int) ceil(strlen((string) $docente['apellido_paterno']) / 21),
            (int) ceil(strlen((string) ($docente['apellido_materno'] ?? '')) / 21),
            (int) ceil(strlen((string) $docente['correo_institucional']) / 35)
        );
        $altoFila = max(21, $lineasTexto * 15);
        $sheetXml .= '<row r="' . $numeroFila . '" ht="' . $altoFila . '" customHeight="1">';
        $sheetXml .= $celdaTexto('A' . $numeroFila, (string) $docente['numero_docente'], $estiloTexto);
        $sheetXml .= $celdaTexto('B' . $numeroFila, (string) $docente['nombre'], $estiloTexto);
        $sheetXml .= $celdaTexto('C' . $numeroFila, (string) $docente['apellido_paterno'], $estiloTexto);
        $sheetXml .= $celdaTexto('D' . $numeroFila, (string) ($docente['apellido_materno'] ?? ''), $estiloTexto);
        $sheetXml .= $celdaTexto('E' . $numeroFila, (string) $docente['correo_institucional'], $estiloTexto);
        $sheetXml .= $celdaTexto('F' . $numeroFila, (string) ($docente['telefono'] ?? ''), $estiloTexto);
        $sheetXml .= $celdaTexto('G' . $numeroFila, (string) $docente['estado'], $estiloCentro);

        $fechaOriginal = (string) ($docente['fecha_registro'] ?? '');
        $fechaSerial = convertirFechaExcelDocentes($fechaOriginal);
        if ($fechaSerial !== null) {
            $sheetXml .= $celdaNumero('H' . $numeroFila, $fechaSerial, $estiloFecha);
        } else {
            $sheetXml .= $celdaTexto('H' . $numeroFila, $fechaOriginal, $estiloCentro);
        }
        $sheetXml .= '</row>';
        $numeroFila++;
    }
    $sheetXml .= '</sheetData><autoFilter ref="A1:H' . $ultimaFila . '"/>';
    $sheetXml .= '<pageMargins left="0.35" right="0.35" top="0.6" bottom="0.6" header="0.3" footer="0.3"/></worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy hh:mm"/></numFmts>'
        . '<fonts count="2"><font><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/><family val="2"/></font></fonts>'
        . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF1F2A44"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left/><right/><top/><bottom style="medium"><color rgb="FF8C234A"/></bottom><diagonal/></border>'
        . '<border><left/><right/><top/><bottom style="thin"><color rgb="FFE1E5EA"/></bottom><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="8">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="2" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="2" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="164" fontId="0" fillId="0" borderId="2" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="164" fontId="0" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

    return empaquetarXlsxDocentes([
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView/></bookViews>'
            . '<sheets><sheet name="Docentes" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/styles.xml' => $stylesXml,
        'xl/worksheets/sheet1.xml' => $sheetXml,
    ]);
}

/**
 * Exporta el directorio de docentes a XLSX respetando búsqueda y estado.
 */
function exportarDocentesXlsx(PDO $pdo, string $busqueda = '', string $filtroEstado = ''): void
{
    $contenido = construirXlsxDocentes(obtenerDocentes($pdo, $busqueda, $filtroEstado));
    $nombreArchivo = 'docentes_' . date('Y-m-d') . '.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . strlen($contenido));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo $contenido;
    exit;
}

/**
 * Convierte y escapa texto UTF-8 para una cadena literal PDF con fuente WinAnsi.
 */
function convertirTextoPdfDocentes(string $texto): string
{
    $convertido = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texto);
    if ($convertido === false) {
        $convertido = $texto;
    }
    $convertido = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $convertido) ?? '';
    return trim((string) preg_replace('/\s+/', ' ', $convertido));
}

function escaparTextoPdfDocentes(string $texto): string
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texto);
}

/**
 * Divide texto en líneas y conserva el contenido completo, incluso palabras largas.
 *
 * @return string[]
 */
function dividirTextoPdfDocentes(string $texto, int $maximoCaracteres): array
{
    $texto = convertirTextoPdfDocentes($texto);
    if ($texto === '') {
        return [''];
    }

    $palabras = preg_split('/\s+/', $texto) ?: [$texto];
    $lineas = [];
    $actual = '';
    foreach ($palabras as $palabra) {
        $segmentos = strlen($palabra) > $maximoCaracteres ? str_split($palabra, $maximoCaracteres) : [$palabra];
        foreach ($segmentos as $segmento) {
            $candidata = $actual === '' ? $segmento : $actual . ' ' . $segmento;
            if (strlen($candidata) <= $maximoCaracteres) {
                $actual = $candidata;
            } else {
                if ($actual !== '') {
                    $lineas[] = $actual;
                }
                $actual = $segmento;
            }
        }
    }
    if ($actual !== '') {
        $lineas[] = $actual;
    }
    return $lineas ?: [''];
}

function prepararFilasPdfDocentes(array $docentes): array
{
    $filas = [];
    foreach ($docentes as $indice => $docente) {
        $nombreCompleto = trim((string) $docente['nombre'] . ' ' . (string) $docente['apellido_paterno'] . ' ' . (string) ($docente['apellido_materno'] ?? ''));
        $fechaOriginal = (string) ($docente['fecha_registro'] ?? '');
        $timestamp = $fechaOriginal !== '' ? strtotime($fechaOriginal) : false;
        $fecha = $timestamp !== false ? date('d/m/Y H:i', $timestamp) : $fechaOriginal;
        $columnas = [
            dividirTextoPdfDocentes((string) $docente['numero_docente'], 13),
            dividirTextoPdfDocentes($nombreCompleto, 29),
            dividirTextoPdfDocentes((string) $docente['correo_institucional'], 35),
            dividirTextoPdfDocentes((string) ($docente['telefono'] ?? ''), 16),
            dividirTextoPdfDocentes((string) $docente['estado'], 11),
            dividirTextoPdfDocentes($fecha, 17),
        ];
        $cantidadLineas = max(array_map('count', $columnas));
        $filas[] = ['columnas' => $columnas, 'alto' => max(20, 9 + ($cantidadLineas * 8.5)), 'alternada' => $indice % 2 === 1];
    }
    return $filas;
}

/**
 * Construye un PDF institucional multipágina en orientación horizontal.
 */
function construirPdfDocentes(array $docentes, string $busqueda = '', string $filtroEstado = ''): string
{
    $descripcionFiltros = $filtroEstado !== '' ? 'Estado: ' . $filtroEstado : 'Todos los estados';
    if ($busqueda !== '') {
        $descripcionFiltros .= ' - Búsqueda: ' . $busqueda;
    }
    $lineasFiltro = dividirTextoPdfDocentes($descripcionFiltros, 64);
    $altoMetadatos = max(38, 20 + (count($lineasFiltro) * 9));
    $topeMetadatos = 527;
    $baseMetadatos = $topeMetadatos - $altoMetadatos;
    $topeTabla = $baseMetadatos - 12;
    $inicioFilas = $topeTabla - 24;
    $limiteInferior = 58;

    $filasPreparadas = prepararFilasPdfDocentes($docentes);
    $paginas = [[]];
    $paginaActual = 0;
    $yDisponible = $inicioFilas;
    foreach ($filasPreparadas as $fila) {
        if (!empty($paginas[$paginaActual]) && $yDisponible - $fila['alto'] < $limiteInferior) {
            $paginaActual++;
            $paginas[$paginaActual] = [];
            $yDisponible = $inicioFilas;
        }
        $paginas[$paginaActual][] = $fila;
        $yDisponible -= $fila['alto'];
    }

    $totalPaginas = count($paginas);
    $idFuenteNormal = 3 + ($totalPaginas * 2);
    $idFuenteNegrita = $idFuenteNormal + 1;
    $objetos = [];
    $idsPaginas = [];
    foreach ($paginas as $indice => $_filas) {
        $idsPaginas[] = 3 + ($indice * 2);
    }
    $objetos[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $referencias = implode(' ', array_map(static fn (int $id): string => $id . ' 0 R', $idsPaginas));
    $objetos[2] = '<< /Type /Pages /Kids [' . $referencias . '] /Count ' . $totalPaginas . ' >>';

    foreach ($paginas as $indicePagina => $filas) {
        $idPagina = 3 + ($indicePagina * 2);
        $idContenido = $idPagina + 1;
        $objetos[$idPagina] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 792 612] /Contents ' . $idContenido
            . ' 0 R /Resources << /Font << /F1 ' . $idFuenteNormal . ' 0 R /F2 ' . $idFuenteNegrita . ' 0 R >> >> >>';

        $stream = "0.122 0.165 0.267 rg\n";
        $stream .= "BT /F2 17 Tf 42 572 Td (" . escaparTextoPdfDocentes(convertirTextoPdfDocentes('CONTROL DE ASISTENCIA QR')) . ") Tj ET\n";
        $stream .= "0.35 0.39 0.47 rg BT /F1 10 Tf 42 553 Td (" . escaparTextoPdfDocentes(convertirTextoPdfDocentes('Directorio de docentes')) . ") Tj ET\n";
        $stream .= "0.549 0.137 0.290 RG 2 w 42 540 m 750 540 l S\n";
        $stream .= "0.953 0.957 0.965 rg 42 " . $baseMetadatos . " 708 " . $altoMetadatos . " re f\n";
        $stream .= "0.122 0.165 0.267 rg BT /F2 7 Tf 52 " . ($topeMetadatos - 13) . " Td (EMISION) Tj ET\n";
        $stream .= "0.20 0.23 0.30 rg BT /F1 8 Tf 52 " . ($topeMetadatos - 26) . " Td (" . escaparTextoPdfDocentes(convertirTextoPdfDocentes(date('d/m/Y H:i'))) . ") Tj ET\n";
        $stream .= "0.122 0.165 0.267 rg BT /F2 7 Tf 190 " . ($topeMetadatos - 13) . " Td (FILTRO APLICADO) Tj ET\n";
        foreach ($lineasFiltro as $indiceLinea => $linea) {
            $stream .= "0.20 0.23 0.30 rg BT /F1 8 Tf 190 " . ($topeMetadatos - 26 - ($indiceLinea * 9)) . " Td (" . escaparTextoPdfDocentes($linea) . ") Tj ET\n";
        }
        $stream .= "0.122 0.165 0.267 rg BT /F2 7 Tf 686 " . ($topeMetadatos - 13) . " Td (REGISTROS) Tj ET\n";
        $stream .= "0.20 0.23 0.30 rg BT /F2 10 Tf 686 " . ($topeMetadatos - 27) . " Td (" . count($docentes) . ") Tj ET\n";

        $stream .= "0.122 0.165 0.267 rg 42 " . ($topeTabla - 24) . " 708 24 re f\n";
        $stream .= "1 1 1 rg BT /F2 7.5 Tf 48 " . ($topeTabla - 15) . " Td (CLAVE) Tj 74 0 Td (PROFESOR\(A\)) Tj 172 0 Td (CORREO INSTITUCIONAL) Tj 206 0 Td (TELEFONO) Tj 96 0 Td (ESTADO) Tj 64 0 Td (REGISTRO) Tj ET\n";

        $y = $inicioFilas;
        if (empty($filas)) {
            $stream .= "0.35 0.39 0.47 rg BT /F1 9 Tf 273 " . ($y - 22) . " Td (No hay docentes con los filtros aplicados.) Tj ET\n";
        } else {
            foreach ($filas as $fila) {
                $alto = $fila['alto'];
                if ($fila['alternada']) {
                    $stream .= "0.953 0.957 0.965 rg 42 " . ($y - $alto + 2) . " 708 " . $alto . " re f\n";
                }
                foreach ($fila['columnas'] as $indiceColumna => $lineas) {
                    $posicionesX = [48, 122, 294, 500, 596, 660];
                    foreach ($lineas as $indiceLinea => $linea) {
                        $stream .= "0.122 0.165 0.267 rg BT /F1 7.3 Tf " . $posicionesX[$indiceColumna] . ' ' . ($y - 13 - ($indiceLinea * 8.5)) . " Td (" . escaparTextoPdfDocentes($linea) . ") Tj ET\n";
                    }
                }
                $stream .= "0.88 0.90 0.93 RG 0.4 w 42 " . ($y - $alto + 2) . " m 750 " . ($y - $alto + 2) . " l S\n";
                $y -= $alto;
            }
        }

        $stream .= "0.78 0.80 0.84 RG 0.5 w 42 42 m 750 42 l S\n";
        $stream .= "0.35 0.39 0.47 rg BT /F1 7 Tf 42 26 Td (" . escaparTextoPdfDocentes(convertirTextoPdfDocentes('Documento administrativo - ASISTENCIA QR')) . ") Tj ET\n";
        $stream .= "0.35 0.39 0.47 rg BT /F1 7 Tf 690 26 Td (" . escaparTextoPdfDocentes(convertirTextoPdfDocentes('Página ' . ($indicePagina + 1) . ' de ' . $totalPaginas)) . ") Tj ET\n";
        $objetos[$idContenido] = '<< /Length ' . strlen($stream) . ">>\nstream\n" . $stream . "endstream";
    }

    $objetos[$idFuenteNormal] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objetos[$idFuenteNegrita] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
    ksort($objetos);

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0 => 0];
    foreach ($objetos as $id => $objeto) {
        $offsets[$id] = strlen($pdf);
        $pdf .= $id . " 0 obj\n" . $objeto . "\nendobj\n";
    }
    $inicioXref = strlen($pdf);
    $cantidadObjetos = max(array_keys($objetos)) + 1;
    $pdf .= "xref\n0 " . $cantidadObjetos . "\n0000000000 65535 f \n";
    for ($id = 1; $id < $cantidadObjetos; $id++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
    }
    $pdf .= "trailer\n<< /Size " . $cantidadObjetos . " /Root 1 0 R >>\nstartxref\n" . $inicioXref . "\n%%EOF\n";
    return $pdf;
}

/**
 * Exporta el directorio de docentes a PDF respetando búsqueda y estado.
 */
function exportarDocentesPdf(PDO $pdo, string $busqueda = '', string $filtroEstado = ''): void
{
    $contenido = construirPdfDocentes(obtenerDocentes($pdo, $busqueda, $filtroEstado), $busqueda, $filtroEstado);
    $nombreArchivo = 'docentes_' . date('Y-m-d') . '.pdf';

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Content-Length: ' . strlen($contenido));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo $contenido;
    exit;
}

/**
 * Procesa las descargas solicitadas vía GET antes de generar HTML.
 */
function manejarAccionesArchivos(PDO $pdo): void
{
    if (isset($_GET['plantilla'])) {
        if ($_GET['plantilla'] === 'xlsx') {
            descargarPlantillaXlsx();
        } elseif ($_GET['plantilla'] === 'csv') {
            descargarPlantillaCsv();
        }
    }

    if (!isset($_GET['accion']) || $_GET['accion'] !== 'exportar_docentes') {
        return;
    }

    $formato = strtolower(trim((string) ($_GET['formato'] ?? 'csv')));
    $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
    if (strlen($busqueda) > 100) {
        $busqueda = substr($busqueda, 0, 100);
    }
    $filtroEstado = trim((string) ($_GET['estado'] ?? ''));
    if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $filtroEstado = '';
    }

    if ($formato === 'xlsx') {
        exportarDocentesXlsx($pdo, $busqueda, $filtroEstado);
    } elseif ($formato === 'pdf') {
        exportarDocentesPdf($pdo, $busqueda, $filtroEstado);
    } else {
        exportarDocentesCsv($pdo, $busqueda, $filtroEstado);
    }
}
