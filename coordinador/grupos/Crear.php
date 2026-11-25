<?php
/**
 * ASISTENCIA QR - Módulo de Grupos
 * Archivo: Crear.php
 * Responsabilidad: Controlador de procesamiento POST para creación de grupos y vista modal accesible del formulario de registro.
 */

declare(strict_types=1);

// Si se recibe petición POST directa a Crear.php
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

    $nombreGrupo = trim((string) ($_POST['nombre_grupo'] ?? ''));
    /** @var PDO $pdo */
    $resCreacion = procesarCreacionGrupo($pdo);

    if ($resCreacion['exito'] !== null) {
        $nombreNotif = !empty($resCreacion['nombre_final']) ? (string) $resCreacion['nombre_final'] : ($nombreGrupo !== '' ? $nombreGrupo : 'Grupo');
        notificarCreacionExitosa('el grupo', $nombreNotif);
    } elseif (!empty($resCreacion['errores'])) {
        notificarError(implode('. ', $resCreacion['errores']));
    } else {
        notificarError('No fue posible registrar el grupo.');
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
if (!isset($valoresFormCrear)) {
    $valoresFormCrear = [
        'id_nivel'     => '',
        'nombre_grupo' => '',
    ];
}
if (!isset($nivelesActivos)) {
    require_once __DIR__ . '/ConsultasGrupos.php';
    /** @var PDO $pdo */
    $nivelesActivos = obtenerNivelesParaSelector($pdo, true);
}
?>

<!-- ==================================================================
     Modal Accesible: Registrar Nuevo Grupo
     ================================================================== -->
<div class="modal-backdrop <?= !empty($erroresCreacion) ? 'open' : '' ?>" id="modalCrearGrupo" role="dialog" aria-modal="true" aria-labelledby="tituloModalCrear">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="tituloModalCrear">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary);">
                    <path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>
                    <rect x="3" y="4" width="18" height="12" rx="2"></rect>
                    <line x1="8" y1="10" x2="16" y2="10"></line>
                </svg>
                Registrar Nuevo Grupo
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form action="../grupos/Crear.php" method="POST" id="formCrearGrupo" class="form-validable" data-validar-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_crear_grupo" value="1">
            <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars((string) ($busqueda ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="nivel_actual" value="<?= htmlspecialchars((string) ($filtroNivel ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="estado_actual" value="<?= htmlspecialchars((string) ($filtroEstado ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <div class="modal-body">
                <div class="form-group">
                    <label for="crearIdNivel">Nivel Académico *</label>
                    <select name="id_nivel" id="crearIdNivel" class="form-control" required data-validar="select" data-etiqueta="el nivel académico">
                        <option value="">-- Seleccione el nivel --</option>
                        <?php foreach ($nivelesActivos as $niv): ?>
                            <option value="<?= (int) $niv['id_nivel'] ?>" data-nivel="<?= htmlspecialchars($niv['nombre_level'], ENT_QUOTES, 'UTF-8') ?>" <?= ((string) $niv['id_nivel'] === ($valoresFormCrear['id_nivel'] ?? '')) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($niv['nombre_level'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Seleccione el nivel al cual pertenecerá el grupo.</span>
                </div>

                <div class="form-group">
                    <label for="crearNombreGrupo">Nombre del Grupo *</label>
                    <div class="grupo-input-wrapper">
                        <span class="input-group-addon" id="addonNivelCrear" aria-hidden="true">--</span>
                        <input type="text" name="nombre_grupo" id="crearNombreGrupo" class="form-control input-with-addon"
                            maxlength="30" required data-validar="grupo"
                            placeholder="Ej. REPITE, A, Grupo B..."
                            autocomplete="off"
                            value="<?= htmlspecialchars((string) ($valoresFormCrear['nombre_grupo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="grupo-preview-container" id="previewContainerCrear">
                        <span class="preview-label">Identificador del grupo:</span>
                        <span class="preview-badge" id="previewValorCrear">--...</span>
                    </div>
                    <span class="form-help">El código del nivel se integra automáticamente al identificador oficial del grupo (ej. A1-2REPITE).</span>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-primary-action">Guardar Grupo</button>
            </div>
        </form>
    </div>
</div>
