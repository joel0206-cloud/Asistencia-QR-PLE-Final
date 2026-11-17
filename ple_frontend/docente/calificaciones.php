<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/calificaciones.php
 *
 * Responsabilidad: Vista del Acta de Calificaciones Generales (RF7-5) con Guardián de Ponderación (100%)
 * y filtro interactivo de unidades en Vanilla JS.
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

$curso          = \Ple\Fachadas\Curso::obtenerPorId($pdo, $idCurso);
$nombreGrupoRaw = trim((string) ($curso['nombre_grupo'] ?? 'A'));
$etiquetaGrupo  = (stripos($nombreGrupoRaw, 'grupo') !== false)
    ? $nombreGrupoRaw
    : ('Grupo ' . $nombreGrupoRaw);
$tituloCurso    = $curso !== null
    ? sprintf('%s — %s', $curso['nivel_idioma'], $etiquetaGrupo)
    : 'Calificaciones Generales';

// Datos del acta (unidades con total_ponderacion, tareas, alumnos, notas y promedio final)
$acta = Acta::construir($pdo, $idCurso);

$e   = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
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

    <?php require_once __DIR__ . '/../includes/topbar_docente.php'; ?>

    <?php require_once __DIR__ . '/../includes/sidebar_docente.php'; ?>

    <div class="ple-content-area">
        <main class="ple-main-content">
            <div class="ple-aula-banner ple-no-print">
                <h2><?= $e($tituloCurso) ?></h2>
                <p>Calificaciones Generales</p>
            </div>

            <!-- Encabezado visible solo al imprimir / guardar como PDF -->
            <div class="ple-solo-print">
                <h2>Acta de Calificaciones — <?= $e($tituloCurso) ?></h2>
                <p>Periodo: <?= $e((string) ($curso['nombre_periodo'] ?? 'Actual')) ?></p>
            </div>

            <div class="ple-toolbar ple-no-print">
                <a href="lista_calificaciones.php" class="ple-btn-aula" style="background-color: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500;">&larr; Cambiar de curso</a>
                <a href="aula.php?id=<?= $idCurso ?>" class="ple-btn-aula" style="background-color: #0284c7; color: white; padding: 0.5rem 1rem; border-radius: 6px; text-decoration: none; font-weight: 500;">Ir al aula &rarr;</a>
            </div>

            <!-- Botones de exportación (se ocultan al imprimir) -->
            <div class="ple-acta-acciones ple-no-print">
                <p class="ple-acta-leyenda">
                    Promedio final = Σ (Promedio de unidades) / Unidades evaluadas &bull;
                    Aprobatorio: <?= $fmt(Acta::NOTA_APROBATORIA) ?>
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
                    <h3 style="margin: 0 0 0.5rem 0; color: #334155;">Aún no hay unidades registradas</h3>
                    <p style="margin: 0;">Crea unidades y tareas en "Trabajo de clase" para generar el acta.</p>
                </div>
            <?php elseif (empty($acta['filas'])): ?>
                <div class="ple-empty-state" style="font-style: normal;">
                    <h3 style="margin: 0 0 0.5rem 0; color: #334155;">Sin alumnos inscritos</h3>
                    <p style="margin: 0;">Este curso no tiene alumnos activos asignados.</p>
                </div>
            <?php else: ?>
                <!-- TAREA 3: Guardián de Calificaciones y Filtro por Unidad (100% requerido) -->
                <div class="ple-acta-filtros-box ple-no-print" aria-label="Filtro de unidades para promedio">
                    <span class="ple-acta-filtros-label">Unidades incluidas en el Acta:</span>
                    <div class="ple-acta-filtros-grid">
                        <?php foreach ($acta['unidades'] as $unidad): ?>
                            <?php
                            $idUnidadFiltro   = (int) $unidad['tema_id'];
                            $pondUnidadFiltro = (float) ($unidad['total_ponderacion'] ?? 0);
                            $esCompleta       = (bool) ($unidad['completa'] ?? false);
                            ?>
                            <label class="ple-filtro-unidad-chip <?= $esCompleta ? 'completa' : 'incompleta' ?>">
                                <input type="checkbox" class="chk-filtro-unidad"
                                    value="<?= $idUnidadFiltro ?>"
                                    <?= $esCompleta ? 'checked' : 'disabled' ?>>
                                <span><?= $e($unidad['titulo']) ?></span>
                                <?php if ($esCompleta): ?>
                                    <small class="ple-filtro-tag-ok">(100%)</small>
                                <?php else: ?>
                                    <small class="ple-filtro-tag-warn">(Incompleto: <?= $fmt($pondUnidadFiltro) ?>%)</small>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Tabla del Acta con scroll horizontal -->
                <div class="ple-acta-wrapper">
                    <table class="ple-acta-tabla" id="tablaActaCalificaciones">
                        <thead>
                            <!-- Fila 1: Alumno | Unidades (colspan = # de tareas) | Promedio Final -->
                            <tr>
                                <th rowspan="2" class="ple-acta-col-alumno">Alumno</th>
                                <?php foreach ($acta['unidades'] as $unidad): ?>
                                    <?php if (empty($unidad['actividades'])) continue; ?>
                                    <?php $esCompleta = (bool) ($unidad['completa'] ?? false); ?>
                                    <th colspan="<?= count($unidad['actividades']) ?>"
                                        class="ple-acta-th-unidad"
                                        data-unidad-id="<?= (int) $unidad['tema_id'] ?>"
                                        <?= $esCompleta ? '' : 'style="display: none;"' ?>>
                                        <?= $e($unidad['titulo']) ?>
                                    </th>
                                <?php endforeach; ?>
                                <th rowspan="2" class="ple-acta-th-promedio">Promedio Final</th>
                            </tr>
                            <!-- Fila 2: nombres de tareas bajo su unidad compactados con contador -->
                            <tr>
                                <?php foreach ($acta['unidades'] as $unidad): ?>
                                    <?php if (empty($unidad['actividades'])) continue; ?>
                                    <?php
                                    $esCompleta    = (bool) ($unidad['completa'] ?? false);
                                    $contadorTarea = 1;
                                    ?>
                                    <?php foreach ($unidad['actividades'] as $act): ?>
                                        <th class="ple-acta-th-tarea"
                                            data-unidad-id="<?= (int) $unidad['tema_id'] ?>"
                                            title="<?= $e($act['titulo']) ?>"
                                            <?= $esCompleta ? '' : 'style="display: none;"' ?>>
                                            Tarea <?= $contadorTarea++ ?><br>
                                            <span class="ple-acta-tarea-pond"><?= $fmt($act['ponderacion']) ?>%</span>
                                        </th>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($acta['filas'] as $fila): ?>
                                <tr class="ple-acta-fila-alumno">
                                    <td class="ple-acta-col-alumno">
                                        <?= $e($fila['nombre']) ?>
                                        <span class="ple-acta-alumno-matricula"><?= $e($fila['matricula']) ?></span>
                                    </td>

                                    <?php foreach ($acta['unidades'] as $unidad): ?>
                                        <?php if (empty($unidad['actividades'])) continue; ?>
                                        <?php $esCompleta = (bool) ($unidad['completa'] ?? false); ?>
                                        <?php foreach ($unidad['actividades'] as $act): ?>
                                            <?php
                                            $nota = $fila['notas'][$act['actividad_id']] ?? null;
                                            $puntosPonderados = $nota !== null
                                                ? (($nota / 100.0) * (float) $act['ponderacion'])
                                                : 0.0;
                                            ?>
                                            <td class="ple-acta-celda-nota"
                                                data-unidad-id="<?= (int) $unidad['tema_id'] ?>"
                                                data-puntos-ponderados="<?= number_format($puntosPonderados, 4, '.', '') ?>"
                                                <?= $esCompleta ? '' : 'style="display: none;"' ?>>
                                                <?php if ($nota !== null): ?>
                                                    <?= $fmt($nota) ?>
                                                <?php else: ?>
                                                    <span class="ple-acta-sin-nota">&mdash;</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>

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

        // TAREA 3: Filtrado dinámico de columnas por Unidad y recálculo del Promedio Final
        const checkboxesUnidades = document.querySelectorAll('.chk-filtro-unidad');
        const tablaActa = document.getElementById('tablaActaCalificaciones');
        const NOTA_APROBATORIA = <?= json_encode(Acta::NOTA_APROBATORIA) ?>;

        function formatearPromedio(valor) {
            const redondeado = Math.round(valor * 100) / 100;
            return Number.isInteger(redondeado) ? String(redondeado) : redondeado.toFixed(2).replace(/\.?0+$/, '');
        }

        function recalcularActaSegunUnidades() {
            if (!tablaActa) return;

            let unidadesSeleccionadas = 0;

            checkboxesUnidades.forEach((chk) => {
                const unidadId = chk.value;
                const mostrar = chk.checked && !chk.disabled;
                if (mostrar) {
                    unidadesSeleccionadas++;
                }
                const celdasUnidad = tablaActa.querySelectorAll('[data-unidad-id="' + unidadId + '"]');
                celdasUnidad.forEach((celda) => {
                    celda.style.display = mostrar ? '' : 'none';
                });
            });

            const filasAlumnos = tablaActa.querySelectorAll('tbody tr.ple-acta-fila-alumno');
            filasAlumnos.forEach((fila) => {
                let sumaPuntosVisibles = 0;
                const celdasNotas = fila.querySelectorAll('td.ple-acta-celda-nota');

                celdasNotas.forEach((td) => {
                    if (td.style.display !== 'none') {
                        sumaPuntosVisibles += parseFloat(td.getAttribute('data-puntos-ponderados') || '0') || 0;
                    }
                });

                const promedioFinal = unidadesSeleccionadas > 0
                    ? (sumaPuntosVisibles / unidadesSeleccionadas)
                    : 0;

                const celdaPromedio = fila.querySelector('td.ple-acta-col-promedio');
                if (celdaPromedio) {
                    celdaPromedio.textContent = formatearPromedio(promedioFinal);
                    celdaPromedio.classList.toggle('aprobado', promedioFinal >= NOTA_APROBATORIA);
                    celdaPromedio.classList.toggle('reprobado', promedioFinal < NOTA_APROBATORIA);
                }
            });
        }

        checkboxesUnidades.forEach((chk) => {
            chk.addEventListener('change', recalcularActaSegunUnidades);
        });

        recalcularActaSegunUnidades();
    </script>
</body>

</html>
