<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: Crear.php
 * Responsabilidad: Vista del modal de registro y controlador de creación de periodos escolares.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasPeriodos.php';
require_once __DIR__ . '/CrudPeriodos.php';

// Si la petición es POST, procesar la creación y redirigir
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $params = [];
    $busq = trim((string) ($_POST['busqueda_actual'] ?? ''));
    $est = trim((string) ($_POST['estado_actual'] ?? ''));
    if ($busq !== '') {
        $params['busqueda'] = $busq;
    }
    if (in_array($est, ['Activo', 'Cerrado'], true)) {
        $params['estado'] = $est;
    }
    $urlRetorno = 'Index.php' . (!empty($params) ? '?' . http_build_query($params) : '');

    $resCreacion = procesarCreacionPeriodo($pdo);
    if ($resCreacion['exito']) {
        notificarCreacionExitosa('el periodo escolar', (string) ($_POST['nombre'] ?? ''));
    } elseif (!empty($resCreacion['errores'])) {
        notificarError(implode('. ', $resCreacion['errores']));
    } else {
        notificarError($resCreacion['mensaje'] ?? 'Error al registrar el periodo escolar.');
    }
    redirigirPRG($urlRetorno);
}

// Si se accede directamente por GET en el navegador, redirigir al listado principal
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    redirigirPRG('Index.php');
}

// Variables necesarias para renderizar la interfaz modal
$csrfToken = $csrfToken ?? obtenerCsrfTokenPeriodos();
$busqueda = $busqueda ?? '';
$filtroEstado = $filtroEstado ?? '';
$hoyCreacion = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
?>
<!-- ==========================================================================
     MODAL 1: Crear Nuevo Periodo Escolar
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
        Nuevo Periodo Escolar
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
            placeholder="Ej. Febrero - Julio 2026, Ago - Dic 2026" maxlength="80" required data-validar="nombre_periodo">
          <span class="form-hint">Máximo 80 caracteres. Debe ser único en el sistema.</span>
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
        <p class="form-hint">Solo se pueden registrar fechas desde hoy hasta el 31 de diciembre de <?= $hoyCreacion->format('Y') ?>.</p>

        <div class="form-group">
          <label for="crear_estado" class="form-label">Estado Inicial *</label>
          <select id="crear_estado" name="estado" class="form-input">
            <option value="Activo" selected>Activo</option>
            <option value="Cerrado">Cerrado</option>
          </select>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" id="btnCancelarCrearPeriodo">Cancelar</button>
        <button type="submit" class="btn-primary">Registrar Periodo</button>
      </div>
    </form>
  </div>
</div>
