<?php
/**
 * Pase de Asistencia con Código QR - Portal Estudiantil
 * Archivo: estudiante/asistencia/index.php
 *
 * Permite al alumno activo escanear su código QR institucional
 * desde la cámara de su teléfono o computadora cuando su profesor
 * tiene abierta una sesión de pase de lista en línea.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/ContextoAlumno.php';
require_once __DIR__ . '/ConsultasAsistencia.php';

$contexto = contextoAlumno($pdo);

if ($contexto['estado'] === 'no_autenticado') {
    redirigirLogin();
}

if ($contexto['estado'] !== 'ok') {
    if ($contexto['id_rol'] === 1) {
        header('Location: ../../coordinador/PanelCoordinador.php');
        exit;
    }
    if ($contexto['id_rol'] === 2) {
        header('Location: ../../docentes/panel_docente.php');
        exit;
    }
    redirigirLogin();
}

$matricula = $contexto['matricula'];

// Comprobar que el alumno siga activo en cada carga
$stmtEstado = $pdo->prepare(
    'SELECT a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno, a.estado
       FROM alumnos a
      WHERE a.matricula = :mat
      LIMIT 1'
);
$stmtEstado->execute([':mat' => $matricula]);
$alumnoActual = $stmtEstado->fetch(PDO::FETCH_ASSOC);

if (!$alumnoActual || strtolower((string) $alumnoActual['estado']) !== 'activo') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    session_start();
    notificarError('Tu cuenta de estudiante se encuentra inactiva. Contacta a Coordinación.');
    redirigirLogin();
}

$nombreCompleto = trim(
    $alumnoActual['nombre'] . ' ' .
    $alumnoActual['apellido_paterno'] . ' ' .
    ($alumnoActual['apellido_materno'] ?? '')
);
$inicialesAlumno = strtoupper(mb_substr((string) $alumnoActual['nombre'], 0, 1) . mb_substr((string) $alumnoActual['apellido_paterno'], 0, 1));

// Formateo de fecha institucional en español
$diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$diaNom = $diasSemana[(int) date('w')];
$diaNum = date('j');
$mesNom = $meses[(int) date('n')];
$anio = date('Y');
$fechaHoyEsp = "{$diaNom}, {$diaNum} de {$mesNom} de {$anio}";

$claseActiva = obtenerPaseListaAlumno($pdo, $matricula);
$csrf = tokenCsrfAsistencia();

$idPeriodoFiltro = filter_input(
    INPUT_GET,
    'periodo',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
) ?: null;

$idGrupoFiltro = filter_input(
    INPUT_GET,
    'grupo',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
) ?: null;

$periodosAlumno = obtenerPeriodosAlumno($pdo, $matricula);
$gruposAlumno   = obtenerGruposAlumno($pdo, $matricula);

$idsPeriodosValidos = array_map('intval', array_column($periodosAlumno, 'id_periodo'));
$idsGruposValidos   = array_map('intval', array_column($gruposAlumno, 'id_grupo'));

if ($idPeriodoFiltro !== null && !in_array($idPeriodoFiltro, $idsPeriodosValidos, true)) {
    $idPeriodoFiltro = null;
}

if ($idGrupoFiltro !== null && !in_array($idGrupoFiltro, $idsGruposValidos, true)) {
    $idGrupoFiltro = null;
}

// Periodo por defecto: solo si existe un periodo activo vigente; si no hay y no se eligió filtro manual, métricas en 0
$hoyMexicoAsistencia = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');
$hayPeriodoActivoVigente = false;
if ($idPeriodoFiltro === null && $idGrupoFiltro === null) {
    foreach ($periodosAlumno as $periodo) {
        $fechaFinPer = trim((string) ($periodo['fecha_fin'] ?? ''));
        if (strcasecmp((string) $periodo['estado'], 'Activo') === 0
            && ($fechaFinPer === '' || $fechaFinPer >= $hoyMexicoAsistencia)) {
            $idPeriodoFiltro = (int) $periodo['id_periodo'];
            $hayPeriodoActivoVigente = true;
            break;
        }
    }
}

$seleccionoFiltroManual = isset($_GET['periodo']) || isset($_GET['grupo']);
if ($idPeriodoFiltro === null && $idGrupoFiltro === null && !$hayPeriodoActivoVigente && !$seleccionoFiltroManual) {
    $metricas = [
        'total_sesiones' => 0,
        'asistencias'    => 0,
        'retardos'       => 0,
        'faltas'         => 0,
        'permisos'       => 0,
        'presentes'      => 0,
        'porcentaje'     => 0,
    ];
} else {
    $metricas = obtenerMetricasAlumno($pdo, $matricula, $idPeriodoFiltro, $idGrupoFiltro);
}
$historial = obtenerHistorialAlumno($pdo, $matricula, $idPeriodoFiltro, $idGrupoFiltro, 20);

$seccionActivaAlumno = 'asistencia';

$idSesionSolicitada = filter_input(
    INPUT_GET,
    'id_sesion',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// Solo se usa como pista visual; la sesión vigente la decide la consulta en servidor.
$idSesionDestacada = ($claseActiva !== null
    && $idSesionSolicitada
    && (int) $claseActiva['id_sesion'] === (int) $idSesionSolicitada)
    ? (int) $idSesionSolicitada
    : ($claseActiva !== null ? (int) $claseActiva['id_sesion'] : 0);
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pase de Asistencia QR | Portal Estudiantil</title>
  <script>
    (function () {
      try {
        var key = 'asistencia_qr_tema_r3_u' + encodeURIComponent(<?= json_encode($matricula) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = key;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(key) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../assets/css/estudiante/panel_estudiante.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/estudiante/panel_estudiante.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
  <link rel="stylesheet" href="../../assets/css/estudiante/asistencia.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/estudiante/asistencia.css') ?>">
  <style>
    .scanner-wrapper {
      margin-top: 1.25rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 1rem;
    }
    .video-viewport {
      position: relative;
      width: 100%;
      max-width: 380px;
      aspect-ratio: 4 / 3;
      border-radius: 18px;
      overflow: hidden;
      background: #000000;
      border: 2px solid rgba(16, 185, 129, 0.45);
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
    }
    .video-viewport video {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .scan-reticle {
      position: absolute;
      inset: 18%;
      border: 2px dashed #10b981;
      border-radius: 14px;
      box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.45);
      pointer-events: none;
    }
    .scan-reticle::after {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 2px;
      background: #34d399;
      box-shadow: 0 0 8px #34d399;
      animation: scanLaser 2s infinite ease-in-out;
    }
    @keyframes scanLaser {
      0% { top: 0%; opacity: 0.8; }
      50% { top: 96%; opacity: 1; }
      100% { top: 0%; opacity: 0.8; }
    }
    .btn-camera-toggle {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      min-height: 46px;
      padding: 0.75rem 1.4rem;
      border-radius: 12px;
      background: var(--student-primary, #087a3d);
      color: #ffffff !important;
      font-weight: 700;
      font-size: 0.92rem;
      border: 1px solid var(--student-primary, #087a3d);
      cursor: pointer;
      box-shadow: 0 4px 12px rgba(8, 122, 61, 0.25);
      transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
      width: 100%;
      max-width: 320px;
    }
    .btn-camera-toggle:hover {
      background: var(--student-primary-hover, #066331);
      border-color: var(--student-primary-hover, #066331);
      box-shadow: 0 6px 18px rgba(8, 122, 61, 0.35);
      transform: translateY(-2px);
    }
    .btn-camera-stop {
      background: #fdecec !important;
      border-color: #fecaca !important;
      color: #dc2626 !important;
      box-shadow: none !important;
    }
    .btn-camera-stop:hover {
      background: #fee2e2 !important;
      color: #b91c1c !important;
      transform: translateY(-1px);
    }
    html[data-theme="oscuro"] .btn-camera-stop {
      background: rgba(220, 38, 38, 0.15) !important;
      border-color: #ef4444 !important;
      color: #fca5a5 !important;
    }
    html[data-theme="oscuro"] .btn-camera-stop:hover {
      background: rgba(220, 38, 38, 0.25) !important;
    }
  </style>
</head>

<body class="portal-estudiante">
  <div class="student-portal-wrapper asistencia-container" data-sesion-destacada="<?= (int) $idSesionDestacada ?>">
    <?= renderizarContenedorNotificaciones() ?>

    <!-- Menú de Navegación del Portal Estudiantil -->
    <?php require_once __DIR__ . '/../menu.php'; ?>

    <!-- 1. Banner Institucional con Identidad Institucional -->
    <header class="student-hero-banner" aria-label="Pase de asistencia QR estudiantil">
      <div class="student-hero-bg-image" style="background-image: url('../../assets/img/logo/edificio.webp?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../../assets/img/logo/edificio.webp'), ENT_QUOTES, 'UTF-8') ?>');" aria-hidden="true"></div>

      <div class="student-hero-brand">
        <div class="student-hero-crest" aria-hidden="true">
          <img src="../../assets/img/logo/logo_tec.webp?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../../assets/img/logo/logo_tec.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" width="50" height="50">
        </div>
        <div class="student-hero-headings">
          <h2>Pase de Asistencia QR</h2>
          <p>Registra tu asistencia institucional mediante el escáner de cámara o imagen QR.</p>
        </div>
      </div>

      <div class="student-hero-user">
        <div class="student-hero-avatar" aria-hidden="true">
          <span><?= htmlspecialchars($inicialesAlumno, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="student-hero-user-data">
          <div class="student-hero-name-row">
            <h3 class="student-hero-fullname" title="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></h3>
            <span class="student-matricula-badge"><?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-hero-meta">
            <span><?= htmlspecialchars($fechaHoyEsp, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
      </div>
    </header>

    <!-- 2. Grid Principal: Escáner / Estado y Métricas -->
    <div class="asistencia-grid">
      <section class="asistencia-panel" aria-label="Estado del pase de lista">
        <h2 class="asistencia-panel__titulo">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--student-primary);" aria-hidden="true">
            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
            <circle cx="12" cy="13" r="4"></circle>
          </svg>
          <span>Estado del Pase de Lista</span>
        </h2>

        <?php if ($claseActiva !== null): ?>
          <?php
            $yaRegistrado = !empty($claseActiva['id_asistencia']) && $claseActiva['estado_asistencia'] !== null;
          ?>
          <div class="status-live-banner">
            <span class="pulse-dot" aria-hidden="true"></span>
            <span>Pase de lista abierto en este momento por tu docente</span>
          </div>

          <?php if ($yaRegistrado): ?>
            <div class="registered-success-card asistencia-ok">
              <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(8, 122, 61, 0.15); color: var(--student-primary, #087a3d); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.5rem;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
              </div>
              <h3>¡Asistencia Registrada!</h3>
              <p>Tu asistencia ha sido confirmada satisfactoriamente en el sistema.</p>
              <div style="display: inline-flex; gap: 0.5rem; margin-top: 0.85rem; flex-wrap: wrap; justify-content: center;">
                <span class="registered-badge-ok">
                  Estado: <?= htmlspecialchars((string) $claseActiva['estado_asistencia'], ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="registered-badge-time">
                  Hora: <?= !empty($claseActiva['fecha_hora_escaneo']) ? htmlspecialchars(substr((string) $claseActiva['fecha_hora_escaneo'], 11, 5) . ' hrs', ENT_QUOTES, 'UTF-8') : 'Registrada' ?>
                </span>
              </div>
            </div>
          <?php else: ?>
            <div class="scanner-wrapper">
              <p class="scanner-instruccion">
                Escanea tu credencial o código QR con la cámara de tu dispositivo, o selecciona la imagen de tu QR guardada.
              </p>

              <div class="scanner-camera-actions">
                <button type="button" id="btnIniciarCamara" class="btn-camera-toggle">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>
                  <span>Activar cámara para escanear</span>
                </button>

                <button type="button" id="btnCambiarCamara" class="btn-camera-toggle btn-camera-switch" style="display: none;">
                  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
                  <span>Cambiar cámara</span>
                </button>

                <button type="button" id="btnDetenerCamara" class="btn-camera-toggle btn-camera-stop" style="display: none;">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                  <span>Detener cámara</span>
                </button>
              </div>

              <div id="contenedorSelectorCamara" class="scanner-camera-select-wrap" style="display: none;">
                <label for="selectorCamara">Dispositivo de cámara:</label>
                <select id="selectorCamara" class="scanner-camera-select" aria-label="Seleccionar cámara"></select>
              </div>

              <div class="video-viewport" id="contenedorVideo" style="display: none;">
                <video id="videoScanner" playsinline webkit-playsinline autoplay muted></video>
                <div class="scan-reticle"></div>
              </div>

              <div class="qr-divider" aria-hidden="true"><span>o desde archivo en tu equipo</span></div>

              <div class="qr-upload-zone" id="zonaCargaQR">
                <input type="file" id="inputArchivoQR" accept="image/png,image/jpeg,image/webp,image/gif,image/bmp" hidden>
                <button type="button" id="btnSubirImagenQR" class="btn-qr-file">
                  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                  <span>Seleccionar imagen de mi QR</span>
                </button>
                <span class="qr-upload-hint">Ideal si estás en computadora sin cámara o tienes tu QR guardado <span class="qr-upload-shortcut">(arrastra la imagen o pega con <kbd>Ctrl</kbd>+<kbd>V</kbd>)</span></span>
              </div>

              <div id="mensajeEstadoScanner" role="status" aria-live="polite" style="font-size: 0.88rem; font-weight: 700; text-align: center; min-height: 24px;"></div>

              <!-- Formulario Seguro de Envío de Asistencia -->
              <form action="RegistrarAsistencia.php" method="post" id="formAsistenciaEstudiante">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id_sesion" value="<?= (int) $claseActiva['id_sesion'] ?>">
                <input type="hidden" name="codigo_escaneado" id="inputCodigoEscaneado" value="">
              </form>
            </div>
          <?php endif; ?>

        <?php else: ?>
          <div class="asistencia-empty-state">
            <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <h3>No hay pase de lista activo</h3>
            <p>
              En este momento tu profesor no tiene una sesión de pase de lista abierta para tu grupo. Cuando comience la clase, la cámara se habilitará automáticamente aquí para que registres tu asistencia.
            </p>
            <button type="button" onclick="window.location.reload();" class="btn-asistencia-reload">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
              <span>Actualizar estado</span>
            </button>
          </div>
        <?php endif; ?>
      </section>

      <!-- Panel de Métricas de Asistencia -->
      <section class="asistencia-panel" aria-label="Métricas de asistencia">
        <h2 class="asistencia-panel__titulo">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--student-primary);" aria-hidden="true">
            <line x1="18" y1="20" x2="18" y2="10"></line>
            <line x1="12" y1="20" x2="12" y2="4"></line>
            <line x1="6" y1="20" x2="6" y2="14"></line>
          </svg>
          <span>Mis Métricas de Asistencia</span>
        </h2>

        <div class="asistencia-metricas-grid">
          <div class="asistencia-metrica asistencia-metrica--principal">
            <span class="asistencia-metrica__valor"><?= (int) $metricas['porcentaje'] ?> %</span>
            <span class="asistencia-metrica__etiqueta">Asistencia Efectiva</span>
            <span class="asistencia-metrica__detalle">
              <?= (int) $metricas['presentes'] ?> de <?= (int) $metricas['total_sesiones'] ?> sesiones contabilizadas
            </span>
          </div>

          <div class="asistencia-metrica">
            <span class="asistencia-metrica__valor"><?= (int) $metricas['asistencias'] ?></span>
            <span class="asistencia-metrica__etiqueta">Asistencias</span>
          </div>

          <div class="asistencia-metrica">
            <span class="asistencia-metrica__valor" style="color: #b45309;"><?= (int) $metricas['retardos'] ?></span>
            <span class="asistencia-metrica__etiqueta">Retardos</span>
          </div>

          <div class="asistencia-metrica">
            <span class="asistencia-metrica__valor" style="color: #dc2626;"><?= (int) $metricas['faltas'] ?></span>
            <span class="asistencia-metrica__etiqueta">Faltas</span>
          </div>

          <div class="asistencia-metrica">
            <span class="asistencia-metrica__valor" style="color: #0284c7;"><?= (int) $metricas['permisos'] ?></span>
            <span class="asistencia-metrica__etiqueta">Permisos</span>
          </div>
        </div>

        <p class="asistencia-metricas__nota">
          El porcentaje de asistencia incluye asistencias presenciales, retardos y permisos debidamente justificados.
        </p>
      </section>
    </div>

    <!-- 3. Sección de Historial de Asistencia -->
    <section class="asistencia-historial" aria-label="Historial de asistencia">
      <div class="asistencia-historial__cabecera">
        <h2 class="asistencia-panel__titulo">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--student-primary);" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          <span>Historial de Registros</span>
        </h2>

        <form method="get" action="index.php" class="asistencia-filtros">
          <div class="asistencia-filtros__campo">
            <label for="filtroPeriodo">Periodo:</label>
            <select name="periodo" id="filtroPeriodo">
              <option value="">Todos los periodos</option>
              <?php foreach ($periodosAlumno as $periodo): ?>
                <option value="<?= (int) $periodo['id_periodo'] ?>"
                  <?= $idPeriodoFiltro === (int) $periodo['id_periodo'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars((string) $periodo['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="asistencia-filtros__campo">
            <label for="filtroGrupo">Grupo:</label>
            <select name="grupo" id="filtroGrupo">
              <option value="">Todos los grupos</option>
              <?php foreach ($gruposAlumno as $grupo): ?>
                <?php
                  $nombreGrupoFiltro = trim((string) $grupo['nombre_grupo']);
                  $nivelFiltroGpo    = trim((string) $grupo['nombre_level']);
                  if ($nivelFiltroGpo !== '' && mb_stripos($nombreGrupoFiltro, $nivelFiltroGpo, 0, 'UTF-8') === 0) {
                      $recortadoFiltro = trim(mb_substr($nombreGrupoFiltro, mb_strlen($nivelFiltroGpo, 'UTF-8'), null, 'UTF-8'));
                      if ($recortadoFiltro !== '') {
                          $nombreGrupoFiltro = $recortadoFiltro;
                      }
                  }
                ?>
                <option value="<?= (int) $grupo['id_grupo'] ?>"
                  <?= $idGrupoFiltro === (int) $grupo['id_grupo'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars(
                      'Grupo ' . $nombreGrupoFiltro . ' · ' . $nivelFiltroGpo,
                      ENT_QUOTES,
                      'UTF-8'
                  ) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <button type="submit" class="asistencia-filtros__boton">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 4px;" aria-hidden="true">
              <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
            </svg>
            <span>Filtrar</span>
          </button>
        </form>
      </div>

      <?php if (empty($historial)): ?>
        <p class="asistencia-vacio">
          No hay registros de asistencia para los filtros seleccionados.
        </p>
      <?php else: ?>
        <div class="asistencia-historial-wrap">
          <table class="asistencia-historial-tabla">
            <thead>
              <tr>
                <th scope="col" class="asistencia-historial-col-num">#</th>
                <th scope="col">Fecha</th>
                <th scope="col">Grupo</th>
                <th scope="col">Estado</th>
                <th scope="col">Método</th>
                <th scope="col">Hora</th>
              </tr>
            </thead>
            <tbody>
              <?php $numeroRegistro = count($historial); ?>
              <?php foreach ($historial as $fila): ?>
                <?php
                  $estadoFila = (string) $fila['estado_asistencia'];
                  $claseBadge = match ($estadoFila) {
                      'Asistencia' => 'asistencia',
                      'Retardo'    => 'retardo',
                      'Falta'      => 'falta',
                      'Permiso'    => 'permiso',
                      default      => 'otro',
                  };

                  $fechaHora = (string) $fila['fecha_hora_inicio'];
                  $fechaVisible = strlen($fechaHora) >= 10
                      ? substr($fechaHora, 8, 2) . '/' . substr($fechaHora, 5, 2) . '/' . substr($fechaHora, 0, 4)
                      : '—';

                  $horaVisible = !empty($fila['fecha_hora_escaneo'])
                      ? substr((string) $fila['fecha_hora_escaneo'], 11, 5) . ' hrs'
                      : '—';
                ?>
                <tr>
                  <td class="asistencia-historial-col-num"><?= $numeroRegistro-- ?></td>
                  <td><strong><?= htmlspecialchars($fechaVisible, ENT_QUOTES, 'UTF-8') ?></strong></td>
                  <td><?= htmlspecialchars((string) $fila['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <span class="asistencia-badge asistencia-badge--<?= $claseBadge ?>">
                      <?= htmlspecialchars($estadoFila, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </td>
                  <td><?= htmlspecialchars((string) ($fila['metodo_registro'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars($horaVisible, ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <script>
    window.MATRICULA_ALUMNO_SESION = <?= json_encode((string) $matricula, JSON_UNESCAPED_UNICODE) ?>;
    window.NOMBRE_ALUMNO_SESION = <?= json_encode((string) $nombreCompleto, JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="../../assets/js/compartido/mensajes_efimeros.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/mensajes_efimeros.js') ?>"></script>
  <script src="../../assets/js/estudiante/zxing.min.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/estudiante/zxing.min.js') ?>"></script>
  <script src="../../assets/js/estudiante/jsqr.min.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/estudiante/jsqr.min.js') ?>"></script>
  <script src="../../assets/js/estudiante/lector_qr_alumno.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/estudiante/lector_qr_alumno.js') ?>"></script>
  <script>
    (function () {
      'use strict';
      if (<?= $claseActiva !== null ? 'true' : 'false' ?>) return;

      let temporizador = null;
      let intervalo = 12000;

      function programar(ms) {
        clearTimeout(temporizador);
        if (!document.hidden) temporizador = setTimeout(revisar, ms);
      }

      async function revisar() {
        try {
          const respuesta = await fetch('EstadoPaseLista.php', { cache: 'no-store' });
          const tipo = respuesta.headers.get('content-type') || '';
          if (!tipo.includes('application/json')) return;

          const datos = await respuesta.json();
          intervalo = 12000;

          if (datos && datos.ok === true && datos.activo === true) {
            window.location.reload();
            return;
          }

          programar(12000 + Math.floor(Math.random() * 6000) - 3000);
        } catch (_) {
          intervalo = Math.min(intervalo * 2, 60000);
          programar(intervalo);
        }
      }

      document.addEventListener('visibilitychange', () => {
        if (!document.hidden) revisar();
      });
      window.addEventListener('pagehide', () => clearTimeout(temporizador));

      programar(12000);
    })();
  </script>
</body>

</html>