/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: asignaciones.js
 * Responsabilidad: Manejo interactivo de modales accesibles, filtrado dinámico de grupos,
 *                  consulta de alumnos inscritos/disponibles y confirmación de bajas/cambios.
 */

document.addEventListener('DOMContentLoaded', () => {
  const modalDocente = document.getElementById('modalDocente');
  const modalAlumnos = document.getElementById('modalAlumnos');
  const formAccion = document.getElementById('formAccion');
  const accionRapida = document.getElementById('accionRapida');

  // Control de Apertura y Cierre Accesible de Modales
  const abrirModal = (modal) => {
    if (!modal) return;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    const focusable = modal.querySelector('select, input, button:not([data-cerrar])');
    if (focusable) {
      focusable.focus();
    }
  };

  const cerrarModal = (modal) => {
    if (!modal) return;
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
    formAccion.querySelectorAll('input:not(#accionRapida):not([name="csrf_token"])').forEach((el) => el.remove());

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

  // 2. Abrir Modal para Reasignar Docente a un Grupo
  document.querySelectorAll('.btn-reasignar').forEach((boton) => {
    boton.addEventListener('click', () => {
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
  });

  // 3. Activar / Desactivar Asignación Docente con Modal Accesible
  const modalConfirmarAsignacion = document.getElementById('modalConfirmarEstadoAsignacion');
  const toggleAsignacionIcon = document.getElementById('toggleAsignacionIcon');
  const toggleAsignacionMensaje = document.getElementById('toggleAsignacionMensaje');
  const btnSubmitConfirmarAsignacion = document.getElementById('btnSubmitConfirmarAsignacion');
  let idAsignacionPendiente = null;

  document.querySelectorAll('.btn-toggle-docente').forEach((boton) => {
    boton.addEventListener('click', () => {
      const id = boton.dataset.id;
      const estadoActual = boton.dataset.estado;
      const docente = boton.dataset.docente || 'este docente';
      const grupo = boton.dataset.grupo || 'este grupo';
      idAsignacionPendiente = id;

      if (estadoActual === 'Activa') {
        // Desactivar: Rojo semántico
        if (toggleAsignacionIcon) toggleAsignacionIcon.style.color = '#dc2626';
        if (toggleAsignacionMensaje) {
          toggleAsignacionMensaje.innerHTML = '¿Está seguro de que desea desactivar la asignación del docente «<strong>' + escaparHtml(docente) + '</strong>» para «<strong>' + escaparHtml(grupo) + '</strong>»?';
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
        if (btnSubmitConfirmarAsignacion) {
          btnSubmitConfirmarAsignacion.textContent = 'Sí, Activar Asignación';
          btnSubmitConfirmarAsignacion.className = 'btn-success';
        }
      }

      abrirModal(modalConfirmarAsignacion);
    });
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
  document.querySelectorAll('.btn-alumnos-grupo').forEach((boton) => {
    boton.addEventListener('click', async () => {
      const id = boton.dataset.id;
      if (!id) return;

      const resumenBox = document.getElementById('resumenAlumnos');
      const listaInscritos = document.getElementById('listaInscritos');
      const listaDisponibles = document.getElementById('listaDisponibles');
      const inpPeriodo = document.getElementById('alumnosPeriodo');
      const inpGrupo = document.getElementById('alumnosGrupo');

      if (resumenBox) resumenBox.innerHTML = '<em>Cargando información del grupo...</em>';
      if (listaInscritos) listaInscritos.innerHTML = '<p>Cargando alumnos inscritos...</p>';
      if (listaDisponibles) listaDisponibles.innerHTML = '<p>Cargando alumnos disponibles...</p>';

      abrirModal(modalAlumnos);

      try {
        const respuesta = await fetch(`Index.php?api=alumnos&id=${encodeURIComponent(id)}`, {
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json' }
        });

        if (!respuesta.ok) {
          throw new Error('Error de comunicación con el servidor');
        }

        const datos = await respuesta.json();
        if (!datos.asignacion) {
          if (resumenBox) resumenBox.innerHTML = '<span style="color:#dc2626;">No se encontró la asignación solicitada.</span>';
          return;
        }

        const asig = datos.asignacion;
        if (inpPeriodo) inpPeriodo.value = asig.id_periodo;
        if (inpGrupo) inpGrupo.value = asig.id_grupo;

        // Resumen del Grupo y Maestro
        if (resumenBox) {
          resumenBox.innerHTML = `
            <div>
              <h4>${escaparHtml(asig.nombre_level)} — ${escaparHtml(asig.nombre_grupo)}</h4>
              <span>Periodo: <strong>${escaparHtml(asig.nombre_periodo)}</strong> | Docente: <strong>${escaparHtml(asig.docente_nombre)}</strong></span>
            </div>
            <div>
              <span class="alumnos-count-badge">
                ${datos.inscritos.length} alumnos inscritos
              </span>
            </div>
          `;
        }

        // Preparar opciones de otros grupos para "Cambiar de Grupo"
        const otrosGrupos = (window.gruposAsignables || []).filter(
          (g) => String(g.id_grupo) !== String(asig.id_grupo)
        );

        const opcionesHtml = otrosGrupos.map((g) => 
          `<option value="${g.id_grupo}">${escaparHtml(g.nombre_level)} — ${escaparHtml(g.nombre_grupo)}</option>`
        ).join('');

        // Función para mostrar mensajes animados dentro del modal de alumnos
        const mostrarAlertaModal = (tipo, mensaje) => {
          const alertBox = document.getElementById('alertModalAlumnos');
          if (!alertBox) return;

          let svgIcon = '';
          if (tipo === 'success') {
            svgIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
          } else if (tipo === 'warning') {
            svgIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
          } else {
            svgIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';
          }

          alertBox.className = 'modal-inline-alert ' + tipo;
          alertBox.innerHTML = `
            <div class="modal-inline-alert-icon">${svgIcon}</div>
            <div class="modal-inline-alert-body">${escaparHtml(mensaje)}</div>
            <button type="button" class="modal-inline-alert-close" aria-label="Cerrar aviso">&times;</button>
          `;
          alertBox.style.display = 'flex';
          
          // Animación de entrada suave
          requestAnimationFrame(() => {
            alertBox.classList.add('show');
          });

          const closeBtn = alertBox.querySelector('.modal-inline-alert-close');
          if (closeBtn) {
            closeBtn.onclick = () => {
              alertBox.classList.remove('show');
              alertBox.classList.add('hide');
              setTimeout(() => {
                alertBox.style.display = 'none';
                alertBox.classList.remove('hide');
              }, 300);
            };
          }
        };

        // 4.1 Renderizar Alumnos Inscritos con ID (#) y alineaciones centradas
        if (listaInscritos) {
          if (datos.inscritos.length === 0) {
            listaInscritos.innerHTML = '<p style="color:var(--text-muted); font-size:0.88rem; padding: 0.75rem 0; text-align: center;">No hay alumnos inscritos en este grupo actualmente.</p>';
          } else {
            let tablaHtml = `
              <div class="roster-table-container">
                <table class="roster-table">
                  <thead>
                    <tr>
                      <th scope="col" class="col-center" style="width: 50px;">#</th>
                      <th scope="col" class="col-center">Matrícula</th>
                      <th scope="col" class="col-left">Nombre del Alumno</th>
                      <th scope="col" class="col-center">Grupo Académico</th>
                      <th scope="col" class="col-center">Grupo</th>
                      <th scope="col" class="col-center">Semestre</th>
                      <th scope="col" class="col-center">Teléfono</th>
                      <th scope="col" class="col-center">Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
            `;

            datos.inscritos.forEach((al, index) => {
              const grupoIngles = (al.nombre_level && al.nombre_grupo)
                ? `${al.nombre_level} — ${al.nombre_grupo}`
                : `${asig.nombre_level} — ${asig.nombre_grupo}`;

              tablaHtml += `
                <tr>
                  <td class="col-center col-id">${index + 1}</td>
                  <td class="col-center"><strong>${escaparHtml(al.matricula)}</strong></td>
                  <td class="col-left">${escaparHtml(al.nombre_completo)}</td>
                  <td class="col-center">${escaparHtml(al.grupo_academico || 'N/A')}</td>
                  <td class="col-center"><span class="roster-badge-grupo">${escaparHtml(grupoIngles)}</span></td>
                  <td class="col-center">${escaparHtml(al.semestre_actual || '1')}°</td>
                  <td class="col-center">${escaparHtml(al.telefono || 'N/A')}</td>
                  <td class="col-center">
                    <div class="roster-actions">
                      <button type="button" class="roster-btn move" data-cambio="${al.id_asignacion_alumno}" data-nombre="${escaparHtml(al.nombre_completo)}" data-grupo-actual="${escaparHtml(grupoIngles)}" title="Transferir alumno a otro grupo">
                        <span>Cambiar</span>
                      </button>
                      <button type="button" class="roster-btn drop" data-baja="${al.id_asignacion_alumno}" data-nombre="${escaparHtml(al.nombre_completo)}" title="Dar de baja de este grupo">
                        <span>Baja</span>
                      </button>
                    </div>
                  </td>
                </tr>
              `;
            });

            tablaHtml += '</tbody></table></div>';
            listaInscritos.innerHTML = tablaHtml;
          }
        }

        // 4.2 Renderizar Alumnos Disponibles para Inscribir
        if (listaDisponibles) {
          if (datos.disponibles.length === 0) {
            listaDisponibles.innerHTML = '<p style="color:var(--text-muted); font-size:0.88rem; padding: 0.75rem 0;">No hay alumnos disponibles para inscribir (todos están asignados o inactivos).</p>';
          } else {
            let disponiblesHtml = '<div class="disponibles-container">';
            datos.disponibles.forEach((al) => {
              disponiblesHtml += `
                <div class="disponible-row">
                  <label>
                    <input type="checkbox" name="matriculas[]" value="${escaparHtml(al.matricula)}">
                    <span>
                      <strong>${escaparHtml(al.matricula)}</strong> — ${escaparHtml(al.nombre_completo)}
                      <small style="color:var(--text-muted); margin-left:0.5rem;">
                        (${escaparHtml(al.grupo_academico || 'Sin grupo')}, Sem. ${escaparHtml(al.semestre_actual || '1')}, Tel: ${escaparHtml(al.telefono || 'S/T')})
                      </small>
                    </span>
                  </label>
                </div>
              `;
            });
            disponiblesHtml += '</div>';
            listaDisponibles.innerHTML = disponiblesHtml;
          }
        }

        // 4.3 Conectar botones dinámicos de Baja con Modal Accesible y prevención de envíos duplicados
        const modalBaja = document.getElementById('modalConfirmarBajaAlumno');
        const txtMensajeBaja = document.getElementById('mensajeConfirmarBaja');
        const btnSubmitBaja = document.getElementById('btnSubmitConfirmarBaja');
        let idBajaPendiente = null;
        let peticionEnCurso = false;

        document.querySelectorAll('[data-baja]').forEach((btn) => {
          btn.addEventListener('click', () => {
            if (peticionEnCurso) return;
            idBajaPendiente = btn.dataset.baja;
            const nombre = btn.dataset.nombre || 'el alumno';

            if (txtMensajeBaja) {
              txtMensajeBaja.innerHTML = '¿Está seguro de que desea dar de baja al alumno «<strong>' + escaparHtml(nombre) + '</strong>» de este grupo?';
            }

            abrirModal(modalBaja);
          });
        });

        if (btnSubmitBaja) {
          btnSubmitBaja.onclick = () => {
            if (!idBajaPendiente || peticionEnCurso) return;
            peticionEnCurso = true;
            btnSubmitBaja.disabled = true;
            btnSubmitBaja.innerHTML = '<span class="btn-spinner"></span> Procesando...';
            cerrarModal(modalBaja);
            enviarAccion('baja_alumno', { id_asignacion_alumno: idBajaPendiente });
          };
        }

        document.querySelectorAll('[data-cerrar-baja]').forEach((btn) => {
          btn.onclick = () => {
            if (!peticionEnCurso) {
              cerrarModal(modalBaja);
              idBajaPendiente = null;
            }
          };
        });

        if (modalBaja) {
          modalBaja.onclick = (e) => {
            if (e.target === modalBaja && !peticionEnCurso) {
              cerrarModal(modalBaja);
              idBajaPendiente = null;
            }
          };
        }

        // 4.4 Conectar botones dinámicos de Cambio de Grupo con Modal Accesible e indicador de proceso
        const modalCambio = document.getElementById('modalConfirmarCambioGrupo');
        const txtMensajeCambio = document.getElementById('mensajeConfirmarCambio');
        const selectNuevoGrupo = document.getElementById('selectNuevoGrupoModal');
        const btnSubmitCambio = document.getElementById('btnSubmitConfirmarCambio');
        let idCambioPendiente = null;
        let btnCambioActivo = null;

        document.querySelectorAll('[data-cambio]').forEach((btn) => {
          btn.addEventListener('click', () => {
            if (peticionEnCurso) return;
            idCambioPendiente = btn.dataset.cambio;
            btnCambioActivo = btn;
            const nombre = btn.dataset.nombre || 'el alumno';
            const grupoActual = btn.dataset.grupoActual || '';

            if (txtMensajeCambio) {
              txtMensajeCambio.innerHTML = `Transferir al alumno «<strong>${escaparHtml(nombre)}</strong>» actualmente en «<strong>${escaparHtml(grupoActual)}</strong>» a otro grupo:`;
            }

            if (selectNuevoGrupo) {
              selectNuevoGrupo.innerHTML = opcionesHtml;
            }

            abrirModal(modalCambio);
          });
        });

        if (btnSubmitCambio) {
          btnSubmitCambio.onclick = () => {
            if (!idCambioPendiente || peticionEnCurso) return;
            const nuevoGrupoId = selectNuevoGrupo ? selectNuevoGrupo.value : null;

            if (!nuevoGrupoId) {
              mostrarAlertaModal('warning', 'Por favor seleccione un grupo destino válido de la lista desplegable.');
              return;
            }

            peticionEnCurso = true;
            btnSubmitCambio.disabled = true;
            btnSubmitCambio.innerHTML = '<span class="btn-spinner"></span> Cambiando...';
            if (btnCambioActivo) {
              btnCambioActivo.classList.add('is-loading');
              btnCambioActivo.disabled = true;
            }

            cerrarModal(modalCambio);
            enviarAccion('cambiar_grupo_alumno', {
              id_asignacion_alumno: idCambioPendiente,
              id_grupo_nuevo: nuevoGrupoId
            });
          };
        }

        document.querySelectorAll('[data-cerrar-cambio]').forEach((btn) => {
          btn.onclick = () => {
            if (!peticionEnCurso) {
              cerrarModal(modalCambio);
              idCambioPendiente = null;
            }
          };
        });

        if (modalCambio) {
          modalCambio.onclick = (e) => {
            if (e.target === modalCambio && !peticionEnCurso) {
              cerrarModal(modalCambio);
              idCambioPendiente = null;
            }
          };
        }

      } catch (err) {
        console.error(err);
        if (resumenBox) resumenBox.innerHTML = '<span style="color:#dc2626;">Error al cargar los datos del grupo.</span>';
      }
    });
  });
});
