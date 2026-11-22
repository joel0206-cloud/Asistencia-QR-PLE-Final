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

// Exportaciones XLSX, PDF y CSV
if (isset($_GET['exportar'])) {
    $tipoExp = (string) $_GET['exportar'];
    $seccionExp = (string) ($_GET['seccion'] ?? 'sesiones');

    if ($tipoExp === 'xlsx') {
        if ($seccionExp === 'docentes') {
            exportarDocentesHistorialXlsx($pdo, $idPeriodo, '', '', $resumen['nombre'], '');
        } elseif ($seccionExp === 'alumnos') {
            exportarAlumnosHistorialXlsx($pdo, $idPeriodo, '', '', '', $resumen['nombre'], '');
        } else {
            exportarSesionesHistorialCoordinadorXlsx($pdo, 'Cerrado', $idPeriodo, '', '', 0, '');
        }
    } elseif ($tipoExp === 'csv') {
        if ($seccionExp === 'docentes') {
            exportarDocentesHistorialCsv($pdo, $idPeriodo, '', '', $resumen['nombre'], '');
        } elseif ($seccionExp === 'alumnos') {
            exportarAlumnosHistorialCsv($pdo, $idPeriodo, '', '', '', $resumen['nombre'], '');
        } else {
            exportarSesionesHistorialCoordinadorCsv($pdo, 'Cerrado', $idPeriodo, '', '', 0, '');
        }
    } elseif ($tipoExp === 'pdf') {
        exportarSesionesHistorialCoordinadorPdf($pdo, 'Cerrado', $idPeriodo, '', '', 0, '');
    }
}

// Paginación independiente de 5 en 5 registros para cada tabla
$paginaSes = max(1, (int) ($_GET['p_ses'] ?? 1));
$totalSesiones = contarSesionesHistorialCoordinador($pdo, 'Cerrado', $idPeriodo);
$paginacionSes = calcularParametrosPaginacion($totalSesiones, $paginaSes, 5);
$sesiones = obtenerSesionesHistorialCoordinador(
    $pdo,
    'Cerrado',
    $idPeriodo,
    '',
    '',
    0,
    '',
    $paginacionSes['por_pagina'],
    $paginacionSes['desplazamiento']
);

$paginaDoc = max(1, (int) ($_GET['p_doc'] ?? 1));
$totalDocentes = contarDocentesPeriodoHistorial($pdo, $idPeriodo);
$paginacionDoc = calcularParametrosPaginacion($totalDocentes, $paginaDoc, 5);
$docentes = obtenerDocentesPeriodoHistorial(
    $pdo,
    $idPeriodo,
    '',
    '',
    '',
    $paginacionDoc['por_pagina'],
    $paginacionDoc['desplazamiento']
);

$paginaAlu = max(1, (int) ($_GET['p_alu'] ?? 1));
$totalAlumnos = contarAlumnosPeriodoHistorial($pdo, $idPeriodo);
$paginacionAlu = calcularParametrosPaginacion($totalAlumnos, $paginaAlu, 5);
$alumnos = obtenerAlumnosPeriodoHistorial(
    $pdo,
    $idPeriodo,
    '',
    '',
    '',
    '',
    $paginacionAlu['por_pagina'],
    $paginacionAlu['desplazamiento']
);

// Parámetros de URL base para que cada paginador preserve el estado de las otras tablas
$paramsBase = ['id' => $idPeriodo];
if ($paginacionSes['pagina_actual'] > 1) {
    $paramsBase['p_ses'] = $paginacionSes['pagina_actual'];
}
if ($paginacionDoc['pagina_actual'] > 1) {
    $paramsBase['p_doc'] = $paginacionDoc['pagina_actual'];
}
if ($paginacionAlu['pagina_actual'] > 1) {
    $paramsBase['p_alu'] = $paginacionAlu['pagina_actual'];
}

$paramsSes = $paramsBase;
unset($paramsSes['p_ses']);

$paramsDoc = $paramsBase;
unset($paramsDoc['p_doc']);

$paramsAlu = $paramsBase;
unset($paramsAlu['p_alu']);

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

        <!-- =================================================================
             SECCIÓN 1: PASES DE LISTA Y SESIONES DE ASISTENCIA
             ================================================================= -->
        <div class="table-card" style="margin-bottom: 2rem;">
          <div class="table-header-box" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 1rem;">
            <div>
              <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--color-primary, #db2777);">
                  <polyline points="9 11 12 14 22 4"></polyline>
                  <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                </svg>
                <span>Pases de Lista y Asistencias</span>
                <span class="badge-count" style="margin-left: 0.35rem;"><?= $totalSesiones ?></span>
              </h3>
              <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">Sesiones de asistencia emitidas por los docentes durante este ciclo escolar</p>
            </div>
            <div class="toolbar-actions" style="display: flex; align-items: center; gap: 0.5rem;">
              <span class="export-label" style="font-size: 0.82rem; color: var(--text-muted); font-weight: 600;">Exportar:</span>
              <a href="Detalle.php?id=<?= $idPeriodo ?>&seccion=sesiones&exportar=xlsx" class="btn-export excel" title="Exportar pases de lista a Excel (.xlsx)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                <span>Excel</span>
              </a>
              <a href="Detalle.php?id=<?= $idPeriodo ?>&seccion=sesiones&exportar=pdf" class="btn-export pdf" title="Exportar pases de lista a PDF (.pdf)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
                <span>PDF</span>
              </a>
              <a href="Detalle.php?id=<?= $idPeriodo ?>&seccion=sesiones&exportar=csv" class="btn-export csv" title="Exportar pases de lista a CSV (.csv)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                <span>CSV</span>
              </a>
            </div>
          </div>
          <div class="table-responsive">
            <table class="data-table">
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
                    <td colspan="8" style="text-align: center; padding: 2.5rem 1.5rem;">
                      <p style="font-size: 0.95rem; color: var(--text-muted); margin: 0;">No se registraron pases de lista en este ciclo escolar.</p>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php $iSes = $paginacionSes['desplazamiento'] + 1; foreach ($sesiones as $s): ?>
                    <tr>
                      <td class="cell-numero"><?= $iSes++ ?></td>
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
                      <td style="text-align: center;"><span class="badge-count"><?= (int) $s['total_alumnos'] ?></span></td>
                      <td>
                        <div class="asist-badges-row">
                          <span class="asist-mini-badge presente" title="Presentes">&check; <?= (int) $s['total_presentes'] ?></span>
                          <a href="DetalleSesion.php?id=<?= (int) $s['id_sesion'] ?>&tab=general&periodo=<?= $idPeriodo ?>&filtro=Inasistencia" class="asist-mini-badge inasistencia" style="text-decoration: none;" title="Ver alumnos que faltaron">&cross; <?= (int) $s['total_inasistencias'] ?></a>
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
                          <a href="DetalleSesion.php?id=<?= (int) $s['id_sesion'] ?>&tab=general&periodo=<?= $idPeriodo ?>" class="btn-table-action view" title="Ver pase de lista completo" aria-label="Ver pase de lista completo">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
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
          <div class="table-footer" style="padding: 0.75rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div class="table-footer-info">
              Mostrando <strong><?= count($sesiones) ?></strong> de <strong><?= $totalSesiones ?></strong> pase(s) de lista
            </div>
            <?= renderizarPaginacion($paginacionSes['pagina_actual'], $paginacionSes['total_paginas'], $paramsSes, 'p_ses') ?>
            <span style="font-size: 0.82rem; color: var(--text-muted);">ASISTENCIA QR &bull; Pases de Lista</span>
          </div>
        </div>

        <!-- =================================================================
             SECCIÓN 2: DOCENTES Y GRUPOS IMPARTIDOS
             ================================================================= -->
        <div class="table-card" style="margin-bottom: 2rem;">
          <div class="table-header-box" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 1rem;">
            <div>
              <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #10b981;">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span>Docentes y Grupos Impartidos</span>
                <span class="badge-count" style="margin-left: 0.35rem;"><?= $totalDocentes ?></span>
              </h3>
              <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">Plantilla docente asignada y grupos atendidos en este ciclo escolar</p>
            </div>
            <div class="toolbar-actions" style="display: flex; align-items: center; gap: 0.5rem;">
              <span class="export-label" style="font-size: 0.82rem; color: var(--text-muted); font-weight: 600;">Exportar:</span>
              <a href="Detalle.php?id=<?= $idPeriodo ?>&seccion=docentes&exportar=xlsx" class="btn-export excel" title="Exportar docentes a Excel (.xlsx)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                <span>Excel</span>
              </a>
              <a href="Detalle.php?id=<?= $idPeriodo ?>&seccion=docentes&exportar=csv" class="btn-export csv" title="Exportar docentes a CSV (.csv)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                <span>CSV</span>
              </a>
            </div>
          </div>
          <div class="table-responsive">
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
                <?php if (empty($docentes)): ?>
                  <tr>
                    <td colspan="9" style="text-align: center; padding: 2.5rem 1.5rem;">
                      <p style="font-size: 0.95rem; color: var(--text-muted); margin: 0;">No se registraron docentes ni grupos asignados en este periodo.</p>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php $iDoc = $paginacionDoc['desplazamiento'] + 1; foreach ($docentes as $r): ?>
                    <tr>
                      <td class="cell-numero"><?= $iDoc++ ?></td>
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
                          Archivado
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="table-footer" style="padding: 0.75rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div class="table-footer-info">
              Mostrando <strong><?= count($docentes) ?></strong> de <strong><?= $totalDocentes ?></strong> grupo(s) y docente(s)
            </div>
            <?= renderizarPaginacion($paginacionDoc['pagina_actual'], $paginacionDoc['total_paginas'], $paramsDoc, 'p_doc') ?>
            <span style="font-size: 0.82rem; color: var(--text-muted);">ASISTENCIA QR &bull; Plantilla Docente</span>
          </div>
        </div>

        <!-- =================================================================
             SECCIÓN 3: ALUMNOS INSCRITOS EN EL PERIODO
             ================================================================= -->
        <div class="table-card" style="margin-bottom: 2rem;">
          <div class="table-header-box" style="display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 1rem;">
            <div>
              <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0; color: var(--text-main); display: flex; align-items: center; gap: 0.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #3b82f6;">
                  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <span>Alumnos Inscritos en el Periodo</span>
                <span class="badge-count" style="margin-left: 0.35rem;"><?= $totalAlumnos ?></span>
              </h3>
              <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">Estudiantes matriculados y balance de asistencia en este ciclo escolar</p>
            </div>
            <div class="toolbar-actions" style="display: flex; align-items: center; gap: 0.5rem;">
              <span class="export-label" style="font-size: 0.82rem; color: var(--text-muted); font-weight: 600;">Exportar:</span>
              <a href="Detalle.php?id=<?= $idPeriodo ?>&seccion=alumnos&exportar=xlsx" class="btn-export excel" title="Exportar alumnos a Excel (.xlsx)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                <span>Excel</span>
              </a>
              <a href="Detalle.php?id=<?= $idPeriodo ?>&seccion=alumnos&exportar=csv" class="btn-export csv" title="Exportar alumnos a CSV (.csv)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                <span>CSV</span>
              </a>
            </div>
          </div>
          <div class="table-responsive">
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
                <?php if (empty($alumnos)): ?>
                  <tr>
                    <td colspan="11" style="text-align: center; padding: 2.5rem 1.5rem;">
                      <p style="font-size: 0.95rem; color: var(--text-muted); margin: 0;">No se registraron alumnos inscritos en este ciclo escolar.</p>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php $iAlu = $paginacionAlu['desplazamiento'] + 1; foreach ($alumnos as $r): ?>
                    <tr>
                      <td class="cell-numero"><?= $iAlu++ ?></td>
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
          </div>
          <div class="table-footer" style="padding: 0.75rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div class="table-footer-info">
              Mostrando <strong><?= count($alumnos) ?></strong> de <strong><?= $totalAlumnos ?></strong> alumno(s) inscrito(s)
            </div>
            <?= renderizarPaginacion($paginacionAlu['pagina_actual'], $paginacionAlu['total_paginas'], $paramsAlu, 'p_alu') ?>
            <span style="font-size: 0.82rem; color: var(--text-muted);">ASISTENCIA QR &bull; Estudiantes Matriculados</span>
          </div>
        </div>

      </div>
    </main>
  </div>

  <!-- Scripts Oficiales del Coordinador -->
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
</body>
</html>
