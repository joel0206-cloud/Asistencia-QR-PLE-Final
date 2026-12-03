<?php
/**
 * Panel del Coordinador - Control de Asistencia QR
 * Conexión activa a la base de datos MySQL (control_asistencia_ingles)
 */

// Seguridad modular: valida sesión activa y exige rol 1 (Coordinador)
require_once __DIR__ . '/../includes/auth_coordinador.php';
require_once __DIR__ . '/../includes/notificaciones.php';

// Datos del usuario en sesión
$usuarioNombre   = $usuarioSesion['nombre'];
$usuarioApellido = $usuarioSesion['apellido_paterno'];
$usuarioEmail    = $usuarioSesion['correo'];
$nombreCoordinador = $usuarioSesion['nombre_completo'];
$iniciales       = $usuarioSesion['iniciales'];

// Buffer para requerir la conexión limpiamente sin interferir en la salida HTML
ob_start();
require_once __DIR__ . '/../config/conexion.php';
$msgConexion = ob_get_clean();

$dbNombre = isset($db) ? $db : 'control_asistencia_ingles';
$dbConectada = isset($pdo) && ($pdo instanceof PDO);

// Inicializar métricas reales desde la base de datos
$totalDocentes = 0;
$totalAlumnos = 0;
$totalCarreras = 0;
$totalNiveles = 0;
$totalGrupos = 0;
$totalPeriodos = 0;
$totalPeriodosArchivados = 0;
$totalAsignaciones = 0;
$asistenciasHoy = 0;
$incidenciasHoy = 0;

if ($dbConectada) {
  try {
    // 1. Docentes registrados (id_rol = 2)
    $stmtDocentes = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE id_rol = 2");
    $totalDocentes = (int) $stmtDocentes->fetchColumn();

    // 2. Alumnos registrados (Directorio de alumnos)
    $stmtAlumnos = $pdo->query("SELECT COUNT(*) FROM alumnos");
    $totalAlumnos = (int) $stmtAlumnos->fetchColumn();

    // 3. Total de carreras del módulo, sin excluir las inactivas
    $stmtCarreras = $pdo->query("SELECT COUNT(*) FROM carreras");
    $totalCarreras = (int) $stmtCarreras->fetchColumn();

    // 4. Total de niveles del módulo
    $stmtNiveles = $pdo->query("SELECT COUNT(*) FROM niveles");
    $totalNiveles = (int) $stmtNiveles->fetchColumn();

    // 5. Total de grupos del módulo (excluyendo grupos de periodos cerrados en historial)
    $stmtGrupos = $pdo->query("SELECT COUNT(*) FROM grupos g 
      WHERE NOT EXISTS (
        SELECT 1 FROM asignaciones_docente ad 
        JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo 
        WHERE ad.id_grupo = g.id_grupo AND p.estado = 'Cerrado'
      ) AND NOT EXISTS (
        SELECT 1 FROM asignaciones_alumno aa 
        JOIN periodos_escolares p2 ON p2.id_periodo = aa.id_periodo 
        WHERE aa.id_grupo = g.id_grupo AND p2.estado = 'Cerrado'
      )");
    $totalGrupos = (int) $stmtGrupos->fetchColumn();

    // 6. Periodos Escolares Activos (Vigentes: Activo + Pausado)
    $stmtPeriodos = $pdo->query("SELECT COUNT(*) FROM periodos_escolares WHERE estado IN ('Activo', 'Pausado')");
    $totalPeriodos = (int) $stmtPeriodos->fetchColumn();

    // 6.1 Periodos Escolares Terminados (Historial)
    $stmtHistorial = $pdo->query("SELECT COUNT(*) FROM periodos_escolares WHERE estado = 'Cerrado'");
    $totalPeriodosArchivados = (int) $stmtHistorial->fetchColumn();

    // 7. Total de asignaciones vigentes del periodo activo
    $stmtAsignaciones = $pdo->query("SELECT COUNT(*) FROM asignaciones_docente ad JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo WHERE p.estado IN ('Activo', 'Pausado')");
    $totalAsignaciones = (int) $stmtAsignaciones->fetchColumn();

    // 4. Asistencias de hoy con estado 'Asistencia'
    $stmtAsistencias = $pdo->query("SELECT COUNT(*) FROM asistencias WHERE DATE(fecha_registro) = CURDATE() AND estado_asistencia = 'Asistencia'");
    $asistenciasHoy = (int) $stmtAsistencias->fetchColumn();

    // 4. Incidencias de hoy (Faltas o Retardos)
    $stmtIncidencias = $pdo->query("SELECT COUNT(*) FROM asistencias WHERE DATE(fecha_registro) = CURDATE() AND estado_asistencia IN ('Falta', 'Retardo')");
    $incidenciasHoy = (int) $stmtIncidencias->fetchColumn();
  } catch (PDOException $e) {
    // En caso de que alguna tabla esté pendiente de inicialización
    error_log("Error al consultar métricas del coordinador: " . $e->getMessage());
  }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Panel del Coordinador | Control de Asistencia QR</title>
  <meta name="description"
    content="Panel de administración y supervisión del coordinador para el control de asistencia mediante código QR del programa de inglés.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos del Panel con Paleta Rosa y Armonías -->
  <link rel="stylesheet" href="../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/coordinador/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'inicio';
    require_once __DIR__ . '/../menu.php';
    ?>

    <!-- ==========================================================================
         2. Contenedor Principal (Main Area)
         ========================================================================== -->
    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">

      <!-- Encabezado Superior (Header) -->
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Alternar menú lateral"
            title="Alternar menú lateral">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <div class="header-title-box">
            <h1>Panel Principal</h1>
            <p>Supervisión y control del sistema académico</p>
          </div>
        </div>

        <div class="header-right">
          <!-- Identidad y Saludo al Coordinador Autenticado -->
          <div class="header-user-badge" title="Coordinador en sesión: <?= htmlspecialchars($nombreCoordinador) ?>">
            <div class="header-user-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($iniciales) ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Coordinador(a)</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreCoordinador) ?></span>
            </div>
          </div>

          <div class="header-date-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span id="currentDate">--</span>
          </div>
        </div>
      </header>

      <!-- Cuerpo del Dashboard -->
      <div class="dashboard-body">
        <!-- ====================================================================
             3. Área de Bienvenida
             ==================================================================== -->
        <section class="welcome-card">
          <div class="welcome-bg-image" style="background-image: url('../assets/img/logo/edificio.webp?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/img/logo/edificio.webp'), ENT_QUOTES, 'UTF-8') ?>');" aria-hidden="true"></div>
          <div class="welcome-overlay" aria-hidden="true"></div>
          <img src="../assets/img/logo/logo_tec.webp?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/img/logo/logo_tec.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" class="welcome-logo" width="64" height="64">
          <div class="welcome-content">
            <h2>Bienvenido al Panel del Coordinador</h2>
            <p>Aquí puedes administrar docentes, alumnos, periodos y consultar las asistencias.</p>
          </div>
        </section>

        <!-- ====================================================================
             4. Cuatro Tarjetas Informativas con Métricas en Vivo de la BD
             ==================================================================== -->
        <section class="cards-grid" aria-label="Tarjetas de acceso directo y estadísticas del sistema">

          <!-- Tarjeta 1: Total Docentes (Módulo implementado -> Enlace directo a gestión de docentes) -->
          <a href="docentes/AltaDocentes.php" class="info-card interactive-card" id="cardDocentes"
            aria-label="Docentes: <?= number_format($totalDocentes) ?>. Clic para abrir el módulo de gestión y alta de docentes.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Gestión de Docentes</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box docentes">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($totalDocentes) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

          <!-- Tarjeta: Directorio de Alumnos (Módulo Activo) -->
          <a href="alumnos/Index.php" class="info-card interactive-card" id="cardAlumnos"
            data-module-name="Directorio de Alumnos"
            aria-label="Alumnos: <?= number_format($totalAlumnos) ?> registrados. Clic para abrir el directorio de alumnos.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Gestión de Alumnos</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box alumnos">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($totalAlumnos) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

          <!-- Tarjeta: Gestión de Carreras (Módulo Activo) -->
          <a href="carreras/Index.php" class="info-card interactive-card" id="cardCarreras"
            data-module-name="Gestión de Carreras"
            aria-label="Gestión de Carreras: <?= number_format($totalCarreras) ?> carreras registradas. Clic para abrir el módulo de gestión de carreras.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Carreras Académicas</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box carreras">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                  <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($totalCarreras) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

          <!-- Tarjeta 2: Gestión de Niveles (Módulo Activo) -->
          <a href="niveles/Index.php" class="info-card interactive-card" id="cardNiveles"
            data-module-name="Gestión de Niveles"
            aria-label="Gestión de Niveles: <?= number_format($totalNiveles) ?> niveles registrados.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Niveles de Inglés</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box niveles">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                  <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($totalNiveles) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

          <!-- Tarjeta 3: Gestión de Grupos (Módulo Activo) -->
          <a href="grupos/Index.php" class="info-card interactive-card" id="cardGrupos"
            data-module-name="Gestión de Grupos"
            aria-label="Gestión de Grupos: <?= number_format($totalGrupos) ?> grupos registrados.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Grupos Académicos</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box grupos">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                  <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                  <line x1="8" y1="10" x2="16" y2="10"></line>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($totalGrupos) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

          <!-- Tarjeta 4: Periodos Escolares (Módulo Activo) -->
          <a href="periodos/Index.php" class="info-card interactive-card" id="cardPeriodos"
            data-module-name="Periodos Escolares"
            aria-label="Periodos Escolares: <?= number_format($totalPeriodos) ?> periodos activos.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Periodos Escolares</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box periodos">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                  <line x1="16" y1="2" x2="16" y2="6"></line>
                  <line x1="8" y1="2" x2="8" y2="6"></line>
                  <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($totalPeriodos) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

          <!-- Tarjeta 5: Historial de Periodos Terminados -->
          <a href="historial/Index.php" class="info-card interactive-card" id="cardHistorial"
            data-module-name="Historial de Periodos"
            aria-label="Historial de Periodos: <?= number_format($totalPeriodosArchivados) ?> periodos archivados.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Historial de Periodos</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box" style="background: rgba(219, 39, 119, 0.12); color: #db2777;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 14 14"></polyline>
                  <path d="M3.05 11a9 9 0 0 1 .5-2m17.4 0a9 9 0 0 1 .5 2"></path>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($totalPeriodosArchivados) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

          <!-- Tarjeta: Asignaciones Académicas (Módulo Integrado en Docentes) -->
          <a href="docentes/AltaDocentes.php#asignaciones" class="info-card interactive-card" id="cardAsignaciones"
            data-module-name="Asignaciones Académicas"
            aria-label="Asignaciones Académicas: <?= number_format($totalAsignaciones) ?> asignaciones registradas. Clic para gestionar asignaciones.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Asignaciones</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box asignaciones">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <!-- Birrete de graduación -->
                  <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                  <path d="M20 9.5v5"></path>
                  <!-- Cabeza -->
                  <circle cx="12" cy="11.5" r="3.5"></circle>
                  <!-- Cuerpo / Toga / Cuello en V -->
                  <path d="M4 22v-1.5c0-3 2.5-4.5 5.5-5.5l2.5 2.5 2.5-2.5c3 1 5.5 2.5 5.5 5.5v1.5"></path>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($totalAsignaciones) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

          <!-- Tarjeta 3: Asistencias Hoy (Módulo Activo -> Enlace a Historial de Clases) -->
          <a href="historial/Index.php?tab=clases" class="info-card interactive-card" id="cardAsistencias"
            data-module-name="Control de Asistencias"
            aria-label="Asistencias de Hoy: <?= number_format($asistenciasHoy) ?> registradas. Clic para consultar asistencias del ciclo.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Asistencias de Hoy</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box asistencias">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="9 11 12 14 22 4"></polyline>
                  <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($asistenciasHoy) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

          <!-- Tarjeta 4: Incidencias Registradas (Módulo Activo -> Enlace a Reportes Académicos) -->
          <a href="historial/Index.php?tab=reportes" class="info-card interactive-card" id="cardIncidencias"
            data-module-name="Incidencias e Inasistencias"
            aria-label="Incidencias / Inasistencias: <?= number_format($incidenciasHoy) ?> registradas hoy. Clic para consultar reportes e incidencias.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Incidencias / Inasistencias</h3>
              </div>
            </div>
            <div class="card-metric-row">
              <div class="card-icon-box incidencias">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
              </div>
              <div class="card-value-box">
                <span class="card-value"><?= number_format($incidenciasHoy) ?></span>
              </div>
            </div>
            <span class="card-nav-arrow" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
          </a>

        </section>

      </div>
    </main>
  </div>

  <!-- Notificación Toast para opciones de menú preparadas -->
  <div class="action-toast" id="actionToast" role="alert" aria-live="polite">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f472b6" stroke-width="2" stroke-linecap="round"
      stroke-linejoin="round">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="16" x2="12" y2="12"></line>
      <line x1="12" y1="8" x2="12.01" y2="8"></line>
    </svg>
    <span class="toast-message">Módulo en preparación</span>
  </div>

  <!-- Contenedor Centralizado de Notificaciones Flash -->
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Scripts del Panel -->
  <script src="../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/coordinador/panel_coordinador.js') ?>"></script>
</body>

</html>
