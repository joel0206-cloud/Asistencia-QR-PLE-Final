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
                                    a.grupo_academico, a.sede_modalidad, a.imagen_alumno, a.estado,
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
$inicialesAlumno = strtoupper(mb_substr((string) $alumnoActual['nombre'], 0, 1) . mb_substr((string) $alumnoActual['apellido_paterno'], 0, 1));

// Resolver fotografía de perfil del alumno
$imagenAlumnoRel = trim((string) ($alumnoActual['imagen_alumno'] ?? ''));
$fotoAlumnoUrl = '';
if ($imagenAlumnoRel !== '') {
    $nombreArchivoFoto = basename($imagenAlumnoRel);
    $rutaFisicaFoto = __DIR__ . '/../assets/img/alumnos/' . $nombreArchivoFoto;
    if (is_file($rutaFisicaFoto)) {
        $fotoAlumnoUrl = '../assets/img/alumnos/' . rawurlencode($nombreArchivoFoto) . '?v=' . obtenerVersionRecurso($rutaFisicaFoto);
        $_SESSION['imagen_alumno'] = 'assets/img/alumnos/' . $nombreArchivoFoto;
    } else {
        unset($_SESSION['imagen_alumno']);
    }
} else {
    unset($_SESSION['imagen_alumno']);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Formateo de fecha institucional en español
$diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$diaNom = $diasSemana[(int) date('w')];
$diaNum = date('j');
$mesNom = $meses[(int) date('n')];
$anio = date('Y');
$fechaHoyEsp = "{$diaNom}, {$diaNum} de {$mesNom} de {$anio}";

// Consultar grupo de inglés activo
$stmtGrupoIngles = $pdo->prepare("SELECT g.nombre_grupo, COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                                         p.nombre AS nombre_periodo, p.estado AS estado_periodo,
                                         CONCAT(u.nombre, ' ', u.apellido_paterno, IFNULL(CONCAT(' ', u.apellido_materno), '')) AS nombre_docente,
                                         u.telefono AS telefono_docente,
                                         ad.dias_semana, ad.hora_inicio, ad.hora_fin
                                    FROM asignaciones_alumno aa
                                    JOIN grupos g ON g.id_grupo = aa.id_grupo
                                    LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
                                    JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
                                    LEFT JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo AND ad.id_periodo = p.id_periodo AND ad.estado = 'Activa'
                                    LEFT JOIN usuarios u ON u.numero_identificador = ad.numero_docente AND u.id_rol = 2
                                   WHERE aa.matricula = :mat AND p.estado IN ('Activo', 'Pausado') AND aa.fecha_fin IS NULL
                                   ORDER BY aa.fecha_inicio DESC LIMIT 1");
$stmtGrupoIngles->execute([':mat' => $matricula]);
$grupoInglesActual = $stmtGrupoIngles->fetch(PDO::FETCH_ASSOC);

// Métricas y estado de pase de lista en tiempo real
require_once __DIR__ . '/asistencia/ConsultasAsistencia.php';
$metricasAlumno = obtenerMetricasAlumno($pdo, $matricula);
$claseActiva = obtenerPaseListaAlumno($pdo, $matricula);
$porcentajeAsistencia = $metricasAlumno['porcentaje'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi Información | Portal Estudiantil</title>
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
  <link rel="stylesheet" href="../assets/css/estudiante/asistencia.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/estudiante/asistencia.css') ?>">
</head>

<body class="portal-estudiante">

  <div class="student-portal-wrapper">
    <?= renderizarContenedorNotificaciones() ?>

    <!-- Menú de Navegación del Portal Estudiantil -->
    <?php require_once __DIR__ . '/menu.php'; ?>

    <!-- 1. Banner Institucional con Bienvenida Integrada (Blanco y Verde ITSJC) -->
    <header class="student-hero-banner" aria-label="Bienvenida al portal del estudiante">
      <div class="student-hero-bg-image" style="background-image: url('../assets/img/logo/edificio.webp?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/img/logo/edificio.webp'), ENT_QUOTES, 'UTF-8') ?>');" aria-hidden="true"></div>

      <!-- Lado Izquierdo: Logotipo ITSJC y Bienvenida -->
      <div class="student-hero-brand">
        <div class="student-hero-crest" aria-hidden="true">
          <img src="../assets/img/logo/logo_tec.webp?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/img/logo/logo_tec.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" width="50" height="50">
        </div>
        <div class="student-hero-headings">
          <h2>Bienvenido al Panel del Estudiante</h2>
          <p>Consulta tus datos escolares, nivel de inglés y registra tu asistencia en tus clases.</p>
        </div>
      </div>
    </header>

    <!-- Alerta en vivo si hay un pase de lista activo en este momento -->
    <?php if ($claseActiva !== null): ?>
      <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.85rem; padding: 1rem 1.35rem; border-radius: 16px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.45); box-shadow: var(--student-shadow-sm);">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: #10b981; box-shadow: 0 0 10px #10b981;" aria-hidden="true"></span>
          <div>
            <strong style="color: var(--student-primary); font-size: 0.98rem;">¡Pase de lista abierto en tu clase!</strong>
            <div style="color: var(--student-text-muted); font-size: 0.84rem; margin-top: 0.15rem;">
              Grupo <strong><?= htmlspecialchars((string) $claseActiva['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars((string) $claseActiva['nombre_level'], ENT_QUOTES, 'UTF-8') ?>) — Docente: <?= htmlspecialchars((string) $claseActiva['nombre_docente'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>
        <a href="asistencia/index.php" class="student-nav-link active" style="min-height: 40px; padding: 0.5rem 1.1rem; border-radius: 10px;">
          <span>Registrar Asistencia Ahora</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </a>
      </div>
    <?php endif; ?>

    <!-- 2. Sección de Accesos Rápidos (Quick Cards) -->
    <section class="student-quick-grid" aria-label="Accesos rápidos del estudiante">
      <!-- Tarjeta: Pasar Asistencia con QR -->
      <a href="asistencia/index.php" class="student-quick-card is-featured">
        <div style="display: flex; align-items: center; gap: 0.85rem;">
          <div class="student-quick-icon green">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="7"></rect>
              <rect x="14" y="3" width="7" height="7"></rect>
              <rect x="14" y="14" width="7" height="7"></rect>
              <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
          </div>
          <div class="student-quick-info">
            <h4>PASAR ASISTENCIA</h4>
            <p>Abre la cámara o escanea tu credencial</p>
          </div>
        </div>
        <div class="student-quick-arrow" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </div>
      </a>

      <!-- Tarjeta: Mi Información Escolar -->
      <a href="#infoAcademica" class="student-quick-card">
        <div style="display: flex; align-items: center; gap: 0.85rem;">
          <div class="student-quick-icon blue">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
          </div>
          <div class="student-quick-info">
            <h4>DATOS ACADÉMICOS</h4>
            <p>Carrera, semestre y matrícula</p>
          </div>
        </div>
        <div class="student-quick-arrow" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </div>
      </a>

      <!-- Tarjeta: Historial de Asistencias -->
      <a href="asistencia/index.php" class="student-quick-card">
        <div style="display: flex; align-items: center; gap: 0.85rem;">
          <div class="student-quick-icon purple">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </div>
          <div class="student-quick-info">
            <h4>HISTORIAL DE CLASES</h4>
            <p>Revisa tus asistencias registradas</p>
          </div>
        </div>
        <div class="student-quick-arrow" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </div>
      </a>
    </section>

    <!-- 3. Resumen de Desempeño y Asistencia -->
    <section class="student-info-card" aria-label="Resumen de asistencia del estudiante">
      <div class="student-info-card-header">
        <div class="student-info-card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <span>Resumen de Asistencia en el Periodo</span>
        </div>
      </div>

      <div class="student-metrics-banner">
        <div class="student-metric-pill is-asistencia">
          <span class="lbl">Asistencias</span>
          <span class="val"><?= (int) $metricasAlumno['asistencias'] ?></span>
        </div>
        <div class="student-metric-pill is-falta">
          <span class="lbl">Faltas</span>
          <span class="val"><?= (int) $metricasAlumno['faltas'] ?></span>
        </div>
        <div class="student-metric-pill is-permiso">
          <span class="lbl">Permisos</span>
          <span class="val"><?= (int) $metricasAlumno['permisos'] ?></span>
        </div>
        <div class="student-metric-pill is-porcentaje">
          <span class="lbl">% Asistencia</span>
          <span class="val"><?= (int) $porcentajeAsistencia ?>%</span>
        </div>
      </div>
    </section>

    <!-- 4. Grids de Información del Alumno -->
    <div class="student-dashboard-grid" id="infoAcademica">
      <!-- Tarjeta: Datos Personales y de Contacto -->
      <section class="student-info-card" aria-labelledby="tituloDatosPersonales">
        <div class="student-info-card-header">
          <h3 class="student-info-card-title" id="tituloDatosPersonales">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <span>Datos Personales</span>
          </h3>
          <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.78rem; font-weight: 700; color: #10b981; background: rgba(16, 185, 129, 0.12); padding: 0.2rem 0.6rem; border-radius: 99px; border: 1px solid rgba(16, 185, 129, 0.35);">
            <span style="width: 7px; height: 7px; border-radius: 50%; background: #10b981;"></span>
            Activo
          </span>
        </div>

        <div class="student-profile-photo-box">
          <div class="student-profile-avatar-lg" id="studentProfileAvatarPreview" data-initials="<?= htmlspecialchars($inicialesAlumno, ENT_QUOTES, 'UTF-8') ?>" data-current-src="<?= htmlspecialchars($fotoAlumnoUrl, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($fotoAlumnoUrl !== ''): ?>
              <img src="<?= htmlspecialchars($fotoAlumnoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Fotografía de perfil de <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>">
            <?php else: ?>
              <span><?= htmlspecialchars($inicialesAlumno, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
          </div>
          <div class="student-profile-photo-controls">
            <span class="student-profile-photo-title">Fotografía de perfil</span>
            <span class="student-profile-photo-hint">JPG o PNG</span>
            <div class="student-profile-photo-actions">
              <form action="subir_foto.php" method="POST" enctype="multipart/form-data" id="formSubirFotoAlumno" class="student-photo-upload-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="accion" value="subir">
                <input type="file" name="foto_perfil" id="inputFotoPerfilAlumno" accept="image/jpeg,image/png,image/webp" class="visually-hidden-file">
                <label for="inputFotoPerfilAlumno" class="student-photo-btn">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                  </svg>
                  <span><?= $fotoAlumnoUrl !== '' ? 'Cambiar foto' : 'Subir foto' ?></span>
                </label>
                <div class="student-photo-preview-actions" id="studentPhotoPreviewActions" hidden>
                  <button type="submit" class="student-photo-btn student-photo-btn--save">Guardar</button>
                  <button type="button" class="student-photo-btn student-photo-btn--cancel" id="btnCancelarFotoAlumno">Cancelar</button>
                </div>
              </form>
              <?php if ($fotoAlumnoUrl !== ''): ?>
                <form action="subir_foto.php" method="POST" onsubmit="return confirm('¿Deseas quitar tu fotografía de perfil?');" class="student-photo-delete-form">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="accion" value="eliminar">
                  <button type="submit" class="student-photo-btn student-photo-btn--danger" title="Quitar fotografía actual">Quitar</button>
                </form>
              <?php endif; ?>
            </div>
            <p class="student-photo-error" id="studentPhotoError" role="alert" hidden></p>
          </div>
        </div>

        <div class="student-info-rows">
          <div class="student-info-row">
            <span class="student-info-label">Matrícula institucional</span>
            <span class="student-info-value font-mono"><?= htmlspecialchars((string) $alumnoActual['matricula'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Nombre completo</span>
            <span class="student-info-value"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Correo institucional</span>
            <span class="student-info-value" style="color: var(--student-primary);"><?= htmlspecialchars((string) $alumnoActual['correo_institucional'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Teléfono de contacto</span>
            <span class="student-info-value"><?= !empty($alumnoActual['telefono']) ? htmlspecialchars((string) $alumnoActual['telefono'], ENT_QUOTES, 'UTF-8') : 'No registrado' ?></span>
          </div>
          <div class="student-info-row" style="border-top: 1px dashed var(--student-border); padding-top: 0.75rem; margin-top: 0.35rem;">
            <span class="student-info-label">Seguridad</span>
            <a href="cambiar_contrasena.php" class="btn-back-link student-nav-link" style="min-height: 36px; padding: 0.45rem 0.95rem; font-size: 0.84rem; border: 1.5px solid var(--student-primary); border-radius: 10px; background: var(--student-accent-light); color: var(--student-primary); font-weight: 600;">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
              <span>Cambiar contraseña</span>
            </a>
          </div>
        </div>
      </section>

      <!-- Tarjeta: Información Escolar y Carrera -->
      <section class="student-info-card" aria-labelledby="tituloDatosEscolares">
        <div class="student-info-card-header">
          <h3 class="student-info-card-title" id="tituloDatosEscolares">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
              <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
            <span>Información Escolar</span>
          </h3>
        </div>

        <div class="student-info-rows">
          <div class="student-info-row">
            <span class="student-info-label">Carrera</span>
            <span class="student-info-value"><?= htmlspecialchars((string) ($alumnoActual['nombre_carrera'] ?? 'Sin asignar'), ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Semestre actual</span>
            <span class="student-info-value"><?= htmlspecialchars((string) $alumnoActual['semestre_actual'], ENT_QUOTES, 'UTF-8') ?>° Semestre</span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Grupo académico</span>
            <span class="student-info-value"><?= htmlspecialchars((string) $alumnoActual['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Modalidad</span>
            <span class="student-info-value"><?= htmlspecialchars((string) ($alumnoActual['sede_modalidad'] ?? 'Escolarizado'), ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
      </section>

      <!-- Tarjeta: Clases de Inglés -->
      <section class="student-info-card" aria-labelledby="tituloGrupoIngles">
        <div class="student-info-card-header">
          <h3 class="student-info-card-title" id="tituloGrupoIngles">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="2" y1="12" x2="22" y2="12"></line>
              <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
            </svg>
            <span>Grupo de Inglés</span>
          </h3>
          <?php if ($grupoInglesActual): ?>
            <span style="font-size: 0.8rem; font-weight: 700; color: #0284c7; background: rgba(2, 132, 199, 0.1); padding: 0.2rem 0.65rem; border-radius: 99px; border: 1px solid rgba(2, 132, 199, 0.3);">
              <?= htmlspecialchars((string) $grupoInglesActual['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?>
            </span>
          <?php endif; ?>
        </div>

        <?php if ($grupoInglesActual): ?>
          <div class="student-info-rows">
            <div class="student-info-row">
              <span class="student-info-label">Grupo y Nivel</span>
              <span class="student-info-value" style="color: var(--student-primary); font-size: 0.95rem;">
                Grupo <?= htmlspecialchars((string) $grupoInglesActual['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
                <span style="font-size: 0.8rem; color: var(--student-text-muted); font-weight: normal;">(<?= htmlspecialchars((string) $grupoInglesActual['nombre_level'], ENT_QUOTES, 'UTF-8') ?>)</span>
              </span>
            </div>
            <div class="student-info-row">
              <span class="student-info-label">Docente titular</span>
              <span class="student-info-value"><?= !empty($grupoInglesActual['nombre_docente']) ? htmlspecialchars((string) $grupoInglesActual['nombre_docente'], ENT_QUOTES, 'UTF-8') : 'Por asignar' ?></span>
            </div>
            <div class="student-info-row">
              <span class="student-info-label">Contacto del docente</span>
              <span class="student-info-value"><?= !empty($grupoInglesActual['telefono_docente']) ? htmlspecialchars((string) $grupoInglesActual['telefono_docente'], ENT_QUOTES, 'UTF-8') : 'No registrado' ?></span>
            </div>
            <div class="student-info-row">
              <span class="student-info-label">Días y Horario de Clases</span>
              <span class="student-info-value">
                <?= htmlspecialchars((string) ($grupoInglesActual['dias_semana'] ?? 'Por definir'), ENT_QUOTES, 'UTF-8') ?>
                <?php if (!empty($grupoInglesActual['hora_inicio']) && !empty($grupoInglesActual['hora_fin'])): ?>
                  · <?= htmlspecialchars(substr((string) $grupoInglesActual['hora_inicio'], 0, 5) . ' a ' . substr((string) $grupoInglesActual['hora_fin'], 0, 5) . ' hrs', ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </span>
            </div>
          </div>
        <?php else: ?>
          <div style="padding: 1.5rem 1rem; text-align: center; color: var(--student-text-muted); font-size: 0.88rem;">
            No tienes un grupo de inglés asignado para el periodo activo actual. Contacta a la Coordinación de Inglés si requieres inscripción.
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>

  <script src="../assets/js/compartido/mensajes_efimeros.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/compartido/mensajes_efimeros.js') ?>"></script>
  <script src="../assets/js/estudiante/aviso_pase_lista.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/estudiante/aviso_pase_lista.js') ?>"></script>
  <script>
    (function () {
      const input = document.getElementById('inputFotoPerfilAlumno');
      const previewBox = document.getElementById('studentProfileAvatarPreview');
      const previewActions = document.getElementById('studentPhotoPreviewActions');
      const btnCancelar = document.getElementById('btnCancelarFotoAlumno');
      const errorBox = document.getElementById('studentPhotoError');
      if (!input || !previewBox || !previewActions) return;

      const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
      let objectUrlActivo = null;

      function restaurarVistaPrevia() {
        if (objectUrlActivo) {
          URL.revokeObjectURL(objectUrlActivo);
          objectUrlActivo = null;
        }
        const srcActual = previewBox.dataset.currentSrc || '';
        const iniciales = previewBox.dataset.initials || '';
        previewBox.innerHTML = '';
        if (srcActual !== '') {
          const img = document.createElement('img');
          img.src = srcActual;
          img.alt = 'Fotografía de perfil';
          previewBox.appendChild(img);
        } else {
          const span = document.createElement('span');
          span.textContent = iniciales;
          previewBox.appendChild(span);
        }
        previewActions.hidden = true;
      }

      function mostrarError(msg) {
        if (!errorBox) return;
        errorBox.textContent = msg;
        errorBox.hidden = !msg;
      }

      input.addEventListener('change', function () {
        mostrarError('');
        const file = input.files && input.files[0];
        if (!file) {
          restaurarVistaPrevia();
          return;
        }
        if (!tiposPermitidos.includes(file.type)) {
          input.value = '';
          restaurarVistaPrevia();
          mostrarError('Formato no válido. Selecciona una imagen JPG, PNG o WEBP.');
          return;
        }
        if (objectUrlActivo) {
          URL.revokeObjectURL(objectUrlActivo);
        }
        objectUrlActivo = URL.createObjectURL(file);
        previewBox.innerHTML = '';
        const img = document.createElement('img');
        img.src = objectUrlActivo;
        img.alt = 'Vista previa de fotografía de perfil';
        previewBox.appendChild(img);
        previewActions.hidden = false;
      });

      if (btnCancelar) {
        btnCancelar.addEventListener('click', function () {
          input.value = '';
          mostrarError('');
          restaurarVistaPrevia();
        });
      }
    })();
  </script>
</body>

</html>

