<?php
/**
 * Pase de Asistencia con Código QR - Portal Estudiantil
 * Archivo: estudiante/asistencia.php
 *
 * Permite al alumno activo escanear su código QR institucional
 * desde la cámara de su teléfono o computadora cuando su profesor
 * tiene abierta una sesión de pase de lista en línea.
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
if ($usuarioSesion === null) {
    redirigirLogin();
}

// 1. Verificar rol Alumno
$stmtRol = $pdo->prepare("SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'alumno'");
$stmtRol->execute();
$idRolAlumno = (int) $stmtRol->fetchColumn();

if ((int) $usuarioSesion['id_rol'] !== $idRolAlumno) {
    if ((int) $usuarioSesion['id_rol'] === 1) {
        header('Location: ../coordinador/PanelCoordinador.php');
        exit;
    } elseif ((int) $usuarioSesion['id_rol'] === 2) {
        header('Location: ../docentes/panel_docente.php');
        exit;
    }
    redirigirLogin();
}

// 2. Comprobar que el alumno esté activo
$matricula = (string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id']);
$stmtEstado = $pdo->prepare('SELECT a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno, a.estado
                               FROM alumnos a
                              WHERE a.matricula = :mat
                              LIMIT 1');
$stmtEstado->execute([':mat' => $matricula]);
$alumnoActual = $stmtEstado->fetch(PDO::FETCH_ASSOC);

if (!$alumnoActual || strtolower((string) $alumnoActual['estado']) !== 'activo') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    session_start();
    notificarError('Tu cuenta de estudiante se encuentra inactiva. Contacta a Coordinación.');
    header('Location: ../login.php');
    exit;
}

$nombreCompleto = trim($alumnoActual['nombre'] . ' ' . $alumnoActual['apellido_paterno'] . ' ' . ($alumnoActual['apellido_materno'] ?? ''));
$hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');

// 3. Buscar si el alumno tiene alguna sesión de clase activa hoy
$sqlSesion = "SELECT s.id_sesion, s.fecha_hora_inicio, s.estado AS estado_sesion,
                     g.nombre_grupo, COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                     p.nombre AS nombre_periodo,
                     CONCAT(d.nombre, ' ', d.apellido_paterno, IFNULL(CONCAT(' ', d.apellido_materno), '')) AS nombre_docente,
                     ad.dias_semana, ad.hora_inicio, ad.hora_fin,
                     ast.id_asistencia, ast.estado_asistencia, ast.fecha_hora_escaneo, ast.metodo_registro
                FROM asignaciones_alumno aa
                JOIN grupos g ON g.id_grupo = aa.id_grupo
           LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
                JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
                JOIN asignaciones_docente ad ON ad.id_grupo = aa.id_grupo AND ad.id_periodo = aa.id_periodo AND ad.estado = 'Activa'
                JOIN usuarios d ON d.numero_identificador = ad.numero_docente AND d.id_rol = 2
                JOIN sesiones_asistencia s ON s.id_asignacion_docente = ad.id_asignacion_docente AND s.estado = 'Iniciada'
           LEFT JOIN asistencias ast ON ast.id_sesion = s.id_sesion AND ast.matricula = aa.matricula
               WHERE aa.matricula = :matricula
                 AND g.estado = 'Activo'
                 AND p.estado = 'Activo'
                 AND aa.fecha_inicio <= :hoy_inicio
                 AND (aa.fecha_fin IS NULL OR aa.fecha_fin >= :hoy_fin)
                 AND SUBSTRING(s.fecha_hora_inicio, 1, 10) = :hoy_clase
               ORDER BY s.fecha_hora_inicio DESC
               LIMIT 1";

$stmtSesion = $pdo->prepare($sqlSesion);
$stmtSesion->execute([
    ':matricula' => $matricula,
    ':hoy_inicio' => $hoy,
    ':hoy_fin' => $hoy,
    ':hoy_clase' => $hoy
]);
$claseActiva = $stmtSesion->fetch(PDO::FETCH_ASSOC);

// Generar token CSRF para el formulario de escaneo
if (empty($_SESSION['csrf_asistencia_alumno'])) {
    $_SESSION['csrf_asistencia_alumno'] = bin2hex(random_bytes(32));
}
$csrf = (string) $_SESSION['csrf_asistencia_alumno'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pase de Asistencia QR | Portal Estudiantil</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/compartido/global/login.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/global/login.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/mobile.css') ?>">
  <style>
    .scanner-wrapper {
      margin-top: 1.25rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 1rem;
    }
    .video-viewport {
      position: relative;
      width: 100%;
      max-width: 380px;
      aspect-ratio: 4 / 3;
      border-radius: 18px;
      overflow: hidden;
      background: #0d0f17;
      border: 2px solid rgba(16, 185, 129, 0.4);
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5);
    }
    .video-viewport video {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .scan-reticle {
      position: absolute;
      inset: 18%;
      border: 2px dashed #10b981;
      border-radius: 14px;
      box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.45);
      pointer-events: none;
    }
    .scan-reticle::after {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 2px;
      background: #34d399;
      box-shadow: 0 0 8px #34d399;
      animation: scanLaser 2s infinite ease-in-out;
    }
    @keyframes scanLaser {
      0% { top: 0%; opacity: 0.8; }
      50% { top: 96%; opacity: 1; }
      100% { top: 0%; opacity: 0.8; }
    }
    .btn-camera-toggle {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      min-height: 46px;
      padding: 0.75rem 1.4rem;
      border-radius: 12px;
      background: #087a3d;
      color: #ffffff;
      font-weight: 700;
      font-size: 0.92rem;
      border: 1px solid #10b981;
      cursor: pointer;
      transition: all 0.2s ease;
      width: 100%;
      max-width: 320px;
    }
    .btn-camera-toggle:hover {
      background: #066331;
      transform: translateY(-1px);
    }
    .btn-camera-stop {
      background: rgba(220, 38, 38, 0.15);
      border-color: #ef4444;
      color: #fca5a5;
    }
    .btn-camera-stop:hover {
      background: rgba(220, 38, 38, 0.25);
    }
    .status-live-banner {
      display: flex;
      align-items: center;
      gap: 0.6rem;
      padding: 0.75rem 1rem;
      border-radius: 12px;
      background: rgba(16, 185, 129, 0.1);
      border: 1px solid rgba(16, 185, 129, 0.35);
      color: #34d399;
      font-size: 0.86rem;
      font-weight: 600;
      margin-bottom: 1.25rem;
    }
    .registered-success-card {
      padding: 1.5rem;
      border-radius: 16px;
      background: rgba(16, 185, 129, 0.08);
      border: 1px solid rgba(16, 185, 129, 0.4);
      text-align: center;
      margin-top: 1rem;
    }
    .registered-success-card h3 {
      color: #34d399;
      margin: 0.5rem 0 0.35rem;
      font-weight: 800;
      font-size: 1.15rem;
    }
    .registered-success-card p {
      color: #9499ad;
      font-size: 0.88rem;
      margin: 0.2rem 0;
    }
    .class-info-card {
      padding: 1.15rem;
      border-radius: 14px;
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid var(--surface-border);
      margin-bottom: 1.25rem;
    }
    .class-info-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 0.5rem;
    }
    .pulse-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #10b981;
      display: inline-block;
      box-shadow: 0 0 0 rgba(16, 185, 129, 0.7);
      animation: pulseGreen 1.8s infinite;
    }
    @keyframes pulseGreen {
      0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
      70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
      100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
  </style>
</head>

<body>
  <div class="login-container" style="max-width: 500px;">
    <?= renderizarContenedorNotificaciones() ?>

    <?php require_once __DIR__ . '/menu.php'; ?>

    <div class="brand-header" style="margin-top: 14px; margin-bottom: 20px;">
      <div class="brand-icon" style="background: #087a3d;">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7"></rect>
          <rect x="14" y="3" width="7" height="7"></rect>
          <rect x="14" y="14" width="7" height="7"></rect>
          <rect x="3" y="14" width="7" height="7"></rect>
        </svg>
      </div>
      <h1 style="font-size: 1.5rem;">Pase de Asistencia QR</h1>
      <p style="font-size: 0.88rem; color: #9499ad;">Hola, <strong><?= htmlspecialchars($alumnoActual['nombre'], ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>)</p>
    </div>

    <?php if ($claseActiva !== false): ?>
      <?php
        $yaRegistrado = !empty($claseActiva['id_asistencia']) && $claseActiva['estado_asistencia'] !== null;
      ?>
      <div class="status-live-banner">
        <span class="pulse-dot" aria-hidden="true"></span>
        <span>Pase de lista abierto en este momento</span>
      </div>

      <div class="class-info-card">
        <div class="class-info-header">
          <strong style="color: #fdf2f8; font-size: 1.05rem;">Grupo <?= htmlspecialchars((string) $claseActiva['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></strong>
          <span style="font-size: 0.78rem; padding: 0.2rem 0.55rem; border-radius: 99px; background: rgba(56, 189, 248, 0.15); color: #38bdf8; font-weight: 700; border: 1px solid rgba(56, 189, 248, 0.3);">
            <?= htmlspecialchars((string) $claseActiva['nombre_level'], ENT_QUOTES, 'UTF-8') ?>
          </span>
        </div>
        <p style="margin: 0.3rem 0; font-size: 0.85rem; color: #cbd5e1;">
          👨‍🏫 Docente: <strong><?= htmlspecialchars((string) $claseActiva['nombre_docente'], ENT_QUOTES, 'UTF-8') ?></strong>
        </p>
        <p style="margin: 0.2rem 0; font-size: 0.82rem; color: #9499ad;">
          🕒 <?= htmlspecialchars((string) $claseActiva['dias_semana'], ENT_QUOTES, 'UTF-8') ?>
          <?php if (!empty($claseActiva['hora_inicio']) && !empty($claseActiva['hora_fin'])): ?>
            (<?= htmlspecialchars(substr((string) $claseActiva['hora_inicio'], 0, 5) . ' a ' . substr((string) $claseActiva['hora_fin'], 0, 5) . ' hrs', ENT_QUOTES, 'UTF-8') ?>)
          <?php endif; ?>
        </p>
      </div>

      <?php if ($yaRegistrado): ?>
        <div class="registered-success-card">
          <div style="width: 48px; height: 48px; border-radius: 50%; background: rgba(16, 185, 129, 0.2); color: #34d399; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.5rem;">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
          </div>
          <h3>¡Asistencia Registrada!</h3>
          <p>Tu asistencia fue asentada correctamente en esta sesión.</p>
          <div style="display: inline-flex; gap: 0.5rem; margin-top: 0.75rem; flex-wrap: wrap; justify-content: center;">
            <span style="font-size: 0.8rem; padding: 0.3rem 0.75rem; border-radius: 8px; background: rgba(16, 185, 129, 0.15); color: #34d399; font-weight: 700;">
              Estado: <?= htmlspecialchars((string) $claseActiva['estado_asistencia'], ENT_QUOTES, 'UTF-8') ?>
            </span>
            <span style="font-size: 0.8rem; padding: 0.3rem 0.75rem; border-radius: 8px; background: rgba(255, 255, 255, 0.06); color: #cbd5e1;">
              Hora: <?= !empty($claseActiva['fecha_hora_escaneo']) ? htmlspecialchars(substr((string) $claseActiva['fecha_hora_escaneo'], 11, 5) . ' hrs', ENT_QUOTES, 'UTF-8') : 'Registrada' ?>
            </span>
          </div>
        </div>
      <?php else: ?>
        <div class="scanner-wrapper">
          <p style="color: #cbd5e1; font-size: 0.88rem; text-align: center; margin: 0;">
            Apunta la cámara de tu teléfono o computadora hacia tu credencial o código QR institucional.
          </p>

          <button type="button" id="btnIniciarCamara" class="btn-camera-toggle">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>
            <span>Activar cámara para escanear</span>
          </button>

          <button type="button" id="btnDetenerCamara" class="btn-camera-toggle btn-camera-stop" style="display: none;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            <span>Detener cámara</span>
          </button>

          <div class="video-viewport" id="contenedorVideo" style="display: none;">
            <video id="videoScanner" playsinline muted></video>
            <div class="scan-reticle"></div>
          </div>

          <div id="mensajeEstadoScanner" role="status" aria-live="polite" style="font-size: 0.86rem; font-weight: 600; text-align: center; min-height: 22px;"></div>

          <!-- Formulario Seguro de Envío de Asistencia -->
          <form action="procesar_asistencia.php" method="post" id="formAsistenciaEstudiante">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id_sesion" value="<?= (int) $claseActiva['id_sesion'] ?>">
            <input type="hidden" name="codigo_escaneado" id="inputCodigoEscaneado" value="">
          </form>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <div style="text-align: center; padding: 2.5rem 1.5rem; background: rgba(255, 255, 255, 0.02); border: 1px dashed var(--surface-border); border-radius: 18px;">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 0.75rem;">
          <circle cx="12" cy="12" r="10"></circle>
          <polyline points="12 6 12 12 16 14"></polyline>
        </svg>
        <h3 style="color: #f1f5f9; font-size: 1.1rem; margin-bottom: 0.4rem;">No hay pase de lista activo</h3>
        <p style="color: #9499ad; font-size: 0.88rem; line-height: 1.5; margin: 0;">
          En este momento tu profesor no tiene una sesión de pase de lista abierta para tu grupo. Cuando comience la clase, la cámara se habilitará aquí para que registres tu asistencia.
        </p>
        <button type="button" onclick="window.location.reload();" class="btn-camera-toggle" style="margin-top: 1.25rem; background: transparent; border-color: rgba(255, 255, 255, 0.15); color: #cbd5e1;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
          <span>Actualizar estado</span>
        </button>
      </div>
    <?php endif; ?>

  </div>

  <script>
    window.MATRICULA_ALUMNO_SESION = <?= json_encode((string) $matricula, JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="../assets/js/estudiante/lector_qr_alumno.js?v=<?= htmlspecialchars((string) time(), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>

</html>

