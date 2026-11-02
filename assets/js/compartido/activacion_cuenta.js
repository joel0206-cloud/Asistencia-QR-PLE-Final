/**
 * ASISTENCIA QR - Lógica de Activación de Cuenta y Temporizador
 * Archivo: assets/js/compartido/activacion_cuenta.js
 */
document.addEventListener('DOMContentLoaded', function () {
  const timerElement = document.getElementById('countdownTimer');
  const formActivacion = document.getElementById('formActivacion');
  const inputPass = document.getElementById('contrasena_nueva');
  const inputConfirm = document.getElementById('confirmar_contrasena');
  const btnSubmit = document.getElementById('btnSubmitActivacion');
  const feedbackMatch = document.getElementById('feedbackPasswordMatch');

  // Limpiar campos de contraseña al salir de la página (anti-caché por navegación hacia atrás)
  window.addEventListener('pagehide', function () {
    if (inputPass) inputPass.value = '';
    if (inputConfirm) inputConfirm.value = '';
  });

  // 1. Temporizador de 30 segundos (medio minuto para pruebas)
  if (timerElement) {
    let segundosRestantes = parseInt(timerElement.getAttribute('data-segundos-restantes') || '30', 10);
    if (isNaN(segundosRestantes) || segundosRestantes < 0) {
      segundosRestantes = 0;
    }

    const formatearTiempo = function (segundos) {
      const m = Math.floor(segundos / 60);
      const s = segundos % 60;
      return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    };

    timerElement.textContent = formatearTiempo(segundosRestantes);

    const intervalo = setInterval(function () {
      segundosRestantes--;

      if (segundosRestantes <= 0) {
        clearInterval(intervalo);
        timerElement.textContent = '00:00';
        if (btnSubmit) {
          btnSubmit.disabled = true;
          btnSubmit.textContent = 'Tiempo expirado. Redirigiendo...';
        }
        // Redirigir a matricula.php al agotarse el plazo
        window.location.href = 'matricula.php?expirado=1';
      } else {
        timerElement.textContent = formatearTiempo(segundosRestantes);
        if (segundosRestantes <= 10) {
          timerElement.style.color = '#ef4444'; // Alerta roja últimos 10 segundos
        }
      }
    }, 1000);
  }

  // 2. Validación en tiempo real de longitud (máx 72 bytes para BCRYPT) y coincidencia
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

