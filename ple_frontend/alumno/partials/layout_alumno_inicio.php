<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/alumno/partials/layout_alumno_inicio.php
 *
 * Responsabilidad: Apertura del layout compartido para las vistas de escritorio
 * del Portal del Alumno PLE (index.php y tarea.php), integrando la barra superior
 * horizontal con los 4 accesos oficiales del Portal Estudiantil y la paleta
 * institucional verde/blanco (#087A3D, #F5F8F6, #FFFFFF, #DDE7E0).
 *
 * Variables opcionales que la vista puede definir antes de incluir este archivo:
 * @var string $tituloPaginaAlumno Título de la pestaña en <title>
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../../includes/auth_alumno.php';

$partesNombreLayoutAlumno = array_filter([
    $usuarioSesion['nombre'] ?? ($_SESSION['nombre'] ?? ''),
    $usuarioSesion['apellido_paterno'] ?? ($_SESSION['apellido_paterno'] ?? ''),
    $usuarioSesion['apellido_materno'] ?? ($_SESSION['apellido_materno'] ?? ''),
], static fn($p): bool => is_string($p) && trim($p) !== '');

$nombreCompletoRawAlumno = !empty($partesNombreLayoutAlumno)
    ? implode(' ', $partesNombreLayoutAlumno)
    : (string) ($usuarioSesion['nombre_completo'] ?? 'Alumno');

$nombreAlumnoHeader    = trim($nombreCompletoRawAlumno);
$inicialesAlumnoHeader = (string) ($usuarioSesion['iniciales'] ?? strtoupper(substr($nombreAlumnoHeader, 0, 2)));
$matriculaAlumnoHeader = trim((string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id'] ?? ''));

$tituloPaginaAlumno = (isset($tituloPaginaAlumno) && trim((string) $tituloPaginaAlumno) !== '')
    ? trim((string) $tituloPaginaAlumno)
    : 'Mis Cursos | Portal Alumno PLE';

$paginaActualAlumnoPle = basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? 'index.php'));
$rutaFisicaCssPle      = __DIR__ . '/../../assets/css/style_docente.css';
$versionCssPle         = is_file($rutaFisicaCssPle) ? (string) ((int) @filemtime($rutaFisicaCssPle)) : '1';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title><?= htmlspecialchars($tituloPaginaAlumno, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="../assets/css/style_docente.css?v=<?= htmlspecialchars($versionCssPle, ENT_QUOTES, 'UTF-8') ?>">
</head>

<body class="portal-alumno">
  <header class="ple-alumno-header">
    <div class="ple-alumno-header-inner">
      <!-- Lado Izquierdo: Identidad del Portal y Alumno en Sesión -->
      <div class="ple-alumno-brand">
        <div class="ple-alumno-brand-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
          </svg>
        </div>
        <div class="ple-alumno-brand-text">
          <span class="ple-alumno-brand-title">Plataforma PLE</span>
          <span class="ple-alumno-brand-subtitle">
            Portal Estudiantil &bull; <?= htmlspecialchars($nombreAlumnoHeader, ENT_QUOTES, 'UTF-8') ?>
            <?= $matriculaAlumnoHeader !== '' ? ' (' . htmlspecialchars($matriculaAlumnoHeader, ENT_QUOTES, 'UTF-8') . ')' : '' ?>
          </span>
        </div>
      </div>

      <!-- Centro / Derecha: Navegación Horizontal del Portal Estudiantil -->
      <nav class="ple-alumno-nav" aria-label="Navegación del portal estudiantil">
        <ul class="ple-alumno-nav-list">
          <li>
            <a href="../../estudiante/mi_informacion.php" class="ple-alumno-nav-link">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
              <span>Mi Información</span>
            </a>
          </li>
          <li>
            <a href="../../estudiante/asistencia/index.php" class="ple-alumno-nav-link">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
              </svg>
              <span>Pasar Asistencia</span>
            </a>
          </li>
          <li>
            <a href="index.php"
               class="ple-alumno-nav-link active"
               <?= $paginaActualAlumnoPle === 'index.php' ? 'aria-current="page"' : '' ?>>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
              </svg>
              <span>Plataforma PLE</span>
            </a>
          </li>
          <li>
            <a href="../../config/logout.php"
               class="ple-alumno-nav-link ple-alumno-nav-logout"
               title="Cerrar sesión del portal estudiantil">
              <span>Cerrar sesión</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
              </svg>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </header>

  <main class="ple-alumno-main" id="mis-cursos">
    <div class="ple-workspace">
