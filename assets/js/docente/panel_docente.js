/**
 * Portal Docente - Control de Interfaz y Comportamiento Responsivo
 * ASISTENCIA QR - Identidad Institucional Verde y Blanca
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
   * 2. Fecha Dinámica en Encabezado (Formateo en español)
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

  /**
   * 7. Búsqueda y Paginación Asíncrona en Listados Docentes
   */
  const teacherFilterForm = document.querySelector('.teacher-filter-form, .teacher-detail-search');
  if (teacherFilterForm && typeof iniciarBusquedaAutomatica === 'function') {
    iniciarBusquedaAutomatica({
      form: teacherFilterForm,
      input: teacherFilterForm.querySelector('input[type="search"]'),
      filtros: Array.from(teacherFilterForm.querySelectorAll('select')),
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
