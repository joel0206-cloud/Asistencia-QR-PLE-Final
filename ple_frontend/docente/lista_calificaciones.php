<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/lista_calificaciones.php
 *
 * Responsabilidad: Punto de entrada del módulo independiente "Calificaciones".
 * - Sin ?id: lista los cursos asignados al docente (similar a "Mis Cursos").
 * - Con ?id: redirige al Acta de ese curso (calificaciones.php valida la propiedad).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';

$idCurso = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idCurso) {
    header('Location: calificaciones.php?id=' . $idCurso);
    exit;
}

$numeroDocente = (string) $usuarioSesion['numero_docente'];
$cursosActivos = \Ple\Fachadas\Curso::obtenerPorDocente($pdo, $numeroDocente);

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

$seccionActiva   = 'ple_calificaciones';
$tituloPagina    = 'Calificaciones (PLE)';
$subtituloPagina = 'Actas y evaluación por grupo';
$migasDocente    = [
    ['texto' => 'Calificaciones (PLE)'],
];

require __DIR__ . '/partials/layout_docente_inicio.php';
?>
            <section class="teacher-welcome-container ple-docente-hero-banner" aria-label="Calificaciones generales">
                <div class="teacher-hero-unified-card">
                    <div class="teacher-hero-bg-image" style="background-image: url('<?= $urlEdificioDocPle ?>');" aria-hidden="true"></div>
                    <div class="teacher-hero-overlay" aria-hidden="true"></div>
                    <div class="teacher-hero-brand">
                        <div class="brand-crest" aria-hidden="true">
                            <img src="<?= $urlLogoTecDocPle ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" class="brand-crest-img" width="56" height="56">
                        </div>
                        <div class="brand-headings">
                            <h2>Calificaciones generales</h2>
                            <p class="brand-tagline">Selecciona un grupo para consultar su acta de calificaciones.</p>
                        </div>
                    </div>
                </div>
            </section>

            <div class="ple-cursos-grid">
                <?php if (empty($cursosActivos)): ?>
                    <p>No tienes grupos asignados en este periodo.</p>
                <?php else: ?>
                    <?php foreach ($cursosActivos as $curso): ?>
                        <?php
                        $nombreGrupoRaw = trim((string) ($curso['nombre_grupo'] ?? 'N/A'));
                        $nivelPrefijo   = trim((string) preg_replace('/^nivel\s+/iu', '', trim((string) ($curso['nivel_idioma'] ?? ''))));
                        if ($nivelPrefijo !== '' && mb_stripos($nombreGrupoRaw, $nivelPrefijo, 0, 'UTF-8') === 0) {
                            $recortado = ltrim(mb_substr($nombreGrupoRaw, mb_strlen($nivelPrefijo, 'UTF-8'), null, 'UTF-8'), " \t\n\r\0\x0B-–—");
                            if ($recortado !== '') {
                                $nombreGrupoRaw = $recortado;
                            }
                        }
                        $etiquetaGrupo  = (stripos($nombreGrupoRaw, 'grupo') === 0)
                            ? $nombreGrupoRaw
                            : ('Grupo ' . $nombreGrupoRaw);
                        ?>
                        <?php $totalAlumnosCard = (int) ($curso['total_alumnos'] ?? 0); ?>
                        <article class="ple-curso-card">
                            <div class="ple-curso-card-head">
                                <span class="ple-curso-nivel" title="<?= $e((string) ($curso['nivel_idioma'] ?? 'N/A')) ?>"><?= $e((string) ($curso['nivel_idioma'] ?? 'N/A')) ?></span>
                                <h3 class="ple-curso-grupo" title="<?= $e($etiquetaGrupo) ?>"><?= $e($etiquetaGrupo) ?></h3>
                            </div>
                            <div class="ple-curso-info">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                <span><?= $totalAlumnosCard ?> <?= $totalAlumnosCard === 1 ? 'estudiante' : 'estudiantes' ?></span>
                            </div>
                            <a href="calificaciones.php?id=<?= (int) $curso['id_curso'] ?>" class="ple-curso-btn">Ver acta &rarr;</a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
<?php require __DIR__ . '/partials/layout_docente_fin.php'; ?>

