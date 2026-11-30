<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/partials/modals_aula.php
 *
 * Responsabilidad: Contener todos los Modales del Aula Virtual (`aula.php`).
 *
 * @var array  $temariosClonables
 * @var array  $titulosActuales
 * @var string $nivelCursoActual
 * @var array  $temasDesactivados
 * @var array  $tareasInactivasPorTema
 */

$temariosClonables      = $temariosClonables ?? [];
$titulosActuales        = $titulosActuales ?? [];
$nivelCursoActual       = isset($nivelCursoActual) ? (string) $nivelCursoActual : '';
$temasDesactivados      = $temasDesactivados ?? [];
$tareasInactivasPorTema = $tareasInactivasPorTema ?? [];
?>
<!-- Modal 1: Crear Nuevo Tema (Orden autoincrementado dinámicamente en backend) -->
<div class="ple-modal-overlay" id="modalTema">
    <div class="ple-modal">
        <h3 class="ple-modal-title">Crear nuevo tema</h3>
        <form id="formCrearTema" action="../../ple_backend/controladores/TemaControlador.php" method="POST"
            novalidate data-validar-ple>
            <div class="ple-form-group">
                <label for="titulo">Título del tema <span class="ple-required">*</span></label>
                <input type="text" id="titulo" name="titulo" maxlength="150" data-validar="requerido"
                    class="ple-input" placeholder="Ej. Unidad 1: Simple Present &amp; Routines">
                <div class="ple-error-msg"></div>
            </div>

            <div class="ple-form-group">
                <label for="descripcion">Descripción del tema</label>
                <textarea id="descripcion" name="descripcion" rows="3" class="ple-input ple-textarea"
                    placeholder="Describe brevemente los objetivos o el alcance de esta unidad..."></textarea>
            </div>

            <div class="ple-modal-actions">
                <button type="button" id="btnCerrarModal" class="ple-btn-secondary">Cancelar</button>
                <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Tema</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Crear Nueva Tarea (Validación Inline global con novalidate) -->
<div class="ple-modal-overlay" id="modalTarea">
    <div class="ple-modal">
        <h3 class="ple-modal-title">Crear nueva tarea</h3>
        <form id="formCrearTarea" action="../../ple_backend/controladores/ActividadControlador.php" method="POST"
            novalidate data-validar-ple>
            <div class="ple-form-group">
                <label for="titulo_tarea">Título de la tarea <span class="ple-required">*</span></label>
                <input type="text" id="titulo_tarea" name="titulo" maxlength="150" data-validar="requerido"
                    class="ple-input" placeholder="Ej. Actividad 1: Redacción de Rutina Diaria">
                <div class="ple-error-msg" id="error-titulo-tarea"></div>
            </div>

            <div class="ple-form-group">
                <label for="descripcion_tarea">Instrucciones / Descripción <span
                        class="ple-required">*</span></label>
                <textarea id="descripcion_tarea" name="descripcion" rows="3" data-validar="requerido"
                    class="ple-input ple-textarea"
                    placeholder="Detalla las instrucciones para los alumnos..."></textarea>
                <div class="ple-error-msg" id="error-descripcion-tarea"></div>
            </div>

            <div class="ple-form-row-2col">
                <div class="ple-form-group">
                    <label for="fecha_limite">Fecha límite <span class="ple-required">*</span></label>
                    <input type="text" id="fecha_limite" name="fecha_limite" data-validar="requerido"
                        class="ple-input" placeholder="Selecciona fecha y hora..." autocomplete="off">
                    <div class="ple-error-msg" id="error-fecha-tarea"></div>
                </div>

                <div class="ple-form-group">
                    <label for="ponderacion">Ponderación (%) <span class="ple-required">*</span></label>
                    <div id="infoPonderacionTarea"
                        style="font-size: 0.8rem; color: var(--ple-primary, #087A3D); font-weight: 600; margin-bottom: 0.35rem;">
                        Ponderación actual: 0% (Disponible: 100%)
                    </div>
                    <input type="number" id="ponderacion" name="ponderacion" min="1" max="100" step="1" value="15"
                        data-validar="requerido" class="ple-input">
                    <div class="ple-error-msg" id="error-ponderacion-tarea"></div>
                </div>
            </div>

            <div class="ple-form-group" style="margin-bottom: 1rem;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 500; color: var(--ple-text-main, #334155);">
                    <input type="checkbox" id="permite_entrega_tardia" name="permite_entrega_tardia" value="1"
                        style="width: 16px; height: 16px; accent-color: var(--ple-primary, #087A3D);">
                    Permitir entregas fuera de tiempo
                </label>
            </div>

            <div class="ple-modal-actions">
                <button type="button" id="btnCerrarModalTarea" class="ple-btn-secondary">Cancelar</button>
                <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Tarea</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: Subir Material Didáctico (Subida Masiva / Bulk Upload) -->
<div class="ple-modal-overlay" id="modalMaterial">
    <div class="ple-modal">
        <h3 class="ple-modal-title">Subir Material Didáctico</h3>
        <form id="formSubirMaterial" action="../../ple_backend/controladores/MaterialControlador.php" method="POST"
            enctype="multipart/form-data" novalidate data-validar-ple>
            <div class="ple-form-group">
                <span style="font-size: 0.9rem; font-weight: 500; color: #334155;">
                    Archivos del recurso (PDF, PPTX, DOCX, XLSX, ZIP) <span class="ple-required">*</span>
                </span>
                <label for="archivo_material" class="ple-file-dropzone">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--ple-primary, #087A3D)" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <span id="labelTextoArchivosMaterial">Seleccionar archivos de apoyo</span>
                    <input type="file" id="archivo_material" name="archivos_material[]" multiple
                        accept=".pdf,.pptx,.ppt,.docx,.doc,.xlsx,.xls,.zip" data-validar="requerido"
                        class="ple-file-input">
                </label>
                <div class="ple-error-msg"></div>
            </div>

            <div class="ple-modal-actions">
                <button type="button" id="btnCerrarModalMaterial" class="ple-btn-secondary">Cancelar</button>
                <button type="submit" class="ple-btn-aula ple-btn-submit">Subir Material</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 4: Edición de Tema -->
<div class="ple-modal-overlay" id="modalEditarTema">
    <div class="ple-modal">
        <h3 class="ple-modal-title">Editar tema</h3>
        <form id="formEditarTema" action="../../ple_backend/controladores/TemaControlador.php" method="POST"
            novalidate data-validar-ple>
            <div class="ple-form-group">
                <label for="edit_orden_tema">Orden de la unidad <span class="ple-required">*</span></label>
                <input type="number" id="edit_orden_tema" name="orden" min="1" step="1" value="1"
                    data-validar="requerido" class="ple-input ple-input-number">
                <div class="ple-error-msg"></div>
            </div>

            <div class="ple-form-group">
                <label for="edit_titulo_tema">Título del tema <span class="ple-required">*</span></label>
                <input type="text" id="edit_titulo_tema" name="titulo" maxlength="150" data-validar="requerido"
                    class="ple-input" placeholder="Ej. Unidad 1: Simple Present &amp; Routines">
                <div class="ple-error-msg"></div>
            </div>

            <div class="ple-form-group">
                <label for="edit_descripcion_tema">Descripción del tema</label>
                <textarea id="edit_descripcion_tema" name="descripcion" rows="3" class="ple-input ple-textarea"
                    placeholder="Describe brevemente los objetivos o el alcance de esta unidad..."></textarea>
            </div>

            <div class="ple-modal-actions">
                <button type="button" id="btnCerrarModalEditarTema" class="ple-btn-secondary">Cancelar</button>
                <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 5: Edición de Tarea (Validación Inline global con novalidate) -->
<div class="ple-modal-overlay" id="modalEditarTarea">
    <div class="ple-modal">
        <h3 class="ple-modal-title">Editar tarea</h3>
        <form id="formEditarTarea" action="../../ple_backend/controladores/ActividadControlador.php" method="POST"
            novalidate data-validar-ple>
            <div class="ple-form-group">
                <label for="edit_titulo_tarea">Título de la tarea <span class="ple-required">*</span></label>
                <input type="text" id="edit_titulo_tarea" name="titulo" maxlength="150" data-validar="requerido"
                    class="ple-input" placeholder="Ej. Actividad 1: Redacción de Rutina Diaria">
                <div class="ple-error-msg" id="error-edit-titulo-tarea"></div>
            </div>

            <div class="ple-form-group">
                <label for="edit_descripcion_tarea">Instrucciones / Descripción <span
                        class="ple-required">*</span></label>
                <textarea id="edit_descripcion_tarea" name="descripcion" rows="3" data-validar="requerido"
                    class="ple-input ple-textarea"
                    placeholder="Detalla las instrucciones para los alumnos..."></textarea>
                <div class="ple-error-msg" id="error-edit-descripcion-tarea"></div>
            </div>

            <div class="ple-form-row-2col">
                <div class="ple-form-group">
                    <label for="edit_fecha_limite">Fecha límite <span class="ple-required">*</span></label>
                    <input type="text" id="edit_fecha_limite" name="fecha_limite" data-validar="requerido"
                        class="ple-input" placeholder="Selecciona fecha y hora..." autocomplete="off">
                    <div class="ple-error-msg" id="error-edit-fecha-tarea"></div>
                </div>

                <div class="ple-form-group">
                    <label for="edit_ponderacion">Ponderación (%) <span class="ple-required">*</span></label>
                    <div id="infoEditPonderacionTarea"
                        style="font-size: 0.8rem; color: var(--ple-primary, #087A3D); font-weight: 600; margin-bottom: 0.35rem;">
                        Ponderación actual de la unidad: 0% (Disponible para esta tarea: 100%)
                    </div>
                    <input type="number" id="edit_ponderacion" name="ponderacion" min="1" max="100" step="1"
                        value="15" data-validar="requerido" class="ple-input">
                    <div class="ple-error-msg" id="error-edit-ponderacion-tarea"></div>
                </div>
            </div>

            <div class="ple-form-group" style="margin-bottom: 1rem;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 500; color: var(--ple-text-main, #334155);">
                    <input type="checkbox" id="edit_permite_entrega_tardia" name="permite_entrega_tardia" value="1"
                        style="width: 16px; height: 16px; accent-color: var(--ple-primary, #087A3D);">
                    Permitir entregas fuera de tiempo
                </label>
            </div>

            <div class="ple-modal-actions">
                <button type="button" id="btnCerrarModalEditarTarea" class="ple-btn-secondary">Cancelar</button>
                <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 6: Confirmación de Eliminación Lógica (RF4-4) -->
<div class="ple-modal-overlay" id="modalConfirmarEliminar">
    <div class="ple-modal">
        <div class="ple-modal-warning-box">
            <div class="ple-modal-warning-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path
                        d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z">
                    </path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
            <h3 class="ple-modal-title" style="margin-bottom: 0.5rem;">Confirmar desactivación</h3>
            <p style="margin: 0; color: #475569; font-size: 0.95rem; line-height: 1.5;">
                ¿Estás seguro de que deseas desactivar este elemento?
            </p>
        </div>

        <form id="formConfirmarEliminar" action="#" method="POST">
            <div class="ple-modal-actions" style="justify-content: center;">
                <button type="button" id="btnCancelarEliminar" class="ple-btn-secondary">Cancelar</button>
                <button type="submit" class="ple-btn-danger">Confirmar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Editar Material Didáctico (RF5: Vista Dividida / Split View) -->
<div class="ple-modal-overlay" id="modalEditarMaterial">
    <div class="ple-modal ple-modal-calificar">
        <h3 class="ple-modal-title">Editar material didáctico</h3>

        <div class="ple-calificar-layout ple-modal-split">
            <!-- Columna Izquierda (.ple-modal-left): Previsualizador iframe o Tarjeta de Descarga -->
            <div class="ple-calificar-visor ple-modal-left">
                <iframe id="iframePreviewMaterial" class="ple-preview-iframe"
                    title="Previsualización del material didáctico" src="about:blank"
                    style="display: none;"></iframe>

                <div id="boxDescargaMaterial" class="ple-preview-descarga-box" style="display: none;">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="var(--ple-primary, #087A3D)" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <p id="msgDescargaMaterial"
                        style="margin: 0; color: #334155; font-size: 0.92rem; font-weight: 600;">
                        Formato de descarga directa (no previsualizable en navegador)
                    </p>
                    <a id="btnDescargarArchivoMaterial" href="#" download class="ple-btn-aula">
                        Descargar material actual
                    </a>
                </div>
            </div>

            <!-- Columna Derecha (.ple-modal-right): Formulario de Metadatos -->
            <div class="ple-modal-right">
                <form id="formEditarMaterial" action="../../ple_backend/controladores/MaterialControlador.php"
                    method="POST" novalidate data-validar-ple>
                    <div class="ple-form-group">
                        <label for="edit_nombre_material">Nombre o título del material <span
                                class="ple-required">*</span></label>
                        <input type="text" id="edit_nombre_material" name="nombre_material" maxlength="150"
                            data-validar="requerido" class="ple-input"
                            placeholder="Ej. Guía de estudio Gramática Unidad 1">
                        <div class="ple-error-msg"></div>
                    </div>

                    <div class="ple-form-group">
                        <label for="edit_comentario_material">Comentario u observaciones (opcional)</label>
                        <textarea id="edit_comentario_material" name="comentario" rows="5"
                            class="ple-input ple-textarea"
                            placeholder="Instrucciones breves o notas sobre este recurso..."></textarea>
                    </div>

                    <div class="ple-modal-actions">
                        <button type="button" id="btnCerrarModalEditarMaterial"
                            class="ple-btn-secondary">Cancelar</button>
                        <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal 7: Clonar Temario conectado a BD y TemaControlador (RF4-8) -->
<div class="ple-modal-overlay" id="modalClonarTemario">
    <div class="ple-modal">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3 class="ple-modal-title" style="margin: 0;">Clonar Temario</h3>
        </div>

        <?php if (!empty($temariosClonables)): ?>
        <!-- ESTADO A: Con Datos Reales de BD (Lista de temas previos con checkboxes) -->
        <div id="clonarEstadoDatos">
            <p style="margin: 0 0 0.75rem 0; color: #475569; font-size: 0.9rem;">
                Selecciona las unidades de otros grupos del nivel
                <strong><?= htmlspecialchars($nivelCursoActual, ENT_QUOTES, 'UTF-8') ?></strong> que deseas importar
                a este curso:
            </p>

            <form id="formClonarTemario" action="../../ple_backend/controladores/TemaControlador.php?accion=clonar"
                method="POST">
                <div class="ple-clonar-lista">
                    <?php foreach ($temariosClonables as $temaClon): ?>
                    <?php
                    $idTemaClon        = (int) ($temaClon['tema_id'] ?? 0);
                    $tituloClon        = (string) ($temaClon['titulo'] ?? 'Sin título');
                    $grupoOrigenRaw    = trim((string) ($temaClon['nombre_grupo'] ?? 'Grupo previo'));
                    $grupoOrigen       = (stripos($grupoOrigenRaw, 'grupo') === 0)
                        ? $grupoOrigenRaw
                        : ('Grupo ' . $grupoOrigenRaw);
                    $periodoOrigen     = (string) ($temaClon['nombre_periodo'] ?? 'Periodo previo');
                    $totalActOrigen    = (int) ($temaClon['total_actividades'] ?? 0);
                    $tituloNormalizado = mb_strtolower(trim($tituloClon), 'UTF-8');
                    $yaExisteEnCurso   = in_array($tituloNormalizado, $titulosActuales, true);
                    $estiloItemClonar  = $yaExisteEnCurso ? 'opacity: 0.6; cursor: not-allowed;' : '';
                    ?>
                    <label class="ple-clonar-item" style="<?= $estiloItemClonar ?>">
                        <?php if ($yaExisteEnCurso): ?>
                        <input type="checkbox" name="temas_clonar[]" value="<?= $idTemaClon ?>" disabled>
                        <?php else: ?>
                        <input type="checkbox" name="temas_clonar[]" value="<?= $idTemaClon ?>" checked>
                        <?php endif; ?>
                        <div class="ple-clonar-item-texto">
                            <span class="ple-clonar-item-titulo"
                                style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <?= htmlspecialchars($tituloClon, ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($yaExisteEnCurso): ?>
                                <span class="ple-badge ple-badge-disabled">Ya existe en este curso</span>
                                <?php endif; ?>
                            </span>
                            <span class="ple-clonar-item-sub">
                                <?= htmlspecialchars($grupoOrigen, ENT_QUOTES, 'UTF-8') ?>
                                (<?= htmlspecialchars($periodoOrigen, ENT_QUOTES, 'UTF-8') ?>) &bull;
                                <?= $totalActOrigen ?>
                                <?= $totalActOrigen === 1 ? 'actividad registrada' : 'actividades registradas' ?>
                            </span>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <div class="ple-modal-actions">
                    <button type="button" class="ple-btn-secondary btn-cerrar-clonar">Cancelar</button>
                    <button type="submit" class="ple-btn-aula ple-btn-submit">Clonar Selección</button>
                </div>
            </form>
        </div>
        <?php else: ?>
        <!-- ESTADO B: Vacío (Sin temarios previos en este nivel) -->
        <div id="clonarEstadoVacio">
            <div class="ple-modal-warning-box">
                <div class="ple-modal-warning-icon amber" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <p style="margin: 0; color: #334155; font-size: 0.95rem; font-weight: 500;">
                    No tienes temarios previos en este nivel para clonar
                </p>
            </div>

            <div class="ple-modal-actions" style="justify-content: center;">
                <button type="button" class="ple-btn-secondary btn-cerrar-clonar">Cerrar</button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal 7.1: Recuperación de Temas Desactivados (Papelera / Archivo) -->
<div class="ple-modal-overlay" id="modalTemasDesactivados">
    <div class="ple-modal">
        <h3 class="ple-modal-title">Temas desactivados</h3>

        <?php if (!empty($temasDesactivados)): ?>
        <p style="margin: 0 0 0.85rem 0; color: #475569; font-size: 0.9rem;">
            Selecciona un tema para restaurarlo al trabajo de clase junto con sus actividades, materiales y calificaciones:
        </p>
        <div class="ple-clonar-lista">
            <?php foreach ($temasDesactivados as $temaDes): ?>
            <?php
            $totalActTemaDes = (int) ($temaDes['total_actividades'] ?? 0);
            $totalEntTemaDes = (int) ($temaDes['total_entregas'] ?? 0);
            ?>
            <div class="ple-clonar-item"
                style="justify-content: space-between; align-items: center; cursor: default;">
                <div class="ple-clonar-item-texto">
                    <span class="ple-clonar-item-titulo">
                        <?= htmlspecialchars((string) ($temaDes['titulo'] ?? 'Sin título'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="ple-clonar-item-sub">
                        <?= $totalActTemaDes ?> <?= $totalActTemaDes === 1 ? 'actividad' : 'actividades' ?>
                        &bull; <?= $totalEntTemaDes ?> <?= $totalEntTemaDes === 1 ? 'entrega conservada' : 'entregas conservadas' ?>
                        <?php if (!empty($temaDes['descripcion'])): ?>
                        &bull; <?= htmlspecialchars((string) $temaDes['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                    </span>
                </div>
                <form
                    action="../../ple_backend/controladores/TemaControlador.php?accion=reactivar&id_tema=<?= (int) $temaDes['tema_id'] ?>"
                    method="POST" style="margin: 0; flex-shrink: 0;">
                    <button type="submit" class="ple-btn-aula" style="padding: 0.4rem 0.85rem; font-size: 0.82rem;">
                        Reactivar
                    </button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="ple-modal-warning-box">
            <p style="margin: 0; color: #64748b; font-size: 0.95rem;">
                No hay temas desactivados en este curso actualmente.
            </p>
        </div>
        <?php endif; ?>

        <div class="ple-modal-actions" style="justify-content: flex-end; margin-top: 1.25rem;">
            <button type="button" id="btnCerrarTemasDesactivados" class="ple-btn-secondary">Cerrar</button>
        </div>
    </div>
</div>

<!-- Modal 7.2: Recuperación de Tareas Desactivadas por Unidad -->
<div class="ple-modal-overlay" id="modalTareasDesactivadas">
    <div class="ple-modal">
        <h3 class="ple-modal-title">Tareas desactivadas de la unidad</h3>
        <p style="margin: 0 0 0.85rem 0; color: #475569; font-size: 0.9rem;">
            Selecciona una tarea para restaurarla dentro de esta unidad junto con sus materiales, entregas y calificaciones:
        </p>

        <?php foreach ($tareasInactivasPorTema as $idTemaGrupo => $listaTareasInactivas): ?>
        <?php if (empty($listaTareasInactivas)) continue; ?>
        <div class="ple-clonar-lista ple-lista-tareas-inactivas-unidad" data-tema-id="<?= (int) $idTemaGrupo ?>"
            style="display: none;">
            <?php foreach ($listaTareasInactivas as $tareaInactiva): ?>
            <?php $totalEntTareaInact = (int) ($tareaInactiva['total_entregas'] ?? 0); ?>
            <div class="ple-clonar-item"
                style="justify-content: space-between; align-items: center; cursor: default;">
                <div class="ple-clonar-item-texto">
                    <span class="ple-clonar-item-titulo">
                        <?= htmlspecialchars((string) ($tareaInactiva['titulo'] ?? 'Sin título'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="ple-clonar-item-sub">
                        Ponderación: <?= number_format((float) ($tareaInactiva['ponderacion'] ?? 0), 0) ?>%
                        &bull; <?= $totalEntTareaInact ?> <?= $totalEntTareaInact === 1 ? 'entrega conservada' : 'entregas conservadas' ?>
                        <?php if (!empty($tareaInactiva['descripcion'])): ?>
                        &bull; <?= htmlspecialchars((string) $tareaInactiva['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                    </span>
                </div>
                <form
                    action="../../ple_backend/controladores/ActividadControlador.php?accion=reactivar&id_actividad=<?= (int) $tareaInactiva['actividad_id'] ?>"
                    method="POST" style="margin: 0; flex-shrink: 0;">
                    <button type="submit" class="ple-btn-aula" style="padding: 0.4rem 0.85rem; font-size: 0.82rem;">
                        Reactivar
                    </button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <div class="ple-modal-actions" style="justify-content: flex-end; margin-top: 1.25rem;">
            <button type="button" id="btnCerrarTareasDesactivadas" class="ple-btn-secondary">Cerrar</button>
        </div>
    </div>
</div>

<!-- Modal 8: Revisión y Calificación de Entrega (Cero inputs ocultos) -->
<div class="ple-modal-overlay" id="modalCalificar">
    <div class="ple-modal ple-modal-calificar">
        <h3 class="ple-modal-title" id="calificarTituloActividad">Revisar Entrega</h3>
        <div class="ple-calificar-meta">
            <span>Alumno: <strong id="calificarNombreAlumno">&mdash;</strong></span>
            <span id="calificarBadgeEstado" class="ple-badge-entrega en-tiempo">En tiempo</span>
        </div>

        <div class="ple-calificar-layout">
            <!-- Columna Izquierda: Previsualizador iframe o Botón de descarga si es ZIP -->
            <div class="ple-calificar-visor">
                <iframe id="iframePreviewEntrega" class="ple-preview-iframe"
                    title="Previsualización de archivo entregado" src="about:blank" style="display: none;"></iframe>

                <div id="boxDescargaEntrega" class="ple-preview-descarga-box" style="display: none;">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="var(--ple-primary, #087A3D)" stroke-width="1.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <p id="msgDescargaEntrega"
                        style="margin: 0; color: #334155; font-size: 0.92rem; font-weight: 600;">
                        Archivo comprimido (ZIP) o formato de descarga directa
                    </p>
                    <a id="btnDescargarArchivoEntrega" href="#" download class="ple-btn-aula">
                        Descargar archivo del alumno
                    </a>
                </div>
            </div>

            <!-- Columna Derecha: Mini-formulario de Calificación (Sin inputs ocultos de IDs) -->
            <form id="formCalificarEntrega" action="#" method="POST" novalidate data-validar-ple>
                <div class="ple-form-group">
                    <label for="nota_calificacion">Calificación (Base 100) <span
                            class="ple-required">*</span></label>
                    <input type="number" id="nota_calificacion" name="nota" min="0" max="100" step="1"
                        data-validar="requerido" class="ple-input" placeholder="Ej. 95">
                    <div class="ple-error-msg"></div>
                </div>

                <div class="ple-form-group">
                    <label for="comentario_calificacion">Retroalimentación / Comentarios</label>
                    <textarea id="comentario_calificacion" name="comentario" rows="5" class="ple-input ple-textarea"
                        placeholder="Escribe observaciones o sugerencias de mejora para el alumno..."></textarea>
                </div>

                <div class="ple-modal-actions">
                    <button type="button" id="btnCerrarModalCalificar" class="ple-btn-secondary">Cancelar</button>
                    <button type="submit" class="ple-btn-aula ple-btn-submit">Asentar Calificación</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 9: Otorgar Prórroga por Lote / Individual (#modalExtenderTiempo) -->
<div class="ple-modal-overlay" id="modalExtenderTiempo">
    <div class="ple-modal">
        <h3 class="ple-modal-title">Otorgar prórroga de entrega</h3>
        <div class="ple-extender-info-box" style="margin: -0.75rem 0 1.25rem 0; font-size: 0.9rem; color: #475569; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 1rem;">
            <div>Tarea: <strong id="extenderTituloTarea" style="color: #0f172a;">&mdash;</strong></div>
            <div style="margin-top: 0.25rem;">
                Seleccionados: <strong id="extenderNombreAlumno" style="color: var(--ple-primary, #087A3D);">&mdash;</strong>
            </div>
            <div id="extenderResumenAlumnos" style="font-size: 0.8rem; color: #64748b; margin-top: 0.35rem; max-height: 75px; overflow-y: auto;"></div>
        </div>
        <form id="formExtenderTiempo" action="../../ple_backend/controladores/EntregaControlador.php?accion=otorgar_prorroga_lote" method="POST"
            novalidate data-validar-ple>
            <div id="contenedorMatriculasLote" style="display: none;"></div>

            <div class="ple-form-group">
                <label for="nueva_fecha_limite">Nueva fecha y hora límite <span class="ple-required">*</span></label>
                <input type="text" id="nueva_fecha_limite" name="nueva_fecha_limite"
                    data-validar="requerido" class="ple-input" placeholder="Selecciona nueva fecha y hora..." autocomplete="off">
                <div class="ple-error-msg"></div>
            </div>

            <div class="ple-modal-actions">
                <button type="button" id="btnCerrarModalExtender" class="ple-btn-secondary">Cancelar</button>
                <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Prórroga</button>
            </div>
        </form>
    </div>
</div>
