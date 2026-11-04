<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Gestión de Periodos Escolares
 * Archivo: Index.php
 * Responsabilidad: Orquestador y punto de entrada canónico del módulo de periodos escolares.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';

require_once __DIR__ . '/ConsultasPeriodos.php';
require_once __DIR__ . '/CrudPeriodos.php';
require_once __DIR__ . '/ExportadorPeriodos.php';

// 1. Manejo de descargas oficiales (XLSX, PDF, CSV) antes de cualquier salida HTML
manejarExportacionesPeriodos($pdo);

// 2. Control estricto de caché
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// 3. Inicialización de token CSRF
$csrfToken = obtenerCsrfTokenPeriodos();

// Valores por defecto para el formulario de creación
$valoresFormCrear = [
    'nombre'       => '',
    'fecha_inicio' => '',
    'fecha_fin'    => '',
    'estado'       => 'Activo',
];

// 4. Carga de parámetros de búsqueda y filtros iniciales
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
if (!in_array($filtroEstado, ['Activo', 'Cerrado'], true)) {
    $filtroEstado = '';
}

// 6. Carga de datos para la vista con paginación SQL
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$totalPeriodosFiltrados = contarPeriodos($pdo, $busqueda, $filtroEstado);
$paginacionPer = calcularParametrosPaginacion($totalPeriodosFiltrados, $pagina, 15);
$periodos = obtenerPeriodos($pdo, $busqueda, $filtroEstado, $paginacionPer['por_pagina'], $paginacionPer['desplazamiento']);
$stats = obtenerEstadisticasPeriodos($pdo);

$paramsFiltroPer = [];
if ($busqueda !== '') {
    $paramsFiltroPer['busqueda'] = $busqueda;
}
if ($filtroEstado !== '') {
    $paramsFiltroPer['estado'] = $filtroEstado;
}

// 7. Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));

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
  <title>Gestión de Periodos Escolares | ASISTENCIA QR</title>
  <meta name="description" content="Administración y catálogo oficial de periodos escolares y ciclos académicos.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos Globales del Panel y Específicos del Módulo Periodos -->
  <link rel="stylesheet" href="../../assets/css/coordinador/global/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/global/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/periodos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/periodos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <!-- Contenedor de Notificaciones Flash Accesible -->
  <?= renderizarContenedorNotificaciones() ?>

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'periodos';
    require_once __DIR__ . '/../menu.php';
    ?>

    <!-- Contenido Principal -->
    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <!-- Barra Superior Header -->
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
            <h1>Periodos Escolares</h1>
            <p>Catálogo y administración de ciclos escolares y calendarios</p>
          </div>
        </div>

        <div class="header-right">
          <!-- Identidad del Coordinador -->
          <div class="header-user-badge" title="Coordinador en sesión: <?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Coordinador(a)</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?></span>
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

      <div class="periodos-container">
        <!-- Breadcrumbs -->
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <a href="../PanelCoordinador.php" class="breadcrumb-link">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            </svg>
            Panel Principal
          </a>
          <span class="breadcrumb-separator">/</span>
          <span class="breadcrumb-current">Periodos Escolares</span>
        </nav>

        <!-- Cabecera del Módulo -->
        <div class="module-header">
          <div class="module-title">
            <h2>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
              Directorio de Periodos Escolares
            </h2>
            <p>Administre los ciclos académicos, fechas de inicio/fin y controle la vigencia de las clases.</p>
          </div>

          <button type="button" class="btn-primary-action" id="btnAbrirCrearPeriodo">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
              stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="16"></line>
              <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
            Registrar Nuevo Periodo
          </button>
        </div>

        <!-- Métricas / Estadísticas -->
        <div class="stats-grid">
          <div class="stat-chip">
            <div class="stat-chip-icon primary">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Total de Periodos</span>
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
              <span class="stat-chip-label">Periodos Activos</span>
              <span class="stat-chip-value"><?= number_format($stats['activos']) ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon muted">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Periodos Cerrados</span>
              <span class="stat-chip-value"><?= number_format($stats['cerrados']) ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon info">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">En Curso (Hoy)</span>
              <span class="stat-chip-value"><?= number_format($stats['vigentes']) ?></span>
            </div>
          </div>
        </div>

        <!-- Barra de Herramientas (Búsqueda, Filtros y Exportaciones) -->
        <div class="toolbar-card">
          <form method="get" action="Index.php" class="toolbar-form" id="formFiltrosPeriodos">
            <div class="toolbar-search-group">
              <div class="search-input-wrapper">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="busqueda" id="buscarPeriodoInput" class="search-input"
                  placeholder="Buscar por nombre de periodo..." value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                  aria-label="Buscar periodos escolares" autocomplete="off">
              </div>

              <select name="estado" id="filtroEstadoSelect" class="filter-select" aria-label="Filtrar por estado">
                <option value="" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos los estados</option>
                <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Solo Activos</option>
                <option value="Cerrado" <?= $filtroEstado === 'Cerrado' ? 'selected' : '' ?>>Solo Cerrados</option>
              </select>

              <?php if ($busqueda !== '' || $filtroEstado !== ''): ?>
                <a href="Index.php" class="btn-filter-reset" id="btnLimpiarPeriodos" title="Restablecer filtros" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.45rem 0.85rem; border-radius: 8px; font-size: 0.85rem; font-weight: 600; text-decoration: none; color: #db2777; background: rgba(219,39,119,0.08); border: 1px solid rgba(219,39,119,0.2);">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                  </svg>
                  Limpiar filtros
                </a>
              <?php endif; ?>
            </div>

            <!-- Botones de Exportación Oficial -->
            <div class="toolbar-actions">
              <a href="Index.php?exportar=xlsx<?= $queryExportBase ?>" class="btn-export excel" id="btnExportExcel" title="Exportar a Microsoft Excel (.xlsx)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="8" y1="13" x2="16" y2="13"></line>
                  <line x1="8" y1="17" x2="16" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <span>Excel</span>
              </a>

              <a href="Index.php?exportar=pdf<?= $queryExportBase ?>" class="btn-export pdf" id="btnExportPdf" title="Exportar a formato PDF (.pdf)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <path d="M9 15h6"></path>
                  <path d="M9 11h6"></path>
                </svg>
                <span>PDF</span>
              </a>

              <a href="Index.php?exportar=csv<?= $queryExportBase ?>" class="btn-export csv" id="btnExportCsv" title="Exportar a formato CSV (.csv)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="7 10 12 15 17 10"></polyline>
                  <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>CSV</span>
              </a>
            </div>
          </div>
        </div>

        <!-- Tarjeta de Tabla de Datos -->
        <div class="table-card">
          <!-- Tabla de Datos -->
          <div class="table-responsive">
            <table class="data-table" id="tablaPeriodos">
              <thead>
                <tr>
                  <th class="col-num">#</th>
                  <th class="col-periodo">Periodo Escolar</th>
                  <th class="col-fechas">Fechas del Ciclo</th>
                  <th class="col-estado">Estado</th>
                  <th class="col-asignaciones">Asignaciones</th>
                  <th class="col-acciones">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($periodos)): ?>
                  <tr id="sinResultadosFiltro">
                    <td colspan="6" style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted);">
                      No se encontraron periodos escolares registrados con los criterios seleccionados.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php
                  $hoy = date('Y-m-d');
                  $numeroFila = 1;
                  foreach ($periodos as $p):
                      $esVigente = ($p['estado'] === 'Activo' && $hoy >= $p['fecha_inicio'] && $hoy <= $p['fecha_fin']);
                  ?>
                    <tr class="fila-periodo"
                      data-id="<?= (int) $p['id_periodo'] ?>"
                      data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                      data-estado="<?= htmlspecialchars($p['estado'], ENT_QUOTES, 'UTF-8') ?>">
                      <td class="cell-num col-num-consecutivo"><strong>#<?= $numeroFila++ ?></strong></td>
                      <td class="cell-periodo">
                        <strong><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if ($esVigente): ?>
                          <span class="vigente-pill">Vigente hoy</span>
                        <?php endif; ?>
                      </td>
                      <td class="cell-fechas">
                        <div class="periodo-dates">
                          <span class="date-tag">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                              <line x1="16" y1="2" x2="16" y2="6"></line>
                              <line x1="8" y1="2" x2="8" y2="6"></line>
                              <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <?= htmlspecialchars($p['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?>
                          </span>
                          <span class="date-arrow">&rarr;</span>
                          <span class="date-tag"><?= htmlspecialchars($p['fecha_fin'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                      </td>
                      <td class="cell-estado">
                        <span class="status-badge <?= strtolower($p['estado']) ?>">
                          <span class="status-dot"></span>
                          <?= htmlspecialchars($p['estado'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </td>
                      <td class="cell-asignaciones">
                        <span class="asignaciones-texto">
                          <?= (int) ($p['total_docentes'] ?? 0) ?> Docentes / <?= (int) ($p['total_alumnos'] ?? 0) ?> Alumnos
                        </span>
                      </td>
                      <td class="cell-acciones">
                        <div class="table-actions-cell">
                          <!-- Botón Editar -->
                          <button type="button" class="btn-table-action edit btn-editar-periodo"
                            data-id="<?= (int) $p['id_periodo'] ?>"
                            data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            data-inicio="<?= htmlspecialchars($p['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?>"
                            data-fin="<?= htmlspecialchars($p['fecha_fin'], ENT_QUOTES, 'UTF-8') ?>"
                            data-estado="<?= htmlspecialchars($p['estado'], ENT_QUOTES, 'UTF-8') ?>"
                            title="Editar periodo: <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            aria-label="Editar periodo <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                          </button>

                          <!-- Botón Cerrar / Activar (Toggle Estado) -->
                          <?php if ($p['estado'] === 'Activo'): ?>
                            <button type="button" class="btn-table-action toggle-deactivate btn-toggle-estado"
                              data-id="<?= (int) $p['id_periodo'] ?>"
                              data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                              data-estado="Activo"
                              data-docentes="<?= (int) ($p['total_docentes'] ?? 0) ?>"
                              data-alumnos="<?= (int) ($p['total_alumnos'] ?? 0) ?>"
                              data-alumnos-activos="<?= (int) ($p['total_alumnos_activos'] ?? 0) ?>"
                              title="Desactivar periodo: <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                              aria-label="Desactivar periodo <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="8" y1="12" x2="16" y2="12"></line>
                              </svg>
                            </button>
                          <?php else: ?>
                            <button type="button" class="btn-table-action toggle-activate btn-toggle-estado"
                              data-id="<?= (int) $p['id_periodo'] ?>"
                              data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                              data-estado="Cerrado"
                              data-docentes="<?= (int) ($p['total_docentes'] ?? 0) ?>"
                              data-alumnos="<?= (int) ($p['total_alumnos'] ?? 0) ?>"
                              data-alumnos-activos="<?= (int) ($p['total_alumnos_activos'] ?? 0) ?>"
                              title="Activar periodo: <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                              aria-label="Activar periodo <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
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

          <!-- Pie de la Tabla con Contador de Registros (Estilo Niveles) -->
          <div class="table-footer">
            <span id="contadorPeriodos">
              Mostrando <strong id="visibleRecordsCount"><?= count($periodos) ?></strong> de <?= (int) $stats['total'] ?> periodo<?= (int) $stats['total'] === 1 ? '' : 's' ?> en catálogo
            </span>
            <span>ASISTENCIA QR &bull; Programa de Inglés</span>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Modales de Operaciones: Crear, Editar y Confirmación de Estado -->
  <?php
    include __DIR__ . '/Crear.php';
    include __DIR__ . '/Editar.php';
    include __DIR__ . '/Estado.php';
  ?>

  <!-- Scripts: Comportamiento Global del Panel y Módulo Periodos -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/global/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/global/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/compartido/busqueda_automatica.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/busqueda_automatica.js') ?>"></script>
  <script src="../../assets/js/coordinador/periodos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/periodos.js') ?>"></script>
</body>

</html>
