/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: assets/js/coordinador/actualizar_masivo_alumnos.js
 * Responsabilidad: Confirmación de guardado de modificaciones masivas, prevención de doble envío
 *                  y gestión de estado transaccional.
 */

document.addEventListener('DOMContentLoaded', () => {
  'use strict';

  // 1. Prevención de doble envío al analizar archivo
  const formSubida = document.getElementById('formImportarAlumnos');
  const btnSubida = document.getElementById('btnSubmitImportacion');

  if (formSubida && btnSubida) {
    formSubida.addEventListener('submit', () => {
      btnSubida.disabled = true;
      btnSubida.innerHTML = `
        <svg class="ia-spin" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
          <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
          <path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"></path>
        </svg>
        <span>Analizando archivo...</span>
      `;
    });
  }

  // 2. Confirmación previa antes de ejecutar la transacción de actualización
  const formConfirmar = document.getElementById('formConfirmarActualizacion');
  const btnConfirmar = document.getElementById('btnEjecutarConfirmacion');

  if (formConfirmar) {
    formConfirmar.addEventListener('submit', (e) => {
      const confirmacion = window.confirm(
        '¿Está seguro de aplicar estas modificaciones masivas en el catálogo de alumnos?\n\n' +
        '• Se actualizarán los datos de los alumnos encontrados.\n' +
        '• Las matrículas institucionales se mantendrán inmutables.\n' +
        '• No se creará ningún registro nuevo.'
      );

      if (!confirmacion) {
        e.preventDefault();
        return;
      }

      if (btnConfirmar) {
        btnConfirmar.disabled = true;
        btnConfirmar.innerHTML = `
          <svg class="ia-spin" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
            <path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"></path>
          </svg>
          <span>Guardando modificaciones...</span>
        `;
      }
    });
  }

  // 3. Manejo de BFCache al volver con el botón atrás del navegador
  window.addEventListener('pageshow', (e) => {
    if (e.persisted) {
      if (btnSubida) {
        btnSubida.disabled = false;
        btnSubida.innerHTML = `
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
            <polyline points="17 8 12 3 7 8"></polyline>
            <line x1="12" y1="3" x2="12" y2="15"></line>
          </svg>
          <span>Analizar y Ver Vista Previa</span>
        `;
      }
      if (btnConfirmar) {
        btnConfirmar.disabled = false;
        btnConfirmar.innerHTML = `
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
            <polyline points="17 21 17 13 7 13 7 21"></polyline>
            <polyline points="7 3 7 8 15 8"></polyline>
          </svg>
          <span>Confirmar y Actualizar Alumnos</span>
        `;
      }
    }
  });
});
