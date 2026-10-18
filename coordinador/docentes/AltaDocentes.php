<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Gestión de Docentes
 * Archivo: AltaDocentes.php
 * Responsabilidad: Orquestador y punto de entrada principal del módulo de docentes.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';

// Módulos especializados de docentes
require_once __DIR__ . '/FuncionesDocentes.php';
require_once __DIR__ . '/ConsultasDocentes.php';
require_once __DIR__ . '/ArchivosDocentes.php';
require_once __DIR__ . '/ImportacionDocentes.php';
require_once __DIR__ . '/CrudDocentes.php';

// Procesar descargas de plantilla o exportaciones CSV antes de generar salida HTML
manejarAccionesArchivos($pdo);

// Control de caché para páginas con credenciales
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// Verificación de disponibilidad de rol y base de datos
$rolInfo = verificarRolDocente($pdo);
$rolDisponible = $rolInfo['disponible'];
$rolDocenteNombre = $rolInfo['nombre'];
$dbNombre = obtenerNombreBaseDatos($pdo);

// Gestión del token CSRF
if (empty($_SESSION[CSRF_CLAVE_ALTA]) || !is_string($_SESSION[CSRF_CLAVE_ALTA])) {
    $_SESSION[CSRF_CLAVE_ALTA] = bin2hex(random_bytes(32));
}

// Variables de estado
$errores = [];
$valores = [
    'numero_docente' => '',
    'nombre' => '',
    'apellido_paterno' => '',
    'apellido_materno' => '',
    'correo_institucional' => '',
    'telefono' => '',
];
$altaExitosa = null;
$resultadoImportacion = null;

// Procesamiento de peticiones POST con patrón PRG
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (isset($_POST['accion_toggle_estado'])) {
        $resToggle = procesarToggleEstado($pdo);
        if ($resToggle !== null) {
            if ($resToggle['tipo'] === 'exito') {
                if ($resToggle['accion'] === 'activar' || $resToggle['accion'] === 'activado') {
                    notificarActivacionExitosa('el docente', $resToggle['nombre'] ?? '');
                } else {
                    notificarDesactivacionExitosa('el docente', $resToggle['nombre'] ?? '');
                }
            } else {
                notificarError($resToggle['texto']);
            }
        }
        redirigirPRG('AltaDocentes.php#listado');
    } elseif (isset($_POST['accion_editar_docente'])) {
        $resEdicion = procesarEdicionDocente($pdo);
        if ($resEdicion !== null) {
            if ($resEdicion['tipo'] === 'exito') {
                notificarActualizacionExitosa('el docente', $resEdicion['nombre'] ?? '');
            } else {
                notificarError($resEdicion['texto']);
            }
        }
        redirigirPRG('AltaDocentes.php#listado');
    } elseif (isset($_POST['accion_importar'])) {
        $resultadoImportacion = procesarImportacionDocentes($pdo, $rolDisponible);
    } else {
        $resAlta = procesarAltaIndividual($pdo, $rolDisponible, $valores);
        $errores = $resAlta['errores'];
        $altaExitosa = $resAlta['altaExitosa'];
        if ($altaExitosa !== null) {
            notificarCreacionExitosa('el docente', (string) ($altaExitosa['nombre_completo'] ?? $valores['nombre'] ?? ''));
        } elseif (!empty($errores['general'])) {
            notificarError($errores['general']);
        }
    }
}

// Determinación de la pestaña activa inicial (Filtrar y Descargar Información va primero por defecto)
$tabActivo = 'directorio';
if ($resultadoImportacion !== null) {
    $tabActivo = 'masivo';
} elseif ($altaExitosa !== null || !empty($errores)) {
    $tabActivo = 'individual';
}

$csrfToken = (string) $_SESSION[CSRF_CLAVE_ALTA];

// Carga del directorio actualizado de docentes
$todosDocentes = obtenerTodosDocentes($pdo);

// Datos del coordinador para la cabecera y sesión
$nombreCompleto = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCompleto, 0, 2));
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Gestión y Alta de Docentes | Control de Asistencia QR</title>
    <meta name="description"
        content="Registro individual, importación masiva, directorio con filtros y edición de docentes del programa de inglés.">
    <link rel="stylesheet" href="../../assets/css/coordinador/global/panel_coordinador.css">
    <link rel="stylesheet" href="../../assets/css/coordinador/docentes/alta_docentes.css">

    <!-- Restauración inmediata del colapso del menú lateral sin parpadeo visual -->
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
    <div class="dashboard-wrapper">
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- ==================================================================
             1. Menú Lateral (Sidebar)
             ================================================================== -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="brand">
                    <!-- Botón Cuadriculado para alternar / contraer menú lateral -->
                    <button type="button" class="brand-icon-btn" id="collapseSidebarBtn"
                        aria-label="Contraer o expandir menú lateral" title="Contraer o expandir menú lateral" aria-expanded="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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
            <div class="coordinator-profile" title="<?= e($nombreCompleto) ?>">
                <div class="profile-avatar"><span><?= e($iniciales) ?></span></div>
                <div class="profile-info">
                    <p class="profile-name"><?= e($nombreCompleto) ?></p>
                    <span class="profile-role">Coordinación Académica</span>
                </div>
            </div>

            <!-- Navegación Principal con Tooltips -->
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

                    <li class="nav-item active">
                        <a href="AltaDocentes.php" class="nav-link-item" aria-current="page" data-tooltip="Gestión de Docentes">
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
                        <a href="../niveles/Index.php" class="nav-link-item" data-section="niveles" data-tooltip="Gestión de Niveles">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                            <span>Gestión de Niveles</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="../grupos/Index.php" class="nav-link-item" data-section="grupos" data-tooltip="Gestión de Grupos">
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
                        <a href="#" class="nav-link-item" data-section="asistencias" data-tooltip="Control de Asistencias">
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
                        <a href="#" class="nav-link-item" data-section="reportes" data-tooltip="Reportes y Métricas">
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
                        <a href="#" class="nav-link-item" data-section="configuracion" data-tooltip="Ajustes Generales">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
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
             2. Contenedor Principal (Main Area)
             ================================================================== -->
        <main class="main-content" id="mainContent">
            <!-- Encabezado Superior -->
            <header class="top-header">
                <div class="header-left">
                    <button type="button" class="menu-toggle-btn" id="openSidebarBtn"
                        aria-label="Alternar menú lateral" title="Alternar menú lateral">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <div class="header-title-box">
                        <h1>Gestión de Docentes</h1>
                        <p>Registro individual, carga masiva por archivo, filtros y control de nómina docente</p>
                    </div>
                </div>

                <div class="header-right">
                    <!-- Identidad del Coordinador -->
                    <div class="header-user-badge" title="Coordinador en sesión: <?= e($nombreCompleto) ?>">
                        <div class="header-user-avatar" aria-hidden="true">
                            <span><?= e($iniciales) ?></span>
                        </div>
                        <div class="header-user-details">
                            <span class="header-user-role">Coordinador(a)</span>
                            <span class="header-user-name"><?= e($nombreCompleto) ?></span>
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

            <!-- Cuerpo del Dashboard -->
            <div class="dashboard-body">
                <nav class="ad-breadcrumb" aria-label="Ruta de navegación">
                    <a href="../PanelCoordinador.php">Panel Principal</a>
                    <span aria-hidden="true">/</span>
                    <a href="AltaDocentes.php">Gestión de Docentes</a>
                    <span aria-hidden="true">/</span>
                    <span id="breadcrumbCurrent"><?= $tabActivo === 'individual' ? 'Registrar Docente' : ($tabActivo === 'masivo' ? 'Importar Docentes' : 'Directorio y Gestión') ?></span>
                </nav>

                <!-- Pestañas de Nivel Superior: 3 Opciones Integradas de Gestión Docente -->
                <nav class="ad-top-nav-tabs" role="tablist" aria-label="Opciones de Gestión de Docentes">
                    <button type="button" class="ad-top-nav-btn <?= ($tabActivo === 'directorio') ? 'active' : '' ?>"
                        id="navTabDirectorio" role="tab"
                        aria-selected="<?= ($tabActivo === 'directorio') ? 'true' : 'false' ?>"
                        aria-controls="seccionDirectorioDocentes">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="8" y1="6" x2="21" y2="6"></line>
                            <line x1="8" y1="12" x2="21" y2="12"></line>
                            <line x1="8" y1="18" x2="21" y2="18"></line>
                            <line x1="3" y1="6" x2="3.01" y2="6"></line>
                            <line x1="3" y1="12" x2="3.01" y2="12"></line>
                            <line x1="3" y1="18" x2="3.01" y2="18"></line>
                        </svg>
                        <span>Filtrar y Descargar Información (<?= count($todosDocentes) ?>)</span>
                    </button>

                    <button type="button" class="ad-top-nav-btn <?= ($tabActivo === 'individual') ? 'active' : '' ?>"
                        id="navTabIndividual" role="tab"
                        aria-selected="<?= ($tabActivo === 'individual') ? 'true' : 'false' ?>"
                        aria-controls="panelIndividual">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <line x1="20" y1="8" x2="20" y2="14"></line>
                            <line x1="23" y1="11" x2="17" y2="11"></line>
                        </svg>
                        <span>Subir Docente Manualmente</span>
                    </button>

                    <button type="button" class="ad-top-nav-btn <?= ($tabActivo === 'masivo') ? 'active' : '' ?>"
                        id="navTabMasivo" role="tab"
                        aria-selected="<?= ($tabActivo === 'masivo') ? 'true' : 'false' ?>"
                        aria-controls="panelMasivo">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Importar Docentes (CSV)</span>
                    </button>
                </nav>

                <!-- Componentes de Vistas -->
                <?php
                    include __DIR__ . '/DirectorioDocentes.php';
                    include __DIR__ . '/FormularioRegistro.php';
                    include __DIR__ . '/FormularioImportacion.php';
                ?>
            </div>
        </main>
    </div>

    <!-- Componente Modal de Edición -->
    <?php include __DIR__ . '/ModalEditarDocente.php'; ?>

    <!-- Modal Accesible: Confirmar Activación / Desactivación de Docente -->
    <div class="modal-backdrop" id="modalConfirmarEstadoDocente" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfirmarDocente">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="tituloModalConfirmarDocente">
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

            <form action="AltaDocentes.php" method="POST" id="formConfirmarEstadoDocente">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="accion_toggle_estado" value="1">
                <input type="hidden" name="numero_docente" id="confirmarNumeroDocente" value="">

                <div class="modal-body">
                    <p id="confirmarTextoEstadoDocente" style="font-size: 0.95rem; line-height: 1.5; color: var(--text-main, #262626);">
                        ¿Está seguro de que desea cambiar el estado de este docente?
                    </p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn-danger" id="btnSubmitCambioEstadoDocente">Confirmar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Contenedor Universal de Mensajes Emergentes Flotantes (Toasts - Consumo PRG) -->
    <?= renderizarContenedorNotificaciones() ?>

    <script src="../../assets/js/coordinador/global/panel_coordinador.js"></script>
    <script src="../../assets/js/coordinador/docentes/alta_docentes.js"></script>
</body>

</html>