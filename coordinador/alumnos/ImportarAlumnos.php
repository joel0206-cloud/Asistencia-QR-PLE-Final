<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: ImportarAlumnos.php
 * Responsabilidad: Vista y controlador de carga masiva de alumnos mediante archivo CSV o Excel (XLSX).
 * Flujo en 2 etapas:
 * 1. Subida, análisis y vista previa con balance de registros válidos e inválidos.
 * 2. Confirmación de importación con transacción y validación contra duplicados.
 *
 * Reglas de negocio:
 * - matricula (obligatorio, 3-30 chars, alfanumérico)
 * - nombre y apellido_paterno (obligatorio, máx 80 / 60)
 * - apellido_materno (opcional, máx 60)
 * - correo_institucional (obligatorio, debe terminar en @itsjc.edu.mx)
 * - telefono (obligatorio, exactamente 10 dígitos)
 * - carrera (obligatorio, resuelve contra catálogo de carreras por ID, nombre o abreviatura)
 * - semestre_actual (entero de 1 a 9)
 * - grupo_academico (obligatorio, máx 30)
 * - sede_modalidad (Escolarizado o Sabatino)
 */

declare(strict_types=1);

/** Clave de comparación para nombres de carrera con acentos o espacios variables. */
function normalizarCarreraImportacion(string $nombre): string
{
    $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
    return strtr(mb_strtolower($nombre, 'UTF-8'), [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
    ]);
}

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/importador_archivos.php';
require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';

// Descarga de plantillas oficiales (CSV o XLSX) antes de enviar salida HTML
if (isset($_GET['plantilla'])) {
    $tipoPlantilla = strtolower(trim((string) $_GET['plantilla']));

    if ($tipoPlantilla === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="plantilla_alumnos.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM para apertura nativa e inmediata en Excel con acentos intactos

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            // Cabecera obligatoria estandarizada (únicamente encabezados, sin filas de ejemplo)
            fputcsv($out, [
                'MATRÍCULA',
                'NOMBRE',
                'APELLIDO PATERNO',
                'APELLIDO MATERNO',
                'CORREO INSTITUCIONAL',
                'TELÉFONO',
                'CARRERA',
                'SEMESTRE',
                'GRUPO',
                'MODALIDAD'
            ]);
            fclose($out);
        }
        exit;
    }

    if ($tipoPlantilla === 'xlsx') {
        $headers = [
            'MATRÍCULA',
            'NOMBRE',
            'APELLIDO PATERNO',
            'APELLIDO MATERNO',
            'CORREO INSTITUCIONAL',
            'TELÉFONO',
            'CARRERA',
            'SEMESTRE',
            'GRUPO',
            'MODALIDAD'
        ];

        // Anchos de columna óptimos para cada campo
        $anchos = [
            1 => 18, // MATRÍCULA
            2 => 24, // NOMBRE
            3 => 22, // APELLIDO PATERNO
            4 => 22, // APELLIDO MATERNO
            5 => 32, // CORREO INSTITUCIONAL
            6 => 18, // TELÉFONO
            7 => 36, // CARRERA
            8 => 14, // SEMESTRE
            9 => 16, // GRUPO
            10 => 18 // MODALIDAD
        ];

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
        $sheetXml .= '<dimension ref="A1:J1"/>' . "\n";
        $sheetXml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . "\n";
        $sheetXml .= '<sheetFormatPr defaultRowHeight="20"/>' . "\n";
        $sheetXml .= '<cols>' . "\n";
        foreach ($anchos as $colNum => $w) {
            $sheetXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>' . "\n";
        }
        $sheetXml .= '</cols>' . "\n";
        $sheetXml .= "<sheetData>\n";

        // Fila 1: Encabezados en Rosa Institucional (#be185d), texto blanco y negrita (altura 28)
        $sheetXml .= '<row r="1" ht="28" customHeight="1">' . "\n";
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
        foreach ($headers as $idx => $h) {
            $colLetter = $cols[$idx];
            $sheetXml .= '<c r="' . $colLetter . '1" s="1" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars($h, ENT_XML1, 'UTF-8') . '</t></is></c>';
        }
        $sheetXml .= "\n</row>\n";
        $sheetXml .= "</sheetData>\n";
        $sheetXml .= '<pageMargins left="0.5" right="0.5" top="0.65" bottom="0.65" header="0.3" footer="0.3"/>' . "\n";
        $sheetXml .= '</worksheet>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1">'
            . '<numFmt numFmtId="49" formatCode="@"/>'
            . '</numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="10"/><color rgb="FF1F2A44"/><name val="Arial"/><family val="2"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/><family val="2"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFBE185D"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF9D174D"/></left><right style="thin"><color rgb="FF9D174D"/></right><top style="thin"><color rgb="FF9D174D"/></top><bottom style="medium"><color rgb="FF9D174D"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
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

function esEncabezadoImportacionAlumnos(array $fila): bool
{
    $esperados = ['matricula', 'nombre', 'apellido_paterno', 'apellido_materno', 'telefono', 'carrera', 'semestre', 'grupo', 'modalidad'];
    if (count($fila) < 5) {
        return false;
    }
    $recibidos = array_map(static fn($v) => mb_strtolower(trim((string) $v), 'UTF-8'), array_slice($fila, 0, count($esperados)));
    return in_array($recibidos[0], ['matricula', 'matrícula'], true) && in_array($recibidos[1], ['nombre', 'nombres', 'nombre(s)'], true);
}

const IMPORTACION_ALUMNOS_TTL_SEGUNDOS = 7200; // 2 horas

function obtenerDirectorioTemporalImportacionAlumnos(): string
{
    $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'asistencia_qr_imports_alumnos';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

function obtenerUsuarioIdImportacionAlumnos(): string
{
    if (function_exists('obtenerUsuarioSesion')) {
        $u = obtenerUsuarioSesion();
        if (is_array($u) && !empty($u['usuario_id'])) {
            return (string) $u['usuario_id'];
        }
    }
    return (string) ($_SESSION['usuario_id'] ?? $_SESSION['numero_identificador'] ?? $_SESSION['numero_docente'] ?? '');
}

function limpiarImportacionesExpiradasAlumnos(): void
{
    $dir = obtenerDirectorioTemporalImportacionAlumnos();
    if (!is_dir($dir)) {
        return;
    }
    $archivos = @glob($dir . DIRECTORY_SEPARATOR . 'imp_*.json');
    if (!is_array($archivos)) {
        return;
    }
    $ahora = time();
    foreach ($archivos as $ruta) {
        $contenido = @file_get_contents($ruta);
        $data = is_string($contenido) ? json_decode($contenido, true) : null;
        $expiraEn = is_array($data) ? (int) ($data['expira_en'] ?? 0) : 0;
        if ($expiraEn <= 0 || $expiraEn < $ahora) {
            @unlink($ruta);
        }
    }
}

function guardarImportacionTemporalAlumnos(string $usuarioId, array $datosPrevia): ?string
{
    if ($usuarioId === '') {
        return null;
    }
    $dir = obtenerDirectorioTemporalImportacionAlumnos();
    if (!is_dir($dir) || !is_writable($dir)) {
        return null;
    }
    $importacionId = bin2hex(random_bytes(16));
    $ahora = time();
    $payload = [
        'importacion_id' => $importacionId,
        'usuario_id'     => $usuarioId,
        'creado_en'      => $ahora,
        'expira_en'      => $ahora + IMPORTACION_ALUMNOS_TTL_SEGUNDOS,
        'datos'          => $datosPrevia,
    ];
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if (!is_string($json)) {
        return null;
    }
    $ruta = $dir . DIRECTORY_SEPARATOR . 'imp_' . $importacionId . '.json';
    if (@file_put_contents($ruta, $json, LOCK_EX) === false) {
        return null;
    }
    return $importacionId;
}

function obtenerImportacionTemporalAlumnos(string $importacionId, string $usuarioId): ?array
{
    if ($usuarioId === '' || strlen($importacionId) !== 32 || !ctype_xdigit($importacionId)) {
        return null;
    }
    $ruta = obtenerDirectorioTemporalImportacionAlumnos() . DIRECTORY_SEPARATOR . 'imp_' . $importacionId . '.json';
    if (!is_file($ruta)) {
        return null;
    }
    $contenido = @file_get_contents($ruta);
    $payload = is_string($contenido) ? json_decode($contenido, true) : null;
    if (!is_array($payload) || ($payload['usuario_id'] ?? '') !== $usuarioId) {
        return null;
    }
    if ((int) ($payload['expira_en'] ?? 0) < time()) {
        @unlink($ruta);
        return null;
    }
    return is_array($payload['datos'] ?? null) ? $payload['datos'] : null;
}

function eliminarImportacionTemporalAlumnos(?string $importacionId, string $usuarioId): void
{
    if ($importacionId === null || $usuarioId === '' || strlen($importacionId) !== 32 || !ctype_xdigit($importacionId)) {
        return;
    }
    $ruta = obtenerDirectorioTemporalImportacionAlumnos() . DIRECTORY_SEPARATOR . 'imp_' . $importacionId . '.json';
    if (!is_file($ruta)) {
        return;
    }
    $contenido = @file_get_contents($ruta);
    $payload = is_string($contenido) ? json_decode($contenido, true) : null;
    if (is_array($payload) && ($payload['usuario_id'] ?? '') === $usuarioId) {
        @unlink($ruta);
    }
}

function limpiarEstadoImportacionAlumnos(string $usuarioId): void
{
    $idActivo = isset($_SESSION['alumnos_importacion_activa_id']) ? (string) $_SESSION['alumnos_importacion_activa_id'] : null;
    eliminarImportacionTemporalAlumnos($idActivo, $usuarioId);
    unset(
        $_SESSION['alumnos_importacion_activa_id'],
        $_SESSION['alumnos_importacion_previa'],
        $_SESSION['alumnos_importacion_confirmacion'],
        $_SESSION['alumnos_importacion_previa_pendiente']
    );
}

$usuarioIdImportacion = obtenerUsuarioIdImportacionAlumnos();
limpiarImportacionesExpiradasAlumnos();

// -----------------------------------------------------------------------------
// Cancelación de vista previa
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['accion_cancelar_previa'])) {
    if (!validarCsrfAlumnos((string) ($_POST['csrf_token'] ?? ''))) {
        notificarError('El token de seguridad ha expirado. Por favor recargue e intente nuevamente.');
        redirigirPRG('ImportarAlumnos.php');
    }
    limpiarEstadoImportacionAlumnos($usuarioIdImportacion);
    redirigirPRG('ImportarAlumnos.php');
}

// -----------------------------------------------------------------------------
// ETAPA 2: Confirmación de Importación (Escritura en Base de Datos con Transacción)
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['accion_confirmar_importacion'])) {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfAlumnos($token)) {
        notificarError('El token de seguridad ha expirado. Por favor recargue e intente nuevamente.');
        redirigirPRG('ImportarAlumnos.php');
    }

    $idActivo = isset($_SESSION['alumnos_importacion_activa_id']) ? (string) $_SESSION['alumnos_importacion_activa_id'] : '';
    $previa = $idActivo !== '' ? obtenerImportacionTemporalAlumnos($idActivo, $usuarioIdImportacion) : null;
    if ($previa === null) {
        $previa = $_SESSION['alumnos_importacion_confirmacion'] ?? null;
    }
    $tokenConfirmacionEnviado = (string) ($_POST['token_confirmacion'] ?? '');

    if (!$previa || !is_array($previa) || !hash_equals((string) ($previa['token_confirmacion'] ?? ''), $tokenConfirmacionEnviado)) {
        notificarError('La sesión de vista previa expiró o no es válida. Por favor suba el archivo nuevamente.');
        limpiarEstadoImportacionAlumnos($usuarioIdImportacion);
        redirigirPRG('ImportarAlumnos.php');
    }

    $filasValidas = (array) ($previa['filas_validas'] ?? []);
    if (empty($filasValidas)) {
        notificarError('No hay registros válidos para importar.');
        limpiarEstadoImportacionAlumnos($usuarioIdImportacion);
        redirigirPRG('ImportarAlumnos.php');
    }

    $exitosos = 0;
    $omitidosDuplicados = 0;
    $erroresInsercion = [];
    $matriculasInsertadas = [];

    $stmtVerif = $pdo->prepare('SELECT COUNT(*) FROM alumnos WHERE matricula = :mat');
    $stmtInsert = $pdo->prepare('INSERT INTO alumnos (
        matricula, nombre, apellido_paterno, apellido_materno, correo_institucional, telefono,
        semestre_actual, grupo_academico, id_grupo_academico, id_carrera, sede_modalidad, estado, contrasena
    ) VALUES (
        :matricula, :nombre, :apellido_paterno, :apellido_materno, :correo_institucional, :telefono,
        :semestre_actual, :grupo_academico, :id_grupo_academico, :id_carrera, :sede_modalidad, :estado, :contrasena
    )');

    $pdo->beginTransaction();
    try {
        foreach ($filasValidas as $item) {
            $stmtVerif->execute([':mat' => $item['matricula']]);
            if ((int) $stmtVerif->fetchColumn() > 0) {
                $omitidosDuplicados++;
                continue;
            }

            $stmtInsert->execute([
                ':matricula'            => $item['matricula'],
                ':nombre'               => $item['nombre'],
                ':apellido_paterno'     => $item['apellido_paterno'],
                ':apellido_materno'     => $item['apellido_materno'] !== '' ? $item['apellido_materno'] : null,
                ':correo_institucional' => $item['correo_institucional'],
                ':telefono'             => $item['telefono'],
                ':semestre_actual'      => $item['semestre_actual'],
                ':grupo_academico'      => $item['grupo_academico'],
                ':id_grupo_academico'   => !empty($item['id_grupo_academico']) ? (int) $item['id_grupo_academico'] : null,
                ':id_carrera'           => $item['id_carrera'],
                ':sede_modalidad'       => $item['sede_modalidad'],
                ':estado'               => 'Activo',
                ':contrasena'           => '0',
            ]);
            $exitosos++;
            $matriculasInsertadas[] = $item['matricula'];
        }
        if (!$pdo->commit()) {
            throw new RuntimeException('No se pudo confirmar la transacción de alumnos.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[ImportarAlumnos] Error crítico en confirmación: ' . $e->getMessage());
        notificarError('Ocurrió un error inesperado al registrar los alumnos en la base de datos.');
        limpiarEstadoImportacionAlumnos($usuarioIdImportacion);
        redirigirPRG('ImportarAlumnos.php');
    }

    // El resumen de éxito solo debe reflejar filas consultables tras el commit.
    try {
        foreach ($matriculasInsertadas as $matriculaInsertada) {
            $stmtVerif->execute([':mat' => $matriculaInsertada]);
            if ((int) $stmtVerif->fetchColumn() !== 1) {
                throw new RuntimeException('La matrícula importada no está disponible tras confirmar la transacción.');
            }
        }
    } catch (Throwable $e) {
        error_log('[ImportarAlumnos] No se pudo verificar la importación: ' . $e->getMessage());
        notificarError('No fue posible verificar los alumnos guardados. Revise el directorio antes de volver a importar el archivo.');
        limpiarEstadoImportacionAlumnos($usuarioIdImportacion);
        redirigirPRG('ImportarAlumnos.php');
    }

    $nombreArchivo = (string) ($previa['archivo'] ?? 'archivo');
    limpiarEstadoImportacionAlumnos($usuarioIdImportacion);

    if ($exitosos > 0) {
        notificarCreacionExitosa('los registros de', "{$exitosos} alumnos importados");
    } else {
        notificarError('No se insertó ningún registro nuevo porque ya existían en la base de datos.');
    }

    $_SESSION['alumnos_resultado_importacion'] = [
        'archivo'          => $nombreArchivo,
        'filas_procesadas' => count($filasValidas),
        'exitosos'         => $exitosos,
        'duplicados'       => $omitidosDuplicados + (int) ($previa['duplicados_count'] ?? 0),
        'errores'          => (array) ($previa['errores'] ?? []),
    ];

    redirigirPRG('ImportarAlumnos.php');
}

// -----------------------------------------------------------------------------
// ETAPA 1: Carga y análisis del archivo (Generación de Vista Previa sin guardar)
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['accion_importar_alumnos'])) {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfAlumnos($token)) {
        notificarError('El token de seguridad ha expirado o es inválido. Por favor recargue e intente nuevamente.');
        redirigirPRG('ImportarAlumnos.php');
    }

    if (!isset($_FILES['archivo_alumnos'])) {
        notificarError('No se seleccionó ningún archivo para subir.');
        redirigirPRG('ImportarAlumnos.php');
    }

    $valArchivo = validarArchivoSubido($_FILES['archivo_alumnos'], 8388608);
    if (!$valArchivo['valido']) {
        notificarError($valArchivo['error'] ?? 'El archivo subido no es válido.');
        redirigirPRG('ImportarAlumnos.php');
    }

    $nombreOriginal = $valArchivo['nombre'];
    $tmpPath = $valArchivo['ruta'];
    $extension = $valArchivo['extension'];

    // Mapa de carreras existentes para resolución rápida por ID, nombre o abreviatura
    $carrerasBD = obtenerCarreras($pdo, false);
    if (empty($carrerasBD)) {
        notificarError('No existen carreras registradas en el catálogo. Primero registre carreras para poder dar de alta alumnos.');
        redirigirPRG('ImportarAlumnos.php');
    }

    $carreraMap = [];
    $carreraMapNormalizado = [];
    $carreraNombresMap = [];
    foreach ($carrerasBD as $c) {
        $idCarrera = (int) $c['id_carrera'];
        $carreraMap[(string) $idCarrera] = $idCarrera;
        $carreraMap[mb_strtolower(trim($c['nombre_carrera']), 'UTF-8')] = $idCarrera;
        $carreraNombresMap[$idCarrera] = trim($c['nombre_carrera']);

        $nombreNormalizado = normalizarCarreraImportacion((string) $c['nombre_carrera']);
        if (array_key_exists($nombreNormalizado, $carreraMapNormalizado)
            && $carreraMapNormalizado[$nombreNormalizado] !== $idCarrera) {
            $carreraMapNormalizado[$nombreNormalizado] = null;
        } else {
            $carreraMapNormalizado[$nombreNormalizado] = $idCarrera;
        }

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

    $carrerasInfoMap = [];
    foreach ($carrerasBD as $c) {
        $carrerasInfoMap[(int) $c['id_carrera']] = [
            'nombre' => $c['nombre_carrera'] ?? ($c['nombre'] ?? ''),
            'terminacion' => $c['codigo_terminacion'] ?? null
        ];
    }

    $stmtGA = $pdo->query("SELECT id_grupo_academico, id_carrera, semestre, sede, codigo FROM grupos_academicos WHERE estado = 'Activo'");
    $gruposAcademicosMap = [];
    while ($g = $stmtGA->fetch(PDO::FETCH_ASSOC)) {
        $codLimpio = strtoupper((string) preg_replace('/[\s\-]+/', '', (string) $g['codigo']));
        $clave = $g['id_carrera'] . '_' . $g['semestre'] . '_' . $codLimpio;
        $gruposAcademicosMap[$clave] = [
            'id' => (int) $g['id_grupo_academico'],
            'codigo' => (string) $g['codigo'],
            'sede' => (string) $g['sede'],
            'semestre' => (int) $g['semestre'],
            'id_carrera' => (int) $g['id_carrera']
        ];
    }

    $filasRaw = [];
    try {
        $filasRaw = extraerFilasDesdeArchivo($tmpPath, $extension);
    } catch (Throwable $e) {
        error_log('[ImportarAlumnos] Error al procesar archivo: ' . $e->getMessage());
        notificarError('Ocurrió un error al leer el archivo: ' . $e->getMessage());
        redirigirPRG('ImportarAlumnos.php');
        exit;
    }

    if (empty($filasRaw)) {
        notificarError("El archivo '{$nombreOriginal}' está vacío o no contiene filas con datos.");
        redirigirPRG('ImportarAlumnos.php');
    }

    $filasValidas = [];
    $duplicadosBD = [];
    $erroresFilas = [];
    $matriculasVistasEnArchivo = [];
    $primerFilaEvaluada = false;

    $stmtVerif = $pdo->prepare('SELECT COUNT(*) FROM alumnos WHERE matricula = :mat');

    foreach ($filasRaw as $numFila => $fila) {
        // Ignorar filas totalmente vacías
        if (empty(array_filter($fila, static fn($v) => trim((string) $v) !== ''))) {
            continue;
        }

        if (!$primerFilaEvaluada) {
            $primerFilaEvaluada = true;
            if (esEncabezadoImportacionAlumnos($fila)) {
                continue;
            }
        }

        $numLineaReal = $numFila + 1;
        $mat = mb_strtoupper(trim((string) ($fila[0] ?? '')), 'UTF-8');
        $nom = mb_strtoupper(trim((string) ($fila[1] ?? '')), 'UTF-8');
        $apPat = mb_strtoupper(trim((string) ($fila[2] ?? '')), 'UTF-8');
        $apMat = mb_strtoupper(trim((string) ($fila[3] ?? '')), 'UTF-8');

        $tieneColumnaCorreo = count($fila) >= 10 || (isset($fila[4]) && strpos((string) $fila[4], '@') !== false);
        if ($tieneColumnaCorreo) {
            $correo = mb_strtolower(trim((string) ($fila[4] ?? '')), 'UTF-8');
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

        if ($correo === '' && $mat !== '') {
            $correo = strtolower($mat) . '@itsjc.edu.mx';
        }

        $filaErrores = [];

        // Validación de Matrícula
        if ($mat === '') {
            $filaErrores[] = 'Matrícula ausente';
        } elseif (mb_strlen($mat, 'UTF-8') < 3 || mb_strlen($mat, 'UTF-8') > 30) {
            $filaErrores[] = 'Matrícula debe tener entre 3 y 30 caracteres';
        } elseif (!preg_match('/^[A-Z0-9\-_]+$/i', $mat)) {
            $filaErrores[] = 'Matrícula solo debe contener caracteres alfanuméricos y guiones';
        }

        // Duplicados dentro del mismo archivo
        if ($mat !== '') {
            if (isset($matriculasVistasEnArchivo[$mat])) {
                $filaErrores[] = "Matrícula repetida dentro del archivo (ya listada en fila {$matriculasVistasEnArchivo[$mat]})";
            } else {
                $matriculasVistasEnArchivo[$mat] = $numLineaReal;
            }
        }

        // Nombre y Apellidos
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

        // Correo Institucional
        if ($correo === '') {
            $filaErrores[] = 'Correo institucional obligatorio';
        } elseif (mb_strlen($correo, 'UTF-8') > 100) {
            $filaErrores[] = 'Correo institucional excede 100 caracteres';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $filaErrores[] = 'Correo institucional no tiene un formato válido';
        } elseif (!str_ends_with(strtolower($correo), '@itsjc.edu.mx')) {
            $filaErrores[] = 'Correo institucional debe terminar en @itsjc.edu.mx';
        }

        // Teléfono (10 dígitos)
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
        $idCarreraResuelta = $carreraMap[$carreraRaw]
            ?? $carreraMap[$carreraKey]
            ?? $carreraMapNormalizado[normalizarCarreraImportacion($carreraRaw)]
            ?? null;
        if ($idCarreraResuelta === null) {
            $filaErrores[] = "Carrera '{$carreraRaw}' no encontrada en el catálogo";
        }

        // Semestre (entero de 1 a 9)
        $semestre = 1;
        if ($semRaw === '') {
            $filaErrores[] = 'Semestre obligatorio';
        } elseif (!preg_match('/^\d+$/', (string) $semRaw)) {
            $filaErrores[] = 'Semestre debe ser un número entero de 1 a 9';
        } else {
            $semestre = (int) $semRaw;
            if ($semestre < 1 || $semestre > 9) {
                $filaErrores[] = 'Semestre debe ser entre 1 y 9';
            }
        }

        // Normalización y Validación de Grupo Académico
        $idGrupoAcademicoResuelto = null;
        $tipoGrupoValidacion = 'Libre';
        $claveGpo = '';

        if ($gpo === '') {
            $filaErrores[] = 'Grupo académico obligatorio';
        } elseif (mb_strlen($gpo, 'UTF-8') > 30) {
            $filaErrores[] = 'Grupo excede 30 caracteres';
        } else {
            // Normalizar formatos admitidos (ej: 302-A, 302 A, 302 - A, 302A -> 302 - A)
            $gpoNormalizado = $gpo;
            if (preg_match('/^([1-9][0-9]{2})[\s\-]*([A-Za-z])$/', $gpo, $mGpo)) {
                $gpoNormalizado = $mGpo[1] . ' - ' . strtoupper($mGpo[2]);
            }

            $carInfo = $carrerasInfoMap[$idCarreraResuelta] ?? null;
            $terminacionConfirmada = $carInfo['terminacion'] ?? null;

            if (!empty($terminacionConfirmada)) {
                $codLimpio = strtoupper((string) preg_replace('/[\s\-]+/', '', $gpoNormalizado));
                $claveGpo = $idCarreraResuelta . '_' . $semestre . '_' . $codLimpio;

                if (isset($gruposAcademicosMap[$claveGpo])) {
                    $idGrupoAcademicoResuelto = $gruposAcademicosMap[$claveGpo]['id'];
                    $gpo = sprintf('%s - %s', substr($codLimpio, 0, 3), substr($codLimpio, 3, 1));
                    $tipoGrupoValidacion = 'Institucional';
                } else {
                    $carreraNom = $carInfo['nombre'] ?? 'la carrera';
                    $filaErrores[] = "Grupo '{$gpo}' no válido para {$carreraNom} en {$semestre}° semestre (formato oficial esperado: {$semestre}{$terminacionConfirmada} - A/C/E)";
                }
            } else {
                // Carrera sin terminación institucional oficial confirmada (admitir formato libre)
                $gpo = $gpoNormalizado;
                $idGrupoAcademicoResuelto = null;
                $tipoGrupoValidacion = 'Libre';
            }
        }

        // Modalidad (Escolarizado = A, Sayula = C, Matías = E)
        $modalidadNorm = $modalidad;
        if (in_array(strtoupper($modalidad), ['A', 'ESCOLARIZADO', 'CARRANZA'], true)) {
            $modalidadNorm = 'Escolarizado';
        } elseif (in_array(strtoupper($modalidad), ['C', 'SAYULA', 'SAYULA DE ALEMAN', 'SAYULA DE ALEMÁN'], true)) {
            $modalidadNorm = 'Sayula';
        } elseif (in_array(strtoupper($modalidad), ['E', 'MATIAS', 'MATÍAS', 'MATIAS ROMERO', 'MATÍAS ROMERO'], true)) {
            $modalidadNorm = 'Matías';
        } elseif (in_array($modalidad, ['Escolarizado', 'Sayula', 'Matías', 'Matias', 'Sabatino'], true)) {
            $modalidadNorm = ($modalidad === 'Matias') ? 'Matías' : $modalidad;
        } else {
            $filaErrores[] = "Modalidad '{$modalidad}' no válida (debe ser Escolarizado, Sayula o Matías)";
        }
        $modalidad = $modalidadNorm;

        // Comprobar coincidencia entre sede del grupo y modalidad
        if ($tipoGrupoValidacion === 'Institucional' && $claveGpo !== '' && isset($gruposAcademicosMap[$claveGpo])) {
            $mapSedeLetra = ['Escolarizado' => 'A', 'Sayula' => 'C', 'Matías' => 'E'];
            $letraModalidad = $mapSedeLetra[$modalidad] ?? '';
            $sedeGrupo = $gruposAcademicosMap[$claveGpo]['sede'];
            if ($letraModalidad !== '' && $sedeGrupo !== $letraModalidad) {
                $filaErrores[] = "La sede del grupo ({$sedeGrupo}) no coincide con la modalidad de la fila ({$modalidad})";
            }
        }

        if (!empty($filaErrores)) {
            $erroresFilas[] = "Fila {$numLineaReal} (" . ($mat ?: 'S/M') . '): ' . implode(', ', $filaErrores);
            continue;
        }

        // Verificar duplicados en base de datos
        $stmtVerif->execute([':mat' => $mat]);
        if ((int) $stmtVerif->fetchColumn() > 0) {
            $duplicadosBD[] = "Fila {$numLineaReal} ({$mat} - {$nom} {$apPat}): Ya existe en el catálogo";
            continue;
        }

        $filasValidas[] = [
            'fila_numero'          => $numLineaReal,
            'matricula'            => $mat,
            'nombre'               => $nom,
            'apellido_paterno'     => $apPat,
            'apellido_materno'     => $apMat,
            'nombre_completo'      => trim("{$nom} {$apPat} {$apMat}"),
            'correo_institucional' => $correo,
            'telefono'             => $tel,
            'id_carrera'           => $idCarreraResuelta,
            'nombre_carrera'       => $carreraNombresMap[$idCarreraResuelta] ?? 'Carrera #' . $idCarreraResuelta,
            'semestre_actual'      => $semestre,
            'grupo_academico'      => $gpo,
            'id_grupo_academico'   => $idGrupoAcademicoResuelto,
            'tipo_grupo'           => $tipoGrupoValidacion,
            'sede_modalidad'       => $modalidad,
        ];
    }

    $datosPrevia = [
        'token_confirmacion' => bin2hex(random_bytes(16)),
        'archivo'            => $nombreOriginal,
        'filas_validas'      => $filasValidas,
        'duplicados_count'   => count($duplicadosBD),
        'duplicados'         => $duplicadosBD,
        'errores_count'      => count($erroresFilas),
        'errores'            => $erroresFilas,
    ];

    limpiarEstadoImportacionAlumnos($usuarioIdImportacion);
    $nuevoImportacionId = guardarImportacionTemporalAlumnos($usuarioIdImportacion, $datosPrevia);
    if ($nuevoImportacionId !== null) {
        $_SESSION['alumnos_importacion_activa_id'] = $nuevoImportacionId;
    } else {
        $_SESSION['alumnos_importacion_previa'] = $datosPrevia;
        $_SESSION['alumnos_importacion_confirmacion'] = $datosPrevia;
        $_SESSION['alumnos_importacion_previa_pendiente'] = true;
    }

    redirigirPRG('ImportarAlumnos.php');
}

// Recuperar resultado posterior si existe en sesión
$resultadoImportacion = $_SESSION['alumnos_resultado_importacion'] ?? null;
unset($_SESSION['alumnos_resultado_importacion']);

// Recuperar vista previa persistente desde almacenamiento temporal seguro (o fallback de sesión)
$vistaPrevia = null;
if (!empty($_SESSION['alumnos_importacion_activa_id'])) {
    $vistaPrevia = obtenerImportacionTemporalAlumnos((string) $_SESSION['alumnos_importacion_activa_id'], $usuarioIdImportacion);
    if ($vistaPrevia === null) {
        unset($_SESSION['alumnos_importacion_activa_id']);
    }
}
if ($vistaPrevia === null && !empty($_SESSION['alumnos_importacion_previa_pendiente'])) {
    $vistaPrevia = $_SESSION['alumnos_importacion_previa'] ?? null;
}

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
  <link rel="stylesheet" href="../../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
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
    require_once __DIR__ . '/../../menu.php';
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

      <div class="ia-importar-container<?= $vistaPrevia !== null ? ' ia-importar-container--preview' : '' ?>">
        <!-- Breadcrumb -->
        <nav class="ia-breadcrumb" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li><a href="../PanelCoordinador.php">
              <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              </svg>
              Panel Principal
            </a></li>
            <li><span class="ia-breadcrumb-sep" aria-hidden="true">/</span><a href="Index.php">Alumnos</a></li>
            <li><span class="ia-breadcrumb-sep" aria-hidden="true">/</span><span class="ia-breadcrumb-cur" aria-current="page">Importación Masiva</span></li>
          </ol>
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

        <?= renderizarContenedorNotificaciones() ?>

        <!-- ==============================================================
             VISTA PREVIA DE IMPORTACIÓN (ETAPA 1 RESULTADO)
             ============================================================== -->
        <?php if ($vistaPrevia !== null): ?>
          <?php
          $filasValidasPrev = (array) ($vistaPrevia['filas_validas'] ?? []);
          $totalValidas = count($filasValidasPrev);
          $totalOmitidas = (int) ($vistaPrevia['duplicados_count'] ?? 0);
          $totalErrores = (int) ($vistaPrevia['errores_count'] ?? 0);
          $nombreArch = (string) ($vistaPrevia['archivo'] ?? 'archivo');
          ?>
          <section class="ia-card" id="vistaPreviaImportacionAlumnos" style="margin-bottom: 2rem; border-color: #fbcfe8;">
            <header class="ia-card-header" style="border-bottom: 1px solid #fbcfe8; padding-bottom: 1rem;">
              <div class="ia-preview-header-top">
                <span class="ia-card-badge" style="background: #fdf2f8; color: #be185d;">Etapa de Vista Previa</span>
                <button type="submit" form="formCancelarPreviaAlumnos" name="accion_cancelar_previa" class="ia-alert-close-btn" aria-label="Cerrar vista previa" title="Cerrar vista previa">&times;</button>
              </div>
              <h3>Vista Previa de Importación: <?= htmlspecialchars($nombreArch, ENT_QUOTES, 'UTF-8') ?></h3>
              <p>Revise el balance de registros antes de guardar en la base de datos. Ningún dato ha sido insertado aún.</p>
            </header>

            <div class="ia-stats-grid" style="margin: 1.5rem 0;">
              <div class="ia-stat-card success">
                <span class="ia-stat-num"><?= $totalValidas ?></span>
                <span class="ia-stat-lbl">Pendientes de confirmar</span>
              </div>
              <div class="ia-stat-card warning">
                <span class="ia-stat-num"><?= $totalOmitidas ?></span>
                <span class="ia-stat-lbl">Omitidos (Ya existían)</span>
              </div>
              <div class="ia-stat-card error">
                <span class="ia-stat-num"><?= $totalErrores ?></span>
                <span class="ia-stat-lbl">Filas con Errores</span>
              </div>
            </div>

            <div class="ia-actions" style="margin-top: 1.5rem; justify-content: flex-end; gap: 1rem;">
              <form action="ImportarAlumnos.php" method="POST" id="formCancelarPreviaAlumnos" style="display: inline-flex; gap: 1rem;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" name="accion_cancelar_previa" class="ia-btn-secundario">
                  Descartar y subir otro archivo
                </button>
                <?php if ($totalValidas > 0): ?>
                  <input type="hidden" name="token_confirmacion" value="<?= htmlspecialchars((string) ($vistaPrevia['token_confirmacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                  <button type="submit" name="accion_confirmar_importacion" class="ia-btn-submit">
                    Confirmar y guardar <?= $totalValidas ?> alumnos
                  </button>
                <?php endif; ?>
              </form>
            </div>

            <?php if ($totalValidas > 0): ?>
              <div style="margin: 1rem 0;">
                <h4 class="ia-preview-table-title">Registros listos para registrarse (Primeros <?= min(20, $totalValidas) ?> de <?= $totalValidas ?>):</h4>
                <div class="ia-table-wrap ia-preview-table-wrap">
                  <table class="ia-table ia-preview-table">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Matrícula</th>
                        <th>Nombre Completo</th>
                        <th>Correo Institucional</th>
                        <th>Teléfono</th>
                        <th>Carrera</th>
                        <th>Semestre</th>
                        <th>Grupo</th>
                        <th>Modalidad</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach (array_slice($filasValidasPrev, 0, 20) as $fVal): ?>
                        <tr>
                          <td><strong>#<?= (int) $fVal['fila_numero'] ?></strong></td>
                          <td><code><?= htmlspecialchars($fVal['matricula'], ENT_QUOTES, 'UTF-8') ?></code></td>
                          <td><?= htmlspecialchars($fVal['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($fVal['correo_institucional'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($fVal['telefono'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($fVal['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= (int) $fVal['semestre_actual'] ?>°</td>
                          <td>
                            <?= htmlspecialchars($fVal['grupo_academico'], ENT_QUOTES, 'UTF-8') ?>
                            <?php if (($fVal['tipo_grupo'] ?? '') === 'Institucional'): ?>
                              <span style="display: inline-block; font-size: 0.68rem; background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); padding: 1px 6px; border-radius: 4px; margin-left: 4px; font-weight: 600;">Oficial</span>
                            <?php else: ?>
                              <span style="display: inline-block; font-size: 0.68rem; background: rgba(245, 158, 11, 0.2); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.4); padding: 1px 6px; border-radius: 4px; margin-left: 4px; font-weight: 600;">Libre</span>
                            <?php endif; ?>
                          </td>
                          <td><?= htmlspecialchars($fVal['sede_modalidad'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php endif; ?>

            <?php if (!empty($vistaPrevia['errores'])): ?>
              <details class="ia-error-details" style="margin: 1rem 0;">
                <summary style="cursor: pointer; font-weight: 600; color: #991b1b;">
                  Ver detalle de filas con error rechazadas (<?= $totalErrores ?>)
                </summary>
                <ul class="ia-error-list" style="margin-top: 0.5rem;">
                  <?php foreach ($vistaPrevia['errores'] as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                  <?php endforeach; ?>
                </ul>
              </details>
            <?php endif; ?>

          </section>
        <?php endif; ?>

        <!-- Resumen de Importación Previa Exitosa -->
        <?php if ($resultadoImportacion !== null && $vistaPrevia === null): ?>
          <?php
          $exitosos = (int) ($resultadoImportacion['exitosos'] ?? 0);
          $duplicados = (int) ($resultadoImportacion['duplicados'] ?? 0);
          $erroresCount = count((array) ($resultadoImportacion['errores'] ?? []));
          $claseAlerta = ($exitosos > 0 && $erroresCount === 0) ? 'ia-alert-success' : (($exitosos > 0) ? 'ia-alert-warning' : 'ia-alert-error');
          ?>
          <section class="ia-alert <?= $claseAlerta ?>" id="alertaImportacionAlumnos" role="status" aria-live="polite">
            <div class="ia-alert-head">
              <?php if ($exitosos > 0): ?>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                  <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
              <?php else: ?>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
              <?php endif; ?>
              <h3>Resumen de procesamiento: <?= htmlspecialchars((string) $resultadoImportacion['archivo'], ENT_QUOTES, 'UTF-8') ?></h3>
              <button type="button" class="ia-alert-close-btn" data-dismiss-alert aria-label="Cerrar mensaje" title="Cerrar mensaje">&times;</button>
            </div>
            <?php if ($exitosos > 0): ?>
              <p>El archivo fue procesado con éxito. A continuación se detalla el balance de los registros evaluados:</p>
            <?php elseif (($resultadoImportacion['filas_procesadas'] ?? 0) === 0): ?>
              <p>El archivo no contiene filas de alumnos para procesar (únicamente encabezados o celdas vacías). Asegúrese de llenar la plantilla con los datos correspondientes antes de subirla:</p>
            <?php else: ?>
              <p>No se pudo dar de alta a ningún alumno del archivo evaluado. Revise el balance y el detalle de observaciones a continuación:</p>
            <?php endif; ?>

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
        <?php if ($vistaPrevia === null): ?>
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
                accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>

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
            <div class="ia-guide" id="guiaColumnasAlumnos">
              <div class="ia-guide-header">
                <h4>Estructura requerida de columnas en el archivo</h4>
                <div class="ia-template-btns">
                  <a href="ImportarAlumnos.php?plantilla=xlsx" class="ia-btn-template xlsx" title="Descargar plantilla Excel (.xlsx)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                      <polyline points="7 10 12 15 17 10"></polyline>
                      <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    Plantilla Excel (.xlsx)
                  </a>
                  <a href="ImportarAlumnos.php?plantilla=csv" class="ia-btn-template csv" title="Descargar plantilla CSV (.csv)">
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
                      <th>Tipo de Dato / Restricción</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><code>MATRÍCULA</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Alfanumérico único institucional.</td>
                    </tr>
                    <tr>
                      <td><code>NOMBRE</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Nombre(s) del estudiante.</td>
                    </tr>
                    <tr>
                      <td><code>APELLIDO PATERNO</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Primer apellido del estudiante.</td>
                    </tr>
                    <tr>
                      <td><code>APELLIDO MATERNO</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Segundo apellido del estudiante.</td>
                    </tr>
                    <tr>
                      <td><code>CORREO INSTITUCIONAL</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Correo institucional oficial terminado en <code>@itsjc.edu.mx</code>.</td>
                    </tr>
                    <tr>
                      <td><code>TELÉFONO</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Teléfono a 10 dígitos.</td>
                    </tr>
                    <tr>
                      <td><code>CARRERA</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Nombre o sigla institucional (ISC, IGEM, IAGRO, LMVZ, IGFO).</td>
                    </tr>
                    <tr>
                      <td><code>SEMESTRE</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Semestre actual.</td>
                    </tr>
                    <tr>
                      <td><code>GRUPO</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Grupo académico.</td>
                    </tr>
                    <tr>
                      <td><code>MODALIDAD</code></td>
                      <td><span class="ia-badge-req">Obligatorio</span></td>
                      <td>Modalidad académica: <code>Escolarizado</code> o <code>Sabatino</code>.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Botón de Envío -->
            <div class="ia-actions">
              <button type="submit" class="ia-btn-submit" id="btnSubmitImportacion">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="17 8 12 3 7 8"></polyline>
                  <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
                Analizar y Ver Vista Previa
              </button>
            </div>
          </form>
        </section>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <!-- Scripts -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/coordinador/importar_alumnos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/importar_alumnos.js') ?>"></script>
</body>

</html>
