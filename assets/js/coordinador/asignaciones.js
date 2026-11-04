/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: asignaciones.js
 * Responsabilidad: Manejo interactivo de modales accesibles, filtrado dinámico de grupos,
 *                  consulta de alumnos inscritos/disponibles y confirmación de bajas/cambios.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Búsqueda automática estandarizada en Asignaciones
    if (typeof iniciarBusquedaAutomatica === 'function') {
        iniciarBusquedaAutomatica({
            input: '#buscarAsignacion',
            form: '#formFiltrosAsignaciones',
            btnLimpiar: '#btnLimpiarAsignaciones',
            filtros: ['#filtroPeriodo', '#filtroNivel', '#filtroEstado'],
            debounceMs: 300,
            paramBusqueda: 'busqueda',
            paramPagina: 'pagina',
            selectorTbody: '.custom-table tbody',
            selectorPaginacion: '.paginacion-tabla',
            selectorFooter: '.table-footer'
        });
    }
  const modalDocente = document.getElementById('modalDocente');
  const modalAlumnos = document.getElementById('modalAlumnos');
  const formAccion = document.getElementById('formAccion');
  const accionRapida = document.getElementById('accionRapida');

  // Control de Apertura y Cierre Accesible de Modales
  const abrirModal = (modal) => {
    if (!modal) return;
    const formInterno = modal.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    const focusable = modal.querySelector('select, input, button:not([data-cerrar])');
    if (focusable) {
      focusable.focus();
    }
  };

  const cerrarModal = (modal) => {
    if (!modal) return;
    const formInterno = modal.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  };

  document.querySelectorAll('[data-cerrar]').forEach((boton) => {
    boton.addEventListener('click', () => {
      cerrarModal(boton.closest('.modal-overlay'));
    });
  });

  [modalDocente, modalAlumnos].forEach((modal) => {
    if (!modal) return;
    modal.addEventListener('click', (e) => {
      if (e.target === modal) {
        cerrarModal(modal);
      }
    });
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      cerrarModal(modalDocente);
      cerrarModal(modalAlumnos);
      cerrarModal(modalConfirmarAsignacion);
      cerrarModal(document.getElementById('modalConfirmarBajaAlumno'));
      cerrarModal(document.getElementById('modalConfirmarCambioGrupo'));
    }
  });

  // Envío seguro de acciones rápidas POST mediante formAccion
  const enviarAccion = (accion, parametros = {}) => {
    if (!formAccion || !accionRapida) return;
    accionRapida.value = accion;

    // Limpiar inputs dinámicos anteriores excepto los fijos
    formAccion.querySelectorAll('input:not(#accionRapida):not([name="csrf_token"]):not([name="origen"])').forEach((el) => el.remove());

    Object.entries(parametros).forEach(([clave, valor]) => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = clave;
      input.value = valor;
      formAccion.appendChild(input);
    });

    formAccion.submit();
  };

  // 1. Abrir Modal para Asignar Docente Nuevo a Grupo
  const btnAbrirCrear = document.getElementById('abrirCrearAsignacion');
  if (btnAbrirCrear) {
    btnAbrirCrear.addEventListener('click', () => {
      const titulo = document.getElementById('tituloDocente');
      const accion = document.getElementById('accionDocente');
      const idAsig = document.getElementById('idAsignacionDocente');
      const fgPeriodo = document.getElementById('periodoDocente')?.closest('.form-group');
      const fgGrupo = document.getElementById('grupoDocente')?.closest('.form-group');

      if (titulo) titulo.textContent = 'Asignar Docente a Grupo';
      if (accion) accion.value = 'crear_docente';
      if (idAsig) idAsig.value = '';
      if (fgPeriodo) fgPeriodo.style.display = '';
      if (fgGrupo) fgGrupo.style.display = '';

      abrirModal(modalDocente);
    });
  }

  // 2. Abrir Modal para Reasignar Docente a un Grupo (Delegación Global de Eventos)
  document.addEventListener('click', (e) => {
    const boton = e.target.closest('.btn-reasignar');
    if (!boton) return;

    const id = boton.dataset.id;
    const docenteActual = boton.dataset.docente || '';
    const grupoNombre = boton.dataset.grupo || '';

    const titulo = document.getElementById('tituloDocente');
    const accion = document.getElementById('accionDocente');
    const idAsig = document.getElementById('idAsignacionDocente');
    const fgPeriodo = document.getElementById('periodoDocente')?.closest('.form-group');
    const fgGrupo = document.getElementById('grupoDocente')?.closest('.form-group');

    if (titulo) titulo.textContent = `Reasignar Docente — ${grupoNombre}`;
    if (accion) accion.value = 'reasignar_docente';
    if (idAsig) idAsig.value = id;
    if (fgPeriodo) fgPeriodo.style.display = 'none';
    if (fgGrupo) fgGrupo.style.display = 'none';

    abrirModal(modalDocente);
  });

  // 3. Activar / Desactivar Asignación Docente con Modal Accesible (Delegación Global de Eventos)
  const modalConfirmarAsignacion = document.getElementById('modalConfirmarEstadoAsignacion');
  const toggleAsignacionIcon = document.getElementById('toggleAsignacionIcon');
  const toggleAsignacionMensaje = document.getElementById('toggleAsignacionMensaje');
  const btnSubmitConfirmarAsignacion = document.getElementById('btnSubmitConfirmarAsignacion');
  const tituloModalConfirmarAsignacionTexto = document.getElementById('tituloModalConfirmarAsignacionTexto');
  const confirmarDetalleBoxAsignacion = document.getElementById('confirmarDetalleBoxAsignacion');
  const confirmarDetalleTextoAsignacion = document.getElementById('confirmarDetalleTextoAsignacion');
  let idAsignacionPendiente = null;

  document.addEventListener('click', (e) => {
    const boton = e.target.closest('.btn-toggle-docente');
    if (!boton) return;

    const id = boton.dataset.id;
    const estadoActual = boton.dataset.estado;
    const docente = boton.dataset.docente || 'este docente';
    const grupo = boton.dataset.grupo || 'este grupo';
    idAsignacionPendiente = id;

    const esDesactivar = (estadoActual === 'Activa');
    const accionCap = esDesactivar ? 'Desactivar' : 'Activar';

    if (tituloModalConfirmarAsignacionTexto) {
      tituloModalConfirmarAsignacionTexto.textContent = 'Confirmar ' + accionCap + ' Asignación';
    }

    if (esDesactivar) {
      // Desactivar: Rojo semántico
      if (toggleAsignacionIcon) toggleAsignacionIcon.style.color = '#dc2626';
      if (toggleAsignacionMensaje) {
        toggleAsignacionMensaje.innerHTML = '¿Está seguro de que desea desactivar la asignación del docente «<strong>' + escaparHtml(docente) + '</strong>» para «<strong>' + escaparHtml(grupo) + '</strong>»?';
      }
      if (confirmarDetalleBoxAsignacion && confirmarDetalleTextoAsignacion) {
        confirmarDetalleBoxAsignacion.className = 'confirmar-detalle-box warning-info';
        confirmarDetalleTextoAsignacion.textContent = 'Al desactivar esta asignación, el docente ya no tendrá acceso a este grupo ni podrá tomar asistencias activas, conservando todo el historial previo intacto.';
      }
      if (btnSubmitConfirmarAsignacion) {
        btnSubmitConfirmarAsignacion.textContent = 'Sí, Desactivar Asignación';
        btnSubmitConfirmarAsignacion.className = 'btn-danger';
      }
    } else {
      // Activar: Verde semántico
      if (toggleAsignacionIcon) toggleAsignacionIcon.style.color = '#059669';
      if (toggleAsignacionMensaje) {
        toggleAsignacionMensaje.innerHTML = '¿Está seguro de que desea activar la asignación del docente «<strong>' + escaparHtml(docente) + '</strong>» para «<strong>' + escaparHtml(grupo) + '</strong>»?';
      }
      if (confirmarDetalleBoxAsignacion && confirmarDetalleTextoAsignacion) {
        confirmarDetalleBoxAsignacion.className = 'confirmar-detalle-box success-info';
        confirmarDetalleTextoAsignacion.textContent = 'Al reactivar esta asignación, el docente volverá a tener acceso a este grupo para consultar alumnos y pasar asistencias.';
      }
      if (btnSubmitConfirmarAsignacion) {
        btnSubmitConfirmarAsignacion.textContent = 'Sí, Activar Asignación';
        btnSubmitConfirmarAsignacion.className = 'btn-success-confirm';
      }
    }

    abrirModal(modalConfirmarAsignacion);
  });

  if (btnSubmitConfirmarAsignacion) {
    btnSubmitConfirmarAsignacion.addEventListener('click', () => {
      if (idAsignacionPendiente) {
        cerrarModal(modalConfirmarAsignacion);
        enviarAccion('toggle_docente', { id_asignacion_docente: idAsignacionPendiente });
      }
    });
  }

  document.querySelectorAll('[data-cerrar-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      cerrarModal(modalConfirmarAsignacion);
    });
  });

  if (modalConfirmarAsignacion) {
    modalConfirmarAsignacion.addEventListener('click', (e) => {
      if (e.target === modalConfirmarAsignacion) {
        cerrarModal(modalConfirmarAsignacion);
      }
    });
  }

  // Función de escape XSS seguro para cadenas en el DOM
  const escaparHtml = (str) => {
    return String(str ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;'
    }[c]));
  };

  // 4. Gestión de Alumnos del Grupo
  // La gestión integral del modal #modalAlumnos, carga AJAX, inscripciones manuales,
  // carga masiva por CSV y acciones de baja/transferencia ha sido modularizada en:
  // - assets/js/coordinador/asignaciones-modal-alumnos.js
  // - assets/js/coordinador/asignaciones-inscripcion-manual.js
  // - assets/js/coordinador/asignaciones-inscripcion-csv.js
});
