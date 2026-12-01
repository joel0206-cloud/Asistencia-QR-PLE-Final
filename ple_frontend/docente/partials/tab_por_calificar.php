<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/partials/tab_por_calificar.php
 *
 * Responsabilidad: Renderizar la Pestaña 2 ("Por Calificar") de `aula.php`:
 * acordeones de tareas con entregas pendientes de revisión.
 *
 * Variables heredadas del ámbito de `aula.php`:
 * @var array $actividadesPorCalificar
 */

$actividadesPorCalificar = $actividadesPorCalificar ?? [];
?>
<!-- =========================================================================
     SECCIÓN 2: Pestaña "Por Calificar" (Acordeones <details>/<summary>)
     ========================================================================= -->
<section id="seccionPorCalificar" class="ple-tab-panel">
    <?php if (empty($actividadesPorCalificar)): ?>
    <div class="ple-empty-state" style="margin-top: 4rem; font-style: normal;">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"
            stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">¡Todo al día! No hay entregas
            pendientes</h3>
        <p style="margin: 0; color: #64748b; font-size: 0.95rem;">
            Todas las entregas enviadas por los alumnos en este curso ya han sido revisadas y calificadas.
        </p>
    </div>
    <?php else: ?>
    <?php foreach ($actividadesPorCalificar as $grupoAct): ?>
    <?php $conteoPendientes = count($grupoAct['entregas']); ?>
    <details class="ple-acordeon-calificar" open>
        <summary class="ple-acordeon-summary">
            <div class="ple-acordeon-titulo-wrap">
                <svg class="ple-acordeon-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
                <div class="ple-acordeon-titulo-texto">
                    <h3 class="ple-acordeon-titulo" title="<?= htmlspecialchars($grupoAct['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($grupoAct['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>
                    <span class="ple-acordeon-sub" title="<?= htmlspecialchars($grupoAct['tema_titulo'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($grupoAct['tema_titulo'], ENT_QUOTES, 'UTF-8') ?> &bull;
                        Ponderación: <?= number_format($grupoAct['ponderacion'], 0) ?>%
                    </span>
                </div>
            </div>

            <span class="ple-badge-pendientes">
                <?= $conteoPendientes ?>
                <?= $conteoPendientes === 1 ? 'entrega pendiente' : 'entregas pendientes' ?>
            </span>
        </summary>

        <?php $claseScrollPorCalificar = $conteoPendientes > 8 ? ' ple-tabla-scroll-activo ple-tabla-scroll-8' : ''; ?>
        <div class="ple-entregas-tabla">
            <div class="ple-calificados-scroll-wrap<?= $claseScrollPorCalificar ?>">
                <table class="ple-calificados-tabla ple-por-calificar-tabla">
                    <thead>
                        <tr>
                            <th scope="col" class="ple-calificados-col-num">#</th>
                            <th scope="col">Alumno</th>
                            <th scope="col" class="ple-por-calificar-col-fecha">Fecha de entrega</th>
                            <th scope="col" class="ple-por-calificar-col-estado">Estado de envío</th>
                            <th scope="col" class="ple-por-calificar-col-accion">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $numeroFilaPorCalificar = 1; ?>
                        <?php foreach ($grupoAct['entregas'] as $itemEntrega): ?>
                        <?php
                        $idEntregaItem = (int) ($itemEntrega['entrega_id'] ?? 0);
                        $nombreAlumno  = (string) ($itemEntrega['nombre_alumno'] ?? 'Alumno');
                        $matriculaItem = (string) ($itemEntrega['matricula'] ?? '');
                        $fechaEnvio    = (string) ($itemEntrega['fecha_entrega'] ?? '');
                        $rutaDbPend    = trim((string) ($itemEntrega['archivos_ruta'] ?? ''));
                        $archivoRuta   = '';
                        if ($rutaDbPend !== '' && $rutaDbPend !== 'null') {
                            $rutaNormalizada = preg_replace('#^(\.\./)+#', '', ltrim($rutaDbPend, '/'));
                            if ($rutaNormalizada !== '') {
                                $archivoRuta = '../../' . $rutaNormalizada;
                            }
                        }
                        $esTardio = ((int) ($itemEntrega['tardio'] ?? 0)) === 1;
                        ?>
                        <tr>
                            <td class="ple-calificados-col-num">
                                <?= $numeroFilaPorCalificar++ ?>
                            </td>

                            <td class="ple-calificados-col-alumno">
                                <div class="ple-entrega-alumno">
                                    <span class="ple-entrega-alumno-nombre" title="<?= htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="ple-entrega-alumno-matricula">
                                        Matrícula: <?= htmlspecialchars($matriculaItem, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                            </td>

                            <td class="ple-por-calificar-col-fecha">
                                <span class="ple-entrega-fecha">
                                    <?= htmlspecialchars($fechaEnvio, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td class="ple-por-calificar-col-estado">
                                <?php if ($esTardio): ?>
                                <span class="ple-badge-entrega con-retraso">Con retraso</span>
                                <?php else: ?>
                                <span class="ple-badge-entrega en-tiempo">En tiempo</span>
                                <?php endif; ?>
                            </td>

                            <td class="ple-por-calificar-col-accion">
                                <button type="button" class="ple-btn-aula ple-btn-submit btn-revisar-entrega"
                                    data-entrega-id="<?= $idEntregaItem ?>"
                                    data-alumno="<?= htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8') ?>"
                                    data-matricula="<?= htmlspecialchars($matriculaItem, ENT_QUOTES, 'UTF-8') ?>"
                                    data-actividad="<?= htmlspecialchars($grupoAct['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-archivo-ruta="<?= htmlspecialchars($archivoRuta, ENT_QUOTES, 'UTF-8') ?>"
                                    data-tardio="<?= $esTardio ? '1' : '0' ?>">
                                    Revisar
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </details>
    <?php endforeach; ?>
    <?php endif; ?>
</section>
