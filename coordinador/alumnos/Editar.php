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
$carrerasEdicion = isset($pdo) ? obtenerCarreras($pdo, false) : ($carreras ?? []);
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
      <button type="button" class="btn-cerrar-modal" data-cerrar-modal aria-label="Cerrar modal">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <form action="Editar.php" method="POST" id="formEditarAlumno" class="form-validable" data-validar-form>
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
            <input type="text" id="edit_nombre" name="nombre" data-validar="nombre_persona" required maxlength="80">
          </div>

          <div class="form-grupo col-6">
            <label for="edit_apellido_paterno">Apellido Paterno <span class="campo-obligatorio">*</span></label>
            <input type="text" id="edit_apellido_paterno" name="apellido_paterno" data-validar="apellido_paterno" required maxlength="60">
          </div>

          <div class="form-grupo col-6">
            <label for="edit_apellido_materno">Apellido Materno <span class="campo-obligatorio">*</span></label>
            <input type="text" id="edit_apellido_materno" name="apellido_materno" data-validar="apellido_materno" required maxlength="60">
          </div>

          <div class="form-grupo col-6">
            <label for="edit_correo_institucional">Correo Institucional <span class="campo-obligatorio">*</span></label>
            <input type="email" id="edit_correo_institucional" name="correo_institucional" required maxlength="100"
              data-validar="correo_institucional" placeholder="Ej. 22180024@itsjc.edu.mx">
          </div>

          <div class="form-grupo col-6">
            <label for="edit_telefono">Teléfono <span class="campo-obligatorio">*</span></label>
            <input type="tel" id="edit_telefono" name="telefono" required maxlength="14"
              data-validar="telefono" placeholder="Ej. 972 109 2922"
              title="Número telefónico de 10 dígitos (ej. 972 109 2922)">
          </div>

          <div class="form-grupo col-12">
            <label for="edit_id_carrera">Carrera <span class="campo-obligatorio">*</span></label>
            <select id="edit_id_carrera" name="id_carrera" data-validar="select" data-etiqueta="una carrera" required>
              <option value="">-- Seleccione una carrera técnica o profesional --</option>
              <?php foreach ($carrerasEdicion as $c): ?>
                <?php $esCarreraInactiva = (($c['estado'] ?? 'Activo') !== 'Activo'); ?>
                <option value="<?= (int) $c['id_carrera'] ?>"
                  data-terminacion="<?= htmlspecialchars((string) ($c['codigo_terminacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                  data-estado-carrera="<?= htmlspecialchars((string) ($c['estado'] ?? 'Activo'), ENT_QUOTES, 'UTF-8') ?>"
                  <?= $esCarreraInactiva ? 'hidden disabled' : '' ?>>
                  <?= htmlspecialchars($c['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?><?= $esCarreraInactiva ? ' (Inactiva - Actual)' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-grupo col-4">
            <label for="edit_semestre_actual">Semestre <span class="campo-obligatorio">*</span></label>
            <select id="edit_semestre_actual" name="semestre_actual" data-validar="select" data-etiqueta="el semestre" required>
              <option value="">-- Semestre --</option>
              <?php for ($s = 1; $s <= 9; $s++): ?>
                <option value="<?= $s ?>"><?= $s ?>° Semestre</option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="form-grupo col-4">
            <label for="edit_sede_modalidad">Modalidad <span class="campo-obligatorio">*</span></label>
            <select id="edit_sede_modalidad" name="sede_modalidad" data-validar="select" data-etiqueta="la modalidad" required>
              <option value="">-- Seleccione modalidad --</option>
              <option value="Escolarizado">Escolarizado</option>
              <option value="Matías">Matías</option>
              <option value="Sayula">Sayula</option>
              <option value="Sabatino" style="display: none;">Sabatino (Heredado)</option>
            </select>
          </div>

          <div class="form-grupo col-4" id="contenedor_edit_grupo">
            <label for="edit_grupo_academico">Grupo Académico <span class="campo-obligatorio">*</span></label>
            <input type="text" id="edit_grupo_academico" name="grupo_academico" maxlength="30"
              placeholder="Ej. 202-A"
              data-validar="grupo_academico" data-etiqueta="el grupo académico"
              autocomplete="off" required>
            <input type="hidden" id="edit_id_grupo_academico" name="id_grupo_academico" value="">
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
