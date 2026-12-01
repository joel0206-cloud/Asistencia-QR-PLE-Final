/**
 * ASISTENCIA QR - Funcionalidades Interactivas de Clases y Asistencia Docente
 */
document.addEventListener('DOMContentLoaded', () => {
  // -------------------------------------------------------------------------
  // 1. DIALOG DE FINALIZACIÓN DE CLASE
  // -------------------------------------------------------------------------
  const dialog = document.getElementById('finalizarClaseDialog');
  const formFinalizar = document.getElementById('finalizarClaseForm');
  const idInput = document.getElementById('finalizarClaseId');
  const grupoText = document.getElementById('finalizarClaseGrupo');
  const cancelar = document.getElementById('cancelarFinClase');

  if (dialog && formFinalizar && idInput && grupoText && cancelar) {
    document.addEventListener('click', (event) => {
      const boton = event.target.closest('[data-finish-id]');
      if (!boton) return;
      idInput.value = boton.dataset.finishId || '';
      grupoText.textContent = boton.dataset.groupName || '';
      dialog.showModal();
      cancelar.focus();
    });

    cancelar.addEventListener('click', () => dialog.close());

    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) dialog.close();
    });

    formFinalizar.addEventListener('submit', () => {
      const payloadContainer = document.getElementById('finalizarLotePayload');
      const formLoteManual = document.getElementById('formAsistenciaLote');
      if (payloadContainer && formLoteManual) {
        payloadContainer.innerHTML = '';
        formLoteManual.querySelectorAll('.attendance-radio-input:checked').forEach((radio) => {
          const hidden = document.createElement('input');
          hidden.type = 'hidden';
          hidden.name = radio.name;
          hidden.value = radio.value;
          payloadContainer.appendChild(hidden);
        });
        formLoteManual.querySelectorAll('.input-observacion-lote').forEach((obsInput) => {
          if (obsInput.value.trim() !== '') {
            const hiddenObs = document.createElement('input');
            hiddenObs.type = 'hidden';
            hiddenObs.name = obsInput.name;
            hiddenObs.value = obsInput.value.trim();
            payloadContainer.appendChild(hiddenObs);
          }
        });
      }
      const submitBtn = formFinalizar.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;
    });
  }

  // -------------------------------------------------------------------------
  // 1.1 DIALOG DE CANCELACIÓN DE PASE DE LISTA
  // -------------------------------------------------------------------------
  const cancelarDialog = document.getElementById('cancelarClaseDialog');
  const formCancelar = document.getElementById('cancelarClaseForm');
  const cancelarIdInput = document.getElementById('cancelarClaseId');
  const cancelarGrupoText = document.getElementById('cancelarClaseGrupo');
  const btnCerrarCancelar = document.getElementById('cerrarCancelarClase');

  if (cancelarDialog && formCancelar && cancelarIdInput && cancelarGrupoText && btnCerrarCancelar) {
    document.addEventListener('click', (event) => {
      const boton = event.target.closest('[data-cancel-id]');
      if (!boton) return;
      cancelarIdInput.value = boton.dataset.cancelId || '';
      cancelarGrupoText.textContent = boton.dataset.groupName || '';
      cancelarDialog.showModal();
      btnCerrarCancelar.focus();
    });

    btnCerrarCancelar.addEventListener('click', () => cancelarDialog.close());

    cancelarDialog.addEventListener('click', (event) => {
      if (event.target === cancelarDialog) cancelarDialog.close();
    });

    formCancelar.addEventListener('submit', () => {
      const submitBtn = formCancelar.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;
    });
  }

  // -------------------------------------------------------------------------
  // 2. SWITCHER DE MODALIDAD (Modo Manual vs Modo Escáner QR)
  // -------------------------------------------------------------------------
  const btnTabManual = document.getElementById('tabBtnModoManual');
  const btnTabQR = document.getElementById('tabBtnModoQR');
  const panelManual = document.getElementById('panelModoManual');
  const panelQR = document.getElementById('panelModoQR');
  const inputMatriculaQR = document.getElementById('matriculaQR');

  function alternarModalidad(modo) {
    const url = new URL(window.location.href);
    if (modo === 'qr') {
      if (btnTabQR) {
        btnTabQR.classList.add('active');
        btnTabQR.setAttribute('aria-selected', 'true');
      }
      if (btnTabManual) {
        btnTabManual.classList.remove('active');
        btnTabManual.setAttribute('aria-selected', 'false');
      }
      if (panelQR) panelQR.style.display = '';
      if (panelManual) panelManual.style.display = 'none';
      url.searchParams.set('modo', 'qr');
      history.replaceState(null, '', url.toString());
      if (inputMatriculaQR) {
        setTimeout(() => inputMatriculaQR.focus(), 100);
      }
    } else {
      if (btnTabManual) {
        btnTabManual.classList.add('active');
        btnTabManual.setAttribute('aria-selected', 'true');
      }
      if (btnTabQR) {
        btnTabQR.classList.remove('active');
        btnTabQR.setAttribute('aria-selected', 'false');
      }
      if (panelManual) panelManual.style.display = '';
      if (panelQR) panelQR.style.display = 'none';
      url.searchParams.set('modo', 'manual');
      history.replaceState(null, '', url.toString());
    }
  }

  if (btnTabManual && btnTabQR) {
    btnTabManual.addEventListener('click', () => alternarModalidad('manual'));
    btnTabQR.addEventListener('click', () => alternarModalidad('qr'));
  }

  // -------------------------------------------------------------------------
  // 3. MODO MANUAL: PASTILLAS DE ASISTENCIA Y ACCIONES RÁPIDAS
  // -------------------------------------------------------------------------
  const btnMarcarAsistencia = document.getElementById('btnMarcarTodosAsistencia');
  const btnMarcarFalta = document.getElementById('btnMarcarTodosFalta');
  const btnRestablecer = document.getElementById('btnRestablecerAsistencias') || document.getElementById('btnRestablecerValores');
  const radioInputs = document.querySelectorAll('.attendance-radio-input');
  const selectsAsistencia = document.querySelectorAll('.select-asistencia-lote');

  function marcarRadioPill(radio) {
    if (!radio) return;
    radio.checked = true;
    const name = radio.getAttribute('name');
    if (name) {
      document.querySelectorAll(`input[name="${CSS.escape(name)}"]`).forEach((r) => {
        const pill = r.closest('.attendance-pill');
        if (pill) {
          pill.classList.toggle('is-active', r === radio);
        }
      });
    }
  }

  function actualizarClaseSelect(select) {
    select.classList.remove(
      'status-select-asistencia',
      'status-select-falta',
      'status-select-retardo',
      'status-select-permiso',
      'status-select-pendiente'
    );
    const val = select.value.toLowerCase();
    select.classList.add(`status-select-${val}`);
  }

  function actualizarContadoresCabeceraManual() {
    const filas = document.querySelectorAll('[data-fila-alumno]');
    if (filas.length === 0) return;

    let asistencias = 0;
    let faltas = 0;
    let retardos = 0;
    let permisos = 0;
    let pendientes = 0;

    filas.forEach((fila) => {
      const checked = fila.querySelector('.attendance-radio-input:checked');
      const val = checked ? checked.value : '';
      if (val === 'Asistencia') asistencias++;
      else if (val === 'Falta') faltas++;
      else if (val === 'Retardo') retardos++;
      else if (val === 'Permiso') permisos++;
      else pendientes++;
    });

    const pAsist = document.querySelector('.stat-pill.is-asistencia');
    const pFalta = document.querySelector('.stat-pill.is-falta');
    const pRet = document.querySelector('.stat-pill.is-retardo');
    const pPerm = document.querySelector('.stat-pill.is-permiso');
    let pPend = document.querySelector('.stat-pill.is-pendiente');

    if (pAsist) pAsist.textContent = `✓ ${asistencias} Asistencias`;
    if (pFalta) pFalta.textContent = `✗ ${faltas} Faltas`;
    if (pRet) pRet.textContent = `🕒 ${retardos} Retardos`;
    if (pPerm) pPerm.textContent = `📋 ${permisos} Permisos`;

    const contenedorPills = document.querySelector('.session-stats-pills');
    if (pendientes > 0) {
      if (!pPend && contenedorPills) {
        pPend = document.createElement('span');
        pPend.className = 'stat-pill is-pendiente';
        pPend.title = 'Alumnos pendientes de registrar';
        contenedorPills.appendChild(pPend);
      }
      if (pPend) {
        pPend.style.display = '';
        pPend.textContent = `⏳ ${pendientes} Pendientes`;
      }
    } else if (pPend) {
      pPend.style.display = 'none';
    }
  }

  radioInputs.forEach((radio) => {
    radio.addEventListener('change', () => {
      marcarRadioPill(radio);
      actualizarContadoresCabeceraManual();
    });
  });

  selectsAsistencia.forEach((select) => {
    actualizarClaseSelect(select);
    select.addEventListener('change', () => actualizarClaseSelect(select));
  });

  if (btnMarcarAsistencia) {
    btnMarcarAsistencia.addEventListener('click', () => {
      document.querySelectorAll('.attendance-radio-input[value="Asistencia"]').forEach((radio) => {
        marcarRadioPill(radio);
      });
      selectsAsistencia.forEach((select) => {
        select.value = 'Asistencia';
        actualizarClaseSelect(select);
      });
      actualizarContadoresCabeceraManual();
    });
  }

  if (btnMarcarFalta) {
    btnMarcarFalta.addEventListener('click', () => {
      document.querySelectorAll('.attendance-radio-input[value="Falta"]').forEach((radio) => {
        marcarRadioPill(radio);
      });
      selectsAsistencia.forEach((select) => {
        select.value = 'Falta';
        actualizarClaseSelect(select);
      });
      actualizarContadoresCabeceraManual();
    });
  }

  if (btnRestablecer) {
    btnRestablecer.addEventListener('click', () => {
      radioInputs.forEach((r) => {
        r.checked = false;
        const pill = r.closest('.attendance-pill');
        if (pill) {
          pill.classList.remove('is-active');
        }
      });
      selectsAsistencia.forEach((select) => {
        select.value = '';
        actualizarClaseSelect(select);
      });
      actualizarContadoresCabeceraManual();
    });
  }

  // Búsqueda / Filtro en tiempo real de alumnos en la lista manual
  const inputFiltro = document.getElementById('inputFiltroManual');
  const filasAlumnos = document.querySelectorAll('[data-fila-alumno]');

  if (inputFiltro && filasAlumnos.length > 0) {
    const filtrarFilas = () => {
      const termino = inputFiltro.value.trim().toLowerCase();
      filasAlumnos.forEach((fila) => {
        if (!termino) {
          fila.style.display = '';
          return;
        }
        const matricula = fila.dataset.matricula?.toLowerCase() || '';
        const nombre = fila.dataset.nombre?.toLowerCase() || '';
        if (matricula.includes(termino) || nombre.includes(termino)) {
          fila.style.display = '';
        } else {
          fila.style.display = 'none';
        }
      });
    };

    inputFiltro.addEventListener('input', filtrarFilas);
    inputFiltro.addEventListener('search', filtrarFilas);
  }

  // Si el usuario presiona Enter en un campo de observación manual, abrir el diálogo único de terminar pase de lista
  const formLote = document.getElementById('formAsistenciaLote');
  if (formLote) {
    formLote.addEventListener('submit', (e) => {
      e.preventDefault();
      const btnTerminar = document.getElementById('btnTerminarPaseLista');
      if (btnTerminar) {
        btnTerminar.click();
      }
    });
  }

  // -------------------------------------------------------------------------
  // 4. MODO QR: LECTOR CON CÁMARA Y ESCÁNER USB
  // -------------------------------------------------------------------------
  const abrirCamara = document.getElementById('iniciarLectorQR');
  const detenerCamara = document.getElementById('detenerLectorQR');
  const video = document.getElementById('videoLectorQR');
  const mensaje = document.getElementById('estadoLectorQR');
  const matricula = document.getElementById('matriculaQR');
  const metodo = document.getElementById('metodoRegistroQR');
  const formQR = document.getElementById('formRegistroQR');

  if (abrirCamara && detenerCamara && video && mensaje && matricula && metodo && formQR) {
    let stream = null;
    let detector = null;
    let leyendo = false;

    matricula.addEventListener('input', () => {
      metodo.value = 'Manual';
    });

    const detener = () => {
      leyendo = false;
      if (stream) {
        stream.getTracks().forEach((track) => track.stop());
      }
      stream = null;
      video.srcObject = null;
      video.hidden = true;
      detenerCamara.hidden = true;
      abrirCamara.hidden = false;
    };

    const leer = async () => {
      if (!leyendo) return;
      try {
        const codigos = await detector.detect(video);
        const valor = codigos[0]?.rawValue?.trim() || '';
        if (valor) {
          detener();
          if (valor.length > 30) {
            mensaje.textContent = 'El código QR no contiene una matrícula válida.';
            return;
          }
          matricula.value = valor;
          metodo.value = 'QR';
          matricula.dispatchEvent(new Event('change', { bubbles: true }));
          formQR.requestSubmit();
          return;
        }
      } catch (error) {
        mensaje.textContent = 'No se pudo leer el código QR. Inténtalo de nuevo.';
        detener();
        return;
      }
      if (leyendo) {
        setTimeout(leer, 250);
      }
    };

    abrirCamara.addEventListener('click', async () => {
      if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
        mensaje.textContent = 'Este navegador no soporta lectura directa de QR. Puedes ingresar la matrícula manualmente o usar un lector de código de barras USB.';
        return;
      }
      try {
        detector = new BarcodeDetector({ formats: ['qr_code'] });
        stream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: 'environment' },
          audio: false
        });
        video.srcObject = stream;
        video.hidden = false;
        await video.play();
        leyendo = true;
        abrirCamara.hidden = true;
        detenerCamara.hidden = false;
        mensaje.textContent = 'Enfoca la cámara al código QR del alumno...';
        leer();
      } catch (error) {
        detener();
        mensaje.textContent = 'No se pudo acceder a la cámara. Comprueba los permisos en el navegador.';
      }
    });

    detenerCamara.addEventListener('click', detener);
    formQR.addEventListener('submit', detener);
    window.addEventListener('pagehide', detener);
  }

  // -------------------------------------------------------------------------
  // 5. SINCRONIZACIÓN EN TIEMPO REAL DEL MONITOR REMOTO (Alumnos desde casa)
  // -------------------------------------------------------------------------
  const tablaMonitorQR = document.getElementById('tablaMonitorQR');
  if (tablaMonitorQR) {
    const urlParams = new URLSearchParams(window.location.search);
    const idSesion = urlParams.get('id');
    const subtituloMonitor = document.getElementById('subtituloMonitorQR');
    const pillAsistencias = document.querySelector('.stat-pill.is-asistencia');
    const pillFaltas = document.querySelector('.stat-pill.is-falta');
    const pillRetardos = document.querySelector('.stat-pill.is-retardo');
    const pillPermisos = document.querySelector('.stat-pill.is-permiso');
    const pillPendientes = document.querySelector('.stat-pill.is-pendiente');
    let intervaloPoll = null;

    async function consultarActualizacionesLive() {
      if (!idSesion) return;
      try {
        const respuesta = await fetch(`EstadoSesionLive.php?id=${encodeURIComponent(idSesion)}`, {
          cache: 'no-store',
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!respuesta.ok) return;
        const data = await respuesta.json();
        if (!data.ok || !Array.isArray(data.alumnos)) return;

        // 1. Actualizar contadores en la cabecera
        if (data.stats) {
          if (pillAsistencias) pillAsistencias.textContent = `✓ ${data.stats.asistencias} Asistencias`;
          if (pillFaltas) pillFaltas.textContent = `✗ ${data.stats.faltas} Faltas`;
          if (pillRetardos) pillRetardos.textContent = `🕒 ${data.stats.retardos} Retardos`;
          if (pillPermisos) pillPermisos.textContent = `📋 ${data.stats.permisos} Permisos`;
          if (pillPendientes) {
            if (data.stats.pendientes > 0) {
              pillPendientes.style.display = '';
              pillPendientes.textContent = `⏳ ${data.stats.pendientes} Pendientes`;
            } else {
              pillPendientes.style.display = 'none';
            }
          }
          if (subtituloMonitor) {
            const registrados = data.stats.total - data.stats.pendientes;
            subtituloMonitor.textContent = `${registrados} de ${data.stats.total} alumnos registrados`;
          }
        }

        // 2. Actualizar cada fila en la tabla del monitor QR
        data.alumnos.forEach((alumno) => {
          const fila = tablaMonitorQR.querySelector(`tr[data-fila-monitor][data-matricula="${alumno.matricula}"]`);
          if (!fila) return;

          const badgeEstado = fila.querySelector('.teacher-attendance-status');
          const textoEstado = fila.querySelector('.texto-estado');
          const celdaMetodo = fila.querySelector('.celda-metodo-monitor');
          const celdaHora = fila.querySelector('.celda-hora-monitor');

          if (badgeEstado && textoEstado) {
            const estadoAnterior = textoEstado.textContent.trim();
            if (estadoAnterior !== alumno.estado) {
              // Resaltado visual sutil de cambio
              fila.style.transition = 'background 0.4s ease';
              fila.style.background = 'rgba(16, 185, 129, 0.15)';
              setTimeout(() => { fila.style.background = ''; }, 1800);

              textoEstado.textContent = alumno.estado;
              badgeEstado.className = `teacher-attendance-status status-${alumno.estado.toLowerCase()}`;
            }
          }

          if (celdaMetodo && celdaMetodo.textContent.trim() !== alumno.metodo) {
            celdaMetodo.textContent = alumno.metodo;
          }

          if (celdaHora && celdaHora.textContent.trim() !== alumno.hora) {
            celdaHora.textContent = alumno.hora;
          }

          const celdaObservacion = fila.querySelector('.celda-observacion-monitor');
          if (celdaObservacion && alumno.observacion !== undefined) {
            const obsNueva = alumno.observacion.trim();
            const tagExistente = celdaObservacion.querySelector('.session-obs-tag');
            const textoActual = tagExistente ? tagExistente.textContent.replace('📝', '').trim() : '';
            if (obsNueva && textoActual !== obsNueva) {
              celdaObservacion.innerHTML = `<span class="session-obs-tag" title="${obsNueva}">📝 ${obsNueva}</span>`;
            } else if (!obsNueva && tagExistente) {
              celdaObservacion.innerHTML = '<span style="color: var(--text-muted); font-size: 0.82rem;">—</span>';
            }
          }

          // Sincronizar también la tabla manual solo si el usuario está en la pestaña QR
          const panelQR = document.getElementById('panelModoQR');
          const estaEnModoQR = panelQR && panelQR.style.display !== 'none';
          if (estaEnModoQR && alumno.estado !== 'Pendiente') {
            const targetRadio = document.querySelector(`.attendance-radio-input[data-matricula="${alumno.matricula}"][value="${alumno.estado}"]`);
            if (targetRadio && !targetRadio.checked) {
              marcarRadioPill(targetRadio);
              targetRadio.dataset.original = alumno.estado;
            }
            const selectManual = document.querySelector(`.select-asistencia-lote[data-matricula="${alumno.matricula}"]`);
            if (selectManual && selectManual.value !== alumno.estado) {
              selectManual.value = alumno.estado;
              selectManual.dataset.original = alumno.estado;
              actualizarClaseSelect(selectManual);
            }
          }
        });

        // Si la sesión fue finalizada, detener sondeo
        if (data.estado_sesion !== 'Iniciada') {
          clearInterval(intervaloPoll);
        }
      } catch (_) {
        // Error de red temporal; continuará en el próximo ciclo
      }
    }

    if (idSesion) {
      intervaloPoll = setInterval(consultarActualizacionesLive, 4000);
      window.addEventListener('pagehide', () => clearInterval(intervaloPoll));
    }
  }
});
