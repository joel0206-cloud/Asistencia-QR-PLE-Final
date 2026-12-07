<?php

/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/index.php
 *
 * Responsabilidad: Dashboard principal del Portal Docente en el módulo aislado PLE.
 * Estructura estilo Google Classroom con Topbar de ancho completo (fila 1) y
 * Sidebar colapsable + Contenido Principal debajo (fila 2).
 */

declare(strict_types=1);

// 1. Verificar sesión del docente (usa el auth de tu compañero)
require_once __DIR__ . '/../../includes/auth_docente.php';

// 2. Conexión a Base de Datos y Fachadas del PLE
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';

// 3. Obtener los cursos del docente logueado
$numeroDocente = (string) $usuarioSesion['numero_docente'];
$cursosActivos = \Ple\Fachadas\Curso::obtenerPorDocente($pdo, $numeroDocente);

$seccionActiva   = 'ple_cursos';
$tituloPagina    = 'Mis Cursos (PLE)';
$subtituloPagina = 'Plataforma de Lenguas Extranjeras';
$migasDocente    = [
    ['texto' => 'Mis Cursos (PLE)'],
];

require __DIR__ . '/partials/layout_docente_inicio.php';
?>
            <section class="teacher-welcome-container ple-docente-hero-banner" aria-label="Mis grupos activos">
                <div class="teacher-hero-unified-card">
                    <div class="teacher-hero-bg-image" style="background-image: url('<?= $urlEdificioDocPle ?>');" aria-hidden="true"></div>
                    <div class="teacher-hero-overlay" aria-hidden="true"></div>
                    <div class="teacher-hero-brand">
                        <div class="brand-crest" aria-hidden="true">
                            <img src="<?= $urlLogoTecDocPle ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" class="brand-crest-img" width="56" height="56">
                        </div>
                        <div class="brand-headings">
                            <h2>Mis grupos activos</h2>
                            <p class="brand-tagline">Selecciona un grupo para gestionar sus actividades.</p>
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
                        $totalAlumnosCard = (int) ($curso['total_alumnos'] ?? 0);
                        ?>
                        <article class="ple-curso-card">
                            <div class="ple-curso-card-head">
                                <span class="ple-curso-nivel" title="<?= htmlspecialchars((string) ($curso['nivel_idioma'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($curso['nivel_idioma'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></span>
                                <h3 class="ple-curso-grupo" title="<?= htmlspecialchars($etiquetaGrupo, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($etiquetaGrupo, ENT_QUOTES, 'UTF-8') ?></h3>
                            </div>
                            <div class="ple-curso-info">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                <span><?= $totalAlumnosCard ?> <?= $totalAlumnosCard === 1 ? 'estudiante' : 'estudiantes' ?></span>
                            </div>
                            <a href="aula.php?id=<?= (int) $curso['id_curso'] ?>" class="ple-curso-btn">Ir al aula &rarr;</a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
<?php require __DIR__ . '/partials/layout_docente_fin.php'; ?>