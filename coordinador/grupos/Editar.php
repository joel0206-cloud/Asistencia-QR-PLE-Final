<?php
/**
 * ASISTENCIA QR - Módulo de Grupos
 * Archivo: Editar.php
 * Responsabilidad: Controlador de procesamiento POST para actualización de grupos y vista modal accesible de edición.
 */

declare(strict_types=1);

// Si se recibe petición POST directa a Editar.php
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
    $mensajeAccion = procesarEdicionGrupo($pdo);

    if ($mensajeAccion['tipo'] === 'exito') {
        notificarActualizacionExitosa('el grupo', $mensajeAccion['nombre'] ?? 'Grupo');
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
if (!isset($todosNiveles)) {
    require_once __DIR__ . '/ConsultasGrupos.php';
    /** @var PDO $pdo */
    $todosNiveles = obtenerNivelesParaSelector($pdo, false);
}
?>

<!-- ==================================================================
     Modal Accesible: Editar Grupo
     ================================================================== -->
<div class="modal-backdrop" id="modalEditarGrupo" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditar">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="tituloModalEditar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #2563eb;">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                Editar Grupo Académico
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar ventana">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <form action="../grupos/Editar.php" method="POST" id="formEditarGrupo" class="form-validable" data-validar-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_editar_grupo" value="1">
            <input type="hidden" name="id_grupo" id="editarIdGrupo" value="">
            <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars((string) ($busqueda ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="nivel_actual" value="<?= htmlspecialchars((string) ($filtroNivel ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="estado_actual" value="<?= htmlspecialchars((string) ($filtroEstado ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <div class="modal-body">
                <div class="form-group">
                    <label for="editarIdNivel">Nivel Académico *</label>
                    <select name="id_nivel" id="editarIdNivel" class="form-control" required data-validar="select" data-etiqueta="el nivel académico">
                        <option value="">-- Seleccione el nivel --</option>
                        <?php foreach ($todosNiveles as $niv): ?>
                            <option value="<?= (int) $niv['id_nivel'] ?>" data-nivel="<?= htmlspecialchars($niv['nombre_level'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($niv['nombre_level'], ENT_QUOTES, 'UTF-8') ?> <?= $niv['estado'] === 'Inactivo' ? '(Inactivo)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">Nivel asignado al grupo.</span>
                </div>

                <div class="form-group">
                    <label for="editarNombreGrupo">Nombre del Grupo *</label>
                    <div class="grupo-input-wrapper">
                        <span class="input-group-addon" id="addonNivelEditar" aria-hidden="true">--</span>
                        <input type="text" name="nombre_grupo" id="editarNombreGrupo" class="form-control input-with-addon"
                            maxlength="30" required data-validar="grupo"
                            placeholder="Nombre del grupo"
                            autocomplete="off">
                    </div>
                    <div class="grupo-preview-container" id="previewContainerEditar">
                        <span class="preview-label">Identificador del grupo:</span>
                        <span class="preview-badge" id="previewValorEditar">--...</span>
                    </div>
                    <span class="form-help">Máximo 30 caracteres. El código del nivel se integra automáticamente.</span>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" data-close-modal>Cancelar</button>
                <button type="submit" class="btn-primary-action">Actualizar Cambios</button>
            </div>
        </form>
    </div>
</div>
