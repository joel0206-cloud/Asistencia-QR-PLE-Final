<?php
/**
 * ASISTENCIA QR - Módulo de Grupos
 * Archivo: Estado.php
 * Responsabilidad: Controlador de procesamiento POST para cambio de estado (activar/desactivar) de grupos y vista modal de confirmación.
 */

declare(strict_types=1);

// Si se recibe petición POST directa a Estado.php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_once __DIR__ . '/../../includes/auth_coordinador.php';
    require_once __DIR__ . '/../../config/conexion.php';
    require_once __DIR__ . '/CrudGrupos.php';
    require_once __DIR__ . '/../../includes/notificaciones.php';

    $paramsRetorno = [];
    $busq = trim((string) ($_POST['busqueda_actual'] ?? ''));
    $niv = trim((string) ($_POST['nivel_actual'] ?? ''));
    $est = trim((string) ($_POST['estado_actual'] ?? ''));

    if ($busq !== '') {
        $paramsRetorno['busqueda'] = $busq;
    }
    if ($niv !== '') {
        $paramsRetorno['nivel'] = $niv;
    }
    if (in_array($est, ['Activo', 'Inactivo'], true)) {
        $paramsRetorno['estado'] = $est;
    }

    $urlRetorno = '../niveles/Index.php?tab=grupos' . (!empty($paramsRetorno) ? '&' . http_build_query($paramsRetorno) : '');

    /** @var PDO $pdo */
    $mensajeAccion = procesarToggleEstadoGrupo($pdo);

    if ($mensajeAccion['tipo'] === 'exito') {
        if ($mensajeAccion['accion'] === 'activar') {
            notificarActivacionExitosa('el grupo', $mensajeAccion['nombre'] ?? 'Grupo');
        } else {
            notificarDesactivacionExitosa('el grupo', $mensajeAccion['nombre'] ?? 'Grupo');
        }
    } else {
        notificarError($mensajeAccion['texto']);
    }

    redirigirPRG($urlRetorno);
}

// Si se accede directamente vía GET a este archivo en el navegador
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    require_once __DIR__ . '/../../includes/notificaciones.php';
    redirigirPRG('Index.php');
}

// Fallbacks de variables requeridas para renderizar la vista modal
if (!isset($csrfToken)) {
    require_once __DIR__ . '/CrudGrupos.php';
    $csrfToken = obtenerCsrfTokenGrupos();
}
?>

<!-- ==================================================================
     Modal Accesible: Confirmar Activación / Desactivación
     ================================================================== -->
<div class="modal-backdrop" id="modalConfirmarEstado" role="dialog" aria-modal="true" aria-labelledby="tituloModalConfirmar">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="tituloModalConfirmar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="iconoModalConfirmarGrupo" style="color: #dc2626;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span id="textoTituloModalConfirmarGrupo">Confirmar Cambio de Estado</span>
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form action="../grupos/Estado.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_toggle_estado" value="1">
            <input type="hidden" name="id_grupo" id="confirmarIdGrupo" value="">
            <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars((string) ($busqueda ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="nivel_actual" value="<?= htmlspecialchars((string) ($filtroNivel ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="estado_actual" value="<?= htmlspecialchars((string) ($filtroEstado ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <div class="modal-body">
                <p id="confirmarTextoEstado" class="confirmar-pregunta">
                    ¿Está seguro de que desea cambiar el estado de este grupo?
                </p>
                <div class="confirmar-detalle-box warning-info" id="confirmarDetalleBoxGrupo">
                    <p id="confirmarDetalleTextoGrupo" class="confirmar-detalle-texto"></p>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-danger" id="btnSubmitCambioEstado">Confirmar</button>
            </div>
        </form>
    </div>
</div>
