<?php
/**
 * ASISTENCIA QR - Componente Compartido de Importación de Archivos
 * Archivo: includes/importador_archivos.php
 * Responsabilidad: Lectura unificada y robusta de archivos CSV y Excel (XLSX).
 * Maneja namespaces XML, relaciones OpenXML, sharedStrings, inlineStr,
 * celdas vacías intermedias, BOM UTF-8 y preservación de ceros a la izquierda.
 */

declare(strict_types=1);

const TAMANO_MAX_IMPORTACION_BYTES = 8388608; // 8 MB

/**
 * Valida la carga básica de un archivo recibido vía $_FILES.
 *
 * @param array $archivo Elemento de $_FILES.
 * @param int $maxBytes Tamaño máximo permitido en bytes (por defecto 8 MB).
 * @return array{valido: bool, error?: string, extension?: string, nombre?: string, ruta?: string}
 */
function validarArchivoSubido(array $archivo, int $maxBytes = TAMANO_MAX_IMPORTACION_BYTES): array
{
    if (!isset($archivo['error']) || $archivo['error'] !== UPLOAD_ERR_OK) {
        $codigoError = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;
        $mensajes = [
            UPLOAD_ERR_INI_SIZE   => 'El archivo excede el tamaño máximo permitido por el servidor.',
            UPLOAD_ERR_FORM_SIZE  => 'El archivo excede el tamaño máximo permitido por el formulario.',
            UPLOAD_ERR_PARTIAL    => 'El archivo solo se cargó parcialmente.',
            UPLOAD_ERR_NO_FILE    => 'No se seleccionó ningún archivo para subir.',
            UPLOAD_ERR_NO_TMP_DIR => 'Falta el directorio temporal en el servidor.',
            UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en el disco.',
            UPLOAD_ERR_EXTENSION  => 'Una extensión de PHP detuvo la subida del archivo.',
        ];
        return [
            'valido' => false,
            'error'  => $mensajes[$codigoError] ?? 'Error desconocido al subir el archivo.',
        ];
    }

    $nombreOriginal = (string) ($archivo['name'] ?? 'archivo');
    $rutaTemporal = (string) ($archivo['tmp_name'] ?? '');
    $tamano = (int) ($archivo['size'] ?? 0);
    $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

    if ($tamano <= 0 || !is_uploaded_file($rutaTemporal)) {
        return [
            'valido' => false,
            'error'  => 'El archivo está vacío o la subida no es válida.',
        ];
    }

    if ($tamano > $maxBytes) {
        $maxMb = round($maxBytes / (1024 * 1024), 1);
        return [
            'valido' => false,
            'error'  => "El archivo supera el tamaño máximo permitido de {$maxMb} MB.",
        ];
    }

    if ($extension === 'xls') {
        return [
            'valido' => false,
            'error'  => "El formato antiguo de Excel (.xls) no es compatible. Por favor guarde o exporte su archivo en formato Excel moderno (.xlsx) o CSV (.csv).",
        ];
    }

    if (!in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
        return [
            'valido' => false,
            'error'  => "El formato '.{$extension}' no es admitido. Seleccione un archivo CSV (.csv) o Excel (.xlsx).",
        ];
    }

    return [
        'valido'    => true,
        'extension' => $extension,
        'nombre'    => $nombreOriginal,
        'ruta'      => $rutaTemporal,
    ];
}

/**
 * Lee y extrae filas de texto desde un archivo CSV o XLSX de forma unificada.
 *
 * @param string $rutaArchivo Ruta del archivo en el sistema de archivos.
 * @param string $extension Extensión del archivo ('csv', 'txt' o 'xlsx').
 * @return array<int, array<int, string>> Lista de filas indexadas, donde cada celda es una cadena de texto.
 * @throws RuntimeException En caso de archivo corrupto, ilegible o formato incompatible.
 */
function extraerFilasDesdeArchivo(string $rutaArchivo, string $extension): array
{
    $extension = strtolower(trim($extension));

    if ($extension === 'xlsx') {
        return extraerFilasDesdeXlsxCompartido($rutaArchivo);
    }

    if ($extension === 'csv' || $extension === 'txt') {
        return extraerFilasDesdeCsvCompartido($rutaArchivo);
    }

    if ($extension === 'xls') {
        throw new RuntimeException("El formato .xls binario no es compatible. Guarde su archivo como .xlsx o .csv.");
    }

    throw new RuntimeException("Formato de archivo no soportado: .{$extension}");
}

/**
 * Lee un archivo CSV respetando UTF-8, BOM, detección de delimitador (, ; \t) y comillas.
 *
 * @param string $rutaArchivo
 * @return array<int, array<int, string>>
 */
function extraerFilasDesdeCsvCompartido(string $rutaArchivo): array
{
    $gestor = @fopen($rutaArchivo, 'rb');
    if (!$gestor) {
        throw new RuntimeException('No fue posible abrir el archivo CSV para su lectura.');
    }

    // Detección automática del delimitador en la primera línea
    $primeraLinea = fgets($gestor);
    rewind($gestor);

    $delimitador = ',';
    if ($primeraLinea !== false) {
        $conteoComas = substr_count($primeraLinea, ',');
        $conteoPuntoComa = substr_count($primeraLinea, ';');
        $conteoTabs = substr_count($primeraLinea, "\t");

        if ($conteoPuntoComa > $conteoComas && $conteoPuntoComa >= $conteoTabs) {
            $delimitador = ';';
        } elseif ($conteoTabs > $conteoComas && $conteoTabs > $conteoPuntoComa) {
            $delimitador = "\t";
        }
    }

    // Omitir Byte Order Mark (BOM) UTF-8 si existe
    $bom = fread($gestor, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($gestor);
    }

    $filas = [];
    while (($fila = fgetcsv($gestor, 0, $delimitador, '"', '\\')) !== false) {
        // Preservar valores como texto limpio
        $filaLimpia = [];
        foreach ($fila as $celda) {
            $filaLimpia[] = trim((string) $celda);
        }
        $filas[] = $filaLimpia;
    }

    fclose($gestor);
    return $filas;
}

/**
 * Extrae filas de un archivo XLSX OpenXML localizando la hoja mediante relaciones,
 * procesando namespaces, sharedStrings y celdas inlineStr, preservando celdas vacías intermedias
 * y manteniendo identificadores y números como texto.
 *
 * @param string $rutaArchivo
 * @return array<int, array<int, string>>
 */
function extraerFilasDesdeXlsxCompartido(string $rutaArchivo): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('La extensión ZipArchive de PHP no está habilitada en el servidor.');
    }

    $zip = new ZipArchive();
    $res = $zip->open($rutaArchivo);
    if ($res !== true) {
        throw new RuntimeException('No fue posible abrir el archivo Excel (.xlsx). El archivo podría estar dañado o tener contraseña.');
    }

    // 1. Localizar relaciones de workbook para encontrar la primera hoja de cálculo
    $targetSheetRel = null;
    $workbookRelsXml = null;

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $nombreEntrada = $zip->getNameIndex($i);
        if ($nombreEntrada === false) continue;

        if (preg_match('#^xl/_rels/workbook\.xml\.rels$#i', $nombreEntrada)) {
            $workbookRelsXml = $zip->getFromName($nombreEntrada);
            break;
        }
    }

    if ($workbookRelsXml !== false && $workbookRelsXml !== null && trim($workbookRelsXml) !== '') {
        $relsClean = preg_replace('/<(\/)?([a-zA-Z0-9_\-]+:)/', '<$1', $workbookRelsXml);
        $sxmlRels = @simplexml_load_string($relsClean);
        if ($sxmlRels && isset($sxmlRels->Relationship)) {
            foreach ($sxmlRels->Relationship as $rel) {
                $type = (string) ($rel['Type'] ?? '');
                if (str_ends_with($type, '/worksheet')) {
                    $target = (string) ($rel['Target'] ?? '');
                    if ($target !== '') {
                        // Si la ruta es relativa a xl/
                        if (!str_starts_with($target, 'xl/') && !str_starts_with($target, '/')) {
                            $targetSheetRel = 'xl/' . ltrim($target, '/');
                        } else {
                            $targetSheetRel = ltrim($target, '/');
                        }
                        break;
                    }
                }
            }
        }
    }

    // 2. Localizar sharedStrings y hoja de cálculo de forma case-insensitive
    $sharedStringsName = null;
    $sheetName = null;

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->getNameIndex($i);
        if ($entry === false) continue;

        if ($sharedStringsName === null && preg_match('#^xl/sharedstrings\.xml$#i', $entry)) {
            $sharedStringsName = $entry;
        }

        if ($targetSheetRel !== null && strcasecmp($entry, $targetSheetRel) === 0) {
            $sheetName = $entry;
        } elseif ($sheetName === null && preg_match('#^xl/worksheets/sheet1\.xml$#i', $entry)) {
            $sheetName = $entry;
        } elseif ($sheetName === null && preg_match('#^xl/worksheets/sheet[0-9]*\.xml$#i', $entry)) {
            $sheetName = $entry;
        }
    }

    if ($sheetName === null) {
        $sheetName = 'xl/worksheets/sheet1.xml';
    }

    // 3. Extraer cadenas compartidas (sharedStrings.xml)
    $sharedStrings = [];
    if ($sharedStringsName !== null) {
        $xmlShared = $zip->getFromName($sharedStringsName);
        if ($xmlShared !== false && trim($xmlShared) !== '') {
            $xmlSharedClean = preg_replace('/<(\/)?([a-zA-Z0-9_\-]+:)/', '<$1', $xmlShared);
            $xmlS = @simplexml_load_string($xmlSharedClean);
            if ($xmlS && isset($xmlS->si)) {
                foreach ($xmlS->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $partes = '';
                        foreach ($si->r as $r) {
                            $partes .= (string) ($r->t ?? '');
                        }
                        $sharedStrings[] = $partes;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }
    }

    // 4. Leer la hoja de cálculo activa
    $xmlSheet = $zip->getFromName($sheetName);
    if ($xmlSheet === false) {
        $zip->close();
        throw new RuntimeException("El archivo Excel no contiene una hoja de cálculo legible ({$sheetName}).");
    }

    $xmlSheetClean = preg_replace('/<(\/)?([a-zA-Z0-9_\-]+:)/', '<$1', $xmlSheet);
    $xmlW = @simplexml_load_string($xmlSheetClean);
    $zip->close();

    if (!$xmlW || !isset($xmlW->sheetData->row)) {
        return [];
    }

    $filas = [];

    foreach ($xmlW->sheetData->row as $row) {
        $filaData = [];
        $colIndexEsperado = 0;

        if (!isset($row->c)) {
            continue;
        }

        foreach ($row->c as $cell) {
            $ref = strtoupper(trim((string) ($cell['r'] ?? '')));
            $colLetters = '';
            if ($ref !== '' && preg_match('/^([A-Z]+)(\d+)$/', $ref, $m)) {
                $colLetters = $m[1];
            }

            if ($colLetters !== '') {
                $colIndexActual = 0;
                $len = strlen($colLetters);
                for ($i = 0; $i < $len; $i++) {
                    $colIndexActual = $colIndexActual * 26 + (ord($colLetters[$i]) - 64);
                }
                $colIndexActual--;
            } else {
                $colIndexActual = $colIndexEsperado;
            }

            // Rellenar celdas intermedias vacías
            while ($colIndexEsperado < $colIndexActual) {
                $filaData[$colIndexEsperado] = '';
                $colIndexEsperado++;
            }

            $tipo = strtolower(trim((string) ($cell['t'] ?? '')));
            $valorRaw = (string) ($cell->v ?? '');

            if ($tipo === 's') {
                $sIndex = (int) $valorRaw;
                $valorFinal = $sharedStrings[$sIndex] ?? '';
            } elseif ($tipo === 'inlinestr' && isset($cell->is->t)) {
                $valorFinal = (string) $cell->is->t;
            } elseif ($tipo === 'e') {
                // Errores de fórmulas de Excel (#N/A, #REF!, etc.)
                $valorFinal = '';
            } elseif ($tipo === 'b') {
                $valorFinal = ($valorRaw === '1') ? '1' : '0';
            } else {
                // Números, fechas o texto directo. Conservar exactamente como cadena sin truncar ceros
                $valorFinal = $valorRaw;
            }

            $filaData[$colIndexActual] = trim($valorFinal);
            $colIndexEsperado = $colIndexActual + 1;
        }

        $filas[] = $filaData;
    }

    return $filas;
}

