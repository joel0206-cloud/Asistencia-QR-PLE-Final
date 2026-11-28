<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ModalCambiarContrasenaDocente.php
 * Responsabilidad: Modal accesible para que el Coordinador cambie o asigne la contraseña de un docente.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/FuncionesDocentes.php';
?>
<!-- ============================================================== -->
<!-- MODAL: CAMBIAR / ASIGNAR CONTRASEÑA DE DOCENTE                  -->
<!-- ============================================================== -->
<div class="ad-modal-overlay" id="modalCambiarContrasenaDocente" role="dialog" aria-modal="true" aria-labelledby="modalPassTitle" aria-hidden="true">
    <div class="ad-modal-card">
        <div class="ad-modal-header">
            <h3 id="modalPassTitle" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: #d97706;" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <span>Cambiar Contraseña de Docente</span>
            </h3>
            <button type="button" class="ad-modal-close-btn" id="btnCerrarModalPass" aria-label="Cerrar ventana">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form method="post" action="AltaDocentes.php" id="formCambiarContrasenaDocente" class="form-validable" autocomplete="off" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion_cambiar_contrasena_docente" value="1">
            <input type="hidden" name="numero_docente" id="passNumeroDocenteHidden" value="">

            <div class="ad-modal-body">
                <div class="ad-form-grid">
                    <!-- Docente Seleccionado -->
                    <div class="ad-field ad-field-full">
                        <label for="passDocenteDisplay">Docente seleccionado</label>
                        <div class="ad-locked">
                            <input type="text" id="passDocenteDisplay" class="ad-input" disabled>
                            <span class="ad-lock-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- Nueva Contraseña -->
                    <div class="ad-field ad-field-full">
                        <label for="nuevaContrasenaDocente">Nueva Contraseña <span class="ad-req">*</span></label>
                        <div class="ad-password-wrapper" style="position: relative; display: flex; align-items: center;">
                            <input type="password" id="nuevaContrasenaDocente" name="nueva_contrasena" class="ad-input" required minlength="6" maxlength="72" placeholder="Mínimo 6 caracteres" style="padding-right: 42px;">
                            <button type="button" class="ad-toggle-password-btn" id="btnToggleNuevaPassDocente" aria-label="Mostrar u ocultar contraseña" title="Mostrar contraseña" style="position: absolute; right: 10px; background: none; border: none; cursor: pointer; color: var(--text-muted); padding: 4px; display: inline-flex; align-items: center;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <p class="ad-hint" style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">Mínimo 6 caracteres.</p>
                    </div>
                </div>
            </div>

            <div class="ad-modal-footer">
                <button type="button" class="ad-btn ad-btn-secondary" id="btnCancelarModalPass">Cancelar</button>
                <button type="submit" class="ad-btn ad-btn-primary" id="btnSubmitPassDocente" style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%);">Guardar Contraseña</button>
            </div>
        </form>
    </div>
</div>
