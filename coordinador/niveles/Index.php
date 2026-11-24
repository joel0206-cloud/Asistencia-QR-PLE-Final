<?php
/**
 * ASISTENCIA QR - Panel de Control del Coordinador
 * Módulo: Gestión de Niveles y Grupos
 * Archivo: Index.php
 * Responsabilidad: Orquestador y punto de entrada unificado para el catálogo de niveles académicos y grupos escolares con navegación por pestañas.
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

// Módulos especializados de grupos
require_once __DIR__ . '/../grupos/ConsultasGrupos.php';
require_once __DIR__ . '/../grupos/CrudGrupos.php';
require_once __DIR__ . '/../grupos/ExportadorGrupos.php';

$tabActivo = in_array($_GET['tab'] ?? '', ['niveles', 'grupos'], true) ? (string) $_GET['tab'] : 'niveles';
$seccionActiva = ($tabActivo === 'grupos') ? 'grupos' : 'niveles';

// Atender exportaciones según la pestaña activa antes de emitir HTML
if (isset($_GET['exportar'])) {
    if ($tabActivo === 'grupos') {
        manejarExportacionesGrupos($pdo);
    } else {
        manejarExportacionesNiveles($pdo);
    }
}

// Control estricto de caché para páginas administrativas
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// Estadísticas globales para las insignias de las pestañas
$totalNivelesBadge = contarNiveles($pdo);
$totalGruposBadge = contarGrupos($pdo);

// Inicialización defensiva de variables para ambas pestañas (elimina advertencias de Intelephense)
$csrfToken = '';
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
    $filtroEstado = '';
}
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

// Variables para la pestaña Grupos
$valoresFormCrear = [
    'id_nivel'     => '',
    'nombre_grupo' => '',
];
$filtroNivel = trim((string) ($_GET['nivel'] ?? ''));
$totalGruposFiltrados = 0;
$paginacionGrupos = calcularParametrosPaginacion(0, $pagina, 5);
$grupos = [];
$statsGrupos = ['total' => 0, 'activos' => 0, 'inactivos' => 0, 'con_alumnos' => 0];
$nivelesActivos = [];
$todosNiveles = [];
$paramsFiltroGrupos = ['tab' => 'grupos'];
$queryExportGrupos = '&tab=grupos';

// Variables para la pestaña Niveles
$filtroGrupos = trim((string) ($_GET['grupos'] ?? ''));
if (!in_array($filtroGrupos, ['con_grupos', 'sin_grupos'], true)) {
    $filtroGrupos = '';
}
$totalNivelesFiltrados = 0;
$paginacionNiv = calcularParametrosPaginacion(0, $pagina, 5);
$niveles = [];
$statsNiveles = ['total' => 0, 'activos' => 0, 'inactivos' => 0, 'con_grupos' => 0];
$paramsFiltroNiv = ['tab' => 'niveles'];
$queryExportNiveles = '&tab=niveles';

// Carga de datos según la pestaña activa
if ($tabActivo === 'grupos') {
    $csrfToken = obtenerCsrfTokenGrupos();

    $totalGruposFiltrados = contarGrupos($pdo, $busqueda, $filtroNivel, $filtroEstado);
    $paginacionGrupos = calcularParametrosPaginacion($totalGruposFiltrados, $pagina, 5);
    $grupos = obtenerGrupos($pdo, $busqueda, $filtroNivel, $filtroEstado, $paginacionGrupos['por_pagina'], $paginacionGrupos['desplazamiento']);
    $statsGrupos = obtenerEstadisticasGrupos($pdo);
    $nivelesActivos = obtenerNivelesParaSelector($pdo, true);
    $todosNiveles = obtenerNivelesParaSelector($pdo, false);

    if ($busqueda !== '') {
        $paramsFiltroGrupos['busqueda'] = $busqueda;
    }
    if ($filtroNivel !== '') {
        $paramsFiltroGrupos['nivel'] = $filtroNivel;
    }
    if ($filtroEstado !== '') {
        $paramsFiltroGrupos['estado'] = $filtroEstado;
    }
    $queryExportGrupos = '&' . http_build_query($paramsFiltroGrupos);
} else {
    $csrfToken = obtenerCsrfTokenNiveles();

    $totalNivelesFiltrados = contarNiveles($pdo, $busqueda, $filtroEstado, $filtroGrupos);
    $paginacionNiv = calcularParametrosPaginacion($totalNivelesFiltrados, $pagina, 5);
    $niveles = obtenerNiveles($pdo, $busqueda, $filtroEstado, $paginacionNiv['por_pagina'], $paginacionNiv['desplazamiento'], $filtroGrupos);
    $statsNiveles = obtenerEstadisticasNiveles($pdo);

    if ($busqueda !== '') {
        $paramsFiltroNiv['busqueda'] = $busqueda;
    }
    if ($filtroEstado !== '') {
        $paramsFiltroNiv['estado'] = $filtroEstado;
    }
    if ($filtroGrupos !== '') {
        $paramsFiltroNiv['grupos'] = $filtroGrupos;
    }
    $queryExportNiveles = '&' . http_build_query($paramsFiltroNiv);
}

// Datos del coordinador en sesión
$nombreCompleto = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCompleto, 0, 2));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $tabActivo === 'grupos' ? 'Gestión de Grupos' : 'Gestión de Niveles' ?> | Control de Asistencia QR</title>
  <meta name="description" content="Administración, consulta, edición y control de niveles académicos y grupos escolares.">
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
  <link rel="stylesheet" href="../../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/niveles.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/niveles.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/grupos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/grupos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php require_once __DIR__ . '/../../menu.php'; ?>

    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <!-- Encabezado Superior -->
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
            <h1><?= $tabActivo === 'grupos' ? 'Gestión de Grupos de Inglés' : 'Gestión de Niveles de Inglés' ?></h1>
            <p><?= $tabActivo === 'grupos' ? 'Consulte, registre y administre el catálogo de grupos del programa de inglés.' : 'Consulta, edición y administración de catálogo de niveles académicos.' ?></p>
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

      <!-- Cuerpo del Módulo -->
      <div class="niveles-container <?= $tabActivo === 'grupos' ? 'grupos-container' : '' ?>">

        <!-- Ruta de Navegación (Breadcrumbs) -->
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li>
              <a href="../PanelCoordinador.php" class="breadcrumb-link" title="Regresar al Panel Principal del Coordinador">
                <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                  <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                <span>Panel Principal</span>
              </a>
            </li>
            <li><span class="breadcrumb-separator" aria-hidden="true">/</span><a href="Index.php?tab=niveles" class="breadcrumb-link">Gestión de Niveles y Grupos</a></li>
            <li><span class="breadcrumb-separator" aria-hidden="true">/</span><span class="breadcrumb-current" aria-current="page"><?= $tabActivo === 'grupos' ? 'Gestión de Grupos' : 'Niveles Académicos' ?></span></li>
          </ol>
        </nav>

        <!-- Pestañas de Navegación del Módulo: Niveles y Grupos -->
        <nav class="niveles-tabs" role="tablist" aria-label="Secciones de Niveles y Grupos">
          <a href="Index.php?tab=niveles"
             class="niveles-tab-btn <?= $tabActivo === 'niveles' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'niveles' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
              <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
            <span>Niveles Académicos</span>
            <span class="niveles-tab-badge"><?= number_format($totalNivelesBadge) ?></span>
          </a>

          <a href="Index.php?tab=grupos"
             class="niveles-tab-btn <?= $tabActivo === 'grupos' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'grupos' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <rect x="3" y="4" width="18" height="12" rx="2"></rect>
              <line x1="8" y1="10" x2="16" y2="10"></line>
              <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
            </svg>
            <span>Gestión de Grupos</span>
            <span class="niveles-tab-badge"><?= number_format($totalGruposBadge) ?></span>
          </a>
        </nav>

        <?php if ($tabActivo === 'grupos'): ?>
          <!-- ================================================================
               SECCIÓN: GESTIÓN DE GRUPOS
               ================================================================ -->
          <div class="module-header">
            <div class="module-title">
              <h2>
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);">
                  <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                  <line x1="8" y1="10" x2="16" y2="10"></line>
                  <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                </svg>
                Directorio de Grupos Escolares
              </h2>
              <p>Consulte, registre y administre el catálogo de grupos del programa de inglés.</p>
            </div>

            <button type="button" class="btn-primary-action" id="btnOpenNewGroupModal">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
              </svg>
              Registrar Nuevo Grupo
            </button>
          </div>

          <!-- Métricas Resumen Grupos -->
          <div class="stats-grid">
            <div class="stat-chip">
              <div class="stat-chip-icon primary">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                  <line x1="8" y1="10" x2="16" y2="10"></line>
                </svg>
              </div>
              <div class="stat-chip-info">
                <span class="stat-chip-label">Total de Grupos</span>
                <span class="stat-chip-value"><?= number_format($statsGrupos['total']) ?></span>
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
                <span class="stat-chip-label">Grupos Activos</span>
                <span class="stat-chip-value"><?= number_format($statsGrupos['activos']) ?></span>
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
                <span class="stat-chip-label">Grupos Inactivos</span>
                <span class="stat-chip-value"><?= number_format($statsGrupos['inactivos']) ?></span>
              </div>
            </div>

            <div class="stat-chip">
              <div class="stat-chip-icon info">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                  <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
              </div>
              <div class="stat-chip-info">
                <span class="stat-chip-label">Niveles con Grupos</span>
                <span class="stat-chip-value"><?= number_format($statsGrupos['niveles_con_grupos']) ?></span>
              </div>
            </div>
          </div>

          <!-- Barra de Herramientas Grupos -->
          <div class="toolbar-card filter-toolbar">
            <form method="get" action="Index.php" class="toolbar-form" id="formFiltrosGrupos">
              <input type="hidden" name="tab" value="grupos">
              <div class="toolbar-filters">
                <div class="search-box">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                  </svg>
                  <input type="text" name="busqueda" id="buscarGrupoInput" class="search-input"
                    placeholder="Buscar por nombre de grupo o nivel…"
                    value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Buscar grupos" autocomplete="off">
                </div>

                <select name="nivel" id="filtroNivelSelect" class="filter-select" aria-label="Filtrar por nivel">
                  <option value="">Todos los niveles</option>
                  <?php foreach ($nivelesActivos as $nl): ?>
                    <option value="<?= (int) $nl['id_nivel'] ?>" <?= ((string) $nl['id_nivel'] === $filtroNivel) ? 'selected' : '' ?>>
                      <?= htmlspecialchars($nl['nombre_level'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>

                <select name="estado" id="filtroEstadoSelect" class="filter-select" aria-label="Filtrar por estado">
                  <option value="" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos los estados</option>
                  <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Solo Activos</option>
                  <option value="Inactivo" <?= $filtroEstado === 'Inactivo' ? 'selected' : '' ?>>Solo Inactivos</option>
                </select>

                <a href="Index.php?tab=grupos" class="btn-filter-reset" id="btnLimpiarGrupos" title="Restablecer filtros">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                  Limpiar
                </a>
              </div>

              <div class="toolbar-actions">
                <div class="export-actions" role="group" aria-label="Exportar datos de grupos">
                  <span class="export-label">Exportar:</span>
                  <a href="Index.php?exportar=xlsx<?= $queryExportGrupos ?>" class="btn-export excel" id="btnExportExcel" title="Exportar a Microsoft Excel (.xlsx)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="8" y1="13" x2="16" y2="17"></line>
                      <line x1="16" y1="13" x2="8" y2="17"></line>
                    </svg>
                    Excel
                  </a>
                  <a href="Index.php?exportar=pdf<?= $queryExportGrupos ?>" class="btn-export pdf" id="btnExportPdf" title="Exportar a formato imprimible PDF">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="8" y1="13" x2="16" y2="17"></line>
                      <line x1="16" y1="13" x2="8" y2="17"></line>
                    </svg>
                    PDF
                  </a>
                  <a href="Index.php?exportar=csv<?= $queryExportGrupos ?>" class="btn-export csv" id="btnExportCsv" title="Exportar archivo de texto plano CSV">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="8" y1="13" x2="16" y2="17"></line>
                      <line x1="16" y1="13" x2="8" y2="17"></line>
                    </svg>
                    CSV
                  </a>
                </div>
              </div>
            </form>
          </div>

          <!-- Tabla de Grupos -->
          <div class="table-card">
            <div class="table-responsive">
              <table class="custom-table" id="tablaGrupos">
                <thead>
                  <tr>
                    <th scope="col" style="width: 70px; text-align: center;">#</th>
                    <th scope="col">Nivel Académico</th>
                    <th scope="col">Nombre del Grupo</th>
                    <th scope="col">Estado</th>
                    <th scope="col" style="text-align: center;">Alumnos</th>
                    <th scope="col" style="text-align: center;">Docentes</th>
                    <th scope="col" style="width: 140px; text-align: center;">Acciones</th>
                  </tr>
                </thead>
                <tbody id="cuerpoTablaGrupos">
                  <?php if (empty($grupos)): ?>
                    <tr class="empty-row">
                      <td colspan="7">
                        <div class="empty-state">
                          <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                            <line x1="8" y1="10" x2="16" y2="10"></line>
                            <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                          </svg>
                          <p class="empty-title">No se encontraron grupos registrados</p>
                          <p class="empty-subtitle">Intente ajustar los parámetros de búsqueda o utilice el botón superior para crear un nuevo grupo.</p>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $numFilaGrupo = $paginacionGrupos['desplazamiento'] + 1; foreach ($grupos as $g): ?>
                      <tr data-id="<?= (int) $g['id_grupo'] ?>"
                          data-id-nivel="<?= (int) $g['id_nivel'] ?>"
                          data-nombre-nivel="<?= htmlspecialchars($g['nombre_level'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                          data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                          data-estado="<?= htmlspecialchars($g['estado'], ENT_QUOTES, 'UTF-8') ?>"
                          data-dependencias="<?= (int) (($g['total_alumnos'] ?? 0) + ($g['total_docentes'] ?? 0)) ?>">
                        <td class="cell-id" style="font-weight: 700; text-align: center; color: var(--text-muted);">
                          #<?= $numFilaGrupo++ ?>
                        </td>
                        <td class="cell-nivel">
                          <span class="badge-nivel">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                              <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                            <?= htmlspecialchars($g['nombre_level'] ?? 'Sin nivel', ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        </td>
                        <td class="cell-nombre">
                          <span class="nombre-grupo-cell">
                            <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        </td>
                        <td class="cell-estado">
                          <?php if ($g['estado'] === 'Activo'): ?>
                            <span class="status-badge activo">
                              <span class="status-dot"></span>
                              Activo
                            </span>
                          <?php else: ?>
                            <span class="status-badge inactivo">
                              <span class="status-dot"></span>
                              Inactivo
                            </span>
                          <?php endif; ?>
                        </td>
                        <td class="cell-metric" style="text-align: center;">
                          <span class="metric-badge"><?= number_format((int) ($g['total_alumnos'] ?? 0)) ?></span>
                        </td>
                        <td class="cell-metric" style="text-align: center;">
                          <span class="metric-badge"><?= number_format((int) ($g['total_docentes'] ?? 0)) ?></span>
                        </td>
                        <td class="cell-acciones" style="text-align: center;">
                          <div class="actions-cell" style="justify-content: center;">
                            <button type="button" class="btn-table-action edit btn-editar-grupo"
                              data-id="<?= (int) $g['id_grupo'] ?>"
                              data-id-nivel="<?= (int) $g['id_nivel'] ?>"
                              data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                              title="Editar grupo: <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                              aria-label="Editar grupo <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                              </svg>
                            </button>

                            <?php if ($g['estado'] === 'Activo'): ?>
                              <button type="button" class="btn-table-action toggle-deactivate btn-toggle-estado-grupo"
                                data-id="<?= (int) $g['id_grupo'] ?>"
                                data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                data-estado="Activo"
                                data-dependencias="<?= (int) (($g['total_alumnos'] ?? 0) + ($g['total_docentes'] ?? 0)) ?>"
                                title="Desactivar grupo: <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                aria-label="Desactivar grupo <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                  <circle cx="12" cy="12" r="10"></circle>
                                  <line x1="8" y1="12" x2="16" y2="12"></line>
                                </svg>
                              </button>
                            <?php else: ?>
                              <button type="button" class="btn-table-action toggle-activate btn-toggle-estado-grupo"
                                data-id="<?= (int) $g['id_grupo'] ?>"
                                data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                data-estado="Inactivo"
                                data-dependencias="<?= (int) (($g['total_alumnos'] ?? 0) + ($g['total_docentes'] ?? 0)) ?>"
                                title="Activar grupo: <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                aria-label="Activar grupo <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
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

            <!-- Pie de la Tabla Grupos -->
            <div class="table-footer" style="flex-wrap: wrap; gap: 1rem;">
              <span id="contadorGrupos">
                <?php if ($busqueda !== '' || $filtroNivel !== '' || $filtroEstado !== ''): ?>
                  Mostrando <strong><?= count($grupos) ?></strong> de <?= $totalGruposFiltrados ?> grupo<?= $totalGruposFiltrados === 1 ? '' : 's' ?> filtrado<?= $totalGruposFiltrados === 1 ? '' : 's' ?> (Catálogo total: <?= number_format($statsGrupos['total']) ?>)
                <?php else: ?>
                  Mostrando <strong><?= count($grupos) ?></strong> de <?= number_format($statsGrupos['total']) ?> grupo<?= $statsGrupos['total'] === 1 ? '' : 's' ?> en catálogo
                <?php endif; ?>
              </span>
              <?= renderizarPaginacion($paginacionGrupos['pagina_actual'], $paginacionGrupos['total_paginas'], $paramsFiltroGrupos) ?>
              <span>ASISTENCIA QR &bull; Programa de Inglés</span>
            </div>
          </div>

        <?php else: ?>
          <!-- ================================================================
               SECCIÓN: CATÁLOGO DE NIVELES
               ================================================================ -->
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

          <!-- Tarjetas Resumen Niveles -->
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
                <span class="stat-chip-value"><?= number_format($statsNiveles['total']) ?></span>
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
                <span class="stat-chip-value"><?= number_format($statsNiveles['activos']) ?></span>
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
                <span class="stat-chip-value"><?= number_format($statsNiveles['inactivos']) ?></span>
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
                <span class="stat-chip-value"><?= number_format($statsNiveles['con_grupos']) ?></span>
              </div>
            </div>
          </div>

          <!-- Barra de Herramientas Niveles -->
          <div class="toolbar-card filter-toolbar">
            <form method="GET" action="Index.php" class="toolbar-form" id="filterForm">
              <input type="hidden" name="tab" value="niveles">
              <div class="toolbar-filters">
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

                <select name="grupos" id="filterGruposSelect" class="filter-select" aria-label="Filtrar por grupos vinculados">
                  <option value="" <?= $filtroGrupos === '' ? 'selected' : '' ?>>Todos los Grupos</option>
                  <option value="con_grupos" <?= $filtroGrupos === 'con_grupos' ? 'selected' : '' ?>>Con grupos</option>
                  <option value="sin_grupos" <?= $filtroGrupos === 'sin_grupos' ? 'selected' : '' ?>>Sin grupos</option>
                </select>

                <select name="estado" id="filterEstadoSelect" class="filter-select" aria-label="Filtrar por estado">
                  <option value="" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos los estados</option>
                  <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Solo Activos</option>
                  <option value="Inactivo" <?= $filtroEstado === 'Inactivo' ? 'selected' : '' ?>>Solo Inactivos</option>
                </select>

                <a href="Index.php?tab=niveles" class="btn-filter-reset" id="btnLimpiarNiveles" title="Restablecer filtros">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                  Limpiar
                </a>
              </div>

              <div class="toolbar-actions">
                <div class="export-actions" title="Exportar catálogo respetando filtros actuales">
                  <span class="export-label">Exportar:</span>
                  <a href="Index.php?exportar=xlsx<?= $queryExportNiveles ?>" class="btn-export excel" title="Descargar en Excel XLSX nativo">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="8" y1="13" x2="16" y2="17"></line>
                      <line x1="16" y1="13" x2="8" y2="17"></line>
                    </svg>
                    Excel
                  </a>
                  <a href="Index.php?exportar=pdf<?= $queryExportNiveles ?>" class="btn-export pdf" title="Descargar en PDF para impresión">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <path d="M9 15h6"></path>
                      <path d="M9 11h6"></path>
                    </svg>
                    PDF
                  </a>
                  <a href="Index.php?exportar=csv<?= $queryExportNiveles ?>" class="btn-export csv" title="Descargar en CSV con UTF-8">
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

          <!-- Tabla de Niveles -->
          <div class="table-card">
            <div class="table-responsive">
              <table class="niveles-table" id="nivelesTable">
                <thead>
                  <tr>
                    <th class="col-num">#</th>
                    <th class="col-codigo">Código de Nivel</th>
                    <th class="col-grupos">Grupos Vinculados</th>
                    <th class="col-estado">Estado</th>
                    <th class="col-acciones">Acciones</th>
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
                        <td class="level-id-cell col-num">#<?= $numeroFilaNivel++ ?></td>
                        <td class="col-codigo">
                          <span class="level-code-badge"><?= $codigo ?></span>
                        </td>
                        <td class="col-grupos">
                          <span class="groups-pill <?= $totalG > 0 ? 'has-groups' : '' ?>" title="<?= $activosG ?> grupo(s) activo(s)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                              <circle cx="9" cy="7" r="4"></circle>
                            </svg>
                            <?= $totalG ?> grupo<?= $totalG === 1 ? '' : 's' ?>
                          </span>
                        </td>
                        <td class="col-estado">
                          <span class="status-badge <?= $esActivo ? 'activo' : 'inactivo' ?>">
                            <span class="status-dot"></span>
                            <?= $esActivo ? 'Activo' : 'Inactivo' ?>
                          </span>
                        </td>
                        <td class="col-acciones">
                          <div class="actions-cell" style="justify-content: center;">
                            <button type="button" class="btn-table-action edit btn-edit-nivel"
                              data-id="<?= $id ?>" data-codigo="<?= $codigo ?>"
                              title="Editar nivel: <?= $codigo ?>"
                              aria-label="Editar nivel <?= $codigo ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                              </svg>
                            </button>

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

            <!-- Pie de la Tabla Niveles -->
            <div class="table-footer" style="flex-wrap: wrap; gap: 1rem;">
              <span>
                <?php if ($busqueda !== '' || $filtroEstado !== ''): ?>
                  Mostrando <strong><?= count($niveles) ?></strong> de <?= $totalNivelesFiltrados ?> nivel<?= $totalNivelesFiltrados === 1 ? '' : 'es' ?> filtrado<?= $totalNivelesFiltrados === 1 ? '' : 'es' ?> (Catálogo total: <?= number_format($statsNiveles['total']) ?>)
                <?php else: ?>
                  Mostrando <strong><?= count($niveles) ?></strong> de <?= number_format($statsNiveles['total']) ?> nivel<?= $statsNiveles['total'] === 1 ? '' : 'es' ?> en catálogo
                <?php endif; ?>
              </span>
              <?= renderizarPaginacion($paginacionNiv['pagina_actual'], $paginacionNiv['total_paginas'], $paramsFiltroNiv) ?>
              <span>ASISTENCIA QR &bull; Programa de Inglés</span>
            </div>
          </div>
        <?php endif; ?>

      </div>
    </main>
  </div>

  <!-- Inclusión de Vistas Modales de Operaciones según Pestaña -->
  <?php
  if ($tabActivo === 'grupos') {
      include __DIR__ . '/../grupos/Crear.php';
      include __DIR__ . '/../grupos/Editar.php';
      include __DIR__ . '/../grupos/Estado.php';
  } else {
      include __DIR__ . '/Crear.php';
      include __DIR__ . '/Editar.php';
      include __DIR__ . '/Estado.php';
  }
  ?>

  <!-- Contenedor Universal de Mensajes Emergentes Flotantes (Toasts - Consumo PRG) -->
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Scripts del Módulo y Control Global del Panel -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/compartido/busqueda_automatica.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/busqueda_automatica.js') ?>"></script>
  <?php if ($tabActivo === 'grupos'): ?>
    <script src="../../assets/js/coordinador/grupos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/grupos.js') ?>"></script>
  <?php else: ?>
    <script src="../../assets/js/coordinador/niveles.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/niveles.js') ?>"></script>
  <?php endif; ?>
</body>

</html>
