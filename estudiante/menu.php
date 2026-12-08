<?php
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

/**
 * Componente Centralizado de Navegación del Portal Estudiantil
 * ASISTENCIA QR - Módulo de Estudiante
 *
 * Uso en cualquier vista dentro de estudiante/:
 *   <?php require_once __DIR__ . '/menu.php'; ?>
 *
 * Opcionalmente se puede definir antes del include:
 *   $seccionActivaAlumno = 'informacion' | 'asistencia';
 */

$scriptActualAlumno = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
$paginaActualAlumno = basename($scriptActualAlumno);
$dirEstudiante = str_replace('\\', '/', realpath(__DIR__) ?: __DIR__);
$dirScriptAlumno = dirname($scriptActualAlumno);

$estaEnRaizEstudiante = ($dirScriptAlumno === $dirEstudiante);
$enModuloPleAlumno = str_contains($dirScriptAlumno, '/ple_frontend/alumno');
$urlBaseRaizAlumno = $estaEnRaizEstudiante ? '../' : '../../';
$urlBaseEstudiante = $enModuloPleAlumno
    ? ($urlBaseRaizAlumno . 'estudiante/')
    : ($estaEnRaizEstudiante ? '' : '../');

$rutaMiInformacion = $urlBaseEstudiante . 'mi_informacion.php';
$rutaAsistenciaQr  = $urlBaseEstudiante . 'asistencia/index.php';
// Acceso módulo PLE
$rutaPlataformaPle = $urlBaseRaizAlumno . 'ple_frontend/alumno/index.php';
$rutaLogoutAlumno  = $urlBaseRaizAlumno . 'config/logout.php';

$enAsistenciaAlumno = ($paginaActualAlumno === 'index.php'
    && basename($dirScriptAlumno) === 'asistencia');

if (!isset($seccionActivaAlumno) || $seccionActivaAlumno === '') {
    if ($paginaActualAlumno === 'mi_informacion.php') {
        $seccionActivaAlumno = 'informacion';
    } elseif ($enAsistenciaAlumno) {
        $seccionActivaAlumno = 'asistencia';
    } elseif ($enModuloPleAlumno) {
        $seccionActivaAlumno = 'ple';
    } else {
        $seccionActivaAlumno = '';
    }
}

$navAlumnoNombre = $nombreCompleto ?? trim((string) ($_SESSION['nombre'] ?? '') . ' ' . (string) ($_SESSION['apellido_paterno'] ?? '') . ' ' . (string) ($_SESSION['apellido_materno'] ?? ''));
$navAlumnoMatricula = (string) ($alumnoActual['matricula'] ?? ($_SESSION['matricula'] ?? ($_SESSION['numero_identificador'] ?? '')));
$navAlumnoIniciales = $inicialesAlumno ?? strtoupper(mb_substr((string) ($_SESSION['nombre'] ?? 'A'), 0, 1) . mb_substr((string) ($_SESSION['apellido_paterno'] ?? 'L'), 0, 1));
$navFotoRel = trim((string) ($alumnoActual['imagen_alumno'] ?? ($_SESSION['imagen_alumno'] ?? '')));
$navAlumnoFotoUrl = '';
if ($navFotoRel !== '') {
    $navFotoNombre = basename($navFotoRel);
    $navFotoFisica = __DIR__ . '/../assets/img/alumnos/' . $navFotoNombre;
    if (is_file($navFotoFisica)) {
        $navAlumnoFotoUrl = $urlBaseRaizAlumno . 'assets/img/alumnos/' . rawurlencode($navFotoNombre) . '?v=' . filemtime($navFotoFisica);
    }
}
$navDias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$navMeses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$navFechaHoy = $fechaHoyEsp ?? ($navDias[(int) date('w')] . ', ' . date('j') . ' de ' . $navMeses[(int) date('n')] . ' de ' . date('Y'));
?>
<nav class="top-nav-bar student-nav" aria-label="Navegación del portal estudiantil">
  <div class="student-nav-left" style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
    <?php if ($navAlumnoNombre !== ''): ?>
      <div class="student-hero-user" style="padding: 0.25rem 0.75rem 0.25rem 0.35rem; gap: 0.65rem;">
        <div class="student-hero-avatar is-clickable"
             style="width: 48px; height: 48px; font-size: 1rem; border-radius: 12px; overflow: hidden;"
             role="button" tabindex="0" data-open-photo-modal="1"
             <?= $navAlumnoFotoUrl !== '' ? 'data-preview-photo="' . htmlspecialchars($navAlumnoFotoUrl, ENT_QUOTES, 'UTF-8') . '"' : '' ?>
             aria-label="Ver o administrar fotografía de perfil">
          <?php if ($navAlumnoFotoUrl !== ''): ?>
            <img src="<?= htmlspecialchars($navAlumnoFotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Foto de <?= htmlspecialchars($navAlumnoNombre, ENT_QUOTES, 'UTF-8') ?>" class="student-hero-avatar-img">
          <?php else: ?>
            <span><?= htmlspecialchars($navAlumnoIniciales, ENT_QUOTES, 'UTF-8') ?></span>
          <?php endif; ?>
        </div>
        <div class="student-hero-user-data">
          <div class="student-hero-fullname" style="font-size: 0.84rem; line-height: 1.15;"><?= htmlspecialchars($navAlumnoNombre, ENT_QUOTES, 'UTF-8') ?></div>
          <div class="student-hero-meta" style="font-size: 0.74rem;">
            <span><?= htmlspecialchars($navFechaHoy, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
  <ul class="student-nav-list">
    <li>
      <a href="<?= htmlspecialchars($rutaMiInformacion, ENT_QUOTES, 'UTF-8') ?>"
         class="btn-back-link student-nav-link <?= ($seccionActivaAlumno === 'informacion') ? 'active' : '' ?>"
         <?= ($seccionActivaAlumno === 'informacion') ? 'aria-current="page"' : '' ?>>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
          <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Mi Información</span>
      </a>
    </li>
    <li>
      <a href="<?= htmlspecialchars($rutaAsistenciaQr, ENT_QUOTES, 'UTF-8') ?>"
         class="btn-back-link student-nav-link student-nav-link--qr <?= ($seccionActivaAlumno === 'asistencia') ? 'active' : '' ?>"
         <?= ($seccionActivaAlumno === 'asistencia') ? 'aria-current="page"' : '' ?>>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <rect x="3" y="3" width="7" height="7"></rect>
          <rect x="14" y="3" width="7" height="7"></rect>
          <rect x="14" y="14" width="7" height="7"></rect>
          <rect x="3" y="14" width="7" height="7"></rect>
        </svg>
        <span>Pasar Asistencia</span>
      </a>
    </li>
    <!-- Acceso módulo PLE -->
    <li>
      <a href="<?= htmlspecialchars($rutaPlataformaPle, ENT_QUOTES, 'UTF-8') ?>"
         class="btn-back-link student-nav-link <?= ($seccionActivaAlumno === 'ple') ? 'active' : '' ?>"
         <?= ($seccionActivaAlumno === 'ple') ? 'aria-current="page"' : '' ?>>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
          <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
        </svg>
        <span>Actividades</span>
      </a>
    </li>
    <li>
      <button type="button" class="student-theme-btn" id="btnToggleThemeStudent" title="Alternar Modo Claro / Oscuro" aria-label="Alternar tema">
        <span class="theme-icon" id="studentThemeIcon" aria-hidden="true">☀️</span>
        <span class="theme-text" id="studentThemeText">Tema</span>
      </button>
    </li>
    <li>
      <a href="<?= htmlspecialchars($rutaLogoutAlumno, ENT_QUOTES, 'UTF-8') ?>"
         class="btn-back-link student-nav-link student-nav-link--logout"
         title="Cerrar sesión del portal estudiantil">
        <span>Cerrar sesión</span>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
          <polyline points="16 17 21 12 16 7"></polyline>
          <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
      </a>
    </li>
  </ul>
</nav>

<div class="student-photo-lightbox" id="studentPhotoLightbox" hidden role="dialog" aria-modal="true" aria-label="Vista previa de fotografía de perfil">
  <div class="student-photo-lightbox-dialog">
    <button type="button" class="student-photo-lightbox-close" id="btnClosePhotoLightbox" aria-label="Cerrar vista previa">&times;</button>
    <?php if ($navAlumnoFotoUrl !== ''): ?>
      <img src="<?= htmlspecialchars($navAlumnoFotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Fotografía de perfil del alumno" id="studentPhotoLightboxImg">
    <?php else: ?>
      <div style="width: 240px; height: 220px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.75rem; padding: 1.5rem; color: var(--student-text-muted);">
        <div class="student-hero-avatar" style="width: 84px; height: 84px; font-size: 1.75rem; border-radius: 20px;">
          <span><?= htmlspecialchars($navAlumnoIniciales, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <span style="font-size: 0.85rem;">Sin fotografía de perfil</span>
      </div>
    <?php endif; ?>
    <div class="student-photo-lightbox-actions">
      <?php if ($paginaActualAlumno === 'mi_informacion.php'): ?>
        <button type="button" class="student-photo-btn" id="btnLightboxCambiarFoto">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
            <circle cx="12" cy="13" r="4"></circle>
          </svg>
          <span><?= $navAlumnoFotoUrl !== '' ? 'Cambiar foto' : 'Subir foto' ?></span>
        </button>
      <?php else: ?>
        <a href="<?= htmlspecialchars($rutaMiInformacion, ENT_QUOTES, 'UTF-8') ?>" class="student-photo-btn" style="text-decoration: none;">
          <span><?= $navAlumnoFotoUrl !== '' ? 'Cambiar foto' : 'Subir foto' ?></span>
        </a>
      <?php endif; ?>
      <?php if ($navAlumnoFotoUrl !== '' && !empty($_SESSION['csrf_token'])): ?>
        <form action="<?= htmlspecialchars($urlBaseEstudiante . 'subir_foto.php', ENT_QUOTES, 'UTF-8') ?>" method="POST" class="student-photo-delete-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="accion" value="eliminar">
          <button type="submit" class="student-photo-btn student-photo-btn--danger" title="Quitar fotografía actual">Quitar</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  (function () {
    const lightbox = document.getElementById('studentPhotoLightbox');
    const lightboxImg = document.getElementById('studentPhotoLightboxImg');
    const btnClose = document.getElementById('btnClosePhotoLightbox');
    if (!lightbox) return;

    function abrirLightbox(src) {
      if (lightboxImg && src) lightboxImg.src = src;
      lightbox.hidden = false;
    }

    function cerrarLightbox() {
      lightbox.hidden = true;
    }

    document.querySelectorAll('[data-open-photo-modal], [data-preview-photo]').forEach(function (el) {
      el.addEventListener('click', function () {
        abrirLightbox(el.getAttribute('data-preview-photo'));
      });
      el.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          abrirLightbox(el.getAttribute('data-preview-photo'));
        }
      });
    });

    if (btnClose) btnClose.addEventListener('click', cerrarLightbox);
    const btnLightboxCambiar = document.getElementById('btnLightboxCambiarFoto');
    if (btnLightboxCambiar) {
      btnLightboxCambiar.addEventListener('click', function () {
        cerrarLightbox();
        window.__autoSubmitFotoAlumno = true;
        const inputFoto = document.getElementById('inputFotoPerfilAlumno');
        if (inputFoto) inputFoto.click();
      });
    }
    lightbox.addEventListener('click', function (e) {
      if (e.target === lightbox) cerrarLightbox();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !lightbox.hidden) cerrarLightbox();
    });
  })();
</script>

<script>
  (function () {
    const btn = document.getElementById('btnToggleThemeStudent');
    if (!btn) return;
    const icon = document.getElementById('studentThemeIcon');
    const text = document.getElementById('studentThemeText');
    const key = window.ASISTENCIA_QR_TEMA_KEY || 'asistencia_qr_tema_estudiante';

    function actualizarBotonTema() {
      const temaActual = document.documentElement.getAttribute('data-theme') || 'claro';
      if (temaActual === 'oscuro') {
        if (icon) icon.textContent = '🌙';
        if (text) text.textContent = 'Oscuro';
        btn.setAttribute('title', 'Cambiar a Modo Claro');
      } else {
        if (icon) icon.textContent = '☀️';
        if (text) text.textContent = 'Claro';
        btn.setAttribute('title', 'Cambiar a Modo Oscuro');
      }
    }

    actualizarBotonTema();

    btn.addEventListener('click', () => {
      const actual = document.documentElement.getAttribute('data-theme') || 'claro';
      const nuevo = (actual === 'oscuro') ? 'claro' : 'oscuro';
      document.documentElement.setAttribute('data-theme', nuevo);
      try {
        localStorage.setItem(key, nuevo);
      } catch (e) {}
      actualizarBotonTema();
    });
  })();
  (function () {
    var mapaMeses = {
      enero: 'ENE', febrero: 'FEB', marzo: 'MAR', abril: 'ABR',
      mayo: 'MAY', junio: 'JUN', julio: 'JUL', agosto: 'AGO',
      septiembre: 'SEP', octubre: 'OCT', noviembre: 'NOV', diciembre: 'DIC'
    };
    var regexMes = /\b(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)\b/gi;
    var regexAnio = /\b20(\d{2})\b/g;
    var originales = new WeakMap();
    var mql = window.matchMedia('(max-width: 767px)');

    function aplicar() {
      var esMovil = mql.matches;
      var root = document.querySelector('main') || document.body;
      if (!root) return;
      var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
      var nodo;
      while ((nodo = walker.nextNode())) {
        var parent = nodo.parentElement;
        if (!parent || /^(INPUT|TEXTAREA|SELECT|OPTION|SCRIPT|STYLE|CODE)$/i.test(parent.tagName)) continue;
        if (!originales.has(nodo)) {
          if (!regexMes.test(nodo.nodeValue || '')) continue;
          regexMes.lastIndex = 0;
          originales.set(nodo, nodo.nodeValue);
        }
        var orig = originales.get(nodo);
        nodo.nodeValue = esMovil
          ? orig.replace(regexMes, function (m) {
              var abr = mapaMeses[m.toLowerCase()] || m;
              return m === m.toLowerCase() ? abr.toLowerCase() : abr;
            }).replace(regexAnio, '$1')
          : orig;
      }
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', aplicar);
    } else {
      aplicar();
    }
    if (mql.addEventListener) {
      mql.addEventListener('change', aplicar);
    }
  })();
</script>
