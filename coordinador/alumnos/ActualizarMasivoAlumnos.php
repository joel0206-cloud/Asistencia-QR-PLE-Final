<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: ActualizarMasivoAlumnos.php
 * Responsabilidad: Vista y controlador de actualización masiva de alumnos existentes mediante Excel (.xlsx) o CSV (.csv).
 * REGLAS FUNDAMENTALES:
 * 1. Inmutabilidad de la matrícula (es únicamente llave WHERE para localizar al alumno).
 * 2. Cero sentencias INSERT: los alumnos que no existan previamente en la base de datos son rechazados.
 * 3. Proceso seguro en 2 etapas: Análisis con balance de cambios ➔ Confirmación transaccional.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/importador_archivos.php';
require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';
require_once __DIR__ . '/CrudActualizacionMasiva.php';

$nombreCoordinador = trim((string) ($usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador')));
$iniciales = $usuarioSesion['iniciales'] ?? '';
if ($iniciales === '') {
    foreach (explode(' ', $nombreCoordinador) as $p) {
        if ($p !== '') {
            $iniciales .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
            if (mb_strlen($iniciales, 'UTF-8') >= 2) break;
        }
    }
}
if ($iniciales === '') $iniciales = 'CR';

// -----------------------------------------------------------------------------
// Descarga de Plantillas Oficiales o Padrón Vigente
// -----------------------------------------------------------------------------
if (isset($_GET['plantilla'])) {
    $tipoPlantilla = strtolower(trim((string) $_GET['plantilla']));

    if ($tipoPlantilla === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="plantilla_actualizacion_alumnos.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM

        $out = fopen('php://output', 'w');
        if ($out !== false) {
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
                'MODALIDAD',
                'ESTADO'
            ]);
            fclose($out);
        }
        exit;
    }

    if ($tipoPlantilla === 'xlsx') {
        $headers = [
            'MATRÍCULA', 'NOMBRE', 'APELLIDO PATERNO', 'APELLIDO MATERNO',
            'CORREO INSTITUCIONAL', 'TELÉFONO', 'CARRERA', 'SEMESTRE',
            'GRUPO', 'MODALIDAD', 'ESTADO'
        ];
        $anchos = [
            1 => 18, 2 => 24, 3 => 22, 4 => 22, 5 => 32,
            6 => 18, 7 => 36, 8 => 14, 9 => 16, 10 => 18, 11 => 14
        ];

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";
        $sheetXml .= '<dimension ref="A1:K1"/>' . "\n";
        $sheetXml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . "\n";
        $sheetXml .= '<sheetFormatPr defaultRowHeight="20"/>' . "\n";
        $sheetXml .= '<cols>' . "\n";
        foreach ($anchos as $colNum => $w) {
            $sheetXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>' . "\n";
        }
        $sheetXml .= '</cols>' . "\n";
        $sheetXml .= "<sheetData>\n";
        $sheetXml .= '<row r="1" ht="28" customHeight="1">' . "\n";
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'];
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
            . '<numFmts count="1"><numFmt numFmtId="49" formatCode="@"/></numFmts>'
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
            . '<sheets><sheet name="ActualizarAlumnos" sheetId="1" r:id="rId1"/></sheets>'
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
        header('Content-Disposition: attachment; filename="plantilla_actualizacion_alumnos.xlsx"');
        header('Content-Length: ' . strlen($paqueteXlsx));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo $paqueteXlsx;
        exit;
    }
}

// -----------------------------------------------------------------------------
// Descarga del Padrón Actual en Formato Plantilla (Facilita la edición en lote)
// -----------------------------------------------------------------------------
if (isset($_GET['descargar_padron'])) {
    $stmtAlumnos = $pdo->query("SELECT a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno,
                                       a.correo_institucional, a.telefono, c.nombre_carrera,
                                       a.semestre_actual, a.grupo_academico, a.sede_modalidad, a.estado
                                FROM alumnos a
                                LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
                                ORDER BY a.matricula ASC");
    $padron = $stmtAlumnos->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="padron_alumnos_actualizar_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    echo "\xEF\xBB\xBF";

    $out = fopen('php://output', 'w');
    if ($out !== false) {
        fputcsv($out, [
            'MATRÍCULA', 'NOMBRE', 'APELLIDO PATERNO', 'APELLIDO MATERNO',
            'CORREO INSTITUCIONAL', 'TELÉFONO', 'CARRERA', 'SEMESTRE',
            'GRUPO', 'MODALIDAD', 'ESTADO'
        ]);
        foreach ($padron as $alu) {
            fputcsv($out, [
                $alu['matricula'],
                $alu['nombre'],
                $alu['apellido_paterno'],
                $alu['apellido_materno'] ?? '',
                $alu['correo_institucional'],
                $alu['telefono'],
                $alu['nombre_carrera'] ?? '',
                $alu['semestre_actual'],
                $alu['grupo_academico'],
                $alu['sede_modalidad'] ?? 'Escolarizado',
                $alu['estado']
            ]);
        }
        fclose($out);
    }
    exit;
}

// -----------------------------------------------------------------------------
// Cancelación de vista previa
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['accion_cancelar_previa'])) {
    if (!validarCsrfAlumnos((string) ($_POST['csrf_token'] ?? ''))) {
        notificarError('El token de seguridad ha expirado. Por favor recargue e intente nuevamente.');
        redirigirPRG('ActualizarMasivoAlumnos.php');
    }
    unset($_SESSION['alumnos_actualizacion_previa']);
    redirigirPRG('ActualizarMasivoAlumnos.php');
}

// -----------------------------------------------------------------------------
// ETAPA 2: Confirmación de Actualización (Transacción PDO)
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['accion_confirmar_actualizacion'])) {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfAlumnos($token)) {
        notificarError('El token de seguridad ha expirado o es inválido. Por favor recargue e intente nuevamente.');
        redirigirPRG('ActualizarMasivoAlumnos.php');
    }

    $previa = $_SESSION['alumnos_actualizacion_previa'] ?? null;
    $tokenConfirmacionEnviado = (string) ($_POST['token_confirmacion'] ?? '');

    if (!$previa || !is_array($previa) || !hash_equals((string) ($previa['token_confirmacion'] ?? ''), $tokenConfirmacionEnviado)) {
        notificarError('La sesión de vista previa expiró o no es válida. Por favor suba el archivo nuevamente.');
        unset($_SESSION['alumnos_actualizacion_previa']);
        redirigirPRG('ActualizarMasivoAlumnos.php');
    }

    $filasModificadas = (array) ($previa['filas_modificadas'] ?? []);
    if (empty($filasModificadas)) {
        notificarError('No hay registros válidos con cambios para actualizar.');
        unset($_SESSION['alumnos_actualizacion_previa']);
        redirigirPRG('ActualizarMasivoAlumnos.php');
    }

    $res = ejecutarActualizacionMasivaAlumnos($pdo, $filasModificadas);

    unset($_SESSION['alumnos_actualizacion_previa']);

    if ($res['exito'] && $res['actualizados'] > 0) {
        notificarActualizacionExitosa('Alumnos', "los datos de {$res['actualizados']} alumno(s) existentes");
        redirigirPRG('Index.php');
    } else {
        notificarError('No se pudo completar la actualización masiva. Verifique los datos o consulte al administrador.');
        redirigirPRG('ActualizarMasivoAlumnos.php');
    }
}

// -----------------------------------------------------------------------------
// ETAPA 1: Carga y análisis del archivo (Generación de Vista Previa sin guardar)
// -----------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['accion_analizar_archivo'])) {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfAlumnos($token)) {
        notificarError('El token de seguridad ha expirado o es inválido. Por favor recargue e intente nuevamente.');
        redirigirPRG('ActualizarMasivoAlumnos.php');
    }

    if (!isset($_FILES['archivo_alumnos'])) {
        notificarError('No se seleccionó ningún archivo para subir.');
        redirigirPRG('ActualizarMasivoAlumnos.php');
    }

    $valArchivo = validarArchivoSubido($_FILES['archivo_alumnos'], TAMANO_MAX_IMPORTACION_BYTES);
    if (!$valArchivo['valido']) {
        notificarError($valArchivo['error'] ?? 'El archivo subido no es válido.');
        redirigirPRG('ActualizarMasivoAlumnos.php');
    }

    $tmpPath = $valArchivo['ruta'];
    $extension = $valArchivo['extension'];
    $nombreOriginal = $valArchivo['nombre'];

    $filasRaw = [];
    try {
        $filasRaw = extraerFilasDesdeArchivo($tmpPath, $extension);
    } catch (Throwable $e) {
        error_log('[ActualizarMasivoAlumnos] Error leyendo archivo: ' . $e->getMessage());
        notificarError('No fue posible leer el archivo. Asegúrese de que no esté protegido con contraseña ni corrupto.');
        redirigirPRG('ActualizarMasivoAlumnos.php');
        exit;
    }

    if (empty($filasRaw)) {
        notificarError("El archivo '{$nombreOriginal}' está vacío o no contiene filas con datos.");
        redirigirPRG('ActualizarMasivoAlumnos.php');
        exit;
    }

    $analisis = analizarArchivoActualizacionMasiva($pdo, $filasRaw);

    if (!$analisis['exito']) {
        notificarError($analisis['mensaje']);
        redirigirPRG('ActualizarMasivoAlumnos.php');
    }

    $_SESSION['alumnos_actualizacion_previa'] = [
        'token_confirmacion' => bin2hex(random_bytes(24)),
        'archivo'            => $nombreOriginal,
        'fecha'              => date('Y-m-d H:i:s'),
        'filas_modificadas'  => $analisis['filas_modificadas'],
        'filas_sin_cambios'  => $analisis['filas_sin_cambios'],
        'filas_errores'      => $analisis['filas_errores'],
        'resumen'            => $analisis['resumen'],
    ];

    redirigirPRG('ActualizarMasivoAlumnos.php');
}

// Datos de vista previa activa en sesión
$previaActiva = $_SESSION['alumnos_actualizacion_previa'] ?? null;
$csrfToken = obtenerCsrfTokenAlumnos();
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Actualización Masiva de Alumnos | ASISTENCIA QR</title>
  <meta name="description" content="Actualización en lote de información académica y de contacto para alumnos existentes con matrícula inmutable.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos Globales, Importador y Específicos -->
  <link rel="stylesheet" href="../../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/alumnos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/alumnos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/importar_alumnos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/importar_alumnos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <!-- Notificaciones Flash Accesibles -->
  <?= renderizarContenedorNotificaciones() ?>

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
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
            <h1>Actualización Masiva de Alumnos</h1>
            <p>Modificación de datos académicos y de contacto en lote mediante Excel o CSV (Matrícula inmutable)</p>
          </div>
        </div>

        <div class="header-right">
          <div class="header-user-badge" title="Coordinador(a): <?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?>">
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

      <div class="ia-importar-container<?= $previaActiva !== null ? ' ia-importar-container--preview' : '' ?>">
        <!-- Breadcrumbs -->
        <nav class="ia-breadcrumb" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li>
              <a href="../PanelCoordinador.php">
                <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                Panel Principal
              </a>
            </li>
            <li><span class="ia-breadcrumb-sep" aria-hidden="true">/</span><a href="Index.php">Alumnos</a></li>
            <li><span class="ia-breadcrumb-sep" aria-hidden="true">/</span><span class="ia-breadcrumb-cur" aria-current="page">Actualización Masiva</span></li>
          </ol>
        </nav>

        <!-- Cabecera de la Página idéntica a Carga Masiva -->
        <div class="ia-header">
          <div class="ia-header-info">
            <h2>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
              </svg>
              Actualización Masiva de Alumnos
            </h2>
            <p>Actualiza teléfonos, semestres, grupos, correos o carreras de alumnos registrados sin alterar matrículas ni crear duplicados.</p>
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

        <?php if ($previaActiva !== null): ?>
          <!-- ==============================================================
               ETAPA 2 / VISTA PREVIA: BALANCE DE MODIFICACIONES Y CONFIRMACIÓN
               ============================================================== -->
          <?php
          $resumen = $previaActiva['resumen'] ?? [];
          $modificadas = (array) ($previaActiva['filas_modificadas'] ?? []);
          $sinCambios = (array) ($previaActiva['filas_sin_cambios'] ?? []);
          $errores = (array) ($previaActiva['filas_errores'] ?? []);
          $totalModificadas = count($modificadas);
          $totalSinCambios = count($sinCambios);
          $totalErrores = count($errores);
          $tokenConfirmacion = (string) ($previaActiva['token_confirmacion'] ?? '');
          $nombreArch = (string) ($previaActiva['archivo'] ?? 'archivo');
          ?>
          <section class="ia-card" id="vistaPreviaActualizacionAlumnos" style="margin-bottom: 2rem; border-color: #fbcfe8;">
            <header class="ia-card-header" style="border-bottom: 1px solid #fbcfe8; padding-bottom: 1rem;">
              <div class="ia-preview-header-top">
                <span class="ia-card-badge" style="background: #fdf2f8; color: #be185d;">Etapa de Vista Previa &bull; Matrícula Inmutable</span>
                <form action="ActualizarMasivoAlumnos.php" method="POST" style="margin: 0; display: inline;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                  <button type="submit" name="accion_cancelar_previa" class="ia-alert-close-btn" aria-label="Cerrar vista previa" title="Cerrar vista previa">&times;</button>
                </form>
              </div>
              <h3>Vista Previa de Actualización: <?= htmlspecialchars($nombreArch, ENT_QUOTES, 'UTF-8') ?></h3>
              <p>Revise el balance de registros antes de aplicar los cambios en la base de datos. Ningún registro ha sido modificado ni insertado aún.</p>
            </header>

            <div class="ia-stats-grid" style="margin: 1.5rem 0;">
              <div class="ia-stat-card warning">
                <span class="ia-stat-num"><?= $totalModificadas ?></span>
                <span class="ia-stat-lbl">Alumnos a Modificar</span>
              </div>
              <div class="ia-stat-card success">
                <span class="ia-stat-num"><?= $totalSinCambios ?></span>
                <span class="ia-stat-lbl">Sin Modificaciones (Idénticos)</span>
              </div>
              <div class="ia-stat-card error">
                <span class="ia-stat-num"><?= $totalErrores ?></span>
                <span class="ia-stat-lbl">Rechazados / No Encontrados</span>
              </div>
            </div>

            <!-- Botones de Acción de Confirmación -->
            <div class="ia-actions" style="margin-top: 1.5rem; justify-content: flex-end; gap: 1rem;">
              <form action="ActualizarMasivoAlumnos.php" method="POST" style="display: inline-flex; gap: 1rem; width: 100%; justify-content: flex-end;" id="formConfirmarActualizacion">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" name="accion_cancelar_previa" class="ia-btn-secundario">
                  Descartar y subir otro archivo
                </button>
                <?php if ($totalModificadas > 0): ?>
                  <input type="hidden" name="accion_confirmar_actualizacion" value="1">
                  <input type="hidden" name="token_confirmacion" value="<?= htmlspecialchars($tokenConfirmacion, ENT_QUOTES, 'UTF-8') ?>">
                  <button type="submit" class="ia-btn-submit" id="btnEjecutarConfirmacion" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); box-shadow: 0 4px 14px rgba(217, 119, 6, 0.35);">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    Confirmar y actualizar <?= $totalModificadas ?> alumnos
                  </button>
                <?php endif; ?>
              </form>
            </div>

            <!-- TABLA 1: Alumnos listos para actualizar con desglose campo por campo -->
            <?php if ($totalModificadas > 0): ?>
              <div style="margin: 1.5rem 0 1rem;">
                <h4 class="ia-preview-table-title" style="color: #d97706; font-weight: 700;">
                  Alumnos con modificaciones a guardar (<?= $totalModificadas ?>):
                </h4>
                <div class="ia-table-wrap ia-preview-table-wrap">
                  <table class="ia-table ia-preview-table">
                    <thead>
                      <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 14%;">Matrícula (Inmutable)</th>
                        <th style="width: 25%;">Alumno</th>
                        <th style="width: 20%;">Carrera y Grupo</th>
                        <th style="width: 36%;">Cambios Detectados (Anterior ➔ Nuevo)</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($modificadas as $m): ?>
                        <tr>
                          <td><strong>#<?= (int) $m['num_fila'] ?></strong></td>
                          <td><code class="code-matricula-locked">🔒 <?= htmlspecialchars($m['matricula'], ENT_QUOTES, 'UTF-8') ?></code></td>
                          <td><strong><?= htmlspecialchars($m['nombre'] . ' ' . $m['apellido_paterno'] . ' ' . ($m['apellido_materno'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td>
                          <td><?= htmlspecialchars($m['carrera_nombre'], ENT_QUOTES, 'UTF-8') ?><br><small style="color: var(--text-muted);">Sem: <?= $m['semestre_actual'] ?> &bull; <?= htmlspecialchars($m['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></small></td>
                          <td>
                            <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                              <?php foreach ($m['cambios'] as $campo => $det): ?>
                                <div style="font-size: 0.82rem;">
                                  <strong style="text-transform: capitalize; color: var(--text-main);"><?= str_replace('_', ' ', $campo) ?>:</strong>
                                  <span style="text-decoration: line-through; color: #dc2626; opacity: 0.85; margin: 0 0.2rem;"><?= htmlspecialchars((string) $det['anterior'], ENT_QUOTES, 'UTF-8') ?: '(vacío)' ?></span>
                                  <span style="color: var(--text-muted);">➔</span>
                                  <strong style="color: #059669; margin-left: 0.2rem;"><?= htmlspecialchars((string) $det['nuevo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                              <?php endforeach; ?>
                            </div>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php endif; ?>

            <!-- TABLA 2: Registros rechazados / Errores -->
            <?php if (!empty($errores)): ?>
              <div style="margin: 1.5rem 0 1rem;">
                <h4 class="ia-preview-table-title" style="color: #dc2626; font-weight: 700;">
                  Registros rechazados (<?= $totalErrores ?>) &mdash; Omitidos (No se insertarán):
                </h4>
                <div class="ia-table-wrap ia-preview-table-wrap" style="border-color: #fecaca;">
                  <table class="ia-table ia-preview-table">
                    <thead>
                      <tr>
                        <th style="width: 6%;">Fila</th>
                        <th style="width: 15%;">Matrícula</th>
                        <th style="width: 25%;">Nombre / Registro</th>
                        <th style="width: 54%;">Motivo del Rechazo</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($errores as $err): ?>
                        <tr>
                          <td><strong>#<?= (int) $err['num_fila'] ?></strong></td>
                          <td><code class="code-matricula-error"><?= htmlspecialchars($err['matricula'], ENT_QUOTES, 'UTF-8') ?></code></td>
                          <td><?= htmlspecialchars($err['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td style="color: #dc2626; font-weight: 600; font-size: 0.85rem;">
                            <?= htmlspecialchars($err['error'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php endif; ?>

            <!-- TABLA 3: Alumnos existentes sin modificaciones -->
            <?php if (!empty($sinCambios)): ?>
              <div style="margin: 1.5rem 0 1rem;">
                <h4 class="ia-preview-table-title" style="color: #059669; font-weight: 700;">
                  Alumnos existentes sin cambios en los datos (<?= $totalSinCambios ?>):
                </h4>
                <div class="ia-table-wrap ia-preview-table-wrap">
                  <table class="ia-table ia-preview-table">
                    <thead>
                      <tr>
                        <th style="width: 6%;">Fila</th>
                        <th style="width: 15%;">Matrícula</th>
                        <th style="width: 30%;">Alumno</th>
                        <th style="width: 25%;">Carrera / Grupo</th>
                        <th style="width: 24%;">Estado</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($sinCambios as $sc): ?>
                        <tr>
                          <td>#<?= (int) $sc['num_fila'] ?></td>
                          <td><code><?= htmlspecialchars($sc['matricula'], ENT_QUOTES, 'UTF-8') ?></code></td>
                          <td><?= htmlspecialchars($sc['nombre'] . ' ' . $sc['apellido_paterno'] . ' ' . ($sc['apellido_materno'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($sc['carrera_nombre'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($sc['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><span class="ia-badge-opt" style="background: rgba(16, 185, 129, 0.15); color: #059669; font-weight: 700;">Idéntico en BD</span></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php endif; ?>
          </section>

        <?php else: ?>
          <!-- ==============================================================
               ETAPA 1: SUBIDA DEL ARCHIVO Y GUÍA DE ESPECIFICACIONES
               ============================================================== -->
          <section class="ia-card" id="seccionCargaActualizacion">
            <header class="ia-card-header">
              <span class="ia-card-badge">MODALIDAD POR ARCHIVO &bull; MATRÍCULA INMUTABLE</span>
              <h3>Subir listado para actualización de estudiantes</h3>
              <p>Selecciona o arrastra tu archivo CSV o Excel (XLSX). La matrícula se usará únicamente para ubicar al alumno en el sistema; no se insertarán registros nuevos.</p>
            </header>

            <form action="ActualizarMasivoAlumnos.php" method="POST" enctype="multipart/form-data" id="formImportarAlumnos">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="accion_analizar_archivo" value="1">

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
                    <a href="ActualizarMasivoAlumnos.php?plantilla=xlsx" class="ia-btn-template xlsx" title="Descargar plantilla Excel (.xlsx)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                      </svg>
                      Plantilla Excel (.xlsx)
                    </a>
                    <a href="ActualizarMasivoAlumnos.php?plantilla=csv" class="ia-btn-template csv" title="Descargar plantilla CSV (.csv)">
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
                        <td>Nombre o sigla institucional (ISC, IGEM, LMVZ, IGFO, IAGRO).</td>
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
                      <tr>
                        <td><code>ESTADO</code></td>
                        <td><span class="ia-badge-opt">Opcional</span></td>
                        <td>Situación del alumno: <code>Activo</code> o <code>Inactivo</code>.</td>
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

  <!-- Scripts Oficiales -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/coordinador/importar_alumnos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/importar_alumnos.js') ?>"></script>
  <script src="../../assets/js/coordinador/actualizar_masivo_alumnos.js?v=<?= time() ?>"></script>
</body>

</html>
