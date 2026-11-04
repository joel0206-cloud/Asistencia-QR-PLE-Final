<?php
/**
 * Index.php - ASISTENCIA QR
 * Módulo de Alumnos (Coordinador) - Etapa 1
 *
 * Módulo para el registro, edición, consulta, filtrado y exportación de alumnos.
 * Respeta la integridad referencial, el patrón PRG y las reglas de notificación.
 */

declare(strict_types=1);

// 1. Control de Autenticación y Autorización de Coordinador
require_once __DIR__ . '/../../includes/auth_coordinador.php';

// 2. Dependencias de Base de Datos y Notificaciones Flash
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';

// 3. Módulos Internos de Alumnos
require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';
require_once __DIR__ . '/ExportadorAlumnos.php';

// 4. Manejo de Exportaciones (ejecuta antes de cualquier salida HTML)
manejarExportacionesAlumnos($pdo);

// 5. Carga de parámetros de búsqueda y filtros iniciales
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroCarrera = trim((string) ($_GET['carrera'] ?? ''));
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));

if (!in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
    $filtroEstado = '';
}

// 7. Paginación del servidor: 50 filas por defecto y nunca más de 100.
$porPaginaSolicitado = filter_input(INPUT_GET, 'por_pagina', FILTER_VALIDATE_INT);
$porPagina = ($porPaginaSolicitado !== false && $porPaginaSolicitado !== null)
    ? min(100, max(1, $porPaginaSolicitado))
    : 50;
$paginaSolicitada = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT);
$paginaActual = ($paginaSolicitada !== false && $paginaSolicitada !== null) ? max(1, $paginaSolicitada) : 1;
$totalAlumnosFiltrados = contarAlumnos($pdo, $busqueda, $filtroCarrera, $filtroEstado);
$totalPaginas = max(1, (int) ceil($totalAlumnosFiltrados / $porPagina));
$paginaActual = min($paginaActual, $totalPaginas);
$desplazamiento = ($paginaActual - 1) * $porPagina;

// La tabla recibe solo la página actual; las exportaciones siguen obteniendo todo el resultado filtrado.
$alumnos = obtenerAlumnos($pdo, $busqueda, $filtroCarrera, $filtroEstado, $porPagina, $desplazamiento);
$carreras = obtenerCarreras($pdo);
$stats = obtenerEstadisticasAlumnos($pdo);

// 8. Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));

// 9. Parámetros de URL para los botones de exportación
$paramsExport = [];
if ($busqueda !== '') {
    $paramsExport['busqueda'] = $busqueda;
}
if ($filtroCarrera !== '') {
    $paramsExport['carrera'] = $filtroCarrera;
}
if ($filtroEstado !== '') {
    $paramsExport['estado'] = $filtroEstado;
}
$queryExportBase = !empty($paramsExport) ? '&' . http_build_query($paramsExport) : '';

$paramsListado = $paramsExport;
$paramsListado['por_pagina'] = $porPagina;
function urlPaginaAlumnos(array $params, int $pagina): string
{
    $params['pagina'] = $pagina;
    return 'Index.php?' . http_build_query($params);
}

// 10. Generación de Token CSRF
$tokenCsrf = obtenerCsrfTokenAlumnos();

/**
 * Retorna la abreviatura institucional de la carrera para visualización óptima en tabla.
 */
function abreviarCarreraAlumno(string $carrera): string
{
    $limpio = mb_strtoupper(trim($carrera), 'UTF-8');
    if (str_contains($limpio, 'SISTEMAS') || str_contains($limpio, 'ISC')) {
        return 'ISC';
    }
    if (str_contains($limpio, 'GESTION') || str_contains($limpio, 'GESTIÓN') || str_contains($limpio, 'IGEM')) {
        return 'IGEM';
    }
    if (str_contains($limpio, 'AGRONOMIA') || str_contains($limpio, 'AGRONOMÍA') || str_contains($limpio, 'IAGR')) {
        return 'IAGR';
    }
    if (str_contains($limpio, 'VETERINARIA') || str_contains($limpio, 'ZOOTECNIA') || str_contains($limpio, 'LMVZ')) {
        return 'LMVZ';
    }
    if (str_contains($limpio, 'FORESTAL') || str_contains($limpio, 'IGF')) {
        return 'IGF';
    }
    return $carrera !== '' ? $carrera : 'S/C';
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Directorio de Alumnos | ASISTENCIA QR</title>
  <meta name="description" content="Directorio y catálogo oficial de alumnos matriculados y sus carreras de origen.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos Globales del Panel y Específicos del Módulo Alumnos -->
  <link rel="stylesheet" href="../../assets/css/coordinador/global/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/global/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/alumnos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/alumnos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <!-- Contenedor de Notificaciones Flash Accesible -->
  <?= renderizarContenedorNotificaciones() ?>

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'alumnos';
    require_once __DIR__ . '/../menu.php';
    ?>

    <!-- Contenido Principal -->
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
            <h1>Directorio de Alumnos</h1>
            <p>Registro oficial de estudiantes, carreras de origen y estado académico</p>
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

      <div class="alumnos-container">
        <!-- Breadcrumbs -->
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <a href="../PanelCoordinador.php" class="breadcrumb-link">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            </svg>
            Panel Principal
          </a>
          <span class="breadcrumb-separator">/</span>
          <span class="breadcrumb-current">Alumnos</span>
        </nav>

        <!-- Cabecera del Módulo -->
        <div class="module-header">
          <div class="module-title">
            <h2>
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
              Directorio General de Alumnos
            </h2>
            <p>Administra la matrícula institucional, carreras y modalidades de cursado.</p>
          </div>
          <div class="module-actions">
            <a href="ImportarAlumnos.php" class="btn-importar-alumnos" title="Cargar alumnos masivamente mediante Excel o CSV">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
              </svg>
              <span>Importar Alumnos</span>
            </a>
            <button type="button" class="btn-nuevo-alumno" id="btnAbrirModalCrear"
              <?= empty($carreras) ? 'title="Se requiere al menos una carrera registrada en el sistema."' : '' ?>>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="16"></line>
                <line x1="8" y1="12" x2="16" y2="12"></line>
              </svg>
              Nuevo Alumno
            </button>
          </div>
        </div>

        <?php if (empty($carreras)): ?>
          <!-- Alerta de Bloqueo / Advertencia del Catálogo de Carreras -->
          <div class="alerta-bloqueo-carreras" role="alert">
            <div class="alerta-icono">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                <line x1="12" y1="9" x2="12" y2="13"></line>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
              </svg>
            </div>
            <div class="alerta-contenido">
              <strong>Atención: No hay carreras registradas en el catálogo de la institución.</strong>
              <p>La base de datos actual no cuenta con registros en la tabla <code>carreras</code>. Dado que la matrícula de un alumno exige una clave foránea válida a su carrera de origen, el registro de nuevos alumnos permanecerá deshabilitado hasta que se cuente con al menos una carrera disponible.</p>
            </div>
          </div>
        <?php endif; ?>

        <!-- Tarjetas de Métricas Estadísticas del Directorio -->
        <section class="metricas-directorio" aria-label="Estadísticas de Alumnos">
          <div class="tarjeta-metrica">
            <div class="metrica-icono icono-total">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <div class="metrica-datos">
              <span class="metrica-numero"><?= (int) ($stats['total'] ?? $stats['total_alumnos'] ?? 0) ?></span>
              <span class="metrica-etiqueta">Total en Directorio</span>
            </div>
          </div>

          <div class="tarjeta-metrica">
            <div class="metrica-icono icono-activos">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
            <div class="metrica-datos">
              <span class="metrica-numero"><?= (int) ($stats['activos'] ?? $stats['alumnos_activos'] ?? 0) ?></span>
              <span class="metrica-etiqueta">Alumnos Activos</span>
            </div>
          </div>

          <div class="tarjeta-metrica">
            <div class="metrica-icono icono-inactivos">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
              </svg>
            </div>
            <div class="metrica-datos">
              <span class="metrica-numero"><?= (int) ($stats['inactivos'] ?? $stats['alumnos_inactivos'] ?? 0) ?></span>
              <span class="metrica-etiqueta">Alumnos Inactivos</span>
            </div>
          </div>

          <div class="tarjeta-metrica">
            <div class="metrica-icono icono-carreras">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
              </svg>
            </div>
            <div class="metrica-datos">
              <span class="metrica-numero"><?= (int) ($stats['carreras_representadas'] ?? $stats['carreras_con_alumnos'] ?? 0) ?></span>
              <span class="metrica-etiqueta">Carreras con Alumnos</span>
            </div>
          </div>
        </section>

        <!-- Barra de Búsqueda, Filtrado y Exportación -->
        <section class="toolbar-alumnos" aria-label="Herramientas de filtrado y exportación">
          <div class="filtros-formulario">
            <div class="campo-busqueda">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" id="inputBusqueda" placeholder="Buscar por matrícula, nombre o teléfono..."
                value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
            </div>

            <div class="campo-filtro">
              <select id="selectFiltroCarrera" aria-label="Filtrar por carrera">
                <option value="">Todas las carreras</option>
                <?php foreach ($carreras as $c): ?>
                  <option value="<?= (int) $c['id_carrera'] ?>" <?= ((string) $c['id_carrera'] === $filtroCarrera) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="campo-filtro">
              <select id="selectFiltroEstado" aria-label="Filtrar por estado">
                <option value="">Todos los estados</option>
                <option value="Activo" <?= ($filtroEstado === 'Activo') ? 'selected' : '' ?>>Activos</option>
                <option value="Inactivo" <?= ($filtroEstado === 'Inactivo') ? 'selected' : '' ?>>Inactivos</option>
              </select>
            </div>

            <button type="button" class="btn-limpiar" id="btnLimpiarFiltros" title="Restablecer filtros">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="1 4 1 10 7 10"></polyline>
                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
              </svg>
              Limpiar
            </button>
          </div>

          <!-- Botones de Exportación Segura (respetan filtros activos) -->
          <div class="export-actions">
            <span class="export-label">Exportar:</span>
            <a href="Index.php?exportar=xlsx<?= $queryExportBase ?>" class="btn-export btn-xlsx" id="btnExportarXlsx"
              title="Descargar reporte en formato Excel XLSX">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="8" y1="13" x2="16" y2="17"></line>
                <line x1="16" y1="13" x2="8" y2="17"></line>
              </svg>
              Excel
            </a>
            <a href="Index.php?exportar=pdf<?= $queryExportBase ?>" class="btn-export btn-pdf" id="btnExportarPdf"
              title="Descargar reporte en formato PDF">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <path d="M9 15h6"></path>
                <path d="M9 11h6"></path>
              </svg>
              PDF
            </a>
            <a href="Index.php?exportar=csv<?= $queryExportBase ?>" class="btn-export btn-csv" id="btnExportarCsv"
              title="Descargar reporte en formato CSV (BOM UTF-8)">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <polyline points="8 13 12 17 16 13"></polyline>
                <line x1="12" y1="17" x2="12" y2="9"></line>
              </svg>
              CSV
            </a>
          </div>
        </section>

        <!-- Tabla de Alumnos -->
        <section class="tabla-contenedor" aria-label="Listado de alumnos">
          <div class="tabla-scroll">
            <table class="tabla-alumnos" id="tablaAlumnos">
              <thead>
                <tr>
                  <th scope="col" style="width: 50px; text-align: center;">#</th>
                  <th scope="col" style="width: 105px; text-align: center;">Matrícula</th>
                  <th scope="col">Nombre Completo</th>
                  <th scope="col">Correo Institucional</th>
                  <th scope="col" style="width: 115px; text-align: center;">Teléfono</th>
                  <th scope="col" style="width: 85px; text-align: center;">Carrera</th>
                  <th scope="col" style="width: 80px; text-align: center;">Semestre</th>
                  <th scope="col" style="width: 90px; text-align: center;">Grupo</th>
                  <th scope="col">Sede / Modalidad</th>
                  <th scope="col" style="width: 95px; text-align: center;">Estado</th>
                  <th scope="col" style="width: 200px; text-align: center;">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($alumnos)): ?>
                  <tr class="fila-vacia" id="filaSinRegistros">
                    <td colspan="11">
                      <div class="estado-vacio">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                          <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <p>No se encontraron alumnos en el directorio.</p>
                        <span>Utilice el botón "Nuevo Alumno" para registrar estudiantes en el sistema.</span>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                  $numAlumno = $desplazamiento + 1;
                  foreach ($alumnos as $al): 
                  ?>
                    <?php
                      $nombreCompleto = trim($al['nombre'] . ' ' . $al['apellido_paterno'] . ' ' . ($al['apellido_materno'] ?? ''));
                      $estadoClase = ($al['estado'] === 'Activo') ? 'badge-activo' : 'badge-inactivo';
                      $siglaCarrera = abreviarCarreraAlumno((string) ($al['nombre_carrera'] ?? ''));
                      $correoAlumno = $al['correo_institucional'] ?? '';
                    ?>
                    <tr data-matricula="<?= htmlspecialchars($al['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                        data-nombre-completo="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                        data-correo="<?= htmlspecialchars($correoAlumno, ENT_QUOTES, 'UTF-8') ?>"
                        data-id-carrera="<?= (int) ($al['id_carrera'] ?? 0) ?>"
                        data-estado="<?= htmlspecialchars($al['estado'], ENT_QUOTES, 'UTF-8') ?>"
                        data-telefono="<?= htmlspecialchars($al['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                      <td style="text-align: center; font-weight: 700; color: var(--text-muted);">
                        #<?= $numAlumno++ ?>
                      </td>
                      <td style="text-align: center;">
                        <strong class="matricula-col"><?= htmlspecialchars($al['matricula'], ENT_QUOTES, 'UTF-8') ?></strong>
                      </td>
                      <td>
                        <div class="nombre-col">
                          <span class="alumno-nombre-principal"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></span>
                          <span class="alumno-fecha-reg">Registrado: <?= htmlspecialchars(substr($al['fecha_registro'] ?? '', 0, 10), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                      </td>
                      <td>
                        <span class="correo-col" title="<?= htmlspecialchars($correoAlumno, ENT_QUOTES, 'UTF-8') ?>">
                          <?= !empty($correoAlumno) ? htmlspecialchars($correoAlumno, ENT_QUOTES, 'UTF-8') : '<em class="texto-tenue">Sin correo</em>' ?>
                        </span>
                      </td>
                      <td style="text-align: center;">
                        <span class="telefono-col">
                          <?= !empty($al['telefono']) ? htmlspecialchars($al['telefono'], ENT_QUOTES, 'UTF-8') : '<em class="texto-tenue">Sin teléfono</em>' ?>
                        </span>
                      </td>
                      <td style="text-align: center;">
                        <span class="carrera-tag badge-carrera" title="<?= htmlspecialchars($al['nombre_carrera'] ?? 'Sin Carrera', ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($siglaCarrera, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </td>
                      <td style="text-align: center;">
                        <span class="semestre-chip"><?= (int) ($al['semestre_actual'] ?? 1) ?>°</span>
                      </td>
                      <td style="text-align: center;">
                        <?= !empty($al['grupo_academico']) ? htmlspecialchars($al['grupo_academico'], ENT_QUOTES, 'UTF-8') : '<em class="texto-tenue">No asignado</em>' ?>
                      </td>
                      <td>
                        <span class="modalidad-tag"><?= htmlspecialchars($al['sede_modalidad'] ?? 'Presencial', ENT_QUOTES, 'UTF-8') ?></span>
                      </td>
                      <td style="text-align: center;">
                        <span class="badge-estado <?= $estadoClase ?>"><?= htmlspecialchars($al['estado'], ENT_QUOTES, 'UTF-8') ?></span>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center;">
                          <!-- Botón Editar -->
                          <button type="button" class="btn-table-action edit btn-editar-alumno"
                            title="Editar alumno: <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                            aria-label="Editar alumno <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                            data-matricula="<?= htmlspecialchars($al['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                            data-nombre="<?= htmlspecialchars($al['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            data-ap-paterno="<?= htmlspecialchars($al['apellido_paterno'], ENT_QUOTES, 'UTF-8') ?>"
                            data-ap-materno="<?= htmlspecialchars($al['apellido_materno'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            data-correo="<?= htmlspecialchars($correoAlumno, ENT_QUOTES, 'UTF-8') ?>"
                            data-telefono="<?= htmlspecialchars($al['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            data-carrera="<?= (int) ($al['id_carrera'] ?? 0) ?>"
                            data-semestre="<?= (int) ($al['semestre_actual'] ?? 1) ?>"
                            data-grupo="<?= htmlspecialchars($al['grupo_academico'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            data-sede="<?= htmlspecialchars($al['sede_modalidad'] ?? 'Presencial', ENT_QUOTES, 'UTF-8') ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                          </button>

                          <!-- Botón Activar / Desactivar según estado -->
                          <?php if ($al['estado'] === 'Activo'): ?>
                            <button type="button" class="btn-table-action toggle-deactivate btn-toggle-estado"
                              title="Desactivar alumno: <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                              aria-label="Desactivar alumno <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                              data-matricula="<?= htmlspecialchars($al['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                              data-nombre-completo="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                              data-estado-actual="Activo">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="8" y1="12" x2="16" y2="12"></line>
                              </svg>
                            </button>
                          <?php else: ?>
                            <button type="button" class="btn-table-action toggle-activate btn-toggle-estado"
                              title="Activar alumno: <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                              aria-label="Activar alumno <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                              data-matricula="<?= htmlspecialchars($al['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                              data-nombre-completo="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                              data-estado-actual="Inactivo">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                              </svg>
                            </button>
                            <button type="button" class="btn-table-action baja btn-baja-alumno"
                              title="Dar de baja"
                              aria-label="Dar de baja alumno <?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                              data-matricula="<?= htmlspecialchars($al['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                              data-nombre-completo="<?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?>"
                              data-grupo-ingles="<?= htmlspecialchars($al['nombre_grupo_ingles'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                              data-tiene-asignacion="<?= !empty($al['tiene_asignacion_activa']) ? '1' : '0' ?>">
                              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 6h18"></path>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"></path>
                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                              </svg>
                            </button>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>

                <!-- Fila vacía dinámica cuando la búsqueda no coincide -->
                <tr class="fila-vacia" id="filaSinResultados" style="display: none;">
                  <td colspan="10">
                    <div class="estado-vacio">
                      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                      </svg>
                      <p>No se encontraron alumnos que coincidan con los filtros aplicados.</p>
                      <span>Intente con otro término de búsqueda o limpie los filtros.</span>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pie de la Tabla con Contador de Registros (Estilo Niveles) -->
          <?php if ($totalPaginas > 1): ?>
            <nav class="paginacion-alumnos" aria-label="Paginación del directorio de alumnos">
              <?php if ($paginaActual > 1): ?>
                <a href="<?= htmlspecialchars(urlPaginaAlumnos($paramsListado, $paginaActual - 1), ENT_QUOTES, 'UTF-8') ?>" rel="prev">Anterior</a>
              <?php endif; ?>
              <span>Página <?= $paginaActual ?> de <?= $totalPaginas ?></span>
              <?php if ($paginaActual < $totalPaginas): ?>
                <a href="<?= htmlspecialchars(urlPaginaAlumnos($paramsListado, $paginaActual + 1), ENT_QUOTES, 'UTF-8') ?>" rel="next">Siguiente</a>
              <?php endif; ?>
            </nav>
          <?php endif; ?>

          <div class="table-footer">
            <span>
              <?php if ($totalAlumnosFiltrados > 0): ?>
                Mostrando <strong id="contadorFilasVisibles"><?= $desplazamiento + 1 ?>–<?= $desplazamiento + count($alumnos) ?></strong> de <?= $totalAlumnosFiltrados ?> alumnos
              <?php else: ?>
                Mostrando <strong id="contadorFilasVisibles">0</strong> de 0 alumnos
              <?php endif; ?>
            </span>
            <span>ASISTENCIA QR &bull; Programa de Inglés</span>
          </div>
        </section>
      </div>
    </main>
  </div>

  <!-- Modales de Operaciones: Crear, Editar, Confirmación de Estado y Baja -->
  <?php
    include __DIR__ . '/Crear.php';
    include __DIR__ . '/Editar.php';
    include __DIR__ . '/Estado.php';
    include __DIR__ . '/Baja.php';
  ?>

  <!-- Scripts Globales del Coordinador y Específicos de Alumnos -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/global/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/global/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/coordinador/alumnos.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/alumnos.js') ?>"></script>

  <!-- Script para la fecha dinámica del encabezado -->
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const fechaEl = document.getElementById('currentDate');
      if (fechaEl) {
        const opciones = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const fechaHoy = new Date().toLocaleDateString('es-ES', opciones);
        fechaEl.textContent = fechaHoy.charAt(0).toUpperCase() + fechaHoy.slice(1);
      }
    });
  </script>
</body>

</html>
