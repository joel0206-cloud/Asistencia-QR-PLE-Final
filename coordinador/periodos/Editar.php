<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: Editar.php
 * Responsabilidad: Vista del modal de edición y controlador de actualización de periodos escolares y niveles vinculados.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasPeriodos.php';
require_once __DIR__ . '/CrudPeriodos.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $params = [];
    $busq = trim((string) ($_POST['busqueda_actual'] ?? ''));
    $est = trim((string) ($_POST['estado_actual'] ?? ''));
    if ($busq !== '') {
        $params['busqueda'] = $busq;
    }
    if (in_array($est, ['vigentes', 'Activo', 'Pausado', 'Cerrado'], true)) {
        $params['estado'] = $est;
    }
    $urlRetorno = 'Index.php' . (!empty($params) ? '?' . http_build_query($params) : '');

    $resEdicion = procesarEdicionPeriodo($pdo);
    if ($resEdicion['exito']) {
        notificarActualizacionExitosa('el periodo escolar', $resEdicion['nombre'] ?? '');
    } else {
        notificarError($resEdicion['mensaje'] ?? 'Error al actualizar el periodo escolar.');
    }
    redirigirPRG($urlRetorno);
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    redirigirPRG('Index.php');
}

$csrfToken = $csrfToken ?? obtenerCsrfTokenPeriodos();
$busqueda = $busqueda ?? '';
$filtroEstado = $filtroEstado ?? 'vigentes';
$catalogoNiveles = $catalogoNiveles ?? obtenerCatalogoNivelesConSemestre($pdo);
?>
<!-- ==========================================================================
     MODAL: Editar Periodo Escolar
     ========================================================================== -->
<div class="modal-overlay" id="modalEditarPeriodo" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditar" aria-hidden="true">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="tituloModalEditar">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
          <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
        </svg>
        Editar Periodo Escolar
      </h3>
      <button type="button" class="modal-close-btn" id="btnCerrarEditarPeriodo" aria-label="Cerrar ventana">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <form method="POST" action="Editar.php" id="formEditarPeriodo" class="form-validable" data-validar-form novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="accion_editar_periodo" value="1">
      <input type="hidden" name="actualizar_niveles_periodo" value="1">
      <input type="hidden" id="edit_id_periodo" name="id_periodo" value="">
      <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="estado_actual" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">

      <div class="modal-body">
        <div id="editPeriodoCerradoAviso" style="display: none; margin-bottom: 1.25rem; padding: 0.85rem 1rem; border-radius: 8px; background: #fffbeb; border: 1px solid #fef3c7; color: #92400e; font-size: 0.88rem; line-height: 1.45;">
          <strong style="display: block; margin-bottom: 0.25rem;">🔒 Periodo Cerrado (Fechas Protegidas):</strong>
          Las fechas de inicio y fin de este ciclo son inmutables para proteger el historial académico de asistencias.
        </div>

        <div class="form-group">
          <label for="edit_nombre" class="form-label">Nombre del Periodo Escolar *</label>
          <input type="text" id="edit_nombre" name="nombre" class="form-input" maxlength="80" required data-validar="nombre_periodo">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="edit_fecha_inicio" class="form-label">Fecha de Inicio *</label>
            <input type="date" id="edit_fecha_inicio" name="fecha_inicio" class="form-input" required data-validar="fecha_inicio">
          </div>

          <div class="form-group">
            <label for="edit_fecha_fin" class="form-label">Fecha de Fin *</label>
            <input type="date" id="edit_fecha_fin" name="fecha_fin" class="form-input" required data-validar="fecha_fin">
          </div>
        </div>

        <div class="form-group" id="editNivelesGrupo">
          <span class="form-label">Niveles de Inglés Vinculados</span>
          <div class="cle-levels-checkbox-grid">
            <?php foreach ($catalogoNiveles as $nivCat): ?>
              <label class="cle-level-check-item">
                <input type="checkbox" class="js-edit-nivel-chk" name="niveles_periodo[]" value="<?= (int) $nivCat['id_nivel'] ?>">
                <span>
                  <strong><?= htmlspecialchars($nivCat['nombre_level'], ENT_QUOTES, 'UTF-8') ?></strong>
                  <?php if (!empty($nivCat['semestre_romano'])): ?>
                    <small>(Sem. <?= htmlspecialchars($nivCat['semestre_romano'], ENT_QUOTES, 'UTF-8') ?>)</small>
                  <?php endif; ?>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
          <span class="form-hint">Puede agregar niveles adicionales si se aperturan grupos de recursamiento o nivelación.</span>
        </div>

        <div class="form-group" style="display: none;">
          <input type="hidden" id="edit_estado" name="estado" value="Activo">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" id="btnCancelarEditarPeriodo">Cancelar</button>
        <button type="submit" class="btn-primary-action">Guardar Cambios</button>
      </div>
    </form>
  </div>
</div>
