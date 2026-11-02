<?php
/**
 * Consulta de Matrícula Institucional para Activación de Cuenta - ASISTENCIA QR
 * Archivo: matricula.php
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notificaciones.php';

iniciarSesionSegura();

// Si ya existe sesión activa, redirigir
if (estaAutenticado()) {
    $rol = obtenerRolSesion();
    if ($rol === 1) {
        header('Location: coordinador/PanelCoordinador.php');
        exit;
    } elseif ($rol === 2) {
        header('Location: docentes/panel_docente.php');
        exit;
    } elseif ($rol === 3) {
        header('Location: estudiante/mi_informacion.php');
        exit;
    }
}

// Alerta de expiración proveniente de activar_cuenta.php
if (isset($_GET['expirado']) && $_GET['expirado'] === '1') {
    notificarError('El tiempo límite de 30 segundos ha expirado. Por favor, ingresa tu matrícula nuevamente para iniciar un nuevo proceso.');
}

$errores = [];
$matriculaVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenRecibido = (string) ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tokenRecibido)) {
        $errores[] = 'Token de seguridad inválido o expirado. Por favor recargue la página.';
    } else {
        $matricula = mb_strtoupper(trim((string) ($_POST['matricula'] ?? '')), 'UTF-8');
        $matriculaVal = $matricula;

        if ($matricula === '') {
            $errores[] = 'Por favor, ingresa tu matrícula institucional.';
        } elseif (mb_strlen($matricula, 'UTF-8') !== 8) {
            $errores[] = 'La matrícula debe tener 8 caracteres.';
        } elseif (!preg_match('/^[A-Z0-9\-_]+$/', $matricula)) {
            $errores[] = 'La matrícula contiene caracteres no válidos (solo alfanuméricos y guiones).';
        }

        if (empty($errores)) {
            require_once __DIR__ . '/config/conexion.php';

            if (!isset($pdo) || !($pdo instanceof PDO)) {
                $errores[] = 'Error de conexión con la base de datos.';
            } else {
                try {
                    // 1. Verificar si ya tiene cuenta en usuarios
                    $stmtUser = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE numero_identificador = :mat');
                    $stmtUser->execute([':mat' => $matricula]);
                    if ((int) $stmtUser->fetchColumn() > 0) {
                        notificarActualizacionExitosa('la cuenta del alumno', 'ya se encuentra registrada. Por favor, inicia sesión con tu correo y contraseña');
                        redirigirPRG('login.php');
                    }

                    // 2. Verificar existencia en la tabla alumnos
                    $stmtAl = $pdo->prepare('SELECT matricula, nombre, estado, contrasena FROM alumnos WHERE matricula = :mat LIMIT 1');
                    $stmtAl->execute([':mat' => $matricula]);
                    $alumno = $stmtAl->fetch(PDO::FETCH_ASSOC);

                    if (!$alumno) {
                        $errores[] = "No se encontró ningún estudiante registrado con la matrícula '{$matricula}'.";
                    } elseif (strtolower((string) $alumno['estado']) !== 'activo') {
                        $errores[] = 'El registro de estudiante asociado a esta matrícula se encuentra inactivo. Acude a la coordinación.';
                    } else {
                        // 3. Verificar estado de la columna alumnos.contrasena
                        $passLegacy = trim((string) $alumno['contrasena']);
                        if ($passLegacy !== '0' && $passLegacy !== '') {
                            $errores[] = 'El estudiante presenta un registro de contraseña previo. Por favor acude a la coordinación para su verificación.';
                        } else {
                            // 4. Iniciar temporizador de 240 segundos en la sesión del servidor
                            $_SESSION['activacion_alumno'] = [
                                'matricula'   => $matricula,
                                'iniciado_en' => time(),
                            ];

                            redirigirPRG('activar_cuenta.php');
                        }
                    }
                } catch (PDOException $e) {
                    error_log('[BD Error Consulta Matrícula]: ' . $e->getMessage());
                    $errores[] = 'Ocurrió un error al consultar su matrícula en el sistema.';
                }
            }
        }
    }
}

// Generar nuevo token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Consulta tu Matrícula | Asistencia QR</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="assets/css/compartido/global/login.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/global/login.css') ?>">
  <link rel="stylesheet" href="assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/mobile.css') ?>">
</head>

<body>

  <div class="login-container">
    <div class="top-nav-bar">
      <a href="index.php" class="btn-back-link" aria-label="Volver a la página principal">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect x="3" y="3" width="18" height="18" rx="5" ry="5"></rect>
          <line x1="16" y1="12" x2="8" y2="12"></line>
          <polyline points="12 8 8 12 12 16"></polyline>
        </svg>
        <span>Volver</span>
      </a>
    </div>

    <div class="brand-header">
      <div class="brand-icon">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
          <rect x="4" y="4" width="16" height="6.5" rx="2" stroke="white" stroke-width="1.8"/>
          <circle cx="8.5" cy="7.25" r="1" fill="white"/>
          <circle cx="15.5" cy="7.25" r="1" fill="white"/>
          <rect x="4" y="13.5" width="16" height="6.5" rx="2" stroke="white" stroke-width="1.8"/>
          <circle cx="8.5" cy="16.75" r="1" fill="white"/>
          <circle cx="15.5" cy="16.75" r="1" fill="white"/>
        </svg>
      </div>
      <h1>Asistencia QR</h1>
      <p>Coordinación de Inglés</p>
    </div>

    <div class="section-heading">
      <h2>Consulta tu matrícula</h2>
      <p>Para estudiantes registrados y activos.</p>
    </div>

    <!-- Contenedor accesible de notificaciones Flash del sistema -->
    <?= renderizarContenedorNotificaciones() ?>

    <?php if (!empty($errores)): ?>
      <div class="alert" role="alert">
        <?php foreach ($errores as $error): ?>
          <span>• <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="matricula.php" id="formMatricula" class="form-validable" data-validar-form autocomplete="off" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

      <div class="form-group">
        <label for="matricula" class="form-label">Matrícula institucional</label>
        <div class="input-wrapper input-no-icon">
          <input type="text" id="matricula" name="matricula" class="form-input form-input-clean" placeholder="Ej. 22180024" value="<?= htmlspecialchars($matriculaVal, ENT_QUOTES, 'UTF-8') ?>" required autofocus maxlength="30" data-validar="matricula" data-etiqueta="La matrícula institucional">
        </div>
      </div>

      <button type="submit" class="btn-submit btn-submit-continue">
        <span>Continuar</span>
        <svg class="btn-arrow-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="5" y1="12" x2="19" y2="12"></line>
          <polyline points="12 5 19 12 12 19"></polyline>
        </svg>
      </button>
    </form>

    <div class="footer-support-hint" style="text-align: left;">
      Si tu matrícula no aparece, solicita apoyo a coordinación.
    </div>
  </div>

  <script src="assets/js/compartido/validaciones.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('.toast-popup').forEach(function (toastEl) {
        var closeBtn = toastEl.querySelector('.toast-popup-close');
        var cerrar = function () {
          toastEl.style.opacity = '0';
          toastEl.style.transform = 'translateY(-6px)';
          setTimeout(function () {
            if (toastEl.parentElement) toastEl.remove();
          }, 300);
        };
        if (closeBtn) closeBtn.addEventListener('click', cerrar);
        setTimeout(cerrar, 6000);
      });
    });
  </script>
</body>

</html>
