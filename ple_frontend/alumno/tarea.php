<?php

/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/alumno/tarea.php
 *
 * Responsabilidad: Vista de Detalle de Tarea para el Alumno (TAREA 2 y TAREA 3 - RF6).
 * Reutiliza el CSS Grid (3fr Izquierda | 2fr Derecha):
 * - Columna Izquierda (3fr - Consumo): Título, ponderación, fecha límite, <hr>,
 *   instrucciones y contenedor "Material de Apoyo" con tarjetas descargables.
 * - Columna Derecha (2fr - Acción): Panel "Tu trabajo" con control condicional PHP
 *   (if/else) entre Estado "No entregado" y Estado "Entregado".
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_alumno.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/AlumnoPLE.php';
require_once __DIR__ . '/../../ple_backend/modelos/Actividad.php';

// 1. Capturar el ID de la actividad desde la URL y la matrícula desde la sesión
$idActividad     = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$matriculaAlumno = trim((string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id'] ?? ''));

if (!$idActividad || $matriculaAlumno === '') {
  header('Location: index.php');
  exit;
}

// Persistir en sesión la actividad activa para evitar usar <input type="hidden">
$_SESSION['ple_actividad_activa_id'] = $idActividad;

// 2. Consultar detalle integral de la tarea, materiales del docente, entrega y calificación (TAREA 3)
$detalleTarea = Actividad::obtenerDetalleParaAlumno($pdo, $idActividad, $matriculaAlumno);
$actividad    = $detalleTarea['actividad'];
$materiales   = $detalleTarea['materiales'];
$entrega      = $detalleTarea['entrega'];
$yaEntregado  = $detalleTarea['entregado'];
$calificacion = $detalleTarea['calificacion'];
$yaCalificado = $detalleTarea['calificado'];

if ($actividad === null || !AlumnoPLE::estaInscritoEnCurso($pdo, $matriculaAlumno, (int) $actividad['curso_id'])) {
  header('Location: index.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title><?= htmlspecialchars($actividad['titulo'], ENT_QUOTES, 'UTF-8') ?> | Portal Alumno PLE</title>
  <link rel="stylesheet" href="../assets/css/style_docente.css">
</head>

<body>
  <div class="ple-sidebar-overlay" id="pleOverlay"></div>

  <header class="ple-topbar">
    <div class="ple-topbar-left">
      <button type="button" class="ple-menu-btn" aria-label="Alternar menú lateral">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <line x1="3" y1="12" x2="21" y2="12"></line>
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
      </button>
      <div class="ple-topbar-brand" style="display: flex; align-items: center; gap: 0.75rem; margin-left: 1rem;">
        <h2 style="margin: 0; font-size: 1.25rem; color: #334155;">Plataforma PLE</h2>
        <span style="font-size: 0.85rem; color: #64748b; margin-top: 0.2rem;">Portal Alumno</span>
      </div>
    </div>

    <div class="ple-topbar-right">
      <div class="ple-avatar"
        title="<?= htmlspecialchars((string) ($usuarioSesion['nombre_completo'] ?? 'Alumno'), ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars((string) ($usuarioSesion['iniciales'] ?? 'AL'), ENT_QUOTES, 'UTF-8') ?>
      </div>
    </div>
  </header>

  <!-- TAREA 1: Sidebar del Alumno (Solo "Inicio" y "Mis Cursos") -->
  <?php require_once __DIR__ . '/../includes/sidebar_alumno.php'; ?>

  <div class="ple-content-area">
    <main class="ple-main-content">
      <div style="margin-bottom: 1.25rem;">
        <a href="index.php" class="ple-btn-clonar" style="text-decoration: none;">
          &larr; Volver a Mis Cursos
        </a>
      </div>

      <!-- =====================================================================
           TAREA 2: Contenedor Principal de Detalle de Tarea (Grid 3fr / 2fr)
           ===================================================================== -->
      <article class="ple-tema-card">
        <div class="ple-tarea-row">
          <!-- Columna Izquierda (3fr - Consumo): Título, Ponderación, Fecha Límite, <hr>, Instrucciones y Material de Apoyo -->
          <div class="ple-tarea-info">
            <span style="font-size: 0.8rem; font-weight: 700; color: #0284c7; text-transform: uppercase;">
              <?= htmlspecialchars($actividad['tema_titulo'], ENT_QUOTES, 'UTF-8') ?>
            </span>

            <h2 style="margin: 0.15rem 0 0.5rem 0; font-size: 1.45rem; color: #0f172a;">
              <?= htmlspecialchars($actividad['titulo'], ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <div class="ple-tarea-metricas">
              <span class="ple-metrica-item">
                Ponderación:
                <strong><?= number_format((float) $actividad['ponderacion'], 0) ?>%</strong>
              </span>
              <span class="ple-metrica-item">
                Fecha límite:
                <strong><?= htmlspecialchars($actividad['fecha_limite'], ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>

            <hr class="ple-alumno-hr">

            <div class="ple-tarea-instrucciones">
              <?php if (trim($actividad['descripcion']) !== ''): ?>
                <p style="margin: 0; white-space: pre-line;">
                  <?= htmlspecialchars($actividad['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                </p>
              <?php else: ?>
                <p class="ple-sin-material">El docente no añadió instrucciones adicionales para esta
                  actividad.</p>
              <?php endif; ?>
            </div>

            <!-- Contenedor "Material de Apoyo" debajo de las instrucciones -->
            <section class="ple-material-apoyo-box" aria-label="Material de Apoyo">
              <h3 class="ple-material-apoyo-titulo">Material de Apoyo</h3>

              <?php if (empty($materiales)): ?>
                <p class="ple-sin-material">No hay archivos de apoyo adjuntos por el docente.</p>
              <?php else: ?>
                <?php foreach ($materiales as $material): ?>
                  <?php
                  $extRaw = strtolower(trim((string) ($material['tipo_archivo'] ?: pathinfo((string) $material['nombre_archivo'], PATHINFO_EXTENSION))));
                  $esPdf  = ($extRaw === 'pdf');
                  $claseIcono = $esPdf ? 'ple-icono-pdf' : 'ple-icono-word';
                  $etiquetaTipo = match ($extRaw) {
                    'pdf'         => 'PDF • Descargar recurso',
                    'doc', 'docx' => 'Documento Word • Descargar recurso',
                    'ppt', 'pptx' => 'Presentación PPT • Descargar recurso',
                    'xls', 'xlsx' => 'Hoja de Cálculo • Descargar recurso',
                    default       => strtoupper($extRaw !== '' ? $extRaw : 'ARCHIVO') . ' • Descargar recurso',
                  };
                  $urlDescarga = '../../' . ltrim((string) $material['ruta'], '/');
                  ?>
                  <a href="<?= htmlspecialchars($urlDescarga, ENT_QUOTES, 'UTF-8') ?>"
                    download="<?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>"
                    class="ple-material-item ple-material-link">
                    <div class="ple-material-icono <?= $claseIcono ?>" aria-hidden="true">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="12" y1="18" x2="12" y2="12"></line>
                        <polyline points="9 15 12 18 15 15"></polyline>
                      </svg>
                    </div>
                    <div class="ple-material-info">
                      <p class="ple-material-nombre"
                        title="<?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>
                      </p>
                      <p class="ple-material-tipo">
                        <?= htmlspecialchars($etiquetaTipo, ENT_QUOTES, 'UTF-8') ?>
                      </p>
                    </div>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            </section>
          </div>

          <!-- Columna Derecha (2fr - Acción): Panel "Tu trabajo" con 3 Estados (No entregado | Entregado | Calificado) -->
          <div class="ple-tarea-materiales">
            <div class="ple-tu-trabajo-header">
              <h3 class="ple-tu-trabajo-titulo">Tu trabajo</h3>
              <?php if ($yaCalificado): ?>
                <span class="ple-badge-estado-alumno calificado">Calificado</span>
              <?php elseif ($yaEntregado): ?>
                <span class="ple-badge-estado-alumno entregado">Entregado</span>
              <?php else: ?>
                <span class="ple-badge-estado-alumno pendiente">Sin entregar</span>
              <?php endif; ?>
            </div>

            <?php if (!$yaEntregado): ?>
              <!-- ESTADO A: "No entregado" (Input file + Botón primario "Marcar como Completado / Entregar") -->
              <form
                action="../../ple_backend/controladores/EntregaControlador.php?accion=entregar&amp;id_actividad=<?= (int) $actividad['actividad_id'] ?>"
                method="POST" enctype="multipart/form-data"
                style="display: flex; flex-direction: column; gap: 1rem;">
                <label for="archivo_entrega" class="ple-file-dropzone">
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0284c7"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="17 8 12 3 7 8"></polyline>
                    <line x1="12" y1="3" x2="12" y2="15"></line>
                  </svg>
                  <span>Adjuntar archivo de tu tarea</span>
                  <input type="file" id="archivo_entrega" name="archivo_entrega"
                    accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.zip" required
                    class="ple-file-input">
                </label>

                <button type="submit" class="ple-btn-aula ple-btn-submit"
                  style="width: 100%; justify-content: center; padding: 0.65rem 1rem;">
                  Marcar como Completado / Entregar
                </button>
              </form>
            <?php else: ?>
              <!-- Archivo subido por el alumno -->
              <div class="ple-material-item">
                <div class="ple-material-icono ple-icono-word" aria-hidden="true">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <polyline points="9 15 11 17 15 13"></polyline>
                  </svg>
                </div>
                <div class="ple-material-info">
                  <p class="ple-material-nombre"
                    title="<?= htmlspecialchars((string) ($entrega['nombre_archivo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars((string) ($entrega['nombre_archivo'] ?? 'Archivo entregado'), ENT_QUOTES, 'UTF-8') ?>
                  </p>
                  <p class="ple-material-tipo">
                    Enviado:
                    <?= htmlspecialchars((string) ($entrega['fecha_entrega'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                  </p>
                </div>
              </div>

              <?php if ($yaCalificado && $calificacion !== null): ?>
                <!-- ESTADO C: "Calificado" (Reemplaza el botón de "Anular entrega" por la calificación y retroalimentación del docente) -->
                <div class="ple-calificacion-alumno-card">
                  <div class="ple-calificacion-alumno-top">
                    <span class="ple-calificacion-alumno-label">Calificación obtenida</span>
                    <span class="ple-calificacion-alumno-nota">
                      <?= number_format((float) $calificacion['nota'], 0) ?> <small>/ 100</small>
                    </span>
                  </div>

                  <?php if (trim((string) $calificacion['comentario']) !== ''): ?>
                    <div class="ple-calificacion-alumno-feedback">
                      <strong>Retroalimentación del docente:</strong>
                      <p><?= htmlspecialchars((string) $calificacion['comentario'], ENT_QUOTES, 'UTF-8') ?>
                      </p>
                    </div>
                  <?php endif; ?>

                  <span class="ple-calificacion-alumno-lock">
                    Entrega evaluada.
                  </span>
                </div>
              <?php else: ?>
                <!-- ESTADO B: "Entregado sin calificar" (Permite "Anular entrega") -->
                <form
                  action="../../ple_backend/controladores/EntregaControlador.php?accion=anular&amp;id_actividad=<?= (int) $actividad['actividad_id'] ?>"
                  method="POST" style="margin: 0;">
                  <button type="submit" class="ple-btn-outline-danger">
                    Anular entrega
                  </button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </article>
    </main>
  </div>

  <script>
    const menuBtn = document.querySelector('.ple-menu-btn');
    const sidebar = document.querySelector('.ple-sidebar');
    const overlay = document.getElementById('pleOverlay');
    const body = document.body;

    if (menuBtn && sidebar && overlay) {
      menuBtn.addEventListener('click', () => {
        if (window.innerWidth <= 992) {
          sidebar.classList.toggle('open');
          overlay.classList.toggle('open');
        } else {
          body.classList.toggle('sidebar-collapsed');
        }
      });

      overlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('open');
      });
    }
  </script>
</body>

</html>