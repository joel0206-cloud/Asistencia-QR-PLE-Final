<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/ConsultasClases.php';
require_once __DIR__ . '/ExportadorSesion.php';

$idSesion = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$docente = (string) $usuarioSesion['numero_docente'];
$sesion = $idSesion ? obtenerSesionDocente($pdo, $docente, (int) $idSesion) : null;
if ($sesion === null) {
    http_response_code(404);
    $tituloPagina = 'Clase no disponible';
    $subtituloPagina = 'Recurso no encontrado';
    $seccionActiva = 'asistencia';
    $migasDocente = [['texto' => 'Mis grupos', 'url' => '../grupos/Index.php'], ['texto' => 'No disponible']];
    require __DIR__ . '/../Cabecera.php';
    echo '<section class="teacher-empty-state teacher-error-state"><strong>Clase no disponible.</strong><p>La clase no existe o no pertenece a tus asignaciones.</p><a class="teacher-primary-link" href="../grupos/Index.php?tab=asistencia">Volver a grupos</a></section>';
    require __DIR__ . '/../Pie.php';
    exit;
}

$alumnos = obtenerListaAsistencia($pdo, $sesion);

// Atender descargas si fueron solicitadas
if (isset($_GET['exportar'])) {
    if ($_GET['exportar'] === 'xlsx') {
        exportarPaseListaXlsx($sesion, $alumnos);
    } elseif ($_GET['exportar'] === 'pdf') {
        exportarPaseListaPdf($sesion, $alumnos);
    } elseif ($_GET['exportar'] === 'csv') {
        exportarPaseListaCsv($sesion, $alumnos);
    }
}

// Bloqueo preventivo: si el periodo escolar ya concluyó o la sesión ya fue finalizada,
// redirigir a la vista histórica exclusiva de solo lectura para no abrir "Pasar Asistencia".
if (($sesion['estado_periodo'] ?? '') === 'Cerrado' || ($sesion['estado'] ?? '') === 'Finalizada') {
    $tabHistoricoDestino = (($sesion['estado_periodo'] ?? '') === 'Cerrado') ? 'general' : 'clases';
    header('Location: ../historial/DetalleSesion.php?id=' . (int) $sesion['id_sesion'] . '&tab=' . $tabHistoricoDestino, true, 302);
    exit;
}

$modoActual = in_array($_GET['modo'] ?? '', ['manual', 'qr'], true) ? (string) $_GET['modo'] : 'manual';
$seccionActiva = 'asistencia';
$tituloPagina = 'Pase de lista';
$subtituloPagina = 'Grupo ' . $sesion['nombre_grupo'];
$migasDocente = [['texto' => 'Mis grupos', 'url' => '../grupos/Index.php'], ['texto' => 'Pase de lista', 'url' => '../grupos/Index.php?tab=asistencia'], ['texto' => (string) $sesion['nombre_grupo']]];
$cssModuloDocente = __DIR__ . '/../../assets/css/docente/clases.css';

if (empty($_SESSION['csrf_clases_docente'])) {
    $_SESSION['csrf_clases_docente'] = bin2hex(random_bytes(32));
}
$csrf = (string) $_SESSION['csrf_clases_docente'];

$puedeRegistrar = $sesion['estado'] === 'Iniciada'
    && $sesion['estado_asignacion'] === 'Activa'
    && $sesion['estado_grupo'] === 'Activo'
    && $sesion['estado_periodo'] !== 'Cerrado';

// Cálculo de estadísticas de asistencia
$totalAsistencias = 0;
$totalFaltas = 0;
$totalRetardos = 0;
$totalPermisos = 0;
$totalPendientes = 0;
foreach ($alumnos as $al) {
    $est = $al['estado_asistencia'] ?? null;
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
$registrados = count($alumnos) - $totalPendientes;

require __DIR__ . '/../Cabecera.php';
?>
<div class="teacher-classes-page">
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Cabecera Hero de la Sesión -->
  <section class="teacher-detail-hero teacher-session-heading">
    <a href="../grupos/Index.php?tab=asistencia" class="teacher-back-link">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
      <span>Volver a Mis Grupos / Asistencia</span>
    </a>
    <h2>Grupo <?= htmlspecialchars((string) $sesion['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></h2>
    <p>
      <?= htmlspecialchars((string) $sesion['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?>
      <?php if (!empty($sesion['nombre_level'])): ?>
        · <span class="teacher-data-tag teacher-data-tag-info" style="font-size: 0.76rem;"><?= htmlspecialchars((string) $sesion['nombre_level'], ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
      · Iniciada: <?= htmlspecialchars((string) $sesion['fecha_hora_inicio'], ENT_QUOTES, 'UTF-8') ?>
      <?php if (!empty($sesion['dias_semana'])): ?>
        · 🕒 <?= htmlspecialchars((string) $sesion['dias_semana'], ENT_QUOTES, 'UTF-8') ?>
        <?php if (!empty($sesion['hora_inicio']) && !empty($sesion['hora_fin'])): ?>
          (<?= htmlspecialchars(substr((string) $sesion['hora_inicio'], 0, 5) . ' - ' . substr((string) $sesion['hora_fin'], 0, 5), ENT_QUOTES, 'UTF-8') ?>)
        <?php endif; ?>
      <?php endif; ?>
    </p>

    <!-- Resumen de Contadores de Asistencia -->
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; width: 100%; margin-top: 0.4rem;">
      <div class="session-stats-pills" role="status" aria-label="Resumen de asistencia">
        <span class="stat-pill is-asistencia" title="Asistencias registradas">✓ <?= $totalAsistencias ?> Asistencias</span>
        <span class="stat-pill is-falta" title="Faltas registradas">✗ <?= $totalFaltas ?> Faltas</span>
        <span class="stat-pill is-retardo" title="Retardos registrados">🕒 <?= $totalRetardos ?> Retardos</span>
        <span class="stat-pill is-permiso" title="Permisos registrados">📋 <?= $totalPermisos ?> Permisos</span>
        <?php if ($totalPendientes > 0): ?>
          <span class="stat-pill is-pendiente" title="Alumnos pendientes de registrar">⏳ <?= $totalPendientes ?> Pendientes</span>
        <?php endif; ?>
      </div>

      <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.65rem;">
        <?php if ($sesion['estado'] !== 'Iniciada'): ?>
          <span class="teacher-class-status is-closed"><span class="teacher-status-dot" aria-hidden="true"></span>Pase de lista finalizado</span>
        <?php endif; ?>

        <div class="export-actions" role="group" aria-label="Exportar lista de asistencia">
          <a href="Sesion.php?id=<?= (int) $sesion['id_sesion'] ?>&exportar=xlsx" class="btn-export excel btn-xlsx" id="btnExportExcel" title="Exportar a Microsoft Excel (.xlsx)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="8" y1="13" x2="16" y2="17"></line>
              <line x1="16" y1="13" x2="8" y2="17"></line>
            </svg>
            <span>Excel</span>
          </a>
          <a href="Sesion.php?id=<?= (int) $sesion['id_sesion'] ?>&exportar=pdf" class="btn-export pdf btn-pdf" id="btnExportPdf" title="Exportar pase de lista a PDF (.pdf)">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
            <span>PDF</span>
          </a>
          <a href="Sesion.php?id=<?= (int) $sesion['id_sesion'] ?>&exportar=csv" class="btn-export csv btn-csv" id="btnExportCsv" title="Exportar a formato CSV (.csv)">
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

  <!-- Selector de Modalidad (Modo Manual vs Modo Escáner QR) -->
  <div class="session-mode-nav" role="tablist" aria-label="Selector de modalidad de pase de lista">
    <button type="button" class="session-mode-btn <?= ($modoActual === 'manual') ? 'active' : '' ?>"
            id="tabBtnModoManual" role="tab"
            aria-selected="<?= ($modoActual === 'manual') ? 'true' : 'false' ?>"
            aria-controls="panelModoManual">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
        <polyline points="14 2 14 8 20 8"></polyline>
        <line x1="16" y1="13" x2="8" y2="13"></line>
        <line x1="16" y1="17" x2="8" y2="17"></line>
      </svg>
      <span>Pase de Lista Manual</span>
    </button>

    <button type="button" class="session-mode-btn <?= ($modoActual === 'qr') ? 'active' : '' ?>"
            id="tabBtnModoQR" role="tab"
            aria-selected="<?= ($modoActual === 'qr') ? 'true' : 'false' ?>"
            aria-controls="panelModoQR">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="3" y="3" width="7" height="7"></rect>
        <rect x="14" y="3" width="7" height="7"></rect>
        <rect x="14" y="14" width="7" height="7"></rect>
        <rect x="3" y="14" width="7" height="7"></rect>
      </svg>
      <span>Escáner de Código QR</span>
    </button>
  </div>

  <!-- =========================================================================
       MODALIDAD 1: MODO MANUAL INTERACTIVO
       ========================================================================= -->
  <div id="panelModoManual" role="tabpanel" aria-labelledby="tabBtnModoManual" style="<?= ($modoActual === 'manual') ? '' : 'display: none;' ?>">
    <section class="teacher-list-card" aria-labelledby="tituloModoManual">
      <div class="teacher-list-header">
        <div>
          <h3 id="tituloModoManual">Lista de alumnos para pase manual</h3>
          <p><?= count($alumnos) ?> alumno<?= count($alumnos) === 1 ? '' : 's' ?> en total · Selecciona la asistencia de los alumnos y pulsa Terminar Pase de Lista</p>
        </div>
      </div>

      <?php if ($alumnos === []): ?>
        <div class="teacher-empty-state">
          <strong>No hay alumnos inscritos.</strong>
          <p>Solicita a Coordinación que revise las inscripciones asignadas al grupo.</p>
        </div>
      <?php else: ?>
        <!-- Barra de Acciones Rápidas (Marcar todos, Restablecer, Búsqueda en vivo) -->
        <div class="attendance-quick-bar">
          <?php if ($puedeRegistrar): ?>
            <div class="attendance-quick-buttons">
              <button type="button" class="btn-quick-mark" id="btnMarcarTodosAsistencia" title="Marcar a todos los alumnos como Asistencia">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span>Todos Asistencia</span>
              </button>
              <button type="button" class="btn-quick-mark" id="btnMarcarTodosFalta" title="Marcar a todos los alumnos como Falta">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                <span>Todos Falta</span>
              </button>
              <button type="button" class="btn-quick-mark" id="btnRestablecerAsistencias" title="Restablecer a los estados guardados">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                <span>Restablecer</span>
              </button>
            </div>
          <?php else: ?>
            <span class="teacher-class-done">Modo solo lectura: la clase está finalizada o no admite modificaciones.</span>
          <?php endif; ?>

          <div class="quick-search-box">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input type="search" id="inputFiltroManual" placeholder="Filtrar por alumno o matrícula..." aria-label="Filtrar alumnos">
          </div>
        </div>

        <!-- Formulario de Guardado en Lote -->
        <form action="RegistrarAsistencia.php" method="post" id="formAsistenciaLote">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="id_sesion" value="<?= (int) $sesion['id_sesion'] ?>">
          <input type="hidden" name="modo_retorno" value="manual">

          <div class="teacher-table-scroll">
            <table class="teacher-data-table teacher-attendance-table" id="tablaAsistenciaManual">
              <thead>
                <tr>
                  <th scope="col" style="text-align: center; width: 110px;">Matrícula</th>
                  <th scope="col">Nombre del Alumno</th>
                  <th scope="col" style="text-align: center; width: 120px;">Grupo Académico</th>
                  <th scope="col" style="text-align: center; width: 140px;">Asistencia</th>
                  <th scope="col" style="min-width: 200px;">Observación / Incidencia</th>
                  <th scope="col" style="text-align: center; width: 95px;">Método</th>
                  <th scope="col" style="text-align: center; width: 95px;">Hora</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($alumnos as $alumno): ?>
                  <?php
                    $estadoActual = (string) ($alumno['estado_asistencia'] ?? '');
                    $claseEstado = $estadoActual !== '' ? 'status-select-' . strtolower($estadoActual) : '';
                  ?>
                  <tr data-fila-alumno data-matricula="<?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?>" data-nombre="<?= htmlspecialchars(mb_strtolower((string) $alumno['nombre_completo']), ENT_QUOTES, 'UTF-8') ?>">
                    <td style="text-align: center;">
                      <strong style="color: var(--text-color); font-family: monospace; font-size: 0.92rem;"><?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </td>
                    <td>
                      <strong style="color: var(--text-color);"><?= htmlspecialchars((string) $alumno['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </td>
                    <td style="text-align: center;">
                      <span class="teacher-data-tag teacher-data-tag-neutral"><?= htmlspecialchars((string) $alumno['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td style="text-align: center;">
                      <?php if ($puedeRegistrar): ?>
                        <div class="attendance-pills-group" role="radiogroup" aria-label="Asistencia de <?= htmlspecialchars((string) $alumno['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>">
                          <!-- Opción Presente (P) -->
                          <label class="attendance-pill pill-presente <?= ($estadoActual === 'Asistencia') ? 'is-active' : '' ?>" title="Presente (P)">
                            <input type="radio"
                                   name="asistencias_lote[<?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?>]"
                                   value="Asistencia"
                                   class="attendance-radio-input"
                                   data-matricula="<?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                                   data-original="<?= htmlspecialchars($estadoActual, ENT_QUOTES, 'UTF-8') ?>"
                                   <?= ($estadoActual === 'Asistencia') ? 'checked' : '' ?>>
                            <span class="pill-check-box" aria-hidden="true">
                              <svg class="pill-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            </span>
                            <span class="pill-text">P</span>
                          </label>

                          <!-- Opción Falta (F) -->
                          <label class="attendance-pill pill-falta <?= ($estadoActual === 'Falta') ? 'is-active' : '' ?>" title="Falta (F)">
                            <input type="radio"
                                   name="asistencias_lote[<?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?>]"
                                   value="Falta"
                                   class="attendance-radio-input"
                                   data-matricula="<?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                                   data-original="<?= htmlspecialchars($estadoActual, ENT_QUOTES, 'UTF-8') ?>"
                                   <?= ($estadoActual === 'Falta') ? 'checked' : '' ?>>
                            <span class="pill-check-box" aria-hidden="true">
                              <svg class="pill-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            </span>
                            <span class="pill-text">F</span>
                          </label>

                          <!-- Opción Permiso (P) -->
                          <label class="attendance-pill pill-permiso <?= ($estadoActual === 'Permiso') ? 'is-active' : '' ?>" title="Permiso (P)">
                            <input type="radio"
                                   name="asistencias_lote[<?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?>]"
                                   value="Permiso"
                                   class="attendance-radio-input"
                                   data-matricula="<?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                                   data-original="<?= htmlspecialchars($estadoActual, ENT_QUOTES, 'UTF-8') ?>"
                                   <?= ($estadoActual === 'Permiso') ? 'checked' : '' ?>>
                            <span class="pill-check-box" aria-hidden="true">
                              <svg class="pill-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            </span>
                            <span class="pill-text">P</span>
                          </label>
                        </div>
                      <?php else: ?>
                        <span class="teacher-attendance-status status-<?= htmlspecialchars(strtolower($estadoActual), ENT_QUOTES, 'UTF-8') ?>">
                          <span aria-hidden="true" class="teacher-status-dot"></span>
                          <?= htmlspecialchars(($estadoActual === 'Asistencia') ? 'Presente' : $estadoActual, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($puedeRegistrar): ?>
                        <input type="text"
                               name="observaciones_lote[<?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?>]"
                               value="<?= htmlspecialchars((string) ($alumno['observacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               maxlength="255"
                               class="input-observacion-lote"
                               placeholder="Justificante, notas, incidencia..."
                               aria-label="Observación para <?= htmlspecialchars((string) $alumno['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>"
                               title="Observación o incidencia para <?= htmlspecialchars((string) $alumno['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>">
                      <?php else: ?>
                        <?php if (!empty($alumno['observacion'])): ?>
                          <span class="session-obs-tag" title="<?= htmlspecialchars((string) $alumno['observacion'], ENT_QUOTES, 'UTF-8') ?>">
                            📝 <?= htmlspecialchars((string) $alumno['observacion'], ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        <?php else: ?>
                          <span style="color: var(--text-muted); font-size: 0.82rem;">—</span>
                        <?php endif; ?>
                      <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                      <span style="font-size: 0.82rem; color: var(--text-muted); font-weight: 600;">
                        <?= htmlspecialchars((string) ($alumno['metodo_registro'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                      </span>
                    </td>
                    <td style="text-align: center;">
                      <span style="font-size: 0.82rem; color: var(--text-muted);">
                        <?= !empty($alumno['fecha_hora_escaneo']) ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $alumno['fecha_hora_escaneo'])) . ' hrs', ENT_QUOTES, 'UTF-8') : '—' ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </form>
      <?php endif; ?>
    </section>
  </div>

  <!-- =========================================================================
       MODALIDAD 2: MODO ESCÁNER QR (Monitoreo en Línea y Escaneo de Alumnos)
       ========================================================================= -->
  <div id="panelModoQR" role="tabpanel" aria-labelledby="tabBtnModoQR" style="<?= ($modoActual === 'qr') ? '' : 'display: none;' ?>">
    <?php if ($puedeRegistrar): ?>
      <div style="padding: 0.95rem 1.25rem; border-radius: 14px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.35); margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
          <span class="teacher-status-dot" style="background: #10b981; width: 10px; height: 10px; border-radius: 50%; box-shadow: 0 0 10px #10b981;" aria-hidden="true"></span>
          <div>
            <strong style="color: #34d399; font-size: 0.95rem;">Pase de lista en línea habilitado</strong>
            <div style="color: var(--text-muted); font-size: 0.82rem; margin-top: 0.1rem;">
              Los alumnos pueden acceder a su portal desde casa y escanear su credencial QR. La tabla inferior se actualizará en tiempo real.
            </div>
          </div>
        </div>
        <span id="indicadorSondeoLive" style="font-size: 0.78rem; color: #10b981; font-weight: 700; background: rgba(16, 185, 129, 0.15); padding: 0.3rem 0.65rem; border-radius: 99px;">
          ● Sincronización en vivo activa
        </span>
      </div>

      <section class="teacher-class-create teacher-qr-card" aria-labelledby="qrTitulo" style="margin-bottom: 1.25rem;">
        <div>
          <h3 id="qrTitulo">Registro manual o escaneo local (Opcional)</h3>
          <p>Si algún alumno asiste presencialmente o requiere apoyo para registrar su asistencia, puedes usar el lector de cámara o ingresar su matrícula.</p>
        </div>

        <div class="teacher-qr-controls">
          <button type="button" id="iniciarLectorQR" class="teacher-primary-button">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>
            <span>Abrir cámara local</span>
          </button>
          <button type="button" id="detenerLectorQR" class="teacher-secondary-link" hidden>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            <span>Detener cámara</span>
          </button>
          <span id="estadoLectorQR" role="status" aria-live="polite" style="font-weight: 600; font-size: 0.88rem;"></span>
        </div>

        <video id="videoLectorQR" class="teacher-qr-video" playsinline muted hidden></video>

        <form action="RegistrarAsistencia.php" method="post" class="teacher-qr-form" id="formRegistroQR" data-validar-form>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="id_sesion" value="<?= (int) $sesion['id_sesion'] ?>">
          <input type="hidden" name="metodo" id="metodoRegistroQR" value="Manual">
          <input type="hidden" name="estado_asistencia" value="Asistencia">
          <input type="hidden" name="modo_retorno" value="qr">
          <div style="display: flex; flex-wrap: wrap; gap: 0.65rem; width: 100%; align-items: flex-end;">
            <div style="flex: 1 1 200px;">
              <label for="matriculaQR" style="display: block; font-weight: 700; margin-bottom: 0.35rem; font-size: 0.88rem;">Matrícula o escáner USB:</label>
              <input id="matriculaQR" name="matricula" maxlength="30" autocomplete="off" required placeholder="Escanear o teclear matrícula..." style="width: 100%; height: 42px; border-radius: 8px; padding: 0 0.75rem; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-color);">
            </div>
            <div style="flex: 1 1 240px;">
              <label for="observacionQR" style="display: block; font-weight: 700; margin-bottom: 0.35rem; font-size: 0.88rem;">Observación / Incidencia (opcional):</label>
              <input id="observacionQR" name="observacion" maxlength="255" autocomplete="off" placeholder="Justificante, retardo, notas..." style="width: 100%; height: 42px; border-radius: 8px; padding: 0 0.75rem; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-color);">
            </div>
            <div>
              <button type="submit" class="teacher-primary-button" style="height: 42px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12l4 4L19 6"></path></svg>
                <span>Registrar</span>
              </button>
            </div>
          </div>
        </form>
      </section>
    <?php elseif ($sesion['estado'] === 'Iniciada'): ?>
      <p class="teacher-class-help">El registro de asistencia no está disponible para esta clase en este momento. Puedes finalizarla para conservar lo registrado.</p>
    <?php endif; ?>

    <!-- Tabla de Monitoreo en Vivo de Asistencias por QR -->
    <section class="teacher-list-card" aria-labelledby="listaMonitorQR">
      <div class="teacher-list-header">
        <div>
          <h3 id="listaMonitorQR">Monitor de asistencias en tiempo real</h3>
          <p id="subtituloMonitorQR"><?= $registrados ?> de <?= count($alumnos) ?> alumnos registrados</p>
        </div>
      </div>
      <div class="teacher-table-scroll">
        <table class="teacher-data-table teacher-attendance-table" id="tablaMonitorQR">
          <thead>
            <tr>
              <th scope="col" style="text-align: center; width: 110px;">Matrícula</th>
              <th scope="col">Nombre del Alumno</th>
              <th scope="col" style="text-align: center; width: 120px;">Grupo Académico</th>
              <th scope="col" style="text-align: center; width: 130px;">Estado</th>
              <th scope="col" style="min-width: 180px;">Observación / Incidencia</th>
              <th scope="col" style="text-align: center; width: 95px;">Método</th>
              <th scope="col" style="text-align: center; width: 110px;">Hora Registro</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($alumnos as $alumno): ?>
              <?php
                $metodoMonitor = trim((string) ($alumno['metodo_registro'] ?? ''));
                if (strcasecmp($metodoMonitor, 'QR') === 0) {
                    $etiquetaMetodoMonitor = 'Código QR';
                } elseif (strcasecmp($metodoMonitor, 'Manual') === 0) {
                    $etiquetaMetodoMonitor = 'Manual';
                } elseif (strcasecmp($metodoMonitor, 'Sistema') === 0) {
                    $etiquetaMetodoMonitor = 'Sin credencial';
                } else {
                    $etiquetaMetodoMonitor = ($metodoMonitor !== '') ? $metodoMonitor : '—';
                }
              ?>
              <tr data-fila-monitor data-matricula="<?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?>">
                <td style="text-align: center;"><strong style="font-family: monospace;"><?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><strong><?= htmlspecialchars((string) $alumno['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td style="text-align: center;"><?= htmlspecialchars((string) $alumno['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="text-align: center;" class="celda-estado-monitor">
                  <span class="teacher-attendance-status status-<?= htmlspecialchars(strtolower((string) ($alumno['estado_asistencia'] ?? 'Pendiente')), ENT_QUOTES, 'UTF-8') ?>">
                    <span aria-hidden="true" class="teacher-status-dot"></span>
                    <span class="texto-estado"><?= htmlspecialchars((string) ($alumno['estado_asistencia'] ?? 'Pendiente'), ENT_QUOTES, 'UTF-8') ?></span>
                  </span>
                </td>
                <td class="celda-observacion-monitor">
                  <?php if (!empty($alumno['observacion'])): ?>
                    <span class="session-obs-tag" title="<?= htmlspecialchars((string) $alumno['observacion'], ENT_QUOTES, 'UTF-8') ?>">
                      📝 <?= htmlspecialchars((string) $alumno['observacion'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  <?php else: ?>
                    <span style="color: var(--text-muted); font-size: 0.82rem;">—</span>
                  <?php endif; ?>
                </td>
                <td style="text-align: center;" class="celda-metodo-monitor"><?= htmlspecialchars($etiquetaMetodoMonitor, ENT_QUOTES, 'UTF-8') ?></td>
                <td style="text-align: center;" class="celda-hora-monitor"><?= !empty($alumno['fecha_hora_escaneo']) ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $alumno['fecha_hora_escaneo'])) . ' hrs', ENT_QUOTES, 'UTF-8') : '—' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <?php if ($puedeRegistrar): ?>
    <!-- Barra unificada para cancelar o guardar/finalizar el pase de lista (Modo Manual y Modo QR) -->
    <div class="attendance-save-bar">
      <div>
        <strong style="color: var(--text-color); font-size: 0.95rem;">¿Terminaste el pase de lista?</strong>
        <p style="margin: 0.2rem 0 0; color: var(--text-muted); font-size: 0.82rem;">Al confirmar se guardarán las asistencias registradas, se asentará falta a los pendientes y se reflejará en el historial y reportes.</p>
      </div>
      <div class="attendance-save-actions">
        <button type="button"
                class="btn-cancel-attendance"
                id="btnCancelarPaseLista"
                data-cancel-id="<?= (int) $sesion['id_sesion'] ?>"
                data-group-name="<?= htmlspecialchars((string) $sesion['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
          <span>Cancelar Pase de Lista</span>
        </button>
        <button type="button"
                class="btn-save-attendance"
                id="btnTerminarPaseLista"
                data-finish-id="<?= (int) $sesion['id_sesion'] ?>"
                data-group-name="<?= htmlspecialchars((string) $sesion['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
          <span>Terminar Pase de Lista</span>
        </button>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Modal para Terminar y Guardar Pase de Lista -->
<dialog class="teacher-class-dialog" id="finalizarClaseDialog" aria-labelledby="finalizarClaseTitulo" aria-describedby="finalizarClaseDescripcion">
  <form action="CrudClases.php" method="post" id="finalizarClaseForm">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="accion" value="finalizar">
    <input type="hidden" name="id_sesion" id="finalizarClaseId">
    <input type="hidden" name="retorno" value="../grupos/Index.php?tab=asistencia">
    <div id="finalizarLotePayload"></div>
    <h3 id="finalizarClaseTitulo">Terminar pase de lista</h3>
    <p id="finalizarClaseDescripcion">¿Terminar el pase de lista del grupo <strong id="finalizarClaseGrupo"></strong>? Se guardarán las asistencias seleccionadas y los alumnos sin marcar quedarán asentados como <strong>Falta</strong>.</p>
    <div class="teacher-class-dialog-actions">
      <button type="button" id="cancelarFinClase" class="teacher-secondary-link">Cancelar</button>
      <button type="submit" class="teacher-class-confirm">Confirmar y terminar</button>
    </div>
  </form>
</dialog>

<!-- Modal para Cancelar y Descartar Pase de Lista -->
<dialog class="teacher-class-dialog" id="cancelarClaseDialog" aria-labelledby="cancelarClaseTitulo" aria-describedby="cancelarClaseDescripcion">
  <form action="CrudClases.php" method="post" id="cancelarClaseForm">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="accion" value="cancelar">
    <input type="hidden" name="id_sesion" id="cancelarClaseId">
    <input type="hidden" name="retorno" value="../panel_docente.php">
    <h3 id="cancelarClaseTitulo">Cancelar pase de lista</h3>
    <p id="cancelarClaseDescripcion">¿Seguro que deseas cancelar el pase de lista del grupo <strong id="cancelarClaseGrupo"></strong>? Se descartará la sesión actual y <strong>no se guardarán asistencias ni faltas</strong> en el historial.</p>
    <div class="teacher-class-dialog-actions">
      <button type="button" id="cerrarCancelarClase" class="teacher-secondary-link">Volver</button>
      <button type="submit" class="teacher-class-confirm">Sí, cancelar pase de lista</button>
    </div>
  </form>
</dialog>

<script src="../../assets/js/docente/clases.js?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../../assets/js/docente/clases.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php require __DIR__ . '/../Pie.php'; ?>
