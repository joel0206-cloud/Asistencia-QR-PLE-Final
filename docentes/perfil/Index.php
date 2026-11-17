<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../ConsultasDocente.php';

$seccionActiva = 'perfil';
$tituloPagina = 'Mi perfil';
$subtituloPagina = 'Información de tu cuenta';
$migasDocente = [['texto' => 'Mi perfil']];
$perfil = obtenerPerfilDocente($pdo, (string) $usuarioSesion['numero_docente']);

require __DIR__ . '/../Cabecera.php';
?>
<section class="teacher-page-heading">
  <span class="section-title-tag">Cuenta docente</span>
  <h2>Mi información</h2>
  <p>Los datos son administrados por Coordinación. Solicita apoyo si necesitas una corrección.</p>
</section>

<?php if ($perfil === null): ?>
  <section class="teacher-empty-state teacher-error-state">
    <strong>No se pudo consultar tu perfil.</strong>
    <p>Contacta a Coordinación para revisar tu registro.</p>
  </section>
<?php else: ?>
  <section class="teacher-profile-card">
    <div class="teacher-profile-summary">
      <span class="teacher-profile-large-avatar" aria-hidden="true"><?= htmlspecialchars((string) $usuarioSesion['iniciales'], ENT_QUOTES, 'UTF-8') ?></span>
      <div>
        <h3><?= htmlspecialchars(trim((string) $perfil['nombre'] . ' ' . (string) $perfil['apellido_paterno'] . ' ' . (string) ($perfil['apellido_materno'] ?? '')), ENT_QUOTES, 'UTF-8') ?></h3>
        <span class="teacher-status-active"><?= htmlspecialchars((string) $perfil['estado'], ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    </div>
    <dl class="teacher-profile-data">
      <div>
        <dt>Número de docente</dt>
        <dd><?= htmlspecialchars((string) $perfil['numero_identificador'], ENT_QUOTES, 'UTF-8') ?></dd>
      </div>
      <div>
        <dt>Correo institucional</dt>
        <dd><?= htmlspecialchars((string) $perfil['correo_institucional'], ENT_QUOTES, 'UTF-8') ?></dd>
      </div>
      <div>
        <dt>Teléfono</dt>
        <dd><?= htmlspecialchars((string) ($perfil['telefono'] ?: 'No registrado'), ENT_QUOTES, 'UTF-8') ?></dd>
      </div>
      <div>
        <dt>Cuenta creada</dt>
        <dd><?= htmlspecialchars(date('d/m/Y', strtotime((string) $perfil['fecha_registro'])), ENT_QUOTES, 'UTF-8') ?></dd>
      </div>
    </dl>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/../Pie.php'; ?>

