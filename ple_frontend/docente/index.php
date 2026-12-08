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
require_once __DIR__ . '/partials/tarjetas_grupos_nivel.php';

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

            <?php if (empty($cursosActivos)): ?>
                <div class="ple-empty-state">
                    <h3>No tienes grupos asignados en este periodo</h3>
                    <p>Cuando se te asigne un grupo en el periodo escolar vigente aparecerá listado aquí por nivel.</p>
                </div>
            <?php else: ?>
                <?php
                pleDocenteRenderizarGruposPorNivel($cursosActivos, [
                    'url_base'           => 'aula.php?id=',
                    'texto_boton'        => 'Ir al aula',
                    'mostrar_finalizado' => false,
                    'id_prefijo'         => 'cursos',
                ]);
                ?>
            <?php endif; ?>
<?php require __DIR__ . '/partials/layout_docente_fin.php'; ?>