/**
 * ASISTENCIA QR - Módulo Asignaciones Académicas
 * Archivo: asignaciones-inscripcion-csv.js
 * Responsabilidad: Descarga de plantilla institucional personalizada, carga de archivo CSV con drag & drop,
 *                  análisis asíncrono con vista previa y confirmación transaccional masiva de alumnos.
 */

(function () {
  'use strict';

  // Referencias del DOM
  const btnDescargar = document.getElementById('btnDescargarPlantillaCsv');
  const btnDescargarXlsx = document.getElementById('btnDescargarPlantillaXlsx');
  const dropzone = document.getElementById('csvDropzone');
  const inputFile = document.getElementById('inputArchivoCsv');
  const btnExaminar = document.getElementById('btnExaminarCsv');
  const nombreArchivoLabel = document.getElementById('csvNombreArchivoSeleccionado');
  const cargando = document.getElementById('csvCargando');
  const vistaPrevia = document.getElementById('csvVistaPreviaContainer');
  const advertenciaEncabezado = document.getElementById('csvAdvertenciaEncabezado');
  const statsGrid = document.getElementById('csvStatsGrid');
  const tbodyPreview = document.getElementById('tbodyVistaPreviaCsv');
  const btnCancelar = document.getElementById('btnCancelarCsv');
  const btnConfirmar = document.getElementById('btnConfirmarCsv');

  if (!btnDescargar || !dropzone || !inputFile) return;

  let asignacionActiva = null;
  let alumnosValidosParaGuardar = [];

  function escaparHtml(texto) {
    if (texto === null || texto === undefined) return '';
    return String(texto)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // Sincronizar asignación actual
  document.addEventListener('asignacion:cargada', (e) => {
    asignacionActiva = e.detail.asignacion;
    limpiarImportador();
  });

  function limpiarImportador() {
    if (inputFile) inputFile.value = '';
    if (nombreArchivoLabel) nombreArchivoLabel.textContent = '';
    if (vistaPrevia) vistaPrevia.style.display = 'none';
    if (cargando) cargando.style.display = 'none';
    if (advertenciaEncabezado) {
      advertenciaEncabezado.style.display = 'none';
      advertenciaEncabezado.textContent = '';
    }
    alumnosValidosParaGuardar = [];
    if (statsGrid) statsGrid.replaceChildren();
    if (tbodyPreview) tbodyPreview.replaceChildren();
    if (btnConfirmar) btnConfirmar.disabled = true;
  }

  document.addEventListener('asignacion:subpestana', limpiarImportador);
  window.addEventListener('pageshow', (evento) => {
    if (evento.persisted) limpiarImportador();
  });

  // 1. Descarga de Plantilla (XLSX oficial por defecto)
  btnDescargar.addEventListener('click', () => {
    if (!asignacionActiva || !asignacionActiva.id_asignacion_docente) {
      window.AsignacionesModal?.mostrarAlerta('Seleccione primero una asignación válida.', true);
      return;
    }
    const esVistaDocentes = window.location.pathname.includes('/docentes/');
    const urlDescarga = esVistaDocentes ? '../asignaciones/Index.php' : 'Index.php';
    window.location.href = `${urlDescarga}?accion=descargar_plantilla_xlsx&id=${encodeURIComponent(asignacionActiva.id_asignacion_docente)}`;
  });

  if (btnDescargarXlsx) {
    btnDescargarXlsx.addEventListener('click', () => {
      if (!asignacionActiva || !asignacionActiva.id_asignacion_docente) {
        window.AsignacionesModal?.mostrarAlerta('Seleccione primero una asignación válida.', true);
        return;
      }
      const esVistaDocentes = window.location.pathname.includes('/docentes/');
      const urlDescarga = esVistaDocentes ? '../asignaciones/Index.php' : 'Index.php';
      window.location.href = `${urlDescarga}?accion=descargar_plantilla_xlsx&id=${encodeURIComponent(asignacionActiva.id_asignacion_docente)}`;
    });
  }

  // 2. Manejo de Drag and Drop y Selección de Archivo
  if (btnExaminar) {
    btnExaminar.addEventListener('click', () => inputFile.click());
  }

  inputFile.addEventListener('change', () => {
    if (inputFile.files && inputFile.files[0]) {
      analizarArchivoCsv(inputFile.files[0]);
    }
  });

  ['dragenter', 'dragover'].forEach((eventName) => {
    dropzone.addEventListener(eventName, (e) => {
      e.preventDefault();
      e.stopPropagation();
      dropzone.classList.add('dragover');
    });
  });

  ['dragleave', 'drop'].forEach((eventName) => {
    dropzone.addEventListener(eventName, (e) => {
      e.preventDefault();
      e.stopPropagation();
      dropzone.classList.remove('dragover');
    });
  });

  dropzone.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    if (dt && dt.files && dt.files[0]) {
      analizarArchivoCsv(dt.files[0]);
    }
  });

  // 3. Envío Asíncrono para Análisis y Validación (Paso 1: Vista Previa)
  async function analizarArchivoCsv(archivo) {
    if (!asignacionActiva) {
      if (window.AsignacionesModal) {
        window.AsignacionesModal.mostrarAlerta('No hay información de la asignación académica seleccionada.', true);
      }
      return;
    }

    if (window.ValidacionQR && window.ValidacionQR.Reglas) {
      const errorArchivo = window.ValidacionQR.Reglas.validarArchivo(archivo, {
        extensiones: ['xlsx', 'csv'],
        maxMB: 2,
      });
      if (errorArchivo) {
        if (inputFile) inputFile.value = '';
        if (window.AsignacionesModal) {
          window.AsignacionesModal.mostrarAlerta(errorArchivo, true);
        }
        return;
      }
    } else {
      const nombreLower = archivo.name.toLowerCase();
      if (!nombreLower.endsWith('.xlsx') && !nombreLower.endsWith('.csv')) {
        window.AsignacionesModal?.mostrarAlerta('El archivo seleccionado debe ser un archivo en formato Excel (.xlsx) o CSV (.csv).', true);
        return;
      }
      if (archivo.size > 2 * 1024 * 1024) {
        window.AsignacionesModal?.mostrarAlerta('El archivo no debe superar 2 MB.', true);
        return;
      }
    }

      if (nombreArchivoLabel) {
        nombreArchivoLabel.textContent = `Archivo: ${archivo.name} (${(archivo.size / 1024).toFixed(1)} KB)`;
      }

      if (cargando) cargando.style.display = 'block';
      if (vistaPrevia) vistaPrevia.style.display = 'none';

      const csrf = document.getElementById('modalAlumnosCsrf')?.value || '';
      const esVistaDocentes = window.location.pathname.includes('/docentes/');
      const urlProcesar = esVistaDocentes ? '../asignaciones/Procesar.php' : 'Procesar.php';

      const formData = new FormData();
      formData.append('accion', 'validar_csv_alumnos');
      formData.append('csrf_token', csrf);
      formData.append('id_asignacion_docente', asignacionActiva.id_asignacion_docente);
      formData.append('archivo_csv', archivo);

      try {
        const resp = await fetch(urlProcesar, {
          method: 'POST',
          body: formData,
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
        });

        if (!resp.ok) {
          throw new Error('Error de comunicación con el servidor.');
        }

        const datos = await resp.json();
        if (!datos.exito && (!datos.alumnos || datos.alumnos.length === 0)) {
          throw new Error(datos.mensaje || 'Error al procesar el archivo CSV.');
        }

        renderizarVistaPrevia(datos);

      } catch (err) {
        if (window.AsignacionesModal) {
          window.AsignacionesModal.mostrarAlerta(err.message, true);
        }
      } finally {
        if (cargando) cargando.style.display = 'none';
      }
    }

    // 4. Renderizar Vista Previa de la Importación
    function renderizarVistaPrevia(resultado) {
      const resumen = resultado.resumen || {};
      const alumnos = resultado.alumnos || [];

      // Guardar matrículas de filas válidas
      alumnosValidosParaGuardar = alumnos.filter(a => a.es_valido).map(a => a.matricula);

      // Advertencia de discrepancia en encabezado
      if (advertenciaEncabezado) {
        if (resultado.advertencia_encabezado) {
          advertenciaEncabezado.textContent = resultado.advertencia_encabezado;
          advertenciaEncabezado.className = 'modal-inline-alert warning show';
          advertenciaEncabezado.style.display = 'block';
        } else {
          advertenciaEncabezado.style.display = 'none';
        }
      }

      // Estadísticas
      if (statsGrid) {
        statsGrid.innerHTML = `
        <div class="csv-stat-chip stat-total">
          <span class="chip-num">${resumen.total_filas || 0}</span>
          Total Filas
        </div>
        <div class="csv-stat-chip stat-validos">
          <span class="chip-num">${resumen.validos || 0}</span>
          Válidos
        </div>
        <div class="csv-stat-chip stat-duplicados">
          <span class="chip-num">${(resumen.duplicados || 0) + (resumen.asignaciones_activas || 0)}</span>
          Ya Asignados
        </div>
        <div class="csv-stat-chip stat-no-encontrados">
          <span class="chip-num">${resumen.no_encontrados || 0}</span>
          No Encontrados
        </div>
        <div class="csv-stat-chip stat-inactivos">
          <span class="chip-num">${(resumen.inactivos || 0) + (resumen.errores || 0)}</span>
          Inactivos / Err
        </div>
        <div class="csv-stat-chip stat-discrepancias">
          <span class="chip-num">${resumen.discrepancias || 0}</span>
          Con Diferencias
        </div>
      `;
      }

      // Tabla de filas analizadas
      if (tbodyPreview) {
        let html = '';
        alumnos.forEach((item) => {
          const filaNum = item.fila;
          const mat = item.matricula;
          const nomCsv = item.nombre_csv || '';
          const nomDb = item.nombre_db || '';
          const proc = item.grupo_proc_db || item.grupo_proc_csv || 'S/G';
          const tel = item.telefono_db || item.telefono_csv || 'Sin tel.';

          let badgeClase = 'badge-error';
          if (item.estado_codigo === 'VALIDO') {
            badgeClase = item.discrepancias && item.discrepancias.length > 0 ? 'badge-diff' : 'badge-valido';
          } else if (item.estado_codigo === 'DUPLICADO') {
            badgeClase = 'badge-duplicado';
          } else if (item.estado_codigo === 'ASIGNACION_ACTIVA') {
            badgeClase = 'badge-activa';
          }

          let nombreVisual = nomDb ? `<strong>${escaparHtml(nomDb)}</strong>` : `<em>${escaparHtml(nomCsv || 'No registrado')}</em>`;
          if (nomCsv && nomDb && nomCsv !== nomDb) {
            nombreVisual += `<div style="font-size:0.75rem;color:#64748b;">CSV: ${escaparHtml(nomCsv)}</div>`;
          }

          let obsVisual = escaparHtml(item.estado_texto);
          if (item.discrepancias && item.discrepancias.length > 0) {
            obsVisual += `<div style="font-size:0.75rem;color:#0369a1;">Nota: Datos difieren de la base institucional.</div>`;
          }

          html += `
          <tr>
            <td style="text-align: center;">${filaNum}</td>
            <td style="text-align: center;"><strong>${escaparHtml(mat)}</strong></td>
            <td style="text-align: left;">${nombreVisual}</td>
            <td style="text-align: center;">${escaparHtml(proc)}</td>
            <td style="text-align: center;">${escaparHtml(tel)}</td>
            <td style="text-align: center;">
              <span class="badge-status ${badgeClase}">
                ${obsVisual}
              </span>
            </td>
          </tr>
        `;
        });
        tbodyPreview.innerHTML = html;
      }

      // Habilitar botón de confirmación si hay alumnos válidos
      if (btnConfirmar) {
        const validosCount = alumnosValidosParaGuardar.length;
        btnConfirmar.disabled = (validosCount === 0);
        btnConfirmar.textContent = `Confirmar Inscripción de ${validosCount} Alumno(s) Válido(s)`;
      }

      if (vistaPrevia) vistaPrevia.style.display = 'block';
    }

    // 5. Cancelar Importación
    if (btnCancelar) {
      btnCancelar.addEventListener('click', () => {
        limpiarImportador();
      });
    }

    // 6. Confirmación de Inscripción Masiva (Paso 2: Guardar en MySQL)
    if (btnConfirmar) {
      btnConfirmar.addEventListener('click', async () => {
        if (alumnosValidosParaGuardar.length === 0) return;

        if (!asignacionActiva) {
          window.AsignacionesModal?.mostrarAlerta('No hay asignación activa disponible.', true);
          return;
        }

        const cantidad = alumnosValidosParaGuardar.length;
        const grupo = `${asignacionActiva.nombre_level} - ${asignacionActiva.nombre_grupo}`;
        const confirma = await window.AsignacionesModal?.confirmarInscripcion(`¿Confirma el registro definitivo de ${cantidad} alumno(s) válidos en «${grupo}»?`);
        if (!confirma) return;

        if (!Number.isInteger(Number(asignacionActiva.id_periodo)) || Number(asignacionActiva.id_periodo) <= 0 ||
            !Number.isInteger(Number(asignacionActiva.id_grupo)) || Number(asignacionActiva.id_grupo) <= 0) {
          window.AsignacionesModal?.mostrarAlerta('El periodo o el grupo no son válidos. Vuelva a seleccionar la asignación.', true);
          return;
        }

        btnConfirmar.disabled = true;
        btnConfirmar.textContent = 'Guardando inscripciones en base de datos...';

        const csrf = document.getElementById('modalAlumnosCsrf')?.value || '';
        if (!csrf) {
          window.AsignacionesModal?.mostrarAlerta('La sesión de seguridad expiró. Recargue la página e inténtelo de nuevo.', true);
          btnConfirmar.disabled = false;
          return;
        }
        const esVistaDocentes = window.location.pathname.includes('/docentes/');
        const urlProcesar = esVistaDocentes ? '../asignaciones/Procesar.php' : 'Procesar.php';

        const formData = new FormData();
        formData.append('accion', 'inscribir_alumnos_csv');
        formData.append('csrf_token', csrf);
        formData.append('formato', 'json');
        formData.append('id_periodo', asignacionActiva.id_periodo);
        formData.append('id_grupo', asignacionActiva.id_grupo);

        alumnosValidosParaGuardar.forEach((mat) => {
          formData.append('matriculas[]', mat);
        });

        try {
          const resp = await fetch(urlProcesar, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
          });

          if (!resp.ok) {
            throw new Error('Error al registrar las inscripciones en el servidor.');
          }

          const res = await resp.json();
          if (res.exito) {
            if (window.AsignacionesModal) {
              window.AsignacionesModal.mostrarAlerta(`Se ha creado correctamente la inscripción de ${cantidad} alumno(s) en el grupo.`, false);
              limpiarImportador();
              window.AsignacionesModal.recargar();
            }
          } else {
            if (window.AsignacionesModal) {
              window.AsignacionesModal.mostrarAlerta(res.mensaje || 'Error al completar la inscripción.', true);
            }
          }
        } catch (err) {
          if (window.AsignacionesModal) {
            window.AsignacionesModal.mostrarAlerta(err.message, true);
          }
        } finally {
          btnConfirmar.disabled = false;
          btnConfirmar.textContent = `Confirmar Inscripción de ${alumnosValidosParaGuardar.length} Alumno(s) Válido(s)`;
        }
      });
    }

  }) ();

