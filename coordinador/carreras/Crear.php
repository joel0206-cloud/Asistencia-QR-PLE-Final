<?php
/**
 * ASISTENCIA QR - Módulo de Carreras y Grupos Académicos
 * Archivo: Crear.php
 * Responsabilidad: Controlador de procesamiento POST para creación de carreras y grupos académicos, y vistas modales accesibles.
 */

declare(strict_types=1);

// Si se recibe petición POST directa a Crear.php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_once __DIR__ . '/../../includes/auth_coordinador.php';
    require_once __DIR__ . '/../../config/conexion.php';
    require_once __DIR__ . '/CrudCarreras.php';
    require_once __DIR__ . '/../../includes/notificaciones.php';

    $tab = trim((string) ($_POST['tab_retorno'] ?? 'carreras'));
    $paramsRetorno = [];
    if ($tab === 'grupos') {
        $paramsRetorno['tab'] = 'grupos';
    }

    $busq = trim((string) ($_POST['busqueda_actual'] ?? ''));
    $est = trim((string) ($_POST['estado_actual'] ?? ''));

    if ($busq !== '') {
        $paramsRetorno['busqueda'] = $busq;
    }
    if (in_array($est, ['Activo', 'Inactivo'], true)) {
        $paramsRetorno['estado'] = $est;
    }

    $urlRetorno = 'Index.php' . (!empty($paramsRetorno) ? '?' . http_build_query($paramsRetorno) : '');

    /** @var PDO $pdo */
    if (isset($_POST['accion_alta_grupo_academico'])) {
        $resAlta = procesarAltaGrupoAcademico($pdo);
        if ($resAlta['exito']) {
            notificarCreacionExitosa('el grupo académico institucional', (string) $resAlta['codigo']);
        } else {
            notificarError($resAlta['mensaje']);
        }
        $urlRetorno = 'Index.php?tab=grupos';
    } else {
        $resAlta = procesarAltaCarrera($pdo);
        if ($resAlta['exito']) {
            notificarCreacionExitosa('la carrera', $resAlta['nombre'] !== '' ? $resAlta['nombre'] : 'Carrera');
        } else {
            notificarError($resAlta['mensaje']);
        }
    }

    redirigirPRG($urlRetorno);
}

// Si se accede directamente vía GET a este archivo en el navegador
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../../includes/notificaciones.php';
    redirigirPRG('Index.php');
}

// Fallback de variable requerida para renderizar la vista modal
if (!isset($csrfToken)) {
    require_once __DIR__ . '/CrudCarreras.php';
    $csrfToken = obtenerCsrfTokenCarreras();
}
?>

<!-- ==========================================================================
     Modal Accesible: Registrar Nueva Carrera
     ========================================================================== -->
<div class="modal-overlay" id="modalCrearCarrera" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="tituloModalCrearCarrera">
    <div class="modal-card">
        <div class="modal-header">
            <h3 id="tituloModalCrearCarrera">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--primary);">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                </svg>
                <span>Registrar Nueva Carrera</span>
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form method="POST" action="Crear.php" id="formCrearCarrera" class="form-validable" data-validar-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_alta_carrera" value="1">
            <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars((string) ($busqueda ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="estado_actual" value="<?= htmlspecialchars((string) ($filtroEstado ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <div class="modal-body">
                <div class="form-group">
                    <label for="crearNombreCarrera">
                        Nombre de la Carrera <span class="required">*</span>
                    </label>
                    <input type="text" name="nombre" id="crearNombreCarrera" class="modal-input"
                        minlength="3" maxlength="120" placeholder="Ej. Ingeniería en Sistemas Computacionales"
                        required autocomplete="off" data-validar="nombre_carrera" data-etiqueta="El nombre de la carrera">
                    <div class="input-hint">
                        <span>Ingrese el nombre oficial completo (3 a 120 caracteres)</span>
                        <span id="charCountCrearCarrera">0 / 120</span>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label for="crearCodigoTerminacion">
                        Terminación Institucional <span style="font-weight: normal; color: var(--text-muted); font-size: 0.82rem;">(Opcional, 2 dígitos)</span>
                    </label>
                    <input type="text" name="codigo_terminacion" id="crearCodigoTerminacion" class="modal-input"
                        maxlength="2" pattern="\d{2}" placeholder="Ej. 02, 04" autocomplete="off"
                        style="max-width: 140px; letter-spacing: 2px; font-family: monospace; font-size: 1rem; font-weight: 700;">
                    <div class="input-hint">
                        <span>Dos dígitos oficiales para códigos de grupos. Dejar vacío si aún no está confirmada.</span>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-primary-action">Guardar Carrera</button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================================================
     Modal Accesible: Registrar Nuevo Grupo Académico Institucional
     ========================================================================== -->
<div class="modal-overlay" id="modalCrearGrupoAcademico" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="tituloModalCrearGrupoAcad">
    <div class="modal-card">
        <div class="modal-header">
            <h3 id="tituloModalCrearGrupoAcad">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: var(--primary);">
                    <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                    <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                    <line x1="8" y1="10" x2="16" y2="10"></line>
                </svg>
                <span>Registrar Grupo Académico Institucional</span>
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form method="POST" action="Crear.php" id="formCrearGrupoAcademico" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_alta_grupo_academico" value="1">
            <input type="hidden" name="tab_retorno" value="grupos">

            <div class="modal-body">
                <div class="form-group">
                    <label for="gaCarreraSelect">
                        Carrera Institucional <span class="required">*</span>
                    </label>
                    <select name="id_carrera" id="gaCarreraSelect" class="modal-input" required>
                        <option value="">-- Seleccionar Carrera --</option>
                        <?php if (!empty($todasCarreras)): ?>
                            <?php foreach ($todasCarreras as $tc): ?>
                                <?php
                                  $tieneTerm = !empty($tc['codigo_terminacion']);
                                  $termLabel = $tieneTerm ? ' (Terminación: ' . $tc['codigo_terminacion'] . ')' : ' [Sin terminación configurada]';
                                ?>
                                <option value="<?= (int) $tc['id_carrera'] ?>"
                                        data-terminacion="<?= htmlspecialchars((string) ($tc['codigo_terminacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        <?= !$tieneTerm ? 'disabled style="color: var(--text-muted);"' : '' ?>>
                                    <?= htmlspecialchars((string) $tc['nombre'], ENT_QUOTES, 'UTF-8') . $termLabel ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <div class="input-hint">
                        <span>Solo se pueden crear grupos para carreras con terminación institucional oficial confirmada.</span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                    <div class="form-group">
                        <label for="gaSemestreSelect">
                            Semestre <span class="required">*</span>
                        </label>
                        <select name="semestre" id="gaSemestreSelect" class="modal-input" required>
                            <option value="">-- Semestre --</option>
                            <?php for ($s = 1; $s <= 9; $s++): ?>
                                <option value="<?= $s ?>"><?= $s ?>° Semestre</option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="gaSedeSelect">
                            Sede / Campus <span class="required">*</span>
                        </label>
                        <select name="sede" id="gaSedeSelect" class="modal-input" required>
                            <option value="">-- Sede --</option>
                            <option value="A">Carranza (Escolarizado) — A</option>
                            <option value="C">Sayula de Alemán — C</option>
                            <option value="E">Matías Romero — E</option>
                        </select>
                    </div>
                </div>

                <!-- Tarjeta de Código Resultante Automático -->
                <div id="previewCodigoBox" style="margin-top: 1.25rem; padding: 0.85rem 1rem; border-radius: 10px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <span style="font-size: 0.78rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Código Canónico Generado</span>
                        <div id="previewCodigoValor" style="font-size: 1.35rem; font-family: monospace; font-weight: 800; color: #10b981; margin-top: 0.15rem;">
                            ---
                        </div>
                    </div>
                    <span style="font-size: 0.78rem; color: var(--text-muted); max-width: 170px; text-align: right;">
                        Regla: [Semestre][Terminación]-[Sede]
                    </span>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label for="gaNombreDescriptivo">
                        Descripción o Nombre Descriptivo <span style="font-weight: normal; color: var(--text-muted); font-size: 0.82rem;">(Opcional)</span>
                    </label>
                    <input type="text" name="nombre_descriptivo" id="gaNombreDescriptivo" class="modal-input"
                           maxlength="100" placeholder="Ej. 202-A ISC Escolarizado">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-primary-action" id="btnGuardarGrupoAcad">Crear Grupo Académico</button>
            </div>
        </form>
    </div>
</div>
