<?php
/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: InscripcionCsv.php
 * Responsabilidad: Lectura, análisis, sanitización y validación exhaustiva de archivos CSV y Excel (XLSX)
 *                  para inscripción masiva. Genera vista previa clasificada con contadores y discrepancias.
 */

declare(strict_types=1);

require_once __DIR__ . '/ValidacionesInscripcion.php';
require_once __DIR__ . '/ConsultasAsignaciones.php';

const TAMANO_MAX_CSV_BYTES = 2097152; // 2 MB

/**
 * Normaliza cadenas de texto eliminando acentos, mayúsculas y espacios duplicados para comparaciones seguras.
 */
function normalizarTextoComparacion(string $texto): string
{
    $txt = mb_strtoupper(trim($texto), 'UTF-8');
    $remplazos = ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N'];
    $sinAcentos = strtr($txt, $remplazos);
    return preg_replace('/\s+/', ' ', $sinAcentos) ?: '';
}

/**
 * Extrae filas desde un libro Microsoft Excel (.xlsx) sin dependencias externas usando ZipArchive y SimpleXML.
 *
 * @param string $rutaArchivo Ruta temporal del archivo XLSX.
 * @return array Lista de filas (cada fila como array numérico de strings).
 */
function extraerFilasDesdeXlsx(string $rutaArchivo): array
{
    $filas = [];
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('La extensión ZipArchive de PHP no está habilitada en el servidor para leer archivos XLSX.');
    }

    $zip = new ZipArchive();
    if ($zip->open($rutaArchivo) !== true) {
        throw new RuntimeException('No fue posible abrir el archivo Excel (.xlsx) proporcionado.');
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
        throw new RuntimeException('El archivo Excel no contiene una hoja de datos principal válida (sheet1.xml).');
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
 * Procesa y valida el archivo CSV o Excel para una asignación específica, devolviendo la vista previa
 * sin guardar en base de datos.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @param int $idAsignacion ID de la asignación académica destino.
 * @param string $rutaArchivo Ruta temporal del archivo subido.
 * @return array{
 *     exito: bool,
 *     mensaje: string,
 *     advertencia_encabezado: ?string,
 *     resumen: array,
 *     alumnos: array
 * }
 */
function procesarYValidarCsvAlumnos(PDO $pdo, int $idAsignacion, string $rutaArchivo): array
{
    $asig = obtenerAsignacionPorId($pdo, $idAsignacion);
    if (!$asig) {
        return [
            'exito'                  => false,
            'mensaje'                => 'La asignación académica seleccionada no existe en el sistema.',
            'advertencia_encabezado' => null,
            'resumen'                => [],
            'alumnos'                => [],
        ];
    }

    if ($asig['estado_periodo'] !== 'Activo') {
        return [
            'exito'                  => false,
            'mensaje'                => 'El periodo escolar correspondiente a este grupo no se encuentra activo.',
            'advertencia_encabezado' => null,
            'resumen'                => [],
            'alumnos'                => [],
        ];
    }

    if (!is_file($rutaArchivo) || !is_readable($rutaArchivo)) {
        return [
            'exito'                  => false,
            'mensaje'                => 'No fue posible acceder al archivo cargado en el servidor.',
            'advertencia_encabezado' => null,
            'resumen'                => [],
            'alumnos'                => [],
        ];
    }

    if (filesize($rutaArchivo) > TAMANO_MAX_CSV_BYTES) {
        return [
            'exito'                  => false,
            'mensaje'                => 'El archivo excede el tamaño máximo permitido de 2 MB.',
            'advertencia_encabezado' => null,
            'resumen'                => [],
            'alumnos'                => [],
        ];
    }

    $filasTotales = [];
    $magic = (string) file_get_contents($rutaArchivo, false, null, 0, 4);

    if ($magic === "PK\x03\x04") {
        // Es un libro Microsoft Excel (.xlsx)
        try {
            $filasTotales = extraerFilasDesdeXlsx($rutaArchivo);
        } catch (Throwable $e) {
            return [
                'exito'                  => false,
                'mensaje'                => 'Error al leer el archivo Excel (.xlsx): ' . $e->getMessage(),
                'advertencia_encabezado' => null,
                'resumen'                => [],
                'alumnos'                => [],
            ];
        }
    } else {
        // Es un archivo de texto / CSV
        $handle = fopen($rutaArchivo, 'r');
        if ($handle === false) {
            return [
                'exito'                  => false,
                'mensaje'                => 'No fue posible abrir el archivo CSV.',
                'advertencia_encabezado' => null,
                'resumen'                => [],
                'alumnos'                => [],
            ];
        }

        // Remover BOM UTF-8 si existe
        $primera = fgets($handle);
        if ($primera === false) {
            fclose($handle);
            return [
                'exito'                  => false,
                'mensaje'                => 'El archivo cargado se encuentra completamente vacío.',
                'advertencia_encabezado' => null,
                'resumen'                => [],
                'alumnos'                => [],
            ];
        }

        if (str_starts_with($primera, "\xEF\xBB\xBF")) {
            $primera = substr($primera, 3);
        }
        $filasTotales[] = str_getcsv($primera);

        while (($f = fgetcsv($handle)) !== false) {
            $filasTotales[] = $f;
        }
        fclose($handle);
    }

    if (empty($filasTotales)) {
        return [
            'exito'                  => false,
            'mensaje'                => 'El archivo no contiene filas legibles.',
            'advertencia_encabezado' => null,
            'resumen'                => [],
            'alumnos'                => [],
        ];
    }

    // Buscar la fila de cabecera de alumnos (MATRICULA, NOMBRE COMPLETO, GRUPO, TELEFONO)
    $indiceCabecera = -1;
    $grupoArchivo = '';
    $docenteArchivo = '';

    foreach ($filasTotales as $idx => $fila) {
        if (empty($fila)) {
            continue;
        }
        $c0 = strtoupper(trim((string) ($fila[0] ?? '')));
        $c1 = trim((string) ($fila[1] ?? ''));

        // Detección de metadatos en filas previas a la tabla
        if ($c0 === 'GRUPO' || str_contains($c0, 'GRUPO DE INGL')) {
            $grupoArchivo = $c1;
        }
        if ($c0 === 'DOCENTE' || str_contains($c0, 'DOCENTE ASIGNADO')) {
            $docenteArchivo = $c1;
        }

        if (str_starts_with($c0, 'MATRICULA') || str_starts_with($c0, 'MATRÍCULA') || str_contains($c0, 'MATRICULA') || str_contains($c0, 'MATRÍCULA')) {
            $indiceCabecera = $idx;
            break;
        }
    }

    if ($indiceCabecera === -1) {
        return [
            'exito'                  => false,
            'mensaje'                => 'No se encontró la cabecera requerida de alumnos (MATRICULA, NOMBRE COMPLETO, GRUPO, TELEFONO DEL ALUMNO) en el archivo.',
            'advertencia_encabezado' => null,
            'resumen'                => [],
            'alumnos'                => [],
        ];
    }

    // Validar concordancia de encabezado si fue provisto
    $advertenciaEncabezado = null;
    $nombreGrupoReal = (string) $asig['nombre_grupo'];
    $nombreDocenteReal = (string) $asig['docente_nombre'];

    if ($grupoArchivo !== '' && normalizarTextoComparacion($grupoArchivo) !== normalizarTextoComparacion($nombreGrupoReal) && !str_contains(normalizarTextoComparacion($grupoArchivo), normalizarTextoComparacion($nombreGrupoReal))) {
        $advertenciaEncabezado = "El grupo indicado en el archivo ('{$grupoArchivo}') no coincide con el grupo destino de la asignación ('{$nombreGrupoReal}'). Verifique que corresponda al archivo correcto.";
    } elseif ($docenteArchivo !== '' && normalizarTextoComparacion($docenteArchivo) !== normalizarTextoComparacion($nombreDocenteReal) && !str_contains(normalizarTextoComparacion($docenteArchivo), normalizarTextoComparacion($nombreDocenteReal))) {
        $advertenciaEncabezado = "El docente indicado en el archivo ('{$docenteArchivo}') difiere del docente asignado ('{$nombreDocenteReal}').";
    }

    $filasAlumnos = [];
    $matriculasEnEsteArchivo = [];
    $resumen = [
        'total_filas'          => 0,
        'validos'              => 0,
        'duplicados'           => 0,
        'asignaciones_activas' => 0,
        'no_encontrados'       => 0,
        'inactivos'            => 0,
        'discrepancias'        => 0,
        'errores'              => 0,
    ];

    $idPeriodo = (int) $asig['id_periodo'];
    $idGrupo = (int) $asig['id_grupo'];

    $numFilasTotal = count($filasTotales);
    for ($i = $indiceCabecera + 1; $i < $numFilasTotal; $i++) {
        $fila = $filasTotales[$i];
        if (empty($fila)) {
            continue;
        }

        $matriculaRaw = trim((string) ($fila[0] ?? ''));
        $nombreRaw = trim((string) ($fila[1] ?? ''));
        $grupoProcRaw = trim((string) ($fila[2] ?? ''));
        $telefonoRaw = trim((string) ($fila[3] ?? ''));

        // Omitir filas totalmente vacías
        if ($matriculaRaw === '' && $nombreRaw === '' && $grupoProcRaw === '' && $telefonoRaw === '') {
            continue;
        }

        $numFilaExcel = $i + 1;
        $resumen['total_filas']++;
        $matUpper = strtoupper($matriculaRaw);

        if ($matUpper === '') {
            $resumen['errores']++;
            $filasAlumnos[] = [
                'fila'            => $numFilaExcel,
                'matricula'       => 'VACÍA',
                'nombre_csv'      => $nombreRaw,
                'grupo_proc_csv'  => $grupoProcRaw,
                'telefono_csv'    => $telefonoRaw,
                'nombre_db'       => '',
                'grupo_proc_db'   => '',
                'telefono_db'     => '',
                'estado_codigo'   => 'ERROR',
                'estado_texto'    => 'La matrícula se encuentra vacía',
                'es_valido'       => false,
                'discrepancias'   => [],
            ];
            continue;
        }

        // Verificar duplicados dentro del mismo archivo
        if (isset($matriculasEnEsteArchivo[$matUpper])) {
            $resumen['duplicados']++;
            $filasAlumnos[] = [
                'fila'            => $numFilaExcel,
                'matricula'       => $matUpper,
                'nombre_csv'      => $nombreRaw,
                'grupo_proc_csv'  => $grupoProcRaw,
                'telefono_csv'    => $telefonoRaw,
                'nombre_db'       => '',
                'grupo_proc_db'   => '',
                'telefono_db'     => '',
                'estado_codigo'   => 'DUPLICADO',
                'estado_texto'    => "Matrícula repetida dentro del archivo (ya listada en fila {$matriculasEnEsteArchivo[$matUpper]})",
                'es_valido'       => false,
                'discrepancias'   => [],
            ];
            continue;
        }

        $matriculasEnEsteArchivo[$matUpper] = $numFilaExcel;

        // 1. Consultar existencia y estado del alumno en la BD
        $datosDb = consultarAlumnoPorMatricula($pdo, $matUpper);
        if ($datosDb === null) {
            $resumen['no_encontrados']++;
            $filasAlumnos[] = [
                'fila'            => $numFilaExcel,
                'matricula'       => $matUpper,
                'nombre_csv'      => $nombreRaw,
                'grupo_proc_csv'  => $grupoProcRaw,
                'telefono_csv'    => $telefonoRaw,
                'nombre_db'       => '',
                'grupo_proc_db'   => '',
                'telefono_db'     => '',
                'estado_codigo'   => 'NO_ENCONTRADO',
                'estado_texto'    => 'No registrado en el padrón de alumnos',
                'es_valido'       => false,
                'discrepancias'   => [],
            ];
            continue;
        }

        if ($datosDb['estado'] !== 'Activo') {
            $resumen['inactivos']++;
            $filasAlumnos[] = [
                'fila'            => $numFilaExcel,
                'matricula'       => $matUpper,
                'nombre_csv'      => $nombreRaw,
                'grupo_proc_csv'  => $grupoProcRaw,
                'telefono_csv'    => $telefonoRaw,
                'nombre_db'       => $datosDb['nombre_completo'],
                'grupo_proc_db'   => $datosDb['grupo_academico'],
                'telefono_db'     => $datosDb['telefono'],
                'estado_codigo'   => 'INACTIVO',
                'estado_texto'    => 'Alumno registrado con estado inactivo en el sistema',
                'es_valido'       => false,
                'discrepancias'   => [],
            ];
            continue;
        }

        // 2. Verificar si ya tiene asignación activa (fecha_fin IS NULL)
        $asigActiva = verificarAsignacionActivaAlumno($pdo, $matUpper);
        if ($asigActiva !== null) {
            $resumen['asignaciones_activas']++;
            $mismoGrupo = ((int) $asigActiva['id_grupo'] === $idGrupo && (int) $asigActiva['id_periodo'] === $idPeriodo);
            $textoMotivo = $mismoGrupo
                ? 'Ya se encuentra actualmente inscrito en este grupo'
                : "Tiene asignación activa en {$asigActiva['nombre_level']} - {$asigActiva['nombre_grupo']} (Periodo: {$asigActiva['nombre_periodo']})";

            $filasAlumnos[] = [
                'fila'            => $numFilaExcel,
                'matricula'       => $matUpper,
                'nombre_csv'      => $nombreRaw,
                'grupo_proc_csv'  => $grupoProcRaw,
                'telefono_csv'    => $telefonoRaw,
                'nombre_db'       => $datosDb['nombre_completo'],
                'grupo_proc_db'   => $datosDb['grupo_academico'],
                'telefono_db'     => $datosDb['telefono'],
                'estado_codigo'   => 'ASIGNACION_ACTIVA',
                'estado_texto'    => $textoMotivo,
                'es_valido'       => false,
                'discrepancias'   => [],
            ];
            continue;
        }

        // 3. Comprobar discrepancias informativas con los datos registrados
        $discrepancias = [];
        if ($nombreRaw !== '') {
            $nomCsvNorm = normalizarTextoComparacion($nombreRaw);
            $nomDbNorm  = normalizarTextoComparacion($datosDb['nombre_completo']);
            if ($nomCsvNorm !== $nomDbNorm) {
                $discrepancias[] = "Nombre en archivo ('{$nombreRaw}') difiere de la base de datos ('{$datosDb['nombre_completo']}').";
            }
        }

        if ($telefonoRaw !== '') {
            $telCsvLimpio = preg_replace('/\D/', '', $telefonoRaw);
            $telDbLimpio  = preg_replace('/\D/', '', $datosDb['telefono']);
            if ($telCsvLimpio !== '' && $telDbLimpio !== '' && $telCsvLimpio !== $telDbLimpio) {
                $discrepancias[] = "Teléfono en archivo ('{$telefonoRaw}') difiere del registrado ('{$datosDb['telefono']}').";
            }
        }

        if (!empty($discrepancias)) {
            $resumen['discrepancias']++;
        }

        $resumen['validos']++;
        $filasAlumnos[] = [
            'fila'            => $numFilaExcel,
            'matricula'       => $matUpper,
            'nombre_csv'      => $nombreRaw,
            'grupo_proc_csv'  => $grupoProcRaw,
            'telefono_csv'    => $telefonoRaw,
            'nombre_db'       => $datosDb['nombre_completo'],
            'grupo_proc_db'   => $datosDb['grupo_academico'],
            'telefono_db'     => $datosDb['telefono'],
            'estado_codigo'   => 'VALIDO',
            'estado_texto'    => empty($discrepancias) ? 'Disponible para inscribir' : 'Disponible (con observaciones en datos)',
            'es_valido'       => true,
            'discrepancias'   => $discrepancias,
        ];
    }

    return [
        'exito'                  => true,
        'mensaje'                => 'Análisis y validación completados.',
        'advertencia_encabezado' => $advertenciaEncabezado,
        'resumen'                => $resumen,
        'alumnos'                => $filasAlumnos,
    ];
}
