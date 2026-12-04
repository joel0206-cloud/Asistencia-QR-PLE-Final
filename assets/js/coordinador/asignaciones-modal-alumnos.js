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
    let alertBox = document.getElementById('alertModalAlumnos');
    const confirmacion = document.getElementById('modalConfirmarInscripcion');
    const inpPeriodo = document.getElementById('modalAlumnosIdPeriodo');
    const inpGrupo = document.getElementById('modalAlumnosIdGrupo');
    const inpAsignacion = document.getElementById('modalAlumnosIdAsignacion');

    const tabBtnManual = document.getElementById('tabBtnManual');
    const tabBtnCsv = document.getElementById('tabBtnCsv');
    const panelManual = document.getElementById('panelInscripcionManual');
    const panelCsv = document.getElementById('panelInscripcionCsv');

    let asignacionActual = null;
    let tooltipAccion = null;

    function escaparHtml(texto) {
      if (texto === null || texto === undefined) return '';
      return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    }

    function ocultarTooltipAccion() {
      tooltipAccion?.remove();
      tooltipAccion = null;
    }

    function mostrarTooltipAccion(boton) {
      ocultarTooltipAccion();
      tooltipAccion = document.createElement('div');
      tooltipAccion.className = 'alumno-action-tooltip';
      tooltipAccion.setAttribute('aria-hidden', 'true');
      tooltipAccion.textContent = boton.dataset.tooltip || '';
      document.body.appendChild(tooltipAccion);

      const rect = boton.getBoundingClientRect();
      const ancho = tooltipAccion.offsetWidth;
      const alto = tooltipAccion.offsetHeight;
      tooltipAccion.style.left = `${Math.max(8, Math.min(rect.left + rect.width / 2 - ancho / 2, window.innerWidth - ancho - 8))}px`;
      tooltipAccion.style.top = `${rect.top >= alto + 8 ? rect.top - alto - 6 : rect.bottom + 6}px`;
    }

    function mostrarAlerta(mensaje, esError = true) {
      if (!alertBox) {
        alertBox = document.createElement('div');
        alertBox.id = 'alertModalAlumnos';
        alertBox.setAttribute('role', 'alert');
        alertBox.tabIndex = -1;
        modal.querySelector('.modal-alumnos-body')?.prepend(alertBox);
      }
      alertBox.replaceChildren();
      const cuerpo = document.createElement('span');
      cuerpo.className = 'modal-inline-alert-body';
      cuerpo.textContent = mensaje;
      const cerrar = document.createElement('button');
      cerrar.type = 'button';
      cerrar.className = 'modal-inline-alert-close';
      cerrar.setAttribute('data-dismiss-alert', '');
      cerrar.setAttribute('aria-label', 'Cerrar mensaje');
      cerrar.textContent = '×';
      cerrar.addEventListener('click', ocultarAlerta);
      alertBox.append(cuerpo, cerrar);
      alertBox.className = 'modal-inline-alert show ' + (esError ? 'danger' : 'success');
      alertBox.hidden = false;
      alertBox.focus();
    }

    function ocultarAlerta() {
      if (!alertBox) return;
      alertBox.remove();
      alertBox = null;
    }

    function confirmarInscripcion(mensaje) {
      if (!confirmacion) {
        mostrarAlerta('No se pudo abrir la confirmación. Vuelva a intentarlo.', true);
        return Promise.resolve(false);
      }
      const pregunta = document.getElementById('mensajeConfirmarInscripcion');
      const aceptar = document.getElementById('btnConfirmarInscripcion');
      const focoAnterior = document.activeElement;
      if (pregunta) pregunta.textContent = mensaje;
      confirmacion.classList.add('open', 'active');
      confirmacion.setAttribute('aria-hidden', 'false');
      confirmacion.querySelector('[data-cancelar-inscripcion]')?.focus();
      modal.setAttribute('aria-hidden', 'true');
      return new Promise((resolve) => {
        function terminar(confirmado) {
          confirmacion.classList.remove('open', 'active');
          confirmacion.setAttribute('aria-hidden', 'true');
          modal.setAttribute('aria-hidden', 'false');
          confirmacion.removeEventListener('click', alClic);
          document.removeEventListener('keydown', alTeclado, true);
          focoAnterior?.focus?.();
          resolve(confirmado);
        }
        function alClic(evento) {
          if (evento.target === confirmacion || evento.target.closest('[data-cancelar-inscripcion]')) terminar(false);
          else if (evento.target === aceptar || evento.target.closest('#btnConfirmarInscripcion')) terminar(true);
        }
        function alTeclado(evento) {
          if (evento.key === 'Escape') {
            evento.stopImmediatePropagation();
            terminar(false);
          } else if (evento.key === 'Tab') {
            const botones = [...confirmacion.querySelectorAll('button:not([disabled])')];
            if (!botones.length) return;
            if (evento.shiftKey && document.activeElement === botones[0]) {
              evento.preventDefault();
              botones[botones.length - 1].focus();
            } else if (!evento.shiftKey && document.activeElement === botones[botones.length - 1]) {
              evento.preventDefault();
              botones[0].focus();
            }
          }
        }
        confirmacion.addEventListener('click', alClic);
        document.addEventListener('keydown', alTeclado, true);
      });
    }

    // Funciones de control de apertura y cierre
    function abrirModal() {
      modal.classList.add('open', 'active');
      modal.setAttribute('aria-hidden', 'false');
      activarSubPestana('manual');
    }

    function cerrarModal() {
      ocultarAlerta();
      ocultarTooltipAccion();
      modal.classList.remove('open', 'active');
      modal.setAttribute('aria-hidden', 'true');
    }

    // Navegación entre sub-pestañas
    function activarSubPestana(tipo) {
      ocultarAlerta();
      document.dispatchEvent(new CustomEvent('asignacion:subpestana'));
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
    async function cargarDetallesAsignacion(idAsignacion, conservarAlerta = false) {
      if (!conservarAlerta) ocultarAlerta();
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
        const fila = document.querySelector(`tr[data-id-asignacion="${CSS.escape(String(idAsignacion))}"]`);
        const contadorFila = fila?.querySelector('.alumnos-count-text');
        if (contadorFila) contadorFila.textContent = `${totalInscritos} inscritos`;
        const contadorGlobal = document.getElementById('statAlumnosInscritos');
        if (contadorGlobal && datos.estadisticas) {
          contadorGlobal.textContent = Number(datos.estadisticas.alumnos || 0).toLocaleString('es-MX');
        }
        // Actualizar cabecera superior del modal con el grupo y total de inscritos
        const headerGrupo = document.getElementById('headerGrupoNombreModal');
        const headerTotal = document.getElementById('headerTotalInscritosModal');
        if (headerGrupo) {
          headerGrupo.textContent = `${asignacionActual.nombre_level} — ${asignacionActual.nombre_grupo}`;
          headerGrupo.hidden = false;
        }
        if (headerTotal) {
          headerTotal.textContent = `${totalInscritos} alumno(s) inscrito(s)`;
          headerTotal.hidden = false;
        }
        if (resumenBox) {
          resumenBox.innerHTML = `
            <div>
              <span>Periodo: <strong>${escaparHtml(asignacionActual.nombre_periodo)}</strong> | Docente: <strong>${escaparHtml(asignacionActual.docente_nombre)}</strong></span>
            </div>
          `;
        }

        // Renderizar lista de alumnos actualmente inscritos con paginación
        listaInscritosCache = datos.inscritos || [];
        paginaInscritos = 1;
        renderizarInscritos();

        // Disparar evento personalizado para sincronizar los submódulos (Manual y CSV)
        document.dispatchEvent(new CustomEvent('asignacion:cargada', {
          detail: {
            asignacion: asignacionActual,
            inscritos: datos.inscritos || [],
            disponibles: datos.disponibles || [],
            carreras: datos.carreras || []
          }
        }));

      } catch (err) {
        if (resumenBox) {
          resumenBox.innerHTML = `<span style="color:#dc2626;font-weight:600;">${escaparHtml(err.message)}</span>`;
        }
        mostrarAlerta(err.message, true);
      }
    }

    let listaInscritosCache = [];
    let paginaInscritos = 1;
    const porPaginaInscritos = 5;

    function generarHtmlPaginacionCapsula(paginaActual, totalPaginas) {
      if (totalPaginas <= 1) return '';

      let html = '<nav class="paginacion-tabla" aria-label="Navegación de páginas">';
      html += '<div class="paginacion-capsula">';

      // Botón Anterior
      if (paginaActual > 1) {
        html += `<button type="button" class="pag-btn pag-btn-prev" data-pagina="${paginaActual - 1}" aria-label="Página anterior">`;
        html += '<span class="pag-flecha">&lt;</span> <span class="pag-texto">Anterior</span>';
        html += '</button>';
      } else {
        html += '<span class="pag-btn pag-btn-prev disabled" aria-disabled="true">';
        html += '<span class="pag-flecha">&lt;</span> <span class="pag-texto">Anterior</span>';
        html += '</span>';
      }

      // Lista de números de página con elipsis institucional
      html += '<div class="pag-numeros-lista">';
      const delta = 1;
      const paginas = [];
      if (totalPaginas <= 7) {
        for (let i = 1; i <= totalPaginas; i++) paginas.push(i);
      } else {
        paginas.push(1);
        let inicio = Math.max(2, paginaActual - delta);
        let fin = Math.min(totalPaginas - 1, paginaActual + delta);
        if (paginaActual <= 3) {
          inicio = 2;
          fin = Math.min(4 + delta, totalPaginas - 1);
        } else if (paginaActual >= totalPaginas - 2) {
          inicio = Math.max(2, totalPaginas - 3 - delta);
          fin = totalPaginas - 1;
        }
        if (inicio > 2) paginas.push('...');
        for (let i = inicio; i <= fin; i++) paginas.push(i);
        if (fin < totalPaginas - 1) paginas.push('...');
        paginas.push(totalPaginas);
      }

      paginas.forEach((p) => {
        if (p === '...') {
          html += '<span class="pag-elipsis" aria-hidden="true">&hellip;</span>';
        } else if (Number(p) === paginaActual) {
          html += `<span class="pag-btn pag-numero activo" aria-current="page">${p}</span>`;
        } else {
          html += `<button type="button" class="pag-btn pag-numero" data-pagina="${p}" aria-label="Ir a página ${p}">${p}</button>`;
        }
      });
      html += '</div>';

      // Botón Siguiente
      if (paginaActual < totalPaginas) {
        html += `<button type="button" class="pag-btn pag-btn-next" data-pagina="${paginaActual + 1}" aria-label="Página siguiente">`;
        html += '<span class="pag-texto">Siguiente</span> <span class="pag-flecha">&gt;</span>';
        html += '</button>';
      } else {
        html += '<span class="pag-btn pag-btn-next disabled" aria-disabled="true">';
        html += '<span class="pag-texto">Siguiente</span> <span class="pag-flecha">&gt;</span>';
        html += '</span>';
      }

      html += '</div></nav>';
      return html;
    }

    function obtenerSiglaCarrera(nombreCarrera) {
      if (!nombreCarrera) return 'S/C';
      const c = String(nombreCarrera)
        .toUpperCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .trim();

      if (c.includes('SISTEMAS') || c === 'ISC') return 'ISC';
      if (c.includes('GESTION') || c === 'IGE' || c === 'IGEM') return 'IGE';
      if (c.includes('VETERINARIA') || c.includes('ZOOTECNIA') || c === 'LMVZ') return 'LMVZ';
      if (c.includes('FORESTAL') || c === 'IGFO' || c === 'IGF') return 'IGFO';
      if (c.includes('AGRONOM') || c === 'IAGRO' || c === 'IAGR') return 'IAGRO';
      return c.slice(0, 5);
    }

    function renderizarInscritos() {
      if (!listaInscritos) return;
      ocultarTooltipAccion();

      const total = listaInscritosCache.length;
      if (total === 0) {
        listaInscritos.innerHTML = `
          <div class="alumnos-empty-state">
            No hay alumnos inscritos en este grupo actualmente.
          </div>
        `;
        return;
      }

      const totalPaginas = Math.ceil(total / porPaginaInscritos);
      if (paginaInscritos > totalPaginas) paginaInscritos = totalPaginas;
      if (paginaInscritos < 1) paginaInscritos = 1;

      const inicio = (paginaInscritos - 1) * porPaginaInscritos;
      const fin = inicio + porPaginaInscritos;
      const paginaItems = listaInscritosCache.slice(inicio, fin);

      let html = `
        <div class="table-responsive-modal">
          <table class="tabla-alumnos-disponibles tabla-alumnos-inscritos" id="tablaAlumnosInscritos">
            <colgroup>
              <col class="col-mat" style="width: 125px;">
              <col class="col-nom" style="width: 240px;">
              <col class="col-cor" style="width: 240px;">
              <col class="col-car" style="width: 100px;">
              <col class="col-grp" style="width: 100px;">
              <col class="col-tel" style="width: 130px;">
              <col class="col-acc" style="width: 140px;">
            </colgroup>
            <thead>
              <tr>
                <th class="th-mat text-center">Matrícula</th>
                <th class="th-nom">Nombre completo</th>
                <th class="th-cor">Correo institucional</th>
                <th class="th-car text-center">Carrera</th>
                <th class="th-grp text-center">Grupo</th>
                <th class="th-tel text-center">Teléfono</th>
                <th class="th-acc text-center">Acciones</th>
              </tr>
            </thead>
            <tbody>
      `;

      paginaItems.forEach((alu) => {
        const nom = escaparHtml(alu.nombre_completo || alu.nombre || 'Sin nombre');
        const mat = escaparHtml(String(alu.matricula || ''));
        const correo = escaparHtml(alu.correo_institucional || (mat ? `${mat.toLowerCase()}@itsjc.edu.mx` : 'Sin correo'));
        const grupoProc = escaparHtml(alu.grupo_academico || 'S/G');
        const tel = escaparHtml(alu.telefono || 'Sin tel.');
        const siglaCar = escaparHtml(alu.sigla_carrera || obtenerSiglaCarrera(alu.nombre_carrera));
        const nombreCar = escaparHtml(alu.nombre_carrera || 'Sin carrera');

        html += `
          <tr data-matricula="${mat}">
            <td class="td-mat text-center"><strong>${mat}</strong></td>
            <td class="td-nom" title="${nom}">${nom}</td>
            <td class="td-cor" title="${correo}">${correo}</td>
            <td class="td-car text-center">
              <span class="badge-grupo-proc badge-carrera-sigla" title="${nombreCar}">${siglaCar}</span>
            </td>
            <td class="td-grp text-center"><span class="badge-grupo-proc">${grupoProc}</span></td>
            <td class="td-tel text-center">${tel}</td>
            <td class="td-acc text-center">
              <div class="alumno-table-actions">
                <button type="button" class="btn-action-sm btn-cambiar-grupo"
                        data-id="${alu.id_asignacion_alumno}"
                        data-nombre="${nom}"
                        data-tooltip="Reasignar"
                        aria-label="Reasignar el grupo de ${nom}">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16l-3-3"/><path d="M20 17H4l3 3"/></svg>
                </button>
                <button type="button" class="btn-action-sm btn-baja-alumno"
                        data-id="${alu.id_asignacion_alumno}"
                        data-nombre="${nom}"
                        data-tooltip="Desactivar"
                        aria-label="Desactivar la inscripción de ${nom} en este grupo">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12h8"/></svg>
                </button>
              </div>
            </td>
          </tr>
        `;
      });

      html += `
            </tbody>
          </table>
        </div>
      `;

      // Agregar paginación condicional para inscritos
      if (totalPaginas > 1) {
        html += `<div class="modal-paginacion-wrap">${generarHtmlPaginacionCapsula(paginaInscritos, totalPaginas)}</div>`;
      }

      listaInscritos.innerHTML = html;

      // Vincular navegación de paginación
      listaInscritos.querySelectorAll('.pag-btn[data-pagina]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
          e.preventDefault();
          const p = parseInt(btn.getAttribute('data-pagina'), 10);
          if (!isNaN(p) && p !== paginaInscritos) {
            paginaInscritos = p;
            renderizarInscritos();
          }
        });
      });

      // Vincular botones de desactivación y cambio de grupo
      vincularBotonesAccionInscritos();
    }

    function vincularBotonesAccionInscritos() {
      listaInscritos.querySelectorAll('.btn-action-sm').forEach((btn) => {
        btn.addEventListener('pointerenter', () => mostrarTooltipAccion(btn));
        btn.addEventListener('pointerleave', ocultarTooltipAccion);
        btn.addEventListener('focus', () => mostrarTooltipAccion(btn));
        btn.addEventListener('blur', ocultarTooltipAccion);
      });

      listaInscritos.querySelectorAll('.btn-baja-alumno').forEach((btn) => {
        btn.addEventListener('click', () => {
          const id = btn.getAttribute('data-id');
          const nombre = btn.getAttribute('data-nombre');
          const modalBaja = document.getElementById('modalConfirmarBajaAlumno');
          const txt = document.getElementById('mensajeConfirmarBaja');
          const btnSubmit = document.getElementById('btnSubmitConfirmarBaja');

          if (txt) txt.innerHTML = `¿Desea desactivar la inscripción de «<strong>${escaparHtml(nombre)}</strong>» en este grupo?`;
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
                select?.focus();
                select?.reportValidity();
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
        if (confirmacion?.classList.contains('open')) return;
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
          cargarDetallesAsignacion(inpAsignacion.value, true);
        }
      },
      mostrarAlerta,
      ocultarAlerta,
      confirmarInscripcion,
      obtenerAsignacion: () => asignacionActual
    };

    window.addEventListener('pageshow', (evento) => {
      if (evento.persisted) ocultarAlerta();
    });
    window.addEventListener('scroll', ocultarTooltipAccion, true);
    window.addEventListener('resize', ocultarTooltipAccion);
  }

  // Ejecución segura
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializarModuloModalAlumnos);
  } else {
    inicializarModuloModalAlumnos();
  }
})();
