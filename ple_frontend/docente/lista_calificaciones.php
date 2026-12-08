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
require_once __DIR__ . '/partials/tarjetas_grupos_nivel.php';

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

            <?php if (empty($cursosActivos)): ?>
                <div class="ple-empty-state">
                    <h3>No tienes grupos asignados en este periodo</h3>
                    <p>Cuando se te asigne un grupo en el periodo escolar vigente aparecerá disponible para consultar su acta.</p>
                </div>
            <?php else: ?>
                <?php
                pleDocenteRenderizarGruposPorNivel($cursosActivos, [
                    'url_base'           => 'calificaciones.php?id=',
                    'texto_boton'        => 'Ver acta',
                    'mostrar_finalizado' => false,
                    'id_prefijo'         => 'calificaciones',
                ]);
                ?>
            <?php endif; ?>
<?php require __DIR__ . '/partials/layout_docente_fin.php'; ?>

