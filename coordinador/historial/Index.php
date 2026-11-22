<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Historial de Asistencias y Periodos Escolares
 * Archivo: Index.php
 * Responsabilidad:
 *   1. Pestaña "Ciclo Activo": Pases de lista emitidos por todos los docentes en el ciclo vigente.
 *   2. Pestaña "Historial General": Archivo histórico de periodos escolares concluidos y sus sesiones.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';

require_once __DIR__ . '/ConsultasHistorial.php';
require_once __DIR__ . '/ExportadorHistorial.php';

$tabActivo = in_array($_GET['tab'] ?? '', ['activo', 'general'], true) ? (string) $_GET['tab'] : 'activo';

// Datos compartidos de periodo activo
$periodoActivo = obtenerPeriodoActivoCoordinador($pdo);
$idPeriodoActivo = $periodoActivo !== null ? (int) $periodoActivo['id_periodo'] : 0;
$nombrePeriodoActivo = $periodoActivo !== null ? (string) $periodoActivo['nombre'] : 'Sin ciclo activo';

// Parámetros de filtro para Ciclo Activo
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroDocente = trim((string) ($_GET['docente'] ?? ''));
$filtroGrupo = (int) ($_GET['grupo'] ?? 0);
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
if (!in_array($filtroEstado, ['Iniciada', 'Finalizada'], true)) {
    $filtroEstado = '';
}

// Parámetros de filtro para Historial General (Periodos Concluidos)
$filtroAnio = trim((string) ($_GET['anio'] ?? ''));

// Exportaciones XLSX, PDF y CSV respetando pestaña y filtros
if (isset($_GET['exportar'])) {
    $tipoExp = (string) $_GET['exportar'];

    if ($tabActivo === 'general') {
        if ($tipoExp === 'xlsx') {
            exportarPeriodosHistorialXlsx($pdo, $busqueda, $filtroAnio);
        } elseif ($tipoExp === 'pdf') {
            exportarPeriodosHistorialPdf($pdo, $busqueda, $filtroAnio);
        } elseif ($tipoExp === 'csv') {
            exportarPeriodosHistorialCsv($pdo, $busqueda, $filtroAnio);
        }
    } elseif ($idPeriodoActivo > 0) {
        if ($tipoExp === 'xlsx') {
            exportarSesionesHistorialCoordinadorXlsx($pdo, 'Activo', $idPeriodoActivo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
        } elseif ($tipoExp === 'pdf') {
            exportarSesionesHistorialCoordinadorPdf($pdo, 'Activo', $idPeriodoActivo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
        } elseif ($tipoExp === 'csv') {
            exportarSesionesHistorialCoordinadorCsv($pdo, 'Activo', $idPeriodoActivo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
        }
    }
}

// Control estricto de caché
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

// Conteos globales para badges de pestañas
$totalSesionesActivasBadge = $idPeriodoActivo > 0
    ? contarSesionesHistorialCoordinador($pdo, 'Activo', $idPeriodoActivo)
    : 0;
$totalPeriodosCerradosBadge = contarPeriodosHistorial($pdo);

if ($tabActivo === 'general') {
    $totalPeriodos = contarPeriodosHistorial($pdo, $busqueda, $filtroAnio);
    $paginacion = calcularParametrosPaginacion($totalPeriodos, $pagina, 5);
    $periodos = obtenerPeriodosHistorial($pdo, $busqueda, $filtroAnio, $paginacion['por_pagina'], $paginacion['desplazamiento']);
    $aniosDisponibles = obtenerAniosPeriodosHistorial($pdo);
    $sesiones = [];
    $totalSesiones = 0;
    $docentesFiltro = [];
    $gruposFiltro = [];
} else {
    $periodos = [];
    $totalPeriodos = 0;
    $aniosDisponibles = [];
    if ($idPeriodoActivo > 0) {
        $docentesFiltro = obtenerDocentesConSesionesHistorial($pdo, $idPeriodoActivo, 'Activo');
        $gruposFiltro = obtenerGruposConSesionesHistorial($pdo, $idPeriodoActivo, 'Activo');
        $totalSesiones = contarSesionesHistorialCoordinador($pdo, 'Activo', $idPeriodoActivo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
        $paginacion = calcularParametrosPaginacion($totalSesiones, $pagina, 5);
        $sesiones = obtenerSesionesHistorialCoordinador(
            $pdo,
            'Activo',
            $idPeriodoActivo,
            $busqueda,
            $filtroDocente,
            $filtroGrupo,
            $filtroEstado,
            $paginacion['por_pagina'],
            $paginacion['desplazamiento']
        );
    } else {
        $docentesFiltro = [];
        $gruposFiltro = [];
        $totalSesiones = 0;
        $paginacion = calcularParametrosPaginacion(0, 1, 5);
        $sesiones = [];
    }
}

// Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));

$tituloPagina = $tabActivo === 'general'
    ? 'Historial General de Periodos | ASISTENCIA QR'
    : 'Historial de Asistencias (Ciclo Activo) | ASISTENCIA QR';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="Consulta y auditoría de pases de lista docentes del ciclo activo y periodos escolares concluidos.">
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
            <h1>Historial de Asistencias y Periodos</h1>
            <p>Auditoría institucional del ciclo activo y archivo de periodos concluidos</p>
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
              </svg> Inicio</a>
            </li>
            <li class="breadcrumb-separator" aria-hidden="true">/</li>
            <li><a href="Index.php" class="breadcrumb-link">Historial</a></li>
            <li class="breadcrumb-separator" aria-hidden="true">/</li>
            <li class="breadcrumb-item active" aria-current="page">
              <?= $tabActivo === 'general' ? 'Historial General (Periodos Concluidos)' : 'Ciclo Activo' ?>
            </li>
          </ol>
        </nav>

        <!-- Pestañas de Navegación del Historial -->
        <nav class="historial-tabs" role="tablist" aria-label="Secciones de historial del coordinador">
          <a href="Index.php?tab=activo"
             class="historial-tab-btn <?= $tabActivo === 'activo' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'activo' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Historial del Ciclo Activo</span>
            <span class="historial-tab-badge"><?= number_format($totalSesionesActivasBadge) ?></span>
          </a>

          <a href="Index.php?tab=general"
             class="historial-tab-btn <?= $tabActivo === 'general' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'general' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
            </svg>
            <span>Historial General (Periodos Concluidos)</span>
            <span class="historial-tab-badge"><?= number_format($totalPeriodosCerradosBadge) ?></span>
          </a>
        </nav>

        <?php if ($tabActivo === 'activo'): ?>
          <!-- =================================================================
               PESTAÑA 1: HISTORIAL DE PASES DE LISTA (CICLO ACTIVO)
               ================================================================= -->
          <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
              <h2 class="historial-detalle-titulo" style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-main);">
                Pases de Lista del Ciclo Activo
              </h2>
              <p class="historial-detalle-subtitulo" style="font-size: 0.88rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">
                Supervisión en tiempo real de las sesiones emitidas por los docentes en el ciclo vigente (<strong><?= htmlspecialchars($nombrePeriodoActivo, ENT_QUOTES, 'UTF-8') ?></strong>).
              </p>
            </div>
            <a href="../periodos/Index.php" class="btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; background: var(--color-primary, #db2777);">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
              </svg>
              <span>Ir a Periodos Escolares</span>
            </a>
          </div>

          <?php if ($idPeriodoActivo === 0): ?>
            <div class="table-card" style="padding: 3.5rem 1.5rem; text-align: center;">
              <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 0 auto; max-width: 520px;">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(219, 39, 119, 0.14); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                  <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                  </svg>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.5rem 0;">El periodo escolar ha concluido</h3>
                <p style="font-size: 0.92rem; color: var(--text-muted); line-height: 1.5; margin: 0;">
                  Actualmente no hay un ciclo escolar activo. Todos los pases de lista y registros de periodos concluidos se encuentran archivados en la pestaña <strong>Historial General</strong>.
                </p>
              </div>
            </div>
          <?php else: ?>
            <!-- Barra de Filtros de Sesiones Docentes -->
            <div class="toolbar-card filter-toolbar">
              <form method="get" action="Index.php" class="toolbar-form" id="formFiltrosHistorialActivo">
                <input type="hidden" name="tab" value="activo">
                <div class="toolbar-search-group">
                  <div class="search-input-wrapper">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <circle cx="11" cy="11" r="8"></circle>
                      <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" name="busqueda" class="search-input"
                      placeholder="Buscar docente, grupo o nivel..." value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                      aria-label="Buscar sesiones activas" autocomplete="off">
                  </div>

                  <?php if (!empty($docentesFiltro)): ?>
                  <select name="docente" class="filter-select" aria-label="Filtrar por docente" onchange="this.form.submit()">
                    <option value="">Todos los docentes</option>
                    <?php foreach ($docentesFiltro as $doc): ?>
                      <option value="<?= htmlspecialchars($doc['numero_identificador'], ENT_QUOTES, 'UTF-8') ?>" <?= $filtroDocente === $doc['numero_identificador'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($doc['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php endif; ?>

                  <?php if (!empty($gruposFiltro)): ?>
                  <select name="grupo" class="filter-select" aria-label="Filtrar por grupo" onchange="this.form.submit()">
                    <option value="0">Todos los grupos</option>
                    <?php foreach ($gruposFiltro as $g): ?>
                      <option value="<?= (int) $g['id_grupo'] ?>" <?= $filtroGrupo === (int) $g['id_grupo'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars(($g['nombre_level'] ?? '') . ' — ' . $g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php endif; ?>

                  <select name="estado" class="filter-select" aria-label="Filtrar por estado de sesión" onchange="this.form.submit()">
                    <option value="">Todos los estados</option>
                    <option value="Finalizada" <?= $filtroEstado === 'Finalizada' ? 'selected' : '' ?>>Finalizadas</option>
                    <option value="Iniciada" <?= $filtroEstado === 'Iniciada' ? 'selected' : '' ?>>En curso (Iniciadas)</option>
                  </select>

                  <?php if ($busqueda !== '' || $filtroDocente !== '' || $filtroGrupo > 0 || $filtroEstado !== ''): ?>
                  <a href="Index.php?tab=activo" class="btn-filter-reset" title="Restablecer filtros">
                    Limpiar
                  </a>
                  <?php endif; ?>
                </div>

                <!-- Exportaciones -->
                <div class="toolbar-actions">
                  <span class="export-label">Exportar:</span>
                  <a href="Index.php?tab=activo&exportar=xlsx&busqueda=<?= urlencode($busqueda) ?>&docente=<?= urlencode($filtroDocente) ?>&grupo=<?= $filtroGrupo ?>&estado=<?= urlencode($filtroEstado) ?>" class="btn-export excel" title="Exportar a Excel (.xlsx)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    <span>Excel</span>
                  </a>
                  <a href="Index.php?tab=activo&exportar=pdf&busqueda=<?= urlencode($busqueda) ?>&docente=<?= urlencode($filtroDocente) ?>&grupo=<?= $filtroGrupo ?>&estado=<?= urlencode($filtroEstado) ?>" class="btn-export pdf" title="Exportar a PDF (.pdf)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
                    <span>PDF</span>
                  </a>
                  <a href="Index.php?tab=activo&exportar=csv&busqueda=<?= urlencode($busqueda) ?>&docente=<?= urlencode($filtroDocente) ?>&grupo=<?= $filtroGrupo ?>&estado=<?= urlencode($filtroEstado) ?>" class="btn-export csv" title="Exportar a CSV (.csv)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                    <span>CSV</span>
                  </a>
                </div>
              </form>
            </div>

            <!-- Tabla de Pases de Lista Activos -->
            <div class="table-card">
              <div class="table-responsive">
                <table class="data-table" id="tablaSesionesActivas">
                  <thead>
                    <tr>
                      <th style="width: 50px;">#</th>
                      <th>Fecha de Emisión</th>
                      <th>Docente</th>
                      <th>Grupo y Nivel</th>
                      <th style="text-align: center;">Total Alumnos</th>
                      <th>Asistencias</th>
                      <th>Estado</th>
                      <th style="text-align: center; width: 110px;">Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($sesiones)): ?>
                      <tr>
                        <td colspan="8" style="text-align: center; padding: 3.5rem 1.5rem;">
                          <p style="font-size: 0.95rem; color: var(--text-muted); margin: 0;">
                            No se encontraron pases de lista en el ciclo activo con los filtros actuales.
                          </p>
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php $indice = $paginacion['desplazamiento'] + 1; foreach ($sesiones as $s): ?>
                        <tr>
                          <td class="cell-numero"><?= $indice++ ?></td>
                          <td>
                            <strong><?= htmlspecialchars(date('d/m/Y', strtotime((string) $s['fecha_hora_inicio'])), ENT_QUOTES, 'UTF-8') ?></strong><br>
                            <small style="color: var(--text-muted);"><?= htmlspecialchars(date('H:i', strtotime((string) $s['fecha_hora_inicio'])), ENT_QUOTES, 'UTF-8') ?> hrs</small>
                          </td>
                          <td>
                            <strong><?= htmlspecialchars((string) $s['nombre_docente'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                            <small style="color: var(--text-muted);"><?= htmlspecialchars((string) $s['numero_docente'], ENT_QUOTES, 'UTF-8') ?></small>
                          </td>
                          <td>
                            <span class="badge-nivel"><?= htmlspecialchars((string) $s['nombre_level'], ENT_QUOTES, 'UTF-8') ?></span>
                            <strong><?= htmlspecialchars((string) $s['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></strong>
                          </td>
                          <td style="text-align: center;">
                            <span class="badge-count"><?= (int) $s['total_alumnos'] ?></span>
                          </td>
                          <td>
                            <div class="asist-badges-row">
                              <span class="asist-mini-badge presente" title="Presentes">&check; <?= (int) $s['total_presentes'] ?></span>
                              <a href="DetalleSesion.php?id=<?= (int) $s['id_sesion'] ?>&tab=activo&filtro=Inasistencia" class="asist-mini-badge inasistencia" style="text-decoration: none;" title="Ver alumnos que faltaron">&cross; <?= (int) $s['total_inasistencias'] ?></a>
                              <span class="asist-mini-badge retardo" title="Retardos">&#9201; <?= (int) $s['total_retardos'] ?></span>
                              <span class="asist-mini-badge justificado" title="Justificados">&#8505; <?= (int) $s['total_justificados'] ?></span>
                            </div>
                          </td>
                          <td>
                            <span class="status-badge <?= $s['estado'] === 'Finalizada' ? 'status-badge-inactive' : 'status-badge-active' ?>">
                              <span class="status-dot"></span>
                              <?= htmlspecialchars((string) $s['estado'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                          </td>
                          <td style="text-align: center;">
                            <div class="table-actions-cell" style="justify-content: center;">
                              <a href="DetalleSesion.php?id=<?= (int) $s['id_sesion'] ?>&tab=activo" class="btn-table-action view" title="Ver pase de lista completo">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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

              <div class="table-footer">
                <div class="table-footer-info">
                  Mostrando <?= count($sesiones) ?> de <?= $totalSesiones ?> sesiones emitidas
                </div>
                <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], [
                    'tab' => 'activo',
                    'busqueda' => $busqueda,
                    'docente' => $filtroDocente,
                    'grupo' => $filtroGrupo > 0 ? $filtroGrupo : '',
                    'estado' => $filtroEstado,
                ]) ?>
                <span>ASISTENCIA QR &bull; Programa de Inglés</span>
              </div>
            </div>
          <?php endif; ?>

        <?php else: ?>
          <!-- =================================================================
               PESTAÑA 2: HISTORIAL GENERAL (PERIODOS CONCLUIDOS)
               ================================================================= -->
          <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
              <h2 class="historial-detalle-titulo" style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-main);">Ciclos Escolares Concluidos</h2>
              <p class="historial-detalle-subtitulo" style="font-size: 0.88rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">Archivo histórico de periodos cerrados. Al abrir un ciclo podrás consultar sus docentes, alumnos y pases de lista.</p>
            </div>
          </div>

          <!-- Barra de Herramientas (Búsqueda, Filtros y Exportaciones) -->
          <div class="toolbar-card filter-toolbar">
            <form method="get" action="Index.php" class="toolbar-form" id="formFiltrosHistorial">
              <input type="hidden" name="tab" value="general">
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
                <a href="Index.php?tab=general" class="btn-filter-reset" id="btnLimpiarPeriodos" title="Restablecer filtros">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                  Limpiar
                </a>
                <?php endif; ?>
              </div>

              <!-- Botones de Exportación Oficial -->
              <div class="toolbar-actions">
                <span class="export-label">Exportar:</span>
                <a href="Index.php?tab=general&exportar=xlsx&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" class="btn-export excel" id="btnExportXlsx" title="Exportar a Microsoft Excel (.xlsx)">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                  <span>Excel</span>
                </a>
                <a href="Index.php?tab=general&exportar=pdf&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" class="btn-export pdf" id="btnExportPdf" title="Exportar a formato PDF (.pdf)">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
                  <span>PDF</span>
                </a>
                <a href="Index.php?tab=general&exportar=csv&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" class="btn-export csv" id="btnExportCsv" title="Exportar a CSV (.csv)">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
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
                          <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.5rem 0;">No se encontraron periodos en el historial</h3>
                          <p style="font-size: 0.92rem; color: var(--text-muted); line-height: 1.5; margin: 0;">Los periodos escolares terminados aparecerán en este catálogo para su consulta permanente.</p>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $indice = $paginacion['desplazamiento'] + 1; foreach ($periodos as $p): ?>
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
                            <a href="Detalle.php?id=<?= (int) $p['id_periodo'] ?>" class="btn-table-action view btn-ver-detalle" data-tooltip="Ver detalle" title="Ver detalle del periodo: <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>" aria-label="Ver detalle del periodo <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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

            <div class="table-footer">
              <div class="table-footer-info">
                Mostrando <?= count($periodos) ?> de <?= $totalPeriodos ?> periodos archivados
              </div>
              <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], ['tab' => 'general', 'busqueda' => $busqueda, 'anio' => $filtroAnio]) ?>
              <span>ASISTENCIA QR &bull; Programa de Inglés</span>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <!-- Scripts Oficiales del Coordinador -->
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
</body>
</html>
