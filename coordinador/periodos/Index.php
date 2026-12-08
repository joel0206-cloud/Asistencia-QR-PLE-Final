<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Gestión de Periodos Escolares (Catálogo CLE-ITSJC, Multi-Periodo, Pausa y Cierre)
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

// 4. Carga de parámetros de búsqueda y filtro operativo (por defecto: Vigentes = Activo + Pausado)
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroEstadoRaw = trim((string) ($_GET['estado'] ?? 'vigentes'));
$filtroEstado = in_array($filtroEstadoRaw, ['vigentes', 'Activo', 'Pausado'], true) ? $filtroEstadoRaw : 'vigentes';

// 5. Carga de datos para la vista con paginación SQL y catálogos CLE para modales
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$totalPeriodosFiltrados = contarPeriodos($pdo, $busqueda, $filtroEstado);
$paginacionPer = calcularParametrosPaginacion($totalPeriodosFiltrados, $pagina, 8);
$periodos = obtenerPeriodos($pdo, $busqueda, $filtroEstado, $paginacionPer['por_pagina'], $paginacionPer['desplazamiento']);
$stats = obtenerEstadisticasPeriodos($pdo);

$plantillasCle = obtenerPlantillasPredefinidasCle($pdo);
$catalogoNiveles = obtenerCatalogoNivelesConSemestre($pdo);
$nombresExistentes = obtenerMapaNombresPeriodosExistentes($pdo);
$periodosTerminables = obtenerPeriodosParaTerminar($pdo);

$paramsFiltroPer = ['tab' => 'activos'];
if ($busqueda !== '') {
    $paramsFiltroPer['busqueda'] = $busqueda;
}
if ($filtroEstado !== '' && $filtroEstado !== 'vigentes') {
    $paramsFiltroPer['estado'] = $filtroEstado;
}

// 6. Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));

// Parámetros de URL para los botones de exportación (conservando filtros activos)
$paramsExport = ['estado' => $filtroEstado];
if ($busqueda !== '') {
    $paramsExport['busqueda'] = $busqueda;
}
$queryExportBase = '&' . http_build_query($paramsExport);
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestión de Periodos Escolares | ASISTENCIA QR</title>
  <meta name="description" content="Administración y catálogo oficial CLE-ITSJC de periodos escolares, niveles por semestre, pausas y cierres.">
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
  <link rel="stylesheet" href="../../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/periodos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/periodos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <!-- Contenedor de Notificaciones Flash Accesible -->
  <?= renderizarContenedorNotificaciones() ?>

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'periodos';
    require_once __DIR__ . '/../../menu.php';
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
            <p>Catálogo oficial CLE-ITSJC de periodos, niveles por semestre y control de ciclos</p>
          </div>
        </div>

        <div class="header-right">
          <div class="header-user-badge" title="Coordinador en sesión: <?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Coordinador(a)</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>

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
          <ol class="breadcrumb-list">
            <li><a href="../PanelCoordinador.php" class="breadcrumb-link">
              <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              </svg>
              Panel Principal
            </a></li>
            <li><span class="breadcrumb-separator" aria-hidden="true">/</span><span class="breadcrumb-current" aria-current="page">Periodos Escolares</span></li>
          </ol>
        </nav>

        <!-- Cabecera del Módulo con Acciones Principales -->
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
            <p>Inicialice periodos predefinidos por semestre/nivel, pause cierres para concluir actividades o archive ciclos terminados.</p>
          </div>

          <div class="module-header-actions">
            <!-- 1. Iniciar Periodo (Predefinidos CLE) -->
            <button type="submit" form="formIniciarPeriodo" class="btn-primary-action" id="btnConfirmarIniciarPeriodo">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M7 5.5v13a1 1 0 0 0 1.53.85l10.5-6.5a1 1 0 0 0 0-1.7l-10.5-6.5A1 1 0 0 0 7 5.5z"></path>
              </svg>
              <span id="textoBtnConfirmarIniciar">Iniciar Periodo</span>
            </button>

            <!-- 2. Terminar Periodo (Limpieza de carga preservando historial) -->
            <button type="button" class="btn-terminate-action" id="btnAbrirTerminarPeriodo" hidden <?= empty($periodosTerminables) ? 'title="No hay periodos activos o pausados por terminar"' : 'title="Seleccionar periodos a concluir y archivar en Historial"' ?>>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="4" ry="4"></rect>
                <rect x="9" y="9" width="6" height="6" fill="currentColor"></rect>
              </svg>
              Terminar Periodo
            </button>

            <!-- 3. Crear Periodo Personalizado / Extraordinario -->
            <button type="button" class="btn-primary-action btn-custom-period" id="btnAbrirCrearPeriodo" title="Registrar curso extraordinario, intensivo o de verano">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
              </svg>
              Crear Periodo
            </button>
          </div>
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
            <div class="stat-chip-icon warning">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="10" y1="9" x2="10" y2="15"></line>
                <line x1="14" y1="9" x2="14" y2="15"></line>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Periodos Pausados</span>
              <span class="stat-chip-value"><?= number_format($stats['pausados']) ?></span>
            </div>
          </div>

          <div class="stat-chip stat-chip-inactive">
            <div class="stat-chip-icon muted">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Periodos Cerrados</span>
              <span class="stat-chip-value"><?= number_format($stats['cerrados']) ?></span>
            </div>
          </div>
        </div>

        <nav class="periodos-tabs" role="tablist" aria-label="Secciones de periodos escolares">
          <button type="button" id="tabCatalogoPeriodos" role="tab" aria-controls="panelCatalogoPeriodos" aria-selected="true" class="active">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <rect x="3" y="4" width="18" height="17" rx="2"></rect>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span>Catálogo de Periodos</span>
          </button>
          <button type="button" id="tabActivosPeriodos" role="tab" aria-controls="panelActivosPeriodos" aria-selected="false" tabindex="-1">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="12" cy="12" r="9"></circle>
              <polyline points="12 7 12 12 15 14"></polyline>
            </svg>
            <span>Periodos Activos y Pausados (<?= (int) $stats['activos'] + (int) $stats['pausados'] ?>)</span>
          </button>
        </nav>
        <section id="panelCatalogoPeriodos" role="tabpanel" aria-labelledby="tabCatalogoPeriodos">
          <?php include __DIR__ . '/IniciarPeriodo.php'; ?>
        </section>
        <section id="panelActivosPeriodos" role="tabpanel" aria-labelledby="tabActivosPeriodos" hidden>
        <!-- Barra de Herramientas (Búsqueda, Filtro de Estado y Exportaciones) -->
        <div class="toolbar-card filter-toolbar">
          <form method="get" action="Index.php" class="toolbar-form" id="formFiltrosPeriodos">
            <input type="hidden" name="tab" value="activos">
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

              <select name="estado" id="filtroEstadoSelect" class="filter-select" aria-label="Filtrar por estado operativo">
                <option value="vigentes" <?= $filtroEstado === 'vigentes' ? 'selected' : '' ?>>Vigentes (Activos y Pausados)</option>
                <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Solo Activos</option>
                <option value="Pausado" <?= $filtroEstado === 'Pausado' ? 'selected' : '' ?>>Solo Pausados</option>
              </select>

              <a href="../historial/Index.php" class="btn-filter-reset" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.5rem 0.85rem; background: var(--bg-card, #ffffff); border: 1px solid var(--border-color, #e5e7eb); border-radius: 6px; font-size: 0.86rem; color: var(--text-main); font-weight: 500;" title="Ver periodos archivados en Historial">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 14 14"></polyline>
                </svg>
                <span>Ver Historial (<?= number_format($stats['cerrados']) ?>)</span>
              </a>

              <a href="Index.php?tab=activos" class="btn-filter-reset" id="btnLimpiarPeriodos" title="Restablecer filtros">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                Limpiar
              </a>
            </div>

            <!-- Botones de Exportación Oficial -->
            <div class="toolbar-actions">
              <span class="export-label">Exportar:</span>
              <a href="Index.php?exportar=xlsx<?= htmlspecialchars($queryExportBase, ENT_QUOTES, 'UTF-8') ?>" class="btn-export excel" id="btnExportExcel" title="Exportar a Microsoft Excel (.xlsx)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="8" y1="13" x2="16" y2="13"></line>
                  <line x1="8" y1="17" x2="16" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <span>Excel</span>
              </a>

              <a href="Index.php?exportar=pdf<?= htmlspecialchars($queryExportBase, ENT_QUOTES, 'UTF-8') ?>" class="btn-export pdf" id="btnExportPdf" title="Exportar a formato PDF (.pdf)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <path d="M9 15h6"></path>
                  <path d="M9 11h6"></path>
                </svg>
                <span>PDF</span>
              </a>

              <a href="Index.php?exportar=csv<?= htmlspecialchars($queryExportBase, ENT_QUOTES, 'UTF-8') ?>" class="btn-export csv" id="btnExportCsv" title="Exportar a formato CSV (.csv)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="7 10 12 15 17 10"></polyline>
                  <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>CSV</span>
              </a>
            </div>
          </form>
        </div>

        <!-- Tarjeta de Tabla de Datos -->
        <div class="table-card">
          <div class="table-responsive">
            <table class="data-table" id="tablaPeriodos">
              <thead>
                <tr>
                  <th class="col-num">#</th>
                  <th class="col-periodo">Periodo Escolar</th>
                  <th class="col-niveles">Niveles</th>
                  <th class="col-semestre">Semestre</th>
                  <th class="col-fechas">Fechas del Ciclo</th>
                  <th class="col-estado">Estado</th>
                  <th class="col-asignaciones">Asignaciones</th>
                  <th class="col-acciones">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($periodos)): ?>
                  <tr id="sinResultadosFiltro">
                    <td colspan="8" style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted);">
                      No se encontraron periodos escolares vigentes con los criterios seleccionados. Use <strong>Iniciar Periodo</strong> para activar los bloques del ciclo.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php
                  $hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');
                  $numeroFila = $paginacionPer['desplazamiento'] + 1;
                  foreach ($periodos as $p):
                      $esVigente = ($p['estado'] === 'Activo' && $hoy >= $p['fecha_inicio'] && $hoy <= $p['fecha_fin']);
                      $esPausado = ($p['estado'] === 'Pausado');
                      $idsNivelesAttr = implode(',', $p['ids_niveles'] ?? []);
                      $docConteo = (int) ($p['total_docentes_activos'] ?? $p['total_docentes'] ?? 0);
                      $aluConteo = (int) ($p['total_alumnos_activos'] ?? 0);
                      $semestresPeriodo = [];
                      foreach (($p['niveles_vinculados'] ?? []) as $nvItem) {
                          $sRom = (string) ($nvItem['semestre_romano'] ?? '');
                          $sNum = (int) ($nvItem['semestre_sugerido'] ?? 0);
                          if ($sRom !== '' && !isset($semestresPeriodo[$sNum])) {
                              $semestresPeriodo[$sNum] = $sRom;
                          }
                      }
                      ksort($semestresPeriodo);
                  ?>
                    <tr class="fila-periodo"
                      data-id="<?= (int) $p['id_periodo'] ?>"
                      data-nombre="<?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                      data-estado="<?= htmlspecialchars((string) $p['estado'], ENT_QUOTES, 'UTF-8') ?>">
                      <td class="cell-num col-num-consecutivo"><strong><?= $numeroFila++ ?></strong></td>
                      <td class="cell-periodo">
                        <div class="periodo-main-title">
                          <strong><?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                          <?php if ($esVigente): ?>
                            <span class="vigente-pill">Vigente hoy</span>
                          <?php elseif ($esPausado): ?>
                            <span class="pausado-pill">Cierre pospuesto</span>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td class="cell-niveles">
                        <?php if (!empty($p['niveles_vinculados'])): ?>
                          <div class="cle-levels-preview">
                            <?php foreach ($p['niveles_vinculados'] as $nv): ?>
                              <span class="cle-level-chip">
                                <strong><?= htmlspecialchars($nv['nombre_level'], ENT_QUOTES, 'UTF-8') ?></strong>
                              </span>
                            <?php endforeach; ?>
                          </div>
                        <?php else: ?>
                          <span class="cle-cell-empty">—</span>
                        <?php endif; ?>
                      </td>
                      <td class="cell-semestre">
                        <?php if (!empty($semestresPeriodo)): ?>
                          <div class="cle-levels-preview">
                            <?php foreach ($semestresPeriodo as $sRom): ?>
                              <span class="cle-semester-pill">Sem. <?= htmlspecialchars($sRom, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endforeach; ?>
                          </div>
                        <?php else: ?>
                          <span class="cle-cell-empty">—</span>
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
                            <?= htmlspecialchars((string) $p['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?>
                          </span>
                          <span class="date-arrow">&rarr;</span>
                          <span class="date-tag"><?= htmlspecialchars((string) $p['fecha_fin'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                      </td>
                      <td class="cell-estado">
                        <span class="status-badge <?= strtolower((string) $p['estado']) ?>">
                          <span class="status-dot"></span>
                          <?= htmlspecialchars((string) $p['estado'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </td>
                      <td class="cell-asignaciones">
                        <span class="asignaciones-texto">
                          <?= $docConteo ?> Docentes / <?= $aluConteo ?> Alumnos
                        </span>
                      </td>
                      <td class="cell-acciones">
                        <div class="table-actions-cell">
                          <!-- Botón Editar -->
                          <button type="button" class="btn-table-action edit btn-editar-periodo"
                            data-id="<?= (int) $p['id_periodo'] ?>"
                            data-nombre="<?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            data-inicio="<?= htmlspecialchars((string) $p['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?>"
                            data-fin="<?= htmlspecialchars((string) $p['fecha_fin'], ENT_QUOTES, 'UTF-8') ?>"
                            data-estado="<?= htmlspecialchars((string) $p['estado'], ENT_QUOTES, 'UTF-8') ?>"
                            data-niveles="<?= htmlspecialchars($idsNivelesAttr, ENT_QUOTES, 'UTF-8') ?>"
                            title="Editar"
                            aria-label="Editar periodo <?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                          </button>

                          <!-- Botón Pausar / Reanudar (sustituye al antiguo Desactivar) -->
                          <?php if ($p['estado'] === 'Activo'): ?>
                            <button type="button" class="btn-table-action toggle-pause btn-toggle-estado"
                              data-id="<?= (int) $p['id_periodo'] ?>"
                              data-nombre="<?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                              data-estado="Activo"
                              data-accion="pausar"
                              data-docentes="<?= $docConteo ?>"
                              data-alumnos-activos="<?= $aluConteo ?>"
                              data-grupos="<?= (int) ($p['total_grupos'] ?? 0) ?>"
                              title="Pausar"
                              aria-label="Pausar periodo <?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="10" y1="9" x2="10" y2="15"></line>
                                <line x1="14" y1="9" x2="14" y2="15"></line>
                              </svg>
                            </button>
                          <?php elseif ($p['estado'] === 'Pausado'): ?>
                            <button type="button" class="btn-table-action toggle-resume btn-toggle-estado"
                              data-id="<?= (int) $p['id_periodo'] ?>"
                              data-nombre="<?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                              data-estado="Pausado"
                              data-accion="reanudar"
                              data-docentes="<?= $docConteo ?>"
                              data-alumnos-activos="<?= $aluConteo ?>"
                              data-grupos="<?= (int) ($p['total_grupos'] ?? 0) ?>"
                              title="Reanudar"
                              aria-label="Reanudar periodo <?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M7 5.5v13a1 1 0 0 0 1.53.85l10.5-6.5a1 1 0 0 0 0-1.7l-10.5-6.5A1 1 0 0 0 7 5.5z"></path>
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

          <!-- Pie de la Tabla con Contador de Registros y Paginación Integrada -->
          <div class="table-footer">
            <span id="contadorPeriodos">
              Mostrando <strong id="visibleRecordsCount"><?= count($periodos) ?></strong> de <?= (int) $totalPeriodosFiltrados ?> periodo<?= (int) $totalPeriodosFiltrados === 1 ? '' : 's' ?> vigente<?= (int) $totalPeriodosFiltrados === 1 ? '' : 's' ?>
            </span>
            <?= renderizarPaginacion($paginacionPer['pagina_actual'], $paginacionPer['total_paginas'], $paramsFiltroPer) ?>
            <span>ASISTENCIA QR &bull; Programa de Inglés</span>
          </div>
        </div>
        </section>
      </div>
    </main>
  </div>

  <!-- Modales de Operaciones: Terminar, Crear Manual, Editar y Pausar/Reanudar -->
  <?php
    include __DIR__ . '/TerminarPeriodo.php';
    include __DIR__ . '/Crear.php';
    include __DIR__ . '/Editar.php';
    include __DIR__ . '/Estado.php';
  ?>

  <!-- Scripts: Comportamiento Global del Panel y Módulo Periodos -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/compartido/busqueda_automatica.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/busqueda_automatica.js') ?>"></script>
  <script src="../../assets/js/coordinador/periodos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/periodos.js') ?>"></script>
</body>

</html>
