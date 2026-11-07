<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ModalEditarDocente.php
 * Responsabilidad: Vista del modal de edición de docentes con clases ad-*.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/FuncionesDocentes.php';
?>
<!-- ======================================================================
     MODAL: EDICIÓN DE DOCENTE (EXCEPTO NÚMERO Y ROL)
     ====================================================================== -->
<div class="ad-modal-overlay" id="modalEditarDocente" role="dialog" aria-modal="true" aria-labelledby="modalEditTitle">
    <div class="ad-modal-card">
        <div class="ad-modal-header">
            <h3 id="modalEditTitle">Editar Información del Docente</h3>
            <button type="button" class="ad-modal-close-btn" id="btnCerrarModal" aria-label="Cerrar ventana">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form method="post" action="AltaDocentes.php" id="formEditarDocente" class="form-validable" data-validar-form autocomplete="off" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion_editar_docente" value="1">
            <input type="hidden" name="numero_docente" id="editNumeroDocenteHidden" value="">

            <div class="ad-modal-body">
                <div class="ad-modal-notice">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span>El número de docente y el rol institucional no son modificables por políticas de integridad del sistema.</span>
                </div>

                <div class="ad-form-grid">
                    <!-- Clave Docente Bloqueada -->
                    <div class="ad-field">
                        <label for="editNumeroDocenteDisplay">Número de docente (Identificador)</label>
                        <div class="ad-locked">
                            <input type="text" id="editNumeroDocenteDisplay" class="ad-input" disabled>
                            <span class="ad-lock-icon" aria-hidden="true" title="No modificable">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- Rol Bloqueado -->
                    <div class="ad-field">
                        <label for="editRolDisplay">Rol asignado</label>
                        <div class="ad-locked">
                            <input type="text" id="editRolDisplay" class="ad-input" value="Docente" disabled>
                            <span class="ad-lock-icon" aria-hidden="true" title="No modificable">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </span>
                        </div>
                    </div>

                    <!-- Nombre(s) -->
                    <div class="ad-field">
                        <label for="editNombre">Nombre(s) <span class="ad-req">*</span></label>
                        <input type="text" id="editNombre" name="nombre" class="ad-input" required minlength="2" maxlength="80" data-validar="nombre">
                    </div>

                    <!-- Apellido Paterno -->
                    <div class="ad-field">
                        <label for="editApellidoPaterno">Apellido paterno <span class="ad-req">*</span></label>
                        <input type="text" id="editApellidoPaterno" name="apellido_paterno" class="ad-input" required minlength="2" maxlength="60" data-validar="apellido_paterno">
                    </div>

                    <!-- Apellido Materno -->
                    <div class="ad-field">
                        <label for="editApellidoMaterno">Apellido materno <span class="ad-req">*</span></label>
                        <input type="text" id="editApellidoMaterno" name="apellido_materno" class="ad-input" required minlength="2" maxlength="60" data-validar="apellido_materno">
                    </div>

                    <!-- Teléfono / Celular -->
                    <div class="ad-field">
                        <label for="editTelefono">Número celular <span class="ad-req">*</span></label>
                        <input type="tel" id="editTelefono" name="telefono" class="ad-input" required maxlength="15"
                            inputmode="tel" placeholder="972 109 2922" data-validar="telefono">
                    </div>

                    <!-- Correo Institucional -->
                    <div class="ad-field ad-field-full">
                        <label for="editCorreo">Correo institucional <span class="ad-req">*</span></label>
                        <input type="email" id="editCorreo" name="correo_institucional" class="ad-input" required maxlength="120"
                            placeholder="nombre.apellido@itsjc.edu.mx" data-validar="correo_institucional">
                    </div>
                </div>
            </div>

            <div class="ad-modal-footer">
                <button type="button" class="ad-btn ad-btn-secondary" id="btnCancelarModal">Cancelar</button>
                <button type="submit" class="ad-btn ad-btn-primary" id="btnGuardarEdicionDocente">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>
