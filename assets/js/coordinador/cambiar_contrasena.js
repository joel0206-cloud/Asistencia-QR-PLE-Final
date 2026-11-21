document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('.cambiar-contrasena-form');
  if (!form || !window.ValidacionQR) return;

  const nueva = form.querySelector('#contrasenaNueva');
  const confirmacion = form.querySelector('#contrasenaConfirmacion');

  [nueva, confirmacion].forEach((campo) => {
    campo.addEventListener('input', () => {
      if (campo.value !== '') window.ValidacionQR.validarCampo(campo, { normalizar: false });
      if (campo === nueva && confirmacion.value !== '') {
        window.ValidacionQR.validarCampo(confirmacion, { normalizar: false });
      }
    });
  });
});
