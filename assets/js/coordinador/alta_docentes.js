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

  const actualizarUrlPestana = (hash, modo = 'replace') => {
    try {
      const url = new URL(window.location.href);
      // `tab=asignaciones` se usa para enlaces directos del menú, pero no debe
      // prevalecer sobre la pestaña que el usuario acaba de seleccionar.
      url.searchParams.delete('tab');
      url.hash = hash;
      const urlNormalizada = `${url.pathname}${url.search}${url.hash}`;
      if (urlNormalizada === `${window.location.pathname}${window.location.search}${window.location.hash}`) {
        return;
      }
      const metodoHistorial = modo === 'push' ? 'pushState' : 'replaceState';
      history[metodoHistorial](null, '', urlNormalizada);
    } catch (e) {}
  };

  const activarOpcionDocente = (opcion, actualizarUrl = false, modoHistorial = 'replace') => {
    // Si el usuario sale de la pestaña de registro individual, remover la tarjeta de credenciales para que no persista
    if (opcion !== 'individual' && opcion !== 'registro') {
      const alertaAlta = document.getElementById('alertaAltaExitosaDocente');
      if (alertaAlta) {
        alertaAlta.remove();
      }
      document.querySelectorAll('#panelIndividual .ad-alert-transient').forEach((alerta) => alerta.remove());
    }

    // Si el usuario sale de la pestaña de importación masiva, remover el resultado previo
    if (opcion !== 'masivo' && opcion !== 'importar') {
      const alertaImport = document.getElementById('alertaImportacionDocentes');
      if (alertaImport) {
        alertaImport.remove();
      }
      document.getElementById('alertaPreviaDocentes')?.remove();
    }

    // Resetear estados
    [navTabDirectorio, navTabIndividual, navTabMasivo, navTabAsignaciones].forEach(tab => {
      if (tab) {
        tab.classList.remove('active');
        tab.setAttribute('aria-selected', 'false');
        tab.tabIndex = -1;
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
      if (actualizarUrl) actualizarUrlPestana('individual', modoHistorial);
    } else if (opcion === 'masivo' || opcion === 'importar') {
      if (navTabMasivo) {
        navTabMasivo.classList.add('active');
        navTabMasivo.setAttribute('aria-selected', 'true');
      }
      if (panelMasivo) panelMasivo.style.display = '';
      if (breadcrumbCurrent) breadcrumbCurrent.textContent = 'Importar Docentes';
      if (actualizarUrl) actualizarUrlPestana('masivo', modoHistorial);
    } else if (opcion === 'asignaciones') {
      if (navTabAsignaciones) {
        navTabAsignaciones.classList.add('active');
        navTabAsignaciones.setAttribute('aria-selected', 'true');
      }
      if (seccionAsignaciones) seccionAsignaciones.style.display = '';
      if (breadcrumbCurrent) breadcrumbCurrent.textContent = 'Asignaciones Académicas';
      if (actualizarUrl) actualizarUrlPestana('asignaciones', modoHistorial);
    } else {
      // Opción predeterminada: Directorio (Filtrar y Descargar Información)
      if (navTabDirectorio) {
        navTabDirectorio.classList.add('active');
        navTabDirectorio.setAttribute('aria-selected', 'true');
      }
      if (seccionDirectorio) seccionDirectorio.style.display = '';
      if (breadcrumbCurrent) breadcrumbCurrent.textContent = 'Directorio y Gestión';
      if (actualizarUrl) actualizarUrlPestana('listado', modoHistorial);
    }

    const pestanaActiva = [navTabDirectorio, navTabIndividual, navTabMasivo, navTabAsignaciones]
      .find(tab => tab?.getAttribute('aria-selected') === 'true');
    if (pestanaActiva) pestanaActiva.tabIndex = 0;

    // El menú lateral distingue la pestaña de asignaciones de las demás vistas.
    const seccionMenuActual = opcion === 'asignaciones' ? 'asignaciones' : 'docentes';
    document.querySelectorAll('.sidebar-nav [data-section="docentes"], .sidebar-nav [data-section="asignaciones"]').forEach(enlace => {
      const actual = enlace.dataset.section === seccionMenuActual;
      enlace.parentElement?.classList.toggle('active', actual);
      if (actual) enlace.setAttribute('aria-current', 'page');
      else enlace.removeAttribute('aria-current');
    });
  };

  if (navTabDirectorio) {
    navTabDirectorio.addEventListener('click', () => activarOpcionDocente('directorio', true, 'push'));
  }
  if (navTabIndividual) {
    navTabIndividual.addEventListener('click', () => activarOpcionDocente('individual', true, 'push'));
  }
  if (navTabMasivo) {
    navTabMasivo.addEventListener('click', () => activarOpcionDocente('masivo', true, 'push'));
  }
  if (navTabAsignaciones) {
    navTabAsignaciones.addEventListener('click', () => activarOpcionDocente('asignaciones', true, 'push'));
  }

  const pestanasDocentes = [navTabDirectorio, navTabIndividual, navTabMasivo, navTabAsignaciones].filter(Boolean);
  pestanasDocentes.forEach((tab, indice) => {
    tab.addEventListener('keydown', event => {
      let destino;
      if (event.key === 'ArrowRight') destino = (indice + 1) % pestanasDocentes.length;
      else if (event.key === 'ArrowLeft') destino = (indice - 1 + pestanasDocentes.length) % pestanasDocentes.length;
      else if (event.key === 'Home') destino = 0;
      else if (event.key === 'End') destino = pestanasDocentes.length - 1;
      else return;
      event.preventDefault();
      pestanasDocentes[destino].focus();
      pestanasDocentes[destino].click();
    });
  });

  // El hash canónico define la pestaña. `tab=asignaciones` se conserva solo
  // como compatibilidad para enlaces antiguos y se normaliza inmediatamente.
  const sincronizarPestanaDesdeUrl = () => {
    const currentHash = window.location.hash.toLowerCase();
    const urlParams = new URLSearchParams(window.location.search);
    const paramTab = urlParams.get('tab');

    if (currentHash === '#asignaciones') {
      activarOpcionDocente('asignaciones');
    } else if (currentHash === '#masivo') {
      activarOpcionDocente('masivo');
    } else if (currentHash === '#individual') {
      activarOpcionDocente('individual');
    } else if (currentHash === '#listado') {
      activarOpcionDocente('directorio');
    } else if (paramTab === 'asignaciones') {
      activarOpcionDocente('asignaciones');
      actualizarUrlPestana('asignaciones');
    } else if (panelMasivo && panelMasivo.querySelector('.ad-alert, .ad-import-stats')) {
      activarOpcionDocente('masivo');
      actualizarUrlPestana('masivo');
    } else if (panelIndividual && panelIndividual.querySelector('.ad-alert-success, .ad-alert-error')) {
      activarOpcionDocente('individual');
      actualizarUrlPestana('individual');
    } else {
      activarOpcionDocente('directorio');
      actualizarUrlPestana('listado');
    }
  };

  sincronizarPestanaDesdeUrl();
  window.addEventListener('hashchange', sincronizarPestanaDesdeUrl);
  window.addEventListener('popstate', sincronizarPestanaDesdeUrl);

  /* ==========================================================================
     3. Buscador y Filtros en Tiempo Real en el Directorio Docente
     ========================================================================== */
  const buscarInput = document.getElementById('buscarDocenteInput');
  const filtroEstado = document.getElementById('filtroEstadoSelect');
  const tablaDocentes = document.getElementById('tablaDocentes');
  const contadorDocentes = document.getElementById('contadorDocentes');
  const botonesExportar = document.querySelectorAll('.js-exportar-docentes');

  if (typeof iniciarBusquedaAutomatica === 'function') {
    iniciarBusquedaAutomatica({
      input: '#buscarDocenteInput',
      form: '#formDirectorioDocentes',
      btnLimpiar: '#btnLimpiarDocentes',
      filtros: ['#filtroEstadoSelect'],
      debounceMs: 300,
      paramBusqueda: 'busqueda_doc',
      paramPagina: 'pagina_doc',
      selectorTbody: '#tablaDocentes tbody',
      selectorPaginacion: '.paginacion-tabla',
      selectorFooter: '.table-footer'
    });

    // Búsqueda y filtros automáticos en la pestaña Asignaciones Académicas
    if (document.getElementById('formFiltrosAsignacionesDocentes')) {
      iniciarBusquedaAutomatica({
        input: '#buscarAsignacionDocentes',
        form: '#formFiltrosAsignacionesDocentes',
        btnLimpiar: '#btnLimpiarAsignacionesDocentes',
        filtros: ['#filtroPeriodoAsig', '#filtroNivelAsig', '#filtroEstadoAsig'],
        debounceMs: 300,
        paramBusqueda: 'busqueda_asig',
        paramPagina: 'pagina_asig',
        parametrosPersistentes: ['tab'],
        selectorTbody: '#seccionAsignacionesDocentes .custom-table tbody',
        selectorPaginacion: '#seccionAsignacionesDocentes .paginacion-tabla',
        selectorFooter: '#seccionAsignacionesDocentes .table-footer'
      });
    }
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

    const formEditarRef = document.getElementById('formEditarDocente');
    if (formEditarRef && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formEditarRef);
    }

    modalEditar.classList.add('active');
    document.body.style.overflow = 'hidden';
    if (editNombre) editNombre.focus();
  };

  const cerrarModalEditar = () => {
    if (!modalEditar) return;
    const formEditarRef = document.getElementById('formEditarDocente');
    if (formEditarRef && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formEditarRef);
    }
    modalEditar.classList.remove('active');
    document.body.style.overflow = '';
  };

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-edit-docente');
    if (btn) abrirModalEditar(btn);
  });

  if (btnCerrarModal) btnCerrarModal.addEventListener('click', cerrarModalEditar);
  if (btnCancelarModal) btnCancelarModal.addEventListener('click', cerrarModalEditar);

  if (modalEditar) {
    modalEditar.addEventListener('click', (e) => {
      if (e.target === modalEditar) cerrarModalEditar();
    });
  }

  const formEditar = document.getElementById('formEditarDocente');
  if (formEditar && window.ValidacionQR) {
    window.ValidacionQR.vincular(formEditar);
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modalEditar && modalEditar.classList.contains('active')) {
      cerrarModalEditar();
    }
  });

  /* ==========================================================================
     4.1. Modal de Cambio / Asignación de Contraseña de Docente
     ========================================================================== */
  const modalPass = document.getElementById('modalCambiarContrasenaDocente');
  const btnCerrarModalPass = document.getElementById('btnCerrarModalPass');
  const btnCancelarModalPass = document.getElementById('btnCancelarModalPass');
  const passNumeroHidden = document.getElementById('passNumeroDocenteHidden');
  const passDocenteDisplay = document.getElementById('passDocenteDisplay');
  const inputNuevaPass = document.getElementById('nuevaContrasenaDocente');
  const btnToggleNuevaPass = document.getElementById('btnToggleNuevaPassDocente');

  const abrirModalPass = (btn) => {
    if (!modalPass) return;
    const num = btn.getAttribute('data-numero') || '';
    const nom = btn.getAttribute('data-nombre') || '';

    if (passNumeroHidden) passNumeroHidden.value = num;
    if (passDocenteDisplay) passDocenteDisplay.value = nom ? `${nom} (${num})` : num;
    if (inputNuevaPass) {
      inputNuevaPass.value = '';
      inputNuevaPass.type = 'password';
    }

    modalPass.classList.add('active');
    document.body.style.overflow = 'hidden';
    if (inputNuevaPass) inputNuevaPass.focus();
  };

  const cerrarModalPass = () => {
    if (!modalPass) return;
    modalPass.classList.remove('active');
    document.body.style.overflow = '';
  };

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-cambiar-password-docente');
    if (btn) abrirModalPass(btn);
  });

  if (btnCerrarModalPass) btnCerrarModalPass.addEventListener('click', cerrarModalPass);
  if (btnCancelarModalPass) btnCancelarModalPass.addEventListener('click', cerrarModalPass);

  if (modalPass) {
    modalPass.addEventListener('click', (e) => {
      if (e.target === modalPass) cerrarModalPass();
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modalPass && modalPass.classList.contains('active')) {
      cerrarModalPass();
    }
  });

  if (btnToggleNuevaPass && inputNuevaPass) {
    btnToggleNuevaPass.addEventListener('click', () => {
      const esPass = inputNuevaPass.type === 'password';
      inputNuevaPass.type = esPass ? 'text' : 'password';
      btnToggleNuevaPass.setAttribute('title', esPass ? 'Ocultar contraseña' : 'Mostrar contraseña');
      btnToggleNuevaPass.setAttribute('aria-label', esPass ? 'Ocultar contraseña' : 'Mostrar contraseña');
      btnToggleNuevaPass.innerHTML = esPass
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
     4.2. Alternar y Copiar Contraseña en Filas de la Tabla del Directorio
     ========================================================================== */
  document.addEventListener('click', (e) => {
    // Alternar visibilidad (ojito)
    const btnToggle = e.target.closest('.btn-toggle-row-pass');
    if (btnToggle) {
      const wrap = btnToggle.closest('.ad-pass-toggle-wrap');
      if (!wrap) return;
      const dots = wrap.querySelector('.ad-pass-dots');
      const plain = wrap.querySelector('.ad-pass-plain');
      const iconShow = btnToggle.querySelector('.icon-eye-show');
      const iconHide = btnToggle.querySelector('.icon-eye-hide');

      if (dots && plain) {
        const oculto = dots.style.display !== 'none';
        if (oculto) {
          dots.style.display = 'none';
          plain.style.display = 'inline';
          if (iconShow) iconShow.style.display = 'none';
          if (iconHide) iconHide.style.display = 'inline';
          btnToggle.setAttribute('title', 'Ocultar contraseña');
        } else {
          dots.style.display = 'inline';
          plain.style.display = 'none';
          if (iconShow) iconShow.style.display = 'inline';
          if (iconHide) iconHide.style.display = 'none';
          btnToggle.setAttribute('title', 'Mostrar contraseña');
        }
      }
      return;
    }

    // Copiar contraseña al portapapeles
    const btnCopy = e.target.closest('.btn-copy-row-pass');
    if (btnCopy) {
      const passText = btnCopy.getAttribute('data-clipboard') || '';
      if (!passText) return;

      navigator.clipboard.writeText(passText).then(() => {
        const svgOriginal = btnCopy.innerHTML;
        btnCopy.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>`;
        btnCopy.setAttribute('title', 'Copiada');
        setTimeout(() => {
          btnCopy.innerHTML = svgOriginal;
          btnCopy.setAttribute('title', 'Copiar contraseña');
        }, 1800);
      }).catch(() => {
        prompt('Contraseña:', passText);
      });
      return;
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
    if (window.ValidacionQR && window.ValidacionQR.Reglas) {
      return window.ValidacionQR.Reglas.validarArchivo(archivo, {
        extensiones: ['csv', 'txt'],
        maxMB: 5
      }) || '';
    }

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
     6. Validación para Formulario de Registro Individual (Vía ValidacionQR)
     ========================================================================== */
  const form = document.getElementById('formAltaDocente');

  if (form && window.ValidacionQR) {
    window.ValidacionQR.vincular(form, {
      onExito: () => {
        const boton = document.getElementById('btnRegistrarDocente');
        if (boton) {
          boton.disabled = true;
          boton.textContent = 'Registrando…';
        }
      },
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

    const esDesactivar = (estadoActual === 'Activo');
    const accion = esDesactivar ? 'desactivar' : 'activar';
    const accionCap = esDesactivar ? 'Desactivar' : 'Activar';

    const iconoModal = document.getElementById('iconoModalConfirmarDocente');
    const tituloModal = document.getElementById('textoTituloModalConfirmarDocente');
    const detalleBox = document.getElementById('confirmarDetalleBoxDocente');
    const detalleTexto = document.getElementById('confirmarDetalleTextoDocente');

    if (tituloModal) {
      tituloModal.textContent = `Confirmar ${accionCap} Docente`;
    }

    if (iconoModal) {
      iconoModal.style.color = esDesactivar ? '#dc2626' : '#059669';
    }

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

    if (detalleBox && detalleTexto) {
      detalleBox.className = 'confirmar-detalle-box ' + (esDesactivar ? 'warning-info' : 'success-info');
      if (esDesactivar) {
        detalleTexto.textContent = 'Al desactivar a este docente, cambiará su estado a Inactivo y no podrá tener nuevas asignaciones activas ni registrar asistencias, pero todo su historial docente y registros se conservarán intactos.';
      } else {
        detalleTexto.textContent = 'Al reactivar a este docente, volverá al estado Activo y estará disponible inmediatamente para asignarle grupos y registrar asistencias escolares.';
      }
    }

    if (btnSubmitConfirmarDocente) {
      btnSubmitConfirmarDocente.textContent = `Sí, ${accionCap} Docente`;
      btnSubmitConfirmarDocente.className = esDesactivar ? 'btn-danger' : 'btn-success-confirm';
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

  /* ==========================================================================
     10. Limpieza y Descarte Manual de Alertas Efímeras / Credenciales
     ========================================================================== */
  document.addEventListener('click', (e) => {
    const btnDismiss = e.target.closest('[data-dismiss-alert]');
    if (!btnDismiss) return;
    const alertBox = btnDismiss.closest('.ad-alert');
    if (alertBox) {
      alertBox.remove();
    }
  });

  const limpiarResultadosDocentes = () => {
    document.getElementById('alertaAltaExitosaDocente')?.remove();
    document.getElementById('alertaImportacionDocentes')?.remove();
    document.getElementById('alertaPreviaDocentes')?.remove();
    document.querySelectorAll('#panelIndividual .ad-alert-transient').forEach((alerta) => alerta.remove());
  };

  window.addEventListener('pagehide', limpiarResultadosDocentes);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) limpiarResultadosDocentes();
  });

  // Limpieza preventiva ante navegación en el historial (bfcache / back-forward cache)
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) limpiarResultadosDocentes();
  });
});
