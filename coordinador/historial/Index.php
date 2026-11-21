<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Historial de Periodos Escolares
 * Archivo: Index.php
 * Responsabilidad: Listado de periodos archivados (cerrados) con filtros y accesos a detalle.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';

require_once __DIR__ . '/ConsultasHistorial.php';
require_once __DIR__ . '/ExportadorHistorial.php';

// Exportaciones XLSX, PDF y CSV si se solicitan
if (isset($_GET['exportar'])) {
    $tipoExp = (string) $_GET['exportar'];
    $busqExp = trim((string) ($_GET['busqueda'] ?? ''));
    $anioExp = trim((string) ($_GET['anio'] ?? ''));

    if ($tipoExp === 'xlsx') {
        exportarPeriodosHistorialXlsx($pdo, $busqExp, $anioExp);
    } elseif ($tipoExp === 'pdf') {
        exportarPeriodosHistorialPdf($pdo, $busqExp, $anioExp);
    } elseif ($tipoExp === 'csv') {
        exportarPeriodosHistorialCsv($pdo, $busqExp, $anioExp);
    }
}

// Control estricto de caché
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroAnio = trim((string) ($_GET['anio'] ?? ''));

$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$totalPeriodos = contarPeriodosHistorial($pdo, $busqueda, $filtroAnio);
$paginacion = calcularParametrosPaginacion($totalPeriodos, $pagina, 15);
$periodos = obtenerPeriodosHistorial($pdo, $busqueda, $filtroAnio, $paginacion['por_pagina'], $paginacion['desplazamiento']);

$aniosDisponibles = obtenerAniosPeriodosHistorial($pdo);

// Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));

$urlBaseAssets = '../../';
$tituloPagina = 'Historial de Periodos Escolares | ASISTENCIA QR';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="Consulta permanente y auditoría de periodos escolares terminados y archivados.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos Globales Oficiales del Panel y Módulo -->
  <link rel="stylesheet" href="../../assets/css/coordinador/global/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/global/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/periodos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/periodos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <?= renderizarContenedorNotificaciones() ?>

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'historial';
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
            <h1>Historial de Periodos</h1>
            <p>Auditoría y consulta permanente de ciclos escolares concluidos</p>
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
          <ol class="breadcrumb-list">
            <li><a href="../PanelCoordinador.php" class="breadcrumb-link">
              <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              </svg> Inicio</a>
            </li>
            <li class="breadcrumb-separator" aria-hidden="true">/</li>
            <li class="breadcrumb-item active" aria-current="page">Historial</li>
          </ol>
        </nav>

        <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
          <div>
            <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-primary, #111827);">Ciclos Archivados</h2>
            <p style="font-size: 0.88rem; color: var(--text-secondary, #6b7280); margin: 0.2rem 0 0 0;">Los datos mostrados corresponden a los registros guardados al momento del cierre de cada ciclo.</p>
          </div>
          <a href="../periodos/Index.php" class="btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; background: var(--color-primary, #db2777);">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
            </svg>
            <span>Ir a Periodos Activos</span>
          </a>
        </div>

        <!-- Barra de Herramientas (Búsqueda, Filtros y Exportaciones) -->
        <div class="toolbar-card filter-toolbar">
          <form method="get" action="Index.php" class="toolbar-form" id="formFiltrosHistorial">
            <div class="toolbar-search-group">
              <div class="search-input-wrapper">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="busqueda" id="buscarPeriodoInput" class="search-input"
                  placeholder="Buscar por nombre de periodo..." value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                  aria-label="Buscar periodos archivados" autocomplete="off">
              </div>

              <?php if (!empty($aniosDisponibles)): ?>
              <select name="anio" id="filtroAnioSelect" class="filter-select" aria-label="Filtrar por año" onchange="this.form.submit()">
                <option value="">Todos los años</option>
                <?php foreach ($aniosDisponibles as $a): ?>
                  <option value="<?= $a ?>" <?= $filtroAnio === (string) $a ? 'selected' : '' ?>><?= $a ?></option>
                <?php endforeach; ?>
              </select>
              <?php endif; ?>

              <?php if ($busqueda !== '' || $filtroAnio !== ''): ?>
              <a href="Index.php" class="btn-filter-reset" id="btnLimpiarPeriodos" title="Restablecer filtros">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                Limpiar
              </a>
              <?php endif; ?>
            </div>

            <!-- Botones de Exportación Oficial -->
            <div class="toolbar-actions">
              <span class="export-label">Exportar:</span>
              <a href="Index.php?exportar=xlsx&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" class="btn-export excel" id="btnExportXlsx" title="Exportar a Microsoft Excel (.xlsx)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="8" y1="13" x2="16" y2="13"></line>
                  <line x1="8" y1="17" x2="16" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <span>Excel</span>
              </a>

              <a href="Index.php?exportar=pdf&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" class="btn-export pdf" id="btnExportPdf" title="Exportar a formato PDF (.pdf)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <path d="M9 15h6"></path>
                  <path d="M9 11h6"></path>
                </svg>
                <span>PDF</span>
              </a>

              <a href="Index.php?exportar=csv&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" class="btn-export csv" id="btnExportCsv" title="Exportar a CSV (.csv)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
                <span>CSV</span>
              </a>
            </div>
          </form>
        </div>

        <!-- Tabla de Periodos Archivados -->
        <div class="table-card">
          <div class="table-responsive">
            <table class="data-table" id="tablaPeriodos">
              <thead>
                <tr>
                  <th style="width: 50px;">#</th>
                  <th>Periodo Escolar</th>
                  <th>Vigencia (Inicio - Fin)</th>
                  <th style="text-align: center;">Grupos</th>
                  <th style="text-align: center;">Docentes</th>
                  <th style="text-align: center;">Alumnos</th>
                  <th>Estado</th>
                  <th style="text-align: center; width: 140px;">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($periodos)): ?>
                  <tr>
                    <td colspan="8" style="text-align: center; padding: 3.5rem 1.5rem;">
                      <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin: 0 auto; max-width: 480px;">
                        <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(219, 39, 119, 0.15); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                          </svg>
                        </div>
                        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main, #ffffff); margin: 0 0 0.5rem 0;">No se encontraron periodos en el historial</h3>
                        <p style="font-size: 0.92rem; color: var(--text-muted, #9ca3af); line-height: 1.5; margin: 0;">Los periodos escolares terminados aparecerán en este catálogo para su consulta permanente.</p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                  $indice = $paginacion['desplazamiento'] + 1;
                  foreach ($periodos as $p): 
                  ?>
                    <tr>
                      <td class="cell-numero"><?= $indice++ ?></td>
                      <td>
                        <strong class="periodo-nombre-cell"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                      </td>
                      <td>
                        <?= htmlspecialchars(date('d/m/Y', strtotime($p['fecha_inicio'])), ENT_QUOTES, 'UTF-8') ?> — 
                        <?= htmlspecialchars(date('d/m/Y', strtotime($p['fecha_fin'])), ENT_QUOTES, 'UTF-8') ?>
                      </td>
                      <td style="text-align: center;">
                        <span class="badge-count"><?= (int) $p['total_grupos'] ?></span>
                      </td>
                      <td style="text-align: center;">
                        <span class="badge-count"><?= (int) $p['total_docentes'] ?></span>
                      </td>
                      <td style="text-align: center;">
                        <span class="badge-count"><?= (int) $p['total_alumnos'] ?></span>
                      </td>
                      <td>
                        <span class="status-badge status-badge-inactive">
                          <span class="status-dot"></span>
                          Archivado
                        </span>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center;">
                          <a href="Detalle.php?id=<?= (int) $p['id_periodo'] ?>" class="btn-table-action" style="color: var(--color-primary, #db2777); display: inline-flex; align-items: center; justify-content: center; text-decoration: none;" title="Ver detalle del periodo">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                              <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <?php if ($paginacion['total_paginas'] > 1): ?>
            <div class="table-footer">
              <div class="table-footer-info">
                Mostrando <?= count($periodos) ?> de <?= $totalPeriodos ?> periodos archivados
              </div>
              <div class="paginacion-tabla">
                <?php for ($pag = 1; $pag <= $paginacion['total_paginas']; $pag++): ?>
                  <a href="Index.php?pagina=<?= $pag ?>&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" 
                    class="btn-pagina <?= $pag === $pagina ? 'activo' : '' ?>">
                    <?= $pag ?>
                  </a>
                <?php endfor; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>

  <!-- Scripts Oficiales del Coordinador -->
  <script src="../../assets/js/coordinador/global/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/global/panel_coordinador.js') ?>"></script>
</body>
</html>
