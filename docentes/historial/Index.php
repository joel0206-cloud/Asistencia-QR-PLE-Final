<?php
/**
 * ASISTENCIA QR - Portal Docente
 * Módulo: Historial de Pases de Lista y Reportes Académicos
 * Archivo: Index.php
 * Responsabilidad: Vista estructurada en 3 pestañas:
 *   1. Historial de Clases: Pases de lista del ciclo escolar activo.
 *   2. Reportes Académicos: Métricas de cumplimiento y observaciones del ciclo escolar activo.
 *   3. Historial General: Archivo histórico consolidado de ciclos escolares concluidos.
 * Incluye paginación institucional a 5 registros con identidad esmeralda docente.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../ConsultasDocente.php';
require_once __DIR__ . '/ConsultasHistorial.php';
require_once __DIR__ . '/ExportadorHistorialDocente.php';
require_once __DIR__ . '/../../includes/reportes_academicos_helper.php';

/**
 * @uses obtenerPeriodoActivoDocente()
 * @uses obtenerPeriodosCerradosDocente()
 * @uses obtenerPeriodosDocenteParaReportesActivo()
 * @uses obtenerGruposHistorialDocente()
 * @uses contarSesionesHistorialDocente()
 * @uses obtenerSesionesHistorialDocente()
 * @uses obtenerReporteAcademicoAlumnos()
 * @uses obtenerTotalClasesGrupo()
 * @uses calcularMetricasReporteAcademico()
 */

$numeroDocente = (string) $usuarioSesion['numero_docente'];

// Procesar exportaciones antes de enviar encabezados o HTML
manejarExportacionesHistorialDocente($pdo, $numeroDocente);

// Control estricto de caché
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$tabActivo = in_array($_GET['tab'] ?? '', ['clases', 'reportes', 'general'], true) ? (string) $_GET['tab'] : 'clases';
$seccionActiva = 'historial';

if ($tabActivo === 'reportes') {
    $tituloPagina = 'Reportes Académicos';
    $subtituloPagina = 'Concentrado de asistencias, porcentaje de cumplimiento y observaciones del ciclo activo';
    $migasDocente = [
        ['texto' => 'Historial / Reportes', 'url' => 'Index.php?tab=clases'],
        ['texto' => 'Reportes Académicos']
    ];
} elseif ($tabActivo === 'general') {
    $tituloPagina = 'Historial General';
    $subtituloPagina = 'Archivo consolidado de pases de lista de periodos escolares concluidos';
    $migasDocente = [
        ['texto' => 'Historial / Reportes', 'url' => 'Index.php?tab=general'],
        ['texto' => 'Periodos Concluidos']
    ];
} else {
    $tituloPagina = 'Historial de Asistencias';
    $subtituloPagina = 'Pases de lista emitidos y registros de asistencia del ciclo escolar activo';
    $migasDocente = [
        ['texto' => 'Historial / Reportes', 'url' => 'Index.php?tab=clases'],
        ['texto' => 'Ciclo Activo']
    ];
}

// Obtener el periodo escolar vigente institucional (Activo o Pausado)
$periodosVigentesDoc = obtenerPeriodosVigentesDocente($pdo, $numeroDocente);
$idsVigentesDoc = array_map(static fn(array $p): int => (int) $p['id_periodo'], $periodosVigentesDoc);

$idPeriodoSeleccionado = normalizarIdDocente($_GET['id_periodo'] ?? null);
if ($idPeriodoSeleccionado > 0 && !in_array($idPeriodoSeleccionado, $idsVigentesDoc, true)) {
    $idPeriodoSeleccionado = 0;
}
if ($idPeriodoSeleccionado === 0 && !empty($periodosVigentesDoc)) {
    $idPeriodoSeleccionado = (int) $periodosVigentesDoc[0]['id_periodo'];
}

$periodoActivo = null;
foreach ($periodosVigentesDoc as $pVig) {
    if ((int) $pVig['id_periodo'] === $idPeriodoSeleccionado) {
        $periodoActivo = $pVig;
        break;
    }
}
if ($periodoActivo === null && $idPeriodoSeleccionado === 0) {
    $periodoActivo = obtenerPeriodoActivoDocente($pdo);
    $idPeriodoSeleccionado = $periodoActivo !== null ? (int) $periodoActivo['id_periodo'] : 0;
}
$idPeriodoActivo = $idPeriodoSeleccionado;
$nombrePeriodoActivo = $periodoActivo !== null ? (string) $periodoActivo['nombre'] : 'Sin ciclo vigente';

// -------------------------------------------------------------------------
// DATOS PESTAÑA 1: HISTORIAL DE CLASES (CICLO ACTIVO)
// -------------------------------------------------------------------------
$busqueda = normalizarTextoDocente($_GET['busqueda'] ?? '', 80);
$filtroGrupo = normalizarIdDocente($_GET['grupo'] ?? null);
$filtroEstado = is_string($_GET['estado'] ?? null) ? trim($_GET['estado']) : '';
$filtroEstado = in_array($filtroEstado, ['Iniciada', 'Finalizada'], true) ? $filtroEstado : '';

if ($idPeriodoActivo > 0) {
    $gruposFiltro = obtenerGruposHistorialDocente($pdo, $numeroDocente, $idPeriodoActivo, true);
    $pagina = max(1, normalizarIdDocente($_GET['pagina'] ?? 1));
    $totalSesiones = contarSesionesHistorialDocente(
        $pdo,
        $numeroDocente,
        $busqueda,
        $idPeriodoActivo,
        $filtroGrupo,
        $filtroEstado,
        '',
        '',
        'Vigente'
    );
    $paginacion = calcularParametrosPaginacion($totalSesiones, $pagina, 5);
    $sesiones = obtenerSesionesHistorialDocente(
        $pdo,
        $numeroDocente,
        $busqueda,
        $idPeriodoActivo,
        $filtroGrupo,
        $filtroEstado,
        '',
        '',
        (int) $paginacion['por_pagina'],
        (int) $paginacion['desplazamiento'],
        estadoPeriodo: 'Vigente'
    );
    $filtrosUrl = array_filter([
        'tab' => 'clases',
        'id_periodo' => $idPeriodoActivo > 0 ? $idPeriodoActivo : null,
        'busqueda' => $busqueda !== '' ? $busqueda : null,
        'grupo' => $filtroGrupo > 0 ? $filtroGrupo : null,
        'estado' => $filtroEstado !== '' ? $filtroEstado : null,
    ], static fn($v) => $v !== null && $v !== '');
    $paramsExport = http_build_query($filtrosUrl);
    $queryExport = $paramsExport !== '' ? '&' . $paramsExport : '';
} else {
    $gruposFiltro = [];
    $totalSesiones = 0;
    $paginacion = calcularParametrosPaginacion(0, 1, 5);
    $sesiones = [];
    $filtrosUrl = ['tab' => 'clases'];
    $queryExport = '';
}

// -------------------------------------------------------------------------
// DATOS PESTAÑA 2: REPORTES ACADÉMICOS (SOLO CICLO ACTIVO)
// -------------------------------------------------------------------------
$periodosReporte = obtenerPeriodosDocenteParaReportesActivo($pdo, $numeroDocente);
$repPeriodo = 0;
foreach ($periodosReporte as $periodoRepItem) {
    if ((int) $periodoRepItem['id_periodo'] === $idPeriodoActivo) {
        $repPeriodo = (int) $periodoRepItem['id_periodo'];
        break;
    }
}
if ($repPeriodo === 0 && !empty($periodosReporte)) {
    $repPeriodo = (int) $periodosReporte[0]['id_periodo'];
}
$gruposReporte = $repPeriodo > 0 ? obtenerGruposDocenteParaReportes($pdo, $numeroDocente, $repPeriodo, true) : [];
$repGrupo = normalizarIdDocente($_GET['rep_grupo'] ?? null);

if ($repGrupo === 0 && !empty($gruposReporte)) {
    $repGrupo = (int) $gruposReporte[0]['id_grupo'];
}

$nombreGrupoReporte = 'Sin grupo asignado';
$nombrePeriodoReporte = 'Sin periodo vigente';
foreach ($periodosReporte as $periodoRepItem) {
    if ((int) $periodoRepItem['id_periodo'] === $repPeriodo) {
        $nombrePeriodoReporte = (string) $periodoRepItem['nombre'];
        break;
    }
}
foreach ($gruposReporte as $gr) {
    if ((int) $gr['id_grupo'] === $repGrupo) {
        $nombreGrupoReporte = repAcadFormatearGrupoNivel($gr['nombre_grupo'], $gr['nombre_level']);
        break;
    }
}

$alumnosReporte = [];
$totalClasesReporte = 0;
$horarioGrupoReporte = null;
$calendarioReporte = ['total_sesiones' => 0, 'meses' => [], 'semanas' => [], 'clases' => []];
$metricasReporte = [
    'total_sesiones' => 0,
    'total_alumnos' => 0,
    'promedio_grupal' => 0.0,
    'alumnos_regulares' => 0,
    'alumnos_en_riesgo' => 0,
    'alumnos_criticos' => 0,
];

$totalAlumnosReporteDoc = 0;
$alumnosPaginadosDoc = [];
$paginacionRepDoc = calcularParametrosPaginacion(0, 1, 5);

if ($repGrupo > 0 && $repPeriodo > 0) {
    $alumnosReporte = obtenerReporteAcademicoAlumnos($pdo, $numeroDocente, $repGrupo, $repPeriodo);
    $totalClasesReporte = obtenerTotalClasesGrupo($pdo, $numeroDocente, $repGrupo, $repPeriodo);
    $metricasReporte = calcularMetricasReporteAcademico($alumnosReporte, $totalClasesReporte);
    $horarioGrupoReporte = obtenerAsignacionHorariaGrupo($pdo, $numeroDocente, $repGrupo, $repPeriodo);
    $calendarioReporte = obtenerCalendarioSesionesReporte($pdo, $numeroDocente, $repGrupo, $repPeriodo);

    // Paginación oficial de 5 registros por página para el reporte docente
    $paginaRepDoc = max(1, (int) ($_GET['p_rep'] ?? 1));
    $totalAlumnosReporteDoc = count($alumnosReporte);
    $paginacionRepDoc = calcularParametrosPaginacion($totalAlumnosReporteDoc, $paginaRepDoc, 5);
    $alumnosPaginadosDoc = array_slice($alumnosReporte, $paginacionRepDoc['desplazamiento'], $paginacionRepDoc['por_pagina']);
}

$paramsExportRep = http_build_query([
    'tab' => 'reportes',
    'tipo' => 'reporte_academico',
    'periodo' => $repPeriodo,
    'grupo' => $repGrupo,
    'nombre_grupo' => $nombreGrupoReporte,
    'nombre_periodo' => $nombrePeriodoReporte
]);

// -------------------------------------------------------------------------
// DATOS PESTAÑA 3: HISTORIAL GENERAL (PERIODOS CERRADOS / CONCLUIDOS)
// -------------------------------------------------------------------------
$periodosCerrados = obtenerPeriodosCerradosDocente($pdo, $numeroDocente);
$busquedaGen = normalizarTextoDocente($_GET['busqueda_gen'] ?? '', 80);
$filtroPeriodoGen = normalizarIdDocente($_GET['periodo_gen'] ?? null);
$filtroGrupoGen = normalizarIdDocente($_GET['grupo_gen'] ?? null);
$filtroEstadoGen = is_string($_GET['estado_gen'] ?? null) ? trim($_GET['estado_gen']) : '';
$filtroEstadoGen = in_array($filtroEstadoGen, ['Iniciada', 'Finalizada'], true) ? $filtroEstadoGen : '';

$gruposFiltroGen = obtenerGruposHistorialDocente($pdo, $numeroDocente, $filtroPeriodoGen);

$paginaGen = max(1, normalizarIdDocente($_GET['pagina_gen'] ?? 1));
$totalSesionesGen = contarSesionesHistorialDocente(
    $pdo,
    $numeroDocente,
    $busquedaGen,
    $filtroPeriodoGen,
    $filtroGrupoGen,
    $filtroEstadoGen,
    '',
    '',
    'Cerrado'
);
$paginacionGen = calcularParametrosPaginacion($totalSesionesGen, $paginaGen, 5);
$sesionesGen = obtenerSesionesHistorialDocente(
    $pdo,
    $numeroDocente,
    $busquedaGen,
    $filtroPeriodoGen,
    $filtroGrupoGen,
    $filtroEstadoGen,
    '',
    '',
    (int) $paginacionGen['por_pagina'],
    (int) $paginacionGen['desplazamiento'],
    estadoPeriodo: 'Cerrado'
);

$filtrosUrlGen = array_filter([
    'tab' => 'general',
    'busqueda_gen' => $busquedaGen !== '' ? $busquedaGen : null,
    'periodo_gen' => $filtroPeriodoGen > 0 ? $filtroPeriodoGen : null,
    'grupo_gen' => $filtroGrupoGen > 0 ? $filtroGrupoGen : null,
    'estado_gen' => $filtroEstadoGen !== '' ? $filtroEstadoGen : null,
], static fn($v) => $v !== null && $v !== '');

$paramsExportGen = http_build_query($filtrosUrlGen);
$queryExportGen = $paramsExportGen !== '' ? '&' . $paramsExportGen : '';

$cssModuloDocente = __DIR__ . '/../../assets/css/docente/historial.css';
$cssCompartidosExtra = [__DIR__ . '/../../assets/css/compartido/reportes_exportador.css'];
$jsCompartidosExtra = [__DIR__ . '/../../assets/js/compartido/reportes_exportador.js'];

require __DIR__ . '/../Cabecera.php';
?>
<div class="teacher-history-page">
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Pestañas Superiores de Navegación NAV -->
  <nav class="teacher-top-nav-tabs" role="tablist" aria-label="Navegación de Historial y Reportes del Docente">
    <!-- Pestaña 1: Historial de Clases (Ciclo Activo) -->
    <button type="button" class="teacher-top-nav-btn <?= ($tabActivo === 'clases') ? 'active' : '' ?>"
            id="tabNavClases" role="tab"
            aria-selected="<?= ($tabActivo === 'clases') ? 'true' : 'false' ?>"
            aria-controls="panelHistorialClases">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
      </svg>
      <span>Historial de Clases</span>
      <span class="teacher-tab-badge" title="Sesiones registradas en el ciclo activo"><?= number_format($totalSesiones) ?></span>
    </button>

    <!-- Pestaña 2: Reportes Académicos (Ciclo Activo) -->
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
      <?php if (($metricasReporte['alumnos_en_riesgo'] + $metricasReporte['alumnos_criticos']) > 0): ?>
        <span class="teacher-tab-badge badge-risk" title="<?= ($metricasReporte['alumnos_en_riesgo'] + $metricasReporte['alumnos_criticos']) ?> alumno(s) en riesgo">
          ⚠ <?= ($metricasReporte['alumnos_en_riesgo'] + $metricasReporte['alumnos_criticos']) ?>
        </span>
      <?php endif; ?>
    </button>

    <!-- Pestaña 3: Historial General (Periodos Concluidos) -->
    <button type="button" class="teacher-top-nav-btn <?= ($tabActivo === 'general') ? 'active' : '' ?>"
            id="tabNavGeneral" role="tab"
            aria-selected="<?= ($tabActivo === 'general') ? 'true' : 'false' ?>"
            aria-controls="panelHistorialGeneral">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
      </svg>
      <span>Historial General</span>
      <span class="teacher-tab-badge" title="Pases de lista archivados en periodos concluidos"><?= number_format($totalSesionesGen) ?></span>
    </button>
  </nav>

  <!-- =========================================================================
       PANEL 1: HISTORIAL DE CLASES (CICLO ACTIVO)
       ========================================================================= -->
  <div id="panelHistorialClases" role="tabpanel" aria-labelledby="tabNavClases" style="<?= ($tabActivo === 'clases') ? '' : 'display: none;' ?>">
    <!-- Encabezado de la página -->
    <section class="teacher-page-heading teacher-history-heading">
      <div class="teacher-history-heading-content">
        <div>
          <span class="section-title-tag">Ciclo Escolar Activo</span>
          <h2>Historial de Asistencias</h2>
          <p>Consulta las clases emitidas con tus grupos asignados en el ciclo escolar vigente (<strong><?= htmlspecialchars($nombrePeriodoActivo, ENT_QUOTES, 'UTF-8') ?></strong>).</p>
        </div>
        <div class="history-quick-stats">
          <div class="quick-stat-box">
            <span class="quick-stat-num"><?= number_format($totalSesiones) ?></span>
            <span class="quick-stat-lbl">Sesiones activas</span>
          </div>
        </div>
      </div>
    </section>

    <?php if ($idPeriodoActivo === 0): ?>
      <div class="teacher-empty-state">
        <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 0.75rem;" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <strong style="font-size: 1.1rem; color: var(--text-color);">No hay un ciclo escolar vigente</strong>
        <p style="max-width: 540px; margin: 0.5rem auto 1.25rem; color: var(--text-muted);">
          Actualmente no tienes un ciclo escolar activo o en pausa con grupos asignados. Todas las clases y pases de lista emitidos en semestres concluidos han sido archivados de manera segura en la pestaña <strong>Historial General</strong>.
        </p>
        <button type="button" class="teacher-primary-button" onclick="activarTabHistorial('general')">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
          </svg>
          <span>Ir a Historial General</span>
        </button>
      </div>
    <?php else: ?>
      <!-- Barra de Filtros y Búsqueda -->
      <section class="teacher-filter-card filter-toolbar" aria-label="Filtrar sesiones de asistencia del ciclo activo">
        <form action="Index.php" method="get" class="teacher-history-filter-form" data-validar-form>
          <input type="hidden" name="tab" value="clases">
          <div class="filter-inputs-grid">
            <div class="filter-field-search">
              <label class="teacher-search-field">
                <span class="sr-only">Buscar grupo o nivel</span>
                <input type="search" name="busqueda" maxlength="80" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar grupo o nivel...">
              </label>
            </div>

            <?php if (count($periodosVigentesDoc) > 1): ?>
              <div class="filter-field-select">
                <label for="filtroPeriodoVigente" class="sr-only">Periodo vigente</label>
                <select id="filtroPeriodoVigente" name="id_periodo" onchange="var g=document.getElementById('filtroGrupo'); if(g){g.selectedIndex=0;} this.form.submit();">
                  <?php foreach ($periodosVigentesDoc as $pv): ?>
                    <option value="<?= (int) $pv['id_periodo'] ?>" <?= $idPeriodoActivo === (int) $pv['id_periodo'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars((string) $pv['nombre'], ENT_QUOTES, 'UTF-8') ?><?= $pv['estado'] === 'Pausado' ? ' (Pausado)' : '' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php else: ?>
              <input type="hidden" name="id_periodo" value="<?= $idPeriodoActivo ?>">
            <?php endif; ?>

            <div class="filter-field-select">
              <label for="filtroGrupo" class="sr-only">Grupo</label>
              <select id="filtroGrupo" name="grupo">
                <option value="">Todos los grupos activos</option>
                <?php foreach ($gruposFiltro as $g): ?>
                  <option value="<?= (int) $g['id_grupo'] ?>" <?= $filtroGrupo === (int) $g['id_grupo'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars(repAcadFormatearGrupoNivel($g['nombre_grupo'], $g['nombre_level']), ENT_QUOTES, 'UTF-8') ?>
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
            <h3 id="historialTablaTitulo">Pases de Lista del Ciclo Activo</h3>
            <p><?= number_format($totalSesiones) ?> sesión<?= $totalSesiones === 1 ? '' : 'es' ?> encontrada<?= $totalSesiones === 1 ? '' : 's' ?> en <?= htmlspecialchars($nombrePeriodoActivo, ENT_QUOTES, 'UTF-8') ?></p>
          </div>
          <div class="export-actions" role="group" aria-label="Opciones de exportación del ciclo activo">
            <span class="export-label">Exportar:</span>
            <a href="Index.php?exportar=xlsx<?= $queryExport ?>" class="btn-export excel btn-xlsx" id="btnExportExcel" title="Exportar clases a Microsoft Excel (.xlsx)">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="8" y1="13" x2="16" y2="17"></line>
                <line x1="16" y1="13" x2="8" y2="17"></line>
              </svg>
              <span>Excel</span>
            </a>
            <a href="Index.php?exportar=pdf<?= $queryExport ?>" class="btn-export pdf btn-pdf" id="btnExportPdf" title="Exportar clases en PDF (.pdf)">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <path d="M9 15h6"></path>
                <path d="M9 11h6"></path>
              </svg>
              <span>PDF</span>
            </a>
            <a href="Index.php?exportar=csv<?= $queryExport ?>" class="btn-export csv btn-csv" id="btnExportCsv" title="Exportar clases a formato CSV (.csv)">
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
            <strong>No se encontraron pases de lista en este ciclo escolar o filtro.</strong>
            <p>Cuando inicies o finalices sesiones con tus grupos del ciclo activo, aparecerán listadas aquí.</p>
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
                    <td class="teacher-row-number"><?= $paginacion['desplazamiento'] + $indice + 1 ?></td>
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
                        <?= repAcadRenderizarBadgeGrupoNivel($ses['nombre_grupo'], $ses['nombre_level'], 'teacher-data-tag teacher-data-tag-primary') ?>
                      </div>
                    </td>
                    <td>
                      <span class="teacher-data-tag teacher-data-tag-neutral" title="<?= htmlspecialchars((string) $ses['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="periodo-texto-completo"><?= htmlspecialchars((string) $ses['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="periodo-texto-corto"><?= htmlspecialchars(repAcadAbreviarMesesPeriodo((string) $ses['nombre_periodo']), ENT_QUOTES, 'UTF-8') ?></span>
                      </span>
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
                      <span class="history-total-alumnos-badge" title="Total de alumnos en el grupo">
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
                      <?php
                        $urlDetalleActiva = $ses['estado'] === 'Iniciada'
                            ? '../clases/Sesion.php?id=' . (int) $ses['id_sesion']
                            : 'DetalleSesion.php?id=' . (int) $ses['id_sesion'] . '&tab=clases';
                      ?>
                      <div class="history-actions-flex">
                        <a class="teacher-table-action" href="<?= htmlspecialchars($urlDetalleActiva, ENT_QUOTES, 'UTF-8') ?>" title="<?= $ses['estado'] === 'Iniciada' ? 'Continuar pase de lista en vivo' : 'Ver detalle histórico de la sesión (solo lectura)' ?>">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                          <span><?= $ses['estado'] === 'Iniciada' ? 'Pasar lista' : 'Ver' ?></span>
                        </a>
                        <a class="action-btn-mini btn-mini-xlsx" href="DetalleSesion.php?id=<?= (int) $ses['id_sesion'] ?>&tab=clases&exportar=xlsx" title="Exportar sesión a Excel (.xlsx)">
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
          <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], $filtrosUrl, 'pagina') ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </div>

  <!-- =========================================================================
       PANEL 2: REPORTES ACADÉMICOS (SOLO CICLO ACTIVO)
       ========================================================================= -->
  <div id="panelReportesAcademicos" role="tabpanel" aria-labelledby="tabNavReportes" style="<?= ($tabActivo === 'reportes') ? '' : 'display: none;' ?>">
    <!-- Encabezado del Reporte -->
    <section class="teacher-page-heading teacher-history-heading">
      <div class="teacher-history-heading-content">
        <div>
          <span class="section-title-tag">Rendimiento Académico</span>
          <h2>Reporte Concentrado de Asistencias</h2>
          <p>Supervisa el cumplimiento de asistencia por alumno de tus grupos en el ciclo activo (<strong><?= htmlspecialchars($nombrePeriodoReporte, ENT_QUOTES, 'UTF-8') ?></strong>).</p>
        </div>
      </div>
    </section>

    <?php if ($idPeriodoActivo === 0 || empty($gruposReporte)): ?>
      <div class="teacher-empty-state">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 0.5rem;" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <strong>No hay grupos con ciclo escolar activo asignados.</strong>
        <p>Los reportes académicos se calculan sobre los estudiantes inscritos en el ciclo escolar vigente.</p>
      </div>
    <?php else: ?>
      <!-- Barra de Selección de Grupo del Ciclo Activo con Horario 24h -->
      <section class="rep-filter-bar" aria-label="Seleccionar grupo para el reporte académico">
        <form action="Index.php" method="get" class="rep-filter-form">
          <input type="hidden" name="tab" value="reportes">
          <?php if (count($periodosReporte) <= 1): ?>
            <input type="hidden" name="id_periodo" value="<?= $repPeriodo ?>">
          <?php endif; ?>
          <div class="rep-filter-controls">
            <?php if (count($periodosReporte) > 1): ?>
              <div class="rep-field-group">
                <label for="repPeriodoSelect" class="rep-field-label">Periodo Vigente:</label>
                <select id="repPeriodoSelect" name="id_periodo" class="rep-field-select" onchange="var g=document.getElementById('repGrupoSelect'); if(g){g.selectedIndex=-1;} this.form.submit()">
                  <?php foreach ($periodosReporte as $pr): ?>
                    <option value="<?= (int) $pr['id_periodo'] ?>" <?= $repPeriodo === (int) $pr['id_periodo'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars((string) $pr['nombre'], ENT_QUOTES, 'UTF-8') ?><?= $pr['estado'] === 'Pausado' ? ' (Pausado)' : '' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>
            <div class="rep-field-group">
              <label for="repGrupoSelect" class="rep-field-label">Grupo Asignado:</label>
              <select id="repGrupoSelect" name="rep_grupo" class="rep-field-select" onchange="this.form.submit()">
                <?php foreach ($gruposReporte as $gr): ?>
                  <option value="<?= (int) $gr['id_grupo'] ?>" <?= $repGrupo === (int) $gr['id_grupo'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars(repAcadFormatearGrupoNivel($gr['nombre_grupo'], $gr['nombre_level']), ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="rep-btn-consultar">Consultar</button>
          </div>

          <?php if ($horarioGrupoReporte !== null): ?>
            <div class="rep-filter-divider" aria-hidden="true"></div>
            <div class="rep-schedule-box">
              <div class="rep-schedule-col">
                <span class="rep-schedule-kicker">Días de Impartición:</span>
                <strong class="rep-schedule-days"><?= htmlspecialchars($horarioGrupoReporte['dias_semana'], ENT_QUOTES, 'UTF-8') ?></strong>
              </div>
              <div class="rep-schedule-col rep-schedule-col-right">
                <span class="rep-schedule-kicker">Horario Oficial (24h):</span>
                <span class="rep-schedule-hours"><?= htmlspecialchars($horarioGrupoReporte['horario_24h'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            </div>
          <?php endif; ?>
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
          <strong>No hay alumnos inscritos en el grupo seleccionado.</strong>
          <p>Comprueba que la Coordinación haya completado la asignación de alumnos para este grupo.</p>
        </div>
      <?php elseif ($totalClasesReporte <= 0): ?>
        <div class="teacher-empty-state">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 0.5rem;" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <polyline points="12 6 12 12 16 14"></polyline>
          </svg>
          <strong>Aún no hay pases de lista finalizados para este grupo.</strong>
          <p>El reporte concentrado de asistencias se generará automáticamente cuando hayas terminado al menos un pase de lista en este grupo.</p>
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
            <div class="export-actions rep-export-toolbar" role="group" aria-label="Exportar reporte académico">
              <span class="export-label">Ciclo completo:</span>
              <a href="Index.php?exportar=xlsx&<?= $paramsExportRep ?>" class="btn-export excel btn-xlsx" title="Exportar ciclo completo a Microsoft Excel (.xlsx)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="17"></line><line x1="16" y1="13" x2="8" y2="17"></line></svg>
                <span>Excel</span>
              </a>
              <a href="Index.php?exportar=pdf&<?= $paramsExportRep ?>" class="btn-export pdf btn-pdf" title="Exportar ciclo completo en formato PDF (.pdf)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
                <span>PDF</span>
              </a>
              <a href="Index.php?exportar=csv&<?= $paramsExportRep ?>" class="btn-export csv btn-csv" title="Exportar ciclo completo en formato CSV (.csv)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                <span>CSV</span>
              </a>
              <?= renderizarExportadorInteligenteReporte('Index.php?' . $paramsExportRep, $calendarioReporte, $nombreGrupoReporte) ?>
            </div>
          </div>

          <div class="teacher-table-scroll">
            <table class="teacher-data-table teacher-history-table rep-academic-table">
              <thead>
                <tr>
                  <th scope="col" class="teacher-number-column rep-col-num">#</th>
                  <th scope="col" class="rep-col-matricula">Matrícula</th>
                  <th scope="col" class="rep-col-alumno">Alumno</th>
                  <th scope="col" class="rep-col-carrera">Carrera / Grupo</th>
                  <th scope="col" class="rep-col-stat" title="Asistencias cumplidas">✓ Asist.</th>
                  <th scope="col" class="rep-col-stat" title="Permisos justificados">📋 Perm.</th>
                  <th scope="col" class="rep-col-stat" title="Faltas injustificadas">✗ Faltas</th>
                  <th scope="col" class="rep-col-pct">% Asistencia</th>
                  <th scope="col" class="rep-col-status">Estado</th>
                  <th scope="col" class="rep-col-obs">Observaciones e Incidencias</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($alumnosPaginadosDoc as $idx => $alu): ?>
                  <tr>
                    <td class="teacher-row-number rep-col-num"><?= $paginacionRepDoc['desplazamiento'] + $idx + 1 ?></td>
                    <td class="rep-col-matricula"><strong><?= htmlspecialchars((string) $alu['matricula'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td class="rep-col-alumno">
                      <div class="student-name-cell">
                        <strong><?= htmlspecialchars((string) $alu['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong>
                      </div>
                    </td>
                    <td class="rep-col-carrera">
                      <div class="history-group-cell">
                        <span class="teacher-data-tag teacher-data-tag-neutral" style="font-size: 0.74rem;" title="<?= htmlspecialchars((string) $alu['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(repAcadAbreviarCarrera((string) $alu['nombre_carrera']), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if (!empty($alu['grupo_academico'])): ?>
                          <span class="teacher-data-tag teacher-data-tag-info" style="font-size: 0.74rem;"><?= htmlspecialchars((string) $alu['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td class="rep-col-stat"><span class="breakdown-pill pill-presentes">✓ <?= (int) $alu['total_asistencias'] ?></span></td>
                    <td class="rep-col-stat"><span class="breakdown-pill pill-permisos">📋 <?= (int) $alu['total_permisos'] ?></span></td>
                    <td class="rep-col-stat"><span class="breakdown-pill pill-faltas">✗ <?= (int) $alu['total_faltas'] ?></span></td>
                    <td class="rep-col-pct" style="text-align: center;">
                      <strong class="rep-plain-emphasis rep-plain-pct"><?= number_format((float) $alu['porcentaje_asistencia'], 1) ?>%</strong>
                    </td>
                    <td class="rep-col-status" style="text-align: center;">
                      <strong class="rep-plain-emphasis rep-plain-status"><?= htmlspecialchars((string) $alu['estado_academico'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </td>
                    <td class="academic-obs-cell rep-col-obs">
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

          <div class="teacher-table-footer">
            <span class="teacher-footer-info">
              <?php if ($totalAlumnosReporteDoc > 0): ?>
                Mostrando <?= ($paginacionRepDoc['desplazamiento'] + 1) ?>-<?= min($paginacionRepDoc['desplazamiento'] + $paginacionRepDoc['por_pagina'], $totalAlumnosReporteDoc) ?> de <?= $totalAlumnosReporteDoc ?> alumno(s)
              <?php else: ?>
                Mostrando 0 alumnos
              <?php endif; ?>
            </span>
            <?= renderizarPaginacion($paginacionRepDoc['pagina_actual'], $paginacionRepDoc['total_paginas'], [
                'tab'        => 'reportes',
                'rep_periodo'=> $repPeriodo,
                'rep_grupo'  => $repGrupo,
            ], 'p_rep') ?>
            <span class="teacher-footer-brand">ASISTENCIA QR &bull; Reportes Académicos</span>
          </div>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <!-- =========================================================================
       PANEL 3: HISTORIAL GENERAL (PERIODOS CERRADOS / CONCLUIDOS)
       ========================================================================= -->
  <div id="panelHistorialGeneral" role="tabpanel" aria-labelledby="tabNavGeneral" style="<?= ($tabActivo === 'general') ? '' : 'display: none;' ?>">
    <!-- Encabezado del Historial General -->
    <section class="teacher-page-heading teacher-history-heading">
      <div class="teacher-history-heading-content">
        <div>
          <span class="section-title-tag">Periodos Concluidos</span>
          <h2>Historial General de Asistencias</h2>
          <p>Consulta el archivo histórico consolidado de pases de lista de todos los ciclos escolares concluidos donde impartiste clases.</p>
        </div>
        <div class="history-quick-stats">
          <div class="quick-stat-box">
            <span class="quick-stat-num"><?= number_format($totalSesionesGen) ?></span>
            <span class="quick-stat-lbl">Sesiones archivadas</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Barra de Filtros y Búsqueda del Historial General -->
    <section class="teacher-filter-card filter-toolbar" aria-label="Filtrar sesiones de periodos concluidos">
      <form action="Index.php" method="get" class="teacher-history-filter-form" data-validar-form>
        <input type="hidden" name="tab" value="general">
        <div class="filter-inputs-grid">
          <div class="filter-field-search">
            <label class="teacher-search-field">
              <span class="sr-only">Buscar grupo, nivel o periodo</span>
              <input type="search" name="busqueda_gen" maxlength="80" value="<?= htmlspecialchars($busquedaGen, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar grupo, nivel o periodo...">
            </label>
          </div>

          <div class="filter-field-select">
            <label for="filtroPeriodoGen" class="sr-only">Periodo Concluido</label>
            <select id="filtroPeriodoGen" name="periodo_gen" onchange="const grp = document.getElementById('filtroGrupoGen'); if (grp) grp.value = ''; this.form.submit();">
              <option value="">Todos los periodos concluidos</option>
              <?php foreach ($periodosCerrados as $p): ?>
                <option value="<?= (int) $p['id_periodo'] ?>" <?= $filtroPeriodoGen === (int) $p['id_periodo'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars((string) $p['nombre'], ENT_QUOTES, 'UTF-8') ?> (Concluido)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="filter-field-select">
            <label for="filtroGrupoGen" class="sr-only">Grupo</label>
            <select id="filtroGrupoGen" name="grupo_gen">
              <option value="">Todos los grupos</option>
              <?php foreach ($gruposFiltroGen as $g): ?>
                <option value="<?= (int) $g['id_grupo'] ?>" <?= $filtroGrupoGen === (int) $g['id_grupo'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars(repAcadFormatearGrupoNivel($g['nombre_grupo'], $g['nombre_level']), ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="filter-field-select">
            <label for="filtroEstadoGen" class="sr-only">Estado</label>
            <select id="filtroEstadoGen" name="estado_gen">
              <option value="">Todos los estados</option>
              <option value="Finalizada" <?= $filtroEstadoGen === 'Finalizada' ? 'selected' : '' ?>>Finalizadas</option>
              <option value="Iniciada" <?= $filtroEstadoGen === 'Iniciada' ? 'selected' : '' ?>>Iniciadas</option>
            </select>
          </div>

          <div class="filter-buttons-row">
            <button type="submit" class="teacher-primary-button">Filtrar</button>
            <a href="Index.php?tab=general" class="teacher-secondary-link">Limpiar</a>
          </div>
        </div>
      </form>
    </section>

    <!-- Tarjeta con Tabla de Sesiones del Historial General -->
    <section class="teacher-list-card" aria-labelledby="historialGenTablaTitulo">
      <div class="teacher-list-header">
        <div>
          <h3 id="historialGenTablaTitulo">Pases de Lista de Periodos Concluidos</h3>
          <p><?= number_format($totalSesionesGen) ?> sesión<?= $totalSesionesGen === 1 ? '' : 'es' ?> encontrada<?= $totalSesionesGen === 1 ? '' : 's' ?></p>
        </div>
        <div class="export-actions" role="group" aria-label="Opciones de exportación del historial general">
          <span class="export-label">Exportar:</span>
          <a href="Index.php?exportar=xlsx<?= $queryExportGen ?>" class="btn-export excel btn-xlsx" id="btnExportExcelGen" title="Exportar historial general a Microsoft Excel (.xlsx)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="8" y1="13" x2="16" y2="17"></line>
              <line x1="16" y1="13" x2="8" y2="17"></line>
            </svg>
            <span>Excel</span>
          </a>
          <a href="Index.php?exportar=pdf<?= $queryExportGen ?>" class="btn-export pdf btn-pdf" id="btnExportPdfGen" title="Exportar historial general en PDF (.pdf)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <path d="M9 15h6"></path>
              <path d="M9 11h6"></path>
            </svg>
            <span>PDF</span>
          </a>
          <a href="Index.php?exportar=csv<?= $queryExportGen ?>" class="btn-export csv btn-csv" id="btnExportCsvGen" title="Exportar historial general a formato CSV (.csv)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
              <polyline points="7 10 12 15 17 10"></polyline>
              <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            <span>CSV</span>
          </a>
        </div>
      </div>

      <?php if ($sesionesGen === []): ?>
        <div class="teacher-empty-state">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 0.5rem;" aria-hidden="true">
            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
          </svg>
          <strong>No se encontraron pases de lista en los periodos concluidos con estos filtros.</strong>
          <p>Cuando un ciclo escolar termine y pase al estado cerrado, todas sus sesiones e historiales se mantendrán archivados aquí permanentemente.</p>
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
              <?php foreach ($sesionesGen as $indice => $ses): ?>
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
                  <td class="teacher-row-number"><?= $paginacionGen['desplazamiento'] + $indice + 1 ?></td>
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
                      <?= repAcadRenderizarBadgeGrupoNivel($ses['nombre_grupo'], $ses['nombre_level'], 'teacher-data-tag teacher-data-tag-primary') ?>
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
                    <span class="history-total-alumnos-badge" title="Total de alumnos en el grupo">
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
                    <span class="teacher-class-status is-closed">
                      <span aria-hidden="true" class="teacher-status-dot"></span>
                      <?= htmlspecialchars($ses['estado'] === 'Iniciada' ? 'Cerrada (Ciclo Concluido)' : (string) $ses['estado'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </td>
                  <td class="teacher-actions-column">
                    <div class="history-actions-flex">
                      <a class="teacher-table-action" href="DetalleSesion.php?id=<?= (int) $ses['id_sesion'] ?>&tab=general" title="Ver detalle histórico de la sesión (solo lectura)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        <span>Ver</span>
                      </a>
                      <a class="action-btn-mini btn-mini-xlsx" href="DetalleSesion.php?id=<?= (int) $ses['id_sesion'] ?>&tab=general&exportar=xlsx" title="Exportar sesión a Excel (.xlsx)">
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
        <?= renderizarPaginacion($paginacionGen['pagina_actual'], $paginacionGen['total_paginas'], $filtrosUrlGen, 'pagina_gen') ?>
      <?php endif; ?>
    </section>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // Manejo accesible e interactivo de las 3 Pestañas (Historial de Clases, Reportes y General)
  const tabClases = document.getElementById('tabNavClases');
  const tabReportes = document.getElementById('tabNavReportes');
  const tabGeneral = document.getElementById('tabNavGeneral');
  const panelClases = document.getElementById('panelHistorialClases');
  const panelReportes = document.getElementById('panelReportesAcademicos');
  const panelGeneral = document.getElementById('panelHistorialGeneral');
  const migaActual = document.querySelector('.teacher-breadcrumb [aria-current="page"]');

  window.activarTabHistorial = function(tab) {
    const tabs = [
      { id: 'clases', btn: tabClases, panel: panelClases, miga: 'Ciclo Activo' },
      { id: 'reportes', btn: tabReportes, panel: panelReportes, miga: 'Reportes Académicos' },
      { id: 'general', btn: tabGeneral, panel: panelGeneral, miga: 'Periodos Concluidos' }
    ];

    tabs.forEach(item => {
      if (!item.btn || !item.panel) return;
      if (item.id === tab) {
        item.btn.classList.add('active');
        item.btn.setAttribute('aria-selected', 'true');
        item.panel.style.display = '';
        if (migaActual) {
          migaActual.textContent = item.miga;
        }
      } else {
        item.btn.classList.remove('active');
        item.btn.setAttribute('aria-selected', 'false');
        item.panel.style.display = 'none';
      }
    });

    history.replaceState(null, '', 'Index.php?tab=' + encodeURIComponent(tab));
  };

  if (tabClases) {
    tabClases.addEventListener('click', () => window.activarTabHistorial('clases'));
  }
  if (tabReportes) {
    tabReportes.addEventListener('click', () => window.activarTabHistorial('reportes'));
  }
  if (tabGeneral) {
    tabGeneral.addEventListener('click', () => window.activarTabHistorial('general'));
  }
});
</script>
<?php require __DIR__ . '/../Pie.php'; ?>
