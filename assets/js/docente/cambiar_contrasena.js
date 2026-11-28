/**
 * ASISTENCIA QR - Portal Docente
 * Módulo: Seguridad / Cuenta
 * Archivo: assets/js/docente/cambiar_contrasena.js
 * Responsabilidad: Control interactivo de visualización de contraseñas y validación en tiempo real.
 */

document.addEventListener('DOMContentLoaded', () => {
  'use strict';

  // 1. Alternadores de visibilidad de contraseñas (Mostrar / Ocultar)
  const toggleButtons = document.querySelectorAll('.btn-toggle-password');
  toggleButtons.forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const targetId = btn.getAttribute('data-toggle-for');
      if (!targetId) return;

      const input = document.getElementById(targetId);
      if (!input) return;

      const isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';

      btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
      btn.setAttribute('aria-label', (isPassword ? 'Ocultar ' : 'Mostrar ') + (input.getAttribute('data-etiqueta') || 'contraseña'));

      const iconEye = btn.querySelector('.icon-eye');
      const iconEyeOff = btn.querySelector('.icon-eye-off');
      if (iconEye && iconEyeOff) {
        iconEye.style.display = isPassword ? 'none' : 'inline-block';
        iconEyeOff.style.display = isPassword ? 'inline-block' : 'none';
      }

      input.focus();
    });
  });

  // 2. Validación en tiempo real con ValidacionQR (si está cargado en el portal)
  const form = document.querySelector('.teacher-change-password-form');
  if (!form) return;

  const inputNueva = form.querySelector('#contrasenaNueva');
  const inputConfirmacion = form.querySelector('#contrasenaConfirmacion');

  if (window.ValidacionQR && inputNueva && inputConfirmacion) {
    [inputNueva, inputConfirmacion].forEach((campo) => {
      campo.addEventListener('input', () => {
        if (campo.value !== '') {
          window.ValidacionQR.validarCampo(campo, { normalizar: false });
        }
        if (campo === inputNueva && inputConfirmacion.value !== '') {
          window.ValidacionQR.validarCampo(inputConfirmacion, { normalizar: false });
        }
      });
    });
  }

  // 3. Protección ante envíos múltiples
  form.addEventListener('submit', (e) => {
    const btnSubmit = form.querySelector('button[type="submit"]');
    if (!btnSubmit) return;

    if (btnSubmit.disabled) {
      e.preventDefault();
      return;
    }

    btnSubmit.disabled = true;
    const textoOriginal = btnSubmit.textContent;
    btnSubmit.textContent = 'Actualizando...';

    // Timeout de seguridad en caso de fallo de red
    setTimeout(() => {
      btnSubmit.disabled = false;
      btnSubmit.textContent = textoOriginal;
    }, 6000);
  });
});
