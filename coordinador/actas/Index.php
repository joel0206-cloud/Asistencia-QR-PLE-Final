<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Actas de Calificaciones
 * Archivo: Index.php
 * Responsabilidad: Listado de asignaciones académicas agrupadas por Periodo Escolar -> Nivel -> Grupo
 *                  para consultar las actas de calificaciones en modo solo lectura.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';

/**
 * Formatea el nombre del grupo evitando duplicar el prefijo "Grupo ".
 */
function actasFormatearNombreGrupo(string $nombreGrupo): string
{
    $limpio = trim($nombreGrupo);
    if ($limpio === '') {
        return 'Sin grupo';
    }
    if (preg_match('/^grupo\b/iu', $limpio) === 1) {
        return $limpio;
    }
    return 'Grupo ' . $limpio;
}

/**
 * Formatea un horario HH:MM:SS - HH:MM:SS a HH:MM - HH:MM.
 */
function actasFormatearHorario(?string $diasSemana, ?string $horaInicio, ?string $horaFin): string
{
    $partes = [];
    $dias = trim((string) $diasSemana);
    if ($dias !== '') {
        $partes[] = $dias;
    }

    if (!empty($horaInicio) && !empty($horaFin)) {
        $inicio = substr((string) $horaInicio, 0, 5);
        $fin    = substr((string) $horaFin, 0, 5);
        $partes[] = $inicio . ' - ' . $fin;
    }

    return implode(' • ', $partes);
}

$hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');

// 1. Consultar periodos escolares del más reciente al más antiguo
$stmtPeriodos = $pdo->query(
    'SELECT id_periodo, nombre, fecha_inicio, fecha_fin, estado
       FROM periodos_escolares
      ORDER BY fecha_inicio DESC, id_periodo DESC'
);
$periodos = $stmtPeriodos->fetchAll(PDO::FETCH_ASSOC);

// 2. Resolver el periodo seleccionado (por defecto el periodo activo actual)
$periodoParam = filter_input(INPUT_GET, 'periodo', FILTER_VALIDATE_INT);
$periodoSeleccionado = null;

if ($periodoParam !== false && $periodoParam !== null && $periodoParam > 0) {
    foreach ($periodos as $p) {
        if ((int) $p['id_periodo'] === $periodoParam) {
            $periodoSeleccionado = $p;
            break;
        }
    }
}

if ($periodoSeleccionado === null && !empty($periodos)) {
    foreach ($periodos as $p) {
        if ((string) ($p['estado'] ?? '') === 'Activo') {
            $periodoSeleccionado = $p;
            break;
        }
    }
    if ($periodoSeleccionado === null) {
        $periodoSeleccionado = $periodos[0];
    }
}

$idPeriodoSeleccionado = $periodoSeleccionado !== null ? (int) $periodoSeleccionado['id_periodo'] : 0;

// 3. Filtros opcionales de Nivel y Buscador por docente/grupo
$nivelParam = filter_input(INPUT_GET, 'nivel', FILTER_VALIDATE_INT);
$filtroNivel = ($nivelParam !== false && $nivelParam !== null && $nivelParam > 0) ? (int) $nivelParam : 0;
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
if (mb_strlen($busqueda, 'UTF-8') > 100) {
    $busqueda = mb_substr($busqueda, 0, 100, 'UTF-8');
}

$nivelesDisponibles = [];
$gruposPorNivel = [];
$totalGrupos = 0;
$totalAlumnosPeriodo = 0;

if ($idPeriodoSeleccionado > 0) {
    // Niveles existentes dentro del periodo seleccionado
    $stmtNiveles = $pdo->prepare(
        'SELECT DISTINCT n.id_nivel, n.nombre_level
           FROM asignaciones_docente ad
          INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
          INNER JOIN niveles n ON n.id_nivel = g.id_nivel
          WHERE ad.id_periodo = :id_periodo
          ORDER BY n.nombre_level ASC'
    );
    $stmtNiveles->execute([':id_periodo' => $idPeriodoSeleccionado]);
    $nivelesDisponibles = $stmtNiveles->fetchAll(PDO::FETCH_ASSOC);

    // Verificar que el nivel recibido pertenezca al periodo seleccionado
    if ($filtroNivel > 0) {
        $nivelValido = false;
        foreach ($nivelesDisponibles as $niv) {
            if ((int) $niv['id_nivel'] === $filtroNivel) {
                $nivelValido = true;
                break;
            }
        }
        if (!$nivelValido) {
            $filtroNivel = 0;
        }
    }

    // Asignaciones del periodo con total de alumnos inscritos
    $sql = "
        SELECT ad.id_asignacion_docente,
               ad.numero_docente,
               ad.id_grupo,
               ad.id_periodo,
               ad.dias_semana,
               ad.hora_inicio,
               ad.hora_fin,
               ad.estado AS estado_asignacion,
               p.nombre AS nombre_periodo,
               p.estado AS estado_periodo,
               p.fecha_fin AS fecha_fin_periodo,
               g.nombre_grupo,
               g.estado AS estado_grupo,
               n.id_nivel,
               n.nombre_level,
               n.estado AS estado_nivel,
               CONCAT_WS(' ', u.nombre, u.apellido_paterno, NULLIF(u.apellido_materno, '')) AS docente_nombre,
               (SELECT COUNT(DISTINCT a.matricula)
                  FROM asignaciones_alumno aa
                 INNER JOIN alumnos a ON a.matricula = aa.matricula
                 WHERE aa.id_grupo = ad.id_grupo
                   AND aa.id_periodo = ad.id_periodo
                   AND (
                        (p.estado <> 'Activo' OR p.fecha_fin < :hoy_sub OR ad.estado <> 'Activa' OR g.estado <> 'Activo' OR n.estado <> 'Activo')
                        OR (aa.fecha_fin IS NULL AND a.estado = 'Activo')
                   )) AS total_alumnos
          FROM asignaciones_docente ad
         INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
         INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
         INNER JOIN niveles n ON n.id_nivel = g.id_nivel
         INNER JOIN usuarios u ON u.numero_identificador = ad.numero_docente
         WHERE ad.id_periodo = :id_periodo
    ";

    $params = [
        ':hoy_sub'    => $hoy,
        ':id_periodo' => $idPeriodoSeleccionado,
    ];

    if ($filtroNivel > 0) {
        $sql .= ' AND n.id_nivel = :id_nivel';
        $params[':id_nivel'] = $filtroNivel;
    }

    if ($busqueda !== '') {
        $sql .= " AND CONCAT_WS(' ', n.nombre_level, g.nombre_grupo, u.nombre, u.apellido_paterno, u.apellido_materno, ad.numero_docente) LIKE :busqueda";
        $params[':busqueda'] = '%' . $busqueda . '%';
    }

    $sql .= ' ORDER BY n.nombre_level ASC, g.nombre_grupo ASC, ad.id_asignacion_docente ASC';

    $stmtAsignaciones = $pdo->prepare($sql);
    $stmtAsignaciones->execute($params);
    $asignaciones = $stmtAsignaciones->fetchAll(PDO::FETCH_ASSOC);

    foreach ($asignaciones as $asig) {
        $idNivel = (int) $asig['id_nivel'];
        if (!isset($gruposPorNivel[$idNivel])) {
            $gruposPorNivel[$idNivel] = [
                'id_nivel'     => $idNivel,
                'nombre_level' => (string) $asig['nombre_level'],
                'grupos'       => [],
            ];
        }
        $gruposPorNivel[$idNivel]['grupos'][] = $asig;
        $totalGrupos++;
        $totalAlumnosPeriodo += (int) $asig['total_alumnos'];
    }
}

$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr(trim((string) $nombreCoordinador), 0, 2));
$hayFiltrosSecundarios = ($filtroNivel > 0 || $busqueda !== '');
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Actas de Calificaciones | Control de Asistencia QR</title>
  <meta name="description" content="Consulta institucional de actas de calificaciones por periodo escolar, nivel y grupo.">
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
  <link rel="stylesheet" href="../../assets/css/coordinador/actas.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/actas.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <?= renderizarContenedorNotificaciones() ?>

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'actas';
    require_once __DIR__ . '/../../menu.php';
    ?>

    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Alternar menú lateral" title="Alternar menú lateral">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <div class="header-title-box">
            <h1>Actas de Calificaciones</h1>
            <p>Consulta de calificaciones por periodo escolar, nivel y grupo</p>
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

          <div class="header-date-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span id="currentDate">--</span>
          </div>
        </div>
      </header>

      <div class="actas-container">
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li>
              <a href="../PanelCoordinador.php" class="breadcrumb-link">
                <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                </svg>
                Panel Principal
              </a>
            </li>
            <li><span class="breadcrumb-separator" aria-hidden="true">/</span><span class="breadcrumb-current" aria-current="page">Actas de Calificaciones</span></li>
          </ol>
        </nav>

        <div class="module-header">
          <div class="module-title">
            <h2>
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="8" y1="13" x2="16" y2="13"></line>
                <line x1="8" y1="17" x2="13" y2="17"></line>
                <polyline points="14 17 15.5 18.5 18 16"></polyline>
              </svg>
              Actas por Periodo, Nivel y Grupo
            </h2>
            <p>Selecciona un periodo escolar y elige el grupo para consultar su acta de calificaciones en modo solo lectura.</p>
          </div>

          <?php if ($periodoSeleccionado !== null): ?>
            <div class="actas-periodo-pill <?= ($periodoSeleccionado['estado'] ?? '') === 'Activo' ? 'is-activo' : 'is-inactivo' ?>">
              <span class="actas-dot" aria-hidden="true"></span>
              <span><?= htmlspecialchars((string) $periodoSeleccionado['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
              <strong>(<?= htmlspecialchars((string) $periodoSeleccionado['estado'], ENT_QUOTES, 'UTF-8') ?>)</strong>
            </div>
          <?php endif; ?>
        </div>

        <?php if (empty($periodos)): ?>
          <div class="actas-empty-card">
            <div class="actas-empty-icon" aria-hidden="true">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
            </div>
            <h3>No hay periodos escolares registrados</h3>
            <p>Aún no existen periodos escolares en el sistema para consultar actas de calificaciones.</p>
          </div>
        <?php else: ?>
          <!-- Barra de Búsqueda y Filtrado Compacta (estilo Directorio de Alumnos) -->
          <section class="toolbar-actas filter-toolbar" aria-label="Herramientas de filtrado de actas">
            <form method="get" action="Index.php" class="filtros-formulario" id="formFiltrosActas">
              <div class="campo-filtro campo-filtro-periodo">
                <select name="periodo" id="filtroPeriodo" aria-label="Seleccionar periodo escolar">
                  <?php foreach ($periodos as $p): ?>
                    <option value="<?= (int) $p['id_periodo'] ?>" <?= (int) $p['id_periodo'] === $idPeriodoSeleccionado ? 'selected' : '' ?>>
                      <?= htmlspecialchars((string) $p['nombre'] . ' (' . (string) $p['estado'] . ')', ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <?php if (!empty($nivelesDisponibles)): ?>
                <div class="campo-filtro campo-filtro-nivel">
                  <select name="nivel" id="filtroNivel" aria-label="Filtrar por nivel" onchange="this.form.submit()">
                    <option value="0">Todos los niveles</option>
                    <?php foreach ($nivelesDisponibles as $niv): ?>
                      <option value="<?= (int) $niv['id_nivel'] ?>" <?= (int) $niv['id_nivel'] === $filtroNivel ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $niv['nombre_level'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php endif; ?>

              <div class="campo-busqueda">
                <input
                  type="text"
                  id="busquedaActas"
                  name="busqueda"
                  value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                  placeholder="Buscar por docente, grupo o nivel..."
                  maxlength="100"
                  autocomplete="off">
              </div>

              <button type="submit" class="btn-primary-action actas-btn-buscar">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <span>Buscar</span>
              </button>

              <?php if ($hayFiltrosSecundarios): ?>
                <a href="Index.php?periodo=<?= $idPeriodoSeleccionado ?>" class="btn-limpiar" title="Restablecer filtros">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"></polyline>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                  </svg>
                  Limpiar
                </a>
              <?php endif; ?>
            </form>
          </section>

          <!-- Resumen rápido del periodo filtrado -->
          <div class="actas-summary-strip">
            <div class="actas-summary-chip">
              <span class="actas-summary-label">Niveles mostrados</span>
              <strong class="actas-summary-value"><?= count($gruposPorNivel) ?></strong>
            </div>
            <div class="actas-summary-chip">
              <span class="actas-summary-label">Grupos en periodo</span>
              <strong class="actas-summary-value"><?= $totalGrupos ?></strong>
            </div>
            <div class="actas-summary-chip">
              <span class="actas-summary-label">Alumnos inscritos</span>
              <strong class="actas-summary-value"><?= number_format($totalAlumnosPeriodo) ?></strong>
            </div>
          </div>

          <?php if (empty($gruposPorNivel)): ?>
            <div class="actas-empty-card">
              <div class="actas-empty-icon" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="9" y1="15" x2="15" y2="15"></line>
                </svg>
              </div>
              <h3>No se encontraron grupos para este filtro</h3>
              <p>
                <?= $hayFiltrosSecundarios
                    ? 'Prueba limpiando la búsqueda o eligiendo otro nivel dentro del periodo seleccionado.'
                    : 'Este periodo escolar aún no tiene asignaciones de docente a grupo registradas.' ?>
              </p>
            </div>
          <?php else: ?>
            <div class="actas-niveles-list">
              <?php foreach ($gruposPorNivel as $bloqueNivel): ?>
                <section class="actas-nivel-section" aria-labelledby="nivel-heading-<?= (int) $bloqueNivel['id_nivel'] ?>">
                  <header class="actas-nivel-header">
                    <div class="actas-nivel-title-wrap">
                      <span class="actas-nivel-badge">Nivel</span>
                      <h3 id="nivel-heading-<?= (int) $bloqueNivel['id_nivel'] ?>">
                        <?= htmlspecialchars($bloqueNivel['nombre_level'], ENT_QUOTES, 'UTF-8') ?>
                      </h3>
                    </div>
                    <span class="actas-nivel-count">
                      <?= count($bloqueNivel['grupos']) ?> <?= count($bloqueNivel['grupos']) === 1 ? 'grupo' : 'grupos' ?>
                    </span>
                  </header>

                  <div class="actas-grupos-grid">
                    <?php foreach ($bloqueNivel['grupos'] as $grupo): ?>
                      <?php
                      $nombreGrupoLimpio = trim((string) $grupo['nombre_grupo']);
                      $nivelPrefijoActas = trim((string) ($bloqueNivel['nombre_level'] ?? ''));
                      if ($nivelPrefijoActas !== '' && mb_stripos($nombreGrupoLimpio, $nivelPrefijoActas, 0, 'UTF-8') === 0) {
                          $recortadoActas = trim(mb_substr($nombreGrupoLimpio, mb_strlen($nivelPrefijoActas, 'UTF-8'), null, 'UTF-8'));
                          if ($recortadoActas !== '') {
                              $nombreGrupoLimpio = $recortadoActas;
                          }
                      }
                      $nombreGrupoFmt = actasFormatearNombreGrupo($nombreGrupoLimpio);
                      $horarioFmt = actasFormatearHorario(
                          $grupo['dias_semana'] ?? null,
                          $grupo['hora_inicio'] ?? null,
                          $grupo['hora_fin'] ?? null
                      );
                      $totalAlumnos = (int) ($grupo['total_alumnos'] ?? 0);
                      $asignacionActiva = ((string) ($grupo['estado_asignacion'] ?? 'Activa') === 'Activa');
                      ?>
                      <article class="actas-grupo-card">
                        <div class="actas-grupo-top">
                          <div class="actas-grupo-heading">
                            <h4><?= htmlspecialchars($nombreGrupoFmt, ENT_QUOTES, 'UTF-8') ?></h4>
                            <?php if ($horarioFmt !== ''): ?>
                              <span class="actas-grupo-schedule"><?= htmlspecialchars($horarioFmt, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                          </div>
                          <?php if (!$asignacionActiva): ?>
                            <span class="actas-status-tag is-inactiva">Inactiva</span>
                          <?php endif; ?>
                        </div>

                        <dl class="actas-grupo-meta">
                          <div class="actas-meta-row">
                            <dt>
                              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                              </svg>
                              <span>Docente titular</span>
                            </dt>
                            <dd><?= htmlspecialchars(trim((string) $grupo['docente_nombre']) ?: 'Sin asignar', ENT_QUOTES, 'UTF-8') ?></dd>
                          </div>

                          <div class="actas-meta-row">
                            <dt>
                              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                              </svg>
                              <span>Alumnos inscritos</span>
                            </dt>
                            <dd>
                              <span class="actas-alumnos-pill">
                                <?= $totalAlumnos ?> <?= $totalAlumnos === 1 ? 'alumno' : 'alumnos' ?>
                              </span>
                            </dd>
                          </div>
                        </dl>

                        <div class="actas-grupo-footer">
                          <a href="VerActa.php?id=<?= (int) $grupo['id_asignacion_docente'] ?>" class="btn-primary-action actas-btn-ver">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                              <polyline points="14 2 14 8 20 8"></polyline>
                              <line x1="16" y1="13" x2="8" y2="13"></line>
                              <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                            <span>Ver Acta</span>
                          </a>
                        </div>
                      </article>
                    <?php endforeach; ?>
                  </div>
                </section>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
  <script>
    (function() {
      var selectPeriodo = document.getElementById('filtroPeriodo');
      var formFiltros = document.getElementById('formFiltrosActas');
      if (selectPeriodo && formFiltros) {
        selectPeriodo.addEventListener('change', function() {
          var selectNivel = document.getElementById('filtroNivel');
          if (selectNivel) {
            selectNivel.value = '0';
          }
          formFiltros.submit();
        });
      }
    })();
  </script>
</body>

</html>
