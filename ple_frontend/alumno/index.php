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
          stroke-linecap="round" stroke-linejoin="round">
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
      <div class="ple-avatar" title="<?= htmlspecialchars((string) ($usuarioSesion['nombre_completo'] ?? 'Alumno'), ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars((string) ($usuarioSesion['iniciales'] ?? 'AL'), ENT_QUOTES, 'UTF-8') ?>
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
        <div class="ple-aula-banner">
          <h2><?= htmlspecialchars($cursoActivo['nivel_idioma'] ?? 'Curso') ?> &mdash; Grupo <?= htmlspecialchars($cursoActivo['nombre_grupo'] ?? '') ?></h2>
          <p>
            Docente: <?= htmlspecialchars($cursoActivo['nombre_docente'] ?? 'Titular') ?> &bull;
            Periodo: <?= htmlspecialchars($cursoActivo['nombre_periodo'] ?? 'Actual') ?>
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
                  $idAct              = (int) $act['id_actividad'];
                  $entregaActiva      = Entrega::obtenerActivaPorAlumno($pdo, $idAct, $matriculaAlumno);
                  $calificacionActiva = ($entregaActiva !== null && $entregaActiva->entrega_id !== null)
                      ? Calificacion::obtenerPorEntrega($pdo, $entregaActiva->entrega_id)
                      : null;
                  ?>
                  <div class="ple-entrega-fila" style="grid-template-columns: 2.5fr 1.2fr 1fr auto;">
                    <div class="ple-entrega-alumno">
                      <span class="ple-entrega-alumno-nombre">
                        <?= htmlspecialchars($act['titulo'] ?? 'Actividad', ENT_QUOTES, 'UTF-8') ?>
                      </span>
                      <span class="ple-entrega-alumno-matricula">
                        Valor: <?= number_format((float) ($act['valor_porcentaje'] ?? 0), 0) ?>%
                      </span>
                    </div>

                    <div class="ple-entrega-fecha">
                      Fecha límite: <?= htmlspecialchars((string) ($act['fecha_limite'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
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

