<?php
/**
 * Componente Centralizado del Menú Lateral (Sidebar)
 * ASISTENCIA QR - Panel de Coordinación
 * 
 * Centraliza la navegación, el perfil del coordinador, la persistencia
 * de estado expandido/contraído y el soporte para tooltips accesibles.
 */

// 1. Detección del estado colapsado mediante Cookie (Evita parpadeos/FOUC en la carga inicial)
$isSidebarCollapsed = (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true');

// 2. Cálculo seguro y dinámico de rutas relativas
$scriptActual = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
$dirCoordinador = str_replace('\\', '/', realpath(__DIR__) ?: __DIR__);
$dirScript = dirname($scriptActual);

// Determinar si el script que incluye el menú está en la raíz de coordinador/ o en un submódulo
$estaEnRaizCoordinador = ($dirScript === $dirCoordinador);

$urlBaseCoord = $estaEnRaizCoordinador ? '' : '../';
$urlBaseRaiz  = $estaEnRaizCoordinador ? '../' : '../../';

$rutaPanel        = $urlBaseCoord . 'PanelCoordinador.php';
$rutaDocentes     = $urlBaseCoord . 'docentes/AltaDocentes.php';
$rutaAsignaciones = $urlBaseCoord . 'docentes/AltaDocentes.php?tab=asignaciones#asignaciones';
$rutaAlumnos      = $urlBaseCoord . 'alumnos/Index.php';
$rutaCarreras     = $urlBaseCoord . 'carreras/Index.php';
$rutaNiveles      = $urlBaseCoord . 'niveles/Index.php';
$rutaGrupos       = $urlBaseCoord . 'grupos/Index.php';
$rutaPeriodos     = $urlBaseCoord . 'periodos/Index.php';
$rutaLogout       = $urlBaseRaiz . 'config/logout.php';

// 3. Auto-detección de la sección activa si no fue provista explícitamente
if (!isset($seccionActiva) || empty($seccionActiva)) {
    if (strpos($scriptActual, '/docentes/') !== false) {
        $seccionActiva = (isset($_GET['tab']) && $_GET['tab'] === 'asignaciones') ? 'asignaciones' : 'docentes';
    } elseif (strpos($scriptActual, '/asignaciones/') !== false) {
        $seccionActiva = 'asignaciones';
    } elseif (strpos($scriptActual, '/alumnos/') !== false) {
        $seccionActiva = 'alumnos';
    } elseif (strpos($scriptActual, '/carreras/') !== false) {
        $seccionActiva = 'carreras';
    } elseif (strpos($scriptActual, '/niveles/') !== false) {
        $seccionActiva = 'niveles';
    } elseif (strpos($scriptActual, '/grupos/') !== false) {
        $seccionActiva = 'grupos';
    } elseif (strpos($scriptActual, '/periodos/') !== false) {
        $seccionActiva = 'periodos';
    } elseif (basename($scriptActual) === 'PanelCoordinador.php') {
        $seccionActiva = 'inicio';
    } else {
        $seccionActiva = '';
    }
}

// 4. Datos del usuario coordinador con fallbacks robustos
$nombreCoordMostrar = $nombreCoordinador ?? $nombreCompleto ?? ($usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador'));
$inicialesCoordMostrar = $iniciales ?? ($usuarioSesion['iniciales'] ?? strtoupper(substr(trim($nombreCoordMostrar), 0, 2)));

// 5. Clave de almacenamiento de tema por rol y usuario autenticado
$idRolTemaCoord = (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1));
$uidTemaCoord   = (string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'));
$claveTemaCoord = 'asistencia_qr_tema_r' . $idRolTemaCoord . '_u' . rawurlencode($uidTemaCoord);
$rutaModoOscuroJs = $urlBaseRaiz . 'assets/js/compartido/modo_oscuro.js?v=' . (function_exists('obtenerVersionRecurso') ? obtenerVersionRecurso(__DIR__ . '/../assets/js/compartido/modo_oscuro.js') : '1.0');
?>
<!-- Overlay para dispositivos móviles -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ==========================================================================
     Menú Lateral Compartido (Sidebar)
     ========================================================================== -->
<aside class="sidebar <?= $isSidebarCollapsed ? 'collapsed' : '' ?>" id="sidebar" aria-label="Navegación principal del coordinador">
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
        <span>Coordinación de Inglés</span>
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
  <!-- Navegación Principal -->
  <nav class="sidebar-nav" aria-label="Módulos del sistema">
    <div class="nav-section-title">Navegación</div>
    <ul class="nav-list">
      <li class="nav-item <?= ($seccionActiva === 'inicio') ? 'active' : '' ?>">
        <a href="<?= htmlspecialchars($rutaPanel, ENT_QUOTES, 'UTF-8') ?>" class="nav-link-item" data-section="inicio"
          data-tooltip="Panel Principal" <?= ($seccionActiva === 'inicio') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
          <span>Panel Principal</span>
        </a>
      </li>

      <li class="nav-item <?= ($seccionActiva === 'docentes') ? 'active' : '' ?>">
        <a href="<?= htmlspecialchars($rutaDocentes, ENT_QUOTES, 'UTF-8') ?>" class="nav-link-item" data-section="docentes"
          data-tooltip="Gestión de Docentes" <?= ($seccionActiva === 'docentes') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
          </svg>
          <span>Gestión de Docentes</span>
        </a>
      </li>

      <li class="nav-item <?= ($seccionActiva === 'asignaciones') ? 'active' : '' ?>">
        <a href="<?= htmlspecialchars($rutaAsignaciones, ENT_QUOTES, 'UTF-8') ?>" class="nav-link-item" data-section="asignaciones"
          data-tooltip="Asignaciones Académicas" <?= ($seccionActiva === 'asignaciones') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            <path d="M21 21v-2a4 4 0 0 0-3-3.87"></path>
          </svg>
          <span>Asignaciones Académicas</span>
        </a>
      </li>

      <li class="nav-item <?= ($seccionActiva === 'alumnos') ? 'active' : '' ?>">
        <a href="<?= htmlspecialchars($rutaAlumnos, ENT_QUOTES, 'UTF-8') ?>" class="nav-link-item" data-section="alumnos"
          data-tooltip="Alumnos" <?= ($seccionActiva === 'alumnos') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
          </svg>
          <span>Alumnos</span>
        </a>
      </li>

      <li class="nav-item <?= ($seccionActiva === 'carreras') ? 'active' : '' ?>">
        <a href="<?= htmlspecialchars($rutaCarreras, ENT_QUOTES, 'UTF-8') ?>" class="nav-link-item" data-section="carreras"
          data-tooltip="Gestión de Carreras" <?= ($seccionActiva === 'carreras') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
          </svg>
          <span>Gestión de Carreras</span>
        </a>
      </li>

      <li class="nav-item <?= ($seccionActiva === 'niveles') ? 'active' : '' ?>">
        <a href="<?= htmlspecialchars($rutaNiveles, ENT_QUOTES, 'UTF-8') ?>" class="nav-link-item" data-section="niveles"
          data-tooltip="Gestión de Niveles" <?= ($seccionActiva === 'niveles') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
          </svg>
          <span>Gestión de Niveles</span>
        </a>
      </li>

      <li class="nav-item <?= ($seccionActiva === 'grupos') ? 'active' : '' ?>">
        <a href="<?= htmlspecialchars($rutaGrupos, ENT_QUOTES, 'UTF-8') ?>" class="nav-link-item" data-section="grupos"
          data-tooltip="Gestión de Grupos" <?= ($seccionActiva === 'grupos') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
            <rect x="3" y="4" width="18" height="12" rx="2"></rect>
            <line x1="8" y1="10" x2="16" y2="10"></line>
          </svg>
          <span>Gestión de Grupos</span>
        </a>
      </li>

      <li class="nav-item <?= ($seccionActiva === 'periodos') ? 'active' : '' ?>">
        <a href="<?= htmlspecialchars($rutaPeriodos, ENT_QUOTES, 'UTF-8') ?>" class="nav-link-item" data-section="periodos"
          data-tooltip="Periodos Escolares" <?= ($seccionActiva === 'periodos') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          <span>Periodos Escolares</span>
        </a>
      </li>

      <li class="nav-item <?= ($seccionActiva === 'asistencias') ? 'active' : '' ?>">
        <a href="#" class="nav-link-item" data-section="asistencias" data-tooltip="Control de Asistencias"
          <?= ($seccionActiva === 'asistencias') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <polyline points="9 11 12 14 22 4"></polyline>
            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
          </svg>
          <span>Control de Asistencias</span>
          <span class="nav-tag pending">Pendiente</span>
        </a>
      </li>

      <li class="nav-item <?= ($seccionActiva === 'reportes') ? 'active' : '' ?>">
        <a href="#" class="nav-link-item" data-section="reportes" data-tooltip="Reportes y Métricas"
          <?= ($seccionActiva === 'reportes') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="20" x2="18" y2="10"></line>
            <line x1="12" y1="20" x2="12" y2="4"></line>
            <line x1="6" y1="20" x2="6" y2="14"></line>
          </svg>
          <span>Reportes y Métricas</span>
          <span class="nav-tag pending">Pendiente</span>
        </a>
      </li>
    </ul>

    <div class="nav-section-title">Sistema</div>
    <ul class="nav-list">
      <li class="nav-item <?= ($seccionActiva === 'configuracion') ? 'active' : '' ?>">
        <a href="#ajustes-generales" class="nav-link-item" data-section="configuracion" data-tooltip="Ajustes Generales"
          data-open-ajustes="true" aria-haspopup="dialog" aria-controls="modalAjustesGenerales"
          <?= ($seccionActiva === 'configuracion') ? 'aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="3"></circle>
            <path
              d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z">
            </path>
          </svg>
          <span>Ajustes Generales</span>
        </a>
      </li>
    </ul>
  </nav>

  <!-- Pie del Menú con Cerrar Sesión -->
  <div class="sidebar-footer">
    <a href="<?= htmlspecialchars($rutaLogout, ENT_QUOTES, 'UTF-8') ?>" class="logout-link"
      title="Cerrar sesión del sistema" data-tooltip="Cerrar Sesión">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
        <polyline points="16 17 21 12 16 7"></polyline>
        <line x1="21" y1="12" x2="9" y2="12"></line>
      </svg>
      <span>Cerrar Sesión</span>
    </a>
  </div>
</aside>

<!-- Modal Accesible de Ajustes Generales (Preferencia de Tema Claro y Oscuro) -->
<div class="ajustes-modal-backdrop" id="modalAjustesGenerales" role="dialog" aria-modal="true"
  aria-labelledby="tituloModalAjustesGenerales" aria-hidden="true"
  data-storage-key="<?= htmlspecialchars($claveTemaCoord, ENT_QUOTES, 'UTF-8') ?>">
  <div class="ajustes-modal-card">
    <div class="ajustes-modal-header">
      <div class="ajustes-modal-title-wrap">
        <div class="ajustes-modal-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="3"></circle>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
          </svg>
        </div>
        <div>
          <h3 id="tituloModalAjustesGenerales">Ajustes Generales</h3>
          <p>Personaliza la apariencia visual de tu panel de coordinación</p>
        </div>
      </div>
      <button type="button" class="ajustes-modal-close" data-close-ajustes="true" aria-label="Cerrar ajustes generales"
        title="Cerrar ventana">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
          stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <div class="ajustes-modal-body">
      <span class="ajustes-section-label" id="labelGrupoTemaCoord">Apariencia del sistema</span>
      <p class="ajustes-section-desc">
        Elige entre el tema Claro y el tema Oscuro conservando el acento rosa institucional del Coordinador.
      </p>

      <div class="tema-selector-grid" role="radiogroup" aria-labelledby="labelGrupoTemaCoord">
        <!-- Opción 1: Tema Claro -->
        <button type="button" class="tema-option-btn" role="radio" aria-checked="true" data-set-theme="claro">
          <div class="tema-option-top">
            <div class="tema-option-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="5"></circle>
                <line x1="12" y1="1" x2="12" y2="3"></line>
                <line x1="12" y1="21" x2="12" y2="23"></line>
                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                <line x1="1" y1="12" x2="3" y2="12"></line>
                <line x1="21" y1="12" x2="23" y2="12"></line>
                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
              </svg>
            </div>
            <div class="tema-option-check" aria-hidden="true">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>
          </div>
          <div>
            <span class="tema-option-title">Tema Claro</span>
            <span class="tema-option-sub">Predeterminado luminoso con acento rosa</span>
          </div>
        </button>

        <!-- Opción 2: Tema Oscuro -->
        <button type="button" class="tema-option-btn" role="radio" aria-checked="false" data-set-theme="oscuro">
          <div class="tema-option-top">
            <div class="tema-option-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
              </svg>
            </div>
            <div class="tema-option-check" aria-hidden="true">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>
          </div>
          <div>
            <span class="tema-option-title">Tema Oscuro</span>
            <span class="tema-option-sub">Superficies oscuras con acento rosa</span>
          </div>
        </button>
      </div>

      <div class="ajustes-user-note">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
        </svg>
        <span>Esta preferencia se guarda para tu cuenta de Coordinador (<strong><?= htmlspecialchars($nombreCoordMostrar, ENT_QUOTES, 'UTF-8') ?></strong>) en este navegador.</span>
      </div>
    </div>

    <div class="ajustes-modal-footer">
      <button type="button" class="btn-restablecer-tema" id="btnRestablecerTemaClaro">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="1 4 1 10 7 10"></polyline>
          <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
        </svg>
        Restablecer al tema Claro
      </button>
      <button type="button" class="btn-cerrar-ajustes" data-close-ajustes="true">
        Listo
      </button>
    </div>
  </div>
</div>
<script src="<?= htmlspecialchars($rutaModoOscuroJs, ENT_QUOTES, 'UTF-8') ?>"></script>


