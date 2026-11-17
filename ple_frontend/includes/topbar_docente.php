<?php

/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/includes/topbar_docente.php
 *
 * Responsabilidad: Barra Superior (Topbar) unificada para el Portal Docente de la PLE,
 * homologada visualmente con el widget de usuario y fecha de Asistencia-QR.
 */

declare(strict_types=1);

// 1. Formateo de fecha actual en español
$diasSemanaTopbar = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$mesesTopbar      = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$diaNomTopbar     = $diasSemanaTopbar[(int) date('w')];
$diaNumTopbar     = date('j');
$mesNomTopbar     = $mesesTopbar[(int) date('n')];
$anioTopbar       = date('Y');
$fechaHoyEspPle   = "{$diaNomTopbar}, {$diaNumTopbar} de {$mesNomTopbar} de {$anioTopbar}";

// 2. Variables de sesión del docente (nombre completo en mayúsculas, rol e iniciales)
$partesNombreTopbar = array_filter([
    $usuarioSesion['nombre'] ?? ($_SESSION['nombre'] ?? ''),
    $usuarioSesion['apellido_paterno'] ?? ($_SESSION['apellido_paterno'] ?? ''),
    $usuarioSesion['apellido_materno'] ?? ($_SESSION['apellido_materno'] ?? ''),
], static fn($p): bool => is_string($p) && trim($p) !== '');

$nombreCompletoRaw = !empty($partesNombreTopbar)
    ? implode(' ', $partesNombreTopbar)
    : (string) ($usuarioSesion['nombre_completo'] ?? 'DOCENTE');

$nombreDocenteTopbar    = mb_strtoupper(trim($nombreCompletoRaw), 'UTF-8');
$inicialesDocenteTopbar = (string) ($usuarioSesion['iniciales'] ?? 'DC');
?>
<header class="ple-topbar">
    <div class="ple-topbar-left">
        <button type="button" class="ple-menu-btn" aria-label="Alternar menú lateral">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        <div class="ple-topbar-brand" style="display: flex; align-items: center; gap: 0.75rem; margin-left: 1rem;">
            <h2 style="margin: 0; font-size: 1.25rem; color: #334155;">Plataforma PLE</h2>
            <span style="font-size: 0.85rem; color: #64748b; margin-top: 0.2rem;">Portal Docente</span>
        </div>
    </div>

    <div class="ple-topbar-right">
        <div class="ple-user-widget">
            <!-- 1. Perfil del Docente (Avatar + Rol + Nombre Completo) -->
            <div class="ple-user-profile">
                <div class="ple-avatar" aria-hidden="true">
                    <?= htmlspecialchars($inicialesDocenteTopbar, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="ple-user-info">
                    <span class="ple-user-role">DOCENTE</span>
                    <span class="ple-user-name"><?= htmlspecialchars($nombreDocenteTopbar, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>

            <!-- 2. Fecha Actual en Español -->
            <div class="ple-user-date">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span><?= htmlspecialchars($fechaHoyEspPle, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>
</header>
