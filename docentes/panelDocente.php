<?php
/**
 * Panel de Docente - Control de Asistencia QR
 */
// Seguridad modular: valida sesión activa y exige rol 2 (Docente)
require_once __DIR__ . '/../includes/auth_docente.php';

$nombreDocente   = $usuarioSesion['nombre'];
$apellidoDocente = $usuarioSesion['apellido_paterno'];
$nombreCompleto  = $usuarioSesion['nombre_completo'];
$correoDocente   = $usuarioSesion['correo'];
$iniciales       = $usuarioSesion['iniciales'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel del Docente | Control de Asistencia QR</title>
  <link rel="stylesheet" href="../assets/css/docente/global/panel_docente.css">
</head>
<body>
  <div class="dashboard-wrapper">
    <!-- Overlay móvil -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Menú Lateral -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-header">
        <div class="brand">
          <div class="brand-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="7" height="7"></rect>
              <rect x="14" y="3" width="7" height="7"></rect>
              <rect x="14" y="14" width="7" height="7"></rect>
              <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
          </div>
          <div class="brand-text">
            <h2>Asistencia QR</h2>
            <span>Portal Docente</span>
          </div>
        </div>
        <button type="button" class="close-sidebar-btn" id="closeSidebarBtn" aria-label="Cerrar menú">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <!-- Perfil Docente -->
      <div class="coordinator-profile">
        <div class="profile-avatar">
          <span><?= htmlspecialchars($iniciales) ?></span>
        </div>
        <div class="profile-info">
          <p class="profile-name"><?= htmlspecialchars($nombreCompleto) ?></p>
          <span class="profile-role">Docente de Inglés</span>
        </div>
      </div>

      <!-- Navegación -->
      <nav class="sidebar-nav">
        <div class="nav-section-title">Mi Espacio</div>
        <ul class="nav-list">
          <li class="nav-item active">
            <a href="#" class="nav-link-item">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
              </svg>
              <span>Mi Panel</span>
            </a>
          </li>
          <li class="nav-item">
            <a href="clases.php" class="nav-link-item">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
              <span>Mis Clases</span>
            </a>
          </li>
        </ul>
      </nav>

      <!-- Pie con Cerrar Sesión -->
      <div class="sidebar-footer">
        <a href="../config/logout.php" class="logout-link" title="Cerrar sesión">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
          </svg>
          <span>Cerrar Sesión</span>
        </a>
      </div>
    </aside>

    <!-- Contenido Principal -->
    <main class="main-content">
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Abrir menú">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <div class="header-title-box">
            <h1>Panel del Docente</h1>
            <p>Registro y consulta de asistencia docente</p>
          </div>
        </div>
        <div class="header-right">
          <span class="teacher-badge">Docente Activo</span>
        </div>
      </header>

      <div class="dashboard-body">
        <section class="welcome-card">
          <div class="welcome-content">
            <div class="welcome-badge">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
              </svg>
              <span>Espacio de Docente</span>
            </div>
            <h2>Hola, <?= htmlspecialchars($nombreCompleto) ?></h2>
            <p>
              Bienvenido al sistema de asistencia. Tu cuenta cuenta con el rol de Docente (Rol 2). Desde aquí podrás consultar tus horarios asignados y verificar tu registro de asistencia mediante código QR.
            </p>
          </div>
        </section>
      </div>
    </main>
  </div>
</body>
</html>
