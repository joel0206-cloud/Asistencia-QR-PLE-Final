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
require_once __DIR__ . '/../../includes/paginacion.php';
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

// 3. Captura y saneamiento de parámetros de búsqueda y filtros en servidor
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
$filtroGrupos = trim((string) ($_GET['grupos'] ?? ''));
if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
    $filtroEstado = '';
}
if (!in_array($filtroGrupos, ['con_grupos', 'sin_grupos'], true)) {
    $filtroGrupos = '';
}

// 4. Consulta de registros reales y estadísticas desde MySQL con paginación
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$totalNivelesFiltrados = contarNiveles($pdo, $busqueda, $filtroEstado, $filtroGrupos);
$paginacionNiv = calcularParametrosPaginacion($totalNivelesFiltrados, $pagina, 15);
$niveles = obtenerNiveles($pdo, $busqueda, $filtroEstado, $paginacionNiv['por_pagina'], $paginacionNiv['desplazamiento'], $filtroGrupos);
$stats = obtenerEstadisticasNiveles($pdo);

$paramsFiltroNiv = [];
if ($busqueda !== '') {
    $paramsFiltroNiv['busqueda'] = $busqueda;
}
if ($filtroEstado !== '') {
    $paramsFiltroNiv['estado'] = $filtroEstado;
}
if ($filtroGrupos !== '') {
    $paramsFiltroNiv['grupos'] = $filtroGrupos;
}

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
if ($filtroGrupos !== '') {
    $paramsExport['grupos'] = $filtroGrupos;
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
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos del Sistema -->
  <link rel="stylesheet" href="../../assets/css/coordinador/global/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/global/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/niveles.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/niveles.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'niveles';
    require_once __DIR__ . '/../../menu.php';
    ?>

    <!-- ==========================================================================
         2. Contenedor Principal (Main Content)
         ========================================================================== -->
    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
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
          <ol class="breadcrumb-list">
            <li><a href="../PanelCoordinador.php" class="breadcrumb-link" title="Regresar al Panel Principal del Coordinador">
            <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span>Panel Principal</span>
          </a></li>
            <li><span class="breadcrumb-separator" aria-hidden="true">/</span><span class="breadcrumb-current" aria-current="page">Gestión de Niveles</span></li>
          </ol>
        </nav>

        <!-- Cabecera del Módulo con Acción Principal -->
        <div class="module-header">
          <div class="module-title">
            <h2>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
              </svg>
              Directorio de Niveles Académicos
            </h2>
            <p>Consulte, registre y administre el catálogo de niveles del programa de inglés.</p>
          </div>

          <button type="button" class="btn-primary-action" id="btnOpenNewModal">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="16"></line>
              <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
            Nuevo Nivel
          </button>
        </div>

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

          <div class="stat-chip stat-chip-inactive">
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
        <div class="toolbar-card filter-toolbar">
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

              <!-- Filtro por Grupos Vinculados -->
              <select name="grupos" id="filterGruposSelect" class="filter-select" aria-label="Filtrar por grupos vinculados">
                <option value="" <?= $filtroGrupos === '' ? 'selected' : '' ?>>Todos los Grupos</option>
                <option value="con_grupos" <?= $filtroGrupos === 'con_grupos' ? 'selected' : '' ?>>Con grupos</option>
                <option value="sin_grupos" <?= $filtroGrupos === 'sin_grupos' ? 'selected' : '' ?>>Sin grupos</option>
              </select>

              <!-- Filtro por Estado -->
              <select name="estado" id="filterEstadoSelect" class="filter-select" aria-label="Filtrar por estado">
                <option value="" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos los estados</option>
                <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Solo Activos</option>
                <option value="Inactivo" <?= $filtroEstado === 'Inactivo' ? 'selected' : '' ?>>Solo Inactivos</option>
              </select>

              <a href="Index.php" class="btn-filter-reset" id="btnLimpiarNiveles" title="Restablecer filtros">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                Limpiar
              </a>
            </div>

            <!-- Acciones: Exportaciones Reales y Nuevo Nivel -->
            <div class="toolbar-actions">
              <!-- Grupo de Botones de Exportación Oficial -->
              <div class="export-actions" title="Exportar catálogo respetando filtros actuales">
                <span class="export-label">Exportar:</span>
                <a href="Index.php?exportar=xlsx<?= $queryExportBase ?>" class="btn-export excel" title="Descargar en Excel XLSX nativo">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="8" y1="13" x2="16" y2="17"></line>
                    <line x1="16" y1="13" x2="8" y2="17"></line>
                  </svg>
                  Excel
                </a>
                <a href="Index.php?exportar=pdf<?= $queryExportBase ?>" class="btn-export pdf" title="Descargar en PDF para impresión">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <path d="M9 15h6"></path>
                    <path d="M9 11h6"></path>
                  </svg>
                  PDF
                </a>
                <a href="Index.php?exportar=csv<?= $queryExportBase ?>" class="btn-export csv" title="Descargar en CSV con UTF-8">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                  </svg>
                  CSV
                </a>
              </div>
            </div>
          </form>
        </div>

        <!-- Tarjeta de la Tabla de Niveles -->
        <div class="table-card">
          <div class="table-responsive">
            <table class="niveles-table" id="nivelesTable">
              <thead>
                <tr>
                  <th style="width: 70px; text-align: center;">#</th>
                  <th style="width: 150px; text-align: center;">Código de Nivel</th>
                  <th style="width: 220px; text-align: center;">Grupos Vinculados</th>
                  <th style="width: 140px; text-align: center;">Estado</th>
                  <th style="width: 220px; text-align: center;">Acciones</th>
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
                  <?php $numeroFilaNivel = $paginacionNiv['desplazamiento'] + 1; foreach ($niveles as $niv): ?>
                    <?php
                      $id = (int) $niv['id_nivel'];
                      $codigo = htmlspecialchars((string) $niv['nombre_level'], ENT_QUOTES, 'UTF-8');
                      $estado = (string) $niv['estado'];
                      $esActivo = ($estado === 'Activo');
                      $totalG = (int) ($niv['total_grupos'] ?? 0);
                      $activosG = (int) ($niv['grupos_activos'] ?? 0);
                    ?>
                    <tr data-id="<?= $id ?>" data-codigo="<?= $codigo ?>" data-estado="<?= $estado ?>">
                      <td class="level-id-cell" style="text-align: center;">#<?= $numeroFilaNivel++ ?></td>
                      <td style="text-align: center;">
                        <span class="level-code-badge"><?= $codigo ?></span>
                      </td>
                      <td style="text-align: center;">
                        <span class="groups-pill <?= $totalG > 0 ? 'has-groups' : '' ?>" title="<?= $activosG ?> grupo(s) activo(s)">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                          </svg>
                          <?= $totalG ?> grupo<?= $totalG === 1 ? '' : 's' ?>
                        </span>
                      </td>
                      <td style="text-align: center;">
                        <span class="status-badge <?= $esActivo ? 'activo' : 'inactivo' ?>">
                          <span class="status-dot"></span>
                          <?= $esActivo ? 'Activo' : 'Inactivo' ?>
                        </span>
                      </td>
                      <td style="text-align: center;">
                        <div class="actions-cell" style="justify-content: center;">
                          <!-- Botón Editar (Abre Modal) -->
                          <button type="button" class="btn-table-action edit btn-edit-nivel"
                            data-id="<?= $id ?>" data-codigo="<?= $codigo ?>"
                            title="Editar nivel: <?= $codigo ?>"
                            aria-label="Editar nivel <?= $codigo ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                          </button>

                          <!-- Botón Activar / Desactivar (Abre Modal de Confirmación) -->
                          <?php if ($esActivo): ?>
                            <button type="button"
                              class="btn-table-action toggle-deactivate btn-toggle-estado-nivel"
                              data-id="<?= $id ?>" data-codigo="<?= $codigo ?>"
                              data-estado="<?= $estado ?>" data-grupos="<?= $totalG ?>"
                              title="Desactivar nivel: <?= $codigo ?>"
                              aria-label="Desactivar nivel <?= $codigo ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="8" y1="12" x2="16" y2="12"></line>
                              </svg>
                            </button>
                          <?php else: ?>
                            <button type="button"
                              class="btn-table-action toggle-activate btn-toggle-estado-nivel"
                              data-id="<?= $id ?>" data-codigo="<?= $codigo ?>"
                              data-estado="<?= $estado ?>" data-grupos="<?= $totalG ?>"
                              title="Activar nivel: <?= $codigo ?>"
                              aria-label="Activar nivel <?= $codigo ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                              </svg>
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

          <!-- Pie de la Tabla con Contador de Registros y Paginación Condicional -->
          <div class="table-footer" style="flex-wrap: wrap; gap: 1rem;">
            <span>
              <?php if ($busqueda !== '' || $filtroEstado !== ''): ?>
                Mostrando <strong><?= count($niveles) ?></strong> de <?= $totalNivelesFiltrados ?> nivel<?= $totalNivelesFiltrados === 1 ? '' : 'es' ?> filtrado<?= $totalNivelesFiltrados === 1 ? '' : 'es' ?> (Catálogo total: <?= number_format($stats['total']) ?>)
              <?php else: ?>
                Mostrando <strong><?= count($niveles) ?></strong> de <?= number_format($stats['total']) ?> nivel<?= $stats['total'] === 1 ? '' : 'es' ?> en catálogo
              <?php endif; ?>
            </span>
            <?= renderizarPaginacion($paginacionNiv['pagina_actual'], $paginacionNiv['total_paginas'], $paramsFiltroNiv) ?>
            <span>ASISTENCIA QR &bull; Programa de Inglés</span>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Inclusión de Vistas Modales de Operaciones -->
  <?php
  include __DIR__ . '/Crear.php';
  include __DIR__ . '/Editar.php';
  include __DIR__ . '/Estado.php';
  ?>

  <!-- Contenedor Universal de Mensajes Emergentes Flotantes (Toasts - Consumo PRG) -->
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Scripts del Módulo y Control Global del Panel -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/global/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/global/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/compartido/busqueda_automatica.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/busqueda_automatica.js') ?>"></script>
  <script src="../../assets/js/coordinador/niveles.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/niveles.js') ?>"></script>
</body>

</html>
