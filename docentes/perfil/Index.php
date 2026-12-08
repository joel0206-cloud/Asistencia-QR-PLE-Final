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
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.25rem; align-items: start;">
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

  <section class="teacher-profile-card" aria-label="Seguridad de la cuenta" style="display: flex; flex-direction: column; justify-content: space-between; gap: 1.25rem;">
    <div>
      <h3 style="margin: 0 0 0.35rem 0; font-size: 1.05rem; font-weight: 700; color: var(--text-main);">Seguridad de la cuenta</h3>
      <p style="margin: 0; font-size: 0.88rem; color: var(--text-muted);">Actualiza tu contraseña de acceso al portal docente.</p>
    </div>
    <div>
      <a href="../CambiarContrasena.php" class="teacher-primary-button" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
          <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
        </svg>
        <span>Cambiar contraseña</span>
      </a>
    </div>
  </section>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../Pie.php'; ?>

