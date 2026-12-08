/**
 * ASISTENCIA QR - Controlador Compartido de Tema Claro y Oscuro
 * Archivo: assets/js/compartido/modo_oscuro.js
 * Responsabilidad:
 * - Gestionar el modal accesible de Ajustes Generales (Coordinador y Docente).
 * - Aplicar y persistir la preferencia de tema en localStorage aislada por rol y usuario.
 * - Permitir regresar al Tema Claro en cualquier momento.
 */

(function () {
  'use strict';

  const DEFAULT_THEME = 'claro';

  /**
   * Obtiene la clave única de localStorage para el usuario y rol en sesión.
   */
  const obtenerClaveAlmacenamiento = (modalEl) => {
    if (window.ASISTENCIA_QR_TEMA_KEY && typeof window.ASISTENCIA_QR_TEMA_KEY === 'string') {
      return window.ASISTENCIA_QR_TEMA_KEY;
    }
    if (modalEl) {
      const keyAttr = modalEl.getAttribute('data-storage-key');
      if (keyAttr) return keyAttr;
    }
    return 'asistencia_qr_tema_default';
  };

  /**
   * Lee el tema guardado o retorna 'claro' por defecto.
   */
  const leerTemaGuardado = (storageKey) => {
    try {
      const guardado = localStorage.getItem(storageKey);
      return guardado === 'oscuro' ? 'oscuro' : DEFAULT_THEME;
    } catch (e) {
      return DEFAULT_THEME;
    }
  };

  /**
   * Aplica el tema en el elemento raíz <html> y actualiza los controles del modal.
   */
  const aplicarTema = (tema, storageKey, guardar = true) => {
    const temaNormalizado = tema === 'oscuro' ? 'oscuro' : 'claro';
    document.documentElement.setAttribute('data-theme', temaNormalizado);

    if (guardar && storageKey) {
      try {
        localStorage.setItem(storageKey, temaNormalizado);
      } catch (e) {}
    }

    // Sincronizar estado ARIA de los botones de opción (modal Coordinador)
    const opciones = document.querySelectorAll('[data-set-theme]');
    opciones.forEach((btn) => {
      const valorBtn = btn.getAttribute('data-set-theme');
      const activo = valorBtn === temaNormalizado;
      btn.setAttribute('aria-checked', activo ? 'true' : 'false');
    });

    // Sincronizar botón directo de tema en el Portal Docente
    const botonesDocente = document.querySelectorAll('[data-toggle-theme-docente="true"]');
    botonesDocente.forEach((btn) => {
      const iconEl = btn.querySelector('.theme-icon');
      const textEl = btn.querySelector('.theme-text');
      if (temaNormalizado === 'oscuro') {
        if (iconEl) iconEl.textContent = '🌙';
        if (textEl) textEl.textContent = 'Oscuro';
        btn.setAttribute('title', 'Cambiar a Modo Claro');
        btn.setAttribute('aria-pressed', 'true');
      } else {
        if (iconEl) iconEl.textContent = '☀️';
        if (textEl) textEl.textContent = 'Claro';
        btn.setAttribute('title', 'Cambiar a Modo Oscuro');
        btn.setAttribute('aria-pressed', 'false');
      }
    });
  };

  document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('modalAjustesGenerales');
    const storageKey = obtenerClaveAlmacenamiento(modal);

    // Asegurar sincronización inicial con los controles visibles
    const temaActual = leerTemaGuardado(storageKey);
    aplicarTema(temaActual, storageKey, false);

    // Toggle directo de tema para el Portal Docente (docentes/ y ple_frontend/docente/)
    const botonesToggleDocente = document.querySelectorAll('[data-toggle-theme-docente="true"]');
    botonesToggleDocente.forEach((btn) => {
      btn.addEventListener('click', () => {
        const actual = document.documentElement.getAttribute('data-theme') === 'oscuro' ? 'oscuro' : 'claro';
        const nuevoTema = actual === 'oscuro' ? 'claro' : 'oscuro';
        aplicarTema(nuevoTema, storageKey, true);
      });
    });

    if (!modal) return;

    const triggersAbrir = document.querySelectorAll('[data-open-ajustes="true"]');
    const botonesCerrar = modal.querySelectorAll('[data-close-ajustes="true"]');
    const botonesTema = Array.from(modal.querySelectorAll('[data-set-theme]'));

    let elementoFocoPrevio = null;

    const ocultarTooltipSidebar = () => {
      const tooltip = document.getElementById('sidebarFloatingTooltip');
      if (!tooltip) return;
      tooltip.classList.remove('visible');
      tooltip.setAttribute('aria-hidden', 'true');
    };

    const abrirModalAjustes = (evento) => {
      if (evento) {
        evento.preventDefault();
        evento.stopPropagation();
      }
      elementoFocoPrevio = document.activeElement instanceof HTMLElement ? document.activeElement : null;

      // Sincronizar estado visual antes de mostrar
      const temaVigente = leerTemaGuardado(storageKey);
      aplicarTema(temaVigente, storageKey, false);

      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
      ocultarTooltipSidebar();

      // Enfocar la opción actualmente activa para navegación por teclado
      const opcionActiva = modal.querySelector('[data-set-theme][aria-checked="true"]') || botonesTema[0];
      if (opcionActiva instanceof HTMLElement) {
        setTimeout(() => opcionActiva.focus(), 40);
      }
    };

    const cerrarModalAjustes = () => {
      if (!modal.classList.contains('open')) return;
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
      if (elementoFocoPrevio && typeof elementoFocoPrevio.focus === 'function') {
        elementoFocoPrevio.focus();
      }
      ocultarTooltipSidebar();
    };

    triggersAbrir.forEach((btn) => {
      btn.addEventListener('click', abrirModalAjustes);
    });

    botonesCerrar.forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        cerrarModalAjustes();
      });
    });

    // Cerrar al hacer clic en el fondo oscuro (backdrop)
    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        cerrarModalAjustes();
      }
    });

    // Selección de tema por clic y por teclado (flechas)
    botonesTema.forEach((btn, idx) => {
      btn.addEventListener('click', () => {
        const nuevoTema = btn.getAttribute('data-set-theme') || DEFAULT_THEME;
        aplicarTema(nuevoTema, storageKey, true);
        ocultarTooltipSidebar();
      });

      btn.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
          e.preventDefault();
          const sig = botonesTema[(idx + 1) % botonesTema.length];
          if (sig) {
            sig.focus();
            aplicarTema(sig.getAttribute('data-set-theme') || DEFAULT_THEME, storageKey, true);
            ocultarTooltipSidebar();
          }
        } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
          e.preventDefault();
          const ant = botonesTema[(idx - 1 + botonesTema.length) % botonesTema.length];
          if (ant) {
            ant.focus();
            aplicarTema(ant.getAttribute('data-set-theme') || DEFAULT_THEME, storageKey, true);
            ocultarTooltipSidebar();
          }
        }
      });
    });

    // Cerrar con tecla Escape
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && modal.classList.contains('open')) {
        e.preventDefault();
        cerrarModalAjustes();
      }
    });
  });
})();

