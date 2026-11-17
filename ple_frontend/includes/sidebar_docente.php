<?php

/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/includes/sidebar_docente.php
 *
 * Responsabilidad: Menú lateral izquierdo (Sidebar) 
 * para el Portal Docente de la PLE, con botón inferior de Cerrar sesión conectado
 * a `config/logout.php` de Asistencia-QR.
 */

declare(strict_types=1);

// Resaltado del enlace activo según la página en ejecución
$paginaActualPle        = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$esModuloCalificaciones = in_array($paginaActualPle, ['lista_calificaciones.php', 'calificaciones.php'], true);
?>
<aside class="ple-sidebar" aria-label="Navegación principal del Portal Docente PLE">
    <nav class="ple-sidebar-nav">
        <ul class="ple-nav-list">
            <!-- 1. Inicio (Casa) -->
            <li class="ple-nav-item">
                <a href="index.php" class="ple-nav-link <?= $esModuloCalificaciones ? '' : 'active' ?>" title="Inicio">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span>Inicio</span>
                </a>
            </li>

            <!-- 2. Mis Cursos (Birrete / Libro) -->
            <li class="ple-nav-item">
                <a href="index.php#mis-cursos" class="ple-nav-link" title="Mis Cursos">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                    <span>Mis Cursos</span>
                </a>
            </li>

            <!-- 3. Calificaciones (módulo independiente: lista de cursos -> Acta) -->
            <li class="ple-nav-item">
                <a href="lista_calificaciones.php" class="ple-nav-link <?= $esModuloCalificaciones ? 'active' : '' ?>"
                    title="Calificaciones">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 11l3 3L22 4"></path>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                    <span>Calificaciones</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Pie del Menú con Cerrar Sesión (misma lógica de config/logout.php de Asistencia-QR) -->
    <div class="ple-sidebar-footer">
        <a href="../../config/logout.php" class="ple-logout-link" title="Cerrar sesión del sistema">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <span>Cerrar sesión</span>
        </a>
    </div>
</aside>