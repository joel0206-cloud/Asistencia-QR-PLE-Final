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
            <div class="banner-header-azul">
                <h2>Mis grupos activos</h2>
                <p>Selecciona un grupo para gestionar sus actividades.</p>
            </div>

            <div class="ple-main-layout">
                <!-- Columna Izquierda (1fr): Grid Dinámico de Tarjetas de Curso -->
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
                                        <span
                                            class="ple-badge"><?= htmlspecialchars($curso['nivel_idioma'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></span>
                                        <span
                                            class="ple-badge"><?= htmlspecialchars($etiquetaGrupo, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <a href="aula.php?id=<?= (int) $curso['id_curso'] ?>" class="ple-btn-aula">Ir al aula
                                        &rarr;</a>
                                </div>
                                <div class="ple-curso-footer">
                                    <span>Alumnos: <?= (int) ($curso['total_alumnos'] ?? 0) ?> estudiantes</span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Columna Derecha (300px): Panel Lateral Sticky -->
                <aside class="ple-panel-notificaciones" aria-label="Notificaciones y entregas pendientes">
                    <h4>Notificaciones / Pendientes</h4>
                    <div class="ple-empty-state">
                        No hay entregas pendientes de calificar en este momento.
                    </div>
                </aside>
            </div>
<?php require __DIR__ . '/partials/layout_docente_fin.php'; ?>