<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/partials/tab_trabajo_clase.php
 *
 * Responsabilidad: Renderizar la Pestaña 1 ("Trabajo de clase") de `aula.php`:
 * acordeones de Unidades (`<details>/<summary>`), filas de Tareas y Materiales Didácticos.
 *
 * @var PDO   $pdo
 * @var array $temasAula
 * @var array $tareasInactivasPorTema
 * @var int   $totalAlumnosGrupo
 */

require_once __DIR__ . '/../../../ple_backend/modelos/Actividad.php';
require_once __DIR__ . '/../../../ple_backend/modelos/Material.php';
require_once __DIR__ . '/../../../ple_backend/modelos/Entrega.php';

$temasAula              = $temasAula ?? [];
$tareasInactivasPorTema = $tareasInactivasPorTema ?? [];
$totalAlumnosGrupo      = isset($totalAlumnosGrupo) ? (int) $totalAlumnosGrupo : 0;
?>
<!-- SECCIÓN 1: Pestaña "Trabajo de clase" -->
<section id="seccionTrabajoClase" class="ple-tab-panel active">
    <!-- Listado de Temas o Empty State -->
    <?php if (empty($temasAula)): ?>
    <div class="ple-empty-state" style="margin-top: 4rem; font-style: normal;">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"
            stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
        </svg>
        <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">Aquí podrás asignar trabajos</h3>
        <p style="margin: 0; color: #64748b; font-size: 0.95rem;">Puedes añadir temas, actividades y material de
            apoyo para tus alumnos.</p>
    </div>
    <?php else: ?>
    <?php foreach ($temasAula as $tema): ?>
    <?php
    $idTemaActual    = (int) $tema['id_tema'];
    $actividades     = isset($pdo) ? Actividad::obtenerPorTema($pdo, $idTemaActual) : [];
    $sumaPonderacion = 0.0;
    foreach ($actividades as $actItem) {
        $sumaPonderacion += (float) ($actItem['valor_porcentaje'] ?? $actItem['ponderacion'] ?? 0);
    }

    $listaInactivasTema   = $tareasInactivasPorTema[$idTemaActual] ?? [];
    $tareasInactivasCount = count($listaInactivasTema);
    ?>
    <details class="ple-tema-card ple-details-unidad">
        <!-- Cabecera del Tema como <summary> (Divulgación Progresiva: inicia colapsado) -->
        <summary class="ple-tema-header ple-summary-unidad">
            <div class="unidad-header-top">
                <div class="ple-unidad-titulo-wrap">
                    <svg class="ple-unidad-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                        stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                    <h3 title="<?= htmlspecialchars($tema['titulo'] ?? 'Sin título', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tema['titulo'] ?? 'Sin título', ENT_QUOTES, 'UTF-8') ?></h3>
                </div>

                <div class="ple-tema-header-acciones">
                    <?php if ($tareasInactivasCount > 0): ?>
                    <button type="button" class="ple-btn-subtle" data-action="ver-tareas-inactivas"
                        data-id-tema="<?= $idTemaActual ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <path
                                d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24">
                            </path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                        Tareas desactivadas (<?= $tareasInactivasCount ?>)
                    </button>
                    <?php endif; ?>

                    <button type="button" class="ple-btn-aula ple-btn-submit btn-crear-tarea desktop-only"
                        data-id-tema="<?= $idTemaActual ?>"
                        data-ponderacion-actual="<?= $sumaPonderacion ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Crear tarea
                    </button>

                    <!-- Menú Contextual (Kebab Menu) de la Unidad -->
                    <div class="ple-kebab-container">
                        <button type="button" class="ple-kebab-btn"
                            aria-label="Opciones de la unidad">&#8942;</button>
                        <ul class="ple-kebab-dropdown" role="menu">
                            <li class="mobile-only" role="none">
                                <button type="button" class="ple-kebab-item btn-crear-tarea" role="menuitem"
                                    data-id-tema="<?= $idTemaActual ?>"
                                    data-ponderacion-actual="<?= $sumaPonderacion ?>">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <line x1="12" y1="5" x2="12" y2="19"></line>
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                    </svg>
                                    Crear tarea
                                </button>
                            </li>

                            <li role="none">
                                <button type="button" class="ple-kebab-item btn-editar-tema" role="menuitem"
                                    data-id="<?= $idTemaActual ?>"
                                    data-titulo="<?= htmlspecialchars($tema['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    data-descripcion="<?= htmlspecialchars((string) ($tema['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    data-orden="<?= (int) ($tema['orden'] ?? 1) ?>">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                    Editar
                                </button>
                            </li>

                            <li role="none">
                                <button type="button"
                                    class="ple-kebab-item btn-eliminar-tema btn-eliminar-elemento" role="menuitem"
                                    data-id="<?= $idTemaActual ?>" data-tipo="tema" style="color: #b45309;">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                        stroke="#d97706" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path
                                            d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24">
                                        </path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                    Desactivar
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <?php if (!empty($tema['descripcion'])): ?>
            <p class="ple-tema-descripcion" title="<?= htmlspecialchars((string) $tema['descripcion'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars((string) $tema['descripcion'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <?php endif; ?>
        </summary>

        <!-- Listado Dinámico de Actividades (Tareas) del Tema -->
        <?php if (empty($actividades)): ?>
        <div class="tema-vacio">
            No hay tareas asignadas en este tema aún. Haz clic en + Crear tarea para agregar
            una actividad.
        </div>
        <?php else: ?>
        <?php foreach ($actividades as $actividad): ?>
        <?php
        $idActividadActual = (int) $actividad['id_actividad'];
        $materiales        = isset($pdo) ? Material::obtenerPorActividad($pdo, $idActividadActual) : [];
        $entregasActividad = isset($pdo) ? Entrega::obtenerPorActividad($pdo, $idActividadActual) : [];
        $totalEntregas     = count($entregasActividad);
        $ponderacionPropia = (float) ($actividad['valor_porcentaje'] ?? $actividad['ponderacion'] ?? 0);
        ?>
        <!-- Fila de Tarea (Grid 3fr Izquierda | 2fr Derecha) -->
        <div class="ple-tarea-row">
            <!-- Columna Izquierda (3/5): Información de la Tarea y Kebab Menu &#8942; -->
            <div class="ple-tarea-info">
                <div class="ple-tarea-header-top">
                    <h3 class="ple-tarea-titulo" title="<?= htmlspecialchars($actividad['titulo'] ?? 'Sin título', ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($actividad['titulo'] ?? 'Sin título', ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <!-- Menú Contextual (Kebab Menu) de la Tarea -->
                    <div class="ple-kebab-container">
                        <button type="button" class="ple-kebab-btn"
                            aria-label="Opciones de la tarea">&#8942;</button>
                        <div class="ple-kebab-dropdown" role="menu">
                            <button type="button" class="ple-kebab-item btn-editar-tarea" role="menuitem"
                                data-id="<?= $idActividadActual ?>"
                                data-titulo="<?= htmlspecialchars($actividad['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                data-descripcion="<?= htmlspecialchars((string) ($actividad['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-fecha-limite="<?= htmlspecialchars(substr(str_replace(' ', 'T', (string) ($actividad['fecha_limite'] ?? '')), 0, 16), ENT_QUOTES, 'UTF-8') ?>"
                                data-ponderacion="<?= number_format($ponderacionPropia, 0) ?>"
                                data-ponderacion-propia="<?= $ponderacionPropia ?>"
                                data-ponderacion-total="<?= $sumaPonderacion ?>"
                                data-permite-tardia="<?= (int) ($actividad['permite_entrega_tardia'] ?? 0) ?>">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                                Editar
                            </button>

                            <button type="button"
                                class="ple-kebab-item btn-eliminar-tarea btn-eliminar-elemento" role="menuitem"
                                data-id="<?= $idActividadActual ?>" data-tipo="actividad"
                                style="color: #b45309;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#d97706"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24">
                                    </path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                                Desactivar
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (!empty($actividad['descripcion'])): ?>
                <p class="ple-tarea-instrucciones" title="<?= htmlspecialchars((string) $actividad['descripcion'], ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars((string) $actividad['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                </p>
                <?php endif; ?>
                <div class="ple-tarea-metricas">
                    <span class="ple-metrica-item">
                        Valor:
                        <strong><?= number_format((float) ($actividad['valor_porcentaje'] ?? 0), 0) ?>%</strong>
                    </span>
                    <span class="ple-metrica-item">
                        Entregas: <strong><?= $totalEntregas ?> / <?= $totalAlumnosGrupo ?></strong> alumnos
                    </span>
                </div>
            </div>

            <!-- Columna Derecha (2/5): Gestión de Material Didáctico -->
            <div class="ple-tarea-materiales">
                <?php if (empty($materiales)): ?>
                <p class="ple-sin-material">
                    Sin material didáctico adjunto.
                </p>
                <?php else: ?>
                <?php foreach ($materiales as $material): ?>
                <?php
                $extRaw = strtolower(trim((string) ($material['tipo_archivo'] ?? pathinfo((string) $material['nombre_archivo'], PATHINFO_EXTENSION))));
                $esPdf  = ($extRaw === 'pdf');
                $claseIcono = $esPdf ? 'ple-icono-pdf' : 'ple-icono-word';
                $etiquetaTipo = match ($extRaw) {
                    'pdf'          => 'PDF',
                    'doc', 'docx'  => 'Documento Word',
                    'ppt', 'pptx'  => 'Presentación PPT',
                    'xls', 'xlsx'  => 'Hoja de Cálculo',
                    default        => strtoupper($extRaw !== '' ? $extRaw : 'ARCHIVO'),
                };
                ?>
                <div class="ple-material-item">
                    <div class="ple-material-icono <?= $claseIcono ?>" aria-hidden="true">
                        <?php if ($esPdf): ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                        <?php else: ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="12" y1="18" x2="12" y2="12"></line>
                            <line x1="9" y1="15" x2="15" y2="15"></line>
                        </svg>
                        <?php endif; ?>
                    </div>
                    <div class="ple-material-info">
                        <p class="ple-material-nombre"
                            title="<?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <p class="ple-material-tipo">
                            <?= htmlspecialchars($etiquetaTipo, ENT_QUOTES, 'UTF-8') ?>
                            <?php if (!empty($material['comentario'])): ?>
                            &bull; <span
                                title="<?= htmlspecialchars((string) $material['comentario'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $material['comentario'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <!-- Menú Contextual (Kebab Menu) del Material -->
                    <?php
                    $rutaDbMat   = trim((string) ($material['ruta'] ?? ''));
                    $rutaMatAttr = '';
                    if ($rutaDbMat !== '' && $rutaDbMat !== 'null') {
                        $rutaNormMat = preg_replace('#^(\.\./)+#', '', ltrim($rutaDbMat, '/'));
                        if ($rutaNormMat !== '') {
                            $rutaMatAttr = '../../' . $rutaNormMat;
                        }
                    }
                    ?>
                    <div class="ple-kebab-container" style="margin-left: auto;">
                        <button type="button" class="ple-kebab-btn"
                            aria-label="Opciones del material">&#8942;</button>
                        <div class="ple-kebab-dropdown" role="menu">
                            <button type="button" class="ple-kebab-item btn-editar-material" role="menuitem"
                                data-material-id="<?= (int) $material['id_material'] ?>"
                                data-nombre="<?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>"
                                data-comentario="<?= htmlspecialchars((string) ($material['comentario'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-archivo-ruta="<?= htmlspecialchars($rutaMatAttr, ENT_QUOTES, 'UTF-8') ?>">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                                Editar
                            </button>

                            <button type="button" class="ple-kebab-item danger btn-eliminar-elemento" role="menuitem"
                                data-material-id="<?= (int) $material['id_material'] ?>"
                                data-id="<?= (int) $material['id_material'] ?>" data-tipo="material">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                    <path d="M10 11v6"></path>
                                    <path d="M14 11v6"></path>
                                </svg>
                                Eliminar
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>

                <!-- Botón Subir Material -->
                <div class="ple-material-acciones">
                    <button type="button" class="ple-btn-subir-sm btn-subir-material"
                        data-id-actividad="<?= $idActividadActual ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Subir material
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </details>
    <?php endforeach; ?>
    <?php endif; ?>
</section>
