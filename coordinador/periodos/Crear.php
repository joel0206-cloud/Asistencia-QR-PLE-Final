<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: Crear.php
 * Responsabilidad: Vista del modal de registro manual / extraordinario y controlador de creación de periodos escolares.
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

    $resCreacion = procesarCreacionPeriodo($pdo);
    if ($resCreacion['exito']) {
        notificarCreacionExitosa('el periodo escolar', (string) ($_POST['nombre'] ?? ''));
    } elseif (!empty($resCreacion['errores'])) {
        notificarError(implode(' ', $resCreacion['errores']));
    } else {
        notificarError($resCreacion['mensaje'] ?? 'Error al registrar el periodo escolar.');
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
     MODAL: Crear Periodo Personalizado / Extraordinario
     ========================================================================== -->
<div class="modal-overlay" id="modalCrearPeriodo" role="dialog" aria-modal="true" aria-labelledby="tituloModalCrear" aria-hidden="true">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="tituloModalCrear">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
          <line x1="16" y1="2" x2="16" y2="6"></line>
          <line x1="8" y1="2" x2="8" y2="6"></line>
          <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        Registrar Periodo Personalizado
      </h3>
      <button type="button" class="modal-close-btn" id="btnCerrarCrearPeriodo" aria-label="Cerrar ventana">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <form method="POST" action="Crear.php" id="formCrearPeriodo" class="form-validable" data-validar-form novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="accion_crear_periodo" value="1">
      <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="estado_actual" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">

      <div class="modal-body">
        <div class="form-group">
          <label for="crear_nombre" class="form-label">Nombre del Periodo Escolar *</label>
          <input type="text" id="crear_nombre" name="nombre" class="form-input"
            placeholder="Ej. VERANO INTENSIVO 2026, NIVELACIÓN ENERO 2027" maxlength="80" required data-validar="nombre_periodo">
          <span class="form-hint">Para periodos ordinarios use el botón <strong>Iniciar Periodo</strong>. Aquí puede registrar cursos de verano, intensivos o especiales.</span>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="crear_fecha_inicio" class="form-label">Fecha de Inicio *</label>
            <input type="date" id="crear_fecha_inicio" name="fecha_inicio" class="form-input" required data-validar="fecha_inicio">
          </div>

          <div class="form-group">
            <label for="crear_fecha_fin" class="form-label">Fecha de Fin *</label>
            <input type="date" id="crear_fecha_fin" name="fecha_fin" class="form-input" required data-validar="fecha_fin">
          </div>
        </div>

        <div class="form-group">
          <span class="form-label">Niveles de Inglés Vinculados (Opcional)</span>
          <div class="cle-levels-checkbox-grid">
            <?php foreach ($catalogoNiveles as $nivCat): ?>
              <label class="cle-level-check-item">
                <input type="checkbox" name="niveles_periodo[]" value="<?= (int) $nivCat['id_nivel'] ?>">
                <span>
                  <strong><?= htmlspecialchars($nivCat['nombre_level'], ENT_QUOTES, 'UTF-8') ?></strong>
                  <?php if (!empty($nivCat['semestre_romano'])): ?>
                    <small>(Sem. <?= htmlspecialchars($nivCat['semestre_romano'], ENT_QUOTES, 'UTF-8') ?>)</small>
                  <?php endif; ?>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
          <span class="form-hint">Alumnos de semestres avanzados podrán inscribirse para recursar cualquiera de los niveles habilitados.</span>
        </div>

        <p class="form-hint" style="color: #b45309;">
          <strong>Modo de pruebas activo:</strong> Se ha desactivado temporalmente la restricción de fechas pasadas para permitir registrar periodos de meses o ciclos anteriores.
        </p>

        <div class="form-group" style="display: none;">
          <input type="hidden" id="crear_estado" name="estado" value="Activo">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" id="btnCancelarCrearPeriodo">Cancelar</button>
        <button type="submit" class="btn-primary-action">Registrar Periodo</button>
      </div>
    </form>
  </div>
</div>
