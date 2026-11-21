<?php
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

/**
 * Componente Centralizado de Navegación Pública de Acceso
 * ASISTENCIA QR - Pantallas de Bienvenida, Inicio de Sesión, Matrícula y Activación
 *
 * Uso en cualquier pantalla pública en la raíz del proyecto:
 *   <?php require_once __DIR__ . '/includes/nav_publico.php'; ?>
 *
 * Opcionalmente se puede definir antes del include:
 *   $paginaActivaPublica = 'inicio' | 'login' | 'matricula' | 'activacion';
 *   $urlVolverPublico    = 'index.php' | 'matricula.php';
 *   $labelVolverPublico  = 'Volver a la página principal';
 */

$scriptRutaPublica = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
$scriptActualPublico = basename($scriptRutaPublica);
$dirRaizProyecto = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: dirname(__DIR__));
$dirScriptPublico = dirname($scriptRutaPublica);
$urlBasePublico = ($dirScriptPublico === $dirRaizProyecto || $dirScriptPublico === '.' || $dirScriptPublico === '') ? '' : '../';

if (!isset($paginaActivaPublica) || $paginaActivaPublica === '') {
    if ($scriptActualPublico === 'index.php') {
        $paginaActivaPublica = 'inicio';
    } elseif ($scriptActualPublico === 'login.php') {
        $paginaActivaPublica = 'login';
    } elseif ($scriptActualPublico === 'matricula.php') {
        $paginaActivaPublica = 'matricula';
    } elseif ($scriptActualPublico === 'activar_cuenta.php') {
        $paginaActivaPublica = 'activacion';
    } else {
        $paginaActivaPublica = '';
    }
}

if (!isset($urlVolverPublico)) {
    if ($paginaActivaPublica === 'activacion') {
        $urlVolverPublico = $urlBasePublico . 'matricula.php';
    } elseif ($paginaActivaPublica === 'login' || $paginaActivaPublica === 'matricula') {
        $urlVolverPublico = $urlBasePublico . 'index.php';
    } else {
        $urlVolverPublico = '';
    }
}

if (!isset($labelVolverPublico) || $labelVolverPublico === '') {
    $labelVolverPublico = ($paginaActivaPublica === 'activacion')
        ? 'Volver a la consulta de matrícula'
        : 'Volver a la página principal';
}
?>
<nav class="top-nav-bar public-nav" aria-label="Navegación de acceso">
  <?php if ($urlVolverPublico !== ''): ?>
    <a href="<?= htmlspecialchars($urlVolverPublico, ENT_QUOTES, 'UTF-8') ?>"
       class="btn-back-link"
       aria-label="<?= htmlspecialchars($labelVolverPublico, ENT_QUOTES, 'UTF-8') ?>">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="3" y="3" width="18" height="18" rx="5" ry="5"></rect>
        <line x1="16" y1="12" x2="8" y2="12"></line>
        <polyline points="12 8 8 12 12 16"></polyline>
      </svg>
      <span>Volver</span>
    </a>
  <?php else: ?>
    <span class="public-nav-brand">ACCESO AL SISTEMA</span>
  <?php endif; ?>

  <ul class="public-nav-list">
    <li>
      <a href="<?= htmlspecialchars($urlBasePublico . 'index.php', ENT_QUOTES, 'UTF-8') ?>"
         class="public-nav-link <?= ($paginaActivaPublica === 'inicio') ? 'active' : '' ?>"
         <?= ($paginaActivaPublica === 'inicio') ? 'aria-current="page"' : '' ?>>
        <span>Inicio</span>
      </a>
    </li>
    <li>
      <a href="<?= htmlspecialchars($urlBasePublico . 'login.php', ENT_QUOTES, 'UTF-8') ?>"
         class="public-nav-link <?= ($paginaActivaPublica === 'login') ? 'active' : '' ?>"
         <?= ($paginaActivaPublica === 'login') ? 'aria-current="page"' : '' ?>>
        <span>Iniciar sesión</span>
      </a>
    </li>
    <li>
      <a href="<?= htmlspecialchars($urlBasePublico . 'matricula.php', ENT_QUOTES, 'UTF-8') ?>"
         class="public-nav-link <?= ($paginaActivaPublica === 'matricula' || $paginaActivaPublica === 'activacion') ? 'active' : '' ?>"
         <?= ($paginaActivaPublica === 'matricula' || $paginaActivaPublica === 'activacion') ? 'aria-current="page"' : '' ?>>
        <span><?= ($paginaActivaPublica === 'activacion') ? 'Activación' : 'Matrícula' ?></span>
      </a>
    </li>
  </ul>
</nav>
