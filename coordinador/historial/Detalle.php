<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Historial de Periodos Escolares
 * Archivo: Detalle.php
 * Responsabilidad: Vista de consulta inmutable del periodo archivado con pestañas de Docentes y Alumnos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';

require_once __DIR__ . '/ConsultasHistorial.php';
require_once __DIR__ . '/ExportadorHistorial.php';

$idPeriodo = (int) ($_GET['id'] ?? 0);
$resumen = obtenerResumenPeriodoHistorial($pdo, $idPeriodo);

if (!$resumen) {
    notificarError('El periodo escolar solicitado no existe o no se encuentra archivado.');
    redirigirPRG('Index.php');
}

$tab = trim((string) ($_GET['tab'] ?? 'docentes'));
if (!in_array($tab, ['docentes', 'alumnos'], true)) {
    $tab = 'docentes';
}

$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroNivel = trim((string) ($_GET['nivel'] ?? ''));
$filtroCarrera = trim((string) ($_GET['carrera'] ?? ''));
$filtroGrupo = trim((string) ($_GET['grupo'] ?? ''));
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

// Exportaciones XLSX, PDF y CSV
if (isset($_GET['exportar'])) {
    $tipoExp = (string) $_GET['exportar'];

    if ($tipoExp === 'xlsx') {
        if ($tab === 'docentes') {
            exportarDocentesHistorialXlsx($pdo, $idPeriodo, $busqueda, $filtroNivel, $resumen['nombre'], $filtroGrupo);
        } else {
            exportarAlumnosHistorialXlsx($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroCarrera, $resumen['nombre'], $filtroGrupo);
        }
    } elseif ($tipoExp === 'csv') {
        if ($tab === 'docentes') {
            exportarDocentesHistorialCsv($pdo, $idPeriodo, $busqueda, $filtroNivel, $resumen['nombre'], $filtroGrupo);
        } else {
            exportarAlumnosHistorialCsv($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroCarrera, $resumen['nombre'], $filtroGrupo);
        }
    }
}

// Cargar datos según pestaña con paginación estándar de 5 registros
if ($tab === 'docentes') {
    $totalRegistros = contarDocentesPeriodoHistorial($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroGrupo);
    $paginacion = calcularParametrosPaginacion($totalRegistros, $pagina, 5);
    $registros = obtenerDocentesPeriodoHistorial($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroGrupo, $paginacion['por_pagina'], $paginacion['desplazamiento']);
} else {
    $totalRegistros = contarAlumnosPeriodoHistorial($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroCarrera, $filtroGrupo);
    $paginacion = calcularParametrosPaginacion($totalRegistros, $pagina, 5);
    $registros = obtenerAlumnosPeriodoHistorial($pdo, $idPeriodo, $busqueda, $filtroNivel, $filtroCarrera, $filtroGrupo, $paginacion['por_pagina'], $paginacion['desplazamiento']);
}

// Grupos disponibles en el periodo para el selector de filtros
$gruposDisponibles = obtenerGruposPeriodoHistorial($pdo, $idPeriodo);

// Niveles para filtro
$stmtNiveles = $pdo->query("SELECT nombre_level FROM niveles ORDER BY id_nivel ASC");
$nivelesDisponibles = $stmtNiveles->fetchAll(PDO::FETCH_COLUMN);

// Carreras para filtro (si pestaña alumnos)
$stmtCarreras = $pdo->query("SELECT nombre FROM carreras ORDER BY nombre ASC");
$carrerasDisponibles = $stmtCarreras->fetchAll(PDO::FETCH_COLUMN);

// Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));

$urlBaseAssets = '../../';
$tituloPagina = 'Detalle de Historial: ' . $resumen['nombre'] . ' | ASISTENCIA QR';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="Detalle del periodo escolar archivado: docentes, grupos y alumnos.">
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
  <link rel="stylesheet" href="../../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/periodos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/periodos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
  <style>
    .historial-tabs {
      display: flex;
      gap: 0.5rem;
      margin-bottom: 1.25rem;
      border-bottom: 1px solid var(--border-color, #e5e7eb);
      padding-bottom: 0.5rem;
    }
    .historial-tab-btn {
      padding: 0.6rem 1.2rem;
      border-radius: 6px;
      font-size: 0.9rem;
      font-weight: 500;
      text-decoration: none;
      color: var(--text-muted, #865d86);
      background: transparent;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
    }
    .historial-tab-btn.active {
      color: #ffffff;
      background: var(--color-primary, #db2777);
    }
    .historial-tab-btn:hover:not(.active) {
      background: var(--bg-hover, rgba(255, 255, 255, 0.06));
      color: var(--text-main, #27102a);
    }
    .badge-nivel {
      display: inline-block;
      padding: 0.2rem 0.5rem;
      border-radius: 4px;
      font-weight: 600;
      font-size: 0.78rem;
      background: var(--bg-hover, #f3f4f6);
      color: var(--text-main, #374151);
    }
    .badge-count {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 28px;
      height: 26px;
      padding: 0 0.5rem;
      border-radius: 99px;
      background: rgba(219, 39, 119, 0.12);
      color: var(--color-primary, #db2777);
      font-weight: 700;
      font-size: 0.82rem;
    }
    .badge-asistencia {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
      padding: 0.25rem 0.65rem;
      border-radius: 99px;
      font-size: 0.8rem;
      font-weight: 700;
      letter-spacing: 0.02em;
      white-space: nowrap;
    }
    .badge-asistencia.asist-optima {
      background: rgba(16, 185, 129, 0.14);
      color: #10b981;
      border: 1px solid rgba(16, 185, 129, 0.35);
    }
    .badge-asistencia.asist-regular {
      background: rgba(245, 158, 11, 0.14);
      color: #f59e0b;
      border: 1px solid rgba(245, 158, 11, 0.35);
    }
    .badge-asistencia.asist-critica {
      background: rgba(239, 68, 68, 0.14);
      color: #ef4444;
      border: 1px solid rgba(239, 68, 68, 0.35);
    }
    html[data-theme="oscuro"] .badge-nivel {
      background: rgba(255, 255, 255, 0.06);
      color: #e2e8f0;
    }
  </style>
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
            <h1><?= htmlspecialchars($resumen['nombre'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p>Ciclo escolar archivado • <strong>Solo Consulta</strong></p>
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
            <li><a href="Index.php" class="breadcrumb-link">Historial</a></li>
            <li class="breadcrumb-separator" aria-hidden="true">/</li>
            <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($resumen['nombre'], ENT_QUOTES, 'UTF-8') ?></li>
          </ol>
        </nav>

        <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
          <div>
            <h2 class="historial-detalle-titulo" style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-main);"><?= htmlspecialchars($resumen['nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="historial-detalle-subtitulo" style="font-size: 0.88rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">
              Vigencia del ciclo: <?= htmlspecialchars(date('d/m/Y', strtotime($resumen['fecha_inicio'])), ENT_QUOTES, 'UTF-8') ?> al <?= htmlspecialchars(date('d/m/Y', strtotime($resumen['fecha_fin'])), ENT_QUOTES, 'UTF-8') ?> • Estado: <strong>Archivado</strong>
            </p>
          </div>
          <a href="Index.php" class="btn-secondary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="19" y1="12" x2="5" y2="12"></line>
              <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Volver a Historial</span>
          </a>
        </div>

        <!-- Tarjetas de Resumen del Periodo -->
        <div class="stats-grid" style="margin-bottom: 1.5rem;">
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
              <span class="stat-chip-label">Grupos Impartidos</span>
              <span class="stat-chip-value"><?= (int) $resumen['total_grupos'] ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon success">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Docentes Asignados</span>
              <span class="stat-chip-value"><?= (int) $resumen['total_docentes'] ?></span>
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
              <span class="stat-chip-label">Alumnos Inscritos</span>
              <span class="stat-chip-value"><?= (int) $resumen['total_alumnos'] ?></span>
            </div>
          </div>

          <div class="stat-chip stat-chip-inactive">
            <div class="stat-chip-icon muted">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="9 11 12 14 22 4"></polyline>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Sesiones de Asistencia</span>
              <span class="stat-chip-value"><?= (int) ($resumen['total_sesiones'] ?? 0) ?></span>
            </div>
          </div>
        </div>

        <!-- Pestañas de Consulta -->
        <div class="historial-tabs">
          <a href="Detalle.php?id=<?= $idPeriodo ?>&tab=docentes" class="historial-tab-btn <?= $tab === 'docentes' ? 'active' : '' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <span>Docentes y Grupos (<?= (int) $resumen['total_docentes'] ?>)</span>
          </a>
          <a href="Detalle.php?id=<?= $idPeriodo ?>&tab=alumnos" class="historial-tab-btn <?= $tab === 'alumnos' ? 'active' : '' ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
            </svg>
            <span>Alumnos Inscritos (<?= (int) $resumen['total_alumnos'] ?>)</span>
          </a>
        </div>

        <!-- Barra de Filtros Contextual por Pestaña -->
        <div class="toolbar-card filter-toolbar">
          <form method="get" action="Detalle.php" class="toolbar-form">
            <input type="hidden" name="id" value="<?= $idPeriodo ?>">
            <input type="hidden" name="tab" value="<?= $tab ?>">

            <div class="toolbar-search-group">
              <div class="search-input-wrapper">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="busqueda" class="search-input"
                  placeholder="<?= $tab === 'docentes' ? 'Buscar docente o grupo...' : 'Buscar alumno o matrícula...' ?>" 
                  value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
              </div>

              <?php if (!empty($nivelesDisponibles)): ?>
              <select name="nivel" class="filter-select" onchange="this.form.submit()">
                <option value="">Todos los niveles</option>
                <?php foreach ($nivelesDisponibles as $niv): ?>
                  <option value="<?= $niv ?>" <?= $filtroNivel === $niv ? 'selected' : '' ?>><?= $niv ?></option>
                <?php endforeach; ?>
              </select>
              <?php endif; ?>

              <?php if (!empty($gruposDisponibles)): ?>
              <select name="grupo" class="filter-select" onchange="this.form.submit()">
                <option value="">Todos los grupos</option>
                <?php foreach ($gruposDisponibles as $grp): ?>
                  <option value="<?= htmlspecialchars($grp['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>" <?= $filtroGrupo === $grp['nombre_grupo'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($grp['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php endif; ?>

              <?php if ($tab === 'alumnos' && !empty($carrerasDisponibles)): ?>
              <select name="carrera" class="filter-select" onchange="this.form.submit()">
                <option value="">Todas las carreras</option>
                <?php foreach ($carrerasDisponibles as $car): ?>
                  <option value="<?= $car ?>" <?= $filtroCarrera === $car ? 'selected' : '' ?>><?= $car ?></option>
                <?php endforeach; ?>
              </select>
              <?php endif; ?>

              <?php if ($busqueda !== '' || $filtroNivel !== '' || $filtroCarrera !== '' || $filtroGrupo !== ''): ?>
              <a href="Detalle.php?id=<?= $idPeriodo ?>&tab=<?= $tab ?>" class="btn-filter-reset" title="Restablecer filtros">
                Limpiar
              </a>
              <?php endif; ?>
            </div>

            <div class="toolbar-actions">
              <span class="export-label">Exportar:</span>
              <a href="Detalle.php?id=<?= $idPeriodo ?>&tab=<?= $tab ?>&exportar=xlsx&busqueda=<?= urlencode($busqueda) ?>&nivel=<?= urlencode($filtroNivel) ?>&carrera=<?= urlencode($filtroCarrera) ?>&grupo=<?= urlencode($filtroGrupo) ?>" 
                class="btn-export excel" title="Exportar pestaña actual a Excel (.xlsx)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="8" y1="13" x2="16" y2="13"></line>
                  <line x1="8" y1="17" x2="16" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <span>Excel</span>
              </a>

              <a href="Detalle.php?id=<?= $idPeriodo ?>&tab=<?= $tab ?>&exportar=csv&busqueda=<?= urlencode($busqueda) ?>&nivel=<?= urlencode($filtroNivel) ?>&carrera=<?= urlencode($filtroCarrera) ?>&grupo=<?= urlencode($filtroGrupo) ?>" 
                class="btn-export csv" title="Exportar pestaña actual a CSV (.csv)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
                <span>CSV</span>
              </a>
            </div>
          </form>
        </div>

        <!-- Tabla de Datos Según Pestaña -->
        <div class="table-card">
          <div class="table-responsive">
            <?php if ($tab === 'docentes'): ?>
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width: 50px;">#</th>
                    <th>Nivel</th>
                    <th>Grupo</th>
                    <th>Docente</th>
                    <th>No. Identificador</th>
                    <th>Correo Institucional</th>
                    <th style="text-align: center;">Alumnos</th>
                    <th style="text-align: center;">Sesiones</th>
                    <th>Estado al Cierre</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($registros)): ?>
                    <tr>
                      <td colspan="9" style="text-align: center; padding: 3rem 1.5rem;">
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin: 0 auto; max-width: 480px;">
                          <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(219, 39, 119, 0.15); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 0.85rem;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <circle cx="12" cy="12" r="10"></circle>
                              <line x1="12" y1="8" x2="12" y2="12"></line>
                              <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                          </div>
                          <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main, #ffffff); margin: 0 0 0.4rem 0;">Sin docentes ni grupos registrados</h3>
                          <p style="font-size: 0.92rem; color: var(--text-muted, #9ca3af); line-height: 1.5; margin: 0;">No se encontraron docentes ni grupos asignados con los filtros seleccionados.</p>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $i = $paginacion['desplazamiento'] + 1; foreach ($registros as $r): ?>
                      <tr>
                        <td class="cell-numero"><?= $i++ ?></td>
                        <td><span class="badge-nivel"><?= htmlspecialchars($r['nombre_nivel'] ?? 'Sin nivel', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><strong><?= htmlspecialchars($r['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($r['docente_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><code><?= htmlspecialchars($r['numero_identificador'], ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><?= htmlspecialchars($r['docente_correo'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="text-align: center;"><span class="badge-count"><?= (int) $r['alumnos_inscritos'] ?></span></td>
                        <td style="text-align: center;">
                          <span class="badge-count" title="Total de sesiones finalizadas en este grupo"><?= (int) ($r['total_sesiones'] ?? 0) ?></span>
                        </td>
                        <td>
                          <span class="status-badge status-badge-inactive">
                            <span class="status-dot"></span>
                            <?= htmlspecialchars($r['estado_asignacion'], ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            <?php else: ?>
              <table class="data-table">
                <thead>
                  <tr>
                    <th style="width: 50px;">#</th>
                    <th>Matrícula</th>
                    <th>Alumno</th>
                    <th>Carrera</th>
                    <th>Semestre</th>
                    <th>Nivel Inglés</th>
                    <th>Grupo Inglés</th>
                    <th>Docente</th>
                    <th style="text-align: center;">Sesiones Grupo</th>
                    <th style="text-align: center;">Asistencias</th>
                    <th>Vigencia Inscripción</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($registros)): ?>
                    <tr>
                      <td colspan="11" style="text-align: center; padding: 3rem 1.5rem;">
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin: 0 auto; max-width: 480px;">
                          <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(219, 39, 119, 0.15); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 0.85rem;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <circle cx="12" cy="12" r="10"></circle>
                              <line x1="12" y1="8" x2="12" y2="12"></line>
                              <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                          </div>
                          <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main, #ffffff); margin: 0 0 0.4rem 0;">Sin alumnos inscritos</h3>
                          <p style="font-size: 0.92rem; color: var(--text-muted, #9ca3af); line-height: 1.5; margin: 0;">No se encontraron inscripciones de alumnos con los filtros seleccionados.</p>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $i = $paginacion['desplazamiento'] + 1; foreach ($registros as $r): ?>
                      <tr>
                        <td class="cell-numero"><?= $i++ ?></td>
                        <td><code><?= htmlspecialchars($r['matricula'], ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><strong><?= htmlspecialchars($r['alumno_nombre'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($r['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $r['semestre_actual'] ?>° "<?= htmlspecialchars($r['grupo_academico'], ENT_QUOTES, 'UTF-8') ?>"</td>
                        <td><span class="badge-nivel"><?= htmlspecialchars($r['nombre_nivel'] ?? 'Sin nivel', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><strong><?= htmlspecialchars($r['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($r['docente_grupo'] ?? 'Sin asignar', ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="text-align: center;">
                          <span class="badge-count" title="Total de sesiones impartidas a este grupo de inglés"><?= (int) $r['total_sesiones_grupo'] ?></span>
                        </td>
                        <td style="text-align: center;">
                          <?php
                          $totalSes = (int) $r['total_sesiones_grupo'];
                          $asist = (int) $r['total_asistencias_alumno'];
                          $faltas = (int) $r['total_faltas_alumno'];
                          $ret = (int) ($r['total_retardos_alumno'] ?? 0);
                          $pct = $totalSes > 0 ? round(($asist / $totalSes) * 100) : 0;
                          $badgeClase = $pct >= 80 ? 'asist-optima' : ($pct >= 70 ? 'asist-regular' : 'asist-critica');
                          ?>
                          <span class="badge-asistencia <?= $badgeClase ?>" title="<?= $asist ?> asistencias, <?= $faltas ?> faltas, <?= $ret ?> retardos de <?= $totalSes ?> sesiones del grupo">
                            <?= $asist ?> / <?= $totalSes ?> (<?= $pct ?>%)
                          </span>
                        </td>
                        <td>
                          <?= htmlspecialchars(date('d/m/Y', strtotime($r['fecha_inicio'])), ENT_QUOTES, 'UTF-8') ?> — 
                          <?= $r['fecha_fin'] ? htmlspecialchars(date('d/m/Y', strtotime($r['fecha_fin'])), ENT_QUOTES, 'UTF-8') : 'Finalizada' ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>

          <!-- Pie de Tabla con Paginador Institucional Condicional -->
          <div class="table-footer">
            <div class="table-footer-info">
              Mostrando <?= count($registros) ?> de <?= $totalRegistros ?> <?= $tab === 'docentes' ? 'asignaciones docentes' : 'alumnos inscritos' ?>
            </div>
            <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], [
                'id'       => $idPeriodo,
                'tab'      => $tab,
                'busqueda' => $busqueda,
                'nivel'    => $filtroNivel,
                'carrera'  => $filtroCarrera,
                'grupo'    => $filtroGrupo
            ]) ?>
            <span>ASISTENCIA QR &bull; Programa de Inglés</span>
          </div>
        </div>

      </div>
    </main>
  </div>

  <!-- Scripts Oficiales del Coordinador -->
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
</body>
</html>
