<?php
/**
 * ASISTENCIA QR - Panel de Control del Coordinador
 * Módulo: Gestión de Niveles
 * Archivo: Index.php
 * Responsabilidad: Orquestador y punto de entrada principal del módulo de niveles.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';

// Módulos especializados de niveles
require_once __DIR__ . '/ConsultasNiveles.php';
require_once __DIR__ . '/CrudNiveles.php';
require_once __DIR__ . '/ExportadorNiveles.php';

// 1. Manejo prioritario de descargas oficiales (XLSX, PDF, CSV) antes de cualquier salida HTML
manejarExportacionesNiveles($pdo);

// Control estricto de caché para páginas administrativas
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// Token CSRF de sesión
$csrfToken = obtenerCsrfTokenNiveles();

// Función auxiliar para construir URL de retorno conservando filtros de búsqueda
$construirUrlRetornoNiveles = function (): string {
    $params = [];
    $busq = trim((string) ($_GET['busqueda'] ?? $_POST['busqueda_actual'] ?? ''));
    $est = trim((string) ($_GET['estado'] ?? $_POST['estado_actual'] ?? ''));
    if ($busq !== '') {
        $params['busqueda'] = $busq;
    }
    if (in_array($est, ['Activo', 'Inactivo'], true)) {
        $params['estado'] = $est;
    }
    return 'Index.php' . (!empty($params) ? '?' . http_build_query($params) : '');
};

// 2. Procesamiento de peticiones POST de escritura con seguridad CSRF y patrón PRG
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $urlRetorno = $construirUrlRetornoNiveles();

    if (isset($_POST['accion_alta_nivel'])) {
        $resultadoAlta = procesarAltaNivel($pdo);
        if ($resultadoAlta['exito']) {
            notificarCreacionExitosa('el nivel', (string) ($_POST['nombre_level'] ?? ''));
        } else {
            notificarError($resultadoAlta['mensaje']);
        }
        redirigirPRG($urlRetorno);
    } elseif (isset($_POST['accion_editar_nivel'])) {
        $resultadoEdicion = procesarEdicionNivel($pdo);
        if ($resultadoEdicion['exito']) {
            notificarActualizacionExitosa('el nivel', (string) ($_POST['nombre_level'] ?? ''));
        } else {
            notificarError($resultadoEdicion['mensaje']);
        }
        redirigirPRG($urlRetorno);
    } elseif (isset($_POST['accion_toggle_estado'])) {
        $resultadoToggle = procesarToggleEstadoNivel($pdo);
        if ($resultadoToggle['exito']) {
            if ($resultadoToggle['accion'] === 'activar') {
                notificarActivacionExitosa('el nivel', $resultadoToggle['nombre']);
            } else {
                notificarDesactivacionExitosa('el nivel', $resultadoToggle['nombre']);
            }
        } else {
            $detalles = !empty($resultadoToggle['titulo']) ? ['titulo' => $resultadoToggle['titulo']] : [];
            notificarError($resultadoToggle['mensaje'], $detalles);
        }
        redirigirPRG($urlRetorno);
    }
}

// 3. Captura y saneamiento de parámetros de búsqueda y filtros en servidor
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
    $filtroEstado = '';
}

// 4. Consulta de registros reales y estadísticas desde MySQL
$niveles = obtenerNiveles($pdo, $busqueda, $filtroEstado);
$stats = obtenerEstadisticasNiveles($pdo);

// Datos del coordinador en sesión
$nombreCompleto = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCompleto, 0, 2));

// Parámetros de URL para los botones de exportación (conservando filtros activos)
$paramsExport = [];
if ($busqueda !== '') {
    $paramsExport['busqueda'] = $busqueda;
}
if ($filtroEstado !== '') {
    $paramsExport['estado'] = $filtroEstado;
}
$queryExportBase = !empty($paramsExport) ? '&' . http_build_query($paramsExport) : '';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Gestión de Niveles | Control de Asistencia QR</title>
  <meta name="description"
    content="Administración, consulta, edición y control de estados de los niveles educativos del programa de inglés.">

  <!-- Estilos del Sistema -->
  <link rel="stylesheet" href="../../assets/css/coordinador/global/panel_coordinador.css">
  <link rel="stylesheet" href="../../assets/css/coordinador/niveles/niveles.css">

  <!-- Restauración inmediata del colapso del menú lateral sin salto visual -->
  <script>
    try {
      if (localStorage.getItem('asistencia_qr_sidebar_collapsed') === 'true' && window.innerWidth > 860) {
        document.addEventListener('DOMContentLoaded', function () {
          document.getElementById('sidebar')?.classList.add('collapsed');
          document.getElementById('mainContent')?.classList.add('sidebar-collapsed');
          const btn = document.getElementById('collapseSidebarBtn');
          if (btn) {
            btn.setAttribute('aria-expanded', 'false');
            btn.setAttribute('aria-label', 'Expandir menú lateral');
            btn.setAttribute('title', 'Expandir menú lateral');
          }
        });
      }
    } catch (e) {}
  </script>
</head>

<body>
  <div class="dashboard-wrapper" id="dashboardWrapper">
    <!-- Overlay para dispositivos móviles -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ==========================================================================
         1. Menú Lateral (Sidebar)
         ========================================================================== -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-header">
        <div class="brand">
          <button type="button" class="brand-icon-btn" id="collapseSidebarBtn" aria-label="Contraer o expandir menú lateral"
            title="Contraer o expandir menú lateral" aria-expanded="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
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

        <button type="button" class="close-sidebar-btn" id="closeSidebarBtn" aria-label="Cerrar menú">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <!-- Perfil del Coordinador -->
      <div class="coordinator-profile" title="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>">
        <div class="profile-avatar">
          <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="profile-info">
          <span class="profile-name"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="profile-role">Coordinador(a)</span>
        </div>
      </div>

      <!-- Navegación Lateral -->
      <nav class="sidebar-nav">
        <div class="nav-section-title">Menú Principal</div>
        <ul class="nav-list">
          <li class="nav-item">
            <a href="../PanelCoordinador.php" class="nav-link-item" data-tooltip="Panel Principal">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="9"></rect>
                <rect x="14" y="3" width="7" height="5"></rect>
                <rect x="14" y="12" width="7" height="9"></rect>
                <rect x="3" y="16" width="7" height="5"></rect>
              </svg>
              <span>Panel Principal</span>
            </a>
          </li>

          <li class="nav-item">
            <a href="../docentes/AltaDocentes.php" class="nav-link-item" data-tooltip="Gestión de Docentes">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
              <span>Gestión de Docentes</span>
            </a>
          </li>

          <!-- Módulo Actual Activo -->
          <li class="nav-item active">
            <a href="Index.php" class="nav-link-item" data-tooltip="Gestión de Niveles" aria-current="page">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
              </svg>
              <span>Gestión de Niveles</span>
            </a>
          </li>

          <li class="nav-item">
            <a href="../grupos/Index.php" class="nav-link-item" data-tooltip="Gestión de Grupos">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                <line x1="8" y1="10" x2="16" y2="10"></line>
              </svg>
              <span>Gestión de Grupos</span>
            </a>
          </li>

          <li class="nav-item">
            <a href="#" class="nav-link-item" data-tooltip="Control de Asistencias">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <polyline points="9 11 12 14 22 4"></polyline>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
              </svg>
              <span>Control de Asistencias</span>
              <span class="nav-tag pending">Pendiente</span>
            </a>
          </li>

          <li class="nav-item">
            <a href="#" class="nav-link-item" data-tooltip="Reportes y Métricas">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <line x1="18" y1="20" x2="18" y2="10"></line>
                <line x1="12" y1="20" x2="12" y2="4"></line>
                <line x1="6" y1="20" x2="6" y2="14"></line>
              </svg>
              <span>Reportes y Métricas</span>
              <span class="nav-tag pending">Pendiente</span>
            </a>
          </li>
        </ul>
      </nav>

      <!-- Pie del Menú con Cerrar Sesión -->
      <div class="sidebar-footer">
        <a href="../../config/logout.php" class="logout-link" title="Cerrar sesión del sistema" data-tooltip="Cerrar Sesión">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          <span>Cerrar Sesión</span>
        </a>
      </div>
    </aside>

    <!-- ==========================================================================
         2. Contenedor Principal (Main Content)
         ========================================================================== -->
    <main class="main-content" id="mainContent">
      <!-- Encabezado Superior -->
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Alternar menú lateral"
            title="Alternar menú lateral">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <div class="header-title-box">
            <h1>Gestión de Niveles de Inglés</h1>
            <p>Consulta, edición y administración de catálogo de niveles académicos</p>
          </div>
        </div>

        <div class="header-right">
          <div class="header-user-badge" title="Coordinador: <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar">
              <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Coordinador(a)</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>

          <!-- Fecha Dinámica -->
          <div class="header-date-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span id="currentDate">--</span>
          </div>
        </div>
      </header>

      <!-- Cuerpo del Módulo -->
      <div class="niveles-container">

        <!-- Ruta de Navegación (Breadcrumb accesible) para retorno rápido al Panel -->
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <a href="../PanelCoordinador.php" class="breadcrumb-link" title="Regresar al Panel Principal del Coordinador">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span>Panel Principal</span>
          </a>
          <span class="breadcrumb-separator" aria-hidden="true">/</span>
          <span class="breadcrumb-current" aria-current="page">Gestión de Niveles</span>
        </nav>



        <!-- Tarjetas Resumen de Métricas -->
        <div class="stats-grid">
          <div class="stat-chip">
            <div class="stat-chip-icon primary">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Total de Niveles</span>
              <span class="stat-chip-value"><?= number_format($stats['total']) ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon success">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Niveles Activos</span>
              <span class="stat-chip-value"><?= number_format($stats['activos']) ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon muted">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Niveles Inactivos</span>
              <span class="stat-chip-value"><?= number_format($stats['inactivos']) ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon info">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Con Grupos</span>
              <span class="stat-chip-value"><?= number_format($stats['con_grupos']) ?></span>
            </div>
          </div>
        </div>

        <!-- Barra de Herramientas: Búsqueda, Filtros y Acciones -->
        <div class="toolbar-card">
          <form method="GET" action="Index.php" class="toolbar-form" id="filterForm">
            <div class="toolbar-filters">
              <!-- Búsqueda por código -->
              <div class="search-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="busqueda" id="searchNivelInput" class="search-input"
                  placeholder="Buscar por código (ej. A1-1)..."
                  value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                  autocomplete="off">
              </div>

              <!-- Filtro por Estado -->
              <select name="estado" id="filterEstadoSelect" class="filter-select" onchange="this.form.submit()">
                <option value="" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos los estados</option>
                <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Solo Activos</option>
                <option value="Inactivo" <?= $filtroEstado === 'Inactivo' ? 'selected' : '' ?>>Solo Inactivos</option>
              </select>

              <?php if ($busqueda !== '' || $filtroEstado !== ''): ?>
                <a href="Index.php" class="btn-filter-reset" title="Restablecer filtros">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                  </svg>
                  Limpiar filtros
                </a>
              <?php endif; ?>
            </div>

            <!-- Acciones: Exportaciones Reales y Nuevo Nivel -->
            <div class="toolbar-actions">
              <!-- Grupo de Botones de Exportación Oficial -->
              <div class="export-btn-group" title="Exportar catálogo respetando filtros actuales">
                <a href="Index.php?exportar=xlsx<?= $queryExportBase ?>" class="btn-export excel" title="Descargar en Excel XLSX nativo">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="9" y1="3" x2="9" y2="21"></line>
                    <line x1="15" y1="3" x2="15" y2="21"></line>
                    <line x1="3" y1="9" x2="21" y2="9"></line>
                    <line x1="3" y1="15" x2="21" y2="15"></line>
                  </svg>
                  Excel
                </a>
                <a href="Index.php?exportar=pdf<?= $queryExportBase ?>" class="btn-export pdf" title="Descargar en PDF para impresión">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                  </svg>
                  PDF
                </a>
                <a href="Index.php?exportar=csv<?= $queryExportBase ?>" class="btn-export csv" title="Descargar en CSV con UTF-8">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                  </svg>
                  CSV
                </a>
              </div>

              <!-- Botón Primario para Registrar Nivel -->
              <button type="button" class="btn-primary-action" id="btnOpenNewModal">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                  <line x1="12" y1="5" x2="12" y2="19"></line>
                  <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Nuevo Nivel
              </button>
            </div>
          </form>
        </div>

        <!-- Tarjeta de la Tabla de Niveles -->
        <div class="table-card">
          <div class="table-responsive">
            <table class="niveles-table" id="nivelesTable">
              <thead>
                <tr>
                  <th style="width: 80px;">ID</th>
                  <th>Código de Nivel</th>
                  <th style="width: 140px;">Estado</th>
                  <th style="width: 180px;">Grupos Vinculados</th>
                  <th style="width: 210px; text-align: right;">Acciones</th>
                </tr>
              </thead>
              <tbody id="nivelesTableBody">
                <?php if (empty($niveles)): ?>
                  <tr>
                    <td colspan="5" class="empty-state">
                      <div class="empty-state-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <circle cx="11" cy="11" r="8"></circle>
                          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                      </div>
                      <h3>No se encontraron niveles registrados</h3>
                      <p>Intente modificar el criterio de búsqueda o limpiar los filtros seleccionados.</p>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($niveles as $niv): ?>
                    <?php
                      $id = (int) $niv['id_nivel'];
                      $codigo = htmlspecialchars((string) $niv['nombre_level'], ENT_QUOTES, 'UTF-8');
                      $estado = (string) $niv['estado'];
                      $esActivo = ($estado === 'Activo');
                      $totalG = (int) ($niv['total_grupos'] ?? 0);
                      $activosG = (int) ($niv['grupos_activos'] ?? 0);
                    ?>
                    <tr data-id="<?= $id ?>" data-codigo="<?= $codigo ?>" data-estado="<?= $estado ?>">
                      <td class="level-id-cell">#<?= $id ?></td>
                      <td>
                        <span class="level-code-badge"><?= $codigo ?></span>
                      </td>
                      <td>
                        <span class="status-badge <?= $esActivo ? 'activo' : 'inactivo' ?>">
                          <span class="status-dot"></span>
                          <?= $esActivo ? 'Activo' : 'Inactivo' ?>
                        </span>
                      </td>
                      <td>
                        <span class="groups-pill <?= $totalG > 0 ? 'has-groups' : '' ?>" title="<?= $activosG ?> grupo(s) activo(s)">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                          </svg>
                          <?= $totalG ?> grupo<?= $totalG === 1 ? '' : 's' ?>
                        </span>
                      </td>
                      <td>
                        <div class="actions-cell" style="justify-content: flex-end;">
                          <!-- Botón Editar (Abre Modal) -->
                          <button type="button" class="btn-table-action edit btn-edit-nivel"
                            data-id="<?= $id ?>" data-codigo="<?= $codigo ?>"
                            title="Editar código del nivel <?= $codigo ?>"
                            aria-label="Editar nivel <?= $codigo ?>">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                            <span>Editar</span>
                          </button>

                          <!-- Botón Activar / Desactivar (Abre Modal de Confirmación) -->
                          <?php if ($esActivo): ?>
                            <button type="button"
                              class="btn-table-action toggle-deactivate btn-toggle-estado-nivel"
                              data-id="<?= $id ?>" data-codigo="<?= $codigo ?>"
                              data-estado="<?= $estado ?>" data-grupos="<?= $totalG ?>"
                              title="Desactivar nivel <?= $codigo ?>"
                              aria-label="Desactivar nivel <?= $codigo ?>">
                              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                              </svg>
                              <span>Desactivar</span>
                            </button>
                          <?php else: ?>
                            <button type="button"
                              class="btn-table-action toggle-activate btn-toggle-estado-nivel"
                              data-id="<?= $id ?>" data-codigo="<?= $codigo ?>"
                              data-estado="<?= $estado ?>" data-grupos="<?= $totalG ?>"
                              title="Activar nivel <?= $codigo ?>"
                              aria-label="Activar nivel <?= $codigo ?>">
                              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                              </svg>
                              <span>Activar</span>
                            </button>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pie de la Tabla con Contador de Registros -->
          <div class="table-footer">
            <span>
              Mostrando <strong id="visibleRecordsCount"><?= count($niveles) ?></strong> de <?= number_format($stats['total']) ?> nivel<?= $stats['total'] === 1 ? '' : 'es' ?> en catálogo
            </span>
            <span>ASISTENCIA QR &bull; Programa de Inglés</span>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- ==========================================================================
       3. Modal Accesible de Alta y Edición de Nivel
       ========================================================================== -->
  <div class="modal-overlay" id="nivelModal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <h3>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
          </svg>
          <span id="modalTitleText">Registrar Nuevo Nivel</span>
        </h3>
        <button type="button" class="modal-close-btn" id="btnCloseModal" aria-label="Cerrar modal">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <form method="POST" action="Index.php" id="nivelModalForm">
        <!-- Token CSRF Obligatorio -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="id_nivel" id="modalIdNivel" value="">
        <input type="hidden" name="accion_alta_nivel" id="modalActionInput" value="1">

        <div class="modal-body">
          <div class="form-group">
            <label for="modalNombreLevel">
              Código del Nivel <span class="required">*</span>
            </label>
            <input type="text" name="nombre_level" id="modalNombreLevel" class="modal-input"
              maxlength="10" placeholder="Ej. A1-1, B2" required autocomplete="off">
            <div class="input-hint">
              <span>Máximo 10 caracteres alfanuméricos</span>
              <span id="charCount">0 / 10</span>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-secondary" id="btnCancelModal">Cancelar</button>
          <button type="submit" class="btn-primary-action">Guardar Nivel</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==========================================================================
       4. Modal Accesible: Confirmar Activación / Desactivación de Nivel
       ========================================================================== -->
  <div class="modal-backdrop" id="modalConfirmarEstadoNivel" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfirmarNivel">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="tituloModalConfirmarNivel">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #dc2626;">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          Confirmar Cambio de Estado
        </h3>
        <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <form action="Index.php" method="POST" id="formConfirmarEstadoNivel">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="accion_toggle_estado" value="1">
        <input type="hidden" name="id_nivel" id="confirmarIdNivel" value="">

        <div class="modal-body">
          <p id="confirmarTextoEstadoNivel" style="font-size: 0.95rem; line-height: 1.5; color: var(--text-main, #262626);">
            ¿Está seguro de que desea cambiar el estado de este nivel?
          </p>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
          <button type="submit" class="btn-danger" id="btnSubmitCambioEstadoNivel">Confirmar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Contenedor Universal de Mensajes Emergentes Flotantes (Toasts - Consumo PRG) -->
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Scripts del Módulo y Control Global del Panel -->
  <script src="../../assets/js/coordinador/global/panel_coordinador.js"></script>
  <script src="../../assets/js/coordinador/niveles/niveles.js"></script>
</body>

</html>
