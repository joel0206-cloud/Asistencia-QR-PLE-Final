<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Asignaciones Académicas
 * Archivo: Index.php
 * Responsabilidad: Vista principal para centralizar la asignación de niveles, grupos,
 *                  alumnos, maestros y periodos escolares, con filtros y exportaciones.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/ConsultasAsignaciones.php';
require_once __DIR__ . '/CrudAsignaciones.php';
require_once __DIR__ . '/ExportadorAsignaciones.php';
require_once __DIR__ . '/PlantillaInscripcionCsv.php';
require_once __DIR__ . '/InscripcionManual.php';
require_once __DIR__ . '/InscripcionCsv.php';
require_once __DIR__ . '/../../includes/reportes_academicos_helper.php';

// Atender descargas oficiales en CSV, XLSX o PDF antes de emitir HTML
manejarExportacionesAsignaciones($pdo);

// Endpoint API JSON interno para consultar detalle de alumnos en modales
if (isset($_GET['api']) && $_GET['api'] === 'alumnos') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $idAsignacion = (int) ($_GET['id'] ?? 0);
    echo json_encode(obtenerDetalleAlumnosAsignacion($pdo, $idAsignacion), JSON_UNESCAPED_UNICODE);
    exit;
}

// Endpoint para descarga de plantilla institucional (Excel XLSX o CSV) para alumnos
if (isset($_GET['accion']) && in_array($_GET['accion'], ['descargar_plantilla_xlsx', 'descargar_plantilla_csv'], true)) {
    $idAsignacion = (int) ($_GET['id'] ?? 0);
    $asig = obtenerAsignacionPorId($pdo, $idAsignacion);
    if (!$asig) {
        http_response_code(404);
        exit('Asignación académica no encontrada.');
    }
    if ($_GET['accion'] === 'descargar_plantilla_xlsx') {
        descargarPlantillaXlsxGrupo($asig);
    } else {
        descargarPlantillaCsvGrupo($asig);
    }
}

// Parámetros de búsqueda y filtros
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$periodo  = trim((string) ($_GET['periodo'] ?? ''));
$nivel    = trim((string) ($_GET['nivel'] ?? ''));
$grupo    = trim((string) ($_GET['grupo'] ?? ''));
$docente  = trim((string) ($_GET['docente'] ?? ''));
$estado   = trim((string) ($_GET['estado'] ?? ''));
if (!in_array($estado, ['Activa', 'Inactiva'], true)) {
    $estado = '';
}

// Consultas para la vista con paginación SQL
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$totalAsignacionesFiltradas = contarAsignaciones($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado);
$paginacionAsig = calcularParametrosPaginacion($totalAsignacionesFiltradas, $pagina, 5);
$asignaciones  = obtenerAsignaciones($pdo, $busqueda, $periodo, $nivel, $grupo, $docente, $estado, $paginacionAsig['por_pagina'], $paginacionAsig['desplazamiento']);
$stats         = obtenerEstadisticasAsignaciones($pdo);
$periodos      = obtenerPeriodosAsignables($pdo);
$periodosOperativos = obtenerPeriodosOperativos($pdo);
$nivelesPorPeriodo = obtenerNivelesVinculadosPeriodosAsignaciones($pdo, array_map(
    static fn(array $item): int => (int) $item['id_periodo'],
    $periodos
));
$niveles       = obtenerNivelesAsignables($pdo);
$grupos        = obtenerGruposAsignables($pdo);
$docentes      = obtenerDocentesAsignables($pdo);

// Token CSRF
$csrfToken = obtenerCsrfTokenAsignaciones();

// Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr(trim($nombreCoordinador), 0, 2));

// Query string para mantener filtros en botones de exportación
$paramsExport = [
    'busqueda' => $busqueda,
    'periodo'  => $periodo,
    'nivel'    => $nivel,
    'grupo'    => $grupo,
    'docente'  => $docente,
    'estado'   => $estado,
];
$queryStringExport = http_build_query(array_filter($paramsExport, fn($v) => $v !== ''));
$exportPrefix = $queryStringExport !== '' ? '&' . $queryStringExport : '';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Asignaciones Académicas | Control de Asistencia QR</title>
  <meta name="description" content="Central de asignación de periodos escolares, niveles, grupos, docentes y alumnos.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos Globales del Panel y Específicos del Módulo -->
  <link rel="stylesheet" href="../../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/asignaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/asignaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/asignaciones-modal-alumnos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/asignaciones-modal-alumnos.css') ?>&t=<?= time() ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>&t=<?= time() ?>">
</head>

<body class="preload">
  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'asignaciones';
    require_once __DIR__ . '/../../menu.php';
    ?>

    <!-- Contenido Principal -->
    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">

      <!-- Barra Superior Header -->
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Alternar menú lateral" title="Alternar menú lateral">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <div class="header-title-box">
            <h1>Asignaciones Académicas</h1>
            <p>Control centralizado de periodos, niveles, grupos, maestros y alumnos</p>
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
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span id="currentDate">--</span>
          </div>
        </div>
      </header>

      <div class="asignaciones-container">
        <!-- Breadcrumbs -->
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li><a href="../PanelCoordinador.php" class="breadcrumb-link">
            <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            </svg>
            Panel Principal
          </a></li>
            <li><span class="breadcrumb-separator" aria-hidden="true">/</span><span class="breadcrumb-current" aria-current="page">Asignaciones</span></li>
          </ol>
        </nav>

        <!-- Notificaciones Flash PRG -->
        <?= renderizarContenedorNotificaciones() ?>

        <!-- Cabecera del Módulo -->
        <div class="module-header">
          <div class="module-title">
            <h2>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);">
                <!-- Birrete de graduación -->
                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                <path d="M20 9.5v5"></path>
                <!-- Cabeza -->
                <circle cx="12" cy="11.5" r="3.5"></circle>
                <!-- Cuerpo / Toga / Cuello en V -->
                <path d="M4 22v-1.5c0-3 2.5-4.5 5.5-5.5l2.5 2.5 2.5-2.5c3 1 5.5 2.5 5.5 5.5v1.5"></path>
              </svg>
              Grupos y Asignaciones por Periodo
            </h2>
            <p>Cada grupo tiene un solo maestro asignado por ciclo escolar. Inscriba y administre alumnos fácilmente.</p>
          </div>

          <div class="module-actions">
            <button type="button" class="btn-primary-action" id="abrirCrearAsignacion">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
              </svg>
              Asignar Docente a Grupo
            </button>
          </div>
        </div>

        <!-- Tarjetas de Estadísticas (Stats Chips) -->
        <div class="stats-grid">
          <div class="stat-chip">
            <div class="stat-chip-icon primary">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Total Asignaciones</span>
              <span class="stat-chip-value"><?= number_format($stats['total']) ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon success">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Grupos Activos</span>
              <span class="stat-chip-value"><?= number_format($stats['activas']) ?></span>
            </div>
          </div>

          <div class="stat-chip stat-chip-inactive">
            <div class="stat-chip-icon muted">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Grupos Inactivos</span>
              <span class="stat-chip-value"><?= number_format($stats['inactivas']) ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon info">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Docentes con Asignación</span>
              <span class="stat-chip-value"><?= number_format($stats['docentes']) ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon teal">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Alumnos Inscritos</span>
              <span class="stat-chip-value" id="statAlumnosInscritos"><?= number_format($stats['alumnos']) ?></span>
            </div>
          </div>
        </div>

        <!-- Barra de Búsqueda, Filtrado y Exportación -->
        <section class="toolbar-card filter-toolbar">
          <form class="toolbar-form" id="formFiltrosAsignaciones" method="get" action="Index.php">
              <!-- Búsqueda en Vivo -->
              <div class="search-wrapper">
                <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" class="search-input" id="buscarAsignacion" name="busqueda" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar por nivel, grupo o docente..." autocomplete="off">
              </div>

              <!-- Filtros Desplegables -->
              <div class="filters-group">
                <!-- Filtro Periodo -->
                <select name="periodo" id="filtroPeriodo" class="filter-select filter-periodo-asignaciones" aria-label="Filtrar por Periodo Escolar">
                  <option value="">Todos los periodos vigentes</option>
                  <?php foreach ($periodosOperativos as $item): ?>
                    <?php
                    $anioInicio = substr((string) $item['fecha_inicio'], 0, 4);
                    $anioFin = substr((string) $item['fecha_fin'], 0, 4);
                    $aniosPeriodo = $anioInicio === $anioFin ? $anioInicio : $anioInicio . '–' . $anioFin;
                    ?>
                    <option value="<?= $item['id_periodo'] ?>" <?= $periodo === (string) $item['id_periodo'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($item['nombre'] . ' (' . $aniosPeriodo . ')', ENT_QUOTES, 'UTF-8') ?> <?= $item['estado'] === 'Pausado' ? '(Pausado)' : '' ?>
                    </option>
                  <?php endforeach; ?>
                </select>

                <!-- Filtro Nivel -->
                <select name="nivel" id="filtroNivel" class="filter-select" aria-label="Filtrar por Nivel">
                  <option value="">Todos los niveles</option>
                  <?php foreach ($niveles as $item): ?>
                    <option value="<?= $item['id_nivel'] ?>" <?= $nivel === (string) $item['id_nivel'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($item['nombre_level'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>

                <!-- Filtro Estado -->
                <select name="estado" id="filtroEstado" class="filter-select" aria-label="Filtrar por Estado de Asignación">
                  <option value="">Todos los estados</option>
                  <option value="Activa" <?= $estado === 'Activa' ? 'selected' : '' ?>>Activas</option>
                  <option value="Inactiva" <?= $estado === 'Inactiva' ? 'selected' : '' ?>>Inactivas</option>
                </select>

                <a class="btn-reset" id="btnLimpiarAsignaciones" href="Index.php" title="Limpiar todos los filtros">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                  Limpiar
                </a>

                <!-- Botones de Exportación Oficiales -->
                <div class="export-actions">
                <span class="export-label">Exportar:</span>
                  <a href="Index.php?exportar=excel<?= $exportPrefix ?>" id="btnExportExcel" class="btn-export excel" title="Exportar asignaciones a Microsoft Excel (.xlsx)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="8" y1="13" x2="16" y2="17"></line>
                      <line x1="16" y1="13" x2="8" y2="17"></line>
                    </svg>
                    Excel
                  </a>
                  <a href="Index.php?exportar=pdf<?= $exportPrefix ?>" id="btnExportPdf" class="btn-export pdf" title="Exportar reporte de asignaciones a PDF">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <path d="M9 15h6"></path>
                      <path d="M9 11h6"></path>
                    </svg>
                    PDF
                  </a>
                  <a href="Index.php?exportar=csv<?= $exportPrefix ?>" id="btnExportCsv" class="btn-export csv" title="Exportar datos a CSV UTF-8">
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
        </section>

        <!-- Tarjeta de la Tabla de Asignaciones -->
        <section class="table-card">
          <!-- Tabla de Resultados -->
          <div class="table-responsive">
            <table class="custom-table" aria-label="Tabla de asignaciones académicas">
              <thead>
                <tr>
                  <th scope="col" style="width: 60px;">#</th>
                  <th scope="col">Periodo Escolar</th>
                  <th scope="col">Nivel / Grupo</th>
                  <th scope="col">Horario y Días</th>
                  <th scope="col">Maestro Asignado</th>
                  <th scope="col">Alumnos</th>
                  <th scope="col">Estado</th>
                  <th scope="col" class="col-acciones" style="text-align: center;">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($asignaciones)): ?>
                  <tr>
                    <td colspan="8" class="empty-state">
                      <div class="empty-state-content">
                        <div class="empty-state-icon">
                          <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="8" y1="12" x2="16" y2="12"></line>
                          </svg>
                        </div>
                        <p>No se encontraron asignaciones.</p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php $numAsig = $paginacionAsig['desplazamiento'] + 1; foreach ($asignaciones as $a): ?>
                    <?php
                    $tieneHorarioA = !empty($a['hora_inicio']) && !empty($a['hora_fin']);
                    $textoHorasA = $tieneHorarioA
                        ? substr((string) $a['hora_inicio'], 0, 5) . ' - ' . substr((string) $a['hora_fin'], 0, 5) . ' hrs'
                        : 'Horario libre';
                    $textoDiasA = !empty($a['dias_semana']) ? (string) $a['dias_semana'] : 'Días no especificados';
                    ?>
                    <tr data-id-asignacion="<?= (int) $a['id_asignacion_docente'] ?>">
                      <td style="font-weight: 700; color: var(--text-muted);">
                        <?= $numAsig++ ?>
                      </td>
                      <td>
                        <div class="periodo-meta">
                          <strong><?= htmlspecialchars($a['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></strong>
                          <span>Vigencia: <?= htmlspecialchars($a['fecha_inicio'] . ' a ' . $a['fecha_fin'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                      </td>
                      <td>
                        <?= repAcadRenderizarBadgeGrupoNivel($a['nombre_grupo'], $a['nombre_level'], 'badge-nivel') ?>
                      </td>
                      <td>
                        <div class="asig-horario-cell">
                          <div class="asig-horario-dias">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            <span><?= htmlspecialchars($textoDiasA, ENT_QUOTES, 'UTF-8') ?></span>
                          </div>
                          <div class="asig-horario-horas">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            <span><?= htmlspecialchars($textoHorasA, ENT_QUOTES, 'UTF-8') ?></span>
                          </div>
                        </div>
                      </td>
                      <td>
                        <div class="docente-info">
                          <strong><?= htmlspecialchars($a['docente_nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                          <span class="docente-contacto">
                            <?= htmlspecialchars($a['correo_institucional'], ENT_QUOTES, 'UTF-8') ?><br>
                            Tel: <?= htmlspecialchars((string) ($a['telefono'] ?? 'Sin registrar'), ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        </div>
                      </td>
                      <td>
                        <span class="alumnos-count-badge">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                          <span class="alumnos-count-text"><?= (int) $a['total_alumnos'] ?> inscritos</span>
                        </span>
                      </td>
                      <td>
                        <span class="status-badge <?= $a['estado'] === 'Activa' ? 'activo' : 'inactivo' ?>">
                          <span class="status-dot"></span>
                          <?= htmlspecialchars($a['estado'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </td>
                      <td class="cell-acciones">
                        <div class="table-actions-cell">
                          <button type="button" class="btn-action-sm reasignar btn-reasignar"
                            data-id="<?= $a['id_asignacion_docente'] ?>"
                            data-numero-docente="<?= htmlspecialchars((string) ($a['numero_docente'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            data-docente="<?= htmlspecialchars($a['docente_nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            data-grupo="<?= htmlspecialchars($a['nombre_level'] . ' — ' . $a['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                            data-dias="<?= htmlspecialchars((string) ($a['dias_semana'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            data-inicio="<?= htmlspecialchars((string) ($a['hora_inicio'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            data-fin="<?= htmlspecialchars((string) ($a['hora_fin'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            title="Reasignar docente a este grupo"
                            aria-label="Reasignar docente">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <path d="M4 7h16l-3-3"></path>
                              <path d="M20 17H4l3 3"></path>
                            </svg>
                          </button>

                          <button type="button" class="btn-action-sm alumnos btn-alumnos-grupo"
                            data-id="<?= $a['id_asignacion_docente'] ?>"
                            title="Inscribir alumnos al grupo"
                            aria-label="Inscribir alumnos">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <!-- Birrete superior y borla -->
                              <path d="M12 2L2 6.5l10 4.5 10-4.5L12 2z"></path>
                              <path d="M5.5 8.1V12a1.5 1.5 0 0 0 1 1.4v2.1a1 1 0 0 0 2 0v-2.1a1.5 1.5 0 0 0 1-1.4V8.1"></path>
                              <path d="M7 8.8v2.2a5 5 0 0 0 10 0V8.8"></path>
                              <!-- Busto del estudiante -->
                              <path d="M3 21v-1a5 5 0 0 1 5-5h8a5 5 0 0 1 5 5v1"></path>
                              <path d="M9 15l3 3 3-3"></path>
                            </svg>
                          </button>

                          <?php if ($a['estado'] === 'Activa'): ?>
                            <button type="button" class="btn-action-sm desactivar btn-toggle-docente"
                              data-id="<?= $a['id_asignacion_docente'] ?>"
                              data-estado="Activa"
                              data-docente="<?= htmlspecialchars($a['docente_nombre'], ENT_QUOTES, 'UTF-8') ?>"
                              data-grupo="<?= htmlspecialchars($a['nombre_level'] . ' — ' . $a['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                              title="Desactivar asignación"
                              aria-label="Desactivar asignación">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="8" y1="12" x2="16" y2="12"></line>
                              </svg>
                            </button>
                          <?php else: ?>
                            <button type="button" class="btn-action-sm activar btn-toggle-docente"
                              data-id="<?= $a['id_asignacion_docente'] ?>"
                              data-estado="Inactiva"
                              data-docente="<?= htmlspecialchars($a['docente_nombre'], ENT_QUOTES, 'UTF-8') ?>"
                              data-grupo="<?= htmlspecialchars($a['nombre_level'] . ' — ' . $a['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                              title="Activar asignación"
                              aria-label="Activar asignación">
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
              <?php if ($busqueda !== '' || $periodo !== '' || $nivel !== '' || $grupo !== '' || $docente !== '' || $estado !== ''): ?>
                Mostrando <strong><?= count($asignaciones) ?></strong> de <?= $totalAsignacionesFiltradas ?> asignación<?= $totalAsignacionesFiltradas === 1 ? '' : 'es' ?> filtrada<?= $totalAsignacionesFiltradas === 1 ? '' : 's' ?> (Catálogo total: <?= (int) ($stats['total'] ?? $totalAsignacionesFiltradas) ?>)
              <?php else: ?>
                Mostrando <strong><?= count($asignaciones) ?></strong> de <?= $totalAsignacionesFiltradas ?> asignación<?= $totalAsignacionesFiltradas === 1 ? '' : 'es' ?> en catálogo
              <?php endif; ?>
            </span>
            <?= renderizarPaginacion($paginacionAsig['pagina_actual'], $paginacionAsig['total_paginas'], $paramsExport) ?>
            <span>ASISTENCIA QR &bull; Programa de Inglés</span>
          </div>
        </section>
      </div>
    </main>
  </div>

  <!-- Modal 1: Asignar / Reasignar Docente a Grupo -->
  <div class="modal-overlay" id="modalDocente" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <h3 id="tituloDocente">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
          Asignar Docente a Grupo
        </h3>
        <button type="button" class="modal-close-btn" data-cerrar aria-label="Cerrar modal">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>
      <form action="Procesar.php" method="post" id="formCrearAsignacion" class="form-validable" data-validar-form novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="accion" id="accionDocente" value="crear_docente">
        <input type="hidden" name="id_asignacion_docente" id="idAsignacionDocente">

        <div class="modal-body">
          <div class="form-group">
            <label for="periodoDocente">Periodo Escolar Vigente</label>
            <select name="id_periodo" id="periodoDocente" required data-validar="select" data-etiqueta="el periodo escolar">
              <option value="" selected>-- Seleccione un periodo --</option>
              <?php foreach ($periodos as $item): ?>
                <option value="<?= $item['id_periodo'] ?>">
                  <?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($item['fecha_inicio'] . ' al ' . $item['fecha_fin'], ENT_QUOTES, 'UTF-8') ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <div id="periodoNivelesHint" class="periodo-niveles-hint" hidden>
              <span class="periodo-niveles-hint-label">Niveles habilitados en este periodo:</span>
              <div class="periodo-niveles-hint-chips"></div>
              <span class="periodo-niveles-hint-note">Solo se destacan; puede inscribir cualquier nivel activo para recursamiento.</span>
            </div>
          </div>

          <div class="form-group">
            <label for="grupoDocente">Grupo</label>
            <select name="id_grupo" id="grupoDocente" required data-validar="select" data-etiqueta="el grupo">
              <option value="" selected>-- Seleccione un grupo --</option>
              <?php foreach ($grupos as $item): ?>
                <option value="<?= $item['id_grupo'] ?>">
                  <?= htmlspecialchars($item['nombre_level'] . ' — ' . $item['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="docenteSeleccionado">Maestro / Docente</label>
            <select name="numero_docente" id="docenteSeleccionado" required data-validar="select" data-etiqueta="el docente asignado">
              <option value="" selected>-- Seleccione un docente --</option>
              <?php foreach ($docentes as $item): ?>
                <option value="<?= htmlspecialchars($item['numero_docente'], ENT_QUOTES, 'UTF-8') ?>">
                  <?= htmlspecialchars($item['nombre_completo'] . ' — ' . $item['correo_institucional'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Campos de Horario Institucional Obligatorios: Días de Clase -->
          <div class="form-group">
            <label id="lblDiasSemana">Días de Clase *</label>

            <!-- Fila única con los 6 días: L, M, M, J, V, S -->
            <div class="dias-checkbox-grid dias-fila-unica" role="group" aria-labelledby="lblDiasSemana">
              <?php
              $diasCatalogo = [
                ['dia' => 'Lunes',     'letra' => 'L'],
                ['dia' => 'Martes',    'letra' => 'M'],
                ['dia' => 'Miércoles', 'letra' => 'M'],
                ['dia' => 'Jueves',    'letra' => 'J'],
                ['dia' => 'Viernes',   'letra' => 'V'],
                ['dia' => 'Sábado',    'letra' => 'S']
              ];
              foreach ($diasCatalogo as $item):
              ?>
                <label class="dia-checkbox-card dia-card-compacta" title="<?= $item['dia'] ?>">
                  <input type="checkbox" name="dias_seleccionados[]" value="<?= $item['dia'] ?>" class="chk-dia-semana" data-dia="<?= $item['dia'] ?>">
                  <span class="dia-texto"><?= $item['letra'] ?></span>
                </label>
              <?php endforeach; ?>
            </div>

            <!-- Campo sincronizado para validación institucional y persistencia -->
            <input type="hidden" name="dias_semana" id="diasSemanaDocente" required data-validar="texto" data-etiqueta="al menos un día de clase">
            <small class="dias-resumen-texto" id="diasResumenTexto">
              Ningún día seleccionado.
            </small>
          </div>

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
            <div class="form-group">
              <label for="horaInicioDocente">Hora Inicio *</label>
              <div class="time-picker-compact" id="pickerInicio">
                <input type="hidden" name="hora_inicio" id="horaInicioDocente" required>
                <div class="time-compact-display">
                  <span class="time-segment active" data-unit="hora" title="Clic para seleccionar y ajustar horas">07</span>
                  <span class="time-compact-sep">:</span>
                  <span class="time-segment" data-unit="minuto" title="Clic para seleccionar y ajustar minutos">00</span>
                  <div class="time-ampm-wrapper">
                    <button type="button" class="btn-ampm-pill" data-unit="ampm" title="Clic para cambiar AM/PM">AM</button>
                    <div class="ampm-dropdown-menu">
                      <button type="button" class="ampm-opt" data-val="AM">AM</button>
                      <button type="button" class="ampm-opt" data-val="PM">PM</button>
                    </div>
                  </div>
                </div>
                <div class="time-compact-arrows">
                  <button type="button" class="btn-arrow-compact btn-arrow-up" data-action="up" aria-label="Aumentar">▲</button>
                  <button type="button" class="btn-arrow-compact btn-arrow-down" data-action="down" aria-label="Disminuir">▼</button>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label for="horaFinDocente">Hora Término *</label>
              <div class="time-picker-compact" id="pickerFin">
                <input type="hidden" name="hora_fin" id="horaFinDocente" required>
                <div class="time-compact-display">
                  <span class="time-segment active" data-unit="hora" title="Clic para seleccionar y ajustar horas">09</span>
                  <span class="time-compact-sep">:</span>
                  <span class="time-segment" data-unit="minuto" title="Clic para seleccionar y ajustar minutos">00</span>
                  <div class="time-ampm-wrapper">
                    <button type="button" class="btn-ampm-pill" data-unit="ampm" title="Clic para cambiar AM/PM">AM</button>
                    <div class="ampm-dropdown-menu">
                      <button type="button" class="ampm-opt" data-val="AM">AM</button>
                      <button type="button" class="ampm-opt" data-val="PM">PM</button>
                    </div>
                  </div>
                </div>
                <div class="time-compact-arrows">
                  <button type="button" class="btn-arrow-compact btn-arrow-up" data-action="up" aria-label="Aumentar">▲</button>
                  <button type="button" class="btn-arrow-compact btn-arrow-down" data-action="down" aria-label="Disminuir">▼</button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn-secondary" data-cerrar>Cancelar</button>
          <button class="btn-primary" type="submit">Guardar Asignación</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal 2: Gestión de Alumnos del Grupo (Modular y Reutilizable) -->
  <?php
  $csrfTokenAsignacionesModal = $csrfToken;
  $origenVista = 'asignaciones';
  require __DIR__ . '/ModalInscripcionAlumnos.php';
  ?>

  <!-- Modal 3: Confirmar Activación / Desactivación de Asignación Docente -->
  <div class="modal-backdrop" id="modalConfirmarEstadoAsignacion" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfirmarAsignacion" aria-hidden="true">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="tituloModalConfirmarAsignacion">
          <svg id="toggleAsignacionIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #dc2626;" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <span id="tituloModalConfirmarAsignacionTexto">Confirmar Cambio de Estado</span>
        </h3>
        <button type="button" class="modal-close-btn" data-cerrar-toggle aria-label="Cerrar ventana">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <div class="modal-body">
        <p id="toggleAsignacionMensaje" class="confirmar-pregunta">
          ¿Está seguro de que desea cambiar el estado de esta asignación docente?
        </p>
        <div class="confirmar-detalle-box warning-info" id="confirmarDetalleBoxAsignacion">
          <p id="confirmarDetalleTextoAsignacion" class="confirmar-detalle-texto"></p>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" data-cerrar-toggle>Cancelar</button>
        <button type="button" class="btn-danger" id="btnSubmitConfirmarAsignacion">Sí, Desactivar Asignación</button>
      </div>
    </div>
  </div>

  <!-- Modal 4: Confirmar desactivación de inscripción en el grupo -->
  <div class="modal-backdrop" id="modalConfirmarBajaAlumno" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfirmarBaja" aria-hidden="true" style="z-index: 10005;">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="tituloModalConfirmarBaja">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #dc2626;" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          Desactivar inscripción
        </h3>
        <button type="button" class="modal-close-btn" data-cerrar-baja aria-label="Cerrar ventana">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <div class="modal-body">
        <p id="mensajeConfirmarBaja" class="confirmar-pregunta">
          ¿Desea desactivar la inscripción de este alumno en el grupo?
        </p>
        <div class="confirmar-detalle-box warning-info">
          <p class="confirmar-detalle-texto">La inscripción en este grupo dejará de estar activa. El alumno conservará su cuenta y su historial de asistencias.</p>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" data-cerrar-baja>Cancelar</button>
        <button type="button" class="btn-danger" id="btnSubmitConfirmarBaja">Sí, desactivar inscripción</button>
      </div>
    </div>
  </div>

  <!-- Modal 5: Cambiar / Transferir Alumno de Grupo -->
  <div class="modal-backdrop" id="modalConfirmarCambioGrupo" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfirmarCambio" aria-hidden="true" style="z-index: 10005;">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="tituloModalConfirmarCambio">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #2563eb;" aria-hidden="true">
            <polyline points="17 1 21 5 17 9"></polyline>
            <path d="M3 11V9a4 4 0 0 1 4-4h14"></path>
            <polyline points="7 23 3 19 7 15"></polyline>
            <path d="M21 13v2a4 4 0 0 1-4 4H3"></path>
          </svg>
          Cambiar Alumno de Grupo
        </h3>
        <button type="button" class="modal-close-btn" data-cerrar-cambio aria-label="Cerrar ventana">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <div class="modal-body">
        <p id="mensajeConfirmarCambio" style="font-size: 0.95rem; line-height: 1.5; color: var(--text-main, #262626);">
          Seleccione el nuevo grupo al que desea transferir al alumno:
        </p>
        
        <div class="form-group" style="margin-top: 1rem;">
          <label for="selectNuevoGrupoModal" style="font-weight: 600; font-size: 0.88rem; color: var(--text-main); margin-bottom: 0.4rem; display: block;">
            Grupo Destino
          </label>
          <select id="selectNuevoGrupoModal" class="form-input" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1.5px solid var(--border-color); border-radius: 8px; font-size: 0.9rem;">
          </select>
        </div>

        <p class="form-hint" style="margin-top: 0.75rem; color: var(--text-muted); font-size: 0.82rem;">
          Al transferir el alumno se actualizará su grupo activo conservando el registro histórico de periodos anteriores.
        </p>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" data-cerrar-cambio>Cancelar</button>
        <button type="button" class="btn-primary" id="btnSubmitConfirmarCambio" style="background: #2563eb;">Sí, Cambiar Grupo</button>
      </div>
    </div>
  </div>

  <!-- Formulario Invisible para Peticiones POST Seguras (Toggle, Baja, Cambio) -->
  <form action="Procesar.php" method="post" id="formAccion" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="accion" id="accionRapida">
  </form>

  <!-- Datos puente a JavaScript -->
  <script>
    window.gruposAsignables = <?= json_encode($grupos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    window.nivelesPorPeriodo = <?= json_encode($nivelesPorPeriodo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  </script>
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/coordinador/asignaciones-modal-alumnos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/asignaciones-modal-alumnos.js') ?>&t=<?= time() ?>"></script>
  <script src="../../assets/js/coordinador/asignaciones-inscripcion-manual.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/asignaciones-inscripcion-manual.js') ?>&t=<?= time() ?>"></script>
  <script src="../../assets/js/coordinador/asignaciones-inscripcion-csv.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/asignaciones-inscripcion-csv.js') ?>&t=<?= time() ?>"></script>
  <script src="../../assets/js/compartido/busqueda_automatica.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/busqueda_automatica.js') ?>"></script>
    <script src="../../assets/js/coordinador/asignaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/asignaciones.js') ?>"></script>
</body>

</html>
