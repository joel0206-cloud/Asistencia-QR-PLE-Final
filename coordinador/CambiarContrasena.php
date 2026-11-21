<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_coordinador.php';
require_once __DIR__ . '/../includes/notificaciones.php';

$identificador = (string) ($usuarioSesion['numero_identificador'] ?? '');
if ($identificador === '') {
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

    if (mb_strlen($nueva, 'UTF-8') < 8|| strlen($nueva) > 72) {
        notificarError('La contraseña nueva debe tener al menos 8 caracteres.');
        redirigirPRG('CambiarContrasena.php');
    }

    if ($nueva !== $confirmacion) {
        notificarError('La confirmación no coincide con la contraseña nueva.');
        redirigirPRG('CambiarContrasena.php');
    }

    try {
        require_once __DIR__ . '/../config/conexion.php';
        $consulta = $pdo->prepare("SELECT contrasena_hash FROM usuarios WHERE numero_identificador = :id AND id_rol = 1 AND estado = 'Activo' LIMIT 1");
        $consulta->execute([':id' => $identificador]);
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
        $actualizacion = $pdo->prepare("UPDATE usuarios SET contrasena_hash = :nuevo WHERE numero_identificador = :id AND id_rol = 1 AND estado = 'Activo' AND CAST(contrasena_hash AS BINARY) = CAST(:anterior AS BINARY)");
        $actualizacion->execute([':nuevo' => $nuevoHash, ':id' => $identificador, ':anterior' => $hashActual]);

        if ($actualizacion->rowCount() !== 1) {
            notificarError('La cuenta cambió durante la operación. Inténtalo de nuevo.');
            redirigirPRG('CambiarContrasena.php');
        }

        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        notificarActualizacionExitosa('la contraseña', 'de tu cuenta');
    } catch (Throwable $e) {
        error_log('[BD Error] Cambio de contraseña del coordinador: ' . $e->getMessage());
        notificarError('No se pudo actualizar la contraseña. Inténtalo de nuevo.');
    }

    redirigirPRG('CambiarContrasena.php');
}

$nombreCoordinador = $usuarioSesion['nombre_completo'];
$iniciales = $usuarioSesion['iniciales'];
$seccionActiva = 'configuracion';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cambiar contraseña | Coordinador</title>
  <script>
    (function () {
      try {
        var clave = 'asistencia_qr_tema_r1_u' + encodeURIComponent(<?= json_encode($identificador, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        document.documentElement.setAttribute('data-theme', localStorage.getItem(clave) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="../assets/css/coordinador/global/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/coordinador/global/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../assets/css/coordinador/cambiar_contrasena.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/coordinador/cambiar_contrasena.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/mobile.css') ?>">
</head>
<body class="preload">
  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php require_once __DIR__ . '/../menu.php'; ?>
    <main class="main-content <?= !empty($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true' ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Abrir menú lateral">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <div class="header-title-box"><h1>Cambiar contraseña</h1><p>Seguridad de tu cuenta de coordinador</p></div>
        </div>
      </header>

      <div class="dashboard-body cambiar-contrasena-container">
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li><a href="PanelCoordinador.php" class="breadcrumb-link">
              <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              </svg>
              Panel Principal
            </a></li>
            <li><span class="breadcrumb-separator" aria-hidden="true">/</span><span class="breadcrumb-current" aria-current="page">Cambiar contraseña</span></li>
          </ol>
        </nav>

        <div class="cambiar-contrasena-card">
          <h2>Actualiza tu contraseña</h2>
          <p>Ingresa tu contraseña actual y elige una nueva de al menos 8 caracteres.</p>

          <form action="CambiarContrasena.php" method="post" class="form-validable cambiar-contrasena-form" data-validar-form>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
              <label for="contrasenaActual">Contraseña actual</label>
              <input id="contrasenaActual" name="contrasena_actual" type="password" autocomplete="current-password" required data-etiqueta="La contraseña actual">
            </div>
            <div class="form-group">
              <label for="contrasenaNueva">Contraseña nueva</label>
              <input id="contrasenaNueva" name="contrasena_nueva" type="password" autocomplete="new-password" minlength="8" required data-etiqueta="La contraseña nueva" aria-describedby="ayudaContrasenaNueva">
              <small id="ayudaContrasenaNueva">Mínimo 8 caracteres</small>
            </div>
            <div class="form-group">
              <label for="contrasenaConfirmacion">Confirmar contraseña nueva</label>
              <input id="contrasenaConfirmacion" name="contrasena_confirmacion" type="password" autocomplete="new-password" minlength="8" required data-etiqueta="La confirmación" data-coincide-con="#contrasenaNueva">
            </div>
            <div class="cambiar-contrasena-actions">
              <a href="PanelCoordinador.php" class="cambiar-contrasena-cancelar">Cancelar</a>
              <button type="submit" class="cambiar-contrasena-guardar">Guardar contraseña</button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
  <?= renderizarContenedorNotificaciones() ?>
  <script src="../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../assets/js/coordinador/cambiar_contrasena.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/coordinador/cambiar_contrasena.js') ?>"></script>
  <script src="../assets/js/coordinador/global/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/coordinador/global/panel_coordinador.js') ?>"></script>
</body>
</html>
