<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: Editar.php
 * Responsabilidad: Vista del modal de edición y controlador de actualización de datos de un alumno.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';

// Si la petición es POST, procesar la actualización y redirigir
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $resultado = procesarEdicionAlumno($pdo);
    if ($resultado['exito']) {
        notificarActualizacionExitosa('el alumno', $resultado['nombre'] ?? '');
    } else {
        notificarError($resultado['mensaje'] ?? 'Error al actualizar el alumno.');
    }
    redirigirPRG('Index.php');
}

// Si se accede directamente por GET en el navegador, redirigir al listado principal
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    redirigirPRG('Index.php');
}

// Variables necesarias para renderizar la interfaz modal
$tokenCsrf = $tokenCsrf ?? obtenerCsrfTokenAlumnos();
$carreras = $carreras ?? (isset($pdo) ? obtenerCarreras($pdo) : []);
?>
<!-- ============================================================== -->
<!-- MODAL: EDITAR ALUMNO                                            -->
<!-- ============================================================== -->
<div class="modal-alumnos" id="modalEditarAlumno" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditar" aria-hidden="true">
  <div class="modal-contenido">
    <div class="modal-cabecera">
      <h3 id="tituloModalEditar">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
          <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
        </svg>
        Editar Datos del Alumno
      </h3>
      <button type="button" class="btn-cerrar-modal" data-cerrar-modal aria-label="Cerrar modal">&times;</button>
    </div>

    <form action="Editar.php" method="POST" id="formEditarAlumno">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="accion_editar_alumno" value="1">
      <input type="hidden" id="edit_matricula" name="matricula" value="">

      <div class="modal-cuerpo">
        <div class="grid-form">
          <div class="form-grupo col-12">
            <label>Matrícula Institucional (Identificador inmutable)</label>
            <div class="matricula-badge-view">
              <span id="edit_matricula_badge">--</span>
            </div>
          </div>

          <div class="form-grupo col-12">
            <label for="edit_nombre">Nombre(s) <span class="campo-obligatorio">*</span></label>
            <input type="text" id="edit_nombre" name="nombre" required maxlength="50">
          </div>

          <div class="form-grupo col-6">
            <label for="edit_apellido_paterno">Apellido Paterno <span class="campo-obligatorio">*</span></label>
            <input type="text" id="edit_apellido_paterno" name="apellido_paterno" required maxlength="50">
          </div>

          <div class="form-grupo col-6">
            <label for="edit_apellido_materno">Apellido Materno <span class="campo-obligatorio">*</span></label>
            <input type="text" id="edit_apellido_materno" name="apellido_materno" required maxlength="50">
          </div>

          <div class="form-grupo col-6">
            <label for="edit_correo_institucional">Correo Institucional <span class="campo-obligatorio">*</span></label>
            <input type="email" id="edit_correo_institucional" name="correo_institucional" required maxlength="100"
              placeholder="Ej. 22180024@itsjc.edu.mx">
          </div>

          <div class="form-grupo col-6">
            <label for="edit_telefono">Teléfono <span class="campo-obligatorio">*</span></label>
            <input type="tel" id="edit_telefono" name="telefono" required maxlength="15"
              placeholder="Ej. 6241234567" pattern="[0-9\s\+\-\(\)]{7,15}"
              title="Número telefónico de contacto (entre 7 y 15 dígitos)">
          </div>

          <div class="form-grupo col-12">
            <label for="edit_id_carrera">Carrera <span class="campo-obligatorio">*</span></label>
            <select id="edit_id_carrera" name="id_carrera" required>
              <option value="">-- Seleccione una carrera técnica o profesional --</option>
              <?php foreach ($carreras as $c): ?>
                <option value="<?= (int) $c['id_carrera'] ?>">
                  <?= htmlspecialchars($c['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-grupo col-4">
            <label for="edit_semestre_actual">Semestre <span class="campo-obligatorio">*</span></label>
            <input type="number" id="edit_semestre_actual" name="semestre_actual" min="1" max="14" value="1" required>
          </div>

          <div class="form-grupo col-4">
            <label for="edit_grupo_academico">Grupo <span class="campo-obligatorio">*</span></label>
            <input type="text" id="edit_grupo_academico" name="grupo_academico" maxlength="20" required>
          </div>

          <div class="form-grupo col-4">
            <label for="edit_sede_modalidad">Modalidad <span class="campo-obligatorio">*</span></label>
            <select id="edit_sede_modalidad" name="sede_modalidad" required>
              <option value="">-- Seleccione modalidad --</option>
              <option value="Escolarizado">Escolarizado</option>
              <option value="Sabatino">Sabatino</option>
            </select>
          </div>
        </div>
      </div>

      <div class="modal-pie">
        <button type="button" class="btn-cancelar" data-cerrar-modal>Cancelar</button>
        <button type="submit" class="btn-guardar">Actualizar Alumno</button>
      </div>
    </form>
  </div>
</div>
