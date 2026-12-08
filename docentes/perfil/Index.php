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
  <?php
  $nombreCompletoPerfil = trim(
      (string) ($perfil['nombre'] ?? '')
      . ' ' . (string) ($perfil['apellido_paterno'] ?? '')
      . ' ' . (string) ($perfil['apellido_materno'] ?? '')
  );
  $estadoPerfil = trim((string) ($perfil['estado'] ?? 'Activo'));
  if ($estadoPerfil === '') {
      $estadoPerfil = 'Activo';
  }
  $esActivoPerfil = (strcasecmp($estadoPerfil, 'Activo') === 0);
  $fechaRegistroRaw = trim((string) ($perfil['fecha_registro'] ?? ''));
  $fechaRegistroFmt = ($fechaRegistroRaw !== '' && strtotime($fechaRegistroRaw) !== false)
      ? date('d/m/Y', (int) strtotime($fechaRegistroRaw))
      : 'No registrada';
  ?>
  <section class="teacher-profile-card teacher-profile-card--unified" aria-labelledby="tituloDatosPersonalesDocente">
    <div class="teacher-info-card-header">
      <h3 class="teacher-info-card-title" id="tituloDatosPersonalesDocente">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Datos Personales</span>
      </h3>
      <span class="teacher-profile-status-pill <?= $esActivoPerfil ? 'is-active' : 'is-inactive' ?>">
        <span class="status-dot" aria-hidden="true"></span>
        <span><?= htmlspecialchars($estadoPerfil, ENT_QUOTES, 'UTF-8') ?></span>
      </span>
    </div>

    <div class="teacher-info-rows">
      <div class="teacher-info-row">
        <span class="teacher-info-label">Número de docente</span>
        <span class="teacher-info-value is-mono"><?= htmlspecialchars((string) ($perfil['numero_identificador'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
      </div>

      <div class="teacher-info-row">
        <span class="teacher-info-label">Nombre completo</span>
        <span class="teacher-info-value"><?= htmlspecialchars($nombreCompletoPerfil, ENT_QUOTES, 'UTF-8') ?></span>
      </div>

      <div class="teacher-info-row">
        <span class="teacher-info-label">Correo institucional</span>
        <span class="teacher-info-value"><?= htmlspecialchars((string) ($perfil['correo_institucional'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
      </div>

      <div class="teacher-info-row">
        <span class="teacher-info-label">Teléfono de contacto</span>
        <span class="teacher-info-value"><?= !empty($perfil['telefono']) ? htmlspecialchars((string) $perfil['telefono'], ENT_QUOTES, 'UTF-8') : 'No registrado' ?></span>
      </div>

      <div class="teacher-info-row">
        <span class="teacher-info-label">Cuenta creada</span>
        <span class="teacher-info-value"><?= htmlspecialchars($fechaRegistroFmt, ENT_QUOTES, 'UTF-8') ?></span>
      </div>

      <div class="teacher-info-row teacher-info-row--security">
        <span class="teacher-info-label">Seguridad</span>
        <a href="../CambiarContrasena.php" class="teacher-profile-security-btn">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
          </svg>
          <span>Cambiar contraseña</span>
        </a>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/../Pie.php'; ?>

