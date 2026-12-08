<?php
/**
 * Ficha Informativa y Creación de Contraseña del Alumno - ASISTENCIA QR
 * Archivo: activar_cuenta.php
 */
declare(strict_types=1);

// Cabeceras HTTP estrictas para prevenir almacenamiento en caché e historial sensible
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notificaciones.php';

iniciarSesionSegura();

// Si ya existe sesión activa de usuario autenticado, redirigir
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

// 1. Validar que exista el proceso temporal de activación en sesión
if (empty($_SESSION['activacion_alumno']) || !is_array($_SESSION['activacion_alumno'])) {
    notificarError('No hay un proceso de activación activo. Por favor, ingresa tu matrícula institucional.');
    redirigirPRG('matricula.php');
}

$matriculaSesion = (string) ($_SESSION['activacion_alumno']['matricula'] ?? '');

require_once __DIR__ . '/config/conexion.php';
if (!isset($pdo) || !($pdo instanceof PDO)) {
    die('Error de servicio: No se pudo conectar con la base de datos.');
}

$errores = $_SERVER['REQUEST_METHOD'] === 'GET' ? (array) ($_SESSION['activacion_errores'] ?? []) : [];
unset($_SESSION['activacion_errores']);

// Procesamiento POST: Creación de Contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar token CSRF
    $tokenRecibido = (string) ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tokenRecibido)) {
        $errores[] = 'Token de seguridad inválido o expirado. Recargue la página e intente nuevamente.';
    } else {
        $passNueva   = (string) ($_POST['contrasena_nueva'] ?? '');
        $passConfirm = (string) ($_POST['confirmar_contrasena'] ?? '');

        // Validaciones de contraseña
        $bytesPass = strlen($passNueva);
        if ($passNueva === '') {
            $errores[] = 'Por favor, crea una contraseña.';
        } elseif (mb_strlen($passNueva, 'UTF-8') < 8) {
            $errores[] = 'La contraseña debe contener al menos 8 caracteres.';
        } elseif ($bytesPass > 72) {
            $errores[] = 'La contraseña excede el límite de 72 bytes permitido por el algoritmo de seguridad BCRYPT.';
        }

        if ($passConfirm === '') {
            $errores[] = 'Por favor, confirma tu contraseña.';
        } elseif ($passNueva !== $passConfirm) {
            $errores[] = 'Las contraseñas ingresadas no coinciden.';
        }

        if (empty($errores)) {
            try {
                // Iniciar transacción con bloqueo de fila para evitar condiciones de carrera
                $pdo->beginTransaction();

                // Resolver dinámicamente el rol Alumno por nombre (sin fallback numérico)
                $stmtRol = $pdo->prepare("SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'alumno'");
                $stmtRol->execute();
                $rolesAlumno = $stmtRol->fetchAll(PDO::FETCH_COLUMN);

                if (count($rolesAlumno) !== 1) {
                    $pdo->rollBack();
                    unset($_SESSION['activacion_alumno']);
                    notificarError('Configuración de roles no válida en el sistema: no se pudo resolver unívocamente el rol Alumno.');
                    redirigirPRG('matricula.php');
                }
                $idRolAlumno = (int) $rolesAlumno[0];

                // 1. Bloquear y verificar al alumno en la tabla alumnos
                $stmtAlumno = $pdo->prepare('SELECT matricula, nombre, apellido_paterno, apellido_materno, telefono, correo_institucional, estado, contrasena FROM alumnos WHERE matricula = :mat LIMIT 1 FOR UPDATE');
                $stmtAlumno->execute([':mat' => $matriculaSesion]);
                $alumno = $stmtAlumno->fetch(PDO::FETCH_ASSOC);

                if (!$alumno || strtolower((string) $alumno['estado']) !== 'activo') {
                    $pdo->rollBack();
                    unset($_SESSION['activacion_alumno']);
                    notificarError('El alumno no existe o se encuentra inactivo. Acude a la coordinación.');
                    redirigirPRG('matricula.php');
                }

                // 2. Verificar que el valor antiguo en alumnos.contrasena sea '0' o ''
                $passAntigua = trim((string) $alumno['contrasena']);
                if ($passAntigua !== '0' && $passAntigua !== '') {
                    $pdo->rollBack();
                    unset($_SESSION['activacion_alumno']);
                    notificarError('El alumno presenta un registro de contraseña preexistente. Contacte a la coordinación.');
                    redirigirPRG('matricula.php');
                }

                // 3. Bloquear y verificar que no exista ya cuenta en usuarios
                $stmtUser = $pdo->prepare('SELECT numero_identificador FROM usuarios WHERE numero_identificador = :mat OR correo_institucional = :correo LIMIT 1 FOR UPDATE');
                $stmtUser->execute([
                    ':mat'    => $matriculaSesion,
                    ':correo' => $alumno['correo_institucional'],
                ]);
                if ($stmtUser->fetch()) {
                    $pdo->rollBack();
                    unset($_SESSION['activacion_alumno']);
                    notificarActualizacionExitosa('la cuenta del alumno', 'ya se encuentra registrada en el sistema. Por favor, inicia sesión');
                    redirigirPRG('login.php');
                }

                // 4. Insertar cuenta en usuarios
                $hash = password_hash($passNueva, PASSWORD_BCRYPT);
                $stmtInsert = $pdo->prepare('INSERT INTO usuarios (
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
                    :identificador,
                    :id_rol,
                    :nombre,
                    :apellido_paterno,
                    :apellido_materno,
                    :telefono,
                    :correo_institucional,
                    :contrasena_hash,
                    :estado
                )');

                $stmtInsert->execute([
                    ':identificador'       => $alumno['matricula'],
                    ':id_rol'              => $idRolAlumno,
                    ':nombre'              => $alumno['nombre'],
                    ':apellido_paterno'    => $alumno['apellido_paterno'],
                    ':apellido_materno'    => $alumno['apellido_materno'] !== '' ? $alumno['apellido_materno'] : null,
                    ':telefono'            => $alumno['telefono'],
                    ':correo_institucional' => $alumno['correo_institucional'],
                    ':contrasena_hash'     => $hash,
                    ':estado'              => 'Activo',
                ]);

                $pdo->commit();

                // Limpiar proceso temporal en sesión
                unset($_SESSION['activacion_alumno']);

                $nombreCompleto = trim($alumno['nombre'] . ' ' . $alumno['apellido_paterno']);
                notificarCreacionExitosa('la cuenta de estudiante para el alumno', "{$nombreCompleto} ({$matriculaSesion})");
                redirigirPRG('login.php');
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('[BD Error Activación Alumno]: ' . $e->getMessage());
                if ((string) $e->getCode() === '23000') {
                    unset($_SESSION['activacion_alumno']);
                    notificarError('La matrícula o el correo institucional ya se encuentran registrados en otra cuenta.');
                    redirigirPRG('login.php');
                }
                $errores[] = 'Ocurrió un error en el servidor al intentar registrar su contraseña.';
            }
        }
    }
    if (!empty($errores)) {
        $_SESSION['activacion_errores'] = $errores;
        redirigirPRG('activar_cuenta.php');
    }
}

// Obtener información académica del alumno para la ficha
try {
    $stmtFicha = $pdo->prepare('SELECT a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno,
                                       a.correo_institucional, a.telefono, a.semestre_actual,
                                       a.grupo_academico, a.sede_modalidad, a.estado,
                                       c.nombre AS nombre_carrera
                                  FROM alumnos a
                             LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
                                 WHERE a.matricula = :mat AND a.estado = "Activo"
                                 LIMIT 1');
    $stmtFicha->execute([':mat' => $matriculaSesion]);
    $alumnoInfo = $stmtFicha->fetch(PDO::FETCH_ASSOC);

    if (!$alumnoInfo) {
        unset($_SESSION['activacion_alumno']);
        notificarError('El alumno no fue encontrado o no está activo.');
        redirigirPRG('matricula.php');
    }
} catch (PDOException $e) {
    error_log('[BD Error Ficha Alumno]: ' . $e->getMessage());
    notificarError('Ocurrió un error al cargar la información del alumno. Inténtelo más tarde.');
    redirigirPRG('matricula.php');
}

// Generar nuevo token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$nombreCompleto = trim($alumnoInfo['nombre'] . ' ' . $alumnoInfo['apellido_paterno'] . ' ' . ($alumnoInfo['apellido_materno'] ?? ''));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tu Información | Asistencia QR</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="assets/css/compartido/login.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/login.css') ?>">
  <link rel="stylesheet" href="assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/mobile.css') ?>">
</head>

<body>

  <div class="activation-layout-wrapper">
    <!-- Tarjeta 1: Información del Estudiante -->
    <div class="activation-card activation-card-info">
      <div class="top-nav-bar">
        <a href="matricula.php" class="btn-back-link" aria-label="Volver a la consulta de matrícula">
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

      <div class="section-heading">
        <h2>Tu información</h2>
        <p>Verifica que los datos de tu registro sean correctos.</p>
      </div>

      <div class="student-status-badge">
        <span class="status-dot">●</span>
        <span>Alumno activo</span>
      </div>

      <!-- Ficha de Datos Personales y Académicos del Estudiante -->
      <table class="student-info-table">
        <tbody>
          <tr>
            <td class="label-cell">Matrícula</td>
            <td class="value-cell"><?= htmlspecialchars((string) $alumnoInfo['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
          <tr>
            <td class="label-cell">Nombre</td>
            <td class="value-cell"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
          <tr>
            <td class="label-cell">Correo</td>
            <td class="value-cell"><?= htmlspecialchars((string) $alumnoInfo['correo_institucional'], ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
          <tr>
            <td class="label-cell">Teléfono</td>
            <td class="value-cell"><?= htmlspecialchars((string) $alumnoInfo['telefono'], ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
          <tr>
            <td class="label-cell">Carrera</td>
            <td class="value-cell"><?= htmlspecialchars((string) ($alumnoInfo['nombre_carrera'] ?? 'Sin asignar'), ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
          <tr>
            <td class="label-cell">Semestre</td>
            <td class="value-cell"><?= htmlspecialchars((string) $alumnoInfo['semestre_actual'], ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
          <tr>
            <td class="label-cell">Grupo</td>
            <td class="value-cell"><?= htmlspecialchars((string) $alumnoInfo['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
          <tr>
            <td class="label-cell">Modalidad</td>
            <td class="value-cell"><?= htmlspecialchars((string) ($alumnoInfo['sede_modalidad'] ?? 'Escolarizado'), ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Tarjeta 2: Creación de Contraseña -->
    <div class="activation-card activation-card-form">
      <div id="seccionCrearPass" class="section-heading">
        <h2>Crea tu contraseña</h2>
        <p>Con ella podrás ingresar a tu cuenta de estudiante.</p>
      </div>

      <?= renderizarContenedorNotificaciones() ?>

      <?php if (!empty($errores)): ?>
        <div class="alert" role="alert">
          <button type="button" class="alert-close" data-dismiss-alert aria-label="Cerrar mensaje">&times;</button>
          <?php foreach ($errores as $error): ?>
            <span>• <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="activar_cuenta.php" id="formActivacion" class="form-validable" data-validar-form autocomplete="off" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
          <label for="contrasena_nueva" class="form-label">Contraseña nueva</label>
          <div class="input-wrapper input-no-icon">
            <input type="password" id="contrasena_nueva" name="contrasena_nueva" class="form-input form-input-clean" style="padding-right: 2.75rem;" placeholder="Crea una contraseña" required minlength="8" maxlength="72" autocomplete="new-password" data-validar="contrasena" data-etiqueta="La contraseña nueva">
            <button type="button" class="btn-toggle-password" data-toggle-password="#contrasena_nueva" aria-label="Mostrar u ocultar contraseña nueva" aria-pressed="false" style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); z-index: 5; pointer-events: auto; background: transparent; border: none; color: #9499ad; cursor: pointer; padding: 0.35rem; display: inline-flex; align-items: center; justify-content: center;">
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

        <div class="form-group">
          <label for="confirmar_contrasena" class="form-label">Confirmar contraseña</label>
          <div class="input-wrapper input-no-icon">
            <input type="password" id="confirmar_contrasena" name="confirmar_contrasena" class="form-input form-input-clean" style="padding-right: 2.75rem;" placeholder="Repite la contraseña" required minlength="8" maxlength="72" autocomplete="new-password" data-validar="contrasena" data-etiqueta="La confirmación de contraseña" data-coincide-con="#contrasena_nueva">
            <button type="button" class="btn-toggle-password" data-toggle-password="#confirmar_contrasena" aria-label="Mostrar u ocultar confirmación de contraseña" aria-pressed="false" style="position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%); z-index: 5; pointer-events: auto; background: transparent; border: none; color: #9499ad; cursor: pointer; padding: 0.35rem; display: inline-flex; align-items: center; justify-content: center;">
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
          <div id="feedbackPasswordMatch" style="font-size: 0.8rem; margin-top: 6px; min-height: 18px;"></div>
        </div>

        <button type="submit" id="btnSubmitActivacion" class="btn-submit">
          <span>Crear contraseña</span>
        </button>
      </form>

      <div class="footer-support-hint" style="text-align: left;">
        Si algún dato es incorrecto, solicita su corrección a coordinación.
      </div>
    </div>
  </div>

  <script src="assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/js/compartido/validaciones.js') ?>"></script>
  <script src="assets/js/compartido/activacion_cuenta.js?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/js/compartido/activacion_cuenta.js') ?>"></script>
  <script src="assets/js/compartido/mensajes_efimeros.js?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/js/compartido/mensajes_efimeros.js') ?>"></script>
</body>

</html>
