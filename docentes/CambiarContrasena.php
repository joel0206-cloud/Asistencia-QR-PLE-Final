<?php
declare(strict_types=1);

/**
 * ASISTENCIA QR - Portal Docente
 * Módulo: Seguridad / Cuenta
 * Archivo: docentes/CambiarContrasena.php
 * Responsabilidad: Permitir al docente autenticado actualizar de forma segura su contraseña personal.
 */

require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/notificaciones.php';

$numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? $usuarioSesion['usuario_id'] ?? '');
if ($numeroDocente === '') {
    redirigirLogin();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $actual = (string) ($_POST['contrasena_actual'] ?? '');
    $nueva = (string) ($_POST['contrasena_nueva'] ?? '');
    $confirmacion = (string) ($_POST['contrasena_confirmacion'] ?? '');

    if ($token === '' || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
        notificarError('El formulario expiró. Recarga la página e inténtalo de nuevo.');
        redirigirPRG('CambiarContrasena.php');
    }

    if ($actual === '' || $nueva === '' || $confirmacion === '' || strlen($actual) > 1024) {
        notificarError('Completa los tres campos de contraseña.');
        redirigirPRG('CambiarContrasena.php');
    }

    if (mb_strlen($nueva, 'UTF-8') < 8 || strlen($nueva) > 72) {
        notificarError('La contraseña nueva debe tener al menos 8 caracteres (máximo 72 caracteres).');
        redirigirPRG('CambiarContrasena.php');
    }

    if ($nueva !== $confirmacion) {
        notificarError('La confirmación no coincide con la contraseña nueva.');
        redirigirPRG('CambiarContrasena.php');
    }

    try {
        require_once __DIR__ . '/../config/conexion.php';
        $consulta = $pdo->prepare("SELECT contrasena_hash FROM usuarios WHERE numero_identificador = :id AND id_rol = 2 AND estado = 'Activo' LIMIT 1");
        $consulta->execute([':id' => $numeroDocente]);
        $hashActual = $consulta->fetchColumn();

        if (!is_string($hashActual) || !password_verify($actual, $hashActual)) {
            notificarError('La contraseña actual no es correcta.');
            redirigirPRG('CambiarContrasena.php');
        }

        if (password_verify($nueva, $hashActual)) {
            notificarError('La contraseña nueva debe ser diferente de la actual.');
            redirigirPRG('CambiarContrasena.php');
        }

        $nuevoHash = password_hash($nueva, PASSWORD_DEFAULT);
        $actualizacion = $pdo->prepare("UPDATE usuarios SET contrasena_hash = :nuevo, contrasena_visible = :visible WHERE numero_identificador = :id AND id_rol = 2 AND estado = 'Activo' AND CAST(contrasena_hash AS BINARY) = CAST(:anterior AS BINARY)");
        $actualizacion->execute([':nuevo' => $nuevoHash, ':visible' => $nueva, ':id' => $numeroDocente, ':anterior' => $hashActual]);

        if ($actualizacion->rowCount() !== 1) {
            notificarError('La cuenta cambió durante la operación. Inténtalo de nuevo.');
            redirigirPRG('CambiarContrasena.php');
        }

        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        notificarActualizacionExitosa('la contraseña', 'de tu cuenta docente');
    } catch (Throwable $e) {
        error_log('[BD Error] Cambio de contraseña del docente: ' . $e->getMessage());
        notificarError('No se pudo actualizar la contraseña. Inténtalo de nuevo.');
    }

    redirigirPRG('CambiarContrasena.php');
}

$seccionActiva = '';
$tituloPagina = 'Cambiar contraseña';
$subtituloPagina = 'Seguridad de tu cuenta docente';
$migasDocente = [
    ['texto' => 'Inicio', 'url' => 'panel_docente.php'],
    ['texto' => 'Cambiar contraseña'],
];
$cssModuloDocente = __DIR__ . '/../assets/css/docente/cambiar_contrasena.css';
$jsModuloDocente = __DIR__ . '/../assets/js/docente/cambiar_contrasena.js';

require __DIR__ . '/Cabecera.php';
?>

<div class="teacher-change-password-container">
  <div class="teacher-change-password-card">
    <div class="teacher-change-password-header">
      <div class="teacher-change-password-icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
          <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
        </svg>
      </div>
      <div>
        <h2>Actualiza tu contraseña</h2>
        <p>Ingresa tu contraseña actual y define una nueva clave segura de al menos 8 caracteres.</p>
      </div>
    </div>

    <form action="CambiarContrasena.php" method="post" class="form-validable teacher-change-password-form" data-validar-form autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

      <div class="form-group">
        <label for="contrasenaActual">Contraseña actual <span class="campo-obligatorio" aria-hidden="true">*</span></label>
        <div class="password-input-wrapper">
          <input id="contrasenaActual" name="contrasena_actual" type="password" autocomplete="current-password" required data-etiqueta="La contraseña actual" placeholder="Ingresa tu contraseña actual">
          <button type="button" class="btn-toggle-password" data-toggle-for="contrasenaActual" aria-label="Mostrar contraseña actual" aria-pressed="false" tabindex="-1">
            <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display: none;">
              <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
              <line x1="1" y1="1" x2="23" y2="23"></line>
            </svg>
          </button>
        </div>
      </div>

      <div class="form-group">
        <label for="contrasenaNueva">Contraseña nueva <span class="campo-obligatorio" aria-hidden="true">*</span></label>
        <div class="password-input-wrapper">
          <input id="contrasenaNueva" name="contrasena_nueva" type="password" autocomplete="new-password" minlength="8" maxlength="72" required data-etiqueta="La contraseña nueva" placeholder="Mínimo 8 caracteres" aria-describedby="ayudaContrasenaNueva">
          <button type="button" class="btn-toggle-password" data-toggle-for="contrasenaNueva" aria-label="Mostrar contraseña nueva" aria-pressed="false" tabindex="-1">
            <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display: none;">
              <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
              <line x1="1" y1="1" x2="23" y2="23"></line>
            </svg>
          </button>
        </div>
        <small id="ayudaContrasenaNueva" class="campo-ayuda">Mínimo 8 caracteres. Se recomienda combinar letras, números y símbolos.</small>
      </div>

      <div class="form-group">
        <label for="contrasenaConfirmacion">Confirmar contraseña nueva <span class="campo-obligatorio" aria-hidden="true">*</span></label>
        <div class="password-input-wrapper">
          <input id="contrasenaConfirmacion" name="contrasena_confirmacion" type="password" autocomplete="new-password" minlength="8" maxlength="72" required data-etiqueta="La confirmación" data-coincide-con="#contrasenaNueva" placeholder="Vuelve a escribir la contraseña nueva">
          <button type="button" class="btn-toggle-password" data-toggle-for="contrasenaConfirmacion" aria-label="Mostrar confirmación de contraseña" aria-pressed="false" tabindex="-1">
            <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display: none;">
              <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
              <line x1="1" y1="1" x2="23" y2="23"></line>
            </svg>
          </button>
        </div>
      </div>

      <div class="teacher-change-password-actions">
        <a href="panel_docente.php" class="teacher-change-password-cancel btn-secondary btn-cancelar">Cancelar</a>
        <button type="submit" class="teacher-change-password-submit teacher-primary-button btn-primary-action">Guardar contraseña</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/Pie.php'; ?>
