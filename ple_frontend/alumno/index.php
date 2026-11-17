<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/alumno/index.php
 *
 * Responsabilidad: Dashboard del Portal del Alumno (RF6).
 * Muestra el curso activo del estudiante y sus unidades/actividades asignadas.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_alumno.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';
require_once __DIR__ . '/../../ple_backend/modelos/Tema.php';
require_once __DIR__ . '/../../ple_backend/modelos/Actividad.php';
require_once __DIR__ . '/../../ple_backend/modelos/Entrega.php';
require_once __DIR__ . '/../../ple_backend/modelos/Calificacion.php';

$matriculaAlumno = trim((string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id'] ?? ''));
$cursoActivo     = Curso::obtenerCursoActivoPorAlumno($pdo, $matriculaAlumno);
$temasCurso      = $cursoActivo !== null
    ? Tema::obtenerPorCurso($pdo, $cursoActivo->idAsignacionDocente)
    : [];

// Formateo de fecha actual en español y datos del alumno para el Topbar
$diasSemanaTopbar = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$mesesTopbar      = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$diaNomTopbar     = $diasSemanaTopbar[(int) date('w')];
$diaNumTopbar     = date('j');
$mesNomTopbar     = $mesesTopbar[(int) date('n')];
$anioTopbar       = date('Y');
$fechaHoyEspPle   = "{$diaNomTopbar}, {$diaNumTopbar} de {$mesNomTopbar} de {$anioTopbar}";

$partesNombreTopbar = array_filter([
    $usuarioSesion['nombre'] ?? ($_SESSION['nombre'] ?? ''),
    $usuarioSesion['apellido_paterno'] ?? ($_SESSION['apellido_paterno'] ?? ''),
    $usuarioSesion['apellido_materno'] ?? ($_SESSION['apellido_materno'] ?? ''),
], static fn($p): bool => is_string($p) && trim($p) !== '');

$nombreCompletoRaw = !empty($partesNombreTopbar)
    ? implode(' ', $partesNombreTopbar)
    : (string) ($usuarioSesion['nombre_completo'] ?? 'ALUMNO');

$nombreAlumnoTopbar    = mb_strtoupper(trim($nombreCompletoRaw), 'UTF-8');
$inicialesAlumnoTopbar = (string) ($usuarioSesion['iniciales'] ?? 'AL');
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Mis Cursos | Portal Alumno PLE</title>
  <link rel="stylesheet" href="../assets/css/style_docente.css">
</head>

<body>
  <div class="ple-sidebar-overlay" id="pleOverlay"></div>

  <header class="ple-topbar">
    <div class="ple-topbar-left">
      <button type="button" class="ple-menu-btn" aria-label="Alternar menú lateral">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="3" y1="12" x2="21" y2="12"></line>
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
      </button>
      <div class="ple-topbar-brand" style="display: flex; align-items: center; gap: 0.75rem; margin-left: 1rem;">
        <h2 style="margin: 0; font-size: 1.25rem; color: #334155;">Plataforma PLE</h2>
        <span style="font-size: 0.85rem; color: #64748b; margin-top: 0.2rem;">Portal Alumno</span>
      </div>
    </div>

    <div class="ple-topbar-right">
      <div class="ple-user-widget">
        <!-- 1. Perfil del Alumno (Avatar + Rol + Nombre Completo) -->
        <div class="ple-user-profile">
          <div class="ple-avatar" aria-hidden="true">
            <?= htmlspecialchars($inicialesAlumnoTopbar, ENT_QUOTES, 'UTF-8') ?>
          </div>
          <div class="ple-user-info">
            <span class="ple-user-role">ALUMNO</span>
            <span class="ple-user-name"><?= htmlspecialchars($nombreAlumnoTopbar, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>

        <!-- 2. Fecha Actual en Español -->
        <div class="ple-user-date">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          <span><?= htmlspecialchars($fechaHoyEspPle, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
      </div>
    </div>
  </header>

  <?php require_once __DIR__ . '/../includes/sidebar_alumno.php'; ?>

  <div class="ple-content-area">
    <main class="ple-main-content" id="mis-cursos">
      <?php if ($cursoActivo === null): ?>
        <div class="ple-empty-state" style="margin-top: 4rem; font-style: normal;">
          <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">No tienes cursos activos asignados</h3>
          <p style="margin: 0; color: #64748b; font-size: 0.95rem;">
            Consulta con la Coordinación de Lenguas Extranjeras tu inscripción en el periodo actual.
          </p>
        </div>
      <?php else: ?>
        <?php
        $nombreGrupoRaw    = trim((string) ($cursoActivo['nombre_grupo'] ?? ''));
        $etiquetaGrupoLimpia = stripos($nombreGrupoRaw, 'grupo') === 0
            ? $nombreGrupoRaw
            : ($nombreGrupoRaw !== '' ? 'Grupo ' . $nombreGrupoRaw : '');
        ?>
        <div class="ple-aula-banner">
          <h2><?= htmlspecialchars($cursoActivo['nivel_idioma'] ?? 'Curso', ENT_QUOTES, 'UTF-8') ?><?= $etiquetaGrupoLimpia !== '' ? ' &mdash; ' . htmlspecialchars($etiquetaGrupoLimpia, ENT_QUOTES, 'UTF-8') : '' ?></h2>
          <p>
            Docente: <?= htmlspecialchars($cursoActivo['nombre_docente'] ?? 'Titular', ENT_QUOTES, 'UTF-8') ?>
          </p>
        </div>

        <?php if (empty($temasCurso)): ?>
          <div class="ple-empty-state" style="margin-top: 3rem; font-style: normal;">
            <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">Aún no hay temas publicados</h3>
            <p style="margin: 0; color: #64748b; font-size: 0.95rem;">
              Tu docente publicará aquí las unidades, actividades y materiales de apoyo del curso.
            </p>
          </div>
        <?php else: ?>
          <?php foreach ($temasCurso as $tema): ?>
            <?php
            $idTemaActual = (int) $tema['id_tema'];
            $actividades  = Actividad::obtenerPorTema($pdo, $idTemaActual);
            ?>
            <article class="ple-tema-card">
              <header class="ple-tema-header">
                <div class="unidad-header-top">
                  <h3><?= htmlspecialchars($tema['titulo'] ?? 'Unidad', ENT_QUOTES, 'UTF-8') ?></h3>
                </div>
                <?php if (!empty($tema['descripcion'])): ?>
                  <p class="ple-tema-descripcion">
                    <?= htmlspecialchars((string) $tema['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                  </p>
                <?php endif; ?>
              </header>

              <?php if (empty($actividades)): ?>
                <div class="tema-vacio">No hay actividades publicadas en esta unidad aún.</div>
              <?php else: ?>
                <?php foreach ($actividades as $act): ?>
                  <?php
                  $actividad          = $act;
                  $idAct              = (int) $actividad['id_actividad'];
                  $entregaActiva      = Entrega::obtenerActivaPorAlumno($pdo, $idAct, $matriculaAlumno);
                  $calificacionActiva = ($entregaActiva !== null && $entregaActiva->entrega_id !== null)
                      ? Calificacion::obtenerPorEntrega($pdo, $entregaActiva->entrega_id)
                      : null;

                  $partesFechaLimite = explode(' ', trim((string) ($actividad['fecha_limite'] ?? '')));
                  $fechaLimpia       = $partesFechaLimite[0] ?? '';
                  $horaLimpia        = $partesFechaLimite[1] ?? '';
                  ?>
                  <div class="ple-entrega-fila" style="grid-template-columns: 2.5fr 1.2fr 1fr auto;">
                    <div class="ple-entrega-alumno">
                      <span class="ple-entrega-alumno-nombre">
                        <?= htmlspecialchars($actividad['titulo'] ?? 'Actividad', ENT_QUOTES, 'UTF-8') ?>
                      </span>
                      <span class="ple-entrega-alumno-matricula">
                        Valor: <?= number_format((float) ($actividad['valor_porcentaje'] ?? 0), 0) ?>%
                      </span>
                    </div>

                    <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                      <span class="ple-badge" style="gap: 0.35rem; display: inline-flex; align-items: center; padding: 0.25rem 0.6rem; border-radius: 9999px; background-color: #e0f2fe; color: #0284c7; font-size: 0.75rem; font-weight: 500;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        Fecha: <?= htmlspecialchars($fechaLimpia, ENT_QUOTES, 'UTF-8') ?>
                      </span>
                      <span class="ple-badge" style="gap: 0.35rem; display: inline-flex; align-items: center; padding: 0.25rem 0.6rem; border-radius: 9999px; background-color: #e0f2fe; color: #0284c7; font-size: 0.75rem; font-weight: 500;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        Hora: <?= htmlspecialchars($horaLimpia, ENT_QUOTES, 'UTF-8') ?>
                      </span>
                    </div>

                    <div>
                      <?php if ($calificacionActiva !== null): ?>
                        <span class="ple-badge-estado-alumno calificado">
                          Calificado: <?= number_format($calificacionActiva->nota, 0) ?> / 100
                        </span>
                      <?php elseif ($entregaActiva !== null): ?>
                        <span class="ple-badge-estado-alumno entregado">Entregado</span>
                      <?php else: ?>
                        <span class="ple-badge-estado-alumno pendiente">No entregado</span>
                      <?php endif; ?>
                    </div>

                    <div>
                      <a href="tarea.php?id=<?= $idAct ?>" class="ple-btn-aula">Ver tarea</a>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php endif; ?>
    </main>
  </div>

  <script>
    const menuBtn = document.querySelector('.ple-menu-btn');
    const sidebar = document.querySelector('.ple-sidebar');
    const overlay = document.getElementById('pleOverlay');
    const body = document.body;

    if (menuBtn && sidebar && overlay) {
      menuBtn.addEventListener('click', () => {
        if (window.innerWidth <= 992) {
          sidebar.classList.toggle('open');
          overlay.classList.toggle('open');
        } else {
          body.classList.toggle('sidebar-collapsed');
        }
      });

      overlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('open');
      });
    }
  </script>
</body>

</html>

