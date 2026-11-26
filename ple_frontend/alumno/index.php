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

$tituloPaginaAlumno = 'Mis Cursos | Portal Alumno PLE';
require __DIR__ . '/partials/layout_alumno_inicio.php';
?>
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
            $idTemaActual     = (int) $tema['id_tema'];
            $actividades      = Actividad::obtenerPorTema($pdo, $idTemaActual);
            $totalActividades = count($actividades);
            $textoConteoAct   = $totalActividades === 0
                ? 'Sin actividades'
                : ($totalActividades === 1 ? '1 actividad' : $totalActividades . ' actividades');
            $idPanelUnidad    = 'ple-unidad-body-' . $idTemaActual;
            ?>
            <article class="ple-tema-card ple-alumno-unidad-card">
              <header class="ple-tema-header ple-alumno-unidad-toggle"
                      role="button"
                      tabindex="0"
                      aria-expanded="false"
                      aria-controls="<?= htmlspecialchars($idPanelUnidad, ENT_QUOTES, 'UTF-8') ?>">
                <div class="unidad-header-top">
                  <div class="ple-alumno-unidad-info">
                    <h3><?= htmlspecialchars($tema['titulo'] ?? 'Unidad', ENT_QUOTES, 'UTF-8') ?></h3>
                    <?php if (!empty($tema['descripcion'])): ?>
                      <p class="ple-tema-descripcion">
                        <?= htmlspecialchars((string) $tema['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                      </p>
                    <?php endif; ?>
                  </div>

                  <div class="ple-alumno-unidad-meta">
                    <span class="ple-badge ple-alumno-unidad-count">
                      <?= htmlspecialchars($textoConteoAct, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <svg class="ple-alumno-unidad-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                  </div>
                </div>
              </header>

              <div class="ple-alumno-unidad-body" id="<?= htmlspecialchars($idPanelUnidad, ENT_QUOTES, 'UTF-8') ?>">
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
                    <div class="ple-entrega-fila ple-alumno-actividad-fila">
                      <div class="ple-entrega-alumno">
                        <span class="ple-entrega-alumno-nombre">
                          <?= htmlspecialchars($actividad['titulo'] ?? 'Actividad', ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="ple-entrega-alumno-matricula">
                          Valor: <?= number_format((float) ($actividad['valor_porcentaje'] ?? 0), 0) ?>%
                        </span>
                      </div>

                      <div class="ple-alumno-actividad-metas">
                        <div class="ple-alumno-actividad-fechas">
                          <span class="ple-badge" style="gap: 0.35rem;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            Fecha: <?= htmlspecialchars($fechaLimpia, ENT_QUOTES, 'UTF-8') ?>
                          </span>
                          <span class="ple-badge" style="gap: 0.35rem;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            Hora: <?= htmlspecialchars($horaLimpia, ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        </div>

                        <div class="ple-alumno-actividad-estado">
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
                      </div>

                      <div class="ple-alumno-actividad-accion">
                        <a href="tarea.php?id=<?= $idAct ?>" class="ple-btn-aula">Ver tarea</a>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php endif; ?>

      <script>
        (function () {
          function alternarUnidadAlumno(header) {
            const card = header.closest('.ple-alumno-unidad-card');
            if (!card) return;
            const abierta = card.classList.toggle('is-open');
            header.setAttribute('aria-expanded', abierta ? 'true' : 'false');
          }

          document.addEventListener('click', (e) => {
            const header = e.target.closest('.ple-alumno-unidad-toggle');
            if (!header) return;
            alternarUnidadAlumno(header);
          });

          document.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const header = e.target.closest('.ple-alumno-unidad-toggle');
            if (!header) return;
            e.preventDefault();
            alternarUnidadAlumno(header);
          });
        })();
      </script>
<?php require __DIR__ . '/partials/layout_alumno_fin.php'; ?>

