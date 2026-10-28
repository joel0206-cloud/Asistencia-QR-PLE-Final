<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: Estado.php
 * Responsabilidad: Vista del modal de confirmación y controlador de cambio de estado (activar / cerrar) de periodos escolares.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasPeriodos.php';
require_once __DIR__ . '/CrudPeriodos.php';

// Si la petición es POST, procesar el cambio de estado y redirigir
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $params = [];
    $busq = trim((string) ($_POST['busqueda_actual'] ?? ''));
    $est = trim((string) ($_POST['estado_actual'] ?? ''));
    if ($busq !== '') {
        $params['busqueda'] = $busq;
    }
    if (in_array($est, ['Activo', 'Cerrado'], true)) {
        $params['estado'] = $est;
    }
    $urlRetorno = 'Index.php' . (!empty($params) ? '?' . http_build_query($params) : '');

    $resToggle = procesarToggleEstadoPeriodo($pdo);
    if ($resToggle['exito']) {
        if ($resToggle['accion'] === 'activar') {
            notificarActivacionExitosa('el periodo escolar', $resToggle['nombre'] ?? '');
        } else {
            notificarDesactivacionExitosa('el periodo escolar', $resToggle['nombre'] ?? '');
        }
    } else {
        notificarError($resToggle['mensaje'] ?? 'Error al cambiar el estado del periodo escolar.');
    }
    redirigirPRG($urlRetorno);
}

// Si se accede directamente por GET en el navegador, redirigir al listado principal
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    redirigirPRG('Index.php');
}

// Variables necesarias para renderizar la interfaz modal
$csrfToken = $csrfToken ?? obtenerCsrfTokenPeriodos();
$busqueda = $busqueda ?? '';
$filtroEstado = $filtroEstado ?? '';
?>
<!-- ==========================================================================
     Modal Accesible: Confirmar Activación / Desactivación de Periodo
     ========================================================================== -->
<div class="modal-backdrop" id="modalToggleEstadoPeriodo" role="dialog" aria-modal="true" aria-labelledby="tituloModalToggle" aria-hidden="true">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="tituloModalToggle">
        <svg id="toggleEstadoIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #dc2626;" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <span id="tituloModalToggleTexto">Confirmar Cambio de Estado</span>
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
        <p id="togglePeriodoMensaje" style="font-size: 0.95rem; line-height: 1.5; color: var(--text-main, #262626);">
          ¿Está seguro de que desea cambiar el estado del periodo escolar <strong id="togglePeriodoNombre"></strong>?
        </p>

        <!-- Advertencia de Asignaciones al Desactivar / Cerrar -->
        <div id="toggleInfoAsignaciones" style="display: none; margin-top: 0.85rem; padding: 0.75rem 1rem; border-radius: 8px; background: #eff6ff; border: 1px solid #dbeafe; font-size: 0.88rem; color: #1e40af; line-height: 1.45;">
        </div>

        <p id="toggleHintGeneral" class="form-hint" style="margin-top: 0.75rem;">
          Un periodo escolar desactivado no podrá seleccionarse para nuevas sesiones de asistencia ni asignaciones activas.
        </p>

        <!-- Checkbox de Confirmación Expresa Obligatorio solo al Reabrir / Activar -->
        <div id="contenedorConfirmarReapertura" style="display: none; margin-top: 1rem; padding: 0.85rem 1rem; border-radius: 8px; background: #fff7ed; border: 1px solid #fed7aa;">
          <label style="display: flex; align-items: flex-start; gap: 0.6rem; font-size: 0.88rem; color: #9a3412; cursor: pointer;">
            <input type="checkbox" id="checkConfirmarReapertura" name="confirmar_reapertura" value="1" style="margin-top: 0.2rem; width: 16px; height: 16px;">
            <span><strong>Confirmación expresa:</strong> Confirmo que requiero activar este periodo escolar y entiendo que se habilitará la toma y edición de asistencias para este ciclo.</span>
          </label>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" id="btnCancelarTogglePeriodo" data-close-modal>Cancelar</button>
        <button type="submit" class="btn-danger" id="btnConfirmarToggle">Sí, Desactivar Periodo</button>
      </div>
    </form>
  </div>
</div>
