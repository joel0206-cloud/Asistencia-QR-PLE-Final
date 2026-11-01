<?php
/**
 * ASISTENCIA QR - Módulo de Carreras
 * Archivo: Crear.php
 * Responsabilidad: Controlador de procesamiento POST para creación de carreras y vista modal accesible del formulario de registro.
 */

declare(strict_types=1);

// Si se recibe petición POST directa a Crear.php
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
    $resAlta = procesarAltaCarrera($pdo);

    if ($resAlta['exito']) {
        notificarCreacionExitosa('la carrera', $resAlta['nombre'] !== '' ? $resAlta['nombre'] : 'Carrera');
    } else {
        notificarError($resAlta['mensaje']);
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
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-primary-action">Guardar Carrera</button>
            </div>
        </form>
    </div>
</div>

