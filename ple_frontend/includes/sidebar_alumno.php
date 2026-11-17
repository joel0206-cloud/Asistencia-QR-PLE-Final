<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/includes/sidebar_alumno.php
 *
 * Responsabilidad: Menú lateral izquierdo (Sidebar) de navegación para el
 * Portal del Alumno de la PLE, con puente de retorno a `estudiante/mi_informacion.php`
 * y botón inferior de Cerrar sesión conectado a `config/logout.php` de Asistencia-QR.
 */

declare(strict_types=1);
?>
<aside class="ple-sidebar" aria-label="Navegación principal del Portal Alumno PLE">
  <nav class="ple-sidebar-nav">
    <ul class="ple-nav-list">
      <!-- 0. Puente de Retorno: Volver a Asistencia QR -->
      <li class="ple-nav-item ple-nav-item-return">
        <a href="../../estudiante/mi_informacion.php" class="ple-nav-link" title="Volver a Asistencia QR">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
          </svg>
          <span>Volver a Asistencia QR</span>
        </a>
      </li>

      <!-- 1. Inicio (Casa) -->
      <li class="ple-nav-item">
        <a href="index.php" class="ple-nav-link active" title="Inicio">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
          <span>Inicio</span>
        </a>
      </li>

      <!-- 2. Mis Cursos (Birrete / Libro) -->
      <li class="ple-nav-item">
        <a href="index.php#mis-cursos" class="ple-nav-link" title="Mis Cursos">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
          </svg>
          <span>Mis Cursos</span>
        </a>
      </li>
    </ul>
  </nav>

  <!-- Pie del Menú con Cerrar Sesión (misma lógica de config/logout.php de Asistencia-QR) -->
  <div class="ple-sidebar-footer">
    <a href="../../config/logout.php" class="ple-logout-link" title="Cerrar sesión del sistema">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
        <polyline points="16 17 21 12 16 7"></polyline>
        <line x1="21" y1="12" x2="9" y2="12"></line>
      </svg>
      <span>Cerrar sesión</span>
    </a>
  </div>
</aside>
