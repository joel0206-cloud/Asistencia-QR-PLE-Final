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
?>
<nav class="top-nav-bar student-nav" aria-label="Navegación del portal estudiantil">
  <span class="student-nav-brand">PORTAL ESTUDIANTIL</span>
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
