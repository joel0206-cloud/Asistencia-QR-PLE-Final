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
      // Priorizar el estado que ya vino renderizado por PHP para evitar saltos
      const serverRenderedCollapsed = sidebar ? sidebar.classList.contains('collapsed') : false;
      const isSavedCollapsed = localStorage.getItem(STORAGE_KEY_COLLAPSED);

      if (isSavedCollapsed !== null) {
        const shouldCollapse = isSavedCollapsed === 'true';
        if (shouldCollapse !== serverRenderedCollapsed) {
          applySidebarState(shouldCollapse);
        }
        // Asegurar que la cookie esté alineada
        saveSidebarState(shouldCollapse);
      } else {
        // Primera visita: guardar la configuración actual en storage y cookie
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
    const tooltipTop = rect.top + (rect.height / 2);

    tooltip.style.left = `${tooltipLeft}px`;
    tooltip.style.top = `${tooltipTop}px`;
    tooltip.classList.add('visible');
    tooltip.setAttribute('aria-hidden', 'false');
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
   * 3. Control del Menú Lateral en Dispositivos Móviles y Botón Superior
   */
  let tiempoUltimaApertura = 0;

  const openSidebar = () => {
    tiempoUltimaApertura = Date.now();
    if (sidebar) sidebar.classList.add('open');
    if (sidebarOverlay) sidebarOverlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  };

  const closeSidebar = () => {
    // Protección contra cierre instantáneo provocado por clics sintéticos retrasados en pantallas táctiles
    if (Date.now() - tiempoUltimaApertura < 450) {
      return;
    }
    if (sidebar) sidebar.classList.remove('open');
    if (sidebarOverlay) sidebarOverlay.classList.remove('active');
    document.body.style.overflow = '';
  };

  const manejarAperturaMenu = (evento) => {
    if (evento) {
      evento.preventDefault();
      evento.stopPropagation();
    }
    if (window.innerWidth <= 860) {
      if (sidebar && sidebar.classList.contains('open')) {
        closeSidebar();
      } else {
        openSidebar();
      }
    } else {
      // En escritorio alterna el colapso del sidebar
      toggleSidebarCollapse();
    }
  };

  if (openSidebarBtn) {
    openSidebarBtn.addEventListener('click', manejarAperturaMenu);
  }

  // Delegación de apertura para botones adicionales en móvil (por ejemplo en barra inferior de navegación)
  document.addEventListener('click', (evento) => {
    const trigger = evento.target.closest('[data-action="open-sidebar"], #btnBottomOpenSidebar');
    if (trigger) {
      evento.preventDefault();
      evento.stopPropagation();
      openSidebar();
    }
  });

  if (closeSidebarBtn) {
    closeSidebarBtn.addEventListener('click', (e) => {
      e.preventDefault();
      closeSidebar();
    });
  }

  if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', (e) => {
      if (Date.now() - tiempoUltimaApertura < 450) return;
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
      if (link.hasAttribute('data-open-ajustes')) {
        if (window.innerWidth <= 860) {
          closeSidebar();
        }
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
        return;
      }

      // Los enlaces con una ruta real siempre conservan la navegación nativa.
      // En móvil se cierra el drawer para que el cambio de vista no deje el
      // menú superpuesto durante la carga de la siguiente página.
      if (window.innerWidth <= 860) {
        closeSidebar();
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

  /* ==========================================================================
     Sistema Global de Tooltips Flotantes para Botones de Acción
     ========================================================================== */
  const tooltipGlobal = document.createElement('div');
  tooltipGlobal.className = 'vqr-floating-tooltip';
  tooltipGlobal.setAttribute('role', 'tooltip');
  tooltipGlobal.setAttribute('aria-hidden', 'true');
  document.body.appendChild(tooltipGlobal);

  let tooltipTargetActual = null;

  const posicionarTooltip = (target) => {
    const rect = target.getBoundingClientRect();
    const tooltipRect = tooltipGlobal.getBoundingClientRect();
    const paddingPantalla = 8;

    // Calcular posición centrada horizontalmente respecto al elemento
    let left = rect.left + rect.width / 2 - tooltipRect.width / 2;
    if (left < paddingPantalla) {
      left = paddingPantalla;
    } else if (left + tooltipRect.width > window.innerWidth - paddingPantalla) {
      left = window.innerWidth - tooltipRect.width - paddingPantalla;
    }

    // Por defecto arriba del botón; si no cabe arriba, mostrar abajo
    let top = rect.top - tooltipRect.height - 8;
    tooltipGlobal.classList.remove('placement-bottom');

    if (top < paddingPantalla) {
      top = rect.bottom + 8;
      tooltipGlobal.classList.add('placement-bottom');
    }

    tooltipGlobal.style.left = `${Math.round(left)}px`;
    tooltipGlobal.style.top = `${Math.round(top)}px`;
  };

  const obtenerTextoTooltip = (target) => {
    // Si es un botón de acción de tabla, mostrar texto directo y conciso
    if (target.classList.contains('edit') || target.classList.contains('editar') || target.classList.contains('btn-edit-carrera') || target.classList.contains('btn-edit-nivel') || target.classList.contains('btn-editar-periodo') || target.classList.contains('btn-editar-grupo') || target.classList.contains('btn-editar-alumno') || target.classList.contains('btn-edit-docente')) {
      return 'Editar';
    }
    if (target.classList.contains('toggle-activate') || target.classList.contains('activar')) {
      return 'Activar';
    }
    if (target.classList.contains('toggle-deactivate') || target.classList.contains('desactivar')) {
      return 'Desactivar';
    }
    if (target.classList.contains('reasignar') || target.classList.contains('btn-reasignar')) {
      return 'Reasignar';
    }
    if (target.classList.contains('alumnos') || target.classList.contains('btn-alumnos-grupo')) {
      return 'Inscribir alumno';
    }
    return target.getAttribute('data-tooltip') || target.getAttribute('title') || '';
  };

  const mostrarTooltip = (target) => {
    const texto = obtenerTextoTooltip(target);
    if (!texto || !texto.trim()) return;

    // Si tiene title nativo, lo guardamos temporalmente en data-tooltip para que el navegador no muestre el title por defecto
    if (target.hasAttribute('title')) {
      target.setAttribute('data-tooltip-original', target.getAttribute('title'));
      target.removeAttribute('title');
    }

    tooltipTargetActual = target;
    tooltipGlobal.textContent = texto;
    tooltipGlobal.classList.add('visible');
    tooltipGlobal.setAttribute('aria-hidden', 'false');

    posicionarTooltip(target);
  };

  const ocultarTooltip = () => {
    if (!tooltipTargetActual) return;
    tooltipGlobal.classList.remove('visible');
    tooltipGlobal.setAttribute('aria-hidden', 'true');
    tooltipTargetActual = null;
  };

  // Delegación de eventos para capturar elementos de acción en tablas y formularios (.btn-table-action, .btn-action-sm, [data-tooltip])
  // Se excluyen expresamente los enlaces y elementos de la barra lateral (.sidebar, .nav-link-item, #btnToggleSidebar) para evitar tooltips duplicados en el menú
  document.addEventListener('pointerenter', (e) => {
    const target = e.target.closest && e.target.closest('.btn-table-action, .btn-action-sm, [data-tooltip]:not(.nav-link-item):not(.sidebar *):not(#btnToggleSidebar)');
    if (target) {
      mostrarTooltip(target);
    }
  }, true);

  document.addEventListener('pointerleave', (e) => {
    if (tooltipTargetActual && (!e.target.closest || !e.target.closest('.btn-table-action, .btn-action-sm, [data-tooltip]:not(.nav-link-item):not(.sidebar *):not(#btnToggleSidebar)'))) {
      ocultarTooltip();
    }
  }, true);

  document.addEventListener('focusin', (e) => {
    const target = e.target.closest && e.target.closest('.btn-table-action, .btn-action-sm, [data-tooltip]:not(.nav-link-item):not(.sidebar *):not(#btnToggleSidebar)');
    if (target) {
      mostrarTooltip(target);
    }
  });

  document.addEventListener('focusout', () => {
    ocultarTooltip();
  });

  // Si se hace clic o scroll, ocultar inmediatamente el tooltip
  window.addEventListener('scroll', ocultarTooltip, true);
  document.addEventListener('pointerdown', ocultarTooltip);
});
