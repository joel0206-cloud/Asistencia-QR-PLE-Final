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
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';

require_once __DIR__ . '/ConsultasGrupos.php';
require_once __DIR__ . '/CrudGrupos.php';
require_once __DIR__ . '/ExportadorGrupos.php';

// 1. Manejo de descargas (XLSX, PDF, CSV) antes de enviar encabezados o contenido HTML
manejarExportacionesGrupos($pdo);

// 2. Redirección canónica a la pestaña unificada de Grupos en Gestión de Niveles
$paramsRedir = $_GET;
unset($paramsRedir['exportar'], $paramsRedir['tab']);
$queryString = !empty($paramsRedir) ? '&' . http_build_query($paramsRedir) : '';
header('Location: ../niveles/Index.php?tab=grupos' . $queryString);
exit;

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

// 5. Carga de parámetros de búsqueda y filtros iniciales
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroNivel = trim((string) ($_GET['nivel'] ?? ''));
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
    $filtroEstado = '';
}

// 7. Carga de datos para la vista con paginación SQL
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$totalGruposFiltrados = contarGrupos($pdo, $busqueda, $filtroNivel, $filtroEstado);
$paginacionGrupos = calcularParametrosPaginacion($totalGruposFiltrados, $pagina, 5);
$grupos = obtenerGrupos($pdo, $busqueda, $filtroNivel, $filtroEstado, $paginacionGrupos['por_pagina'], $paginacionGrupos['desplazamiento']);
$stats = obtenerEstadisticasGrupos($pdo);
$nivelesActivos = obtenerNivelesParaSelector($pdo, true);
$todosNiveles = obtenerNivelesParaSelector($pdo, false);

$paramsFiltroGrupos = [];
if ($busqueda !== '') {
    $paramsFiltroGrupos['busqueda'] = $busqueda;
}
if ($filtroNivel !== '') {
    $paramsFiltroGrupos['nivel'] = $filtroNivel;
}
if ($filtroEstado !== '') {
    $paramsFiltroGrupos['estado'] = $filtroEstado;
}
$queryExportBase = !empty($paramsFiltroGrupos) ? '&' . http_build_query($paramsFiltroGrupos) : '';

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
    <script>
      (function() {
        try {
          var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
          window.ASISTENCIA_QR_TEMA_KEY = k;
          document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
        } catch (e) {}
      })();
    </script>

    <!-- Estilos del Sistema -->
    <link rel="stylesheet" href="../../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/panel_coordinador.css') ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
    <link rel="stylesheet" href="../../assets/css/coordinador/grupos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/grupos.css') ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
    <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
    <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'grupos';
    require_once __DIR__ . '/../../menu.php';
    ?>

        <!-- ==================================================================
             2. Contenedor Principal (Main Content)
             ================================================================== -->
        <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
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
                  <ol class="breadcrumb-list">
                    <li><a href="../PanelCoordinador.php" class="breadcrumb-link">
                        <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        </svg>
                        Panel Principal
                    </a></li>
                    <li><span class="breadcrumb-separator" aria-hidden="true">/</span><span class="breadcrumb-current" aria-current="page">Gestión de Grupos</span></li>
                  </ol>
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
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="16"></line>
                            <line x1="8" y1="12" x2="16" y2="12"></line>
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

                    <div class="stat-chip stat-chip-inactive">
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
                <div class="toolbar-card filter-toolbar">
                    <form method="get" action="Index.php" class="toolbar-form" id="formFiltrosGrupos">
                        <div class="toolbar-filters">
                            <div class="search-box">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <input type="text" name="busqueda" id="buscarGrupoInput" class="search-input"
                                    placeholder="Buscar por nombre de grupo o nivel…"
                                    value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                                    aria-label="Buscar grupos" autocomplete="off">
                            </div>

                            <select name="nivel" id="filtroNivelSelect" class="filter-select" aria-label="Filtrar por nivel">
                                <option value="">Todos los niveles</option>
                                <?php foreach ($nivelesActivos as $nl): ?>
                                    <option value="<?= (int) $nl['id_nivel'] ?>" <?= ((string) $nl['id_nivel'] === $filtroNivel) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($nl['nombre_level'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <select name="estado" id="filtroEstadoSelect" class="filter-select" aria-label="Filtrar por estado">
                                <option value="" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos los estados</option>
                                <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Solo Activos</option>
                                <option value="Inactivo" <?= $filtroEstado === 'Inactivo' ? 'selected' : '' ?>>Solo Inactivos</option>
                            </select>

                            <a href="Index.php" class="btn-filter-reset" id="btnLimpiarGrupos" title="Restablecer filtros">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                                Limpiar
                            </a>
                        </div>

                        <div class="toolbar-actions">
                            <div class="export-actions" role="group" aria-label="Exportar datos de grupos">
                <span class="export-label">Exportar:</span>
                                <a href="Index.php?exportar=xlsx<?= $queryExportBase ?>" class="btn-export excel" id="btnExportExcel" title="Exportar a Microsoft Excel (.xlsx)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="8" y1="13" x2="16" y2="17"></line>
                                        <line x1="16" y1="13" x2="8" y2="17"></line>
                                    </svg>
                                    Excel
                                </a>

                                <a href="Index.php?exportar=pdf<?= $queryExportBase ?>" class="btn-export pdf" id="btnExportPdf" title="Exportar reporte en PDF (.pdf)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <path d="M9 15h6"></path>
                                        <path d="M9 11h6"></path>
                                    </svg>
                                    PDF
                                </a>

                                <a href="Index.php?exportar=csv<?= $queryExportBase ?>" class="btn-export csv" id="btnExportCsv" title="Exportar a valores separados por comas (.csv)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="7 10 12 15 17 10"></polyline>
                                        <line x1="12" y1="15" x2="12" y2="3"></line>
                                    </svg>
                                    CSV
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Tabla de Grupos -->
                <div class="table-card">
                    <div class="table-responsive">
                        <table class="custom-table" id="tablaGrupos">
                            <thead>
                                <tr>
                                    <th class="col-id" style="width: 60px; text-align: center;">#</th>
                                    <th class="col-nivel">Nivel Asociado</th>
                                    <th class="col-nombre">Nombre del Grupo</th>
                                    <th class="col-estado">Estado</th>
                                    <th class="col-asignaciones">Asignaciones</th>
                                    <th class="col-acciones">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($grupos)): ?>
                                    <tr class="fila-sin-datos" id="estadoVacioGrupos">
                                        <td colspan="5" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                            <?php if ($busqueda !== '' || $filtroNivel !== '' || $filtroEstado !== ''): ?>
                                                <p style="margin: 0; font-size: 0.95rem; font-weight: 500;">No se encontraron resultados con los filtros seleccionados.</p>
                                            <?php else: ?>
                                                <p style="margin: 0; font-size: 0.95rem; font-weight: 500;">No hay grupos registrados en el catálogo.</p>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $numFilaGrupo = $paginacionGrupos['desplazamiento'] + 1; foreach ($grupos as $g): ?>
                                        <tr class="fila-grupo"
                                            data-id="<?= (int) $g['id_grupo'] ?>"
                                            data-id-nivel="<?= (int) $g['id_nivel'] ?>"
                                            data-nombre-nivel="<?= htmlspecialchars($g['nombre_level'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-estado="<?= htmlspecialchars($g['estado'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-dependencias="<?= (int) (($g['total_alumnos'] ?? 0) + ($g['total_docentes'] ?? 0)) ?>">
                                            <td class="cell-id" style="font-weight: 700; text-align: center; color: var(--text-muted);">
                                                #<?= $numFilaGrupo++ ?>
                                            </td>
                                            <td class="cell-nivel">
                                                <span class="badge-nivel">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                                                    </svg>
                                                    <?= htmlspecialchars($g['nombre_level'] ?? 'Sin nivel', ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="cell-nombre">
                                                <span class="nombre-grupo-cell">
                                                    <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="cell-estado">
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
                                            <td class="cell-asignaciones">
                                                <span class="asignaciones-texto">
                                                    <?= (int) ($g['total_alumnos'] ?? 0) ?> alumno(s) / <?= (int) ($g['total_docentes'] ?? 0) ?> docente(s)
                                                </span>
                                            </td>
                                            <td class="cell-acciones">
                                                <div class="table-actions-cell">
                                                    <!-- Botón Editar -->
                                                    <button type="button" class="btn-table-action edit btn-editar-grupo"
                                                        data-id="<?= (int) $g['id_grupo'] ?>"
                                                        data-id-nivel="<?= (int) $g['id_nivel'] ?>"
                                                        data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                                        title="Editar grupo: <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                                        aria-label="Editar grupo <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                        </svg>
                                                    </button>

                                                    <!-- Botón Activar / Desactivar -->
                                                    <?php if ($g['estado'] === 'Activo'): ?>
                                                        <button type="button" class="btn-table-action toggle-deactivate btn-toggle-estado-grupo"
                                                            data-id="<?= (int) $g['id_grupo'] ?>"
                                                            data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-estado="Activo"
                                                            data-dependencias="<?= (int) (($g['total_alumnos'] ?? 0) + ($g['total_docentes'] ?? 0)) ?>"
                                                            title="Desactivar grupo: <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                                            aria-label="Desactivar grupo <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <circle cx="12" cy="12" r="10"></circle>
                                                                <line x1="8" y1="12" x2="16" y2="12"></line>
                                                            </svg>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button" class="btn-table-action toggle-activate btn-toggle-estado-grupo"
                                                            data-id="<?= (int) $g['id_grupo'] ?>"
                                                            data-nombre="<?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                                            data-estado="Inactivo"
                                                            data-dependencias="<?= (int) (($g['total_alumnos'] ?? 0) + ($g['total_docentes'] ?? 0)) ?>"
                                                            title="Activar grupo: <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                                            aria-label="Activar grupo <?= htmlspecialchars($g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
                                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                                            </svg>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>

                    </div>

                    <!-- Pie de la Tabla con Contador de Registros y Paginación Condicional -->
                    <div class="table-footer" style="flex-wrap: wrap; gap: 1rem;">
                        <span id="contadorGrupos">
                            <?php if ($busqueda !== '' || $filtroNivel !== '' || $filtroEstado !== ''): ?>
                                Mostrando <strong><?= count($grupos) ?></strong> de <?= $totalGruposFiltrados ?> grupo<?= $totalGruposFiltrados === 1 ? '' : 's' ?> filtrado<?= $totalGruposFiltrados === 1 ? '' : 's' ?> (Catálogo total: <?= number_format($stats['total']) ?>)
                            <?php else: ?>
                                Mostrando <strong><?= count($grupos) ?></strong> de <?= number_format($stats['total']) ?> grupo<?= $stats['total'] === 1 ? '' : 's' ?> en catálogo
                            <?php endif; ?>
                        </span>
                        <?= renderizarPaginacion($paginacionGrupos['pagina_actual'], $paginacionGrupos['total_paginas'], $paramsFiltroGrupos) ?>
                        <span>ASISTENCIA QR &bull; Programa de Inglés</span>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Inclusión de Vistas Modales de Operaciones -->
    <?php
    include __DIR__ . '/Crear.php';
    include __DIR__ . '/Editar.php';
    include __DIR__ . '/Estado.php';
    ?>

    <!-- Contenedor Universal de Mensajes Emergentes Flotantes (Toasts - Consumo PRG) -->
    <?= renderizarContenedorNotificaciones() ?>

    <!-- Scripts de Interacción -->
    <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
    <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
    <script src="../../assets/js/compartido/busqueda_automatica.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/busqueda_automatica.js') ?>"></script>
    <script src="../../assets/js/coordinador/grupos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/grupos.js') ?>"></script>
</body>

</html>
