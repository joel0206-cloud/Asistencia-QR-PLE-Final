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

$nombrePilaAlumno      = trim((string) ($usuarioSesion['nombre'] ?? ($_SESSION['nombre'] ?? '')));
$apPaternoAlumno       = trim((string) ($usuarioSesion['apellido_paterno'] ?? ($_SESSION['apellido_paterno'] ?? '')));
$apMaternoAlumno       = trim((string) ($usuarioSesion['apellido_materno'] ?? ($_SESSION['apellido_materno'] ?? '')));
$partesNombreBanner    = array_filter([$nombrePilaAlumno, $apPaternoAlumno, $apMaternoAlumno], static fn(string $p): bool => $p !== '');
$nombreCompletoBanner  = !empty($partesNombreBanner)
    ? implode(' ', $partesNombreBanner)
    : trim((string) ($usuarioSesion['nombre_completo'] ?? 'Estudiante'));
$inicialesAlumnoBanner = ($nombrePilaAlumno !== '' && $apPaternoAlumno !== '')
    ? mb_strtoupper(mb_substr($nombrePilaAlumno, 0, 1, 'UTF-8') . mb_substr($apPaternoAlumno, 0, 1, 'UTF-8'), 'UTF-8')
    : (string) ($usuarioSesion['iniciales'] ?? 'AL');

$diasSemanaBanner = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$mesesBanner      = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$fechaHoyEspPle   = sprintf(
    '%s, %s de %s de %s',
    $diasSemanaBanner[(int) date('w')],
    date('j'),
    $mesesBanner[(int) date('n')],
    date('Y')
);

$rutaFisicaEdificio = __DIR__ . '/../../assets/img/logo/edificio.webp';
$rutaFisicaLogoTec  = __DIR__ . '/../../assets/img/logo/logo_tec.webp';
$verEdificioPle     = is_file($rutaFisicaEdificio) ? (string) ((int) @filemtime($rutaFisicaEdificio)) : '1';
$verLogoTecPle      = is_file($rutaFisicaLogoTec) ? (string) ((int) @filemtime($rutaFisicaLogoTec)) : '1';

$tituloPaginaAlumno = 'Actividades | Portal Estudiantil';
require __DIR__ . '/partials/layout_alumno_inicio.php';
?>
      <?php if ($cursoActivo === null): ?>
        <header class="student-hero-banner ple-alumno-hero-banner" aria-label="Actividades del estudiante">
          <div class="student-hero-bg-image" style="background-image: url('../../assets/img/logo/edificio.webp?v=<?= htmlspecialchars($verEdificioPle, ENT_QUOTES, 'UTF-8') ?>');" aria-hidden="true"></div>

          <div class="student-hero-brand">
            <div class="student-hero-crest" aria-hidden="true">
              <img src="../../assets/img/logo/logo_tec.webp?v=<?= htmlspecialchars($verLogoTecPle, ENT_QUOTES, 'UTF-8') ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" width="50" height="50">
            </div>
            <div class="student-hero-headings">
              <h2>Actividades — Lenguas Extranjeras</h2>
              <p>Consulta tus unidades, materiales de apoyo y entrega tus actividades.</p>
            </div>
          </div>

          <div class="student-hero-user">
            <div class="student-hero-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($inicialesAlumnoBanner, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="student-hero-user-data">
              <div class="student-hero-name-row">
                <h3 class="student-hero-fullname" title="<?= htmlspecialchars($nombreCompletoBanner, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nombreCompletoBanner, ENT_QUOTES, 'UTF-8') ?></h3>
                <span class="student-matricula-badge"><?= htmlspecialchars($matriculaAlumno, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <div class="student-hero-meta">
                <span><?= htmlspecialchars($fechaHoyEspPle, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            </div>
          </div>
        </header>

        <div class="ple-empty-state" style="margin-top: 2rem; font-style: normal;">
          <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">No tienes cursos activos asignados</h3>
          <p style="margin: 0; color: #64748b; font-size: 0.95rem;">
            Consulta con la Coordinación de Lenguas Extranjeras tu inscripción en el periodo actual.
          </p>
        </div>
      <?php else: ?>
        <?php
        $nombreGrupoRaw      = trim((string) ($cursoActivo['nombre_grupo'] ?? ''));
        $nivelPrefijo        = trim((string) preg_replace('/^nivel\s+/iu', '', trim((string) ($cursoActivo['nivel_idioma'] ?? ''))));
        if ($nivelPrefijo !== '' && mb_stripos($nombreGrupoRaw, $nivelPrefijo, 0, 'UTF-8') === 0) {
            $recortado = ltrim(mb_substr($nombreGrupoRaw, mb_strlen($nivelPrefijo, 'UTF-8'), null, 'UTF-8'), " \t\n\r\0\x0B-–—");
            if ($recortado !== '') {
                $nombreGrupoRaw = $recortado;
            }
        }
        $etiquetaGrupoLimpia = stripos($nombreGrupoRaw, 'grupo') === 0
            ? $nombreGrupoRaw
            : ($nombreGrupoRaw !== '' ? 'Grupo ' . $nombreGrupoRaw : '');
        ?>
        <header class="student-hero-banner ple-alumno-hero-banner" aria-label="Actividades del curso activo">
          <div class="student-hero-bg-image" style="background-image: url('../../assets/img/logo/edificio.webp?v=<?= htmlspecialchars($verEdificioPle, ENT_QUOTES, 'UTF-8') ?>');" aria-hidden="true"></div>

          <!-- Lado Izquierdo: Escudo ITSJC, Curso, Subtítulo y Docente en 3 niveles -->
          <div class="student-hero-brand">
            <div class="student-hero-crest" aria-hidden="true">
              <img src="../../assets/img/logo/logo_tec.webp?v=<?= htmlspecialchars($verLogoTecPle, ENT_QUOTES, 'UTF-8') ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" width="50" height="50">
            </div>
            <div class="student-hero-headings">
              <h2>Actividades &mdash; <?= htmlspecialchars($cursoActivo['nivel_idioma'] ?? 'Curso', ENT_QUOTES, 'UTF-8') ?><?= $etiquetaGrupoLimpia !== '' ? ' ' . htmlspecialchars($etiquetaGrupoLimpia, ENT_QUOTES, 'UTF-8') : '' ?></h2>
              <p>Consulta tus unidades, materiales y entrega tus actividades.</p>
              <span class="ple-alumno-hero-docente">Docente: <strong><?= htmlspecialchars($cursoActivo['nombre_docente'] ?? 'Titular', ENT_QUOTES, 'UTF-8') ?></strong></span>
            </div>
          </div>

          <!-- Lado Derecho: Avatar, Nombre + Matrícula arriba y Fecha debajo -->
          <div class="student-hero-user">
            <div class="student-hero-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($inicialesAlumnoBanner, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="student-hero-user-data">
              <div class="student-hero-name-row">
                <h3 class="student-hero-fullname" title="<?= htmlspecialchars($nombreCompletoBanner, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nombreCompletoBanner, ENT_QUOTES, 'UTF-8') ?></h3>
                <span class="student-matricula-badge"><?= htmlspecialchars($matriculaAlumno, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <div class="student-hero-meta">
                <span><?= htmlspecialchars($fechaHoyEspPle, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            </div>
          </div>
        </header>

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
                    <h3 title="<?= htmlspecialchars($tema['titulo'] ?? 'Unidad', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tema['titulo'] ?? 'Unidad', ENT_QUOTES, 'UTF-8') ?></h3>
                    <?php if (!empty($tema['descripcion'])): ?>
                      <p class="ple-tema-descripcion" title="<?= htmlspecialchars((string) $tema['descripcion'], ENT_QUOTES, 'UTF-8') ?>">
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
                        <span class="ple-entrega-alumno-nombre" title="<?= htmlspecialchars($actividad['titulo'] ?? 'Actividad', ENT_QUOTES, 'UTF-8') ?>">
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
                            <?php $esNotaReprobada = ((float) $calificacionActiva->nota) < 70.0; ?>
                            <span class="ple-badge-estado-alumno calificado<?= $esNotaReprobada ? ' ple-calificacion-reprobada' : '' ?>">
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

