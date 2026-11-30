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
$inicialesAlumno = strtoupper(mb_substr((string) $alumnoActual['nombre'], 0, 1) . mb_substr((string) $alumnoActual['apellido_paterno'], 0, 1));

// Formateo de fecha institucional en español
$diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$diaNom = $diasSemana[(int) date('w')];
$diaNum = date('j');
$mesNom = $meses[(int) date('n')];
$anio = date('Y');
$fechaHoyEsp = "{$diaNom}, {$diaNum} de {$mesNom} de {$anio}";

// Métricas, funciones compartidas y estado de pase de lista en tiempo real
require_once __DIR__ . '/asistencia/ConsultasAsistencia.php';

// Consultar grupo de inglés en 3 estados:
// 1. Ciclo Activo (p.fecha_inicio <= hoy AND p.fecha_fin >= hoy)
// 2. Próximo Ciclo (p.fecha_inicio > hoy)
// 3. Ciclo Finalizado (último curso histórico concluido)
$hoyMexico = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');

$sqlGrupoInglesActivo = "SELECT g.nombre_grupo, COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                                p.nombre AS nombre_periodo, p.estado AS estado_periodo,
                                p.fecha_inicio AS periodo_inicio, p.fecha_fin AS periodo_fin,
                                CONCAT(u.nombre, ' ', u.apellido_paterno, IFNULL(CONCAT(' ', u.apellido_materno), '')) AS nombre_docente,
                                ad.dias_semana, ad.hora_inicio, ad.hora_fin
                           FROM asignaciones_alumno aa
                           JOIN grupos g ON g.id_grupo = aa.id_grupo
                           LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
                           JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
                           LEFT JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo AND ad.id_periodo = p.id_periodo AND ad.estado = 'Activa'
                           LEFT JOIN usuarios u ON u.numero_identificador = ad.numero_docente AND u.id_rol = 2
                          WHERE aa.matricula = :mat
                            AND aa.fecha_fin IS NULL
                            AND g.estado = 'Activo'
                            AND p.estado = 'Activo'
                            AND p.fecha_inicio <= :hoy_ini
                            AND p.fecha_fin    >= :hoy_fin
                          ORDER BY aa.fecha_inicio DESC, aa.id_asignacion_alumno DESC
                          LIMIT 1";
$stmtGrupoIngles = $pdo->prepare($sqlGrupoInglesActivo);
$stmtGrupoIngles->execute([
    ':mat'     => $matricula,
    ':hoy_ini' => $hoyMexico,
    ':hoy_fin' => $hoyMexico,
]);
$grupoInglesActual = $stmtGrupoIngles->fetch(PDO::FETCH_ASSOC) ?: null;
$estadoCicloIngles = $grupoInglesActual !== null ? 'activo' : 'ninguno';

if ($grupoInglesActual === null) {
    $sqlGrupoInglesProximo = "SELECT g.nombre_grupo, COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                                     p.nombre AS nombre_periodo, p.estado AS estado_periodo,
                                     p.fecha_inicio AS periodo_inicio, p.fecha_fin AS periodo_fin,
                                     CONCAT(u.nombre, ' ', u.apellido_paterno, IFNULL(CONCAT(' ', u.apellido_materno), '')) AS nombre_docente,
                                     ad.dias_semana, ad.hora_inicio, ad.hora_fin
                                FROM asignaciones_alumno aa
                                JOIN grupos g ON g.id_grupo = aa.id_grupo
                                LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
                                JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
                                LEFT JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo AND ad.id_periodo = p.id_periodo AND ad.estado = 'Activa'
                                LEFT JOIN usuarios u ON u.numero_identificador = ad.numero_docente AND u.id_rol = 2
                               WHERE aa.matricula = :mat
                                 AND aa.fecha_fin IS NULL
                                 AND g.estado = 'Activo'
                                 AND p.estado = 'Activo'
                                 AND p.fecha_inicio > :hoy_fut
                               ORDER BY p.fecha_inicio ASC, aa.id_asignacion_alumno DESC
                               LIMIT 1";
    $stmtGrupoProximo = $pdo->prepare($sqlGrupoInglesProximo);
    $stmtGrupoProximo->execute([
        ':mat'     => $matricula,
        ':hoy_fut' => $hoyMexico,
    ]);
    $grupoInglesActual = $stmtGrupoProximo->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($grupoInglesActual !== null) {
        $estadoCicloIngles = 'proximo';
    }
}

if ($grupoInglesActual === null) {
    $sqlGrupoInglesHistorico = "SELECT g.nombre_grupo, COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                                       p.nombre AS nombre_periodo, p.estado AS estado_periodo,
                                       p.fecha_inicio AS periodo_inicio, p.fecha_fin AS periodo_fin,
                                       CONCAT(u.nombre, ' ', u.apellido_paterno, IFNULL(CONCAT(' ', u.apellido_materno), '')) AS nombre_docente,
                                       ad.dias_semana, ad.hora_inicio, ad.hora_fin
                                  FROM asignaciones_alumno aa
                                  JOIN grupos g ON g.id_grupo = aa.id_grupo
                                  LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
                                  JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
                                  LEFT JOIN asignaciones_docente ad
                                    ON ad.id_asignacion_docente = (
                                        SELECT ad2.id_asignacion_docente
                                          FROM asignaciones_docente ad2
                                         WHERE ad2.id_grupo = g.id_grupo
                                           AND ad2.id_periodo = p.id_periodo
                                         ORDER BY (ad2.estado = 'Activa') DESC, ad2.id_asignacion_docente DESC
                                         LIMIT 1
                                    )
                                  LEFT JOIN usuarios u ON u.numero_identificador = ad.numero_docente AND u.id_rol = 2
                                 WHERE aa.matricula = :mat
                                 ORDER BY p.fecha_fin DESC, aa.id_asignacion_alumno DESC
                                 LIMIT 1";
    $stmtGrupoHistorico = $pdo->prepare($sqlGrupoInglesHistorico);
    $stmtGrupoHistorico->execute([':mat' => $matricula]);
    $grupoInglesActual = $stmtGrupoHistorico->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($grupoInglesActual !== null) {
        $estadoCicloIngles = 'finalizado';
    }
}

$etiquetaGrupoIngles = $grupoInglesActual !== null
    ? (formatearNombreGrupo((string) ($grupoInglesActual['nombre_grupo'] ?? '')) ?: 'Grupo')
    : '';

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

      <!-- Lado Derecho: Avatar, Nombre + Matrícula arriba y Fecha debajo -->
      <div class="student-hero-user">
        <div class="student-hero-avatar" aria-hidden="true">
          <span><?= htmlspecialchars($inicialesAlumno, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="student-hero-user-data">
          <div class="student-hero-name-row">
            <h3 class="student-hero-fullname" title="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></h3>
            <span class="student-matricula-badge"><?= htmlspecialchars((string) $alumnoActual['matricula'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-hero-meta">
            <span><?= htmlspecialchars($fechaHoyEsp, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
      </div>
    </header>

    <!-- Alerta en vivo si hay un pase de lista activo en este momento -->
    <?php if ($claseActiva !== null): ?>
      <?php $etiquetaGrupoAlerta = formatearNombreGrupo((string) ($claseActiva['nombre_grupo'] ?? '')) ?: 'Grupo'; ?>
      <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.85rem; padding: 1rem 1.35rem; border-radius: 16px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.45); box-shadow: var(--student-shadow-sm);">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: #10b981; box-shadow: 0 0 10px #10b981;" aria-hidden="true"></span>
          <div>
            <strong style="color: var(--student-primary); font-size: 0.98rem;">¡Pase de lista abierto en tu clase!</strong>
            <div style="color: var(--student-text-muted); font-size: 0.84rem; margin-top: 0.15rem;">
              <strong><?= htmlspecialchars($etiquetaGrupoAlerta, ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars((string) $claseActiva['nombre_level'], ENT_QUOTES, 'UTF-8') ?>) — Docente: <?= htmlspecialchars((string) $claseActiva['nombre_docente'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>
        <a href="asistencia/index.php" class="student-nav-link active" style="min-height: 40px; padding: 0.5rem 1.1rem; border-radius: 10px;">
          <span>Registrar Asistencia Ahora</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </a>
      </div>
    <?php endif; ?>

    <!-- Aviso reactivo en segundo plano -->
    <div id="avisoPaseLista"
         class="aviso-pase-lista"
         data-endpoint="asistencia/EstadoPaseLista.php"
         data-url-base="asistencia/index.php"
         hidden
         role="status"
         aria-live="polite"></div>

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
        <span style="font-size: 0.78rem; font-weight: 700; color: var(--student-primary); background: var(--student-accent-light); padding: 0.2rem 0.65rem; border-radius: 99px; border: 1px solid var(--student-border-accent);">
          Récord Global: <?= (int) $porcentajeAsistencia ?>% Cumplimiento
        </span>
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
            <span class="student-info-label">Carrera asignada</span>
            <span class="student-info-value"><?= htmlspecialchars((string) ($alumnoActual['nombre_carrera'] ?? 'Sin asignar'), ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Semestre actual</span>
            <span class="student-info-value"><?= htmlspecialchars((string) $alumnoActual['semestre_actual'], ENT_QUOTES, 'UTF-8') ?>° Semestre</span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Grupo de origen</span>
            <span class="student-info-value"><?= htmlspecialchars((string) $alumnoActual['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Modalidad</span>
            <span class="student-info-value"><?= htmlspecialchars((string) ($alumnoActual['sede_modalidad'] ?? 'Escolarizado'), ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
      </section>

      <!-- Tarjeta: Grupo de Inglés (Ciclo Activo / Próximo Ciclo / Ciclo Finalizado) -->
      <?php
      $tituloTarjetaGrupoIngles = match ($estadoCicloIngles) {
          'proximo'    => 'Grupo de Inglés — Próximo Ciclo',
          'finalizado' => 'Grupo de Inglés — Ciclo Finalizado',
          default      => 'Grupo de Inglés — Ciclo Activo',
      };
      $etiquetaFilaGrupoNivel = match ($estadoCicloIngles) {
          'proximo'    => 'Grupo y Nivel Asignado',
          'finalizado' => 'Último Grupo y Nivel Cursado',
          default      => 'Grupo y Nivel',
      };
      $fechaInicioProximoFmt = '';
      if ($estadoCicloIngles === 'proximo' && !empty($grupoInglesActual['periodo_inicio'])) {
          $rawIni = (string) $grupoInglesActual['periodo_inicio'];
          $fechaInicioProximoFmt = strlen($rawIni) >= 10
              ? substr($rawIni, 8, 2) . '/' . substr($rawIni, 5, 2) . '/' . substr($rawIni, 0, 4)
              : $rawIni;
      }
      ?>
      <section class="student-info-card" aria-labelledby="tituloGrupoIngles" style="grid-column: 1 / -1;">
        <div class="student-info-card-header">
          <h3 class="student-info-card-title" id="tituloGrupoIngles">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="2" y1="12" x2="22" y2="12"></line>
              <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
            </svg>
            <span><?= htmlspecialchars($tituloTarjetaGrupoIngles, ENT_QUOTES, 'UTF-8') ?></span>
          </h3>
          <?php if ($grupoInglesActual): ?>
            <?php if ($estadoCicloIngles === 'activo'): ?>
              <span style="font-size: 0.8rem; font-weight: 700; color: var(--student-primary, #0284c7); background: var(--student-accent-light, rgba(2, 132, 199, 0.1)); padding: 0.2rem 0.65rem; border-radius: 99px; border: 1px solid var(--student-border-accent, rgba(2, 132, 199, 0.3));">
                <?= htmlspecialchars((string) $grupoInglesActual['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?>
              </span>
            <?php elseif ($estadoCicloIngles === 'proximo'): ?>
              <span style="font-size: 0.78rem; font-weight: 700; color: var(--student-primary, #0284c7); background: var(--student-accent-light, rgba(2, 132, 199, 0.1)); padding: 0.2rem 0.65rem; border-radius: 99px; border: 1px solid var(--student-border-accent, rgba(2, 132, 199, 0.3));">
                <?= htmlspecialchars((string) $grupoInglesActual['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?><?= $fechaInicioProximoFmt !== '' ? ' · Inicia el ' . htmlspecialchars($fechaInicioProximoFmt, ENT_QUOTES, 'UTF-8') : '' ?>
              </span>
            <?php else: ?>
              <span style="font-size: 0.78rem; font-weight: 700; color: var(--student-text-muted, #64748b); background: rgba(148, 163, 184, 0.14); padding: 0.2rem 0.65rem; border-radius: 99px; border: 1px solid rgba(148, 163, 184, 0.32);">
                Último periodo: <?= htmlspecialchars((string) $grupoInglesActual['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?> (Concluido)
              </span>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <?php if ($grupoInglesActual): ?>
          <div class="student-info-rows">
            <div class="student-info-row">
              <span class="student-info-label"><?= htmlspecialchars($etiquetaFilaGrupoNivel, ENT_QUOTES, 'UTF-8') ?></span>
              <span class="student-info-value" style="color: var(--student-primary); font-size: 0.95rem;">
                <?= htmlspecialchars($etiquetaGrupoIngles, ENT_QUOTES, 'UTF-8') ?>
                <span style="font-size: 0.8rem; color: var(--student-text-muted); font-weight: normal;">(<?= htmlspecialchars((string) $grupoInglesActual['nombre_level'], ENT_QUOTES, 'UTF-8') ?>)</span>
              </span>
            </div>
            <div class="student-info-row">
              <span class="student-info-label">Docente titular</span>
              <span class="student-info-value"><?= !empty($grupoInglesActual['nombre_docente']) ? htmlspecialchars((string) $grupoInglesActual['nombre_docente'], ENT_QUOTES, 'UTF-8') : 'Asignado' ?></span>
            </div>
            <div class="student-info-row">
              <span class="student-info-label">Días y Horario de Clases</span>
              <span class="student-info-value">
                <?= htmlspecialchars((string) ($grupoInglesActual['dias_semana'] ?? 'Lunes a Viernes'), ENT_QUOTES, 'UTF-8') ?>
                <?php if (!empty($grupoInglesActual['hora_inicio']) && !empty($grupoInglesActual['hora_fin'])): ?>
                  · <?= htmlspecialchars(substr((string) $grupoInglesActual['hora_inicio'], 0, 5) . ' a ' . substr((string) $grupoInglesActual['hora_fin'], 0, 5) . ' hrs', ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </span>
            </div>
          </div>
        <?php else: ?>
          <div style="padding: 1.5rem 1rem; text-align: center; color: var(--student-text-muted); font-size: 0.88rem;">
            No tienes cursos de inglés registrados en el sistema. Contacta a la Coordinación de Lenguas Extranjeras si requieres inscripción.
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>

  <script src="../assets/js/compartido/mensajes_efimeros.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/compartido/mensajes_efimeros.js') ?>"></script>
  <script src="../assets/js/estudiante/aviso_pase_lista.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/estudiante/aviso_pase_lista.js') ?>"></script>
</body>

</html>

