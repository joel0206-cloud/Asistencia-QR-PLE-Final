<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/partials/layout_docente_inicio.php
 *
 * Responsabilidad: Apertura del layout compartido para las vistas de escritorio
 * del módulo Docente PLE, integrando el Menú Universal RBAC (/menu.php),
 * la barra superior (.top-header), las migas de pan (.teacher-breadcrumb) y la
 * paleta institucional verde/blanca del sistema principal sin modificar docentes/Cabecera.php.
 *
 * Variables opcionales que la vista puede definir antes de incluir este archivo:
 * @var string                  $seccionActiva   Clave de sección activa en menu_config.php ('ple_cursos' | 'ple_calificaciones')
 * @var string                  $tituloPagina    Título principal en <title> y .top-header
 * @var string                  $subtituloPagina Subtítulo descriptivo en .top-header
 * @var array<int,array<string,string>> $migasDocente Arreglo de breadcrumbs [['texto' => '...', 'url' => '...']]
 * @var array<int,string>       $cssExtrasPle    Rutas relativas de hojas CSS adicionales previas a style_docente.css
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../../includes/auth_docente.php';
require_once __DIR__ . '/../../../includes/notificaciones.php';

$nombreVistaDocente    = (string) ($usuarioSesion['nombre_completo'] ?? 'Docente');
$inicialesVistaDocente = (string) ($usuarioSesion['iniciales'] ?? 'DC');
$numeroVistaDocente    = (string) ($usuarioSesion['numero_docente'] ?? 'docente');

$seccionActiva   = (isset($seccionActiva) && trim((string) $seccionActiva) !== '')
    ? trim((string) $seccionActiva)
    : 'ple_cursos';
$tituloPagina    = (isset($tituloPagina) && trim((string) $tituloPagina) !== '')
    ? trim((string) $tituloPagina)
    : 'Plataforma PLE';
$subtituloPagina = (isset($subtituloPagina) && trim((string) $subtituloPagina) !== '')
    ? trim((string) $subtituloPagina)
    : 'Plataforma de Lenguas Extranjeras';

$sidebarColapsadoDocente = isset($_COOKIE['asistencia_qr_docente_sidebar_colapsado'])
    && $_COOKIE['asistencia_qr_docente_sidebar_colapsado'] === 'true';

$urlBaseAssets = '../../';
$urlRutaInicio = '../../docentes/panel_docente.php';

$rutaFisicaPanelDocenteCss = __DIR__ . '/../../../assets/css/docente/panel_docente.css';
$rutaFisicaMenuCss         = __DIR__ . '/../../../assets/css/compartido/menu.css';
$rutaFisicaModoOscuroCss   = __DIR__ . '/../../../assets/css/compartido/modo_oscuro.css';
$rutaFisicaStyleDocentePle = __DIR__ . '/../../assets/css/style_docente.css';
$rutaFisicaEdificioDocPle  = __DIR__ . '/../../../assets/img/logo/edificio.webp';
$rutaFisicaLogoTecDocPle   = __DIR__ . '/../../../assets/img/logo/logo_tec.webp';

$verEdificioDocPle = obtenerVersionRecurso($rutaFisicaEdificioDocPle);
$verLogoTecDocPle  = obtenerVersionRecurso($rutaFisicaLogoTecDocPle);
$urlEdificioDocPle = $urlBaseAssets . 'assets/img/logo/edificio.webp?v=' . htmlspecialchars((string) $verEdificioDocPle, ENT_QUOTES, 'UTF-8');
$urlLogoTecDocPle  = $urlBaseAssets . 'assets/img/logo/logo_tec.webp?v=' . htmlspecialchars((string) $verLogoTecDocPle, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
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
  <!-- 0. Tipografía institucional Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- 1. Estilos base del Portal Docente -->
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/docente/panel_docente.css?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaFisicaPanelDocenteCss), ENT_QUOTES, 'UTF-8') ?>">
  <!-- 2. Estilos del Menú Universal RBAC -->
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/compartido/menu.css?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaFisicaMenuCss), ENT_QUOTES, 'UTF-8') ?>">
  <!-- 3. Sistema compartido de Modo Oscuro -->
  <link rel="stylesheet" href="<?= $urlBaseAssets ?>assets/css/compartido/modo_oscuro.css?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaFisicaModoOscuroCss), ENT_QUOTES, 'UTF-8') ?>">
  <!-- 4. CSS extra opcionales por vista (ej. Flatpickr local en aula.php) -->
  <?php if (!empty($cssExtrasPle) && is_array($cssExtrasPle)): ?>
    <?php foreach ($cssExtrasPle as $hrefCssExtra): ?>
      <?php if (is_string($hrefCssExtra) && trim($hrefCssExtra) !== ''): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars(trim($hrefCssExtra), ENT_QUOTES, 'UTF-8') ?>">
      <?php endif; ?>
    <?php endforeach; ?>
  <?php endif; ?>
  <!-- 5. Hoja de estilos del módulo Docente PLE (al final para prioridad dentro de .ple-workspace) -->
  <link rel="stylesheet" href="../assets/css/style_docente.css?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaFisicaStyleDocentePle), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="preload portal-docente">
  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php require_once __DIR__ . '/../../../menu.php'; ?>
    <main class="main-content <?= $sidebarColapsadoDocente ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <header class="top-header ple-no-print">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Alternar menú lateral" aria-expanded="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
          </button>
          <div class="header-title-box">
            <h1><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($subtituloPagina, ENT_QUOTES, 'UTF-8') ?></p>
          </div>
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
        <?php if (!empty($migasDocente) && is_array($migasDocente)): ?>
        <nav class="breadcrumb-nav teacher-breadcrumb ple-no-print" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li><a href="<?= htmlspecialchars($urlRutaInicio, ENT_QUOTES, 'UTF-8') ?>" class="breadcrumb-link">Inicio</a></li>
            <?php foreach ($migasDocente as $miga): ?>
              <li>
                <span class="breadcrumb-separator" aria-hidden="true">/</span>
                <?php if (isset($miga['url'])): ?>
                  <a href="<?= htmlspecialchars((string) $miga['url'], ENT_QUOTES, 'UTF-8') ?>" class="breadcrumb-link"><?= htmlspecialchars((string) $miga['texto'], ENT_QUOTES, 'UTF-8') ?></a>
                <?php else: ?>
                  <span class="breadcrumb-current" aria-current="page"><?= htmlspecialchars((string) $miga['texto'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ol>
        </nav>
        <?php endif; ?>
        <div class="ple-workspace">
