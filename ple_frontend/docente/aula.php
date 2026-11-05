<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/aula.php
 *
 * Responsabilidad: Vista de detalle del curso (Aula Virtual) donde el docente
 * gestiona temas, actividades y materiales de apoyo.
 */

declare(strict_types=1);

// 1. Verificar sesión del docente
require_once __DIR__ . '/../../includes/auth_docente.php';

// 2. Conexión a Base de Datos, Fachada del Curso y Modelo Tema
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';
require_once __DIR__ . '/../../ple_backend/modelos/Tema.php';

// 3. Capturar y validar el ID del curso desde la URL
$idCurso = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idCurso) {
    header('Location: index.php');
    exit;
}

// 4. Obtener el detalle del curso y sus temas
$cursoActual = \Ple\Fachadas\Curso::obtenerPorId($pdo, $idCurso);
$tituloCurso = $cursoActual !== null
    ? sprintf('%s — Grupo %s', $cursoActual['nivel_idioma'], $cursoActual['nombre_grupo'])
    : 'Detalle del Curso';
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
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="3" y1="12" x2="21" y2="12"></line>
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
      </button>
      <div class="ple-topbar-brand" style="display: flex; align-items: center; gap: 0.75rem; margin-left: 1rem;">
        <h2 style="margin: 0; font-size: 1.25rem; color: #334155;">Classroom PLE</h2>
        <span style="font-size: 0.85rem; color: #64748b; margin-top: 0.2rem;">Portal Docente</span>
      </div>
    </div>

    <div class="ple-topbar-right">
      <div class="ple-avatar" title="Docente PLE"><?= htmlspecialchars((string) ($usuarioSesion['iniciales'] ?? 'DC'), ENT_QUOTES, 'UTF-8') ?></div>
    </div>
  </header>

  <?php require_once __DIR__ . '/../includes/sidebar_docente.php'; ?>

  <div class="ple-content-area">
    <main class="ple-main-content">
      <h2><?= htmlspecialchars($tituloCurso, ENT_QUOTES, 'UTF-8') ?></h2>
      <p class="ple-subtitle">Gestión del Aula Virtual</p>

      <!-- Barra de Herramientas del Aula -->
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 1rem;">
        <div>
          <span style="font-weight: 600; color: #0284c7; border-bottom: 2px solid #0284c7; padding-bottom: 1rem;">Trabajo de clase</span>
        </div>

        <button type="button" id="btnCrearTema" class="ple-btn-aula" style="border: none; cursor: pointer;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          Crear Tema
        </button>
      </div>

      <!-- Listado de Temas o Empty State -->
      <?php if (empty($temasAula)): ?>
        <div class="ple-empty-state" style="margin-top: 4rem; font-style: normal;">
          <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
          </svg>
          <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">Aquí podrás asignar trabajos</h3>
          <p style="margin: 0; color: #64748b; font-size: 0.95rem;">Puedes añadir temas, actividades y material de apoyo para tus alumnos.</p>
        </div>
      <?php else: ?>
        <?php foreach ($temasAula as $tema): ?>
          <div class="ple-tema-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <h3 style="margin: 0; font-size: 1.1rem; color: #1e293b;"><?= htmlspecialchars($tema['titulo'] ?? 'Sin título', ENT_QUOTES, 'UTF-8') ?></h3>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </main>
  </div>

  <div class="ple-modal-overlay" id="modalTema">
    <div class="ple-modal">
      <h3 style="margin: 0 0 1.5rem 0; color: #0f172a;">Crear nuevo tema</h3>
      <form action="../../ple_backend/controladores/TemaControlador.php" method="POST">
        <input type="hidden" name="accion" value="crear">
        <input type="hidden" name="id_curso" value="<?= htmlspecialchars((string)$idCurso, ENT_QUOTES, 'UTF-8') ?>">
        <div class="ple-form-group">
          <label for="titulo_tema">Título del tema</label>
          <input type="text" id="titulo_tema" name="titulo_tema" required class="ple-input" placeholder="Ej. Unidad 1: Verbo To Be">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
          <button type="button" id="btnCerrarModal" class="ple-btn-secondary">Cancelar</button>
          <button type="submit" class="ple-btn-aula" style="border: none; cursor: pointer;">Guardar Tema</button>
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

    const btnCrearTema = document.getElementById('btnCrearTema');
    const modalTema = document.getElementById('modalTema');
    const btnCerrarModal = document.getElementById('btnCerrarModal');

    if(btnCrearTema && modalTema && btnCerrarModal) {
      btnCrearTema.addEventListener('click', () => modalTema.classList.add('active'));
      btnCerrarModal.addEventListener('click', () => modalTema.classList.remove('active'));
      modalTema.addEventListener('click', (e) => {
        if (e.target === modalTema) modalTema.classList.remove('active');
      });
    }
  </script>
</body>
</html>

