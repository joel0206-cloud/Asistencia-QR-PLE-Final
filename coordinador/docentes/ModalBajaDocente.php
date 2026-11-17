<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ModalBajaDocente.php
 * Responsabilidad: Modal accesible de confirmación para la baja de docentes inactivos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}
?>
<!-- ============================================================== -->
<!-- MODAL: CONFIRMAR BAJA DE DOCENTE                               -->
<!-- ============================================================== -->
<div class="modal-backdrop" id="modalBajaDocente" role="dialog" aria-modal="true" aria-labelledby="tituloModalBajaDocente" aria-hidden="true">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="tituloModalBajaDocente">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: #dc2626;" aria-hidden="true">
                    <path d="M3 6h18"></path>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"></path>
                    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                <span>Confirmar Baja de Docente</span>
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar modal">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form action="AltaDocentes.php" method="POST" id="formBajaDocente">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion_baja_docente" value="1">
            <input type="hidden" id="baja_numero_docente" name="numero_docente" value="">

            <div class="modal-body">
                <p id="confirmarTextoBajaDocente" class="confirmar-pregunta">
                    ¿Está seguro de que desea dar de baja a este docente?
                </p>
                <div class="confirmar-detalle-box warning-info" id="confirmarDetalleBoxBajaDocente">
                    <p id="confirmarDetalleTextoBajaDocente" class="confirmar-detalle-texto">
                        Si da de baja a este docente, será desvinculado de todas sus asignaciones académicas y grupos actuales de inglés, y tendrá que volver a asignarle grupos posteriormente en el módulo de Asignaciones para que vuelva a impartir clases. Todo su historial de asistencias y registros se conservará intacto.
                    </p>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-danger" id="btnSubmitBajaDocente">Sí, Dar de Baja</button>
            </div>
        </form>
    </div>
</div>

