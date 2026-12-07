<?php
/**
 * ASISTENCIA QR - Portal Docente
 * Módulo: Historial de Asistencias
 * Archivo: DetalleSesion.php
 * Responsabilidad: Vista histórica de solo lectura y auditoría de un pase de lista emitido por el docente.
 * No permite iniciar sesión, modificar estados ni activar controles de pase de lista.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/ConsultasHistorial.php';
require_once __DIR__ . '/../clases/ConsultasClases.php';
require_once __DIR__ . '/../clases/ExportadorSesion.php';

$idSesion = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$docente = (string) $usuarioSesion['numero_docente'];
$sesion = $idSesion ? obtenerSesionDocente($pdo, $docente, (int) $idSesion) : null;

if ($sesion === null) {
    http_response_code(404);
    $tituloPagina = 'Sesión no disponible';
    $subtituloPagina = 'Recurso histórico no encontrado';
    $seccionActiva = 'historial';
    $migasDocente = [
        ['texto' => 'Historial', 'url' => 'Index.php'],
        ['texto' => 'No disponible'],
    ];
    $cssModuloDocente = __DIR__ . '/../../assets/css/docente/historial.css';
    require __DIR__ . '/../Cabecera.php';
    echo '<section class="teacher-empty-state teacher-error-state"><strong>Sesión no disponible.</strong><p>El registro solicitado no existe o no pertenece a tu historial docente.</p><a class="teacher-primary-link" href="Index.php">Volver al historial</a></section>';
    require __DIR__ . '/../Pie.php';
    exit;
}

$esSesionHistorica = (($sesion['estado'] ?? '') === 'Finalizada' || (($sesion['estado_periodo'] ?? '') !== 'Activo'));
$alumnos = $esSesionHistorica
    ? obtenerAsistenciasHistoricasSesion($pdo, (int) $sesion['id_sesion'])
    : obtenerListaAsistencia($pdo, $sesion);

// Procesar exportaciones de solo lectura (Excel, PDF, CSV)
if (isset($_GET['exportar'])) {
    $formato = strtolower(trim((string) $_GET['exportar']));
    if ($formato === 'xlsx') {
        exportarPaseListaXlsx($sesion, $alumnos);
    } elseif ($formato === 'pdf') {
        exportarPaseListaPdf($sesion, $alumnos);
    } elseif ($formato === 'csv') {
        exportarPaseListaCsv($sesion, $alumnos);
    }
}

$esPeriodoConcluido = (($sesion['estado_periodo'] ?? '') !== 'Activo');
$tabSolicitado = is_string($_GET['tab'] ?? null) ? trim($_GET['tab']) : '';
if (in_array($tabSolicitado, ['clases', 'general'], true)) {
    $origenTab = $tabSolicitado;
} else {
    $origenTab = $esPeriodoConcluido ? 'general' : 'clases';
}

$filtroEstado = is_string($_GET['filtro'] ?? null) ? trim($_GET['filtro']) : '';
if (!in_array($filtroEstado, ['', 'Asistencia', 'Falta', 'Retardo', 'Permiso'], true)) {
    $filtroEstado = '';
}

$seccionActiva = 'historial';
$tituloPagina = 'Detalle de Pase de Lista';
$subtituloPagina = 'Consulta histórica de solo lectura · Grupo ' . (string) $sesion['nombre_grupo'];
$textoMigaTab = $origenTab === 'general' ? 'Periodos Concluidos' : 'Ciclo Activo';
$migasDocente = [
    ['texto' => 'Historial / Reportes', 'url' => 'Index.php?tab=' . urlencode($origenTab)],
    ['texto' => $textoMigaTab, 'url' => 'Index.php?tab=' . urlencode($origenTab)],
    ['texto' => 'Sesión #' . (int) $sesion['id_sesion']],
];
$cssModuloDocente = __DIR__ . '/../../assets/css/docente/historial.css';

// Contadores por estado de asistencia
$totalAsistencias = 0;
$totalFaltas = 0;
$totalRetardos = 0;
$totalPermisos = 0;
$totalPendientes = 0;

foreach ($alumnos as $al) {
    $est = (string) ($al['estado_asistencia'] ?? '');
    if ($est === 'Asistencia') {
        $totalAsistencias++;
    } elseif ($est === 'Falta') {
        $totalFaltas++;
    } elseif ($est === 'Retardo') {
        $totalRetardos++;
    } elseif ($est === 'Permiso') {
        $totalPermisos++;
    } else {
        $totalPendientes++;
    }
}

$busqueda = isset($_GET['busqueda']) ? trim((string) $_GET['busqueda']) : '';

$alumnosFiltrados = array_values(array_filter($alumnos, static function (array $al) use ($filtroEstado, $busqueda): bool {
    if ($filtroEstado !== '' && ((string) ($al['estado_asistencia'] ?? '')) !== $filtroEstado) {
        return false;
    }
    if ($busqueda !== '') {
        $term = mb_strtolower($busqueda);
        $nom = mb_strtolower((string) ($al['nombre_completo'] ?? ''));
        $mat = mb_strtolower((string) ($al['matricula'] ?? ''));
        if (!str_contains($nom, $term) && !str_contains($mat, $term)) {
            return false;
        }
    }
    return true;
}));

$totalAlumnosFiltrados = count($alumnosFiltrados);
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$paginacion = calcularParametrosPaginacion($totalAlumnosFiltrados, $pagina, 5);
$alumnosPaginados = array_slice($alumnosFiltrados, $paginacion['desplazamiento'], $paginacion['por_pagina']);

$paramsFiltro = [
    'id' => (int) $sesion['id_sesion'],
    'tab' => $origenTab,
];
if ($filtroEstado !== '') {
    $paramsFiltro['filtro'] = $filtroEstado;
}
if ($busqueda !== '') {
    $paramsFiltro['busqueda'] = $busqueda;
}

$urlVolverHistorial = 'Index.php?tab=' . urlencode($origenTab);
$baseUrlDetalle = 'DetalleSesion.php?id=' . (int) $sesion['id_sesion'] . '&tab=' . urlencode($origenTab);

require __DIR__ . '/../Cabecera.php';
?>
<link rel="stylesheet" href="../../assets/css/docente/historial.css?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../../assets/css/docente/historial.css'), ENT_QUOTES, 'UTF-8') ?>">

<div class="teacher-classes-page teacher-history-module">
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Cabecera Hero de Auditoría Histórica -->
  <section class="teacher-detail-hero teacher-session-heading">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; width: 100%;">
      <a href="<?= htmlspecialchars($urlVolverHistorial, ENT_QUOTES, 'UTF-8') ?>" class="teacher-back-link">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
        <span>Volver a Historial</span>
      </a>
      <span class="section-title-tag" style="margin: 0;">
        <?= $esPeriodoConcluido ? 'Periodo Concluido · Solo Lectura' : 'Registro Histórico · Solo Lectura' ?>
      </span>
    </div>

    <h2>Grupo <?= htmlspecialchars((string) $sesion['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></h2>
    <p style="margin: 0.25rem 0 0.5rem 0; font-size: 0.88rem; color: var(--text-muted); line-height: 1.5;">
      <strong><?= htmlspecialchars((string) $sesion['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></strong>
      <?php if (!empty($sesion['nombre_level'])): ?>
        · <span class="teacher-data-tag teacher-data-tag-info" style="font-size: 0.74rem; vertical-align: middle;"><?= htmlspecialchars((string) $sesion['nombre_level'], ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
      · <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $sesion['fecha_hora_inicio'])), ENT_QUOTES, 'UTF-8') ?><?= !empty($sesion['fecha_hora_fin']) ? ' a ' . htmlspecialchars(date('H:i', strtotime((string) $sesion['fecha_hora_fin'])), ENT_QUOTES, 'UTF-8') : '' ?> hrs
      <?php if (!empty($sesion['dias_semana'])): ?>
        · <?= htmlspecialchars((string) $sesion['dias_semana'], ENT_QUOTES, 'UTF-8') ?>
        <?php if (!empty($sesion['hora_inicio']) && !empty($sesion['hora_fin'])): ?>
          (<?= htmlspecialchars(substr((string) $sesion['hora_inicio'], 0, 5) . '-' . substr((string) $sesion['hora_fin'], 0, 5) . 'h', ENT_QUOTES, 'UTF-8') ?>)
        <?php endif; ?>
      <?php endif; ?>
    </p>

    <!-- Resumen de Contadores y Exportación -->
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; width: 100%; margin-top: 0.4rem;">
      <div class="session-stats-pills" role="status" aria-label="Resumen de asistencia de la sesión">
        <span class="stat-pill is-asistencia" title="Asistencias registradas">✓ <?= $totalAsistencias ?> Asistencias</span>
        <span class="stat-pill is-falta" title="Faltas registradas">✗ <?= $totalFaltas ?> Faltas</span>
        <span class="stat-pill is-retardo" title="Retardos registrados">🕒 <?= $totalRetardos ?> Retardos</span>
        <span class="stat-pill is-permiso" title="Permisos registrados">📋 <?= $totalPermisos ?> Permisos</span>
        <?php if ($totalPendientes > 0): ?>
          <span class="stat-pill is-pendiente" title="Sin registro asentado">⏳ <?= $totalPendientes ?> Sin registro</span>
        <?php endif; ?>
      </div>

      <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem;">
        <span class="teacher-class-status is-closed" title="Este pase de lista es de consulta histórica y no permite alteraciones">
          <span class="teacher-status-dot" aria-hidden="true"></span>
          <?= $esPeriodoConcluido ? 'Ciclo Concluido (Congelado)' : 'Pase de Lista Finalizado' ?>
        </span>

        <div class="export-actions" role="group" aria-label="Exportar lista de asistencia histórica">
          <a href="<?= htmlspecialchars($baseUrlDetalle . '&exportar=xlsx', ENT_QUOTES, 'UTF-8') ?>" class="btn-export excel btn-xlsx" id="btnExportExcel" title="Exportar sesión a Microsoft Excel (.xlsx)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="8" y1="13" x2="16" y2="17"></line>
              <line x1="16" y1="13" x2="8" y2="17"></line>
            </svg>
            <span>Excel</span>
          </a>
          <a href="<?= htmlspecialchars($baseUrlDetalle . '&exportar=pdf', ENT_QUOTES, 'UTF-8') ?>" class="btn-export pdf btn-pdf" id="btnExportPdf" title="Exportar sesión a PDF (.pdf)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
            </svg>
            <span>PDF</span>
          </a>
          <a href="<?= htmlspecialchars($baseUrlDetalle . '&exportar=csv', ENT_QUOTES, 'UTF-8') ?>" class="btn-export csv btn-csv" id="btnExportCsv" title="Exportar sesión a formato CSV (.csv)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
              <polyline points="7 10 12 15 17 10"></polyline>
              <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            <span>CSV</span>
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- Pestañas de Filtro Rápido por Estado de Asistencia -->
  <nav class="teacher-top-nav-tabs" role="tablist" aria-label="Filtrar alumnos por estado de asistencia">
    <?php
    $pestanasEstado = [
        '' => ['Todos', count($alumnos)],
        'Asistencia' => ['Asistencias', $totalAsistencias],
        'Falta' => ['Faltas', $totalFaltas],
        'Retardo' => ['Retardos', $totalRetardos],
        'Permiso' => ['Permisos', $totalPermisos],
    ];
    foreach ($pestanasEstado as $claveEst => [$etiquetaEst, $cantidadEst]):
        $esActivaEst = ($filtroEstado === $claveEst);
        $urlFiltroEst = $baseUrlDetalle . ($claveEst !== '' ? '&filtro=' . urlencode($claveEst) : '');
    ?>
      <a href="<?= htmlspecialchars($urlFiltroEst, ENT_QUOTES, 'UTF-8') ?>"
         class="teacher-top-nav-btn <?= $esActivaEst ? 'active' : '' ?>"
         role="tab"
         aria-selected="<?= $esActivaEst ? 'true' : 'false' ?>"
         style="text-decoration: none;">
        <span><?= htmlspecialchars($etiquetaEst, ENT_QUOTES, 'UTF-8') ?></span>
        <span class="teacher-tab-badge"><?= (int) $cantidadEst ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <!-- Listado Nominal de Solo Lectura -->
  <section class="teacher-list-card" aria-labelledby="tituloDetalleHistorico">
    <div class="teacher-list-header">
      <div class="teacher-list-title-box">
        <h3 id="tituloDetalleHistorico">Registro nominal de asistencia</h3>
        <p><?= $totalAlumnosFiltrados ?> alumno<?= $totalAlumnosFiltrados === 1 ? '' : 's' ?> listado<?= $totalAlumnosFiltrados === 1 ? '' : 's' ?> · Consulta histórica bloqueada contra modificaciones</p>
      </div>

      <form method="get" action="DetalleSesion.php" class="table-search-form" role="search">
        <input type="hidden" name="id" value="<?= (int) $sesion['id_sesion'] ?>">
        <input type="hidden" name="tab" value="<?= htmlspecialchars($origenTab, ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($filtroEstado !== ''): ?>
          <input type="hidden" name="filtro" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
        <div class="search-box">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="search-icon">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
          <input type="search" name="busqueda" id="busquedaAlumnosInput" class="search-input" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Filtrar por alumno o matrícula…" aria-label="Filtrar alumnos en el detalle histórico" autocomplete="off">
          <?php if ($busqueda !== ''): ?>
            <?php
              $urlLimpiarBusq = 'DetalleSesion.php?id=' . (int) $sesion['id_sesion'] . '&tab=' . urlencode($origenTab) . ($filtroEstado !== '' ? '&filtro=' . urlencode($filtroEstado) : '');
            ?>
            <a href="<?= htmlspecialchars($urlLimpiarBusq, ENT_QUOTES, 'UTF-8') ?>" class="search-clear-btn" title="Limpiar filtro" aria-label="Limpiar filtro">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
            </a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <?php if ($alumnosFiltrados === []): ?>
      <div class="teacher-empty-state">
        <strong>No se encontraron registros para el filtro seleccionado.</strong>
        <p>Puedes cambiar de pestaña de estado para consultar el resto de alumnos inscritos en la sesión.</p>
      </div>
    <?php else: ?>
      <div class="teacher-table-scroll">
        <table class="teacher-data-table teacher-attendance-table" id="tablaDetalleHistorico">
          <thead>
            <tr>
              <th scope="col" class="teacher-number-column" style="width: 50px;">#</th>
              <th scope="col" style="text-align: center; width: 120px;">MATRÍCULA</th>
              <th scope="col">NOMBRE COMPLETO</th>
              <th scope="col" style="text-align: center; width: 130px;">GRUPO ACADÉMICO</th>
              <th scope="col" style="text-align: center; width: 150px;">ESTADO</th>
              <th scope="col" style="min-width: 200px;">OBSERVACIÓN / INCIDENCIA</th>
              <th scope="col" style="text-align: center; width: 120px;">MÉTODO</th>
              <th scope="col" style="text-align: center; width: 110px;">HORA REGISTRO</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($alumnosPaginados as $indice => $alumno): ?>
              <?php
                $estadoActual = (string) ($alumno['estado_asistencia'] ?? 'Sin registro');
                $slugEstado = strtolower($estadoActual);
                if (!in_array($slugEstado, ['asistencia', 'falta', 'retardo', 'permiso'], true)) {
                    $slugEstado = 'pendiente';
                }

                $metodoCrudo = trim((string) ($alumno['metodo_registro'] ?? ''));
                if (strcasecmp($metodoCrudo, 'QR') === 0) {
                    $etiquetaMetodo = 'Código QR';
                    $colorMetodo = 'var(--teacher-accent, #10b981)';
                } elseif (strcasecmp($metodoCrudo, 'Manual') === 0) {
                    $etiquetaMetodo = 'Manual';
                    $colorMetodo = '#60a5fa';
                } elseif (strcasecmp($metodoCrudo, 'Sistema') === 0) {
                    $etiquetaMetodo = ($estadoActual === 'Falta') ? 'Sin credencial' : 'Sistema';
                    $colorMetodo = 'var(--text-muted, #94a3b8)';
                } else {
                    $etiquetaMetodo = ($metodoCrudo !== '') ? $metodoCrudo : '—';
                    $colorMetodo = 'var(--text-muted, #94a3b8)';
                }

                $badgeEstadoClase = match ($slugEstado) {
                    'asistencia' => 'status-asistencia',
                    'falta' => 'status-falta',
                    'retardo' => 'status-retardo',
                    'permiso' => 'status-permiso',
                    default => 'status-pendiente',
                };
              ?>
              <tr>
                <td class="teacher-row-number">#<?= $paginacion['desplazamiento'] + $indice + 1 ?></td>
                <td style="text-align: center;">
                  <strong class="matricula-col"><?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?></strong>
                </td>
                <td>
                  <strong class="alumno-nombre-principal"><?= htmlspecialchars((string) $alumno['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong>
                </td>
                <td style="text-align: center;">
                  <span class="modalidad-tag"><?= htmlspecialchars((string) ($alumno['grupo_academico'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></span>
                </td>
                <td style="text-align: center;">
                  <span class="teacher-attendance-status <?= $badgeEstadoClase ?>">
                    <span aria-hidden="true" class="teacher-status-dot"></span>
                    <?= htmlspecialchars($estadoActual, ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </td>
                <td>
                  <?php if (!empty($alumno['observacion'])): ?>
                    <span class="session-obs-tag" title="<?= htmlspecialchars((string) $alumno['observacion'], ENT_QUOTES, 'UTF-8') ?>">
                      📝 <?= htmlspecialchars((string) $alumno['observacion'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  <?php else: ?>
                    <span class="texto-tenue">Sin observaciones</span>
                  <?php endif; ?>
                </td>
                <td style="text-align: center;">
                  <span style="font-size: 0.82rem; color: <?= $colorMetodo ?>; font-weight: 600;">
                    <?= htmlspecialchars($etiquetaMetodo, ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </td>
                <td style="text-align: center;">
                  <span style="font-size: 0.82rem; color: var(--text-muted); font-variant-numeric: tabular-nums;">
                    <?= !empty($alumno['fecha_hora_escaneo']) ? htmlspecialchars(substr((string) $alumno['fecha_hora_escaneo'], 11, 5) . ' hrs', ENT_QUOTES, 'UTF-8') : '—' ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Pie de Tabla con Contador y Paginación idéntica a Coordinador -->
      <div class="table-footer" style="padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; border-top: 1px solid var(--border-color);">
        <div class="table-footer-info" style="font-size: 0.88rem; color: var(--text-muted);">
          <?php if ($totalAlumnosFiltrados > 0): ?>
            Mostrando <strong><?= $paginacion['desplazamiento'] + 1 ?>–<?= $paginacion['desplazamiento'] + count($alumnosPaginados) ?></strong> de <?= $totalAlumnosFiltrados ?> alumnos
          <?php else: ?>
            Mostrando <strong>0</strong> de 0 alumnos
          <?php endif; ?>
        </div>
        <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], $paramsFiltro) ?>
        <span style="font-size: 0.82rem; color: var(--text-muted);">ASISTENCIA QR &bull; Pase de Lista</span>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/../Pie.php'; ?>
