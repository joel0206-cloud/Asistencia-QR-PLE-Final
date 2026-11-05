<?php

/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/aula.php
 *
 * Responsabilidad: Vista de detalle del curso (Aula Virtual) donde el docente
 * gestiona temas, actividades y materiales didácticos conectados a la BD.
 */

declare(strict_types=1);

// 1. Verificar sesión del docente
require_once __DIR__ . '/../../includes/auth_docente.php';

// 2. Conexión a Base de Datos, Fachada del Curso y Modelos Active Record
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';
require_once __DIR__ . '/../../ple_backend/modelos/Tema.php';
require_once __DIR__ . '/../../ple_backend/modelos/Actividad.php';
require_once __DIR__ . '/../../ple_backend/modelos/Material.php';
require_once __DIR__ . '/../../ple_backend/modelos/Entrega.php';

// 3. Capturar y validar el ID del curso desde la URL
$idCurso = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idCurso) {
  header('Location: index.php');
  exit;
}

// Persistir en sesión del servidor el curso activo para evitar enviarlo por inputs ocultos
$_SESSION['ple_curso_activo_id'] = $idCurso;

// 4. Obtener el detalle del curso y sus temas
$curso = \Ple\Fachadas\Curso::obtenerPorId($pdo, $idCurso);
$tituloCurso = $curso !== null
  ? sprintf('%s — Grupo %s', $curso['nivel_idioma'], $curso['nombre_grupo'])
  : 'Detalle del Curso';
$totalAlumnosGrupo = (int) ($curso['total_alumnos'] ?? 0);
$temasAula = Tema::obtenerPorCurso($pdo, $idCurso);
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title><?= htmlspecialchars($tituloCurso, ENT_QUOTES, 'UTF-8') ?> | Portal Docente PLE</title>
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
        <span style="font-size: 0.85rem; color: #64748b; margin-top: 0.2rem;">Portal Docente</span>
      </div>
    </div>

    <div class="ple-topbar-right">
      <div class="ple-avatar" title="Docente PLE">
        <?= htmlspecialchars((string) ($usuarioSesion['iniciales'] ?? 'DC'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
  </header>

  <?php require_once __DIR__ . '/../includes/sidebar_docente.php'; ?>

  <div class="ple-content-area">
    <main class="ple-main-content">
      <div class="ple-aula-banner">
        <h2><?= htmlspecialchars($curso['nivel_idioma'] ?? 'Curso') ?> &mdash; Grupo
          <?= htmlspecialchars($curso['nombre_grupo'] ?? 'A') ?></h2>
        <p><?= htmlspecialchars($curso['nombre_curso'] ?? 'Gestión del Aula Virtual') ?> &bull; Periodo:
          <?= htmlspecialchars($curso['nombre_periodo'] ?? 'Actual') ?></p>
      </div>

      <!-- Barra de Herramientas del Aula -->
      <div
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 1rem;">
        <div>
          <span
            style="font-weight: 600; color: #0284c7; border-bottom: 2px solid #0284c7; padding-bottom: 1rem;">Trabajo
            de clase</span>
        </div>

        <button type="button" id="btnCrearTema" class="ple-btn-aula" style="border: none; cursor: pointer;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
            stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Crear Tema
        </button>
      </div>

      <!-- Listado de Temas o Empty State -->
      <?php if (empty($temasAula)): ?>
        <div class="ple-empty-state" style="margin-top: 4rem; font-style: normal;">
          <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"
            stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
          </svg>
          <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">Aquí podrás asignar trabajos</h3>
          <p style="margin: 0; color: #64748b; font-size: 0.95rem;">Puedes añadir temas, actividades y material de
            apoyo para tus alumnos.</p>
        </div>
      <?php else: ?>
        <?php foreach ($temasAula as $tema): ?>
          <?php
          $idTemaActual = (int) $tema['id_tema'];
          $actividades  = Actividad::obtenerPorTema($pdo, $idTemaActual);
          ?>
          <article class="ple-tema-card">
            <!-- Cabecera del Tema -->
            <header class="ple-tema-header">
              <div class="ple-tema-header-info">
                <h3><?= htmlspecialchars($tema['titulo'] ?? 'Sin título', ENT_QUOTES, 'UTF-8') ?></h3>
                <?php if (!empty($tema['descripcion'])): ?>
                  <p>
                    <?= htmlspecialchars((string) $tema['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                  </p>
                <?php endif; ?>
              </div>

              <button type="button" class="ple-btn-aula ple-btn-submit btn-crear-tarea"
                data-id-tema="<?= $idTemaActual ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                  stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="12" y1="5" x2="12" y2="19"></line>
                  <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Crear tarea
              </button>
            </header>

            <!-- Listado Dinámico de Actividades (Tareas) del Tema -->
            <?php if (empty($actividades)): ?>
              <div class="tema-vacio">
                No hay tareas asignadas en este tema aún. Haz clic en + Crear tarea para agregar
                una actividad.
              </div>
            <?php else: ?>
              <?php foreach ($actividades as $actividad): ?>
                <?php
                $idActividadActual = (int) $actividad['id_actividad'];
                $materiales        = Material::obtenerPorActividad($pdo, $idActividadActual);
                $entregasActividad = Entrega::obtenerPorActividad($pdo, $idActividadActual);
                $totalEntregas     = count($entregasActividad);
                ?>
                <!-- Fila de Tarea (Grid 3fr Izquierda | 2fr Derecha) -->
                <div class="ple-tarea-row">
                  <!-- Columna Izquierda (3/5): Información de la Tarea -->
                  <div class="ple-tarea-info">
                    <h3 class="ple-tarea-titulo">
                      <?= htmlspecialchars($actividad['titulo'] ?? 'Sin título', ENT_QUOTES, 'UTF-8') ?></h3>
                    <?php if (!empty($actividad['descripcion'])): ?>
                      <p class="ple-tarea-instrucciones">
                        <?= htmlspecialchars((string) $actividad['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                      </p>
                    <?php endif; ?>
                    <div class="ple-tarea-metricas">
                      <span class="ple-metrica-item">
                        Valor:
                        <strong><?= number_format((float) ($actividad['valor_porcentaje'] ?? 0), 0) ?>%</strong>
                      </span>
                      <span class="ple-metrica-item">
                        Entregas: <strong><?= $totalEntregas ?> / <?= $totalAlumnosGrupo ?></strong> alumnos
                      </span>
                    </div>
                  </div>

                  <!-- Columna Derecha (2/5): Gestión de Material Didáctico -->
                  <div class="ple-tarea-materiales">
                    <?php if (empty($materiales)): ?>
                      <p class="ple-sin-material">
                        Sin material didáctico adjunto.
                      </p>
                    <?php else: ?>
                      <?php foreach ($materiales as $material): ?>
                        <?php
                        $extRaw = strtolower(trim((string) ($material['tipo_archivo'] ?? pathinfo((string) $material['nombre_archivo'], PATHINFO_EXTENSION))));
                        $esPdf  = ($extRaw === 'pdf');
                        $claseIcono = $esPdf ? 'ple-icono-pdf' : 'ple-icono-word';
                        $etiquetaTipo = match ($extRaw) {
                          'pdf'          => 'PDF',
                          'doc', 'docx'  => 'Documento Word',
                          'ppt', 'pptx'  => 'Presentación PPT',
                          'xls', 'xlsx'  => 'Hoja de Cálculo',
                          default        => strtoupper($extRaw !== '' ? $extRaw : 'ARCHIVO'),
                        };
                        ?>
                        <div class="ple-material-item">
                          <div class="ple-material-icono <?= $claseIcono ?>" aria-hidden="true">
                            <?php if ($esPdf): ?>
                              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                              </svg>
                            <?php else: ?>
                              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="12" y1="18" x2="12" y2="12"></line>
                                <line x1="9" y1="15" x2="15" y2="15"></line>
                              </svg>
                            <?php endif; ?>
                          </div>
                          <div class="ple-material-info">
                            <p class="ple-material-nombre"
                              title="<?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>">
                              <?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="ple-material-tipo"><?= htmlspecialchars($etiquetaTipo, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- Botones Compactos Alineados Horizontalmente -->
                    <div class="ple-material-acciones">
                      <button type="button" class="ple-btn-subir-sm btn-subir-material"
                        data-id-actividad="<?= $idActividadActual ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                          stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                          <line x1="12" y1="5" x2="12" y2="19"></line>
                          <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Subir
                      </button>

                      <?php if (!empty($materiales)): ?>
                        <?php $ultimoMaterial = end($materiales); ?>
                        <form
                          action="../../ple_backend/controladores/MaterialControlador.php?accion=eliminar&amp;id_material=<?= (int) $ultimoMaterial['id_material'] ?>"
                          method="POST" style="margin: 0;">
                          <button type="submit" class="ple-btn-eliminar-sm">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                              stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                              <polyline points="3 6 5 6 21 6"></polyline>
                              <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                              <path d="M10 11v6"></path>
                              <path d="M14 11v6"></path>
                              <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                            </svg>
                            Eliminar
                          </button>
                        </form>
                      <?php else: ?>
                        <button type="button" class="ple-btn-eliminar-sm" disabled>
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                            <path d="M10 11v6"></path>
                            <path d="M14 11v6"></path>
                            <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                          </svg>
                          Eliminar
                        </button>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </main>
  </div>

  <!-- Modal 1: Crear Nuevo Tema (Sin inputs ocultos de curso_id o usuario_id) -->
  <div class="ple-modal-overlay" id="modalTema">
    <div class="ple-modal">
      <h3 class="ple-modal-title">Crear nuevo tema</h3>
      <form action="../../ple_backend/controladores/TemaControlador.php" method="POST">
        <div class="ple-form-group">
          <label for="titulo">Título del tema <span class="ple-required">*</span></label>
          <input type="text" id="titulo" name="titulo" maxlength="150" required class="ple-input"
            placeholder="Ej. Unidad 1: Simple Present &amp; Routines">
        </div>

        <div class="ple-form-group">
          <label for="descripcion">Descripción del tema</label>
          <textarea id="descripcion" name="descripcion" rows="3" class="ple-input ple-textarea"
            placeholder="Describe brevemente los objetivos o el alcance de esta unidad..."></textarea>
        </div>

        <div class="ple-form-group">
          <label for="orden">Orden de la unidad <span class="ple-required">*</span></label>
          <input type="number" id="orden" name="orden" min="1" step="1" value="<?= count($temasAula) + 1 ?>"
            required class="ple-input ple-input-number">
        </div>

        <div class="ple-modal-actions">
          <button type="button" id="btnCerrarModal" class="ple-btn-secondary">Cancelar</button>
          <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Tema</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal 2: Crear Nueva Tarea (Sin inputs ocultos de curso_id o usuario_id) -->
  <div class="ple-modal-overlay" id="modalTarea">
    <div class="ple-modal">
      <h3 class="ple-modal-title">Crear nueva tarea</h3>
      <form id="formCrearTarea" action="../../ple_backend/controladores/ActividadControlador.php" method="POST">
        <div class="ple-form-group">
          <label for="titulo_tarea">Título de la tarea <span class="ple-required">*</span></label>
          <input type="text" id="titulo_tarea" name="titulo" maxlength="150" required class="ple-input"
            placeholder="Ej. Actividad 1: Redacción de Rutina Diaria">
        </div>

        <div class="ple-form-group">
          <label for="descripcion_tarea">Instrucciones / Descripción</label>
          <textarea id="descripcion_tarea" name="descripcion" rows="3" class="ple-input ple-textarea"
            placeholder="Detalla las instrucciones para los alumnos..."></textarea>
        </div>

        <div class="ple-form-row-2col">
          <div class="ple-form-group">
            <label for="fecha_limite">Fecha límite <span class="ple-required">*</span></label>
            <input type="datetime-local" id="fecha_limite" name="fecha_limite" required class="ple-input">
          </div>

          <div class="ple-form-group">
            <label for="ponderacion">Ponderación (%) <span class="ple-required">*</span></label>
            <input type="number" id="ponderacion" name="ponderacion" min="0" max="100" step="1" value="15"
              required class="ple-input">
          </div>
        </div>

        <div class="ple-modal-actions">
          <button type="button" id="btnCerrarModalTarea" class="ple-btn-secondary">Cancelar</button>
          <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Tarea</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal 3: Subir Material Didáctico (Sin inputs ocultos de curso_id o usuario_id) -->
  <div class="ple-modal-overlay" id="modalMaterial">
    <div class="ple-modal">
      <h3 class="ple-modal-title">Subir Material Didáctico</h3>
      <form id="formSubirMaterial" action="../../ple_backend/controladores/MaterialControlador.php" method="POST"
        enctype="multipart/form-data">
        <div class="ple-form-group">
          <label for="nombre_material">Nombre del material <span class="ple-required">*</span></label>
          <input type="text" id="nombre_material" name="nombre_material" maxlength="150" required
            class="ple-input" placeholder="Ej. Presentación Verbo To Be (PDF)">
        </div>

        <div class="ple-form-group">
          <label for="archivo_material">Archivo del recurso (PDF, PPTX, DOCX) <span
              class="ple-required">*</span></label>
          <label for="archivo_material" class="ple-file-dropzone">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
              <polyline points="17 8 12 3 7 8"></polyline>
              <line x1="12" y1="3" x2="12" y2="15"></line>
            </svg>
            <span>Seleccionar archivo de apoyo</span>
            <input type="file" id="archivo_material" name="archivo_material"
              accept=".pdf,.pptx,.ppt,.docx,.doc,.xlsx,.xls,.zip" required class="ple-file-input">
          </label>
        </div>

        <div class="ple-modal-actions">
          <button type="button" id="btnCerrarModalMaterial" class="ple-btn-secondary">Cancelar</button>
          <button type="submit" class="ple-btn-aula ple-btn-submit">Subir Material</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const menuBtn = document.querySelector('.ple-menu-btn');
    const sidebar = document.querySelector('.ple-sidebar');
    const overlay = document.getElementById('pleOverlay');
    const body = document.body;

    function toggleMenu() {
      if (window.innerWidth <= 992) {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('open');
      } else {
        body.classList.toggle('sidebar-collapsed');
      }
    }

    menuBtn.addEventListener('click', toggleMenu);
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('open');
    });

    // Modal 1: Crear Tema
    const btnCrearTema = document.getElementById('btnCrearTema');
    const modalTema = document.getElementById('modalTema');
    const btnCerrarModal = document.getElementById('btnCerrarModal');

    if (btnCrearTema && modalTema && btnCerrarModal) {
      btnCrearTema.addEventListener('click', () => modalTema.classList.add('active'));
      btnCerrarModal.addEventListener('click', () => modalTema.classList.remove('active'));
      modalTema.addEventListener('click', (e) => {
        if (e.target === modalTema) modalTema.classList.remove('active');
      });
    }

    // Modal 2: Crear Tarea
    const botonesCrearTarea = document.querySelectorAll('.btn-crear-tarea');
    const modalTarea = document.getElementById('modalTarea');
    const formCrearTarea = document.getElementById('formCrearTarea');
    const btnCerrarModalTarea = document.getElementById('btnCerrarModalTarea');

    if (modalTarea && formCrearTarea && btnCerrarModalTarea) {
      botonesCrearTarea.forEach((btn) => {
        btn.addEventListener('click', () => {
          const idTema = btn.getAttribute('data-id-tema') || '';
          formCrearTarea.action =
            '../../ple_backend/controladores/ActividadControlador.php?id_tema=' +
            encodeURIComponent(idTema);
          modalTarea.classList.add('active');
        });
      });

      btnCerrarModalTarea.addEventListener('click', () => modalTarea.classList.remove('active'));

      modalTarea.addEventListener('click', (e) => {
        if (e.target === modalTarea) modalTarea.classList.remove('active');
      });
    }

    // Modal 3: Subir Material Didáctico
    const botonesSubirMaterial = document.querySelectorAll('.btn-subir-material');
    const modalMaterial = document.getElementById('modalMaterial');
    const formSubirMaterial = document.getElementById('formSubirMaterial');
    const btnCerrarModalMaterial = document.getElementById('btnCerrarModalMaterial');

    if (modalMaterial && formSubirMaterial && btnCerrarModalMaterial) {
      botonesSubirMaterial.forEach((btn) => {
        btn.addEventListener('click', () => {
          const idActividad = btn.getAttribute('data-id-actividad') || '';
          formSubirMaterial.action =
            '../../ple_backend/controladores/MaterialControlador.php?id_actividad=' +
            encodeURIComponent(idActividad);
          modalMaterial.classList.add('active');
        });
      });

      btnCerrarModalMaterial.addEventListener('click', () => modalMaterial.classList.remove('active'));

      modalMaterial.addEventListener('click', (e) => {
        if (e.target === modalMaterial) modalMaterial.classList.remove('active');
      });
    }
  </script>
</body>

</html>