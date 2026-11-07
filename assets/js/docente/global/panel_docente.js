/**
 * Portal Docente - Control de Interfaz y Comportamiento Responsivo
 * ASISTENCIA QR - Identidad Institucional Verde y Blanca
 */

document.addEventListener('DOMContentLoaded', () => {
  // Elementos DOM principales
  const sidebar = document.getElementById('sidebar');
  const mainContent = document.getElementById('mainContent');
  const openSidebarBtn = document.getElementById('openSidebarBtn');
  const closeSidebarBtn = document.getElementById('closeSidebarBtn');
  const collapseSidebarBtn = document.getElementById('collapseSidebarBtn');
  const sidebarOverlay = document.getElementById('sidebarOverlay');
  const toastNotification = document.getElementById('actionToast');
  const currentDateElement = document.getElementById('currentDate');

  const STORAGE_KEY_COLLAPSED = 'asistencia_qr_docente_sidebar_colapsado';

  // Retirar la clase .preload tras la carga inicial para permitir transiciones suaves en acciones del usuario
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      document.body.classList.remove('preload');
      const wrapper = document.getElementById('dashboardWrapper');
      if (wrapper) wrapper.classList.remove('preload');
    });
  });

  /**
   * 1. Notificación Toast Flotante
   */
  let toastTimeout = null;
  const showToast = (message) => {
    if (!toastNotification) return;

    const toastText = toastNotification.querySelector('.toast-message');
    if (toastText) {
      toastText.textContent = message;
    }

    toastNotification.classList.add('show');

    if (toastTimeout) {
      clearTimeout(toastTimeout);
    }

    toastTimeout = setTimeout(() => {
      toastNotification.classList.remove('show');
    }, 3200);
  };

  /**
   * 2. Menú Lateral Colapsable en Escritorio (Persistencia sincronizada Servidor/Cliente)
   */
  const saveSidebarState = (shouldCollapse) => {
    try {
      localStorage.setItem(STORAGE_KEY_COLLAPSED, shouldCollapse ? 'true' : 'false');
    } catch (e) {}
    try {
      document.cookie = `${STORAGE_KEY_COLLAPSED}=${shouldCollapse ? 'true' : 'false'}; path=/; max-age=31536000; SameSite=Lax`;
    } catch (e) {}
  };

  const applySidebarState = (shouldCollapse) => {
    if (!sidebar) return;

    if (shouldCollapse) {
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
    hideFloatingTooltip();
  };

  // Restaurar y sincronizar preferencia almacenada si es pantalla de escritorio
  const restoreSidebarPreference = () => {
    if (window.innerWidth > 860) {
      const serverRenderedCollapsed = sidebar ? sidebar.classList.contains('collapsed') : false;
      let isSavedCollapsed = null;
      try {
        isSavedCollapsed = localStorage.getItem(STORAGE_KEY_COLLAPSED);
      } catch (e) {}

      if (isSavedCollapsed !== null) {
        const shouldCollapse = isSavedCollapsed === 'true';
        if (shouldCollapse !== serverRenderedCollapsed) {
          applySidebarState(shouldCollapse);
        }
        saveSidebarState(shouldCollapse);
      } else {
        saveSidebarState(serverRenderedCollapsed);
      }
    } else {
      // En móvil siempre inicia oculto (modo drawer)
      applySidebarState(false);
    }
  };

  /**
   * 2.1 Tooltips flotantes universales para el menú colapsado (Inmunes a overflow)
   */
  let floatingTooltip = null;

  const getFloatingTooltip = () => {
    if (!floatingTooltip) {
      floatingTooltip = document.getElementById('sidebarFloatingTooltip');
      if (!floatingTooltip) {
        floatingTooltip = document.createElement('div');
        floatingTooltip.id = 'sidebarFloatingTooltip';
        floatingTooltip.className = 'sidebar-floating-tooltip';
        floatingTooltip.setAttribute('role', 'tooltip');
        floatingTooltip.setAttribute('aria-hidden', 'true');
        document.body.appendChild(floatingTooltip);
      }
    }
    return floatingTooltip;
  };

  const showFloatingTooltip = (targetEl) => {
    if (!sidebar || !sidebar.classList.contains('collapsed') || window.innerWidth <= 860) {
      hideFloatingTooltip();
      return;
    }

    const tooltipText = targetEl.getAttribute('data-tooltip') || targetEl.getAttribute('title');
    if (!tooltipText) return;

    const tooltip = getFloatingTooltip();
    tooltip.textContent = tooltipText;

    const rect = targetEl.getBoundingClientRect();
    const tooltipLeft = rect.right + 10;
    let tooltipTop = rect.top + (rect.height / 2);

    tooltip.style.left = `${tooltipLeft}px`;
    tooltip.style.top = `${tooltipTop}px`;
    tooltip.classList.add('visible');
    tooltip.setAttribute('aria-hidden', 'false');

    // Clamping vertical para evitar que se recorte en el borde superior o inferior de la pantalla
    const tooltipRect = tooltip.getBoundingClientRect();
    const viewportHeight = window.innerHeight;
    const padding = 12;

    if (tooltipRect.top < padding) {
      tooltipTop = padding + (tooltipRect.height / 2);
      tooltip.style.top = `${tooltipTop}px`;
    } else if (tooltipRect.bottom > viewportHeight - padding) {
      tooltipTop = viewportHeight - padding - (tooltipRect.height / 2);
      tooltip.style.top = `${tooltipTop}px`;
    }
  };

  const hideFloatingTooltip = () => {
    if (floatingTooltip) {
      floatingTooltip.classList.remove('visible');
      floatingTooltip.setAttribute('aria-hidden', 'true');
    }
  };

  // Asignar listeners de tooltips accesibles (hover + foco de teclado)
  const tooltipElements = sidebar ? sidebar.querySelectorAll('.nav-link-item, .logout-link, #collapseSidebarBtn') : [];
  tooltipElements.forEach((el) => {
    el.addEventListener('mouseenter', () => showFloatingTooltip(el));
    el.addEventListener('mouseleave', hideFloatingTooltip);
    el.addEventListener('focusin', () => showFloatingTooltip(el));
    el.addEventListener('focusout', hideFloatingTooltip);
  });

  restoreSidebarPreference();

  const toggleSidebarCollapse = () => {
    if (!sidebar) return;
    if (window.innerWidth <= 860) {
      if (sidebar.classList.contains('open')) {
        closeSidebar();
      } else {
        openSidebar();
      }
      return;
    }
    const isCurrentlyCollapsed = sidebar.classList.contains('collapsed');
    const newState = !isCurrentlyCollapsed;
    applySidebarState(newState);
    saveSidebarState(newState);
  };

  if (collapseSidebarBtn) {
    collapseSidebarBtn.addEventListener('click', toggleSidebarCollapse);
  }

  /**
   * 3. Control del Menú Lateral en Dispositivos Móviles
   */
  let focusOrigin = null;
  let tiempoUltimaApertura = 0;

  const openSidebar = () => {
    tiempoUltimaApertura = Date.now();
    focusOrigin = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    if (sidebar) sidebar.classList.add('open');
    if (sidebarOverlay) {
      sidebarOverlay.classList.add('active');
      sidebarOverlay.setAttribute('aria-hidden', 'false');
    }
    if (openSidebarBtn) openSidebarBtn.setAttribute('aria-expanded', 'true');
    document.body.style.overflow = 'hidden';
    if (closeSidebarBtn) closeSidebarBtn.focus();
  };

  const closeSidebar = () => {
    const estabaAbierto = sidebar ? sidebar.classList.contains('open') : false;
    if (sidebar) sidebar.classList.remove('open');
    if (sidebarOverlay) {
      sidebarOverlay.classList.remove('active');
      sidebarOverlay.setAttribute('aria-hidden', 'true');
    }
    if (openSidebarBtn) openSidebarBtn.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
    if (estabaAbierto && focusOrigin) focusOrigin.focus();
  };

  if (openSidebarBtn) {
    openSidebarBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (window.innerWidth > 860) {
        toggleSidebarCollapse();
      } else {
        if (sidebar && sidebar.classList.contains('open')) {
          closeSidebar();
        } else {
          openSidebar();
        }
      }
    });
  }

  if (closeSidebarBtn) {
    closeSidebarBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      closeSidebar();
    });
  }

  if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      closeSidebar();
    });
  }

  // Cerrar sidebar al presionar tecla Escape y ocultar tooltips flotantes
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      hideFloatingTooltip();
      if (sidebar && sidebar.classList.contains('open')) {
        closeSidebar();
      }
    }
  });

  // Ajustar comportamiento al redimensionar la ventana
  window.addEventListener('resize', () => {
    hideFloatingTooltip();
    if (window.innerWidth > 860) {
      closeSidebar();
      restoreSidebarPreference();
    } else {
      if (sidebar && sidebar.classList.contains('collapsed')) {
        sidebar.classList.remove('collapsed');
      }
      if (mainContent && mainContent.classList.contains('sidebar-collapsed')) {
        mainContent.classList.remove('sidebar-collapsed');
      }
    }
  });

  /**
   * 4. Fecha Dinámica en Encabezado (Formateo en español)
   */
  const updateCurrentDate = () => {
    if (!currentDateElement) return;
    try {
      const now = new Date();
      const options = {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
      };
      const formatted = now.toLocaleDateString('es-ES', options);
      if (formatted && formatted !== 'Invalid Date') {
        currentDateElement.textContent = formatted.charAt(0).toUpperCase() + formatted.slice(1);
      }
    } catch (e) {
      // Mantiene la fecha renderizada desde PHP
    }
  };

  updateCurrentDate();

  /**
   * 5. Manejo de Opciones de Menú y Módulos Pendientes
   */
  const menuPendingButtons = document.querySelectorAll('.nav-link-pending');
  menuPendingButtons.forEach((btn) => {
    btn.addEventListener('click', (event) => {
      event.preventDefault();
      const moduleName = btn.getAttribute('data-module-name') || btn.querySelector('span')?.textContent?.trim() || 'Módulo';
      showToast(`Módulo "${moduleName}" en preparación. Próximamente disponible.`);

      if (window.innerWidth <= 860) {
        closeSidebar();
      }
    });
  });

  // Cerrar drawer móvil al abrir Ajustes Generales
  const ajustesTriggers = document.querySelectorAll('[data-open-ajustes="true"]');
  ajustesTriggers.forEach((btn) => {
    btn.addEventListener('click', () => {
      if (window.innerWidth <= 860) {
        closeSidebar();
      }
    });
  });

  // Tarjetas de resumen en preparación
  const summaryCards = document.querySelectorAll('.summary-card');
  summaryCards.forEach((card) => {
    card.addEventListener('click', () => {
      const title = card.querySelector('.summary-title')?.textContent?.trim() || 'Indicador';
      showToast(`Indicador "${title}" disponible al activar el módulo correspondiente.`);
    });
  });

  /**
   * 6. Soporte para Notificaciones Flash del Servidor (includes/notificaciones.php)
   */
  const serverToasts = document.querySelectorAll('.toast-popup');
  serverToasts.forEach((toast) => {
    // Escuchar botón de cierre manual si existe
    const closeBtn = toast.querySelector('.toast-popup-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
      });
    }

    // Auto-cierre progresivo si viene visible
    if (toast.classList.contains('show')) {
      setTimeout(() => {
        if (toast.parentElement) {
          toast.classList.remove('show');
          setTimeout(() => toast.remove(), 300);
        }
      }, 5000);
    }
  });

  /**
   * 7. Búsqueda y Paginación Asíncrona en Listados Docentes
   */
  const teacherFilterForm = document.querySelector('.teacher-filter-form, .teacher-detail-search');
  if (teacherFilterForm && typeof iniciarBusquedaAutomatica === 'function') {
    iniciarBusquedaAutomatica({
      form: teacherFilterForm,
      input: teacherFilterForm.querySelector('input[type="search"]'),
      btnLimpiar: teacherFilterForm.querySelector('.teacher-secondary-link'),
      // La vista puede alternar entre tabla y estado vacío; renovar el listado completo.
      selectorTbody: '.teacher-list-card',
      selectorPaginacion: '.paginacion-tabla',
      selectorFooter: '.teacher-list-header',
      debounceMs: 300,
      paramBusqueda: 'busqueda',
      paramPagina: 'pagina',
      parametrosPersistentes: ['id']
    });
  }
});
