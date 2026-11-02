<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: ImportarAlumnos.php
 * Responsabilidad: Vista y controlador de carga masiva de alumnos mediante archivo CSV o Excel (XLSX).
 * Valida los mismos datos que el formulario de registro:
 * - matricula (obligatorio, 3-30 chars, alfanumérico)
 * - nombre (obligatorio, máx 80)
 * - apellido_paterno (obligatorio, máx 60)
 * - apellido_materno (opcional, máx 60)
 * - telefono (obligatorio, 7-15 chars, patrón telefónico)
 * - carrera (obligatorio, nombre o ID de carrera registrado en el catálogo)
 * - semestre_actual (entero 1 a 14)
 * - grupo_academico (obligatorio, máx 30)
 * - sede_modalidad (Escolarizado o Sabatino)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';

// Descarga de plantillas oficiales (CSV o XLSX) antes de enviar salida HTML
if (isset($_GET['plantilla'])) {
    $tipoPlantilla = strtolower(trim((string) $_GET['plantilla']));
    $carrerasCatalogo = obtenerCarreras($pdo);
    $carrera1 = !empty($carrerasCatalogo[0]['nombre_carrera']) ? $carrerasCatalogo[0]['nombre_carrera'] : 'Ingeniería en Sistemas';
    $carrera2 = !empty($carrerasCatalogo[1]['nombre_carrera']) ? $carrerasCatalogo[1]['nombre_carrera'] : $carrera1;
    $carrera3 = !empty($carrerasCatalogo[2]['nombre_carrera']) ? $carrerasCatalogo[2]['nombre_carrera'] : $carrera1;

    if ($tipoPlantilla === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="plantilla_alumnos.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM para apertura nativa e inmediata en Excel con acentos intactos

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            // Cabecera obligatoria estandarizada
            fputcsv($out, [
                'matricula',
                'nombre',
                'apellido_paterno',
                'apellido_materno',
                'correo_institucional',
                'telefono',
                'carrera',
                'semestre',
                'grupo',
                'modalidad'
            ]);
            // Registros de ejemplo representativos y completos
            fputcsv($out, ['22180001', 'Juan Carlos', 'Pérez', 'Gómez', '22180001@itsjc.edu.mx', '6241234567', $carrera1, '1', 'TI-1A', 'Escolarizado']);
            fputcsv($out, ['22180002', 'María Elena', 'Hernández', 'López', '22180002@itsjc.edu.mx', '6247654321', $carrera2, '2', 'TI-2B', 'Sabatino']);
            fputcsv($out, ['22180003', 'Carlos Eduardo', 'Ramírez', 'Torres', '22180003@itsjc.edu.mx', '6249876543', $carrera3, '1', 'TI-1A', 'Escolarizado']);
            fclose($out);
        }
        exit;
    }

    if ($tipoPlantilla === 'xlsx') {
        $headers = [
            'matricula',
            'nombre',
            'apellido_paterno',
            'apellido_materno',
            'correo_institucional',
            'telefono',
            'carrera',
            'semestre',
            'grupo',
            'modalidad'
        ];

        $filasEjemplo = [
            ['22180001', 'Juan Carlos', 'Pérez', 'Gómez', '22180001@itsjc.edu.mx', '6241234567', $carrera1, 1, 'TI-1A', 'Escolarizado'],
            ['22180002', 'María Elena', 'Hernández', 'López', '22180002@itsjc.edu.mx', '6247654321', $carrera2, 2, 'TI-2B', 'Sabatino'],
            ['22180003', 'Carlos Eduardo', 'Ramírez', 'Torres', '22180003@itsjc.edu.mx', '6249876543', $carrera3, 1, 'TI-1A', 'Escolarizado'],
        ];

        // Anchos de columna óptimos para cada campo
        $anchos = [
            1 => 16, // matricula
            2 => 24, // nombre
            3 => 22, // apellido_paterno
            4 => 22, // apellido_materno
            5 => 28, // correo_institucional
            6 => 18, // telefono
            7 => 34, // carrera
            8 => 14, // semestre
            9 => 15, // grupo
            10 => 18 // modalidad
        ];

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
        $sheetXml .= '<dimension ref="A1:J4"/>' . "\n";
        // Vista con panel superior congelado en la cabecera
        $sheetXml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . "\n";
        $sheetXml .= '<sheetFormatPr defaultRowHeight="20"/>' . "\n";
        $sheetXml .= '<cols>' . "\n";
        foreach ($anchos as $colNum => $w) {
            $sheetXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>' . "\n";
        }
        $sheetXml .= '</cols>' . "\n";
        $sheetXml .= "<sheetData>\n";

        // Fila 1: Encabezados estilizados (fondo frambuesa oscuro #8C234A, texto blanco y negrita, altura 30)
        $sheetXml .= '<row r="1" ht="30" customHeight="1">' . "\n";
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'];
        foreach ($headers as $idx => $h) {
            $colLetter = $cols[$idx];
            $sheetXml .= '<c r="' . $colLetter . '1" s="1" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
        }
        $sheetXml .= "\n</row>\n";

        // Filas de ejemplo con estilo de celdas alternadas, bordes y alineaciones
        $rIdx = 2;
        foreach ($filasEjemplo as $fila) {
            $esImpar = ($rIdx % 2 === 1);
            $estiloTexto  = $esImpar ? 3 : 2; // 2=fondo blanco, 3=fondo zebra gris tenue
            $estiloCentro = $esImpar ? 5 : 4; // centrado (matrícula, teléfono, semestre, modalidad)
            
            $sheetXml .= '<row r="' . $rIdx . '" ht="22" customHeight="1">' . "\n";
            foreach ($fila as $k => $val) {
                $colLet = $cols[$k];
                // Columnas centradas: matricula (0), telefono (4), semestre (6), grupo (7), modalidad (8)
                $estiloCelda = in_array($k, [0, 4, 6, 7, 8], true) ? $estiloCentro : $estiloTexto;

                if ($colLet === 'G') {
                    $sheetXml .= '<c r="G' . $rIdx . '" s="' . $estiloCelda . '"><v>' . (int) $val . '</v></c>';
                } else {
                    $sheetXml .= '<c r="' . $colLet . $rIdx . '" s="' . $estiloCelda . '" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars((string) $val, ENT_XML1, 'UTF-8') . '</t></is></c>';
                }
            }
            $sheetXml .= "\n</row>\n";
            $rIdx++;
        }
        $sheetXml .= "</sheetData>\n";
        $sheetXml .= '<autoFilter ref="A1:I4"/>' . "\n";
        $sheetXml .= '<pageMargins left="0.5" right="0.5" top="0.65" bottom="0.65" header="0.3" footer="0.3"/>' . "\n";
        $sheetXml .= '</worksheet>';

        // Definición de estilos profesionales OpenXML (paleta institucional: #8C234A con texto blanco y filas alternadas)
        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/><family val="2"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF8C234A"/><bgColor indexed="64"/></patternFill></fill>' // Cabecera institucional
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>' // Zebra alternado
            . '</fills>'
            . '<borders count="3">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="medium"><color rgb="FF5B132F"/></bottom><diagonal/></border>' // Borde inferior cabecera
            . '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>' // Borde celdas datos
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0: Normal por defecto
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 1: Header
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 2: Datos fila blanca alineado izquierda
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="2" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' // 3: Datos fila zebra alineado izquierda
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="2" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 4: Datos fila blanca centrado
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="2" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 5: Datos fila zebra centrado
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
            . '<sheets><sheet name="Alumnos" sheetId="1" r:id="rId1"/></sheets>'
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
        $paqueteXlsx = $zipData . $cdData . $eocd;

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="plantilla_alumnos.xlsx"');
        header('Content-Length: ' . strlen($paqueteXlsx));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo $paqueteXlsx;
        exit;
    }
}

/**
 * Función auxiliar para leer filas desde un archivo XLSX sin librerías externas mediante ZipArchive y SimpleXML.
 *
 * @param string $rutaArchivo Ruta temporal del archivo XLSX.
 * @return array Lista de filas (cada fila como array indexado de strings).
 */
function extraerFilasDesdeXlsx(string $rutaArchivo): array
{
    $filas = [];
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('La extensión ZipArchive de PHP no está habilitada en el servidor para leer archivos XLSX.');
    }

    $zip = new ZipArchive();
    if ($zip->open($rutaArchivo) !== true) {
        throw new RuntimeException('No fue posible abrir el archivo XLSX proporcionado.');
    }

    // 1. Cargar strings compartidos si existen
    $sharedStrings = [];
    $xmlShared = $zip->getFromName('xl/sharedStrings.xml');
    if ($xmlShared !== false) {
        $xmlS = @simplexml_load_string($xmlShared);
        if ($xmlS && isset($xmlS->si)) {
            foreach ($xmlS->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string) $si->t;
                } elseif (isset($si->r)) {
                    $tParts = '';
                    foreach ($si->r as $r) {
                        $tParts .= (string) $r->t;
                    }
                    $sharedStrings[] = $tParts;
                } else {
                    $sharedStrings[] = '';
                }
            }
        }
    }

    // 2. Cargar hoja de cálculo 1
    $xmlSheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($xmlSheet === false) {
        $zip->close();
        throw new RuntimeException('El libro Excel no contiene una hoja principal válida (sheet1.xml).');
    }

    $xmlW = @simplexml_load_string($xmlSheet);
    $zip->close();

    if (!$xmlW || !isset($xmlW->sheetData->row)) {
        return [];
    }

    foreach ($xmlW->sheetData->row as $row) {
        $filaData = [];
        $colIndexEsperado = 0;

        foreach ($row->c as $cell) {
            $ref = (string) $cell['r'];
            preg_match('/^([A-Z]+)(\d+)$/', $ref, $m);
            $colLetters = $m[1] ?? 'A';
            
            // Convertir letras de columna (A, B, C...) a índice numérico 0-based
            $colIndexActual = 0;
            $len = strlen($colLetters);
            for ($i = 0; $i < $len; $i++) {
                $colIndexActual = $colIndexActual * 26 + (ord($colLetters[$i]) - 64);
            }
            $colIndexActual--;

            // Rellenar celdas intermedias vacías
            while ($colIndexEsperado < $colIndexActual) {
                $filaData[$colIndexEsperado] = '';
                $colIndexEsperado++;
            }

            $tipo = (string) ($cell['t'] ?? '');
            $valorRaw = (string) ($cell->v ?? '');

            if ($tipo === 's') {
                $sIndex = (int) $valorRaw;
                $valorFinal = $sharedStrings[$sIndex] ?? '';
            } elseif ($tipo === 'inlineStr' && isset($cell->is->t)) {
                $valorFinal = (string) $cell->is->t;
            } else {
                $valorFinal = $valorRaw;
            }

            $filaData[$colIndexActual] = trim($valorFinal);
            $colIndexEsperado = $colIndexActual + 1;
        }

        $filas[] = $filaData;
    }

    return $filas;
}

/**
 * Normaliza y compara cabeceras del archivo importado.
 */
function esEncabezadoImportacionAlumnos(array $fila): bool
{
    $esperados = ['matricula', 'nombre', 'apellido_paterno', 'apellido_materno', 'telefono', 'carrera', 'semestre', 'grupo', 'modalidad'];
    if (count($fila) < 5) {
        return false;
    }
    $recibidos = array_map(static fn($v) => mb_strtolower(trim((string) $v), 'UTF-8'), array_slice($fila, 0, count($esperados)));
    return in_array($recibidos[0], ['matricula', 'matrícula'], true) && in_array($recibidos[1], ['nombre', 'nombres', 'nombre(s)'], true);
}

// -----------------------------------------------------------------------------
// Procesamiento POST de la Importación Masiva (patrón PRG)
// -----------------------------------------------------------------------------
$claveFlashImportacion = 'alumnos_resultado_importacion';
$resultadoImportacion = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['accion_importar_alumnos'])) {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfAlumnos($token)) {
        notificarError('El token de seguridad ha expirado o es inválido. Por favor recargue e intente nuevamente.');
        redirigirPRG('ImportarAlumnos.php');
    }

    if (!isset($_FILES['archivo_alumnos']) || $_FILES['archivo_alumnos']['error'] !== UPLOAD_ERR_OK) {
        notificarError('No se seleccionó ningún archivo o ocurrió un error al subirlo.');
        redirigirPRG('ImportarAlumnos.php');
    }

    $file = $_FILES['archivo_alumnos'];
    $nombreOriginal = (string) $file['name'];
    $tmpPath = (string) $file['tmp_name'];
    $tamano = (int) $file['size'];
    $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

    if ($tamano > 8 * 1024 * 1024) {
        notificarError('El archivo seleccionado supera el límite máximo de 8 MB.');
        redirigirPRG('ImportarAlumnos.php');
    }

    // Mapa de carreras existentes para resolución rápida por ID o nombre
    $carrerasBD = obtenerCarreras($pdo, false);
    if (empty($carrerasBD)) {
        notificarError('No existen carreras registradas en el catálogo. Primero registre carreras para poder dar de alta alumnos.');
        redirigirPRG('ImportarAlumnos.php');
    }

    $carreraMap = [];
    foreach ($carrerasBD as $c) {
        $carreraMap[(string) $c['id_carrera']] = (int) $c['id_carrera'];
        $carreraMap[mb_strtolower(trim($c['nombre_carrera']), 'UTF-8')] = (int) $c['id_carrera'];
        // Mapeo automático de abreviaturas solicitadas
        $nomUpper = mb_strtoupper(trim($c['nombre_carrera']), 'UTF-8');
        if (str_contains($nomUpper, 'SISTEMAS')) {
            $carreraMap['isc'] = (int) $c['id_carrera'];
        }
        if (str_contains($nomUpper, 'GESTION') || str_contains($nomUpper, 'GESTIÓN')) {
            $carreraMap['igem'] = (int) $c['id_carrera'];
        }
        if (str_contains($nomUpper, 'AGRONOMIA') || str_contains($nomUpper, 'AGRONOMÍA')) {
            $carreraMap['iagr'] = (int) $c['id_carrera'];
        }
        if (str_contains($nomUpper, 'VETERINARIA') || str_contains($nomUpper, 'ZOOTECNIA')) {
            $carreraMap['lmvz'] = (int) $c['id_carrera'];
        }
        if (str_contains($nomUpper, 'FORESTAL')) {
            $carreraMap['igf'] = (int) $c['id_carrera'];
        }
    }

    $filasRaw = [];
    try {
        if ($extension === 'csv' || $extension === 'txt') {
            $handle = fopen($tmpPath, 'r');
            if (!$handle) {
                throw new RuntimeException('No fue posible abrir el archivo CSV.');
            }

            // Detección automática de delimitador (, ; o \t)
            $primera = fgets($handle);
            rewind($handle);
            $delim = ',';
            if ($primera !== false) {
                if (substr_count($primera, ';') > substr_count($primera, ',')) {
                    $delim = ';';
                } elseif (substr_count($primera, "\t") > substr_count($primera, ',')) {
                    $delim = "\t";
                }
            }

            // Omitir BOM si existe
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            while (($data = fgetcsv($handle, 2000, $delim)) !== false) {
                $filasRaw[] = $data;
            }
            fclose($handle);
        } elseif ($extension === 'xlsx') {
            $filasRaw = extraerFilasDesdeXlsx($tmpPath);
        } else {
            notificarError("El formato '.{$extension}' no es admitido. Debe ser un archivo CSV o Excel (XLSX).");
            redirigirPRG('ImportarAlumnos.php');
        }
    } catch (Throwable $e) {
        error_log('[ImportarAlumnos] Error al procesar archivo: ' . $e->getMessage());
        notificarError('Ocurrió un error al leer el archivo: ' . $e->getMessage());
        redirigirPRG('ImportarAlumnos.php');
    }

    // Procesar filas extraídas
    $filasProcesadas = 0;
    $exitosos = 0;
    $duplicados = 0;
    $fallosInsercion = 0;
    $erroresFilas = [];
    $primerFilaEvaluada = false;

    // Sentencias preparadas para inserción de alumnos
    $stmtVerif = $pdo->prepare('SELECT COUNT(*) FROM alumnos WHERE matricula = :mat');
    $stmtInsert = $pdo->prepare('INSERT INTO alumnos (
        matricula, nombre, apellido_paterno, apellido_materno, correo_institucional, telefono,
        semestre_actual, grupo_academico, id_carrera, sede_modalidad, estado, contrasena
    ) VALUES (
        :matricula, :nombre, :apellido_paterno, :apellido_materno, :correo_institucional, :telefono,
        :semestre_actual, :grupo_academico, :id_carrera, :sede_modalidad, :estado, :contrasena
    )');

    $pdo->beginTransaction();

    foreach ($filasRaw as $numFila => $fila) {
        // Ignorar filas totalmente vacías
        if (empty(array_filter($fila, static fn($v) => trim((string) $v) !== ''))) {
            continue;
        }

        // Detectar si la primera fila es encabezado
        if (!$primerFilaEvaluada) {
            $primerFilaEvaluada = true;
            if (esEncabezadoImportacionAlumnos($fila)) {
                continue;
            }
        }

        $numLineaReal = $numFila + 1;
        $filasProcesadas++;

        $mat = strtoupper(trim((string) ($fila[0] ?? '')));
        $nom = trim((string) ($fila[1] ?? ''));
        $apPat = trim((string) ($fila[2] ?? ''));
        $apMat = trim((string) ($fila[3] ?? ''));

        // Detección flexible: 10 columnas (con correo_institucional) o 9 columnas (sin correo)
        $tieneColumnaCorreo = count($fila) >= 10 || (isset($fila[4]) && strpos((string) $fila[4], '@') !== false);
        if ($tieneColumnaCorreo) {
            $correo = trim((string) ($fila[4] ?? ''));
            $tel = trim((string) ($fila[5] ?? ''));
            $carreraRaw = trim((string) ($fila[6] ?? ''));
            $semRaw = trim((string) ($fila[7] ?? '1'));
            $gpo = strtoupper(trim((string) ($fila[8] ?? '')));
            $modalidad = trim((string) ($fila[9] ?? 'Escolarizado'));
        } else {
            $correo = '';
            $tel = trim((string) ($fila[4] ?? ''));
            $carreraRaw = trim((string) ($fila[5] ?? ''));
            $semRaw = trim((string) ($fila[6] ?? '1'));
            $gpo = strtoupper(trim((string) ($fila[7] ?? '')));
            $modalidad = trim((string) ($fila[8] ?? 'Escolarizado'));
        }

        // Si correo está vacío, generar por defecto <matricula>@itsjc.edu.mx
        if ($correo === '' && $mat !== '') {
            $correo = strtolower($mat) . '@itsjc.edu.mx';
        }

        // 1. Validaciones
        $filaErrores = [];

        if ($mat === '') {
            $filaErrores[] = 'Matrícula ausente';
        } elseif (mb_strlen($mat, 'UTF-8') < 3 || mb_strlen($mat, 'UTF-8') > 30) {
            $filaErrores[] = 'Matrícula debe tener entre 3 y 30 caracteres';
        } elseif (!preg_match('/^[A-Z0-9\-_]+$/i', $mat)) {
            $filaErrores[] = 'Matrícula solo debe contener caracteres alfanuméricos y guiones';
        }

        if ($nom === '') {
            $filaErrores[] = 'Nombre obligatorio';
        } elseif (mb_strlen($nom, 'UTF-8') > 80) {
            $filaErrores[] = 'Nombre excede 80 caracteres';
        }

        if ($apPat === '') {
            $filaErrores[] = 'Apellido paterno obligatorio';
        } elseif (mb_strlen($apPat, 'UTF-8') > 60) {
            $filaErrores[] = 'Apellido paterno excede 60 caracteres';
        }

        if ($apMat === '') {
            $filaErrores[] = 'Apellido materno obligatorio';
        } elseif (mb_strlen($apMat, 'UTF-8') > 60) {
            $filaErrores[] = 'Apellido materno excede 60 caracteres';
        }

        if ($correo === '') {
            $filaErrores[] = 'Correo institucional obligatorio';
        } elseif (mb_strlen($correo, 'UTF-8') > 100) {
            $filaErrores[] = 'Correo institucional excede 100 caracteres';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $filaErrores[] = 'Correo institucional no tiene un formato válido';
        } elseif (!str_ends_with(strtolower($correo), '@itsjc.edu.mx')) {
            $filaErrores[] = 'Correo institucional debe terminar en @itsjc.edu.mx';
        }

        if ($tel === '') {
            $filaErrores[] = 'Teléfono obligatorio';
        } else {
            $digitosTel = preg_replace('/\D+/', '', $tel) ?? '';
            if (str_starts_with(trim($tel), '+') || strlen($digitosTel) !== 10) {
                $filaErrores[] = 'Teléfono debe tener exactamente 10 dígitos sin lada +52';
            } else {
                $tel = substr($digitosTel, 0, 3) . ' ' . substr($digitosTel, 3, 3) . ' ' . substr($digitosTel, 6, 4);
            }
        }

        // Resolución de Carrera
        $carreraKey = mb_strtolower($carreraRaw, 'UTF-8');
        $idCarreraResuelta = $carreraMap[$carreraRaw] ?? $carreraMap[$carreraKey] ?? null;
        if ($idCarreraResuelta === null) {
            $filaErrores[] = "Carrera '{$carreraRaw}' no encontrada en el catálogo institucional";
        }

        // Semestre (Obligatorio: entero de 1 a 9)
        $semestre = 1;
        if ($semRaw === '') {
            $filaErrores[] = 'Semestre obligatorio';
        } elseif (!preg_match('/^\d+$/', (string) $semRaw)) {
            $filaErrores[] = 'Semestre debe ser un número entero entre 1 y 9';
        } else {
            $semestre = (int) $semRaw;
            if ($semestre < 1 || $semestre > 9) {
                $filaErrores[] = 'Semestre debe ser un número entero entre 1 y 9';
            }
        }

        // Grupo (Obligatorio)
        if ($gpo === '') {
            $filaErrores[] = 'Grupo académico de origen obligatorio';
        } elseif (mb_strlen($gpo, 'UTF-8') > 30) {
            $filaErrores[] = 'Grupo excede 30 caracteres';
        }

        // Modalidad (Obligatoria: Escolarizado o Sabatino)
        if ($modalidad === '') {
            $filaErrores[] = 'Modalidad obligatoria';
        } elseif (!in_array($modalidad, ['Escolarizado', 'Sabatino'], true)) {
            $filaErrores[] = "Modalidad '{$modalidad}' no válida (debe ser Escolarizado o Sabatino)";
        }

        if (!empty($filaErrores)) {
            $erroresFilas[] = "Fila {$numLineaReal} ({$mat}): " . implode(', ', $filaErrores);
            continue;
        }

        // 2. Verificar existencia de matrícula
        $stmtVerif->execute([':mat' => $mat]);
        if ((int) $stmtVerif->fetchColumn() > 0) {
            $duplicados++;
            continue;
        }

        // 3. Inserción
        try {
            $stmtInsert->execute([
                ':matricula'            => $mat,
                ':nombre'               => $nom,
                ':apellido_paterno'     => $apPat,
                ':apellido_materno'     => $apMat !== '' ? $apMat : null,
                ':correo_institucional' => $correo,
                ':telefono'             => $tel,
                ':semestre_actual'      => $semestre,
                ':grupo_academico'      => $gpo,
                ':id_carrera'           => $idCarreraResuelta,
                ':sede_modalidad'       => $modalidad,
                ':estado'               => 'Activo',
                ':contrasena'           => '0',
            ]);
            $exitosos++;
        } catch (Throwable $e) {
            $fallosInsercion++;
            error_log('[ImportarAlumnos] Fallo inserción fila ' . $numLineaReal . ': ' . $e->getMessage());
            $erroresFilas[] = "Fila {$numLineaReal} ({$mat}): Error al guardar en base de datos";
        }
    }

    $pdo->commit();

    // Notificaciones y resumen Flash
    if ($exitosos > 0) {
        notificarCreacionExitosa('los registros de', "{$exitosos} alumnos importados");
    } elseif ($duplicados > 0 && empty($erroresFilas)) {
        notificarError('No se importaron alumnos porque todas las matrículas ya existían en el sistema.');
    } else {
        notificarError('No se pudo registrar ningún alumno del archivo.');
    }

    $_SESSION[$claveFlashImportacion] = [
        'archivo'           => $nombreOriginal,
        'filas_procesadas'  => $filasProcesadas,
        'exitosos'          => $exitosos,
        'duplicados'        => $duplicados,
        'fallos_insercion'  => $fallosInsercion,
        'errores'           => $erroresFilas,
    ];

    redirigirPRG('ImportarAlumnos.php');
}

// Recuperar resultado previo si existe en sesión
if (isset($_SESSION[$claveFlashImportacion]) && is_array($_SESSION[$claveFlashImportacion])) {
    $resultadoImportacion = $_SESSION[$claveFlashImportacion];
}
unset($_SESSION[$claveFlashImportacion]);

$carreras = obtenerCarreras($pdo);
$tokenCsrf = obtenerCsrfTokenAlumnos();
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Importar Alumnos de Forma Masiva | ASISTENCIA QR</title>
  <meta name="description" content="Carga masiva de alumnos mediante archivo CSV o Excel respetando el catálogo de carreras.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos Globales, de Módulo y Específicos de Importación -->
  <link rel="stylesheet" href="../../assets/css/coordinador/global/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/global/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/alumnos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/alumnos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/importar_alumnos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/importar_alumnos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <div class="dashboard-wrapper">
    <!-- Menú lateral compartido -->
    <?php
    $seccionActiva = 'alumnos';
    require_once __DIR__ . '/../menu.php';
    ?>

    <!-- Contenido Principal -->
    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <!-- Barra Superior Header -->
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Alternar menú lateral" title="Alternar menú lateral">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <div class="header-title-box">
            <h1>Importación Masiva de Alumnos</h1>
            <p>Registro en lote de estudiantes mediante hojas de cálculo Excel (.xlsx) o archivos delimitados (.csv)</p>
          </div>
        </div>

        <div class="header-right">
          <div class="header-user-badge" title="Coordinador: <?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Coordinador(a)</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>
        </div>
      </header>

      <div class="ia-importar-container">
        <!-- Breadcrumb -->
        <nav class="ia-breadcrumb" aria-label="Ruta de navegación">
          <a href="../PanelCoordinador.php">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            </svg>
            Panel Principal
          </a>
          <span class="ia-breadcrumb-sep">/</span>
          <a href="Index.php">Alumnos</a>
          <span class="ia-breadcrumb-sep">/</span>
          <span class="ia-breadcrumb-cur">Importación Masiva</span>
        </nav>

        <!-- Cabecera de la Página -->
        <div class="ia-header">
          <div class="ia-header-info">
            <h2>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
              </svg>
              Carga Masiva de Alumnos
            </h2>
            <p>Sube listas oficiales de estudiantes desde Excel o CSV solicitando los mismos datos institucionales.</p>
          </div>
          <div class="ia-header-actions">
            <a href="Index.php" class="ia-btn-secundario">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="15 18 9 12 15 6"></polyline>
              </svg>
              Volver al Directorio
            </a>
          </div>
        </div>

        <?php renderizarContenedorNotificaciones(); ?>

        <!-- Resumen de Importación Previa -->
        <?php if ($resultadoImportacion !== null): ?>
          <?php
          $exitosos = (int) ($resultadoImportacion['exitosos'] ?? 0);
          $duplicados = (int) ($resultadoImportacion['duplicados'] ?? 0);
          $erroresCount = count((array) ($resultadoImportacion['errores'] ?? []));
          $claseAlerta = ($exitosos > 0 && $erroresCount === 0) ? 'ia-alert-success' : (($exitosos > 0) ? 'ia-alert-warning' : 'ia-alert-error');
          ?>
          <section class="ia-alert <?= $claseAlerta ?>" role="status" aria-live="polite">
            <div class="ia-alert-head">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
              <h3>Resumen de procesamiento: <?= htmlspecialchars((string) $resultadoImportacion['archivo'], ENT_QUOTES, 'UTF-8') ?></h3>
            </div>
            <p>El archivo fue procesado con éxito. A continuación se detalla el balance de los registros evaluados:</p>

            <div class="ia-stats-grid">
              <div class="ia-stat-card success">
                <span class="ia-stat-num"><?= $exitosos ?></span>
                <span class="ia-stat-lbl">Alumnos Registrados</span>
              </div>
              <div class="ia-stat-card warning">
                <span class="ia-stat-num"><?= $duplicados ?></span>
                <span class="ia-stat-lbl">Omitidos (Ya existían)</span>
              </div>
              <div class="ia-stat-card error">
                <span class="ia-stat-num"><?= $erroresCount ?></span>
                <span class="ia-stat-lbl">Filas con Errores</span>
              </div>
            </div>

            <?php if (!empty($resultadoImportacion['errores'])): ?>
              <details class="ia-error-details">
                <summary>Ver detalle de filas rechazadas (<?= $erroresCount ?>)</summary>
                <ul class="ia-error-list">
                  <?php foreach ($resultadoImportacion['errores'] as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                  <?php endforeach; ?>
                </ul>
              </details>
            <?php endif; ?>
          </section>
        <?php endif; ?>

        <!-- Tarjeta de Carga de Archivo -->
        <section class="ia-card">
          <header class="ia-card-header">
            <span class="ia-card-badge">Modalidad por archivo</span>
            <h3>Subir listado de estudiantes</h3>
            <p>Selecciona o arrastra tu archivo CSV o Excel (XLSX). Los campos deben coincidir con las columnas solicitadas.</p>
          </header>

          <form action="ImportarAlumnos.php" method="POST" enctype="multipart/form-data" id="formImportarAlumnos">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_importar_alumnos" value="1">

            <div class="ia-dropzone" id="dropzoneAlumnos" tabindex="0" role="button" aria-label="Zona de arrastre de archivo">
              <input type="file" id="inputArchivoAlumnos" name="archivo_alumnos" class="ia-file-input"
                accept=".csv,.xlsx,.xls,.txt,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>

              <div id="dropzoneEmpty">
                <div class="ia-dropzone-icon">
                  <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="17 8 12 3 7 8"></polyline>
                    <line x1="12" y1="3" x2="12" y2="15"></line>
                  </svg>
                </div>
                <h4>Arrastra tu archivo aquí o haz clic para examinar</h4>
                <p class="ia-dropzone-hint">Formatos aceptados: <strong>CSV</strong> y <strong>Excel (.xlsx)</strong> &bull; Tamaño máximo: 8 MB</p>

                <div class="ia-format-chips">
                  <span class="ia-chip ia-chip-excel">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                      <line x1="9" y1="3" x2="9" y2="21"></line>
                    </svg>
                    Microsoft Excel (.xlsx)
                  </span>
                  <span class="ia-chip ia-chip-csv">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                    CSV delimitado (.csv)
                  </span>
                </div>
              </div>

              <div id="dropzonePreview" class="ia-file-selected" style="display: none;">
                <div class="ia-file-info">
                  <div class="ia-file-icon">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                  </div>
                  <div>
                    <p class="ia-file-name" id="selectedFileName">archivo.csv</p>
                    <span class="ia-file-size" id="selectedFileSize">0 KB</span>
                  </div>
                </div>
                <button type="button" class="ia-remove-btn" id="removeFileBtn" title="Quitar archivo">&times;</button>
              </div>
            </div>

            <p class="ia-error-msg" id="archivoAlumnosError" role="alert"></p>

            <!-- Guía de Columnas y Descarga de Plantillas -->
            <div class="ia-guide">
              <div class="ia-guide-header">
                <h4>Estructura requerida de columnas en el archivo</h4>
                <div class="ia-template-actions">
                  <a href="ImportarAlumnos.php?plantilla=xlsx" class="ia-btn-template xlsx" title="Descargar plantilla de Excel con ejemplos">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                      <polyline points="7 10 12 15 17 10"></polyline>
                      <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    Plantilla Excel (.xlsx)
                  </a>
                  <a href="ImportarAlumnos.php?plantilla=csv" class="ia-btn-template csv" title="Descargar plantilla CSV con ejemplos">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                      <polyline points="7 10 12 15 17 10"></polyline>
                      <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    Plantilla CSV (.csv)
                  </a>
                </div>
              </div>

              <div class="ia-table-wrap">
                <table class="ia-table">
                  <thead>
                    <tr>
                      <th>Columna</th>
                      <th>Estado</th>
                      <th>Descripción y Requisitos</th>
                      <th>Ejemplo</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><code>Matricula</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Clave única institucional</td>
                      <td>22180024</td>
                    </tr>
                    <tr>
                      <td><code>Nombre</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Nombre(s)</td>
                      <td>Juan Carlos</td>
                    </tr>
                    <tr>
                      <td><code>Apellido Paterno</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Primer apellido del Alumno</td>
                      <td>Pérez</td>
                    </tr>
                    <tr>
                      <td><code>Apellido Materno</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Segundo apellido del Alumno</td>
                      <td>Gómez</td>
                    </tr>
                    <tr>
                      <td><code>Correo Institucional</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Correo institucional del alumno (@itsjc.edu.mx)</td>
                      <td>juanperez@itsjc.edu.mx</td>
                    </tr>
                    <tr>
                      <td><code>Telefono</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Número telefónico de contacto</td>
                      <td>972-109-2920</td>
                    </tr>
                    <tr>
                      <td><code>Carrera</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Nombre de la Carrera</td>
                      <td>Ingeniería en Sistemas</td>
                    </tr>
                    <tr>
                      <td><code>Semestre</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Semestre actual del Alumno</td>
                      <td>3</td>
                    </tr>
                    <tr>
                      <td><code>Grupo</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Grupo académico del Alumno</td>
                      <td>702 - E</td>
                    </tr>
                    <tr>
                      <td><code>Modalidad</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Modalidad de cursado</td>
                      <td>Escolarizado</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Botones de Acción -->
            <div class="ia-actions">
              <a href="Index.php" class="ia-btn-secundario">Cancelar</a>
              <button type="submit" class="ia-btn-submit" id="btnProcesarImportacion" disabled>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="17 8 12 3 7 8"></polyline>
                  <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
                <span>Procesar Importación de Alumnos</span>
              </button>
            </div>
          </form>
        </section>
      </div>
    </main>
  </div>

  <!-- Scripts -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/global/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/global/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/coordinador/importar_alumnos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/importar_alumnos.js') ?>"></script>
</body>
</html>
