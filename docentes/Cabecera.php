<?php
require_once __DIR__ . '/../includes/auth_docente.php';
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}
/** @var array<string, string|int> $usuarioSesion */
/** @var string $tituloPagina */
/** @var string $subtituloPagina */
/** @var string $seccionActiva */
$nombreVistaDocente = (string) ($usuarioSesion['nombre_completo'] ?? 'Docente');
$inicialesVistaDocente = (string) ($usuarioSesion['iniciales'] ?? 'DC');
$numeroVistaDocente = (string) ($usuarioSesion['numero_docente'] ?? 'docente');
$rutaCssDocente = __DIR__ . '/../assets/css/docente/panel_docente.css';
$rutaJsDocente = __DIR__ . '/../assets/js/docente/panel_docente.js';
$sidebarColapsadoDocente = isset($_COOKIE['asistencia_qr_docente_sidebar_colapsado'])
    && $_COOKIE['asistencia_qr_docente_sidebar_colapsado'] === 'true';
$dirDocentesCabecera = str_replace('\\', '/', realpath(__DIR__) ?: __DIR__);
$dirScriptCabecera   = dirname(str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? '')));
$estaEnRaizCabecera  = ($dirScriptCabecera === $dirDocentesCabecera);
$urlBaseAssets       = $estaEnRaizCabecera ? '../' : '../../';
$urlRutaInicio       = $estaEnRaizCabecera ? 'panel_docente.php' : '../panel_docente.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?> | Portal Docente</title>
  <script>
    (function () {
      try {
        var key = 'asistencia_qr_tema_r2_u' + encodeURIComponent(<?= json_encode($numeroVistaDocente) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = key;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(key) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/docente/panel_docente.css?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaCssDocente), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/compartido/menu.css?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/menu.css'), ENT_QUOTES, 'UTF-8') ?>">
  <?php if (!empty($cssModuloDocente)): ?>
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/docente/<?= htmlspecialchars(basename($cssModuloDocente), ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars(obtenerVersionRecurso($cssModuloDocente), ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>
  <?php if (!empty($cssCompartidosExtra) && is_array($cssCompartidosExtra)): ?>
    <?php foreach ($cssCompartidosExtra as $rutaCssExtra): ?>
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/compartido/<?= htmlspecialchars(basename($rutaCssExtra), ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaCssExtra), ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
  <?php endif; ?>
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/compartido/modo_oscuro.css?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/modo_oscuro.css'), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/compartido/validaciones.css?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/validaciones.css'), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/compartido/filtros.css?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/filtros.css'), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/compartido/mobile.css?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/mobile.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="preload portal-docente">
  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php require_once __DIR__ . '/../menu.php'; ?>
    <main class="main-content <?= $sidebarColapsadoDocente ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Alternar menú lateral" aria-expanded="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
          </button>
          <div class="header-title-box"><h1><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars($subtituloPagina, ENT_QUOTES, 'UTF-8') ?></p></div>
        </div>
        <div class="header-right">
          <button type="button" class="teacher-theme-btn" id="btnToggleThemeDocente" data-toggle-theme-docente="true" title="Alternar Modo Claro / Oscuro" aria-label="Alternar modo claro u oscuro" aria-pressed="false">
            <span class="theme-icon" id="teacherThemeIcon" aria-hidden="true">☀️</span>
            <span class="theme-text" id="teacherThemeText">Claro</span>
          </button>
          <div class="header-user-badge" title="Docente en sesión: <?= htmlspecialchars($nombreVistaDocente, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar" aria-hidden="true"><span><?= htmlspecialchars($inicialesVistaDocente, ENT_QUOTES, 'UTF-8') ?></span></div>
            <div class="header-user-details"><span class="header-user-role">Docente</span><span class="header-user-name"><?= htmlspecialchars($nombreVistaDocente, ENT_QUOTES, 'UTF-8') ?></span></div>
          </div>
          <div class="header-date-badge"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg><span id="currentDate"></span></div>
        </div>
      </header>
      <?= renderizarContenedorNotificaciones() ?>
      <div class="dashboard-body">
        <?php if (!empty($migasDocente)): ?>
        <nav class="breadcrumb-nav teacher-breadcrumb" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li><a href="<?= htmlspecialchars($urlRutaInicio, ENT_QUOTES, 'UTF-8') ?>" class="breadcrumb-link">Inicio</a></li>
            <?php foreach ($migasDocente as $miga): ?>
              <li>
                <span class="breadcrumb-separator" aria-hidden="true">/</span>
                <?php if (isset($miga['url'])): ?>
                  <a href="<?= htmlspecialchars($miga['url'], ENT_QUOTES, 'UTF-8') ?>" class="breadcrumb-link"><?= htmlspecialchars($miga['texto'], ENT_QUOTES, 'UTF-8') ?></a>
                <?php else: ?>
                  <span class="breadcrumb-current" aria-current="page"><?= htmlspecialchars($miga['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ol>
        </nav>
        <?php endif; ?>
