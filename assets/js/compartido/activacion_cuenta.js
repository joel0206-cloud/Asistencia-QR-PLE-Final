/**
 * ASISTENCIA QR - Lógica de Activación de Cuenta
 * Archivo: assets/js/compartido/activacion_cuenta.js
 */
document.addEventListener('DOMContentLoaded', function () {
  const formActivacion = document.getElementById('formActivacion');
  const inputPass = document.getElementById('contrasena_nueva');
  const inputConfirm = document.getElementById('confirmar_contrasena');
  const feedbackMatch = document.getElementById('feedbackPasswordMatch');

  // Mostrar / ocultar contraseña en campos de activación
  document.querySelectorAll('[data-toggle-password]').forEach(function (btnToggle) {
    btnToggle.addEventListener('click', function () {
      const selector = btnToggle.getAttribute('data-toggle-password');
      const targetInput = selector ? document.querySelector(selector) : null;
      if (!targetInput) return;

      const mostrar = targetInput.type === 'password';
      targetInput.type = mostrar ? 'text' : 'password';
      btnToggle.setAttribute('aria-pressed', String(mostrar));

      const eye = btnToggle.querySelector('.icon-eye');
      const eyeOff = btnToggle.querySelector('.icon-eye-off');
      if (eye) eye.style.display = mostrar ? 'none' : 'block';
      if (eyeOff) eyeOff.style.display = mostrar ? 'block' : 'none';
    });
  });

  // Limpiar campos de contraseña al salir de la página (anti-caché por navegación hacia atrás)
  window.addEventListener('pagehide', function () {
    if (inputPass) inputPass.value = '';
    if (inputConfirm) inputConfirm.value = '';
  });

  // Validación en tiempo real de longitud (máx 72 bytes para BCRYPT) y coincidencia
  const calcularBytesUtf8 = function (str) {
    return new TextEncoder().encode(str).length;
  };

  const validarContrasenas = function () {
    if (!inputPass || !inputConfirm || !feedbackMatch) return;

    const valPass = inputPass.value;
    const valConfirm = inputConfirm.value;
    const bytesPass = calcularBytesUtf8(valPass);

    feedbackMatch.textContent = '';
    feedbackMatch.style.color = '#fda4af';

    if (valPass.length > 0 && valPass.length < 8) {
      feedbackMatch.textContent = '• La contraseña debe tener al menos 8 caracteres.';
      return false;
    }

    if (bytesPass > 72) {
      feedbackMatch.textContent = '• La contraseña excede el límite de 72 bytes permitido.';
      return false;
    }

    if (valConfirm.length > 0) {
      if (valPass !== valConfirm) {
        feedbackMatch.textContent = '• Las contraseñas no coinciden.';
        return false;
      } else {
        feedbackMatch.textContent = '✓ Las contraseñas coinciden.';
        feedbackMatch.style.color = '#34d399';
        return true;
      }
    }

    return true;
  };

  if (inputPass) {
    inputPass.addEventListener('input', validarContrasenas);
  }
  if (inputConfirm) {
    inputConfirm.addEventListener('input', validarContrasenas);
  }

  if (formActivacion) {
    formActivacion.addEventListener('submit', function (e) {
      if (!inputPass || !inputConfirm) return;
      const valPass = inputPass.value;
      const valConfirm = inputConfirm.value;
      const bytesPass = calcularBytesUtf8(valPass);

      if (valPass.length < 8) {
        e.preventDefault();
        alert('La contraseña debe tener al menos 8 caracteres.');
        inputPass.focus();
        return;
      }

      if (bytesPass > 72) {
        e.preventDefault();
        alert('La contraseña excede el límite máximo de 72 bytes.');
        inputPass.focus();
        return;
      }

      if (valPass !== valConfirm) {
        e.preventDefault();
        alert('Las contraseñas no coinciden. Por favor verifíquelas.');
        inputConfirm.focus();
        return;
      }
    });
  }
});

