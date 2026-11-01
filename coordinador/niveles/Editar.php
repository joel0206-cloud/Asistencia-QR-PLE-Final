<?php
/**
 * ASISTENCIA QR - Módulo de Niveles
 * Archivo: Editar.php
 * Responsabilidad: Controlador de procesamiento POST para actualización de niveles y vista modal accesible de edición.
 */

declare(strict_types=1);

// Si se recibe petición POST directa a Editar.php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_once __DIR__ . '/../../includes/auth_coordinador.php';
    require_once __DIR__ . '/../../config/conexion.php';
    require_once __DIR__ . '/CrudNiveles.php';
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

    $nombreNivel = trim((string) ($_POST['nombre_level'] ?? ''));
    /** @var PDO $pdo */
    $resEdicion = procesarEdicionNivel($pdo);

    if ($resEdicion['exito']) {
        notificarActualizacionExitosa('el nivel', $nombreNivel !== '' ? $nombreNivel : 'Nivel');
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
    require_once __DIR__ . '/CrudNiveles.php';
    $csrfToken = obtenerCsrfTokenNiveles();
}
?>

<!-- ==========================================================================
     Modal Accesible: Editar Nivel
     ========================================================================== -->
<div class="modal-overlay" id="modalEditarNivel" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="tituloModalEditarNivel">
    <div class="modal-card">
        <div class="modal-header">
            <h3 id="tituloModalEditarNivel">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #2563eb;">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                <span>Editar Código de Nivel</span>
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar modal">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form method="POST" action="Editar.php" id="formEditarNivel" class="form-validable" data-validar-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_editar_nivel" value="1">
            <input type="hidden" name="id_nivel" id="editarIdNivel" value="">
            <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars((string) ($busqueda ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="estado_actual" value="<?= htmlspecialchars((string) ($filtroEstado ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <div class="modal-body">
                <div class="form-group">
                    <label for="editarNombreLevel">
                        Código del Nivel <span class="required">*</span>
                    </label>
                    <input type="text" name="nombre_level" id="editarNombreLevel" class="modal-input input-nivel-codigo"
                        maxlength="10" placeholder="Ej. A1-1, B2" required autocomplete="off" data-validar="codigo_nivel">
                    <div class="input-hint">
                        <span>Máximo 10 caracteres alfanuméricos</span>
                        <span id="charCountEditar">0 / 10</span>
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
