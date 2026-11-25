<?php
/**
 * ASISTENCIA QR - Módulo de Carreras y Grupos Académicos
 * Archivo: Estado.php
 * Responsabilidad: Controlador de procesamiento POST para cambio de estado (activar/desactivar) de carreras y grupos académicos.
 */

declare(strict_types=1);

// Si se recibe petición POST directa a Estado.php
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
    if (isset($_POST['accion_toggle_grupo_academico'])) {
        $resultadoToggle = procesarToggleEstadoGrupoAcademico($pdo);
        if ($resultadoToggle['exito']) {
            if ($resultadoToggle['accion'] === 'activar') {
                notificarActivacionExitosa('el grupo académico institucional', $resultadoToggle['codigo']);
            } else {
                notificarDesactivacionExitosa('el grupo académico institucional', $resultadoToggle['codigo']);
            }
        } else {
            notificarError($resultadoToggle['mensaje']);
        }
        $urlRetorno = 'Index.php?tab=grupos';
    } else {
        $resultadoToggle = procesarToggleEstadoCarrera($pdo);
        if ($resultadoToggle['exito']) {
            if ($resultadoToggle['accion'] === 'activar') {
                notificarActivacionExitosa('la carrera', $resultadoToggle['nombre']);
            } else {
                notificarDesactivacionExitosa('la carrera', $resultadoToggle['nombre']);
            }
        } else {
            notificarError($resultadoToggle['mensaje']);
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
     Modal Accesible: Confirmación de Activación / Desactivación de Carrera
     ========================================================================== -->
<div class="modal-overlay" id="modalConfirmarEstadoCarrera" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="textoTituloModalConfirmarCarrera">
    <div class="modal-card modal-confirm">
        <div class="modal-header">
            <h3 id="textoTituloModalConfirmarCarrera">
                <span id="iconoModalConfirmarCarrera" style="display: inline-flex; align-items: center; margin-right: 0.5rem;" aria-hidden="true"></span>
                <span>Confirmar Acción</span>
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form method="POST" action="Estado.php" id="formConfirmarEstadoCarrera">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_cambiar_estado_carrera" value="1">
            <input type="hidden" name="id_carrera" id="confirmarIdCarrera" value="">
            <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars((string) ($busqueda ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="estado_actual" value="<?= htmlspecialchars((string) ($filtroEstado ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <div class="modal-body">
                <p id="confirmarTextoEstadoCarrera" class="confirm-message" style="margin: 0 0 1rem;"></p>
                <div class="detail-box" id="confirmarDetalleBoxCarrera" style="display: none; padding: 0.75rem 1rem; border-radius: 8px; background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.25); font-size: 0.85rem; color: #ef4444;">
                    <span id="confirmarDetalleAlumnosCarrera"></span>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-primary-action" id="btnSubmitCambioEstadoCarrera">Confirmar</button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================================================
     Modal Accesible: Confirmación de Activación / Desactivación de Grupo Académico
     ========================================================================== -->
<div class="modal-overlay" id="modalConfirmarEstadoGrupoAcad" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="textoTituloModalConfirmarGA">
    <div class="modal-card modal-confirm">
        <div class="modal-header">
            <h3 id="textoTituloModalConfirmarGA">
                <span id="iconoModalConfirmarGA" style="display: inline-flex; align-items: center; margin-right: 0.5rem;" aria-hidden="true"></span>
                <span>Confirmar Estado de Grupo</span>
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form method="POST" action="Estado.php" id="formConfirmarEstadoGrupoAcad">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_toggle_grupo_academico" value="1">
            <input type="hidden" name="tab_retorno" value="grupos">
            <input type="hidden" name="id_grupo_academico" id="confirmarIdGrupoAcad" value="">

            <div class="modal-body">
                <p id="confirmarTextoEstadoGA" class="confirm-message" style="margin: 0 0 1rem;"></p>
                <div class="detail-box" id="confirmarDetalleBoxGA" style="display: none; padding: 0.75rem 1rem; border-radius: 8px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.35); font-size: 0.85rem; color: #f59e0b;">
                    <span id="confirmarDetalleAlumnosGA"></span>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-primary-action" id="btnSubmitCambioEstadoGA">Confirmar</button>
            </div>
        </form>
    </div>
</div>
