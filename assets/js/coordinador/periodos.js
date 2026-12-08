/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: assets/js/coordinador/periodos.js
 * Responsabilidad: Filtros en tiempo real, modales accesibles, inicialización de
 *                  periodos predefinidos CLE, cierre definitivo y pausa/reanudación.
 */

document.addEventListener('DOMContentLoaded', () => {
  'use strict';

  const pestañasPeriodos = [
    { boton: document.getElementById('tabCatalogoPeriodos'), panel: document.getElementById('panelCatalogoPeriodos'), clave: 'catalogo' },
    { boton: document.getElementById('tabActivosPeriodos'), panel: document.getElementById('panelActivosPeriodos'), clave: 'activos' }
  ];
  const activarPestañaPeriodos = (clave, enfocar = false) => {
    pestañasPeriodos.forEach(({ boton, panel, clave: opcion }) => {
      if (!boton || !panel) return;
      const activa = clave === opcion;
      boton.classList.toggle('active', activa);
      boton.setAttribute('aria-selected', String(activa));
      boton.tabIndex = activa ? 0 : -1;
      panel.hidden = !activa;
      if (activa && enfocar) boton.focus();
    });
    const iniciar = document.getElementById('btnConfirmarIniciarPeriodo');
    if (iniciar) iniciar.hidden = clave !== 'catalogo';
    const crear = document.getElementById('btnAbrirCrearPeriodo');
    if (crear) crear.hidden = clave !== 'catalogo';
    const terminar = document.getElementById('btnAbrirTerminarPeriodo');
    if (terminar) terminar.hidden = clave !== 'activos';
    const url = new URL(window.location.href);
    url.searchParams.set('tab', clave);
    window.history.replaceState(null, '', url);
  };
  pestañasPeriodos.forEach(({ boton, clave }, indice) => {
    if (!boton) return;
    boton.addEventListener('click', () => {
      if (boton.getAttribute('aria-selected') !== 'true') {
        document.querySelectorAll('#globalToastContainer .toast-popup').forEach((alerta) => alerta.remove());
      }
      activarPestañaPeriodos(clave);
    });
    boton.addEventListener('keydown', (evento) => {
      if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(evento.key)) return;
      evento.preventDefault();
      document.querySelectorAll('#globalToastContainer .toast-popup').forEach((alerta) => alerta.remove());
      const destino = evento.key === 'Home' ? 0 : evento.key === 'End' ? 1 : 1 - indice;
      activarPestañaPeriodos(pestañasPeriodos[destino].clave, true);
    });
  });
  const parametrosPeriodos = new URLSearchParams(window.location.search);
  activarPestañaPeriodos(parametrosPeriodos.get('tab') === 'activos' ||
    (!parametrosPeriodos.has('tab') && (parametrosPeriodos.has('estado') || parametrosPeriodos.has('busqueda')))
    ? 'activos' : 'catalogo');

  /* ==========================================================================
     1. Búsqueda automática estandarizada en Periodos
     ========================================================================== */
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
     2. Utilidades de modales
     ========================================================================== */
  const modales = {
    crear: document.getElementById('modalCrearPeriodo'),
    editar: document.getElementById('modalEditarPeriodo'),
    toggle: document.getElementById('modalToggleEstadoPeriodo'),
    terminar: document.getElementById('modalTerminarPeriodo')
  };

  const obtenerPrimerEnfocable = (modal) => {
    if (!modal) return null;
    return modal.querySelector(
      'input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])'
    );
  };

  const abrirModal = (modal, opener) => {
    if (!modal) return;
    const form = modal.querySelector('form');
    if (form && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(form);
    }
    modal._vqrOpener = opener || document.activeElement;
    modal.classList.add('active', 'open');
    modal.setAttribute('aria-hidden', 'false');
    const primero = obtenerPrimerEnfocable(modal);
    if (primero) {
      window.setTimeout(() => primero.focus(), 50);
    }
  };

  const cerrarModal = (modal) => {
    if (!modal || !modal.classList.contains('active')) return;
    const form = modal.querySelector('form');
    if (form && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(form);
    }
    modal.classList.remove('active', 'open');
    modal.setAttribute('aria-hidden', 'true');
    const opener = modal._vqrOpener;
    if (opener && typeof opener.focus === 'function' && document.contains(opener)) {
      opener.focus();
    }
    modal._vqrOpener = null;
  };

  const cerrarTodosLosModales = () => {
    Object.values(modales).forEach(cerrarModal);
  };

  const conectarModal = (modal) => {
    if (!modal) return;
    modal.addEventListener('click', (evento) => {
      if (evento.target === modal) {
        cerrarModal(modal);
      }
    });
  };

  Object.values(modales).forEach(conectarModal);

  document.addEventListener('keydown', (evento) => {
    if (evento.key === 'Escape' && !evento.defaultPrevented) {
      cerrarTodosLosModales();
    }
  });

  /* ==========================================================================
     3. Modal Crear Periodo Personalizado
     ========================================================================== */
  const modalCrear = modales.crear;
  const btnAbrirCrear = document.getElementById('btnAbrirCrearPeriodo');
  const btnCerrarCrear = document.getElementById('btnCerrarCrearPeriodo');
  const btnCancelarCrear = document.getElementById('btnCancelarCrearPeriodo');
  const formCrear = document.getElementById('formCrearPeriodo');

  const resetearCrear = () => {
    if (formCrear) {
      formCrear.reset();
    }
    if (formCrear && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formCrear);
    }
  };

  if (btnAbrirCrear) {
    btnAbrirCrear.addEventListener('click', () => {
      resetearCrear();
      abrirModal(modalCrear, btnAbrirCrear);
    });
  }
  if (btnCerrarCrear) {
    btnCerrarCrear.addEventListener('click', () => cerrarModal(modalCrear));
  }
  if (btnCancelarCrear) {
    btnCancelarCrear.addEventListener('click', () => cerrarModal(modalCrear));
  }

  const fechaActualMexico = () => {
    const partes = new Intl.DateTimeFormat('es-MX', {
      timeZone: 'America/Mexico_City', year: 'numeric', month: '2-digit', day: '2-digit'
    }).formatToParts(new Date());
    const valor = (tipo) => partes.find((parte) => parte.type === tipo)?.value || '';
    return `${valor('year')}-${valor('month')}-${valor('day')}`;
  };

  if (formCrear) {
    formCrear.addEventListener('submit', (evento) => {
      const inicio = document.getElementById('crear_fecha_inicio');
      const fin = document.getElementById('crear_fecha_fin');
      if (!inicio || !fin) return;

      const hoy = fechaActualMexico();
      let campoInvalido = null;
      let mensaje = '';

      if (inicio.value && inicio.value < hoy) {
        campoInvalido = inicio;
        mensaje = 'La fecha de inicio no puede ser anterior a hoy.';
      } else if (fin.value && fin.value < hoy) {
        campoInvalido = fin;
        mensaje = 'La fecha de fin no puede ser anterior a hoy.';
      } else if (inicio.value && fin.value && fin.value <= inicio.value) {
        campoInvalido = fin;
        mensaje = 'La fecha de fin debe ser posterior a la fecha de inicio.';
      }

      if (campoInvalido) {
        evento.preventDefault();
        evento.stopImmediatePropagation();
        if (window.ValidacionQR) {
          window.ValidacionQR.mostrarErrorCampo(campoInvalido, mensaje);
        }
        campoInvalido.focus();
      }
    }, true);
  }

  /* ==========================================================================
     4. Modal Editar Periodo
     ========================================================================== */
  const modalEditar = modales.editar;
  const btnCerrarEditar = document.getElementById('btnCerrarEditarPeriodo');
  const btnCancelarEditar = document.getElementById('btnCancelarEditarPeriodo');
  const formEditar = document.getElementById('formEditarPeriodo');

  const resetearEditar = () => {
    if (formEditar) {
      formEditar.reset();
      formEditar.querySelectorAll('.js-edit-nivel-chk').forEach((chk) => {
        chk.checked = false;
      });
    }
    const inicio = document.getElementById('edit_fecha_inicio');
    const fin = document.getElementById('edit_fecha_fin');
    const aviso = document.getElementById('editPeriodoCerradoAviso');
    if (aviso) aviso.style.display = 'none';
    [inicio, fin].forEach((campo) => {
      if (!campo) return;
      campo.readOnly = false;
      campo.style.backgroundColor = '';
      campo.style.cursor = '';
    });
    if (window.ValidacionQR && formEditar) {
      window.ValidacionQR.limpiarErroresFormulario(formEditar);
    }
  };

  if (btnCerrarEditar) {
    btnCerrarEditar.addEventListener('click', () => {
      resetearEditar();
      cerrarModal(modalEditar);
    });
  }
  if (btnCancelarEditar) {
    btnCancelarEditar.addEventListener('click', () => {
      resetearEditar();
      cerrarModal(modalEditar);
    });
  }

  document.addEventListener('click', (evento) => {
    const btnEditar = evento.target.closest('.btn-editar-periodo');
    if (!btnEditar) return;

    resetearEditar();

    const id = btnEditar.getAttribute('data-id') || '';
    const nombre = btnEditar.getAttribute('data-nombre') || '';
    const inicioValor = btnEditar.getAttribute('data-inicio') || '';
    const finValor = btnEditar.getAttribute('data-fin') || '';
    const estado = btnEditar.getAttribute('data-estado') || 'Activo';
    const niveles = (btnEditar.getAttribute('data-niveles') || '')
      .split(',')
      .map((valor) => valor.trim())
      .filter(Boolean);

    const inputId = document.getElementById('edit_id_periodo');
    const inputNombre = document.getElementById('edit_nombre');
    const inputInicio = document.getElementById('edit_fecha_inicio');
    const inputFin = document.getElementById('edit_fecha_fin');
    const inputEstado = document.getElementById('edit_estado');
    const avisoCerrado = document.getElementById('editPeriodoCerradoAviso');

    if (inputId) inputId.value = id;
    if (inputNombre) inputNombre.value = nombre;
    if (inputInicio) inputInicio.value = inicioValor;
    if (inputFin) inputFin.value = finValor;
    if (inputEstado) inputEstado.value = estado;

    const esCerrado = estado === 'Cerrado';
    if (avisoCerrado) {
      avisoCerrado.style.display = esCerrado ? 'block' : 'none';
    }
    [inputInicio, inputFin].forEach((campo) => {
      if (!campo) return;
      campo.readOnly = esCerrado;
      campo.style.backgroundColor = esCerrado ? '#f3f4f6' : '';
      campo.style.cursor = esCerrado ? 'not-allowed' : '';
    });

    document.querySelectorAll('.js-edit-nivel-chk').forEach((chk) => {
      chk.checked = niveles.includes(chk.value);
    });

    abrirModal(modalEditar, btnEditar);
  });

  /* ==========================================================================
     5. Modal Pausar / Reanudar Periodo
     ========================================================================== */
  const modalToggle = modales.toggle;
  const btnCerrarToggle = document.getElementById('btnCerrarTogglePeriodo');
  const btnCancelarToggle = document.getElementById('btnCancelarTogglePeriodo');
  const formToggle = document.getElementById('formConfirmarEstadoPeriodo');

  const resetearToggle = () => {
    if (formToggle) {
      formToggle.reset();
    }
    const idInput = document.getElementById('toggle_id_periodo');
    if (idInput) idInput.value = '';
    const errorGeneral = document.getElementById('togglePeriodoErrorGeneral');
    if (errorGeneral) {
      errorGeneral.textContent = '';
      errorGeneral.style.display = 'none';
    }
    if (window.ValidacionQR && formToggle) {
      window.ValidacionQR.limpiarErroresFormulario(formToggle);
    }
  };

  if (btnCerrarToggle) {
    btnCerrarToggle.addEventListener('click', () => {
      resetearToggle();
      cerrarModal(modalToggle);
    });
  }
  if (btnCancelarToggle) {
    btnCancelarToggle.addEventListener('click', () => {
      resetearToggle();
      cerrarModal(modalToggle);
    });
  }

  const construirMensajeToggle = (accion, nombre) => {
    const parrafo = document.getElementById('togglePeriodoMensaje');
    if (!parrafo) return;
    parrafo.textContent = '';
    parrafo.append(
      accion === 'reanudar'
        ? '¿Desea reanudar el periodo escolar '
        : '¿Desea pausar temporalmente el periodo escolar '
    );
    const strong = document.createElement('strong');
    strong.id = 'togglePeriodoNombre';
    strong.textContent = nombre;
    parrafo.append(strong, '?');
  };

  document.addEventListener('click', (evento) => {
    const btnToggle = evento.target.closest('.btn-toggle-estado');
    if (!btnToggle) return;

    resetearToggle();

    const id = btnToggle.getAttribute('data-id') || '';
    const nombre = btnToggle.getAttribute('data-nombre') || 'este periodo';
    const accion = btnToggle.getAttribute('data-accion') === 'reanudar' ? 'reanudar' : 'pausar';
    const docentes = parseInt(btnToggle.getAttribute('data-docentes') || '0', 10) || 0;
    const alumnosActivos = parseInt(btnToggle.getAttribute('data-alumnos-activos') || '0', 10) || 0;
    const grupos = parseInt(btnToggle.getAttribute('data-grupos') || '0', 10) || 0;

    const inputId = document.getElementById('toggle_id_periodo');
    if (inputId) inputId.value = id;

    const titulo = document.getElementById('tituloModalToggleTexto');
    if (titulo) {
      titulo.textContent = accion === 'reanudar' ? 'Reanudar Periodo Escolar' : 'Pausar Periodo Escolar';
    }

    construirMensajeToggle(accion, nombre);

    const iconWrap = document.getElementById('toggleEstadoIconWrap');
    const iconPause = document.getElementById('toggleEstadoIconPause');
    const iconResume = document.getElementById('toggleEstadoIconResume');
    if (iconWrap) {
      iconWrap.style.color = accion === 'reanudar' ? '#059669' : '#d97706';
    }
    if (iconPause) iconPause.style.display = accion === 'reanudar' ? 'none' : '';
    if (iconResume) iconResume.style.display = accion === 'reanudar' ? '' : 'none';

    const info = document.getElementById('toggleInfoAsignaciones');
    const infoTexto = document.getElementById('toggleInfoAsignacionesTexto');
    if (info && infoTexto) {
      info.style.display = 'block';
      info.className = accion === 'reanudar'
        ? 'confirmar-detalle-box success-info'
        : 'confirmar-detalle-box warning-info';
      if (accion === 'reanudar') {
        infoTexto.textContent = 'Al reanudar el periodo se habilitarán de nuevo las nuevas asignaciones de docentes y las inscripciones de alumnos. Las actividades de quienes ya están asignados continúan sin interrupción.';
      } else if (grupos > 0 || docentes > 0 || alumnosActivos > 0) {
        infoTexto.textContent = 'Este periodo cuenta con ' + grupos + ' grupo(s), ' + docentes +
          ' docente(s) y ' + alumnosActivos + ' alumno(s) activos. Al pausarlo, docentes y alumnos actuales podrán seguir pasando lista y escaneando QR sin bloqueo por fecha límite, pero se detendrán las nuevas asignaciones e inscripciones hasta reanudarlo.';
      } else {
        infoTexto.textContent = 'Este periodo no cuenta con asignaciones activas. Al pausarlo, se detendrán las nuevas asignaciones e inscripciones hasta que lo reanude.';
      }
    }

    const nota = document.getElementById('toggleNotaInstitucional');
    if (nota) {
      nota.style.display = accion === 'reanudar' ? 'none' : '';
    }

    const btnConfirmar = document.getElementById('btnConfirmarToggle');
    if (btnConfirmar) {
      btnConfirmar.textContent = accion === 'reanudar' ? 'Reanudar Periodo' : 'Pausar Periodo';
      btnConfirmar.className = accion === 'reanudar' ? 'btn-success' : 'btn-warning-solid';
    }

    abrirModal(modalToggle, btnToggle);
  });

  /* ==========================================================================
     6. Panel Inline de Periodos Predefinidos (Catálogo CLE) sobre la tabla
     ========================================================================== */
  const panelIniciar = document.getElementById('panelIniciarPeriodo');
  const btnCancelarIniciar = document.getElementById('btnCancelarIniciarPeriodo');
  const formIniciar = document.getElementById('formIniciarPeriodo');
  const gridIniciar = document.querySelector('.cle-templates-grid');
  const selectorAnio = document.getElementById('iniciarAnioSelector');
  const errorIniciar = document.getElementById('iniciarPeriodoErrorGeneral');
  const btnConfirmarIniciar = document.getElementById('btnConfirmarIniciarPeriodo');
  const textoBtnIniciar = document.getElementById('textoBtnConfirmarIniciar');

  let nombresExistentes = {};
  if (gridIniciar) {
    try {
      nombresExistentes = JSON.parse(gridIniciar.getAttribute('data-nombres-existentes') || '{}') || {};
    } catch (error) {
      nombresExistentes = {};
    }
  }

  const tarjetasIniciar = () => (gridIniciar
    ? Array.from(gridIniciar.querySelectorAll('.cle-template-card'))
    : []);

  const normalizarNombre = (valor) => String(valor || '')
    .replace(/\s+/g, ' ')
    .trim()
    .toUpperCase();

  const dosDigitos = (valor) => String(valor).padStart(2, '0');

  const ultimoDiaMes = (anio, mes) => new Date(anio, mes, 0).getDate();

  const formatearFechaCorta = (valor) => {
    const partes = String(valor || '').split('-');
    if (partes.length !== 3) return '';
    return partes[2] + '/' + partes[1] + '/' + partes[0];
  };

  const mostrarErrorIniciar = (mensaje) => {
    if (!errorIniciar) return;
    errorIniciar.textContent = mensaje || '';
    errorIniciar.style.display = mensaje ? 'block' : 'none';
    if (mensaje) {
      errorIniciar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  };

  const actualizarBadgeExistente = (tarjeta) => {
    if (!tarjeta) return;
    const badge = tarjeta.querySelector('[data-role="existing-badge"]');
    const inputNombre = tarjeta.querySelector('.js-iniciar-nombre');
    if (!badge || !inputNombre) return;

    const clave = normalizarNombre(inputNombre.value);
    const estado = Object.prototype.hasOwnProperty.call(nombresExistentes, clave)
      ? nombresExistentes[clave]
      : null;

    if (estado && estado !== 'Cerrado') {
      badge.textContent = 'Registrado: ' + estado;
      badge.style.display = '';
      badge.setAttribute('data-existente', '1');
    } else {
      badge.textContent = '';
      badge.style.display = 'none';
      badge.removeAttribute('data-existente');
    }
  };

  const recalcularTarjeta = (tarjeta, anio) => {
    if (!tarjeta) return;
    const bloque = tarjeta.getAttribute('data-bloque-base') || '';
    const mesInicio = parseInt(tarjeta.getAttribute('data-mes-inicio') || '0', 10);
    const diaInicio = parseInt(tarjeta.getAttribute('data-dia-inicio') || '1', 10);
    const mesFin = parseInt(tarjeta.getAttribute('data-mes-fin') || '0', 10);
    const diaFin = parseInt(tarjeta.getAttribute('data-dia-fin') || '1', 10);

    const inputNombre = tarjeta.querySelector('.js-iniciar-nombre');
    const inputInicio = tarjeta.querySelector('.js-iniciar-inicio');
    const inputFin = tarjeta.querySelector('.js-iniciar-fin');

    if (inputNombre) {
      inputNombre.value = (bloque + ' ' + anio).trim();
    }
    if (inputInicio && mesInicio >= 1 && mesInicio <= 12) {
      inputInicio.value = anio + '-' + dosDigitos(mesInicio) + '-' + dosDigitos(diaInicio);
    }
    if (inputFin && mesFin >= 1 && mesFin <= 12) {
      const diaAjustado = Math.min(diaFin, ultimoDiaMes(anio, mesFin));
      inputFin.value = anio + '-' + dosDigitos(mesFin) + '-' + dosDigitos(diaAjustado);
    }

    const rango = tarjeta.querySelector('.js-iniciar-rango');
    if (rango) {
      rango.textContent = formatearFechaCorta(inputInicio ? inputInicio.value : '') +
        ' – ' + formatearFechaCorta(inputFin ? inputFin.value : '');
    }

    const concluido = Boolean(inputFin && inputFin.value && inputFin.value < fechaActualMexico());
    tarjeta.dataset.concluido = concluido ? '1' : '0';
    tarjeta.classList.toggle('is-expired', concluido);
    tarjeta.style.opacity = concluido ? '0.6' : '';

    const checkbox = tarjeta.querySelector('.cle-template-checkbox');
    if (checkbox) {
      if (concluido) {
        checkbox.checked = false;
        checkbox.disabled = true;
      } else {
        checkbox.disabled = false;
      }
    }

    const badgeConcluido = tarjeta.querySelector('.js-iniciar-concluido-badge');
    if (badgeConcluido) {
      badgeConcluido.style.display = concluido ? 'inline-block' : 'none';
    }

    actualizarBadgeExistente(tarjeta);
  };

  const sincronizarTarjeta = (tarjeta) => {
    if (!tarjeta) return;
    const checkbox = tarjeta.querySelector('.cle-template-checkbox');
    const seleccionada = Boolean(checkbox && checkbox.checked);
    tarjeta.classList.toggle('is-selected', seleccionada);

    tarjeta.querySelectorAll('.cle-template-body input, .cle-template-body select, .cle-template-body textarea').forEach((campo) => {
      campo.disabled = !seleccionada;
    });

    const botonDetalle = tarjeta.querySelector('[data-cle-toggle]');
    if (botonDetalle) {
      botonDetalle.textContent = seleccionada ? 'Quitar selección' : 'Completar datos';
      botonDetalle.setAttribute('aria-expanded', seleccionada ? 'true' : 'false');
    }
  };

  const sincronizarIniciar = () => {
    const anio = parseInt(selectorAnio && selectorAnio.value ? selectorAnio.value : '0', 10);
    const anioActual = new Date().getFullYear();
    const anioFinal = anio > 0 ? anio : anioActual;
    tarjetasIniciar().forEach((tarjeta) => {
      recalcularTarjeta(tarjeta, anioFinal);
      sincronizarTarjeta(tarjeta);
    });
  };

  const resetearIniciar = () => {
    if (formIniciar) {
      formIniciar.reset();
    }
    tarjetasIniciar().forEach((tarjeta) => {
      tarjeta.classList.remove('is-selected');
    });
    sincronizarIniciar();
    mostrarErrorIniciar('');
    if (window.ValidacionQR && formIniciar) {
      window.ValidacionQR.limpiarErroresFormulario(formIniciar);
    }
  };

  if (btnCancelarIniciar) {
    btnCancelarIniciar.addEventListener('click', () => {
      resetearIniciar();
      mostrarErrorIniciar('');
    });
  }

  if (panelIniciar) {
    panelIniciar.addEventListener('click', (evento) => {
      const botonDetalle = evento.target.closest('[data-cle-toggle]');
      if (!botonDetalle) return;
      const tarjeta = botonDetalle.closest('.cle-template-card');
      const checkbox = tarjeta ? tarjeta.querySelector('.cle-template-checkbox') : null;
      if (!tarjeta || !checkbox || checkbox.disabled) return;
      checkbox.checked = !checkbox.checked;
      sincronizarTarjeta(tarjeta);
      mostrarErrorIniciar('');
      if (checkbox.checked) {
        const nombre = tarjeta.querySelector('.js-iniciar-nombre');
        if (nombre) window.setTimeout(() => nombre.focus(), 80);
      }
    });
  }

  if (gridIniciar) {
    gridIniciar.addEventListener('change', (evento) => {
      const checkbox = evento.target.closest('.cle-template-checkbox');
      if (checkbox) {
        const tarjeta = checkbox.closest('.cle-template-card');
        sincronizarTarjeta(tarjeta);
        mostrarErrorIniciar('');
        return;
      }
      const nombre = evento.target.closest('.js-iniciar-nombre');
      if (nombre) {
        actualizarBadgeExistente(nombre.closest('.cle-template-card'));
        mostrarErrorIniciar('');
      }
    });

    gridIniciar.addEventListener('input', (evento) => {
      if (evento.target.matches('.js-iniciar-inicio, .js-iniciar-fin')) {
        const tarjeta = evento.target.closest('.cle-template-card');
        const rango = tarjeta.querySelector('.js-iniciar-rango');
        if (rango) {
          rango.textContent = formatearFechaCorta(tarjeta.querySelector('.js-iniciar-inicio').value) +
            ' – ' + formatearFechaCorta(tarjeta.querySelector('.js-iniciar-fin').value);
        }
      }
      const nombre = evento.target.closest('.js-iniciar-nombre');
      if (nombre) {
        actualizarBadgeExistente(nombre.closest('.cle-template-card'));
        mostrarErrorIniciar('');
      }
    });
  }

  if (selectorAnio) {
    selectorAnio.addEventListener('change', () => {
      sincronizarIniciar();
      mostrarErrorIniciar('');
    });
  }

  // Estado inicial del panel inline: tarjetas sin seleccionar con campos deshabilitados
  if (panelIniciar && gridIniciar) {
    sincronizarIniciar();
  }

  if (formIniciar) {
    formIniciar.addEventListener('submit', (evento) => {
      const tarjetas = tarjetasIniciar();
      const seleccionadas = tarjetas.filter((tarjeta) => {
        const checkbox = tarjeta.querySelector('.cle-template-checkbox');
        return Boolean(checkbox && checkbox.checked);
      });

      if (seleccionadas.length === 0) {
        evento.preventDefault();
        mostrarErrorIniciar('Seleccione al menos un periodo para inicializar.');
        const primerCheckbox = tarjetas[0] && tarjetas[0].querySelector('.cle-template-checkbox');
        if (primerCheckbox) primerCheckbox.focus();
        return;
      }

      const hoy = fechaActualMexico();
      const nombresVistos = new Set();
      let primerCampoInvalido = null;
      let mensaje = '';

      for (const tarjeta of seleccionadas) {
        const nombreInput = tarjeta.querySelector('.js-iniciar-nombre');
        const inicioInput = tarjeta.querySelector('.js-iniciar-inicio');
        const finInput = tarjeta.querySelector('.js-iniciar-fin');
        const nombre = nombreInput ? nombreInput.value.trim() : '';
        const inicio = inicioInput ? inicioInput.value : '';
        const fin = finInput ? finInput.value : '';
        const nivelesMarcados = tarjeta.querySelectorAll('.cle-template-body input[type="checkbox"][name^="iniciar_niveles"]:checked').length;

        if (nombre === '') {
          mensaje = 'El nombre de cada periodo seleccionado es obligatorio.';
          primerCampoInvalido = nombreInput;
          break;
        }
        if (nombre.length > 80) {
          mensaje = 'El nombre del periodo no puede exceder 80 caracteres.';
          primerCampoInvalido = nombreInput;
          break;
        }
        const clave = normalizarNombre(nombre);
        if (nombresVistos.has(clave)) {
          mensaje = 'El nombre "' + nombre + '" está duplicado en la selección actual.';
          primerCampoInvalido = nombreInput;
          break;
        }
        nombresVistos.add(clave);

        if (Object.prototype.hasOwnProperty.call(nombresExistentes, clave)) {
          mensaje = 'Ya existe un periodo registrado con el nombre "' + nombre + '". Ajuste el año o use un distintivo diferente.';
          primerCampoInvalido = nombreInput;
          break;
        }
        if (inicio === '' || fin === '') {
          mensaje = 'Las fechas de inicio y fin son obligatorias para cada periodo seleccionado.';
          primerCampoInvalido = inicio === '' ? inicioInput : finInput;
          break;
        }
        if (fin < hoy) {
          mensaje = 'No se puede iniciar "' + nombre + '" porque su fecha de fin (' + formatearFechaCorta(fin) + ') ya concluyó.';
          primerCampoInvalido = finInput;
          break;
        }
        if (fin <= inicio) {
          mensaje = 'La fecha de fin debe ser posterior a la fecha de inicio en "' + nombre + '".';
          primerCampoInvalido = finInput;
          break;
        }
        if (nivelesMarcados === 0) {
          mensaje = 'Mantenga al menos un nivel de inglés vinculado en "' + nombre + '".';
          primerCampoInvalido = tarjeta.querySelector('.cle-levels-checkbox-grid input[type="checkbox"]');
          break;
        }
      }

      if (mensaje) {
        evento.preventDefault();
        mostrarErrorIniciar(mensaje);
        if (primerCampoInvalido) {
          if (window.ValidacionQR) {
            window.ValidacionQR.mostrarErrorCampo(primerCampoInvalido, mensaje);
          }
          primerCampoInvalido.focus();
        }
        return;
      }

      mostrarErrorIniciar('');
      if (btnConfirmarIniciar) btnConfirmarIniciar.disabled = true;
      if (textoBtnIniciar) textoBtnIniciar.textContent = 'Iniciando periodos...';
    });
  }

  /* ==========================================================================
     7. Modal Terminar Periodo
     ========================================================================== */
  const modalTerminar = modales.terminar;
  const btnAbrirTerminar = document.getElementById('btnAbrirTerminarPeriodo');
  const btnCerrarTerminar = document.getElementById('btnCerrarTerminarPeriodo');
  const btnCancelarTerminar = document.getElementById('btnCancelarTerminarPeriodo');
  const formTerminar = document.getElementById('formTerminarPeriodo');
  const errorTerminar = document.getElementById('terminarPeriodoErrorGeneral');

  const mostrarErrorTerminar = (mensaje) => {
    if (!errorTerminar) return;
    errorTerminar.textContent = mensaje || '';
    errorTerminar.style.display = mensaje ? 'block' : 'none';
    if (mensaje) {
      errorTerminar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  };

  const resetearTerminar = () => {
    if (formTerminar) {
      formTerminar.reset();
      formTerminar.querySelectorAll('.cle-terminate-checkbox').forEach((chk) => {
        chk.checked = false;
      });
    }
    mostrarErrorTerminar('');
    if (window.ValidacionQR && formTerminar) {
      window.ValidacionQR.limpiarErroresFormulario(formTerminar);
    }
  };

  if (btnAbrirTerminar) {
    btnAbrirTerminar.addEventListener('click', () => {
      resetearTerminar();
      abrirModal(modalTerminar, btnAbrirTerminar);
    });
  }
  if (btnCerrarTerminar) {
    btnCerrarTerminar.addEventListener('click', () => {
      resetearTerminar();
      cerrarModal(modalTerminar);
    });
  }
  if (btnCancelarTerminar) {
    btnCancelarTerminar.addEventListener('click', () => {
      resetearTerminar();
      cerrarModal(modalTerminar);
    });
  }

  if (formTerminar) {
    formTerminar.addEventListener('change', (evento) => {
      if (evento.target.closest('.cle-terminate-checkbox')) {
        mostrarErrorTerminar('');
      }
    });

    formTerminar.addEventListener('submit', (evento) => {
      const seleccionados = Array.from(formTerminar.querySelectorAll('.cle-terminate-checkbox'))
        .filter((chk) => chk.checked && !chk.disabled);

      if (seleccionados.length === 0) {
        evento.preventDefault();
        mostrarErrorTerminar('Seleccione al menos un periodo para terminar.');
        const primero = formTerminar.querySelector('.cle-terminate-checkbox:not([disabled])');
        if (primero) primero.focus();
        return;
      }

      // El modal del sistema ya presenta el alcance y el botón explícito de confirmación.
      mostrarErrorTerminar('');
      const btnConfirmar = document.getElementById('btnConfirmarTerminarPeriodo');
      if (btnConfirmar) {
        btnConfirmar.disabled = true;
        btnConfirmar.textContent = 'Terminando periodos...';
      }
    });
  }

  /* ==========================================================================
     8. Limpieza de estado al volver desde el historial del navegador (BFCache)
     ========================================================================== */
  window.addEventListener('pageshow', (evento) => {
    if (evento.persisted) {
      window.location.reload();
    }
  });
});
