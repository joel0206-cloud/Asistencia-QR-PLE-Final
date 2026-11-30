<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/alumno/partials/layout_alumno_inicio.php
 *
 * Responsabilidad: Apertura del layout compartido para el Portal del Alumno PLE
 * (index.php y tarea.php), reutilizando directamente la barra superior flotante
 * del Portal Estudiantil (estudiante/menu.php) con su selector de Modo Claro/Oscuro
 * sincronizado por matrícula en localStorage.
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
require_once __DIR__ . '/../../../includes/notificaciones.php';

$matriculaAlumnoHeader = trim((string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id'] ?? ''));

$tituloPaginaAlumno = (isset($tituloPaginaAlumno) && trim((string) $tituloPaginaAlumno) !== '')
    ? trim((string) $tituloPaginaAlumno)
    : 'Actividades | Portal Estudiantil';

$rutaFisicaPanelEstCss = __DIR__ . '/../../../assets/css/estudiante/panel_estudiante.css';
$rutaFisicaMobileCss   = __DIR__ . '/../../../assets/css/compartido/mobile.css';
$rutaFisicaCssPle      = __DIR__ . '/../../assets/css/style_docente.css';

$verPanelEstCss = is_file($rutaFisicaPanelEstCss) ? (string) ((int) @filemtime($rutaFisicaPanelEstCss)) : '1';
$verMobileCss   = is_file($rutaFisicaMobileCss) ? (string) ((int) @filemtime($rutaFisicaMobileCss)) : '1';
$versionCssPle  = is_file($rutaFisicaCssPle) ? (string) ((int) @filemtime($rutaFisicaCssPle)) : '1';

$seccionActivaAlumno = 'ple';
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title><?= htmlspecialchars($tituloPaginaAlumno, ENT_QUOTES, 'UTF-8') ?></title>
  <script>
    (function () {
      try {
        var key = 'asistencia_qr_tema_r3_u' + encodeURIComponent(<?= json_encode($matriculaAlumnoHeader) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = key;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(key) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../assets/css/estudiante/panel_estudiante.css?v=<?= htmlspecialchars($verPanelEstCss, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= htmlspecialchars($verMobileCss, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="../assets/css/style_docente.css?v=<?= htmlspecialchars($versionCssPle, ENT_QUOTES, 'UTF-8') ?>">
</head>

<body class="portal-alumno portal-estudiante">
  <div class="student-portal-wrapper">
    <?= renderizarContenedorNotificaciones() ?>

    <!-- Menú de Navegación del Portal Estudiantil -->
    <?php require __DIR__ . '/../../../estudiante/menu.php'; ?>

    <main class="ple-alumno-main" id="mis-cursos">
      <div class="ple-workspace">
