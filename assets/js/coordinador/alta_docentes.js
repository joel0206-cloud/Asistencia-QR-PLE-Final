/**
 * Alta y Gestión de Docentes - Interacción, Pestañas, Filtros y Modal
 * ASISTENCIA QR
 */

document.addEventListener('DOMContentLoaded', () => {
  /* ==========================================================================
     1. Pestañas de Nivel Superior: 4 Opciones de Gestión Docente
     ========================================================================== */
  const navTabDirectorio = document.getElementById('navTabDirectorio');
  const navTabIndividual = document.getElementById('navTabIndividual');
  const navTabMasivo = document.getElementById('navTabMasivo');
  const navTabAsignaciones = document.getElementById('navTabAsignaciones');

  const panelIndividual = document.getElementById('panelIndividual');
  const panelMasivo = document.getElementById('panelMasivo');
  const seccionDirectorio = document.getElementById('seccionDirectorioDocentes');
  const seccionAsignaciones = document.getElementById('seccionAsignacionesDocentes');
  const breadcrumbCurrent = document.getElementById('breadcrumbCurrent');

  const activarOpcionDocente = (opcion) => {
    // Resetear estados
    [navTabDirectorio, navTabIndividual, navTabMasivo, navTabAsignaciones].forEach(tab => {
      if (tab) {
        tab.classList.remove('active');
        tab.setAttribute('aria-selected', 'false');
      }
    });

    if (panelIndividual) panelIndividual.style.display = 'none';
    if (panelMasivo) panelMasivo.style.display = 'none';
    if (seccionDirectorio) seccionDirectorio.style.display = 'none';
    if (seccionAsignaciones) seccionAsignaciones.style.display = 'none';

    if (opcion === 'individual' || opcion === 'registro') {
      if (navTabIndividual) {
        navTabIndividual.classList.add('active');
        navTabIndividual.setAttribute('aria-selected', 'true');
      }
      if (panelIndividual) panelIndividual.style.display = '';
      if (breadcrumbCurrent) breadcrumbCurrent.textContent = 'Registrar Docente';
      try { history.replaceState(null, '', '#individual'); } catch (e) {}
    } else if (opcion === 'masivo' || opcion === 'importar') {
      if (navTabMasivo) {
        navTabMasivo.classList.add('active');
        navTabMasivo.setAttribute('aria-selected', 'true');
      }
      if (panelMasivo) panelMasivo.style.display = '';
      if (breadcrumbCurrent) breadcrumbCurrent.textContent = 'Importar Docentes';
      try { history.replaceState(null, '', '#masivo'); } catch (e) {}
    } else if (opcion === 'asignaciones') {
      if (navTabAsignaciones) {
        navTabAsignaciones.classList.add('active');
        navTabAsignaciones.setAttribute('aria-selected', 'true');
      }
      if (seccionAsignaciones) seccionAsignaciones.style.display = '';
      if (breadcrumbCurrent) breadcrumbCurrent.textContent = 'Asignaciones Académicas';
      try { history.replaceState(null, '', '#asignaciones'); } catch (e) {}
    } else {
      // Opción predeterminada: Directorio (Filtrar y Descargar Información)
      if (navTabDirectorio) {
        navTabDirectorio.classList.add('active');
        navTabDirectorio.setAttribute('aria-selected', 'true');
      }
      if (seccionDirectorio) seccionDirectorio.style.display = '';
      if (breadcrumbCurrent) breadcrumbCurrent.textContent = 'Directorio y Gestión';
      try { history.replaceState(null, '', '#listado'); } catch (e) {}
    }
  };

  if (navTabDirectorio) {
    navTabDirectorio.addEventListener('click', () => activarOpcionDocente('directorio'));
  }
  if (navTabIndividual) {
    navTabIndividual.addEventListener('click', () => activarOpcionDocente('individual'));
  }
  if (navTabMasivo) {
    navTabMasivo.addEventListener('click', () => activarOpcionDocente('masivo'));
  }
  if (navTabAsignaciones) {
    navTabAsignaciones.addEventListener('click', () => activarOpcionDocente('asignaciones'));
  }

  // Detección automática por URL hash o resultados activos de importación/mensajes
  const sincronizarPestanaDesdeUrl = () => {
    const currentHash = window.location.hash.toLowerCase();
    const urlParams = new URLSearchParams(window.location.search);
    const paramTab = urlParams.get('tab');

    if (currentHash === '#asignaciones' || paramTab === 'asignaciones') {
      activarOpcionDocente('asignaciones');
    } else if (currentHash === '#masivo' || (panelMasivo && panelMasivo.querySelector('.ad-alert, .ad-import-stats'))) {
      activarOpcionDocente('masivo');
    } else if (currentHash === '#individual' || (panelIndividual && panelIndividual.querySelector('.ad-alert-success, .ad-alert-error'))) {
      activarOpcionDocente('individual');
    } else {
      activarOpcionDocente('directorio');
    }
  };

  sincronizarPestanaDesdeUrl();
  window.addEventListener('hashchange', sincronizarPestanaDesdeUrl);

  /* ==========================================================================
     3. Buscador y Filtros en Tiempo Real en el Directorio Docente
     ========================================================================== */
  const buscarInput = document.getElementById('buscarDocenteInput');
  const filtroEstado = document.getElementById('filtroEstadoSelect');
  const tablaDocentes = document.getElementById('tablaDocentes');
  const contadorDocentes = document.getElementById('contadorDocentes');
  const botonesExportar = document.querySelectorAll('.js-exportar-docentes');

  const normalizar = (texto) => (texto || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();

  const filtrarTabla = () => {
    if (!tablaDocentes) return;
    const filas = tablaDocentes.querySelectorAll('tbody tr.fila-docente');
    const termino = normalizar(buscarInput ? buscarInput.value : '');
    const estadoSeleccionado = filtroEstado ? filtroEstado.value.toLowerCase() : 'todos';

    let visibles = 0;
    const total = filas.length;

    filas.forEach((fila) => {
      const num = normalizar(fila.getAttribute('data-numero') || '');
      const nom = normalizar(fila.getAttribute('data-nombre') || '');
      const pat = normalizar(fila.getAttribute('data-paterno') || '');
      const mat = normalizar(fila.getAttribute('data-materno') || '');
      const cor = normalizar(fila.getAttribute('data-correo') || '');
      const tel = normalizar(fila.getAttribute('data-telefono') || '');
      const est = (fila.getAttribute('data-estado') || '').toLowerCase();

      const coincideTexto = termino === ''
        || num.includes(termino)
        || nom.includes(termino)
        || pat.includes(termino)
        || mat.includes(termino)
        || `${nom} ${pat} ${mat}`.includes(termino)
        || cor.includes(termino)
        || tel.includes(termino);

      const coincideEstado = estadoSeleccionado === 'todos' || est === estadoSeleccionado;

      if (coincideTexto && coincideEstado) {
        fila.style.display = '';
        visibles++;
      } else {
        fila.style.display = 'none';
      }
    });

    if (contadorDocentes) {
      contadorDocentes.textContent = `Mostrando ${visibles} de ${total} docentes`;
    }

    // Mantener búsqueda y estado en cada formato de exportación.
    botonesExportar.forEach((boton) => {
      const parametros = new URLSearchParams({
        accion: 'exportar_docentes',
        formato: boton.dataset.formato || 'csv'
      });
      const busquedaActual = buscarInput ? buscarInput.value.trim() : '';
      if (busquedaActual !== '') {
        parametros.set('busqueda', busquedaActual);
      }
      if (estadoSeleccionado === 'activo') {
        parametros.set('estado', 'Activo');
      } else if (estadoSeleccionado === 'inactivo') {
        parametros.set('estado', 'Inactivo');
      }
      boton.href = `AltaDocentes.php?${parametros.toString()}`;
    });
  };

  if (buscarInput) {
    buscarInput.addEventListener('input', filtrarTabla);
  }

  if (filtroEstado) {
    filtroEstado.addEventListener('change', filtrarTabla);
  }

  /* ==========================================================================
     4. Modal de Edición de Docente
     ========================================================================== */
  const modalEditar = document.getElementById('modalEditarDocente');
  const btnCerrarModal = document.getElementById('btnCerrarModal');
  const btnCancelarModal = document.getElementById('btnCancelarModal');
  const editNumeroHidden = document.getElementById('editNumeroDocenteHidden');
  const editNumeroDisplay = document.getElementById('editNumeroDocenteDisplay');
  const editNombre = document.getElementById('editNombre');
  const editApellidoPaterno = document.getElementById('editApellidoPaterno');
  const editApellidoMaterno = document.getElementById('editApellidoMaterno');
  const editTelefono = document.getElementById('editTelefono');
  const editCorreo = document.getElementById('editCorreo');

  const abrirModalEditar = (btn) => {
    if (!modalEditar) return;

    const num = btn.getAttribute('data-numero') || '';
    const nom = btn.getAttribute('data-nombre') || '';
    const pat = btn.getAttribute('data-paterno') || '';
    const mat = btn.getAttribute('data-materno') || '';
    const cor = btn.getAttribute('data-correo') || '';
    const tel = btn.getAttribute('data-telefono') || '';

    if (editNumeroHidden) editNumeroHidden.value = num;
    if (editNumeroDisplay) editNumeroDisplay.value = num;
    if (editNombre) editNombre.value = nom;
    if (editApellidoPaterno) editApellidoPaterno.value = pat;
    if (editApellidoMaterno) editApellidoMaterno.value = mat;
    if (editCorreo) editCorreo.value = cor;
    if (editTelefono) editTelefono.value = tel;

    modalEditar.classList.add('active');
    document.body.style.overflow = 'hidden';
    if (editNombre) editNombre.focus();
  };

  const cerrarModalEditar = () => {
    if (!modalEditar) return;
    modalEditar.classList.remove('active');
    document.body.style.overflow = '';
  };

  document.querySelectorAll('.btn-edit-docente').forEach((btn) => {
    btn.addEventListener('click', () => abrirModalEditar(btn));
  });

  if (btnCerrarModal) btnCerrarModal.addEventListener('click', cerrarModalEditar);
  if (btnCancelarModal) btnCancelarModal.addEventListener('click', cerrarModalEditar);

  if (modalEditar) {
    modalEditar.addEventListener('click', (e) => {
      if (e.target === modalEditar) cerrarModalEditar();
    });
  }

  const formEditar = document.getElementById('formEditarDocente');
  if (formEditar) {
    formEditar.addEventListener('submit', (e) => {
      const nom = (editNombre ? editNombre.value : '').trim();
      const pat = (editApellidoPaterno ? editApellidoPaterno.value : '').trim();
      const mat = (editApellidoMaterno ? editApellidoMaterno.value : '').trim();
      const tel = (editTelefono ? editTelefono.value : '').trim();
      const cor = (editCorreo ? editCorreo.value : '').trim();

      if (!nom) {
        e.preventDefault();
        alert('El nombre es obligatorio.');
        if (editNombre) editNombre.focus();
        return;
      }
      if (!pat) {
        e.preventDefault();
        alert('El apellido paterno es obligatorio.');
        if (editApellidoPaterno) editApellidoPaterno.focus();
        return;
      }
      if (!mat) {
        e.preventDefault();
        alert('El apellido materno es obligatorio.');
        if (editApellidoMaterno) editApellidoMaterno.focus();
        return;
      }
      if (!tel) {
        e.preventDefault();
        alert('El número celular es obligatorio.');
        if (editTelefono) editTelefono.focus();
        return;
      }
      const digitos = (tel.match(/\d/g) || []).length;
      if (!/^[0-9 +()-]{7,20}$/.test(tel) || digitos < 7) {
        e.preventDefault();
        alert('El número celular debe contener entre 7 y 20 caracteres y al menos 7 dígitos válidos.');
        if (editTelefono) editTelefono.focus();
        return;
      }
      if (!cor || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cor)) {
        e.preventDefault();
        alert('Ingrese una dirección de correo institucional válida.');
        if (editCorreo) editCorreo.focus();
      }
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modalEditar && modalEditar.classList.contains('active')) {
      cerrarModalEditar();
    }
  });

  /* ==========================================================================
     5. Carga Masiva: Dropzone y Previsualización
     ========================================================================== */
  const dropzone = document.getElementById('dropzoneDocentes');
  const archivoInput = document.getElementById('inputArchivoDocentes');
  const dropzoneEmpty = document.getElementById('dropzoneEmpty');
  const fileSelectedBox = document.getElementById('dropzonePreview');
  const selectedFileName = document.getElementById('selectedFileName');
  const selectedFileSize = document.getElementById('selectedFileSize');
  const removeFileBtn = document.getElementById('removeFileBtn');
  const btnProcesarImportacion = document.getElementById('btnProcesarImportacion');
  const formImportacion = document.getElementById('formImportacionDocentes');
  const archivoError = document.getElementById('archivoDocentesError');
  const extensionesImportacionPermitidas = new Set(['csv', 'txt']);
  const tamanoMaximoImportacion = 5 * 1024 * 1024;

  const formatearTamano = (bytes) => {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  };

  const mostrarErrorArchivo = (mensaje) => {
    if (archivoError) archivoError.textContent = mensaje;
    if (dropzone) {
      if (mensaje) {
        dropzone.setAttribute('aria-invalid', 'true');
      } else {
        dropzone.removeAttribute('aria-invalid');
      }
    }
    if (archivoInput) archivoInput.setCustomValidity(mensaje);
  };

  const obtenerErrorArchivo = (archivo) => {
    if (!archivo) return 'Seleccione un archivo CSV o TXT para continuar.';

    const partesNombre = archivo.name.toLowerCase().split('.');
    const extension = partesNombre.length > 1 ? partesNombre.pop() : '';
    if (!extensionesImportacionPermitidas.has(extension)) {
      return 'El formato seleccionado no es compatible. Utilice únicamente archivos CSV o TXT.';
    }

    if (archivo.size > tamanoMaximoImportacion) {
      return 'El archivo supera el límite máximo permitido de 5 MB.';
    }

    return '';
  };

  const actualizarArchivoSeleccionado = (archivo) => {
    if (!archivo) {
      if (fileSelectedBox) fileSelectedBox.style.display = 'none';
      if (dropzoneEmpty) dropzoneEmpty.style.display = '';
      if (btnProcesarImportacion) btnProcesarImportacion.disabled = true;
      return;
    }

    if (selectedFileName) selectedFileName.textContent = archivo.name;
    if (selectedFileSize) selectedFileSize.textContent = formatearTamano(archivo.size);
    if (dropzoneEmpty) dropzoneEmpty.style.display = 'none';
    if (fileSelectedBox) fileSelectedBox.style.display = 'flex';
    if (btnProcesarImportacion) btnProcesarImportacion.disabled = false;
  };

  const procesarArchivoSeleccionado = (archivo) => {
    const mensajeError = obtenerErrorArchivo(archivo);
    if (mensajeError) {
      if (archivoInput) archivoInput.value = '';
      actualizarArchivoSeleccionado(null);
      mostrarErrorArchivo(mensajeError);
      return false;
    }

    mostrarErrorArchivo('');
    actualizarArchivoSeleccionado(archivo);
    return true;
  };

  if (archivoInput) {
    archivoInput.addEventListener('change', () => {
      const archivo = archivoInput.files && archivoInput.files[0];
      procesarArchivoSeleccionado(archivo);
    });
  }

  if (dropzone) {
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
      const archivos = dt ? dt.files : null;
      if (archivos && archivos.length > 0 && archivoInput) {
        if (archivos.length > 1) {
          archivoInput.value = '';
          actualizarArchivoSeleccionado(null);
          mostrarErrorArchivo('Seleccione un solo archivo CSV o TXT por importación.');
          return;
        }

        const archivo = archivos[0];
        const mensajeError = obtenerErrorArchivo(archivo);
        if (mensajeError) {
          archivoInput.value = '';
          actualizarArchivoSeleccionado(null);
          mostrarErrorArchivo(mensajeError);
          return;
        }

        try {
          archivoInput.files = archivos;
        } catch {
          archivoInput.value = '';
          actualizarArchivoSeleccionado(null);
          mostrarErrorArchivo('El navegador no pudo adjuntar el archivo arrastrado. Selecciónelo mediante el explorador de archivos.');
          return;
        }

        procesarArchivoSeleccionado(archivoInput.files && archivoInput.files[0]);
      }
    });
  }

  if (removeFileBtn) {
    removeFileBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (archivoInput) archivoInput.value = '';
      actualizarArchivoSeleccionado(null);
      mostrarErrorArchivo('');
    });
  }

  if (formImportacion) {
    formImportacion.addEventListener('submit', (e) => {
      const archivo = archivoInput && archivoInput.files ? archivoInput.files[0] : null;
      const mensajeError = obtenerErrorArchivo(archivo);
      if (mensajeError) {
        e.preventDefault();
        actualizarArchivoSeleccionado(null);
        mostrarErrorArchivo(mensajeError);
        if (dropzone) dropzone.focus();
        return;
      }

      if (btnProcesarImportacion) {
        btnProcesarImportacion.disabled = true;
        btnProcesarImportacion.textContent = 'Procesando archivo…';
      }
    });
  }

  /* ==========================================================================
     6. Validación para Formulario de Registro Individual
     ========================================================================== */
  const form = document.getElementById('formAltaDocente');

  if (form) {
    form.noValidate = true;

    const limpiar = (v) => v.trim().replace(/\s+/g, ' ');
    const longitud = (v) => [...v].length;
    const patronPersona = /^\p{L}[\p{L}\p{M}' .-]*$/u;

    const validarPersona = (etiqueta, min, max) => (v) => {
      if (longitud(v) < min || longitud(v) > max || !patronPersona.test(v)) {
        return `${etiqueta} debe tener entre ${min} y ${max} caracteres y contener solo letras, espacios, apóstrofo, punto o guion.`;
      }
      return '';
    };

    const reglas = {
      numero_docente: {
        requerido: 'El número de docente es obligatorio.',
        normalizar: (v) => v.trim().toUpperCase(),
        validar: (v) => (/^[A-Z0-9_-]{3,30}$/.test(v)
          ? ''
          : 'Use de 3 a 30 caracteres: letras sin acento, números, guion (-) o guion bajo (_), sin espacios.'),
      },
      nombre: {
        requerido: 'El nombre es obligatorio.',
        normalizar: limpiar,
        validar: validarPersona('El nombre', 2, 80),
      },
      apellido_paterno: {
        requerido: 'El apellido paterno es obligatorio.',
        normalizar: limpiar,
        validar: validarPersona('El apellido paterno', 2, 60),
      },
      apellido_materno: {
        requerido: 'El apellido materno es obligatorio.',
        normalizar: limpiar,
        validar: validarPersona('El apellido materno', 2, 60),
      },
      correo_institucional: {
        requerido: 'El correo institucional es obligatorio.',
        normalizar: (v) => v.trim().toLowerCase(),
        validar: (v) => (longitud(v) <= 120 && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)
          ? ''
          : 'Ingrese un correo electrónico válido (máximo 120 caracteres).'),
      },
      telefono: {
        requerido: 'El número celular es obligatorio.',
        normalizar: limpiar,
        validar: (v) => {
          const digitos = (v.match(/\d/g) || []).length;
          return /^[0-9 +()-]{7,20}$/.test(v) && digitos >= 7
            ? ''
            : 'El número celular debe tener entre 7 y 20 caracteres (dígitos, espacios, +, paréntesis o guion) y al menos 7 dígitos.';
        },
      },
    };

    const mostrarError = (input, mensaje) => {
      const contenedor = document.getElementById(`error-${input.id}`);
      if (contenedor) contenedor.textContent = mensaje;
      if (mensaje) {
        input.setAttribute('aria-invalid', 'true');
      } else {
        input.removeAttribute('aria-invalid');
      }
    };

    const validarCampo = (nombre) => {
      const regla = reglas[nombre];
      const input = form.elements.namedItem(nombre);
      if (!regla || !input) return true;

      const valor = regla.normalizar(input.value);
      input.value = valor;

      let mensaje = '';
      if (valor === '') {
        mensaje = regla.requerido || '';
      } else {
        mensaje = regla.validar(valor);
      }

      mostrarError(input, mensaje);
      return mensaje === '';
    };

    Object.keys(reglas).forEach((nombre) => {
      const input = form.elements.namedItem(nombre);
      if (!input) return;
      input.addEventListener('blur', () => validarCampo(nombre));
      input.addEventListener('input', () => {
        if (input.getAttribute('aria-invalid') === 'true') mostrarError(input, '');
      });
    });

    form.addEventListener('submit', (evento) => {
      let primerInvalido = null;

      Object.keys(reglas).forEach((nombre) => {
        const valido = validarCampo(nombre);
        if (!valido && !primerInvalido) primerInvalido = form.elements.namedItem(nombre);
      });

      if (primerInvalido) {
        evento.preventDefault();
        primerInvalido.focus();
        return;
      }

      const boton = document.getElementById('btnRegistrarDocente');
      if (boton) {
        boton.disabled = true;
        boton.textContent = 'Registrando…';
      }
    });
  }

  /* ==========================================================================
     7. Copiar Contraseña Provisional
     ========================================================================== */
  const botonCopiar = document.getElementById('btnCopiarContrasena');
  if (botonCopiar) {
    botonCopiar.addEventListener('click', async () => {
      const objetivo = document.getElementById(botonCopiar.dataset.target || '');
      if (!objetivo) return;
      const texto = objetivo.textContent.trim();

      const confirmar = () => {
        const original = 'Copiar';
        botonCopiar.textContent = 'Copiada';
        setTimeout(() => { botonCopiar.textContent = original; }, 2000);
      };

      try {
        await navigator.clipboard.writeText(texto);
        confirmar();
      } catch {
        const rango = document.createRange();
        rango.selectNodeContents(objetivo);
        const seleccion = window.getSelection();
        if (seleccion) {
          seleccion.removeAllRanges();
          seleccion.addRange(rango);
        }
        botonCopiar.textContent = 'Presione Ctrl+C';
      }
    });
  }

  /* ==========================================================================
     7.1. Alternar Visibilidad de Contraseña en Formulario de Alta
     ========================================================================== */
  const btnTogglePasswordDocente = document.getElementById('btnTogglePasswordDocente');
  const inputPasswordDocente = document.getElementById('contrasena');
  if (btnTogglePasswordDocente && inputPasswordDocente) {
    btnTogglePasswordDocente.addEventListener('click', () => {
      const esPassword = inputPasswordDocente.type === 'password';
      inputPasswordDocente.type = esPassword ? 'text' : 'password';
      btnTogglePasswordDocente.setAttribute('title', esPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
      btnTogglePasswordDocente.setAttribute('aria-label', esPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');

      btnTogglePasswordDocente.innerHTML = esPassword
        ? `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
            <line x1="1" y1="1" x2="23" y2="23"></line>
          </svg>`
        : `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
          </svg>`;
    });
  }

  /* ==========================================================================
     8. Modal Accesible: Confirmar Activación / Desactivación de Docente
     ========================================================================== */
  const modalConfirmarDocente = document.getElementById('modalConfirmarEstadoDocente');
  const inputConfirmarNumero = document.getElementById('confirmarNumeroDocente');
  const textoConfirmarDocente = document.getElementById('confirmarTextoEstadoDocente');
  const btnSubmitConfirmarDocente = document.getElementById('btnSubmitCambioEstadoDocente');

  const abrirModalConfirmarDocente = () => {
    if (!modalConfirmarDocente) return;
    modalConfirmarDocente.classList.add('open');
    modalConfirmarDocente.setAttribute('aria-hidden', 'false');
    if (btnSubmitConfirmarDocente) btnSubmitConfirmarDocente.focus();
  };

  const cerrarModalConfirmarDocente = () => {
    if (!modalConfirmarDocente) return;
    modalConfirmarDocente.classList.remove('open');
    modalConfirmarDocente.setAttribute('aria-hidden', 'true');
  };

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-toggle-estado-docente');
    if (!btn) return;

    const numero = btn.getAttribute('data-numero') || '';
    const nombre = btn.getAttribute('data-nombre') || 'este docente';
    const estadoActual = btn.getAttribute('data-estado');

    if (inputConfirmarNumero) inputConfirmarNumero.value = numero;

    const accion = (estadoActual === 'Activo') ? 'desactivar' : 'activar';
    const accionCap = (estadoActual === 'Activo') ? 'Desactivar' : 'Activar';

    if (textoConfirmarDocente) {
      textoConfirmarDocente.replaceChildren();
      textoConfirmarDocente.append(document.createTextNode(`¿Está seguro de que desea ${accion} al docente «`));

      const nombreDestacado = document.createElement('strong');
      nombreDestacado.textContent = nombre;
      textoConfirmarDocente.append(
        nombreDestacado,
        document.createTextNode(`» (${numero})?`)
      );
    }

    if (btnSubmitConfirmarDocente) {
      btnSubmitConfirmarDocente.textContent = `Sí, ${accionCap} Docente`;
      if (estadoActual === 'Activo') {
        btnSubmitConfirmarDocente.className = 'btn-danger';
      } else {
        btnSubmitConfirmarDocente.className = 'btn-success';
      }
    }

    abrirModalConfirmarDocente();
  });

  if (modalConfirmarDocente) {
    modalConfirmarDocente.querySelectorAll('[data-close-modal]').forEach((btn) => {
      btn.addEventListener('click', cerrarModalConfirmarDocente);
    });

    modalConfirmarDocente.addEventListener('click', (e) => {
      if (e.target === modalConfirmarDocente) cerrarModalConfirmarDocente();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && modalConfirmarDocente.classList.contains('open')) {
        cerrarModalConfirmarDocente();
      }
    });
  }
});
