/**
 * Panel del Coordinador - Control de Interfaz y Comportamiento Responsivo
 * ASISTENCIA QR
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

  const STORAGE_KEY_COLLAPSED = 'asistencia_qr_sidebar_collapsed';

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
   * 2. Menú Lateral Colapsable en Escritorio (Persistencia con localStorage)
   */
  const applySidebarState = (shouldCollapse) => {
    if (!sidebar) return;

    if (shouldCollapse) {
      sidebar.classList.add('collapsed');
      if (mainContent) mainContent.classList.add('sidebar-collapsed');
      if (collapseSidebarBtn) {
        collapseSidebarBtn.setAttribute('aria-expanded', 'false');
        collapseSidebarBtn.setAttribute('aria-label', 'Expandir menú lateral');
        collapseSidebarBtn.setAttribute('title', 'Expandir menú lateral');
      }
    } else {
      sidebar.classList.remove('collapsed');
      if (mainContent) mainContent.classList.remove('sidebar-collapsed');
      if (collapseSidebarBtn) {
        collapseSidebarBtn.setAttribute('aria-expanded', 'true');
        collapseSidebarBtn.setAttribute('aria-label', 'Contraer menú lateral');
        collapseSidebarBtn.setAttribute('title', 'Contraer menú lateral');
      }
    }
  };

  // Restaurar preferencia almacenada si es pantalla de escritorio
  const restoreSidebarPreference = () => {
    if (window.innerWidth > 860) {
      const isSavedCollapsed = localStorage.getItem(STORAGE_KEY_COLLAPSED) === 'true';
      applySidebarState(isSavedCollapsed);
    } else {
      // En móvil siempre inicia oculto (modo drawer)
      applySidebarState(false);
    }
  };

  restoreSidebarPreference();

  const toggleSidebarCollapse = () => {
    if (!sidebar) return;
    const isCurrentlyCollapsed = sidebar.classList.contains('collapsed');
    const newState = !isCurrentlyCollapsed;
    applySidebarState(newState);
    try {
      localStorage.setItem(STORAGE_KEY_COLLAPSED, newState ? 'true' : 'false');
    } catch (e) {
      // Ignorar errores si el almacenamiento está restringido
    }
  };

  if (collapseSidebarBtn) {
    collapseSidebarBtn.addEventListener('click', toggleSidebarCollapse);
  }

  /**
   * 3. Control del Menú Lateral en Dispositivos Móviles y Botón Superior
   */
  const openSidebar = () => {
    if (sidebar) sidebar.classList.add('open');
    if (sidebarOverlay) sidebarOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  };

  const closeSidebar = () => {
    if (sidebar) sidebar.classList.remove('open');
    if (sidebarOverlay) sidebarOverlay.classList.remove('active');
    document.body.style.overflow = '';
  };

  if (openSidebarBtn) {
    openSidebarBtn.addEventListener('click', () => {
      if (window.innerWidth > 860) {
        // En escritorio alterna el colapso del sidebar
        toggleSidebarCollapse();
      } else {
        // En móvil/tablet abre el drawer
        openSidebar();
      }
    });
  }

  if (closeSidebarBtn) {
    closeSidebarBtn.addEventListener('click', closeSidebar);
  }

  if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', closeSidebar);
  }

  // Cerrar sidebar al presionar tecla Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (sidebar && sidebar.classList.contains('open')) {
        closeSidebar();
      }
    }
  });

  // Ajustar comportamiento al redimensionar la ventana
  window.addEventListener('resize', () => {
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
   * 4. Fecha Dinámica en Encabezado
   */
  const updateCurrentDate = () => {
    if (!currentDateElement) return;
    const now = new Date();
    const options = {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    };
    const formatted = now.toLocaleDateString('es-ES', options);
    currentDateElement.textContent = formatted.charAt(0).toUpperCase() + formatted.slice(1);
  };

  updateCurrentDate();

  /**
   * 5. Tarjetas de Estadísticas Interactivas (Accesos Directos)
   * Las tarjetas pendientes muestran una notificación amigable sin simular funcionalidad ni abrir páginas vacías.
   */
  const pendingStatCards = document.querySelectorAll('.interactive-card.is-pending');
  pendingStatCards.forEach((card) => {
    card.addEventListener('click', (event) => {
      event.preventDefault();
      const moduleName = card.getAttribute('data-module-name') || 'Módulo';
      showToast(`Módulo "${moduleName}" en preparación. Próximamente disponible.`);
    });
  });

  /**
   * 6. Manejo de Opciones de Menú y Módulos Pendientes
   */
  const menuLinks = document.querySelectorAll('.nav-link-item');
  menuLinks.forEach((link) => {
    link.addEventListener('click', (event) => {
      const isCurrentActive = link.parentElement.classList.contains('active');

      if (isCurrentActive) {
        event.preventDefault();
        return;
      }

      const href = link.getAttribute('href');
      if (!href || href === '#' || href === 'javascript:void(0);') {
        event.preventDefault();
        const sectionName = link.querySelector('span')?.textContent?.trim() || 'Opción';
        showToast(`Módulo "${sectionName}" en preparación. Próximamente disponible.`);

        if (window.innerWidth <= 860) {
          closeSidebar();
        }
      }
    });
  });

  // Elementos pendientes en la vista general
  const pendingFeatureItems = document.querySelectorAll('.feature-item-pending');
  pendingFeatureItems.forEach((item) => {
    item.addEventListener('click', () => {
      const featureTitle = item.querySelector('h4')?.textContent?.trim() || 'Módulo';
      showToast(`Módulo "${featureTitle}" en preparación.`);
    });
  });

  /* ==========================================================================
     7. Notificaciones Emergentes Flotantes Universales (Toasts / Popups)
     ========================================================================== */
  const getOrCreateToastContainer = () => {
    let container = document.getElementById('globalToastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'globalToastContainer';
      container.className = 'toast-container';
      container.setAttribute('aria-live', 'polite');
      document.body.appendChild(container);
    }
    return container;
  };

  const getToastIconSvg = (tipo) => {
    switch (tipo) {
      case 'success':
      case 'exito':
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
      case 'warning':
      case 'aviso':
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
      case 'danger':
      case 'error':
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
      case 'info':
      default:
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>';
    }
  };

  window.mostrarToast = (mensaje, tipo = 'success', duracion = 4500, titulo = '') => {
    if (!mensaje) return;
    const container = getOrCreateToastContainer();
    const popup = document.createElement('div');
    const tipoNormalizado = (tipo === 'exito') ? 'success' : (tipo === 'error' ? 'danger' : tipo);
    popup.className = `toast-popup toast-${tipoNormalizado}`;
    popup.setAttribute('role', 'alert');

    const htmlTitulo = titulo ? `<div class="toast-popup-title">${titulo}</div>` : '';
    const htmlTexto = `<div class="toast-popup-text">${mensaje}</div>`;

    popup.innerHTML = `
      <div class="toast-popup-icon">${getToastIconSvg(tipoNormalizado)}</div>
      <div class="toast-popup-content">
        ${htmlTitulo}
        ${htmlTexto}
      </div>
      <button type="button" class="toast-popup-close" aria-label="Cerrar notificación">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    `;

    const closeBtn = popup.querySelector('.toast-popup-close');
    const cerrarToast = () => {
      popup.classList.remove('show');
      setTimeout(() => {
        if (popup.parentElement) popup.remove();
      }, 400);
    };

    if (closeBtn) closeBtn.addEventListener('click', cerrarToast);

    container.appendChild(popup);

    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        popup.classList.add('show');
      });
    });

    if (duracion > 0) {
      setTimeout(cerrarToast, duracion);
    }
  };

  window.showToast = window.mostrarToast;

  // Auto-activación de cualquier notificación inicial inyectada en el DOM
  document.querySelectorAll('.toast-popup.show').forEach((toastEl) => {
    const closeBtn = toastEl.querySelector('.toast-popup-close');
    const cerrar = () => {
      toastEl.classList.remove('show');
      setTimeout(() => { if (toastEl.parentElement) toastEl.remove(); }, 400);
    };
    if (closeBtn) closeBtn.addEventListener('click', cerrar);
    setTimeout(cerrar, 4500);
  });
});
