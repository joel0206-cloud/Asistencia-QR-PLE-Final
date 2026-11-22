<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Historial de Asistencias
 * Archivo: DetalleSesion.php
 * Responsabilidad: Auditoría de solo lectura de un pase de lista emitido por un docente.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/ConsultasHistorial.php';

$idSesion = (int) ($_GET['id'] ?? 0);
$origenTab = in_array($_GET['tab'] ?? '', ['activo', 'general'], true) ? (string) $_GET['tab'] : 'activo';
$idPeriodoOrigen = (int) ($_GET['periodo'] ?? 0);
$filtroEstadoAsist = trim((string) ($_GET['filtro'] ?? ''));
if ($filtroEstadoAsist === 'Inasistencia') {
    $filtroEstadoAsist = 'Falta';
}
if (!in_array($filtroEstadoAsist, ['', 'Presente', 'Retardo', 'Falta', 'Justificado', 'Sin registro'], true)) {
    $filtroEstadoAsist = '';
}

$sesion = obtenerDetalleSesionCoordinador($pdo, $idSesion);

if (!$sesion) {
    notificarError('La sesión de pase de lista solicitada no existe.');
    redirigirPRG('Index.php?tab=' . urlencode($origenTab));
}

$asistencias = obtenerAsistenciasSesionCoordinador(
    $pdo,
    (int) $sesion['id_sesion'],
    (int) $sesion['id_grupo'],
    (int) $sesion['id_periodo']
);

$conteos = [
    'Presente' => 0,
    'Retardo' => 0,
    'Falta' => 0,
    'Justificado' => 0,
    'Sin registro' => 0,
];
foreach ($asistencias as $row) {
    $est = (string) ($row['estado_asistencia'] ?? 'Sin registro');
    if ($est === 'Inasistencia') {
        $est = 'Falta';
    }
    if (isset($conteos[$est])) {
        $conteos[$est]++;
    } else {
        $conteos['Sin registro']++;
    }
}

$totalAlumnosSesion = count($asistencias);
$asistenciasFiltradas = $filtroEstadoAsist === ''
    ? $asistencias
    : array_values(array_filter($asistencias, static function ($row) use ($filtroEstadoAsist): bool {
        $est = (string) ($row['estado_asistencia'] ?? 'Sin registro');
        if ($est === 'Inasistencia') {
            $est = 'Falta';
        }
        return $est === $filtroEstadoAsist;
    }));

$urlVolver = $idPeriodoOrigen > 0
    ? 'Detalle.php?id=' . $idPeriodoOrigen . '&tab=sesiones'
    : 'Index.php?tab=' . urlencode($origenTab);

// Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detalle de Pase de Lista #<?= (int) $sesion['id_sesion'] ?> | ASISTENCIA QR</title>
  <meta name="description" content="Auditoría de asistencia por sesión para el Coordinador.">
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
  <link rel="stylesheet" href="../../assets/css/coordinador/periodos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/periodos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
  <style>
    .sesion-meta-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 0.9rem;
      margin-bottom: 1.25rem;
    }
    .sesion-meta-card {
      background: var(--bg-card, #ffffff);
      border: 1px solid var(--border-color, #e5e7eb);
      border-radius: 10px;
      padding: 0.85rem 1rem;
    }
    .sesion-meta-label {
      display: block;
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--text-muted, #6b7280);
      margin-bottom: 0.25rem;
    }
    .sesion-meta-value {
      font-size: 0.95rem;
      font-weight: 700;
      color: var(--text-main, #1f2937);
    }
    .asist-pill {
      display: inline-flex;
      align-items: center;
      padding: 0.22rem 0.65rem;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
    }
    .asist-pill.presente { background: rgba(16, 185, 129, 0.14); color: #10b981; }
    .asist-pill.retardo { background: rgba(245, 158, 11, 0.14); color: #f59e0b; }
    .asist-pill.falta,
    .asist-pill.inasistencia { background: rgba(239, 68, 68, 0.14); color: #ef4444; }
    .asist-pill.justificado { background: rgba(59, 130, 246, 0.14); color: #3b82f6; }
    .asist-pill.sin-registro { background: rgba(107, 114, 128, 0.14); color: #6b7280; }
  </style>
</head>

<body class="preload">
  <?= renderizarContenedorNotificaciones() ?>

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'historial';
    require_once __DIR__ . '/../../menu.php';
    ?>

    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Alternar menú lateral" title="Alternar menú lateral">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <div class="header-title-box">
            <h1>Auditoría de Pase de Lista</h1>
            <p><?= htmlspecialchars($sesion['nombre_level'] . ' — ' . $sesion['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($sesion['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></p>
          </div>
        </div>

        <div class="header-right">
          <div class="header-user-badge" title="Coordinador en sesión: <?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Coordinador(a)</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>
        </div>
      </header>

      <div class="periodos-container">
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li><a href="../PanelCoordinador.php" class="breadcrumb-link">Inicio</a></li>
            <li class="breadcrumb-separator" aria-hidden="true">/</li>
            <li><a href="Index.php?tab=<?= urlencode($origenTab) ?>" class="breadcrumb-link">Historial</a></li>
            <li class="breadcrumb-separator" aria-hidden="true">/</li>
            <li class="breadcrumb-item active" aria-current="page">Sesión #<?= (int) $sesion['id_sesion'] ?></li>
          </ol>
        </nav>

        <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
          <div>
            <h2 style="font-size: 1.2rem; font-weight: 700; margin: 0; color: var(--text-main);">
              Pase de Lista del <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $sesion['fecha_hora_inicio'])), ENT_QUOTES, 'UTF-8') ?> hrs
            </h2>
            <p style="font-size: 0.88rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">
              Docente: <strong><?= htmlspecialchars($sesion['nombre_docente'], ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars($sesion['numero_docente'], ENT_QUOTES, 'UTF-8') ?>)
            </p>
          </div>
          <a href="<?= htmlspecialchars($urlVolver, ENT_QUOTES, 'UTF-8') ?>" class="btn-secondary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
            &larr; Volver al Historial
          </a>
        </div>

        <div class="sesion-meta-grid">
          <div class="sesion-meta-card">
            <span class="sesion-meta-label">Presentes</span>
            <span class="sesion-meta-value" style="color: #10b981;"><?= $conteos['Presente'] ?></span>
          </div>
          <div class="sesion-meta-card">
            <span class="sesion-meta-label">Retardos</span>
            <span class="sesion-meta-value" style="color: #f59e0b;"><?= $conteos['Retardo'] ?></span>
          </div>
          <div class="sesion-meta-card">
            <span class="sesion-meta-label">Inasistencias</span>
            <span class="sesion-meta-value" style="color: #ef4444;"><?= $conteos['Falta'] ?></span>
          </div>
          <div class="sesion-meta-card">
            <span class="sesion-meta-label">Justificados</span>
            <span class="sesion-meta-value" style="color: #3b82f6;"><?= $conteos['Justificado'] ?></span>
          </div>
          <div class="sesion-meta-card">
            <span class="sesion-meta-label">Estado de Sesión</span>
            <span class="sesion-meta-value"><?= htmlspecialchars($sesion['estado'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>

        <nav class="historial-tabs" role="tablist" aria-label="Filtrar alumnos por estado de asistencia">
          <?php
          $baseUrlSesion = 'DetalleSesion.php?id=' . (int) $sesion['id_sesion'] . '&tab=' . urlencode($origenTab) . ($idPeriodoOrigen > 0 ? '&periodo=' . $idPeriodoOrigen : '');
          $filtrosTabs = [
              '' => ['Todos', $totalAlumnosSesion],
              'Falta' => ['Faltas / Inasistencias', $conteos['Falta']],
              'Presente' => ['Presentes', $conteos['Presente']],
              'Retardo' => ['Retardos', $conteos['Retardo']],
              'Justificado' => ['Justificados', $conteos['Justificado']],
          ];
          foreach ($filtrosTabs as $claveFiltro => [$etiquetaFiltro, $cantFiltro]):
              $activo = ($filtroEstadoAsist === $claveFiltro);
          ?>
            <a href="<?= htmlspecialchars($baseUrlSesion . ($claveFiltro !== '' ? '&filtro=' . urlencode($claveFiltro) : ''), ENT_QUOTES, 'UTF-8') ?>"
               class="historial-tab-btn <?= $activo ? 'active' : '' ?>"
               role="tab"
               aria-selected="<?= $activo ? 'true' : 'false' ?>">
              <span><?= htmlspecialchars($etiquetaFiltro, ENT_QUOTES, 'UTF-8') ?></span>
              <span class="historial-tab-badge"><?= $cantFiltro ?></span>
            </a>
          <?php endforeach; ?>
        </nav>

        <div class="table-card">
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th style="width: 50px;">#</th>
                  <th>Matrícula</th>
                  <th>Alumno</th>
                  <th>Carrera</th>
                  <th>Grupo Académico</th>
                  <th>Estado</th>
                  <th>Método</th>
                  <th>Hora Registro</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($asistenciasFiltradas)): ?>
                  <tr>
                    <td colspan="8" style="text-align: center; padding: 2.5rem;">
                      No hay alumnos registrados con este filtro en la sesión.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php $idx = 1; foreach ($asistenciasFiltradas as $al): ?>
                    <?php
                      $est = (string) $al['estado_asistencia'];
                      $clasePill = match ($est) {
                          'Presente' => 'presente',
                          'Retardo' => 'retardo',
                          'Falta', 'Inasistencia' => 'falta',
                          'Justificado' => 'justificado',
                          default => 'sin-registro',
                      };
                    ?>
                    <tr>
                      <td class="cell-numero"><?= $idx++ ?></td>
                      <td><strong><?= htmlspecialchars((string) $al['matricula'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><?= htmlspecialchars((string) $al['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) $al['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars((string) $al['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><span class="asist-pill <?= $clasePill ?>"><?= htmlspecialchars($est, ENT_QUOTES, 'UTF-8') ?></span></td>
                      <td><?= htmlspecialchars((string) $al['metodo'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= !empty($al['fecha_hora']) ? htmlspecialchars(date('H:i:s', strtotime((string) $al['fecha_hora'])), ENT_QUOTES, 'UTF-8') : '--' ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>

  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
</body>

</html>
