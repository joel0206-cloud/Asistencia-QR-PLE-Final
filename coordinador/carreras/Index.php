<?php
/**
 * ASISTENCIA QR - Panel de Control del Coordinador
 * Módulo: Gestión de Carreras y Grupos Académicos Institucionales
 * Archivo: Index.php
 * Responsabilidad: Pantalla principal de consulta, búsqueda, filtros, registro, edición y administración de carreras y grupos académicos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';

// Módulos especializados de carreras y grupos académicos
require_once __DIR__ . '/ConsultasCarreras.php';
require_once __DIR__ . '/CrudCarreras.php';

// Control estricto de caché para páginas administrativas
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// Token CSRF de sesión
$csrfToken = obtenerCsrfTokenCarreras();

// Identificar parámetros de filtrado y paginación
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
    $filtroEstado = '';
}

$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$totalCarrerasFiltradas = contarCarrerasGestion($pdo, $busqueda, $filtroEstado);
$paginacionCar = calcularParametrosPaginacion($totalCarrerasFiltradas, $pagina, 5);
$carreras = obtenerCarrerasGestion($pdo, $busqueda, $filtroEstado, $paginacionCar['por_pagina'], $paginacionCar['desplazamiento']);
$stats = obtenerEstadisticasCarreras($pdo);

$paramsFiltroCar = [];
if ($busqueda !== '') {
    $paramsFiltroCar['busqueda'] = $busqueda;
}
if ($filtroEstado !== '') {
    $paramsFiltroCar['estado'] = $filtroEstado;
}

// Catálogo de carreras activas para selectores en modales y filtros
$todasCarreras = $pdo->query("SELECT id_carrera, nombre, codigo_terminacion, estado FROM carreras ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);

// Datos del coordinador en sesión
$nombreCompleto = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCompleto, 0, 2));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Gestión de Carreras | Control de Asistencia QR</title>
  <meta name="description"
    content="Administración de carreras académicas y catálogo de alumnos asociados del sistema.">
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
  <link rel="stylesheet" href="../../assets/css/coordinador/carreras.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/carreras.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'carreras';
    require_once __DIR__ . '/../../menu.php';
    ?>

    <!-- ==========================================================================
         Contenedor Principal (Main Content)
         ========================================================================== -->
    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <!-- Encabezado Superior -->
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
            <h1>Gestión de Carreras</h1>
            <p>Catálogo y administración de carreras académicas y alumnos asociados</p>
          </div>
        </div>

        <div class="header-right">
          <div class="header-user-badge" title="Coordinador: <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar">
              <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Coordinador(a)</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></span>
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

      <!-- Cuerpo del Módulo -->
      <div class="carreras-container">

        <!-- Ruta de Navegación (Breadcrumb accesible) -->
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li><a href="../PanelCoordinador.php" class="breadcrumb-link" title="Regresar al Panel Principal del Coordinador">
            <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span>Panel Principal</span>
          </a></li>
            <li><span class="breadcrumb-separator" aria-hidden="true">/</span><span class="breadcrumb-current" aria-current="page">Gestión de Carreras</span></li>
          </ol>
        </nav>

        <!-- Tarjetas Resumen de Métricas -->
        <div class="stats-grid">
          <div class="stat-chip">
            <div class="stat-chip-icon primary">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Carreras Totales</span>
              <span class="stat-chip-value"><?= number_format($stats['total']) ?></span>
            </div>
          </div>

          <div class="stat-chip">
            <div class="stat-chip-icon info">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <div class="stat-chip-info">
              <span class="stat-chip-label">Alumnos Asociados</span>
              <span class="stat-chip-value"><?= number_format($stats['alumnos_vinculados']) ?></span>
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
              <span class="stat-chip-label">Carreras Inactivas</span>
              <span class="stat-chip-value"><?= number_format($stats['inactivas']) ?></span>
            </div>
          </div>
        </div>

          <!-- ===================================================================
               CATÁLOGO DE CARRERAS ACADÉMICAS
               =================================================================== -->
          <div class="toolbar-card filter-toolbar">
            <form method="GET" action="Index.php" class="toolbar-form" id="filterFormCarreras">
              <input type="hidden" name="tab" value="carreras">
              <div class="toolbar-filters">
                <div class="search-box">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                  </svg>
                  <input type="text" name="busqueda" id="searchCarreraInput" class="search-input"
                    placeholder="Buscar por nombre de carrera..."
                    value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                    autocomplete="off">
                </div>

                <select name="estado" id="filterEstadoCarreraSelect" class="filter-select">
                  <option value="" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos los estados</option>
                  <option value="Activo" <?= $filtroEstado === 'Activo' ? 'selected' : '' ?>>Solo Activas</option>
                  <option value="Inactivo" <?= $filtroEstado === 'Inactivo' ? 'selected' : '' ?>>Solo Inactivas</option>
                </select>

                <a href="Index.php?tab=carreras" class="btn-filter-reset" id="btnLimpiarCarreras" title="Restablecer filtros">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                  Limpiar
                </a>
              </div>

              <div class="toolbar-actions">
                <button type="button" class="btn-primary-action" id="btnOpenNewCarreraModal">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="16"></line>
                    <line x1="8" y1="12" x2="16" y2="12"></line>
                  </svg>
                  Nueva Carrera
                </button>
              </div>
            </form>
          </div>

          <div class="table-card">
            <div class="table-responsive">
              <table class="carreras-table" id="carrerasTable">
                <thead>
                  <tr>
                    <th class="col-num" style="width: 60px;">#</th>
                    <th class="col-nombre">Nombre de la Carrera</th>
                    <th class="col-alumnos" style="width: 140px; text-align: center;">Alumnos</th>
                    <th class="col-estado" style="width: 110px; text-align: center;">Estado</th>
                    <th class="col-acciones" style="width: 120px; text-align: center;">Acciones</th>
                  </tr>
                </thead>
                <tbody id="carrerasTableBody">
                  <?php if (empty($carreras)): ?>
                    <tr id="emptyStateRowServer">
                      <td colspan="5" class="empty-state">
                        <div class="empty-state-icon">
                          <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                          </svg>
                        </div>
                        <h3>Sin resultados</h3>
                        <p>No se encontraron carreras que coincidan con los filtros seleccionados.</p>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $numeroFilaCarrera = $paginacionCar['desplazamiento'] + 1; foreach ($carreras as $car): ?>
                      <?php
                        $id = (int) $car['id_carrera'];
                        $nombre = htmlspecialchars((string) $car['nombre'], ENT_QUOTES, 'UTF-8');
                        $terminacion = (string) ($car['codigo_terminacion'] ?? '');
                        $estado = (string) $car['estado'];
                        $esActivo = ($estado === 'Activo');
                        $totalAlu = (int) ($car['total_alumnos'] ?? 0);
                        $totalGrupos = (int) ($car['total_grupos'] ?? 0);
                      ?>
                      <tr data-id="<?= $id ?>" data-nombre="<?= $nombre ?>" data-terminacion="<?= htmlspecialchars($terminacion, ENT_QUOTES, 'UTF-8') ?>" data-grupos="<?= $totalGrupos ?>" data-estado="<?= $estado ?>">
                        <td class="carrera-id-cell col-num">#<?= $numeroFilaCarrera++ ?></td>
                        <td class="col-nombre">
                          <strong class="carrera-nombre-text" style="color: var(--text-color);"><?= $nombre ?></strong>
                        </td>
                        <td class="col-alumnos" style="text-align: center;">
                          <?php if ($totalAlu > 0): ?>
                            <a href="../alumnos/Index.php?carrera=<?= $id ?>" class="alumnos-pill has-alumnos" title="Ver alumnos de <?= $nombre ?>">
                              <?= $totalAlu ?> alumno<?= $totalAlu === 1 ? '' : 's' ?>
                            </a>
                          <?php else: ?>
                            <span class="alumnos-pill">0 alumnos</span>
                          <?php endif; ?>
                        </td>
                        <td class="col-estado" style="text-align: center;">
                          <span class="status-badge <?= $esActivo ? 'activo' : 'inactivo' ?>">
                            <span class="status-dot"></span>
                            <?= $esActivo ? 'Activo' : 'Inactivo' ?>
                          </span>
                        </td>
                        <td class="col-acciones" style="text-align: center;">
                          <div class="actions-cell" style="justify-content: center;">
                            <button type="button" class="btn-table-action edit btn-edit-carrera"
                              data-id="<?= $id ?>" data-nombre="<?= $nombre ?>"
                              data-terminacion="<?= htmlspecialchars($terminacion, ENT_QUOTES, 'UTF-8') ?>"
                              data-grupos="<?= $totalGrupos ?>"
                              title="Editar carrera: <?= $nombre ?>"
                              aria-label="Editar carrera <?= $nombre ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                              </svg>
                            </button>

                            <?php if ($esActivo): ?>
                              <button type="button"
                                class="btn-table-action toggle-deactivate btn-toggle-estado-carrera"
                                data-id="<?= $id ?>" data-nombre="<?= $nombre ?>"
                                data-estado="<?= $estado ?>" data-alumnos="<?= $totalAlu ?>"
                                title="Desactivar carrera: <?= $nombre ?>"
                                aria-label="Desactivar carrera <?= $nombre ?>">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                  <circle cx="12" cy="12" r="10"></circle>
                                  <line x1="8" y1="12" x2="16" y2="12"></line>
                                </svg>
                              </button>
                            <?php else: ?>
                              <button type="button"
                                class="btn-table-action toggle-activate btn-toggle-estado-carrera"
                                data-id="<?= $id ?>" data-nombre="<?= $nombre ?>"
                                data-estado="<?= $estado ?>" data-alumnos="<?= $totalAlu ?>"
                                title="Activar carrera: <?= $nombre ?>"
                                aria-label="Activar carrera <?= $nombre ?>">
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

            <div class="table-footer" style="flex-wrap: wrap; gap: 1rem;">
              <span>
                Mostrando <strong><?= count($carreras) ?></strong> de <?= $totalCarrerasFiltradas ?> carrera(s)
              </span>
              <?= renderizarPaginacion($paginacionCar['pagina_actual'], $paginacionCar['total_paginas'], $paramsFiltroCar) ?>
              <span>ASISTENCIA QR &bull; Catálogo de Carreras</span>
            </div>
          </div>


      </div>
    </main>
  </div>

  <!-- Inclusión de Vistas Modales de Operaciones (Alta, Edición y Cambio de Estado) -->
  <?php
  include __DIR__ . '/Crear.php';
  include __DIR__ . '/Editar.php';
  include __DIR__ . '/Estado.php';
  ?>

  <!-- Contenedor Universal de Mensajes Emergentes Flotantes (Toasts - Consumo PRG) -->
  <?= renderizarContenedorNotificaciones() ?>

  <!-- Scripts del Módulo y Control Global del Panel -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/compartido/busqueda_automatica.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/busqueda_automatica.js') ?>"></script>
  <script src="../../assets/js/coordinador/carreras.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/carreras.js') ?>"></script>
</body>

</html>
