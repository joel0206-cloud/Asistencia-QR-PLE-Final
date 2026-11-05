<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/calificaciones.php
 *
 * Responsabilidad: Vista del Acta de Calificaciones Generales (RF7-5).
 * Flujo: URL (?id=curso) -> validación de propiedad del curso -> Acta::construir()
 * (PDO + ponderación) -> render de la tabla con clases .aprobado / .reprobado.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';
require_once __DIR__ . '/../../ple_backend/modelos/Acta.php';

$idCurso       = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$numeroDocente = trim((string) ($usuarioSesion['numero_docente'] ?? ''));

if (!$idCurso || $numeroDocente === '' || !Curso::perteneceADocente($pdo, $idCurso, $numeroDocente)) {
    header('Location: index.php');
    exit;
}

$curso       = \Ple\Fachadas\Curso::obtenerPorId($pdo, $idCurso);
$tituloCurso = $curso !== null
    ? sprintf('%s — Grupo %s', $curso['nivel_idioma'], $curso['nombre_grupo'])
    : 'Calificaciones Generales';

// Datos del acta (unidades, tareas, alumnos, notas y promedio final ya calculado)
$acta = Acta::construir($pdo, $idCurso);

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$fmt = static fn(float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calificaciones Generales | <?= $e($tituloCurso) ?></title>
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
            <div class="ple-aula-banner ple-no-print">
                <h2><?= $e($tituloCurso) ?></h2>
                <p>Calificaciones Generales &bull; Periodo: <?= $e((string) ($curso['nombre_periodo'] ?? 'Actual')) ?></p>
            </div>

            <!-- Encabezado visible solo al imprimir / guardar como PDF -->
            <div class="ple-solo-print">
                <h2>Acta de Calificaciones — <?= $e($tituloCurso) ?></h2>
                <p>Periodo: <?= $e((string) ($curso['nombre_periodo'] ?? 'Actual')) ?></p>
            </div>

            <div class="ple-toolbar ple-no-print">
                <a href="lista_calificaciones.php" class="ple-btn-clonar">&larr; Cambiar de curso</a>
                <a href="aula.php?id=<?= $idCurso ?>" class="ple-btn-clonar">Ir al aula &rarr;</a>
            </div>

            <!-- TAREA 3: Botones de exportación (se ocultan al imprimir) -->
            <div class="ple-acta-acciones ple-no-print">
                <p class="ple-acta-leyenda">
                    Promedio final = Σ (nota / 100) × ponderación de la actividad &bull;
                    Aprobatorio: <?= $fmt(Acta::NOTA_APROBATORIA) ?> &bull;
                    Ponderación total registrada: <?= $fmt($acta['ponderacion_total']) ?>%
                </p>
                <div class="ple-acta-acciones-botones">
                    <button type="button" class="ple-btn-clonar" onclick="window.print()">
                        Exportar PDF
                    </button>
                    <a href="../../ple_backend/controladores/exportar_excel.php?id=<?= $idCurso ?>"
                        class="ple-btn-aula">
                        Exportar Excel
                    </a>
                </div>
            </div>

            <?php if (empty($acta['unidades'])): ?>
                <div class="ple-empty-state" style="font-style: normal;">
                    <h3 style="margin: 0 0 0.5rem 0; color: #334155;">Aún no hay actividades</h3>
                    <p style="margin: 0;">Crea unidades y tareas en "Trabajo de clase" para generar el acta.</p>
                </div>
            <?php elseif (empty($acta['filas'])): ?>
                <div class="ple-empty-state" style="font-style: normal;">
                    <h3 style="margin: 0 0 0.5rem 0; color: #334155;">Sin alumnos inscritos</h3>
                    <p style="margin: 0;">Este curso no tiene alumnos activos asignados.</p>
                </div>
            <?php else: ?>
                <!-- TAREA 1: Tabla con scroll horizontal -->
                <div class="ple-acta-wrapper">
                    <table class="ple-acta-tabla">
                        <thead>
                            <!-- Fila 1: Alumno | Unidades (colspan = # de tareas) | Promedio Final -->
                            <tr>
                                <th rowspan="2" class="ple-acta-col-alumno">Alumno</th>
                                <?php foreach ($acta['unidades'] as $unidad): ?>
                                    <th colspan="<?= count($unidad['actividades']) ?>" class="ple-acta-th-unidad">
                                        <?= $e($unidad['titulo']) ?>
                                    </th>
                                <?php endforeach; ?>
                                <th rowspan="2" class="ple-acta-th-promedio">Promedio Final</th>
                            </tr>
                            <!-- Fila 2: nombres de tareas bajo su unidad compactados con contador -->
                            <tr>
                                <?php foreach ($acta['unidades'] as $unidad): ?>
                                    <?php $contadorTarea = 1; ?>
                                    <?php foreach ($unidad['actividades'] as $act): ?>
                                        <th class="ple-acta-th-tarea" title="<?= $e($act['titulo']) ?>">
                                            Tarea <?= $contadorTarea++ ?><br>
                                            <span class="ple-acta-tarea-pond"><?= $fmt($act['ponderacion']) ?>%</span>
                                        </th>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($acta['filas'] as $fila): ?>
                                <tr>
                                    <td class="ple-acta-col-alumno">
                                        <?= $e($fila['nombre']) ?>
                                        <span class="ple-acta-alumno-matricula"><?= $e($fila['matricula']) ?></span>
                                    </td>

                                    <?php foreach ($acta['unidades'] as $unidad): ?>
                                        <?php foreach ($unidad['actividades'] as $act): ?>
                                            <?php $nota = $fila['notas'][$act['actividad_id']] ?? null; ?>
                                            <td class="ple-acta-celda-nota">
                                                <?php if ($nota !== null): ?>
                                                    <?= $fmt($nota) ?>
                                                <?php else: ?>
                                                    <span class="ple-acta-sin-nota">&mdash;</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>

                                    <!-- TAREA 2: clase según el promedio (>= 70 aprobado, < 70 reprobado) -->
                                    <td class="ple-acta-col-promedio <?= $fila['aprobado'] ? 'aprobado' : 'reprobado' ?>">
                                        <?= $fmt($fila['promedio']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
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

