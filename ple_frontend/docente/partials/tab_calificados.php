<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/partials/tab_calificados.php
 *
 * Responsabilidad: Renderizar la Pestaña 3 ("Calificados") de `aula.php`:
 * acordeones por Unidad y Tarea con filtro de Pills ("Ver Evaluados" / "Ver Sin Entregar"),
 * badges de entrega a tiempo/retraso y botón para otorgar extensión individual.
 *
 * Variables heredadas del ámbito de `aula.php`:
 * @var array $unidadesCalificadas
 * @var array $mapaExtensionesTarea
 */

$unidadesCalificadas  = $unidadesCalificadas ?? [];
$mapaExtensionesTarea = $mapaExtensionesTarea ?? [];
?>
<!-- =========================================================================
     SECCIÓN 3: Pestaña "Calificados" (RF7-3: Acordeones por Unidad y Tarea)
     ========================================================================= -->
<section id="seccionCalificados" class="ple-tab-panel">
    <?php if (empty($unidadesCalificadas)): ?>
    <div class="ple-empty-state" style="margin-top: 4rem; font-style: normal;">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"
            stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
        </svg>
        <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">Aún no hay actividades
            calificadas</h3>
        <p style="margin: 0; color: #64748b; font-size: 0.95rem;">
            Las entregas revisadas en "Por Calificar" aparecerán aquí agrupadas por unidad para su consulta
            o edición de nota.
        </p>
    </div>
    <?php else: ?>
    <?php foreach ($unidadesCalificadas as $unidadCalificada): ?>
    <div class="ple-unidad-calificados-bloque">
        <div class="ple-unidad-calificados-header">
            <span class="ple-badge-unidad">Unidad <?= (int) $unidadCalificada['tema_orden'] ?></span>
            <h3 title="<?= htmlspecialchars((string) $unidadCalificada['tema_titulo'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $unidadCalificada['tema_titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
        </div>

        <?php foreach ($unidadCalificada['tareas'] as $tareaCalificada): ?>
        <?php
        $idActTareaCal    = (int) $tareaCalificada['actividad_id'];
        $totalCalificadas = count($tareaCalificada['entregas']);
        $listaSinEntregar = $tareaCalificada['sin_entregar'] ?? [];
        $totalSinEntregar = count($listaSinEntregar);
        ?>
        <details class="ple-acordeon-calificar ple-details-calificados" data-tarea-box="<?= $idActTareaCal ?>">
            <summary class="ple-acordeon-summary">
                <div class="ple-acordeon-titulo-wrap">
                    <svg class="ple-acordeon-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                    <div class="ple-acordeon-titulo-texto">
                        <h3 class="ple-acordeon-titulo" title="<?= htmlspecialchars((string) $tareaCalificada['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) $tareaCalificada['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <span class="ple-acordeon-sub">
                            Ponderación: <?= number_format($tareaCalificada['ponderacion'], 0) ?>% &bull;
                            <?= $totalCalificadas ?>
                            <?= $totalCalificadas === 1 ? 'alumno calificado' : 'alumnos calificados' ?> &bull;
                            <?= $totalSinEntregar ?> sin entregar
                        </span>
                    </div>
                </div>

                <span class="ple-badge-calificados">
                    <?= $totalCalificadas ?> evaluada<?= $totalCalificadas === 1 ? '' : 's' ?>
                </span>
            </summary>

            <!-- Pills de Filtro ("Ver Evaluados" vs "Ver Sin Entregar") -->
            <div class="ple-calificados-filtros-bar">
                <button type="button" class="ple-btn-aula btn-filtro-calificados active"
                    data-filtro="evaluados"
                    data-target-tarea="<?= $idActTareaCal ?>"
                    style="padding: 0.38rem 0.9rem; border-radius: 9999px; font-size: 0.8rem; cursor: pointer;">
                    Ver Evaluados (<?= $totalCalificadas ?>)
                </button>
                <button type="button" class="ple-btn-secundario btn-filtro-calificados"
                    data-filtro="sin-entregar"
                    data-target-tarea="<?= $idActTareaCal ?>"
                    style="padding: 0.38rem 0.9rem; border-radius: 9999px; font-size: 0.8rem; cursor: pointer;">
                    Ver Sin Entregar (<?= $totalSinEntregar ?>)
                </button>
            </div>

            <!-- Vista 1 (Por defecto): Alumnos Evaluados -->
            <?php
            $totalEvaluadosTab    = count($tareaCalificada['entregas']);
            $claseScrollEvaluados = $totalEvaluadosTab > 5 ? ' ple-tabla-scroll-activo' : '';
            ?>
            <div class="ple-entregas-tabla panel-vista-calificados" data-vista="evaluados" data-tarea-id="<?= $idActTareaCal ?>">
                <?php if (empty($tareaCalificada['entregas'])): ?>
                <div class="tema-vacio">No hay entregas evaluadas para esta tarea aún.</div>
                <?php else: ?>
                <div class="ple-calificados-scroll-wrap<?= $claseScrollEvaluados ?>">
                    <table class="ple-calificados-tabla ple-evaluados-tabla">
                        <thead>
                            <tr>
                                <th scope="col" class="ple-calificados-col-num">#</th>
                                <th scope="col">Nombre del Alumno</th>
                                <th scope="col" class="ple-evaluados-col-fecha">Fecha de Entrega</th>
                                <th scope="col" class="ple-evaluados-col-nota">Calificación (Base 100)</th>
                                <th scope="col" class="ple-evaluados-col-accion">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $numeroFilaEvaluado = 1; ?>
                            <?php foreach ($tareaCalificada['entregas'] as $entregaCal): ?>
                            <?php
                            $idCalificacion = (int) ($entregaCal['calificacion_id'] ?? 0);
                            $idEntregaItem  = (int) ($entregaCal['entrega_id'] ?? 0);
                            $nombreAlumno   = (string) ($entregaCal['nombre_alumno'] ?? 'Alumno');
                            $matriculaItem  = (string) ($entregaCal['matricula'] ?? '');
                            $fechaEnvio     = (string) ($entregaCal['fecha_entrega'] ?? '');
                            $notaAsignada   = (float) ($entregaCal['nota'] ?? 0);
                            $comentarioDoc  = (string) ($entregaCal['comentario'] ?? '');
                            $rutaDbCal      = trim((string) ($entregaCal['archivos_ruta'] ?? ''));
                            $archivoRuta    = '';
                            if ($rutaDbCal !== '' && $rutaDbCal !== 'null') {
                                $rutaNormalizada = preg_replace('#^(\.\./)+#', '', ltrim($rutaDbCal, '/'));
                                if ($rutaNormalizada !== '') {
                                    $archivoRuta = '../../' . $rutaNormalizada;
                                }
                            }

                            // Lógica de comparación de fechas (Entrega vs Límite o Extensión Individual)
                            $fechaEntregaStr    = trim($fechaEnvio);
                            $fechaExtensionAl   = trim((string) ($mapaExtensionesTarea[$idActTareaCal][$matriculaItem] ?? ''));
                            $fechaBaseTarea     = trim((string) ($tareaCalificada['fecha_limite'] ?: ($entregaCal['fecha_limite'] ?? '')));
                            $fechaLimiteVigente = $fechaExtensionAl !== '' ? $fechaExtensionAl : $fechaBaseTarea;

                            $dtEntrega       = new DateTime($fechaEntregaStr !== '' ? $fechaEntregaStr : 'now');
                            $dtLimite        = new DateTime($fechaLimiteVigente !== '' ? $fechaLimiteVigente : $fechaEntregaStr);
                            $esEntregaTardia = ($dtEntrega > $dtLimite);
                            $esTardio        = $esEntregaTardia;
                            ?>
                            <tr>
                                <td class="ple-calificados-col-num">
                                    <?= $numeroFilaEvaluado++ ?>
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

                                <td class="ple-evaluados-col-fecha">
                                    <div class="ple-entrega-fecha" style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: nowrap;">
                                        <?php if (!$esEntregaTardia): ?>
                                            <span class="ple-badge ple-badge-fecha-neutra" style="font-size: 0.76rem;">
                                                <?= htmlspecialchars($fechaEntregaStr, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <span class="ple-badge" style="font-size: 0.73rem;">A tiempo</span>
                                        <?php else: ?>
                                            <span class="ple-badge ple-badge-retraso" style="font-weight: 600; font-size: 0.76rem;">
                                                <?= htmlspecialchars($fechaEntregaStr, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                            <span class="ple-badge ple-badge-retraso" style="font-size: 0.73rem; font-weight: 600;">Retraso</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td class="ple-evaluados-col-nota">
                                    <div class="ple-entrega-nota-col">
                                        <span class="ple-nota-badge <?= $notaAsignada >= 70 ? 'aprobado' : 'reprobado' ?>">
                                            <?= number_format($notaAsignada, 0) ?> / 100
                                        </span>
                                        <?php if ($comentarioDoc !== ''): ?>
                                        <small class="ple-comentario-snippet"
                                            title="<?= htmlspecialchars($comentarioDoc, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($comentarioDoc, ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td class="ple-evaluados-col-accion">
                                    <button type="button" class="ple-btn-secundario btn-editar-nota"
                                        data-calificacion-id="<?= $idCalificacion ?>"
                                        data-entrega-id="<?= $idEntregaItem ?>"
                                        data-nota="<?= number_format($notaAsignada, 0) ?>"
                                        data-comentario="<?= htmlspecialchars($comentarioDoc, ENT_QUOTES, 'UTF-8') ?>"
                                        data-alumno="<?= htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8') ?>"
                                        data-matricula="<?= htmlspecialchars($matriculaItem, ENT_QUOTES, 'UTF-8') ?>"
                                        data-actividad="<?= htmlspecialchars((string) $tareaCalificada['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-archivo-ruta="<?= htmlspecialchars($archivoRuta, ENT_QUOTES, 'UTF-8') ?>"
                                        data-tardio="<?= $esTardio ? '1' : '0' ?>">
                                        Editar Nota
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- Vista 2 (Oculta por defecto): Alumnos Sin Entregar + Selección Múltiple por Lote -->
            <?php $claseScrollSinEntregar = $totalSinEntregar > 5 ? ' ple-tabla-scroll-activo' : ''; ?>
            <div class="ple-entregas-tabla panel-vista-calificados" data-vista="sin-entregar" data-tarea-id="<?= $idActTareaCal ?>" style="display: none;">
                <?php if (empty($listaSinEntregar)): ?>
                <div class="tema-vacio">¡Todos los alumnos del curso han entregado esta actividad!</div>
                <?php else: ?>
                <!-- Barra Superior de Acción por Lote -->
                <div class="ple-lote-prorroga-bar"
                    style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; padding: 0.85rem 1.5rem; background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <span style="font-size: 0.84rem; color: #475569; font-weight: 500;">
                        Marca uno o varios alumnos para otorgarles una prórroga con una misma fecha límite.
                    </span>
                    <button type="button"
                        class="ple-btn-aula ple-btn-submit btn-prorroga-lote"
                        data-tarea-id="<?= $idActTareaCal ?>"
                        data-tarea-titulo="<?= htmlspecialchars((string) $tareaCalificada['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>"
                        data-fecha-base="<?= htmlspecialchars(substr(str_replace('T', ' ', (string) ($tareaCalificada['fecha_limite'] ?? '')), 0, 16), ENT_QUOTES, 'UTF-8') ?>"
                        disabled
                        style="opacity: 0.5; cursor: not-allowed;">
                        Otorgar prórroga a seleccionados (<span class="contador-seleccionados-lote" data-contador-tarea="<?= $idActTareaCal ?>">0</span>)
                    </button>
                </div>

                <div class="ple-calificados-scroll-wrap<?= $claseScrollSinEntregar ?>">
                    <table class="ple-calificados-tabla ple-sin-entregar-tabla">
                        <thead>
                            <tr>
                                <th scope="col" class="ple-calificados-col-num">#</th>
                                <th scope="col">Nombre del Alumno</th>
                                <th scope="col" class="ple-sin-entregar-col-estado">Estado / Prórroga</th>
                                <th scope="col" class="ple-sin-entregar-col-fecha">Fecha Límite Vigente</th>
                                <th scope="col" class="ple-sin-entregar-col-sel">
                                    <label style="display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer; user-select: none;">
                                        <span>Seleccionar</span>
                                        <input type="checkbox"
                                            class="chk-maestro-prorroga"
                                            data-tarea-id="<?= $idActTareaCal ?>"
                                            title="Seleccionar todos / Deseleccionar todos"
                                            aria-label="Seleccionar o deseleccionar todos los alumnos sin entregar"
                                            style="width: 17px; height: 17px; accent-color: var(--ple-primary, #087A3D); cursor: pointer; margin: 0;">
                                    </label>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $numeroFilaSinEntregar = 1; ?>
                            <?php foreach ($listaSinEntregar as $alumnoSin): ?>
                            <?php
                            $matriculaSin        = (string) $alumnoSin->matricula;
                            $nombreSin           = (string) $alumnoSin->nombreCompleto;
                            $fechaExtActiva      = (string) ($mapaExtensionesTarea[$idActTareaCal][$matriculaSin] ?? '');
                            $fechaBaseTarea      = (string) ($tareaCalificada['fecha_limite'] ?? '');
                            $fechaVigenteMostrar = $fechaExtActiva !== '' ? $fechaExtActiva : $fechaBaseTarea;
                            ?>
                            <tr class="ple-sin-entregar-fila">
                                <td class="ple-calificados-col-num">
                                    <?= $numeroFilaSinEntregar++ ?>
                                </td>

                                <td class="ple-calificados-col-alumno">
                                    <div class="ple-entrega-alumno">
                                        <span class="ple-entrega-alumno-nombre" title="<?= htmlspecialchars($nombreSin, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($nombreSin, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <span class="ple-entrega-alumno-matricula">
                                            Matrícula: <?= htmlspecialchars($matriculaSin, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                </td>

                                <td class="ple-sin-entregar-col-estado">
                                    <?php if ($fechaExtActiva !== ''): ?>
                                    <span class="ple-badge ple-badge-prorroga">
                                        Prórroga otorgada
                                    </span>
                                    <?php else: ?>
                                    <span class="ple-badge-estado-alumno pendiente">Sin entregar</span>
                                    <?php endif; ?>
                                </td>

                                <td class="ple-sin-entregar-col-fecha">
                                    <span class="ple-entrega-fecha">
                                        <?= htmlspecialchars($fechaVigenteMostrar !== '' ? $fechaVigenteMostrar : '—', ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>

                                <td class="ple-sin-entregar-col-sel">
                                    <div class="ple-col-seleccionar-lote">
                                        <input type="checkbox"
                                            class="chk-alumno-prorroga"
                                            name="matriculas[]"
                                            value="<?= htmlspecialchars($matriculaSin, ENT_QUOTES, 'UTF-8') ?>"
                                            data-tarea-id="<?= $idActTareaCal ?>"
                                            data-matricula="<?= htmlspecialchars($matriculaSin, ENT_QUOTES, 'UTF-8') ?>"
                                            data-alumno="<?= htmlspecialchars($nombreSin, ENT_QUOTES, 'UTF-8') ?>"
                                            data-fecha-actual="<?= htmlspecialchars(substr(str_replace('T', ' ', $fechaVigenteMostrar), 0, 16), ENT_QUOTES, 'UTF-8') ?>"
                                            aria-label="Seleccionar a <?= htmlspecialchars($nombreSin, ENT_QUOTES, 'UTF-8') ?>"
                                            style="width: 17px; height: 17px; accent-color: var(--ple-primary, #087A3D); cursor: pointer; margin: 0;">
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </details>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</section>
