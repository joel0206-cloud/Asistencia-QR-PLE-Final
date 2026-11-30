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
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';

// Módulos especializados de docentes
require_once __DIR__ . '/FuncionesDocentes.php';
require_once __DIR__ . '/ConsultasDocentes.php';
require_once __DIR__ . '/ArchivosDocentes.php';
require_once __DIR__ . '/ImportacionDocentes.php';
require_once __DIR__ . '/CrudDocentes.php';

// Módulos especializados de asignaciones (Integración de pestaña 4)
require_once __DIR__ . '/../asignaciones/ConsultasAsignaciones.php';
require_once __DIR__ . '/../asignaciones/CrudAsignaciones.php';
require_once __DIR__ . '/../asignaciones/ExportadorAsignaciones.php';

// Atender exportaciones de asignaciones si se solicitan en esta vista
if (isset($_GET['exportar_asig'])) {
    $_GET['exportar'] = $_GET['exportar_asig'];
    $_GET['busqueda'] = $_GET['busqueda_asig'] ?? '';
    $_GET['periodo']  = $_GET['periodo_asig'] ?? '';
    $_GET['nivel']    = $_GET['nivel_asig'] ?? '';
    $_GET['grupo']    = $_GET['grupo_asig'] ?? '';
    $_GET['docente']  = $_GET['docente_asig'] ?? '';
    $_GET['estado']   = $_GET['estado_asig'] ?? '';
    manejarExportacionesAsignaciones($pdo);
}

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
    'contrasena' => '',
];
$claveFlashAltaDocente = 'docentes_alta_exitosa';
$claveFlashErroresAlta = 'docentes_alta_errores';
$claveFlashImportacion = 'docentes_resultado_importacion';
$altaExitosa = null;
$resultadoImportacion = null;

// Recuperar resultados sensibles de consumo único después de completar el PRG.
if (isset($_SESSION[$claveFlashAltaDocente]) && is_array($_SESSION[$claveFlashAltaDocente])) {
    $altaExitosa = $_SESSION[$claveFlashAltaDocente];
}
unset($_SESSION[$claveFlashAltaDocente]);

// Restaurar una sola vez los errores y valores no sensibles tras un PRG.
if (isset($_SESSION[$claveFlashErroresAlta]) && is_array($_SESSION[$claveFlashErroresAlta])) {
    $flashErroresAlta = $_SESSION[$claveFlashErroresAlta];
    $erroresFlash = $flashErroresAlta['errores'] ?? [];
    $valoresFlash = $flashErroresAlta['valores'] ?? [];

    if (is_array($erroresFlash)) {
        $errores = $erroresFlash;
    }

    if (is_array($valoresFlash)) {
        foreach (['numero_docente', 'nombre', 'apellido_paterno', 'apellido_materno', 'correo_institucional', 'telefono'] as $campo) {
            if (isset($valoresFlash[$campo]) && is_string($valoresFlash[$campo])) {
                $valores[$campo] = $valoresFlash[$campo];
            }
        }
    }
}
unset($_SESSION[$claveFlashErroresAlta]);

if (isset($_SESSION[$claveFlashImportacion]) && is_array($_SESSION[$claveFlashImportacion])) {
    $resultadoImportacion = $_SESSION[$claveFlashImportacion];
}
unset($_SESSION[$claveFlashImportacion]);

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
    } elseif (isset($_POST['accion_baja_docente'])) {
        $resBaja = procesarBajaDocente($pdo);
        if ($resBaja !== null) {
            if ($resBaja['tipo'] === 'exito') {
                notificarDesactivacionExitosa('la baja del docente', $resBaja['nombre'] ?? '');
            } else {
                notificarError($resBaja['texto']);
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
    } elseif (isset($_POST['accion_cambiar_contrasena_docente'])) {
        $resPass = procesarCambioContrasenaDocente($pdo);
        if ($resPass !== null) {
            if ($resPass['tipo'] === 'exito') {
                notificarActualizacionExitosa('la contraseña del docente', $resPass['nombre'] ?? '');
            } else {
                notificarError($resPass['texto']);
            }
        }
        redirigirPRG('AltaDocentes.php#listado');
    } elseif (isset($_POST['accion_importar']) || isset($_POST['accion_confirmar_importacion_docentes']) || isset($_POST['accion_cancelar_importacion_docentes'])) {
        $resultadoImportacion = procesarImportacionDocentes($pdo, $rolDisponible);
        if ($resultadoImportacion !== null) {
            $tipoImportacion = (string) ($resultadoImportacion['tipo'] ?? 'error');
            $mensajeImportacion = (string) ($resultadoImportacion['mensaje'] ?? 'No fue posible procesar la importación.');
            if ($tipoImportacion === 'exito') {
                notificarCreacionExitosa('los registros de', (string) ($resultadoImportacion['exitosos'] ?? '') . ' docentes importados');
                $_SESSION[$claveFlashImportacion] = $resultadoImportacion;
            } elseif ($tipoImportacion === 'vista_previa') {
                // La vista previa se guardó en $_SESSION['docentes_importacion_previa']
            } elseif (in_array($tipoImportacion, ['parcial', 'vacio', 'sin_cambios', 'aviso'], true)) {
                agregarMensajeFlash('warning', $mensajeImportacion);
                $_SESSION[$claveFlashImportacion] = $resultadoImportacion;
            } else {
                notificarError($mensajeImportacion);
                $_SESSION[$claveFlashImportacion] = $resultadoImportacion;
            }
        }
        redirigirPRG('AltaDocentes.php#masivo');
    } else {
        $resAlta = procesarAltaIndividual($pdo, $rolDisponible, $valores);
        $errores = $resAlta['errores'];
        $altaExitosa = $resAlta['altaExitosa'];
        if ($altaExitosa !== null) {
            notificarCreacionExitosa('el docente', (string) ($altaExitosa['nombre_completo'] ?? $valores['nombre'] ?? ''));
            redirigirPRG('AltaDocentes.php#listado');
        } else {
            if (!empty($errores['general'])) {
                notificarError($errores['general']);
            }

            $valoresRestaurables = [];
            foreach (['numero_docente', 'nombre', 'apellido_paterno', 'apellido_materno', 'correo_institucional', 'telefono'] as $campo) {
                $valoresRestaurables[$campo] = (string) ($valores[$campo] ?? '');
            }

            $_SESSION[$claveFlashErroresAlta] = [
                'errores' => $errores,
                'valores' => $valoresRestaurables,
            ];
            redirigirPRG('AltaDocentes.php#individual');
        }
    }
}

// Mostrar la vista previa una vez tras el PRG y descartar resultados antiguos.
$vistaPreviaDocentes = !empty($_SESSION['docentes_importacion_previa_pendiente'])
    ? ($_SESSION['docentes_importacion_previa'] ?? null)
    : null;
unset($_SESSION['docentes_importacion_previa'], $_SESSION['docentes_importacion_previa_pendiente']);
if ($vistaPreviaDocentes === null) {
    unset($_SESSION['docentes_importacion_confirmacion']);
}

// Determinación de la pestaña activa inicial (Filtrar y Descargar Información va primero por defecto)
$tabParam = trim((string) ($_GET['tab'] ?? ''));
$tabActivo = 'directorio';
if ($tabParam === 'asignaciones') {
    $tabActivo = 'asignaciones';
} elseif ($vistaPreviaDocentes !== null || $resultadoImportacion !== null) {
    $tabActivo = 'masivo';
} elseif ($altaExitosa !== null || !empty($errores)) {
    $tabActivo = 'individual';
}

$csrfToken = (string) $_SESSION[CSRF_CLAVE_ALTA];
$csrfTokenAsignaciones = obtenerCsrfTokenAsignaciones();

// Carga del directorio actualizado de docentes
// Búsqueda y paginación para el directorio de docentes
$busquedaDocentes = trim((string) ($_GET['busqueda_doc'] ?? ''));
$filtroEstadoDocentes = trim((string) ($_GET['estado_doc'] ?? ''));
if (!in_array($filtroEstadoDocentes, ['Activo', 'Inactivo'], true)) {
    $filtroEstadoDocentes = '';
}
$paginaDocentes = max(1, (int) ($_GET['pagina_doc'] ?? 1));
$totalDocentesCatalogo = contarDocentes($pdo);
$totalDocentes = contarDocentes($pdo, $busquedaDocentes, $filtroEstadoDocentes);
$pagDocentes = calcularParametrosPaginacion($totalDocentes, $paginaDocentes, 5);
$todosDocentes = obtenerDocentes($pdo, $busquedaDocentes, $filtroEstadoDocentes, $pagDocentes['por_pagina'], $pagDocentes['desplazamiento']);

$paramsDocentes = [];
if ($busquedaDocentes !== '') {
    $paramsDocentes['busqueda'] = $busquedaDocentes;
}
if ($filtroEstadoDocentes !== '') {
    $paramsDocentes['estado'] = $filtroEstadoDocentes;
}
$queryStrExportDoc = !empty($paramsDocentes) ? '&' . http_build_query($paramsDocentes) : '';

// Consultas y datos para la pestaña de asignaciones integradas
$filtroBusquedaAsig = trim((string) ($_GET['busqueda_asig'] ?? ''));
$filtroPeriodoAsig  = trim((string) ($_GET['periodo_asig'] ?? ''));
$filtroNivelAsig    = trim((string) ($_GET['nivel_asig'] ?? ''));
$filtroGrupoAsig    = trim((string) ($_GET['grupo_asig'] ?? ''));
$filtroDocenteAsig  = trim((string) ($_GET['docente_asig'] ?? ''));
$filtroEstadoAsig   = trim((string) ($_GET['estado_asig'] ?? ''));
if (!in_array($filtroEstadoAsig, ['Activa', 'Inactiva'], true)) {
    $filtroEstadoAsig = '';
}

$asignaciones       = obtenerAsignaciones($pdo, $filtroBusquedaAsig, $filtroPeriodoAsig, $filtroNivelAsig, $filtroGrupoAsig, $filtroDocenteAsig, $filtroEstadoAsig);
$statsAsignaciones  = obtenerEstadisticasAsignaciones($pdo);
$todosPeriodos      = obtenerTodosPeriodos($pdo);
$periodosAsignables = obtenerPeriodosAsignables($pdo);
$nivelesAsignables  = obtenerNivelesAsignables($pdo);
$gruposAsignables   = obtenerGruposAsignables($pdo);
$docentesAsignables = obtenerDocentesAsignables($pdo);

// Query string para mantener filtros en botones de exportación de asignaciones
$paramsExportAsig = [
    'busqueda_asig' => $filtroBusquedaAsig,
    'periodo_asig'  => $filtroPeriodoAsig,
    'nivel_asig'    => $filtroNivelAsig,
    'grupo_asig'    => $filtroGrupoAsig,
    'docente_asig'  => $filtroDocenteAsig,
    'estado_asig'   => $filtroEstadoAsig,
];
$queryStrExportAsig = http_build_query(array_filter($paramsExportAsig, fn($v) => $v !== ''));
$exportPrefixAsig   = $queryStrExportAsig !== '' ? '&' . $queryStrExportAsig : '';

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
    <script>
      (function() {
        try {
          var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
          window.ASISTENCIA_QR_TEMA_KEY = k;
          document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
        } catch (e) {}
      })();
    </script>
    <link rel="stylesheet" href="../../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/panel_coordinador.css') ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
    <link rel="stylesheet" href="../../assets/css/coordinador/alta_docentes.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/alta_docentes.css') ?>">
    <link rel="stylesheet" href="../../assets/css/coordinador/asignaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/asignaciones.css') ?>">
    <link rel="stylesheet" href="../../assets/css/coordinador/asignaciones-modal-alumnos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/asignaciones-modal-alumnos.css') ?>&t=<?= time() ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>&t=<?= time() ?>">
</head>

<body class="preload">
    <div class="dashboard-wrapper preload" id="dashboardWrapper">
        <?php
        $seccionActiva = ($tabActivo === 'asignaciones') ? 'asignaciones' : 'docentes';
        require_once __DIR__ . '/../../menu.php';
        ?>

        <!-- ==================================================================
             2. Contenedor Principal (Main Area)
             ================================================================== -->
        <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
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
                    <ol class="breadcrumb-list">
                        <li><a href="../PanelCoordinador.php">Panel Principal</a></li>
                        <li><span aria-hidden="true">/</span><a href="AltaDocentes.php">Gestión de Docentes</a></li>
                        <li><span aria-hidden="true">/</span><span id="breadcrumbCurrent" aria-current="page"><?= $tabActivo === 'individual' ? 'Registrar Docente' : ($tabActivo === 'masivo' ? 'Importar Docentes' : ($tabActivo === 'asignaciones' ? 'Asignaciones Académicas' : 'Directorio y Gestión')) ?></span></li>
                    </ol>
                </nav>

                <!-- Pestañas de Nivel Superior: 4 Opciones Integradas de Gestión Docente -->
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
                        <span>Subir Docente</span>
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

                    <button type="button" class="ad-top-nav-btn <?= ($tabActivo === 'asignaciones') ? 'active' : '' ?>"
                        id="navTabAsignaciones" role="tab"
                        aria-selected="<?= ($tabActivo === 'asignaciones') ? 'true' : 'false' ?>"
                        aria-controls="seccionAsignacionesDocentes">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <!-- Birrete de graduación -->
                            <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                            <path d="M20 9.5v5"></path>
                            <!-- Cabeza -->
                            <circle cx="12" cy="11.5" r="3.5"></circle>
                            <!-- Cuerpo / Toga / Cuello en V -->
                            <path d="M4 22v-1.5c0-3 2.5-4.5 5.5-5.5l2.5 2.5 2.5-2.5c3 1 5.5 2.5 5.5 5.5v1.5"></path>
                        </svg>
                        <span>Asignaciones Académicas (<?= number_format((int)($statsAsignaciones['activas'] ?? 0)) ?>)</span>
                    </button>
                </nav>

                <!-- Componentes de Vistas -->
                <?php
                    include __DIR__ . '/DirectorioDocentes.php';
                    include __DIR__ . '/FormularioRegistro.php';
                    include __DIR__ . '/FormularioImportacion.php';
                    include __DIR__ . '/SeccionAsignaciones.php';
                ?>
            </div>
        </main>
    </div>

    <!-- Componente Modal de Edición -->
    <?php include __DIR__ . '/ModalEditarDocente.php'; ?>

    <!-- Componente Modal de Cambio / Asignación de Contraseña -->
    <?php include __DIR__ . '/ModalCambiarContrasenaDocente.php'; ?>

    <!-- Modal Accesible: Confirmar Activación / Desactivación de Docente -->
    <div class="modal-backdrop" id="modalConfirmarEstadoDocente" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfirmarDocente">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="tituloModalConfirmarDocente">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="iconoModalConfirmarDocente" style="color: #dc2626;">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span id="textoTituloModalConfirmarDocente">Confirmar Cambio de Estado</span>
                </h3>
                <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                    <p id="confirmarTextoEstadoDocente" class="confirmar-pregunta">
                        ¿Está seguro de que desea cambiar el estado de este docente?
                    </p>
                    <div class="confirmar-detalle-box warning-info" id="confirmarDetalleBoxDocente">
                        <p id="confirmarDetalleTextoDocente" class="confirmar-detalle-texto"></p>
                    </div>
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

    <!-- Datos puente y scripts -->
    <script>
        window.gruposAsignables = <?= json_encode($gruposAsignables, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
    <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
    <script src="../../assets/js/compartido/busqueda_automatica.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/busqueda_automatica.js') ?>"></script>
    <script src="../../assets/js/coordinador/alta_docentes.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/alta_docentes.js') ?>"></script>
    <script src="../../assets/js/coordinador/asignaciones-modal-alumnos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/asignaciones-modal-alumnos.js') ?>&t=<?= time() ?>"></script>
    <script src="../../assets/js/coordinador/asignaciones-inscripcion-manual.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/asignaciones-inscripcion-manual.js') ?>&t=<?= time() ?>"></script>
    <script src="../../assets/js/coordinador/asignaciones-inscripcion-csv.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/asignaciones-inscripcion-csv.js') ?>&t=<?= time() ?>"></script>
    <script src="../../assets/js/coordinador/asignaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/asignaciones.js') ?>"></script>
</body>

</html>
