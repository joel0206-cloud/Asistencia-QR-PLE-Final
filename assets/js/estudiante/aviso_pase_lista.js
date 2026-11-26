/**
 * ASISTENCIA QR - Aviso reactivo de pase de lista en el Portal Estudiantil
 * Archivo: assets/js/estudiante/aviso_pase_lista.js
 */
(function () {
  'use strict';

  const contenedor = document.getElementById('avisoPaseLista');
  if (!contenedor) return;

  const endpoint = contenedor.dataset.endpoint || 'asistencia/EstadoPaseLista.php';
  const urlBase = contenedor.dataset.urlBase || 'asistencia/index.php';

  const INTERVALO_BASE = 12000;
  const JITTER = 3000;
  const MAX_BACKOFF = 60000;

  let temporizador = null;
  let intervalo = INTERVALO_BASE;

  function limpiar() {
    if (temporizador !== null) {
      clearTimeout(temporizador);
      temporizador = null;
    }
  }

  function programar(ms) {
    limpiar();
    if (document.hidden) return;
    temporizador = setTimeout(consultar, ms);
  }

  function pintarActivo(data) {
    contenedor.textContent = '';
    contenedor.hidden = false;

    const titulo = document.createElement('strong');
    titulo.className = 'aviso-pase-lista__titulo';
    titulo.textContent = 'Pase de lista abierto';

    const detalle = document.createElement('p');
    detalle.className = 'aviso-pase-lista__detalle';
    detalle.textContent = 'Grupo ' + data.grupo + ' · ' + data.docente;

    contenedor.appendChild(titulo);
    contenedor.appendChild(detalle);

    if (data.ya_registrado) {
      const ok = document.createElement('p');
      ok.className = 'aviso-pase-lista__ok';
      ok.textContent = 'Asistencia registrada ✓ (' + (data.estado || 'Asistencia') + ')';
      contenedor.appendChild(ok);
      return;
    }

    const enlace = document.createElement('a');
    enlace.href = urlBase + '?id_sesion=' + encodeURIComponent(String(data.id_sesion));
    enlace.className = 'aviso-pase-lista__boton';
    enlace.textContent = 'Escanear mi credencial';
    contenedor.appendChild(enlace);
  }

  function pintarInactivo() {
    contenedor.hidden = true;
    contenedor.textContent = '';
  }

  async function consultar() {
    try {
      const respuesta = await fetch(endpoint, {
        cache: 'no-store',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });

      const tipo = respuesta.headers.get('content-type') || '';
      if (!tipo.includes('application/json') || respuesta.status === 401) {
        return;
      }

      const data = await respuesta.json();
      intervalo = INTERVALO_BASE;

      if (data && data.ok === true && data.activo === true) {
        pintarActivo(data);
      } else {
        pintarInactivo();
      }

      programar(INTERVALO_BASE + Math.floor(Math.random() * JITTER * 2) - JITTER);
    } catch (_) {
      intervalo = Math.min(intervalo * 2, MAX_BACKOFF);
      programar(intervalo);
    }
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      limpiar();
    } else {
      consultar();
    }
  });

  window.addEventListener('pageshow', consultar);
  window.addEventListener('pagehide', limpiar);

  consultar();
})();
