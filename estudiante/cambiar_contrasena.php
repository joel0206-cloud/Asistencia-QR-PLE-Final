<?php
/**
 * ASISTENCIA QR - Portal Estudiantil
 * Archivo: estudiante/cambiar_contrasena.php
 * Responsabilidad: Permitir al alumno autenticado cambiar su contraseña provisional o actual por una nueva.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notificaciones.php';
require_once __DIR__ . '/../config/conexion.php';

iniciarSesionSegura();

if (!estaAutenticado()) {
    redirigirLogin();
}

$usuarioSesion = obtenerUsuarioSesion();
if ($usuarioSesion === null || (int) $usuarioSesion['id_rol'] !== 3) {
    redirigirLogin();
}

$matricula = (string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id'] ?? '');
if ($matricula === '') {
    redirigirLogin();
}

// Verificar que el alumno siga activo
$stmtEstado = $pdo->prepare("SELECT estado, nombre, apellido_paterno, apellido_materno FROM alumnos WHERE matricula = :mat LIMIT 1");
$stmtEstado->execute([':mat' => $matricula]);
$alumnoActual = $stmtEstado->fetch(PDO::FETCH_ASSOC);
if (!$alumnoActual || strtolower((string) $alumnoActual['estado']) !== 'activo') {
    $_SESSION = [];
    session_destroy();
    session_start();
    notificarError('Tu registro de estudiante se encuentra inactivo.');
    header('Location: ../login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $nueva = (string) ($_POST['contrasena_nueva'] ?? '');
    $confirmacion = (string) ($_POST['contrasena_confirmacion'] ?? '');

    if ($token === '' || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
        notificarError('El formulario expiró. Recarga la página e inténtalo de nuevo.');
        redirigirPRG('cambiar_contrasena.php');
    }

    if ($nueva === '' || $confirmacion === '') {
        notificarError('Completa los dos campos de contraseña.');
        redirigirPRG('cambiar_contrasena.php');
    }

    if (mb_strlen($nueva, 'UTF-8') < 6 || strlen($nueva) > 72) {
        notificarError('La contraseña nueva debe tener al menos 6 caracteres (máximo 72).');
        redirigirPRG('cambiar_contrasena.php');
    }

    if ($nueva !== $confirmacion) {
        notificarError('La confirmación no coincide con la contraseña nueva.');
        redirigirPRG('cambiar_contrasena.php');
    }

    try {
        $nuevoHash = password_hash($nueva, PASSWORD_DEFAULT);
        $stmtUpd = $pdo->prepare("
            UPDATE usuarios
               SET contrasena_hash = :nuevo,
                   contrasena_visible = :visible
             WHERE numero_identificador = :mat
               AND id_rol = 3
               AND estado = 'Activo'
        ");
        $stmtUpd->execute([
            ':nuevo'   => $nuevoHash,
            ':visible' => $nueva,
            ':mat'     => $matricula,
        ]);

        if ($stmtUpd->rowCount() < 1) {
            notificarError('No se pudo actualizar la contraseña de tu cuenta.');
            redirigirPRG('cambiar_contrasena.php');
        }

        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        notificarActualizacionExitosa('la contraseña', 'de tu cuenta estudiantil');
    } catch (Throwable $e) {
        error_log('[BD Error] Cambio de contraseña del alumno: ' . $e->getMessage());
        notificarError('No se pudo actualizar la contraseña. Inténtalo de nuevo.');
    }

    redirigirPRG('cambiar_contrasena.php');
}

$nombreCompleto = trim($alumnoActual['nombre'] . ' ' . $alumnoActual['apellido_paterno'] . ' ' . ($alumnoActual['apellido_materno'] ?? ''));
$inicialesAlumno = strtoupper(mb_substr((string) $alumnoActual['nombre'], 0, 1) . mb_substr((string) $alumnoActual['apellido_paterno'], 0, 1));
$seccionActivaAlumno = 'informacion';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cambiar Contraseña | Portal Estudiantil</title>
  <script>
    (function () {
      try {
        var key = 'asistencia_qr_tema_r3_u' + encodeURIComponent(<?= json_encode($matricula) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = key;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(key) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/estudiante/panel_estudiante.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/estudiante/panel_estudiante.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/mobile.css') ?>">
  <style>
    .student-pass-card {
      max-width: 560px;
      margin: 0 auto;
      width: 100%;
    }
    .student-pass-field {
      margin-bottom: 1rem;
    }
    .student-pass-label {
      display: block;
      font-size: 0.85rem;
      font-weight: 700;
      margin-bottom: 0.4rem;
      color: var(--student-text-heading);
    }
    .student-pass-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }
    .student-pass-input {
      width: 100%;
      padding: 0.7rem 2.75rem 0.7rem 0.9rem;
      border-radius: 12px;
      border: 1px solid var(--student-border);
      background: var(--student-bg-body);
      color: var(--student-text-main);
      font-family: inherit;
      font-size: 0.92rem;
      box-sizing: border-box;
    }
    .student-pass-input:focus {
      outline: none;
      border-color: var(--student-primary);
      box-shadow: 0 0 0 3px var(--student-accent-light);
    }
    .student-pass-toggle {
      position: absolute;
      right: 0.75rem;
      top: 50%;
      transform: translateY(-50%);
      background: transparent;
      border: none;
      color: var(--student-text-muted);
      cursor: pointer;
      padding: 0.25rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .student-pass-actions {
      display: flex;
      justify-content: flex-end;
      gap: 0.75rem;
      margin-top: 1.25rem;
      flex-wrap: wrap;
    }
    .student-pass-submit {
      padding: 0.7rem 1.35rem;
      border-radius: 12px;
      border: none;
      background: var(--student-primary);
      color: #ffffff;
      font-weight: 700;
      font-size: 0.9rem;
      cursor: pointer;
    }
    .student-pass-submit:hover {
      background: var(--student-primary-hover);
    }
  </style>
</head>
<body class="portal-estudiante">
  <?= renderizarContenedorNotificaciones() ?>

  <div class="student-portal-wrapper">
    <?php require_once __DIR__ . '/menu.php'; ?>

    <section class="student-info-card student-pass-card" aria-labelledby="tituloCambiarPassAlumno">
      <div class="student-info-card-header">
        <h2 class="student-info-card-title" id="tituloCambiarPassAlumno">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
          </svg>
          <span>Cambiar Contraseña</span>
        </h2>
        <a href="mi_informacion.php" class="btn-back-link student-nav-link" style="min-height: 34px; padding: 0.35rem 0.85rem; font-size: 0.82rem;">Volver</a>
      </div>

      <p style="margin: 0 0 1.2rem 0; font-size: 0.86rem; color: var(--student-text-muted);">
        Si recibiste una contraseña provisional (como <code>123456789</code>), actualízala aquí por una personal de al menos 6 caracteres.
      </p>

      <form method="POST" action="cambiar_contrasena.php" id="formCambiarPassAlumno">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <div class="student-pass-field">
          <label for="stu_pass_nueva" class="student-pass-label">Nueva contraseña *</label>
          <div class="student-pass-wrap">
            <input type="password" id="stu_pass_nueva" name="contrasena_nueva" class="student-pass-input" required minlength="6" maxlength="72" autocomplete="new-password" placeholder="Mínimo 6 caracteres">
            <button type="button" class="student-pass-toggle js-stu-toggle-pass" data-target="stu_pass_nueva" aria-label="Mostrar u ocultar nueva contraseña">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
          </div>
        </div>

        <div class="student-pass-field">
          <label for="stu_pass_confirm" class="student-pass-label">Confirmar nueva contraseña *</label>
          <div class="student-pass-wrap">
            <input type="password" id="stu_pass_confirm" name="contrasena_confirmacion" class="student-pass-input" required minlength="6" maxlength="72" autocomplete="new-password" placeholder="Repite la nueva contraseña">
            <button type="button" class="student-pass-toggle js-stu-toggle-pass" data-target="stu_pass_confirm" aria-label="Mostrar u ocultar confirmación">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
          </div>
        </div>

        <div class="student-pass-actions">
          <a href="mi_informacion.php" class="btn-back-link student-nav-link">Cancelar</a>
          <button type="submit" class="student-pass-submit">Guardar Nueva Contraseña</button>
        </div>
      </form>
    </section>
  </div>

  <script>
    (function () {
      if (/Edg\//.test(navigator.userAgent)) {
        document.querySelectorAll('.js-stu-toggle-pass').forEach((b) => b.remove());
        return;
      }
      document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-stu-toggle-pass');
        if (!btn) return;
        const inp = document.getElementById(btn.getAttribute('data-target') || '');
        if (inp) inp.type = inp.type === 'password' ? 'text' : 'password';
      });
    })();
  </script>
</body>
</html>
