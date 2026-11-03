<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: Baja.php
 * Responsabilidad: Vista del modal de confirmación y controlador para la baja de alumnos inactivos (desvinculación de grupos).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';

// Si la petición es POST, procesar la baja del alumno y redirigir
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $resultado = procesarBajaAlumnoCatalogo($pdo);
    if ($resultado['exito']) {
        notificarDesactivacionExitosa('la baja del alumno', $resultado['nombre'] ?? '');
    } else {
        notificarError($resultado['mensaje'] ?? 'Error al procesar la baja del alumno.');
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
<!-- MODAL: CONFIRMAR BAJA DE ALUMNO                                -->
<!-- ============================================================== -->
<div class="modal-alumnos modal-backdrop" id="modalBajaAlumno" role="dialog" aria-modal="true" aria-labelledby="tituloModalBajaAlumno" aria-hidden="true">
  <div class="modal-contenido modal-content modal-sm">
    <div class="modal-cabecera modal-header">
      <h3 id="tituloModalBajaAlumno">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: #dc2626;" aria-hidden="true">
          <path d="M3 6h18"></path>
          <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"></path>
          <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
        </svg>
        <span>Confirmar Baja de Alumno</span>
      </h3>
      <button type="button" class="btn-cerrar-modal modal-close-btn" data-cerrar-modal aria-label="Cerrar modal">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <form action="Baja.php" method="POST" id="formBajaAlumno">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="accion_baja_alumno" value="1">
      <input type="hidden" id="baja_matricula" name="matricula" value="">

      <div class="modal-cuerpo modal-body">
        <p id="confirmarTextoBajaAlumno" class="confirmar-pregunta">
          ¿Está seguro de que desea dar de baja a este alumno?
        </p>
        <div class="confirmar-detalle-box warning-info" id="confirmarDetalleBoxBaja">
          <p id="confirmarDetalleTextoBaja" class="confirmar-detalle-texto">
            Si da de baja a este alumno, será desvinculado de su grupo actual de inglés y tendrá que volver a reinscribirlo posteriormente en el módulo de Asignaciones para que vuelva a integrarse. Todo su historial de asistencias se conservará intacto.
          </p>
        </div>
      </div>

      <div class="modal-pie modal-footer">
        <button type="button" class="btn-cancelar btn-secondary" data-cerrar-modal>Cancelar</button>
        <button type="submit" class="btn-danger" id="btnSubmitBaja">Sí, Dar de Baja</button>
      </div>
    </form>
  </div>
</div>

