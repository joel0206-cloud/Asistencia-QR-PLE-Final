<?php
/**
 * Pantalla de Inicio de Sesión - Control de Asistencia QR
 * Redirecciona según el rol:
 *   - Rol 1: Coordinador / Administrador -> coordinador/PanelCoordinador.php
 *   - Rol 2: Docente -> docentes/panel_docente.php
 */
session_start();

// Si ya existe sesión activa, redirigir al panel correspondiente
if (isset($_SESSION['usuario_id']) && isset($_SESSION['id_rol'])) {
  if ((int) $_SESSION['id_rol'] === 1) {
    header('Location: coordinador/PanelCoordinador.php');
    exit;
  } elseif ((int) $_SESSION['id_rol'] === 2) {
    header('Location: docentes/panel_docente.php');
    exit;
  }
}

$errores = [];
$correoVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // 1. Validar Token CSRF
  $tokenRecibido = $_POST['csrf_token'] ?? '';
  if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tokenRecibido)) {
    $errores[] = 'Error de validación del formulario (Token inválido). Por favor recargue la página.';
  } else {
    $correo = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $correoVal = $correo;

    if (empty($correo) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
      $errores[] = 'Ingrese un correo institucional válido.';
    } elseif (!str_ends_with(strtolower($correo), '@itsjc.edu.mx')) {
      $errores[] = 'El correo institucional debe terminar en @itsjc.edu.mx.';
    }

    if (empty($contrasena)) {
      $errores[] = 'Ingrese su contraseña.';
    }

    if (empty($errores)) {
      require_once __DIR__ . '/config/conexion.php';

      if (!isset($pdo) || !($pdo instanceof PDO)) {
        $errores[] = 'Error de conexión con la base de datos.';
      } else {
        try {
          $stmt = $pdo->prepare("SELECT numero_docente, id_rol, nombre, apellido_paterno, apellido_materno, correo_institucional, contrasena_hash, estado FROM usuarios WHERE correo_institucional = :correo LIMIT 1");
          $stmt->execute([':correo' => $correo]);
          $usuario = $stmt->fetch();

          if (!$usuario) {
            $errores[] = 'Las credenciales ingresadas no son correctas.';
          } else {
            // Verificar estado activo
            if (isset($usuario['estado']) && strtolower($usuario['estado']) !== 'activo') {
              $errores[] = 'Su cuenta está inactiva o suspendida. Contacte al administrador.';
            } elseif (password_verify($contrasena, $usuario['contrasena_hash'])) {
              // Regenerar ID de sesión para prevenir Session Fixation
              session_regenerate_id(true);

              $_SESSION['usuario_id'] = $usuario['numero_docente'];
              $_SESSION['numero_docente'] = $usuario['numero_docente'];
              $_SESSION['id_rol'] = (int) $usuario['id_rol'];
              $_SESSION['nombre'] = $usuario['nombre'];
              $_SESSION['apellido_paterno'] = $usuario['apellido_paterno'];
              $_SESSION['apellido_materno'] = $usuario['apellido_materno'];
              $_SESSION['correo'] = $usuario['correo_institucional'];

              // Redirección según rol
              if ((int) $usuario['id_rol'] === 1) {
                header('Location: coordinador/PanelCoordinador.php');
                exit;
              } elseif ((int) $usuario['id_rol'] === 2) {
                header('Location: docentes/panel_docente.php');
                exit;
              } else {
                $errores[] = 'Su usuario no tiene un rol autorizado en el sistema.';
              }
            } else {
              $errores[] = 'Las credenciales ingresadas no son correctas.';
            }
          }
        } catch (PDOException $e) {
          error_log('[BD Error Login]: ' . $e->getMessage());
          $errores[] = 'Ocurrió un error al verificar su cuenta. Intente nuevamente.';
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
  <title>Iniciar Sesión | Asistencia QR</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
    rel="stylesheet">
  <!-- Estilos de Inicio de Sesión -->
  <link rel="stylesheet" href="assets/css/compartido/global/login.css">
  <link rel="stylesheet" href="assets/css/compartido/validaciones.css">
</head>

<body>

  <div class="login-container">
    <div class="brand-header">
      <div class="brand-icon">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7"></rect>
          <rect x="14" y="3" width="7" height="7"></rect>
          <rect x="14" y="14" width="7" height="7"></rect>
          <rect x="3" y="14" width="7" height="7"></rect>
        </svg>
      </div>
      <h1>Asistencia QR</h1>
      <p>Coordinación de Inglés • Inicio de Sesión</p>
    </div>

    <?php if (!empty($errores)): ?>
      <div class="alert" role="alert">
        <?php foreach ($errores as $error): ?>
          <span>• <?= htmlspecialchars($error) ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="index.php" id="formLogin" class="form-validable" data-validar-form autocomplete="on" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

      <div class="form-group">
        <label for="correo" class="form-label">Correo Institucional</label>
        <div class="input-wrapper">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
            <polyline points="22,6 12,13 2,6"></polyline>
          </svg>
          <input type="email" id="correo" name="correo" class="form-input" placeholder="usuario@itsjc.edu.mx"
            value="<?= htmlspecialchars($correoVal) ?>" required autofocus data-validar="correo_institucional">
        </div>
      </div>

      <div class="form-group">
        <label for="contrasena" class="form-label">Contraseña</label>
        <div class="input-wrapper">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
          </svg>
          <input type="password" id="contrasena" name="contrasena" class="form-input" placeholder="••••••••••••"
            required minlength="6" data-validar="contrasena">
        </div>
      </div>

      <button type="submit" class="btn-submit">
        <span>Ingresar al Sistema</span>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <line x1="5" y1="12" x2="19" y2="12"></line>
          <polyline points="12 5 19 12 12 19"></polyline>
        </svg>
      </button>
    </form>
  </div>

  <script src="assets/js/compartido/validaciones.js"></script>
</body>

</html>
