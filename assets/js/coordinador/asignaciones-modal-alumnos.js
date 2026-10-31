/**
 * ASISTENCIA QR - Módulo Asignaciones Académicas
 * Archivo: asignaciones-modal-alumnos.js
 * Responsabilidad: Ciclo de vida del modal «Gestión de Alumnos del Grupo»,
 *                  apertura/cierre accesible (.open / .active), carga vía AJAX de inscritos y sub-pestañas.
 */

(function () {
  'use strict';

  function inicializarModuloModalAlumnos() {
    const modal = document.getElementById('modalAlumnos');
    if (!modal) return;

    const resumenBox = document.getElementById('resumenAlumnos');
    const listaInscritos = document.getElementById('listaInscritos');
    const alertBox = document.getElementById('alertModalAlumnos');
    const inpPeriodo = document.getElementById('modalAlumnosIdPeriodo');
    const inpGrupo = document.getElementById('modalAlumnosIdGrupo');
    const inpAsignacion = document.getElementById('modalAlumnosIdAsignacion');

    const tabBtnManual = document.getElementById('tabBtnManual');
    const tabBtnCsv = document.getElementById('tabBtnCsv');
    const panelManual = document.getElementById('panelInscripcionManual');
    const panelCsv = document.getElementById('panelInscripcionCsv');

    let asignacionActual = null;

    function escaparHtml(texto) {
      if (texto === null || texto === undefined) return '';
      return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    }

    function mostrarAlerta(mensaje, esError = true) {
      if (!alertBox) return;
      alertBox.textContent = mensaje;
      alertBox.className = 'modal-inline-alert ' + (esError ? 'modal-inline-alert-error' : 'modal-inline-alert-success');
      alertBox.style.display = 'block';
    }

    function ocultarAlerta() {
      if (!alertBox) return;
      alertBox.style.display = 'none';
      alertBox.textContent = '';
    }

    // Funciones de control de apertura y cierre
    function abrirModal() {
      modal.classList.add('open', 'active');
      modal.setAttribute('aria-hidden', 'false');
      activarSubPestana('manual');
    }

    function cerrarModal() {
      modal.classList.remove('open', 'active');
      modal.setAttribute('aria-hidden', 'true');
    }

    // Navegación entre sub-pestañas
    function activarSubPestana(tipo) {
      ocultarAlerta();
      if (!tabBtnManual || !tabBtnCsv || !panelManual || !panelCsv) return;

      if (tipo === 'csv') {
        tabBtnManual.classList.remove('active');
        tabBtnManual.setAttribute('aria-selected', 'false');
        tabBtnCsv.classList.add('active');
        tabBtnCsv.setAttribute('aria-selected', 'true');

        panelManual.style.display = 'none';
        panelManual.classList.remove('active');
        panelCsv.style.display = 'block';
        panelCsv.classList.add('active');
      } else {
        tabBtnCsv.classList.remove('active');
        tabBtnCsv.setAttribute('aria-selected', 'false');
        tabBtnManual.classList.add('active');
        tabBtnManual.setAttribute('aria-selected', 'true');

        panelCsv.style.display = 'none';
        panelCsv.classList.remove('active');
        panelManual.style.display = 'block';
        panelManual.classList.add('active');
      }
    }

    if (tabBtnManual) {
      tabBtnManual.addEventListener('click', () => activarSubPestana('manual'));
    }
    if (tabBtnCsv) {
      tabBtnCsv.addEventListener('click', () => activarSubPestana('csv'));
    }

    // Carga asíncrona de datos de la asignación
    async function cargarDetallesAsignacion(idAsignacion) {
      ocultarAlerta();
      if (resumenBox) resumenBox.innerHTML = '<em>Cargando información del grupo y alumnos...</em>';
      if (listaInscritos) listaInscritos.innerHTML = '<p style="padding:1rem;color:#64748b;">Cargando inscritos...</p>';

      const esVistaDocentes = window.location.pathname.includes('/docentes/');
      const urlApi = esVistaDocentes
        ? `../asignaciones/Index.php?api=alumnos&id=${encodeURIComponent(idAsignacion)}`
        : `Index.php?api=alumnos&id=${encodeURIComponent(idAsignacion)}`;

      try {
        const resp = await fetch(urlApi, {
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
        });

        if (!resp.ok) {
          throw new Error('Error al consultar el servidor.');
        }

        const datos = await resp.json();
        if (!datos.asignacion) {
          throw new Error('No se encontró la asignación académica seleccionada.');
        }

        asignacionActual = datos.asignacion;
        if (inpPeriodo) inpPeriodo.value = asignacionActual.id_periodo;
        if (inpGrupo) inpGrupo.value = asignacionActual.id_grupo;
        if (inpAsignacion) inpAsignacion.value = asignacionActual.id_asignacion_docente;

        // Renderizar resumen superior
        const totalInscritos = datos.inscritos ? datos.inscritos.length : 0;
        if (resumenBox) {
          resumenBox.innerHTML = `
            <div>
              <h4>${escaparHtml(asignacionActual.nombre_level)} — ${escaparHtml(asignacionActual.nombre_grupo)}</h4>
              <span>Periodo: <strong>${escaparHtml(asignacionActual.nombre_periodo)}</strong> | Docente: <strong>${escaparHtml(asignacionActual.docente_nombre)}</strong></span>
            </div>
            <div>
              <span class="alumnos-count-badge" id="badgeTotalInscritosModal">
                ${totalInscritos} alumno(s) inscrito(s)
              </span>
            </div>
          `;
        }

        // Renderizar lista de alumnos actualmente inscritos
        renderizarInscritos(datos.inscritos || []);

        // Disparar evento personalizado para sincronizar los submódulos (Manual y CSV)
        document.dispatchEvent(new CustomEvent('asignacion:cargada', {
          detail: {
            asignacion: asignacionActual,
            inscritos: datos.inscritos || [],
            disponibles: datos.disponibles || []
          }
        }));

      } catch (err) {
        if (resumenBox) {
          resumenBox.innerHTML = `<span style="color:#dc2626;font-weight:600;">${escaparHtml(err.message)}</span>`;
        }
        mostrarAlerta(err.message, true);
      }
    }

    function renderizarInscritos(inscritos) {
      if (!listaInscritos) return;

      if (inscritos.length === 0) {
        listaInscritos.innerHTML = `
          <div style="padding: 1.5rem; text-align: center; color: #64748b; background: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1;">
            No hay alumnos inscritos en este grupo actualmente.
          </div>
        `;
        return;
      }

      let html = '<div class="alumnos-list-scroll">';
      inscritos.forEach((alu) => {
        const nom = escaparHtml(alu.nombre_completo || alu.nombre || 'Sin nombre');
        const mat = escaparHtml(alu.matricula);
        const correo = escaparHtml(alu.correo_institucional || `${(alu.matricula || '').toLowerCase()}@itsjc.edu.mx`);
        const grupoProc = escaparHtml(alu.grupo_academico || 'S/G');
        const tel = escaparHtml(alu.telefono || 'Sin tel.');

        html += `
          <div class="alumno-item-card">
            <div class="alumno-item-info">
              <strong>${nom}</strong>
              <span>Matrícula: <strong>${mat}</strong> | Correo: <strong>${correo}</strong> | Grupo: <strong>${grupoProc}</strong> | Tel: <strong>${tel}</strong></span>
            </div>
            <div class="alumno-item-actions">
              <button type="button" class="btn-action-sm btn-cambiar-grupo"
                      data-id="${alu.id_asignacion_alumno}"
                      data-nombre="${nom}"
                      title="Cambiar a otro grupo">
                Cambiar Grupo
              </button>
              <button type="button" class="btn-action-sm btn-baja-alumno"
                      data-id="${alu.id_asignacion_alumno}"
                      data-nombre="${nom}"
                      title="Dar de baja de este grupo">
                Dar de Baja
              </button>
            </div>
          </div>
        `;
      });
      html += '</div>';
      listaInscritos.innerHTML = html;

      // Vincular botones de baja y cambio de grupo
      vincularBotonesAccionInscritos();
    }

    function vincularBotonesAccionInscritos() {
      listaInscritos.querySelectorAll('.btn-baja-alumno').forEach((btn) => {
        btn.addEventListener('click', () => {
          const id = btn.getAttribute('data-id');
          const nombre = btn.getAttribute('data-nombre');
          const modalBaja = document.getElementById('modalConfirmarBajaAlumno');
          const txt = document.getElementById('mensajeConfirmarBaja');
          const btnSubmit = document.getElementById('btnSubmitConfirmarBaja');

          if (txt) txt.innerHTML = `¿Está seguro de que desea dar de baja al alumno «<strong>${escaparHtml(nombre)}</strong>» de este grupo?`;
          if (modalBaja) {
            modalBaja.classList.add('open', 'active');
            modalBaja.setAttribute('aria-hidden', 'false');
          }

          if (btnSubmit) {
            btnSubmit.onclick = () => {
              const formAccion = document.getElementById('formAccion');
              const accionRapida = document.getElementById('accionRapida');
              if (formAccion && accionRapida) {
                accionRapida.value = 'baja_alumno';
                let inp = formAccion.querySelector('input[name="id_asignacion_alumno"]');
                if (!inp) {
                  inp = document.createElement('input');
                  inp.type = 'hidden';
                  inp.name = 'id_asignacion_alumno';
                  formAccion.appendChild(inp);
                }
                inp.value = id;
                formAccion.submit();
              }
            };
          }
        });
      });

      listaInscritos.querySelectorAll('.btn-cambiar-grupo').forEach((btn) => {
        btn.addEventListener('click', () => {
          const id = btn.getAttribute('data-id');
          const nombre = btn.getAttribute('data-nombre');
          const modalCambio = document.getElementById('modalConfirmarCambioGrupo');
          const txt = document.getElementById('mensajeConfirmarCambio');
          const select = document.getElementById('selectNuevoGrupoModal');
          const btnSubmit = document.getElementById('btnSubmitConfirmarCambio');

          if (txt) txt.innerHTML = `Seleccione el nuevo grupo al que desea transferir a «<strong>${escaparHtml(nombre)}</strong>»:`;

          if (select && window.gruposAsignables) {
            select.innerHTML = '<option value="">-- Seleccionar grupo destino --</option>';
            window.gruposAsignables.forEach((g) => {
              if (asignacionActual && parseInt(g.id_grupo, 10) !== parseInt(asignacionActual.id_grupo, 10)) {
                const opt = document.createElement('option');
                opt.value = g.id_grupo;
                opt.textContent = `${g.nombre_level} - ${g.nombre_grupo}`;
                select.appendChild(opt);
              }
            });
          }

          if (modalCambio) {
            modalCambio.classList.add('open', 'active');
            modalCambio.setAttribute('aria-hidden', 'false');
          }

          if (btnSubmit) {
            btnSubmit.onclick = () => {
              const nuevoGrupoVal = select ? select.value : '';
              if (!nuevoGrupoVal) {
                alert('Debe seleccionar un grupo destino.');
                return;
              }
              const formAccion = document.getElementById('formAccion');
              const accionRapida = document.getElementById('accionRapida');
              if (formAccion && accionRapida) {
                accionRapida.value = 'cambiar_grupo_alumno';
                let inpId = formAccion.querySelector('input[name="id_asignacion_alumno"]');
                if (!inpId) {
                  inpId = document.createElement('input');
                  inpId.type = 'hidden';
                  inpId.name = 'id_asignacion_alumno';
                  formAccion.appendChild(inpId);
                }
                inpId.value = id;

                let inpG = formAccion.querySelector('input[name="id_grupo_nuevo"]');
                if (!inpG) {
                  inpG = document.createElement('input');
                  inpG.type = 'hidden';
                  inpG.name = 'id_grupo_nuevo';
                  formAccion.appendChild(inpG);
                }
                inpG.value = nuevoGrupoVal;

                formAccion.submit();
              }
            };
          }
        });
      });
    }

    // Interceptar clic global para botones del modal
    document.addEventListener('click', (e) => {
      // 1. Abrir modal desde la tabla principal
      const btnAlumnos = e.target.closest('.btn-alumnos-grupo');
      if (btnAlumnos) {
        e.preventDefault();
        const id = btnAlumnos.getAttribute('data-id');
        if (id) {
          abrirModal();
          cargarDetallesAsignacion(id);
        }
        return;
      }

      // 2. Cerrar modal con botón de cierre o data-cerrar
      if (e.target.matches('[data-cerrar]') || e.target.closest('[data-cerrar]')) {
        const modalPadre = e.target.closest('#modalAlumnos');
        if (modalPadre) {
          cerrarModal();
        }
      }

      // 3. Cerrar al hacer clic en el backdrop/overlay
      if (e.target === modal) {
        cerrarModal();
      }

      // 4. Modales de baja y cambio
      if (e.target.matches('[data-cerrar-baja]') || e.target.closest('[data-cerrar-baja]')) {
        const mb = document.getElementById('modalConfirmarBajaAlumno');
        if (mb) {
          mb.classList.remove('open', 'active');
          mb.setAttribute('aria-hidden', 'true');
        }
      }

      if (e.target.matches('[data-cerrar-cambio]') || e.target.closest('[data-cerrar-cambio]')) {
        const mc = document.getElementById('modalConfirmarCambioGrupo');
        if (mc) {
          mc.classList.remove('open', 'active');
          mc.setAttribute('aria-hidden', 'true');
        }
      }
    });

    // Cerrar con tecla Escape
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        cerrarModal();
        const mb = document.getElementById('modalConfirmarBajaAlumno');
        if (mb) mb.classList.remove('open', 'active');
        const mc = document.getElementById('modalConfirmarCambioGrupo');
        if (mc) mc.classList.remove('open', 'active');
      }
    });

    // Exportar API pública del modal
    window.AsignacionesModal = {
      abrir: (id) => {
        abrirModal();
        if (id) cargarDetallesAsignacion(id);
      },
      cerrar: cerrarModal,
      recargar: () => {
        if (inpAsignacion && inpAsignacion.value) {
          cargarDetallesAsignacion(inpAsignacion.value);
        }
      },
      mostrarAlerta,
      ocultarAlerta,
      obtenerAsignacion: () => asignacionActual
    };
  }

  // Ejecución segura
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializarModuloModalAlumnos);
  } else {
    inicializarModuloModalAlumnos();
  }
})();
