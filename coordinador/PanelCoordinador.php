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
$totalNiveles = 0;
$totalGrupos = 0;
$asistenciasHoy = 0;
$incidenciasHoy = 0;

if ($dbConectada) {
  try {
    // 1. Docentes registrados (id_rol = 2)
    $stmtDocentes = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE id_rol = 2");
    $totalDocentes = (int) $stmtDocentes->fetchColumn();

    // 2. Niveles registrados activos
    $stmtNiveles = $pdo->query("SELECT COUNT(*) FROM niveles WHERE estado = 'Activo'");
    $totalNiveles = (int) $stmtNiveles->fetchColumn();

    // 3. Grupos activos registrados
    $stmtGrupos = $pdo->query("SELECT COUNT(*) FROM grupos WHERE estado = 'Activo'");
    $totalGrupos = (int) $stmtGrupos->fetchColumn();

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

  <!-- Estilos del Panel con Paleta Rosa y Armonías -->
  <link rel="stylesheet" href="../assets/css/coordinador/global/panel_coordinador.css">
</head>

<body>

  <div class="dashboard-wrapper" id="dashboardWrapper">
    <!-- Restauración inmediata de preferencia para evitar salto visual (FOUC) -->
    <script>
      try {
        if (window.innerWidth > 860 && localStorage.getItem('asistencia_qr_sidebar_collapsed') === 'true') {
          document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('sidebar')?.classList.add('collapsed');
            document.getElementById('mainContent')?.classList.add('sidebar-collapsed');
            const btn = document.getElementById('collapseSidebarBtn');
            if (btn) {
              btn.setAttribute('aria-expanded', 'false');
              btn.setAttribute('aria-label', 'Expandir menú lateral');
              btn.setAttribute('title', 'Expandir menú lateral');
            }
          });
        }
      } catch (e) {}
    </script>

    <!-- Overlay para dispositivos móviles -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- ==========================================================================
         1. Menú Lateral (Sidebar)
         ========================================================================== -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-header">
        <div class="brand">
          <!-- Botón Cuadriculado para alternar / contraer menú lateral -->
          <button type="button" class="brand-icon-btn" id="collapseSidebarBtn" aria-label="Contraer o expandir menú lateral"
            title="Contraer o expandir menú lateral" aria-expanded="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="7"></rect>
              <rect x="14" y="3" width="7" height="7"></rect>
              <rect x="14" y="14" width="7" height="7"></rect>
              <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
          </button>
          <div class="brand-text">
            <h2>Asistencia QR</h2>
            <span>Coordinación de Inglés</span>
          </div>
        </div>

        <!-- Botón para cerrar drawer en móvil -->
        <button type="button" class="close-sidebar-btn" id="closeSidebarBtn" aria-label="Cerrar menú">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <!-- Perfil del Coordinador -->
      <div class="coordinator-profile" title="<?= htmlspecialchars($nombreCoordinador) ?>">
        <div class="profile-avatar">
          <span><?= htmlspecialchars($iniciales) ?></span>
        </div>
        <div class="profile-info">
          <p class="profile-name"><?= htmlspecialchars($nombreCoordinador) ?></p>
          <span class="profile-role">Coordinación Académica</span>
        </div>
      </div>

      <!-- Navegación Principal -->
      <nav class="sidebar-nav">
        <div class="nav-section-title">Navegación</div>
        <ul class="nav-list">
          <li class="nav-item active">
            <a href="#" class="nav-link-item" data-section="inicio" data-tooltip="Panel Principal">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
              </svg>
              <span>Panel Principal</span>
            </a>
          </li>

          <li class="nav-item">
            <a href="docentes/AltaDocentes.php" class="nav-link-item" data-section="docentes"
              data-tooltip="Gestión de Docentes">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
              <span>Gestión de Docentes</span>
            </a>
          </li>

          <li class="nav-item">
            <a href="niveles/Index.php" class="nav-link-item" data-section="niveles" data-tooltip="Gestión de Niveles">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
              </svg>
              <span>Gestión de Niveles</span>
            </a>
          </li>

          <li class="nav-item">
            <a href="grupos/Index.php" class="nav-link-item" data-section="grupos" data-tooltip="Gestión de Grupos">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                <line x1="8" y1="10" x2="16" y2="10"></line>
              </svg>
              <span>Gestión de Grupos</span>
            </a>
          </li>

          <li class="nav-item">
            <a href="#" class="nav-link-item" data-section="asistencias" data-tooltip="Control de Asistencias">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <polyline points="9 11 12 14 22 4"></polyline>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
              </svg>
              <span>Control de Asistencias</span>
              <span class="nav-tag pending">Pendiente</span>
            </a>
          </li>

          <li class="nav-item">
            <a href="#" class="nav-link-item" data-section="reportes" data-tooltip="Reportes y Métricas">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <line x1="18" y1="20" x2="18" y2="10"></line>
                <line x1="12" y1="20" x2="12" y2="4"></line>
                <line x1="6" y1="20" x2="6" y2="14"></line>
              </svg>
              <span>Reportes y Métricas</span>
              <span class="nav-tag pending">Pendiente</span>
            </a>
          </li>
        </ul>

        <div class="nav-section-title">Sistema</div>
        <ul class="nav-list">
          <li class="nav-item">
            <a href="#" class="nav-link-item" data-section="configuracion" data-tooltip="Ajustes Generales">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round">
                <circle cx="12" cy="12" r="3"></circle>
                <path
                  d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z">
                </path>
              </svg>
              <span>Ajustes Generales</span>
              <span class="nav-tag pending">Pendiente</span>
            </a>
          </li>
        </ul>
      </nav>

      <!-- Pie del Menú con Cerrar Sesión -->
      <div class="sidebar-footer">
        <a href="../config/logout.php" class="logout-link" title="Cerrar sesión del sistema" data-tooltip="Cerrar Sesión">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          <span>Cerrar Sesión</span>
        </a>
      </div>
    </aside>

    <!-- ==========================================================================
         2. Contenedor Principal (Main Area)
         ========================================================================== -->
    <main class="main-content" id="mainContent">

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

        <!-- ====================================================================
             5. Vista Informativa de Estado de Módulos
             ==================================================================== -->
        <section class="quick-overview-card">
          <div class="overview-header">
            <h3>Módulos del Sistema de Coordinación</h3>
            <span class="overview-tag">Base de Datos Conectada</span>
          </div>

          <div class="features-list">
            <!-- Módulo Disponible: Alta y Gestión Docente -->
            <a href="docentes/AltaDocentes.php" class="feature-item feature-item-interactive"
              title="Ir a Alta y Gestión Docente">
              <div class="feature-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="8.5" cy="7" r="4"></circle>
                  <line x1="20" y1="8" x2="20" y2="14"></line>
                  <line x1="23" y1="11" x2="17" y2="11"></line>
                </svg>
              </div>
              <div class="feature-text">
                <div class="feature-title-row">
                  <h4>Alta y Asignación Docente</h4>
                  <span class="module-status-badge available">Disponible</span>
                </div>
                <p>Registro de profesores, asignación de claves y vinculación con niveles de inglés.</p>
              </div>
            </a>

            <!-- Módulo Activo: Gestión de Niveles -->
            <a href="niveles/Index.php" class="feature-item">
              <div class="feature-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                  <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
              </div>
              <div class="feature-text">
                <div class="feature-title-row">
                  <h4>Gestión de Niveles</h4>
                  <span class="module-status-badge available">Disponible</span>
                </div>
                <p>Consulta, edición, activación/desactivación y exportación oficial de niveles de inglés.</p>
              </div>
            </a>

            <!-- Módulo Activo: Gestión de Grupos -->
            <a href="grupos/Index.php" class="feature-item feature-item-interactive"
              title="Ir a Gestión de Grupos">
              <div class="feature-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                  <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                  <line x1="8" y1="10" x2="16" y2="10"></line>
                </svg>
              </div>
              <div class="feature-text">
                <div class="feature-title-row">
                  <h4>Gestión de Grupos</h4>
                  <span class="module-status-badge available">Disponible</span>
                </div>
                <p>Gestiona los grupos académicos, consulta sus niveles y administra su estado.</p>
              </div>
            </a>

            <!-- Módulo Pendiente: Auditoría y Reportes -->
            <div class="feature-item feature-item-pending">
              <div class="feature-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="16" y1="13" x2="8" y2="13"></line>
                  <line x1="16" y1="17" x2="8" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
              </div>
              <div class="feature-text">
                <div class="feature-title-row">
                  <h4>Auditoría y Reportes</h4>
                  <span class="module-status-badge pending">Pendiente</span>
                </div>
                <p>Generación de reportes detallados y exportación de listas de asistencia para dirección.</p>
              </div>
            </div>
          </div>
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
  <script src="../assets/js/coordinador/global/panel_coordinador.js"></script>
</body>

</html>