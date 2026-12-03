<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../ConsultasDocente.php';
require_once __DIR__ . '/ConsultasClases.php';

$seccionActiva = 'asistencia';
$tituloPagina = 'Pasar Asistencia';
$subtituloPagina = 'Selecciona un grupo para iniciar o continuar el pase de lista';
$migasDocente = [['texto' => 'Pasar Asistencia']];
$numeroDocente = (string) $usuarioSesion['numero_docente'];

// Obtener grupos asignados activos del docente con su información de horario
$grupos = gruposDisponiblesParaClase($pdo, $numeroDocente);
$hoyClases = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');

// Parámetros para el historial de sesiones
$busqueda = normalizarTextoDocente(is_string($_GET['busqueda'] ?? null) ? $_GET['busqueda'] : '', 80);
$estado = is_string($_GET['estado'] ?? null) ? $_GET['estado'] : '';
$estado = in_array($estado, ['', 'Iniciada', 'Finalizada'], true) ? $estado : '';
$total = contarClasesDocente($pdo, $numeroDocente, $busqueda, $estado);
$paginacion = calcularParametrosPaginacion($total, max(1, normalizarIdDocente($_GET['pagina'] ?? 1)), 5);
$clases = obtenerClasesDocente($pdo, $numeroDocente, $busqueda, $estado, $paginacion['por_pagina'], $paginacion['desplazamiento']);
$filtrosUrl = array_filter(['busqueda' => $busqueda, 'estado' => $estado], static fn($valor) => $valor !== '');

if (empty($_SESSION['csrf_clases_docente'])) {
    $_SESSION['csrf_clases_docente'] = bin2hex(random_bytes(32));
}
$csrf = (string) $_SESSION['csrf_clases_docente'];
$cssModuloDocente = __DIR__ . '/../../assets/css/docente/clases.css';

require __DIR__ . '/../Cabecera.php';
?>
<div class="teacher-classes-page">
  <?= renderizarContenedorNotificaciones() ?>

  <!-- 1. Tarjetas de Grupos Asignados con Horario Oficial -->
  <section class="teacher-list-card" aria-labelledby="gruposAsignadosTitulo">
    <div class="teacher-list-header">
      <div>
        <h3 id="gruposAsignadosTitulo">Mis Grupos Asignados</h3>
        <p>Consulta tus grupos asignados y la disponibilidad para registrar asistencia</p>
      </div>
    </div>

    <?php if ($grupos === []): ?>
      <div class="teacher-empty-state">
        <strong>No tienes grupos asignados activos en este momento.</strong>
        <p>Comprueba con la Coordinación que tengas una asignación activa.</p>
      </div>
    <?php else: ?>
      <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1rem; padding: 1.25rem;">
        <?php foreach ($grupos as $g): ?>
          <?php
            $motivoNoDisponible = null;
            $periodoPausado = ($g['estado_periodo'] ?? '') === 'Pausado';
            if (($g['estado_periodo'] ?? '') === 'Cerrado') {
                $motivoNoDisponible = 'El periodo escolar está cerrado. No se puede iniciar el pase de lista.';
            } elseif ($hoyClases < $g['fecha_inicio']) {
                $motivoNoDisponible = 'El periodo escolar inicia el ' . $g['fecha_inicio'] . '. Todavía no se puede pasar asistencia.';
            } elseif (!$periodoPausado && $hoyClases > $g['fecha_fin']) {
                $motivoNoDisponible = 'El periodo escolar terminó el ' . $g['fecha_fin'] . '. Ya no se puede iniciar el pase de lista.';
            }
          ?>
          <div style="border: 1px solid var(--border-color); border-radius: 14px; background: var(--bg-card); padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; box-shadow: var(--shadow-sm); transition: transform 0.2s, box-shadow 0.2s;">
            <div>
              <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                <span class="section-title-tag" style="margin: 0; font-size: 0.75rem;"><?= htmlspecialchars((string) $g['nombre_level'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (!empty($g['id_sesion_activa'])): ?>
                  <span class="teacher-class-status is-open" style="font-size: 0.75rem;">
                    <span aria-hidden="true" class="teacher-status-dot"></span>En Curso
                  </span>
                <?php endif; ?>
              </div>

              <h4 style="margin: 0.2rem 0; font-size: 1.2rem; font-weight: 800; color: var(--text-main);">
                <?= htmlspecialchars((string) $g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
              </h4>

              <p style="margin: 0 0 0.75rem 0; font-size: 0.85rem; color: var(--text-muted);">
                <?= htmlspecialchars((string) $g['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?>
              </p>

              <!-- Horario Oficial Asignado -->
              <div style="background: var(--bg-body); border: 1px solid var(--border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem; margin-bottom: 1rem; font-size: 0.85rem;">
                <div style="font-weight: 700; color: var(--text-main); margin-bottom: 0.2rem;">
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

              <div style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 1rem;">
                👥 <strong><?= (int) $g['total_alumnos'] ?></strong> alumnos inscritos
              </div>
            </div>

            <div>
              <?php if ($motivoNoDisponible !== null): ?>
                <p class="teacher-class-unavailable" role="status"><?= htmlspecialchars($motivoNoDisponible, ENT_QUOTES, 'UTF-8') ?></p>
              <?php endif; ?>
              <?php if (!empty($g['id_sesion_activa'])): ?>
                <a href="Sesion.php?id=<?= (int) $g['id_sesion_activa'] ?>" class="teacher-primary-button" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; width: 100%; text-decoration: none; padding: 0.7rem; box-sizing: border-box;">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
                  <?= $motivoNoDisponible === null ? 'Continuar Pase de Lista' : 'Ver sesión iniciada' ?>
                </a>
              <?php elseif ($motivoNoDisponible === null): ?>
                <form action="CrudClases.php" method="post" style="margin: 0;">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="accion" value="crear">
                  <input type="hidden" name="id_asignacion" value="<?= (int) $g['id_asignacion_docente'] ?>">
                  <button type="submit" class="teacher-primary-button" style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; width: 100%; padding: 0.7rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    Iniciar Pase de Lista
                  </button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- 2. Filtros e Historial de Sesiones Anteriores -->
  <section class="teacher-filter-card filter-toolbar" aria-label="Filtros de sesiones">
    <form action="Index.php" method="get" class="teacher-classes-filter-form" data-validar-form>
      <label class="teacher-search-field">
        <span class="sr-only">Buscar grupo, nivel o periodo</span>
        <input type="search" name="busqueda" maxlength="80" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar sesión por grupo, nivel o periodo">
      </label>
      <label for="estadoClases">Estado</label>
      <select id="estadoClases" name="estado">
        <option value="">Todas las sesiones</option>
        <option value="Iniciada" <?= $estado === 'Iniciada' ? 'selected' : '' ?>>En curso (Iniciadas)</option>
        <option value="Finalizada" <?= $estado === 'Finalizada' ? 'selected' : '' ?>>Finalizadas</option>
      </select>
      <button type="submit" class="teacher-secondary-link">Buscar</button>
      <a href="Index.php" class="teacher-secondary-link">Limpiar</a>
    </form>
  </section>

  <section class="teacher-list-card" aria-labelledby="historialSesionesTitulo">
    <div class="teacher-list-header">
      <div>
        <h3 id="historialSesionesTitulo">Historial de Sesiones Registradas</h3>
        <p><?= number_format($total) ?> sesión<?= $total === 1 ? '' : 'es' ?> encontrada<?= $total === 1 ? '' : 's' ?></p>
      </div>
    </div>
    <?php if ($clases === []): ?>
      <div class="teacher-empty-state">
        <strong>No hay sesiones registradas en el historial.</strong>
        <p>Inicia el pase de lista de un grupo para generar tu primer registro de asistencia.</p>
      </div>
    <?php else: ?>
      <div class="teacher-table-scroll">
        <table class="teacher-data-table teacher-classes-table">
          <thead>
            <tr>
              <th scope="col" class="teacher-number-column">#</th>
              <th scope="col">Grupo</th>
              <th scope="col">Nivel</th>
              <th scope="col">Periodo</th>
              <th scope="col">Inicio</th>
              <th scope="col">Fin</th>
              <th scope="col">Estado</th>
              <th scope="col" class="teacher-actions-column">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($clases as $indice => $clase): ?>
            <?php
              $esClaseEditable = ($clase['estado'] === 'Iniciada') && (($clase['estado_periodo'] ?? 'Activo') !== 'Cerrado');
              $tabHistClase = (($clase['estado_periodo'] ?? 'Activo') === 'Cerrado') ? 'general' : 'clases';
              $urlVerClase = $esClaseEditable
                  ? 'Sesion.php?id=' . (int) $clase['id_sesion']
                  : '../historial/DetalleSesion.php?id=' . (int) $clase['id_sesion'] . '&tab=' . $tabHistClase;
            ?>
            <tr>
              <td class="teacher-row-number"><?= $paginacion['desplazamiento'] + $indice + 1 ?></td>
              <td><strong><?= htmlspecialchars((string) $clase['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></strong></td>
              <td><?= htmlspecialchars((string) $clase['nombre_level'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) $clase['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) $clase['fecha_hora_inicio'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= $clase['fecha_hora_fin'] === null ? '—' : htmlspecialchars((string) $clase['fecha_hora_fin'], ENT_QUOTES, 'UTF-8') ?></td>
              <td>
                <span class="teacher-class-status <?= $esClaseEditable ? 'is-open' : 'is-closed' ?>">
                  <span aria-hidden="true" class="teacher-status-dot"></span><?= htmlspecialchars($esClaseEditable ? (string) $clase['estado'] : ($clase['estado'] === 'Iniciada' ? 'Cerrada' : (string) $clase['estado']), ENT_QUOTES, 'UTF-8') ?>
                </span>
              </td>
              <td class="teacher-actions-column">
                <a class="teacher-table-action" href="<?= htmlspecialchars($urlVerClase, ENT_QUOTES, 'UTF-8') ?>">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
                  <?= $esClaseEditable ? 'Pasar lista' : 'Ver' ?>
                </a>
                <?php if ($esClaseEditable): ?>
                  <button type="button" class="teacher-class-finish" data-finish-id="<?= (int) $clase['id_sesion'] ?>" data-group-name="<?= htmlspecialchars((string) $clase['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="5" width="14" height="14" rx="2"></rect></svg>
                    Finalizar
                  </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="table-footer" style="padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; border-top: 1px solid var(--border-color);">
        <div class="table-footer-info" style="font-size: 0.88rem; color: var(--text-muted);">
          <?php if ($total > 0): ?>
            Mostrando <strong><?= $paginacion['desplazamiento'] + 1 ?>–<?= $paginacion['desplazamiento'] + count($clases) ?></strong> de <?= $total ?> clases
          <?php else: ?>
            Mostrando <strong>0</strong> de 0 clases
          <?php endif; ?>
        </div>
        <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], $filtrosUrl) ?>
        <span style="font-size: 0.82rem; color: var(--text-muted);">ASISTENCIA QR &bull; Clases Docente</span>
      </div>
    <?php endif; ?>
  </section>
</div>

<!-- Modal para Confirmar Cierre de Clase -->
<dialog class="teacher-class-dialog" id="finalizarClaseDialog" aria-labelledby="finalizarClaseTitulo" aria-describedby="finalizarClaseDescripcion">
  <form action="CrudClases.php" method="post" id="finalizarClaseForm">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="accion" value="finalizar">
    <input type="hidden" name="id_sesion" id="finalizarClaseId">
    <h3 id="finalizarClaseTitulo">Finalizar Pase de Lista</h3>
    <p id="finalizarClaseDescripcion">¿Deseas finalizar la sesión de clase del grupo <strong id="finalizarClaseGrupo"></strong>? Todos los alumnos inscritos que no tengan registro quedarán marcados automáticamente con <strong>Falta</strong>.</p>
    <div class="teacher-class-dialog-actions">
      <button type="button" id="cancelarFinClase" class="teacher-secondary-link">Cancelar</button>
      <button type="submit" class="teacher-class-confirm">Finalizar y Guardar Faltas</button>
    </div>
  </form>
</dialog>
<script src="../../assets/js/docente/clases.js?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../../assets/js/docente/clases.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php require __DIR__ . '/../Pie.php'; ?>
