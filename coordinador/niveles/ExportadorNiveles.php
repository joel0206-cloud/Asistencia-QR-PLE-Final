<?php
/**
 * ASISTENCIA QR - Módulo de Niveles
 * Archivo: ExportadorNiveles.php
 * Responsabilidad: Generación y descarga segura de exportaciones oficiales en XLSX, PDF y CSV.
 * Conforme con las directrices de la Skill: exportaciones-reportes.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasNiveles.php';

if (!function_exists('sanitizarParaFormula')) {
    /**
     * Sanitiza valores de texto para prevenir inyección de fórmulas en CSV y hojas de cálculo.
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
 * Exporta el catálogo de niveles en formato CSV respetando filtros y búsqueda.
 */
function exportarNivelesCsv(PDO $pdo, string $busqueda = '', string $filtroEstado = '', string $filtroGrupos = ''): void
{
    $niveles = obtenerNiveles($pdo, $busqueda, $filtroEstado, null, 0, $filtroGrupos);
    $fechaHoy = date('Y-m-d');
    $nombreArchivo = 'niveles_' . $fechaHoy . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";

    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, [
            'ID',
            'Código de Nivel',
            'Estado',
            'Total Grupos Asociados',
            'Grupos Activos',
            'Fecha de Exportación',
        ]);

        foreach ($niveles as $niv) {
            fputcsv($salida, [
                $niv['id_nivel'],
                sanitizarParaFormula((string) $niv['nombre_level']),
                sanitizarParaFormula((string) $niv['estado']),
                (int) ($niv['total_grupos'] ?? 0),
                (int) ($niv['grupos_activos'] ?? 0),
                $fechaHoy,
            ]);
        }

        fclose($salida);
    }
    exit;
}

/**
 * Convierte una fecha válida a número serial de Excel sin desplazar su zona horaria.
 */
function convertirFechaExcelNiveles(string $fecha): ?float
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
 * Empaqueta archivos OpenXML en un ZIP compatible con XLSX usando zlib nativo.
 *
 * @param array<string, string> $archivos
 */
function empaquetarXlsxNiveles(array $archivos): string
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

    $finDirectorio = pack(
        'VvvvvVVv',
        0x06054b50,
        0,
        0,
        count($archivos),
        count($archivos),
        strlen($directorioCentral),
        $offset,
        0
    );

    return $datosZip . $directorioCentral . $finDirectorio;
}

/**
 * Construye el XLSX institucional de niveles con estilos, filtro y panel congelado.
 */
function construirXlsxNiveles(array $niveles, ?string $fechaExportacion = null): string
{
    $fechaExportacion = $fechaExportacion ?? date('Y-m-d');
    $encabezados = ['ID', 'Código de Nivel', 'Estado', 'Total Grupos Asociados', 'Grupos Activos', 'Fecha de Exportación'];
    $ultimaFila = max(1, count($niveles) + 1);

    $celdaTexto = static function (string $referencia, string $valor, int $estilo): string {
        $seguro = htmlspecialchars(sanitizarParaFormula($valor), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<c r="' . $referencia . '" s="' . $estilo . '" t="inlineStr"><is><t xml:space="preserve">' . $seguro . '</t></is></c>';
    };
    $celdaNumero = static function (string $referencia, int|float $valor, int $estilo): string {
        $numero = is_float($valor) ? rtrim(rtrim(number_format($valor, 10, '.', ''), '0'), '.') : (string) $valor;
        return '<c r="' . $referencia . '" s="' . $estilo . '"><v>' . $numero . '</v></c>';
    };

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    $sheetXml .= '<dimension ref="A1:F' . $ultimaFila . '"/>';
    $sheetXml .= '<sheetViews><sheetView showGridLines="0" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
    $sheetXml .= '<sheetFormatPr defaultRowHeight="19"/>';
    $sheetXml .= '<cols>';
    foreach ([10, 26, 16, 25, 19, 23] as $indice => $ancho) {
        $columna = $indice + 1;
        $sheetXml .= '<col min="' . $columna . '" max="' . $columna . '" width="' . $ancho . '" customWidth="1"/>';
    }
    $sheetXml .= '</cols><sheetData><row r="1" ht="30" customHeight="1">';
    foreach ($encabezados as $indice => $encabezado) {
        $sheetXml .= $celdaTexto(chr(65 + $indice) . '1', $encabezado, 1);
    }
    $sheetXml .= '</row>';

    $numeroFila = 2;
    foreach ($niveles as $nivel) {
        $alternada = $numeroFila % 2 === 1;
        $estiloTexto = $alternada ? 3 : 2;
        $estiloCentro = $alternada ? 5 : 4;
        $estiloFecha = $alternada ? 7 : 6;
        $lineasNombre = max(1, (int) ceil(strlen((string) $nivel['nombre_level']) / 24));
        $altoFila = max(21, $lineasNombre * 15);
        $sheetXml .= '<row r="' . $numeroFila . '" ht="' . $altoFila . '" customHeight="1">';
        $sheetXml .= $celdaNumero('A' . $numeroFila, (int) $nivel['id_nivel'], $estiloCentro);
        $sheetXml .= $celdaTexto('B' . $numeroFila, (string) $nivel['nombre_level'], $estiloTexto);
        $sheetXml .= $celdaTexto('C' . $numeroFila, (string) $nivel['estado'], $estiloCentro);
        $sheetXml .= $celdaNumero('D' . $numeroFila, (int) ($nivel['total_grupos'] ?? 0), $estiloCentro);
        $sheetXml .= $celdaNumero('E' . $numeroFila, (int) ($nivel['grupos_activos'] ?? 0), $estiloCentro);

        $fechaSerial = convertirFechaExcelNiveles($fechaExportacion);
        if ($fechaSerial !== null) {
            $sheetXml .= $celdaNumero('F' . $numeroFila, $fechaSerial, $estiloFecha);
        } else {
            $sheetXml .= $celdaTexto('F' . $numeroFila, $fechaExportacion, $estiloCentro);
        }
        $sheetXml .= '</row>';
        $numeroFila++;
    }

    $sheetXml .= '</sheetData><autoFilter ref="A1:F' . $ultimaFila . '"/>';
    $sheetXml .= '<pageMargins left="0.5" right="0.5" top="0.65" bottom="0.65" header="0.3" footer="0.3"/>';
    $sheetXml .= '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/></numFmts>'
        . '<fonts count="2">'
        . '<font><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/><family val="2"/></font>'
        . '</fonts>'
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
        . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    return empaquetarXlsxNiveles([
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView/></bookViews><sheets><sheet name="Niveles" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/styles.xml' => $stylesXml,
        'xl/worksheets/sheet1.xml' => $sheetXml,
    ]);
}

/**
 * Exporta niveles a XLSX respetando filtros y búsqueda.
 */
function exportarNivelesXlsx(PDO $pdo, string $busqueda = '', string $filtroEstado = '', string $filtroGrupos = ''): void
{
    $contenido = construirXlsxNiveles(obtenerNiveles($pdo, $busqueda, $filtroEstado, null, 0, $filtroGrupos));
    $nombreArchivo = 'niveles_' . date('Y-m-d') . '.xlsx';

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
 * Convierte texto UTF-8 a WinAnsi para las fuentes estándar del PDF.
 */
function convertirTextoPdfNiveles(string $texto): string
{
    $convertido = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texto);
    if ($convertido === false) {
        $convertido = $texto;
    }
    $convertido = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $convertido) ?? '';
    return trim((string) preg_replace('/\s+/', ' ', $convertido));
}

/**
 * Escapa texto para una cadena literal PDF.
 */
function escaparTextoPdfNiveles(string $texto): string
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texto);
}

/**
 * Divide texto en líneas conservando todo el contenido, incluso palabras largas.
 *
 * @return string[] Texto en WinAnsi, aún sin escapar.
 */
function dividirTextoPdfNiveles(string $texto, int $maximoCaracteres): array
{
    $texto = convertirTextoPdfNiveles($texto);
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

/**
 * Prepara las filas y alturas necesarias para paginar el PDF sin recortes.
 */
function prepararFilasPdfNiveles(array $niveles): array
{
    $filas = [];
    foreach ($niveles as $indice => $nivel) {
        $grupos = (int) ($nivel['total_grupos'] ?? 0) . ' grupo(s)';
        if ((int) ($nivel['grupos_activos'] ?? 0) > 0) {
            $grupos .= ' (' . (int) $nivel['grupos_activos'] . ' activo(s))';
        }

        $columnas = [
            dividirTextoPdfNiveles((string) $nivel['id_nivel'], 7),
            dividirTextoPdfNiveles((string) $nivel['nombre_level'], 30),
            dividirTextoPdfNiveles((string) $nivel['estado'], 14),
            dividirTextoPdfNiveles($grupos, 29),
        ];
        $cantidadLineas = max(array_map('count', $columnas));
        $filas[] = [
            'columnas' => $columnas,
            'alto' => max(21, 10 + ($cantidadLineas * 9)),
            'alternada' => $indice % 2 === 1,
        ];
    }
    return $filas;
}

/**
 * Genera un PDF institucional multipágina para el catálogo de niveles.
 */
function construirPdfNiveles(array $niveles, string $busqueda = '', string $filtroEstado = '', string $filtroGrupos = ''): string
{
    $filtro = $filtroEstado === '' ? 'Todos los estados' : 'Estado: ' . $filtroEstado;
    if ($filtroGrupos === 'con_grupos') {
        $filtro .= ' - Grupos: Con grupos';
    } elseif ($filtroGrupos === 'sin_grupos') {
        $filtro .= ' - Grupos: Sin grupos';
    }
    if ($busqueda !== '') {
        $filtro .= ' - Búsqueda: ' . $busqueda;
    }
    $lineasFiltro = dividirTextoPdfNiveles($filtro, 49);
    $altoMetadatos = max(38, 20 + (count($lineasFiltro) * 9));
    $topeMetadatos = 704;
    $baseMetadatos = $topeMetadatos - $altoMetadatos;
    $topeTabla = $baseMetadatos - 13;
    $inicioFilas = $topeTabla - 28;
    $limiteInferior = 62;

    $filasPreparadas = prepararFilasPdfNiveles($niveles);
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
        $objetos[$idPagina] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents '
            . $idContenido . ' 0 R /Resources << /Font << /F1 ' . $idFuenteNormal . ' 0 R /F2 ' . $idFuenteNegrita . ' 0 R >> >> >>';

        $stream = "0.122 0.165 0.267 rg\n";
        $stream .= "BT /F2 17 Tf 42 752 Td (" . escaparTextoPdfNiveles(convertirTextoPdfNiveles('CONTROL DE ASISTENCIA QR')) . ") Tj ET\n";
        $stream .= "0.35 0.39 0.47 rg BT /F1 10 Tf 42 733 Td (" . escaparTextoPdfNiveles(convertirTextoPdfNiveles('Catálogo de niveles académicos')) . ") Tj ET\n";
        $stream .= "0.549 0.137 0.290 RG 2 w 42 716 m 570 716 l S\n";
        $stream .= "0.953 0.957 0.965 rg 42 " . $baseMetadatos . " 528 " . $altoMetadatos . " re f\n";
        $stream .= "0.122 0.165 0.267 rg BT /F2 7 Tf 52 " . ($topeMetadatos - 13) . " Td (EMISION) Tj ET\n";
        $stream .= "0.20 0.23 0.30 rg BT /F1 8 Tf 52 " . ($topeMetadatos - 26) . " Td (" . escaparTextoPdfNiveles(convertirTextoPdfNiveles(date('d/m/Y H:i'))) . ") Tj ET\n";
        $stream .= "0.122 0.165 0.267 rg BT /F2 7 Tf 174 " . ($topeMetadatos - 13) . " Td (FILTRO APLICADO) Tj ET\n";
        foreach ($lineasFiltro as $indiceLinea => $linea) {
            $stream .= "0.20 0.23 0.30 rg BT /F1 8 Tf 174 " . ($topeMetadatos - 26 - ($indiceLinea * 9)) . " Td (" . escaparTextoPdfNiveles($linea) . ") Tj ET\n";
        }
        $stream .= "0.122 0.165 0.267 rg BT /F2 7 Tf 500 " . ($topeMetadatos - 13) . " Td (REGISTROS) Tj ET\n";
        $stream .= "0.20 0.23 0.30 rg BT /F2 10 Tf 500 " . ($topeMetadatos - 27) . " Td (" . count($niveles) . ") Tj ET\n";

        $stream .= "0.122 0.165 0.267 rg 42 " . ($topeTabla - 24) . " 528 24 re f\n";
        $stream .= "1 1 1 rg BT /F2 8 Tf 50 " . ($topeTabla - 15) . " Td (ID) Tj 38 0 Td (CODIGO DE NIVEL) Tj 190 0 Td (ESTADO) Tj 96 0 Td (GRUPOS VINCULADOS) Tj ET\n";

        $y = $inicioFilas;
        if (empty($filas)) {
            $stream .= "0.35 0.39 0.47 rg BT /F1 9 Tf 150 " . ($y - 22) . " Td (No hay niveles con los filtros aplicados.) Tj ET\n";
        } else {
            foreach ($filas as $fila) {
                $alto = $fila['alto'];
                if ($fila['alternada']) {
                    $stream .= "0.953 0.957 0.965 rg 42 " . ($y - $alto + 2) . " 528 " . $alto . " re f\n";
                }
                $posicionesX = [50, 88, 278, 374];
                foreach ($fila['columnas'] as $indiceColumna => $lineas) {
                    foreach ($lineas as $indiceLinea => $linea) {
                        $stream .= "0.122 0.165 0.267 rg BT /F1 8 Tf " . $posicionesX[$indiceColumna] . ' ' . ($y - 13 - ($indiceLinea * 9)) . " Td (" . escaparTextoPdfNiveles($linea) . ") Tj ET\n";
                    }
                }
                $stream .= "0.88 0.90 0.93 RG 0.4 w 42 " . ($y - $alto + 2) . " m 570 " . ($y - $alto + 2) . " l S\n";
                $y -= $alto;
            }
        }

        $stream .= "0.78 0.80 0.84 RG 0.5 w 42 43 m 570 43 l S\n";
        $stream .= "0.35 0.39 0.47 rg BT /F1 7 Tf 42 27 Td (" . escaparTextoPdfNiveles(convertirTextoPdfNiveles('Documento administrativo - ASISTENCIA QR')) . ") Tj ET\n";
        $stream .= "0.35 0.39 0.47 rg BT /F1 7 Tf 510 27 Td (" . escaparTextoPdfNiveles(convertirTextoPdfNiveles('Página ' . ($indicePagina + 1) . ' de ' . $totalPaginas)) . ") Tj ET\n";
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
 * Exporta niveles a PDF respetando filtros y búsqueda.
 */
function exportarNivelesPdf(PDO $pdo, string $busqueda = '', string $filtroEstado = '', string $filtroGrupos = ''): void
{
    $contenido = construirPdfNiveles(obtenerNiveles($pdo, $busqueda, $filtroEstado, null, 0, $filtroGrupos), $busqueda, $filtroEstado, $filtroGrupos);
    $nombreArchivo = 'niveles_' . date('Y-m-d') . '.pdf';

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
 * Escucha las peticiones GET para exportaciones antes de generar salida HTML.
 */
function manejarExportacionesNiveles(PDO $pdo): void
{
    if (!isset($_GET['exportar'])) {
        return;
    }

    $formato = strtolower(trim((string) $_GET['exportar']));
    $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
    $filtroEstado = trim((string) ($_GET['estado'] ?? ''));
    $filtroGrupos = trim((string) ($_GET['grupos'] ?? ''));
    if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $filtroEstado = '';
    }
    if (!in_array($filtroGrupos, ['con_grupos', 'sin_grupos'], true)) {
        $filtroGrupos = '';
    }

    if ($formato === 'csv') {
        exportarNivelesCsv($pdo, $busqueda, $filtroEstado, $filtroGrupos);
    } elseif ($formato === 'xlsx') {
        exportarNivelesXlsx($pdo, $busqueda, $filtroEstado, $filtroGrupos);
    } elseif ($formato === 'pdf') {
        exportarNivelesPdf($pdo, $busqueda, $filtroEstado, $filtroGrupos);
    }
}
