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
      filtros: ['#filtroPeriodo', '#filtroNivel', '#filtroGrupo', '#filtroDocente', '#filtroEstado'],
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

  // --------------------------------------------------------------------------
  // Lógica Institucional del Selector de Días de Clase (Checkboxes + Atajos)
  // --------------------------------------------------------------------------
  const ordenDiasCanonico = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

  const normalizarCadenaDia = (str) => {
    return (str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim();
  };

  const sincronizarDiasDocente = () => {
    const inputDias = document.getElementById('diasSemanaDocente');
    const resumen = document.getElementById('diasResumenTexto');
    const chks = document.querySelectorAll('.chk-dia-semana');
    if (!chks.length) return;

    const seleccionados = [];
    chks.forEach((chk) => {
      const card = chk.closest('.dia-checkbox-card');
      if (chk.checked) {
        if (card) card.classList.add('checked');
        seleccionados.push(chk.value);
      } else {
        if (card) card.classList.remove('checked');
      }
    });

    // Ordenar de acuerdo con el orden canónico institucional
    seleccionados.sort((a, b) => {
      const idxA = ordenDiasCanonico.indexOf(a);
      const idxB = ordenDiasCanonico.indexOf(b);
      return (idxA !== -1 ? idxA : 99) - (idxB !== -1 ? idxB : 99);
    });

    let textoFinal = '';
    if (seleccionados.length === 5 &&
        seleccionados.every((d, i) => d === ordenDiasCanonico[i])) {
      textoFinal = 'Lunes a Viernes';
    } else if (seleccionados.length > 0) {
      textoFinal = seleccionados.join(', ');
    }

    if (inputDias) {
      inputDias.value = textoFinal;
      // Disparar evento para que el sistema de validaciones actualice el estado
      inputDias.dispatchEvent(new Event('input', { bubbles: true }));
      if (window.ValidacionQR && typeof window.ValidacionQR.validarCampo === 'function') {
        window.ValidacionQR.validarCampo(inputDias);
      }
    }

    if (resumen) {
      if (textoFinal !== '') {
        resumen.textContent = `Días seleccionados: ${textoFinal}`;
        resumen.classList.add('con-seleccion');
      } else {
        resumen.textContent = 'Ningún día seleccionado.';
        resumen.classList.remove('con-seleccion');
      }
    }
  };

  const establecerDiasDocente = (textoDias) => {
    const chks = document.querySelectorAll('.chk-dia-semana');
    if (!chks.length) return;

    const textoNorm = normalizarCadenaDia(textoDias);

    if (!textoNorm) {
      chks.forEach((chk) => {
        chk.checked = false;
        const card = chk.closest('.dia-checkbox-card');
        if (card) card.classList.remove('checked');
      });
      sincronizarDiasDocente();
      return;
    }

    const esLunesViernes = textoNorm.includes('lunes a viernes') || textoNorm.includes('l-v') || textoNorm.includes('lunes-viernes');

    chks.forEach((chk) => {
      const diaNorm = normalizarCadenaDia(chk.value);
      let debeEstarMarcado = false;

      if (esLunesViernes) {
        debeEstarMarcado = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes'].includes(diaNorm);
      } else {
        // Coincidencia exacta o contenida como palabra
        const regex = new RegExp(`\\b${diaNorm}\\b`, 'i');
        debeEstarMarcado = regex.test(textoNorm) || textoNorm.includes(diaNorm);
      }

      chk.checked = debeEstarMarcado;
      const card = chk.closest('.dia-checkbox-card');
      if (card) {
        if (debeEstarMarcado) card.classList.add('checked');
        else card.classList.remove('checked');
      }
    });

    sincronizarDiasDocente();
  };

  // Escuchar cambios en los checkboxes de días
  document.querySelectorAll('.chk-dia-semana').forEach((chk) => {
    chk.addEventListener('change', () => {
      sincronizarDiasDocente();
    });
  });

  // 0. Niveles habilitados por periodo (informativo, no bloqueante)
  const hintNiveles = document.getElementById('periodoNivelesHint');
  const periodoSelectDocente = document.getElementById('periodoDocente');

  const actualizarNivelesPeriodo = () => {
    if (!hintNiveles || !periodoSelectDocente) return;
    const chipsWrap = hintNiveles.querySelector('.periodo-niveles-hint-chips');
    const mapa = window.nivelesPorPeriodo || {};
    const niveles = Array.isArray(mapa[periodoSelectDocente.value]) ? mapa[periodoSelectDocente.value] : [];

    if (chipsWrap) chipsWrap.innerHTML = '';

    if (niveles.length === 0) {
      hintNiveles.hidden = true;
      return;
    }

    const fragment = document.createDocumentFragment();
    niveles.forEach((nivel) => {
      const chip = document.createElement('span');
      chip.className = 'periodo-nivel-chip';
      chip.textContent = nivel.semestre_romano
        ? `${nivel.nombre_level} · Sem. ${nivel.semestre_romano}`
        : nivel.nombre_level;
      fragment.appendChild(chip);
    });

    if (chipsWrap) chipsWrap.appendChild(fragment);
    hintNiveles.hidden = false;
  };

  if (periodoSelectDocente) {
    periodoSelectDocente.addEventListener('change', actualizarNivelesPeriodo);
  }

  // 1. Abrir Modal para Asignar Docente Nuevo a Grupo
  const btnAbrirCrear = document.getElementById('abrirCrearAsignacion');
  if (btnAbrirCrear) {
    btnAbrirCrear.addEventListener('click', () => {
      const titulo = document.getElementById('tituloDocente');
      const accion = document.getElementById('accionDocente');
      const idAsig = document.getElementById('idAsignacionDocente');
      const selectDocente = document.getElementById('docenteSeleccionado');
      const fgPeriodo = document.getElementById('periodoDocente')?.closest('.form-group');
      const fgGrupo = document.getElementById('grupoDocente')?.closest('.form-group');

      if (titulo) titulo.textContent = 'Asignar Docente a Grupo';
      if (accion) accion.value = 'crear_docente';
      if (idAsig) idAsig.value = '';
      if (selectDocente && selectDocente.options.length > 0) selectDocente.selectedIndex = 0;
      if (fgPeriodo) fgPeriodo.style.display = '';
      if (fgGrupo) fgGrupo.style.display = '';

      const selPeriodo = document.getElementById('periodoDocente');
      const selGrupo = document.getElementById('grupoDocente');
      const selDocente = document.getElementById('docenteSeleccionado');
      if (selPeriodo) selPeriodo.selectedIndex = 0;
      if (selGrupo) selGrupo.selectedIndex = 0;
      if (selDocente) selDocente.selectedIndex = 0;

      actualizarNivelesPeriodo();

      establecerDiasDocente('');

      const inputInicio = document.getElementById('horaInicioDocente');
      const inputFin = document.getElementById('horaFinDocente');
      if (inputInicio) inputInicio.value = '07:00:00';
      if (inputFin) inputFin.value = '09:00:00';

      const pIni = document.getElementById('pickerInicio');
      const pFin = document.getElementById('pickerFin');
      if (pIni && typeof pIni._cargarHora === 'function') pIni._cargarHora('07:00:00');
      if (pFin && typeof pFin._cargarHora === 'function') pFin._cargarHora('09:00:00');

      abrirModal(modalDocente);
    });
  }

  // 2. Abrir Modal para Reasignar Docente a un Grupo (Delegación Global de Eventos)
  document.addEventListener('click', (e) => {
    const boton = e.target.closest('.btn-reasignar');
    if (!boton) return;

    const id = boton.dataset.id;
    const numeroDocenteActual = (boton.dataset.numeroDocente || '').trim();
    const docenteActual = boton.dataset.docente || '';
    const grupoNombre = boton.dataset.grupo || '';
    const dias = boton.dataset.dias || '';
    const inicio = boton.dataset.inicio || '';
    const fin = boton.dataset.fin || '';

    const titulo = document.getElementById('tituloDocente');
    const accion = document.getElementById('accionDocente');
    const idAsig = document.getElementById('idAsignacionDocente');
    const selectDocente = document.getElementById('docenteSeleccionado');
    const fgPeriodo = document.getElementById('periodoDocente')?.closest('.form-group');
    const fgGrupo = document.getElementById('grupoDocente')?.closest('.form-group');

    if (titulo) titulo.textContent = `Reasignar Docente / Horario — ${grupoNombre}`;
    if (accion) accion.value = 'reasignar_docente';
    if (idAsig) idAsig.value = id;
    if (fgPeriodo) fgPeriodo.style.display = 'none';
    if (fgGrupo) fgGrupo.style.display = 'none';

    if (selectDocente) {
      const opciones = Array.from(selectDocente.options);
      let opcionDocente = null;

      if (numeroDocenteActual !== '') {
        opcionDocente = opciones.find((opt) => opt.value.trim() === numeroDocenteActual) || null;
      }

      if (!opcionDocente && docenteActual.trim() !== '') {
        const docenteActualNorm = normalizarCadenaDia(docenteActual);
        opcionDocente = opciones.find((opt) => {
          const textoOptNorm = normalizarCadenaDia(opt.textContent.split('—')[0]);
          return textoOptNorm === docenteActualNorm || normalizarCadenaDia(opt.textContent).startsWith(docenteActualNorm);
        }) || null;
      }

      if (opcionDocente) {
        selectDocente.value = opcionDocente.value;
      }
    }

    establecerDiasDocente(dias);

    const inputInicio = document.getElementById('horaInicioDocente');
    const inputFin = document.getElementById('horaFinDocente');
    if (inputInicio) inputInicio.value = inicio ? inicio.substring(0, 5) : '07:00';
    if (inputFin) inputFin.value = fin ? fin.substring(0, 5) : '09:00';

    const pIni = document.getElementById('pickerInicio');
    const pFin = document.getElementById('pickerFin');
    if (pIni && typeof pIni._cargarHora === 'function') pIni._cargarHora(inicio || '07:00:00');
    if (pFin && typeof pFin._cargarHora === 'function') pFin._cargarHora(fin || '09:00:00');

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

  // 4. Gestión de Selector de Hora Compacto (2 Flechas + Segmentos de Hora/Minuto + Toggle AM/PM)
  const configurarTimeSpinner = (pickerId, inputHiddenId, valorDefault = '07:00') => {
    const contenedor = document.getElementById(pickerId);
    const hidden = document.getElementById(inputHiddenId);
    if (!contenedor || !hidden) return;

    const segHora = contenedor.querySelector('.time-segment[data-unit="hora"]');
    const segMinuto = contenedor.querySelector('.time-segment[data-unit="minuto"]');
    const btnAmpm = contenedor.querySelector('.btn-ampm-pill');
    const menuAmpm = contenedor.querySelector('.ampm-dropdown-menu');
    const displayBox = contenedor.querySelector('.time-compact-display');

    let unidadActiva = 'hora'; // 'hora' o 'minuto'

    const seleccionarUnidad = (unidad) => {
      unidadActiva = unidad;
      if (segHora) segHora.classList.toggle('active', unidad === 'hora');
      if (segMinuto) segMinuto.classList.toggle('active', unidad === 'minuto');
    };

    if (segHora) {
      segHora.addEventListener('click', (e) => {
        e.stopPropagation();
        seleccionarUnidad('hora');
        cerrarMenuAmpm();
      });
    }

    if (segMinuto) {
      segMinuto.addEventListener('click', (e) => {
        e.stopPropagation();
        seleccionarUnidad('minuto');
        cerrarMenuAmpm();
      });
    }

    const cerrarMenuAmpm = () => {
      if (menuAmpm) menuAmpm.classList.remove('show');
      if (btnAmpm) btnAmpm.classList.remove('is-open');
    };

    if (btnAmpm && menuAmpm) {
      btnAmpm.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const isOpen = menuAmpm.classList.toggle('show');
        btnAmpm.classList.toggle('is-open', isOpen);
      });

      menuAmpm.querySelectorAll('.ampm-opt').forEach((opt) => {
        opt.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          const val = opt.dataset.val;
          btnAmpm.textContent = val;
          menuAmpm.querySelectorAll('.ampm-opt').forEach((o) => {
            o.classList.toggle('selected', o.dataset.val === val);
          });
          cerrarMenuAmpm();
          actualizarHidden();
        });
      });
    }

    document.addEventListener('click', (e) => {
      if (menuAmpm && !contenedor.contains(e.target)) {
        cerrarMenuAmpm();
      }
    });

    const actualizarHidden = () => {
      let h = parseInt(segHora ? segHora.textContent : '12', 10) || 12;
      const m = segMinuto ? segMinuto.textContent.trim().padStart(2, '0') : '00';
      const ap = btnAmpm ? btnAmpm.textContent.trim().toUpperCase() : 'AM';
      if (ap === 'PM' && h < 12) h += 12;
      if (ap === 'AM' && h === 12) h = 0;
      hidden.value = `${String(h).padStart(2, '0')}:${m}:00`;
    };

    const cargarDesde24h = (hora24) => {
      if (!hora24) {
        hora24 = valorDefault;
      }
      const partes = hora24.split(':');
      let h24 = parseInt(partes[0], 10) || 0;
      const m = (partes[1] || '00').substring(0, 2);
      const ap = h24 >= 12 ? 'PM' : 'AM';
      let h12 = h24 % 12;
      if (h12 === 0) h12 = 12;

      if (segHora) segHora.textContent = String(h12).padStart(2, '0');
      if (segMinuto) segMinuto.textContent = m.padStart(2, '0');
      if (btnAmpm) btnAmpm.textContent = ap;

      if (menuAmpm) {
        menuAmpm.querySelectorAll('.ampm-opt').forEach((o) => {
          o.classList.toggle('selected', o.dataset.val === ap);
        });
      }
      actualizarHidden();
    };

    // Control de incremento/decremento mediante las dos flechas
    const ajustarValor = (direccion) => {
      if (unidadActiva === 'hora' && segHora) {
        let h = parseInt(segHora.textContent, 10) || 12;
        if (direccion === 'up') {
          h = h >= 12 ? 1 : h + 1;
        } else {
          h = h <= 1 ? 12 : h - 1;
        }
        segHora.textContent = String(h).padStart(2, '0');
      } else if (unidadActiva === 'minuto' && segMinuto) {
        let m = parseInt(segMinuto.textContent, 10) || 0;
        if (direccion === 'up') {
          m = (m + 5) % 60;
        } else {
          m = m <= 0 ? 55 : m - 5;
        }
        segMinuto.textContent = String(m).padStart(2, '0');
      }
      actualizarHidden();
    };

    contenedor.querySelectorAll('.btn-arrow-compact').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const action = btn.dataset.action;
        ajustarValor(action);
      });
    });

    // Rueda del ratón sobre la caja del reloj
    if (displayBox) {
      displayBox.addEventListener('wheel', (e) => {
        e.preventDefault();
        if (e.deltaY < 0) {
          ajustarValor('up');
        } else if (e.deltaY > 0) {
          ajustarValor('down');
        }
      });
    }

    cargarDesde24h(hidden.value || valorDefault);
    contenedor._cargarHora = cargarDesde24h;
  };

  configurarTimeSpinner('pickerInicio', 'horaInicioDocente', '07:00');
  configurarTimeSpinner('pickerFin', 'horaFinDocente', '09:00');

  // 5. Gestión de Alumnos del Grupo
  // La gestión integral del modal #modalAlumnos, carga AJAX, inscripciones manuales,
  // carga masiva por CSV y acciones de baja/transferencia ha sido modularizada en:
  // - assets/js/coordinador/asignaciones-modal-alumnos.js
  // - assets/js/coordinador/asignaciones-inscripcion-manual.js
  // - assets/js/coordinador/asignaciones-inscripcion-csv.js
});
