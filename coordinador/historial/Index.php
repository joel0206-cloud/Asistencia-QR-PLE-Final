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
require_once __DIR__ . '/../../includes/reportes_academicos_helper.php';

$tabActivo = in_array($_GET['tab'] ?? '', ['activo', 'reportes', 'general'], true) ? (string) $_GET['tab'] : 'activo';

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

// Parámetros de filtro para Reportes Académicos (Coordinador)
$repPeriodoCoord = (int) ($_GET['rep_periodo'] ?? 0);
if ($repPeriodoCoord <= 0) {
    if ($idPeriodoActivo > 0) {
        $repPeriodoCoord = $idPeriodoActivo;
    } else {
        $ultimosPeriodosCoord = obtenerPeriodosHistorial($pdo, '', '', 1, 0);
        if (!empty($ultimosPeriodosCoord)) {
            $repPeriodoCoord = (int) $ultimosPeriodosCoord[0]['id_periodo'];
        }
    }
}
$repDocenteCoord = trim((string) ($_GET['rep_docente'] ?? ''));
$repGrupoCoord = (int) ($_GET['rep_grupo'] ?? 0);

// Exportaciones XLSX, PDF y CSV respetando pestaña y filtros
if (isset($_GET['exportar'])) {
    $tipoExp = strtolower(trim((string) $_GET['exportar']));

    if ($tabActivo === 'reportes') {
        $docExp = trim((string) ($_GET['rep_docente'] ?? ''));
        $grpExp = (int) ($_GET['rep_grupo'] ?? 0);
        $perExp = (int) ($_GET['rep_periodo'] ?? $repPeriodoCoord);
        $alcanceExp = trim((string) ($_GET['alcance'] ?? 'todo'));
        $valorExp = trim((string) ($_GET['valor'] ?? ''));

        if ($docExp !== '' && $grpExp > 0 && $perExp > 0) {
            $gruposDocExp = obtenerGruposDeDocenteCoordinador($pdo, $docExp, $perExp);
            $grupoEncontrado = null;
            foreach ($gruposDocExp as $gItem) {
                if ((int) $gItem['id_grupo'] === $grpExp) {
                    $grupoEncontrado = $gItem;
                    break;
                }
            }
            if ($grupoEncontrado !== null) {
                $nomGrupoExp = repAcadFormatearGrupoNivel($grupoEncontrado['nombre_grupo'], $grupoEncontrado['nombre_level']);
                $nomPeriodoExp = (string) $grupoEncontrado['nombre_periodo'];
                if ($tipoExp === 'xlsx') {
                    exportarReporteAcademicoCompartidoXlsx($pdo, $docExp, $grpExp, $perExp, $nomGrupoExp, $nomPeriodoExp, $alcanceExp, $valorExp, 'coordinador');
                } elseif ($tipoExp === 'pdf') {
                    exportarReporteAcademicoCompartidoPdf($pdo, $docExp, $grpExp, $perExp, $nomGrupoExp, $nomPeriodoExp, $alcanceExp, $valorExp, 'coordinador');
                } elseif ($tipoExp === 'csv') {
                    exportarReporteAcademicoCompartidoCsv($pdo, $docExp, $grpExp, $perExp, $nomGrupoExp, $nomPeriodoExp, $alcanceExp, $valorExp);
                }
            }
        }
    } elseif ($tabActivo === 'general') {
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

$docentesReporteCoord = [];
$gruposReporteCoord = [];
$alumnosReporteCoord = [];
$totalClasesReporteCoord = 0;
$horarioReporteCoord = null;
$calendarioReporteCoord = ['total_sesiones' => 0, 'meses' => [], 'semanas' => [], 'clases' => []];
$nombreDocenteReporteCoord = '';
$nombreGrupoReporteCoord = '';
$nombrePeriodoReporteCoord = $nombrePeriodoActivo;
$metricasReporteCoord = [
    'total_sesiones'    => 0,
    'total_alumnos'     => 0,
    'promedio_grupal'   => 0.0,
    'alumnos_regulares' => 0,
    'alumnos_en_riesgo' => 0,
    'alumnos_criticos'  => 0,
];
$paramsExportRepCoord = '';
$totalAlumnosRepCoord = 0;
$alumnosPaginadosCoord = [];
$paginacionRepCoord = calcularParametrosPaginacion(0, 1, 5);

if ($tabActivo === 'reportes') {
    $periodos = [];
    $totalPeriodos = 0;
    $aniosDisponibles = [];
    $sesiones = [];
    $totalSesiones = 0;
    $docentesFiltro = [];
    $gruposFiltro = [];
    $paginacion = calcularParametrosPaginacion(0, 1, 5);

    if ($repPeriodoCoord > 0) {
        $docentesReporteCoord = obtenerDocentesParaReporteCoordinador($pdo, $repPeriodoCoord);
        if (!empty($docentesReporteCoord)) {
            $docenteValido = false;
            foreach ($docentesReporteCoord as $dRep) {
                if ((string) $dRep['numero_docente'] === $repDocenteCoord) {
                    $docenteValido = true;
                    $nombreDocenteReporteCoord = (string) $dRep['nombre_completo'];
                    break;
                }
            }
            if (!$docenteValido) {
                $repDocenteCoord = (string) $docentesReporteCoord[0]['numero_docente'];
                $nombreDocenteReporteCoord = (string) $docentesReporteCoord[0]['nombre_completo'];
            }

            $gruposReporteCoord = obtenerGruposDeDocenteCoordinador($pdo, $repDocenteCoord, $repPeriodoCoord);
            if (!empty($gruposReporteCoord)) {
                $grupoSeleccionadoCoord = null;
                foreach ($gruposReporteCoord as $gRep) {
                    if ((int) $gRep['id_grupo'] === $repGrupoCoord) {
                        $grupoSeleccionadoCoord = $gRep;
                        break;
                    }
                }
                if ($grupoSeleccionadoCoord === null) {
                    $grupoSeleccionadoCoord = $gruposReporteCoord[0];
                    $repGrupoCoord = (int) $grupoSeleccionadoCoord['id_grupo'];
                }

                $nombreGrupoReporteCoord = repAcadFormatearGrupoNivel($grupoSeleccionadoCoord['nombre_grupo'], $grupoSeleccionadoCoord['nombre_level']);
                $nombrePeriodoReporteCoord = (string) $grupoSeleccionadoCoord['nombre_periodo'];

                $alumnosReporteCoord = obtenerReporteAcademicoAlumnosFiltrado($pdo, $repDocenteCoord, $repGrupoCoord, $repPeriodoCoord);
                $totalClasesReporteCoord = obtenerTotalClasesGrupoFiltrado($pdo, $repDocenteCoord, $repGrupoCoord, $repPeriodoCoord);
                $metricasReporteCoord = calcularMetricasReporteCompartido($alumnosReporteCoord, $totalClasesReporteCoord);
                $horarioReporteCoord = obtenerAsignacionHorariaGrupo($pdo, $repDocenteCoord, $repGrupoCoord, $repPeriodoCoord);
                $calendarioReporteCoord = obtenerCalendarioSesionesReporte($pdo, $repDocenteCoord, $repGrupoCoord, $repPeriodoCoord);

                // Paginación de 5 registros por página para el listado de alumnos
                $paginaRep = max(1, (int) ($_GET['pagina'] ?? 1));
                $totalAlumnosRepCoord = count($alumnosReporteCoord);
                $paginacionRepCoord = calcularParametrosPaginacion($totalAlumnosRepCoord, $paginaRep, 5);
                $alumnosPaginadosCoord = array_slice($alumnosReporteCoord, $paginacionRepCoord['desplazamiento'], $paginacionRepCoord['por_pagina']);

                $paramsExportRepCoord = http_build_query([
                    'tab'         => 'reportes',
                    'rep_periodo' => $repPeriodoCoord,
                    'rep_docente' => $repDocenteCoord,
                    'rep_grupo'   => $repGrupoCoord,
                ]);
            }
        }
    }
} elseif ($tabActivo === 'general') {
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
    : ($tabActivo === 'reportes'
        ? 'Reportes Académicos Docentes | ASISTENCIA QR'
        : 'Historial de Asistencias (Ciclo Activo) | ASISTENCIA QR');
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
  <link rel="stylesheet" href="../../assets/css/compartido/reportes_exportador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/reportes_exportador.css') ?>">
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
            <h1>Historial y Métricas</h1>
            <p>Auditoría institucional, concentrado de asistencias y reportes académicos</p>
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
            <li><a href="Index.php" class="breadcrumb-link">Historial y Métricas</a></li>
            <li class="breadcrumb-separator" aria-hidden="true">/</li>
            <li class="breadcrumb-item active" aria-current="page">
              <?= $tabActivo === 'general' ? 'Historial General (Periodos Concluidos)' : ($tabActivo === 'reportes' ? 'Reportes Académicos' : 'Ciclo Activo') ?>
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

          <a href="Index.php?tab=reportes"
             class="historial-tab-btn <?= $tabActivo === 'reportes' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'reportes' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <line x1="18" y1="20" x2="18" y2="10"></line>
              <line x1="12" y1="20" x2="12" y2="4"></line>
              <line x1="6" y1="20" x2="6" y2="14"></line>
            </svg>
            <span>Reportes Académicos</span>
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
                        <?= htmlspecialchars(repAcadFormatearGrupoNivel($g['nombre_grupo'], $g['nombre_level'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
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
                            <?= repAcadRenderizarBadgeGrupoNivel($s['nombre_grupo'], $s['nombre_level'], 'badge-nivel') ?>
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

        <?php elseif ($tabActivo === 'reportes'): ?>
          <!-- =================================================================
               PESTAÑA 2: REPORTES ACADÉMICOS POR DOCENTE Y GRUPO
               ================================================================= -->
          <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
            <div>
              <h2 class="historial-detalle-titulo" style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-main);">Reportes Académicos por Docente</h2>
              <p class="historial-detalle-subtitulo" style="font-size: 0.88rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">Supervisión y descarga de concentrados de asistencias por maestro, grupo y calendario real de clases (<?= htmlspecialchars($nombrePeriodoReporteCoord, ENT_QUOTES, 'UTF-8') ?>).</p>
            </div>
          </div>

          <?php if (empty($docentesReporteCoord)): ?>
            <div class="table-card" style="padding: 2.5rem; text-align: center;">
              <strong style="display: block; font-size: 1rem; color: var(--text-main); margin-bottom: 0.35rem;">No hay docentes con grupos asignados en este periodo.</strong>
              <p style="margin: 0; font-size: 0.88rem; color: var(--text-muted);">Cuando existan asignaciones activas de docentes a grupos, podrás consultar y exportar sus reportes aquí.</p>
            </div>
          <?php else: ?>
            <!-- Barra de Filtros con Horario Expandido (24h) -->
            <section class="rep-filter-bar" aria-label="Seleccionar docente y grupo para reporte académico">
              <form method="get" action="Index.php" class="rep-filter-form" id="formReporteCoord">
                <input type="hidden" name="tab" value="reportes">
                <input type="hidden" name="rep_periodo" value="<?= (int) $repPeriodoCoord ?>">

                <div class="rep-filter-controls">
                  <div class="rep-field-group">
                    <label for="repDocenteCoordSelect" class="rep-field-label">Docente:</label>
                    <select id="repDocenteCoordSelect" name="rep_docente" class="rep-field-select" onchange="var g=document.getElementById('repGrupoCoordSelect'); if(g){g.value='0';} this.form.submit();">
                      <?php foreach ($docentesReporteCoord as $docItem): ?>
                        <option value="<?= htmlspecialchars((string) $docItem['numero_docente'], ENT_QUOTES, 'UTF-8') ?>" <?= $repDocenteCoord === (string) $docItem['numero_docente'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars((string) $docItem['nombre_completo'] . ' (' . (string) $docItem['numero_docente'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="rep-field-group">
                    <label for="repGrupoCoordSelect" class="rep-field-label">Grupo Asignado:</label>
                    <select id="repGrupoCoordSelect" name="rep_grupo" class="rep-field-select" onchange="this.form.submit();">
                      <?php foreach ($gruposReporteCoord as $grpItem): ?>
                        <option value="<?= (int) $grpItem['id_grupo'] ?>" <?= $repGrupoCoord === (int) $grpItem['id_grupo'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars(repAcadFormatearGrupoNivel($grpItem['nombre_grupo'], $grpItem['nombre_level']), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <button type="submit" class="rep-btn-consultar">Consultar</button>
                </div>

                <?php if ($horarioReporteCoord !== null): ?>
                  <div class="rep-filter-divider" aria-hidden="true"></div>
                  <div class="rep-schedule-box">
                    <div class="rep-schedule-col">
                      <span class="rep-schedule-kicker">Días de Impartición:</span>
                      <strong class="rep-schedule-days"><?= htmlspecialchars($horarioReporteCoord['dias_semana'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="rep-schedule-col rep-schedule-col-right">
                      <span class="rep-schedule-kicker">Horario Oficial (24h):</span>
                      <span class="rep-schedule-hours"><?= htmlspecialchars($horarioReporteCoord['horario_24h'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                  </div>
                <?php endif; ?>
              </form>
            </section>

            <!-- Tarjetas KPI del Maestro Seleccionado -->
            <div class="coord-report-kpis">
              <div class="coord-kpi-card">
                <div class="coord-kpi-icon kpi-blue" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
                <div class="coord-kpi-data">
                  <span class="coord-kpi-value"><?= (int) $metricasReporteCoord['total_sesiones'] ?></span>
                  <span class="coord-kpi-label">Clases del Maestro</span>
                </div>
              </div>

              <div class="coord-kpi-card">
                <div class="coord-kpi-icon kpi-purple" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-3-3.87"></path><path d="M9 21v-2a4 4 0 0 1 3-3.87"></path><circle cx="9" cy="7" r="4"></circle><circle cx="17" cy="7" r="3"></circle></svg>
                </div>
                <div class="coord-kpi-data">
                  <span class="coord-kpi-value"><?= (int) $metricasReporteCoord['total_alumnos'] ?></span>
                  <span class="coord-kpi-label">Alumnos del Grupo</span>
                </div>
              </div>

              <div class="coord-kpi-card">
                <div class="coord-kpi-icon kpi-green" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                </div>
                <div class="coord-kpi-data">
                  <span class="coord-kpi-value"><?= number_format((float) $metricasReporteCoord['promedio_grupal'], 1) ?>%</span>
                  <span class="coord-kpi-label">Promedio Grupal</span>
                </div>
              </div>

              <div class="coord-kpi-card">
                <div class="coord-kpi-icon kpi-pink" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                </div>
                <div class="coord-kpi-data">
                  <span class="coord-kpi-value"><?= (int) ($metricasReporteCoord['alumnos_en_riesgo'] + $metricasReporteCoord['alumnos_criticos']) ?></span>
                  <span class="coord-kpi-label">Alumnos en Riesgo</span>
                </div>
              </div>
            </div>

            <!-- Tabla Nominal de Alumnos del Maestro -->
            <div class="table-card">
              <div class="table-header-bar" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 0.75rem;">
                <div>
                  <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: var(--text-main);">
                    Reporte Académico: <?= htmlspecialchars($nombreDocenteReporteCoord, ENT_QUOTES, 'UTF-8') ?>
                  </h3>
                  <p style="margin: 0.15rem 0 0; font-size: 0.82rem; color: var(--text-muted);">
                    <?= htmlspecialchars($nombreGrupoReporteCoord, ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($nombrePeriodoReporteCoord, ENT_QUOTES, 'UTF-8') ?>
                  </p>
                </div>

                <?php if ($paramsExportRepCoord !== ''): ?>
                  <div class="export-actions rep-export-toolbar" role="group" aria-label="Exportar reporte académico del docente">
                    <span class="export-label">Ciclo completo:</span>
                    <a href="Index.php?exportar=xlsx&<?= htmlspecialchars($paramsExportRepCoord, ENT_QUOTES, 'UTF-8') ?>" class="btn-export excel btn-xlsx" title="Descargar ciclo completo en Excel (.xlsx)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="17"></line><line x1="16" y1="13" x2="8" y2="17"></line></svg>
                      <span>Excel</span>
                    </a>
                    <a href="Index.php?exportar=pdf&<?= htmlspecialchars($paramsExportRepCoord, ENT_QUOTES, 'UTF-8') ?>" class="btn-export pdf btn-pdf" title="Descargar ciclo completo en PDF (.pdf)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
                      <span>PDF</span>
                    </a>
                    <a href="Index.php?exportar=csv&<?= htmlspecialchars($paramsExportRepCoord, ENT_QUOTES, 'UTF-8') ?>" class="btn-export csv btn-csv" title="Descargar ciclo completo en CSV (.csv)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                      <span>CSV</span>
                    </a>
                    <?= renderizarExportadorInteligenteReporte('Index.php?' . $paramsExportRepCoord, $calendarioReporteCoord, $nombreGrupoReporteCoord) ?>
                  </div>
                <?php endif; ?>
              </div>

              <div class="table-responsive">
                <table class="data-table rep-academic-table">
                  <thead>
                    <tr>
                      <th class="rep-col-num">#</th>
                      <th class="rep-col-matricula">Matrícula</th>
                      <th class="rep-col-alumno">Alumno</th>
                      <th class="rep-col-carrera">Carrera / Grupo</th>
                      <th class="rep-col-stat">✓ Asist.</th>
                      <th class="rep-col-stat">⏱ Ret.</th>
                      <th class="rep-col-stat">📋 Perm.</th>
                      <th class="rep-col-stat">✗ Faltas</th>
                      <th class="rep-col-pct">% Asistencia</th>
                      <th class="rep-col-status">Estado</th>
                      <th class="rep-col-obs">Observaciones e Incidencias</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($alumnosReporteCoord)): ?>
                      <tr>
                        <td colspan="11" style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted);">
                          No hay alumnos activos inscritos en este grupo.
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($alumnosPaginadosCoord as $idxRep => $aluRep): ?>
                        <tr>
                          <td class="rep-col-num cell-numero"><strong>#<?= $paginacionRepCoord['desplazamiento'] + $idxRep + 1 ?></strong></td>
                          <td class="rep-col-matricula">
                            <span class="rep-matricula-text"><?= htmlspecialchars((string) $aluRep['matricula'], ENT_QUOTES, 'UTF-8') ?></span>
                          </td>
                          <td class="rep-col-alumno">
                            <span class="rep-student-name"><?= htmlspecialchars((string) $aluRep['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></span>
                          </td>
                          <td class="rep-col-carrera">
                            <div class="rep-carrera-wrapper">
                              <span class="rep-badge-carrera"><?= htmlspecialchars((string) $aluRep['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?></span>
                              <?php if (!empty($aluRep['grupo_academico'])): ?>
                                <span class="rep-badge-grupo"><?= htmlspecialchars((string) $aluRep['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></span>
                              <?php endif; ?>
                            </div>
                          </td>
                          <td class="rep-col-stat">
                            <span class="rep-breakdown-pill pill-asist" title="Asistencias: <?= (int) $aluRep['total_asistencias'] ?>">✓ <?= (int) $aluRep['total_asistencias'] ?></span>
                          </td>
                          <td class="rep-col-stat">
                            <span class="rep-breakdown-pill pill-ret" title="Retardos: <?= (int) $aluRep['total_retardos'] ?>">⏱ <?= (int) $aluRep['total_retardos'] ?></span>
                          </td>
                          <td class="rep-col-stat">
                            <span class="rep-breakdown-pill pill-perm" title="Permisos justificados: <?= (int) $aluRep['total_permisos'] ?>">📋 <?= (int) $aluRep['total_permisos'] ?></span>
                          </td>
                          <td class="rep-col-stat">
                            <span class="rep-breakdown-pill pill-faltas" title="Faltas injustificadas: <?= (int) $aluRep['total_faltas'] ?>">✗ <?= (int) $aluRep['total_faltas'] ?></span>
                          </td>
                          <td class="rep-col-pct">
                            <strong class="rep-plain-emphasis rep-plain-pct"><?= number_format((float) $aluRep['porcentaje_asistencia'], 1) ?>%</strong>
                          </td>
                          <td class="rep-col-status">
                            <strong class="rep-plain-emphasis rep-plain-status"><?= htmlspecialchars((string) $aluRep['estado_academico'], ENT_QUOTES, 'UTF-8') ?></strong>
                          </td>
                          <td class="rep-col-obs">
                            <?php if (!empty($aluRep['observaciones_acumuladas'])): ?>
                              <span class="rep-obs-tag" title="<?= htmlspecialchars((string) $aluRep['observaciones_acumuladas'], ENT_QUOTES, 'UTF-8') ?>">
                                📝 <?= htmlspecialchars((string) $aluRep['observaciones_acumuladas'], ENT_QUOTES, 'UTF-8') ?>
                              </span>
                            <?php else: ?>
                              <span class="rep-obs-empty">Sin incidencias</span>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>

              <div class="table-footer">
                <div class="table-footer-info">
                  <?php if ($totalAlumnosRepCoord > 0): ?>
                    Mostrando <?= ($paginacionRepCoord['desplazamiento'] + 1) ?>-<?= min($paginacionRepCoord['desplazamiento'] + $paginacionRepCoord['por_pagina'], $totalAlumnosRepCoord) ?> de <?= $totalAlumnosRepCoord ?> alumno(s) del grupo <?= htmlspecialchars($nombreGrupoReporteCoord, ENT_QUOTES, 'UTF-8') ?>
                  <?php else: ?>
                    Mostrando 0 alumnos del grupo <?= htmlspecialchars($nombreGrupoReporteCoord, ENT_QUOTES, 'UTF-8') ?>
                  <?php endif; ?>
                </div>
                <?= renderizarPaginacion($paginacionRepCoord['pagina_actual'], $paginacionRepCoord['total_paginas'], [
                    'tab'         => 'reportes',
                    'rep_periodo' => $repPeriodoCoord,
                    'rep_docente' => $repDocenteCoord,
                    'rep_grupo'   => $repGrupoCoord,
                ], 'pagina') ?>
                <span>ASISTENCIA QR &bull; Reportes Académicos</span>
              </div>
            </div>
          <?php endif; ?>

        <?php else: ?>
          <!-- =================================================================
               PESTAÑA 3: HISTORIAL GENERAL (PERIODOS CONCLUIDOS)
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
  <script src="../../assets/js/compartido/reportes_exportador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/reportes_exportador.js') ?>"></script>
</body>
</html>
