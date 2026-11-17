/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: assets/js/coordinador/periodos.js
 * Responsabilidad: Filtros en tiempo real, sincronización de exportaciones y control de modales accesibles.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Búsqueda automática estandarizada en Periodos
    if (typeof iniciarBusquedaAutomatica === 'function') {
        iniciarBusquedaAutomatica({
            input: '#buscarPeriodoInput',
            form: '#formFiltrosPeriodos',
            btnLimpiar: '#btnLimpiarPeriodos',
            filtros: ['#filtroEstadoSelect'],
            debounceMs: 300,
            paramBusqueda: 'busqueda',
            paramPagina: 'pagina',
            selectorTbody: '#tablaPeriodos tbody',
            selectorPaginacion: '.paginacion-tabla',
            selectorFooter: '.table-footer'
        });
    }

  /* ==========================================================================
     2. Control de Modales (Crear, Editar y Confirmar Cambio de Estado)
     ========================================================================== */
  const modalCrear = document.getElementById('modalCrearPeriodo');
  const btnAbrirCrear = document.getElementById('btnAbrirCrearPeriodo');
  const btnCerrarCrear = document.getElementById('btnCerrarCrearPeriodo');
  const btnCancelarCrear = document.getElementById('btnCancelarCrearPeriodo');
  const formCrear = document.getElementById('formCrearPeriodo');
  const fechaInicioCrear = document.getElementById('crear_fecha_inicio');
  const fechaFinCrear = document.getElementById('crear_fecha_fin');

  if (formCrear && fechaInicioCrear && fechaFinCrear) {
    const fechaActualMexico = () => {
      const partes = new Intl.DateTimeFormat('es-MX', {
        timeZone: 'America/Mexico_City', year: 'numeric', month: '2-digit', day: '2-digit'
      }).formatToParts(new Date());
      const valor = (tipo) => partes.find((parte) => parte.type === tipo)?.value || '';
      return `${valor('year')}-${valor('month')}-${valor('day')}`;
    };

    formCrear.addEventListener('submit', (evento) => {
      const hoy = fechaActualMexico();
      const finDelAnio = `${hoy.slice(0, 4)}-12-31`;
      let campoInvalido = null;
      let mensaje = '';

      if (fechaInicioCrear.value && (fechaInicioCrear.value < hoy || fechaInicioCrear.value > finDelAnio)) {
        campoInvalido = fechaInicioCrear;
      } else if (fechaFinCrear.value && (fechaFinCrear.value < hoy || fechaFinCrear.value > finDelAnio)) {
        campoInvalido = fechaFinCrear;
      }

      if (campoInvalido) {
        mensaje = `No se puede registrar el periodo: las fechas deben estar entre hoy y el 31 de diciembre de ${hoy.slice(0, 4)}. No se permiten periodos de años futuros.`;
      } else if (fechaInicioCrear.value && fechaFinCrear.value && fechaFinCrear.value < fechaInicioCrear.value) {
        campoInvalido = fechaFinCrear;
        mensaje = 'La fecha de fin no puede ser anterior a la fecha de inicio.';
      }

      if (campoInvalido) {
        evento.preventDefault();
        evento.stopImmediatePropagation();
        if (window.ValidacionQR) window.ValidacionQR.mostrarErrorCampo(campoInvalido, mensaje);
        campoInvalido.focus();
      }
    }, true);
  }

  const modalEditar = document.getElementById('modalEditarPeriodo');
  const btnCerrarEditar = document.getElementById('btnCerrarEditarPeriodo');
  const btnCancelarEditar = document.getElementById('btnCancelarEditarPeriodo');

  const modalToggle = document.getElementById('modalToggleEstadoPeriodo');
  const btnCerrarToggle = document.getElementById('btnCerrarTogglePeriodo');
  const btnCancelarToggle = document.getElementById('btnCancelarTogglePeriodo');

  const abrirModal = (modal) => {
    if (!modal) return;
    const formInterno = modal.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    modal.classList.add('active', 'open');
    modal.setAttribute('aria-hidden', 'false');
    const primerInput = modal.querySelector('input:not([type="hidden"]), select');
    if (primerInput) {
      setTimeout(() => primerInput.focus(), 50);
    }
  };

  const cerrarModal = (modal) => {
    if (!modal) return;
    const formInterno = modal.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    modal.classList.remove('active', 'open');
    modal.setAttribute('aria-hidden', 'true');
  };

  if (btnAbrirCrear) {
    btnAbrirCrear.addEventListener('click', () => abrirModal(modalCrear));
  }
  if (btnCerrarCrear) {
    btnCerrarCrear.addEventListener('click', () => cerrarModal(modalCrear));
  }
  if (btnCancelarCrear) {
    btnCancelarCrear.addEventListener('click', () => cerrarModal(modalCrear));
  }

  if (btnCerrarEditar) {
    btnCerrarEditar.addEventListener('click', () => cerrarModal(modalEditar));
  }
  if (btnCancelarEditar) {
    btnCancelarEditar.addEventListener('click', () => cerrarModal(modalEditar));
  }

  if (btnCerrarToggle) {
    btnCerrarToggle.addEventListener('click', () => cerrarModal(modalToggle));
  }
  if (btnCancelarToggle) {
    btnCancelarToggle.addEventListener('click', () => cerrarModal(modalToggle));
  }

  // Delegación de clics global para botones de Edición y Cambio de Estado
  document.addEventListener('click', (e) => {
    const btnEdit = e.target.closest('.btn-editar-periodo');
    if (btnEdit) {
        const id = btnEdit.getAttribute('data-id');
        const nombre = btnEdit.getAttribute('data-nombre');
        const inicio = btnEdit.getAttribute('data-inicio');
        const fin = btnEdit.getAttribute('data-fin');
        const estado = btnEdit.getAttribute('data-estado');

        const inputId = document.getElementById('edit_id_periodo');
        const inputNombre = document.getElementById('edit_nombre');
        const inputInicio = document.getElementById('edit_fecha_inicio');
        const inputFin = document.getElementById('edit_fecha_fin');
        const selectEstado = document.getElementById('edit_estado');
        const avisoCerrado = document.getElementById('editPeriodoCerradoAviso');

        if (inputId) inputId.value = id || '';
        if (inputNombre) inputNombre.value = nombre || '';
        if (inputInicio) inputInicio.value = inicio || '';
        if (inputFin) inputFin.value = fin || '';
        if (selectEstado) selectEstado.value = estado || 'Activo';

        // Protección de periodos cerrados: Fechas inmutables
        const esCerrado = (estado === 'Cerrado');
        if (avisoCerrado) {
          avisoCerrado.style.display = esCerrado ? 'block' : 'none';
        }
        if (inputInicio) {
          inputInicio.readOnly = esCerrado;
          inputInicio.style.backgroundColor = esCerrado ? '#f3f4f6' : '';
          inputInicio.style.cursor = esCerrado ? 'not-allowed' : '';
        }
        if (inputFin) {
          inputFin.readOnly = esCerrado;
          inputFin.style.backgroundColor = esCerrado ? '#f3f4f6' : '';
          inputFin.style.cursor = esCerrado ? 'not-allowed' : '';
        }
        if (selectEstado) {
          selectEstado.disabled = esCerrado;
          selectEstado.style.backgroundColor = esCerrado ? '#f3f4f6' : '';
          selectEstado.style.cursor = esCerrado ? 'not-allowed' : '';
        }

        abrirModal(modalEditar);
        return;
      }

      const btnToggle = e.target.closest('.btn-toggle-estado');
      if (btnToggle) {
        const id = btnToggle.getAttribute('data-id');
        const nombre = btnToggle.getAttribute('data-nombre') || 'este periodo';
        const estadoActual = btnToggle.getAttribute('data-estado');
        const docentes = parseInt(btnToggle.getAttribute('data-docentes') || '0', 10);
        const alumnos = parseInt(btnToggle.getAttribute('data-alumnos') || '0', 10);
        const alumnosActivos = parseInt(btnToggle.getAttribute('data-alumnos-activos') || '0', 10);

        const inputId = document.getElementById('toggle_id_periodo');
        const txtMensaje = document.getElementById('togglePeriodoMensaje');
        const tituloModalTexto = document.getElementById('tituloModalToggleTexto');
        const iconToggle = document.getElementById('toggleEstadoIcon');
        const infoAsignaciones = document.getElementById('toggleInfoAsignaciones');
        const infoAsignacionesTexto = document.getElementById('toggleInfoAsignacionesTexto');
        const contenedorReapertura = document.getElementById('contenedorConfirmarReapertura');
        const checkReapertura = document.getElementById('checkConfirmarReapertura');
        const btnConfirm = document.getElementById('btnConfirmarToggle');

        if (inputId) inputId.value = id || '';
        const esDesactivar = (estadoActual === 'Activo');
        const accionCap = esDesactivar ? 'Desactivar' : 'Activar';

        if (tituloModalTexto) {
          tituloModalTexto.textContent = 'Confirmar ' + accionCap + ' Periodo';
        }

        if (estadoActual === 'Activo') {
          // Operación: Desactivar / Cerrar periodo activo (Rojo semántico / btn-danger)
          if (iconToggle) {
            iconToggle.style.color = '#dc2626';
          }
          if (txtMensaje) {
            txtMensaje.innerHTML = '¿Está seguro de que desea desactivar el periodo escolar «<strong>' + nombre + '</strong>»?';
          }
          if (contenedorReapertura) contenedorReapertura.style.display = 'none';
          if (checkReapertura) {
            checkReapertura.checked = false;
            checkReapertura.required = false;
          }

          if (infoAsignaciones && infoAsignacionesTexto) {
            infoAsignaciones.style.display = 'block';
            infoAsignaciones.className = 'confirmar-detalle-box warning-info';
            if (alumnosActivos > 0) {
              infoAsignacionesTexto.innerHTML = `Este periodo cuenta con <strong>${docentes} docente(s)</strong> y <strong>${alumnos} alumno(s)</strong> en su historial. Al cerrarlo, se finalizarán formalmente <strong>${alumnosActivos} asignación(es) activa(s) de alumno(s)</strong> estableciendo su fecha de fin, permitiéndoles inscribirse en futuros ciclos escolares sin perder su historial académico previo.`;
            } else if (docentes > 0 || alumnos > 0) {
              infoAsignacionesTexto.innerHTML = `Este periodo cuenta con <strong>${docentes} docente(s)</strong> y <strong>${alumnos} alumno(s)</strong> registrados. No cuenta con asignaciones activas de alumnos pendientes de cierre. Se conservará íntegro todo el historial.`;
            } else {
              infoAsignacionesTexto.innerHTML = `Este periodo escolar no cuenta actualmente con asignaciones de docentes ni alumnos registradas.`;
            }
          }

          if (btnConfirm) {
            btnConfirm.textContent = 'Sí, Desactivar Periodo';
            btnConfirm.className = 'btn-danger';
          }
        } else {
          // Operación: Activar / Reabrir periodo cerrado (Verde semántico / btn-success-confirm)
          if (iconToggle) {
            iconToggle.style.color = '#059669';
          }
          if (txtMensaje) {
            txtMensaje.innerHTML = '¿Está seguro de que desea activar el periodo escolar «<strong>' + nombre + '</strong>»?';
          }
          if (infoAsignaciones) infoAsignaciones.style.display = 'none';

          if (contenedorReapertura) contenedorReapertura.style.display = 'block';
          if (checkReapertura) {
            checkReapertura.checked = false;
            checkReapertura.required = true;
          }

          if (btnConfirm) {
            btnConfirm.textContent = 'Sí, Activar Periodo';
            btnConfirm.className = 'btn-success-confirm';
          }
        }

        abrirModal(modalToggle);
      }
  });

  // Cerrar modales con Escape o clic fuera
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      cerrarModal(modalCrear);
      cerrarModal(modalEditar);
      cerrarModal(modalToggle);
    }
  });

  [modalCrear, modalEditar, modalToggle].forEach((modal) => {
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) {
          cerrarModal(modal);
        }
      });
    }
  });
});
