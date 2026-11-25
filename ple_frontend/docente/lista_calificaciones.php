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
            <div class="banner-header-azul">
                <h2>Calificaciones generales</h2>
                <p>Selecciona un grupo para consultar su acta de calificaciones.</p>
            </div>

            <div class="ple-cursos-grid">
                <?php if (empty($cursosActivos)): ?>
                    <p>No tienes grupos asignados en este periodo.</p>
                <?php else: ?>
                    <?php foreach ($cursosActivos as $curso): ?>
                        <?php
                        $nombreGrupoRaw = trim((string) ($curso['nombre_grupo'] ?? 'N/A'));
                        $etiquetaGrupo  = (stripos($nombreGrupoRaw, 'grupo') !== false)
                            ? $nombreGrupoRaw
                            : ('Grupo ' . $nombreGrupoRaw);
                        ?>
                        <article class="ple-curso-card">
                            <div class="ple-curso-header">
                                <div class="ple-badges">
                                    <span class="ple-badge"><?= $e((string) ($curso['nivel_idioma'] ?? 'N/A')) ?></span>
                                    <span class="ple-badge"><?= $e($etiquetaGrupo) ?></span>
                                </div>
                                <a href="calificaciones.php?id=<?= (int) $curso['id_curso'] ?>" class="ple-btn-aula">Ver acta
                                    &rarr;</a>
                            </div>
                            <div class="ple-curso-footer">
                                <span>Alumnos: <?= (int) ($curso['total_alumnos'] ?? 0) ?> estudiantes</span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
<?php require __DIR__ . '/partials/layout_docente_fin.php'; ?>

