<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: ExportadorAlumnos.php
 * Responsabilidad: Generación y descarga segura de exportaciones oficiales en XLSX, PDF y CSV.
 * Conforme con las directrices de la Skill: exportaciones-reportes.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasAlumnos.php';

/**
 * Convierte texto UTF-8 a codificación compatible con fuentes estándar Type1 de PDF (Windows-1252/WinAnsi).
 */
function convertirTextoPdfAlumnos(string $texto): string
{
    $convertido = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texto);
    if ($convertido === false) {
        $convertido = $texto;
    }
    $convertido = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $convertido) ?? '';
    return trim((string) preg_replace('/\s+/', ' ', $convertido));
}

/**
 * Escapa caracteres reservados de literales de cadena PDF.
 */
function escaparTextoPdfAlumnos(string $texto): string
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texto);
}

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
 * Exporta el catálogo de alumnos en formato CSV respetando filtros y búsqueda.
 */
function exportarAlumnosCsv(PDO $pdo, string $busqueda = '', string $filtroCarrera = '', string $filtroEstado = '', string $filtroGrupo = '', string $filtroInscripcion = ''): void
{
    $alumnos = obtenerAlumnos($pdo, $busqueda, $filtroCarrera, $filtroEstado, null, 0, $filtroGrupo, $filtroInscripcion);
    $fechaHoy = date('Y-m-d');
    $nombreArchivo = 'alumnos_' . $fechaHoy . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Marca BOM para compatibilidad completa con Microsoft Excel en UTF-8
    echo "\xEF\xBB\xBF";

    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, [
            'Matricula',
            'Nombre',
            'Apellido Paterno',
            'Apellido Materno',
            'Correo Institucional',
            'Telefono',
            'Carrera',
            'Sede / Modalidad',
            'Grupo Ingles',
            'Fecha de Registro',
            'Fecha de Exportacion',
        ]);

        foreach ($alumnos as $a) {
            fputcsv($salida, [
                sanitizarParaFormula((string) $a['matricula']),
                sanitizarParaFormula((string) $a['nombre']),
                sanitizarParaFormula((string) $a['apellido_paterno']),
                sanitizarParaFormula((string) ($a['apellido_materno'] ?? '')),
                sanitizarParaFormula((string) ($a['correo_institucional'] ?? '')),
                sanitizarParaFormula((string) ($a['telefono'] ?? '')),
                sanitizarParaFormula((string) ($a['nombre_carrera'] ?? 'Sin carrera')),
                sanitizarParaFormula((string) ($a['sede_modalidad'] ?? '')),
                sanitizarParaFormula((string) ($a['nombre_grupo_ingles'] ?? 'No inscrito')),
                (string) $a['fecha_registro'],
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
function exportarAlumnosXlsx(PDO $pdo, string $busqueda = '', string $filtroCarrera = '', string $filtroEstado = '', string $filtroGrupo = '', string $filtroInscripcion = ''): void
{
    $alumnos = obtenerAlumnos($pdo, $busqueda, $filtroCarrera, $filtroEstado, null, 0, $filtroGrupo, $filtroInscripcion);
    $fechaHoy = date('Y-m-d');
    $nombreArchivo = 'alumnos_' . $fechaHoy . '.xlsx';

    // 1. Construir xl/worksheets/sheet1.xml
    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
    $sheetXml .= '<sheetData>' . "\n";

    // Encabezados (excluyendo semestre, grupo de origen y estado por requerimiento)
    $headers = [
        'Matrícula',
        'Nombre Completo',
        'Correo Institucional',
        'Teléfono',
        'Carrera',
        'Sede/Modalidad',
        'Grupo Inglés',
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

    // Filas de datos
    $r = 2;
    foreach ($alumnos as $a) {
        $sheetXml .= '<row r="' . $r . '">';
        // A: Matrícula
        $safeMat = htmlspecialchars(sanitizarParaFormula((string) $a['matricula']), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="A' . $r . '" t="inlineStr"><is><t>' . $safeMat . '</t></is></c>';

        // B: Nombre Completo
        $nombreComp = trim($a['nombre'] . ' ' . $a['apellido_paterno'] . ' ' . ($a['apellido_materno'] ?? ''));
        $safeNom = htmlspecialchars(sanitizarParaFormula($nombreComp), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="B' . $r . '" t="inlineStr"><is><t>' . $safeNom . '</t></is></c>';

        // C: Correo Institucional
        $safeCorreo = htmlspecialchars(sanitizarParaFormula((string) ($a['correo_institucional'] ?? '')), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="C' . $r . '" t="inlineStr"><is><t>' . $safeCorreo . '</t></is></c>';

        // D: Teléfono
        $safeTel = htmlspecialchars(sanitizarParaFormula((string) ($a['telefono'] ?? '')), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="D' . $r . '" t="inlineStr"><is><t>' . $safeTel . '</t></is></c>';

        // E: Carrera
        $safeCar = htmlspecialchars(sanitizarParaFormula((string) ($a['nombre_carrera'] ?? 'Sin carrera')), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="E' . $r . '" t="inlineStr"><is><t>' . $safeCar . '</t></is></c>';

        // F: Sede
        $safeSede = htmlspecialchars(sanitizarParaFormula((string) ($a['sede_modalidad'] ?? 'Principal')), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="F' . $r . '" t="inlineStr"><is><t>' . $safeSede . '</t></is></c>';

        // G: Grupo de inglés
        $safeGpoIngles = htmlspecialchars(sanitizarParaFormula((string) ($a['nombre_grupo_ingles'] ?? 'No inscrito')), ENT_XML1, 'UTF-8');
        $sheetXml .= '<c r="G' . $r . '" t="inlineStr"><is><t>' . $safeGpoIngles . '</t></is></c>';

        // H: Fecha Registro
        $sheetXml .= '<c r="H' . $r . '" t="inlineStr"><is><t>' . (string) $a['fecha_registro'] . '</t></is></c>';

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
        . '<sheet name="Alumnos" sheetId="1" r:id="rId1"/>'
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
function exportarAlumnosPdf(PDO $pdo, string $busqueda = '', string $filtroCarrera = '', string $filtroEstado = '', string $filtroGrupo = '', string $filtroInscripcion = ''): void
{
    $alumnos = obtenerAlumnos($pdo, $busqueda, $filtroCarrera, $filtroEstado, null, 0, $filtroGrupo, $filtroInscripcion);
    $fechaHoy = date('Y-m-d / H:i:s');
    $nombreArchivo = 'alumnos_' . date('Y-m-d') . '.pdf';

    $filtroPartes = [];
    if ($filtroEstado === 'Activo') {
        $filtroPartes[] = 'Solo Activos';
    } elseif ($filtroEstado === 'Inactivo') {
        $filtroPartes[] = 'Solo Inactivos';
    }
    if ($filtroCarrera !== '') {
        $filtroPartes[] = 'Carrera ID: ' . (int) $filtroCarrera;
    }
    if ($filtroGrupo !== '') {
        $etiquetaGrupo = $filtroGrupo;
        foreach (obtenerGruposInglesAlumnos($pdo) as $grupo) {
            if ((string) $grupo['id_grupo'] === $filtroGrupo) {
                $etiquetaGrupo = $grupo['nombre_level'] . ' / ' . $grupo['nombre_grupo'];
                break;
            }
        }
        $filtroPartes[] = 'Grupo ingles: ' . $etiquetaGrupo;
    }
    if ($filtroInscripcion === 'inscrito') {
        $filtroPartes[] = 'Inscritos en ingles';
    } elseif ($filtroInscripcion === 'no_inscrito') {
        $filtroPartes[] = 'No inscritos en ingles';
    }
    if ($busqueda !== '') {
        $filtroPartes[] = 'Busqueda: "' . $busqueda . '"';
    }

    $filtroTexto = !empty($filtroPartes) ? implode(' | ', $filtroPartes) : 'General';

    $registrosPorPagina = 26;
    $paginas = !empty($alumnos) ? array_chunk($alumnos, $registrosPorPagina) : [[]];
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
            $stream .= "/F2 16 Tf\n50 740 Td\n(CONTROL DE ASISTENCIA QR - PROGRAMA DE INGLES) Tj\n";
            $stream .= "/F2 12 Tf\n0 -20 Td\n(Directorio Oficial de Alumnos Matriculados) Tj\n";
            $stream .= "/F1 9 Tf\n0 -16 Td\n(Fecha de emision: " . $fechaHoy . "   |   " . escaparTextoPdfAlumnos(convertirTextoPdfAlumnos($filtroTexto)) . "   |   Total: " . count($alumnos) . ") Tj\n";
            $stream .= "ET\n";

            $stream .= "0.85 0.25 0.45 RG\n1.5 w\n50 690 m 562 690 l S\n";
            $y = 660;
        } else {
            $stream .= "/F2 11 Tf\n50 745 Td\n(CONTROL DE ASISTENCIA QR - Directorio de Alumnos - Continuacion) Tj\n";
            $stream .= "/F1 8 Tf\n0 -14 Td\n(Emision: " . $fechaHoy . "   |   " . escaparTextoPdfAlumnos(convertirTextoPdfAlumnos($filtroTexto)) . ") Tj\n";
            $stream .= "ET\n";

            $stream .= "0.85 0.25 0.45 RG\n1.0 w\n50 722 m 562 722 l S\n";
            $y = 695;
        }

        // Encabezado de la tabla (512pt de ancho: 50 a 562)
        // Columnas fijas sin SEMESTRE, GRUPO DE ORIGEN ni ESTADO:
        // MATRICULA (X: 56), NOMBRE COMPLETO (X: 135), CORREO INSTITUCIONAL (X: 275), CARRERA (X: 430), TELEFONO (X: 495)
        $stream .= "0.12 0.16 0.24 rg\n50 " . ($y - 5) . " 512 22 re\nf\n";

        $stream .= "1 1 1 rg\nBT\n/F2 8 Tf\n";
        $stream .= "56 " . ($y + 2) . " Td (MATRICULA) Tj\n";
        $stream .= "79 0 Td (NOMBRE COMPLETO) Tj\n";
        $stream .= "140 0 Td (CORREO INSTITUCIONAL) Tj\n";
        $stream .= "155 0 Td (CARRERA) Tj\n";
        $stream .= "65 0 Td (TELEFONO) Tj\n";
        $stream .= "ET\n";

        $y -= 22;
        $zebra = false;

        if (empty($itemsPagina)) {
            $stream .= "0.5 0.5 0.5 rg\nBT\n/F1 10 Tf\n";
            $stream .= "180 " . ($y - 10) . " Td (No hay alumnos registrados con los filtros aplicados.) Tj\n";
            $stream .= "ET\n";
        } else {
            foreach ($itemsPagina as $item) {
                if ($zebra) {
                    $stream .= "0.96 0.97 0.99 rg\n50 " . ($y - 4) . " 512 18 re\nf\n";
                }
                $zebra = !$zebra;

                // Fila principal
                $stream .= "0.15 0.18 0.25 rg\nBT\n/F1 8 Tf\n";
                $stream .= "56 " . ($y + 1) . " Td (" . escaparTextoPdfAlumnos((string) $item['matricula']) . ") Tj\n";

                $nombreComp = trim($item['nombre'] . ' ' . $item['apellido_paterno'] . ' ' . ($item['apellido_materno'] ?? ''));
                if (mb_strlen($nombreComp, 'UTF-8') > 28) {
                    $nombreComp = mb_substr($nombreComp, 0, 26, 'UTF-8') . '..';
                }
                $stream .= "79 0 Td (" . escaparTextoPdfAlumnos(convertirTextoPdfAlumnos($nombreComp)) . ") Tj\n";

                $correoTxt = (string) ($item['correo_institucional'] ?? '');
                if (mb_strlen($correoTxt, 'UTF-8') > 30) {
                    $correoTxt = mb_substr($correoTxt, 0, 28, 'UTF-8') . '..';
                }
                $stream .= "140 0 Td (" . escaparTextoPdfAlumnos($correoTxt !== '' ? $correoTxt : 'S/C') . ") Tj\n";

                $carreraRaw = (string) ($item['nombre_carrera'] ?? 'Sin carrera');
                $carreraSigla = 'S/C';
                $cNorm = mb_strtolower($carreraRaw, 'UTF-8');
                if (strpos($cNorm, 'sistemas') !== false || $cNorm === 'isc') {
                    $carreraSigla = 'ISC';
                } elseif (strpos($cNorm, 'gestion') !== false || strpos($cNorm, 'gestión') !== false || $cNorm === 'igem') {
                    $carreraSigla = 'IGEM';
                } elseif (strpos($cNorm, 'agronom') !== false || strpos($cNorm, 'agronomía') !== false || $cNorm === 'iagr') {
                    $carreraSigla = 'IAGR';
                } elseif (strpos($cNorm, 'veterinaria') !== false || strpos($cNorm, 'zootecnia') !== false || $cNorm === 'lmvz') {
                    $carreraSigla = 'LMVZ';
                } elseif (strpos($cNorm, 'forestal') !== false || $cNorm === 'igf') {
                    $carreraSigla = 'IGF';
                } else {
                    $carreraSigla = mb_substr($carreraRaw, 0, 8, 'UTF-8');
                }
                $stream .= "155 0 Td (" . escaparTextoPdfAlumnos(convertirTextoPdfAlumnos($carreraSigla)) . ") Tj\n";

                $telTxt = (string) ($item['telefono'] ?? '');
                if (mb_strlen($telTxt, 'UTF-8') > 14) {
                    $telTxt = mb_substr($telTxt, 0, 12, 'UTF-8') . '..';
                }
                $stream .= "65 0 Td (" . escaparTextoPdfAlumnos($telTxt !== '' ? $telTxt : 'S/T') . ") Tj\n";
                $stream .= "ET\n";

                $stream .= "0.90 0.92 0.95 RG\n0.5 w\n50 " . ($y - 4) . " m 562 " . ($y - 4) . " l S\n";

                $y -= 18;
            }
        }

        $stream .= "BT\n/F1 8 Tf\n50 35 Td\n(Documento oficial de la Coordinacion del Programa de Ingles. ASISTENCIA QR.) Tj\n";
        $stream .= "/F2 8 Tf\n420 0 Td\n(Pagina " . $p . " de " . $totalPaginas . ") Tj\n";
        $stream .= "ET\n";
        $stream .= "0.85 0.85 0.85 RG\n0.5 w\n50 48 m 562 48 l S\n";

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
 * Escucha las peticiones GET para exportaciones de alumnos antes de generar salida HTML.
 */
function manejarExportacionesAlumnos(PDO $pdo): void
{
    if (!isset($_GET['exportar'])) {
        return;
    }

    $formato = strtolower(trim((string) $_GET['exportar']));
    $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
    $filtroCarrera = trim((string) ($_GET['carrera'] ?? ''));
    $filtroEstado = trim((string) ($_GET['estado'] ?? ''));
    $filtroGrupo = trim((string) ($_GET['grupo'] ?? ''));
    $filtroInscripcion = trim((string) ($_GET['inscripcion'] ?? ''));
    if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $filtroEstado = '';
    }
    if (!in_array($filtroInscripcion, ['inscrito', 'no_inscrito'], true)) {
        $filtroInscripcion = '';
    }

    if ($formato === 'csv') {
        exportarAlumnosCsv($pdo, $busqueda, $filtroCarrera, $filtroEstado, $filtroGrupo, $filtroInscripcion);
    } elseif ($formato === 'xlsx') {
        exportarAlumnosXlsx($pdo, $busqueda, $filtroCarrera, $filtroEstado, $filtroGrupo, $filtroInscripcion);
    } elseif ($formato === 'pdf') {
        exportarAlumnosPdf($pdo, $busqueda, $filtroCarrera, $filtroEstado, $filtroGrupo, $filtroInscripcion);
    }
}
