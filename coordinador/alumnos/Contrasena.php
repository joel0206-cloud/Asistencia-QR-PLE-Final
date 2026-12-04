<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: Contrasena.php
 * Responsabilidad: Modal y controlador POST/PRG para visualizar la contraseña registrada del alumno (si existe)
 *                  o asignar/restablecer una nueva contraseña (incluyendo provisional 123456789).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $params = [];
    foreach (['busqueda_actual' => 'busqueda', 'carrera_actual' => 'carrera', 'grupo_ingles_actual' => 'grupo_ingles', 'inscripcion_actual' => 'inscripcion', 'estado_actual' => 'estado'] as $postKey => $getKey) {
        $val = trim((string) ($_POST[$postKey] ?? ''));
        if ($val !== '') {
            $params[$getKey] = $val;
        }
    }
    $urlRetorno = 'Index.php' . (!empty($params) ? '?' . http_build_query($params) : '');

    $resPass = procesarCambioContrasenaAlumno($pdo);
    if ($resPass['exito']) {
        notificarActualizacionExitosa('la contraseña de', $resPass['nombre'] . ' (' . $resPass['matricula'] . ')');
    } else {
        notificarError($resPass['mensaje'] ?? 'No fue posible actualizar la contraseña del alumno.');
    }

    redirigirPRG($urlRetorno);
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    redirigirPRG('Index.php');
}

$csrfToken = $csrfToken ?? obtenerCsrfTokenAlumnos();
$busqueda = $busqueda ?? '';
$filtroCarrera = $filtroCarrera ?? '';
$filtroGrupoIngles = $filtroGrupoIngles ?? '';
$filtroInscripcion = $filtroInscripcion ?? '';
$filtroEstado = $filtroEstado ?? '';
?>
<!-- ==========================================================================
     MODAL: Gestionar Contraseña del Alumno
     ========================================================================== -->
<div class="modal-overlay" id="modalContrasenaAlumno" role="dialog" aria-modal="true" aria-labelledby="tituloModalContrasenaAlumno" aria-hidden="true">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="tituloModalContrasenaAlumno">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);" aria-hidden="true">
          <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
        </svg>
        Gestionar Contraseña del Alumno
      </h3>
      <button type="button" class="modal-close-btn" id="btnCerrarContrasenaAlumno" aria-label="Cerrar ventana">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <form method="POST" action="Contrasena.php" id="formContrasenaAlumno" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" id="pass_matricula_alumno" name="matricula" value="">
      <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="carrera_actual" value="<?= htmlspecialchars($filtroCarrera, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="grupo_ingles_actual" value="<?= htmlspecialchars($filtroGrupoIngles, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="inscripcion_actual" value="<?= htmlspecialchars($filtroInscripcion, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="estado_actual" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">

      <div class="modal-body">
        <div class="alumno-pass-info-box">
          <div>
            <strong id="passNombreAlumnoModal" style="display: block; font-size: 0.96rem;">--</strong>
            <span id="passCorreoAlumnoModal" style="font-size: 0.82rem; color: var(--text-muted);">--</span>
          </div>
          <span id="passEstadoCuentaBadge" class="status-badge activo" style="font-size: 0.78rem;">Cuenta activada</span>
        </div>

        <div class="form-group">
          <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.35rem;">
            <label for="pass_nueva_alumno" class="form-label" style="margin-bottom: 0;">Nueva Contraseña *</label>
            <button type="button" id="btnGenerarPassProvisionalAlumno" class="btn-pass-provisional" title="Asignar contraseña provisional 123456789">
              Usar provisional (123456789)
            </button>
          </div>
          <div class="pass-input-wrap">
            <input type="password" id="pass_nueva_alumno" name="contrasena_nueva" class="form-input" minlength="6" maxlength="72" placeholder="Mínimo 6 caracteres" required autocomplete="new-password">
            <button type="button" class="btn-toggle-pass-modal js-toggle-pass-input" data-target="pass_nueva_alumno" aria-label="Ver u ocultar nueva contraseña" title="Ver u ocultar">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
            </button>
          </div>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
          <label for="pass_confirm_alumno" class="form-label">Confirmar Nueva Contraseña *</label>
          <div class="pass-input-wrap">
            <input type="password" id="pass_confirm_alumno" name="contrasena_confirmacion" class="form-input" minlength="6" maxlength="72" placeholder="Repite la nueva contraseña" required autocomplete="new-password">
            <button type="button" class="btn-toggle-pass-modal js-toggle-pass-input" data-target="pass_confirm_alumno" aria-label="Ver u ocultar confirmación" title="Ver u ocultar">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
            </button>
          </div>
          <div id="passErrorModalAlumno" class="form-hint" style="color: #ef4444; display: none; margin-top: 0.4rem;"></div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" id="btnCancelarContrasenaAlumno">Cancelar</button>
        <button type="submit" class="btn-primary-action">Guardar Contraseña</button>
      </div>
    </form>
  </div>
</div>
