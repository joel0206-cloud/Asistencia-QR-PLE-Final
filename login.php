<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notificaciones.php';

iniciarSesionSegura();

// Si ya existe sesión activa, redirigir al panel correspondiente
if (estaAutenticado()) {
    $rol = obtenerRolSesion();
    if ($rol === 1) {
        header('Location: coordinador/PanelCoordinador.php');
        exit;
    } elseif ($rol === 2) {
        header('Location: docentes/panel_docente.php');
        exit;
    } elseif ($rol === 3 || (isset($_SESSION['rol_nombre']) && strtolower(trim((string) $_SESSION['rol_nombre'])) === 'alumno')) {
        header('Location: ple_frontend/alumno/index.php');
        exit;
    }
}

$errores = $_SERVER['REQUEST_METHOD'] === 'GET' ? (array) ($_SESSION['login_errores'] ?? []) : [];
$correoVal = $_SERVER['REQUEST_METHOD'] === 'GET' ? (string) ($_SESSION['login_correo'] ?? '') : '';
unset($_SESSION['login_errores'], $_SESSION['login_correo']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validar Token CSRF
    $tokenRecibido = (string) ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tokenRecibido)) {
        $errores[] = 'Error de validación del formulario (Token inválido o expirado). Por favor recargue la página.';
    } else {
        $correo = trim((string) ($_POST['correo'] ?? ''));
        $contrasena = (string) ($_POST['contrasena'] ?? '');
        $correoVal = $correo;

        if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Ingrese un correo institucional válido.';
        } elseif (!str_ends_with(strtolower($correo), '@itsjc.edu.mx')) {
            $errores[] = 'El correo institucional debe terminar en @itsjc.edu.mx.';
        }

        if ($contrasena === '') {
            $errores[] = 'Ingrese su contraseña.';
        }

        if (empty($errores)) {
            require_once __DIR__ . '/config/conexion.php';

            if (!isset($pdo) || !($pdo instanceof PDO)) {
                $errores[] = 'Error de conexión con la base de datos.';
            } else {
                try {
                    $stmt = $pdo->prepare('SELECT numero_identificador, id_rol, nombre, apellido_paterno, apellido_materno, correo_institucional, contrasena_hash, estado FROM usuarios WHERE correo_institucional = :correo LIMIT 1');
                    $stmt->execute([':correo' => $correo]);
                    $usuario = $stmt->fetch();

                    if (!$usuario) {
                        $errores[] = 'Las credenciales ingresadas no son correctas.';
                    } else {
                        // Comprobar estado de la cuenta en usuarios
                        if (isset($usuario['estado']) && strtolower((string) $usuario['estado']) !== 'activo') {
                            $errores[] = 'Su cuenta está inactiva o suspendida. Contacte al administrador.';
                        } else {
                            // Resolver rol Alumno dinámicamente
                            $stmtRol = $pdo->prepare("SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'alumno'");
                            $stmtRol->execute();
                            $idRolAlumno = (int) $stmtRol->fetchColumn();

                            // Si es Alumno, verificar que su registro en la tabla alumnos exista y siga Activo
                            $alumnoValido = true;
                            if ((int) $usuario['id_rol'] === $idRolAlumno) {
                                $stmtAlumno = $pdo->prepare('SELECT estado FROM alumnos WHERE matricula = :mat LIMIT 1');
                                $stmtAlumno->execute([':mat' => $usuario['numero_identificador']]);
                                $estadoAlumno = $stmtAlumno->fetchColumn();

                                if ($estadoAlumno === false || strtolower((string) $estadoAlumno) !== 'activo') {
                                    $alumnoValido = false;
                                    $errores[] = 'Su registro como estudiante se encuentra inactivo en el sistema. Contacte a la coordinación.';
                                }
                            }

                            if ($alumnoValido) {
                                if (password_verify($contrasena, $usuario['contrasena_hash'])) {
                                    // Regenerar ID de sesión para prevenir Session Fixation
                                    session_regenerate_id(true);

                                    $_SESSION['usuario_id']           = $usuario['numero_identificador'];
                                    $_SESSION['numero_identificador'] = $usuario['numero_identificador'];
                                    $_SESSION['id_rol']               = (int) $usuario['id_rol'];
                                    $_SESSION['nombre']               = $usuario['nombre'];
                                    $_SESSION['apellido_paterno']     = $usuario['apellido_paterno'];
                                    $_SESSION['apellido_materno']     = $usuario['apellido_materno'] ?? '';
                                    $_SESSION['correo']               = $usuario['correo_institucional'];

                                    // Contexto específico por rol
                                    if ((int) $usuario['id_rol'] === 1) {
                                        $_SESSION['numero_docente'] = $usuario['numero_identificador'];
                                        header('Location: coordinador/PanelCoordinador.php');
                                        exit;
                                    } elseif ((int) $usuario['id_rol'] === 2) {
                                        $_SESSION['numero_docente'] = $usuario['numero_identificador'];
                                        header('Location: docentes/panel_docente.php');
                                        exit;
                                    } elseif ((int) $usuario['id_rol'] === $idRolAlumno) {
                                        $_SESSION['matricula'] = $usuario['numero_identificador'];
                                        $_SESSION['rol_nombre'] = 'Alumno';
                                        header('Location: ple_frontend/alumno/index.php');
                                        exit;
                                    } else {
                                        $errores[] = 'Su cuenta no tiene un rol autorizado en el sistema.';
                                    }
                                } else {
                                    $errores[] = 'Las credenciales ingresadas no son correctas.';
                                }
                            }
                        }
                    }
                } catch (PDOException $e) {
                    error_log('[BD Error Login]: ' . $e->getMessage());
                    $errores[] = 'Ocurrió un error al verificar su cuenta. Intente nuevamente.';
                }
            }
        }
    }
    if (!empty($errores)) {
        $_SESSION['login_errores'] = $errores;
        $_SESSION['login_correo'] = $correoVal;
        redirigirPRG('login.php');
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
  <title>Iniciar Sesión | Asistencia QR</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="assets/css/compartido/login.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/login.css') ?>">
  <link rel="stylesheet" href="assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/mobile.css') ?>">
</head>

<body>

  <div class="login-container">
    <div class="top-nav-bar">
      <a href="index.php" class="btn-back-link" aria-label="Volver a la página principal">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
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

    <!-- Contenedor accesible de notificaciones Flash del sistema -->
    <?= renderizarContenedorNotificaciones() ?>

    <?php if (!empty($errores)): ?>
      <div class="alert" role="alert">
        <button type="button" class="alert-close" data-dismiss-alert aria-label="Cerrar mensaje">&times;</button>
        <?php foreach ($errores as $error): ?>
          <span>• <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php" id="formLogin" class="form-validable" data-validar-form autocomplete="on" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

      <div class="form-group">
        <label for="correo" class="form-label">Correo Institucional</label>
        <div class="input-wrapper" style="position: relative;">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
            <polyline points="22,6 12,13 2,6"></polyline>
          </svg>
          <input type="email" id="correo" name="correo" class="form-input" placeholder="usuario@itsjc.edu.mx" value="<?= htmlspecialchars($correoVal, ENT_QUOTES, 'UTF-8') ?>" required autofocus data-validar="correo_institucional">
        </div>
      </div>

      <div class="form-group">
        <label for="contrasena" class="form-label">Contraseña</label>
        <div class="input-wrapper" style="position: relative;">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
          </svg>
          <input type="password" id="contrasena" name="contrasena" class="form-input" placeholder="••••••••••••" required minlength="6" data-validar="contrasena">
          <button type="button" id="btnTogglePasswordLogin" aria-label="Mostrar u ocultar contraseña" aria-pressed="false" style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); z-index: 5; pointer-events: auto; background: transparent; border: none; color: #9499ad; cursor: pointer; padding: 0.35rem; display: inline-flex; align-items: center; justify-content: center;">
            <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="position: static; transform: none; pointer-events: none;">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display: none; position: static; transform: none; pointer-events: none;">
              <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
              <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
              <line x1="1" y1="1" x2="23" y2="23"></line>
            </svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn-submit">
        <span>Ingresar al Sistema</span>
        <svg class="btn-arrow-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="5" y1="12" x2="19" y2="12"></line>
          <polyline points="12 5 19 12 12 19"></polyline>
        </svg>
      </button>
    </form>

    <!-- Bloque secundario: Acceso y activación para estudiantes -->
    <div class="student-access-block">
      <div class="student-access-card">
        <p class="student-access-text">¿Eres estudiante y aún no has creado tu contraseña?</p>
        <a href="matricula.php" class="student-access-link" aria-label="Consulta y activa tu matrícula aquí">
          <span>Consulta y activa tu matrícula aquí</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="5" y1="12" x2="19" y2="12"></line>
            <polyline points="12 5 19 12 12 19"></polyline>
          </svg>
        </a>
      </div>
    </div>
  </div>

  <script src="assets/js/compartido/validaciones.js"></script>
  <script src="assets/js/compartido/mensajes_efimeros.js?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/js/compartido/mensajes_efimeros.js') ?>"></script>
  <script>
    (function () {
      const inputPass = document.getElementById('contrasena');
      const btnToggle = document.getElementById('btnTogglePasswordLogin');
      if (!inputPass || !btnToggle) return;
      if (/Edg\//.test(navigator.userAgent)) {
        btnToggle.remove();
        return;
      }
      inputPass.style.paddingRight = '2.75rem';
      btnToggle.addEventListener('click', () => {
        const mostrar = inputPass.type === 'password';
        inputPass.type = mostrar ? 'text' : 'password';
        btnToggle.setAttribute('aria-pressed', String(mostrar));
        const eye = btnToggle.querySelector('.icon-eye');
        const eyeOff = btnToggle.querySelector('.icon-eye-off');
        if (eye) eye.style.display = mostrar ? 'none' : 'block';
        if (eyeOff) eyeOff.style.display = mostrar ? 'block' : 'none';
      });
    })();
  </script>
</body>

</html>
