/**
 * Controlador Único del Menú Global Centralizado RBAC
 * ASISTENCIA QR
 *
 * Archivo: assets/js/compartido/menu.js
 * Responsabilidades:
 * - Gestionar el colapso y expansión del sidebar en escritorio (> 860px).
 * - Sincronizar la clave de cookie y localStorage específica de cada rol (data-storage-key).
 * - Gestionar la apertura/cierre del drawer móvil (<= 860px), overlay, bloqueo de scroll,
 *   protección anti-rebote táctil (450 ms), tecla Escape y retorno accesible del foco (focusOrigin).
 * - Renderizar y posicionar tooltips flotantes (#sidebarFloatingTooltip) con clamping vertical.
 * - Interceptar opciones pendientes mostrando notificación amigable.
 * - Garantizar inicialización idempotente con ciclo de vida destroy() mediante AbortController
 *   para impedir listeners duplicados y fugas de eventos.
 */

(function (window, document) {
  'use strict';

  var MOBILE_BREAKPOINT = 860;
  var TOUCH_DEBOUNCE_MS = 450;
  var DEFAULT_COOKIE_COORDINADOR = 'asistencia_qr_sidebar_collapsed';
  var DEFAULT_COOKIE_DOCENTE = 'asistencia_qr_docente_sidebar_colapsado';

  var estadoInterno = {
    inicializado: false,
    sidebarEl: null,
    abortController: null,
    tiempoUltimaApertura: 0,
    focusOrigin: null,
    toastTimeout: null,
    floatingTooltip: null,
    apiActual: null
  };

  /**
   * Determina la clave de almacenamiento (cookie + localStorage) configurada en el sidebar.
   */
  function resolverClaveStorage(sidebar) {
    if (!sidebar) return DEFAULT_COOKIE_COORDINADOR;
    var attrKey = sidebar.getAttribute('data-storage-key');
    if (attrKey && attrKey.trim() !== '') {
      return attrKey.trim();
    }
    var roleAttr = sidebar.getAttribute('data-role');
    if (roleAttr === '2' || sidebar.classList.contains('sidebar--role-docente')) {
      return DEFAULT_COOKIE_DOCENTE;
    }
    return DEFAULT_COOKIE_COORDINADOR;
  }

  /**
   * Muestra un mensaje toast utilizando la función global del portal o el contenedor #actionToast.
   */
  function notificarModuloPendiente(mensaje) {
    var toastNotification = document.getElementById('actionToast');
    if (toastNotification) {
      var toastText = toastNotification.querySelector('.toast-message');
      if (toastText) {
        toastText.textContent = mensaje;
      }
      toastNotification.classList.add('show');
      if (estadoInterno.toastTimeout) {
        clearTimeout(estadoInterno.toastTimeout);
      }
      estadoInterno.toastTimeout = setTimeout(function () {
        toastNotification.classList.remove('show');
      }, 3200);
      return;
    }

    if (typeof window.mostrarToast === 'function') {
      window.mostrarToast(mensaje, 'info');
    }
  }

  /**
   * Desconecta todos los listeners activos y limpia el estado del controlador.
   */
  function destruirControlador() {
    if (estadoInterno.abortController) {
      estadoInterno.abortController.abort();
      estadoInterno.abortController = null;
    }
    if (estadoInterno.toastTimeout) {
      clearTimeout(estadoInterno.toastTimeout);
      estadoInterno.toastTimeout = null;
    }
    if (estadoInterno.floatingTooltip) {
      estadoInterno.floatingTooltip.classList.remove('visible');
      estadoInterno.floatingTooltip.setAttribute('aria-hidden', 'true');
    }
    if (estadoInterno.sidebarEl) {
      estadoInterno.sidebarEl.removeAttribute('data-menu-global-initialized');
    }
    estadoInterno.inicializado = false;
    estadoInterno.sidebarEl = null;
    estadoInterno.focusOrigin = null;
    estadoInterno.apiActual = null;
    window.ASISTENCIA_QR_MENU_GLOBAL_ACTIVE = false;
  }

  /**
   * Inicializa el controlador del menú global de forma idempotente.
   * Si ya está inicializado sobre el mismo elemento #sidebar, retorna la instancia existente
   * sin registrar listeners duplicados.
   */
  function inicializarControlador(opciones) {
    var config = opciones || {};
    var sidebar = document.getElementById('sidebar');
    if (!sidebar) {
      return null;
    }

    // Protección idempotente: si ya fue inicializado sobre este mismo nodo DOM, no duplicar listeners
    if (
      estadoInterno.inicializado &&
      estadoInterno.sidebarEl === sidebar &&
      sidebar.getAttribute('data-menu-global-initialized') === 'true'
    ) {
      return estadoInterno.apiActual;
    }

    // Protección de coexistencia: si el componente está en modo legacy y no se forzó la activación, abortar
    var controllerMode = sidebar.getAttribute('data-menu-controller');
    var legacyActive = sidebar.getAttribute('data-legacy-controller-active') === 'true';
    if (!config.force) {
      if (legacyActive) {
        return null;
      }
      if (controllerMode && controllerMode !== 'global' && window.ASISTENCIA_QR_USE_GLOBAL_MENU !== true) {
        return null;
      }
    }

    // Si existía una instancia previa sobre un nodo anterior, limpiarla antes de re-enlazar
    if (estadoInterno.inicializado) {
      destruirControlador();
    }

    var mainContent = document.getElementById('mainContent');
    var openSidebarBtn = document.getElementById('openSidebarBtn');
    var closeSidebarBtn = document.getElementById('closeSidebarBtn');
    var collapseSidebarBtn = document.getElementById('collapseSidebarBtn');
    var sidebarOverlay = document.getElementById('sidebarOverlay');
    var storageKey = resolverClaveStorage(sidebar);
    var roleId = sidebar.getAttribute('data-role') || (sidebar.classList.contains('sidebar--role-docente') ? '2' : '1');

    var abortController = new AbortController();
    var signal = abortController.signal;

    estadoInterno.inicializado = true;
    estadoInterno.sidebarEl = sidebar;
    estadoInterno.abortController = abortController;
    sidebar.setAttribute('data-menu-global-initialized', 'true');
    window.ASISTENCIA_QR_MENU_GLOBAL_ACTIVE = true;

    // Retirar la clase .preload tras la carga inicial para habilitar transiciones suaves
    if (typeof window.requestAnimationFrame === 'function') {
      window.requestAnimationFrame(function () {
        window.requestAnimationFrame(function () {
          if (document.body) document.body.classList.remove('preload');
          var wrapper = document.getElementById('dashboardWrapper');
          if (wrapper) wrapper.classList.remove('preload');
        });
      });
    } else {
      if (document.body) document.body.classList.remove('preload');
      var wrapperFallback = document.getElementById('dashboardWrapper');
      if (wrapperFallback) wrapperFallback.classList.remove('preload');
    }

    // -------------------------------------------------------------------------
    // 1. Tooltips Flotantes Universales con Clamping Vertical
    // -------------------------------------------------------------------------
    function obtenerFloatingTooltip() {
      var tooltip = document.getElementById('sidebarFloatingTooltip');
      if (!tooltip) {
        tooltip = document.createElement('div');
        tooltip.id = 'sidebarFloatingTooltip';
        tooltip.className = 'sidebar-floating-tooltip';
        tooltip.setAttribute('role', 'tooltip');
        tooltip.setAttribute('aria-hidden', 'true');
        document.body.appendChild(tooltip);
      }
      tooltip.setAttribute('data-role', roleId);
      estadoInterno.floatingTooltip = tooltip;
      return tooltip;
    }

    function ocultarFloatingTooltip() {
      var tooltip = estadoInterno.floatingTooltip || document.getElementById('sidebarFloatingTooltip');
      if (tooltip) {
        tooltip.classList.remove('visible');
        tooltip.setAttribute('aria-hidden', 'true');
      }
    }

    function mostrarFloatingTooltip(targetEl) {
      if (!sidebar || !sidebar.classList.contains('collapsed') || window.innerWidth <= MOBILE_BREAKPOINT) {
        ocultarFloatingTooltip();
        return;
      }

      var tooltipText = targetEl.getAttribute('data-tooltip') || targetEl.getAttribute('title');
      if (!tooltipText) return;

      var tooltip = obtenerFloatingTooltip();
      tooltip.textContent = tooltipText;

      var rect = targetEl.getBoundingClientRect();
      var tooltipLeft = rect.right + 10;
      var tooltipTop = rect.top + (rect.height / 2);

      tooltip.style.left = tooltipLeft + 'px';
      tooltip.style.top = tooltipTop + 'px';
      tooltip.classList.add('visible');
      tooltip.setAttribute('aria-hidden', 'false');

      // Clamping vertical para evitar recorte en los bordes superior e inferior del viewport
      var tooltipRect = tooltip.getBoundingClientRect();
      var viewportHeight = window.innerHeight;
      var padding = 12;

      if (tooltipRect.top < padding) {
        tooltipTop = padding + (tooltipRect.height / 2);
        tooltip.style.top = tooltipTop + 'px';
      } else if (tooltipRect.bottom > viewportHeight - padding) {
        tooltipTop = viewportHeight - padding - (tooltipRect.height / 2);
        tooltip.style.top = tooltipTop + 'px';
      }
    }

    // -------------------------------------------------------------------------
    // 2. Persistencia y Estado Colapsado en Escritorio (> 860px)
    // -------------------------------------------------------------------------
    function guardarEstadoColapsado(colapsado) {
      var valorStr = colapsado ? 'true' : 'false';
      try {
        window.localStorage.setItem(storageKey, valorStr);
      } catch (e) {}
      try {
        document.cookie = storageKey + '=' + valorStr + '; path=/; max-age=31536000; SameSite=Lax';
      } catch (e) {}
    }

    function aplicarEstadoColapsado(colapsado) {
      if (!sidebar) return;

      if (colapsado) {
        sidebar.classList.add('collapsed');
        if (mainContent) mainContent.classList.add('sidebar-collapsed');
        if (collapseSidebarBtn) {
          collapseSidebarBtn.setAttribute('aria-expanded', 'false');
          collapseSidebarBtn.setAttribute('aria-label', 'Expandir menú lateral');
          collapseSidebarBtn.setAttribute('title', 'Expandir menú lateral');
          collapseSidebarBtn.setAttribute('data-tooltip', 'Expandir menú lateral');
        }
      } else {
        sidebar.classList.remove('collapsed');
        if (mainContent) mainContent.classList.remove('sidebar-collapsed');
        if (collapseSidebarBtn) {
          collapseSidebarBtn.setAttribute('aria-expanded', 'true');
          collapseSidebarBtn.setAttribute('aria-label', 'Contraer menú lateral');
          collapseSidebarBtn.setAttribute('title', 'Contraer menú lateral');
          collapseSidebarBtn.setAttribute('data-tooltip', 'Contraer menú lateral');
        }
      }
      ocultarFloatingTooltip();
    }

    function restaurarPreferenciaEscritorio() {
      if (window.innerWidth > MOBILE_BREAKPOINT) {
        var colapsadoServidor = sidebar.classList.contains('collapsed');
        var guardadoLocal = null;
        try {
          guardadoLocal = window.localStorage.getItem(storageKey);
        } catch (e) {}

        if (guardadoLocal !== null) {
          var debeColapsar = guardadoLocal === 'true';
          if (debeColapsar !== colapsadoServidor) {
            aplicarEstadoColapsado(debeColapsar);
          }
          guardarEstadoColapsado(debeColapsar);
        } else {
          guardarEstadoColapsado(colapsadoServidor);
        }
      } else {
        aplicarEstadoColapsado(false);
      }
    }

    // -------------------------------------------------------------------------
    // 3. Drawer Móvil (<= 860px) con Anti-Rebote Táctil y Retorno de Foco
    // -------------------------------------------------------------------------
    function abrirDrawerMovil() {
      estadoInterno.tiempoUltimaApertura = Date.now();
      estadoInterno.focusOrigin = (document.activeElement && typeof document.activeElement.focus === 'function')
        ? document.activeElement
        : null;

      sidebar.classList.add('open');
      if (sidebarOverlay) {
        sidebarOverlay.classList.add('active');
        sidebarOverlay.setAttribute('aria-hidden', 'false');
      }
      if (openSidebarBtn) {
        openSidebarBtn.setAttribute('aria-expanded', 'true');
      }
      if (document.body) {
        document.body.style.overflow = 'hidden';
      }
      if (closeSidebarBtn && window.innerWidth > 767) {
        closeSidebarBtn.focus();
      }
    }

    function cerrarDrawerMovil(forzar) {
      if (!forzar && (Date.now() - estadoInterno.tiempoUltimaApertura < TOUCH_DEBOUNCE_MS)) {
        return;
      }
      var estabaAbierto = sidebar.classList.contains('open');
      sidebar.classList.remove('open');
      if (sidebarOverlay) {
        sidebarOverlay.classList.remove('active');
        sidebarOverlay.setAttribute('aria-hidden', 'true');
      }
      if (openSidebarBtn) {
        openSidebarBtn.setAttribute('aria-expanded', 'false');
      }
      if (document.body) {
        document.body.style.overflow = '';
      }
      if (estabaAbierto && estadoInterno.focusOrigin && typeof estadoInterno.focusOrigin.focus === 'function') {
        try {
          estadoInterno.focusOrigin.focus();
        } catch (e) {}
      }
    }

    function alternarColapsoODrawer() {
      if (window.innerWidth <= MOBILE_BREAKPOINT) {
        if (sidebar.classList.contains('open')) {
          cerrarDrawerMovil(true);
        } else {
          abrirDrawerMovil();
        }
        return;
      }
      var nuevoEstado = !sidebar.classList.contains('collapsed');
      aplicarEstadoColapsado(nuevoEstado);
      guardarEstadoColapsado(nuevoEstado);
    }

    // -------------------------------------------------------------------------
    // 4. Registro Controlado de Eventos (con signal de AbortController)
    // -------------------------------------------------------------------------
    var elementosTooltip = sidebar.querySelectorAll('.nav-link-item, .nav-item > a, .logout-link, #collapseSidebarBtn');
    Array.prototype.forEach.call(elementosTooltip, function (el) {
      el.addEventListener('mouseenter', function () { mostrarFloatingTooltip(el); }, { signal: signal });
      el.addEventListener('mouseleave', ocultarFloatingTooltip, { signal: signal });
      el.addEventListener('focusin', function () { mostrarFloatingTooltip(el); }, { signal: signal });
      el.addEventListener('focusout', ocultarFloatingTooltip, { signal: signal });
    });

    if (collapseSidebarBtn) {
      collapseSidebarBtn.addEventListener('click', function (e) {
        e.preventDefault();
        alternarColapsoODrawer();
      }, { signal: signal });
    }

    if (openSidebarBtn) {
      openSidebarBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        alternarColapsoODrawer();
      }, { signal: signal });
    }

    if (closeSidebarBtn) {
      closeSidebarBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        cerrarDrawerMovil(true);
      }, { signal: signal });
    }

    if (sidebarOverlay) {
      sidebarOverlay.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        cerrarDrawerMovil(false);
      }, { signal: signal });
    }

    // Delegación de apertura para botones auxiliares en móvil
    document.addEventListener('click', function (evento) {
      if (!evento.target || typeof evento.target.closest !== 'function') return;
      var trigger = evento.target.closest('[data-action="open-sidebar"], #btnBottomOpenSidebar');
      if (trigger) {
        evento.preventDefault();
        evento.stopPropagation();
        abrirDrawerMovil();
      }
    }, { signal: signal });

    // Manejo de enlaces del menú, disparadores de ajustes y opciones pendientes
    var enlacesMenu = sidebar.querySelectorAll('.nav-link-item, .nav-item > a');
    Array.prototype.forEach.call(enlacesMenu, function (item) {
      item.addEventListener('click', function (event) {
        if (item.hasAttribute('data-open-ajustes')) {
          if (window.innerWidth <= MOBILE_BREAKPOINT) {
            cerrarDrawerMovil(true);
          }
          return;
        }

        var esBotonPendiente = item.classList.contains('nav-link-pending');
        var href = item.getAttribute('href');
        var esEnlaceVacio = item.tagName.toLowerCase() === 'a' && (!href || href === '#' || href === 'javascript:void(0);');

        if (esBotonPendiente || esEnlaceVacio) {
          event.preventDefault();
          var spanTexto = item.querySelector('span');
          var nombreModulo = item.getAttribute('data-module-name') || (spanTexto ? spanTexto.textContent.trim() : 'Módulo');
          notificarModuloPendiente('Módulo "' + nombreModulo + '" en preparación. Próximamente disponible.');
          if (window.innerWidth <= MOBILE_BREAKPOINT) {
            cerrarDrawerMovil(true);
          }
          return;
        }

        if (window.innerWidth <= MOBILE_BREAKPOINT) {
          cerrarDrawerMovil(true);
        }
      }, { signal: signal });
    });

    // Cerrar con tecla Escape
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        ocultarFloatingTooltip();
        if (sidebar.classList.contains('open')) {
          cerrarDrawerMovil(true);
        }
      }
    }, { signal: signal });

    // Ajuste al redimensionar la ventana
    window.addEventListener('resize', function () {
      ocultarFloatingTooltip();
      if (window.innerWidth > MOBILE_BREAKPOINT) {
        cerrarDrawerMovil(true);
        restaurarPreferenciaEscritorio();
      } else {
        if (sidebar.classList.contains('collapsed')) {
          sidebar.classList.remove('collapsed');
        }
        if (mainContent && mainContent.classList.contains('sidebar-collapsed')) {
          mainContent.classList.remove('sidebar-collapsed');
        }
      }
    }, { signal: signal });

    restaurarPreferenciaEscritorio();

    var api = {
      isInitialized: function () { return estadoInterno.inicializado; },
      getStorageKey: function () { return storageKey; },
      getRoleId: function () { return roleId; },
      openMobileDrawer: abrirDrawerMovil,
      closeMobileDrawer: function () { cerrarDrawerMovil(true); },
      toggleDesktopCollapse: alternarColapsoODrawer,
      destroy: destruirControlador
    };

    estadoInterno.apiActual = api;
    return api;
  }

  // Exponer API pública controlada
  window.AsistenciaQRMenuGlobal = {
    init: inicializarControlador,
    destroy: destruirControlador,
    isInitialized: function () {
      return estadoInterno.inicializado;
    }
  };

  // Auto-inicialización únicamente si el componente declara explícitamente modo 'global'
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      inicializarControlador({ force: false });
      iniciarAbreviacionPeriodosMovil();
    });
  } else {
    inicializarControlador({ force: false });
    iniciarAbreviacionPeriodosMovil();
  }

  function iniciarAbreviacionPeriodosMovil() {
    var mapaMeses = {
      enero: 'ENE', febrero: 'FEB', marzo: 'MAR', abril: 'ABR',
      mayo: 'MAY', junio: 'JUN', julio: 'JUL', agosto: 'AGO',
      septiembre: 'SEP', octubre: 'OCT', noviembre: 'NOV', diciembre: 'DIC'
    };
    var regexMes = /\b(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)\b/gi;
    var regexAnio = /\b20(\d{2})\b/g;
    var originales = new WeakMap();
    var mql = window.matchMedia('(max-width: 767px)');

    function abreviarTexto(txt) {
      return txt
        .replace(regexMes, function (m) {
          var abr = mapaMeses[m.toLowerCase()] || m;
          return m === m.toLowerCase() ? abr.toLowerCase() : abr;
        })
        .replace(regexAnio, '$1');
    }

    function aplicar() {
      var esMovil = mql.matches;
      var root = document.querySelector('main') || document.body;
      if (!root) return;
      var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
      var nodo;
      while ((nodo = walker.nextNode())) {
        var parent = nodo.parentElement;
        if (!parent || /^(INPUT|TEXTAREA|SELECT|OPTION|SCRIPT|STYLE|CODE)$/i.test(parent.tagName)) continue;
        if (parent.closest('.periodo-texto-completo, .periodo-texto-corto')) continue;

        if (!originales.has(nodo)) {
          if (!regexMes.test(nodo.nodeValue || '')) continue;
          regexMes.lastIndex = 0;
          originales.set(nodo, nodo.nodeValue);
        }

        var orig = originales.get(nodo);
        nodo.nodeValue = esMovil ? abreviarTexto(orig) : orig;
      }
    }

    aplicar();
    if (mql.addEventListener) {
      mql.addEventListener('change', aplicar);
    }
  }
})(window, document);
