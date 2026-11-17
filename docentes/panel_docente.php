<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/notificaciones.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/ConsultasDocente.php';

$seccionActiva = 'inicio';
$tituloPagina = 'Inicio';
$subtituloPagina = 'Tu espacio académico';
$numeroDocente = (string) $usuarioSesion['numero_docente'];
$resumen = obtenerResumenDocente($pdo, $numeroDocente);

// Obtenemos los grupos asignados activos del docente para la sección de clases
$gruposRecientes = obtenerGruposDocente($pdo, $numeroDocente, '', 0, 0, 5, 0);

// Formateo de fecha institucional en español
$diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$diaNom = $diasSemana[(int) date('w')];
$diaNum = date('j');
$mesNom = $meses[(int) date('n')];
$anio = date('Y');
$fechaHoyEsp = "{$diaNom}, {$diaNum} de {$mesNom} de {$anio}";

require __DIR__ . '/Cabecera.php';
?>

<!-- 1. Banner Institucional con Bienvenida Integrada (Desktop/Laptop/Tablet) -->
<section class="teacher-welcome-container" aria-label="Bienvenida al portal docente">
  <div class="teacher-hero-unified-card">
    <!-- Lado Izquierdo: Logotipo y Nombre Institucional -->
    <div class="teacher-hero-brand">
      <div class="brand-crest" aria-hidden="true">
        <img src="../assets/img/logo/logo_tec.webp?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/img/logo/logo_tec.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" class="brand-crest-img" width="56" height="56">
      </div>
      <div class="brand-headings">
        <h2>INSTITUTO TECNOLÓGICO SUPERIOR DE JESÚS CARRANZA</h2>
      </div>
    </div>

    <!-- Lado Derecho: Bienvenida, Avatar, Nombre y Fecha (Móvil) -->
    <div class="teacher-hero-user">
      <div class="teacher-avatar-large" aria-hidden="true">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor">
          <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
        </svg>
      </div>
      <div class="teacher-welcome-data">
        <h3 class="teacher-fullname"><?= htmlspecialchars((string) ($usuarioSesion['nombre_completo'] ?? 'Docente'), ENT_QUOTES, 'UTF-8') ?></h3>
        <div class="teacher-meta-row">
          <span class="teacher-date-indicator">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <rect x="3" y="4" width="18" height="18" rx="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <?= htmlspecialchars($fechaHoyEsp, ENT_QUOTES, 'UTF-8') ?>
          </span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 2. Sección de Accesos Rápidos -->
<section class="teacher-quick-access-section" aria-labelledby="seccionAccesosRapidos">
  <div class="section-title-box">
    <h3 id="seccionAccesosRapidos">Accesos Rápidos</h3>
  </div>

  <div class="quick-access-grid">
    <!-- Tarjeta: Mis Grupos -->
    <a href="grupos/Index.php" class="quick-card card-grupos">
      <div class="quick-card-icon green">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
          <circle cx="9" cy="7" r="4"></circle>
          <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
          <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
        </svg>
      </div>
      <div class="quick-card-info">
        <h4>MIS GRUPOS</h4>
      </div>
      <div class="quick-card-arrow" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
      </div>
    </a>

    <!-- Tarjeta: Pasar Asistencia -->
    <a href="grupos/Index.php" class="quick-card card-asistencia">
      <div class="quick-card-icon blue">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="8" y1="6" x2="21" y2="6"></line>
          <line x1="8" y1="12" x2="21" y2="12"></line>
          <line x1="8" y1="18" x2="21" y2="18"></line>
          <line x1="3" y1="6" x2="3.01" y2="6"></line>
          <line x1="3" y1="12" x2="3.01" y2="12"></line>
          <line x1="3" y1="18" x2="3.01" y2="18"></line>
        </svg>
      </div>
      <div class="quick-card-info">
        <h4>PASAR ASISTENCIA</h4>
      </div>
      <div class="quick-card-arrow" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
      </div>
    </a>

    <!-- Tarjeta: Historial -->
    <a href="grupos/Index.php" class="quick-card card-historial">
      <div class="quick-card-icon purple">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
      </div>
      <div class="quick-card-info">
        <h4>HISTORIAL</h4>
      </div>
      <div class="quick-card-arrow" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
      </div>
    </a>

    <!-- Tarjeta: Reportes -->
    <a href="grupos/Index.php" class="quick-card card-reportes">
      <div class="quick-card-icon amber">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="18" y1="20" x2="18" y2="10"></line>
          <line x1="12" y1="20" x2="12" y2="4"></line>
          <line x1="6" y1="20" x2="6" y2="14"></line>
        </svg>
      </div>
      <div class="quick-card-info">
        <h4>REPORTES</h4>
      </div>
      <div class="quick-card-arrow" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
      </div>
    </a>

    <!-- 5. Tarjeta: Plataforma PLE (Inglés) -->
    <a href="../ple_frontend/docente/index.php" class="quick-card card-ple">
      <div class="quick-card-icon blue">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="2" y1="12" x2="22" y2="12"></line>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
      </div>
      <div class="quick-card-info">
        <h4>Plataforma PLE (Inglés)</h4>
      </div>
      <div class="quick-card-arrow" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
      </div>
    </a>
  </div>
</section>

<!-- 3. Sección Resumen del Día -->
<section class="teacher-daily-summary-section" aria-labelledby="seccionResumenDia">
  <div class="summary-wrapper-card">
    <div class="summary-card-header">
      <h3 id="seccionResumenDia" class="summary-card-title">RESUMEN DEL DÍA</h3>
      <div class="summary-title-line"></div>
    </div>

    <div class="summary-columns-grid">
      <!-- Asistencias -->
      <div class="summary-col col-success">
        <div class="summary-badge-icon bg-success">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
        </div>
        <span class="summary-count color-success"><?= number_format($resumen['asistencias_hoy']) ?></span>
        <span class="summary-caption">Asistencias</span>
        <div class="summary-accent-bar bar-success"></div>
      </div>

      <!-- Justificaciones -->
      <div class="summary-col col-warning">
        <div class="summary-badge-icon bg-warning">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
            <polyline points="10 9 9 9 8 9"></polyline>
          </svg>
        </div>
        <span class="summary-count color-warning"><?= number_format($resumen['justificaciones_hoy']) ?></span>
        <span class="summary-caption">Justificaciones</span>
        <div class="summary-accent-bar bar-warning"></div>
      </div>

      <!-- Faltas -->
      <div class="summary-col col-danger">
        <div class="summary-badge-icon bg-danger">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </div>
        <span class="summary-count color-danger"><?= number_format($resumen['faltas_hoy']) ?></span>
        <span class="summary-caption">Faltas</span>
        <div class="summary-accent-bar bar-danger"></div>
      </div>

      <!-- Total Alumnos -->
      <div class="summary-col col-info">
        <div class="summary-badge-icon bg-info">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
          </svg>
        </div>
        <span class="summary-count color-info"><?= number_format($resumen['alumnos']) ?></span>
        <span class="summary-caption">Total alumnos</span>
        <div class="summary-accent-bar bar-info"></div>
      </div>
    </div>
  </div>
</section>

<!-- 4. Sección de Próximas Clases y Grupos Asignados -->
<section class="teacher-classes-section" aria-labelledby="seccionMisClases">
  <div class="section-title-box">
    <h3 id="seccionMisClases">PRÓXIMAS CLASES</h3>
  </div>

  <?php if (empty($gruposRecientes)): ?>
    <div class="teacher-empty-state">
      <strong>No tienes clases o grupos asignados para hoy.</strong>
      <p>Cuando la Coordinación te asigne grupos de inglés o programes tu horario, aparecerán aquí para pasar asistencia.</p>
    </div>
  <?php else: ?>
    <div class="classes-cards-list">
      <?php foreach ($gruposRecientes as $g): ?>
        <article class="class-item-card">
          <div class="class-badge-time">
            <span class="badge-time-start"><?= !empty($g['hora_inicio']) ? htmlspecialchars((string) $g['hora_inicio'], ENT_QUOTES, 'UTF-8') : htmlspecialchars((string) $g['nombre_level'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="badge-time-sep">-</span>
            <span class="badge-time-end"><?= !empty($g['hora_fin']) ? htmlspecialchars((string) $g['hora_fin'], ENT_QUOTES, 'UTF-8') : 'Inglés' ?></span>
          </div>
          <div class="class-item-details">
            <h4 class="class-title">Grupo <?= htmlspecialchars((string) $g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></h4>
            <p class="class-meta">
              <span><?= htmlspecialchars((string) $g['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></span> • 
              <strong><?= number_format((int) $g['total_alumnos']) ?> alumnos inscritos</strong>
            </p>
          </div>
          <div class="class-item-actions" style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <a href="grupos/DetalleGrupo.php?id=<?= (int) $g['id_asignacion_docente'] ?>" class="btn-class-action" title="Pasar asistencia del grupo <?= htmlspecialchars((string) $g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                <polyline points="9 14 11 16 15 12"></polyline>
              </svg>
              <span>Pasar asistencia</span>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </a>

            <a href="../ple_frontend/docente/aula.php?id=<?= (int) $g['id_grupo'] ?>" class="btn-class-action" title="Ir al Aula Virtual del grupo <?= htmlspecialchars((string) $g['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
              </svg>
              <span>Ir al Aula Virtual</span>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/Pie.php'; ?>
