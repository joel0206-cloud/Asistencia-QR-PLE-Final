<?php
/**
 * ASISTENCIA QR - Portal Docente
 * Módulo: Historial de Pases de Lista y Reportes Académicos
 * Archivo: Index.php
 * Responsabilidad: Vista unificada de consulta de sesiones históricas y reportes académicos
 * con métricas de cumplimiento, semáforo de riesgo y observaciones por alumno.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../ConsultasDocente.php';
require_once __DIR__ . '/ConsultasHistorial.php';
require_once __DIR__ . '/ExportadorHistorialDocente.php';

$numeroDocente = (string) $usuarioSesion['numero_docente'];

// Procesar exportaciones antes de enviar encabezados o HTML
manejarExportacionesHistorialDocente($pdo, $numeroDocente);

// Control estricto de caché
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$tabActivo = in_array($_GET['tab'] ?? '', ['clases', 'reportes'], true) ? (string) $_GET['tab'] : 'clases';
$seccionActiva = ($tabActivo === 'reportes') ? 'reportes' : 'historial';
$tituloPagina = ($tabActivo === 'reportes') ? 'Reportes Académicos' : 'Historial de Asistencias';
$subtituloPagina = ($tabActivo === 'reportes')
    ? 'Concentrado de asistencias, porcentaje de cumplimiento y observaciones de alumnos'
    : 'Pases de lista emitidos y registros de asistencia por fecha';
$migasDocente = [
    ['texto' => 'Historial', 'url' => 'Index.php?tab=clases'],
    ['texto' => ($tabActivo === 'reportes' ? 'Reportes Académicos' : 'Pases de lista')]
];

// -------------------------------------------------------------------------
// DATOS PESTAÑA 1: HISTORIAL DE CLASES
// -------------------------------------------------------------------------
$busqueda = normalizarTextoDocente($_GET['busqueda'] ?? '', 80);
$filtroPeriodo = normalizarIdDocente($_GET['periodo'] ?? null);
$filtroGrupo = normalizarIdDocente($_GET['grupo'] ?? null);
$filtroEstado = is_string($_GET['estado'] ?? null) ? trim($_GET['estado']) : '';
$filtroEstado = in_array($filtroEstado, ['Iniciada', 'Finalizada'], true) ? $filtroEstado : '';

$periodosFiltro = obtenerPeriodosHistorialDocente($pdo, $numeroDocente);
$gruposFiltro = obtenerGruposHistorialDocente($pdo, $numeroDocente, $filtroPeriodo);

$pagina = max(1, normalizarIdDocente($_GET['pagina'] ?? 1));
$totalSesiones = contarSesionesHistorialDocente(
    $pdo,
    $numeroDocente,
    $busqueda,
    $filtroPeriodo,
    $filtroGrupo,
    $filtroEstado
);
$paginacion = calcularParametrosPaginacion($totalSesiones, $pagina, 15);
$sesiones = obtenerSesionesHistorialDocente(
    $pdo,
    $numeroDocente,
    $busqueda,
    $filtroPeriodo,
    $filtroGrupo,
    $filtroEstado,
    '',
    '',
    $paginacion['por_pagina'],
    $paginacion['desplazamiento']
);

$filtrosUrl = array_filter([
    'tab' => 'clases',
    'busqueda' => $busqueda,
    'periodo' => $filtroPeriodo > 0 ? $filtroPeriodo : null,
    'grupo' => $filtroGrupo > 0 ? $filtroGrupo : null,
    'estado' => $filtroEstado !== '' ? $filtroEstado : null,
], fn($v) => $v !== null && $v !== '');

$paramsExport = http_build_query($filtrosUrl);
$queryExport = $paramsExport !== '' ? '&' . $paramsExport : '';

// -------------------------------------------------------------------------
// DATOS PESTAÑA 2: REPORTES ACADÉMICOS Y OBSERVACIONES
// -------------------------------------------------------------------------
$periodosReporte = obtenerPeriodosDocenteParaReportes($pdo, $numeroDocente);
$repPeriodo = normalizarIdDocente($_GET['rep_periodo'] ?? null);
if ($repPeriodo === 0 && !empty($periodosReporte)) {
    $repPeriodo = (int) $periodosReporte[0]['id_periodo'];
}

$gruposReporte = obtenerGruposDocenteParaReportes($pdo, $numeroDocente, $repPeriodo);
$repGrupo = normalizarIdDocente($_GET['rep_grupo'] ?? null);
if ($repGrupo === 0 && !empty($gruposReporte)) {
    $repGrupo = (int) $gruposReporte[0]['id_grupo'];
}

$nombreGrupoReporte = 'Sin grupo';
$nombrePeriodoReporte = 'Sin periodo';
foreach ($gruposReporte as $gr) {
    if ((int) $gr['id_grupo'] === $repGrupo) {
        $nombreGrupoReporte = $gr['nombre_level'] . ' — ' . $gr['nombre_grupo'];
        $nombrePeriodoReporte = (string) $gr['nombre_periodo'];
        break;
    }
}

$alumnosReporte = [];
$totalClasesReporte = 0;
$metricasReporte = [
    'total_sesiones' => 0,
    'total_alumnos' => 0,
    'promedio_grupal' => 0.0,
    'alumnos_regulares' => 0,
    'alumnos_en_riesgo' => 0,
    'alumnos_criticos' => 0,
];

if ($repGrupo > 0 && $repPeriodo > 0) {
    $alumnosReporte = obtenerReporteAcademicoAlumnos($pdo, $numeroDocente, $repGrupo, $repPeriodo);
    $totalClasesReporte = obtenerTotalClasesGrupo($pdo, $numeroDocente, $repGrupo, $repPeriodo);
    $metricasReporte = calcularMetricasReporteAcademico($alumnosReporte, $totalClasesReporte);
}

$paramsExportRep = http_build_query([
    'tab' => 'reportes',
    'tipo' => 'reporte_academico',
    'periodo' => $repPeriodo,
    'grupo' => $repGrupo,
    'nombre_grupo' => $nombreGrupoReporte,
    'nombre_periodo' => $nombrePeriodoReporte
]);

$cssModuloDocente = __DIR__ . '/../../assets/css/docente/historial.css';

require __DIR__ . '/../Cabecera.php';
?>
<div class="teacher-history-page">
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Pestañas Superiores de Navegación NAV -->
  <nav class="teacher-top-nav-tabs" role="tablist" aria-label="Navegación de Historial y Reportes">
    <button type="button" class="teacher-top-nav-btn <?= ($tabActivo === 'clases') ? 'active' : '' ?>"
            id="tabNavClases" role="tab"
            aria-selected="<?= ($tabActivo === 'clases') ? 'true' : 'false' ?>"
            aria-controls="panelHistorialClases">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
      </svg>
      <span>Historial de Clases</span>
      <span class="teacher-tab-badge"><?= number_format($totalSesiones) ?></span>
    </button>

    <button type="button" class="teacher-top-nav-btn <?= ($tabActivo === 'reportes') ? 'active' : '' ?>"
            id="tabNavReportes" role="tab"
            aria-selected="<?= ($tabActivo === 'reportes') ? 'true' : 'false' ?>"
            aria-controls="panelReportesAcademicos">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="18" y1="20" x2="18" y2="10"></line>
        <line x1="12" y1="20" x2="12" y2="4"></line>
        <line x1="6" y1="20" x2="6" y2="14"></line>
      </svg>
      <span>Reportes Académicos</span>
      <?php if ($metricasReporte['alumnos_en_riesgo'] > 0 || $metricasReporte['alumnos_criticos'] > 0): ?>
        <span class="teacher-tab-badge badge-risk" title="<?= ($metricasReporte['alumnos_en_riesgo'] + $metricasReporte['alumnos_criticos']) ?> alumno(s) en riesgo">
          ⚠ <?= ($metricasReporte['alumnos_en_riesgo'] + $metricasReporte['alumnos_criticos']) ?>
        </span>
      <?php endif; ?>
    </button>
  </nav>

  <!-- =========================================================================
       PANEL 1: HISTORIAL DE CLASES
       ========================================================================= -->
  <div id="panelHistorialClases" role="tabpanel" aria-labelledby="tabNavClases" style="<?= ($tabActivo === 'clases') ? '' : 'display: none;' ?>">
    <!-- Encabezado de la página -->
    <section class="teacher-page-heading teacher-history-heading">
      <div class="teacher-history-heading-content">
        <div>
          <span class="section-title-tag">Registro Histórico</span>
          <h2>Historial de Asistencias</h2>
          <p>Consulta las fechas y horas en que emitiste tus pases de lista, los alumnos registrados y descarga reportes oficiales.</p>
        </div>
        <div class="history-quick-stats">
          <div class="quick-stat-box">
            <span class="quick-stat-num"><?= number_format($totalSesiones) ?></span>
            <span class="quick-stat-lbl">Sesiones emitidas</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Barra de Filtros y Búsqueda -->
    <section class="teacher-filter-card filter-toolbar" aria-label="Filtrar sesiones de asistencia">
      <form action="Index.php" method="get" class="teacher-history-filter-form" data-validar-form>
        <input type="hidden" name="tab" value="clases">
        <div class="filter-inputs-grid">
          <div class="filter-field-search">
            <label class="teacher-search-field">
              <span class="sr-only">Buscar grupo, nivel o periodo</span>
              <input type="search" name="busqueda" maxlength="80" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar grupo, nivel o periodo...">
            </label>
          </div>

          <div class="filter-field-select">
            <label for="filtroPeriodo" class="sr-only">Periodo</label>
            <select id="filtroPeriodo" name="periodo">
              <option value="">Todos los periodos</option>
              <?php foreach ($periodosFiltro as $p): ?>
                <option value="<?= (int) $p['id_periodo'] ?>" <?= $filtroPeriodo === (int) $p['id_periodo'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="filter-field-select">
            <label for="filtroGrupo" class="sr-only">Grupo</label>
            <select id="filtroGrupo" name="grupo">
              <option value="">Todos los grupos</option>
              <?php foreach ($gruposFiltro as $g): ?>
                <option value="<?= (int) $g['id_grupo'] ?>" <?= $filtroGrupo === (int) $g['id_grupo'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($g['nombre_level'] . ' — ' . $g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="filter-field-select">
            <label for="filtroEstado" class="sr-only">Estado</label>
            <select id="filtroEstado" name="estado">
              <option value="">Todos los estados</option>
              <option value="Finalizada" <?= $filtroEstado === 'Finalizada' ? 'selected' : '' ?>>Finalizadas</option>
              <option value="Iniciada" <?= $filtroEstado === 'Iniciada' ? 'selected' : '' ?>>En curso (Iniciadas)</option>
            </select>
          </div>

          <div class="filter-buttons-row">
            <button type="submit" class="teacher-primary-button">Filtrar</button>
            <a href="Index.php?tab=clases" class="teacher-secondary-link">Limpiar</a>
          </div>
        </div>
      </form>
    </section>

    <!-- Tarjeta con Tabla de Sesiones Históricas -->
    <section class="teacher-list-card" aria-labelledby="historialTablaTitulo">
      <div class="teacher-list-header">
        <div>
          <h3 id="historialTablaTitulo">Pases de Lista Realizados</h3>
          <p><?= number_format($totalSesiones) ?> sesión<?= $totalSesiones === 1 ? '' : 'es' ?> encontrada<?= $totalSesiones === 1 ? '' : 's' ?></p>
        </div>
        <div class="export-actions" role="group" aria-label="Opciones de exportación de historial">
          <span class="export-label">Exportar:</span>
          <a href="Index.php?exportar=xlsx<?= $queryExport ?>" class="btn-export excel btn-xlsx" id="btnExportExcel" title="Exportar historial a Microsoft Excel (.xlsx)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="8" y1="13" x2="16" y2="17"></line>
              <line x1="16" y1="13" x2="8" y2="17"></line>
            </svg>
            <span>Excel</span>
          </a>
          <a href="Index.php?exportar=pdf<?= $queryExport ?>" class="btn-export pdf btn-pdf" id="btnExportPdf" title="Exportar reporte de historial en PDF (.pdf)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <path d="M9 15h6"></path>
              <path d="M9 11h6"></path>
            </svg>
            <span>PDF</span>
          </a>
          <a href="Index.php?exportar=csv<?= $queryExport ?>" class="btn-export csv btn-csv" id="btnExportCsv" title="Exportar historial a formato CSV (.csv)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
              <polyline points="7 10 12 15 17 10"></polyline>
              <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            <span>CSV</span>
          </a>
        </div>
      </div>

      <?php if ($sesiones === []): ?>
        <div class="teacher-empty-state">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 0.5rem;" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <polyline points="12 6 12 12 16 14"></polyline>
          </svg>
          <strong>No se encontraron pases de lista en este periodo o filtro.</strong>
          <p>Cuando inicies o finalices sesiones de clase con tus grupos asignados, quedarán registradas aquí permanentemente.</p>
        </div>
      <?php else: ?>
        <div class="teacher-table-scroll">
          <table class="teacher-data-table teacher-history-table">
            <thead>
              <tr>
                <th scope="col" class="teacher-number-column">#</th>
                <th scope="col">Fecha de Emisión</th>
                <th scope="col">Grupo y Nivel</th>
                <th scope="col">Periodo</th>
                <th scope="col">Horario y Días</th>
                <th scope="col">Total Alumnos</th>
                <th scope="col">Asistencias</th>
                <th scope="col">Estado</th>
                <th scope="col" class="teacher-actions-column">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($sesiones as $indice => $ses): ?>
                <?php
                $fechaFormateada = date('d/m/Y', strtotime((string) $ses['fecha_emision']));
                $horaInicioFmt = substr((string) $ses['hora_emision'], 0, 5);
                $horaFinFmt = !empty($ses['fecha_hora_fin']) ? substr((string) $ses['fecha_hora_fin'], 11, 5) : '—';
                $tieneHorario = !empty($ses['horario_inicio']) && !empty($ses['horario_fin']);
                $textoHorario = $tieneHorario
                    ? substr((string) $ses['horario_inicio'], 0, 5) . ' - ' . substr((string) $ses['horario_fin'], 0, 5) . ' hrs'
                    : 'Horario libre';
                $textoDias = !empty($ses['dias_semana']) ? (string) $ses['dias_semana'] : 'Días no especificados';
                $alumnosEnGrupo = max((int) ($ses['total_alumnos_grupo'] ?? 0), (int) ($ses['total_registros'] ?? 0));
                ?>
                <tr>
                  <td class="teacher-row-number">#<?= $paginacion['desplazamiento'] + $indice + 1 ?></td>
                  <td>
                    <div class="history-date-cell">
                      <strong class="history-main-date">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        <?= $fechaFormateada ?>
                      </strong>
                      <span class="history-time-range">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <?= $horaInicioFmt ?> a <?= $horaFinFmt ?> hrs
                      </span>
                    </div>
                  </td>
                  <td>
                    <div class="history-group-cell">
                      <span class="teacher-data-tag teacher-data-tag-primary"><?= htmlspecialchars((string) $ses['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></span>
                      <span class="teacher-data-tag teacher-data-tag-info"><?= htmlspecialchars((string) $ses['nombre_level'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                  </td>
                  <td>
                    <span class="teacher-data-tag teacher-data-tag-neutral"><?= htmlspecialchars((string) $ses['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></span>
                  </td>
                  <td>
                    <div class="teacher-horario-cell">
                      <div class="teacher-horario-dias">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        <span><?= htmlspecialchars($textoDias, ENT_QUOTES, 'UTF-8') ?></span>
                      </div>
                      <div class="teacher-horario-horas">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <span><?= htmlspecialchars($textoHorario, ENT_QUOTES, 'UTF-8') ?></span>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="history-total-alumnos-badge" title="Total de alumnos asignados en el grupo">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-3-3.87"></path><path d="M9 21v-2a4 4 0 0 1 3-3.87"></path><circle cx="9" cy="7" r="4"></circle><circle cx="17" cy="7" r="3"></circle></svg>
                      <strong><?= $alumnosEnGrupo ?></strong> <?= $alumnosEnGrupo === 1 ? 'alumno' : 'alumnos' ?>
                    </span>
                  </td>
                  <td>
                    <div class="attendance-breakdown-pills">
                      <span class="breakdown-pill pill-presentes" data-tooltip="Asistencia" aria-label="Asistencia">
                        ✓ <?= (int) $ses['total_asistencias'] ?>
                      </span>
                      <span class="breakdown-pill pill-faltas" data-tooltip="Falta" aria-label="Falta">
                        ✗ <?= (int) $ses['total_faltas'] ?>
                      </span>
                      <span class="breakdown-pill pill-permisos" data-tooltip="Permiso" aria-label="Permiso">
                        📋 <?= (int) $ses['total_permisos'] ?>
                      </span>
                      <?php if ((int) $ses['total_retardos'] > 0): ?>
                        <span class="breakdown-pill pill-retardos" data-tooltip="Retardo" aria-label="Retardo">
                          ⏱ <?= (int) $ses['total_retardos'] ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <span class="teacher-class-status <?= $ses['estado'] === 'Iniciada' ? 'is-open' : 'is-closed' ?>">
                      <span aria-hidden="true" class="teacher-status-dot"></span>
                      <?= htmlspecialchars((string) $ses['estado'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </td>
                  <td class="teacher-actions-column">
                    <div class="history-actions-flex">
                      <a class="teacher-table-action" href="../clases/Sesion.php?id=<?= (int) $ses['id_sesion'] ?>" title="<?= $ses['estado'] === 'Iniciada' ? 'Pasar lista' : 'Ver detalle de la sesión' ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        <span><?= $ses['estado'] === 'Iniciada' ? 'Pasar lista' : 'Ver' ?></span>
                      </a>
                      <a class="action-btn-mini btn-mini-xlsx" href="../clases/Sesion.php?id=<?= (int) $ses['id_sesion'] ?>&exportar=xlsx" title="Exportar sesión a Excel (.xlsx)">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                        <span>Excel</span>
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], $filtrosUrl) ?>
      <?php endif; ?>
    </section>
  </div>

  <!-- =========================================================================
       PANEL 2: REPORTES ACADÉMICOS Y OBSERVACIONES
       ========================================================================= -->
  <div id="panelReportesAcademicos" role="tabpanel" aria-labelledby="tabNavReportes" style="<?= ($tabActivo === 'reportes') ? '' : 'display: none;' ?>">
    <!-- Encabezado del Reporte -->
    <section class="teacher-page-heading teacher-history-heading">
      <div class="teacher-history-heading-content">
        <div>
          <span class="section-title-tag">Rendimiento Académico</span>
          <h2>Reporte Concentrado de Asistencias</h2>
          <p>Supervisa el cumplimiento de asistencia por alumno, detecta estudiantes en riesgo de reprobación y consulta las observaciones e incidencias registradas en clase.</p>
        </div>
      </div>
    </section>

    <!-- Barra de Selección de Periodo y Grupo -->
    <section class="teacher-filter-card filter-toolbar" aria-label="Seleccionar grupo para el reporte académico">
      <form action="Index.php" method="get" class="teacher-history-filter-form">
        <input type="hidden" name="tab" value="reportes">
        <div class="filter-inputs-grid">
          <div class="filter-field-select" style="flex: 1 1 16rem;">
            <label for="repPeriodoSelect" class="sr-only">Periodo Escolar</label>
            <select id="repPeriodoSelect" name="rep_periodo" onchange="this.form.submit()">
              <?php foreach ($periodosReporte as $pr): ?>
                <option value="<?= (int) $pr['id_periodo'] ?>" <?= $repPeriodo === (int) $pr['id_periodo'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars((string) $pr['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="filter-field-select" style="flex: 1 1 18rem;">
            <label for="repGrupoSelect" class="sr-only">Grupo Asignado</label>
            <select id="repGrupoSelect" name="rep_grupo" onchange="this.form.submit()">
              <?php foreach ($gruposReporte as $gr): ?>
                <option value="<?= (int) $gr['id_grupo'] ?>" <?= $repGrupo === (int) $gr['id_grupo'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($gr['nombre_level'] . ' — ' . $gr['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="filter-buttons-row">
            <button type="submit" class="teacher-primary-button">Consultar Reporte</button>
          </div>
        </div>
      </form>
    </section>

    <?php if ($repGrupo === 0 || empty($alumnosReporte)): ?>
      <div class="teacher-empty-state">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 0.5rem;" aria-hidden="true">
          <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
          <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
          <circle cx="9" cy="7" r="4"></circle>
          <circle cx="17" cy="7" r="3"></circle>
        </svg>
        <strong>No hay datos ni alumnos inscritos para el grupo seleccionado.</strong>
        <p>Asegúrate de seleccionar un periodo y grupo válidos donde tengas asignación activa.</p>
      </div>
    <?php else: ?>
      <!-- Tarjetas KPI de Resumen Grupal -->
      <div class="academic-report-kpis">
        <div class="academic-kpi-card">
          <div class="academic-kpi-icon icon-blue">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
          </div>
          <div class="academic-kpi-data">
            <span class="academic-kpi-value"><?= $metricasReporte['total_sesiones'] ?></span>
            <span class="academic-kpi-label">Clases impartidas</span>
          </div>
        </div>

        <div class="academic-kpi-card">
          <div class="academic-kpi-icon icon-purple">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-3-3.87"></path><path d="M9 21v-2a4 4 0 0 1 3-3.87"></path><circle cx="9" cy="7" r="4"></circle><circle cx="17" cy="7" r="3"></circle></svg>
          </div>
          <div class="academic-kpi-data">
            <span class="academic-kpi-value"><?= $metricasReporte['total_alumnos'] ?></span>
            <span class="academic-kpi-label">Alumnos inscritos</span>
          </div>
        </div>

        <div class="academic-kpi-card">
          <div class="academic-kpi-icon icon-green">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
          </div>
          <div class="academic-kpi-data">
            <span class="academic-kpi-value"><?= $metricasReporte['promedio_grupal'] ?>%</span>
            <span class="academic-kpi-label">Promedio de asistencia</span>
          </div>
        </div>

        <div class="academic-kpi-card">
          <div class="academic-kpi-icon <?= ($metricasReporte['alumnos_en_riesgo'] + $metricasReporte['alumnos_criticos']) > 0 ? 'icon-red' : 'icon-green' ?>">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
          </div>
          <div class="academic-kpi-data">
            <span class="academic-kpi-value"><?= ($metricasReporte['alumnos_en_riesgo'] + $metricasReporte['alumnos_criticos']) ?></span>
            <span class="academic-kpi-label">Alumnos en riesgo</span>
          </div>
        </div>
      </div>

      <!-- Tabla de Reporte Académico por Alumno -->
      <section class="teacher-list-card" aria-labelledby="reporteTablaTitulo">
        <div class="teacher-list-header">
          <div>
            <h3 id="reporteTablaTitulo"><?= htmlspecialchars($nombreGrupoReporte, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($nombrePeriodoReporte, ENT_QUOTES, 'UTF-8') ?></h3>
            <p>Listado nominal con porcentaje acumulado de asistencia e incidencias registradas</p>
          </div>
          <div class="export-actions" role="group" aria-label="Exportar reporte académico">
            <span class="export-label">Descargar:</span>
            <a href="Index.php?exportar=xlsx&<?= $paramsExportRep ?>" class="btn-export excel btn-xlsx" title="Exportar concentrado a Microsoft Excel (.xlsx)">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="17"></line><line x1="16" y1="13" x2="8" y2="17"></line></svg>
              <span>Excel</span>
            </a>
            <a href="Index.php?exportar=pdf&<?= $paramsExportRep ?>" class="btn-export pdf btn-pdf" title="Exportar concentrado en formato PDF (.pdf)">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
              <span>PDF</span>
            </a>
          </div>
        </div>

        <div class="teacher-table-scroll">
          <table class="teacher-data-table teacher-history-table">
            <thead>
              <tr>
                <th scope="col" class="teacher-number-column">#</th>
                <th scope="col">Matrícula</th>
                <th scope="col">Alumno</th>
                <th scope="col">Carrera / Grupo</th>
                <th scope="col" title="Asistencias cumplidas">✓ Asist.</th>
                <th scope="col" title="Retardos">⏱ Ret.</th>
                <th scope="col" title="Permisos justificados">📋 Perm.</th>
                <th scope="col" title="Faltas injustificadas">✗ Faltas</th>
                <th scope="col">% Asistencia</th>
                <th scope="col">Estado</th>
                <th scope="col">Observaciones e Incidencias</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($alumnosReporte as $idx => $alu): ?>
                <tr>
                  <td class="teacher-row-number">#<?= $idx + 1 ?></td>
                  <td><strong><?= htmlspecialchars((string) $alu['matricula'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                  <td>
                    <div class="student-name-cell">
                      <strong><?= htmlspecialchars((string) $alu['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                  </td>
                  <td>
                    <div class="history-group-cell">
                      <span class="teacher-data-tag teacher-data-tag-neutral" style="font-size: 0.74rem;"><?= htmlspecialchars((string) $alu['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?></span>
                      <?php if (!empty($alu['grupo_academico'])): ?>
                        <span class="teacher-data-tag teacher-data-tag-info" style="font-size: 0.74rem;"><?= htmlspecialchars((string) $alu['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td><span class="breakdown-pill pill-presentes">✓ <?= (int) $alu['total_asistencias'] ?></span></td>
                  <td><span class="breakdown-pill pill-retardos">⏱ <?= (int) $alu['total_retardos'] ?></span></td>
                  <td><span class="breakdown-pill pill-permisos">📋 <?= (int) $alu['total_permisos'] ?></span></td>
                  <td><span class="breakdown-pill pill-faltas">✗ <?= (int) $alu['total_faltas'] ?></span></td>
                  <td>
                    <div class="academic-progress-wrap">
                      <div class="academic-progress-bar">
                        <div class="academic-progress-fill <?= $alu['porcentaje_asistencia'] >= 80 ? 'fill-regular' : ($alu['porcentaje_asistencia'] >= 60 ? 'fill-riesgo' : 'fill-critico') ?>"
                             style="width: <?= min(100, max(0, $alu['porcentaje_asistencia'])) ?>%;"></div>
                      </div>
                      <span class="academic-progress-text"><?= $alu['porcentaje_asistencia'] ?>%</span>
                    </div>
                  </td>
                  <td>
                    <span class="academic-status-badge <?= htmlspecialchars((string) $alu['clase_estado'], ENT_QUOTES, 'UTF-8') ?>">
                      <?= htmlspecialchars((string) $alu['estado_academico'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </td>
                  <td class="academic-obs-cell">
                    <?php if (!empty($alu['observaciones_acumuladas'])): ?>
                      <span class="academic-obs-tag" title="<?= htmlspecialchars((string) $alu['observaciones_acumuladas'], ENT_QUOTES, 'UTF-8') ?>">
                        📝 <?= htmlspecialchars((string) $alu['observaciones_acumuladas'], ENT_QUOTES, 'UTF-8') ?>
                      </span>
                    <?php else: ?>
                      <span class="academic-obs-empty">Sin incidencias</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // Manejo accesible e interactivo de Pestañas (Historial de Clases y Reportes)
  const tabClases = document.getElementById('tabNavClases');
  const tabReportes = document.getElementById('tabNavReportes');
  const panelClases = document.getElementById('panelHistorialClases');
  const panelReportes = document.getElementById('panelReportesAcademicos');

  function activarTabHistorial(tab) {
    if (tab === 'reportes') {
      tabReportes.classList.add('active');
      tabReportes.setAttribute('aria-selected', 'true');
      tabClases.classList.remove('active');
      tabClases.setAttribute('aria-selected', 'false');
      panelReportes.style.display = '';
      panelClases.style.display = 'none';
      history.replaceState(null, '', 'Index.php?tab=reportes');
    } else {
      tabClases.classList.add('active');
      tabClases.setAttribute('aria-selected', 'true');
      tabReportes.classList.remove('active');
      tabReportes.setAttribute('aria-selected', 'false');
      panelClases.style.display = '';
      panelReportes.style.display = 'none';
      history.replaceState(null, '', 'Index.php?tab=clases');
    }
  }

  if (tabClases && tabReportes) {
    tabClases.addEventListener('click', () => activarTabHistorial('clases'));
    tabReportes.addEventListener('click', () => activarTabHistorial('reportes'));
  }
});
</script>
<?php require __DIR__ . '/../Pie.php'; ?>
