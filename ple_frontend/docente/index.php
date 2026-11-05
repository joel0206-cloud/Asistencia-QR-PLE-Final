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
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Portal Docente | Plataforma de Lenguas Extranjeras (PLE)</title>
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
                <span style="font-size: 0.85rem; color: #64748b; margin-top: 0.2rem;">Portal Docente</span>
            </div>
        </div>

        <div class="ple-topbar-right">
            <div class="ple-avatar" title="Docente PLE">
                <?= htmlspecialchars((string) ($usuarioSesion['iniciales'] ?? 'DC'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </header>

    <?php require_once __DIR__ . '/../includes/sidebar_docente.php'; ?>

    <div class="ple-content-area">
        <main class="ple-main-content">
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
                            <article class="ple-curso-card">
                                <div class="ple-curso-header">
                                    <div class="ple-badges">
                                        <span
                                            class="ple-badge"><?= htmlspecialchars($curso['nivel_idioma'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="ple-badge">Grupo
                                            <?= htmlspecialchars($curso['nombre_grupo'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <a href="aula.php?id=<?= (int) $curso['id_curso'] ?>" class="ple-btn-aula">Ir al aula
                                        &rarr;</a>
                                </div>
                                <div class="ple-curso-footer">
                                    <span><?= htmlspecialchars($curso['nombre_periodo'] ?? 'Periodo Actual', ENT_QUOTES, 'UTF-8') ?></span>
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
        </main>
    </div>

    <script>
        const menuBtn = document.querySelector('.ple-menu-btn');
        const sidebar = document.querySelector('.ple-sidebar');
        const overlay = document.getElementById('pleOverlay');
        const body = document.body;

        function toggleMenu() {
            if (window.innerWidth <= 992) {
                // Comportamiento en móvil: mostrar/ocultar con overlay
                sidebar.classList.toggle('open');
                overlay.classList.toggle('open');
            } else {
                // Comportamiento en escritorio: encoger/expandir tipo Classroom
                body.classList.toggle('sidebar-collapsed');
            }
        }

        menuBtn.addEventListener('click', toggleMenu);
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('open');
        });
    </script>
</body>

</html>