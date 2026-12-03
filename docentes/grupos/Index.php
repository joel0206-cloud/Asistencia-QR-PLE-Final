<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../ConsultasDocente.php';
require_once __DIR__ . '/../clases/ConsultasClases.php';

$tabActivo = in_array($_GET['tab'] ?? '', ['grupos', 'asistencia'], true) ? (string) $_GET['tab'] : 'grupos';
$seccionActiva = ($tabActivo === 'asistencia') ? 'asistencia' : 'grupos';
$tituloPagina = ($tabActivo === 'asistencia') ? 'Pasar Asistencia' : 'Mis grupos';
$subtituloPagina = ($tabActivo === 'asistencia') ? 'Pases de lista por código QR o toma manual' : 'Grupos académicos asignados';
$migasDocente = [['texto' => 'Mis grupos']];
$numeroDocente = (string) $usuarioSesion['numero_docente'];

// Pestaña 1: Directorio de Grupos
$busqueda = normalizarTextoDocente($_GET['busqueda'] ?? '', 80);
$periodo = normalizarIdDocente($_GET['periodo'] ?? null);
$nivel = normalizarIdDocente($_GET['nivel'] ?? null);
$total = contarGruposDocente($pdo, $numeroDocente, $busqueda, $periodo, $nivel);
$paginaSolicitada = max(1, normalizarIdDocente($_GET['pagina'] ?? 1));
$paginacion = calcularParametrosPaginacion($total, $paginaSolicitada);
$grupos = obtenerGruposDocente($pdo, $numeroDocente, $busqueda, $periodo, $nivel, $paginacion['por_pagina'], $paginacion['desplazamiento']);
$periodos = obtenerPeriodosDocente($pdo, $numeroDocente);
$niveles = obtenerNivelesDocente($pdo, $numeroDocente);
$filtrosUrl = array_filter(['tab' => 'grupos', 'busqueda' => $busqueda, 'periodo' => $periodo ?: null, 'nivel' => $nivel ?: null], static fn($valor) => $valor !== null && $valor !== '');

// Pestaña 2: Pasar Asistencia (Grupos disponibles con disponibilidad de sesión)
$gruposAsistencia = gruposDisponiblesParaClase($pdo, $numeroDocente);
$hoyFecha = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');
$clasesEnCurso = count(array_filter($gruposAsistencia, static fn($g): bool => !empty($g['id_sesion_activa'])));

if (empty($_SESSION['csrf_clases_docente'])) {
    $_SESSION['csrf_clases_docente'] = bin2hex(random_bytes(32));
}
$csrf = (string) $_SESSION['csrf_clases_docente'];
$cssModuloDocente = __DIR__ . '/../../assets/css/docente/clases.css';

require __DIR__ . '/../Cabecera.php';
?>
<div class="teacher-groups-module">
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Pestañas Superiores de Navegación -->
  <nav class="teacher-top-nav-tabs" role="tablist" aria-label="Navegación de Grupos y Asistencias">
    <button type="button" class="teacher-top-nav-btn <?= ($tabActivo === 'grupos') ? 'active' : '' ?>"
            id="tabNavGrupos" role="tab"
            aria-selected="<?= ($tabActivo === 'grupos') ? 'true' : 'false' ?>"
            aria-controls="panelDirectorioGrupos">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
        <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
        <circle cx="9" cy="7" r="4"></circle>
        <circle cx="17" cy="7" r="3"></circle>
      </svg>
      <span>Directorio de Grupos</span>
      <span class="teacher-tab-badge"><?= $total ?></span>
    </button>

    <button type="button" class="teacher-top-nav-btn <?= ($tabActivo === 'asistencia') ? 'active' : '' ?>"
            id="tabNavAsistencia" role="tab"
            aria-selected="<?= ($tabActivo === 'asistencia') ? 'true' : 'false' ?>"
            aria-controls="panelPasarAsistencia">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <polyline points="9 11 12 14 22 4"></polyline>
        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
      </svg>
      <span>Pasar Asistencia</span>
      <?php if ($clasesEnCurso > 0): ?>
        <span class="teacher-tab-badge badge-live" title="<?= $clasesEnCurso ?> clase(s) en curso">● <?= $clasesEnCurso ?> en curso</span>
      <?php endif; ?>
    </button>
  </nav>

  <!-- =========================================================================
       PANEL 1: DIRECTORIO DE GRUPOS (Con acción de Pasar Asistencia incluida)
       ========================================================================= -->
  <div id="panelDirectorioGrupos" role="tabpanel" aria-labelledby="tabNavGrupos" style="<?= ($tabActivo === 'grupos') ? '' : 'display: none;' ?>">
    <section class="teacher-page-heading">
      <span class="section-title-tag">Consulta</span>
      <h2>Directorio de grupos</h2>
      <p>Consulta tus grupos académicos activos, sus alumnos inscritos e inicia el pase de lista de manera inmediata.</p>
    </section>

    <section class="teacher-filter-card filter-toolbar" aria-label="Filtros de grupos">
      <form method="get" class="teacher-filter-form" action="Index.php">
        <input type="hidden" name="tab" value="grupos">
        <label class="teacher-search-field">
          <span class="sr-only">Buscar grupo, nivel o periodo</span>
          <input type="search" name="busqueda" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar grupo, nivel o periodo" maxlength="80">
        </label>
        <label>
          <span>Periodo</span>
          <select name="periodo">
            <option value="">Todos los periodos</option>
            <?php foreach ($periodos as $item): ?>
              <option value="<?= (int) $item['id_periodo'] ?>" <?= $periodo === (int) $item['id_periodo'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $item['nombre'], ENT_QUOTES, 'UTF-8') . ($item['estado'] === 'Activo' ? ' (Ciclo Activo)' : ($item['estado'] === 'Pausado' ? ' (En Pausa)' : ' (Concluido)')) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          <span>Nivel</span>
          <select name="nivel">
            <option value="">Todos los niveles</option>
            <?php foreach ($niveles as $item): ?>
              <option value="<?= (int) $item['id_nivel'] ?>" <?= $nivel === (int) $item['id_nivel'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $item['nombre_level'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <a class="teacher-secondary-link" href="Index.php?tab=grupos"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>Limpiar</a>
      </form>
    </section>

    <section class="teacher-list-card" aria-labelledby="listaGruposTitulo">
      <div class="teacher-list-header">
        <div>
          <h3 id="listaGruposTitulo">Grupos encontrados</h3>
          <p><?= number_format($total) ?> resultado<?= $total === 1 ? '' : 's' ?></p>
        </div>
      </div>
      <?php if ($grupos === []): ?>
        <div class="teacher-empty-state">
          <strong>No hay grupos para mostrar.</strong>
          <p>Cuando Coordinación te asigne un grupo activo, aparecerá aquí.</p>
        </div>
      <?php else: ?>
        <div class="teacher-table-scroll">
          <table class="teacher-data-table">
            <thead>
              <tr>
                <th scope="col" class="teacher-number-column">#</th>
                <th>Grupo</th>
                <th>Nivel</th>
                <th>Periodo</th>
                <th>Horario y Días</th>
                <th>Alumnos activos</th>
                <th>Estado</th>
                <th class="teacher-actions-column">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($grupos as $indice => $grupo): ?>
                <?php
                $tieneHorario = !empty($grupo['hora_inicio']) && !empty($grupo['hora_fin']);
                $textoHoras = $tieneHorario
                    ? substr((string) $grupo['hora_inicio'], 0, 5) . ' - ' . substr((string) $grupo['hora_fin'], 0, 5) . ' hrs'
                    : 'Horario libre';
                $textoDias = !empty($grupo['dias_semana']) ? (string) $grupo['dias_semana'] : 'Días no especificados';
                $esPeriodoActivoGrupo = (($grupo['estado_periodo'] ?? '') !== 'Cerrado')
                    && (($grupo['estado_grupo'] ?? 'Activo') === 'Activo')
                    && (($grupo['estado_asignacion'] ?? 'Activa') === 'Activa');
                $esPeriodoPausadoGrupo = (($grupo['estado_periodo'] ?? '') === 'Pausado');
                $puedePasarAsistenciaGrupo = $esPeriodoActivoGrupo
                    && !empty($grupo['fecha_inicio'])
                    && !empty($grupo['fecha_fin'])
                    && $hoyFecha >= (string) $grupo['fecha_inicio']
                    && ($esPeriodoPausadoGrupo || $hoyFecha <= (string) $grupo['fecha_fin']);
                ?>
                <tr>
                  <td class="teacher-row-number"><?= $paginacion['desplazamiento'] + $indice + 1 ?></td>
                  <td><span class="teacher-data-tag teacher-data-tag-primary"><?= htmlspecialchars((string) $grupo['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td><span class="teacher-data-tag teacher-data-tag-info"><?= htmlspecialchars((string) $grupo['nombre_level'], ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td><span class="teacher-data-tag teacher-data-tag-neutral"><?= htmlspecialchars((string) $grupo['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td>
                    <div class="teacher-horario-cell">
                      <div class="teacher-horario-dias">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        <span><?= htmlspecialchars($textoDias, ENT_QUOTES, 'UTF-8') ?></span>
                      </div>
                      <div class="teacher-horario-horas">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <span><?= htmlspecialchars($textoHoras, ENT_QUOTES, 'UTF-8') ?></span>
                      </div>
                    </div>
                  </td>
                  <td><span class="teacher-data-tag teacher-data-tag-primary"><?= number_format((int) $grupo['total_alumnos']) ?></span></td>
                  <td>
                    <?php if ($esPeriodoActivoGrupo): ?>
                      <span class="teacher-status-active"><span class="teacher-status-dot" aria-hidden="true"></span>Activo</span>
                    <?php else: ?>
                      <span class="teacher-class-status is-closed" title="Este grupo pertenece a un periodo escolar concluido"><span class="teacher-status-dot" aria-hidden="true"></span>Concluido</span>
                    <?php endif; ?>
                  </td>
                  <td class="teacher-actions-column">
                    <div style="display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem; flex-wrap: wrap;">
                      <a class="teacher-table-action" href="DetalleGrupo.php?id=<?= (int) $grupo['id_asignacion_docente'] ?>" title="Ver lista de alumnos inscritos">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="4"></circle><path d="M2 21v-2a7 7 0 0 1 14 0v2"></path><path d="M19 8v6m-3-3h6"></path></svg>
                        <span>Ver alumnos</span>
                      </a>
                      <?php if ($puedePasarAsistenciaGrupo): ?>
                        <?php if (!empty($grupo['id_sesion_activa'])): ?>
                          <a class="teacher-table-action" style="background: rgba(16, 185, 129, 0.16); color: #059669; border-color: rgba(16, 185, 129, 0.45);" href="../clases/Sesion.php?id=<?= (int) $grupo['id_sesion_activa'] ?>" title="Clase en curso. Continuar pase de lista">
                            <span class="teacher-status-dot" aria-hidden="true" style="background: #10b981;"></span>
                            <span>Continuar clase</span>
                          </a>
                        <?php else: ?>
                          <a class="teacher-table-action" href="Index.php?tab=asistencia" title="Iniciar pase de lista de este grupo">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                            <span>Pasar asistencia</span>
                          </a>
                        <?php endif; ?>
                      <?php else: ?>
                        <span class="teacher-table-action" aria-disabled="true" title="Ciclo concluido: no se permite iniciar pase de lista ni modificar registros" style="opacity: 0.6; cursor: not-allowed; pointer-events: none;">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                          <span>Ciclo concluido</span>
                        </span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="table-footer" style="padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; border-top: 1px solid var(--border-color);">
          <div class="table-footer-info" style="font-size: 0.88rem; color: var(--text-muted);">
            <?php if ($total > 0): ?>
              Mostrando <strong><?= $paginacion['desplazamiento'] + 1 ?>–<?= $paginacion['desplazamiento'] + count($grupos) ?></strong> de <?= $total ?> grupos
            <?php else: ?>
              Mostrando <strong>0</strong> de 0 grupos
            <?php endif; ?>
          </div>
          <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], $filtrosUrl) ?>
          <span style="font-size: 0.82rem; color: var(--text-muted);">ASISTENCIA QR &bull; Mis Grupos</span>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- =========================================================================
       PANEL 2: PASAR ASISTENCIA (Con modalidad Código QR y Lista Manual)
       ========================================================================= -->
  <div id="panelPasarAsistencia" role="tabpanel" aria-labelledby="tabNavAsistencia" style="<?= ($tabActivo === 'asistencia') ? '' : 'display: none;' ?>">
    <section class="teacher-page-heading">
      <span class="section-title-tag">Pase de Lista Activo</span>
      <h2>Pasar Asistencia a tus Grupos</h2>
      <p>Selecciona el grupo académico y la modalidad preferida: <strong>código QR con cámara</strong> o <strong>pase de lista manual interactivo</strong>.</p>
    </section>

    <?php if ($gruposAsistencia === []): ?>
      <div class="teacher-empty-state">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-muted); margin-bottom: 0.5rem;" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
        <strong>No tienes grupos asignados activos en este momento.</strong>
        <p>Comprueba con la Coordinación de Lenguas Extranjeras que tengas una asignación docente registrada.</p>
      </div>
    <?php else: ?>
      <div class="attendance-grid">
        <?php foreach ($gruposAsistencia as $g): ?>
          <?php
            $motivoNoDisponible = null;
            $periodoPausadoGrupo = ($g['estado_periodo'] ?? '') === 'Pausado';
            if (($g['estado_periodo'] ?? '') === 'Cerrado') {
                $motivoNoDisponible = 'El periodo escolar está cerrado. No se puede iniciar el pase de lista.';
            } elseif ($hoyFecha < $g['fecha_inicio']) {
                $motivoNoDisponible = 'El periodo escolar inicia el ' . $g['fecha_inicio'] . '. Aún no se puede pasar asistencia.';
            } elseif (!$periodoPausadoGrupo && $hoyFecha > $g['fecha_fin']) {
                $motivoNoDisponible = 'El periodo escolar terminó el ' . $g['fecha_fin'] . '. No se admiten nuevos pases de lista.';
            }
            $sesionActivaId = !empty($g['id_sesion_activa']) ? (int) $g['id_sesion_activa'] : null;
          ?>
          <div class="attendance-card <?= $sesionActivaId ? 'card-active-session' : '' ?>">
            <div>
              <div class="attendance-card-header">
                <span class="teacher-data-tag teacher-data-tag-info" style="font-size: 0.76rem;"><?= htmlspecialchars((string) $g['nombre_level'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($sesionActivaId): ?>
                  <span class="teacher-class-status is-open" style="font-size: 0.74rem;">
                    <span aria-hidden="true" class="teacher-status-dot"></span>En Curso
                  </span>
                <?php else: ?>
                  <span class="teacher-data-tag teacher-data-tag-neutral" style="font-size: 0.74rem;"><?= (int) $g['total_alumnos'] ?> alumnos</span>
                <?php endif; ?>
              </div>

              <h4 class="attendance-card-title"><?= htmlspecialchars((string) $g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></h4>
              <p class="attendance-card-period"><?= htmlspecialchars((string) $g['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></p>

              <div class="attendance-card-schedule">
                <div style="font-weight: 700; color: var(--text-color); margin-bottom: 0.25rem;">
                  🕒 <?= !empty($g['dias_semana']) ? htmlspecialchars((string) $g['dias_semana'], ENT_QUOTES, 'UTF-8') : 'Días no especificados' ?>
                </div>
                <div style="color: var(--text-muted); font-size: 0.8rem;">
                  <?php if (!empty($g['hora_inicio']) && !empty($g['hora_fin'])): ?>
                    Horario: <?= htmlspecialchars(substr((string) $g['hora_inicio'], 0, 5) . ' a ' . substr((string) $g['hora_fin'], 0, 5) . ' hrs', ENT_QUOTES, 'UTF-8') ?>
                  <?php else: ?>
                    Horario libre / por acordar
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <div class="attendance-card-actions">
              <?php if ($motivoNoDisponible !== null): ?>
                <p class="teacher-class-unavailable" role="status" style="margin: 0; font-size: 0.8rem;"><?= htmlspecialchars($motivoNoDisponible, ENT_QUOTES, 'UTF-8') ?></p>
              <?php elseif ($sesionActivaId): ?>
                <!-- Sesión ya iniciada: Opciones directas -->
                <div class="attendance-btn-group">
                  <a href="../clases/Sesion.php?id=<?= $sesionActivaId ?>&modo=qr" class="btn-mode-qr" title="Continuar tomando asistencia con escáner QR">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    <span>Modo QR</span>
                  </a>
                  <a href="../clases/Sesion.php?id=<?= $sesionActivaId ?>&modo=manual" class="btn-mode-manual" title="Continuar pase de lista de manera manual">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                    <span>Modo Manual</span>
                  </a>
                </div>
                <button type="button" class="teacher-class-finish" data-finish-id="<?= $sesionActivaId ?>" data-group-name="<?= htmlspecialchars((string) $g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>" style="width: 100%; min-height: 38px; font-size: 0.82rem; margin-top: 0.35rem;">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="5" width="14" height="14" rx="2"></rect></svg>
                  <span>Finalizar Pase de Lista</span>
                </button>
              <?php else: ?>
                <!-- Iniciar nueva sesión con selector de modalidad -->
                <form action="../clases/CrudClases.php" method="post" style="margin: 0;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="accion" value="crear">
                  <input type="hidden" name="id_asignacion" value="<?= (int) $g['id_asignacion_docente'] ?>">
                  <input type="hidden" name="retorno" value="../grupos/Index.php?tab=asistencia">
                  <div class="attendance-btn-group">
                    <button type="submit" name="modo" value="qr" class="btn-mode-qr" title="Iniciar clase con lectura de códigos QR">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                      <span>Tomar con QR</span>
                    </button>
                    <button type="submit" name="modo" value="manual" class="btn-mode-manual" title="Iniciar clase con pase de lista manual">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                      <span>Tomar Manual</span>
                    </button>
                  </div>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Modal para Confirmar Cierre de Clase -->
<dialog class="teacher-class-dialog" id="finalizarClaseDialog" aria-labelledby="finalizarClaseTitulo" aria-describedby="finalizarClaseDescripcion">
  <form action="../clases/CrudClases.php" method="post" id="finalizarClaseForm">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="accion" value="finalizar">
    <input type="hidden" name="id_sesion" id="finalizarClaseId">
    <input type="hidden" name="retorno" value="../grupos/Index.php?tab=asistencia">
    <h3 id="finalizarClaseTitulo">Finalizar Pase de Lista</h3>
    <p id="finalizarClaseDescripcion">¿Finalizar el pase de lista del grupo <strong id="finalizarClaseGrupo"></strong>? Los alumnos que no tengan registro quedarán asentados como <strong>Falta</strong>.</p>
    <div class="teacher-class-dialog-actions">
      <button type="button" id="cancelarFinClase" class="teacher-secondary-link">Cancelar</button>
      <button type="submit" class="teacher-class-confirm">Finalizar clase</button>
    </div>
  </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // Manejo accesible e interactivo de Pestañas
  const tabGrupos = document.getElementById('tabNavGrupos');
  const tabAsistencia = document.getElementById('tabNavAsistencia');
  const panelGrupos = document.getElementById('panelDirectorioGrupos');
  const panelAsistencia = document.getElementById('panelPasarAsistencia');

  function activarTab(tab) {
    if (tab === 'asistencia') {
      tabAsistencia.classList.add('active');
      tabAsistencia.setAttribute('aria-selected', 'true');
      tabGrupos.classList.remove('active');
      tabGrupos.setAttribute('aria-selected', 'false');
      panelAsistencia.style.display = '';
      panelGrupos.style.display = 'none';
      history.replaceState(null, '', 'Index.php?tab=asistencia');
    } else {
      tabGrupos.classList.add('active');
      tabGrupos.setAttribute('aria-selected', 'true');
      tabAsistencia.classList.remove('active');
      tabAsistencia.setAttribute('aria-selected', 'false');
      panelGrupos.style.display = '';
      panelAsistencia.style.display = 'none';
      history.replaceState(null, '', 'Index.php?tab=grupos');
    }
  }

  if (tabGrupos && tabAsistencia) {
    tabGrupos.addEventListener('click', () => activarTab('grupos'));
    tabAsistencia.addEventListener('click', () => activarTab('asistencia'));
  }

  document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href*="tab=asistencia"]');
    if (link && window.location.pathname.includes('/grupos/Index.php')) {
      e.preventDefault();
      activarTab('asistencia');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  });

  // Dialog de Finalizar Clase
  const dialog = document.getElementById('finalizarClaseDialog');
  const form = document.getElementById('finalizarClaseForm');
  const idInput = document.getElementById('finalizarClaseId');
  const grupoText = document.getElementById('finalizarClaseGrupo');
  const cancelar = document.getElementById('cancelarFinClase');

  if (dialog && form && idInput && grupoText && cancelar) {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-finish-id]');
      if (!btn) return;
      idInput.value = btn.dataset.finishId || '';
      grupoText.textContent = btn.dataset.groupName || '';
      dialog.showModal();
      cancelar.focus();
    });
    cancelar.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => {
      if (e.target === dialog) dialog.close();
    });
    form.addEventListener('submit', () => {
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;
    });
  }
});
</script>
<?php require __DIR__ . '/../Pie.php'; ?>
