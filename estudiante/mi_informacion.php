<?php
/**
 * Destino Provisional del Alumno - ASISTENCIA QR
 * Archivo: estudiante/mi_informacion.php
 *
 * NOTA TÉCNICA PARA COMPAÑERO DE EQUIPO:
 * - Esta vista es provisional como destino protegido tras el inicio de sesión del estudiante.
 * - CONTRATO DE SESIÓN VIGENTE:
 *     $_SESSION['usuario_id']           => Matrícula institucional (string, clave primaria en usuarios)
 *     $_SESSION['numero_identificador'] => Matrícula institucional (string)
 *     $_SESSION['matricula']            => Matrícula institucional (string)
 *     $_SESSION['id_rol']               => ID numérico del rol Alumno (int)
 *     $_SESSION['rol_nombre']           => 'Alumno'
 *     $_SESSION['nombre']               => Nombre de pila del alumno (string)
 *     $_SESSION['apellido_paterno']     => Primer apellido (string)
 *     $_SESSION['apellido_materno']     => Segundo apellido (string)
 *     $_SESSION['correo']               => Correo institucional @itsjc.edu.mx (string)
 * - SEGURIDAD POR PETICIÓN:
 *     Esta vista comprueba en CADA carga que el registro del alumno siga en estado 'Activo'
 *     en la tabla `alumnos`. Si coordinación lo desactiva, la sesión se expulsa inmediatamente.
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

// 1. Resolver rol Alumno dinámicamente y exigir coincidencia de rol
$stmtRol = $pdo->prepare("SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'alumno'");
$stmtRol->execute();
$idRolAlumno = (int) $stmtRol->fetchColumn();

if ($usuarioSesion['id_rol'] !== $idRolAlumno) {
    // Si no es alumno, redirigir al login o a su panel correspondiente
    if ($usuarioSesion['id_rol'] === 1) {
        header('Location: ../coordinador/PanelCoordinador.php');
        exit;
    } elseif ($usuarioSesion['id_rol'] === 2) {
        header('Location: ../docentes/panel_docente.php');
        exit;
    }
    redirigirLogin();
}

// 2. Comprobación OBLIGATORIA de estado ACTUAL en alumnos en cada petición protegida
$matricula = (string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id']);
$stmtEstado = $pdo->prepare('SELECT a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno,
                                    a.correo_institucional, a.telefono, a.semestre_actual,
                                    a.grupo_academico, a.sede_modalidad, a.estado,
                                    c.nombre AS nombre_carrera
                               FROM alumnos a
                          LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
                              WHERE a.matricula = :mat
                              LIMIT 1');
$stmtEstado->execute([':mat' => $matricula]);
$alumnoActual = $stmtEstado->fetch(PDO::FETCH_ASSOC);

if (!$alumnoActual || strtolower((string) $alumnoActual['estado']) !== 'activo') {
    // Si coordinación lo desactivó mientras la sesión estaba abierta, revocar acceso de inmediato
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    session_start();
    notificarError('Tu registro de estudiante se encuentra inactivo. La sesión ha sido finalizada.');
    header('Location: ../login.php');
    exit;
}

$nombreCompleto = trim($alumnoActual['nombre'] . ' ' . $alumnoActual['apellido_paterno'] . ' ' . ($alumnoActual['apellido_materno'] ?? ''));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi Información | Portal Estudiantil</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/compartido/login.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/login.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/mobile.css') ?>">
  <link rel="stylesheet" href="../assets/css/estudiante/asistencia.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/estudiante/asistencia.css') ?>">
</head>

<body>

  <div class="login-container" style="max-width: 520px;">
    <?= renderizarContenedorNotificaciones() ?>
    <?php require_once __DIR__ . '/menu.php'; ?>

    <div class="brand-header" style="margin-top: 10px;">
      <div class="brand-icon">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
      </div>
      <h1>¡Hola, <?= htmlspecialchars((string) $alumnoActual['nombre'], ENT_QUOTES, 'UTF-8') ?>!</h1>
      <p>Bienvenido a tu espacio de estudiante en Asistencia QR</p>
    </div>

    <div class="student-status-badge">
      <span>• Alumno activo</span>
    </div>

    <!-- Aviso reactivo de pase de lista abierto -->
    <div id="avisoPaseLista"
         class="aviso-pase-lista"
         data-endpoint="asistencia/EstadoPaseLista.php"
         data-url-base="asistencia/index.php"
         hidden
         role="status"
         aria-live="polite"></div>

    <!-- Acceso directo a Asistencia QR -->
    <div style="margin: 1.15rem 0 1.35rem;">
      <a href="asistencia/index.php" style="display: flex; align-items: center; justify-content: space-between; padding: 0.95rem 1.15rem; border-radius: 14px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.35); text-decoration: none; color: #34d399; font-weight: 700; transition: all 0.2s ease;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <div style="width: 38px; height: 38px; border-radius: 10px; background: #087a3d; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
          </div>
          <div>
            <div style="font-size: 0.95rem; color: #f1f5f9;">Pasar Asistencia con QR</div>
            <div style="font-size: 0.8rem; color: #9499ad; font-weight: 500;">Abre tu cámara y registra tu presencia en clase</div>
          </div>
        </div>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
      </a>
    </div>

    <div class="section-heading" style="margin-bottom: 14px;">
      <h2>Mi información académica</h2>
      <p>Datos personales e institucionales registrados en el sistema.</p>
    </div>

    <table class="student-info-table">
      <tbody>
        <tr>
          <td class="label-cell">Matrícula</td>
          <td class="value-cell"><?= htmlspecialchars((string) $alumnoActual['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
          <td class="label-cell">Nombre completo</td>
          <td class="value-cell"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
          <td class="label-cell">Correo institucional</td>
          <td class="value-cell"><?= htmlspecialchars((string) $alumnoActual['correo_institucional'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
          <td class="label-cell">Teléfono</td>
          <td class="value-cell"><?= htmlspecialchars((string) $alumnoActual['telefono'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
          <td class="label-cell">Carrera</td>
          <td class="value-cell"><?= htmlspecialchars((string) ($alumnoActual['nombre_carrera'] ?? 'Sin asignar'), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
          <td class="label-cell">Semestre</td>
          <td class="value-cell"><?= htmlspecialchars((string) $alumnoActual['semestre_actual'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
          <td class="label-cell">Grupo de origen</td>
          <td class="value-cell"><?= htmlspecialchars((string) $alumnoActual['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
          <td class="label-cell">Modalidad</td>
          <td class="value-cell"><?= htmlspecialchars((string) ($alumnoActual['sede_modalidad'] ?? 'Escolarizado'), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
      </tbody>
    </table>

    <div class="footer-support-hint" style="border-top: 1px solid rgba(255,255,255,0.06); padding-top: 14px;">
      <em>Destino provisional de login implementado. Próximamente tu panel completo con control de asistencia por QR estará disponible.</em>
    </div>
  </div>

  <script src="../assets/js/compartido/mensajes_efimeros.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/compartido/mensajes_efimeros.js') ?>"></script>
  <script src="../assets/js/estudiante/aviso_pase_lista.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/estudiante/aviso_pase_lista.js') ?>"></script>
</body>

</html>

