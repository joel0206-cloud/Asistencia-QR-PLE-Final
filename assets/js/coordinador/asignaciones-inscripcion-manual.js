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
  const selectCarrera = document.getElementById('filtroCarreraManual');
  const selectSemestre = document.getElementById('filtroSemestreManual');
  const selectGrupo = document.getElementById('filtroGrupoAcademicoManual');
  const tbody = document.getElementById('tbodyAlumnosDisponibles');
  const chkTodos = document.getElementById('chkTodosDisponibles');
  const badgeContador = document.getElementById('contadorSeleccionadosManual');
  const btnInscribir = document.getElementById('btnInscribirManual');
  const paginacionContenedor = document.getElementById('paginacionAlumnosDisponibles');

  if (!inputBusq || !tbody || !btnInscribir) return;

  // Estado local del submódulo
  let catalogoDisponibles = [];
  let alumnosVisibles = [];
  let seleccionados = new Set(); // Matrículas seleccionadas
  let asignacionActiva = null;
  let debounceTimer = null;
  let paginaActual = 1;
  const porPagina = 5;

  /**
   * Retorna la sigla abreviada institucional para una carrera dada.
   * Ej: Ingeniería en Sistemas Computacionales -> ISC
   */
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

    // Sigla genérica por palabras principales
    const omitir = ['EN', 'DE', 'DEL', 'Y', 'LA', 'LAS', 'EL', 'LOS', 'LICENCIATURA', 'INGENIERIA'];
    const palabras = c.split(/\s+/).filter(p => !omitir.includes(p));
    if (palabras.length > 0) {
      const sig = palabras.map(p => p[0]).join('');
      if (sig.length >= 2 && sig.length <= 5) return sig;
    }
    return c.slice(0, 5);
  }

  function escaparHtml(texto) {
    if (texto === null || texto === undefined) return '';
    return String(texto)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function generarHtmlPaginacionCapsula(pagina, totalPaginas) {
    if (totalPaginas <= 1) return '';

    let html = '<nav class="paginacion-tabla" aria-label="Navegación de páginas disponibles">';
    html += '<div class="paginacion-capsula">';

    // Botón Anterior
    if (pagina > 1) {
      html += `<button type="button" class="pag-btn pag-btn-prev" data-pagina="${pagina - 1}" aria-label="Página anterior">`;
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
      let inicio = Math.max(2, pagina - delta);
      let fin = Math.min(totalPaginas - 1, pagina + delta);
      if (pagina <= 3) {
        inicio = 2;
        fin = Math.min(4 + delta, totalPaginas - 1);
      } else if (pagina >= totalPaginas - 2) {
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
      } else if (Number(p) === pagina) {
        html += `<span class="pag-btn pag-numero activo" aria-current="page">${p}</span>`;
      } else {
        html += `<button type="button" class="pag-btn pag-numero" data-pagina="${p}" aria-label="Ir a página ${p}">${p}</button>`;
      }
    });
    html += '</div>';

    // Botón Siguiente
    if (pagina < totalPaginas) {
      html += `<button type="button" class="pag-btn pag-btn-next" data-pagina="${pagina + 1}" aria-label="Página siguiente">`;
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

  function actualizarOpcionesGrupoAcademico() {
    if (!selectGrupo) return;
    const carreraFiltro = selectCarrera ? selectCarrera.value.trim() : '';
    const semestreFiltro = selectSemestre ? selectSemestre.value.trim() : '';
    const valorPrevio = selectGrupo.value.trim();

    const gruposSet = new Set();
    catalogoDisponibles.forEach((alu) => {
      const sigAlu = String(alu.sigla_carrera || obtenerSiglaCarrera(alu.nombre_carrera) || '');
      if (carreraFiltro !== '' && sigAlu !== carreraFiltro) return;
      if (semestreFiltro !== '' && String(alu.semestre_actual || '') !== semestreFiltro) return;
      const grp = String(alu.grupo_academico || '').trim();
      if (grp !== '') gruposSet.add(grp);
    });

    const gruposOrdenados = Array.from(gruposSet).sort((a, b) => a.localeCompare(b, 'es', { numeric: true }));
    selectGrupo.innerHTML = '<option value="">Todos los grupos</option>';
    gruposOrdenados.forEach((grp) => {
      const opt = document.createElement('option');
      opt.value = grp;
      opt.textContent = grp;
      selectGrupo.appendChild(opt);
    });
    selectGrupo.value = gruposSet.has(valorPrevio) ? valorPrevio : '';
  }

  // Sincronizar catálogo al cargarse los datos de una asignación
  document.addEventListener('asignacion:cargada', (e) => {
    asignacionActiva = e.detail.asignacion;
    catalogoDisponibles = e.detail.disponibles || [];
    seleccionados.clear();
    paginaActual = 1;
    if (selectCarrera) selectCarrera.value = '';
    if (selectSemestre) selectSemestre.value = '';
    if (selectGrupo) selectGrupo.value = '';
    actualizarOpcionesGrupoAcademico();
    if (inputBusq) inputBusq.value = '';
    if (selectCarrera) {
      selectCarrera.value = '';
      // Sincronizar dinámicamente las carreras activas si se reciben del backend
      if (Array.isArray(e.detail.carreras) && e.detail.carreras.length > 0) {
        const valoresExistentes = new Set(Array.from(selectCarrera.options).map(o => o.value));
        e.detail.carreras.forEach((car) => {
          const sigla = car.sigla || obtenerSiglaCarrera(car.nombre);
          if (sigla && !valoresExistentes.has(sigla)) {
            const opt = document.createElement('option');
            opt.value = sigla;
            opt.textContent = sigla;
            opt.title = car.nombre || sigla;
            selectCarrera.appendChild(opt);
            valoresExistentes.add(sigla);
          }
        });
      }
    }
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

  /**
   * Detecta si un texto contiene el nombre o sigla de alguna carrera institucional.
   */
  function detectarCarreraEnTexto(texto) {
    if (!texto) return null;
    const t = String(texto).toUpperCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();
    if (['ISC', 'SISTEMAS', 'COMPUTACIONALES'].some(k => t === k || t.includes(k))) return 'ISC';
    if (['IGE', 'IGEM', 'GESTION', 'EMPRESARIAL'].some(k => t === k || t.includes(k))) return 'IGE';
    if (['LMVZ', 'VETERINARIA', 'ZOOTECNIA'].some(k => t === k || t.includes(k))) return 'LMVZ';
    if (['IGFO', 'IGF', 'FORESTAL'].some(k => t === k || t.includes(k))) return 'IGFO';
    if (['IAGRO', 'IAGR', 'AGRONOMIA', 'AGRONOMA', 'AGRONOMO'].some(k => t === k || t.includes(k))) return 'IAGRO';
    return null;
  }

  function filtrarYRenderizar() {
    const termino = inputBusq ? inputBusq.value.trim().toLowerCase() : '';
    const carreraFiltro = selectCarrera ? selectCarrera.value.trim() : '';
    const semestreFiltro = selectSemestre ? selectSemestre.value.trim() : '';
    const grupoFiltro = selectGrupo ? selectGrupo.value.trim() : '';

    alumnosVisibles = catalogoDisponibles.filter((alu) => {
      const sigAlu = String(alu.sigla_carrera || obtenerSiglaCarrera(alu.nombre_carrera) || '');
      const nomCar = String(alu.nombre_carrera || '').toLowerCase();

      // 1. Filtro por carrera (sigla)
      if (carreraFiltro !== '' && sigAlu !== carreraFiltro) {
        return false;
      }

      // 1b. Filtro por semestre
      if (semestreFiltro !== '' && String(alu.semestre_actual || '') !== semestreFiltro) {
        return false;
      }

      // 1c. Filtro por grupo académico
      if (grupoFiltro !== '' && String(alu.grupo_academico || '').trim() !== grupoFiltro) {
        return false;
      }

      // 2. Filtro por término de texto
      if (termino === '') {
        return true;
      }

      // Si el término escrito fue exactamente la sigla o coincide con la carrera seleccionada
      if (termino.toUpperCase() === sigAlu || (carreraFiltro !== '' && termino.toUpperCase() === carreraFiltro)) {
        return true;
      }

      const mat = String(alu.matricula || '').toLowerCase();
      const nom = String(alu.nombre_completo || '').toLowerCase();
      const cor = String(alu.correo_institucional || (mat ? `${mat}@itsjc.edu.mx` : '')).toLowerCase();
      const proc = String(alu.grupo_academico || '').toLowerCase();
      const sigLow = sigAlu.toLowerCase();
      return mat.includes(termino) || nom.includes(termino) || cor.includes(termino) || proc.includes(termino) || nomCar.includes(termino) || sigLow.includes(termino);
    });

    paginaActual = 1;
    renderizarFilas();
  }

  function renderizarFilas() {
    if (alumnosVisibles.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="8" style="padding: 2rem; text-align: center; color: var(--text-muted, #64748b);">
            ${catalogoDisponibles.length === 0 ? 'No hay alumnos disponibles para inscribir (todos tienen grupo activo).' : 'No se encontraron alumnos coincidentes con los filtros aplicados.'}
          </td>
        </tr>
      `;
      if (paginacionContenedor) paginacionContenedor.innerHTML = '';
      actualizarContadorYBotones();
      return;
    }

    const total = alumnosVisibles.length;
    const totalPaginas = Math.ceil(total / porPagina);
    if (paginaActual > totalPaginas) paginaActual = totalPaginas;
    if (paginaActual < 1) paginaActual = 1;

    const inicio = (paginaActual - 1) * porPagina;
    const fin = inicio + porPagina;
    const paginaItems = alumnosVisibles.slice(inicio, fin);

    let html = '';
    paginaItems.forEach((alu) => {
      const mat = String(alu.matricula || '');
      const nom = String(alu.nombre_completo || 'Sin nombre');
      const cor = String(alu.correo_institucional || (mat ? `${mat.toLowerCase()}@itsjc.edu.mx` : 'Sin correo'));
      const proc = String(alu.grupo_academico || 'S/G');
      const tel = String(alu.telefono || 'Sin teléfono');
      const sigla = alu.sigla_carrera || obtenerSiglaCarrera(alu.nombre_carrera);
      const nombreCar = alu.nombre_carrera || 'Sin carrera';
      const isChecked = seleccionados.has(mat);

      html += `
        <tr class="${isChecked ? 'selected' : ''}" data-matricula="${escaparHtml(mat)}" role="checkbox" aria-checked="${isChecked ? 'true' : 'false'}" tabindex="0">
          <td class="td-chk text-center">
            <input type="checkbox" class="chk-alumno-manual" value="${escaparHtml(mat)}" ${isChecked ? 'checked' : ''} aria-label="Seleccionar alumno ${escaparHtml(nom)}" tabindex="-1">
          </td>
          <td class="td-mat text-center"><strong>${escaparHtml(mat)}</strong></td>
          <td class="td-nom" title="${escaparHtml(nom)}">${escaparHtml(nom)}</td>
          <td class="td-cor" title="${escaparHtml(cor)}">${escaparHtml(cor)}</td>
          <td class="td-car text-center">
            <span class="badge-grupo-proc badge-carrera-sigla" title="${escaparHtml(nombreCar)}">${escaparHtml(sigla)}</span>
          </td>
          <td class="td-grp text-center"><span class="badge-grupo-proc">${escaparHtml(proc)}</span></td>
          <td class="td-tel text-center">${escaparHtml(tel)}</td>
          <td class="td-est text-center">
            <span class="badge-status badge-valido">Disponible</span>
          </td>
        </tr>
      `;
    });

    tbody.innerHTML = html;

    // Renderizar barra de paginación
    if (paginacionContenedor) {
      paginacionContenedor.innerHTML = generarHtmlPaginacionCapsula(paginaActual, totalPaginas);
      paginacionContenedor.querySelectorAll('.pag-btn[data-pagina]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
          e.preventDefault();
          const p = parseInt(btn.getAttribute('data-pagina'), 10);
          if (!isNaN(p) && p !== paginaActual) {
            paginaActual = p;
            renderizarFilas();
          }
        });
      });
    }

    actualizarContadorYBotones();
  }

  // Click en la fila para alternar selección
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

  // Soporte de accesibilidad por teclado (Enter o Espacio para alternar fila)
  tbody.addEventListener('keydown', (e) => {
    if (e.key === ' ' || e.key === 'Enter') {
      const tr = e.target.closest('tr');
      if (tr && e.target !== tr.querySelector('.chk-alumno-manual')) {
        e.preventDefault();
        const chk = tr.querySelector('.chk-alumno-manual');
        if (chk) {
          chk.checked = !chk.checked;
          chk.dispatchEvent(new Event('change', { bubbles: true }));
        }
      }
    }
  });

  // Evento de búsqueda con reseteo instantáneo al vaciar y debounce de 150 ms al escribir
  function procesarCambioBuscador() {
    clearTimeout(debounceTimer);
    const terminoInmediato = inputBusq.value.trim();

    // Si el usuario borró o limpió el texto del buscador, resetear el filtro de carrera a "Todas" inmediatamente
    if (terminoInmediato === '') {
      if (selectCarrera) {
        selectCarrera.selectedIndex = 0;
        selectCarrera.value = '';
      }
      paginaActual = 1;
      filtrarYRenderizar();
      return;
    }

    debounceTimer = setTimeout(() => {
      const termino = inputBusq.value.trim();

      if (termino === '') {
        if (selectCarrera) {
          selectCarrera.selectedIndex = 0;
          selectCarrera.value = '';
        }
      } else {
        const carDetectada = detectarCarreraEnTexto(termino);
        if (carDetectada && selectCarrera && selectCarrera.value !== carDetectada) {
          selectCarrera.value = carDetectada;
        }
      }
      paginaActual = 1;
      filtrarYRenderizar();
    }, 150);
  }

  inputBusq.addEventListener('input', procesarCambioBuscador);

  // Limpieza inmediata al presionar la 'X' nativa de input[type="search"]
  inputBusq.addEventListener('search', () => {
    if (inputBusq.value.trim() === '') {
      if (selectCarrera) {
        selectCarrera.selectedIndex = 0;
        selectCarrera.value = '';
      }
      if (selectSemestre) {
        selectSemestre.selectedIndex = 0;
        selectSemestre.value = '';
      }
      if (selectGrupo) {
        selectGrupo.selectedIndex = 0;
        selectGrupo.value = '';
      }
      actualizarOpcionesGrupoAcademico();
      paginaActual = 1;
      filtrarYRenderizar();
    }
  });

  // Evento de filtrado por carrera institucional (siglas)
  if (selectCarrera) {
    selectCarrera.addEventListener('change', () => {
      // Si el usuario selecciona "Todas las carreras" y en el buscador había una sigla de carrera, limpiarla
      if (selectCarrera.value === '' && inputBusq) {
        const detectada = detectarCarreraEnTexto(inputBusq.value.trim());
        if (detectada) {
          inputBusq.value = '';
        }
      }
      actualizarOpcionesGrupoAcademico();
      paginaActual = 1;
      filtrarYRenderizar();
    });
  }

  // Evento de filtrado por semestre
  if (selectSemestre) {
    selectSemestre.addEventListener('change', () => {
      actualizarOpcionesGrupoAcademico();
      paginaActual = 1;
      filtrarYRenderizar();
    });
  }

  // Evento de filtrado por grupo académico
  if (selectGrupo) {
    selectGrupo.addEventListener('change', () => {
      paginaActual = 1;
      filtrarYRenderizar();
    });
  }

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

  // Casillas individuales por fila/tarjeta (delegación de eventos)
  tbody.addEventListener('change', (e) => {
    const chk = e.target.closest('.chk-alumno-manual');
    if (chk) {
      const mat = chk.value;
      const card = chk.closest('.alumno-item-card--disponible') || chk.closest('tr');
      if (chk.checked) {
        seleccionados.add(mat);
        card?.classList.add('selected');
        card?.setAttribute('aria-checked', 'true');
      } else {
        seleccionados.delete(mat);
        card?.classList.remove('selected');
        card?.setAttribute('aria-checked', 'false');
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

