<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Gestión de Grupos
 * Archivo: Index.php
 * Responsabilidad: Orquestador y punto de entrada canónico del módulo de grupos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';

require_once __DIR__ . '/ConsultasGrupos.php';
require_once __DIR__ . '/CrudGrupos.php';
require_once __DIR__ . '/ExportadorGrupos.php';

// 1. Manejo de descargas (XLSX, PDF, CSV) antes de enviar encabezados o contenido HTML
manejarExportacionesGrupos($pdo);

// 2. Control estricto de caché
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// 3. Inicialización de token CSRF
$csrfToken = obtenerCsrfTokenGrupos();

// Valores por defecto para el formulario modal de creación
$valoresFormCrear = [
    'id_nivel'     => '',
    'nombre_grupo' => '',
];

// Función auxiliar para construir URL de retorno conservando filtros de búsqueda en grupos
$construirUrlRetornoGrupos = function (): string {
    $params = [];
    $busq = trim((string) ($_GET['busqueda'] ?? $_POST['busqueda_actual'] ?? ''));
    $niv = trim((string) ($_GET['nivel'] ?? $_POST['nivel_actual'] ?? ''));
    $est = trim((string) ($_GET['estado'] ?? $_POST['estado_actual'] ?? ''));
    if ($busq !== '') {
        $params['busqueda'] = $busq;
    }
    if ($niv !== '') {
        $params['nivel'] = $niv;
    }
    if (in_array($est, ['Activo', 'Inactivo'], true)) {
        $params['estado'] = $est;
    }
    return 'Index.php' . (!empty($params) ? '?' . http_build_query($params) : '');
};

// 4. Procesamiento de peticiones POST con patrón PRG
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $urlRetorno = $construirUrlRetornoGrupos();

    if (isset($_POST['accion_crear_grupo'])) {
        $resCreacion = procesarCreacionGrupo($pdo);
        if ($resCreacion['exito'] !== null) {
            notificarCreacionExitosa('el grupo', (string) ($_POST['nombre_grupo'] ?? ''));
        } elseif (!empty($resCreacion['errores'])) {
            notificarError(implode('. ', $resCreacion['errores']));
        }
        redirigirPRG($urlRetorno);
    } elseif (isset($_POST['accion_editar_grupo'])) {
        $mensajeAccion = procesarEdicionGrupo($pdo);
        if ($mensajeAccion['tipo'] === 'exito') {
            notificarActualizacionExitosa('el grupo', $mensajeAccion['nombre'] ?? '');
        } else {
            notificarError($mensajeAccion['texto']);
        }
        redirigirPRG($urlRetorno);
    } elseif (isset($_POST['accion_toggle_estado'])) {
        $mensajeAccion = procesarToggleEstadoGrupo($pdo);
        if ($mensajeAccion['tipo'] === 'exito') {
            if ($mensajeAccion['accion'] === 'activar') {
                notificarActivacionExitosa('el grupo', $mensajeAccion['nombre'] ?? '');
            } else {
                notificarDesactivacionExitosa('el grupo', $mensajeAccion['nombre'] ?? '');
            }
        } else {
            notificarError($mensajeAccion['texto']);
        }
        redirigirPRG($urlRetorno);
    }
}

// 5. Carga de parámetros de búsqueda y filtros iniciales
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroNivel = trim((string) ($_GET['nivel'] ?? ''));
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
    $filtroEstado = '';
}

// 7. Carga de datos para la vista
$grupos = obtenerGrupos($pdo, $busqueda, $filtroNivel, $filtroEstado);
$stats = obtenerEstadisticasGrupos($pdo);
$nivelesActivos = obtenerNivelesParaSelector($pdo, true);
$todosNiveles = obtenerNivelesParaSelector($pdo, false);

// 8. Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="robots" content="noindex, nofollow">
    <title>Gestión de Grupos | Control de Asistencia QR</title>
    <meta name="description"
        content="Administración de grupos académicos del programa de inglés: alta libre, edición, vinculación con niveles y exportación oficial.">

    <!-- Estilos del Sistema -->
    <link rel="stylesheet" href="../../assets/css/coordinador/global/panel_coordinador.css">
    <link rel="stylesheet" href="../../assets/css/coordinador/grupos/grupos.css">

    <!-- Restauración inmediata de sidebar sin parpadeo visual -->
    <script>
      try {
        if (localStorage.getItem('asistencia_qr_sidebar_collapsed') === 'true' && window.innerWidth > 860) {
          document.addEventListener('DOMContentLoaded', function() {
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
</head>

<body>
    <div class="dashboard-wrapper" id="dashboardWrapper">
        <!-- Overlay para dispositivos móviles -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- ==================================================================
             1. Menú Lateral (Sidebar de Coordinador)
             ================================================================== -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="brand">
                    <button type="button" class="brand-icon-btn" id="collapseSidebarBtn"
                        aria-label="Contraer o expandir menú lateral" title="Contraer o expandir menú lateral"
                        aria-expanded="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="9" y1="3" x2="9" y2="21"></line>
                        </svg>
                    </button>
                    <div class="brand-text">
                        <span class="brand-title">ASISTENCIA QR</span>
                        <span class="brand-subtitle">Coordinación de Inglés</span>
                    </div>
                </div>

                <button type="button" class="close-sidebar-btn" id="closeSidebarBtn" aria-label="Cerrar menú">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- Perfil del Coordinador -->
            <div class="coordinator-profile" title="<?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?>">
                <div class="profile-avatar">
                    <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="profile-info">
                    <p class="profile-name"><?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?></p>
                    <span class="profile-role">Coordinación Académica</span>
                </div>
            </div>

            <!-- Navegación Principal -->
            <nav class="sidebar-nav">
                <div class="nav-section-title">Navegación</div>
                <ul class="nav-list">
                    <li class="nav-item">
                        <a href="../PanelCoordinador.php" class="nav-link-item" data-tooltip="Panel Principal">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                            <span>Panel Principal</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../docentes/AltaDocentes.php" class="nav-link-item" data-tooltip="Gestión de Docentes">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span>Gestión de Docentes</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../niveles/Index.php" class="nav-link-item" data-tooltip="Gestión de Niveles">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                            <span>Gestión de Niveles</span>
                        </a>
                    </li>

                    <!-- Módulo Actual Activo -->
                    <li class="nav-item active">
                        <a href="Index.php" class="nav-link-item" data-tooltip="Gestión de Grupos" aria-current="page">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                                <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                                <line x1="8" y1="10" x2="16" y2="10"></line>
                            </svg>
                            <span>Gestión de Grupos</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="#" class="nav-link-item" data-tooltip="Control de Asistencias">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="9 11 12 14 22 4"></polyline>
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                            </svg>
                            <span>Control de Asistencias</span>
                            <span class="nav-tag pending">Pendiente</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="#" class="nav-link-item" data-tooltip="Reportes y Métricas">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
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
                        <a href="#" class="nav-link-item" data-tooltip="Ajustes Generales">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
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

            <div class="sidebar-footer">
                <a href="../../config/logout.php" class="logout-link" title="Cerrar sesión del sistema">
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

        <!-- ==================================================================
             2. Contenedor Principal (Main Content)
             ================================================================== -->
        <main class="main-content" id="mainContent">
            <!-- Barra Superior Header -->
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
                        <h1>Gestión de Grupos</h1>
                        <p>Administración de grupos académicos y asignaciones</p>
                    </div>
                </div>

                <div class="header-right">
                    <!-- Identidad del Coordinador -->
                    <div class="header-user-badge" title="Coordinador en sesión: <?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="header-user-avatar" aria-hidden="true">
                            <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="header-user-details">
                            <span class="header-user-role">Coordinador(a)</span>
                            <span class="header-user-name"><?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <!-- Fecha Dinámica -->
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

            <div class="grupos-container">
                <!-- Breadcrumb -->
                <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
                    <a href="../PanelCoordinador.php" class="breadcrumb-link">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        </svg>
                        Panel Principal
                    </a>
                    <span class="breadcrumb-separator">/</span>
                    <span class="breadcrumb-current">Gestión de Grupos</span>
                </nav>

                <!-- Cabecera del Módulo -->
                <div class="module-header">
                    <div class="module-title">
                        <h2>
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                                stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);">
                                <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                                <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                                <line x1="8" y1="10" x2="16" y2="10"></line>
                            </svg>
                            Directorio y Control de Grupos
                        </h2>
                        <p>Consulte, registre y administre los grupos académicos organizados por nivel en el programa de inglés.</p>
                    </div>

                    <button type="button" class="btn-primary-action" id="btnAbrirCrearGrupo">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Registrar Nuevo Grupo
                    </button>
                </div>

                <!-- Mensajes de Alerta Post-Acción -->


                <!-- Métricas Resumen -->
                <div class="stats-grid">
                    <div class="stat-chip">
                        <div class="stat-chip-icon primary">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                                <line x1="8" y1="10" x2="16" y2="10"></line>
                            </svg>
                        </div>
                        <div class="stat-chip-info">
                            <span class="stat-chip-label">Total de Grupos</span>
                            <span class="stat-chip-value"><?= number_format($stats['total']) ?></span>
                        </div>
                    </div>

                    <div class="stat-chip">
                        <div class="stat-chip-icon success">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                        </div>
                        <div class="stat-chip-info">
                            <span class="stat-chip-label">Grupos Activos</span>
                            <span class="stat-chip-value"><?= number_format($stats['activos']) ?></span>
                        </div>
                    </div>

                    <div class="stat-chip">
                        <div class="stat-chip-icon muted">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                            </svg>
                        </div>
                        <div class="stat-chip-info">
                            <span class="stat-chip-label">Grupos Inactivos</span>
                            <span class="stat-chip-value"><?= number_format($stats['inactivos']) ?></span>
                        </div>
                    </div>

                    <div class="stat-chip">
                        <div class="stat-chip-icon info">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                        </div>
                        <div class="stat-chip-info">
                            <span class="stat-chip-label">Niveles con Grupos</span>
                            <span class="stat-chip-value"><?= number_format($stats['niveles_con_grupos']) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Barra de Herramientas: Búsqueda, Filtros y Exportaciones -->
                <div class="toolbar-card">
                    <div class="toolbar-form">
                        <div class="toolbar-filters">
                            <div class="search-box">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <input type="text" id="buscarGrupoInput" class="search-input"
                                    placeholder="Buscar por nombre de grupo o nivel…"
                                    value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                                    aria-label="Buscar grupos">
                            </div>

                            <select id="filtroNivelSelect" class="filter-select" aria-label="Filtrar por nivel">
                                <option value="todos">Todos los niveles</option>
                                <?php foreach ($todosNiveles as $nl): ?>
                                    <option value="<?= (int) $nl['id_nivel'] ?>" <?= ((string) $nl['id_nivel'] === $filtroNivel) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($nl['nombre_level'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <select id="filtroEstadoSelect" class="filter-select" aria-label="Filtrar por estado">
                                <option value="todos" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos los estados</option>
                                <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Solo Activos</option>
                                <option value="Inactivo" <?= $filtroEstado === 'Inactivo' ? 'selected' : '' ?>>Solo Inactivos</option>
                            </select>

                            <a href="Index.php" class="btn-filter-reset" title="Restablecer filtros">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                                    <path d="M3 3v5h5"></path>
                                </svg>
                                Limpiar
                            </a>
                        </div>

                        <div class="toolbar-actions">
                            <!-- Botones Oficiales de Exportación (Skill: exportaciones-reportes) -->
                            <div class="export-btn-group" role="group" aria-label="Exportar datos de grupos">
                                <a href="Index.php?exportar=xlsx" class="btn-export excel" id="btnExportExcel" title="Exportar a Microsoft Excel (.xlsx)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="8" y1="13" x2="16" y2="13"></line>
                                        <line x1="8" y1="17" x2="16" y2="17"></line>
                                    </svg>
                                    Excel (.xlsx)
                                </a>

                                <a href="Index.php?exportar=pdf" class="btn-export pdf" id="btnExportPdf" title="Exportar reporte en PDF (.pdf)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <circle cx="10" cy="13" r="2"></circle>
                                    </svg>
                                    PDF (.pdf)
                                </a>

                                <a href="Index.php?exportar=csv" class="btn-export csv" id="btnExportCsv" title="Exportar a valores separados por comas (.csv)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="12" y1="18" x2="12" y2="12"></line>
                                        <line x1="9" y1="15" x2="15" y2="15"></line>
                                    </svg>
                                    CSV (.csv)
                                </a>
                            </div>

                            <span id="contadorGrupos" style="font-size: 0.86rem; color: var(--text-muted); font-weight: 600;">
                                Mostrando <?= count($grupos) ?> de <?= $stats['total'] ?> grupos
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Tabla de Grupos -->
                <div class="table-card">
                    <div class="table-responsive">
                        <table class="custom-table" id="tablaGrupos">
                            <thead>
                                <tr>
                                    <th style="width: 80px;">ID</th>
                                    <th style="width: 140px;">Nivel Asociado</th>
                                    <th>Nombre del Grupo</th>
                                    <th style="width: 130px;">Estado</th>
                                    <th style="width: 180px;">Asignaciones</th>
                                    <th style="width: 220px; text-align: center;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($grupos)): ?>
                                    <?php foreach ($grupos as $g): ?>
                                        <tr class="fila-grupo"
                                            data-id="<?= (int) $g['id_grupo'] ?>"
                                            data-id-nivel="<?= (int) $g['id_nivel'] ?>"
                                            data-nombre-nivel="<?= htmlspecialchars($g['nombre_level'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-estado="<?= htmlspecialchars($g['estado'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-dependencias="<?= (int) (($g['total_alumnos'] ?? 0) + ($g['total_docentes'] ?? 0)) ?>">
                                            <td style="font-weight: 700; color: var(--text-muted);">
                                                #<?= (int) $g['id_grupo'] ?>
                                            </td>
                                            <td>
                                                <span class="badge-nivel">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                                                    </svg>
                                                    <?= htmlspecialchars($g['nombre_level'] ?? 'Sin nivel', ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="nombre-grupo-cell">
                                                    <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($g['estado'] === 'Activo'): ?>
                                                    <span class="status-badge activo">
                                                        <span></span> Activo
                                                    </span>
                                                <?php else: ?>
                                                    <span class="status-badge inactivo">
                                                        <span></span> Inactivo
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.88rem; color: var(--text-muted);">
                                                    <?= (int) ($g['total_alumnos'] ?? 0) ?> alumno(s) / <?= (int) ($g['total_docentes'] ?? 0) ?> docente(s)
                                                </span>
                                            </td>
                                            <td>
                                                <div class="table-actions-cell" style="justify-content: center;">
                                                    <!-- Botón Editar -->
                                                    <button type="button" class="btn-table-action edit btn-editar-grupo"
                                                        data-id="<?= (int) $g['id_grupo'] ?>"
                                                        data-id-nivel="<?= (int) $g['id_nivel'] ?>"
                                                        data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                                        title="Editar datos del grupo">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                        </svg>
                                                        Editar
                                                    </button>

                                                    <!-- Botón Activar / Desactivar -->
                                                    <?php if ($g['estado'] === 'Activo'): ?>
                                                        <button type="button" class="btn-table-action toggle-deactivate btn-toggle-estado-grupo"
                                                            data-id="<?= (int) $g['id_grupo'] ?>"
                                                            data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-estado="Activo"
                                                            data-dependencias="<?= (int) (($g['total_alumnos'] ?? 0) + ($g['total_docentes'] ?? 0)) ?>"
                                                            title="Desactivar grupo">
                                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                <circle cx="12" cy="12" r="10"></circle>
                                                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                                                            </svg>
                                                            Desactivar
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button" class="btn-table-action toggle-activate btn-toggle-estado-grupo"
                                                            data-id="<?= (int) $g['id_grupo'] ?>"
                                                            data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-estado="Inactivo"
                                                            data-dependencias="<?= (int) (($g['total_alumnos'] ?? 0) + ($g['total_docentes'] ?? 0)) ?>"
                                                            title="Activar grupo">
                                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                                            </svg>
                                                            Activar
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <!-- Estado Vacío Inicial cuando no hay grupos registrados -->
                        <?php if (empty($grupos)): ?>
                            <div class="empty-state-card" id="estadoVacioGrupos">
                                <div class="empty-state-icon">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                                        <line x1="8" y1="10" x2="16" y2="10"></line>
                                    </svg>
                                </div>
                                <h3>No se encontraron grupos registrados</h3>
                                <p>Actualmente no hay grupos en la base de datos o ningún registro coincide con los filtros aplicados. Puede dar de alta el primer grupo fácilmente.</p>
                                <button type="button" class="btn-primary-action" id="btnAbrirCrearGrupoVacio">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="12" y1="5" x2="12" y2="19"></line>
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                    </svg>
                                    Registrar Primer Grupo
                                </button>
                            </div>
                        <?php endif; ?>

                        <!-- Mensaje de sin resultados en filtros dinámicos JS -->
                        <div class="empty-state-card" id="sinResultadosFiltro" style="display: none;">
                            <div class="empty-state-icon" style="background: #f1f5f9; color: #64748b;">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                            </div>
                            <h3>Sin resultados</h3>
                            <p>No se encontraron grupos que coincidan con la búsqueda o filtros seleccionados.</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- ==================================================================
         3. Modal Accesible: Registrar Nuevo Grupo
         ================================================================== -->
    <div class="modal-backdrop <?= !empty($erroresCreacion) ? 'open' : '' ?>" id="modalCrearGrupo" role="dialog" aria-modal="true" aria-labelledby="tituloModalCrear">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="tituloModalCrear">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--primary);">
                        <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                    </svg>
                    Registrar Nuevo Grupo
                </h3>
                <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <form action="Index.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="accion_crear_grupo" value="1">

                <div class="modal-body">
                    <div class="form-group">
                        <label for="crearIdNivel">Nivel Académico *</label>
                        <select name="id_nivel" id="crearIdNivel" class="form-control" required>
                            <option value="">-- Seleccione el nivel --</option>
                            <?php foreach ($nivelesActivos as $niv): ?>
                                <option value="<?= (int) $niv['id_nivel'] ?>" <?= ((string) $niv['id_nivel'] === $valoresFormCrear['id_nivel']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($niv['nombre_level'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-help">Seleccione el nivel al cual pertenecerá el grupo.</span>
                    </div>

                    <div class="form-group">
                        <label for="crearNombreGrupo">Nombre del Grupo *</label>
                        <input type="text" name="nombre_grupo" id="crearNombreGrupo" class="form-control"
                            maxlength="30" required
                            placeholder="Ej. Grupo A, Grupo B, B1-1 REPITE..."
                            value="<?= htmlspecialchars($valoresFormCrear['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="form-help">Puede introducir cualquier formato institucional (máximo 30 caracteres).</span>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn-primary-action">Guardar Grupo</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================================================================
         4. Modal Accesible: Editar Grupo
         ================================================================== -->
    <div class="modal-backdrop" id="modalEditarGrupo" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditar">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="tituloModalEditar">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #2563eb;">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    Editar Grupo Académico
                </h3>
                <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <form action="Index.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="accion_editar_grupo" value="1">
                <input type="hidden" name="id_grupo" id="editarIdGrupo" value="">

                <div class="modal-body">
                    <div class="form-group">
                        <label for="editarIdNivel">Nivel Académico *</label>
                        <select name="id_nivel" id="editarIdNivel" class="form-control" required>
                            <option value="">-- Seleccione el nivel --</option>
                            <?php foreach ($todosNiveles as $niv): ?>
                                <option value="<?= (int) $niv['id_nivel'] ?>">
                                    <?= htmlspecialchars($niv['nombre_level'], ENT_QUOTES, 'UTF-8') ?> <?= $niv['estado'] === 'Inactivo' ? '(Inactivo)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-help">Nivel asignado al grupo.</span>
                    </div>

                    <div class="form-group">
                        <label for="editarNombreGrupo">Nombre del Grupo *</label>
                        <input type="text" name="nombre_grupo" id="editarNombreGrupo" class="form-control"
                            maxlength="30" required
                            placeholder="Nombre del grupo">
                        <span class="form-help">Máximo 30 caracteres. Se valida duplicidad dentro del nivel seleccionado.</span>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn-primary-action">Actualizar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================================================================
         5. Modal Accesible: Confirmar Activación / Desactivación
         ================================================================== -->
    <div class="modal-backdrop" id="modalConfirmarEstado" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfirmar">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="tituloModalConfirmar">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #dc2626;">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    Confirmar Cambio de Estado
                </h3>
                <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <form action="Index.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="accion_toggle_estado" value="1">
                <input type="hidden" name="id_grupo" id="confirmarIdGrupo" value="">

                <div class="modal-body">
                    <p id="confirmarTextoEstado" style="font-size: 0.95rem; line-height: 1.5; color: var(--text-main);">
                        ¿Está seguro de que desea cambiar el estado de este grupo?
                    </p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn-danger" id="btnSubmitCambioEstado">Confirmar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Contenedor Universal de Mensajes Emergentes Flotantes (Toasts - Consumo PRG) -->
    <?= renderizarContenedorNotificaciones() ?>

    <!-- Scripts de Interacción -->
    <script src="../../assets/js/coordinador/global/panel_coordinador.js"></script>
    <script src="../../assets/js/coordinador/grupos/grupos.js"></script>
</body>

</html>
