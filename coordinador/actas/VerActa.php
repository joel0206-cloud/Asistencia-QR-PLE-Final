<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Actas de Calificaciones
 * Archivo: VerActa.php
 * Responsabilidad: Vista de acta de calificaciones de un grupo en modo 100% solo lectura,
 *                  reutilizando el cálculo oficial de ple_backend/modelos/Acta.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../ple_backend/modelos/Acta.php';
require_once __DIR__ . '/../../ple_backend/modelos/Registro.php';
require_once __DIR__ . '/ExportadorActa.php';

/**
 * Formatea el nombre del grupo evitando duplicar el prefijo "Grupo ".
 */
function verActaFormatearGrupo(string $nombreGrupo): string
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
 * Formatea horario si está disponible en la asignación.
 */
function verActaFormatearHorario(?string $diasSemana, ?string $horaInicio, ?string $horaFin): string
{
    $partes = [];
    $dias = trim((string) $diasSemana);
    if ($dias !== '') {
        $partes[] = $dias;
    }
    if (!empty($horaInicio) && !empty($horaFin)) {
        $partes[] = substr((string) $horaInicio, 0, 5) . ' - ' . substr((string) $horaFin, 0, 5);
    }
    return implode(' • ', $partes);
}

$idAsignacion = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idAsignacion === false || $idAsignacion === null || $idAsignacion <= 0) {
    notificarError('El identificador del acta solicitada no es válido.');
    redirigirPRG('Index.php');
}

$stmtAsig = $pdo->prepare("
    SELECT ad.id_asignacion_docente,
           ad.numero_docente,
           ad.id_grupo,
           ad.id_periodo,
           ad.dias_semana,
           ad.hora_inicio,
           ad.hora_fin,
           ad.estado AS estado_asignacion,
           p.nombre AS nombre_periodo,
           p.fecha_inicio,
           p.fecha_fin,
           p.estado AS estado_periodo,
           g.nombre_grupo,
           g.estado AS estado_grupo,
           n.id_nivel,
           n.nombre_level,
           n.estado AS estado_nivel,
           CONCAT_WS(' ', u.nombre, u.apellido_paterno, NULLIF(u.apellido_materno, '')) AS docente_nombre
      FROM asignaciones_docente ad
     INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
     INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
     INNER JOIN niveles n ON n.id_nivel = g.id_nivel
     INNER JOIN usuarios u ON u.numero_identificador = ad.numero_docente
     WHERE ad.id_asignacion_docente = :id
     LIMIT 1
");
$stmtAsig->execute([':id' => $idAsignacion]);
$asignacion = $stmtAsig->fetch(PDO::FETCH_ASSOC);

if (!$asignacion) {
    notificarError('No se encontró la asignación académica solicitada.');
    redirigirPRG('Index.php');
}

$hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');
$esHistorico = (
    (string) ($asignacion['estado_periodo'] ?? '') !== 'Activo'
    || (!empty($asignacion['fecha_fin']) && (string) $asignacion['fecha_fin'] < $hoy)
    || (string) ($asignacion['estado_asignacion'] ?? '') !== 'Activa'
    || (string) ($asignacion['estado_grupo'] ?? '') !== 'Activo'
    || (string) ($asignacion['estado_nivel'] ?? '') !== 'Activo'
);

$acta = Acta::construir($pdo, (int) $idAsignacion, $esHistorico);
$unidadesTodas = $acta['unidades'] ?? [];
$unidadesCompletas = array_values(array_filter(
    $unidadesTodas,
    static fn(array $u): bool => !empty($u['completa'])
));
$unidadesIncompletas = array_values(array_filter(
    $unidadesTodas,
    static fn(array $u): bool => empty($u['completa'])
));

$filas = $acta['filas'] ?? [];
$hayUnidadesCompletas = count($unidadesCompletas) > 0;
$totalAlumnos = count($filas);
$totalAprobados = 0;
$totalReprobados = 0;
$promedioGeneral = null;

if ($hayUnidadesCompletas && $totalAlumnos > 0) {
    $sumaPromedios = 0.0;
    foreach ($filas as $fila) {
        if (!empty($fila['aprobado'])) {
            $totalAprobados++;
        } else {
            $totalReprobados++;
        }
        $sumaPromedios += (float) ($fila['promedio'] ?? 0.0);
    }
    $promedioGeneral = round($sumaPromedios / $totalAlumnos, 2);
}

// Buscador por matrícula o nombre del alumno y paginación de 5 registros
$busquedaAlumno = trim((string) ($_GET['busqueda'] ?? ''));
if (mb_strlen($busquedaAlumno, 'UTF-8') > 100) {
    $busquedaAlumno = mb_substr($busquedaAlumno, 0, 100, 'UTF-8');
}

$filasFiltradas = $filas;
if ($busquedaAlumno !== '' && $totalAlumnos > 0) {
    $filasFiltradas = array_values(array_filter(
        $filas,
        static function (array $fila) use ($busquedaAlumno): bool {
            $mat = (string) ($fila['matricula'] ?? '');
            $nom = (string) ($fila['nombre'] ?? '');
            return mb_stripos($mat, $busquedaAlumno, 0, 'UTF-8') !== false
                || mb_stripos($nom, $busquedaAlumno, 0, 'UTF-8') !== false;
        }
    ));
}

$paginaSolicitada = max(1, (int) ($_GET['pagina'] ?? 1));
$totalFilasFiltradas = count($filasFiltradas);
$paginacion = calcularParametrosPaginacion($totalFilasFiltradas, $paginaSolicitada, 5);
$filasPaginadas = array_slice($filasFiltradas, $paginacion['desplazamiento'], $paginacion['por_pagina']);

$paramsPaginacion = ['id' => (int) $idAsignacion];
if ($busquedaAlumno !== '') {
    $paramsPaginacion['busqueda'] = $busquedaAlumno;
}

// Pestañas del acta (Concentrado de Calificaciones / Registro de Auditoría)
$tabActivo = trim((string) ($_GET['tab'] ?? 'calificaciones'));
if (!in_array($tabActivo, ['calificaciones', 'auditoria'], true)) {
    $tabActivo = 'calificaciones';
}

// Historial de auditoría de calificaciones del grupo (solo lectura)
$auditoriaRegistros = Registro::obtenerAuditoriaPorCurso($pdo, (int) $idAsignacion);
$totalAuditoria = count($auditoriaRegistros);
$paginaAudSolicitada = max(1, (int) ($_GET['pagina_aud'] ?? 1));
$paginacionAud = calcularParametrosPaginacion($totalAuditoria, $paginaAudSolicitada, 5);
$auditoriaPaginada = array_slice($auditoriaRegistros, $paginacionAud['desplazamiento'], $paginacionAud['por_pagina']);
$paramsPaginacionAud = ['id' => (int) $idAsignacion, 'tab' => 'auditoria'];

$urlVolver = 'Index.php?periodo=' . (int) $asignacion['id_periodo'];
$nombreGrupoLimpio = trim((string) $asignacion['nombre_grupo']);
$nivelPrefijoActa  = trim((string) ($asignacion['nombre_level'] ?? ''));
if ($nivelPrefijoActa !== '' && mb_stripos($nombreGrupoLimpio, $nivelPrefijoActa, 0, 'UTF-8') === 0) {
    $recortadoActa = trim(mb_substr($nombreGrupoLimpio, mb_strlen($nivelPrefijoActa, 'UTF-8'), null, 'UTF-8'));
    if ($recortadoActa !== '') {
        $nombreGrupoLimpio = $recortadoActa;
    }
}
$nombreGrupoFmt = verActaFormatearGrupo($nombreGrupoLimpio);

// Atender exportaciones oficiales (Excel / PDF) antes de emitir HTML
if (isset($_GET['exportar'])) {
    $formatoExportar = strtolower(trim((string) $_GET['exportar']));
    if (in_array($formatoExportar, ['excel', 'xlsx', 'pdf'], true)) {
        if (!$hayUnidadesCompletas || empty($filasFiltradas)) {
            notificarError('No hay calificaciones disponibles para exportar con los criterios actuales.');
            redirigirPRG('VerActa.php?id=' . (int) $idAsignacion . ($busquedaAlumno !== '' ? '&busqueda=' . rawurlencode($busquedaAlumno) : ''));
        }
        if ($formatoExportar === 'pdf') {
            exportarActaCoordinadorPdf($asignacion, $nombreGrupoFmt, $unidadesCompletas, $filasFiltradas, $busquedaAlumno);
        }
        exportarActaCoordinadorXlsx($asignacion, $nombreGrupoFmt, $unidadesCompletas, $filasFiltradas, $busquedaAlumno);
    }
}

$horarioFmt = verActaFormatearHorario(
    $asignacion['dias_semana'] ?? null,
    $asignacion['hora_inicio'] ?? null,
    $asignacion['hora_fin'] ?? null
);

$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr(trim((string) $nombreCoordinador), 0, 2));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Acta <?= htmlspecialchars((string) $asignacion['nombre_level'] . ' • ' . $nombreGrupoFmt, ENT_QUOTES, 'UTF-8') ?> | Control de Asistencia QR</title>
  <meta name="description" content="Acta de calificaciones en modo solo lectura para Coordinación.">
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
            <h1>Acta de Calificaciones</h1>
            <p><?= htmlspecialchars((string) $asignacion['nombre_level'] . ' • ' . $nombreGrupoFmt, ENT_QUOTES, 'UTF-8') ?> • <strong>Solo Lectura</strong></p>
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
            <li>
              <span class="breadcrumb-separator" aria-hidden="true">/</span>
              <a href="<?= htmlspecialchars($urlVolver, ENT_QUOTES, 'UTF-8') ?>" class="breadcrumb-link">Actas de Calificaciones</a>
            </li>
            <li>
              <span class="breadcrumb-separator" aria-hidden="true">/</span>
              <span class="breadcrumb-current" aria-current="page"><?= htmlspecialchars((string) $asignacion['nombre_level'] . ' - ' . $nombreGrupoFmt, ENT_QUOTES, 'UTF-8') ?></span>
            </li>
          </ol>
        </nav>

        <!-- Encabezado institucional del acta -->
        <section class="actas-acta-header" aria-label="Información general del acta">
          <div class="actas-acta-header-top">
            <div class="actas-acta-title-block">
              <span class="actas-readonly-badge">Consulta Oficial • Solo Lectura</span>
              <h2>Acta de Calificaciones</h2>
            </div>

            <a href="<?= htmlspecialchars($urlVolver, ENT_QUOTES, 'UTF-8') ?>" class="coordinator-btn-back">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
              </svg>
              <span>Volver a Actas</span>
            </a>
          </div>

          <div class="actas-meta-grid">
            <div class="actas-meta-box">
              <span class="actas-meta-label">Periodo</span>
              <strong class="actas-meta-value">
                <?= htmlspecialchars((string) $asignacion['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?>
                <span class="actas-inline-estado <?= ($asignacion['estado_periodo'] ?? '') === 'Activo' ? 'is-activo' : 'is-inactivo' ?>">
                  (<?= htmlspecialchars((string) $asignacion['estado_periodo'], ENT_QUOTES, 'UTF-8') ?>)
                </span>
              </strong>
            </div>

            <div class="actas-meta-box">
              <span class="actas-meta-label">Nivel</span>
              <strong class="actas-meta-value"><?= htmlspecialchars((string) $asignacion['nombre_level'], ENT_QUOTES, 'UTF-8') ?></strong>
            </div>

            <div class="actas-meta-box">
              <span class="actas-meta-label">Grupo</span>
              <strong class="actas-meta-value"><?= htmlspecialchars($nombreGrupoFmt, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>

            <div class="actas-meta-box">
              <span class="actas-meta-label">Docente Titular</span>
              <strong class="actas-meta-value"><?= htmlspecialchars(trim((string) $asignacion['docente_nombre']) ?: 'Sin asignar', ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
          </div>
        </section>

        <!-- Tarjetas resumen -->
        <section class="actas-resumen-grid" aria-label="Resumen estadístico del acta">
          <div class="actas-stat-card is-primary">
            <div class="actas-stat-icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <div class="actas-stat-body">
              <span class="actas-stat-label">Total de alumnos</span>
              <strong class="actas-stat-value"><?= number_format($totalAlumnos) ?></strong>
            </div>
          </div>

          <div class="actas-stat-card is-success">
            <div class="actas-stat-icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
            <div class="actas-stat-body">
              <span class="actas-stat-label">Aprobados (&ge; <?= (int) Acta::NOTA_APROBATORIA ?>)</span>
              <strong class="actas-stat-value"><?= ($hayUnidadesCompletas && $totalAlumnos > 0) ? number_format($totalAprobados) : '—' ?></strong>
            </div>
          </div>

          <div class="actas-stat-card is-danger">
            <div class="actas-stat-icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
              </svg>
            </div>
            <div class="actas-stat-body">
              <span class="actas-stat-label">Reprobados (&lt; <?= (int) Acta::NOTA_APROBATORIA ?>)</span>
              <strong class="actas-stat-value"><?= ($hayUnidadesCompletas && $totalAlumnos > 0) ? number_format($totalReprobados) : '—' ?></strong>
            </div>
          </div>

          <div class="actas-stat-card is-info">
            <div class="actas-stat-icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="20" x2="18" y2="10"></line>
                <line x1="12" y1="20" x2="12" y2="4"></line>
                <line x1="6" y1="20" x2="6" y2="14"></line>
              </svg>
            </div>
            <div class="actas-stat-body">
              <span class="actas-stat-label">Promedio general del grupo</span>
              <strong class="actas-stat-value"><?= $promedioGeneral !== null ? number_format($promedioGeneral, 2) : '—' ?></strong>
            </div>
          </div>
        </section>

        <!-- Pestañas de navegación del Acta -->
        <nav class="actas-tabs" role="tablist" aria-label="Secciones del acta de calificaciones">
          <a href="VerActa.php?id=<?= (int) $idAsignacion ?>"
             class="actas-tab-btn <?= $tabActivo === 'calificaciones' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'calificaciones' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="8" y1="13" x2="16" y2="13"></line>
              <line x1="8" y1="17" x2="16" y2="17"></line>
            </svg>
            <span>Concentrado de Calificaciones</span>
          </a>

          <a href="VerActa.php?id=<?= (int) $idAsignacion ?>&amp;tab=auditoria"
             class="actas-tab-btn <?= $tabActivo === 'auditoria' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'auditoria' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Registro de Auditoría</span>
            <span class="actas-tab-badge"><?= $totalAuditoria ?></span>
          </a>
        </nav>

        <?php if ($tabActivo === 'auditoria'): ?>
          <?php if ($totalAuditoria === 0): ?>
            <div class="actas-empty-card">
              <div class="actas-empty-icon" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
              </div>
              <h3>Sin modificaciones registradas</h3>
              <p>No se han realizado cambios posteriores a las calificaciones o comentarios asentados en este grupo.</p>
            </div>
          <?php else: ?>
            <section class="tabla-contenedor actas-table-card" aria-label="Registro de auditoría de calificaciones">
              <div class="tabla-cabecera-info actas-table-header">
                <div>
                  <strong>Historial Inmutable de Modificaciones</strong>
                  <span class="actas-table-sub"> &bull; Ordenado del cambio más reciente al más antiguo</span>
                </div>
                <span class="actas-unidades-badge">
                  <?= $totalAuditoria ?> <?= $totalAuditoria === 1 ? 'modificación registrada' : 'modificaciones registradas' ?>
                </span>
              </div>

              <div class="tabla-scroll actas-table-responsive">
                <table class="actas-table actas-audit-table">
                  <thead>
                    <tr>
                      <th scope="col" class="col-num">#</th>
                      <th scope="col" class="col-fecha">Fecha y Hora</th>
                      <th scope="col" class="col-audit-alumno">Alumno</th>
                      <th scope="col" class="col-actividad">Actividad / Unidad</th>
                      <th scope="col" class="col-cambio-nota">Calificación</th>
                      <th scope="col" class="col-comentario">Comentario Anterior</th>
                      <th scope="col" class="col-comentario">Comentario Nuevo</th>
                      <th scope="col" class="col-docente">Docente</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $numAud = $paginacionAud['desplazamiento'] + 1; ?>
                    <?php foreach ($auditoriaPaginada as $reg): ?>
                      <?php
                      $notaAnt = (float) ($reg['nota_anterior'] ?? 0.0);
                      $notaNva = (float) ($reg['nota_nueva'] ?? 0.0);
                      $claseDelta = 'is-equal';
                      if ($notaNva > $notaAnt) {
                          $claseDelta = 'is-up';
                      } elseif ($notaNva < $notaAnt) {
                          $claseDelta = 'is-down';
                      }

                      $comAnt = trim((string) ($reg['comentario_anterior'] ?? ''));
                      $comNvo = trim((string) ($reg['comentario_nuevo'] ?? ''));
                      $fechaRaw = (string) ($reg['fecha_modificacion'] ?? '');
                      $fechaFmt = $fechaRaw !== '' ? date('d/m/Y H:i', strtotime($fechaRaw)) : '—';
                      ?>
                      <tr>
                        <td class="col-num">#<?= $numAud++ ?></td>
                        <td class="col-fecha"><?= htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="col-audit-alumno">
                          <div class="actas-audit-student">
                            <span class="actas-audit-student-name"><?= htmlspecialchars((string) ($reg['alumno_nombre'] ?? 'Alumno'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="matricula-col"><?= htmlspecialchars((string) ($reg['matricula'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                          </div>
                        </td>
                        <td class="col-actividad">
                          <div class="actas-audit-activity">
                            <strong><?= htmlspecialchars((string) ($reg['actividad_titulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars((string) ($reg['tema_titulo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                          </div>
                        </td>
                        <td class="col-cambio-nota">
                          <div class="actas-grade-diff <?= $claseDelta ?>">
                            <span class="actas-grade-old"><?= number_format($notaAnt, 2) ?></span>
                            <span class="actas-diff-arrow" aria-hidden="true">&rarr;</span>
                            <span class="actas-grade-new"><?= number_format($notaNva, 2) ?></span>
                          </div>
                        </td>
                        <td class="col-comentario">
                          <div class="actas-comment-box <?= $comAnt === '' ? 'actas-comment-empty' : 'actas-comment-old' ?>">
                            <?= $comAnt !== '' ? nl2br(htmlspecialchars($comAnt, ENT_QUOTES, 'UTF-8')) : 'Sin comentario' ?>
                          </div>
                        </td>
                        <td class="col-comentario">
                          <div class="actas-comment-box <?= $comNvo === '' ? 'actas-comment-empty' : 'actas-comment-new' ?>">
                            <?= $comNvo !== '' ? nl2br(htmlspecialchars($comNvo, ENT_QUOTES, 'UTF-8')) : 'Sin comentario' ?>
                          </div>
                        </td>
                        <td class="col-docente"><?= htmlspecialchars((string) ($reg['docente_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <div class="table-footer">
                <span>
                  Mostrando <strong><?= $paginacionAud['desplazamiento'] + 1 ?>–<?= $paginacionAud['desplazamiento'] + count($auditoriaPaginada) ?></strong> de <?= $totalAuditoria ?> <?= $totalAuditoria === 1 ? 'modificación' : 'modificaciones' ?>
                </span>
                <?= renderizarPaginacion($paginacionAud['pagina_actual'], $paginacionAud['total_paginas'], $paramsPaginacionAud, 'pagina_aud') ?>
                <span>ASISTENCIA QR &bull; Programa de Inglés</span>
              </div>
            </section>
          <?php endif; ?>
        <?php elseif (!$hayUnidadesCompletas): ?>
          <div class="actas-alert-info" role="status">
            <div class="actas-alert-icon" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
              </svg>
            </div>
            <div class="actas-alert-content">
              <h3>Aún no hay unidades completas al 100%</h3>
              <p>
                El acta de calificaciones promedia únicamente las unidades cuya ponderación suma exactamente <strong>100%</strong>.
                <?= empty($unidadesTodas)
                    ? 'Actualmente este grupo todavía no tiene unidades registradas en su aula virtual.'
                    : 'Actualmente ninguna unidad de este grupo alcanza el 100% de ponderación.' ?>
              </p>

              <?php if (!empty($unidadesIncompletas)): ?>
                <div class="actas-unidades-pendientes">
                  <?php foreach ($unidadesIncompletas as $uInc): ?>
                    <span class="actas-unidad-chip">
                      <?= htmlspecialchars((string) $uInc['titulo'], ENT_QUOTES, 'UTF-8') ?>:
                      <strong><?= number_format((float) $uInc['total_ponderacion'], 0) ?>% / 100%</strong>
                    </span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php elseif ($totalAlumnos === 0): ?>
          <div class="actas-empty-card">
            <div class="actas-empty-icon" aria-hidden="true">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
              </svg>
            </div>
            <h3>Sin alumnos inscritos en este grupo</h3>
            <p>No se encontraron alumnos inscritos en este grupo para calcular filas en el acta.</p>
          </div>
        <?php else: ?>
          <?php if (!empty($unidadesIncompletas)): ?>
            <div class="actas-notice-bar" role="note">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
              </svg>
              <span>
                Se promedian <?= count($unidadesCompletas) ?> <?= count($unidadesCompletas) === 1 ? 'unidad completa (100%)' : 'unidades completas (100%)' ?>.
                Hay <?= count($unidadesIncompletas) ?> <?= count($unidadesIncompletas) === 1 ? 'unidad en progreso' : 'unidades en progreso' ?> con ponderación menor al 100% que aún no se incluye<?= count($unidadesIncompletas) === 1 ? '' : 'n' ?> en el promedio final.
              </span>
            </div>
          <?php endif; ?>

          <!-- Buscador compacto arriba de la tabla (estilo Directorio de Alumnos) -->
          <section class="toolbar-actas toolbar-actas--ver-acta filter-toolbar" aria-label="Buscar alumno en el acta">
            <form method="get" action="VerActa.php" class="filtros-formulario" id="formBuscarAlumnoActa">
              <input type="hidden" name="id" value="<?= (int) $idAsignacion ?>">
              <div class="actas-toolbar-search-group">
                <div class="campo-busqueda">
                  <input
                    type="text"
                    id="inputBusquedaAlumnoActa"
                    name="busqueda"
                    value="<?= htmlspecialchars($busquedaAlumno, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Buscar por matrícula o nombre del alumno..."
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

                <a href="VerActa.php?id=<?= (int) $idAsignacion ?>" class="btn-limpiar" title="Limpiar búsqueda y mostrar todo el grupo">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"></polyline>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                  </svg>
                  Limpiar
                </a>
              </div>

              <?php
              $exportQueryActa = 'VerActa.php?id=' . (int) $idAsignacion . ($busquedaAlumno !== '' ? '&busqueda=' . rawurlencode($busquedaAlumno) : '');
              ?>
              <div class="export-actions">
                <span class="export-label">Exportar:</span>
                <a href="<?= htmlspecialchars($exportQueryActa . '&exportar=excel', ENT_QUOTES, 'UTF-8') ?>" class="btn-export excel" title="Exportar concentrado de calificaciones a Microsoft Excel (.xlsx)">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="8" y1="13" x2="16" y2="17"></line>
                    <line x1="16" y1="13" x2="8" y2="17"></line>
                  </svg>
                  Excel
                </a>
                <a href="<?= htmlspecialchars($exportQueryActa . '&exportar=pdf', ENT_QUOTES, 'UTF-8') ?>" class="btn-export pdf" title="Exportar concentrado de calificaciones a PDF">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <path d="M9 15h6"></path>
                    <path d="M9 11h6"></path>
                  </svg>
                  PDF
                </a>
              </div>
            </form>
          </section>

          <section class="tabla-contenedor actas-table-card" aria-label="Tabla de calificaciones del grupo">
            <div class="tabla-cabecera-info actas-table-header">
              <div>
                <strong>Concentrado de Calificaciones por Unidad</strong>
                <span class="actas-table-sub"> &bull; Escala 0.00 a 100.00 &bull; Nota mínima aprobatoria: <?= number_format(Acta::NOTA_APROBATORIA, 2) ?></span>
              </div>
              <span class="actas-unidades-badge">
                <?= count($unidadesCompletas) ?> <?= count($unidadesCompletas) === 1 ? 'unidad evaluada' : 'unidades evaluadas' ?>
              </span>
            </div>

            <div class="tabla-scroll actas-table-responsive">
              <table class="actas-table">
                <thead>
                  <tr>
                    <th scope="col" class="col-num">#</th>
                    <th scope="col" class="col-mat">Matrícula</th>
                    <th scope="col" class="col-alumno">Alumno</th>
                    <?php foreach ($unidadesCompletas as $unidad): ?>
                      <th scope="col" class="col-unidad" title="<?= htmlspecialchars((string) $unidad['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="actas-th-unidad"><?= htmlspecialchars((string) $unidad['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="actas-th-sub">100%</span>
                      </th>
                    <?php endforeach; ?>
                    <th scope="col" class="col-promedio">Promedio Final</th>
                    <th scope="col" class="col-estatus">Estatus</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($filasPaginadas)): ?>
                    <tr class="fila-vacia">
                      <td colspan="<?= 5 + count($unidadesCompletas) ?>">
                        <div class="estado-vacio">
                          <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                          </svg>
                          <p>No se encontraron alumnos que coincidan con la búsqueda.</p>
                          <span>Intente con otra matrícula o nombre, o limpie el filtro.</span>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $numero = $paginacion['desplazamiento'] + 1; ?>
                    <?php foreach ($filasPaginadas as $fila): ?>
                      <?php $aprobado = !empty($fila['aprobado']); ?>
                      <tr>
                        <td class="col-num">#<?= $numero++ ?></td>
                        <td class="col-mat">
                          <span class="matricula-col"><?= htmlspecialchars((string) $fila['matricula'], ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td class="col-alumno"><?= htmlspecialchars((string) $fila['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php foreach ($unidadesCompletas as $unidad): ?>
                          <?php
                          $idTema = (int) $unidad['tema_id'];
                          $notaUnidad = (float) ($fila['promedios_unidad'][$idTema] ?? 0.0);
                          ?>
                          <td class="col-unidad"><?= number_format($notaUnidad, 2) ?></td>
                        <?php endforeach; ?>
                        <td class="col-promedio">
                          <strong><?= number_format((float) $fila['promedio'], 2) ?></strong>
                        </td>
                        <td class="col-estatus">
                          <span class="actas-badge <?= $aprobado ? 'actas-badge-aprobado' : 'actas-badge-reprobado' ?>">
                            <?= $aprobado ? 'Aprobado' : 'Reprobado' ?>
                          </span>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <div class="table-footer">
              <span>
                <?php if ($totalFilasFiltradas > 0): ?>
                  Mostrando <strong><?= $paginacion['desplazamiento'] + 1 ?>–<?= $paginacion['desplazamiento'] + count($filasPaginadas) ?></strong> de <?= $totalFilasFiltradas ?> alumnos
                <?php else: ?>
                  Mostrando <strong>0</strong> de 0 alumnos
                <?php endif; ?>
              </span>
              <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], $paramsPaginacion) ?>
              <span>ASISTENCIA QR &bull; Programa de Inglés</span>
            </div>
          </section>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <script src="../../assets/js/compartido/validaciones.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js') ?>"></script>
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
</body>

</html>
