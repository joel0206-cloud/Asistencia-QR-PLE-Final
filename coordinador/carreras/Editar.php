<?php
/**
 * ASISTENCIA QR - Módulo de Carreras y Grupos Académicos
 * Archivo: Editar.php
 * Responsabilidad: Controlador de procesamiento POST para actualización de carreras y vista modal accesible de edición.
 */

declare(strict_types=1);

// Si se recibe petición POST directa a Editar.php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_once __DIR__ . '/../../includes/auth_coordinador.php';
    require_once __DIR__ . '/../../config/conexion.php';
    require_once __DIR__ . '/CrudCarreras.php';
    require_once __DIR__ . '/../../includes/notificaciones.php';

    $paramsRetorno = [];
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
    $resEdicion = procesarEdicionCarrera($pdo);

    if ($resEdicion['exito']) {
        notificarActualizacionExitosa('la carrera', $resEdicion['nombre'] !== '' ? $resEdicion['nombre'] : 'Carrera');
    } else {
        notificarError($resEdicion['mensaje']);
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
     Modal Accesible: Editar Carrera
     ========================================================================== -->
<div class="modal-overlay" id="modalEditarCarrera" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="tituloModalEditarCarrera">
    <div class="modal-card">
        <div class="modal-header">
            <h3 id="tituloModalEditarCarrera">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #2563eb;">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                <span>Editar Carrera y Terminación</span>
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form method="POST" action="Editar.php" id="formEditarCarrera" class="form-validable" data-validar-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_editar_carrera" value="1">
            <input type="hidden" name="id_carrera" id="editarIdCarrera" value="">
            <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars((string) ($busqueda ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="estado_actual" value="<?= htmlspecialchars((string) ($filtroEstado ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <div class="modal-body">
                <div class="form-group">
                    <label for="editarNombreCarrera">
                        Nombre de la Carrera <span class="required">*</span>
                    </label>
                    <input type="text" name="nombre" id="editarNombreCarrera" class="modal-input"
                        minlength="3" maxlength="120" placeholder="Ej. Ingeniería en Sistemas Computacionales"
                        required autocomplete="off" data-validar="nombre_carrera" data-etiqueta="El nombre de la carrera">
                    <div class="input-hint">
                        <span>Ingrese el nombre oficial completo (3 a 120 caracteres)</span>
                        <span id="charCountEditarCarrera">0 / 120</span>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label for="editarCodigoTerminacion">
                        Terminación Institucional <span style="font-weight: normal; color: var(--text-muted); font-size: 0.82rem;">(Opcional, 2 dígitos)</span>
                    </label>
                    <input type="text" name="codigo_terminacion" id="editarCodigoTerminacion" class="modal-input"
                        maxlength="2" pattern="\d{2}" placeholder="Ej. 02" autocomplete="off"
                        style="max-width: 140px; letter-spacing: 2px; font-family: monospace; font-size: 1rem; font-weight: 700;">
                    <div class="input-hint" id="hintEditarTerminacion">
                        <span>Dos dígitos oficiales para códigos de grupos. Dejar vacío si aún no está confirmada.</span>
                    </div>
                    <!-- Advertencia de protección cuando la carrera ya tiene grupos registrados -->
                    <div id="alertaTerminacionBloqueada" style="display: none; margin-top: 0.5rem; padding: 0.65rem 0.85rem; border-radius: 8px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.35); font-size: 0.82rem; color: #f59e0b; line-height: 1.4;">
                        ⚠️ <strong>Terminación protegida:</strong> Esta carrera ya tiene grupos académicos vinculados. No es posible cambiar la terminación directamente para evitar invalidar los códigos institucionales ya generados.
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-primary-action">Actualizar Cambios</button>
            </div>
        </form>
    </div>
</div>
