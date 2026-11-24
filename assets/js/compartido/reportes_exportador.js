/**
 * ASISTENCIA QR - Controlador del Exportador Inteligente de Reportes Académicos
 * Archivo: assets/js/compartido/reportes_exportador.js
 * Responsabilidad:
 *   - Controla el despliegue del menú "Exportar por Período / Clase..."
 *   - Alterna entre niveles (Mes Completo, Por Semana, Solo una Clase)
 *   - Actualiza en tiempo real las URLs de descarga (Excel, PDF, CSV)
 *     con los parámetros validados (alcance y valor).
 */
(function () {
  'use strict';

  function initSmartExporter(wrapper) {
    const trigger = wrapper.querySelector('[data-smart-trigger]');
    const dropdown = wrapper.querySelector('[data-smart-dropdown]');
    if (!trigger || !dropdown) return;

    const baseUrl = wrapper.getAttribute('data-export-base') || 'Index.php';
    const tabs = Array.from(dropdown.querySelectorAll('[data-smart-tab]'));
    const panels = Array.from(dropdown.querySelectorAll('[data-smart-panel]'));
    const summaryEl = dropdown.querySelector('[data-smart-summary]');
    const downloadLinks = Array.from(dropdown.querySelectorAll('[data-smart-format]'));

    let currentScope = 'mes';
    let currentValue = '';
    let currentLabel = '';

    function updateDownloadLinks() {
      const hasValidSelection = currentValue !== '';
      downloadLinks.forEach((link) => {
        const format = link.getAttribute('data-smart-format') || 'xlsx';
        if (!hasValidSelection) {
          link.setAttribute('href', '#');
          link.classList.add('is-disabled');
          link.setAttribute('aria-disabled', 'true');
          return;
        }
        const sep = baseUrl.includes('?') ? '&' : '?';
        const url =
          baseUrl +
          sep +
          'exportar=' +
          encodeURIComponent(format) +
          '&alcance=' +
          encodeURIComponent(currentScope) +
          '&valor=' +
          encodeURIComponent(currentValue);
        link.setAttribute('href', url);
        link.classList.remove('is-disabled');
        link.removeAttribute('aria-disabled');
      });

      if (summaryEl) {
        summaryEl.textContent = hasValidSelection
          ? currentLabel
          : 'No hay clases finalizadas registradas para este nivel.';
      }
    }

    function selectOption(optionBtn) {
      if (!optionBtn) {
        currentValue = '';
        currentLabel = '';
        updateDownloadLinks();
        return;
      }

      const panel = optionBtn.closest('[data-smart-panel]');
      if (panel) {
        panel.querySelectorAll('[data-smart-option]').forEach((btn) => {
          btn.classList.remove('is-selected');
          btn.setAttribute('aria-pressed', 'false');
        });
      }

      optionBtn.classList.add('is-selected');
      optionBtn.setAttribute('aria-pressed', 'true');

      currentScope = optionBtn.getAttribute('data-scope') || currentScope;
      currentValue = optionBtn.getAttribute('data-value') || '';
      currentLabel = optionBtn.getAttribute('data-label') || '';
      updateDownloadLinks();
    }

    function activateTab(tabName) {
      currentScope = tabName;

      tabs.forEach((btn) => {
        const isTarget = btn.getAttribute('data-smart-tab') === tabName;
        btn.classList.toggle('is-active', isTarget);
        btn.setAttribute('aria-selected', isTarget ? 'true' : 'false');
      });

      let activePanel = null;
      panels.forEach((panel) => {
        const isTarget = panel.getAttribute('data-smart-panel') === tabName;
        panel.classList.toggle('is-active', isTarget);
        if (isTarget) activePanel = panel;
      });

      if (activePanel) {
        const selected =
          activePanel.querySelector('[data-smart-option].is-selected') ||
          activePanel.querySelector('[data-smart-option]');
        selectOption(selected);
      } else {
        selectOption(null);
      }
    }

    function setOpen(open) {
      dropdown.classList.toggle('is-open', open);
      trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const willOpen = !dropdown.classList.contains('is-open');
      // Cerrar otros posibles menús abiertos
      document.querySelectorAll('[data-smart-dropdown].is-open').forEach((other) => {
        if (other !== dropdown) other.classList.remove('is-open');
      });
      setOpen(willOpen);
    });

    tabs.forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const targetTab = btn.getAttribute('data-smart-tab');
        if (targetTab) activateTab(targetTab);
      });
    });

    dropdown.querySelectorAll('[data-smart-option]').forEach((opt) => {
      opt.addEventListener('click', (e) => {
        e.preventDefault();
        selectOption(opt);
      });
    });

    downloadLinks.forEach((link) => {
      link.addEventListener('click', (e) => {
        if (link.classList.contains('is-disabled')) {
          e.preventDefault();
          return;
        }
        setOpen(false);
      });
    });

    document.addEventListener('click', (e) => {
      if (!wrapper.contains(e.target)) {
        setOpen(false);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        setOpen(false);
      }
    });

    // Inicializar en la primera pestaña disponible (mes)
    activateTab('mes');
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-smart-exporter]').forEach(initSmartExporter);
  });
})();
