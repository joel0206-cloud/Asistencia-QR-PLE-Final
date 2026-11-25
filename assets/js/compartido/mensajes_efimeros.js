/** Mensajes de acceso y activación de consumo único en el navegador. */
document.addEventListener('DOMContentLoaded', () => {
  const limpiarMensajes = () => {
    document.querySelectorAll('#globalToastContainer .toast-popup, .alert[role="alert"]')
      .forEach((mensaje) => mensaje.remove());
  };

  document.addEventListener('click', (event) => {
    const boton = event.target.closest('[data-dismiss-alert]');
    if (!boton) return;
    boton.closest('.toast-popup, .alert[role="alert"]')?.remove();
  });

  document.querySelectorAll('#globalToastContainer .toast-popup').forEach((toast) => {
    window.setTimeout(() => toast.remove(), 6000);
  });

  window.addEventListener('pagehide', limpiarMensajes);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) limpiarMensajes();
  });
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) limpiarMensajes();
  });
});
