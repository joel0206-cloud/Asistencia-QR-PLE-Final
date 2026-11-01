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
<div class="modal-alumnos" id="modalToggleEstadoAlumno" role="dialog" aria-modal="true" aria-labelledby="tituloModalToggle" aria-hidden="true">
  <div class="modal-contenido modal-sm">
    <div class="modal-cabecera">
      <h3 id="tituloModalToggle">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #dc2626;">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        Confirmar Cambio de Estado
      </h3>
      <button type="button" class="btn-cerrar-modal" data-cerrar-modal aria-label="Cerrar modal">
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

      <div class="modal-cuerpo">
        <p style="font-size: 0.95rem; line-height: 1.5; color: var(--text-main);">¿Está seguro de que desea <strong id="toggle_accion_texto">cambiar el estado</strong> del alumno?</p>
        <div class="info-alumno-box">
          <p><strong>Matrícula:</strong> <span id="toggle_matricula_texto">--</span></p>
          <p><strong>Nombre:</strong> <span id="toggle_nombre_texto">--</span></p>
        </div>
        <div class="alerta-toggle" id="toggle_advertencia_box"></div>
      </div>

      <div class="modal-pie">
        <button type="button" class="btn-cancelar" data-cerrar-modal>Cancelar</button>
        <button type="submit" class="btn-danger" id="btnSubmitToggle">Confirmar</button>
      </div>
    </form>
  </div>
</div>
