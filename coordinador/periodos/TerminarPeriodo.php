<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: TerminarPeriodo.php
 * Responsabilidad: Modal interactivo y controlador POST/PRG para seleccionar y terminar definitivamente
 *                  uno o varios periodos escolares (Activos o Pausados), limpiando asignaciones de docentes
 *                  y finalizando asignaciones de alumnos sin perder su historial.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasPeriodos.php';
require_once __DIR__ . '/CrudPeriodos.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $params = ['tab' => 'activos'];
    $busq = trim((string) ($_POST['busqueda_actual'] ?? ''));
    $est = trim((string) ($_POST['estado_actual'] ?? ''));
    if ($busq !== '') {
        $params['busqueda'] = $busq;
    }
    if (in_array($est, ['vigentes', 'Activo', 'Pausado', 'Cerrado'], true)) {
        $params['estado'] = $est;
    }
    $urlRetorno = 'Index.php' . (!empty($params) ? '?' . http_build_query($params) : '');

    $resTerminar = procesarTerminarPeriodos($pdo);
    if ($resTerminar['exito']) {
        $nombres = $resTerminar['nombres_terminados'] ?? [];
        if (count($nombres) === 1) {
            notificarDesactivacionExitosa('el periodo escolar', $nombres[0] . ' (asignaciones de docentes y alumnos concluidas conservando historial)');
        } else {
            notificarDesactivacionExitosa('los periodos escolares', implode(', ', $nombres) . ' (asignaciones concluidas conservando historial)');
        }
    } else {
        notificarError($resTerminar['mensaje'] ?? 'Error al intentar terminar los periodos seleccionados.');
    }
    redirigirPRG($urlRetorno);
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    redirigirPRG('Index.php');
}

$csrfToken = $csrfToken ?? obtenerCsrfTokenPeriodos();
$busqueda = $busqueda ?? '';
$filtroEstado = $filtroEstado ?? 'vigentes';
$periodosTerminables = $periodosTerminables ?? obtenerPeriodosParaTerminar($pdo);
?>
<!-- ==========================================================================
     MODAL: Terminar Periodo(s) Escolar(es)
     ========================================================================== -->
<div class="modal-overlay" id="modalTerminarPeriodo" role="dialog" aria-modal="true" aria-labelledby="tituloModalTerminarPeriodo" aria-hidden="true">
  <div class="modal-card modal-card-wide">
    <div class="modal-header">
      <h3 id="tituloModalTerminarPeriodo">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="color: #dc2626;" aria-hidden="true">
          <rect x="3" y="3" width="18" height="18" rx="4" ry="4"></rect>
          <rect x="9" y="9" width="6" height="6" fill="currentColor"></rect>
        </svg>
        Terminar Periodo Escolar
      </h3>
      <button type="button" class="modal-close-btn" id="btnCerrarTerminarPeriodo" aria-label="Cerrar ventana">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <form method="POST" action="TerminarPeriodo.php" id="formTerminarPeriodo" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="estado_actual" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">

      <div class="modal-body">
        <div class="cle-danger-banner">
          <strong>Acción de cierre definitivo con resguardo de historial:</strong>
          Al terminar los periodos seleccionados:
          <ul>
            <li>Se <strong>limpian las asignaciones activas de los docentes</strong> liberándolos para nuevos ciclos, <strong>conservando intacto su historial</strong> de grupos y clases impartidas.</li>
            <li>Se <strong>concluyen las asignaciones de los alumnos</strong> liberándolos para inscribirse al siguiente nivel, <strong>guardando todo su historial</strong> de asistencias y reportes.</li>
            <li>Los periodos pasan a estado <strong>Cerrado</strong> dentro del módulo de <strong>Historial</strong>.</li>
          </ul>
        </div>

        <div id="terminarPeriodoErrorGeneral" class="cle-inline-error" style="display: none;" role="alert"></div>

        <?php if (empty($periodosTerminables)): ?>
          <div class="cle-empty-box">
            No existen periodos en estado <strong>Activo</strong> o <strong>Pausado</strong> disponibles para terminar en este momento.
          </div>
        <?php else: ?>
          <div class="cle-terminate-list">
            <?php foreach ($periodosTerminables as $pt):
              $idPt = (int) $pt['id_periodo'];
              $docActivos = (int) ($pt['total_docentes_activos'] ?? $pt['total_docentes'] ?? 0);
              $aluActivos = (int) ($pt['total_alumnos_activos'] ?? 0);
              $sesAbiertas = (int) ($pt['sesiones_iniciadas'] ?? 0);
              $bloqueadoPorSesiones = ($sesAbiertas > 0);
            ?>
              <label class="cle-terminate-item <?= $bloqueadoPorSesiones ? 'has-open-sessions' : '' ?>" for="chk_terminar_<?= $idPt ?>">
                <input type="checkbox"
                       class="cle-terminate-checkbox"
                       id="chk_terminar_<?= $idPt ?>"
                       name="periodos_terminar[]"
                       value="<?= $idPt ?>"
                       <?= $bloqueadoPorSesiones ? 'disabled' : '' ?>>
                <div class="cle-terminate-info">
                  <div class="cle-terminate-top">
                    <strong><?= htmlspecialchars((string) $pt['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <span class="status-badge <?= strtolower((string) $pt['estado']) ?>">
                      <span class="status-dot"></span>
                      <?= htmlspecialchars((string) $pt['estado'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </div>

                  <div class="cle-terminate-meta">
                    <span>Vigencia: <?= htmlspecialchars((string) $pt['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?> &rarr; <?= htmlspecialchars((string) $pt['fecha_fin'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span>&bull;</span>
                    <span><strong><?= $docActivos ?></strong> Docente(s) activos</span>
                    <span>&bull;</span>
                    <span><strong><?= $aluActivos ?></strong> Alumno(s) activos</span>
                  </div>

                  <?php if (!empty($pt['niveles_vinculados'])): ?>
                    <div class="cle-levels-preview" style="margin-top: 0.35rem;">
                      <?php foreach ($pt['niveles_vinculados'] as $nv): ?>
                        <span class="cle-level-chip">
                          <strong><?= htmlspecialchars($nv['nombre_level'], ENT_QUOTES, 'UTF-8') ?></strong>
                          <?php if (!empty($nv['semestre_romano'])): ?>
                            <small>Sem. <?= htmlspecialchars($nv['semestre_romano'], ENT_QUOTES, 'UTF-8') ?></small>
                          <?php endif; ?>
                        </span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>

                  <?php if ($bloqueadoPorSesiones): ?>
                    <div class="cle-open-session-warning">
                      ⚠️ Tiene <?= $sesAbiertas ?> sesión(es) de pase de lista en curso sin finalizar. El docente debe terminar su pase de lista antes de cerrar este periodo.
                    </div>
                  <?php endif; ?>
                </div>
              </label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" id="btnCancelarTerminarPeriodo">Cancelar</button>
        <?php if (!empty($periodosTerminables)): ?>
          <button type="submit" class="btn-danger" id="btnConfirmarTerminarPeriodo">
            Sí, Terminar Periodo(s)
          </button>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>
