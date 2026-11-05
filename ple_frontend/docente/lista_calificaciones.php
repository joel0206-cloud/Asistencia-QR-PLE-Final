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
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calificaciones | Portal Docente PLE</title>
    <link rel="stylesheet" href="../assets/css/style_docente.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/style_docente.css') ?>">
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
                <?= $e((string) ($usuarioSesion['iniciales'] ?? 'DC')) ?></div>
        </div>
    </header>

    <?php require_once __DIR__ . '/../includes/sidebar_docente.php'; ?>

    <div class="ple-content-area">
        <main class="ple-main-content">
            <div class="banner-header-azul">
                <h2>Calificaciones generales</h2>
                <p>Selecciona un grupo para consultar su acta de calificaciones.</p>
            </div>

            <div class="ple-cursos-grid">
                <?php if (empty($cursosActivos)): ?>
                    <p>No tienes grupos asignados en este periodo.</p>
                <?php else: ?>
                    <?php foreach ($cursosActivos as $curso): ?>
                        <article class="ple-curso-card">
                            <div class="ple-curso-header">
                                <div class="ple-badges">
                                    <span class="ple-badge"><?= $e((string) ($curso['nivel_idioma'] ?? 'N/A')) ?></span>
                                    <span class="ple-badge">Grupo <?= $e((string) ($curso['nombre_grupo'] ?? 'N/A')) ?></span>
                                </div>
                                <a href="calificaciones.php?id=<?= (int) $curso['id_curso'] ?>" class="ple-btn-aula">Ver acta
                                    &rarr;</a>
                            </div>
                            <div class="ple-curso-footer">
                                <span><?= $e((string) ($curso['nombre_periodo'] ?? 'Periodo Actual')) ?></span>
                                <span>Alumnos: <?= (int) ($curso['total_alumnos'] ?? 0) ?> estudiantes</span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        const menuBtn = document.querySelector('.ple-menu-btn');
        const sidebar = document.querySelector('.ple-sidebar');
        const overlay = document.getElementById('pleOverlay');

        if (menuBtn && sidebar && overlay) {
            menuBtn.addEventListener('click', () => {
                if (window.innerWidth <= 992) {
                    sidebar.classList.toggle('open');
                    overlay.classList.toggle('open');
                } else {
                    document.body.classList.toggle('sidebar-collapsed');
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

