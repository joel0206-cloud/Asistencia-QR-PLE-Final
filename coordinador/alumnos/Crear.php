<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: Crear.php
 * Responsabilidad: Vista del modal de registro y controlador de creación de nuevos alumnos.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';

// Si la petición es POST, procesar la creación y redirigir
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $resultado = procesarCreacionAlumno($pdo);
    if ($resultado['exito']) {
        notificarCreacionExitosa('el alumno', $resultado['nombre'] ?? '');
    } else {
        notificarError($resultado['mensaje'] ?? 'Error al registrar el alumno.');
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
<!-- MODAL: REGISTRAR NUEVO ALUMNO                                   -->
<!-- ============================================================== -->
<div class="modal-alumnos" id="modalCrearAlumno" role="dialog" aria-modal="true" aria-labelledby="tituloModalCrear" aria-hidden="true">
  <div class="modal-contenido">
    <div class="modal-cabecera">
      <h3 id="tituloModalCrear">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
          <circle cx="8.5" cy="7" r="4"></circle>
          <line x1="20" y1="8" x2="20" y2="14"></line>
          <line x1="23" y1="11" x2="17" y2="11"></line>
        </svg>
        Registrar Nuevo Alumno
      </h3>
      <button type="button" class="btn-cerrar-modal" data-cerrar-modal aria-label="Cerrar modal">&times;</button>
    </div>

    <?php if (empty($carreras)): ?>
      <div class="modal-cuerpo">
        <div class="alerta-bloqueo-carreras">
          <p><strong>Operación no disponible:</strong> No existen carreras registradas en el catálogo. Debe registrar al menos una carrera técnica o licenciatura antes de poder dar de alta alumnos.</p>
        </div>
      </div>
      <div class="modal-pie">
        <button type="button" class="btn-cancelar" data-cerrar-modal>Entendido</button>
      </div>
    <?php else: ?>
      <form action="Crear.php" method="POST" id="formCrearAlumno">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="accion_crear_alumno" value="1">

        <div class="modal-cuerpo">
          <div class="grid-form">
            <div class="form-grupo col-12">
              <label for="crear_matricula">Matrícula Institucional <span class="campo-obligatorio">*</span></label>
              <input type="text" id="crear_matricula" name="matricula" required maxlength="30"
                placeholder="Ej. 22180024" pattern="[a-zA-Z0-9\-_]{3,30}"
                title="Entre 3 y 30 caracteres alfanuméricos">
              <small class="form-ayuda">Identificador único institucional. No podrá modificarse posteriormente.</small>
            </div>

            <div class="form-grupo col-12">
              <label for="crear_nombre">Nombre(s) <span class="campo-obligatorio">*</span></label>
              <input type="text" id="crear_nombre" name="nombre" required maxlength="50" placeholder="Ej. Juan Carlos">
            </div>

            <div class="form-grupo col-6">
              <label for="crear_apellido_paterno">Apellido Paterno <span class="campo-obligatorio">*</span></label>
              <input type="text" id="crear_apellido_paterno" name="apellido_paterno" required maxlength="50" placeholder="Ej. Pérez">
            </div>

            <div class="form-grupo col-6">
              <label for="crear_apellido_materno">Apellido Materno <span class="campo-obligatorio">*</span></label>
              <input type="text" id="crear_apellido_materno" name="apellido_materno" required maxlength="50" placeholder="Ej. Gómez">
            </div>

            <div class="form-grupo col-6">
              <label for="crear_correo_institucional">Correo Institucional <span class="campo-obligatorio">*</span></label>
              <input type="email" id="crear_correo_institucional" name="correo_institucional" required maxlength="100"
                placeholder="Ej. andresperez.0029@itsjc.edu.mx" title="Correo electrónico institucional del alumno">
            </div>

            <div class="form-grupo col-6">
              <label for="crear_telefono">Teléfono <span class="campo-obligatorio">*</span></label>
              <input type="tel" id="crear_telefono" name="telefono" required maxlength="15"
                placeholder="Ej. 972 232 2212" pattern="[0-9\s\+\-\(\)]{7,15}"
                title="Número telefónico de contacto (entre 7 y 15 dígitos)">
            </div>

            <div class="form-grupo col-12">
              <label for="crear_id_carrera">Carrera <span class="campo-obligatorio">*</span></label>
              <select id="crear_id_carrera" name="id_carrera" required>
                <option value="">-- Seleccione una carrera --</option>
                <?php foreach ($carreras as $c): ?>
                  <option value="<?= (int) $c['id_carrera'] ?>">
                    <?= htmlspecialchars($c['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-grupo col-4">
              <label for="crear_semestre_actual">Semestre <span class="campo-obligatorio">*</span></label>
              <input type="number" id="crear_semestre_actual" name="semestre_actual" min="1" max="14" value="1" required>
            </div>

            <div class="form-grupo col-4">
              <label for="crear_grupo_academico">Grupo <span class="campo-obligatorio">*</span></label>
              <input type="text" id="crear_grupo_academico" name="grupo_academico" maxlength="20" placeholder="Ej. TI-4A" required>
            </div>

            <div class="form-grupo col-4">
              <label for="crear_sede_modalidad">Modalidad <span class="campo-obligatorio">*</span></label>
              <select id="crear_sede_modalidad" name="sede_modalidad" required>
                <option value="">-- Seleccione modalidad --</option>
                <option value="Escolarizado" selected>Escolarizado</option>
                <option value="Sabatino">Sabatino</option>
              </select>
            </div>
          </div>
        </div>

        <div class="modal-pie">
          <button type="button" class="btn-cancelar" data-cerrar-modal>Cancelar</button>
          <button type="submit" class="btn-guardar">Guardar Alumno</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>
