<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: docentes/ple/mis_grupos.php
 *
 * Responsabilidad: Vista del Portal Docente que lista las asignaciones/cursos
 * activos del profesor mediante tarjetas (Cards) responsivas en CSS Grid,
 * consumiendo la fachada `Curso`.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';

// 1. Verificar sesión activa y que el rol corresponda a Docente (Rol = 2)
$usuarioSesion = requerirRol(2);
$numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? '');

// 2. Consultar los cursos activos asignados al docente mediante la Fachada
$misCursos = Curso::obtenerPorDocente($pdo, $numeroDocente);

// 3. Variables de interfaz compartidas con el cascarón del Portal Docente
$seccionActiva = 'grupos';

$partesNombre = array_filter([
    $usuarioSesion['nombre'] ?? '',
    $usuarioSesion['apellido_paterno'] ?? '',
    $usuarioSesion['apellido_materno'] ?? ''
], static fn($p): bool => is_string($p) && trim($p) !== '');

$nombreDocente = !empty($partesNombre)
    ? implode(' ', $partesNombre)
    : ($usuarioSesion['nombre_completo'] ?? 'Docente');
$iniciales = $usuarioSesion['iniciales'] ?? 'DC';

$fecha = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
$dias  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$fechaActual = ucfirst($dias[(int) $fecha->format('w')]) . ', ' . $fecha->format('j') . ' de ' . $meses[(int) $fecha->format('n')] . ' de ' . $fecha->format('Y');

$rutaCssGlobal = __DIR__ . '/../../assets/css/docente/global/panel_docente.css';
$rutaJsGlobal  = __DIR__ . '/../../assets/js/docente/global/panel_docente.js';

$isSidebarCollapsed = (
    isset($_COOKIE['asistencia_qr_docente_sidebar_colapsado'])
    && $_COOKIE['asistencia_qr_docente_sidebar_colapsado'] === 'true'
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Mis Grupos | Plataforma de Lenguas Extranjeras</title>
  <meta name="description" content="Listado de grupos y cursos activos asignados al docente en la Plataforma de Lenguas Extranjeras.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? 2) ?> + '_u' + encodeURIComponent(<?= json_encode($numeroDocente !== '' ? $numeroDocente : 'docente') ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos Globales del Portal Docente -->
  <link rel="stylesheet" href="../../assets/css/docente/global/panel_docente.css?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaCssGlobal), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css'), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css'), ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css'), ENT_QUOTES, 'UTF-8') ?>">

  <!-- Estilos Modulares para las Tarjetas de Cursos PLE -->
  <style>
    .ple-cursos-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 1.35rem;
      margin-top: 1.25rem;
    }

    @media (min-width: 900px) {
      .ple-cursos-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    .ple-curso-card {
      background-color: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: 16px;
      padding: 1.5rem;
      box-shadow: var(--shadow-sm);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 1.25rem;
      transition: var(--transition);
      position: relative;
      overflow: hidden;
    }

    .ple-curso-card::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      width: 5px;
      height: 100%;
      background: var(--primary-gradient);
    }

    .ple-curso-card:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-md);
      border-color: var(--primary-border);
    }

    .ple-curso-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 1rem;
    }

    .ple-curso-badges {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      margin-bottom: 0.55rem;
    }

    .ple-badge-nivel {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: 0.28rem 0.75rem;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.02em;
      background-color: var(--primary-light);
      color: var(--primary);
      border: 1px solid var(--primary-border);
    }

    .ple-badge-estado {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: 0.28rem 0.7rem;
      border-radius: 999px;
      font-size: 0.75rem;
      font-weight: 600;
      background-color: var(--status-active-bg);
      color: var(--status-active-color);
      border: 1px solid var(--status-active-border);
    }

    .ple-curso-titulo {
      margin: 0;
      font-size: 1.2rem;
      font-weight: 700;
      color: var(--text-main);
      line-height: 1.3;
    }

    .ple-curso-periodo {
      margin: 0.3rem 0 0;
      font-size: 0.88rem;
      color: var(--text-muted);
    }

    .ple-curso-meta {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.85rem;
      padding: 0.95rem 1rem;
      border-radius: 12px;
      background-color: var(--bg-body);
      border: 1px solid var(--border-color);
    }

    .ple-meta-item {
      display: flex;
      flex-direction: column;
      gap: 0.2rem;
    }

    .ple-meta-label {
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--text-muted);
    }

    .ple-meta-value {
      font-size: 0.95rem;
      font-weight: 700;
      color: var(--text-main);
    }

    .ple-curso-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding-top: 0.5rem;
      border-top: 1px solid var(--border-color);
    }

    .ple-curso-id-tag {
      font-size: 0.8rem;
      color: var(--text-muted);
      font-weight: 500;
    }

    .ple-btn-aula {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      padding: 0.65rem 1.15rem;
      border-radius: 10px;
      background-color: var(--primary);
      color: #ffffff;
      font-size: 0.88rem;
      font-weight: 600;
      text-decoration: none;
      transition: var(--transition);
      border: 1px solid transparent;
    }

    .ple-btn-aula:hover {
      background-color: var(--primary-hover);
      transform: translateX(2px);
    }

    .ple-empty-state {
      background-color: var(--bg-card);
      border: 1px dashed var(--border-subtle);
      border-radius: 16px;
      padding: 3rem 1.75rem;
      text-align: center;
      margin-top: 1.25rem;
      box-shadow: var(--shadow-sm);
    }

    .ple-empty-icon {
      width: 56px;
      height: 56px;
      margin: 0 auto 1rem;
      border-radius: 14px;
      background-color: var(--primary-light);
      color: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      border: 1px solid var(--primary-border);
    }

    .ple-empty-state h4 {
      margin: 0 0 0.45rem;
      font-size: 1.12rem;
      color: var(--text-main);
    }

    .ple-empty-state p {
      margin: 0 auto;
      max-width: 480px;
      font-size: 0.92rem;
      color: var(--text-muted);
      line-height: 1.5;
    }
  </style>
</head>
<body class="preload portal-docente">
  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php require __DIR__ . '/../menu.php'; ?>

    <main class="main-content <?= $isSidebarCollapsed ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <!-- Encabezado Superior -->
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
            <h1>Mis grupos</h1>
            <p>Plataforma de Lenguas Extranjeras (PLE)</p>
          </div>
        </div>

        <div class="header-right">
          <div class="header-user-badge" title="Docente en sesión: <?= htmlspecialchars($nombreDocente, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Docente</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreDocente, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>

          <div class="header-date-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span id="currentDate"><?= htmlspecialchars($fechaActual, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
      </header>

      <?= renderizarContenedorNotificaciones() ?>

      <div class="dashboard-body">
        <section class="portal-section" aria-labelledby="tituloMisGrupos">
          <div class="section-title-box">
            <span class="section-title-tag">Cursos asignados</span>
            <h3 id="tituloMisGrupos">Tus grupos activos en el periodo</h3>
            <p>Selecciona un grupo para gestionar su temario, materiales didácticos, actividades y calificaciones.</p>
          </div>

          <?php if (empty($misCursos)): ?>
            <!-- Empty State cuando el docente no tiene grupos activos asignados -->
            <div class="ple-empty-state" role="status">
              <div class="ple-empty-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                  <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                  <line x1="8" y1="10" x2="16" y2="10"></line>
                </svg>
              </div>
              <h4>No tienes grupos activos asignados</h4>
              <p>
                Actualmente no cuentas con asignaciones activas en el periodo escolar vigente. Cuando Coordinación te asigne un grupo, aparecerá automáticamente en este espacio.
              </p>
            </div>
          <?php else: ?>
            <!-- Grid Responsivo de Tarjetas de Curso -->
            <div class="ple-cursos-grid">
              <?php foreach ($misCursos as $curso): ?>
                <article class="ple-curso-card">
                  <div>
                    <div class="ple-curso-header">
                      <div>
                        <div class="ple-curso-badges">
                          <span class="ple-badge-nivel">
                            Nivel <?= htmlspecialchars($curso->nombreNivel, ENT_QUOTES, 'UTF-8') ?>
                          </span>
                          <span class="ple-badge-estado">
                            <?= htmlspecialchars($curso->estadoAsignacion, ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        </div>
                        <h4 class="ple-curso-titulo">
                          <?= htmlspecialchars($curso->obtenerTituloCurso(), ENT_QUOTES, 'UTF-8') ?>
                        </h4>
                        <p class="ple-curso-periodo">
                          Periodo: <?= htmlspecialchars($curso->nombrePeriodo, ENT_QUOTES, 'UTF-8') ?>
                        </p>
                      </div>
                    </div>
                  </div>

                  <div class="ple-curso-meta">
                    <div class="ple-meta-item">
                      <span class="ple-meta-label">Alumnos inscritos</span>
                      <span class="ple-meta-value"><?= (int) $curso->totalAlumnosActivos ?> estudiantes</span>
                    </div>
                    <div class="ple-meta-item">
                      <span class="ple-meta-label">Vigencia del periodo</span>
                      <span class="ple-meta-value">
                        <?= htmlspecialchars($curso->fechaInicioPeriodo, ENT_QUOTES, 'UTF-8') ?> a <?= htmlspecialchars($curso->fechaFinPeriodo, ENT_QUOTES, 'UTF-8') ?>
                      </span>
                    </div>
                  </div>

                  <div class="ple-curso-footer">
                    <span class="ple-curso-id-tag">
                      Asignación #<?= (int) $curso->idAsignacionDocente ?>
                    </span>
                    <a href="aula.php?id_curso=<?= (int) $curso->idAsignacionDocente ?>" class="ple-btn-aula">
                      <span>Ir al aula</span>
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                      </svg>
                    </a>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </main>
  </div>

  <!-- Toast para opciones aún en preparación del menú -->
  <div class="action-toast" id="actionToast" role="alert" aria-live="polite">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#20B95A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="16" x2="12" y2="12"></line>
      <line x1="12" y1="8" x2="12.01" y2="8"></line>
    </svg>
    <span class="toast-message">Módulo en preparación</span>
  </div>

  <!-- Scripts Globales del Portal Docente -->
  <script src="../../assets/js/compartido/validaciones.js?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/validaciones.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
  <script src="../../assets/js/docente/global/panel_docente.js?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaJsGlobal), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>

