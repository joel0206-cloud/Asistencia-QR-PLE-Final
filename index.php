<?php
/**
 * Pantalla de Bienvenida Institucional - ASISTENCIA QR
 * Archivo: index.php
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Si ya existe sesión activa, redirigir al panel correspondiente según el rol
if (estaAutenticado()) {
    $rol = obtenerRolSesion();
    if ($rol === 1) {
        header('Location: coordinador/PanelCoordinador.php');
        exit;
    } elseif ($rol === 2) {
        header('Location: docentes/panel_docente.php');
        exit;
    } elseif ($rol === 3) {
        header('Location: estudiante/mi_informacion.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bienvenido | Asistencia QR</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/compartido/global/login.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/global/login.css') ?>">
  <link rel="stylesheet" href="assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/assets/css/compartido/mobile.css') ?>">
</head>

<body>

  <div class="login-container">
    <div class="brand-header">
      <div class="brand-icon">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
          <rect x="4" y="4" width="16" height="6.5" rx="2" stroke="white" stroke-width="1.8"/>
          <circle cx="8.5" cy="7.25" r="1" fill="white"/>
          <circle cx="15.5" cy="7.25" r="1" fill="white"/>
          <rect x="4" y="13.5" width="16" height="6.5" rx="2" stroke="white" stroke-width="1.8"/>
          <circle cx="8.5" cy="16.75" r="1" fill="white"/>
          <circle cx="15.5" cy="16.75" r="1" fill="white"/>
        </svg>
      </div>
      <h1>Asistencia QR</h1>
      <p>Coordinación de Inglés</p>
    </div>

    <div class="section-heading">
      <h2>Bienvenido</h2>
      <p>Selecciona cómo deseas ingresar.</p>
    </div>

    <div class="welcome-options">
      <!-- Opción 1: Iniciar sesión -->
      <a href="login.php" class="welcome-option-card">
        <div class="welcome-option-icon">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ec4899" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <line x1="4" y1="12" x2="20" y2="12"></line>
            <polyline points="13 5 20 12 13 19"></polyline>
          </svg>
        </div>
        <div class="welcome-option-text">
          <h3>Iniciar sesión</h3>
          <p>Coordinador, docente y estudiante con cuenta</p>
        </div>
      </a>

      <!-- Opción 2: Ingresa tu matrícula -->
      <a href="matricula.php" class="welcome-option-card">
        <div class="welcome-option-icon">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
            <rect x="3" y="3" width="18" height="18" rx="2" stroke="#ec4899" stroke-width="2" fill="none"/>
            <rect x="7" y="7" width="10" height="10" fill="#ec4899"/>
          </svg>
        </div>
        <div class="welcome-option-text">
          <h3>Ingresa tu matrícula</h3>
          <p>Consulta y activa tu acceso de estudiante</p>
        </div>
      </a>
    </div>
  </div>

</body>

</html>
