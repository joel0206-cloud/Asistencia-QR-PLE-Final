<?php
/**
 * Componente Centralizado del Menú Lateral (Sidebar)
 * ASISTENCIA QR - Portal Docente
 *
 * Centraliza la navegación, perfil del docente autenticado, persistencia
 * de estado expandido/contraído y soporte para tooltips accesibles.
 */
declare(strict_types=1);

// 0. Seguridad modular: exige rol 2 (Docente) y sesión activa
require_once __DIR__ . '/../includes/auth_docente.php';

// 1. Detección del estado colapsado mediante Cookie
$isSidebarCollapsed = (isset($_COOKIE['asistencia_qr_docente_sidebar_colapsado']) && $_COOKIE['asistencia_qr_docente_sidebar_colapsado'] === 'true');

// 2. Cálculo seguro y dinámico de rutas relativas
$scriptActual = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
$dirDocentes = str_replace('\\', '/', realpath(__DIR__) ?: __DIR__);
$dirScript = dirname($scriptActual);

$estaEnRaizDocentes = ($dirScript === $dirDocentes);
$urlBaseDocente = $estaEnRaizDocentes ? '' : '../';
$urlBaseRaiz    = $estaEnRaizDocentes ? '../' : '../../';

$rutaPanel  = $urlBaseDocente . 'panel_docente.php';
$rutaLogout = $urlBaseRaiz . 'config/logout.php';

// 3. Auto-detección de la sección activa si no fue provista explícitamente
if (!isset($seccionActiva) || empty($seccionActiva)) {
    if (basename($scriptActual) === 'panel_docente.php') {
        $seccionActiva = 'inicio';
    } else {
        $seccionActiva = 'inicio';
    }
}

// 4. Datos del docente en sesión con fallbacks robustos
$partesNombreMenu = array_filter([
    $usuarioSesion['nombre'] ?? '',
    $usuarioSesion['apellido_paterno'] ?? '',
    $usuarioSesion['apellido_materno'] ?? ''
], fn($p) => is_string($p) && trim($p) !== '');

$nombreDocenteMostrar = !empty($partesNombreMenu) ? implode(' ', $partesNombreMenu) : ($nombreDocente ?? ($usuarioSesion['nombre_completo'] ?? 'Docente'));
$inicialesDocenteMostrar = $iniciales ?? ($usuarioSesion['iniciales'] ?? 'DC');
?>
<!-- Overlay para dispositivos móviles -->
<div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

<!-- Menú Lateral Compartido (Sidebar) -->
<aside class="sidebar <?= $isSidebarCollapsed ? 'collapsed' : '' ?>" id="sidebar" aria-label="Navegación principal del docente">
  <div class="sidebar-header">
    <div class="brand">
      <!-- Botón Cuadriculado para alternar / contraer menú lateral -->
      <button type="button" class="brand-icon-btn" id="collapseSidebarBtn"
        aria-label="<?= $isSidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral' ?>"
        title="<?= $isSidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral' ?>"
        data-tooltip="<?= $isSidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral' ?>"
        aria-expanded="<?= $isSidebarCollapsed ? 'false' : 'true' ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect x="3" y="3" width="7" height="7"></rect>
          <rect x="14" y="3" width="7" height="7"></rect>
          <rect x="14" y="14" width="7" height="7"></rect>
          <rect x="3" y="14" width="7" height="7"></rect>
        </svg>
      </button>
      <div class="brand-text">
        <h2>Asistencia QR</h2>
        <span>Portal Docente</span>
      </div>
    </div>

    <!-- Botón para cerrar drawer en móvil -->
    <button type="button" class="close-sidebar-btn" id="closeSidebarBtn" aria-label="Cerrar menú">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="18" y1="6" x2="6" y2="18"></line>
        <line x1="6" y1="6" x2="18" y2="18"></line>
      </svg>
    </button>
  </div>

  <!-- Perfil del Docente en Sidebar -->
  <div class="teacher-profile">
    <div class="profile-avatar" aria-hidden="true">
      <span><?= htmlspecialchars($inicialesDocenteMostrar, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <div class="profile-info">
      <p class="profile-name" title="<?= htmlspecialchars($nombreDocenteMostrar, ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($nombreDocenteMostrar, ENT_QUOTES, 'UTF-8') ?>
      </p>
      <span class="profile-role">Docente</span>
    </div>
  </div>

  <!-- Navegación Principal -->
  <nav class="sidebar-nav" aria-label="Secciones del Portal Docente">
    <div class="nav-section-title">Mi espacio</div>
    <ul class="nav-list">
      <!-- 1. Inicio -->
      <li class="nav-item <?= ($seccionActiva === 'inicio') ? 'active' : '' ?>">
        <a href="<?= htmlspecialchars($rutaPanel, ENT_QUOTES, 'UTF-8') ?>" class="nav-link-item" data-section="inicio"
          data-tooltip="Inicio" <?= ($seccionActiva === 'inicio') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
          <span>Inicio</span>
        </a>
      </li>

      <!-- 2. Mis grupos -->
      <li class="nav-item <?= ($seccionActiva === 'grupos') ? 'active' : '' ?>">
        <button type="button" class="nav-link-item nav-link-pending" data-section="grupos"
          data-module-name="Mis grupos" data-tooltip="Mis grupos: Próximamente"
          aria-label="Mis grupos. Próximamente disponible.">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
            <rect x="3" y="4" width="18" height="12" rx="2"></rect>
            <line x1="8" y1="10" x2="16" y2="10"></line>
          </svg>
          <span>Mis grupos</span>
          <span class="nav-tag pending">Próximamente</span>
        </button>
      </li>

      <!-- 3. Pasar asistencia -->
      <li class="nav-item <?= ($seccionActiva === 'asistencia') ? 'active' : '' ?>">
        <button type="button" class="nav-link-item nav-link-pending" data-section="asistencia"
          data-module-name="Pasar asistencia" data-tooltip="Pasar asistencia: Próximamente"
          aria-label="Pasar asistencia. Próximamente disponible.">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <polyline points="9 11 12 14 22 4"></polyline>
            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
          </svg>
          <span>Pasar asistencia</span>
          <span class="nav-tag pending">Próximamente</span>
        </button>
      </li>

      <!-- 4. Historial -->
      <li class="nav-item <?= ($seccionActiva === 'historial') ? 'active' : '' ?>">
        <button type="button" class="nav-link-item nav-link-pending" data-section="historial"
          data-module-name="Historial" data-tooltip="Historial: Próximamente"
          aria-label="Historial de asistencias. Próximamente disponible.">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <polyline points="12 6 12 12 16 14"></polyline>
          </svg>
          <span>Historial</span>
          <span class="nav-tag pending">Próximamente</span>
        </button>
      </li>

      <!-- 5. Reportes -->
      <li class="nav-item <?= ($seccionActiva === 'reportes') ? 'active' : '' ?>">
        <button type="button" class="nav-link-item nav-link-pending" data-section="reportes"
          data-module-name="Reportes" data-tooltip="Reportes: Próximamente"
          aria-label="Reportes académicos. Próximamente disponible.">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="20" x2="18" y2="10"></line>
            <line x1="12" y1="20" x2="12" y2="4"></line>
            <line x1="6" y1="20" x2="6" y2="14"></line>
          </svg>
          <span>Reportes</span>
          <span class="nav-tag pending">Próximamente</span>
        </button>
      </li>

      <!-- 6. Perfil -->
      <li class="nav-item <?= ($seccionActiva === 'perfil') ? 'active' : '' ?>">
        <button type="button" class="nav-link-item nav-link-pending" data-section="perfil"
          data-module-name="Perfil docente" data-tooltip="Perfil: Próximamente"
          aria-label="Perfil docente. Próximamente disponible.">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
          </svg>
          <span>Perfil</span>
          <span class="nav-tag pending">Próximamente</span>
        </button>
      </li>
    </ul>
  </nav>

  <!-- Pie del Menú con Cerrar Sesión -->
  <div class="sidebar-footer">
    <a href="<?= htmlspecialchars($rutaLogout, ENT_QUOTES, 'UTF-8') ?>" class="logout-link"
      title="Cerrar sesión del sistema" data-tooltip="Cerrar sesión">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
        <polyline points="16 17 21 12 16 7"></polyline>
        <line x1="21" y1="12" x2="9" y2="12"></line>
      </svg>
      <span>Cerrar sesión</span>
    </a>
  </div>
</aside>
