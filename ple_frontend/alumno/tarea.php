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

// Formateo de fecha actual en español y datos del alumno para el Topbar
$diasSemanaTopbar = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$mesesTopbar      = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$diaNomTopbar     = $diasSemanaTopbar[(int) date('w')];
$diaNumTopbar     = date('j');
$mesNomTopbar     = $mesesTopbar[(int) date('n')];
$anioTopbar       = date('Y');
$fechaHoyEspPle   = "{$diaNomTopbar}, {$diaNumTopbar} de {$mesNomTopbar} de {$anioTopbar}";

$partesNombreTopbar = array_filter([
    $usuarioSesion['nombre'] ?? ($_SESSION['nombre'] ?? ''),
    $usuarioSesion['apellido_paterno'] ?? ($_SESSION['apellido_paterno'] ?? ''),
    $usuarioSesion['apellido_materno'] ?? ($_SESSION['apellido_materno'] ?? ''),
], static fn($p): bool => is_string($p) && trim($p) !== '');

$nombreCompletoRaw = !empty($partesNombreTopbar)
    ? implode(' ', $partesNombreTopbar)
    : (string) ($usuarioSesion['nombre_completo'] ?? 'ALUMNO');

$nombreAlumnoTopbar    = mb_strtoupper(trim($nombreCompletoRaw), 'UTF-8');
$inicialesAlumnoTopbar = (string) ($usuarioSesion['iniciales'] ?? 'AL');

// TAREA 2: Separación de Fecha y Hora de la actividad
$partesFechaLimite = explode(' ', trim((string) ($actividad['fecha_limite'] ?? '')));
$fechaLimpia       = $partesFechaLimite[0] ?? '';
$horaLimpia        = $partesFechaLimite[1] ?? '';

// TAREA 4: Guardián de Bloqueo por Fecha Límite, Entrega Tardía y Extensión Individual
$id_tarea             = (int) $actividad['actividad_id'];
$permiteEntregaTardia = (int) ($actividad['permite_entrega_tardia'] ?? 0);
$tzPle                = new DateTimeZone('America/Mexico_City');
$fechaActual          = new DateTime('now', $tzPle);
$fechaLimite          = new DateTime((string) $actividad['fecha_limite'], $tzPle);

$stmtExtensionAlumno = $pdo->prepare(
    'SELECT nueva_fecha_limite
       FROM extensiones_tarea
      WHERE id_tarea = :id_tarea
        AND matricula_alumno = :matricula
      LIMIT 1'
);
$stmtExtensionAlumno->execute([
    ':id_tarea'  => $id_tarea,
    ':matricula' => $matriculaAlumno,
]);
$filaExtension = $stmtExtensionAlumno->fetch(PDO::FETCH_ASSOC);

$tieneExtensionActiva = false;
if ($filaExtension && !empty($filaExtension['nueva_fecha_limite'])) {
    $fechaLimiteExtension = new DateTime((string) $filaExtension['nueva_fecha_limite'], $tzPle);
    if ($fechaActual <= $fechaLimiteExtension) {
        $tieneExtensionActiva = true;
    }
}

$entregaBloqueadaPorTiempo = ($fechaActual > $fechaLimite)
    && ($permiteEntregaTardia === 0)
    && !$tieneExtensionActiva;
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
          stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
      <div class="ple-user-widget">
        <!-- 1. Perfil del Alumno (Avatar + Rol + Nombre Completo) -->
        <div class="ple-user-profile">
          <div class="ple-avatar" aria-hidden="true">
            <?= htmlspecialchars($inicialesAlumnoTopbar, ENT_QUOTES, 'UTF-8') ?>
          </div>
          <div class="ple-user-info">
            <span class="ple-user-role">ALUMNO</span>
            <span class="ple-user-name"><?= htmlspecialchars($nombreAlumnoTopbar, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>

        <!-- 2. Fecha Actual en Español -->
        <div class="ple-user-date">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          <span><?= htmlspecialchars($fechaHoyEspPle, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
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
              <span class="ple-badge" style="gap: 0.35rem;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                  <line x1="16" y1="2" x2="16" y2="6"></line>
                  <line x1="8" y1="2" x2="8" y2="6"></line>
                  <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                Fecha: <?= htmlspecialchars($fechaLimpia, ENT_QUOTES, 'UTF-8') ?>
              </span>
              <span class="ple-badge" style="gap: 0.35rem;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                Hora: <?= htmlspecialchars($horaLimpia, ENT_QUOTES, 'UTF-8') ?>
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
                  $extension = strtolower(trim((string) ($material['tipo_archivo'] ?: pathinfo((string) $material['nombre_archivo'], PATHINFO_EXTENSION))));
                  $esPdf      = ($extension === 'pdf');
                  $claseIcono = $esPdf ? 'ple-icono-pdf' : 'ple-icono-word';
                  $etiquetaTipo = match ($extension) {
                    'pdf'                => 'PDF • Previsualizar recurso',
                    'jpg', 'jpeg', 'png' => 'Imagen • Previsualizar recurso',
                    'doc', 'docx'        => 'Documento Word • Ver recurso',
                    'ppt', 'pptx'        => 'Presentación PPT • Ver recurso',
                    'xls', 'xlsx'        => 'Hoja de Cálculo • Ver recurso',
                    default              => strtoupper($extension !== '' ? $extension : 'ARCHIVO') . ' • Ver recurso',
                  };
                  $rutaArchivo = !empty($material['ruta'])
                    ? '../../' . ltrim((string) $material['ruta'], '/')
                    : '';
                  ?>
                  <a href="#"
                    class="ple-material-item ple-material-link btn-previsualizar"
                    data-url="<?= htmlspecialchars($rutaArchivo, ENT_QUOTES, 'UTF-8') ?>"
                    data-tipo="<?= htmlspecialchars($extension, ENT_QUOTES, 'UTF-8') ?>"
                    data-nombre="<?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>">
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
              <?php if ($entregaBloqueadaPorTiempo): ?>
                <!-- Guardián de Bloqueo: Tiempo expirado sin entrega tardía ni extensión activa -->
                <div class="ple-alert ple-alert-danger">El tiempo de entrega ha expirado y esta actividad no admite entregas fuera de tiempo.</div>
              <?php else: ?>
                <!-- ESTADO A: "No entregado" (Input file + Botón primario "Marcar como Completado / Entregar") -->
                <form id="formEntregarTareaAlumno"
                  action="../../ple_backend/controladores/EntregaControlador.php?accion=entregar&amp;id_actividad=<?= (int) $actividad['actividad_id'] ?>"
                  method="POST" enctype="multipart/form-data" novalidate data-validar-ple
                  style="display: flex; flex-direction: column; gap: 1rem;">
                  <div class="ple-form-group" style="margin-bottom: 0;">
                    <label for="archivo_entrega" class="ple-file-dropzone">
                      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0284c7"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                      </svg>
                      <span>Adjuntar archivo de tu tarea</span>
                      <input type="file" id="archivo_entrega" name="archivo_entrega"
                        accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.zip"
                        data-validar="requerido" class="ple-file-input">
                    </label>
                    <div class="ple-error-msg"></div>
                  </div>

                  <button type="submit" class="ple-btn-aula ple-btn-submit"
                    style="width: 100%; justify-content: center; padding: 0.65rem 1rem;">
                    Marcar como Completado / Entregar
                  </button>
                </form>
              <?php endif; ?>
            <?php else: ?>
              <?php
              $nombreEntregaAlumno = (string) ($entrega['nombre_archivo'] ?? 'Archivo entregado');
              $rutaEntregaAlumno   = !empty($entrega['archivos_ruta'])
                ? '../../' . ltrim((string) $entrega['archivos_ruta'], '/')
                : '';
              $extEntregaAlumno    = strtolower(pathinfo($nombreEntregaAlumno, PATHINFO_EXTENSION));
              $claseIconoEntrega   = ($extEntregaAlumno === 'pdf') ? 'ple-icono-pdf' : 'ple-icono-word';
              ?>
              <!-- Archivo subido por el alumno (con soporte de previsualización en modal) -->
              <a href="#"
                class="ple-material-item ple-material-link btn-previsualizar"
                data-url="<?= htmlspecialchars($rutaEntregaAlumno, ENT_QUOTES, 'UTF-8') ?>"
                data-tipo="<?= htmlspecialchars($extEntregaAlumno, ENT_QUOTES, 'UTF-8') ?>"
                data-nombre="<?= htmlspecialchars($nombreEntregaAlumno, ENT_QUOTES, 'UTF-8') ?>">
                <div class="ple-material-icono <?= $claseIconoEntrega ?>" aria-hidden="true">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <polyline points="9 15 11 17 15 13"></polyline>
                  </svg>
                </div>
                <div class="ple-material-info">
                  <p class="ple-material-nombre"
                    title="<?= htmlspecialchars($nombreEntregaAlumno, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($nombreEntregaAlumno, ENT_QUOTES, 'UTF-8') ?>
                  </p>
                  <p class="ple-material-tipo">
                    Enviado:
                    <?= htmlspecialchars((string) ($entrega['fecha_entrega'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                  </p>
                </div>
              </a>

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

  <!-- =====================================================================
       TAREA 3: Modal Global de Previsualización de Archivos (#modalPreviewAlumno)
       ===================================================================== -->
  <div class="ple-modal-overlay" id="modalPreviewAlumno" role="dialog" aria-modal="true" aria-labelledby="tituloModalPreview">
    <div class="ple-modal" style="max-width: 960px; width: 95%; height: 85vh; display: flex; flex-direction: column; padding: 1.25rem;">
      <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding-bottom: 0.85rem; border-bottom: 1px solid #e2e8f0; margin-bottom: 0.85rem;">
        <h3 id="tituloModalPreview" class="ple-modal-title" style="margin: 0; font-size: 1.05rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
          Previsualización de archivo
        </h3>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
          <a id="btnDescargarModalPreview" href="#" download class="ple-btn-primary" style="padding: 0.4rem 0.85rem; text-decoration: none; font-size: 0.9rem; display: flex; align-items: center; gap: 0.3rem;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
            Descargar
          </a>
          <button type="button" id="btnCerrarModalPreview" class="ple-btn-secondary" style="padding: 0.4rem 0.85rem;">
            Cerrar &times;
          </button>
        </div>
      </div>

      <div class="ple-calificar-visor" style="flex: 1; width: 100%; height: 100%; min-height: 0; display: flex; flex-direction: column;">
        <iframe id="iframePreview" class="ple-preview-iframe" src="about:blank" title="Vista previa del archivo" style="width: 100%; height: 100%; border: none; flex: 1;"></iframe>

        <div id="boxDescargaPreview" class="ple-preview-descarga-box" style="display: none;">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="12" y1="18" x2="12" y2="12"></line>
            <polyline points="9 15 12 18 15 15"></polyline>
          </svg>
          <p id="msgFormatoNoSoportado" style="margin: 0; color: #334155; font-size: 0.95rem; font-weight: 600;">
            Este formato de archivo no admite vista previa integrada en el navegador.
          </p>
          <a id="btnDescargaAlternativaPreview" href="#" download class="ple-btn-aula" style="margin-top: 0.5rem;">
            Descargar archivo
          </a>
        </div>
      </div>
    </div>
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

    // TAREA 3: Lógica Vanilla JS para Previsualización de Archivos (.btn-previsualizar)
    const modalPreviewAlumno = document.getElementById('modalPreviewAlumno');
    const iframePreview = document.getElementById('iframePreview');
    const boxDescargaPreview = document.getElementById('boxDescargaPreview');
    const btnDescargaAlternativa = document.getElementById('btnDescargaAlternativaPreview');
    const btnDescargarModalPreview = document.getElementById('btnDescargarModalPreview');
    const tituloModalPreview = document.getElementById('tituloModalPreview');
    const btnCerrarModalPreview = document.getElementById('btnCerrarModalPreview');
    const botonesPrevisualizar = document.querySelectorAll('.btn-previsualizar');

    function cerrarModalPreviewAlumno() {
      if (!modalPreviewAlumno) return;
      modalPreviewAlumno.classList.remove('active');
      if (iframePreview) {
        iframePreview.src = 'about:blank';
      }
      if (btnDescargarModalPreview) {
        btnDescargarModalPreview.href = '#';
      }
    }

    botonesPrevisualizar.forEach((boton) => {
      boton.addEventListener('click', (e) => {
        e.preventDefault();

        const url = (boton.getAttribute('data-url') || '').trim();
        const tipo = (boton.getAttribute('data-tipo') || '').trim().toLowerCase().replace(/^\./, '');
        const nombre = (boton.getAttribute('data-nombre') || 'Vista previa del archivo').trim();

        if (!url || !modalPreviewAlumno) {
          return;
        }

        if (btnDescargarModalPreview) {
          btnDescargarModalPreview.href = url;
          btnDescargarModalPreview.setAttribute('download', nombre);
        }

        if (tituloModalPreview) {
          tituloModalPreview.textContent = nombre;
        }

        const formatosPrevisualizables = ['pdf', 'jpg', 'jpeg', 'png'];

        if (formatosPrevisualizables.includes(tipo)) {
          if (boxDescargaPreview) boxDescargaPreview.style.display = 'none';
          if (iframePreview) {
            iframePreview.style.display = 'block';
            iframePreview.src = url;
          }
          modalPreviewAlumno.classList.add('active');
        } else {
          if (iframePreview) {
            iframePreview.src = 'about:blank';
            iframePreview.style.display = 'none';
          }
          if (btnDescargaAlternativa) {
            btnDescargaAlternativa.href = url;
            btnDescargaAlternativa.setAttribute('download', nombre);
          }
          if (boxDescargaPreview) {
            boxDescargaPreview.style.display = 'flex';
          }
          modalPreviewAlumno.classList.add('active');
        }
      });
    });

    if (btnCerrarModalPreview) {
      btnCerrarModalPreview.addEventListener('click', cerrarModalPreviewAlumno);
    }

    if (modalPreviewAlumno) {
      modalPreviewAlumno.addEventListener('click', (e) => {
        if (e.target === modalPreviewAlumno) {
          cerrarModalPreviewAlumno();
        }
      });
    }
  </script>
  <script src="../assets/js/ple_validaciones.js"></script>
</body>

</html>