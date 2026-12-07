/**
 * Panel del Coordinador - Control de Interfaz y Comportamiento Responsivo
 * ASISTENCIA QR
 */

document.addEventListener('DOMContentLoaded', () => {
  // Elementos DOM principales del panel
  const toastNotification = document.getElementById('actionToast');
  const currentDateElement = document.getElementById('currentDate');

  // Retirar la clase .preload tras la carga inicial para permitir transiciones suaves en acciones del usuario
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      document.body.classList.remove('preload');
      const wrapper = document.getElementById('dashboardWrapper');
      if (wrapper) wrapper.classList.remove('preload');
    });
  });

  // Delegar control del sidebar al controlador único global si aún no se ha inicializado
  if (window.AsistenciaQRMenuGlobal && typeof window.AsistenciaQRMenuGlobal.init === 'function') {
    window.AsistenciaQRMenuGlobal.init();
  }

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
   * 2. Fecha Dinámica en Encabezado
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
   * 3. Tarjetas de Estadísticas Interactivas (Accesos Directos)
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
      <button type="button" class="toast-popup-close" data-dismiss-alert aria-label="Cerrar mensaje">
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

  const limpiarNotificacionesEfimeras = () => {
    document.querySelectorAll('#globalToastContainer .toast-popup').forEach((toast) => toast.remove());
    toastNotification?.classList.remove('show');
  };
  window.addEventListener('pagehide', limpiarNotificacionesEfimeras);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) limpiarNotificacionesEfimeras();
  });
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) limpiarNotificacionesEfimeras();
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
    if (target.classList.contains('view') || target.classList.contains('ver') || target.classList.contains('btn-ver-detalle')) {
      return 'Ver detalle';
    }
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
    if (target.classList.contains('key') || target.classList.contains('btn-contrasena-alumno') || target.classList.contains('btn-cambiar-password-docente')) {
      return 'Cambiar contraseña';
    }
    return target.getAttribute('data-tooltip') || target.getAttribute('data-tooltip-original') || target.getAttribute('title') || '';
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
  // Se excluyen expresamente los enlaces y elementos de la barra lateral (.sidebar, .nav-link-item) para evitar tooltips duplicados en el menú
  document.addEventListener('pointerover', (e) => {
    const target = e.target.closest && e.target.closest('.btn-table-action, .btn-action-sm, [data-tooltip]:not(.nav-link-item):not(.sidebar *)');
    if (target && target !== tooltipTargetActual) {
      mostrarTooltip(target);
    }
  });

  document.addEventListener('pointerout', (e) => {
    if (tooltipTargetActual && (!e.relatedTarget || !tooltipTargetActual.contains(e.relatedTarget))) {
      ocultarTooltip();
    }
  });

  document.addEventListener('focusin', (e) => {
    const target = e.target.closest && e.target.closest('.btn-table-action, .btn-action-sm, [data-tooltip]:not(.nav-link-item):not(.sidebar *)');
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
