/**
 * ASISTENCIA QR - Módulo Asignaciones Académicas
 * Archivo: asignaciones-inscripcion-manual.js
 * Responsabilidad: Buscador reactivo por matrícula o correo electrónico, selección múltiple
 *                  persistente con casillas y confirmación AJAX para inscripción manual de alumnos.
 */

(function () {
  'use strict';

  // Referencias del DOM
  const inputBusq = document.getElementById('busqAlumnoManual');
  const tbody = document.getElementById('tbodyAlumnosDisponibles');
  const chkTodos = document.getElementById('chkTodosDisponibles');
  const badgeContador = document.getElementById('contadorSeleccionadosManual');
  const btnInscribir = document.getElementById('btnInscribirManual');

  if (!inputBusq || !tbody || !btnInscribir) return;

  // Estado local del submódulo
  let catalogoDisponibles = [];
  let alumnosVisibles = [];
  let seleccionados = new Set(); // Matrículas seleccionadas
  let asignacionActiva = null;
  let debounceTimer = null;

  function escaparHtml(texto) {
    if (texto === null || texto === undefined) return '';
    return String(texto)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // Sincronizar catálogo al cargarse los datos de una asignación
  document.addEventListener('asignacion:cargada', (e) => {
    asignacionActiva = e.detail.asignacion;
    catalogoDisponibles = e.detail.disponibles || [];
    seleccionados.clear();
    if (inputBusq) inputBusq.value = '';
    filtrarYRenderizar();
  });

  function actualizarContadorYBotones() {
    const total = seleccionados.size;
    if (badgeContador) {
      badgeContador.textContent = `${total} alumno(s) seleccionado(s)`;
      if (total > 0) {
        badgeContador.classList.add('has-selected');
      } else {
        badgeContador.classList.remove('has-selected');
      }
    }
    if (btnInscribir) {
      btnInscribir.disabled = (total === 0);
    }

    // Actualizar estado de casilla "Seleccionar todos"
    if (chkTodos) {
      if (alumnosVisibles.length === 0) {
        chkTodos.checked = false;
        chkTodos.indeterminate = false;
      } else {
        const todosVisiblesSeleccionados = alumnosVisibles.every(a => seleccionados.has(a.matricula));
        const algunoVisibleSeleccionado = alumnosVisibles.some(a => seleccionados.has(a.matricula));
        chkTodos.checked = todosVisiblesSeleccionados;
        chkTodos.indeterminate = (!todosVisiblesSeleccionados && algunoVisibleSeleccionado);
      }
    }
  }

  function filtrarYRenderizar() {
    const termino = inputBusq.value.trim().toLowerCase();

    if (termino === '') {
      alumnosVisibles = [...catalogoDisponibles];
    } else {
      alumnosVisibles = catalogoDisponibles.filter((alu) => {
        const mat = (alu.matricula || '').toLowerCase();
        const nom = (alu.nombre_completo || '').toLowerCase();
        const cor = (alu.correo_institucional || `${mat}@itsjc.edu.mx`).toLowerCase();
        const proc = (alu.grupo_academico || '').toLowerCase();
        return mat.includes(termino) || nom.includes(termino) || cor.includes(termino) || proc.includes(termino);
      });
    }

    renderizarFilas();
  }

  function renderizarFilas() {
    if (alumnosVisibles.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="7" style="padding: 2rem; text-align: center; color: #64748b;">
            ${catalogoDisponibles.length === 0 ? 'No hay alumnos disponibles para inscribir (todos tienen grupo activo).' : 'No se encontraron alumnos coincidentes con la búsqueda.'}
          </td>
        </tr>
      `;
      actualizarContadorYBotones();
      return;
    }

    let html = '';
    alumnosVisibles.forEach((alu) => {
      const mat = alu.matricula;
      const nom = alu.nombre_completo || 'Sin nombre';
      const cor = alu.correo_institucional || `${mat.toLowerCase()}@itsjc.edu.mx`;
      const proc = alu.grupo_academico || 'S/G';
      const tel = alu.telefono || 'Sin teléfono';
      const isChecked = seleccionados.has(mat);

      html += `
        <tr class="${isChecked ? 'selected' : ''}" data-matricula="${escaparHtml(mat)}">
          <td class="td-chk text-center">
            <input type="checkbox" class="chk-alumno-manual" value="${escaparHtml(mat)}" ${isChecked ? 'checked' : ''} aria-label="Seleccionar alumno ${escaparHtml(nom)}">
          </td>
          <td class="td-mat text-center"><strong>${escaparHtml(mat)}</strong></td>
          <td class="td-nom" title="${escaparHtml(nom)}">${escaparHtml(nom)}</td>
          <td class="td-cor" title="${escaparHtml(cor)}">${escaparHtml(cor)}</td>
          <td class="td-grp text-center"><span class="badge-grupo-proc">${escaparHtml(proc)}</span></td>
          <td class="td-tel text-center">${escaparHtml(tel)}</td>
          <td class="td-est text-center">
            <span class="badge-status badge-valido">Disponible</span>
          </td>
        </tr>
      `;
    });

    tbody.innerHTML = html;
    actualizarContadorYBotones();
  }

  // Click en la fila completa para alternar selección
  tbody.addEventListener('click', (e) => {
    if (e.target.matches('input[type="checkbox"]')) {
      return; // El evento change se encargará
    }
    const tr = e.target.closest('tr');
    if (!tr) return;
    const chk = tr.querySelector('.chk-alumno-manual');
    if (chk) {
      chk.checked = !chk.checked;
      chk.dispatchEvent(new Event('change', { bubbles: true }));
    }
  });

  // Evento de búsqueda con debounce de 250 ms
  inputBusq.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      filtrarYRenderizar();
    }, 250);
  });

  // Casilla de seleccionar todos los visibles
  if (chkTodos) {
    chkTodos.addEventListener('change', () => {
      const marcar = chkTodos.checked;
      alumnosVisibles.forEach((alu) => {
        if (marcar) {
          seleccionados.add(alu.matricula);
        } else {
          seleccionados.delete(alu.matricula);
        }
      });
      renderizarFilas();
    });
  }

  // Casillas individuales por fila (delegación de eventos)
  tbody.addEventListener('change', (e) => {
    const chk = e.target.closest('.chk-alumno-manual');
    if (chk) {
      const mat = chk.value;
      if (chk.checked) {
        seleccionados.add(mat);
        chk.closest('tr')?.classList.add('selected');
      } else {
        seleccionados.delete(mat);
        chk.closest('tr')?.classList.remove('selected');
      }
      actualizarContadorYBotones();
    }
  });

  // Envío AJAX de la inscripción manual
  btnInscribir.addEventListener('click', async () => {
    if (seleccionados.size === 0) return;

    if (!asignacionActiva) {
      window.AsignacionesModal?.mostrarAlerta('No hay información de la asignación académica seleccionada.', true);
      return;
    }

    if (!Number.isInteger(Number(asignacionActiva.id_periodo)) || Number(asignacionActiva.id_periodo) <= 0 ||
        !Number.isInteger(Number(asignacionActiva.id_grupo)) || Number(asignacionActiva.id_grupo) <= 0) {
      window.AsignacionesModal?.mostrarAlerta('El periodo o el grupo no son válidos. Vuelva a seleccionar la asignación.', true);
      return;
    }

    const cantidad = seleccionados.size;
    const nombreGrupo = `${asignacionActiva.nombre_level} - ${asignacionActiva.nombre_grupo}`;
    const periodo = asignacionActiva.nombre_periodo;

    const confirma = await window.AsignacionesModal?.confirmarInscripcion(`¿Confirma la inscripción de ${cantidad} alumno(s) en el grupo «${nombreGrupo}» para el periodo «${periodo}»?`);
    if (!confirma) return;

    const csrf = document.getElementById('modalAlumnosCsrf')?.value || '';
    if (!csrf) {
      window.AsignacionesModal?.mostrarAlerta('La sesión de seguridad expiró. Recargue la página e inténtelo de nuevo.', true);
      return;
    }
    const esVistaDocentes = window.location.pathname.includes('/docentes/');
    const urlProcesar = esVistaDocentes ? '../asignaciones/Procesar.php' : 'Procesar.php';

    const formData = new FormData();
    formData.append('accion', 'inscribir_alumnos_manual');
    formData.append('csrf_token', csrf);
    formData.append('formato', 'json');
    formData.append('id_periodo', asignacionActiva.id_periodo);
    formData.append('id_grupo', asignacionActiva.id_grupo);

    Array.from(seleccionados).forEach((mat) => {
      formData.append('matriculas[]', mat);
    });

    btnInscribir.disabled = true;
    btnInscribir.textContent = 'Inscribiendo alumnos...';

    try {
      const resp = await fetch(urlProcesar, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });

      if (!resp.ok) {
        throw new Error('Error en la comunicación con el servidor.');
      }

      const res = await resp.json();
      if (res.exito) {
        if (window.AsignacionesModal) {
          window.AsignacionesModal.mostrarAlerta(`Se ha creado correctamente la inscripción de ${cantidad} alumno(s) en el grupo.`, false);
          window.AsignacionesModal.recargar();
        }
      } else {
        if (window.AsignacionesModal) {
          window.AsignacionesModal.mostrarAlerta(res.mensaje || 'No fue posible completar la inscripción.', true);
        }
      }
    } catch (err) {
      if (window.AsignacionesModal) {
        window.AsignacionesModal.mostrarAlerta(err.message, true);
      }
    } finally {
      btnInscribir.disabled = false;
      btnInscribir.innerHTML = `
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        Inscribir Alumnos Seleccionados
      `;
    }
  });

})();

