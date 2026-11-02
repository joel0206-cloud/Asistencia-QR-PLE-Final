<?php
/**
 * Punto de entrada del Portal Docente - Control de Asistencia QR
 * ASISTENCIA QR - Rediseño Institucional Verde y Blanco
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/notificaciones.php';

$seccionActiva = 'inicio';

// Construcción segura del nombre del docente a mostrar en la interfaz
$partesNombre = array_filter([
    $usuarioSesion['nombre'] ?? '',
    $usuarioSesion['apellido_paterno'] ?? '',
    $usuarioSesion['apellido_materno'] ?? ''
], fn($p) => is_string($p) && trim($p) !== '');

$nombreDocente = !empty($partesNombre) ? implode(' ', $partesNombre) : ($usuarioSesion['nombre_completo'] ?? 'Docente');
$iniciales = $usuarioSesion['iniciales'] ?? 'DC';

// Fecha formateada en español (Zona horaria de México)
$fecha = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
$dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$fechaActual = ucfirst($dias[(int) $fecha->format('w')]) . ', ' . $fecha->format('j') . ' de ' . $meses[(int) $fecha->format('n')] . ' de ' . $fecha->format('Y');

$versionarRecurso = static function (string $rutaFisica): string {
    $marcaTiempo = is_file($rutaFisica) ? filemtime($rutaFisica) : false;
    return $marcaTiempo === false ? '1.0' : (string) $marcaTiempo;
};

$rutaCss = __DIR__ . '/../assets/css/docente/global/panel_docente.css';
$rutaJs  = __DIR__ . '/../assets/js/docente/global/panel_docente.js';

$isSidebarCollapsed = (isset($_COOKIE['asistencia_qr_docente_sidebar_colapsado']) && $_COOKIE['asistencia_qr_docente_sidebar_colapsado'] === 'true');

$resumenItems = [
    ['titulo' => 'Grupos asignados', 'icono' => 'grupos'],
    ['titulo' => 'Asistencias', 'icono' => 'asistencias'],
    ['titulo' => 'Justificaciones', 'icono' => 'justificaciones'],
    ['titulo' => 'Faltas', 'icono' => 'faltas'],
    ['titulo' => 'Total de alumnos', 'icono' => 'alumnos']
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Portal Docente | ASISTENCIA QR</title>
  <meta name="description" content="Portal docente para el control de asistencia y seguimiento académico institucional.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 2)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'docente'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos del Portal con Paleta Verde y Blanca Institucional -->
  <link rel="stylesheet" href="../assets/css/docente/global/panel_docente.css?v=<?= htmlspecialchars($versionarRecurso($rutaCss), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/modo_oscuro.css?v=<?= htmlspecialchars($versionarRecurso(__DIR__ . '/../assets/css/compartido/modo_oscuro.css'), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/validaciones.css?v=<?= htmlspecialchars($versionarRecurso(__DIR__ . '/../assets/css/compartido/validaciones.css'), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/mobile.css?v=<?= htmlspecialchars($versionarRecurso(__DIR__ . '/../assets/css/compartido/mobile.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="preload portal-docente">
  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php require __DIR__ . '/menu.php'; ?>

    <main class="main-content <?= $isSidebarCollapsed ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <!-- ====================================================================
           1. Encabezado Superior (Header)
           ==================================================================== -->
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
            <h1>Inicio</h1>
            <p>Tu espacio académico y de asistencia</p>
          </div>
        </div>

        <div class="header-right">
          <!-- Identidad y Saludo al Docente Autenticado -->
          <div class="header-user-badge" title="Docente en sesión: <?= htmlspecialchars($nombreDocente, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Docente</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreDocente, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>

          <div class="header-date-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span id="currentDate"><?= htmlspecialchars($fechaActual, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
      </header>

      <!-- Contenedor Centralizado de Notificaciones Flash -->
      <?= renderizarContenedorNotificaciones() ?>

      <!-- Cuerpo del Dashboard -->
      <div class="dashboard-body">
        <!-- ====================================================================
             2. Área de Bienvenida
             ==================================================================== -->
        <section class="welcome-card" aria-label="Bienvenida al portal docente">
          <div class="welcome-content">
            <div class="welcome-badge">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
              </svg>
              <span>Portal Docente</span>
            </div>
            <h2>Hola, <?= htmlspecialchars($nombreDocente, ENT_QUOTES, 'UTF-8') ?></h2>
            <p>
              Bienvenido a tu panel docente. Consulta los accesos a tus grupos, registro de asistencias y actividades académicas conforme se encuentren activos en el sistema.
            </p>
          </div>
        </section>

        <!-- ====================================================================
             3. Sección de Resumen: Actividad Académica
             ==================================================================== -->
        <section class="portal-section overview-section" aria-labelledby="resumenTitulo">
          <div class="section-title-box">
            <span class="section-title-tag">Resumen</span>
            <h3 id="resumenTitulo">Actividad académica</h3>
            <p>Los indicadores se mostrarán cuando existan consultas y asignaciones activas en el sistema.</p>
          </div>

          <div class="summary-grid" aria-label="Indicadores de actividad académica">
            <?php foreach ($resumenItems as $item): ?>
              <article class="summary-card" aria-label="<?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?>: Módulo en preparación">
                <div class="summary-card-top">
                  <div class="summary-icon <?= htmlspecialchars($item['icono'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true">
                    <?php if ($item['icono'] === 'grupos'): ?>
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-3-3.87"></path><path d="M9 21v-2a4 4 0 0 1 3-3.87"></path><rect x="3" y="4" width="18" height="12" rx="2"></rect><line x1="8" y1="10" x2="16" y2="10"></line></svg>
                    <?php elseif ($item['icono'] === 'asistencias'): ?>
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                    <?php elseif ($item['icono'] === 'justificaciones'): ?>
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                    <?php elseif ($item['icono'] === 'faltas'): ?>
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <?php else: ?>
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <?php endif; ?>
                  </div>
                  <span class="summary-status-tag">Pendiente</span>
                </div>
                <div class="summary-value-box">
                  <span class="summary-value">--</span>
                </div>
                <h4 class="summary-title"><?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?></h4>
                <p class="summary-note">Disponible al activar módulo</p>
              </article>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- ====================================================================
             5. Sección de Agenda: Próximas Clases
             ==================================================================== -->
        <section class="upcoming-card" aria-labelledby="proximasTitulo">
          <div class="upcoming-content">
            <div class="upcoming-header">
              <div class="upcoming-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                  <line x1="16" y1="2" x2="16" y2="6"></line>
                  <line x1="8" y1="2" x2="8" y2="6"></line>
                  <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
              </div>
              <div class="upcoming-titles">
                <span class="section-title-tag">Agenda</span>
                <h3 id="proximasTitulo">Próximas clases</h3>
              </div>
            </div>
            <p class="upcoming-desc">No hay clases para mostrar hasta que exista una fuente de datos autorizada de asignaciones y horarios.</p>
          </div>
          <div class="upcoming-badge-wrapper">
            <span class="status-badge-pending">
              <span></span> Próximamente
            </span>
          </div>
        </section>
      </div>
    </main>
  </div>

  <!-- Notificación Toast para opciones de menú y módulos en preparación -->
  <div class="action-toast" id="actionToast" role="alert" aria-live="polite">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#20B95A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="16" x2="12" y2="12"></line>
      <line x1="12" y1="8" x2="12.01" y2="8"></line>
    </svg>
    <span class="toast-message">Módulo en preparación</span>
  </div>

  <!-- Scripts del Portal Docente -->
  <script src="../assets/js/compartido/validaciones.js?v=<?= htmlspecialchars($versionarRecurso(__DIR__ . '/../assets/js/compartido/validaciones.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
  <script src="../assets/js/docente/global/panel_docente.js?v=<?= htmlspecialchars($versionarRecurso($rutaJs), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
