<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: Estado.php
 * Responsabilidad: Vista del modal de confirmación y controlador POST/PRG para Pausar o Reanudar
 *                  un periodo escolar activo/pausado desde la columna de acciones.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasPeriodos.php';
require_once __DIR__ . '/CrudPeriodos.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $params = [];
    $busq = trim((string) ($_POST['busqueda_actual'] ?? ''));
    $est = trim((string) ($_POST['estado_actual'] ?? ''));
    if ($busq !== '') {
        $params['busqueda'] = $busq;
    }
    if (in_array($est, ['vigentes', 'Activo', 'Pausado', 'Cerrado'], true)) {
        $params['estado'] = $est;
    }
    $urlRetorno = 'Index.php' . (!empty($params) ? '?' . http_build_query($params) : '');

    $resToggle = procesarPausarReanudarPeriodo($pdo);
    if ($resToggle['exito']) {
        if ($resToggle['accion'] === 'reanudar') {
            // Verde (toast-success): Reanudación / Activación
            notificarActivacionExitosa('el periodo escolar', $resToggle['nombre'] ?? '');
        } else {
            // Amarillo (toast-warning): Actualización a estado Pausado
            notificarActualizacionExitosa('a estado Pausado el periodo escolar', $resToggle['nombre'] ?? '');
        }
    } else {
        notificarError($resToggle['mensaje'] ?? 'Error al cambiar el estado del periodo escolar.');
    }
    redirigirPRG($urlRetorno);
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    redirigirPRG('Index.php');
}

$csrfToken = $csrfToken ?? obtenerCsrfTokenPeriodos();
$busqueda = $busqueda ?? '';
$filtroEstado = $filtroEstado ?? 'vigentes';
?>
<!-- ==========================================================================
     Modal Accesible: Confirmar Pausar / Reanudar Periodo Escolar
     ========================================================================== -->
<div class="modal-backdrop" id="modalToggleEstadoPeriodo" role="dialog" aria-modal="true" aria-labelledby="tituloModalToggle" aria-hidden="true">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="tituloModalToggle">
        <span id="toggleEstadoIconWrap" style="display: inline-flex; align-items: center; color: #d97706;" aria-hidden="true">
          <svg id="toggleEstadoIconPause" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="10" y1="9" x2="10" y2="15"></line>
            <line x1="14" y1="9" x2="14" y2="15"></line>
          </svg>
          <svg id="toggleEstadoIconResume" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" style="display: none;">
            <path d="M7 5.5v13a1 1 0 0 0 1.53.85l10.5-6.5a1 1 0 0 0 0-1.7l-10.5-6.5A1 1 0 0 0 7 5.5z"></path>
          </svg>
        </span>
        <span id="tituloModalToggleTexto">Pausar Periodo Escolar</span>
      </h3>
      <button type="button" class="modal-close-btn" id="btnCerrarTogglePeriodo" data-close-modal aria-label="Cerrar ventana">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <form method="POST" action="Estado.php" id="formConfirmarEstadoPeriodo">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="accion_toggle_estado" value="1">
      <input type="hidden" id="toggle_id_periodo" name="id_periodo" value="">
      <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="estado_actual" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">

      <div class="modal-body">
        <p id="togglePeriodoMensaje" class="confirmar-pregunta">
          ¿Desea pausar temporalmente el periodo escolar <strong id="togglePeriodoNombre"></strong>?
        </p>

        <div class="confirmar-detalle-box warning-info" id="toggleInfoAsignaciones">
          <p id="toggleInfoAsignacionesTexto" class="confirmar-detalle-texto"></p>
        </div>

        <div id="toggleNotaInstitucional" class="confirmar-detalle-box" style="margin-top: 0.85rem; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 0.75rem 0.9rem; border-radius: 8px; font-size: 0.86rem; line-height: 1.45;">
          <strong>¿Qué implica pausar el periodo?</strong> Se pospone su finalización permitiendo que <strong>docentes y alumnos actuales continúen y terminen sus actividades</strong> (pases de lista y escaneo QR sin bloqueo por fecha límite), mientras se detienen nuevas altas de inscripción hasta que decida reanudarlo o terminarlo definitivamente.
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" id="btnCancelarTogglePeriodo" data-close-modal>Cancelar</button>
        <button type="submit" class="btn-warning-solid" id="btnConfirmarToggle">Pausar Periodo</button>
      </div>
    </form>
  </div>
</div>
