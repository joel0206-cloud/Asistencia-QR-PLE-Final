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
     Modal Accesible: Confirmar Término Definitivo de Periodo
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
        <span id="tituloModalToggleTexto">Terminar Periodo Escolar</span>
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
          ¿Está seguro de que desea terminar definitivamente el periodo escolar <strong id="togglePeriodoNombre"></strong>?
        </p>

        <!-- Advertencia Institucional de Cierre Definitivo -->
        <div class="confirmar-detalle-box warning-info" id="toggleInfoAsignaciones">
          <p id="toggleInfoAsignacionesTexto" class="confirmar-detalle-texto"></p>
        </div>

        <div class="confirmar-detalle-box" style="margin-top: 0.85rem; background: #fef2f2; border: 1px solid #fee2e2; color: #991b1b; padding: 0.75rem 0.9rem; border-radius: 6px; font-size: 0.86rem; line-height: 1.4;">
          <strong>Nota institucional:</strong> Esta acción es definitiva. Al terminar el periodo, los alumnos inscritos quedan liberados para inscribirse a nuevos niveles/grupos en el siguiente ciclo, los grupos y asignaciones concluyen y todo el registro se archiva en el <strong>Historial</strong> para su consulta permanente.
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" id="btnCancelarTogglePeriodo" data-close-modal>Cancelar</button>
        <button type="submit" class="btn-danger" id="btnConfirmarToggle">Sí, Terminar Periodo</button>
      </div>
    </form>
  </div>
</div>
