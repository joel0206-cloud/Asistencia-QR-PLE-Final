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
$nombreCompleto  = $usuarioSesion['nombre_completo'];
$iniciales       = $usuarioSesion['iniciales'];

// Buffer para requerir la conexión limpiamente sin interferir en la salida HTML
ob_start();
require_once __DIR__ . '/../config/conexion.php';
$msgConexion = ob_get_clean();

$dbNombre = isset($db) ? $db : 'control_asistencia_ingles';
$dbConectada = isset($pdo) && ($pdo instanceof PDO);

// Construcción segura del nombre del coordinador a mostrar en la interfaz
$partesNombre = array_filter([
  $usuarioSesion['nombre'] ?? '',
  $usuarioSesion['apellido_paterno'] ?? '',
  $usuarioSesion['apellido_materno'] ?? ''
], fn($p) => is_string($p) && trim($p) !== '');

if (!empty($partesNombre)) {
  $nombreCoordinador = implode(' ', $partesNombre);
} else {
  $nombreCoordinador = $nombreCompleto;
  // Si la sesión no contiene apellidos y hay conexión PDO, consultar de forma segura
  if ($dbConectada && !empty($usuarioSesion['numero_docente'])) {
    try {
      $stmtNom = $pdo->prepare("SELECT nombre, apellido_paterno, apellido_materno FROM usuarios WHERE numero_docente = :num LIMIT 1");
      $stmtNom->execute([':num' => $usuarioSesion['numero_docente']]);
      $uRow = $stmtNom->fetch(PDO::FETCH_ASSOC);
      if ($uRow) {
        $dbPartes = array_filter([
          $uRow['nombre'] ?? '',
          $uRow['apellido_paterno'] ?? '',
          $uRow['apellido_materno'] ?? ''
        ], fn($v) => is_string($v) && trim($v) !== '');
        if (!empty($dbPartes)) {
          $nombreCoordinador = implode(' ', $dbPartes);
        }
      }
    } catch (PDOException $e) {
      // Silencioso: conserva el nombre seguro
    }
  }
}

// Inicializar métricas reales desde la base de datos
$totalDocentes = 0;
$totalAlumnos = 0;
$totalCarreras = 0;
$totalNiveles = 0;
$totalGrupos = 0;
$totalPeriodos = 0;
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

    // 3. Carreras activas registradas
    $stmtCarreras = $pdo->query("SELECT COUNT(*) FROM carreras WHERE estado = 'Activo'");
    $totalCarreras = (int) $stmtCarreras->fetchColumn();

    // 4. Niveles registrados activos
    $stmtNiveles = $pdo->query("SELECT COUNT(*) FROM niveles WHERE estado = 'Activo'");
    $totalNiveles = (int) $stmtNiveles->fetchColumn();

    // 3. Grupos activos registrados
    $stmtGrupos = $pdo->query("SELECT COUNT(*) FROM grupos WHERE estado = 'Activo'");
    $totalGrupos = (int) $stmtGrupos->fetchColumn();

    // 4. Periodos escolares activos registrados
    $stmtPeriodos = $pdo->query("SELECT COUNT(*) FROM periodos_escolares WHERE estado = 'Activo'");
    $totalPeriodos = (int) $stmtPeriodos->fetchColumn();

    // 5. Asignaciones académicas activas (grupos con docente asignado)
    $stmtAsignaciones = $pdo->query("SELECT COUNT(*) FROM asignaciones_docente WHERE estado = 'Activa'");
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
  <link rel="stylesheet" href="../assets/css/coordinador/global/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/coordinador/global/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../assets/css/coordinador/global/mobile_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/coordinador/global/mobile_coordinador.css') ?>">
</head>

<body class="preload">

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'inicio';
    require_once __DIR__ . '/menu.php';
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
          <div class="welcome-content">
            <div class="welcome-badge">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
              </svg>
              <span>Centro de Gestión Académica</span>
            </div>
            <h2>Bienvenido al Panel del Coordinador</h2>
            <p>
              Sistema conectado en tiempo real. Gestiona el cuerpo docente, supervisa los niveles y grupos de inglés, y
              audita las asistencias escaneadas mediante códigos QR.
            </p>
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
                <h3>Docentes</h3>
              </div>
              <div class="card-icon-box docentes">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
              </div>
            </div>
            <div class="card-value-box">
              <span class="card-value"><?= number_format($totalDocentes) ?></span>
            </div>
            <div class="card-footer-info">
              <span class="status-badge-active">
                <span></span> Activo
              </span>
              <span class="card-action-cue">
                Gestionar docentes
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M5 12h14"></path>
                  <path d="M12 5l7 7-7 7"></path>
                </svg>
              </span>
            </div>
          </a>

          <!-- Tarjeta: Directorio de Alumnos (Módulo Activo) -->
          <a href="alumnos/Index.php" class="info-card interactive-card" id="cardAlumnos"
            data-module-name="Directorio de Alumnos"
            aria-label="Alumnos: <?= number_format($totalAlumnos) ?> registrados. Clic para abrir el directorio de alumnos.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Alumnos</h3>
              </div>
              <div class="card-icon-box alumnos">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
            </div>
            <div class="card-value-box">
              <span class="card-value"><?= number_format($totalAlumnos) ?></span>
            </div>
            <div class="card-footer-info">
              <span class="status-badge-active">
                <span></span> Activo
              </span>
              <span class="card-action-cue">
                Gestionar alumnos
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M5 12h14"></path>
                  <path d="M12 5l7 7-7 7"></path>
                </svg>
              </span>
            </div>
          </a>

          <!-- Tarjeta: Gestión de Carreras (Módulo Activo) -->
          <a href="carreras/Index.php" class="info-card interactive-card" id="cardCarreras"
            data-module-name="Gestión de Carreras"
            aria-label="Gestión de Carreras: <?= number_format($totalCarreras) ?> carreras activas registradas. Clic para abrir el módulo de gestión de carreras.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Carreras Académicas</h3>
              </div>
              <div class="card-icon-box carreras">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                  <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                </svg>
              </div>
            </div>
            <div class="card-value-box">
              <span class="card-value"><?= number_format($totalCarreras) ?></span>
            </div>
            <div class="card-footer-info">
              <span class="status-badge-active">
                <span></span> Activo
              </span>
              <span class="card-action-cue">
                Gestionar carreras
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M5 12h14"></path>
                  <path d="M12 5l7 7-7 7"></path>
                </svg>
              </span>
            </div>
          </a>

          <!-- Tarjeta 2: Gestión de Niveles (Módulo Activo) -->
          <a href="niveles/Index.php" class="info-card interactive-card" id="cardNiveles"
            data-module-name="Gestión de Niveles"
            aria-label="Gestión de Niveles: <?= number_format($totalNiveles) ?> niveles activos registrados.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Niveles de Inglés</h3>
              </div>
              <div class="card-icon-box niveles">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                  <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
              </div>
            </div>
            <div class="card-value-box">
              <span class="card-value"><?= number_format($totalNiveles) ?></span>
            </div>
            <div class="card-footer-info">
              <span class="status-badge-active">
                <span></span> Activo
              </span>
              <span class="card-action-cue">
                Gestionar niveles
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M5 12h14"></path>
                  <path d="M12 5l7 7-7 7"></path>
                </svg>
              </span>
            </div>
          </a>

          <!-- Tarjeta 3: Gestión de Grupos (Módulo Activo) -->
          <a href="grupos/Index.php" class="info-card interactive-card" id="cardGrupos"
            data-module-name="Gestión de Grupos"
            aria-label="Gestión de Grupos: <?= number_format($totalGrupos) ?> grupos registrados.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Grupos Académicos</h3>
              </div>
              <div class="card-icon-box grupos">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                  <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                  <line x1="8" y1="10" x2="16" y2="10"></line>
                </svg>
              </div>
            </div>
            <div class="card-value-box">
              <span class="card-value"><?= number_format($totalGrupos) ?></span>
            </div>
            <div class="card-footer-info">
              <span class="status-badge-active">
                <span></span> Activo
              </span>
              <span class="card-action-cue">
                Gestionar grupos
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M5 12h14"></path>
                  <path d="M12 5l7 7-7 7"></path>
                </svg>
              </span>
            </div>
          </a>

          <!-- Tarjeta 4: Periodos Escolares (Módulo Activo) -->
          <a href="periodos/Index.php" class="info-card interactive-card" id="cardPeriodos"
            data-module-name="Periodos Escolares"
            aria-label="Periodos Escolares: <?= number_format($totalPeriodos) ?> periodos activos registrados.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Periodos Escolares</h3>
              </div>
              <div class="card-icon-box periodos">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                  <line x1="16" y1="2" x2="16" y2="6"></line>
                  <line x1="8" y1="2" x2="8" y2="6"></line>
                  <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
              </div>
            </div>
            <div class="card-value-box">
              <span class="card-value"><?= number_format($totalPeriodos) ?></span>
            </div>
            <div class="card-footer-info">
              <span class="status-badge-active">
                <span></span> Activo
              </span>
              <span class="card-action-cue">
                Gestionar periodos
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M5 12h14"></path>
                  <path d="M12 5l7 7-7 7"></path>
                </svg>
              </span>
            </div>
          </a>

          <!-- Tarjeta: Asignaciones Académicas (Módulo Integrado en Docentes) -->
          <a href="docentes/AltaDocentes.php#asignaciones" class="info-card interactive-card" id="cardAsignaciones"
            data-module-name="Asignaciones Académicas"
            aria-label="Asignaciones Académicas: <?= number_format($totalAsignaciones) ?> grupos asignados. Clic para gestionar asignaciones.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Asignaciones</h3>
              </div>
              <div class="card-icon-box asignaciones">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                  <path d="M21 21v-2a4 4 0 0 0-3-3.87"></path>
                </svg>
              </div>
            </div>
            <div class="card-value-box">
              <span class="card-value"><?= number_format($totalAsignaciones) ?></span>
            </div>
            <div class="card-footer-info">
              <span class="status-badge-active">
                <span></span> Activo
              </span>
              <span class="card-action-cue">
                Gestionar asignaciones
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M5 12h14"></path>
                  <path d="M12 5l7 7-7 7"></path>
                </svg>
              </span>
            </div>
          </a>

          <!-- Tarjeta 3: Asistencias Hoy (Destino pendiente -> Notificación explicativa sin simular) -->
          <button type="button" class="info-card interactive-card is-pending" id="cardAsistencias"
            data-module-name="Control de Asistencias"
            aria-label="Asistencias de Hoy: <?= number_format($asistenciasHoy) ?> registradas. Módulo en preparación.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Asistencias de Hoy</h3>
              </div>
              <div class="card-icon-box asistencias">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="9 11 12 14 22 4"></polyline>
                  <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                </svg>
              </div>
            </div>
            <div class="card-value-box">
              <span class="card-value"><?= number_format($asistenciasHoy) ?></span>
            </div>
            <div class="card-footer-info">
              <span class="status-badge-pending">
                <span></span> Pendiente
              </span>
              <span class="card-action-cue pending">
                En preparación
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
              </span>
            </div>
          </button>

          <!-- Tarjeta 4: Incidencias Registradas (Destino pendiente -> Notificación explicativa sin simular) -->
          <button type="button" class="info-card interactive-card is-pending" id="cardIncidencias"
            data-module-name="Incidencias e Inasistencias"
            aria-label="Incidencias / Inasistencias: <?= number_format($incidenciasHoy) ?> registradas hoy. Módulo en preparación.">
            <div class="card-top">
              <div class="card-meta">
                <h3>Incidencias / Inasistencias</h3>
              </div>
              <div class="card-icon-box incidencias">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
              </div>
            </div>
            <div class="card-value-box">
              <span class="card-value"><?= number_format($incidenciasHoy) ?></span>
            </div>
            <div class="card-footer-info">
              <span class="status-badge-pending">
                <span></span> Pendiente
              </span>
              <span class="card-action-cue pending">
                En preparación
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
              </span>
            </div>
          </button>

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
  <script src="../assets/js/coordinador/global/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/coordinador/global/panel_coordinador.js') ?>"></script>
</body>

</html>