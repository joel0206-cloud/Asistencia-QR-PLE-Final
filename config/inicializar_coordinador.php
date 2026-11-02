<?php
/**
 * Procedimiento Temporal de Inicialización - ASISTENCIA QR
 * Cuenta Provisional de Desarrollo para Coordinador
 *
 * NOTA DE SEGURIDAD:
 * - Solo ejecutable desde entorno local (127.0.0.1 / ::1).
 * - Protegido contra CSRF y validación estricta de formulario.
 * - Se deshabilita permanentemente una vez creado el Coordinador.
 */

// 1. Restricción estricta al entorno local
$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocal = in_array($remoteAddr, ['127.0.0.1', '::1'], true) || (php_sapi_name() === 'cli');

if (!$isLocal) {
    http_response_code(403);
    die('Acceso denegado: Este asistente de inicialización solo puede ejecutarse de forma local.');
}

// 2. Comprobación del archivo candado (Lockfile)
$lockFile = __DIR__ . '/.coord_instalado.lock';
if (file_exists($lockFile)) {
    http_response_code(403);
    die('Acceso bloqueado: La inicialización del Coordinador ya fue completada previamente.');
}

// 3. Inicio seguro de sesión para gestión de tokens CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 4. Conexión a la base de datos
require_once __DIR__ . '/conexion.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    die('Error de servicio: No se pudo obtener la conexión PDO con la base de datos.');
}

// 5. Comprobaciones previas de integridad en la base de datos
try {
    // 5.1 Verificar que el rol 1 (Coordinador) exista en la tabla roles
    $stmtRol = $pdo->prepare("SELECT COUNT(*) FROM roles WHERE id_rol = 1");
    $stmtRol->execute();
    if ((int)$stmtRol->fetchColumn() === 0) {
        http_response_code(500);
        die('Error de configuración: El rol Coordinador (id_rol = 1) no existe en la tabla roles.');
    }

    // 5.2 Verificar que no exista ya un Coordinador registrado en usuarios
    $stmtCheck = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE id_rol = 1");
    if ((int)$stmtCheck->fetchColumn() > 0) {
        @file_put_contents($lockFile, date('Y-m-d H:i:s') . " - Bloqueo automático: Coordinador preexistente en BD\n");
        http_response_code(403);
        die('Acceso bloqueado: Ya existe una cuenta con rol Coordinador en la base de datos.');
    }
} catch (PDOException $e) {
    error_log('[BD Error] Fallo al verificar roles/usuarios: ' . $e->getMessage());
    die('Error de servicio: No se pudo verificar la configuración de usuarios en la base de datos.');
}

$errores = [];
$exito = false;

// 6. Procesamiento del Formulario vía POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validación CSRF con hash_equals
    $tokenEnviado = $_POST['csrf_token'] ?? '';
    if (empty($tokenEnviado) || !hash_equals($_SESSION['csrf_token'] ?? '', $tokenEnviado)) {
        $errores[] = 'Token de seguridad inválido o expirado. Recarga la página e intenta de nuevo.';
    }

    $password = (string)($_POST['password'] ?? '');
    $password_confirm = (string)($_POST['password_confirm'] ?? '');

    // Validaciones de contraseña
    if (strlen($password) < 8) {
        $errores[] = 'La contraseña debe contener al menos 8 caracteres.';
    }

    if ($password !== $password_confirm) {
        $errores[] = 'La confirmación de la contraseña no coincide.';
    }

    // Si no hay errores de validación, proceder con la inserción segura
    if (empty($errores)) {
        try {
            // Generación segura de hash mediante algoritmo nativo
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Verificación para evitar duplicados en numero_identificador o correo
            $stmtVerif = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE numero_identificador = :num OR correo_institucional = :email");
            $stmtVerif->execute([
                ':num'   => 'DEV-COORD-001',
                ':email' => 'coordinador.dev@itsjc.edu.mx'
            ]);

            if ((int)$stmtVerif->fetchColumn() > 0) {
                $errores[] = 'El identificador DEV-COORD-001 o el correo ya se encuentran registrados.';
            } else {
                // Inserción preparada con datos de desarrollo autorizados
                $sqlInsert = "INSERT INTO usuarios (
                    numero_identificador,
                    id_rol,
                    nombre,
                    apellido_paterno,
                    apellido_materno,
                    telefono,
                    correo_institucional,
                    contrasena_hash,
                    estado
                ) VALUES (
                    :numero_identificador,
                    :id_rol,
                    :nombre,
                    :apellido_paterno,
                    :apellido_materno,
                    :telefono,
                    :correo_institucional,
                    :contrasena_hash,
                    :estado
                )";

                $stmtInsert = $pdo->prepare($sqlInsert);
                $ejecutado = $stmtInsert->execute([
                    ':numero_identificador' => 'DEV-COORD-001',
                    ':id_rol'               => 1, // Rol Coordinador verificado
                    ':nombre'               => 'Coordinador',
                    ':apellido_paterno'     => 'Desarrollo',
                    ':apellido_materno'     => 'Local',
                    ':telefono'             => null,
                    ':correo_institucional' => 'coordinador.dev@itsjc.edu.mx',
                    ':contrasena_hash'      => $hash,
                    ':estado'               => 'Activo'
                ]);

                // Crear archivo candado ÚNICAMENTE tras inserción confirmada
                if ($ejecutado) {
                    @file_put_contents($lockFile, date('Y-m-d H:i:s') . " - Cuenta DEV-COORD-001 inicializada exitosamente.\n");
                    $exito = true;
                    unset($_SESSION['csrf_token']);
                } else {
                    $errores[] = 'No se pudo completar el registro en la base de datos.';
                }
            }
        } catch (PDOException $e) {
            // Registro seguro en log interno sin exponer detalles SQL al usuario
            error_log('[BD Error] Fallo al insertar coordinador provisional: ' . $e->getMessage());
            $errores[] = 'Ocurrió un error al procesar el registro en la base de datos. Por favor, revise el log del servidor.';
        }
    }
}

// 7. Generación de Token CSRF para el formulario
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
  <title>Inicialización de Coordinador (Desarrollo) | ASISTENCIA QR</title>
  <link rel="stylesheet" href="../assets/css/coordinador/global/inicializar_coordinador.css">
</head>
<body>

  <div class="card">
    <span class="badge">Entorno Local de Desarrollo</span>
    <h1>Inicializar Cuenta de Coordinador</h1>
    <p class="desc">
      Establece una contraseña segura para la primera cuenta de desarrollo. El acceso quedará bloqueado tras finalizar este procedimiento.
    </p>

    <?php if ($exito): ?>
      <div class="alert-success">
        <h2>¡Cuenta creada exitosamente!</h2>
        <p>
          El usuario <strong>DEV-COORD-001</strong> ha sido registrado en la base de datos con su contraseña encriptada mediante hash seguro.
        </p>
        <p>
          <em>El archivo candado de seguridad ha sido generado. Este asistente ya no puede ser ejecutado nuevamente.</em>
        </p>
        <a href="../coordinador/PanelCoordinador.php" class="btn-link">Ir al Panel del Coordinador</a>
      </div>
    <?php else: ?>

      <?php if (!empty($errores)): ?>
        <div class="alert-error">
          <ul>
            <?php foreach ($errores as $error): ?>
              <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="info-box">
        <div class="info-row">
          <span class="info-label">Identificador:</span>
          <span class="info-val">DEV-COORD-001</span>
        </div>
        <div class="info-row">
          <span class="info-label">Correo:</span>
          <span class="info-val">coordinador.dev@itsjc.edu.mx</span>
        </div>
        <div class="info-row">
          <span class="info-label">Nombre asignado:</span>
          <span class="info-val">Coordinador Desarrollo Local</span>
        </div>
        <div class="info-row">
          <span class="info-label">Rol:</span>
          <span class="info-val">Coordinador (id_rol = 1)</span>
        </div>
        <div class="info-row">
          <span class="info-label">Estado:</span>
          <span class="info-val">Activo</span>
        </div>
      </div>

      <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
          <label for="password">Definir Contraseña (mínimo 8 caracteres):</label>
          <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8" placeholder="••••••••">
        </div>

        <div class="form-group">
          <label for="password_confirm">Confirmar Contraseña:</label>
          <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password" minlength="8" placeholder="••••••••">
        </div>

        <button type="submit" class="btn">Guardar y Bloquear Inicializador</button>
      </form>
    <?php endif; ?>
  </div>

</body>
</html>