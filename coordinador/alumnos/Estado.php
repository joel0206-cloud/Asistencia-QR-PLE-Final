<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: Estado.php
 * Responsabilidad: Vista del modal de confirmación y controlador del cambio de estado (activar / desactivar) de alumnos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';

// Si la petición es POST, procesar el cambio de estado y redirigir
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $resultado = procesarToggleEstadoAlumno($pdo);
    if ($resultado['exito']) {
        if (($resultado['accion'] ?? '') === 'activar') {
            notificarActivacionExitosa('el alumno', $resultado['nombre'] ?? '');
        } else {
            notificarDesactivacionExitosa('el alumno', $resultado['nombre'] ?? '');
        }
    } else {
        notificarError($resultado['mensaje'] ?? 'Error al cambiar el estado del alumno.');
    }
    redirigirPRG('Index.php');
}

// Si se accede directamente por GET en el navegador, redirigir al listado principal
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    redirigirPRG('Index.php');
}

// Variables necesarias para renderizar la interfaz modal
$tokenCsrf = $tokenCsrf ?? obtenerCsrfTokenAlumnos();
?>
<!-- ============================================================== -->
<!-- MODAL: CONFIRMAR ACTIVACIÓN / DESACTIVACIÓN                    -->
<!-- ============================================================== -->
<div class="modal-alumnos modal-backdrop" id="modalToggleEstadoAlumno" role="dialog" aria-modal="true" aria-labelledby="tituloModalToggle" aria-hidden="true">
  <div class="modal-contenido modal-content modal-sm">
    <div class="modal-cabecera modal-header">
      <h3 id="tituloModalToggle">
        <svg id="iconoModalToggleAlumno" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #dc2626;">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <span id="textoTituloModalToggleAlumno">Confirmar Cambio de Estado</span>
      </h3>
      <button type="button" class="btn-cerrar-modal modal-close-btn" data-cerrar-modal aria-label="Cerrar modal">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <form action="Estado.php" method="POST" id="formToggleEstadoAlumno">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="accion_toggle_estado_alumno" value="1">
      <input type="hidden" id="toggle_matricula" name="matricula" value="">

      <div class="modal-cuerpo modal-body">
        <p id="confirmarTextoEstadoAlumno" class="confirmar-pregunta">
          ¿Está seguro de que desea cambiar el estado de este alumno?
        </p>
        <div class="confirmar-detalle-box warning-info" id="confirmarDetalleBoxAlumno">
          <p id="confirmarDetalleTextoAlumno" class="confirmar-detalle-texto"></p>
        </div>
      </div>

      <div class="modal-pie modal-footer">
        <button type="button" class="btn-cancelar btn-secondary" data-cerrar-modal>Cancelar</button>
        <button type="submit" class="btn-danger" id="btnSubmitToggle">Confirmar</button>
      </div>
    </form>
  </div>
</div>
